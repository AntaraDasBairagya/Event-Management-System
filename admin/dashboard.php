<?php
/**
 * College Event Management System
 * Admin Dashboard (MySQLi)
 */

$page_title = 'Admin Dashboard';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth-check.php';

// Ensure user is an authenticated administrator
require_admin();

$user = get_logged_user();

// Fetch dynamic statistics from MySQL using MySQLi
try {
    // 1. Total Events
    $res = $conn->query("SELECT COUNT(*) AS total FROM events");
    $total_events = (int)($res ? $res->fetch_assoc()['total'] : 0);

    // 2. Total Students
    $res = $conn->query("SELECT COUNT(*) AS total FROM users WHERE role = 'student'");
    $total_students = (int)($res ? $res->fetch_assoc()['total'] : 0);

    // 3. Total Registrations
    $res = $conn->query("SELECT COUNT(*) AS total FROM registrations WHERE status = 'registered'");
    $total_registrations = (int)($res ? $res->fetch_assoc()['total'] : 0);

    // 4. Upcoming Events
    $res = $conn->query("SELECT COUNT(*) AS total FROM events WHERE event_date >= CURDATE() AND status = 'upcoming'");
    $upcoming_events = (int)($res ? $res->fetch_assoc()['total'] : 0);

    // 5. Recent Events (Last 5)
    $res = $conn->query("
        SELECT e.*, 
               (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id AND r.status = 'registered') AS registered_count
        FROM events e 
        ORDER BY e.created_at DESC 
        LIMIT 5
    ");
    $recent_events = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];

    // 6. Recent Registrations (Last 5)
    $res = $conn->query("
        SELECT r.id, r.registration_date, r.status,
               u.name AS student_name, u.student_id, u.department,
               e.title AS event_title, e.id AS event_id, e.event_date
        FROM registrations r
        JOIN users u ON r.user_id = u.id
        JOIN events e ON r.event_id = e.id
        ORDER BY r.registration_date DESC
        LIMIT 5
    ");
    $recent_registrations = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];

    // 7. Category Distribution
    $res = $conn->query("
        SELECT category, COUNT(*) as count 
        FROM events 
        GROUP BY category 
        ORDER BY count DESC
    ");
    $categories = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];

} catch (Exception $e) {
    die("Database error loading dashboard: " . $e->getMessage());
}

