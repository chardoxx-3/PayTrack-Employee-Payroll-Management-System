<?php

use App\Controllers\Deduction;
use App\Controllers\Dtr;
use App\Controllers\Employee;
use App\Controllers\Payroll;
use App\Libraries\PayrollCalculator;
use App\Models\DeductionModel;
use App\Models\EmployeeModel;
use App\Models\JoDtrModel;
use App\Models\OfficeModel;
use App\Models\PayrollModel;
use App\Models\PayrollPeriodModel;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\SiteURI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\ControllerTestTrait;
use CodeIgniter\Test\DatabaseTestTrait;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

final class PayrollLifecycleTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use ControllerTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';

    private int $officeId;
    private int $rataOfficeId;
    private int $empId;

    protected function setUp(): void
    {
        parent::setUp();

        $officeModel        = new OfficeModel();
        $this->officeId     = (int) $officeModel->insert(['office_name' => "MAYOR'S"]);
        $this->rataOfficeId = (int) $officeModel->insert(['office_name' => 'RATA']);

        $empModel    = new EmployeeModel();
        $this->empId = (int) $empModel->insert([
            'employee_id'       => 'EMP-2026-001',
            'full_name'         => 'Juan Dela Cruz',
            'office_id'         => $this->officeId,
            'position'          => 'Admin Officer',
            'salary_rate'       => 30000.00,
            'employment_status' => 'Regular',
            'is_active'         => 1,
            'atm_account_no'    => '1111-2222-33',
        ]);

        (new DeductionModel())->insert([
            'employee_id'  => $this->empId,
            'gsis_premium' => 2700.00,
            'pagibig_mp2'  => 500.00,
        ]);

        session()->set(['id' => 7, 'username' => 'clerk', 'role' => 'admin', 'isLoggedIn' => true]);
    }

    public function testSnapshotRemainsImmutableAfterLockAndStandingEdit(): void
    {
        $payrollModel = new PayrollModel();
        $periodModel  = new PayrollPeriodModel();

        // 1. Process 2026-10
        $request = service('incomingrequest', null, false);
        $request->setMethod('post')->setGlobal('post', [
            'period'         => '2026-10',
            'first_quincena' => '14000.00',
        ]);
        $this->withRequest($request)->controller(Payroll::class)->execute('process', $this->empId);

        $octRow = $payrollModel->where('employee_id', $this->empId)->where('payroll_period', '2026-10')->first();
        $this->assertNotNull($octRow);
        $this->assertSame(3200.00, (float) $octRow['total_deductions']);
        $this->assertSame(26800.00, (float) $octRow['net_pay']);
        $this->assertSame(14000.00, (float) $octRow['first_quincena']);
        $this->assertSame(7, (int) $octRow['processed_by']);

        // 2. Lock 2026-10
        $periodModel->lock('2026-10', 7, 'Disbursed');
        $this->assertTrue($periodModel->isLocked('2026-10'));

        // 3. Edit standing deductions while viewing locked 2026-10 -> standing changes, locked 2026-10 stays untouched
        $deductReq = service('incomingrequest', null, false);
        $deductReq->setMethod('post')->setGlobal('post', [
            'employee_id'    => $this->empId,
            'period'         => '2026-10',
            'salary_rate'    => '35000.00',
            'atm_account_no' => '9999-8888-77',
            'gsis_premium'   => '3150.00',
            'pagibig_mp2'    => '1000.00',
        ]);
        $this->withRequest($deductReq)->controller(Deduction::class)->execute('update');

        $octAfter = $payrollModel->where('employee_id', $this->empId)->where('payroll_period', '2026-10')->first();
        $octSnap  = PayrollCalculator::extractSnapshot($octAfter);
        $this->assertSame(3200.00, (float) $octAfter['total_deductions']);
        $this->assertSame(2700.00, $octSnap['gsis_premium']);
        $this->assertSame(500.00, $octSnap['pagibig_mp2']);
        $this->assertSame('1111-2222-33', $octAfter['atm_account_no_snapshot']);

        $liveDeduct = (new DeductionModel())->where('employee_id', $this->empId)->first();
        $this->assertSame(3150.00, (float) $liveDeduct['gsis_premium']);
        $this->assertSame(1000.00, (float) $liveDeduct['pagibig_mp2']);
    }

    public function testPastUnlockedEditDoesNotOverwriteStandingRates(): void
    {
        $payrollModel = new PayrollModel();

        // Seed standing at 30000 / 2700, process 2026-09
        $req1 = service('incomingrequest', null, false);
        $req1->setMethod('post')->setGlobal('post', ['period' => '2026-09']);
        $this->withRequest($req1)->controller(Payroll::class)->execute('process', $this->empId);

        // Edit historical 2026-09 (past unlocked month) with different values
        $req2 = service('incomingrequest', null, false);
        $req2->setMethod('post')->setGlobal('post', [
            'employee_id'  => $this->empId,
            'period'       => '2026-09',
            'salary_rate'  => '28000.00',
            'gsis_premium' => '2520.00',
            'pagibig_mp2'  => '0.00',
        ]);
        $this->withRequest($req2)->controller(Deduction::class)->execute('update');

        $sepRow = $payrollModel->where('employee_id', $this->empId)->where('payroll_period', '2026-09')->first();
        $this->assertSame(28000.00, (float) $sepRow['salary_rate_snapshot']);
        $this->assertSame(2520.00, (float) $sepRow['total_deductions']);

        // Standing employee & deductions must remain untouched
        $emp = (new EmployeeModel())->find($this->empId);
        $ded = (new DeductionModel())->where('employee_id', $this->empId)->first();
        $this->assertSame(30000.00, (float) $emp['salary_rate']);
        $this->assertSame(2700.00, (float) $ded['gsis_premium']);
    }

    public function testBatchProcessSkipsInactiveZeroRateAndRataOffices(): void
    {
        $empModel = new EmployeeModel();
        // Inactive employee
        $empModel->insert([
            'employee_id' => 'EMP-2026-002',
            'full_name'   => 'Inactive Person',
            'office_id'   => $this->officeId,
            'position'    => 'Clerk',
            'salary_rate' => 20000.00,
            'is_active'   => 0,
        ]);
        // Zero-rate JO employee
        $empModel->insert([
            'employee_id'       => 'JO-2026-001',
            'full_name'         => 'Zero Rate JO',
            'office_id'         => $this->officeId,
            'position'          => 'Utility',
            'salary_rate'       => 0.00,
            'employment_status' => 'Job Order',
            'is_active'         => 1,
        ]);
        // RATA-only office employee
        $empModel->insert([
            'employee_id' => 'EMP-2026-003',
            'full_name'   => 'RATA Official',
            'office_id'   => $this->rataOfficeId,
            'position'    => 'Dept Head',
            'salary_rate' => 5000.00,
            'is_active'   => 1,
        ]);

        $req = service('incomingrequest', null, false);
        $req->setMethod('post')->setGlobal('post', ['period' => '2026-11', 'office_id' => '']);
        $this->withRequest($req)->controller(Payroll::class)->execute('processBatch');

        $rows = (new PayrollModel())->where('payroll_period', '2026-11')->findAll();
        $this->assertCount(1, $rows);
        $this->assertSame($this->empId, (int) $rows[0]['employee_id']);
        $this->assertSame(7, (int) $rows[0]['processed_by']);
    }

    public function testJoDtrSaveSyncsPayrollRespectsLockAndBatchSkipsJoWithoutLogs(): void
    {
        $empModel     = new EmployeeModel();
        $payrollModel = new PayrollModel();
        $periodModel  = new PayrollPeriodModel();

        // JO with DTR logs (576/day = 0.02/sec)
        $joWithDtr = (int) $empModel->insert([
            'employee_id'       => 'JO-2026-010',
            'full_name'         => 'Pedro Utility',
            'office_id'         => $this->officeId,
            'position'          => 'Utility Worker',
            'salary_rate'       => 576.00,
            'employment_status' => 'Job Order',
            'is_active'         => 1,
        ]);
        // JO with positive daily rate but NO DTR logs -> must be skipped by processBatch
        $joWithoutDtr = (int) $empModel->insert([
            'employee_id'       => 'JO-2026-011',
            'full_name'         => 'No Logs JO',
            'office_id'         => $this->officeId,
            'position'          => 'Helper',
            'salary_rate'       => 500.00,
            'employment_status' => 'Job Order',
            'is_active'         => 1,
        ]);

        // Save 2 days of DTR: day 2 full (576.00), day 16 15m 30s late (557.40) => total 1133.40
        $saveReq = service('incomingrequest', null, false);
        $saveReq->setMethod('post')->setGlobal('post', [
            'employee_id' => $joWithDtr,
            'period'      => '2026-11',
            'days'        => [
                '2026-11-02' => ['am_in' => '08:00:00', 'am_out' => '12:00:00', 'pm_in' => '13:00:00', 'pm_out' => '17:00:00', 'remarks' => ''],
                '2026-11-16' => ['am_in' => '08:15:30', 'am_out' => '12:00:00', 'pm_in' => '13:00:00', 'pm_out' => '17:00:00', 'remarks' => 'Late'],
            ],
        ]);
        $this->withRequest($saveReq)->controller(Dtr::class)->execute('save');

        $joPayroll = $payrollModel->where('employee_id', $joWithDtr)->where('payroll_period', '2026-11')->first();
        $this->assertNotNull($joPayroll);
        $this->assertSame(1133.40, (float) $joPayroll['gross_pay']);
        $this->assertSame(576.00, (float) $joPayroll['first_quincena']);
        $this->assertSame(557.40, (float) $joPayroll['second_quincena']);
        $this->assertNotEmpty($joPayroll['dtr_snapshot']);

        // Run batch processing: Regular + joWithDtr processed, joWithoutDtr skipped
        $batchReq = service('incomingrequest', null, false);
        $batchReq->setMethod('post')->setGlobal('post', ['period' => '2026-11', 'office_id' => (string) $this->officeId]);
        $this->withRequest($batchReq)->controller(Payroll::class)->execute('processBatch');

        $this->assertNull($payrollModel->where('employee_id', $joWithoutDtr)->where('payroll_period', '2026-11')->first());
        $joAfterBatch = $payrollModel->where('employee_id', $joWithDtr)->where('payroll_period', '2026-11')->first();
        $this->assertSame(1133.40, (float) $joAfterBatch['gross_pay']);

        // Lock period and ensure DTR save is blocked
        $periodModel->lock('2026-11', 7);
        $blockedReq = service('incomingrequest', null, false);
        $blockedReq->setMethod('post')->setGlobal('post', [
            'employee_id' => $joWithDtr,
            'period'      => '2026-11',
            'days'        => [],
        ]);
        $this->withRequest($blockedReq)->controller(Dtr::class)->execute('save');
        $this->assertCount(2, (new JoDtrModel())->getLogsForPeriod($joWithDtr, '2026-11'));
    }

    public function testJoDeductionUpdatePreservesDtrPayAndSkipsWhenNoDtrLogs(): void
    {
        $empModel     = new EmployeeModel();
        $deductModel  = new DeductionModel();
        $payrollModel = new PayrollModel();

        $joWithDtr = (int) $empModel->insert([
            'employee_id'       => 'JO-2026-020',
            'full_name'         => 'Mario DTR',
            'office_id'         => $this->officeId,
            'position'          => 'Utility',
            'salary_rate'       => 576.00,
            'employment_status' => 'Job Order',
            'is_active'         => 1,
        ]);
        $joNoDtr = (int) $empModel->insert([
            'employee_id'       => 'JO-2026-021',
            'full_name'         => 'Lito NoDTR',
            'office_id'         => $this->officeId,
            'position'          => 'Helper',
            'salary_rate'       => 500.00,
            'employment_status' => 'Job Order',
            'is_active'         => 1,
        ]);

        $period = date('Y-m');

        // Save 2 DTR days for joWithDtr: 576.00 (1st half) + 557.40 (2nd half) = 1133.40
        $saveReq = service('incomingrequest', null, false);
        $saveReq->setMethod('post')->setGlobal('post', [
            'employee_id' => $joWithDtr,
            'period'      => $period,
            'days'        => [
                "{$period}-02" => ['am_in' => '08:00:00', 'am_out' => '12:00:00', 'pm_in' => '13:00:00', 'pm_out' => '17:00:00', 'remarks' => ''],
                "{$period}-16" => ['am_in' => '08:15:30', 'am_out' => '12:00:00', 'pm_in' => '13:00:00', 'pm_out' => '17:00:00', 'remarks' => 'Late'],
            ],
        ]);
        $this->withRequest($saveReq)->controller(Dtr::class)->execute('save');

        // Edit deductions on joWithDtr -> must keep DTR earned pay (1133.40), NOT collapse to 1-day rate (576.00)
        $dedReq1 = service('incomingrequest', null, false);
        $dedReq1->setMethod('post')->setGlobal('post', [
            'employee_id'     => $joWithDtr,
            'period'          => $period,
            'salary_rate'     => '576.00',
            'phic'            => '200.00',
            'pagibig_premium' => '100.00',
        ]);
        $this->withRequest($dedReq1)->controller(Deduction::class)->execute('update');

        $joRow = $payrollModel->where('employee_id', $joWithDtr)->where('payroll_period', $period)->first();
        $this->assertNotNull($joRow);
        $this->assertSame(1133.40, (float) $joRow['salary_rate_snapshot']);
        $this->assertSame(1133.40, (float) $joRow['gross_pay']);
        $this->assertSame(300.00, (float) $joRow['total_deductions']);
        $this->assertSame(833.40, (float) $joRow['net_pay']);
        $this->assertSame(576.00, (float) $joRow['first_quincena']);
        $this->assertSame(257.40, (float) $joRow['second_quincena']);
        $this->assertNotEmpty($joRow['dtr_snapshot']);

        // Edit deductions on joNoDtr (no DTR logs) -> updates standing deductions & rate, does NOT create fake 1-day payroll row
        $dedReq2 = service('incomingrequest', null, false);
        $dedReq2->setMethod('post')->setGlobal('post', [
            'employee_id' => $joNoDtr,
            'period'      => $period,
            'salary_rate' => '550.00',
            'phic'        => '150.00',
        ]);
        $this->withRequest($dedReq2)->controller(Deduction::class)->execute('update');

        $this->assertSame(550.00, (float) $empModel->find($joNoDtr)['salary_rate']);
        $this->assertSame(150.00, (float) $deductModel->where('employee_id', $joNoDtr)->first()['phic']);
        $this->assertNull($payrollModel->where('employee_id', $joNoDtr)->where('payroll_period', $period)->first());
    }

    public function testExcelImportReconcilesRefundRataAndStackedDeductions(): void
    {
        $tmpFile = WRITEPATH . 'cache/test_import_' . uniqid('', true) . '.xlsx';

        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();
        $sheet->setTitle('ACCTG.');

        // 4-sub-row LGU-Mahinog employee block: gross = 40000 + 5000 = 45000, deductions = 8400, net = 36600
        $sheet->setCellValue('A1', 1);
        $sheet->setCellValue('B1', 'Maria Santos');
        $sheet->setCellValue('C1', 'Accountant');
        $sheet->setCellValue('E1', 40000.00);
        $sheet->setCellValue('F1', 5000.00);   // refund_rata
        $sheet->setCellValue('G1', 3600.00);   // gsis_premium
        $sheet->setCellValue('H1', 500.00);    // gsis_policy
        $sheet->setCellValue('J1', 200.00);    // pagibig_premium
        $sheet->setCellValue('L1', 800.00);    // phic
        $sheet->setCellValue('P1', 1500.00);   // withholding_tax
        $sheet->setCellValue('Q1', 36600.00);  // net_pay
        $sheet->setCellValue('R1', 18300.00);  // 1st quincena
        $sheet->setCellValue('T1', '09171234567');

        // Sub-row 3 (offset 2): stacked deductions + 2nd quincena
        $sheet->setCellValue('G3', 300.00);    // gsis_ouli
        $sheet->setCellValue('K3', 500.00);    // pagibig_mp2
        $sheet->setCellValue('M3', 400.00);    // bank_other_payables
        $sheet->setCellValue('O3', 600.00);    // bank_rbt
        $sheet->setCellValue('R3', 18300.00);  // 2nd quincena

        // Footer sentinel row
        $sheet->setCellValue('A5', 'Total');

        (new Xlsx($spreadsheet))->save($tmpFile);

        try {
            $fakeUpload = new class($tmpFile, 'payroll.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', filesize($tmpFile), UPLOAD_ERR_OK) extends UploadedFile {
                public function isValid(): bool
                {
                    return is_file($this->getTempName());
                }
            };

            $siteUri   = new SiteURI(config('App'), 'employee/import');
            $importReq = new class(config('App'), $siteUri, null, new UserAgent(), $fakeUpload) extends IncomingRequest {
                private UploadedFile $testFile;

                public function __construct($config, SiteURI $uri, $body, UserAgent $userAgent, UploadedFile $file)
                {
                    parent::__construct($config, $uri, $body, $userAgent);
                    $this->testFile = $file;
                }

                public function getFile(string $fileID): ?UploadedFile
                {
                    return $fileID === 'payroll_file' ? $this->testFile : null;
                }
            };
            $importReq->setMethod('post')->setGlobal('post', ['period' => '2026-11']);

            $this->withRequest($importReq)->controller(Employee::class)->execute('import');

            $emp = (new EmployeeModel())->where('full_name', 'Maria Santos')->first();
            $this->assertNotNull($emp);
            $this->assertSame(40000.00, (float) $emp['salary_rate']);
            $this->assertSame('09171234567', $emp['contact_number']);

            $pr = (new PayrollModel())->where('employee_id', $emp['id'])->where('payroll_period', '2026-11')->first();
            $this->assertNotNull($pr);
            $this->assertSame(5000.00, (float) $pr['refund_rata']);
            $this->assertSame(45000.00, (float) $pr['gross_pay']);
            $this->assertSame(8400.00, (float) $pr['total_deductions']);
            $this->assertSame(36600.00, (float) $pr['net_pay']);
            $this->assertSame(18300.00, (float) $pr['first_quincena']);
            $this->assertSame(18300.00, (float) $pr['second_quincena']);

            $snap = PayrollCalculator::extractSnapshot($pr);
            $this->assertSame(300.00, $snap['gsis_ouli']);
            $this->assertSame(500.00, $snap['pagibig_mp2']);
            $this->assertSame(400.00, $snap['bank_other_payables']);
            $this->assertSame(600.00, $snap['bank_rbt']);
            $this->assertSame(0.00, $snap['other_deduct']);
        } finally {
            if (is_file($tmpFile)) {
                unlink($tmpFile);
            }
        }
    }
}
