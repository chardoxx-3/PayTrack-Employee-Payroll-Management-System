<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1">System Users</h4>
            <p class="text-muted small mb-0">Manage Administrator and Payroll Staff accounts. Remove accounts immediately when personnel leave the LGU.</p>
        </div>
        <button class="btn btn-primary btn-sm px-4 fw-bold" data-bs-toggle="modal" data-bs-target="#addUserModal">
            <i class="fas fa-user-plus me-1"></i> Register New User
        </button>
    </div>

    <div class="row">
        <?php foreach ($users as $user): $isSelf = ((int) $user['id'] === (int) ($current_userId ?? 0)); ?>
        <div class="col-md-4 mb-3">
            <div class="card border-0 shadow-sm h-100 p-3">
                <div class="d-flex align-items-center mb-3">
                    <div class="bg-light text-primary p-3 me-3 border">
                        <i class="fas fa-user-shield fa-lg"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-0">
                            <?= esc($user['name'] ?: $user['username']) ?>
                            <?php if ($isSelf): ?>
                                <span class="badge bg-secondary ms-1" style="font-size: 0.65rem;">YOU</span>
                            <?php endif; ?>
                        </h6>
                        <small class="text-muted">@<?= esc($user['username']) ?></small>
                    </div>
                </div>
                <div class="d-flex justify-content-between align-items-center mt-auto pt-2 border-top">
                    <span class="badge <?= $user['role'] === 'admin' ? 'bg-danger' : 'bg-primary' ?> px-3">
                        <?= esc(strtoupper($user['role'])) ?>
                    </span>
                    <div class="d-flex gap-1">
                        <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2"
                                onclick="openResetModal(<?= (int) $user['id'] ?>, '<?= esc($user['username'], 'js') ?>')"
                                title="Reset password">
                            <i class="fas fa-key"></i> Reset
                        </button>
                        <?php if (!$isSelf): ?>
                        <form action="/user/delete/<?= (int) $user['id'] ?>" method="post" class="d-inline"
                              onsubmit="return confirm('Remove account @<?= esc($user['username'], 'js') ?>? They will immediately lose access.');">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2" title="Remove user">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Add User Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content border-0 shadow" action="/user/register" method="post">
            <?= csrf_field() ?>
            <div class="modal-header border-0 pb-0">
                <h5 class="fw-bold">New User Registration</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label small fw-bold text-muted">FULL NAME</label>
                    <input type="text" name="name" class="form-control bg-light border-0" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold text-muted">USERNAME</label>
                    <input type="text" name="username" class="form-control bg-light border-0" minlength="3" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold text-muted">ROLE</label>
                    <select name="role" class="form-select bg-light border-0">
                        <option value="staff">Payroll Staff</option>
                        <option value="admin">Administrator</option>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-bold text-muted">PASSWORD (MIN. 8 CHARACTERS)</label>
                    <div class="input-group">
                        <input type="password" name="password" id="regPassword" class="form-control bg-light border-0" minlength="8" required>
                        <button type="button" class="btn btn-light border" onclick="togglePwd('regPassword', this)"><i class="fas fa-eye"></i></button>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary fw-bold">Save User</button>
            </div>
        </form>
    </div>
</div>

<!-- Reset Password Modal -->
<div class="modal fade" id="resetPasswordModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form id="resetPasswordForm" class="modal-content border-0 shadow" action="" method="post">
            <?= csrf_field() ?>
            <div class="modal-header border-0 pb-0">
                <h5 class="fw-bold"><i class="fas fa-key text-warning me-2"></i>Reset Password</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <p class="small text-muted mb-3">Set a new temporary password for <strong id="resetTargetUser"></strong>:</p>
                <div class="mb-2">
                    <label class="form-label small fw-bold text-muted">NEW PASSWORD (MIN. 8 CHARACTERS)</label>
                    <div class="input-group">
                        <input type="password" name="new_password" id="resetNewPassword" class="form-control" minlength="8" required>
                        <button type="button" class="btn btn-light border" onclick="togglePwd('resetNewPassword', this)"><i class="fas fa-eye"></i></button>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-warning text-dark fw-bold">Reset Password</button>
            </div>
        </form>
    </div>
</div>

<script>
function openResetModal(userId, username) {
    document.getElementById('resetPasswordForm').action = '/user/reset-password/' + userId;
    document.getElementById('resetTargetUser').textContent = '@' + username;
    document.getElementById('resetNewPassword').value = '';
    new bootstrap.Modal(document.getElementById('resetPasswordModal')).show();
}
function togglePwd(id, btn) {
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
