<?php
require_once '../config/db.php';
require_once '../auth/auth_check.php';

// Check if user is organizer
checkRole(['organizer']);

if (isset($_GET['id'])) {
    $eventId = $_GET['id'];
    $organizer_id = $_SESSION['user_id'];

    // Get event details
    $stmt = $pdo->prepare("SELECT * FROM events WHERE id = ? AND user_id = ?");
    $stmt->execute([$eventId, $organizer_id]);
    $event = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($event) {
        // Get tickets for this event
        $stmt = $pdo->prepare("SELECT * FROM tickets WHERE event_id = ?");
        $stmt->execute([$eventId]);
        $tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'success' => true,
            'event' => $event,
            'tickets' => $tickets
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Event not found']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'No event ID provided']);
}
