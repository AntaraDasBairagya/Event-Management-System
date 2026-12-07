<?php
/**
 * College Event Management System
 * Admin: Add New Event (MySQLi)
 * 
 * Image is uploaded and stored DIRECTLY inside MySQL as binary LONGBLOB
 * using MySQLi send_long_data(). No uploads folder is used.
 */

$page_title = 'Add New Event';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth-check.php';

// Ensure administrator access
require_admin();

$errors = [];
$title = '';
$category = '';
$description = '';
$event_date = '';
$start_time = '';
$end_time = '';
$venue = '';
$max_participants = 100;
$registration_deadline = '';
$status = 'upcoming';

$categories_list = EVENT_CATEGORIES;
$statuses_list = ['upcoming', 'ongoing', 'completed', 'cancelled'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Verify CSRF
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Security token expired. Please try submitting again.';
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

    // 2. Validate Form Data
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
        $errors[] = 'Event venue / location is required.';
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

    // 3. Process Image Upload Directly to MySQL Binary LONGBLOB
    $bannerData = null;
    $bannerType = null;

    if (isset($_FILES['banner']) && $_FILES['banner']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['banner'];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'An error occurred during image upload (Code ' . $file['error'] . ').';
        } else {
            // Check file size (max 5 MB)
            if ($file['size'] > MAX_IMAGE_SIZE) {
                $errors[] = 'Image exceeds maximum allowed size of 5 MB.';
            }

            // Verify MIME Type
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);

            if (!in_array($mime, ALLOWED_IMAGE_TYPES, true)) {
                $errors[] = 'Invalid image type (' . e($mime) . '). Only JPEG, PNG and WEBP formats are allowed.';
            } else {
                // Read binary data directly using file_get_contents
                $bannerData = file_get_contents($file['tmp_name']);
                $bannerType = $mime;
            }
        }
    }

    // 4. Save Event in Database using MySQLi
    if (empty($errors)) {
        try {
            $sql = "
                INSERT INTO events (
                    title, category, description, event_date, start_time, end_time, 
                    venue, max_participants, registration_deadline, banner, banner_type, 
                    status, created_by
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ";

            $stmt = $conn->prepare($sql);
            $admin_id = (int)$_SESSION['user_id'];
            $nullBlob = NULL;

            // Types: sssssssisbssi (index 9 is 'b' for blob)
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
                $admin_id
            );

            // Send binary data for the LONGBLOB column at param index 9
            if ($bannerData !== null) {
                $stmt->send_long_data(9, $bannerData);
            }

            $stmt->execute();
            $newEventId = $conn->insert_id;

            // Save event schedules if provided
            save_event_schedules($conn, $newEventId, $_POST, $event_date);

            set_flash('success', 'Event "' . $title . '" created successfully!');
            header('Location: ' . url('admin/events.php'));
            exit;

        } catch (Exception $e) {
            $errors[] = 'Failed to save event. Database error: ' . $e->getMessage();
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
                    <h2 class="h3 fw-bold text-dark mb-1">Add New College Event</h2>
                    <p class="text-muted small mb-0">Fill in event details, schedule times, capacity and upload event banner</p>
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
                <form action="<?php echo url('admin/add-event.php'); ?>" method="POST" enctype="multipart/form-data">
                    <?php echo csrf_field(); ?>

                    <div class="row">
                        <!-- Left Column: Primary Details -->
                        <div class="col-lg-8">
                            <div class="mb-3">
                                <label for="title" class="form-label">Event Name / Title <span class="text-danger">*</span></label>
                                <input type="text" name="title" id="title" class="form-control" placeholder="e.g. Annual Tech Symposium & Hackathon 2026" value="<?php echo e($title); ?>" required>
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
                                <textarea name="description" id="description" rows="5" class="form-control" placeholder="Provide event objectives, eligibility, rules, prizes and expectations..."><?php echo e($description); ?></textarea>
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
                                    <input type="time" name="start_time" id="start_time" class="form-control" value="<?php echo e($start_time); ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="end_time" class="form-label">End Time <span class="text-danger">*</span></label>
                                    <input type="time" name="end_time" id="end_time" class="form-control" value="<?php echo e($end_time); ?>" required>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-8 mb-3">
                                    <label for="venue" class="form-label">Venue / Location <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light text-muted"><i class="bi bi-geo-alt"></i></span>
                                        <input type="text" name="venue" id="venue" class="form-control" placeholder="e.g. Main Auditorium / Seminar Hall B" value="<?php echo e($venue); ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label for="max_participants" class="form-label">Max Seats / Capacity <span class="text-danger">*</span></label>
                                    <input type="number" name="max_participants" id="max_participants" class="form-control" min="1" max="5000" value="<?php echo (int)$max_participants; ?>" required>
                                </div>
                            </div>

                            <?php
                            $schedule_items = [];
                            if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['schedule_name'])) {
                                foreach ($_POST['schedule_name'] as $idx => $sName) {
                                    $schedule_items[] = [
                                        'activity_name' => $sName,
                                        'activity_date' => $_POST['schedule_date'][$idx] ?? $event_date,
                                        'start_time' => $_POST['schedule_start'][$idx] ?? '',
                                        'end_time' => $_POST['schedule_end'][$idx] ?? '',
                                        'description' => $_POST['schedule_desc'][$idx] ?? '',
                                    ];
                                }
                            }
                            require __DIR__ . '/../includes/schedule-editor.php';
                            ?>
                        </div>

                        <!-- Right Column: Banner Upload & Storage Indicator -->
                        <div class="col-lg-4">
                            <div class="card bg-light border-0 p-3 rounded-3 mb-3">
                                <h6 class="fw-bold mb-2 d-flex align-items-center text-dark">
                                    <i class="bi bi-image me-2 text-primary"></i> Event Banner Image
                                </h6>
                                <p class="text-muted small mb-3">
                                    Upload a cover image for this event (optional).
                                </p>

                                <div class="mb-3">
                                    <input type="file" name="banner" id="bannerInput" class="form-control" accept="image/jpeg,image/png,image/webp">
                                    <div class="form-text small">Accepted: JPG, JPEG, PNG, WEBP (Max 5 MB)</div>
                                </div>

                                <!-- Image Live Preview Box -->
                                <div id="previewContainer" class="image-preview-container d-none mb-2">
                                    <img id="bannerPreview" src="" alt="Banner Preview">
                                </div>
                            </div>
                        </div>
                    </div>

                    <hr class="my-4">

                    <div class="d-flex justify-content-end gap-2">
                        <a href="<?php echo url('admin/events.php'); ?>" class="btn btn-outline-secondary px-4">Cancel</a>
                        <button type="submit" class="btn btn-primary px-4 fw-semibold shadow-sm">
                            <i class="bi bi-cloud-arrow-up me-1"></i> Create Event
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
