<?php
/**
 * College Event Management System
 * Student: Event Registration Handler (MySQLi)
 * 
 * Uses MySQLi Database Transactions and Row Locking (FOR UPDATE)
 * to prevent race conditions and overbooking.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth-check.php';

// Only students are allowed to register
require_student();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . url('student/events.php'));
    exit;
}

// 1. Verify CSRF Token
if (!verify_csrf($_POST['csrf_token'] ?? '')) {
    set_flash('danger', 'Security validation failed. Please submit the registration again.');
    header('Location: ' . url('student/events.php'));
    exit;
}

$user = get_logged_user();
$userId = (int)$user['id'];
$eventId = isset($_POST['event_id']) ? (int)$_POST['event_id'] : 0;

if ($eventId <= 0) {
    set_flash('danger', 'Invalid event selected for registration.');
    header('Location: ' . url('student/events.php'));
    exit;
}

try {
    // 2. Begin MySQLi Database Transaction
    $conn->begin_transaction();

    // Lock the event record for update to prevent concurrent capacity race conditions
    $stmt = $conn->prepare("
        SELECT id, title, max_participants, registration_deadline, event_date, start_time, status 
        FROM events 
        WHERE id = ? 
        FOR UPDATE
    ");
    $stmt->bind_param("i", $eventId);
    $stmt->execute();
    $result = $stmt->get_result();
    $event = $result ? $result->fetch_assoc() : null;

    if (!$event) {
        $conn->rollback();
        set_flash('danger', 'Event not found.');
        header('Location: ' . url('student/events.php'));
        exit;
    }

    // 3. Validation: Event status & 2-hour cutoff before start time
    $effectiveStatus = compute_event_status($event['event_date'], $event['status']);
    if ($effectiveStatus === 'cancelled') {
        $conn->rollback();
        set_flash('danger', 'Registration failed: This event has been cancelled by administration.');
        header('Location: ' . url('student/event-details.php?id=' . $eventId));
        exit;
    }
    if ($effectiveStatus === 'ongoing') {
        $conn->rollback();
        set_flash('warning', 'Registration is closed: This event is currently ongoing.');
        header('Location: ' . url('student/event-details.php?id=' . $eventId));
        exit;
    }
    if ($effectiveStatus !== 'upcoming') {
        $conn->rollback();
        set_flash('danger', 'Registration failed: Only upcoming events are open for registration.');
        header('Location: ' . url('student/event-details.php?id=' . $eventId));
        exit;
    }

    if (!is_registration_open($event)) {
        $conn->rollback();
        set_flash('warning', 'Registration is closed: Registrations close 2 hours before the event starts.');
        header('Location: ' . url('student/event-details.php?id=' . $eventId));
        exit;
    }

    // 4. Validation: Registration deadline
    $today = date('Y-m-d');
    if (!empty($event['registration_deadline']) && $event['registration_deadline'] < $today) {
        $conn->rollback();
        set_flash('danger', 'Registration failed: The deadline to register for this event (' . format_date($event['registration_deadline']) . ') has passed.');
        header('Location: ' . url('student/event-details.php?id=' . $eventId));
        exit;
    }

    // 5. Validation: Event Date
    if ($event['event_date'] < $today) {
        $conn->rollback();
        set_flash('danger', 'Registration failed: This event date has already passed.');
        header('Location: ' . url('student/event-details.php?id=' . $eventId));
        exit;
    }

    // 6. Validation: Check if student has already registered
    $checkReg = $conn->prepare("SELECT id, status FROM registrations WHERE user_id = ? AND event_id = ? LIMIT 1");
    $checkReg->bind_param("ii", $userId, $eventId);
    $checkReg->execute();
    $existingReg = $checkReg->get_result()->fetch_assoc();

    if ($existingReg) {
        if ($existingReg['status'] === 'registered') {
            $conn->rollback();
            set_flash('info', 'You are already registered for this event!');
            header('Location: ' . url('student/my-registrations.php'));
            exit;
        } else {
            // If previous registration was cancelled, re-activate it
            $countStmt = $conn->prepare("SELECT COUNT(*) AS total FROM registrations WHERE event_id = ? AND status = 'registered'");
            $countStmt->bind_param("i", $eventId);
            $countStmt->execute();
            $registeredCount = (int)($countStmt->get_result()->fetch_assoc()['total'] ?? 0);

            if ($registeredCount >= (int)$event['max_participants']) {
                $conn->rollback();
                set_flash('danger', 'Registration failed: This event is fully booked.');
                header('Location: ' . url('student/event-details.php?id=' . $eventId));
                exit;
            }

            $updateReg = $conn->prepare("UPDATE registrations SET status = 'registered', registration_date = CURRENT_TIMESTAMP WHERE id = ?");
            $updateReg->bind_param("i", $existingReg['id']);
            $updateReg->execute();

            $conn->commit();
            set_flash('success', 'Registration renewed! You have successfully registered for ' . $event['title'] . '.');
            header('Location: ' . url('student/my-registrations.php'));
            exit;
        }
    }

    // 7. Validation: Seat Capacity Check
    $countStmt = $conn->prepare("SELECT COUNT(*) AS total FROM registrations WHERE event_id = ? AND status = 'registered'");
    $countStmt->bind_param("i", $eventId);
    $countStmt->execute();
    $registeredCount = (int)($countStmt->get_result()->fetch_assoc()['total'] ?? 0);

    if ($registeredCount >= (int)$event['max_participants']) {
        $conn->rollback();
        set_flash('danger', 'Registration failed: This event has reached maximum capacity (' . $event['max_participants'] . ' seats).');
        header('Location: ' . url('student/event-details.php?id=' . $eventId));
        exit;
    }

    // 8. Insert Registration Record
    $insertStmt = $conn->prepare("
        INSERT INTO registrations (user_id, event_id, status) 
        VALUES (?, ?, 'registered')
    ");
    $insertStmt->bind_param("ii", $userId, $eventId);
    $insertStmt->execute();

    // Commit MySQLi transaction
    $conn->commit();

    set_flash('success', 'Congratulations! You have successfully registered for "' . $event['title'] . '".');
    header('Location: ' . url('student/my-registrations.php'));
    exit;

} catch (Exception $e) {
    @$conn->rollback();
    set_flash('danger', 'Registration could not be completed: ' . $e->getMessage());
    header('Location: ' . url('student/event-details.php?id=' . $eventId));
    exit;
}
