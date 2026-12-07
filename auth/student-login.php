<?php
/**
 * College Event Management System
 * Student Login Page (MySQLi)
 */

$page_title = 'Student Login';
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
        $errors[] = 'Please enter a valid student email address.';
    }
    if (empty($password)) {
        $errors[] = 'Please enter your password.';
    }

    // 3. Authenticate Student using MySQLi
    if (empty($errors)) {
        try {
            $stmt = $conn->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result->fetch_assoc();

            if ($user && password_verify($password, $user['password'])) {
                // Check if account role is strictly student
                if ($user['role'] !== 'student') {
                    $errors[] = 'Access restricted: This account belongs to an Administrator. Please use the Admin Login portal.';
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

                    set_flash('success', 'Welcome back, ' . $user['name'] . '!');
                    header('Location: ' . url('student/dashboard.php'));
                    exit;
                }
            } else {
                $errors[] = 'Invalid email address or password. Please verify and try again.';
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
                <div class="card-header bg-primary text-white p-4 text-center">
                    <div class="d-inline-flex p-3 bg-white bg-opacity-25 rounded-circle mb-2">
                        <i class="bi bi-mortarboard-fill fs-2 text-white"></i>
                    </div>
                    <h3 class="fw-bold mb-1">Student Portal</h3>
                    <p class="text-white-50 mb-0 small">Sign in to register for upcoming college events</p>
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

                    <form action="<?php echo url('auth/student-login.php'); ?>" method="POST">
                        <?php echo csrf_field(); ?>

                        <div class="mb-3">
                            <label for="email" class="form-label">Student Email Address</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="bi bi-envelope"></i></span>
                                <input type="email" name="email" id="email" class="form-control" placeholder="student@college.edu" value="<?php echo e($email); ?>" required autofocus>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="password" class="form-label">Password</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="bi bi-lock"></i></span>
                                <input type="password" name="password" id="password" class="form-control" placeholder="Enter your password" required>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold shadow-sm mb-3">
                            <i class="bi bi-box-arrow-in-right me-1"></i> Sign In to Student Portal
                        </button>

                        <div class="alert alert-light border small text-muted mb-3 py-2">
                            <i class="bi bi-info-circle-fill text-primary me-1"></i>
                            Use your registered college student email and password to sign in.
                        </div>

                        <div class="text-center pt-2 border-top">
                            <p class="text-muted small mb-1">New student? Don't have an account?</p>
                            <a href="<?php echo url('auth/student-register.php'); ?>" class="fw-semibold text-primary">Create a Student Account</a>
                        </div>
                        <div class="text-center mt-2">
                            <a href="<?php echo url('auth/admin-login.php'); ?>" class="text-muted small text-decoration-none">
                                <i class="bi bi-shield-lock me-1"></i> College Administrator? Sign In Here
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
