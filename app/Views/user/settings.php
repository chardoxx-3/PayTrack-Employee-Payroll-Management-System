<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-4">Account Settings</h5>
                    
                    <form action="/user/update_password" method="post">
                        <?= csrf_field() ?>
                        <div class="mb-4">
                            <label class="form-label text-muted small fw-bold">CURRENT PASSWORD</label>
                            <div class="input-group">
                                <input type="password" name="old_password" id="old_password" class="form-control border-light shadow-sm" required>
                                <button type="button" class="btn btn-light border" onclick="toggleSettingsPwd('old_password', this)"><i class="fas fa-eye"></i></button>
                            </div>
                        </div>
                        <hr class="text-muted">
                        <div class="mb-3">
                            <label class="form-label text-muted small fw-bold">NEW PASSWORD (MIN. 8 CHARACTERS)</label>
                            <div class="input-group">
                                <input type="password" name="new_password" id="new_password" class="form-control border-light shadow-sm" minlength="8" required>
                                <button type="button" class="btn btn-light border" onclick="toggleSettingsPwd('new_password', this)"><i class="fas fa-eye"></i></button>
                            </div>
                        </div>
                        <div class="mb-4">
                            <label class="form-label text-muted small fw-bold">CONFIRM NEW PASSWORD</label>
                            <div class="input-group">
                                <input type="password" name="confirm_password" id="confirm_password" class="form-control border-light shadow-sm" minlength="8" required>
                                <button type="button" class="btn btn-light border" onclick="toggleSettingsPwd('confirm_password', this)"><i class="fas fa-eye"></i></button>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary px-4 fw-bold">Update Account Security</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3"><i class="fas fa-server text-primary me-2"></i>System Deployment Status</h5>
                    <p class="text-muted small">Configured to operate seamlessly both on municipal local intranet (offline) and online cloud hosting.</p>
                    
                    <div class="list-group list-group-flush border rounded">
                        <div class="list-group-item d-flex justify-content-between align-items-center">
                            <span class="small fw-bold">Operating Environment</span>
                            <span class="badge bg-success"><i class="fas fa-check-circle me-1"></i>Offline / Online Hybrid Ready</span>
                        </div>
                        <div class="list-group-item d-flex justify-content-between align-items-center">
                            <span class="small fw-bold">Base System URL</span>
                            <span class="small font-monospace text-muted"><?= base_url() ?></span>
                        </div>
                        <div class="list-group-item d-flex justify-content-between align-items-center">
                            <span class="small fw-bold">Database Persistence</span>
                            <span class="badge bg-info text-dark">Snapshot &amp; Backup Enabled</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
function toggleSettingsPwd(id, btn) {
    const inp = document.getElementById(id);
    if (!inp) return;
    inp.type = inp.type === 'password' ? 'text' : 'password';
    const icon = btn.querySelector('i');
    if (icon) {
        icon.classList.toggle('fa-eye');
        icon.classList.toggle('fa-eye-slash');
    }
}
</script>
<?= $this->endSection() ?>