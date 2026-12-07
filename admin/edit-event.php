<?php
/**
 * College Event Management System
 * Admin: Edit Event (MySQLi)
 * 
 * Retains existing MySQL LONGBLOB banner if no replacement file is uploaded.
 */

$page_title = 'Edit Event';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth-check.php';

// Ensure administrator access
require_admin();

$eventId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($eventId <= 0) {
    set_flash('danger', 'Invalid event ID.');
    header('Location: ' . url('admin/events.php'));
    exit;
}

// Fetch event details using MySQLi
try {
    $stmt = $conn->prepare("SELECT * FROM events WHERE id = ? LIMIT 1");
    $stmt->bind_param("i", $eventId);
    $stmt->execute();
    $result = $stmt->get_result();
    $event = $result ? $result->fetch_assoc() : null;

    if (!$event) {
        set_flash('danger', 'Event not found in the database.');
        header('Location: ' . url('admin/events.php'));
        exit;
    }
} catch (Exception $e) {
    die("Database error: " . $e->getMessage());
}

$errors = [];
$title = $event['title'];
$category = $event['category'];
$description = $event['description'];
$event_date = $event['event_date'];
$start_time = $event['start_time'];
$end_time = $event['end_time'];
$venue = $event['venue'];
$max_participants = (int)$event['max_participants'];
$registration_deadline = $event['registration_deadline'];
$status = $event['status'];
$has_existing_banner = !empty($event['banner']);

$categories_list = EVENT_CATEGORIES;
$statuses_list = ['upcoming', 'ongoing', 'completed', 'cancelled'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Verify CSRF
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Security token invalid or expired. Please submit again.';
    }

    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $event_date = trim($_POST['event_date'] ?? '');
    $start_time = trim($_POST['start_time'] ?? '');
    $end_time = trim($_POST['end_time'] ?? '');
    $venue = trim($_POST['venue'] ?? '');
    $max_participants = (int)($_POST['max_participants'] ?? 0);
    $registration_deadline = trim($_POST['registration_deadline'] ?? '');
    $status = compute_event_status($event_date, trim($_POST['status'] ?? 'upcoming'));
    $remove_banner = isset($_POST['remove_banner']) && $_POST['remove_banner'] === '1';

    // 2. Validate fields
    if (empty($title)) {
        $errors[] = 'Event title is required.';
    }
    if (empty($category) || strcasecmp($category, 'Other') === 0) {
        $errors[] = 'Please enter a valid event category label (do not use "Other").';
    }
    if (empty($event_date)) {
        $errors[] = 'Event date is required.';
    }
    if (empty($start_time) || empty($end_time)) {
        $errors[] = 'Event start and end times are required.';
    }
    if (empty($venue)) {
        $errors[] = 'Event venue is required.';
    }
    if ($max_participants <= 0) {
        $errors[] = 'Maximum participants must be at least 1.';
    }
    if (empty($registration_deadline)) {
        $errors[] = 'Registration deadline date is required.';
    }
    if (!empty($event_date) && !empty($registration_deadline) && $registration_deadline > $event_date) {
        $errors[] = 'Registration deadline cannot be after the event date.';
    }

    // 3. Process Banner Update (Replace, Keep, or Remove)
    $bannerData = null;
    $bannerType = null;
    $hasNewBanner = false;

    if (isset($_FILES['banner']) && $_FILES['banner']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['banner'];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Error during image upload (Code ' . $file['error'] . ').';
        } else {
            if ($file['size'] > MAX_IMAGE_SIZE) {
                $errors[] = 'Image exceeds maximum allowed size of 5 MB.';
            }

            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);

            if (!in_array($mime, ALLOWED_IMAGE_TYPES, true)) {
                $errors[] = 'Invalid image type (' . e($mime) . '). Only JPEG, PNG and WEBP formats are allowed.';
            } else {
                $bannerData = file_get_contents($file['tmp_name']);
                $bannerType = $mime;
                $hasNewBanner = true;
            }
        }
    }

    // 4. Update Event in Database using MySQLi
    if (empty($errors)) {
        try {
            if ($hasNewBanner) {
                // Administrator uploaded a new replacement banner
                $sql = "
                    UPDATE events SET
                        title = ?,
                        category = ?,
                        description = ?,
                        event_date = ?,
                        start_time = ?,
                        end_time = ?,
                        venue = ?,
                        max_participants = ?,
                        registration_deadline = ?,
                        banner = ?,
                        banner_type = ?,
                        status = ?
                    WHERE id = ?
                ";
                $stmt = $conn->prepare($sql);
                $nullBlob = NULL;
                $stmt->bind_param(
                    "sssssssisbssi",
                    $title,
                    $category,
                    $description,
                    $event_date,
                    $start_time,
                    $end_time,
                    $venue,
                    $max_participants,
                    $registration_deadline,
                    $nullBlob,
                    $bannerType,
                    $status,
                    $eventId
                );
                $stmt->send_long_data(9, $bannerData);
                $stmt->execute();

            } elseif ($remove_banner) {
                // Administrator chose to remove banner
                $sql = "
                    UPDATE events SET
                        title = ?,
                        category = ?,
                        description = ?,
                        event_date = ?,
                        start_time = ?,
                        end_time = ?,
                        venue = ?,
                        max_participants = ?,
                        registration_deadline = ?,
                        banner = NULL,
                        banner_type = NULL,
                        status = ?
                    WHERE id = ?
                ";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param(
                    "sssssssisisi",
                    $title,
                    $category,
                    $description,
                    $event_date,
                    $start_time,
                    $end_time,
                    $venue,
                    $max_participants,
                    $registration_deadline,
                    $status,
                    $eventId
                );
                $stmt->execute();

            } else {
                // Retain previous image without modification
                $sql = "
                    UPDATE events SET
                        title = ?,
                        category = ?,
                        description = ?,
                        event_date = ?,
                        start_time = ?,
                        end_time = ?,
                        venue = ?,
                        max_participants = ?,
                        registration_deadline = ?,
                        status = ?
                    WHERE id = ?
                ";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param(
                    "sssssssissi",
                    $title,
                    $category,
                    $description,
                    $event_date,
                    $start_time,
                    $end_time,
                    $venue,
                    $max_participants,
                    $registration_deadline,
                    $status,
                    $eventId
                );
                $stmt->execute();
            }

            // Save updated event schedules
            save_event_schedules($conn, $eventId, $_POST, $event_date);

            set_flash('success', 'Event updated successfully!');
            if (($_POST['return_to'] ?? '') === 'details') {
                header('Location: ' . url('student/event-details.php?id=' . $eventId));
            } else {
                header('Location: ' . url('admin/events.php'));
            }
            exit;

        } catch (Exception $e) {
            $errors[] = 'Failed to update event: ' . $e->getMessage();
        }
    }
}

