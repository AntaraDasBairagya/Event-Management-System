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

// Automatically sync event statuses based on event_date (past -> completed, today -> ongoing, future -> upcoming)
sync_event_statuses($conn);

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

    // 4. Ongoing & Upcoming Event Counts
    $res = $conn->query("SELECT COUNT(*) AS total FROM events WHERE status = 'ongoing'");
    $ongoing_count = (int)($res ? $res->fetch_assoc()['total'] : 0);

    $res = $conn->query("SELECT COUNT(*) AS total FROM events WHERE status = 'upcoming'");
    $upcoming_events = (int)($res ? $res->fetch_assoc()['total'] : 0);

    // 5. Events grouped by status for intuitive dashboard tabs
    $res = $conn->query("
        SELECT e.*,
               (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id AND r.status = 'registered') AS registered_count
        FROM events e
        WHERE e.status = 'ongoing'
        ORDER BY e.start_time ASC
    ");
    $ongoing_events_list = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];

    $res = $conn->query("
        SELECT e.*,
               (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id AND r.status = 'registered') AS registered_count
        FROM events e
        WHERE e.status = 'upcoming'
        ORDER BY e.event_date ASC, e.start_time ASC
    ");
    $upcoming_events_list = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];

    $res = $conn->query("
        SELECT e.*,
               (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id AND r.status = 'registered') AS registered_count
        FROM events e
        WHERE e.status = 'completed'
        ORDER BY e.event_date DESC, e.start_time DESC
        LIMIT 10
    ");
    $completed_events_list = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];

    $res = $conn->query("
        SELECT e.*,
               (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id AND r.status = 'registered') AS registered_count
        FROM events e
        WHERE e.status = 'cancelled'
        ORDER BY e.event_date DESC, e.start_time DESC
        LIMIT 10
    ");
    $cancelled_events_list = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];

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
            <div class="d-flex align-items-center gap-2">
                <a href="<?php echo url('admin/students.php'); ?>" class="btn btn-outline-primary d-flex align-items-center gap-2 shadow-sm">
                    <i class="bi bi-mortarboard"></i>
                    <span class="d-none d-sm-inline">Manage Students</span>
                </a>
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
                <a href="<?php echo url('admin/events.php'); ?>" class="text-decoration-none text-reset d-block">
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
                </a>
            </div>

            <div class="col-xl-3 col-sm-6">
                <a href="<?php echo url('admin/students.php'); ?>" class="text-decoration-none text-reset d-block">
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
                </a>
            </div>

            <div class="col-xl-3 col-sm-6">
                <a href="<?php echo url('admin/participants.php'); ?>" class="text-decoration-none text-reset d-block">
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
                </a>
            </div>

            <div class="col-xl-3 col-sm-6">
                <a href="<?php echo url('admin/events.php?status=upcoming'); ?>" class="text-decoration-none text-reset d-block">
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
                </a>
            </div>
        </div>

        <!-- Event Status & Timeline Row -->
        <?php
        $default_tab = !empty($ongoing_events_list) ? 'ongoing' : 'upcoming';
        $renderEventRow = function (array $ev, string $bucket) {
            $ts = strtotime($ev['event_date']);
            $month = $ts ? date('M', $ts) : '--';
            $day = $ts ? date('d', $ts) : '--';
            $rel = format_relative_date($ev['event_date']);
            $registered = (int)$ev['registered_count'];
            $boxClass = $bucket === 'ongoing' ? 'is-ongoing' : ($bucket === 'completed' || $bucket === 'cancelled' ? 'is-completed' : '');
            $relBadgeClass = $bucket === 'ongoing'
                ? 'bg-success-subtle text-success border border-success-subtle'
                : ($bucket === 'completed'
                    ? 'bg-secondary-subtle text-secondary border'
                    : ($bucket === 'cancelled'
                        ? 'bg-danger-subtle text-danger border border-danger-subtle'
                        : 'bg-primary-subtle text-primary border border-primary-subtle'));
            ?>
            <div class="px-3 border-bottom" style="display: grid; grid-template-columns: minmax(0, 1fr) auto; align-items: center; gap: 1rem; padding-top: 0.85rem; padding-bottom: 0.85rem;">
                <div class="d-flex align-items-center gap-3 min-w-0">
                    <div class="date-badge-box <?php echo $boxClass; ?> flex-shrink-0">
                        <div class="date-badge-month"><?php echo e($month); ?></div>
                        <div class="date-badge-day"><?php echo e($day); ?></div>
                    </div>
                    <div class="min-w-0 flex-grow-1">
                        <div class="d-flex align-items-center gap-2 mb-1 min-w-0">
                            <a href="<?php echo url('student/event-details.php?id=' . $ev['id']); ?>" class="fw-bold text-dark text-decoration-none text-truncate d-block min-w-0">
                                <?php echo e($ev['title']); ?>
                            </a>
                            <?php if ($bucket === 'ongoing'): ?>
                                <span class="badge bg-success d-inline-flex align-items-center gap-1 flex-shrink-0">
                                    <span class="status-dot-live"></span> Today
                                </span>
                            <?php elseif ($bucket === 'cancelled'): ?>
                                <span class="badge <?php echo $relBadgeClass; ?> flex-shrink-0">Cancelled</span>
                            <?php else: ?>
                                <span class="badge <?php echo $relBadgeClass; ?> flex-shrink-0"><?php echo e($rel); ?></span>
                            <?php endif; ?>
                            <span class="d-none d-sm-inline-flex flex-shrink-0"><?php echo get_category_badge($ev['category']); ?></span>
                        </div>
                        <div class="small text-muted text-truncate">
                            <span><?php echo format_time($ev['start_time']); ?></span>
                            <span class="mx-1">&bull;</span>
                            <span><?php echo e($ev['venue']); ?></span>
                        </div>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-3 flex-shrink-0">
                    <span class="small fw-semibold text-muted d-none d-md-inline">
                        <?php echo $registered; ?> / <?php echo (int)$ev['max_participants']; ?> seats
                    </span>
                    <div class="d-flex gap-1">
                        <a href="<?php echo url('admin/edit-event.php?id=' . $ev['id']); ?>" class="btn btn-sm btn-outline-secondary" title="Edit Event">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <a href="<?php echo url('admin/event-participants.php?id=' . $ev['id']); ?>" class="btn btn-sm btn-outline-secondary" title="Participants">
                            <i class="bi bi-people"></i>
                        </a>
                    </div>
                </div>
            </div>
            <?php
        };
        ?>
        <div class="row g-4 mb-4">
            <!-- Event Schedule & Status Center -->
            <div class="col-lg-8">
                <div class="card card-custom h-100 overflow-hidden">
                    <div class="card-header bg-white border-bottom py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div>
                            <h5 class="card-title mb-0 fw-bold d-flex align-items-center gap-2">
                                <i class="bi bi-calendar-range text-primary"></i> Events by Status &amp; Date
                            </h5>
                        </div>
                        <a href="<?php echo url('admin/events.php'); ?>" class="btn btn-sm btn-outline-primary">Manage All Events</a>
                    </div>

                    <div class="px-3 pt-3 pb-2 border-bottom bg-light">
                        <ul class="nav nav-pills nav-pills-classical gap-2" id="adminEventStatusTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link <?php echo $default_tab === 'ongoing' ? 'active' : ''; ?> d-flex align-items-center gap-2" id="tab-ongoing" data-bs-toggle="pill" data-bs-target="#pane-ongoing" type="button" role="tab">
                                    <span class="status-dot-live"></span>
                                    Ongoing Today
                                    <span class="badge bg-success rounded-pill"><?php echo count($ongoing_events_list); ?></span>
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link <?php echo $default_tab === 'upcoming' ? 'active' : ''; ?> d-flex align-items-center gap-2" id="tab-upcoming" data-bs-toggle="pill" data-bs-target="#pane-upcoming" type="button" role="tab">
                                    <i class="bi bi-calendar-event"></i>
                                    Upcoming
                                    <span class="badge bg-primary rounded-pill"><?php echo count($upcoming_events_list); ?></span>
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link d-flex align-items-center gap-2" id="tab-completed" data-bs-toggle="pill" data-bs-target="#pane-completed" type="button" role="tab">
                                    <i class="bi bi-check2-circle"></i>
                                    Completed
                                    <span class="badge bg-secondary rounded-pill"><?php echo count($completed_events_list); ?></span>
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link d-flex align-items-center gap-2" id="tab-cancelled" data-bs-toggle="pill" data-bs-target="#pane-cancelled" type="button" role="tab">
                                    <i class="bi bi-x-circle"></i>
                                    Cancelled
                                    <span class="badge bg-danger rounded-pill"><?php echo count($cancelled_events_list); ?></span>
                                </button>
                            </li>
                        </ul>
                    </div>

                    <div class="tab-content" id="adminEventStatusTabsContent">
                        <div class="tab-pane fade <?php echo $default_tab === 'ongoing' ? 'show active' : ''; ?>" id="pane-ongoing" role="tabpanel">
                            <?php if (empty($ongoing_events_list)): ?>
                                <div class="text-center py-5 text-muted">
                                    <i class="bi bi-calendar-check fs-2 d-block mb-2"></i>
                                    <div class="fw-semibold">No events scheduled for today (<?php echo date('d M, Y'); ?>)</div>
                                    <p class="small mb-0">Check the Upcoming tab to see what is coming next.</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($ongoing_events_list as $ev) { $renderEventRow($ev, 'ongoing'); } ?>
                            <?php endif; ?>
                        </div>

                        <div class="tab-pane fade <?php echo $default_tab === 'upcoming' ? 'show active' : ''; ?>" id="pane-upcoming" role="tabpanel">
                            <?php if (empty($upcoming_events_list)): ?>
                                <div class="text-center py-5 text-muted">
                                    <i class="bi bi-calendar-x fs-2 d-block mb-2"></i>
                                    <div class="fw-semibold">No upcoming events scheduled</div>
                                    <p class="small mb-3">Create a new event to open student registrations.</p>
                                    <a href="<?php echo url('admin/add-event.php'); ?>" class="btn btn-sm btn-primary">Create Event</a>
                                </div>
                            <?php else: ?>
                                <?php foreach ($upcoming_events_list as $ev) { $renderEventRow($ev, 'upcoming'); } ?>
                            <?php endif; ?>
                        </div>

                        <div class="tab-pane fade" id="pane-completed" role="tabpanel">
                            <?php if (empty($completed_events_list)): ?>
                                <div class="text-center py-5 text-muted">
                                    <i class="bi bi-clock-history fs-2 d-block mb-2"></i>
                                    <div class="fw-semibold">No completed events yet</div>
                                    <p class="small mb-0">Past events automatically move here after their event date.</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($completed_events_list as $ev) { $renderEventRow($ev, 'completed'); } ?>
                            <?php endif; ?>
                        </div>

                        <div class="tab-pane fade" id="pane-cancelled" role="tabpanel">
                            <?php if (empty($cancelled_events_list)): ?>
                                <div class="text-center py-5 text-muted">
                                    <i class="bi bi-x-circle fs-2 d-block mb-2"></i>
                                    <div class="fw-semibold">No cancelled events</div>
                                    <p class="small mb-0">Cancelled events will appear here.</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($cancelled_events_list as $ev) { $renderEventRow($ev, 'cancelled'); } ?>
                            <?php endif; ?>
                        </div>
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
                            <div class="fw-bold text-dark small mb-2"><i class="bi bi-clock-history me-1 text-primary"></i> Automatic Status Rules</div>
                            <ul class="list-unstyled small text-muted mb-0 d-flex flex-column gap-1">
                                <li><span class="badge bg-success me-1">Ongoing</span> Event date is today (<?php echo date('d M'); ?>)</li>
                                <li><span class="badge bg-primary me-1">Upcoming</span> Event date is in the future</li>
                                <li><span class="badge bg-secondary me-1">Completed</span> Event date has passed</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
