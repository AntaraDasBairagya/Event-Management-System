<?php
/**
 * College Event Management System
 * Admin: My Profile, Avatar & Password Management (MySQLi)
 */

$page_title = 'Admin Profile';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth-check.php';

// Require administrator login
require_admin();

$user = get_logged_user();
$admin_id_val = (int)$user['id'];

$errors = [];

// Fetch fresh admin record
try {
    $stmt = $conn->prepare("SELECT id, name, student_id, email, role, avatar_type, created_at, password, (avatar IS NOT NULL AND OCTET_LENGTH(avatar) > 0) AS has_avatar FROM users WHERE id = ? AND role = 'admin' LIMIT 1");
    $stmt->bind_param("i", $admin_id_val);
    $stmt->execute();
    $admin = $stmt->get_result()->fetch_assoc();
    if (!$admin) {
        set_flash('danger', 'Administrator account not found.');
        header('Location: ' . url('admin/dashboard.php'));
        exit;
    }
} catch (Exception $e) {
    die("Database error: " . $e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Security token invalid. Please submit again.';
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'remove_avatar' && empty($errors)) {
        try {
            $rmStmt = $conn->prepare("UPDATE users SET avatar = NULL, avatar_type = NULL WHERE id = ? AND role = 'admin'");
            $rmStmt->bind_param("i", $admin_id_val);
            $rmStmt->execute();
            set_flash('info', 'Profile picture removed.');
            header('Location: ' . url('admin/profile.php'));
            exit;
        } catch (Exception $e) {
            $errors[] = 'Unable to remove profile picture: ' . $e->getMessage();
        }
    }

    if ($action === 'update_profile' && empty($errors)) {
        $name = trim($_POST['name'] ?? '');
        $college_id = trim($_POST['student_id'] ?? '');

        if ($name === '') {
            $errors[] = 'Full Name is required.';
        }

        if (empty($errors) && $college_id !== '') {
            $dupStmt = $conn->prepare("SELECT id FROM users WHERE student_id = ? AND id != ? LIMIT 1");
            $dupStmt->bind_param("si", $college_id, $admin_id_val);
            $dupStmt->execute();
            if ($dupStmt->get_result()->fetch_assoc()) {
                $errors[] = 'That Faculty / Employee ID is already assigned to another account.';
            }
        }

        $avatarUpload = ['data' => null, 'type' => null, 'error' => null];
        if (empty($errors) && isset($_FILES['avatar'])) {
            $avatarUpload = process_avatar_upload($_FILES['avatar']);
            if ($avatarUpload['error'] !== null) {
                $errors[] = $avatarUpload['error'];
            }
        }

        if (empty($errors)) {
            try {
                $college_id_val = $college_id !== '' ? $college_id : null;
                if ($avatarUpload['data'] !== null) {
                    $null = null;
                    $upStmt = $conn->prepare("UPDATE users SET name = ?, student_id = ?, avatar = ?, avatar_type = ? WHERE id = ? AND role = 'admin'");
                    $upStmt->bind_param("ssbsi", $name, $college_id_val, $null, $avatarUpload['type'], $admin_id_val);
                    $upStmt->send_long_data(2, $avatarUpload['data']);
                    $upStmt->execute();
                } else {
                    $upStmt = $conn->prepare("UPDATE users SET name = ?, student_id = ? WHERE id = ? AND role = 'admin'");
                    $upStmt->bind_param("ssi", $name, $college_id_val, $admin_id_val);
                    $upStmt->execute();
                }

                $_SESSION['name'] = $name;
                $_SESSION['student_id'] = $college_id_val;

                set_flash('success', 'Administrator profile updated successfully!');
                header('Location: ' . url('admin/profile.php'));
                exit;
            } catch (Exception $e) {
                $errors[] = 'Update failed: ' . $e->getMessage();
            }
        }
    }

    if ($action === 'change_password' && empty($errors)) {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if ($current_password === '') {
            $errors[] = 'Current password is required.';
        } elseif (!password_verify($current_password, $admin['password'])) {
            $errors[] = 'Incorrect current password.';
        }

        if (strlen($new_password) < 6) {
            $errors[] = 'New password must be at least 6 characters long.';
        }
        if ($new_password !== $confirm_password) {
            $errors[] = 'New password and Confirm Password do not match.';
        }

        if (empty($errors)) {
            try {
                $new_hash = password_hash($new_password, PASSWORD_BCRYPT);
                $upPass = $conn->prepare("UPDATE users SET password = ? WHERE id = ? AND role = 'admin'");
                $upPass->bind_param("si", $new_hash, $admin_id_val);
                $upPass->execute();

                set_flash('success', 'Password changed successfully!');
                header('Location: ' . url('admin/profile.php'));
                exit;
            } catch (Exception $e) {
                $errors[] = 'Password update failed: ' . $e->getMessage();
            }
        }
    }
}

