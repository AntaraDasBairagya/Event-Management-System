<?php
/**
 * College Event Management System
 * Student: Browse All Events (MySQLi)
 * 
 * Access is restricted to authenticated students only.
 */

$page_title = 'Browse All Events';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth-check.php';

// Strict requirement: User MUST be logged in to browse events
if (!is_logged_in()) {
    set_flash('warning', 'Access Restricted: You must log in or register to browse college events.');
    header('Location: ' . url('auth/student-login.php'));
    exit;
}

// If logged in as admin, redirect to admin events management
if (get_user_role() === 'admin') {
    header('Location: ' . url('admin/events.php'));
    exit;
}

// Student details
sync_event_statuses($conn);
$user = get_logged_user();
$student_id_val = (int)$user['id'];

// Search and Filter parameters
$search = trim($_GET['search'] ?? '');
$filter_category = trim($_GET['category'] ?? '');

$sql = "
    SELECT e.*, 
           (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id AND r.status = 'registered') AS registered_count,
           (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id AND r.user_id = ? AND r.status = 'registered') AS is_user_registered
    FROM events e 
    WHERE e.status != 'cancelled'
";
$types = "i";
$params = [$student_id_val];

if (!empty($search)) {
    $sql .= " AND (e.title LIKE ? OR e.venue LIKE ? OR e.description LIKE ?)";
    $term = "%{$search}%";
    $types .= "sss";
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
}

if (!empty($filter_category)) {
    $sql .= " AND e.category = ?";
    $types .= "s";
    $params[] = $filter_category;
}

$sql .= " ORDER BY
    CASE e.status
        WHEN 'ongoing' THEN 1
        WHEN 'upcoming' THEN 2
        WHEN 'completed' THEN 3
        WHEN 'cancelled' THEN 4
        ELSE 5
    END ASC,
    CASE WHEN e.status IN ('ongoing', 'upcoming') THEN e.event_date END ASC,
    CASE WHEN e.status IN ('completed', 'cancelled') THEN e.event_date END DESC,
    e.start_time ASC";

try {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    $events = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
} catch (Exception $e) {
    die("Database error loading events: " . $e->getMessage());
}

$categories_list = EVENT_CATEGORIES;
$catRes = $conn->query("SELECT DISTINCT category FROM events WHERE category IS NOT NULL AND category != '' AND LOWER(category) != 'other' ORDER BY category ASC");
if ($catRes) {
    foreach ($catRes->fetch_all(MYSQLI_ASSOC) as $cRow) {
        if (!in_array($cRow['category'], $categories_list, true)) {
            $categories_list[] = $cRow['category'];
        }
    }
}

$hide_footer = true;
require_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-container">
    <?php require_once __DIR__ . '/../includes/student-sidebar.php'; ?>

    <main class="dashboard-content">
        <!-- Top Title Bar -->
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div class="d-flex align-items-center gap-3">
                <button type="button" class="btn btn-outline-secondary d-lg-none" id="sidebarToggleBtn">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div>
                    <h2 class="h3 fw-bold text-dark mb-1">Browse All Events</h2>
                    <p class="text-muted small mb-0">Discover and register for upcoming college competitions, workshops and seminars</p>
                </div>
            </div>
        </div>

        <?php echo get_flash(); ?>

        <!-- Search & Filter Bar -->
        <div class="card card-custom mb-4">
            <div class="card-body p-3">
                <form method="GET" action="<?php echo url('student/events.php'); ?>" class="row g-2 align-items-center">
                    <div class="col-md-7">
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted"><i class="bi bi-search"></i></span>
                            <input type="text" name="search" class="form-control" placeholder="Search events by name, venue or keywords..." value="<?php echo e($search); ?>">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <select name="category" class="form-select">
                            <option value="">All Categories</option>
                            <?php foreach ($categories_list as $cat): ?>
                                <option value="<?php echo e($cat); ?>" <?php echo $filter_category === $cat ? 'selected' : ''; ?>>
                                    <?php echo e($cat); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex gap-2">
                        <button type="submit" class="btn btn-primary w-100">Search</button>
                        <?php if (!empty($search) || !empty($filter_category)): ?>
                            <a href="<?php echo url('student/events.php'); ?>" class="btn btn-outline-secondary" title="Reset">
                                <i class="bi bi-x-circle"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <!-- Event Cards Grid -->
        <div class="row g-4">
            <?php if (empty($events)): ?>
                <div class="col-12">
                    <div class="card card-custom p-5 text-center text-muted">
                        <i class="bi bi-calendar-x fs-1 d-block mb-2"></i>
                        <h5>No Events Found</h5>
                        <p class="small mb-0">No college events matched your search criteria. Try a different category or keyword.</p>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($events as $ev): ?>
                    <?php 
                        $seats_left = max(0, (int)$ev['max_participants'] - (int)$ev['registered_count']);
                        $is_registered = (int)$ev['is_user_registered'] > 0;
                        $is_ongoing = $ev['status'] === 'ongoing';
                        $is_completed = $ev['status'] === 'completed' || strtotime($ev['event_date']) < strtotime(date('Y-m-d'));
                        $deadline_passed = !$is_ongoing && !$is_completed && !is_registration_open($ev);
                        $reg_countdown = format_registration_countdown($ev['registration_deadline'], $ev['status'], $ev['event_date'], $ev['start_time']);
                    ?>
                    <div class="col-xl-4 col-md-6">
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
                                <?php elseif ($is_ongoing): ?>
                                    <div class="position-absolute top-0 start-0 m-3 d-flex flex-wrap gap-1">
                                        <span class="badge bg-success shadow-sm px-2 py-1 d-inline-flex align-items-center gap-1">
                                            <span class="status-dot-live"></span> Ongoing
                                        </span>
                                        <span class="badge bg-secondary shadow-sm px-2 py-1">Registration Closed</span>
                                    </div>
                                <?php elseif ($is_completed): ?>
                                    <div class="position-absolute top-0 start-0 m-3">
                                        <span class="badge bg-secondary shadow-sm px-2 py-1">Completed</span>
                                    </div>
                                <?php elseif ($seats_left <= 0): ?>
                                    <div class="position-absolute top-0 start-0 m-3">
                                        <span class="badge bg-danger shadow-sm px-2 py-1">Full</span>
                                    </div>
                                <?php elseif ($deadline_passed): ?>
                                    <div class="position-absolute top-0 start-0 m-3">
                                        <span class="badge bg-secondary shadow-sm px-2 py-1">Registration Closed</span>
                                    </div>
                                <?php elseif ($reg_countdown !== ''): ?>
                                    <div class="position-absolute top-0 start-0 m-3">
                                        <span class="badge bg-dark bg-opacity-75 text-white shadow-sm px-2 py-1">
                                            <i class="bi bi-hourglass-split me-1 text-warning"></i><?php echo e($reg_countdown); ?>
                                        </span>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="event-card-body">
                                <h5 class="fw-bold text-dark mb-2 text-truncate" title="<?php echo e($ev['title']); ?>">
                                    <?php echo e($ev['title']); ?>
                                </h5>

                                <p class="text-secondary small mb-3 flex-grow-1 line-clamp-2">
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
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
