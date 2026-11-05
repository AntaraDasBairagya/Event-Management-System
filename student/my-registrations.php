<?php
/**
 * College Event Management System
 * Student: My Registrations (MySQLi)
 */

$page_title = 'My Event Registrations';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth-check.php';

// Require student login
require_student();

$user = get_logged_user();
$student_id_val = (int)$user['id'];

// Handle Cancel Registration Action using MySQLi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'cancel') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('danger', 'Security validation failed.');
    } else {
        $regId = (int)($_POST['registration_id'] ?? 0);
        try {
            // Verify this registration belongs to the current student
            $checkStmt = $conn->prepare("
                SELECT r.id, e.title 
                FROM registrations r 
                JOIN events e ON r.event_id = e.id 
                WHERE r.id = ? AND r.user_id = ?
            ");
            $checkStmt->bind_param("ii", $regId, $student_id_val);
            $checkStmt->execute();
            $result = $checkStmt->get_result();
            $reg = $result ? $result->fetch_assoc() : null;

            if ($reg) {
                // Update status to cancelled
                $upStmt = $conn->prepare("UPDATE registrations SET status = 'cancelled' WHERE id = ?");
                $upStmt->bind_param("i", $regId);
                $upStmt->execute();
                set_flash('info', 'Your registration for "' . $reg['title'] . '" has been cancelled. Your seat has been released.');
            } else {
                set_flash('danger', 'Registration record not found.');
            }
        } catch (Exception $e) {
            set_flash('danger', 'Error updating registration: ' . $e->getMessage());
        }
    }
    header('Location: ' . url('student/my-registrations.php'));
    exit;
}

// Fetch all registrations for this student using MySQLi
try {
    $stmt = $conn->prepare("
        SELECT 
            r.id AS registration_id,
            r.registration_date,
            r.status AS reg_status,
            e.id AS event_id,
            e.title AS event_title,
            e.category,
            e.event_date,
            e.start_time,
            e.end_time,
            e.venue,
            e.status AS event_status
        FROM registrations r
        JOIN events e ON r.event_id = e.id
        WHERE r.user_id = ?
        ORDER BY r.registration_date DESC
    ");
    $stmt->bind_param("i", $student_id_val);
    $stmt->execute();
    $result = $stmt->get_result();
    $registrations = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
} catch (Exception $e) {
    die("Database error loading registrations: " . $e->getMessage());
}

$hide_footer = true;
require_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-container">
    <?php require_once __DIR__ . '/../includes/student-sidebar.php'; ?>

    <main class="dashboard-content">
        <!-- Top Title Bar -->
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
            <div class="d-flex align-items-center gap-3">
                <button type="button" class="btn btn-outline-secondary d-lg-none" id="sidebarToggleBtn">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div>
                    <h2 class="h3 fw-bold text-dark mb-1">My Event Registrations</h2>
                    <p class="text-muted small mb-0">View all college events you have registered for and track your participation</p>
                </div>
            </div>
            <div>
                <a href="<?php echo url('student/events.php'); ?>" class="btn btn-primary d-flex align-items-center gap-2 shadow-sm">
                    <i class="bi bi-plus-circle"></i>
                    <span>Register for More Events</span>
                </a>
            </div>
        </div>

        <?php echo get_flash(); ?>

        <div class="card card-custom overflow-hidden">
            <div class="card-header bg-white border-bottom py-3 d-flex align-items-center justify-content-between">
                <h5 class="card-title mb-0 fw-bold">
                    My Registered Events: <span class="badge bg-primary rounded-pill"><?php echo count($registrations); ?></span>
                </h5>
            </div>
            <div class="table-responsive">
                <table class="table table-custom table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Banner</th>
                            <th>Event Details</th>
                            <th>Category</th>
                            <th>Date &amp; Time</th>
                            <th>Venue</th>
                            <th>Registered On</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($registrations)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <i class="bi bi-ticket-perforated fs-1 d-block mb-2"></i>
                                    <h5>No Event Registrations Yet</h5>
                                    <p class="small mb-3">You haven't registered for any college events. Explore available events to join!</p>
                                    <a href="<?php echo url('student/events.php'); ?>" class="btn btn-primary btn-sm">Explore Events Now</a>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($registrations as $reg): ?>
                                <tr>
                                    <td style="width: 70px;">
                                        <img src="<?php echo url('get-event-image.php?id=' . $reg['event_id']); ?>" alt="Banner" class="rounded border" style="width: 60px; height: 42px; object-fit: cover;">
                                    </td>
                                    <td>
                                        <a href="<?php echo url('student/event-details.php?id=' . $reg['event_id']); ?>" class="fw-bold text-dark text-decoration-none">
                                            <?php echo e($reg['event_title']); ?>
                                        </a>
                                        <?php if ($reg['event_status'] === 'cancelled'): ?>
                                            <div class="badge bg-danger-subtle text-danger border border-danger-subtle small mt-1">Event Cancelled by Admin</div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo get_category_badge($reg['category']); ?></td>
                                    <td class="small">
                                        <div class="fw-semibold text-dark"><?php echo format_date($reg['event_date']); ?></div>
                                        <div class="text-muted"><?php echo format_time($reg['start_time']); ?> &ndash; <?php echo format_time($reg['end_time']); ?></div>
                                    </td>
                                    <td class="small text-secondary">
                                        <i class="bi bi-geo-alt text-danger me-1"></i><?php echo e($reg['venue']); ?>
                                    </td>
                                    <td class="small text-muted">
                                        <?php echo format_date($reg['registration_date']); ?>
                                    </td>
                                    <td>
                                        <?php if ($reg['reg_status'] === 'registered'): ?>
                                            <span class="badge bg-success px-2 py-1"><i class="bi bi-check-circle me-1"></i>Confirmed</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary px-2 py-1">Cancelled</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <div class="d-flex align-items-center justify-content-end gap-1">
                                            <a href="<?php echo url('student/event-details.php?id=' . $reg['event_id']); ?>" class="btn btn-sm btn-light border" title="View Event Details">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <a href="<?php echo url('student/schedule.php?event_id=' . $reg['event_id']); ?>" class="btn btn-sm btn-light border text-primary" title="View Event Itinerary">
                                                <i class="bi bi-clock-history"></i>
                                            </a>
                                            <?php if ($reg['reg_status'] === 'registered' && strtotime($reg['event_date']) >= strtotime(date('Y-m-d'))): ?>
                                                <form action="<?php echo url('student/my-registrations.php'); ?>" method="POST" onsubmit="return confirm('Are you sure you want to cancel your registration? Your seat will be freed for others.');" class="d-inline">
                                                    <?php echo csrf_field(); ?>
                                                    <input type="hidden" name="action" value="cancel">
                                                    <input type="hidden" name="registration_id" value="<?php echo (int)$reg['registration_id']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Cancel Booking">
                                                        <i class="bi bi-x-circle"></i>
                                                    </button>
                                                </form>
                                            <?php endif; ?>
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
