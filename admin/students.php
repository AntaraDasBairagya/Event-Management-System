<?php
/**
 * College Event Management System
 * Admin: Student Management (MySQLi)
 *
 * Lists all registered student accounts, supports search & department filtering,
 * displays participation statistics, and allows removing student accounts.
 */

$page_title = 'Manage Students';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth-check.php';

// Ensure administrator access
require_admin();

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_student') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('danger', 'Invalid security token. Please try again.');
        header('Location: ' . url('admin/students.php'));
        exit;
    }

    $target_id = (int)($_POST['user_id'] ?? 0);
    if ($target_id <= 0) {
        set_flash('danger', 'Invalid student account selected.');
        header('Location: ' . url('admin/students.php'));
        exit;
    }

    try {
        // Verify target user exists and has role = 'student' (never delete admins)
        $checkStmt = $conn->prepare("SELECT id, name, role FROM users WHERE id = ? AND role = 'student' LIMIT 1");
        $checkStmt->bind_param('i', $target_id);
        $checkStmt->execute();
        $target = $checkStmt->get_result()->fetch_assoc();

        if (!$target) {
            set_flash('danger', 'Student account not found or cannot be deleted.');
            header('Location: ' . url('admin/students.php'));
            exit;
        }

        $delStmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role = 'student'");
        $delStmt->bind_param('i', $target_id);
        $delStmt->execute();

        if ($delStmt->affected_rows > 0) {
            set_flash('success', "Student account '{$target['name']}' has been removed along with their registrations.");
        } else {
            set_flash('danger', 'Unable to remove student account.');
        }
    } catch (Exception $e) {
        set_flash('danger', 'Database error while removing student: ' . $e->getMessage());
    }

    header('Location: ' . url('admin/students.php'));
    exit;
}

// Handle GET Search and Department Filter
$search = trim($_GET['search'] ?? '');
$filter_department = trim($_GET['department'] ?? '');

