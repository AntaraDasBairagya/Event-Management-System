<?php
/**
 * College Event Management System
 * Student: My Profile & Password Management (MySQLi)
 */

$page_title = 'My Profile';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth-check.php';

// Require student login
require_student();

$user = get_logged_user();
$student_id_val = (int)$user['id'];

$departments_grouped = [
    "Bachelor's Degree Programs (UG)" => [
        'BCA - Bachelor of Computer Applications',
        'B.Tech / B.E - Computer Science & Engineering',
        'B.Tech / B.E - Information Technology',
        'B.Tech / B.E - Electronics & Communication',
        'B.Tech / B.E - Mechanical Engineering',
        'B.Tech / B.E - Civil Engineering',
        'BBA - Bachelor of Business Administration',
        'B.Com - Bachelor of Commerce',
        'B.Sc - Bachelor of Science',
        'B.A - Bachelor of Arts & Humanities'
    ],
    "Master's Degree Programs (PG)" => [
        'MCA - Master of Computer Applications',
        'M.Tech / M.E - Computer Science & Engineering',
        'M.Tech / M.E - Information Technology',
        'MBA - Master of Business Administration',
        'M.Com - Master of Commerce',
        'M.Sc - Master of Science',
        'M.A - Master of Arts & Humanities'
    ]
];

$semesters_list = [
    'Semester 1', 'Semester 2', 'Semester 3', 'Semester 4',
    'Semester 5', 'Semester 6', 'Semester 7', 'Semester 8'
];

$errors = [];
$success = '';

// Fetch fresh user record using MySQLi
try {
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
    $stmt->bind_param("i", $student_id_val);
    $stmt->execute();
    $result = $stmt->get_result();
    $student = $result ? $result->fetch_assoc() : null;
} catch (Exception $e) {
    die("Database error: " . $e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Verify CSRF
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Security token invalid. Please submit again.';
    }

    $action = $_POST['action'] ?? '';

    // Handle Profile Details Update using MySQLi
    if ($action === 'update_profile') {
        $name = trim($_POST['name'] ?? '');
        $department = trim($_POST['department'] ?? '');
        $semester = trim($_POST['semester'] ?? '');

        if (empty($name)) {
            $errors[] = 'Full Name is required.';
        }
        if (empty($department)) {
            $errors[] = 'Department is required.';
        }
        if (empty($semester)) {
            $errors[] = 'Semester is required.';
        }

        if (empty($errors)) {
            try {
                $upStmt = $conn->prepare("UPDATE users SET name = ?, department = ?, semester = ? WHERE id = ?");
                $upStmt->bind_param("sssi", $name, $department, $semester, $student_id_val);
                $upStmt->execute();

                // Update session
                $_SESSION['name'] = $name;
                $_SESSION['department'] = $department;
                $_SESSION['semester'] = $semester;

                $student['name'] = $name;
                $student['department'] = $department;
                $student['semester'] = $semester;

                set_flash('success', 'Profile details updated successfully!');
                header('Location: ' . url('student/profile.php'));
                exit;
            } catch (Exception $e) {
                $errors[] = 'Update failed: ' . $e->getMessage();
            }
        }
    }

    // Handle Password Change using MySQLi
    if ($action === 'change_password') {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if (empty($current_password)) {
            $errors[] = 'Current password is required.';
        }
        if (strlen($new_password) < 6) {
            $errors[] = 'New password must be at least 6 characters long.';
        }
        if ($new_password !== $confirm_password) {
            $errors[] = 'New password and Confirm Password do not match.';
        }

        if (empty($errors)) {
            if (!password_verify($current_password, $student['password'])) {
                $errors[] = 'Incorrect current password. Please verify and try again.';
            } else {
                try {
                    $new_hash = password_hash($new_password, PASSWORD_BCRYPT);
                    $upPass = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                    $upPass->bind_param("si", $new_hash, $student_id_val);
                    $upPass->execute();

                    set_flash('success', 'Password changed successfully! You can use it on your next login.');
                    header('Location: ' . url('student/profile.php'));
                    exit;
                } catch (Exception $e) {
                    $errors[] = 'Password update failed: ' . $e->getMessage();
                }
            }
        }
    }
}

