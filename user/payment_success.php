<?php
require_once '../config/db.php';
require_once '../auth/auth_check.php';

if (!isset($_GET['booking_id'])) {
    header("Location: dashboard.php");
    exit;
}

$booking_id = $_GET['booking_id'];
$user_id = $_SESSION['user_id'];

// Fetch Booking & Event Details
$stmt = $pdo->prepare("SELECT b.*, e.title as event_title, e.event_date, e.location 
                       FROM bookings b 
                       JOIN events e ON b.event_id = e.id 
                       WHERE b.id = ? AND b.user_id = ?");
$stmt->execute([$booking_id, $user_id]);
$booking = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$booking) {
    header("Location: dashboard.php");
    exit;
}

// Fetch Ticket Details
$stmt = $pdo->prepare("SELECT bd.*, t.name as ticket_name 
                       FROM booking_details bd 
                       JOIN tickets t ON bd.ticket_id = t.id 
                       WHERE bd.booking_id = ?");
$stmt->execute([$booking_id]);
$tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Confirmed! - EventHub</title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Confetti Library -->
    <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>

    <style>
        :root {
            --primary: #6366f1;
            --secondary: #a855f7;
            --bg-main: #f8fafc;
        }

        * { font-family: 'Plus Jakarta Sans', sans-serif; }
        body { background-color: var(--bg-main); min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
        
        .success-card {
            background: white;
            border-radius: 40px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.08);
            width: 100%;
            max-width: 650px;
            overflow: hidden;
            border: 1px solid rgba(226, 232, 240, 0.8);
            animation: slideUp 0.6s ease-out;
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(40px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .check-container {
            width: 100px;
            height: 100px;
            background: #f0fdf4;
            color: #22c55e;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            margin: 0 auto 2rem;
            animation: scaleIn 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275) 0.3s both;
        }

        @keyframes scaleIn {
            from { opacity: 0; transform: scale(0.5); }
            to { opacity: 1; transform: scale(1); }
        }

        .receipt-dotted {
            border-top: 2px dashed #f1f5f9;
            position: relative;
            margin: 2rem 0;
        }

        .receipt-dotted::before, .receipt-dotted::after {
            content: '';
            position: absolute;
            top: -10px;
            width: 20px;
            height: 20px;
            background: var(--bg-main);
            border-radius: 50%;
        }

        .receipt-dotted::before { left: -30px; }
        .receipt-dotted::after { right: -30px; }
    </style>
</head>

<body>
    <div class="success-card p-8 md:p-12 text-center">
        <div class="check-container">
            <i class="fas fa-check"></i>
        </div>

        <h1 class="text-3xl font-black text-gray-800 mb-2">Booking Confirmed!</h1>
        <p class="text-gray-500 font-medium mb-8">Thank you for choosing EventHub. Your tickets are ready.</p>

        <div class="bg-gray-50 rounded-3xl p-6 text-left border border-gray-100 mb-8">
            <div class="flex items-center gap-4 mb-6">
                <div class="w-12 h-12 bg-white rounded-2xl flex items-center justify-center shadow-sm text-indigo-600">
                    <i class="fas fa-calendar-star"></i>
                </div>
                <div>
                    <h6 class="font-bold text-gray-800 mb-0"><?php echo htmlspecialchars($booking['event_title']); ?></h6>
                    <p class="text-xs text-gray-400 font-bold uppercase tracking-wider mb-0"><?php echo date('D, d M Y - h:i A', strtotime($booking['event_date'])); ?></p>
                </div>
            </div>

            <div class="space-y-4 mb-2">
                <?php foreach ($tickets as $ticket): ?>
                    <div class="flex justify-between items-center text-sm">
                        <span class="text-gray-500"><?php echo htmlspecialchars($ticket['ticket_name']); ?> x <?php echo $ticket['quantity']; ?></span>
                        <span class="font-bold text-gray-800">Rs <?php echo number_format($ticket['price_at_time'] * $ticket['quantity'], 2); ?></span>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="receipt-dotted"></div>

            <div class="flex justify-between items-center">
                <span class="text-xs font-black text-gray-400 uppercase tracking-widest">Total Paid</span>
                <span class="text-2xl font-black text-indigo-600">Rs <?php echo number_format($booking['total_amount'], 2); ?></span>
            </div>
        </div>

        <div class="flex flex-col md:flex-row gap-4">
            <a href="my_bookings.php" class="flex-1 bg-indigo-600 text-white py-4 rounded-2xl font-black hover:bg-indigo-700 transition shadow-xl shadow-indigo-100">
                View My Tickets
            </a>
            <a href="dashboard.php" class="flex-1 bg-white border-2 border-gray-100 text-gray-600 py-4 rounded-2xl font-black hover:bg-gray-50 transition">
                Go to Dashboard
            </a>
        </div>

        <div class="mt-8 text-xs text-gray-400 font-bold uppercase tracking-widest">
            Booking ID: #BK-<?php echo $booking_id; ?>
        </div>
    </div>

    <script>
        // Trigger confetti on load
        window.onload = function() {
            const count = 200;
            const defaults = { origin: { y: 0.7 } };

            function fire(particleRatio, opts) {
                confetti({
                    ...defaults,
                    ...opts,
                    particleCount: Math.floor(count * particleRatio)
                });
            }

            fire(0.25, { spread: 26, startVelocity: 55 });
            fire(0.2, { spread: 60 });
            fire(0.35, { spread: 100, decay: 0.91, scalar: 0.8 });
            fire(0.1, { spread: 120, startVelocity: 25, decay: 0.92, scalar: 1.2 });
            fire(0.1, { spread: 120, startVelocity: 45 });
        };
    </script>
</body>

</html>
