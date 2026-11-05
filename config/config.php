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
define('SITE_NAME', 'EduEvents');
define('SITE_TITLE', 'College Event Management System');
define('ADMIN_REG_CODE', 'CAMPUS_ADMIN_2026'); // Secret server-side code for Admin Registration
define('MAX_IMAGE_SIZE', 5 * 1024 * 1024); // 5 MB max image upload size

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
        'Other' => 'badge-other'
    ];
    $customClass = $badges[$category] ?? 'badge-other';
    return "<span class=\"badge {$customClass} px-2 py-1\">" . e($category) . "</span>";
}

