<?php
/**
 * College Event Management System
 * Admin: Event Participant Spreadsheet View (MySQLi)
 *
 * Displays a dedicated, Excel-style sequential roster for a single event.
 */

$page_title = 'Event Participant Sheet';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth-check.php';

require_admin();

$eventId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($eventId <= 0) {
    set_flash('danger', 'Invalid event selected.');
    header('Location: ' . url('admin/events.php'));
    exit;
}

try {
    $evStmt = $conn->prepare("SELECT id, title, category, event_date, start_time, end_time, venue, max_participants, status FROM events WHERE id = ? LIMIT 1");
    $evStmt->bind_param("i", $eventId);
    $evStmt->execute();
    $event = $evStmt->get_result()->fetch_assoc();

    if (!$event) {
        set_flash('danger', 'Event not found.');
        header('Location: ' . url('admin/events.php'));
        exit;
    }

    $pStmt = $conn->prepare("
        SELECT
            r.id AS registration_id,
            r.registration_date,
            r.status AS reg_status,
            u.name AS student_name,
            u.student_id,
            u.email AS student_email,
            u.department,
            u.semester
        FROM registrations r
        JOIN users u ON r.user_id = u.id
        WHERE r.event_id = ?
        ORDER BY r.registration_date ASC, r.id ASC
    ");
    $pStmt->bind_param("i", $eventId);
    $pStmt->execute();
    $participants = $pStmt->get_result()->fetch_all(MYSQLI_ASSOC);
} catch (Exception $e) {
    die("Database error loading participant sheet: " . $e->getMessage());
}

$activeCount = 0;
foreach ($participants as $row) {
    if (($row['reg_status'] ?? '') === 'registered') {
        $activeCount++;
    }
}

if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    $slug = preg_replace('/[^a-zA-Z0-9_-]+/', '_', $event['title']);
    $filename = trim($slug, '_') . "_participants_" . date('Y-m-d') . ".xls";
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    echo "\xEF\xBB\xBF";
    echo '<table border="1" cellspacing="0" cellpadding="6">'
        . '<tr><th colspan="8" style="font-size:16px;font-weight:bold;text-align:left;background-color:#14213d;color:#ffffff;">' . e($event['title']) . '</th></tr>'
        . '<tr><td colspan="8" style="font-size:12px;text-align:left;background-color:#f3efe8;">'
        . 'Category: ' . e($event['category'])
        . ' | Date: ' . e(format_date($event['event_date'])) . ' ' . e(format_time($event['start_time']))
        . ' | Venue: ' . e($event['venue'])
        . ' | Active Seats: ' . $activeCount . ' / ' . (int)$event['max_participants']
        . '</td></tr>'
        . '<tr><td colspan="8"></td></tr>'
        . '<tr style="font-weight:bold;background-color:#e6e0d4;">'
        . '<th>#</th><th>Student Name</th><th>Roll No / Student ID</th><th>Email Address</th>'
        . '<th>Department</th><th>Semester</th><th>Registered On</th><th>Status</th>'
        . '</tr>';
    $seq = 1;
    foreach ($participants as $p) {
        $statusLabel = ($p['reg_status'] ?? '') === 'registered' ? 'Registered' : 'Withdrawn';
        $regOn = format_date($p['registration_date']) . ' ' . date('h:i A', strtotime($p['registration_date']));
        echo '<tr>'
            . '<td>' . $seq++ . '</td>'
            . '<td>' . e($p['student_name']) . '</td>'
            . '<td>' . e($p['student_id'] ?? 'N/A') . '</td>'
            . '<td>' . e($p['student_email']) . '</td>'
            . '<td>' . e($p['department'] ?? 'N/A') . '</td>'
            . '<td>' . e($p['semester'] ?? 'N/A') . '</td>'
            . '<td>' . e($regOn) . '</td>'
            . '<td>' . e($statusLabel) . '</td>'
            . '</tr>';
    }
    echo '</table>';
    exit;
}

