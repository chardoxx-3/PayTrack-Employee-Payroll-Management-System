<?php

use App\Controllers\Audit;
use App\Controllers\Backup;
use App\Controllers\Dtr;
use App\Controllers\Payroll;
use App\Controllers\Payslip;
use App\Controllers\Report;
use App\Controllers\Settings;
use App\Models\AppSettingModel;
use App\Models\AuditLogModel;
use App\Models\DeductionModel;
use App\Models\EmployeeModel;
use App\Models\JoDtrModel;
use App\Models\OfficeModel;
use App\Models\PayrollModel;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\SiteURI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\ControllerTestTrait;
use CodeIgniter\Test\DatabaseTestTrait;

final class LguFeaturesTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use ControllerTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';

    private int $officeId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->officeId = (int) (new OfficeModel())->insert(['office_name' => 'TREASURY']);
        session()->set(['id' => 1, 'username' => 'admin', 'role' => 'admin', 'isLoggedIn' => true]);
    }

    public function testCoaFourBoxSignatoriesAndAuditLogging(): void
    {
        $req = service('incomingrequest', null, false);
        $req->setMethod('post')->setGlobal('post', [
            'lgu_name'           => 'LGU-MAHINOG',
            'municipality_label' => 'Mahinog, Camiguin',
            'mayor_name'         => 'HON. MAYOR NAME',
            'mayor_title'        => 'Municipal Mayor',
            'treasurer_name'     => 'TREASURER NAME',
            'treasurer_title'    => 'Municipal Treasurer',
            'accountant_name'    => 'CPA ACCOUNTANT',
            'accountant_title'   => 'Municipal Accountant',
            'hrmo_name'          => 'HRMO OFFICER',
            'hrmo_title'         => 'Municipal HRMO',
        ]);
        $this->withRequest($req)->controller(Settings::class)->execute('update');

        $saved = (new AppSettingModel())->getAllSettings();
        $this->assertSame('CPA ACCOUNTANT', $saved['accountant_name']);
        $this->assertSame('HRMO OFFICER', $saved['hrmo_name']);

        // Lock & unlock period -> both must be logged in audit_logs
        $lockReq = service('incomingrequest', null, false);
        $lockReq->setMethod('post')->setGlobal('post', ['period' => '2026-11', 'notes' => 'Payday closed']);
        $this->withRequest($lockReq)->controller(Payroll::class)->execute('lock');

        $unlockReq = service('incomingrequest', null, false);
        $unlockReq->setMethod('post')->setGlobal('post', ['period' => '2026-11']);
        $this->withRequest($unlockReq)->controller(Payroll::class)->execute('unlock');

        $actions = array_column((new AuditLogModel())->findAll(), 'action');
        $this->assertContains('settings.update', $actions);
        $this->assertContains('payroll.lock', $actions);
        $this->assertContains('payroll.unlock', $actions);

        // Non-admin cannot view Audit page
        session()->set(['id' => 2, 'username' => 'staff', 'role' => 'staff', 'isLoggedIn' => true]);
        $result = $this->controller(Audit::class)->execute('index');
        $this->assertTrue($result->isRedirect());
    }

    public function testRemittancePayloadsAndStatutoryIds(): void
    {
        $empId = (int) (new EmployeeModel())->insert([
            'employee_id'       => 'EMP-2026-100',
            'full_name'         => 'Elena Reyes',
            'office_id'         => $this->officeId,
            'position'          => 'Revenue Clerk',
            'salary_rate'       => 25000.00,
            'employment_status' => 'Regular',
            'is_active'         => 1,
            'atm_account_no'    => '2222-3333-44',
            'gsis_bp_no'        => '2000998877',
            'pagibig_mid'       => '1234-5678-9012',
            'phic_pin'          => '12-345678901-2',
            'tin_no'            => '123-456-789',
        ]);
        (new DeductionModel())->insert([
            'employee_id'     => $empId,
            'gsis_premium'    => 2250.00,
            'pagibig_premium' => 200.00,
            'pagibig_mp2'     => 500.00,
            'phic'            => 625.00,
            'withholding_tax' => 850.00,
        ]);

        $period  = date('Y-m');
        $procReq = service('incomingrequest', null, false);
        $procReq->setMethod('post')->setGlobal('post', ['period' => $period]);
        $this->withRequest($procReq)->controller(Payroll::class)->execute('process', $empId);

        foreach (['remit_gsis', 'remit_pagibig', 'remit_phic', 'remit_bir', 'bank_atm'] as $type) {
            $repReq = service('incomingrequest', null, false);
            $params = [
                'report_type' => $type,
                'period'      => $period,
                'office_id'   => 'all',
            ];
            $repReq->setMethod('get')->setGlobal('get', $params)->setGlobal('request', $params);
            $ctrl = new Report();
            $ctrl->initController($repReq, service('response'), service('logger'));
            $payload = $ctrl->buildReportPayload();
            $this->assertCount(1, $payload['results'], "Expected 1 row for {$type}");
            $row = $payload['results'][0];
            $this->assertSame('2000998877', $row['gsis_bp_no']);
            $this->assertSame('1234-5678-9012', $row['pagibig_mid']);
            $this->assertSame('12-345678901-2', $row['phic_pin']);
            $this->assertSame('123-456-789', $row['tin_no']);
            $this->assertSame('2222-3333-44', $row['atm_account_no']);
        }
    }

    public function testJoBiometricCsvImportSyncsPayrollAndAudit(): void
    {
        $joId = (int) (new EmployeeModel())->insert([
            'employee_id'       => 'JO-2026-099',
            'full_name'         => 'Carlo Biometric',
            'office_id'         => $this->officeId,
            'position'          => 'Utility',
            'salary_rate'       => 576.00,
            'employment_status' => 'Job Order',
            'is_active'         => 1,
        ]);

        $tmpCsv = WRITEPATH . 'cache/test_dtr_' . uniqid('', true) . '.csv';
        file_put_contents($tmpCsv, implode("\n", [
            'Date,AM In,AM Out,PM In,PM Out,Remarks',
            '2026-11-02,08:00:00,12:00:00,13:00:00,17:00:00,Full Day',
            '2026-11-16,08:15:30,12:00:00,13:00:00,17:00:00,Late 15m30s',
            '2026-10-31,08:00:00,12:00:00,13:00:00,17:00:00,Wrong Month Ignored',
        ]));

        try {
            $fakeUpload = new class($tmpCsv, 'biometric.csv', 'text/csv', filesize($tmpCsv), UPLOAD_ERR_OK) extends UploadedFile {
                public function isValid(): bool
                {
                    return is_file($this->getTempName());
                }
            };
            $siteUri   = new SiteURI(config('App'), 'dtr/import');
            $importReq = new class(config('App'), $siteUri, null, new UserAgent(), $fakeUpload) extends IncomingRequest {
                private UploadedFile $testFile;

                public function __construct($config, SiteURI $uri, $body, UserAgent $userAgent, UploadedFile $file)
                {
                    parent::__construct($config, $uri, $body, $userAgent);
                    $this->testFile = $file;
                }

                public function getFile(string $fileID): ?UploadedFile
                {
                    return $fileID === 'dtr_file' ? $this->testFile : null;
                }
            };
            $importReq->setMethod('post')->setGlobal('post', [
                'employee_id' => $joId,
                'period'      => '2026-11',
            ]);

            $this->withRequest($importReq)->controller(Dtr::class)->execute('importBiometric');

            $logs = (new JoDtrModel())->getLogsForPeriod($joId, '2026-11');
            $this->assertCount(2, $logs);

            $pr = (new PayrollModel())->where('employee_id', $joId)->where('payroll_period', '2026-11')->first();
            $this->assertNotNull($pr);
            $this->assertSame(1133.40, (float) $pr['gross_pay']);
            $this->assertSame(576.00, (float) $pr['first_quincena']);
            $this->assertSame(557.40, (float) $pr['second_quincena']);

            $audit = (new AuditLogModel())->where('action', 'dtr.import')->first();
            $this->assertNotNull($audit);
        } finally {
            if (is_file($tmpCsv)) {
                unlink($tmpCsv);
            }
        }
    }

    public function testBackupDownloadLocalBlocksPathTraversal(): void
    {
        $res = $this->controller(Backup::class)->execute('downloadLocal', '..%2F.env');
        $this->assertTrue($res->isRedirect());
    }

    public function testBatchPrintGeneratesDraftPayslipsAndSkipsUnprocessedJo(): void
    {
        $empModel = new EmployeeModel();
        $empModel->insert([
            'employee_id'       => 'EMP-2026-201',
            'full_name'         => 'Ana Regular',
            'office_id'         => $this->officeId,
            'position'          => 'Clerk',
            'salary_rate'       => 20000.00,
            'employment_status' => 'Regular',
            'is_active'         => 1,
        ]);
        $empModel->insert([
            'employee_id'       => 'JO-2026-201',
            'full_name'         => 'Ben NoDtr',
            'office_id'         => $this->officeId,
            'position'          => 'Helper',
            'salary_rate'       => 500.00,
            'employment_status' => 'Job Order',
            'is_active'         => 1,
        ]);

        // Draft period with no payroll_records yet -> generates Ana Regular preview, skips unprocessed JO
        $req = service('incomingrequest', null, false);
        $req->setMethod('get')->setGlobal('get', [
            'office_id' => (string) $this->officeId,
            'period'    => '2026-11',
        ]);
        $res  = $this->withRequest($req)->controller(Payslip::class)->execute('batchPrint');
        $body = $res->getBody();
        $this->assertStringContainsString('1 Payslip Generated', $body);
        $this->assertStringContainsString('Ana Regular', $body);
        $this->assertStringNotContainsString('Ben NoDtr', $body);
    }
}
