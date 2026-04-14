<?php
require_once '../config/db.php';
require_once '../auth/auth_check.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$booking_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$booking_id) {
    echo json_encode(['success' => false, 'error' => 'Invalid booking ID']);
    exit;
}

// Get booking details
$stmt = $pdo->prepare("
    SELECT b.*, u.name as user_name, u.email as user_email, 
           e.title as event_title, e.event_date, e.location
    FROM bookings b
    JOIN users u ON b.user_id = u.id
    JOIN events e ON b.event_id = e.id
    WHERE b.id = ?
");
$stmt->execute([$booking_id]);
$booking = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$booking) {
    echo json_encode(['success' => false, 'error' => 'Booking not found']);
    exit;
}

// Get ticket details
$stmt = $pdo->prepare("
    SELECT bd.*, t.name as ticket_name, t.price as ticket_price
    FROM booking_details bd
    JOIN tickets t ON bd.ticket_id = t.id
    WHERE bd.booking_id = ?
");
$stmt->execute([$booking_id]);
$tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);

$ticket_list = [];
foreach ($tickets as $ticket) {
    $ticket_list[] = [
        'id' => $ticket['ticket_id'],
        'name' => $ticket['ticket_name'],
        'quantity' => $ticket['quantity'],
        'price' => $ticket['price_at_time']
    ];
}

echo json_encode([
    'success' => true,
    'booking' => $booking,
    'tickets' => $ticket_list
]);
