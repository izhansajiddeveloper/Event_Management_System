<?php
require_once '../config/db.php';
require_once '../auth/auth_check.php';

// Check if user is admin
checkRole(['admin']);

if (isset($_GET['id'])) {
    $bookingId = $_GET['id'];

    // Get booking details with payment info
    $stmt = $pdo->prepare("SELECT b.*, u.name as user_name, u.email as user_email, 
                                  e.title as event_title, e.event_date, e.location
                           FROM bookings b 
                           JOIN users u ON b.user_id = u.id 
                           JOIN events e ON b.event_id = e.id 
                           WHERE b.id = ?");
    $stmt->execute([$bookingId]);
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($booking) {
        // Get booking details with ticket info
        $stmt = $pdo->prepare("SELECT bd.*, t.name as ticket_name 
                               FROM booking_details bd 
                               JOIN tickets t ON bd.ticket_id = t.id 
                               WHERE bd.booking_id = ?");
        $stmt->execute([$bookingId]);
        $details = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'success' => true,
            'booking' => $booking,
            'details' => $details
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Booking not found']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'No booking ID provided']);
}
