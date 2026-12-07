<?php
/**
 * College Event Management System
 * Global Application Configuration & Helper Functions
 */

// Start session if not already active
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Set default timezone
date_default_timezone_set('Asia/Kolkata');

// Application Constants
define('SITE_NAME', 'Festivault');
define('SITE_TITLE', 'College Event Management System');
define('ADMIN_REG_CODE', 'CAMPUS_ADMIN_2026'); // Secret server-side code for Admin Registration
define('MAX_IMAGE_SIZE', 5 * 1024 * 1024); // 5 MB max image upload size

// Standard Event Categories (no 'Other'; custom labels are supported)
define('EVENT_CATEGORIES', [
    'Technical',
    'Cultural',
    'Sports',
    'Academic',
    'Workshop',
    'Seminar',
    'Hackathon',
    'Club Activity',
    'Community'
]);

// Allowed image MIME types
define('ALLOWED_IMAGE_TYPES', [
    'image/jpeg',
    'image/jpg',
    'image/png',
    'image/webp'
]);

// Determine Base URL dynamically
if (!defined('BASE_URL')) {
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $parts = explode('/', trim($scriptName, '/'));
    // If the project is in a subfolder like 'Event-Management-System' or 'college-event-management'
    if (!empty($parts) && !str_ends_with($parts[0], '.php')) {
        define('BASE_URL', '/' . $parts[0]);
    } else {
        define('BASE_URL', '');
    }
}

/**
 * Helper to generate URL relative to base URL
 */
function url(string $path = ''): string {
    $path = ltrim($path, '/');
    return BASE_URL . ($path !== '' ? '/' . $path : '');
}

/**
 * Sanitize user input string
 */
function sanitize(?string $data): string {
    if ($data === null) {
        return '';
    }
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Escape HTML output
 */
function e(?string $string): string {
    if ($string === null) {
        return '';
    }
    return htmlspecialchars((string)$string, ENT_QUOTES, 'UTF-8');
}

/**
 * Flash message helpers
 */
function set_flash(string $type, string $message): void {
    $_SESSION['flash'] = [
        'type' => $type, // 'success', 'danger', 'warning', 'info'
        'message' => $message
    ];
}

function get_flash(): string {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        $type = e($flash['type']);
        $msg = e($flash['message']);
        $icon = match($flash['type']) {
            'success' => 'bi-check-circle-fill',
            'danger' => 'bi-exclamation-triangle-fill',
            'warning' => 'bi-exclamation-circle-fill',
            default => 'bi-info-circle-fill'
        };
        return "
        <div class=\"alert alert-{$type} alert-dismissible fade show d-flex align-items-center shadow-sm\" role=\"alert\">
            <i class=\"bi {$icon} me-2 fs-5\"></i>
            <div class=\"flex-grow-1\">{$msg}</div>
            <button type=\"button\" class=\"btn-close\" data-bs-dismiss=\"alert\" aria-label=\"Close\"></button>
        </div>";
    }
    return '';
}

/**
 * CSRF Protection Helpers
 */
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    $token = csrf_token();
    return '<input type="hidden" name="csrf_token" value="' . e($token) . '">';
}

