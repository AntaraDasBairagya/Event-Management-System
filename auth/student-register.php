<?php
/**
 * College Event Management System
 * Student Registration Page (MySQLi)
 */

$page_title = 'Student Registration';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth-check.php';

// If already logged in, redirect to respective dashboard
redirect_if_logged_in();

$errors = [];
$name = '';
$student_id = '';
$email = '';
$department = '';
$semester = '';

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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Verify CSRF
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Security token invalid or expired. Please submit again.';
    }

    $name = trim($_POST['name'] ?? '');
    $student_id = trim($_POST['student_id'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $semester = trim($_POST['semester'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // 2. Form Validations
    if (empty($name)) {
        $errors[] = 'Full Name is required.';
    }
    if (empty($student_id)) {
        $errors[] = 'Student ID / Roll Number is required.';
    }
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'A valid college Email Address is required.';
    }
    if (empty($department)) {
        $errors[] = 'Please select your department.';
    }
    if (empty($semester)) {
        $errors[] = 'Please select your current semester.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters long.';
    }
    if ($password !== $confirm_password) {
        $errors[] = 'Password and Confirm Password do not match.';
    }

    // 3. Check for duplicate email or student_id in users table using MySQLi
    if (empty($errors)) {
        try {
            // Check duplicate email
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            if ($stmt->get_result()->fetch_assoc()) {
                $errors[] = 'An account with this email address already exists. Please login.';
            }

            // Check duplicate student ID
            $stmt = $conn->prepare("SELECT id FROM users WHERE student_id = ? LIMIT 1");
            $stmt->bind_param("s", $student_id);
            $stmt->execute();
            if ($stmt->get_result()->fetch_assoc()) {
                $errors[] = 'A student account with this Student ID / Roll Number already exists.';
            }
        } catch (Exception $e) {
            $errors[] = 'Database validation error: ' . $e->getMessage();
        }
    }

    // 4. Create Student Account using MySQLi
    if (empty($errors)) {
        try {
            $hashed_password = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $conn->prepare("
                INSERT INTO users (name, student_id, email, department, semester, password, role) 
                VALUES (?, ?, ?, ?, ?, ?, 'student')
            ");
            $stmt->bind_param("ssssss", $name, $student_id, $email, $department, $semester, $hashed_password);
            $stmt->execute();

            set_flash('success', 'Registration successful! You can now sign in with your email and password.');
            header('Location: ' . url('auth/student-login.php'));
            exit;
        } catch (Exception $e) {
            $errors[] = 'Registration could not be completed: ' . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-7 col-md-9">
            <div class="card card-custom border-0 shadow-sm rounded-4 overflow-hidden">
                <div class="card-header bg-primary text-white p-4 text-center">
                    <div class="d-inline-flex p-3 bg-white bg-opacity-25 rounded-circle mb-2">
                        <i class="bi bi-mortarboard-fill fs-2 text-white"></i>
                    </div>
                    <h3 class="fw-bold mb-1">Student Registration</h3>
                    <p class="text-white-50 mb-0 small">Create your student account to register for college events and workshops</p>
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

                    <form action="<?php echo url('auth/student-register.php'); ?>" method="POST" class="validate-password-match">
                        <?php echo csrf_field(); ?>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="name" class="form-label">Full Name <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light text-muted"><i class="bi bi-person"></i></span>
                                    <input type="text" name="name" id="name" class="form-control" placeholder="e.g. John Doe" value="<?php echo e($name); ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="student_id" class="form-label">Student ID / Roll Number <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light text-muted"><i class="bi bi-card-text"></i></span>
                                    <input type="text" name="student_id" id="student_id" class="form-control" placeholder="e.g. CS2024-001" value="<?php echo e($student_id); ?>" required>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label">Email Address <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="bi bi-envelope"></i></span>
                                <input type="email" name="email" id="email" class="form-control" placeholder="student@college.edu" value="<?php echo e($email); ?>" required>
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
                                                <option value="<?php echo e($dept); ?>" <?php echo $department === $dept ? 'selected' : ''; ?>>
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
                                    <option value="">-- Select Semester --</option>
                                    <?php foreach ($semesters_list as $sem): ?>
                                        <option value="<?php echo e($sem); ?>" <?php echo $semester === $sem ? 'selected' : ''; ?>>
                                            <?php echo e($sem); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light text-muted"><i class="bi bi-lock"></i></span>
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

                        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold shadow-sm mb-3">
                            <i class="bi bi-person-check-fill me-1"></i> Complete Student Registration
                        </button>

                        <div class="text-center pt-2 border-top">
                            <p class="text-muted small mb-1">Already registered as a student?</p>
                            <a href="<?php echo url('auth/student-login.php'); ?>" class="fw-semibold text-primary">Sign in to Student Portal</a>
                        </div>
                        <div class="text-center mt-2">
                            <a href="<?php echo url('auth/admin-login.php'); ?>" class="text-muted small text-decoration-none">
                                <i class="bi bi-shield-lock me-1"></i> Administrator? Access Admin Portal
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
