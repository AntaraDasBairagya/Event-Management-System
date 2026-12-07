<?php
/**
 * College Event Management System
 * Student / Public: Event Details Page (MySQLi)
 */

$page_title = 'Event Details';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth-check.php';

$eventId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($eventId <= 0) {
    set_flash('danger', 'Invalid event selected.');
    header('Location: ' . url('student/events.php'));
    exit;
}

// Strict requirement: User MUST be logged in to view event details
if (!is_logged_in()) {
    set_flash('warning', 'Access Restricted: You must log in or register to view event details and book seats.');
    header('Location: ' . url('auth/student-login.php'));
    exit;
}

sync_event_statuses($conn);

$user = get_logged_user();
$is_student = $user['role'] === 'student';
$is_admin = $user['role'] === 'admin';
$student_user_id = $is_student ? (int)$user['id'] : 0;

// Fetch Event Details using MySQLi
try {
    $stmt = $conn->prepare("
        SELECT e.*, 
               u.name AS creator_name,
               (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id AND r.status = 'registered') AS registered_count
        FROM events e
        LEFT JOIN users u ON e.created_by = u.id
        WHERE e.id = ?
        LIMIT 1
    ");
    $stmt->bind_param("i", $eventId);
    $stmt->execute();
    $result = $stmt->get_result();
    $event = $result ? $result->fetch_assoc() : null;

    if (!$event) {
        set_flash('danger', 'Event not found.');
        header('Location: ' . url('student/events.php'));
        exit;
    }

    // Check if the current student is registered
    $user_registration = null;
    if ($is_student) {
        $regStmt = $conn->prepare("SELECT * FROM registrations WHERE event_id = ? AND user_id = ? LIMIT 1");
        $regStmt->bind_param("ii", $eventId, $student_user_id);
        $regStmt->execute();
        $user_registration = $regStmt->get_result()->fetch_assoc();
    }

    // Fetch Event Schedules / Itinerary using MySQLi
    $schedStmt = $conn->prepare("
        SELECT * FROM schedules 
        WHERE event_id = ? 
        ORDER BY activity_date ASC, start_time ASC
    ");
    $schedStmt->bind_param("i", $eventId);
    $schedStmt->execute();
    $schedRes = $schedStmt->get_result();
    $schedules = $schedRes ? $schedRes->fetch_all(MYSQLI_ASSOC) : [];

} catch (Exception $e) {
    die("Database error: " . $e->getMessage());
}

$seats_left = max(0, (int)$event['max_participants'] - (int)$event['registered_count']);
$is_registered = $user_registration && $user_registration['status'] === 'registered';
$is_ongoing = $event['status'] === 'ongoing';
$is_cancelled = $event['status'] === 'cancelled';
$is_completed = $event['status'] === 'completed' || strtotime($event['event_date']) < strtotime(date('Y-m-d'));
$is_reg_open = is_registration_open($event);
$is_deadline_passed = !$is_ongoing && !$is_cancelled && !$is_completed && !$is_reg_open;
$is_full = $seats_left <= 0;
$reg_countdown = format_registration_countdown($event['registration_deadline'], $event['status'], $event['event_date'], $event['start_time']);

$can_register = $is_student && !$is_registered && $is_reg_open && !$is_full;

$hide_footer = ($is_student || $is_admin);
require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($is_student || $is_admin): ?>
<div class="dashboard-container">
    <?php
    if ($is_admin) {
        require_once __DIR__ . '/../includes/admin-sidebar.php';
    } else {
        require_once __DIR__ . '/../includes/student-sidebar.php';
    }
    ?>
    <main class="dashboard-content">
<?php else: ?>
    <?php require_once __DIR__ . '/../includes/navbar.php'; ?>
    <div class="container py-5">
<?php endif; ?>

        <!-- Breadcrumb / Back button -->
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div class="d-flex align-items-center gap-2">
                <?php if ($is_student || $is_admin): ?>
                    <button type="button" class="btn btn-outline-secondary d-lg-none me-2" id="sidebarToggleBtn">
                        <i class="bi bi-list fs-5"></i>
                    </button>
                <?php endif; ?>
                <a href="<?php echo $is_admin ? url('admin/events.php') : url('student/events.php'); ?>" class="btn btn-outline-secondary btn-sm d-flex align-items-center gap-1">
                    <i class="bi bi-arrow-left"></i>
                    <span>All Events</span>
                </a>
            </div>
            <div class="d-flex align-items-center gap-2">
                <?php echo get_category_badge($event['category']); ?>
                <?php echo get_status_badge($event['status']); ?>
                <?php if ($is_admin): ?>
                    <a href="<?php echo url('admin/edit-event.php?id=' . $event['id']); ?>" class="btn btn-sm btn-outline-secondary" title="Edit Event">
                        <i class="bi bi-pencil me-1"></i>Edit
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <?php echo get_flash(); ?>

        <!-- Event Banner and Overview -->
        <div class="card card-custom overflow-hidden mb-4">
            <div class="row g-0">
                <div class="col-lg-7">
                    <div style="height: 380px; background-color: #0f172a; overflow: hidden; display: flex; align-items: center; justify-content: center;">
                        <img src="<?php echo url('get-event-image.php?id=' . $event['id']); ?>" alt="<?php echo e($event['title']); ?>" class="img-fluid w-100 h-100" style="object-fit: cover;">
                    </div>
                </div>
                <div class="col-lg-5 d-flex flex-column justify-content-between p-4 bg-white">
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <span class="badge bg-light text-primary border border-primary-subtle px-2 py-1">
                                <i class="bi bi-calendar-event me-1"></i><?php echo e($event['category']); ?>
                            </span>
                        </div>
                        <h2 class="h3 fw-bold text-dark mb-3"><?php echo e($event['title']); ?></h2>

                        <!-- Key Event Facts -->
                        <div class="d-flex flex-column gap-2 mb-4">
                            <div class="d-flex align-items-center gap-2 text-secondary">
                                <i class="bi bi-calendar3 fs-5 text-primary"></i>
                                <div>
                                    <span class="fw-semibold text-dark"><?php echo format_date($event['event_date']); ?></span>
                                    <span class="small text-muted">(<?php echo format_time($event['start_time']); ?> &ndash; <?php echo format_time($event['end_time']); ?>)</span>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-2 text-secondary">
                                <i class="bi bi-geo-alt-fill fs-5 text-danger"></i>
                                <div>
                                    <span class="fw-semibold text-dark"><?php echo e($event['venue']); ?></span>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-2 text-secondary">
                                <i class="bi bi-hourglass-split fs-5 text-warning"></i>
                                <div>
                                    <span class="small text-muted">Registration Deadline:</span>
                                    <span class="fw-semibold text-dark"><?php echo format_date($event['registration_deadline']); ?></span>
                                    <?php if ($reg_countdown !== ''): ?>
                                        <span class="badge <?php echo ($is_ongoing || $is_deadline_passed) ? 'bg-secondary-subtle text-secondary border' : 'bg-warning-subtle text-dark border border-warning-subtle'; ?> ms-1">
                                            <?php echo e($reg_countdown); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-2 text-secondary">
                                <i class="bi bi-people-fill fs-5 text-info"></i>
                                <div>
                                    <span class="small text-muted">Capacity:</span>
                                    <span class="fw-bold <?php echo $seats_left > 0 ? 'text-success' : 'text-danger'; ?>">
                                        <?php echo $seats_left; ?> seats available
                                    </span>
                                    <span class="small text-muted">(<?php echo (int)$event['registered_count']; ?> / <?php echo (int)$event['max_participants']; ?> registered)</span>
                                </div>
                            </div>
                        </div>

                        <!-- Capacity Progress Bar -->
                        <?php 
                            $percent_full = min(100, round(((int)$event['registered_count'] / max(1, (int)$event['max_participants'])) * 100));
                        ?>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between small text-muted mb-1">
                                <span>Occupancy</span>
                                <span><?php echo $percent_full; ?>% Full</span>
                            </div>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar <?php echo $percent_full >= 90 ? 'bg-danger' : 'bg-primary'; ?>" role="progressbar" style="width: <?php echo $percent_full; ?>%"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Registration Action Area -->
                    <div class="mt-4 pt-3 border-top">
                        <?php if ($is_registered): ?>
                            <div class="alert alert-success d-flex align-items-center justify-content-between mb-0 py-2">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-check-circle-fill fs-4 text-success"></i>
                                    <div>
                                        <strong class="d-block">You are registered!</strong>
                                        <small class="text-muted">Registered on <?php echo format_date($user_registration['registration_date']); ?></small>
                                    </div>
                                </div>
                                <form action="<?php echo url('student/my-registrations.php'); ?>" method="POST" onsubmit="return confirm('Cancel registration for this event? Your seat will be released.');">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="action" value="cancel">
                                    <input type="hidden" name="registration_id" value="<?php echo (int)$user_registration['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Cancel</button>
                                </form>
                            </div>
                        <?php elseif ($can_register): ?>
                            <button type="button" class="btn btn-primary w-100 py-3 fw-bold fs-5 shadow-sm" data-bs-toggle="modal" data-bs-target="#confirmRegisterModal">
                                <i class="bi bi-ticket-perforated-fill me-2"></i> Register for Event Now
                            </button>
                        <?php elseif (!$is_student && !is_logged_in()): ?>
                            <a href="<?php echo url('auth/student-login.php'); ?>" class="btn btn-primary w-100 py-2 fw-semibold">
                                <i class="bi bi-box-arrow-in-right me-1"></i> Sign In as Student to Register
                            </a>
                        <?php elseif ($is_admin): ?>
                            <div class="d-flex flex-column gap-2">
                                <div class="alert alert-info py-2 mb-0 small">
                                    <i class="bi bi-shield-lock me-1"></i> Viewing event briefing as Administrator. Students see the <strong>Register for Event Now</strong> button here.
                                </div>
                                <div class="d-flex flex-wrap gap-2">
                                    <a href="<?php echo url('admin/event-participants.php?id=' . $event['id']); ?>" class="btn btn-primary flex-grow-1">
                                        <i class="bi bi-people me-1"></i> Participants (<?php echo (int)$event['registered_count']; ?>)
                                    </a>
                                    <a href="<?php echo url('admin/event-participants.php?id=' . $event['id'] . '&export=excel'); ?>" class="btn btn-outline-success" title="Export Participants to Excel">
                                        <i class="bi bi-file-earmark-excel me-1"></i> Export Excel
                                    </a>
                                    <a href="<?php echo url('admin/edit-event.php?id=' . $event['id']); ?>" class="btn btn-outline-secondary" title="Edit Event">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                </div>
                            </div>
                        <?php elseif ($is_ongoing): ?>
                            <div class="alert alert-warning py-2 mb-0">
                                <i class="bi bi-lock-fill me-1"></i> <strong>Registration Closed:</strong> This event is currently ongoing and no longer accepts registrations.
                            </div>
                        <?php elseif ($is_cancelled): ?>
                            <div class="alert alert-danger py-2 mb-0">
                                <i class="bi bi-x-circle-fill me-1"></i> This event has been cancelled by administration.
                            </div>
                        <?php elseif ($is_completed): ?>
                            <div class="alert alert-secondary py-2 mb-0">
                                <i class="bi bi-check-all me-1"></i> This event has already taken place.
                            </div>
                        <?php elseif ($is_deadline_passed): ?>
                            <div class="alert alert-warning py-2 mb-0">
                                <i class="bi bi-exclamation-triangle-fill me-1"></i> <strong>Registration Closed:</strong> Registrations close 2 hours before the event starts.
                            </div>
                        <?php elseif ($is_full): ?>
                            <div class="alert alert-danger py-2 mb-0">
                                <i class="bi bi-slash-circle me-1"></i> This event is currently at full capacity.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Description & Activity Schedule Tabs / Rows -->
        <div class="row g-4 mb-4">
            <!-- Left: Description -->
            <div class="col-lg-7">
                <div class="card card-custom h-100">
                    <div class="card-header bg-white border-bottom py-3">
                        <h5 class="card-title mb-0 fw-bold d-flex align-items-center gap-2">
                            <i class="bi bi-info-circle text-primary"></i> About This Event
                        </h5>
                    </div>
                    <div class="card-body p-4">
                        <?php if (!empty($event['description'])): ?>
                            <div class="text-secondary lh-lg">
                                <?php echo nl2br(e($event['description'])); ?>
                            </div>
                        <?php else: ?>
                            <p class="text-muted">No detailed description has been provided for this event yet.</p>
                        <?php endif; ?>

                        <div class="mt-4 p-3 bg-light rounded-3 border">
                            <h6 class="fw-bold text-dark mb-2"><i class="bi bi-list-check me-1 text-primary"></i>How to Register &amp; Participate:</h6>
                            <ol class="text-muted small mb-0 ps-3 d-flex flex-column gap-1">
                                <li>Review the event date, timetable, and available seats above before the registration deadline (<strong><?php echo format_date($event['registration_deadline']); ?></strong>).</li>
                                <li>Click <strong>Register for Event Now</strong> and confirm your student details to reserve your seat.</li>
                                <li>Track your booking in <strong>My Registrations</strong> and bring your College ID Card to the venue 15 minutes before start time.</li>
                            </ol>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right: Event Activity Schedule / Itinerary -->
            <div class="col-lg-5">
                <div class="card card-custom h-100">
                    <div class="card-header bg-white border-bottom py-3 d-flex align-items-center justify-content-between gap-2">
                        <h5 class="card-title mb-0 fw-bold d-flex align-items-center gap-2">
                            <i class="bi bi-clock-history text-primary"></i> Event Schedule &amp; Timetable
                        </h5>
                        <?php if ($is_admin): ?>
                            <a href="<?php echo url('admin/edit-event.php?id=' . $event['id'] . '&return=details#eventScheduleSection'); ?>" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-pencil me-1"></i>Edit Schedule
                            </a>
                        <?php endif; ?>
                    </div>
                    <div class="card-body p-4">
                        <?php if (empty($schedules)): ?>
                            <div class="text-center py-4 text-muted">
                                <i class="bi bi-calendar-range fs-2 d-block mb-2"></i>
                                <p class="small mb-0">Detailed activity timetable will be posted soon by the organizers.</p>
                            </div>
                        <?php else: ?>
                            <div class="schedule-timeline">
                                <?php foreach ($schedules as $sched): ?>
                                    <div class="timeline-item">
                                        <div class="timeline-dot"></div>
                                        <div class="card border shadow-none rounded-3 p-3 bg-white">
                                            <div class="d-flex align-items-center justify-content-between mb-1">
                                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1 small fw-bold">
                                                    <?php if ($sched['start_time'] === $sched['end_time']): ?>
                                                        <?php echo format_time($sched['start_time']); ?>
                                                    <?php else: ?>
                                                        <?php echo format_time($sched['start_time']); ?> &ndash; <?php echo format_time($sched['end_time']); ?>
                                                    <?php endif; ?>
                                                </span>
                                                <small class="text-muted"><?php echo format_date($sched['activity_date']); ?></small>
                                            </div>
                                            <h6 class="fw-bold text-dark mb-1"><?php echo e($sched['activity_name']); ?></h6>
                                            <?php if (!empty($sched['description'])): ?>
                                                <p class="text-secondary small mb-0"><?php echo nl2br(e($sched['description'])); ?></p>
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

        <!-- Registration Confirmation Modal -->
        <?php if ($can_register): ?>
            <div class="modal fade" id="confirmRegisterModal" tabindex="-1" aria-labelledby="confirmRegisterModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content border-0 shadow rounded-4 overflow-hidden">
                        <div class="modal-header bg-primary text-white py-3">
                            <h5 class="modal-title fw-bold" id="confirmRegisterModalLabel">
                                <i class="bi bi-ticket-perforated me-2"></i> Confirm Event Registration
                            </h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <form action="<?php echo url('student/register-event.php'); ?>" method="POST">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="event_id" value="<?php echo (int)$event['id']; ?>">

                            <div class="modal-body p-4">
                                <p class="mb-3">You are registering for:</p>
                                <div class="p-3 bg-light rounded-3 border mb-3">
                                    <h6 class="fw-bold text-dark mb-1"><?php echo e($event['title']); ?></h6>
                                    <div class="small text-muted mb-1"><i class="bi bi-calendar3 me-1 text-primary"></i><?php echo format_date($event['event_date']); ?> at <?php echo format_time($event['start_time']); ?></div>
                                    <div class="small text-muted"><i class="bi bi-geo-alt me-1 text-danger"></i><?php echo e($event['venue']); ?></div>
                                </div>

                                <div class="small text-muted">
                                    <strong>Student:</strong> <?php echo e($user['name']); ?> (<?php echo e($user['student_id'] ?? 'N/A'); ?>)<br>
                                    <strong>Email:</strong> <?php echo e($user['email']); ?><br>
                                    <strong>Department:</strong> <?php echo e($user['department'] ?? 'General'); ?>
                                </div>
                            </div>
                            <div class="modal-footer bg-light border-0 py-3">
                                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-primary px-4 fw-semibold">
                                    <i class="bi bi-check-circle me-1"></i> Confirm &amp; Register
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        <?php endif; ?>

<?php if ($is_student || $is_admin): ?>
    </main>
</div>
<?php else: ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
