<?php
/**
 * College Event Management System
 * Student: View Event Schedules & Itineraries (MySQLi)
 */

$page_title = 'Event Schedules';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth-check.php';

// Require student login
require_student();

$user = get_logged_user();
$student_id_val = (int)$user['id'];
$filter_event_id = isset($_GET['event_id']) ? (int)$_GET['event_id'] : 0;

// Fetch all events for dropdown using MySQLi
try {
    $eventsRes = $conn->query("SELECT id, title, event_date FROM events ORDER BY event_date ASC");
    $events_list = $eventsRes ? $eventsRes->fetch_all(MYSQLI_ASSOC) : [];
} catch (Exception $e) {
    die("Database error: " . $e->getMessage());
}

// Fetch schedules using MySQLi
$sql = "
    SELECT s.*, e.title AS event_title, e.event_date AS event_main_date, e.venue, e.category,
           (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id AND r.user_id = ? AND r.status = 'registered') AS is_registered
    FROM schedules s
    JOIN events e ON s.event_id = e.id
    WHERE 1=1
";
if ($filter_event_id > 0) {
    $sql .= " AND s.event_id = ?";
}
$sql .= " ORDER BY s.activity_date ASC, s.start_time ASC";

try {
    $schedStmt = $conn->prepare($sql);
    if ($filter_event_id > 0) {
        $schedStmt->bind_param("ii", $student_id_val, $filter_event_id);
    } else {
        $schedStmt->bind_param("i", $student_id_val);
    }
    $schedStmt->execute();
    $result = $schedStmt->get_result();
    $schedules = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
} catch (Exception $e) {
    die("Database error: " . $e->getMessage());
}

$hide_footer = true;
require_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-container">
    <?php require_once __DIR__ . '/../includes/student-sidebar.php'; ?>

    <main class="dashboard-content">
        <!-- Top Title Bar -->
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
            <div class="d-flex align-items-center gap-3">
                <button type="button" class="btn btn-outline-secondary d-lg-none" id="sidebarToggleBtn">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div>
                    <h2 class="h3 fw-bold text-dark mb-1">Event Timetable &amp; Schedules</h2>
                    <p class="text-muted small mb-0">Check activity times, keynotes, sessions and competition schedules</p>
                </div>
            </div>
        </div>

        <?php echo get_flash(); ?>

        <!-- Filter Bar -->
        <div class="card card-custom mb-4">
            <div class="card-body p-3">
                <form method="GET" action="<?php echo url('student/schedule.php'); ?>" class="row g-2 align-items-center">
                    <div class="col-md-9">
                        <select name="event_id" class="form-select">
                            <option value="0">All Event Schedules &amp; Sessions</option>
                            <?php foreach ($events_list as $ev): ?>
                                <option value="<?php echo (int)$ev['id']; ?>" <?php echo $filter_event_id === (int)$ev['id'] ? 'selected' : ''; ?>>
                                    <?php echo e($ev['title']); ?> (<?php echo format_date($ev['event_date']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3 d-flex gap-2">
                        <button type="submit" class="btn btn-primary w-100">Filter Schedule</button>
                        <?php if ($filter_event_id > 0): ?>
                            <a href="<?php echo url('student/schedule.php'); ?>" class="btn btn-outline-secondary" title="Clear Filter">
                                <i class="bi bi-x-circle"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <!-- Schedule Timeline View -->
        <div class="card card-custom">
            <div class="card-header bg-white border-bottom py-3 d-flex align-items-center justify-content-between">
                <h5 class="card-title mb-0 fw-bold d-flex align-items-center gap-2">
                    <i class="bi bi-calendar-week text-primary"></i> Scheduled Sessions
                    <span class="badge bg-primary rounded-pill"><?php echo count($schedules); ?></span>
                </h5>
            </div>
            <div class="card-body p-4">
                <?php if (empty($schedules)): ?>
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-clock-history fs-1 d-block mb-2"></i>
                        <h5>No Schedule Found</h5>
                        <p class="small mb-0">No activity sessions have been posted for this selection yet.</p>
                    </div>
                <?php else: ?>
                    <div class="schedule-timeline">
                        <?php foreach ($schedules as $item): ?>
                            <div class="timeline-item">
                                <div class="timeline-dot"></div>
                                <div class="card border rounded-3 p-3 bg-white shadow-none">
                                    <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-2">
                                        <div class="d-flex align-items-center gap-2 flex-wrap">
                                            <span class="badge bg-primary text-white px-2 py-1 small fw-semibold">
                                                <i class="bi bi-clock me-1"></i><?php echo format_time($item['start_time']); ?> &ndash; <?php echo format_time($item['end_time']); ?>
                                            </span>
                                            <span class="badge bg-light text-dark border px-2 py-1 small">
                                                <i class="bi bi-calendar3 me-1 text-primary"></i><?php echo format_date($item['activity_date']); ?>
                                            </span>
                                            <?php echo get_category_badge($item['category']); ?>
                                            <?php if ((int)$item['is_registered'] > 0): ?>
                                                <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 small">
                                                    <i class="bi bi-check-circle me-1"></i>Registered Event
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <a href="<?php echo url('student/event-details.php?id=' . $item['event_id']); ?>" class="btn btn-sm btn-outline-primary">
                                            View Event
                                        </a>
                                    </div>

                                    <h5 class="fw-bold text-dark mb-1"><?php echo e($item['activity_name']); ?></h5>
                                    
                                    <div class="text-muted small mb-2 d-flex flex-wrap gap-3">
                                        <span><i class="bi bi-flag me-1 text-primary"></i>Event: <strong><?php echo e($item['event_title']); ?></strong></span>
                                        <span><i class="bi bi-geo-alt me-1 text-danger"></i>Venue: <strong><?php echo e($item['venue']); ?></strong></span>
                                    </div>

                                    <?php if (!empty($item['description'])): ?>
                                        <p class="text-secondary small mb-0 lh-base"><?php echo nl2br(e($item['description'])); ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
