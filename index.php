<?php
/**
 * College Event Management System
 * Public Homepage (MySQLi)
 */

$page_title = 'Welcome';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth-check.php';

// Automatically sync event statuses by date before querying
sync_event_statuses($conn);

// Fetch Ongoing & Upcoming Events from Database using MySQLi
try {
    $res = $conn->query("
        SELECT e.*, 
               (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id AND r.status = 'registered') AS registered_count
        FROM events e 
        WHERE e.status IN ('ongoing', 'upcoming')
        ORDER BY e.event_date ASC, e.start_time ASC
    ");
    $upcoming_events = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];

    // Key Statistics for Landing Page
    $statsRes = $conn->query("
        SELECT 
            (SELECT COUNT(*) FROM events) AS total_events,
            (SELECT COUNT(*) FROM users WHERE role = 'student') AS total_students,
            (SELECT COUNT(*) FROM registrations WHERE status = 'registered') AS total_registrations
    ");
    $stats = $statsRes ? $statsRes->fetch_assoc() : [];

} catch (Exception $e) {
    die("Database error loading homepage: " . $e->getMessage());
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<!-- Hero Section -->
<section class="hero-section">
    <div class="container py-4 py-lg-5">
        <div class="row align-items-center g-4 g-lg-5">
            <div class="col-lg-7 text-center text-lg-start">
                <span class="badge rounded-pill px-3 py-2 mb-3 small fw-semibold border" style="background: rgba(212, 168, 67, 0.14); color: #f6e7c1; border-color: rgba(212, 168, 67, 0.45) !important; letter-spacing: 0.04em;">
                    <i class="bi bi-mortarboard-fill me-1"></i> Official University Portal &bull; Academic Year 2026
                </span>
                <h1 class="hero-title font-serif mb-3">
                    Connect, Learn &amp; Celebrate at Campus Events
                </h1>
                <p class="hero-lead lead mb-4 pe-lg-4">
                    The centralized collegiate platform for hackathons, technical symposia, cultural festivals, athletic meets, and academic conferences.
                </p>

                <div class="d-flex flex-wrap gap-3 justify-content-center justify-content-lg-start">
                    <?php if (is_logged_in()): ?>
                        <a href="<?php echo get_user_role() === 'admin' ? url('admin/events.php') : url('student/events.php'); ?>" class="btn btn-primary btn-lg px-4 fw-semibold shadow-sm">
                            <i class="bi bi-compass me-2"></i> Browse Events
                        </a>
                        <?php if (get_user_role() === 'admin'): ?>
                            <a href="<?php echo url('admin/dashboard.php'); ?>" class="btn btn-danger btn-lg px-4 fw-semibold">
                                <i class="bi bi-speedometer2 me-2"></i> Admin Dashboard
                            </a>
                        <?php else: ?>
                            <a href="<?php echo url('student/dashboard.php'); ?>" class="btn btn-outline-light btn-lg px-4 fw-semibold">
                                <i class="bi bi-speedometer2 me-2"></i> Student Dashboard
                            </a>
                        <?php endif; ?>
                    <?php else: ?>
                        <a href="<?php echo url('auth/student-login.php'); ?>" class="btn btn-primary btn-lg px-4 fw-semibold shadow-sm">
                            <i class="bi bi-lock-fill me-2"></i> Sign In to Explore Events
                        </a>
                        <a href="#upcoming-events" class="btn btn-outline-light btn-lg px-4 fw-semibold">
                            <i class="bi bi-calendar-event me-2"></i> View Calendar
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-lg-5">
                <!-- Dual Portal Selector Card -->
                <div class="card card-custom border-0 shadow-lg rounded-4 overflow-hidden p-4">
                    <div class="text-center mb-4">
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-1 mb-2">Campus Access</span>
                        <h4 class="font-serif fw-bold mb-1">Select Your Portal</h4>
                        <p class="text-muted small mb-0">Dedicated access for students and event organizers</p>
                    </div>

                    <!-- Student Box -->
                    <div class="portal-option-card p-3 rounded-3 border mb-3">
                        <div class="d-flex align-items-center gap-3">
                            <div class="bg-primary text-white rounded-3 p-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 48px; height: 48px;">
                                <i class="bi bi-mortarboard-fill fs-4"></i>
                            </div>
                            <div class="flex-grow-1">
                                <h6 class="fw-bold mb-1">Student Portal</h6>
                                <p class="text-muted small mb-0">Register for events, check schedules &amp; bookings</p>
                            </div>
                        </div>
                        <div class="d-flex gap-2 mt-3 pt-2 border-top">
                            <a href="<?php echo url('auth/student-login.php'); ?>" class="btn btn-sm btn-primary w-50 fw-medium">Sign In</a>
                            <a href="<?php echo url('auth/student-register.php'); ?>" class="btn btn-sm btn-outline-primary w-50 fw-medium">Register</a>
                        </div>
                    </div>

                    <!-- Admin Box -->
                    <div class="portal-option-card p-3 rounded-3 border">
                        <div class="d-flex align-items-center gap-3">
                            <div class="bg-danger text-white rounded-3 p-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 48px; height: 48px;">
                                <i class="bi bi-shield-lock-fill fs-4"></i>
                            </div>
                            <div class="flex-grow-1">
                                <h6 class="fw-bold mb-1">Administrator Portal</h6>
                                <p class="text-muted small mb-0">Publish events, manage participants &amp; timetables</p>
                            </div>
                        </div>
                        <div class="d-flex gap-2 mt-3 pt-2 border-top">
                            <a href="<?php echo url('auth/admin-login.php'); ?>" class="btn btn-sm btn-danger w-50 fw-medium">Admin Sign In</a>
                            <a href="<?php echo url('auth/admin-register.php'); ?>" class="btn btn-sm btn-outline-danger w-50 fw-medium">Admin Sign Up</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Quick Stats Counter -->
<section class="stat-band card-custom rounded-0 border-start-0 border-end-0 border-top-0 py-4 shadow-sm">
    <div class="container">
        <div class="row g-3 text-center align-items-center">
            <div class="col-md-4 col-sm-6 position-relative">
                <div class="py-2">
                    <div class="fs-2 fw-bold font-serif text-primary mb-1"><?php echo (int)($stats['total_events'] ?? 0); ?>+</div>
                    <div class="text-muted small text-uppercase fw-semibold" style="letter-spacing: 0.06em;">College Events</div>
                </div>
                <div class="d-none d-md-block position-absolute end-0 top-50 translate-middle-y vr opacity-25" style="height: 2.5rem;"></div>
            </div>
            <div class="col-md-4 col-sm-6 position-relative">
                <div class="py-2">
                    <div class="fs-2 fw-bold font-serif text-success mb-1"><?php echo (int)($stats['total_students'] ?? 0); ?>+</div>
                    <div class="text-muted small text-uppercase fw-semibold" style="letter-spacing: 0.06em;">Registered Students</div>
                </div>
                <div class="d-none d-md-block position-absolute end-0 top-50 translate-middle-y vr opacity-25" style="height: 2.5rem;"></div>
            </div>
            <div class="col-md-4 col-sm-12">
                <div class="py-2">
                    <div class="fs-2 fw-bold font-serif text-warning mb-1"><?php echo (int)($stats['total_registrations'] ?? 0); ?>+</div>
                    <div class="text-muted small text-uppercase fw-semibold" style="letter-spacing: 0.06em;">Event Registrations</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Upcoming Events Section -->
<section class="py-5" id="upcoming-events">
    <div class="container py-3">
        <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4 pb-2 border-bottom">
            <div>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-1 mb-2">Campus Catalog</span>
                <h2 class="font-serif fw-bold mb-1">Featured Upcoming Events</h2>
                <p class="text-muted small mb-0">Discover and register for upcoming college activities, symposia, and competitions</p>
            </div>
            <?php if (is_logged_in()): ?>
                <div>
                    <a href="<?php echo get_user_role() === 'admin' ? url('admin/events.php') : url('student/events.php'); ?>" class="btn btn-outline-primary px-3 fw-medium">
                        View All Events <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <?php echo get_flash(); ?>

        <!-- Event Cards Grid -->
        <div class="row g-4 mt-1">
            <?php if (empty($upcoming_events)): ?>
                <div class="col-12">
                    <div class="card card-custom p-5 text-center text-muted">
                        <i class="bi bi-calendar-x fs-1 d-block mb-2"></i>
                        <h5 class="font-serif">No Upcoming Events Posted</h5>
                        <p class="small mb-0">Check back soon for new events or contact college administration.</p>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($upcoming_events as $ev): ?>
                    <?php
                        $seats_left = max(0, (int)$ev['max_participants'] - (int)$ev['registered_count']);
                    ?>
                    <div class="col-lg-4 col-md-6">
                        <div class="event-card">
                            <div class="event-card-img-wrapper">
                                <img src="<?php echo url('get-event-image.php?id=' . $ev['id']); ?>" alt="<?php echo e($ev['title']); ?>" class="event-card-img">
                                <div class="position-absolute top-0 start-0 end-0 p-3 d-flex align-items-start justify-content-between gap-2">
                                    <div class="d-flex flex-wrap gap-1 min-w-0">
                                        <?php if ($ev['status'] === 'ongoing'): ?>
                                            <span class="badge bg-success shadow-sm px-2 py-1 d-inline-flex align-items-center gap-1">
                                                <span class="status-dot-live"></span> Ongoing
                                            </span>
                                            <span class="badge bg-secondary shadow-sm px-2 py-1">Registration Closed</span>
                                        <?php else: ?>
                                            <?php $cd = format_registration_countdown($ev['registration_deadline'], $ev['status'], $ev['event_date'], $ev['start_time']); ?>
                                            <span class="badge bg-dark bg-opacity-75 text-white shadow-sm px-2 py-1 text-truncate">
                                                <i class="bi bi-hourglass-split me-1 text-warning"></i><?php echo e($cd !== '' ? $cd : format_relative_date($ev['event_date'])); ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="flex-shrink-0">
                                        <?php echo get_category_badge($ev['category']); ?>
                                    </div>
                                </div>
                            </div>

                            <div class="event-card-body">
                                <h5 class="font-serif fw-bold mb-2 text-truncate" title="<?php echo e($ev['title']); ?>">
                                    <?php echo e($ev['title']); ?>
                                </h5>

                                <p class="text-muted small mb-3 flex-grow-1 line-clamp-2">
                                    <?php echo e($ev['description'] ?? 'Join us for this upcoming college event.'); ?>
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

                                <div class="pt-3 mt-auto border-top">
                                    <?php if (is_logged_in()): ?>
                                        <a href="<?php echo url('student/event-details.php?id=' . $ev['id']); ?>" class="btn btn-primary w-100 py-2 fw-medium">
                                            View Details &amp; Register
                                        </a>
                                    <?php else: ?>
                                        <a href="<?php echo url('auth/student-login.php'); ?>" class="btn btn-outline-primary w-100 py-2 fw-medium">
                                            <i class="bi bi-lock-fill me-1"></i> Sign In to Participate
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
