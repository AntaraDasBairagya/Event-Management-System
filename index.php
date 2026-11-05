<?php
/**
 * College Event Management System
 * Public Homepage (MySQLi)
 */

$page_title = 'Welcome';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth-check.php';

// Fetch Upcoming Events from Database using MySQLi
try {
    $res = $conn->query("
        SELECT e.*, 
               (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id AND r.status = 'registered') AS registered_count
        FROM events e 
        WHERE e.status = 'upcoming' AND e.event_date >= CURDATE()
        ORDER BY e.event_date ASC 
        LIMIT 6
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

<!-- Hero Section with High-Contrast Clear Text -->
<section class="hero-section">
    <div class="container py-4">
        <div class="row align-items-center">
            <div class="col-lg-7 text-center text-lg-start mb-5 mb-lg-0">
                <span class="badge bg-primary bg-opacity-25 text-white border border-primary-subtle px-3 py-2 rounded-pill mb-3 small fw-semibold">
                    <i class="bi bi-mortarboard-fill me-1"></i> Official College Portal &bull; Academic Year 2026
                </span>
                <h1 class="hero-title mb-3" style="color: #ffffff !important; text-shadow: 0 2px 10px rgba(0,0,0,0.5);">
                    Connect, Learn &amp; Celebrate at Campus Events
                </h1>
                <p class="hero-lead lead mb-4 pe-lg-4" style="color: #e2e8f0 !important; font-size: 1.15rem; line-height: 1.6;">
                    The complete centralized platform for college hackathons, technical workshops, cultural celebrations, sports meets and academic conferences.
                </p>

                <div class="d-flex flex-wrap gap-3 justify-content-center justify-content-lg-start">
                    <?php if (is_logged_in()): ?>
                        <a href="<?php echo get_user_role() === 'admin' ? url('admin/events.php') : url('student/events.php'); ?>" class="btn btn-primary btn-lg px-4 fw-semibold shadow">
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
                        <a href="<?php echo url('auth/student-login.php'); ?>" class="btn btn-primary btn-lg px-4 fw-semibold shadow">
                            <i class="bi bi-lock-fill me-2"></i> Sign In to Explore Events
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-lg-5">
                <!-- Dual Portal Selector Card -->
                <div class="card card-custom border-0 shadow-lg rounded-4 overflow-hidden text-dark p-4 bg-white">
                    <div class="text-center mb-4">
                        <span class="badge bg-light text-primary border border-primary-subtle px-3 py-1 mb-2">Campus Access</span>
                        <h4 class="fw-bold mb-1 text-dark">Select Your Portal</h4>
                        <p class="small mb-0" style="color: #64748b !important; font-size: 0.875rem;">Separate dedicated modules for students and organizers</p>
                    </div>

                    <!-- Student Box -->
                    <div class="p-3 rounded-3 border mb-3 bg-light hover-shadow transition">
                        <div class="d-flex align-items-center gap-3">
                            <div class="bg-primary text-white rounded-3 p-3 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                                <i class="bi bi-mortarboard-fill fs-4"></i>
                            </div>
                            <div class="flex-grow-1">
                                <h6 class="fw-bold mb-0 text-dark">Student Portal</h6>
                                <p class="small mb-0" style="color: #64748b !important; font-size: 0.85rem;">Register for events, check schedules &amp; bookings</p>
                            </div>
                        </div>
                        <div class="d-flex gap-2 mt-3 pt-2 border-top">
                            <a href="<?php echo url('auth/student-login.php'); ?>" class="btn btn-sm btn-primary w-50">Sign In</a>
                            <a href="<?php echo url('auth/student-register.php'); ?>" class="btn btn-sm btn-outline-primary w-50">Register</a>
                        </div>
                    </div>

                    <!-- Admin Box -->
                    <div class="p-3 rounded-3 border bg-light hover-shadow transition">
                        <div class="d-flex align-items-center gap-3">
                            <div class="bg-danger text-white rounded-3 p-3 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                                <i class="bi bi-shield-lock-fill fs-4"></i>
                            </div>
                            <div class="flex-grow-1">
                                <h6 class="fw-bold mb-0 text-dark">Administrator Portal</h6>
                                <p class="small mb-0" style="color: #64748b !important; font-size: 0.85rem;">Publish events, manage participants &amp; timetables</p>
                            </div>
                        </div>
                        <div class="d-flex gap-2 mt-3 pt-2 border-top">
                            <a href="<?php echo url('auth/admin-login.php'); ?>" class="btn btn-sm btn-danger w-50">Admin Sign In</a>
                            <a href="<?php echo url('auth/admin-register.php'); ?>" class="btn btn-sm btn-outline-danger w-50">Admin Sign Up</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Quick Stats Counter -->
<section class="py-4 bg-white border-bottom shadow-sm">
    <div class="container">
        <div class="row g-3 text-center">
            <div class="col-md-4 col-sm-6">
                <div class="py-2">
                    <div class="fs-2 fw-bold text-primary mb-0"><?php echo (int)($stats['total_events'] ?? 0); ?>+</div>
                    <div class="text-muted small text-uppercase fw-semibold">College Events</div>
                </div>
            </div>
            <div class="col-md-4 col-sm-6">
                <div class="py-2">
                    <div class="fs-2 fw-bold text-success mb-0"><?php echo (int)($stats['total_students'] ?? 0); ?>+</div>
                    <div class="text-muted small text-uppercase fw-semibold">Registered Students</div>
                </div>
            </div>
            <div class="col-md-4 col-sm-12">
                <div class="py-2">
                    <div class="fs-2 fw-bold text-warning mb-0"><?php echo (int)($stats['total_registrations'] ?? 0); ?>+</div>
                    <div class="text-muted small text-uppercase fw-semibold">Event Registrations</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Upcoming Events Section -->
<section class="py-5">
    <div class="container py-3">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
            <div>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-1 mb-2">Campus Catalog</span>
                <h2 class="fw-bold text-dark mb-1">Featured Upcoming Events</h2>
                <p class="text-muted small mb-0">Discover and register for upcoming college activities and competitions</p>
            </div>
            <?php if (is_logged_in()): ?>
                <div>
                    <a href="<?php echo get_user_role() === 'admin' ? url('admin/events.php') : url('student/events.php'); ?>" class="btn btn-outline-primary px-3">
                        View All Events <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <?php echo get_flash(); ?>

        <?php if (!is_logged_in()): ?>
            <!-- Restricted Access Message when NOT Logged In -->
            <div class="card card-custom border-0 shadow-sm rounded-4 p-4 text-center bg-white">
                <div class="d-inline-flex p-3 bg-primary bg-opacity-10 text-primary rounded-circle mb-3 mx-auto" style="width: 60px; height: 60px; align-items: center; justify-content: center;">
                    <i class="bi bi-shield-lock-fill fs-2"></i>
                </div>
                <h4 class="fw-bold text-dark mb-2">Sign In to Browse Campus Events</h4>
                <p class="text-secondary mb-3 mx-auto small" style="max-width: 500px;">
                    Event details, schedules and seat registration are exclusive to verified college members.
                </p>
                <div class="d-flex gap-2 justify-content-center">
                    <a href="<?php echo url('auth/student-login.php'); ?>" class="btn btn-primary px-4 py-2 fw-medium">
                        Student Sign In
                    </a>
                    <a href="<?php echo url('auth/student-register.php'); ?>" class="btn btn-outline-primary px-4 py-2 fw-medium">
                        Register
                    </a>
                </div>
            </div>
        <?php else: ?>
            <!-- Event Cards Grid for Authenticated Users -->
            <div class="row g-4">
                <?php if (empty($upcoming_events)): ?>
                    <div class="col-12">
                        <div class="card card-custom p-5 text-center text-muted">
                            <i class="bi bi-calendar-x fs-1 d-block mb-2"></i>
                            <h5>No Upcoming Events Posted</h5>
                            <p class="small mb-3">Check back soon for new events or contact college administration.</p>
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
                                    <div class="position-absolute top-0 end-0 m-3">
                                        <?php echo get_category_badge($ev['category']); ?>
                                    </div>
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

                                    <div class="pt-2 border-top">
                                        <a href="<?php echo url('student/event-details.php?id=' . $ev['id']); ?>" class="btn btn-primary w-100 py-2 fw-medium">
                                            View Details &amp; Register
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
