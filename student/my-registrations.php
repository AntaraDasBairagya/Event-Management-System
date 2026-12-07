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

sync_event_statuses($conn);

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
                // Update status to cancelled (withdrawn by student)
                $upStmt = $conn->prepare("UPDATE registrations SET status = 'cancelled' WHERE id = ?");
                $upStmt->bind_param("i", $regId);
                $upStmt->execute();
                set_flash('info', 'You have withdrawn your registration for "' . $reg['title'] . '". Your seat has been released.');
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
            e.registration_deadline,
            e.max_participants,
            e.status AS event_status,
            (SELECT COUNT(*) FROM registrations r2 WHERE r2.event_id = e.id AND r2.status = 'registered') AS registered_count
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

        <?php
        $active_registrations = array_values(array_filter($registrations, fn($r) => $r['reg_status'] === 'registered'));
        $withdrawn_registrations = array_values(array_filter($registrations, fn($r) => $r['reg_status'] !== 'registered'));
        ?>

        <!-- Section 1: Active Registrations -->
        <div class="d-flex align-items-center justify-content-between mb-3">
            <h5 class="fw-bold mb-0 d-flex align-items-center gap-2">
                <i class="bi bi-ticket-perforated text-primary"></i>
                Active Registrations
                <span class="badge bg-primary rounded-pill"><?php echo count($active_registrations); ?></span>
            </h5>
        </div>

        <?php if (empty($active_registrations)): ?>
            <div class="card card-custom p-5 text-center text-muted mb-5">
                <i class="bi bi-ticket-perforated fs-1 d-block mb-2"></i>
                <h5>No Active Registrations</h5>
                <p class="small mb-3">You don't have any active event registrations right now. Explore available events to join!</p>
                <div>
                    <a href="<?php echo url('student/events.php'); ?>" class="btn btn-primary btn-sm">Explore Events Now</a>
                </div>
            </div>
        <?php else: ?>
            <div class="row g-4 mb-5">
                <?php foreach ($active_registrations as $reg): ?>
                    <?php
                    $isEventCancelled = $reg['event_status'] === 'cancelled';
                    $isEventOngoing = $reg['event_status'] === 'ongoing';
                    $canWithdraw = !$isEventCancelled && strtotime($reg['event_date']) >= strtotime(date('Y-m-d'));
                    ?>
                    <div class="col-xl-4 col-md-6">
                        <div class="event-card">
                            <a href="<?php echo url('student/event-details.php?id=' . $reg['event_id']); ?>" class="event-card-img-wrapper d-block">
                                <img src="<?php echo url('get-event-image.php?id=' . $reg['event_id']); ?>" alt="<?php echo e($reg['event_title']); ?>" class="event-card-img">
                                <div class="position-absolute top-0 start-0 m-3 d-flex flex-wrap gap-1">
                                    <?php if ($isEventCancelled): ?>
                                        <span class="badge bg-danger shadow-sm px-2 py-1">Event Cancelled</span>
                                    <?php else: ?>
                                        <span class="badge bg-success shadow-sm px-2 py-1">
                                            <i class="bi bi-check-circle-fill me-1"></i>Confirmed
                                        </span>
                                    <?php endif; ?>

                                    <?php if ($isEventOngoing && !$isEventCancelled): ?>
                                        <span class="badge bg-dark bg-opacity-75 text-white shadow-sm px-2 py-1 d-inline-flex align-items-center gap-1">
                                            <span class="status-dot-live"></span> Today
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div class="position-absolute top-0 end-0 m-3">
                                    <?php echo get_category_badge($reg['category']); ?>
                                </div>
                            </a>

                            <div class="event-card-body">
                                <h5 class="font-serif fw-bold mb-2">
                                    <a href="<?php echo url('student/event-details.php?id=' . $reg['event_id']); ?>" class="text-dark text-decoration-none">
                                        <?php echo e($reg['event_title']); ?>
                                    </a>
                                </h5>

                                <div class="event-meta">
                                    <i class="bi bi-calendar3 text-primary"></i>
                                    <span><?php echo format_date($reg['event_date']); ?> &bull; <?php echo format_time($reg['start_time']); ?> &ndash; <?php echo format_time($reg['end_time']); ?></span>
                                </div>

                                <div class="event-meta">
                                    <i class="bi bi-geo-alt text-danger"></i>
                                    <span><?php echo e($reg['venue']); ?></span>
                                </div>

                                <div class="event-meta mb-3">
                                    <i class="bi bi-ticket-perforated text-success"></i>
                                    <span>Registered on <?php echo format_date($reg['registration_date']); ?></span>
                                </div>

                                <div class="mt-auto pt-2 border-top d-flex align-items-center gap-2">
                                    <a href="<?php echo url('student/event-details.php?id=' . $reg['event_id']); ?>" class="btn btn-sm btn-primary flex-grow-1">
                                        <i class="bi bi-eye me-1"></i>View Details
                                    </a>
                                    <?php if ($canWithdraw): ?>
                                        <form action="<?php echo url('student/my-registrations.php'); ?>" method="POST" onsubmit="return confirm('Withdraw your registration from this event? Your seat will be released.');" class="d-inline">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="action" value="cancel">
                                            <input type="hidden" name="registration_id" value="<?php echo (int)$reg['registration_id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Withdraw Registration">
                                                <i class="bi bi-box-arrow-left"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Section 2: Withdrawn Registrations -->
        <?php if (!empty($withdrawn_registrations)): ?>
            <div class="d-flex align-items-center justify-content-between mb-3 pt-2 border-top">
                <div>
                    <h5 class="fw-bold mb-0 d-flex align-items-center gap-2">
                        <i class="bi bi-arrow-return-left text-secondary"></i>
                        Withdrawn Registrations
                        <span class="badge bg-secondary rounded-pill"><?php echo count($withdrawn_registrations); ?></span>
                    </h5>
                    <p class="text-muted small mb-0 mt-1">Events you previously withdrew your registration from</p>
                </div>
            </div>

            <div class="row g-4">
                <?php foreach ($withdrawn_registrations as $reg): ?>
                    <?php
                    $eventForCheck = [
                        'event_date' => $reg['event_date'],
                        'start_time' => $reg['start_time'],
                        'registration_deadline' => $reg['registration_deadline'],
                        'status' => $reg['event_status'],
                    ];
                    $hasSeats = (int)$reg['registered_count'] < (int)$reg['max_participants'];
                    $canReregister = is_registration_open($eventForCheck) && $hasSeats;
                    $regCountdown = format_registration_countdown($reg['registration_deadline'], $reg['event_status'], $reg['event_date'], $reg['start_time']);
                    ?>
                    <div class="col-xl-4 col-md-6">
                        <div class="event-card">
                            <a href="<?php echo url('student/event-details.php?id=' . $reg['event_id']); ?>" class="event-card-img-wrapper d-block">
                                <img src="<?php echo url('get-event-image.php?id=' . $reg['event_id']); ?>" alt="<?php echo e($reg['event_title']); ?>" class="event-card-img">
                                <div class="position-absolute top-0 start-0 end-0 p-3 d-flex align-items-start justify-content-between gap-2">
                                    <span class="badge bg-warning-subtle text-dark border border-warning-subtle shadow-sm px-2 py-1">
                                        <i class="bi bi-arrow-return-left me-1"></i>Withdrawn
                                    </span>
                                    <?php echo get_category_badge($reg['category']); ?>
                                </div>
                            </a>

                            <div class="event-card-body">
                                <h5 class="font-serif fw-bold mb-2">
                                    <a href="<?php echo url('student/event-details.php?id=' . $reg['event_id']); ?>" class="text-dark text-decoration-none">
                                        <?php echo e($reg['event_title']); ?>
                                    </a>
                                </h5>

                                <div class="event-meta">
                                    <i class="bi bi-calendar3 text-primary"></i>
                                    <span><?php echo format_date($reg['event_date']); ?> &bull; <?php echo format_time($reg['start_time']); ?> &ndash; <?php echo format_time($reg['end_time']); ?></span>
                                </div>

                                <div class="event-meta mb-2">
                                    <i class="bi bi-geo-alt text-danger"></i>
                                    <span><?php echo e($reg['venue']); ?></span>
                                </div>

                                <div class="small text-muted mb-3">
                                    <?php if ($canReregister): ?>
                                        <span class="text-warning-emphasis fw-medium"><i class="bi bi-hourglass-split me-1"></i><?php echo e($regCountdown); ?></span>
                                    <?php elseif (!$hasSeats): ?>
                                        This event is now full.
                                    <?php else: ?>
                                        Registration is now closed.
                                    <?php endif; ?>
                                </div>

                                <div class="mt-auto pt-2 border-top d-flex align-items-center gap-2">
                                    <?php if ($canReregister): ?>
                                        <form action="<?php echo url('student/register-event.php'); ?>" method="POST" class="flex-grow-1">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="event_id" value="<?php echo (int)$reg['event_id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-primary w-100">
                                                <i class="bi bi-arrow-repeat me-1"></i>Re-register
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    <a href="<?php echo url('student/event-details.php?id=' . $reg['event_id']); ?>" class="btn btn-sm btn-outline-secondary <?php echo $canReregister ? '' : 'flex-grow-1'; ?>">
                                        <i class="bi bi-eye me-1"></i>View Event
                                    </a>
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
