<?php
/**
 * College Event Management System
 * Binary Image Serving Endpoint: get-event-image.php (MySQLi)
 * 
 * Fetches image binary (LONGBLOB) directly from MySQL 'events' table
 * using MySQLi and streams it with the appropriate HTTP Content-Type header.
 */

require_once __DIR__ . '/config/database.php';

// Retrieve and validate Event ID
$eventId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($eventId > 0) {
    try {
        $stmt = $conn->prepare("SELECT banner, banner_type, title, category FROM events WHERE id = ? LIMIT 1");
        $stmt->bind_param("i", $eventId);
        $stmt->execute();
        $result = $stmt->get_result();
        $event = $result->fetch_assoc();

        if ($event && !empty($event['banner'])) {
            // Determine MIME type
            $mimeType = !empty($event['banner_type']) ? $event['banner_type'] : 'image/jpeg';

            // Sanitize header to prevent header injection
            $mimeType = in_array($mimeType, ALLOWED_IMAGE_TYPES, true) ? $mimeType : 'image/jpeg';

            // Set response headers
            header('Content-Type: ' . $mimeType);
            header('Content-Length: ' . strlen($event['banner']));
            header('Cache-Control: public, max-age=86400'); // Cache for 1 day
            header('X-Content-Type-Options: nosniff');

            // Output binary image data
            echo $event['banner'];
            exit;
        }

        $fallbackTitle = !empty($event['title']) ? $event['title'] : 'College Event';
        $fallbackCategory = !empty($event['category']) ? $event['category'] : 'Campus Life';

    } catch (Exception $e) {
        // Fallback on database error
        $fallbackTitle = 'College Event';
        $fallbackCategory = 'Campus Life';
    }
} else {
    $fallbackTitle = 'College Event';
    $fallbackCategory = 'Campus Life';
}

// Fallback: Stream an elegant SVG banner placeholder if no image exists in MySQL
header('Content-Type: image/svg+xml');
header('Cache-Control: public, max-age=86400');

$safeTitle = htmlspecialchars(substr($fallbackTitle, 0, 32), ENT_QUOTES, 'UTF-8');
$safeCategory = htmlspecialchars(strtoupper($fallbackCategory), ENT_QUOTES, 'UTF-8');

echo <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 450" width="800" height="450">
    <defs>
        <linearGradient id="bgGrad" x1="0%" y1="0%" x2="100%" y2="100%">
            <stop offset="0%" stop-color="#111115"/>
            <stop offset="50%" stop-color="#1b1b21"/>
            <stop offset="100%" stop-color="#25252d"/>
        </linearGradient>
        <pattern id="grid" width="40" height="40" patternUnits="userSpaceOnUse">
            <path d="M 40 0 L 0 0 0 40" fill="none" stroke="rgba(255,255,255,0.08)" stroke-width="1"/>
        </pattern>
    </defs>
    <rect width="100%" height="100%" fill="url(#bgGrad)"/>
    <rect width="100%" height="100%" fill="url(#grid)"/>
    <circle cx="700" cy="80" r="140" fill="rgba(255,255,255,0.06)"/>
    <circle cx="100" cy="380" r="180" fill="rgba(255,255,255,0.04)"/>
    
    <!-- Calendar / Event Icon -->
    <g transform="translate(360, 110)">
        <rect x="0" y="0" width="80" height="75" rx="12" fill="rgba(255,255,255,0.2)"/>
        <rect x="0" y="0" width="80" height="24" rx="12" fill="rgba(255,255,255,0.35)"/>
        <circle cx="24" cy="12" r="3" fill="#ffffff"/>
        <circle cx="56" cy="12" r="3" fill="#ffffff"/>
        <rect x="18" y="38" width="10" height="8" rx="2" fill="#ffffff"/>
        <rect x="35" y="38" width="10" height="8" rx="2" fill="#ffffff"/>
        <rect x="52" y="38" width="10" height="8" rx="2" fill="#ffffff"/>
        <rect x="18" y="52" width="10" height="8" rx="2" fill="#ffffff"/>
        <rect x="35" y="52" width="10" height="8" rx="2" fill="#ffffff"/>
        <rect x="52" y="52" width="10" height="8" rx="2" fill="#ffffff"/>
    </g>

    <text x="400" y="240" font-family="-apple-system, BlinkMacSystemFont, Segoe UI, Roboto, sans-serif" font-size="16" font-weight="700" fill="#d4a843" letter-spacing="3" text-anchor="middle">$safeCategory</text>
    <text x="400" y="290" font-family="-apple-system, BlinkMacSystemFont, Segoe UI, Roboto, sans-serif" font-size="32" font-weight="800" fill="#ffffff" text-anchor="middle">$safeTitle</text>
    <text x="400" y="330" font-family="-apple-system, BlinkMacSystemFont, Segoe UI, Roboto, sans-serif" font-size="16" fill="rgba(255,255,255,0.8)" text-anchor="middle">College Event Management Portal</text>
</svg>
SVG;
exit;