function verify_csrf(?string $token): bool {
    if (empty($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Formatting Helpers
 */
function format_date(?string $date): string {
    if (!$date || $date === '0000-00-00') {
        return 'N/A';
    }
    $timestamp = strtotime($date);
    return $timestamp ? date('d M, Y', $timestamp) : $date;
}

function format_time(?string $time): string {
    if (!$time) {
        return 'N/A';
    }
    $timestamp = strtotime($time);
    return $timestamp ? date('h:i A', $timestamp) : $time;
}

function get_status_badge(string $status): string {
    $statusLower = strtolower($status);
    $badgeClass = match($statusLower) {
        'upcoming' => 'bg-primary',
        'ongoing' => 'bg-success',
        'completed' => 'bg-secondary',
        'cancelled' => 'bg-danger',
        'registered' => 'bg-success',
        default => 'bg-info'
    };
    $label = ucfirst($statusLower);
    return "<span class=\"badge {$badgeClass} px-2 py-1\">{$label}</span>";
}

function get_category_badge(string $category): string {
    $badges = [
        'Technical' => 'badge-technical',
        'Cultural' => 'badge-cultural',
        'Sports' => 'badge-sports',
        'Academic' => 'badge-academic',
        'Workshop' => 'badge-workshop',
        'Seminar' => 'badge-seminar',
        'Hackathon' => 'badge-technical',
        'Club Activity' => 'badge-cultural',
        'Community' => 'badge-sports'
    ];
    $customClass = $badges[$category] ?? 'badge-custom';
    return "<span class=\"badge {$customClass} px-2 py-1\">" . e($category) . "</span>";
}

/**
 * Compute expected event status from event_date (unless cancelled)
 */
function compute_event_status(?string $eventDate, string $currentStatus = 'upcoming'): string {
    if (strtolower($currentStatus) === 'cancelled') {
        return 'cancelled';
    }
    if (!$eventDate || $eventDate === '0000-00-00') {
        return $currentStatus;
    }
    $eventDay = date('Y-m-d', strtotime($eventDate));
    $today = date('Y-m-d');
    if ($eventDay < $today) {
        return 'completed';
    }
    if ($eventDay === $today) {
        return 'ongoing';
    }
    return 'upcoming';
}

/**
 * Automatically sync non-cancelled event statuses in MySQL based on event_date
 */
function sync_event_statuses(mysqli $conn): void {
    $today = date('Y-m-d');
    $stmt = $conn->prepare("
        UPDATE events
        SET status = CASE
            WHEN event_date < ? THEN 'completed'
            WHEN event_date = ? THEN 'ongoing'
            ELSE 'upcoming'
        END
        WHERE status != 'cancelled'
          AND status != CASE
            WHEN event_date < ? THEN 'completed'
            WHEN event_date = ? THEN 'ongoing'
            ELSE 'upcoming'
        END
    ");
    if ($stmt) {
        $stmt->bind_param('ssss', $today, $today, $today, $today);
        $stmt->execute();
        $stmt->close();
    }
}

/**
 * Human-readable relative date label (Today, Tomorrow, In X days, X days ago)
 */
function format_relative_date(?string $date): string {
    if (!$date || $date === '0000-00-00') {
        return '';
    }
    $target = new DateTimeImmutable(date('Y-m-d', strtotime($date)));
    $today = new DateTimeImmutable(date('Y-m-d'));
    $diffDays = (int)$today->diff($target)->format('%r%a');

    if ($diffDays === 0) {
        return 'Today';
    }
    if ($diffDays === 1) {
        return 'Tomorrow';
    }
    if ($diffDays === -1) {
        return 'Yesterday';
    }
    if ($diffDays > 1) {
        return "In {$diffDays} days";
    }
    $absDays = abs($diffDays);
    return "{$absDays} days ago";
}

/**
 * Compute registration close timestamp (2 hours before event start, or end of registration_deadline if earlier)
 */
function get_registration_close_timestamp(array $event): ?int {
    $eventDate = $event['event_date'] ?? '';
    $startTime = $event['start_time'] ?? '00:00:00';
    if (!$eventDate || $eventDate === '0000-00-00') {
        return null;
    }

    $eventStartTs = strtotime($eventDate . ' ' . $startTime);
    if ($eventStartTs === false) {
        return null;
    }

    // Registration closes 2 hours before the event starts
    $twoHoursBeforeStart = $eventStartTs - (2 * 3600);

    $deadline = $event['registration_deadline'] ?? '';
    if ($deadline && $deadline !== '0000-00-00') {
        $deadlineEndTs = strtotime($deadline . ' 23:59:59');
        if ($deadlineEndTs !== false) {
            return min($twoHoursBeforeStart, $deadlineEndTs);
        }
    }

    return $twoHoursBeforeStart;
}

/**
 * Check whether an event is currently open for registration
 */
function is_registration_open(array $event): bool {
    $status = compute_event_status($event['event_date'] ?? null, $event['status'] ?? 'upcoming');
    if ($status !== 'upcoming') {
        return false;
    }
    $closeTs = get_registration_close_timestamp($event);
    if ($closeTs === null) {
        return false;
    }
    return time() < $closeTs;
}

/**
 * Human-readable registration time-left countdown for an event
 */
function format_registration_countdown(?string $deadline, string $status = 'upcoming', ?string $eventDate = null, ?string $startTime = null): string {
    $statusLower = strtolower($status);
    if ($statusLower === 'ongoing') {
        return 'Registration Closed';
    }
    if ($statusLower === 'completed' || $statusLower === 'cancelled') {
        return '';
    }

    $closeTs = null;
    if ($eventDate) {
        $closeTs = get_registration_close_timestamp([
            'event_date' => $eventDate,
            'start_time' => $startTime ?: '00:00:00',
            'registration_deadline' => $deadline ?? '',
        ]);
    } elseif ($deadline && $deadline !== '0000-00-00') {
        $closeTs = strtotime($deadline . ' 23:59:59') ?: null;
    }

    if ($closeTs === null) {
        return '';
    }

    $secondsLeft = $closeTs - time();
    if ($secondsLeft <= 0) {
        return 'Registration Closed';
    }

    $totalMinutes = (int)floor($secondsLeft / 60);
    $totalHours = (int)floor($secondsLeft / 3600);
    $totalDays = (int)floor($secondsLeft / 86400);

    if ($totalDays >= 2) {
        return "{$totalDays} days left before registration closes";
    }
    if ($totalDays === 1) {
        return '1 day left before registration closes';
    }
    if ($totalHours >= 1) {
        $unit = $totalHours === 1 ? 'hour' : 'hours';
        return "{$totalHours} {$unit} left before registration closes";
    }
    $mins = max(1, $totalMinutes);
    $unit = $mins === 1 ? 'minute' : 'minutes';
    return "{$mins} {$unit} left before registration closes";
}

/**
 * Validate and extract uploaded user avatar binary data
 * Returns ['data' => string|null, 'type' => string|null, 'error' => string|null]
 */
function process_avatar_upload(array $file): array {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['data' => null, 'type' => null, 'error' => null];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['data' => null, 'type' => null, 'error' => 'Failed to upload profile photo.'];
    }
    if (($file['size'] ?? 0) > MAX_IMAGE_SIZE) {
        return ['data' => null, 'type' => null, 'error' => 'Profile photo must be 5 MB or smaller.'];
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if (!in_array($mime, ALLOWED_IMAGE_TYPES, true)) {
        return ['data' => null, 'type' => null, 'error' => 'Invalid image format. Allowed: JPG, JPEG, PNG, WEBP.'];
    }
    $binary = file_get_contents($file['tmp_name']);
    if ($binary === false) {
        return ['data' => null, 'type' => null, 'error' => 'Unable to read uploaded profile photo.'];
    }
    return ['data' => $binary, 'type' => $mime, 'error' => null];
}

/**
 * Save submitted schedule rows for an event (replaces existing schedules for that event)
 */
function save_event_schedules(mysqli $conn, int $eventId, array $postData, string $defaultDate): void {
    $names = $postData['schedule_name'] ?? [];
    $dates = $postData['schedule_date'] ?? [];
    $starts = $postData['schedule_start'] ?? [];
    $ends = $postData['schedule_end'] ?? [];
    $descs = $postData['schedule_desc'] ?? [];

    $delStmt = $conn->prepare("DELETE FROM schedules WHERE event_id = ?");
    if ($delStmt) {
        $delStmt->bind_param("i", $eventId);
        $delStmt->execute();
        $delStmt->close();
    }

    if (!is_array($names) || empty($names)) {
        return;
    }

    $insStmt = $conn->prepare("
        INSERT INTO schedules (event_id, activity_name, description, activity_date, start_time, end_time)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    if (!$insStmt) {
        return;
    }

    foreach ($names as $idx => $rawName) {
        $actName = trim((string)$rawName);
        if ($actName === '') {
            continue;
        }
        $actStart = trim((string)($starts[$idx] ?? ''));
        if ($actStart === '') {
            $actStart = '09:00:00';
        }
        $actEnd = trim((string)($ends[$idx] ?? ''));
        if ($actEnd === '') {
            $actEnd = $actStart;
        }
        $actDate = trim((string)($dates[$idx] ?? '')) ?: $defaultDate;
        $actDesc = trim((string)($descs[$idx] ?? ''));
        $insStmt->bind_param("isssss", $eventId, $actName, $actDesc, $actDate, $actStart, $actEnd);
        $insStmt->execute();
    }
    $insStmt->close();
}