try {
    // Summary statistics
    $res = $conn->query("SELECT COUNT(*) AS total FROM users WHERE role = 'student'");
    $total_students = (int)($res ? $res->fetch_assoc()['total'] : 0);

    $res = $conn->query("
        SELECT COUNT(DISTINCT r.user_id) AS total
        FROM registrations r
        JOIN users u ON r.user_id = u.id
        WHERE u.role = 'student' AND r.status = 'registered'
    ");
    $participating_students = (int)($res ? $res->fetch_assoc()['total'] : 0);

    $res = $conn->query("
        SELECT COUNT(*) AS total
        FROM registrations r
        JOIN users u ON r.user_id = u.id
        WHERE u.role = 'student' AND r.status = 'registered'
    ");
    $total_active_registrations = (int)($res ? $res->fetch_assoc()['total'] : 0);

    // Distinct departments for filter dropdown
    $deptRes = $conn->query("
        SELECT DISTINCT department
        FROM users
        WHERE role = 'student' AND department IS NOT NULL AND department != ''
        ORDER BY department ASC
    ");
    $departments_list = $deptRes ? $deptRes->fetch_all(MYSQLI_ASSOC) : [];

    // Filtered students query
    $sql = "
        SELECT
            u.id,
            u.name,
            u.student_id,
            u.email,
            u.department,
            u.semester,
            u.created_at,
            (SELECT COUNT(*) FROM registrations r WHERE r.user_id = u.id AND r.status = 'registered') AS active_registrations
        FROM users u
        WHERE u.role = 'student'
    ";
    $types = '';
    $params = [];

    if ($search !== '') {
        $sql .= " AND (u.name LIKE ? OR u.student_id LIKE ? OR u.email LIKE ?)";
        $term = "%{$search}%";
        $types .= 'sss';
        $params[] = $term;
        $params[] = $term;
        $params[] = $term;
    }

    if ($filter_department !== '') {
        $sql .= " AND u.department = ?";
        $types .= 's';
        $params[] = $filter_department;
    }

    $sql .= " ORDER BY u.created_at DESC, u.name ASC";

    $stmt = $conn->prepare($sql);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $students = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
} catch (Exception $e) {
    die("Database error loading students: " . $e->getMessage());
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
                    <h2 class="h3 fw-bold text-dark mb-1">Manage Students</h2>
                    <p class="text-muted small mb-0">View student accounts, track event participation and manage student access</p>
                </div>
            </div>
            <div>
                <a href="<?php echo url('admin/participants.php'); ?>" class="btn btn-outline-primary d-flex align-items-center gap-2 shadow-sm">
                    <i class="bi bi-people"></i>
                    <span>View All Registrations</span>
                </a>
            </div>
        </div>

        <?php echo get_flash(); ?>

        <!-- Summary Stat Cards -->
        <div class="row g-3 mb-4">
            <div class="col-xl-3 col-sm-6">
                <div class="stat-card">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="stat-label">Total Students</div>
                            <div class="stat-number"><?php echo $total_students; ?></div>
                        </div>
                        <div class="stat-icon bg-success bg-opacity-10 text-success">
                            <i class="bi bi-mortarboard"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-sm-6">
                <div class="stat-card">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="stat-label">Participating Students</div>
                            <div class="stat-number"><?php echo $participating_students; ?></div>
                        </div>
                        <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                            <i class="bi bi-person-check"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-sm-6">
                <div class="stat-card">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="stat-label">Total Active Registrations</div>
                            <div class="stat-number"><?php echo $total_active_registrations; ?></div>
                        </div>
                        <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                            <i class="bi bi-ticket-perforated"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-sm-6">
                <div class="stat-card">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="stat-label">Filtered Results</div>
                            <div class="stat-number"><?php echo count($students); ?></div>
                        </div>
                        <div class="stat-icon bg-info bg-opacity-10 text-info">
                            <i class="bi bi-funnel"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Search & Filter Card -->
        <div class="card card-custom mb-4">
            <div class="card-body p-3">
                <form method="GET" action="<?php echo url('admin/students.php'); ?>" class="row g-2 align-items-center">
                    <div class="col-lg-6 col-md-5">
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted"><i class="bi bi-search"></i></span>
                            <input type="text" name="search" class="form-control" placeholder="Search by name, student ID, or email..." value="<?php echo e($search); ?>">
                        </div>
                    </div>
                    <div class="col-lg-4 col-md-4">
                        <select name="department" class="form-select">
                            <option value="">All Departments</option>
                            <?php foreach ($departments_list as $deptRow): ?>
                                <?php $deptName = $deptRow['department']; ?>
                                <option value="<?php echo e($deptName); ?>" <?php echo $filter_department === $deptName ? 'selected' : ''; ?>>
                                    <?php echo e($deptName); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-lg-2 col-md-3 d-flex gap-2">
                        <button type="submit" class="btn btn-primary w-100">Filter</button>
                        <?php if ($search !== '' || $filter_department !== ''): ?>
                            <a href="<?php echo url('admin/students.php'); ?>" class="btn btn-outline-secondary" title="Reset Filters">
                                <i class="bi bi-x-circle"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <!-- Students Table -->
        <div class="card card-custom overflow-hidden">
            <div class="card-header bg-white border-bottom py-3 d-flex align-items-center justify-content-between">
                <h5 class="card-title mb-0 fw-bold">
                    Student Accounts: <span class="badge bg-primary rounded-pill"><?php echo count($students); ?></span>
                </h5>
            </div>
            <div class="table-responsive">
                <table class="table table-custom table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Student ID / Roll No</th>
                            <th>Email</th>
                            <th>Department</th>
                            <th>Semester</th>
                            <th>Registered Events</th>
                            <th>Account Created</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($students)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <i class="bi bi-mortarboard fs-1 d-block mb-2"></i>
                                    <h5>No Students Found</h5>
                                    <p class="small mb-0">No student accounts match your current search or department filter.</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($students as $student): ?>
                                <?php
                                $regSearchKey = !empty($student['student_id']) ? $student['student_id'] : $student['email'];
                                $viewRegUrl = url('admin/participants.php?search=' . urlencode($regSearchKey));
                                ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark"><?php echo e($student['name']); ?></div>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border"><?php echo e($student['student_id'] ?: 'N/A'); ?></span>
                                    </td>
                                    <td class="small text-muted"><?php echo e($student['email']); ?></td>
                                    <td class="small"><?php echo e($student['department'] ?: 'N/A'); ?></td>
                                    <td class="small"><?php echo e($student['semester'] ?: 'N/A'); ?></td>
                                    <td>
                                        <span class="badge <?php echo (int)$student['active_registrations'] > 0 ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-secondary-subtle text-secondary border'; ?> rounded-pill px-3 py-1">
                                            <?php echo (int)$student['active_registrations']; ?> active
                                        </span>
                                    </td>
                                    <td class="small text-muted"><?php echo format_date($student['created_at']); ?></td>
                                    <td class="text-end">
                                        <div class="d-inline-flex gap-1">
                                            <a href="<?php echo $viewRegUrl; ?>" class="btn btn-sm btn-outline-primary" title="View Registrations">
                                                <i class="bi bi-ticket-perforated me-1"></i>View Registrations
                                            </a>
                                            <a href="<?php echo url('admin/edit-student.php?id=' . (int)$student['id']); ?>" class="btn btn-sm btn-outline-secondary" title="Edit Student">
                                                <i class="bi bi-pencil me-1"></i>Edit
                                            </a>
                                            <form method="POST" action="<?php echo url('admin/students.php'); ?>" class="d-inline" onsubmit="return confirm('Are you sure you want to remove student <?php echo e(addslashes($student['name'])); ?>? This will permanently delete their account and all associated event registrations.');">
                                                <?php echo csrf_field(); ?>
                                                <input type="hidden" name="action" value="delete_student">
                                                <input type="hidden" name="user_id" value="<?php echo (int)$student['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Remove Student">
                                                    <i class="bi bi-trash me-1"></i>Remove Student
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
