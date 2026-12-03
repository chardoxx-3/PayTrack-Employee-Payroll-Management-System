<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= csrf_hash() ?>">
    <meta name="csrf-header" content="<?= csrf_header() ?>">
    <link rel="icon" type="image/x-icon" href="<?= base_url('favicon.ico') ?>">
    <title>PMS | Payroll Management System</title>
    <!-- Bundled Offline Assets (zero external CDN requests) -->
    <link rel="stylesheet" href="<?= base_url('assets/vendor/fontawesome/css/all.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/vendor/bootstrap/bootstrap.min.css') ?>">

    <style>
        :root {
            --navy-900: #0b1f3a;
            --navy-800: #0f2a4a;
            --navy-700: #12305c;
            --navy-600: #1d3f66;
            --navy-500: #2b5a8f;
            --navy-subtle: #eef3f9;
            --ink: #1a2233;
            --ink-soft: #6b7a90;
            --paper: #f6f8fb;
            --line: #dde4ee;
            --gold: #c9a227;
            --sidebar-bg: #0b1f3a;
            --sidebar-bg-2: #12305c;
            --bg-light: #f6f8fb;
            --bs-primary: #0f2a4a;
            --bs-primary-rgb: 15, 42, 74;
            --bs-primary-dark: #12305c;
            --bs-primary-darker: #0b1f3a;
        }

        body { font-family: 'IBM Plex Sans', 'Segoe UI', system-ui, -apple-system, sans-serif; background-color: var(--bg-light); color: var(--ink); }

        /* Sharp edges across the system */
        .card, .card-header, .card-footer, .btn, .form-control, .form-select,
        .input-group-text, .modal-content, .dropdown-menu, .badge, .alert,
        .breadcrumb, .navbar, .table, .modal-header, .modal-footer, .modal-body {
            border-radius: 0 !important;
        }

        /* Sidebar Styles */
        #sidebar {
            background: linear-gradient(180deg, var(--sidebar-bg) 0%, var(--sidebar-bg-2) 100%);
            min-height: 100vh;
            height: 100vh;
            width: 260px;
            overflow-y: auto;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1040;
            transition: transform 0.25s ease;
        }

        #sidebar .brand-row {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 24px 22px 20px;
        }

        #sidebar .brand-seal {
            width: 44px;
            height: 44px;
            flex-shrink: 0;
            overflow: hidden;
        }

        #sidebar .brand-seal img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        #sidebar .brand-text h4 {
            font-family: 'IBM Plex Sans', sans-serif;
            font-weight: 600;
            font-size: 1.05rem;
            color: #fff;
            margin-bottom: 0;
            line-height: 1.1;
        }

        #sidebar .brand-text h4 span { color: var(--gold); }

        #sidebar .brand-text small {
            color: #9db4d0;
            font-size: 0.7rem;
            letter-spacing: 0.04em;
        }

        #sidebar .nav-link {
            color: #9db4d0;
            padding: 12px 25px;
            font-weight: 500;
            font-size: 0.92rem;
            border-left: 4px solid transparent;
        }

        #sidebar .nav-link i { width: 25px; color: #6f8db1; }

        #sidebar .nav-link:hover, #sidebar .nav-link.active {
            color: #fff;
            background: rgba(255, 255, 255, 0.06);
            border-left-color: var(--gold);
        }

        #sidebar .nav-link:hover i, #sidebar .nav-link.active i { color: var(--gold); }

        #sidebar hr { border-color: rgba(255, 255, 255, 0.12); }

        #sidebar .nav-link.text-danger { color: #e0876b !important; }
        #sidebar .nav-link.text-danger:hover { background: rgba(217, 100, 107, 0.1); border-left-color: #d9646b; }

        /* Content Wrapper */
        #content {
            margin-left: 260px;
            width: calc(100% - 260px);
            transition: margin-left 0.25s ease, width 0.25s ease;
        }

        body.sidebar-collapsed #sidebar {
            transform: translateX(-260px);
        }

        body.sidebar-collapsed #content {
            margin-left: 0;
            width: 100%;
        }

        .navbar {
            background: var(--paper);
            border-bottom: 1px solid var(--line);
        }

        .navbar .navbar-text {
            font-family: 'IBM Plex Sans', sans-serif;
            font-weight: 500;
        }

        .navbar .btn-light {
            background: #fff;
            border: 1px solid var(--line);
            color: var(--navy-700);
        }

        .navbar .btn-light:hover { background: var(--navy-subtle); }

        .breadcrumb { font-size: 0.85rem; }

        /* Confidential Privacy Mask (blurs salaries, totals, ATM numbers on screen) */
        body.privacy-masked .num-cell,
        body.privacy-masked .sensitive-value,
        body.privacy-masked .money-format,
        body.privacy-masked #net_pay_display {
            filter: blur(6px);
            user-select: none;
            transition: filter 0.15s ease;
        }

        @media (max-width: 768px) {
            #sidebar { transform: translateX(-260px); }
            body.sidebar-open #sidebar { transform: translateX(0); }
            #content { margin-left: 0; width: 100%; }
        }
    </style>
