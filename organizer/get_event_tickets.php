<?php
require_once '../config/db.php';
require_once '../auth/auth_check.php';

// Check if user is organizer
checkRole(['organizer']);

header('Content-Type: application/json');

if (isset($_GET['event_id'])) {
    $event_id = $_GET['event_id'];
    $organizer_id = $_SESSION['user_id'];

    // Verify event belongs to organizer and is approved
    $stmt = $pdo->prepare("SELECT id FROM events WHERE id = ? AND user_id = ? AND status = 'approved'");
    $stmt->execute([$event_id, $organizer_id]);
    $event = $stmt->fetch();

    if ($event) {
        // Get tickets with availability calculation
        $stmt = $pdo->prepare("
            SELECT 
                t.id, 
                t.name, 
                t.price, 
                t.quantity as total_quantity,
                (t.quantity - COALESCE(
                    (SELECT SUM(bd.quantity) 
                     FROM booking_details bd 
                     JOIN bookings b ON bd.booking_id = b.id 
                     WHERE bd.ticket_id = t.id AND b.status != 'cancelled'), 0
                )) as available
            FROM tickets t
            WHERE t.event_id = ?
        ");
        $stmt->execute([$event_id]);
        $tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'success' => true,
            'tickets' => $tickets
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Event not found or not approved']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Missing event ID']);
}
