<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<div class="container py-4">
    <h4 class="fw-bold mb-4"><i class="fas fa-receipt me-2 text-primary"></i>Payslips</h4>
    <div class="row g-4">
        <!-- Individual Payslip Lookup -->
        <div class="col-lg-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-dark text-white">
                    <h6 class="mb-0 fw-bold"><i class="fas fa-user me-2"></i>Individual Employee Payslip</h6>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label for="emp_filter" class="form-label fw-bold small text-muted">QUICK FILTER EMPLOYEE</label>
                        <input type="text" id="emp_filter" class="form-control form-control-sm" placeholder="Type name or ID to narrow list...">
                    </div>
                    <div class="mb-3">
                        <label for="indiv_emp_id" class="form-label fw-bold small text-muted">SELECT EMPLOYEE</label>
                        <select id="indiv_emp_id" class="form-select" size="6">
                            <?php foreach ($employees ?? [] as $emp): ?>
                                <option value="<?= $emp['id'] ?>">
                                    <?= esc($emp['full_name']) ?> (<?= esc($emp['employee_id']) ?><?= !empty($emp['office_name']) ? ' · ' . esc($emp['office_name']) : '' ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="indiv_period" class="form-label fw-bold small text-muted">PAYROLL PERIOD</label>
                        <input type="month" id="indiv_period" class="form-control" value="<?= date('Y-m') ?>">
                    </div>
                    <div class="d-grid">
                        <button type="button" id="printIndivBtn" class="btn btn-success fw-bold">
                            <i class="fas fa-print me-2"></i>Open Individual Payslip
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Batch Print by Office -->
        <div class="col-lg-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-primary text-white">
                    <h6 class="mb-0 fw-bold"><i class="fas fa-layer-group me-2"></i>Batch Print by Office</h6>
                </div>
                <div class="card-body d-flex flex-column">
                    <form action="/payslip/batchPrint" method="get" target="_blank" class="needs-validation flex-grow-1 d-flex flex-column" novalidate>
                        <div class="mb-3">
                            <label for="office_id" class="form-label fw-bold small text-muted">OFFICE</label>
                            <select name="office_id" id="office_id" class="form-select">
                                <option value="">All Offices</option>
                                <?php foreach ($offices as $office): ?>
                                    <option value="<?= $office['id'] ?>"><?= esc($office['office_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="period" class="form-label fw-bold small text-muted">PAYROLL PERIOD</label>
                            <input type="month" name="period" id="period" class="form-control" value="<?= date('Y-m') ?>" required>
                            <div class="invalid-feedback">Please select a valid period.</div>
                        </div>

                        <div class="mt-auto d-grid">
                            <button type="submit" class="btn btn-primary fw-bold">
                                <i class="fas fa-print me-2"></i>Generate Batch Payslips
                            </button>
                        </div>
                    </form>
                    <div class="mt-3 text-muted small">
                        <i class="fas fa-info-circle me-1"></i> Generates printable payslips for all processed employees in the selected office and period.
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    'use strict';
    const filterInput = document.getElementById('emp_filter');
    const empSelect   = document.getElementById('indiv_emp_id');
    const allOptions  = empSelect ? Array.from(empSelect.options) : [];

    if (filterInput && empSelect) {
        filterInput.addEventListener('input', function() {
            const q = this.value.trim().toLowerCase();
            empSelect.innerHTML = '';
            allOptions.forEach(opt => {
                if (!q || opt.textContent.toLowerCase().includes(q)) {
                    empSelect.appendChild(opt);
                }
            });
            if (empSelect.options.length > 0 && empSelect.selectedIndex < 0) {
                empSelect.selectedIndex = 0;
            }
        });
    }

    document.getElementById('printIndivBtn')?.addEventListener('click', function() {
        const empId  = empSelect?.value;
        const period = document.getElementById('indiv_period')?.value || '';
        if (!empId) {
            alert('Please select an employee first.');
            return;
        }
        window.open('/payslip/individual/' + encodeURIComponent(empId) + '?period=' + encodeURIComponent(period), '_blank');
    });

    document.querySelectorAll('.needs-validation').forEach(form => {
        form.addEventListener('submit', event => {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        }, false);
    });
})();
</script>
<?= $this->endSection() ?>
