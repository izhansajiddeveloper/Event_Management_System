<?php
require_once '../config/db.php';
require_once '../auth/auth_check.php';

header('Content-Type: application/json');

if (!isset($_GET['event_id'])) {
    echo json_encode(['success' => false, 'message' => 'Event ID required']);
    exit;
}

$event_id = $_GET['event_id'];

try {
    $stmt = $pdo->prepare("SELECT * FROM tickets WHERE event_id = ? AND quantity > 0");
    $stmt->execute([$event_id]);
    $tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'tickets' => $tickets
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
