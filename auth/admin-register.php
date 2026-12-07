<?php
/**
 * College Event Management System
 * Admin Registration Page (MySQLi)
 */

$page_title = 'Admin Registration';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth-check.php';

// If already logged in, redirect to respective dashboard
redirect_if_logged_in();

$errors = [];
$name = '';
$email = '';
$college_id = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Verify CSRF Token
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Security token invalid or expired. Please submit the form again.';
    }

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $college_id = trim($_POST['college_id'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $admin_code = trim($_POST['admin_code'] ?? '');

    // 2. Validate Fields
    if (empty($name)) {
        $errors[] = 'Full Name is required.';
    }

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'A valid Email Address is required.';
    }

    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters long.';
    }

    if ($password !== $confirm_password) {
        $errors[] = 'Password and Confirm Password do not match.';
    }

    // 3. Verify Secret Admin Registration Code
    if ($admin_code !== ADMIN_REG_CODE) {
        $errors[] = 'Invalid Admin Registration Code. Please provide the authorized administrative code.';
    }

    // 4. Check for duplicate email in database using MySQLi
    if (empty($errors)) {
        try {
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($res->fetch_assoc()) {
                $errors[] = 'An account with this email address already exists. Please login instead.';
            }
        } catch (Exception $e) {
            $errors[] = 'Database query failed: ' . $e->getMessage();
        }
    }

    // 5. Register Admin
    if (empty($errors)) {
        try {
            $hashed_password = password_hash($password, PASSWORD_BCRYPT);
            $college_id_val = !empty($college_id) ? $college_id : null;
            $stmt = $conn->prepare("
                INSERT INTO users (name, student_id, email, password, role) 
                VALUES (?, ?, ?, ?, 'admin')
            ");
            $stmt->bind_param("ssss", $name, $college_id_val, $email, $hashed_password);
            $stmt->execute();

            set_flash('success', 'Administrator account created successfully! Please sign in with your credentials.');
            header('Location: ' . url('auth/admin-login.php'));
            exit;
        } catch (Exception $e) {
            $errors[] = 'Registration failed. Database error: ' . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-6 col-md-8">
            <div class="card card-custom border-0 shadow-sm rounded-4 overflow-hidden">
                <div class="card-header bg-dark text-white p-4 text-center">
                    <div class="d-inline-flex p-3 bg-danger bg-opacity-25 rounded-circle text-danger mb-2">
                        <i class="bi bi-shield-lock-fill fs-2 text-white"></i>
                    </div>
                    <h3 class="fw-bold mb-1">Administrator Registration</h3>
                    <p class="text-white-50 mb-0 small">Create an administrative account to manage college events</p>
                </div>

                <div class="card-body p-4 p-md-5">
                    <?php echo get_flash(); ?>

                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger shadow-sm">
                            <ul class="mb-0 ps-3">
                                <?php foreach ($errors as $error): ?>
                                    <li><?php echo e($error); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form action="<?php echo url('auth/admin-register.php'); ?>" method="POST" class="validate-password-match">
                        <?php echo csrf_field(); ?>

                        <div class="mb-3">
                            <label for="name" class="form-label">Full Name <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="bi bi-person"></i></span>
                                <input type="text" name="name" id="name" class="form-control" placeholder="Dr. John Smith" value="<?php echo e($name); ?>" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label">Email Address <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="bi bi-envelope"></i></span>
                                <input type="email" name="email" id="email" class="form-control" placeholder="admin@college.edu" value="<?php echo e($email); ?>" required>
                            </div>
                            <small class="text-muted">Must be an authorized college administrative email.</small>
                        </div>

                        <div class="mb-3">
                            <label for="college_id" class="form-label">College Employee / Faculty ID <span class="text-muted small">(Optional)</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="bi bi-card-heading"></i></span>
                                <input type="text" name="college_id" id="college_id" class="form-control" placeholder="EMP-2026-09" value="<?php echo e($college_id); ?>">
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light text-muted"><i class="bi bi-key"></i></span>
                                    <input type="password" name="password" id="password" class="form-control" placeholder="Min 6 characters" minlength="6" required>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="confirm_password" class="form-label">Confirm Password <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light text-muted"><i class="bi bi-check2-circle"></i></span>
                                    <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="Repeat password" minlength="6" required>
                                </div>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="admin_code" class="form-label">Admin Registration Code <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-danger"><i class="bi bi-shield-check"></i></span>
                                <input type="password" name="admin_code" id="admin_code" class="form-control" placeholder="Enter authorization code" required>
                            </div>
                            <small class="text-muted">
                                <i class="bi bi-info-circle me-1"></i> Default academic demo key: <code>CAMPUS_ADMIN_2026</code>
                            </small>
                        </div>

                        <button type="submit" class="btn btn-danger w-100 py-2 fw-semibold shadow-sm mb-3">
                            <i class="bi bi-person-check-fill me-1"></i> Register as Administrator
                        </button>

                        <div class="text-center pt-2 border-top">
                            <p class="text-muted small mb-1">Already registered as Admin?</p>
                            <a href="<?php echo url('auth/admin-login.php'); ?>" class="fw-semibold text-danger">Sign in to Admin Portal</a>
                        </div>
                        <div class="text-center mt-2">
                            <a href="<?php echo url('auth/student-register.php'); ?>" class="text-muted small text-decoration-none">
                                <i class="bi bi-mortarboard me-1"></i> Are you a student? Click here to register
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