$hide_footer = true; // Use dashboard layout without default full-width footer
require_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-container">
    <?php require_once __DIR__ . '/../includes/admin-sidebar.php'; ?>

    <main class="dashboard-content">
        <!-- Topbar / Mobile toggle -->
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div class="d-flex align-items-center gap-3">
                <button type="button" class="btn btn-outline-secondary d-lg-none" id="sidebarToggleBtn">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div>
                    <h2 class="h3 fw-bold text-dark mb-1">Admin Dashboard</h2>
                    <p class="text-muted small mb-0">Overview of college events, registrations and student activity</p>
                </div>
            </div>
            <div>
                <a href="<?php echo url('admin/add-event.php'); ?>" class="btn btn-primary d-flex align-items-center gap-2 shadow-sm">
                    <i class="bi bi-plus-circle"></i>
                    <span class="d-none d-sm-inline">Create Event</span>
                </a>
            </div>
        </div>

        <?php echo get_flash(); ?>

        <!-- Stat Cards Row -->
        <div class="row g-3 mb-4">
            <div class="col-xl-3 col-sm-6">
                <div class="stat-card">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="stat-label">Total Events</div>
                            <div class="stat-number"><?php echo $total_events; ?></div>
                        </div>
                        <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                            <i class="bi bi-calendar-event"></i>
                        </div>
                    </div>
                </div>
            </div>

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
                            <div class="stat-label">Total Registrations</div>
                            <div class="stat-number"><?php echo $total_registrations; ?></div>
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
                            <div class="stat-label">Upcoming Events</div>
                            <div class="stat-number"><?php echo $upcoming_events; ?></div>
                        </div>
                        <div class="stat-icon bg-info bg-opacity-10 text-info">
                            <i class="bi bi-hourglass-split"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Tables Row -->
        <div class="row g-4 mb-4">
            <!-- Recent Events -->
            <div class="col-lg-8">
                <div class="card card-custom h-100">
                    <div class="card-header bg-white border-bottom py-3 d-flex align-items-center justify-content-between">
                        <h5 class="card-title mb-0 fw-bold d-flex align-items-center gap-2">
                            <i class="bi bi-calendar3 text-primary"></i> Recent Events
                        </h5>
                        <a href="<?php echo url('admin/events.php'); ?>" class="btn btn-sm btn-outline-primary">View All</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-custom table-hover">
                            <thead>
                                <tr>
                                    <th>Event Title</th>
                                    <th>Category</th>
                                    <th>Date</th>
                                    <th>Seats</th>
                                    <th>Status</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($recent_events)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-4 text-muted">
                                            <i class="bi bi-calendar-x fs-3 d-block mb-2"></i>
                                            No events found. Click "Create Event" to post an event.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($recent_events as $ev): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <img src="<?php echo url('get-event-image.php?id=' . $ev['id']); ?>" alt="" class="rounded" style="width: 38px; height: 38px; object-fit: cover;">
                                                    <div>
                                                        <a href="<?php echo url('admin/edit-event.php?id=' . $ev['id']); ?>" class="fw-semibold text-dark text-decoration-none">
                                                            <?php echo e($ev['title']); ?>
                                                        </a>
                                                        <div class="text-muted small"><?php echo e($ev['venue']); ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td><?php echo get_category_badge($ev['category']); ?></td>
                                            <td class="small"><?php echo format_date($ev['event_date']); ?></td>
                                            <td class="small">
                                                <span class="fw-bold"><?php echo (int)$ev['registered_count']; ?></span> / <?php echo (int)$ev['max_participants']; ?>
                                            </td>
                                            <td><?php echo get_status_badge($ev['status']); ?></td>
                                            <td class="text-end">
                                                <a href="<?php echo url('admin/edit-event.php?id=' . $ev['id']); ?>" class="btn btn-sm btn-light border" title="Edit Event">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <a href="<?php echo url('admin/participants.php?event_id=' . $ev['id']); ?>" class="btn btn-sm btn-light border text-primary" title="View Registered Participants">
                                                    <i class="bi bi-people"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Categories & Quick Summary -->
            <div class="col-lg-4">
                <div class="card card-custom h-100">
                    <div class="card-header bg-white border-bottom py-3">
                        <h5 class="card-title mb-0 fw-bold d-flex align-items-center gap-2">
                            <i class="bi bi-tags text-primary"></i> Events by Category
                        </h5>
                    </div>
                    <div class="card-body p-3">
                        <?php if (empty($categories)): ?>
                            <p class="text-muted text-center py-4 mb-0">No event categories yet.</p>
                        <?php else: ?>
                            <div class="list-group list-group-flush">
                                <?php foreach ($categories as $cat): ?>
                                    <div class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-bottom">
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="p-1 rounded-circle bg-primary bg-opacity-25" style="width: 8px; height: 8px;"></span>
                                            <span class="fw-medium text-dark"><?php echo e($cat['category']); ?></span>
                                        </div>
                                        <span class="badge bg-secondary-subtle text-dark border rounded-pill px-3 py-1"><?php echo (int)$cat['count']; ?> events</span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <div class="mt-4 p-3 rounded-3 bg-light border">
                            <div class="fw-bold text-dark small mb-1"><i class="bi bi-info-circle me-1 text-primary"></i> Storage Architecture</div>
                            <p class="text-muted small mb-0">
                                Event banners are stored directly in MySQL as <strong>LONGBLOB</strong> binary objects using <strong>MySQLi</strong>, without using local file system uploads.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Registrations -->
        <div class="card card-custom">
            <div class="card-header bg-white border-bottom py-3 d-flex align-items-center justify-content-between">
                <h5 class="card-title mb-0 fw-bold d-flex align-items-center gap-2">
                    <i class="bi bi-ticket-detailed text-primary"></i> Recent Student Registrations
                </h5>
                <a href="<?php echo url('admin/participants.php'); ?>" class="btn btn-sm btn-outline-primary">View All Participants</a>
            </div>
            <div class="table-responsive">
                <table class="table table-custom table-hover">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Student ID</th>
                            <th>Department</th>
                            <th>Registered Event</th>
                            <th>Registration Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recent_registrations)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">
                                    <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                                    No registrations recorded yet.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recent_registrations as $reg): ?>
                                <tr>
                                    <td class="fw-semibold text-dark"><?php echo e($reg['student_name']); ?></td>
                                    <td><span class="badge bg-light text-dark border"><?php echo e($reg['student_id'] ?? 'N/A'); ?></span></td>
                                    <td class="small text-muted"><?php echo e($reg['department'] ?? 'General'); ?></td>
                                    <td>
                                        <a href="<?php echo url('admin/participants.php?event_id=' . $reg['event_id']); ?>" class="text-primary text-decoration-none fw-medium">
                                            <?php echo e($reg['event_title']); ?>
                                        </a>
                                    </td>
                                    <td class="small"><?php echo format_date($reg['registration_date']); ?></td>
                                    <td><?php echo get_status_badge($reg['status']); ?></td>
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
