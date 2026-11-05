<?php
/**
 * College Event Management System
 * Admin: Participant Management (MySQLi)
 * 
 * Lists registered participants using SQL JOINs across users, events, and registrations.
 * Supports filtering by event, keyword search, and CSV export.
 */

$page_title = 'Registered Participants';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth-check.php';

// Require administrator privileges
require_admin();

$filter_event_id = isset($_GET['event_id']) ? (int)$_GET['event_id'] : 0;
$search = trim($_GET['search'] ?? '');
$is_export = isset($_GET['export']) && $_GET['export'] === 'csv';

// Fetch all events for the filter dropdown using MySQLi
try {
    $eventsRes = $conn->query("SELECT id, title, event_date FROM events ORDER BY event_date DESC");
    $all_events = $eventsRes ? $eventsRes->fetch_all(MYSQLI_ASSOC) : [];
} catch (Exception $e) {
    die("Database error: " . $e->getMessage());
}

// Build query with SQL JOIN
$sql = "
    SELECT 
        r.id AS registration_id,
        r.registration_date,
        r.status AS reg_status,
        u.id AS user_id,
        u.name AS student_name,
        u.student_id,
        u.email AS student_email,
        u.department,
        u.semester,
        e.id AS event_id,
        e.title AS event_title,
        e.event_date
    FROM registrations r
    JOIN users u ON r.user_id = u.id
    JOIN events e ON r.event_id = e.id
    WHERE 1=1
";
$types = "";
$params = [];

if ($filter_event_id > 0) {
    $sql .= " AND r.event_id = ?";
    $types .= "i";
    $params[] = $filter_event_id;
}

if (!empty($search)) {
    $sql .= " AND (u.name LIKE ? OR u.student_id LIKE ? OR u.email LIKE ? OR u.department LIKE ?)";
    $term = "%{$search}%";
    $types .= "ssss";
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
}

$sql .= " ORDER BY r.registration_date DESC";

try {
    $stmt = $conn->prepare($sql);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $participants = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
} catch (Exception $e) {
    die("Database error: " . $e->getMessage());
}

// 1. Handle CSV Export
if ($is_export) {
    $filename = "participants_export_" . date('Y-m-d_His') . ".csv";
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=' . $filename);
    $output = fopen('php://output', 'w');

    // Output header row
    fputcsv($output, [
        'Registration ID',
        'Student Name',
        'Student ID / Roll No',
        'Email Address',
        'Department',
        'Semester',
        'Event Title',
        'Event Date',
        'Registration Date',
        'Status'
    ]);

    foreach ($participants as $p) {
        fputcsv($output, [
            $p['registration_id'],
            $p['student_name'],
            $p['student_id'] ?? 'N/A',
            $p['student_email'],
            $p['department'] ?? 'N/A',
            $p['semester'] ?? 'N/A',
            $p['event_title'],
            $p['event_date'],
            $p['registration_date'],
            ucfirst($p['reg_status'])
        ]);
    }
    fclose($output);
    exit;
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
                    <h2 class="h3 fw-bold text-dark mb-1">Participant Management</h2>
                    <p class="text-muted small mb-0">View, search, filter and export all registered students for college events</p>
                </div>
            </div>
            <div class="d-flex gap-2">
                <!-- CSV Export Link -->
                <a href="<?php echo url('admin/participants.php?' . http_build_query(array_merge($_GET, ['export' => 'csv']))); ?>" class="btn btn-outline-success d-flex align-items-center gap-1 shadow-sm">
                    <i class="bi bi-file-earmark-spreadsheet"></i>
                    <span>Export to CSV</span>
                </a>
            </div>
        </div>

        <?php echo get_flash(); ?>

        <!-- Filter Card -->
        <div class="card card-custom mb-4">
            <div class="card-body p-3">
                <form method="GET" action="<?php echo url('admin/participants.php'); ?>" class="row g-2 align-items-center">
                    <div class="col-lg-5 col-md-4">
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted"><i class="bi bi-search"></i></span>
                            <input type="text" name="search" class="form-control" placeholder="Search by student name, roll number, department..." value="<?php echo e($search); ?>">
                        </div>
                    </div>
                    <div class="col-lg-5 col-md-5">
                        <select name="event_id" class="form-select">
                            <option value="0">All College Events</option>
                            <?php foreach ($all_events as $ev): ?>
                                <option value="<?php echo (int)$ev['id']; ?>" <?php echo $filter_event_id === (int)$ev['id'] ? 'selected' : ''; ?>>
                                    <?php echo e($ev['title']); ?> (<?php echo format_date($ev['event_date']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-lg-2 col-md-3 d-flex gap-2">
                        <button type="submit" class="btn btn-primary w-100">Filter</button>
                        <?php if ($filter_event_id > 0 || !empty($search)): ?>
                            <a href="<?php echo url('admin/participants.php'); ?>" class="btn btn-outline-secondary" title="Reset Filters">
                                <i class="bi bi-x-circle"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <!-- Participants Table -->
        <div class="card card-custom overflow-hidden">
            <div class="card-header bg-white border-bottom py-3 d-flex align-items-center justify-content-between">
                <h5 class="card-title mb-0 fw-bold">
                    Registered Participants: <span class="badge bg-primary rounded-pill"><?php echo count($participants); ?></span>
                </h5>
                <?php if ($filter_event_id > 0): ?>
                    <span class="badge bg-light text-dark border">
                        Filtered by event ID: #<?php echo $filter_event_id; ?>
                    </span>
                <?php endif; ?>
            </div>
            <div class="table-responsive">
                <table class="table table-custom table-hover align-middle">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Student Name</th>
                            <th>Student ID / Roll No</th>
                            <th>Email Address</th>
                            <th>Department &amp; Semester</th>
                            <th>Registered Event</th>
                            <th>Registration Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($participants)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <i class="bi bi-people fs-1 d-block mb-2"></i>
                                    <h5>No Participants Found</h5>
                                    <p class="small mb-0">No student registrations match your current filter criteria.</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php $counter = 1; ?>
                            <?php foreach ($participants as $p): ?>
                                <tr>
                                    <td class="text-muted small"><?php echo $counter++; ?></td>
                                    <td>
                                        <div class="fw-bold text-dark"><?php echo e($p['student_name']); ?></div>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border font-monospace">
                                            <?php echo e($p['student_id'] ?? 'N/A'); ?>
                                        </span>
                                    </td>
                                    <td class="small">
                                        <a href="mailto:<?php echo e($p['student_email']); ?>" class="text-decoration-none">
                                            <?php echo e($p['student_email']); ?>
                                        </a>
                                    </td>
                                    <td class="small">
                                        <div class="fw-medium text-dark"><?php echo e($p['department'] ?? 'General'); ?></div>
                                        <div class="text-muted small"><?php echo e($p['semester'] ?? ''); ?></div>
                                    </td>
                                    <td>
                                        <a href="<?php echo url('admin/participants.php?event_id=' . $p['event_id']); ?>" class="text-primary text-decoration-none fw-medium small">
                                            <?php echo e($p['event_title']); ?>
                                        </a>
                                    </td>
                                    <td class="small text-muted">
                                        <?php echo format_date($p['registration_date']); ?>
                                    </td>
                                    <td>
                                        <?php echo get_status_badge($p['reg_status']); ?>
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
