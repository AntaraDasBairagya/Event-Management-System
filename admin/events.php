<?php
/**
 * College Event Management System
 * Admin: Manage Events (List & Filter) (MySQLi)
 */

$page_title = 'Manage Events';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth-check.php';

// Ensure administrator access
require_admin();

sync_event_statuses($conn);

// Handle Search and Filter Query
$search = trim($_GET['search'] ?? '');
$filter_category = trim($_GET['category'] ?? '');
$filter_status = trim($_GET['status'] ?? '');

$sql = "
    SELECT e.*, 
           (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id AND r.status = 'registered') AS registered_count
    FROM events e 
    WHERE 1=1
";
$types = "";
$params = [];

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

if (!empty($filter_status)) {
    $sql .= " AND e.status = ?";
    $types .= "s";
    $params[] = $filter_status;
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
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $events = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
} catch (Exception $e) {
    die("Database query error: " . $e->getMessage());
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
$statuses_list = ['upcoming', 'ongoing', 'completed', 'cancelled'];

$hide_footer = true;
require_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-container">
    <?php require_once __DIR__ . '/../includes/admin-sidebar.php'; ?>

    <main class="dashboard-content">
        <!-- Top header -->
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
            <div class="d-flex align-items-center gap-3">
                <button type="button" class="btn btn-outline-secondary d-lg-none" id="sidebarToggleBtn">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div>
                    <h2 class="h3 fw-bold text-dark mb-1">Manage Events</h2>
                    <p class="text-muted small mb-0">Create, edit, view and manage all college events</p>
                </div>
            </div>
            <div>
                <a href="<?php echo url('admin/add-event.php'); ?>" class="btn btn-primary d-flex align-items-center gap-2 shadow-sm">
                    <i class="bi bi-plus-circle"></i>
                    <span>Add New Event</span>
                </a>
            </div>
        </div>

        <?php echo get_flash(); ?>

        <!-- Search & Filter Card -->
        <div class="card card-custom mb-4">
            <div class="card-body p-3">
                <form method="GET" action="<?php echo url('admin/events.php'); ?>" class="row g-2 align-items-center">
                    <div class="col-lg-5 col-md-4">
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted"><i class="bi bi-search"></i></span>
                            <input type="text" name="search" class="form-control" placeholder="Search by title, venue..." value="<?php echo e($search); ?>">
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-3">
                        <select name="category" class="form-select">
                            <option value="">All Categories</option>
                            <?php foreach ($categories_list as $cat): ?>
                                <option value="<?php echo e($cat); ?>" <?php echo $filter_category === $cat ? 'selected' : ''; ?>>
                                    <?php echo e($cat); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-lg-2 col-md-3">
                        <select name="status" class="form-select">
                            <option value="">All Statuses</option>
                            <?php foreach ($statuses_list as $st): ?>
                                <option value="<?php echo e($st); ?>" <?php echo $filter_status === $st ? 'selected' : ''; ?>>
                                    <?php echo ucfirst($st); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-lg-2 col-md-2 d-flex gap-2">
                        <button type="submit" class="btn btn-primary w-100">Filter</button>
                        <?php if (!empty($search) || !empty($filter_category) || !empty($filter_status)): ?>
                            <a href="<?php echo url('admin/events.php'); ?>" class="btn btn-outline-secondary" title="Reset Filters">
                                <i class="bi bi-x-circle"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <!-- Status Filter Tabs Header -->
        <div class="card card-custom mb-4">
            <div class="card-body py-3 px-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                <h5 class="card-title mb-0 fw-bold">
                    Events <span class="badge bg-primary rounded-pill ms-1"><?php echo count($events); ?></span>
                </h5>
                <div class="d-flex flex-wrap gap-1">
                    <?php
                    $statusTabs = [
                        '' => 'All',
                        'ongoing' => 'Ongoing',
                        'upcoming' => 'Upcoming',
                        'completed' => 'Completed',
                        'cancelled' => 'Cancelled',
                    ];
                    foreach ($statusTabs as $stKey => $stLabel):
                        $tabParams = [];
                        if ($search !== '') $tabParams['search'] = $search;
                        if ($filter_category !== '') $tabParams['category'] = $filter_category;
                        if ($stKey !== '') $tabParams['status'] = $stKey;
                        $tabUrl = url('admin/events.php' . (!empty($tabParams) ? '?' . http_build_query($tabParams) : ''));
                        $isActive = $filter_status === $stKey;
                    ?>
                        <a href="<?php echo $tabUrl; ?>" class="btn btn-sm <?php echo $isActive ? 'btn-primary' : 'btn-outline-secondary'; ?>">
                            <?php echo e($stLabel); ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Rectangular Event Cards Grid -->
        <?php if (empty($events)): ?>
            <div class="card card-custom p-5 text-center text-muted">
                <i class="bi bi-calendar-x fs-1 d-block mb-2"></i>
                <h5>No Events Found</h5>
                <p class="small mb-3">No college events match the selected criteria.</p>
                <div>
                    <a href="<?php echo url('admin/add-event.php'); ?>" class="btn btn-sm btn-primary">Create Your First Event</a>
                </div>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($events as $ev): ?>
                    <?php
                    $status = strtolower($ev['status']);
                    $rel = format_relative_date($ev['event_date']);
                    $registered = (int)$ev['registered_count'];
                    $max = max(1, (int)$ev['max_participants']);
                    $pct = min(100, round(($registered / $max) * 100));
                    $statusBadge = match ($status) {
                        'ongoing' => '<span class="badge bg-success shadow-sm px-2 py-1 d-inline-flex align-items-center gap-1"><span class="status-dot-live"></span> Today</span>',
                        'completed' => '<span class="badge bg-secondary shadow-sm px-2 py-1">Completed</span>',
                        'cancelled' => '<span class="badge bg-danger shadow-sm px-2 py-1">Cancelled</span>',
                        default => '<span class="badge bg-dark bg-opacity-75 text-white shadow-sm px-2 py-1">' . e($rel) . '</span>',
                    };
                    ?>
                    <div class="col-xl-4 col-md-6">
                        <div class="event-card">
                            <a href="<?php echo url('student/event-details.php?id=' . $ev['id']); ?>" class="event-card-img-wrapper d-block">
                                <img src="<?php echo url('get-event-image.php?id=' . $ev['id']); ?>" alt="<?php echo e($ev['title']); ?>" class="event-card-img">
                                <div class="position-absolute top-0 start-0 m-3">
                                    <?php echo $statusBadge; ?>
                                </div>
                                <div class="position-absolute top-0 end-0 m-3">
                                    <?php echo get_category_badge($ev['category']); ?>
                                </div>
                            </a>

                            <div class="event-card-body">
                                <h5 class="font-serif fw-bold mb-2">
                                    <a href="<?php echo url('student/event-details.php?id=' . $ev['id']); ?>" class="text-dark text-decoration-none">
                                        <?php echo e($ev['title']); ?>
                                    </a>
                                </h5>

                                <div class="event-meta">
                                    <i class="bi bi-calendar3 text-primary"></i>
                                    <span><?php echo format_date($ev['event_date']); ?> &bull; <?php echo format_time($ev['start_time']); ?></span>
                                </div>

                                <div class="event-meta">
                                    <i class="bi bi-geo-alt text-danger"></i>
                                    <span><?php echo e($ev['venue']); ?></span>
                                </div>

                                <div class="mt-auto pt-3">
                                    <div class="d-flex justify-content-between align-items-center small mb-1">
                                        <span class="text-muted">Seats</span>
                                        <span class="fw-semibold text-dark"><?php echo $registered; ?> / <?php echo (int)$ev['max_participants']; ?></span>
                                    </div>
                                    <div class="progress mb-3" style="height: 6px;">
                                        <div class="progress-bar <?php echo $pct >= 90 ? 'bg-danger' : ($status === 'ongoing' ? 'bg-success' : 'bg-primary'); ?>" style="width: <?php echo $pct; ?>%"></div>
                                    </div>

                                    <div class="pt-2 border-top d-flex align-items-center gap-2">
                                        <a href="<?php echo url('admin/edit-event.php?id=' . $ev['id']); ?>" class="btn btn-sm btn-primary flex-grow-1">
                                            <i class="bi bi-pencil me-1"></i>Edit
                                        </a>
                                        <a href="<?php echo url('admin/event-participants.php?id=' . $ev['id']); ?>" class="btn btn-sm btn-outline-secondary flex-grow-1">
                                            <i class="bi bi-people me-1"></i>Participants
                                        </a>
                                        <div class="dropdown">
                                            <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-label="More actions">
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                                                <li>
                                                    <a class="dropdown-item py-2" href="<?php echo url('admin/event-participants.php?id=' . $ev['id'] . '&export=excel'); ?>">
                                                        <i class="bi bi-file-earmark-excel me-2 text-success"></i> Export Excel
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item py-2" href="<?php echo url('student/event-details.php?id=' . $ev['id']); ?>" target="_blank">
                                                        <i class="bi bi-eye me-2 text-info"></i> Public Preview
                                                    </a>
                                                </li>
                                                <li><hr class="dropdown-divider"></li>
                                                <li>
                                                    <form action="<?php echo url('admin/delete-event.php'); ?>" method="POST" onsubmit="return confirm('Are you sure you want to delete this event? This will also remove associated registrations and schedules.');">
                                                        <?php echo csrf_field(); ?>
                                                        <input type="hidden" name="event_id" value="<?php echo (int)$ev['id']; ?>">
                                                        <button type="submit" class="dropdown-item py-2 text-danger">
                                                            <i class="bi bi-trash me-2"></i> Delete Event
                                                        </button>
                                                    </form>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
