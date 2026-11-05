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

$sql .= " ORDER BY e.event_date DESC, e.start_time ASC";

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

$categories_list = ['Technical', 'Cultural', 'Sports', 'Academic', 'Workshop', 'Seminar', 'Other'];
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

        <!-- Events Table -->
        <div class="card card-custom overflow-hidden">
            <div class="card-header bg-white border-bottom py-3 d-flex align-items-center justify-content-between">
                <h5 class="card-title mb-0 fw-bold">
                    Total Events: <span class="badge bg-primary rounded-pill"><?php echo count($events); ?></span>
                </h5>
            </div>
            <div class="table-responsive">
                <table class="table table-custom table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Banner</th>
                            <th>Event Title</th>
                            <th>Category</th>
                            <th>Date &amp; Time</th>
                            <th>Venue</th>
                            <th>Registration</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($events)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <i class="bi bi-calendar-x fs-1 d-block mb-2"></i>
                                    <h5>No Events Found</h5>
                                    <p class="small mb-3">No college events match the selected criteria.</p>
                                    <a href="<?php echo url('admin/add-event.php'); ?>" class="btn btn-sm btn-primary">Create Your First Event</a>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($events as $ev): ?>
                                <tr>
                                    <td style="width: 70px;">
                                        <img src="<?php echo url('get-event-image.php?id=' . $ev['id']); ?>" alt="Banner" class="rounded border" style="width: 60px; height: 42px; object-fit: cover;">
                                    </td>
                                    <td>
                                        <div class="fw-bold text-dark"><?php echo e($ev['title']); ?></div>
                                        <small class="text-muted d-block text-truncate" style="max-width: 250px;">
                                            <?php echo e(substr($ev['description'] ?? '', 0, 80)); ?>...
                                        </small>
                                    </td>
                                    <td><?php echo get_category_badge($ev['category']); ?></td>
                                    <td class="small">
                                        <div class="fw-semibold text-dark"><i class="bi bi-calendar3 me-1 text-primary"></i><?php echo format_date($ev['event_date']); ?></div>
                                        <div class="text-muted"><i class="bi bi-clock me-1"></i><?php echo format_time($ev['start_time']); ?> - <?php echo format_time($ev['end_time']); ?></div>
                                    </td>
                                    <td class="small">
                                        <span class="text-dark"><i class="bi bi-geo-alt me-1 text-danger"></i><?php echo e($ev['venue']); ?></span>
                                    </td>
                                    <td class="small">
                                        <div class="fw-bold text-dark"><?php echo (int)$ev['registered_count']; ?> / <?php echo (int)$ev['max_participants']; ?></div>
                                        <div class="text-muted" style="font-size: 0.75rem;">Deadline: <?php echo format_date($ev['registration_deadline']); ?></div>
                                    </td>
                                    <td><?php echo get_status_badge($ev['status']); ?></td>
                                    <td class="text-end">
                                        <div class="dropdown">
                                            <button class="btn btn-sm btn-light border dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                                Actions
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                                                <li>
                                                    <a class="dropdown-item py-2" href="<?php echo url('admin/edit-event.php?id=' . $ev['id']); ?>">
                                                        <i class="bi bi-pencil me-2 text-primary"></i> Edit Event
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item py-2" href="<?php echo url('admin/participants.php?event_id=' . $ev['id']); ?>">
                                                        <i class="bi bi-people me-2 text-success"></i> View Participants (<?php echo (int)$ev['registered_count']; ?>)
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item py-2" href="<?php echo url('admin/schedules.php?event_id=' . $ev['id']); ?>">
                                                        <i class="bi bi-clock-history me-2 text-warning"></i> Event Schedule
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
                                    </td>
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
