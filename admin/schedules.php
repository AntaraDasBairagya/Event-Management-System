<?php
/**
 * College Event Management System
 * Admin: Event Schedule Management (CRUD) (MySQLi)
 */

$page_title = 'Event Schedule Management';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth-check.php';

// Require administrator privileges
require_admin();

$filter_event_id = isset($_GET['event_id']) ? (int)$_GET['event_id'] : 0;
$edit_id = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;

$errors = [];
$success = '';

// 1. Handle Delete Schedule Item using MySQLi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('danger', 'Security token invalid.');
    } else {
        $sched_id = (int)($_POST['schedule_id'] ?? 0);
        try {
            $stmt = $conn->prepare("DELETE FROM schedules WHERE id = ?");
            $stmt->bind_param("i", $sched_id);
            $stmt->execute();

            set_flash('success', 'Schedule activity deleted successfully.');
            header('Location: ' . url('admin/schedules.php' . ($filter_event_id > 0 ? '?event_id=' . $filter_event_id : '')));
            exit;
        } catch (Exception $e) {
            set_flash('danger', 'Database error: ' . $e->getMessage());
        }
    }
}

// 2. Handle Add / Edit Schedule Item using MySQLi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && ($_POST['action'] === 'add' || $_POST['action'] === 'edit')) {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Security token invalid. Please submit again.';
    }

    $event_id = (int)($_POST['event_id'] ?? 0);
    $activity_name = trim($_POST['activity_name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $activity_date = trim($_POST['activity_date'] ?? '');
    $start_time = trim($_POST['start_time'] ?? '');
    $end_time = trim($_POST['end_time'] ?? '');
    $schedule_id = (int)($_POST['schedule_id'] ?? 0);

    if ($event_id <= 0) {
        $errors[] = 'Please select an event.';
    }
    if (empty($activity_name)) {
        $errors[] = 'Activity name is required.';
    }
    if (empty($activity_date)) {
        $errors[] = 'Activity date is required.';
    }
    if (empty($start_time) || empty($end_time)) {
        $errors[] = 'Start time and End time are required.';
    }

    if (empty($errors)) {
        try {
            if ($_POST['action'] === 'edit' && $schedule_id > 0) {
                $stmt = $conn->prepare("
                    UPDATE schedules SET
                        event_id = ?, activity_name = ?, description = ?, activity_date = ?, start_time = ?, end_time = ?
                    WHERE id = ?
                ");
                $stmt->bind_param("isssssi", $event_id, $activity_name, $description, $activity_date, $start_time, $end_time, $schedule_id);
                $stmt->execute();
                set_flash('success', 'Schedule activity updated successfully!');
            } else {
                $stmt = $conn->prepare("
                    INSERT INTO schedules (event_id, activity_name, description, activity_date, start_time, end_time)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $stmt->bind_param("isssss", $event_id, $activity_name, $description, $activity_date, $start_time, $end_time);
                $stmt->execute();
                set_flash('success', 'New schedule activity added successfully!');
            }
            header('Location: ' . url('admin/schedules.php?event_id=' . $event_id));
            exit;
        } catch (Exception $e) {
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}

// Fetch all events for dropdown using MySQLi
try {
    $eventsRes = $conn->query("SELECT id, title, event_date FROM events ORDER BY event_date DESC");
    $events_list = $eventsRes ? $eventsRes->fetch_all(MYSQLI_ASSOC) : [];
} catch (Exception $e) {
    die("Database error: " . $e->getMessage());
}

// Fetch edit record if requested
$edit_schedule = null;
if ($edit_id > 0) {
    $stmt = $conn->prepare("SELECT * FROM schedules WHERE id = ? LIMIT 1");
    $stmt->bind_param("i", $edit_id);
    $stmt->execute();
    $edit_schedule = $stmt->get_result()->fetch_assoc();
}

// Fetch schedule items
$sql = "
    SELECT s.*, e.title AS event_title, e.event_date AS event_main_date, e.venue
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
        $schedStmt->bind_param("i", $filter_event_id);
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
    <?php require_once __DIR__ . '/../includes/admin-sidebar.php'; ?>

    <main class="dashboard-content">
        <!-- Top Header -->
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div class="d-flex align-items-center gap-3">
                <button type="button" class="btn btn-outline-secondary d-lg-none" id="sidebarToggleBtn">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div>
                    <h2 class="h3 fw-bold text-dark mb-1">Event Schedule Management</h2>
                    <p class="text-muted small mb-0">Create and organize session itineraries and timetables for college events</p>
                </div>
            </div>
        </div>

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

        <div class="row g-4">
            <!-- Left: Add / Edit Schedule Form -->
            <div class="col-lg-5">
                <div class="card card-custom">
                    <div class="card-header bg-white border-bottom py-3">
                        <h5 class="card-title mb-0 fw-bold d-flex align-items-center gap-2">
                            <i class="bi bi-calendar-plus text-primary"></i>
                            <?php echo $edit_schedule ? 'Edit Schedule Activity' : 'Add Schedule Activity'; ?>
                        </h5>
                    </div>
                    <div class="card-body p-3 p-md-4">
                        <form action="<?php echo url('admin/schedules.php' . ($filter_event_id > 0 ? '?event_id=' . $filter_event_id : '')); ?>" method="POST">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="<?php echo $edit_schedule ? 'edit' : 'add'; ?>">
                            <?php if ($edit_schedule): ?>
                                <input type="hidden" name="schedule_id" value="<?php echo (int)$edit_schedule['id']; ?>">
                            <?php endif; ?>

                            <div class="mb-3">
                                <label for="event_id" class="form-label">Select Event <span class="text-danger">*</span></label>
                                <select name="event_id" id="event_id" class="form-select" required>
                                    <option value="">-- Choose Event --</option>
                                    <?php foreach ($events_list as $ev): ?>
                                        <?php 
                                            $selected = false;
                                            if ($edit_schedule && (int)$edit_schedule['event_id'] === (int)$ev['id']) {
                                                $selected = true;
                                            } elseif (!$edit_schedule && $filter_event_id === (int)$ev['id']) {
                                                $selected = true;
                                            }
                                        ?>
                                        <option value="<?php echo (int)$ev['id']; ?>" <?php echo $selected ? 'selected' : ''; ?>>
                                            <?php echo e($ev['title']); ?> (<?php echo format_date($ev['event_date']); ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="activity_name" class="form-label">Activity / Session Name <span class="text-danger">*</span></label>
                                <input type="text" name="activity_name" id="activity_name" class="form-control" placeholder="e.g. Inauguration & Keynote Address" value="<?php echo e($edit_schedule['activity_name'] ?? ''); ?>" required>
                            </div>

                            <div class="mb-3">
                                <label for="description" class="form-label">Activity Description</label>
                                <textarea name="description" id="description" rows="3" class="form-control" placeholder="Speaker details, topics covered, session venue..."><?php echo e($edit_schedule['description'] ?? ''); ?></textarea>
                            </div>

                            <div class="mb-3">
                                <label for="activity_date" class="form-label">Activity Date <span class="text-danger">*</span></label>
                                <input type="date" name="activity_date" id="activity_date" class="form-control" value="<?php echo e($edit_schedule['activity_date'] ?? ''); ?>" required>
                            </div>

                            <div class="row">
                                <div class="col-6 mb-3">
                                    <label for="start_time" class="form-label">Start Time <span class="text-danger">*</span></label>
                                    <input type="time" name="start_time" id="start_time" class="form-control" value="<?php echo e($edit_schedule['start_time'] ?? ''); ?>" required>
                                </div>
                                <div class="col-6 mb-3">
                                    <label for="end_time" class="form-label">End Time <span class="text-danger">*</span></label>
                                    <input type="time" name="end_time" id="end_time" class="form-control" value="<?php echo e($edit_schedule['end_time'] ?? ''); ?>" required>
                                </div>
                            </div>

                            <div class="d-flex gap-2 mt-2">
                                <?php if ($edit_schedule): ?>
                                    <a href="<?php echo url('admin/schedules.php' . ($filter_event_id > 0 ? '?event_id=' . $filter_event_id : '')); ?>" class="btn btn-outline-secondary w-50">Cancel</a>
                                    <button type="submit" class="btn btn-primary w-50 fw-semibold">Save Changes</button>
                                <?php else: ?>
                                    <button type="submit" class="btn btn-primary w-100 fw-semibold shadow-sm">
                                        <i class="bi bi-plus-circle me-1"></i> Add to Timetable
                                    </button>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Right: Schedule List & Filter -->
            <div class="col-lg-7">
                <div class="card card-custom mb-3">
                    <div class="card-body p-3">
                        <form method="GET" action="<?php echo url('admin/schedules.php'); ?>" class="row g-2 align-items-center">
                            <div class="col-sm-9">
                                <select name="event_id" class="form-select">
                                    <option value="0">All Event Schedules</option>
                                    <?php foreach ($events_list as $ev): ?>
                                        <option value="<?php echo (int)$ev['id']; ?>" <?php echo $filter_event_id === (int)$ev['id'] ? 'selected' : ''; ?>>
                                            <?php echo e($ev['title']); ?> (<?php echo format_date($ev['event_date']); ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-sm-3 d-flex gap-2">
                                <button type="submit" class="btn btn-primary w-100">Filter</button>
                                <?php if ($filter_event_id > 0): ?>
                                    <a href="<?php echo url('admin/schedules.php'); ?>" class="btn btn-outline-secondary" title="Clear Filter">
                                        <i class="bi bi-x-circle"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card card-custom">
                    <div class="card-header bg-white border-bottom py-3 d-flex align-items-center justify-content-between">
                        <h5 class="card-title mb-0 fw-bold">
                            Schedule Activities: <span class="badge bg-primary rounded-pill"><?php echo count($schedules); ?></span>
                        </h5>
                    </div>
                    <div class="card-body p-3 p-md-4">
                        <?php if (empty($schedules)): ?>
                            <div class="text-center py-5 text-muted">
                                <i class="bi bi-clock-history fs-1 d-block mb-2"></i>
                                <h6>No Schedule Activities Found</h6>
                                <p class="small mb-0">Use the form on the left to add timeline activities for this event.</p>
                            </div>
                        <?php else: ?>
                            <div class="schedule-timeline">
                                <?php foreach ($schedules as $item): ?>
                                    <div class="timeline-item">
                                        <div class="timeline-dot"></div>
                                        <div class="card border shadow-none rounded-3 p-3 bg-white">
                                            <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-1">
                                                <div>
                                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1 small fw-semibold">
                                                        <i class="bi bi-clock me-1"></i><?php echo format_time($item['start_time']); ?> &ndash; <?php echo format_time($item['end_time']); ?>
                                                    </span>
                                                    <span class="badge bg-light text-dark border px-2 py-1 small ms-1">
                                                        <i class="bi bi-calendar-event me-1"></i><?php echo format_date($item['activity_date']); ?>
                                                    </span>
                                                </div>
                                                <div class="d-flex align-items-center gap-1">
                                                    <a href="<?php echo url('admin/schedules.php?edit=' . $item['id'] . ($filter_event_id > 0 ? '&event_id=' . $filter_event_id : '')); ?>" class="btn btn-sm btn-light border" title="Edit Activity">
                                                        <i class="bi bi-pencil"></i>
                                                    </a>
                                                    <form action="<?php echo url('admin/schedules.php' . ($filter_event_id > 0 ? '?event_id=' . $filter_event_id : '')); ?>" method="POST" onsubmit="return confirm('Delete this schedule activity?');" class="d-inline">
                                                        <?php echo csrf_field(); ?>
                                                        <input type="hidden" name="action" value="delete">
                                                        <input type="hidden" name="schedule_id" value="<?php echo (int)$item['id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-light border text-danger" title="Delete Activity">
                                                            <i class="bi bi-trash"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </div>

                                            <h6 class="fw-bold text-dark mb-1"><?php echo e($item['activity_name']); ?></h6>
                                            <div class="text-muted small mb-2">
                                                <i class="bi bi-flag me-1 text-primary"></i>Event: <strong><?php echo e($item['event_title']); ?></strong>
                                            </div>
                                            <?php if (!empty($item['description'])): ?>
                                                <p class="text-secondary small mb-0"><?php echo nl2br(e($item['description'])); ?></p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