$hide_footer = true;
require_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-container">
    <?php require_once __DIR__ . '/../includes/admin-sidebar.php'; ?>

    <main class="dashboard-content">
        <!-- Top Header -->
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
            <div class="d-flex align-items-center gap-3">
                <button type="button" class="btn btn-outline-secondary d-lg-none" id="sidebarToggleBtn">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div>
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                        <a href="<?php echo url('student/event-details.php?id=' . $eventId); ?>" class="btn btn-sm btn-outline-secondary d-print-none">
                            <i class="bi bi-arrow-left me-1"></i>Back to Event
                        </a>
                        <?php echo get_category_badge($event['category']); ?>
                        <?php echo get_status_badge($event['status']); ?>
                    </div>
                    <h2 class="h3 font-serif fw-bold text-dark mb-1"><?php echo e($event['title']); ?></h2>
                    <p class="text-muted small mb-0">
                        <i class="bi bi-calendar3 me-1"></i><?php echo format_date($event['event_date']); ?> &bull; <?php echo format_time($event['start_time']); ?>
                        <span class="mx-2">|</span>
                        <i class="bi bi-geo-alt me-1"></i><?php echo e($event['venue']); ?>
                        <span class="mx-2">|</span>
                        <strong><?php echo $activeCount; ?> / <?php echo (int)$event['max_participants']; ?></strong> active seats
                    </p>
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2 d-print-none">
                <button type="button" class="btn btn-outline-secondary" onclick="window.print();">
                    <i class="bi bi-printer me-1"></i>Print Sheet
                </button>
                <a href="<?php echo url('admin/event-participants.php?id=' . $eventId . '&export=excel'); ?>" class="btn btn-success shadow-sm">
                    <i class="bi bi-file-earmark-excel me-1"></i>Download Excel (.xls)
                </a>
            </div>
        </div>

        <!-- Excel-Style Sequential Participant Sheet -->
        <div class="card card-custom overflow-hidden">
            <div class="card-header bg-white border-bottom py-2 px-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2 small fw-semibold">
                    <i class="bi bi-table text-success"></i>
                    <span>Participant Roster Sheet (Ordered by Registration Sequence)</span>
                </div>
                <div class="d-flex gap-2">
                    <span class="badge bg-success-subtle text-success border border-success-subtle">Active: <?php echo $activeCount; ?></span>
                    <span class="badge bg-secondary-subtle text-secondary border">Total Rows: <?php echo count($participants); ?></span>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-hover table-sm align-middle mb-0" style="font-size: 0.875rem;">
                    <thead class="bg-light">
                        <tr>
                            <th class="text-center px-3 py-2" style="width: 56px;">#</th>
                            <th class="px-3 py-2">Student Name</th>
                            <th class="px-3 py-2">Roll No / Student ID</th>
                            <th class="px-3 py-2">Email Address</th>
                            <th class="px-3 py-2">Department</th>
                            <th class="px-3 py-2">Semester</th>
                            <th class="px-3 py-2">Registered On</th>
                            <th class="px-3 py-2 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($participants)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                                    No students have registered for this event yet.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php $seq = 1; ?>
                            <?php foreach ($participants as $p): ?>
                                <tr>
                                    <td class="text-center fw-bold text-muted px-3 py-2"><?php echo $seq++; ?></td>
                                    <td class="fw-semibold text-dark px-3 py-2"><?php echo e($p['student_name']); ?></td>
                                    <td class="px-3 py-2"><code><?php echo e($p['student_id'] ?? 'N/A'); ?></code></td>
                                    <td class="px-3 py-2"><?php echo e($p['student_email']); ?></td>
                                    <td class="px-3 py-2"><?php echo e($p['department'] ?? 'N/A'); ?></td>
                                    <td class="px-3 py-2"><?php echo e($p['semester'] ?? 'N/A'); ?></td>
                                    <td class="px-3 py-2 text-nowrap">
                                        <?php echo format_date($p['registration_date']); ?>
                                        <span class="text-muted small ms-1"><?php echo date('h:i A', strtotime($p['registration_date'])); ?></span>
                                    </td>
                                    <td class="px-3 py-2 text-center">
                                        <?php if ($p['reg_status'] === 'registered'): ?>
                                            <span class="badge bg-success">Registered</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Withdrawn</span>
                                        <?php endif; ?>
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
