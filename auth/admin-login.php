<?php
/**
 * College Event Management System
 * Admin Login Page (MySQLi)
 */

$page_title = 'Admin Login';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth-check.php';

// Redirect if already logged in
redirect_if_logged_in();

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Verify CSRF
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Security token invalid or expired. Please submit again.';
    }

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // 2. Validate Fields
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid administrative email address.';
    }
    if (empty($password)) {
        $errors[] = 'Please enter your password.';
    }

    // 3. Authenticate Admin using MySQLi
    if (empty($errors)) {
        try {
            $stmt = $conn->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result->fetch_assoc();

            if ($user && password_verify($password, $user['password'])) {
                // Check if account role is strictly admin
                if ($user['role'] !== 'admin') {
                    $errors[] = 'Access restricted: This account belongs to a Student. Please use the Student Login portal.';
                } else {
                    // Regenerate session ID for session fixation security
                    session_regenerate_id(true);

                    // Set session variables
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['name'] = $user['name'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['role'] = $user['role'];
                    $_SESSION['student_id'] = $user['student_id'];
                    $_SESSION['department'] = $user['department'];
                    $_SESSION['semester'] = $user['semester'];

                    set_flash('success', 'Welcome back, ' . $user['name'] . '! Logged in as Administrator.');
                    header('Location: ' . url('admin/dashboard.php'));
                    exit;
                }
            } else {
                $errors[] = 'Invalid email address or password. Please try again.';
            }
        } catch (Exception $e) {
            $errors[] = 'Authentication failed due to database error: ' . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-5 col-md-7">
            <div class="card card-custom border-0 shadow-sm rounded-4 overflow-hidden">
                <div class="card-header bg-dark text-white p-4 text-center">
                    <div class="d-inline-flex p-3 bg-danger bg-opacity-25 rounded-circle text-danger mb-2">
                        <i class="bi bi-shield-lock-fill fs-2 text-white"></i>
                    </div>
                    <h3 class="fw-bold mb-1">Admin Portal</h3>
                    <p class="text-white-50 mb-0 small">Sign in to manage events, participants and schedules</p>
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

                    <form action="<?php echo url('auth/admin-login.php'); ?>" method="POST">
                        <?php echo csrf_field(); ?>

                        <div class="mb-3">
                            <label for="email" class="form-label">Admin Email Address</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="bi bi-envelope"></i></span>
                                <input type="email" name="email" id="email" class="form-control" placeholder="admin@college.edu" value="<?php echo e($email); ?>" required autofocus>
                            </div>
                        </div>

                        <div class="mb-4">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label for="password" class="form-label mb-0">Password</label>
                            </div>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="bi bi-lock"></i></span>
                                <input type="password" name="password" id="password" class="form-control" placeholder="Enter password" required>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-danger w-100 py-2 fw-semibold shadow-sm mb-3">
                            <i class="bi bi-box-arrow-in-right me-1"></i> Sign In to Admin Panel
                        </button>

                        <div class="alert alert-light border small text-muted mb-3 py-2">
                            <i class="bi bi-shield-check text-danger me-1"></i>
                            Admin registration requires code: <code>CAMPUS_ADMIN_2026</code>
                        </div>

                        <div class="text-center pt-2 border-top">
                            <p class="text-muted small mb-1">Need an administrator account?</p>
                            <a href="<?php echo url('auth/admin-register.php'); ?>" class="fw-semibold text-danger">Register as Administrator</a>
                        </div>
                        <div class="text-center mt-2">
                            <a href="<?php echo url('auth/student-login.php'); ?>" class="text-muted small text-decoration-none">
                                <i class="bi bi-mortarboard me-1"></i> Are you a student? Click here for Student Login
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
