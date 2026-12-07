<?php
/**
 * College Event Management System
 * Binary User Avatar Serving Endpoint: get-user-avatar.php (MySQLi)
 */

require_once __DIR__ . '/config/database.php';

$userId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$fallbackInitial = 'U';
$isAdmin = false;

if ($userId > 0) {
    try {
        $stmt = $conn->prepare("SELECT name, role, avatar, avatar_type FROM users WHERE id = ? LIMIT 1");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $userRow = $stmt->get_result()->fetch_assoc();

        if ($userRow) {
            $fallbackInitial = strtoupper(substr(trim($userRow['name'] ?? 'U'), 0, 1)) ?: 'U';
            $isAdmin = ($userRow['role'] ?? '') === 'admin';

            if (!empty($userRow['avatar'])) {
                $mimeType = !empty($userRow['avatar_type']) ? $userRow['avatar_type'] : 'image/jpeg';
                $mimeType = in_array($mimeType, ALLOWED_IMAGE_TYPES, true) ? $mimeType : 'image/jpeg';

                header('Content-Type: ' . $mimeType);
                header('Content-Length: ' . strlen($userRow['avatar']));
                header('Cache-Control: no-cache, must-revalidate');
                header('X-Content-Type-Options: nosniff');
                echo $userRow['avatar'];
                exit;
            }
        }
    } catch (Exception $e) {
        // Fall through to SVG monogram
    }
}

header('Content-Type: image/svg+xml');
header('Cache-Control: no-cache, must-revalidate');
$safeInitial = htmlspecialchars($fallbackInitial, ENT_QUOTES, 'UTF-8');
$bg1 = $isAdmin ? '#8b2635' : '#14213d';
$bg2 = $isAdmin ? '#581822' : '#253b6e';

echo <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 120" width="120" height="120">
  <defs>
    <linearGradient id="avGrad" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="$bg1"/>
      <stop offset="100%" stop-color="$bg2"/>
    </linearGradient>
  </defs>
  <rect width="120" height="120" fill="url(#avGrad)"/>
  <text x="60" y="74" font-family="Georgia, serif" font-size="52" font-weight="700" fill="#faf8f5" text-anchor="middle">$safeInitial</text>
</svg>
SVG;
exit;
