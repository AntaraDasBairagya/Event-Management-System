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

$user = get_logged_user();
$student_id_val = (int)$user['id'];

try {
    // 1. Total Available Upcoming Events using MySQLi
    $res = $conn->query("SELECT COUNT(*) AS total FROM events WHERE event_date >= CURDATE() AND status = 'upcoming'");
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

    // 5. Featured Upcoming Events to Browse (Cards)
    $stmt = $conn->prepare("
        SELECT e.*, 
               (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id AND r.status = 'registered') AS registered_count,
               (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id AND r.user_id = ? AND r.status = 'registered') AS is_user_registered
        FROM events e 
        WHERE e.event_date >= CURDATE() AND e.status = 'upcoming'
        ORDER BY e.event_date ASC
        LIMIT 6
    ");
    $stmt->bind_param("i", $student_id_val);
    $stmt->execute();
    $result = $stmt->get_result();
    $featured_events = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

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
            </div>

            <div class="col-md-4">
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
            </div>

            <div class="col-md-4">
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
                                        <a href="<?php echo url('student/schedule.php?event_id=' . $mye['id']); ?>" class="btn btn-sm btn-light border" title="View Schedule">
                                            <i class="bi bi-clock-history"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Featured Upcoming Events Section -->
        <div class="d-flex align-items-center justify-content-between mb-3">
            <div>
                <h4 class="fw-bold text-dark mb-0">Upcoming College Events</h4>
                <p class="text-muted small mb-0">Discover technical competitions, workshops, fests and academic seminars</p>
            </div>
            <a href="<?php echo url('student/events.php'); ?>" class="btn btn-sm btn-outline-secondary">
                View All Events <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>

        <div class="row g-4">
            <?php if (empty($featured_events)): ?>
                <div class="col-12">
                    <div class="card card-custom p-5 text-center text-muted">
                        <i class="bi bi-calendar-x fs-1 d-block mb-2"></i>
                        <h5>No Upcoming Events Available</h5>
                        <p class="small mb-0">There are currently no upcoming college events open for registration. Check back soon!</p>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($featured_events as $ev): ?>
                    <?php 
                        $seats_left = max(0, (int)$ev['max_participants'] - (int)$ev['registered_count']);
                        $is_registered = (int)$ev['is_user_registered'] > 0;
                        $deadline_passed = !empty($ev['registration_deadline']) && (strtotime($ev['registration_deadline']) < strtotime(date('Y-m-d')));
                    ?>
                    <div class="col-lg-4 col-md-6">
                        <div class="event-card">
                            <div class="event-card-img-wrapper">
                                <img src="<?php echo url('get-event-image.php?id=' . $ev['id']); ?>" alt="<?php echo e($ev['title']); ?>" class="event-card-img">
                                <div class="position-absolute top-0 end-0 m-3">
                                    <?php echo get_category_badge($ev['category']); ?>
                                </div>
                                <?php if ($is_registered): ?>
                                    <div class="position-absolute top-0 start-0 m-3">
                                        <span class="badge bg-success shadow-sm px-2 py-1">
                                            <i class="bi bi-check-circle-fill me-1"></i>Registered
                                        </span>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="event-card-body">
                                <h5 class="fw-bold text-dark mb-2 text-truncate" title="<?php echo e($ev['title']); ?>">
                                    <?php echo e($ev['title']); ?>
                                </h5>

                                <p class="text-secondary small mb-3 flex-grow-1" style="display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                    <?php echo e($ev['description'] ?? 'Join us for this exciting college event!'); ?>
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
            <?php endif; ?>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
