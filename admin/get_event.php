<?php
require_once '../config/db.php';
require_once '../auth/auth_check.php';

// Check if user is admin
checkRole(['admin']);

if (isset($_GET['id'])) {
    $eventId = $_GET['id'];

    // Get event details with organizer info
    $stmt = $pdo->prepare("SELECT e.*, u.name as organizer_name, u.email as organizer_email 
                           FROM events e 
                           LEFT JOIN users u ON e.user_id = u.id 
                           WHERE e.id = ?");
    $stmt->execute([$eventId]);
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