$hide_footer = true;
require_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-container">
    <?php require_once __DIR__ . '/../includes/student-sidebar.php'; ?>

    <main class="dashboard-content">
        <!-- Top Title Bar -->
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div class="d-flex align-items-center gap-3">
                <button type="button" class="btn btn-outline-secondary d-lg-none" id="sidebarToggleBtn">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div>
                    <h2 class="h3 fw-bold text-dark mb-1">My Student Profile</h2>
                    <p class="text-muted small mb-0">Manage your student account information and security credentials</p>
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

        <div class="row g-4">
            <!-- Left: Profile Details Form -->
            <div class="col-lg-7">
                <div class="card card-custom h-100">
                    <div class="card-header bg-white border-bottom py-3">
                        <h5 class="card-title mb-0 fw-bold d-flex align-items-center gap-2">
                            <i class="bi bi-person-badge text-primary"></i> Personal &amp; Academic Details
                        </h5>
                    </div>
                    <div class="card-body p-4">
                        <form action="<?php echo url('student/profile.php'); ?>" method="POST">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="update_profile">

                            <div class="mb-3">
                                <label for="name" class="form-label">Full Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" id="name" class="form-control" value="<?php echo e($student['name']); ?>" required>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Student ID / Roll No</label>
                                    <input type="text" class="form-control bg-light" value="<?php echo e($student['student_id'] ?? 'N/A'); ?>" readonly>
                                    <small class="text-muted">Unique ID assigned upon registration.</small>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Email Address</label>
                                    <input type="email" class="form-control bg-light" value="<?php echo e($student['email']); ?>" readonly>
                                    <small class="text-muted">Primary login identifier.</small>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-7 mb-3">
                                    <label for="department" class="form-label">Department <span class="text-danger">*</span></label>
                                    <select name="department" id="department" class="form-select" required>
                                        <option value="">-- Select Department / Degree --</option>
                                        <?php foreach ($departments_grouped as $group_label => $dept_options): ?>
                                            <optgroup label="<?php echo e($group_label); ?>">
                                                <?php foreach ($dept_options as $dept): ?>
                                                    <option value="<?php echo e($dept); ?>" <?php echo $student['department'] === $dept ? 'selected' : ''; ?>>
                                                        <?php echo e($dept); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </optgroup>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-5 mb-3">
                                    <label for="semester" class="form-label">Semester <span class="text-danger">*</span></label>
                                    <select name="semester" id="semester" class="form-select" required>
                                        <?php foreach ($semesters_list as $sem): ?>
                                            <option value="<?php echo e($sem); ?>" <?php echo $student['semester'] === $sem ? 'selected' : ''; ?>>
                                                <?php echo e($sem); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="mt-4 pt-2 border-top d-flex justify-content-end">
                                <button type="submit" class="btn btn-primary px-4 fw-semibold shadow-sm">
                                    <i class="bi bi-check-lg me-1"></i> Save Changes
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Right: Change Password Card -->
            <div class="col-lg-5">
                <div class="card card-custom h-100">
                    <div class="card-header bg-white border-bottom py-3">
                        <h5 class="card-title mb-0 fw-bold d-flex align-items-center gap-2">
                            <i class="bi bi-shield-lock text-primary"></i> Change Password
                        </h5>
                    </div>
                    <div class="card-body p-4">
                        <form action="<?php echo url('student/profile.php'); ?>" method="POST" class="validate-password-match">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="change_password">

                            <div class="mb-3">
                                <label for="current_password" class="form-label">Current Password <span class="text-danger">*</span></label>
                                <input type="password" name="current_password" id="current_password" class="form-control" placeholder="Enter current password" required>
                            </div>

                            <div class="mb-3">
                                <label for="password" class="form-label">New Password <span class="text-danger">*</span></label>
                                <input type="password" name="new_password" id="password" class="form-control" placeholder="Min 6 characters" minlength="6" required>
                            </div>

                            <div class="mb-4">
                                <label for="confirm_password" class="form-label">Confirm New Password <span class="text-danger">*</span></label>
                                <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="Re-type new password" minlength="6" required>
                            </div>

                            <div class="mt-4 pt-2 border-top">
                                <button type="submit" class="btn btn-outline-danger w-100 fw-semibold">
                                    <i class="bi bi-key me-1"></i> Update Password
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
