<?php
require_once '../config/db.php';
require_once '../auth/auth_check.php';

$event_id = isset($_GET['event_id']) ? $_GET['event_id'] : '';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Cancelled - EventHub</title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary: #6366f1;
            --bg-main: #f8fafc;
        }

        * { font-family: 'Plus Jakarta Sans', sans-serif; }
        body { background-color: var(--bg-main); min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
        
        .cancel-card {
            background: white;
            border-radius: 40px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.08);
            width: 100%;
            max-width: 550px;
            padding: 3rem;
            text-align: center;
            border: 1px solid rgba(226, 232, 240, 0.8);
            animation: slideUp 0.6s ease-out;
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(40px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .icon-container {
            width: 100px;
            height: 100px;
            background: #fef2f2;
            color: #ef4444;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            margin: 0 auto 2rem;
        }
    </style>
</head>

<body>
    <div class="cancel-card">
        <div class="icon-container">
            <i class="fas fa-times"></i>
        </div>

        <h1 class="text-3xl font-black text-gray-800 mb-2">Payment Cancelled</h1>
        <p class="text-gray-500 font-medium mb-10">Your payment process was cancelled or failed. No charges were made to your account.</p>

        <div class="space-y-4">
            <a href="events.php" class="block w-full bg-indigo-600 text-white py-4 rounded-2xl font-black hover:bg-indigo-700 transition shadow-xl shadow-indigo-100">
                Back to Events
            </a>
            <?php if ($event_id): ?>
                <a href="event_detail.php?id=<?php echo $event_id; ?>" class="block w-full bg-white border-2 border-gray-100 text-gray-600 py-4 rounded-2xl font-black hover:bg-gray-50 transition">
                    Retry Booking
                </a>
            <?php endif; ?>
        </div>

        <div class="mt-12 pt-8 border-t border-gray-100">
            <p class="text-xs text-gray-400 font-bold uppercase tracking-widest mb-4">Need Assistance?</p>
            <div class="flex justify-center gap-6">
                <a href="#" class="text-gray-400 hover:text-indigo-600 transition"><i class="fas fa-envelope mr-2"></i> Support</a>
                <a href="#" class="text-gray-400 hover:text-indigo-600 transition"><i class="fas fa-question-circle mr-2"></i> FAQs</a>
            </div>
        </div>
    </div>
</body>

</html>
