<?php
/**
 * College Event Management System
 * Admin: Edit Student Account (MySQLi)
 *
 * Allows administrators to update a student's personal, academic,
 * and credential details.
 */

$page_title = 'Edit Student';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth-check.php';

// Ensure administrator access
require_admin();

$studentIdParam = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($studentIdParam <= 0) {
    set_flash('danger', 'Invalid student account selected.');
    header('Location: ' . url('admin/students.php'));
    exit;
}

// Fetch student record (only role = 'student', never edit admin accounts)
try {
    $stmt = $conn->prepare("SELECT id, name, student_id, email, department, semester, created_at FROM users WHERE id = ? AND role = 'student' LIMIT 1");
    $stmt->bind_param('i', $studentIdParam);
    $stmt->execute();
    $result = $stmt->get_result();
    $student = $result ? $result->fetch_assoc() : null;

    if (!$student) {
        set_flash('danger', 'Student account not found or cannot be edited.');
        header('Location: ' . url('admin/students.php'));
        exit;
    }
} catch (Exception $e) {
    die("Database error: " . $e->getMessage());
}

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

$all_departments = [];
foreach ($departments_grouped as $group_options) {
    foreach ($group_options as $dept_option) {
        $all_departments[] = $dept_option;
    }
}

$errors = [];
$name = $student['name'];
$student_id = $student['student_id'] ?? '';
$email = $student['email'];
$department = $student['department'] ?? '';
$semester = $student['semester'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Security token invalid or expired. Please submit again.';
    }

    $name = trim($_POST['name'] ?? '');
    $student_id = trim($_POST['student_id'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $semester = trim($_POST['semester'] ?? '');

    if ($name === '') {
        $errors[] = 'Full Name is required.';
    }
    if ($student_id === '') {
        $errors[] = 'Student ID / Roll Number is required.';
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid Email Address.';
    }
    if ($department === '' || !in_array($department, $all_departments, true)) {
        $errors[] = 'Please select a valid Department.';
    }
    if ($semester === '' || !in_array($semester, $semesters_list, true)) {
        $errors[] = 'Please select a valid Semester.';
    }

    // Check uniqueness for student_id and email against other users
    if (empty($errors)) {
        try {
            $dupIdStmt = $conn->prepare("SELECT id FROM users WHERE student_id = ? AND id != ? LIMIT 1");
            $dupIdStmt->bind_param('si', $student_id, $studentIdParam);
            $dupIdStmt->execute();
            if ($dupIdStmt->get_result()->fetch_assoc()) {
                $errors[] = 'Another account is already using this Student ID / Roll Number.';
            }

            $dupEmailStmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1");
            $dupEmailStmt->bind_param('si', $email, $studentIdParam);
            $dupEmailStmt->execute();
            if ($dupEmailStmt->get_result()->fetch_assoc()) {
                $errors[] = 'Another account is already using this Email Address.';
            }
        } catch (Exception $e) {
            $errors[] = 'Database validation error: ' . $e->getMessage();
        }
    }

    if (empty($errors)) {
        try {
            $upStmt = $conn->prepare("UPDATE users SET name = ?, student_id = ?, email = ?, department = ?, semester = ? WHERE id = ? AND role = 'student'");
            $upStmt->bind_param('sssssi', $name, $student_id, $email, $department, $semester, $studentIdParam);

            $upStmt->execute();

            set_flash('success', "Student account '{$name}' updated successfully.");
            header('Location: ' . url('admin/students.php'));
            exit;
        } catch (Exception $e) {
            $errors[] = 'Failed to update student account: ' . $e->getMessage();
        }
    }
}

$hide_footer = true;
require_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-container">
    <?php require_once __DIR__ . '/../includes/admin-sidebar.php'; ?>

    <main class="dashboard-content">
        <!-- Top header -->
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
            <div class="d-flex align-items-center gap-3">
                <button type="button" class="btn btn-outline-secondary d-lg-none" id="sidebarToggleBtn">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div>
                    <h2 class="h3 fw-bold text-dark mb-1">Edit Student Account</h2>
                    <p class="text-muted small mb-0">Update academic details, contact info, or reset password for <?php echo e($student['name']); ?></p>
                </div>
            </div>
            <div>
                <a href="<?php echo url('admin/students.php'); ?>" class="btn btn-outline-secondary d-flex align-items-center gap-2">
                    <i class="bi bi-arrow-left"></i>
                    <span>Back to Students</span>
                </a>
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

        <div class="card card-custom">
            <div class="card-header bg-white border-bottom py-3 d-flex align-items-center justify-content-between">
                <h5 class="card-title mb-0 fw-bold d-flex align-items-center gap-2">
                    <i class="bi bi-person-gear text-primary"></i> Student Account Details
                </h5>
                <span class="text-muted small">Registered on <?php echo format_date($student['created_at']); ?></span>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="<?php echo url('admin/edit-student.php?id=' . $studentIdParam); ?>">
                    <?php echo csrf_field(); ?>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="name" class="form-label">Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="name" class="form-control" value="<?php echo e($name); ?>" required>
                        </div>

                        <div class="col-md-6">
                            <label for="student_id" class="form-label">Student ID / Roll Number <span class="text-danger">*</span></label>
                            <input type="text" name="student_id" id="student_id" class="form-control" value="<?php echo e($student_id); ?>" required>
                        </div>

                        <div class="col-md-12">
                            <label for="email" class="form-label">Email Address <span class="text-danger">*</span></label>
                            <input type="email" name="email" id="email" class="form-control" value="<?php echo e($email); ?>" required>
                        </div>

                        <div class="col-md-7">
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

                        <div class="col-md-5">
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

                    <div class="mt-4 pt-3 border-top d-flex justify-content-end gap-2">
                        <a href="<?php echo url('admin/students.php'); ?>" class="btn btn-outline-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary px-4 fw-semibold shadow-sm">
                            <i class="bi bi-check-lg me-1"></i> Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