</head>
<body>
<script>
    if (window.innerWidth > 768 && localStorage.getItem('paytrack_sidebar_collapsed') === '1') {
        document.body.classList.add('sidebar-collapsed');
    }
    if (localStorage.getItem('paytrack_privacy_masked') === '1') {
        document.body.classList.add('privacy-masked');
    }
</script>

<div class="d-flex">
    <!-- Sidebar -->
    <nav id="sidebar">
        <div class="brand-row">
            <div class="brand-seal"><img src="<?= base_url('mahinoglgu.png') ?>" alt="LGU Mahinog Logo"></div>
            <div class="brand-text">
                <h4>PMS <span>Admin</span></h4>
                <small>Payroll Management System</small>
            </div>
        </div>
        <div class="nav flex-column">
            <a href="/dashboard" class="nav-link <?= url_is('dashboard*') ? 'active' : '' ?>"><i class="fas fa-chart-pie"></i> Dashboard</a>
            <a href="/employee" class="nav-link <?= url_is('employee*') ? 'active' : '' ?>"><i class="fas fa-user-tie"></i> Employees</a>
            <a href="/payroll" class="nav-link <?= url_is('payroll*') ? 'active' : '' ?>"><i class="fas fa-wallet"></i> Payroll</a>
            <a href="/dtr" class="nav-link <?= url_is('dtr*') ? 'active' : '' ?>"><i class="fas fa-clock"></i> JO DTR</a>
            <a href="/deduction" class="nav-link <?= url_is('deduction*') ? 'active' : '' ?>"><i class="fas fa-sliders-h"></i> Deductions</a>
            <a href="/payslip" class="nav-link <?= url_is('payslip*') ? 'active' : '' ?>"><i class="fas fa-receipt"></i> Payslips</a>
            <a href="/report" class="nav-link <?= url_is('report*') ? 'active' : '' ?>"><i class="fas fa-file-alt"></i> Reports</a>
            <hr class="mx-3">
            <?php if (session()->get('role') === 'admin'): ?>
                <a href="/settings" class="nav-link <?= url_is('settings*') ? 'active' : '' ?>"><i class="fas fa-landmark"></i> LGU Settings</a>
                <a href="/backup" class="nav-link <?= url_is('backup*') ? 'active' : '' ?>"><i class="fas fa-database"></i> Backup &amp; Restore</a>
                <a href="/audit" class="nav-link <?= url_is('audit*') ? 'active' : '' ?>"><i class="fas fa-clipboard-list"></i> Audit Trail</a>
                <a href="/user" class="nav-link <?= url_is('user') || url_is('user/register*') ? 'active' : '' ?>"><i class="fas fa-users-cog"></i> User Management</a>
            <?php endif; ?>
            <form id="logoutForm" action="/auth/logout" method="post" class="mt-5">
                <?= csrf_field() ?>
                <button type="submit" class="nav-link text-danger bg-transparent border-0 w-100 text-start">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </button>
            </form>
        </div>
    </nav>

    <!-- Main Content -->
    <main id="content">
        <!-- Top Navbar -->
        <nav class="navbar navbar-expand-lg px-4 py-3 sticky-top">
            <div class="container-fluid">
                <div class="d-flex align-items-center">
                    <button type="button" id="sidebarToggle" class="btn btn-light btn-sm me-3 px-2 py-1" title="Toggle Navigation Menu" aria-label="Toggle Navigation Menu">
                        <i class="fas fa-bars"></i>
                    </button>
                    <span class="navbar-text text-dark fw-medium">Welcome back, <?= esc(session()->get('username')) ?></span>
                    <span class="badge <?= session()->get('role') === 'admin' ? 'bg-danger' : 'bg-primary' ?> ms-2" style="font-size: 0.68rem;">
                        <?= esc(strtoupper((string) session()->get('role'))) ?>
                    </span>
                </div>
                <div class="ms-auto d-flex align-items-center gap-2">
                    <button type="button" id="privacyToggle" class="btn btn-light btn-sm px-2 py-1" title="Blur confidential salary &amp; ATM amounts on screen">
                        <i class="fas fa-eye-slash me-1"></i><span class="d-none d-sm-inline" id="privacyLabel">Privacy</span>
                    </button>
                    <a href="/user/settings" class="btn btn-light btn-sm p-2" title="Account Settings"><i class="fas fa-cog"></i></a>
                </div>
            </div>
        </nav>

        <div class="p-4">
            <?php if (session()->get('using_default_password')): ?>
                <div class="alert alert-warning shadow-sm border-0 mb-4 d-flex justify-content-between align-items-center" role="alert">
                    <div>
                        <i class="fas fa-shield-alt me-2"></i>
                        <strong>Security Notice:</strong> You are signed in with the default administrator password. Please change it immediately to protect confidential payroll data.
                    </div>
                    <a href="/user/settings" class="btn btn-warning btn-sm fw-bold text-dark ms-3 text-nowrap">Change Password</a>
                </div>
            <?php endif; ?>
            <?php if (session()->getFlashdata('success')): ?>
                <div class="alert alert-success alert-dismissible fade show mb-4 shadow-sm border-0" role="alert">
                    <i class="fas fa-check-circle me-2"></i><?= esc(session()->getFlashdata('success')) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
            <?php if (session()->getFlashdata('error')): ?>
                <div class="alert alert-danger alert-dismissible fade show mb-4 shadow-sm border-0" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i><?= esc(session()->getFlashdata('error')) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
            <?php if (session()->getFlashdata('errors')): ?>
                <div class="alert alert-danger alert-dismissible fade show mb-4 shadow-sm border-0" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <?php 
                        $errs = session()->getFlashdata('errors');
                        echo is_array($errs) ? implode('<br>', array_map('esc', $errs)) : esc($errs);
                    ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
            <?= $this->renderSection('content') ?>
        </div>
    </main>
