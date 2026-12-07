<?php
/**
 * College Event Management System
 * Student Dashboard (MySQLi)
 */

$page_title = 'Student Dashboard';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth-check.php';

// Require authenticated student
require_student();

// Automatically sync event statuses by date
sync_event_statuses($conn);

$user = get_logged_user();
$student_id_val = (int)$user['id'];

try {
    // 1. Total Available Ongoing & Upcoming Events using MySQLi
    $res = $conn->query("SELECT COUNT(*) AS total FROM events WHERE status IN ('ongoing', 'upcoming')");
    $total_available_events = (int)($res ? $res->fetch_assoc()['total'] : 0);

    // 2. Total Registered Events for this student
    $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM registrations WHERE user_id = ? AND status = 'registered'");
    $stmt->bind_param("i", $student_id_val);
    $stmt->execute();
    $total_registered_events = (int)($stmt->get_result()->fetch_assoc()['total'] ?? 0);

    // 3. Upcoming Registered Events count
    $stmt = $conn->prepare("
        SELECT COUNT(*) AS total 
        FROM registrations r
        JOIN events e ON r.event_id = e.id
        WHERE r.user_id = ? AND r.status = 'registered' AND e.event_date >= CURDATE()
    ");
    $stmt->bind_param("i", $student_id_val);
    $stmt->execute();
    $upcoming_registered_events = (int)($stmt->get_result()->fetch_assoc()['total'] ?? 0);

    // 4. Student's Active Registrations (Top 3)
    $stmt = $conn->prepare("
        SELECT e.*, r.registration_date, r.status AS reg_status
        FROM registrations r
        JOIN events e ON r.event_id = e.id
        WHERE r.user_id = ? AND r.status = 'registered' AND e.event_date >= CURDATE()
        ORDER BY e.event_date ASC, e.start_time ASC
        LIMIT 3
    ");
    $stmt->bind_param("i", $student_id_val);
    $stmt->execute();
    $result = $stmt->get_result();
    $my_upcoming_events = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

    // 5. All Events grouped by status for Dashboard Tabs
    $stmt = $conn->prepare("
        SELECT e.*,
               (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id AND r.status = 'registered') AS registered_count,
               (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id AND r.user_id = ? AND r.status = 'registered') AS is_user_registered
        FROM events e
        ORDER BY
            CASE WHEN e.status IN ('ongoing', 'upcoming') THEN e.event_date END ASC,
            CASE WHEN e.status IN ('completed', 'cancelled') THEN e.event_date END DESC,
            e.start_time ASC
    ");
    $stmt->bind_param("i", $student_id_val);
    $stmt->execute();
    $result = $stmt->get_result();
    $all_events = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

    $ongoing_events = array_values(array_filter($all_events, fn($e) => $e['status'] === 'ongoing'));
    $upcoming_events = array_values(array_filter($all_events, fn($e) => $e['status'] === 'upcoming'));
    $completed_events = array_values(array_filter($all_events, fn($e) => $e['status'] === 'completed'));
    $cancelled_events = array_values(array_filter($all_events, fn($e) => $e['status'] === 'cancelled'));

} catch (Exception $e) {
    die("Database error loading student dashboard: " . $e->getMessage());
}

$hide_footer = true;
require_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-container">
    <?php require_once __DIR__ . '/../includes/student-sidebar.php'; ?>

    <main class="dashboard-content">
        <!-- Welcome Header -->
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
            <div class="d-flex align-items-center gap-3">
                <button type="button" class="btn btn-outline-secondary d-lg-none" id="sidebarToggleBtn">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div>
                    <h2 class="h3 fw-bold text-dark mb-1">
                        Welcome back, <?php echo e($user['name']); ?>!
                    </h2>
                    <p class="text-muted small mb-0">
                        Roll No: <strong><?php echo e($user['student_id'] ?? 'N/A'); ?></strong> &bull; 
                        Department: <strong><?php echo e($user['department'] ?? 'General'); ?></strong> &bull; 
                        <?php echo e($user['semester'] ?? ''); ?>
                    </p>
                </div>
            </div>
            <div>
                <a href="<?php echo url('student/events.php'); ?>" class="btn btn-primary d-flex align-items-center gap-2 shadow-sm">
                    <i class="bi bi-compass"></i>
                    <span>Explore All Events</span>
                </a>
            </div>
        </div>

        <?php echo get_flash(); ?>

        <!-- Stat Cards Row -->
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <a href="<?php echo url('student/events.php'); ?>" class="text-decoration-none text-reset d-block">
                    <div class="stat-card">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <div class="stat-label">Available Events</div>
                                <div class="stat-number"><?php echo $total_available_events; ?></div>
                            </div>
                            <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                                <i class="bi bi-calendar2-week"></i>
                            </div>
                        </div>
                    </div>
                </a>
            </div>

            <div class="col-md-4">
                <a href="<?php echo url('student/my-registrations.php'); ?>" class="text-decoration-none text-reset d-block">
                    <div class="stat-card">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <div class="stat-label">Registered Events</div>
                                <div class="stat-number"><?php echo $total_registered_events; ?></div>
                            </div>
                            <div class="stat-icon bg-success bg-opacity-10 text-success">
                                <i class="bi bi-ticket-perforated"></i>
                            </div>
                        </div>
                    </div>
                </a>
            </div>

            <div class="col-md-4">
                <a href="<?php echo url('student/my-registrations.php'); ?>" class="text-decoration-none text-reset d-block">
                    <div class="stat-card">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <div class="stat-label">Upcoming Registered</div>
                                <div class="stat-number"><?php echo $upcoming_registered_events; ?></div>
                            </div>
                            <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                                <i class="bi bi-hourglass-split"></i>
                            </div>
                        </div>
                    </div>
                </a>
            </div>
        </div>

        <!-- My Next Scheduled Events Section -->
        <?php if (!empty($my_upcoming_events)): ?>
            <div class="card card-custom mb-4 border-primary border-opacity-25">
                <div class="card-header bg-primary-subtle border-bottom py-3 d-flex align-items-center justify-content-between">
                    <h5 class="card-title mb-0 fw-bold text-primary d-flex align-items-center gap-2">
                        <i class="bi bi-check2-circle"></i> Your Next Registered Events
                    </h5>
                    <a href="<?php echo url('student/my-registrations.php'); ?>" class="btn btn-sm btn-outline-primary">View All Registrations</a>
                </div>
                <div class="card-body p-3">
                    <div class="row g-3">
                        <?php foreach ($my_upcoming_events as $mye): ?>
                            <div class="col-lg-4 col-md-6">
                                <div class="p-3 rounded-3 bg-white border h-100 d-flex flex-column justify-content-between">
                                    <div>
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <?php echo get_category_badge($mye['category']); ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle">
                                                <i class="bi bi-check me-1"></i>Registered
                                            </span>
                                        </div>
                                        <h6 class="fw-bold text-dark mb-1"><?php echo e($mye['title']); ?></h6>
                                        <div class="small text-muted mb-1">
                                            <i class="bi bi-calendar3 me-1 text-primary"></i><?php echo format_date($mye['event_date']); ?>
                                        </div>
                                        <div class="small text-muted">
                                            <i class="bi bi-geo-alt me-1 text-danger"></i><?php echo e($mye['venue']); ?>
                                        </div>
                                    </div>
                                    <div class="mt-3 pt-2 border-top d-flex gap-2">
                                        <a href="<?php echo url('student/event-details.php?id=' . $mye['id']); ?>" class="btn btn-sm btn-outline-primary w-100">
                                            Event Details
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Campus Events by Status Tabs -->
        <?php
        $default_student_tab = !empty($ongoing_events) ? 'ongoing' : 'upcoming';
        $renderStudentEventGrid = function (array $eventsList, string $emptyTitle, string $emptySubtitle) {
            if (empty($eventsList)) {
                ?>
                <div class="card card-custom p-5 text-center text-muted">
                    <i class="bi bi-calendar-x fs-1 d-block mb-2"></i>
                    <h5><?php echo e($emptyTitle); ?></h5>
                    <p class="small mb-0"><?php echo e($emptySubtitle); ?></p>
                </div>
                <?php
                return;
            }
            ?>
            <div class="row g-4">
                <?php foreach ($eventsList as $ev): ?>
                    <?php
                    $seats_left = max(0, (int)$ev['max_participants'] - (int)$ev['registered_count']);
                    $is_registered = (int)$ev['is_user_registered'] > 0;
                    $status = strtolower($ev['status']);
                    $cd = format_registration_countdown($ev['registration_deadline'], $ev['status'], $ev['event_date'], $ev['start_time']);
                    ?>
                    <div class="col-lg-4 col-md-6">
                        <div class="event-card">
                            <a href="<?php echo url('student/event-details.php?id=' . $ev['id']); ?>" class="event-card-img-wrapper d-block">
                                <img src="<?php echo url('get-event-image.php?id=' . $ev['id']); ?>" alt="<?php echo e($ev['title']); ?>" class="event-card-img">
                                <div class="position-absolute top-0 start-0 end-0 p-3 d-flex align-items-start justify-content-between gap-2">
                                    <div class="d-flex flex-wrap gap-1 min-w-0">
                                        <?php if ($is_registered): ?>
                                            <span class="badge bg-success shadow-sm px-2 py-1">
                                                <i class="bi bi-check-circle-fill me-1"></i>Registered
                                            </span>
                                        <?php elseif ($status === 'ongoing'): ?>
                                            <span class="badge bg-success shadow-sm px-2 py-1 d-inline-flex align-items-center gap-1">
                                                <span class="status-dot-live"></span> Ongoing
                                            </span>
                                            <span class="badge bg-secondary shadow-sm px-2 py-1">Registration Closed</span>
                                        <?php elseif ($status === 'completed'): ?>
                                            <span class="badge bg-secondary shadow-sm px-2 py-1">Completed</span>
                                        <?php elseif ($status === 'cancelled'): ?>
                                            <span class="badge bg-danger shadow-sm px-2 py-1">Cancelled</span>
                                        <?php else: ?>
                                            <span class="badge bg-dark bg-opacity-75 text-white shadow-sm px-2 py-1 text-truncate">
                                                <i class="bi bi-hourglass-split me-1 text-warning"></i><?php echo e($cd !== '' ? $cd : format_relative_date($ev['event_date'])); ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="flex-shrink-0">
                                        <?php echo get_category_badge($ev['category']); ?>
                                    </div>
                                </div>
                            </a>

                            <div class="event-card-body">
                                <h5 class="font-serif fw-bold mb-2">
                                    <a href="<?php echo url('student/event-details.php?id=' . $ev['id']); ?>" class="text-dark text-decoration-none">
                                        <?php echo e($ev['title']); ?>
                                    </a>
                                </h5>

                                <p class="text-secondary small mb-3 flex-grow-1 line-clamp-2">
                                    <?php echo e($ev['description'] ?? 'Join us for this college event.'); ?>
                                </p>

                                <div class="event-meta">
                                    <i class="bi bi-calendar3 text-primary"></i>
                                    <span><?php echo format_date($ev['event_date']); ?> &bull; <?php echo format_time($ev['start_time']); ?></span>
                                </div>

                                <div class="event-meta">
                                    <i class="bi bi-geo-alt text-danger"></i>
                                    <span class="text-truncate"><?php echo e($ev['venue']); ?></span>
                                </div>

                                <div class="event-meta mb-3">
                                    <i class="bi bi-people text-info"></i>
                                    <span>
                                        Available Seats:
                                        <strong class="<?php echo $seats_left > 0 ? 'text-success' : 'text-danger'; ?>">
                                            <?php echo $seats_left > 0 ? $seats_left : 'Full'; ?>
                                        </strong> / <?php echo (int)$ev['max_participants']; ?>
                                    </span>
                                </div>

                                <div class="pt-2 border-top d-flex gap-2">
                                    <a href="<?php echo url('student/event-details.php?id=' . $ev['id']); ?>" class="btn btn-primary w-100 py-2 fw-medium">
                                        View Details
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php
        };
        ?>

        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <div>
                <h4 class="font-serif fw-bold text-dark mb-0">Campus Events</h4>
                <p class="text-muted small mb-0">Browse ongoing, upcoming, completed, and cancelled college events</p>
            </div>
            <a href="<?php echo url('student/events.php'); ?>" class="btn btn-sm btn-outline-secondary">
                View All Events <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>

        <ul class="nav nav-pills nav-pills-classical gap-2 mb-4" id="studentEventStatusTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link <?php echo $default_student_tab === 'ongoing' ? 'active' : ''; ?> d-flex align-items-center gap-2" id="student-tab-ongoing" data-bs-toggle="pill" data-bs-target="#student-pane-ongoing" type="button" role="tab">
                    <span class="status-dot-live"></span>
                    Ongoing Today
                    <span class="badge bg-success rounded-pill"><?php echo count($ongoing_events); ?></span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link <?php echo $default_student_tab === 'upcoming' ? 'active' : ''; ?> d-flex align-items-center gap-2" id="student-tab-upcoming" data-bs-toggle="pill" data-bs-target="#student-pane-upcoming" type="button" role="tab">
                    <i class="bi bi-calendar-event"></i>
                    Upcoming
                    <span class="badge bg-primary rounded-pill"><?php echo count($upcoming_events); ?></span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link d-flex align-items-center gap-2" id="student-tab-completed" data-bs-toggle="pill" data-bs-target="#student-pane-completed" type="button" role="tab">
                    <i class="bi bi-check2-circle"></i>
                    Completed
                    <span class="badge bg-secondary rounded-pill"><?php echo count($completed_events); ?></span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link d-flex align-items-center gap-2" id="student-tab-cancelled" data-bs-toggle="pill" data-bs-target="#student-pane-cancelled" type="button" role="tab">
                    <i class="bi bi-x-circle"></i>
                    Cancelled
                    <span class="badge bg-danger rounded-pill"><?php echo count($cancelled_events); ?></span>
                </button>
            </li>
        </ul>

        <div class="tab-content" id="studentEventStatusTabsContent">
            <div class="tab-pane fade <?php echo $default_student_tab === 'ongoing' ? 'show active' : ''; ?>" id="student-pane-ongoing" role="tabpanel">
                <?php $renderStudentEventGrid($ongoing_events, 'No Ongoing Events Today', 'Check the Upcoming tab to see what is coming next.'); ?>
            </div>
            <div class="tab-pane fade <?php echo $default_student_tab === 'upcoming' ? 'show active' : ''; ?>" id="student-pane-upcoming" role="tabpanel">
                <?php $renderStudentEventGrid($upcoming_events, 'No Upcoming Events Available', 'There are currently no upcoming college events open for registration.'); ?>
            </div>
            <div class="tab-pane fade" id="student-pane-completed" role="tabpanel">
                <?php $renderStudentEventGrid($completed_events, 'No Completed Events', 'Past events will appear here after they conclude.'); ?>
            </div>
            <div class="tab-pane fade" id="student-pane-cancelled" role="tabpanel">
                <?php $renderStudentEventGrid($cancelled_events, 'No Cancelled Events', 'Any cancelled events will be listed here.'); ?>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
