<?php

use App\Controllers\Auth;
use App\Controllers\Payroll;
use App\Controllers\User;
use App\Filters\AuthFilter;
use App\Libraries\PayrollCalculator;
use App\Models\AuditLogModel;
use App\Models\PayrollPeriodModel;
use App\Models\UserModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\ControllerTestTrait;
use CodeIgniter\Test\DatabaseTestTrait;

final class SecurityHardeningTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use ControllerTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';

    public function testAuthFilterIdleTimeoutAndNoStoreHeaders(): void
    {
        $filter   = new AuthFilter();
        $request  = service('incomingrequest', null, false);
        $response = service('response', null, false);

        // Fresh session passes before() and gets Cache-Control: no-store in after()
        session()->set(['id' => 1, 'username' => 'admin', 'role' => 'admin', 'isLoggedIn' => true, 'last_activity' => time()]);
        $this->assertNull($filter->before($request));

        $res = $filter->after($request, $response);
        $this->assertStringContainsString('no-store', strtolower((string) $res->getHeaderLine('Cache-Control')));
        $this->assertSame('no-cache', strtolower((string) $res->getHeaderLine('Pragma')));

        // Expired session (> 20 min idle) is destroyed and redirected to login
        session()->set(['id' => 1, 'username' => 'admin', 'role' => 'admin', 'isLoggedIn' => true, 'last_activity' => time() - 1300]);
        $redirect = $filter->before($request);
        $this->assertNotNull($redirect);
        $this->assertFalse((bool) session()->get('isLoggedIn'));
    }

    public function testLoginThrottleLocksAfterFiveFailuresAndLogsAudit(): void
    {
        $userModel = new UserModel();
        $userModel->insert([
            'username' => 'admin',
            'password' => password_hash('admin123', PASSWORD_DEFAULT),
            'name'     => 'Admin',
            'role'     => 'admin',
        ]);

        // Clear any prior throttle state
        cache()->clean();

        for ($i = 0; $i < 5; $i++) {
            $req = service('incomingrequest', null, false);
            $req->setMethod('post')->setGlobal('post', ['username' => 'admin', 'password' => 'wrongpass']);
            $this->withRequest($req)->controller(Auth::class)->execute('authenticate');
            $this->assertFalse((bool) session()->get('isLoggedIn'));
        }

        // 6th attempt even with CORRECT password must be blocked during lockout
        $req6 = service('incomingrequest', null, false);
        $req6->setMethod('post')->setGlobal('post', ['username' => 'admin', 'password' => 'admin123']);
        $this->withRequest($req6)->controller(Auth::class)->execute('authenticate');
        $this->assertFalse((bool) session()->get('isLoggedIn'));

        $actions = array_column((new AuditLogModel())->findAll(), 'action');
        $this->assertContains('auth.login_failed', $actions);
        $this->assertContains('auth.login_locked', $actions);

        // Once cache clears, valid login sets default-password flag and logs auth.login
        cache()->clean();
        $reqOk = service('incomingrequest', null, false);
        $reqOk->setMethod('post')->setGlobal('post', ['username' => 'admin', 'password' => 'admin123']);
        $this->withRequest($reqOk)->controller(Auth::class)->execute('authenticate');
        $this->assertTrue((bool) session()->get('isLoggedIn'));
        $this->assertTrue((bool) session()->get('using_default_password'));
    }

    public function testOnlyAdminCanUnlockPeriod(): void
    {
        $periodModel = new PayrollPeriodModel();
        $periodModel->lock('2026-11', 1, 'Closed');

        // Staff cannot unlock
        session()->set(['id' => 2, 'username' => 'staff', 'role' => 'staff', 'isLoggedIn' => true]);
        $staffReq = service('incomingrequest', null, false);
        $staffReq->setMethod('post')->setGlobal('post', ['period' => '2026-11', 'reason' => 'Try bypass']);
        $this->withRequest($staffReq)->controller(Payroll::class)->execute('unlock');
        $this->assertTrue($periodModel->isLocked('2026-11'));

        // Admin can unlock with reason recorded in audit log
        session()->set(['id' => 1, 'username' => 'admin', 'role' => 'admin', 'isLoggedIn' => true]);
        $adminReq = service('incomingrequest', null, false);
        $adminReq->setMethod('post')->setGlobal('post', ['period' => '2026-11', 'reason' => 'Correction approved']);
        $this->withRequest($adminReq)->controller(Payroll::class)->execute('unlock');
        $this->assertFalse($periodModel->isLocked('2026-11'));

        $audit = (new AuditLogModel())->where('action', 'payroll.unlock')->first();
        $this->assertNotNull($audit);
        $this->assertStringContainsString('Correction approved', (string) $audit['details']);
    }

    public function testUserLifecycleDeleteSelfGuardAndPasswordReset(): void
    {
        $userModel = new UserModel();
        $adminId   = (int) $userModel->insert([
            'username' => 'admin1',
            'password' => password_hash('AdminPass99', PASSWORD_DEFAULT),
            'name'     => 'Primary Admin',
            'role'     => 'admin',
        ]);
        $staffId = (int) $userModel->insert([
            'username' => 'clerk1',
            'password' => password_hash('OldPass123', PASSWORD_DEFAULT),
            'name'     => 'Payroll Clerk',
            'role'     => 'staff',
        ]);

        session()->set(['id' => $adminId, 'username' => 'admin1', 'role' => 'admin', 'isLoggedIn' => true]);

        // Admin cannot delete themselves
        $this->controller(User::class)->execute('delete', $adminId);
        $this->assertNotNull($userModel->find($adminId));

        // Reset password rejects < 8 chars, accepts >= 8 chars
        $shortReq = service('incomingrequest', null, false);
        $shortReq->setMethod('post')->setGlobal('post', ['new_password' => '1234567']);
        $this->withRequest($shortReq)->controller(User::class)->execute('resetPassword', $staffId);
        $this->assertTrue(password_verify('OldPass123', $userModel->find($staffId)['password']));

        $goodReq = service('incomingrequest', null, false);
        $goodReq->setMethod('post')->setGlobal('post', ['new_password' => 'NewStrong99']);
        $this->withRequest($goodReq)->controller(User::class)->execute('resetPassword', $staffId);
        $this->assertTrue(password_verify('NewStrong99', $userModel->find($staffId)['password']));

        // Admin can remove resigned staff account
        $this->controller(User::class)->execute('delete', $staffId);
        $this->assertNull($userModel->find($staffId));
    }

    public function testSpreadsheetFormulaInjectionSanitizer(): void
    {
        $this->assertSame("'=SUM(A1:A5)", PayrollCalculator::safeSpreadsheetText('=SUM(A1:A5)'));
        $this->assertSame("'+cmd|' /C calc'!A0", PayrollCalculator::safeSpreadsheetText("+cmd|' /C calc'!A0"));
        $this->assertSame("'-1+1", PayrollCalculator::safeSpreadsheetText('-1+1'));
        $this->assertSame("'@HYPERLINK", PayrollCalculator::safeSpreadsheetText('@HYPERLINK'));
        $this->assertSame('Juan Dela Cruz', PayrollCalculator::safeSpreadsheetText('Juan Dela Cruz'));
    }
}