</div>

<!-- Idle Timeout Warning Modal -->
<div class="modal fade" id="idleTimeoutModal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-warning text-dark">
                <h6 class="modal-title fw-bold"><i class="fas fa-clock me-2"></i>Session Expiring Due to Inactivity</h6>
            </div>
            <div class="modal-body">
                <p class="small mb-0">
                    For confidentiality, PayTrack will automatically sign you out in <strong id="idleCountdown">60</strong> second(s).
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" id="idleLogoutNow" class="btn btn-outline-danger btn-sm">Sign Out Now</button>
                <button type="button" id="idleStayBtn" class="btn btn-primary btn-sm fw-bold">Stay Signed In</button>
            </div>
        </div>
    </div>
</div>

<script src="<?= base_url('assets/vendor/bootstrap/bootstrap.bundle.min.js') ?>"></script>
<script>
    (function () {
        // Sidebar toggle
        const toggleBtn = document.getElementById('sidebarToggle');
        if (toggleBtn) {
            toggleBtn.addEventListener('click', function (e) {
                e.stopPropagation();
                if (window.innerWidth <= 768) {
                    document.body.classList.toggle('sidebar-open');
                } else {
                    const collapsed = document.body.classList.toggle('sidebar-collapsed');
                    localStorage.setItem('paytrack_sidebar_collapsed', collapsed ? '1' : '0');
                }
            });
            document.getElementById('content')?.addEventListener('click', function () {
                if (window.innerWidth <= 768) {
                    document.body.classList.remove('sidebar-open');
                }
            });
        }

        // Confidential Privacy Mask toggle
        const privacyBtn = document.getElementById('privacyToggle');
        const privacyLabel = document.getElementById('privacyLabel');
        function syncPrivacyBtn() {
            const masked = document.body.classList.contains('privacy-masked');
            if (privacyBtn) {
                privacyBtn.classList.toggle('btn-warning', masked);
                privacyBtn.classList.toggle('btn-light', !masked);
                const icon = privacyBtn.querySelector('i');
                if (icon) {
                    icon.className = masked ? 'fas fa-eye me-1' : 'fas fa-eye-slash me-1';
                }
                if (privacyLabel) {
                    privacyLabel.textContent = masked ? 'Unmask' : 'Privacy';
                }
            }
        }
        syncPrivacyBtn();
        privacyBtn?.addEventListener('click', function () {
            const masked = document.body.classList.toggle('privacy-masked');
            localStorage.setItem('paytrack_privacy_masked', masked ? '1' : '0');
            syncPrivacyBtn();
        });

        // Auto-dismiss success alerts after 5 seconds (keep error/warning alerts visible)
        document.querySelectorAll('.alert-success.alert-dismissible').forEach(function (el) {
            setTimeout(function () {
                try { bootstrap.Alert.getOrCreateInstance(el).close(); } catch (e) { el.remove(); }
            }, 5000);
        });

        // Prevent accidental double-submits on heavy POST forms
        document.querySelectorAll('form[data-loading="true"]').forEach(function (form) {
            form.addEventListener('submit', function () {
                const btn = form.querySelector('button[type="submit"]');
                if (btn && !btn.disabled) {
                    btn.disabled = true;
                    btn.dataset.origHtml = btn.innerHTML;
                    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Working...';
                }
            });
        });

        // 20-minute inactivity auto-lock (warns at 19 minutes)
        const WARN_MS = 19 * 60 * 1000;
        let warnTimer = null;
        let countTimer = null;
        let remaining = 60;
        const modalEl = document.getElementById('idleTimeoutModal');
        const countdownEl = document.getElementById('idleCountdown');
        let idleModal = null;

        function resetIdleTimer() {
            if (modalEl && modalEl.classList.contains('show')) return;
            clearTimeout(warnTimer);
            warnTimer = setTimeout(showIdleWarning, WARN_MS);
        }

        function showIdleWarning() {
            if (!modalEl || typeof bootstrap === 'undefined') return;
            remaining = 60;
            if (countdownEl) countdownEl.textContent = String(remaining);
            idleModal = bootstrap.Modal.getOrCreateInstance(modalEl);
            idleModal.show();
            clearInterval(countTimer);
            countTimer = setInterval(function () {
                remaining--;
                if (countdownEl) countdownEl.textContent = String(Math.max(0, remaining));
                if (remaining <= 0) {
                    clearInterval(countTimer);
                    document.getElementById('logoutForm')?.submit();
                }
            }, 1000);
        }

        document.getElementById('idleStayBtn')?.addEventListener('click', function () {
            clearInterval(countTimer);
            idleModal?.hide();
            fetch('/user/settings', { method: 'HEAD', credentials: 'same-origin' }).catch(function () {});
            resetIdleTimer();
        });
        document.getElementById('idleLogoutNow')?.addEventListener('click', function () {
            clearInterval(countTimer);
            document.getElementById('logoutForm')?.submit();
        });

        ['click', 'keydown', 'scroll'].forEach(function (ev) {
            document.addEventListener(ev, resetIdleTimer, { passive: true });
        });
        resetIdleTimer();
    })();
</script>
</body>
</html>