<?php
/**
 * College Event Management System
 * Admin: Delete Event Handler (MySQLi)
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth-check.php';

// Only administrators are permitted
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Verify CSRF Token
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('danger', 'Security token invalid or expired.');
        header('Location: ' . url('admin/events.php'));
        exit;
    }

    $eventId = isset($_POST['event_id']) ? (int)$_POST['event_id'] : 0;

    if ($eventId > 0) {
        try {
            // Check if event exists using MySQLi
            $stmt = $conn->prepare("SELECT title FROM events WHERE id = ? LIMIT 1");
            $stmt->bind_param("i", $eventId);
            $stmt->execute();
            $event = $stmt->get_result()->fetch_assoc();

            if ($event) {
                // Delete event (foreign keys CASCADE will delete registrations & schedules without deleting users)
                $delStmt = $conn->prepare("DELETE FROM events WHERE id = ?");
                $delStmt->bind_param("i", $eventId);
                $delStmt->execute();

                set_flash('success', 'Event "' . $event['title'] . '" and its associated registrations were successfully deleted.');
            } else {
                set_flash('warning', 'Event not found or already deleted.');
            }
        } catch (Exception $e) {
            set_flash('danger', 'Could not delete event. Database error: ' . $e->getMessage());
        }
    } else {
        set_flash('danger', 'Invalid event ID provided for deletion.');
    }
}

header('Location: ' . url('admin/events.php'));
exit;