$hide_footer = true;
require_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-container">
    <?php require_once __DIR__ . '/../includes/admin-sidebar.php'; ?>

    <main class="dashboard-content">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div class="d-flex align-items-center gap-3">
                <button type="button" class="btn btn-outline-secondary d-lg-none" id="sidebarToggleBtn">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div>
                    <h2 class="h3 fw-bold text-dark mb-1">Edit Event</h2>
                    <p class="text-muted small mb-0">Modify event details or replace the banner image</p>
                </div>
            </div>
            <div>
                <a href="<?php echo url('admin/events.php'); ?>" class="btn btn-outline-secondary d-flex align-items-center gap-1">
                    <i class="bi bi-arrow-left"></i>
                    <span>Back to Events</span>
                </a>
            </div>
        </div>

        <?php echo get_flash(); ?>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger shadow-sm">
                <ul class="mb-0 ps-3">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo e($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="card card-custom">
            <div class="card-body p-4">
                <form action="<?php echo url('admin/edit-event.php?id=' . $eventId); ?>" method="POST" enctype="multipart/form-data">
                    <?php echo csrf_field(); ?>
                    <?php if (($_GET['return'] ?? $_POST['return_to'] ?? '') === 'details'): ?>
                        <input type="hidden" name="return_to" value="details">
                    <?php endif; ?>

                    <div class="row">
                        <!-- Left Details Column -->
                        <div class="col-lg-8">
                            <div class="mb-3">
                                <label for="title" class="form-label">Event Name / Title <span class="text-danger">*</span></label>
                                <input type="text" name="title" id="title" class="form-control" value="<?php echo e($title); ?>" required>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="category" class="form-label">Event Category / Custom Label <span class="text-danger">*</span></label>
                                    <input type="text" name="category" id="category" list="eventCategoryList" class="form-control" placeholder="Select or type custom label..." value="<?php echo e($category); ?>" maxlength="100" required>
                                    <datalist id="eventCategoryList">
                                        <?php foreach ($categories_list as $cat): ?>
                                            <option value="<?php echo e($cat); ?>">
                                        <?php endforeach; ?>
                                    </datalist>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="status" class="form-label">Event Status <span class="text-danger">*</span></label>
                                    <select name="status" id="status" class="form-select" required>
                                        <?php foreach ($statuses_list as $st): ?>
                                            <option value="<?php echo e($st); ?>" <?php echo $status === $st ? 'selected' : ''; ?>>
                                                <?php echo ucfirst($st); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="description" class="form-label">Event Description</label>
                                <textarea name="description" id="description" rows="5" class="form-control"><?php echo e($description); ?></textarea>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="event_date" class="form-label">Event Date <span class="text-danger">*</span></label>
                                    <input type="date" name="event_date" id="event_date" class="form-control" value="<?php echo e($event_date); ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="registration_deadline" class="form-label">Registration Deadline <span class="text-danger">*</span></label>
                                    <input type="date" name="registration_deadline" id="registration_deadline" class="form-control" value="<?php echo e($registration_deadline); ?>" required>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="start_time" class="form-label">Start Time <span class="text-danger">*</span></label>
                                    <input type="time" name="start_time" id="start_time" class="form-control" value="<?php echo e(substr((string)$start_time, 0, 5)); ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="end_time" class="form-label">End Time <span class="text-danger">*</span></label>
                                    <input type="time" name="end_time" id="end_time" class="form-control" value="<?php echo e(substr((string)$end_time, 0, 5)); ?>" required>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-8 mb-3">
                                    <label for="venue" class="form-label">Venue / Location <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light text-muted"><i class="bi bi-geo-alt"></i></span>
                                        <input type="text" name="venue" id="venue" class="form-control" value="<?php echo e($venue); ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label for="max_participants" class="form-label">Max Seats / Capacity <span class="text-danger">*</span></label>
                                    <input type="number" name="max_participants" id="max_participants" class="form-control" min="1" max="5000" value="<?php echo (int)$max_participants; ?>" required>
                                </div>
                            </div>

                            <?php
                            $schedule_items = [];
                            if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['schedule_name'])) {
                                foreach ($_POST['schedule_name'] as $idx => $sName) {
                                    $schedule_items[] = [
                                        'activity_name' => $sName,
                                        'activity_date' => $_POST['schedule_date'][$idx] ?? $event_date,
                                        'start_time' => $_POST['schedule_start'][$idx] ?? '',
                                        'end_time' => $_POST['schedule_end'][$idx] ?? '',
                                        'description' => $_POST['schedule_desc'][$idx] ?? '',
                                    ];
                                }
                            } else {
                                $schedRes = $conn->prepare("SELECT * FROM schedules WHERE event_id = ? ORDER BY activity_date ASC, start_time ASC");
                                $schedRes->bind_param("i", $eventId);
                                $schedRes->execute();
                                $schedule_items = $schedRes->get_result()->fetch_all(MYSQLI_ASSOC);
                            }
                            require __DIR__ . '/../includes/schedule-editor.php';
                            ?>
                        </div>

                        <!-- Right Column: Banner Management -->
                        <div class="col-lg-4">
                            <div class="card bg-light border-0 p-3 rounded-3 mb-3">
                                <h6 class="fw-bold mb-2 d-flex align-items-center text-dark">
                                    <i class="bi bi-image me-2 text-primary"></i> Current Event Banner
                                </h6>
                                
                                <div class="mb-3 text-center">
                                    <img src="<?php echo url('get-event-image.php?id=' . $eventId . '&t=' . time()); ?>" alt="Event Banner" class="img-fluid rounded border shadow-sm" style="max-height: 180px; width: 100%; object-fit: cover;">
                                </div>

                                <div class="mb-3">
                                    <label for="bannerInput" class="form-label small fw-semibold text-dark">Replace Banner Image (Optional)</label>
                                    <input type="file" name="banner" id="bannerInput" class="form-control" accept="image/jpeg,image/png,image/webp">
                                    <div class="form-text small">Leave empty to keep current banner. Formats: JPG, PNG, WEBP (Max 5 MB).</div>
                                </div>

                                <!-- Image Live Preview -->
                                <div id="previewContainer" class="image-preview-container d-none mb-3">
                                    <img id="bannerPreview" src="" alt="New Banner Preview">
                                </div>

                                <?php if ($has_existing_banner): ?>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="remove_banner" value="1" id="removeBannerCheck">
                                        <label class="form-check-label text-danger small fw-medium" for="removeBannerCheck">
                                            Remove current banner (use default placeholder)
                                        </label>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <hr class="my-4">

                    <div class="d-flex justify-content-end gap-2">
                        <a href="<?php echo url('admin/events.php'); ?>" class="btn btn-outline-secondary px-4">Cancel</a>
                        <button type="submit" class="btn btn-primary px-4 fw-semibold shadow-sm">
                            <i class="bi bi-check2-circle me-1"></i> Update Event
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