$hide_footer = true;
require_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-container">
    <?php require_once __DIR__ . '/../includes/admin-sidebar.php'; ?>

    <main class="dashboard-content">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div class="d-flex align-items-center gap-3">
                <button type="button" class="btn btn-outline-secondary d-lg-none" id="sidebarToggleBtn">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div>
                    <h2 class="h3 font-serif fw-bold text-dark mb-1">Administrator Profile</h2>
                    <p class="text-muted small mb-0">Manage your profile picture, account details, and security</p>
                </div>
            </div>
        </div>

        <?php echo get_flash(); ?>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger shadow-sm">
                <ul class="mb-0 ps-3">
                    <?php foreach ($errors as $err): ?>
                        <li><?php echo e($err); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <!-- Modern Profile Hero Card -->
        <div class="card card-custom overflow-hidden mb-4">
            <div class="profile-hero-cover is-admin"></div>
            <div class="card-body px-4 pb-4 pt-0">
                <div class="d-flex flex-wrap align-items-end justify-content-between gap-3">
                    <div class="d-flex flex-wrap align-items-end gap-3">
                        <div class="profile-avatar-wrapper">
                            <img src="<?php echo url('get-user-avatar.php?id=' . $admin_id_val . '&t=' . time()); ?>" alt="Profile Picture" class="profile-avatar-img" id="avatarPreviewImg">
                            <label for="avatarInput" class="profile-camera-btn" title="Change Profile Picture">
                                <i class="bi bi-camera-fill small"></i>
                            </label>
                        </div>
                        <div class="pt-2">
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                <h3 class="h4 font-serif fw-bold text-dark mb-0"><?php echo e($admin['name']); ?></h3>
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle">
                                    <i class="bi bi-shield-lock-fill me-1"></i>Administrator
                                </span>
                            </div>
                            <div class="text-muted small d-flex flex-wrap gap-3">
                                <span><i class="bi bi-envelope me-1"></i><?php echo e($admin['email']); ?></span>
                                <?php if (!empty($admin['student_id'])): ?>
                                    <span><i class="bi bi-person-vcard me-1"></i><?php echo e($admin['student_id']); ?></span>
                                <?php endif; ?>
                                <span><i class="bi bi-calendar3 me-1"></i>Joined <?php echo format_date($admin['created_at']); ?></span>
                            </div>
                        </div>
                    </div>

                    <?php if (!empty($admin['has_avatar'])): ?>
                        <form action="<?php echo url('admin/profile.php'); ?>" method="POST" onsubmit="return confirm('Remove your current profile picture?');">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="remove_avatar">
                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                <i class="bi bi-trash me-1"></i>Remove Photo
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-7">
                <div class="card card-custom h-100">
                    <div class="card-header bg-white border-bottom py-3">
                        <h5 class="card-title mb-0 fw-bold d-flex align-items-center gap-2">
                            <i class="bi bi-person-badge text-primary"></i> Edit Profile &amp; Photo
                        </h5>
                    </div>
                    <div class="card-body p-4">
                        <form action="<?php echo url('admin/profile.php'); ?>" method="POST" enctype="multipart/form-data">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="update_profile">
                            <input type="file" name="avatar" id="avatarInput" class="d-none" accept="image/jpeg,image/png,image/webp">

                            <div class="mb-3">
                                <label for="name" class="form-label">Full Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" id="name" class="form-control" value="<?php echo e($admin['name']); ?>" required>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="student_id" class="form-label">Faculty / Employee ID</label>
                                    <input type="text" name="student_id" id="student_id" class="form-control" placeholder="e.g. EMP-2026-01" value="<?php echo e($admin['student_id'] ?? ''); ?>">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Email Address</label>
                                    <input type="email" class="form-control bg-light" value="<?php echo e($admin['email']); ?>" readonly>
                                </div>
                            </div>

                            <div class="mt-4 pt-3 border-top d-flex justify-content-end">
                                <button type="submit" class="btn btn-primary px-4 fw-semibold shadow-sm">
                                    <i class="bi bi-check-lg me-1"></i> Save Changes
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card card-custom h-100">
                    <div class="card-header bg-white border-bottom py-3">
                        <h5 class="card-title mb-0 fw-bold d-flex align-items-center gap-2">
                            <i class="bi bi-shield-lock text-danger"></i> Security &amp; Password
                        </h5>
                    </div>
                    <div class="card-body p-4">
                        <form action="<?php echo url('admin/profile.php'); ?>" method="POST">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="change_password">

                            <div class="mb-3">
                                <label for="current_password" class="form-label">Current Password <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="password" name="current_password" id="current_password" class="form-control" required>
                                    <button class="btn btn-outline-secondary toggle-password-btn" type="button" data-target="current_password" aria-label="Show password">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="new_password" class="form-label">New Password <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="password" name="new_password" id="new_password" class="form-control" minlength="6" required>
                                    <button class="btn btn-outline-secondary toggle-password-btn" type="button" data-target="new_password" aria-label="Show password">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="mb-4">
                                <label for="confirm_password" class="form-label">Confirm New Password <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="password" name="confirm_password" id="confirm_password" class="form-control" minlength="6" required>
                                    <button class="btn btn-outline-secondary toggle-password-btn" type="button" data-target="confirm_password" aria-label="Show password">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-danger w-100 fw-semibold shadow-sm">
                                <i class="bi bi-key me-1"></i> Update Password
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
