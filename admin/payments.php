<?php
require_once '../config/db.php';
require_once '../auth/auth_check.php';

// Check if user is admin
checkRole(['admin']);

// Handle Update Payment
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_payment'])) {
    $booking_id = $_POST['booking_id'];
    $payment_method = $_POST['payment_method'];
    $transaction_id = $_POST['transaction_id'];
    $payment_status = $_POST['payment_status'];

    // Update booking status based on payment status
    $booking_status = ($payment_status == 'paid') ? 'confirmed' : 'pending';

    $stmt = $pdo->prepare("UPDATE bookings SET payment_method = ?, transaction_id = ?, payment_status = ?, status = ? WHERE id = ?");
    if ($stmt->execute([$payment_method, $transaction_id, $payment_status, $booking_status, $booking_id])) {
        $success = "Payment updated successfully";
    } else {
        $error = "Failed to update payment";
    }
}

// Handle Bulk Mark as Paid
if (isset($_GET['bulk_paid']) && isset($_GET['ids'])) {
    $ids = explode(',', $_GET['ids']);
    $placeholders = str_repeat('?,', count($ids) - 1) . '?';

    $stmt = $pdo->prepare("UPDATE bookings SET payment_status = 'paid', status = 'confirmed' WHERE id IN ($placeholders)");
    if ($stmt->execute($ids)) {
        $success = count($ids) . " bookings marked as paid";
    } else {
        $error = "Failed to update payments";
    }
}

// Get all bookings with pending or all payments
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
if ($filter == 'pending') {
    $stmt = $pdo->query("SELECT b.*, u.name as user_name, u.email as user_email, e.title as event_title 
                         FROM bookings b 
                         JOIN users u ON b.user_id = u.id 
                         JOIN events e ON b.event_id = e.id 
                         WHERE b.payment_status = 'pending'
                         ORDER BY b.created_at DESC");
} else {
    $stmt = $pdo->query("SELECT b.*, u.name as user_name, u.email as user_email, e.title as event_title 
                         FROM bookings b 
                         JOIN users u ON b.user_id = u.id 
                         JOIN events e ON b.event_id = e.id 
                         ORDER BY b.created_at DESC");
}
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$stmt = $pdo->query("SELECT COUNT(*) as total FROM bookings WHERE payment_status = 'pending'");
$pendingCount = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM bookings WHERE payment_status = 'paid'");
$paidCount = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $pdo->query("SELECT SUM(total_amount) as total FROM bookings WHERE payment_status = 'paid'");
$totalRevenue = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

// Get payment method stats
$stmt = $pdo->query("SELECT payment_method, COUNT(*) as count, SUM(total_amount) as total 
                     FROM bookings WHERE payment_status = 'paid' AND payment_method IS NOT NULL 
                     GROUP BY payment_method");
$methodStats = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payments Management - Admin Panel</title>

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        * {
            font-family: 'Inter', sans-serif;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .animate-fade-in {
            animation: fadeIn 0.6s ease-out;
        }

        .gradient-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        .card-hover {
            transition: all 0.3s ease;
        }

        .card-hover:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
        }

        .sidebar-link {
            transition: all 0.3s ease;
        }

        .sidebar-link:hover {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding-left: 1.5rem;
        }

        .sidebar-link.active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
    </style>
</head>

<body class="bg-gray-50">

    <div class="flex h-screen overflow-hidden">

        <!-- Sidebar -->
       <?php include '../includes/sidebar.php'; ?>

        <!-- Main Content -->
        <div class="flex-1 overflow-y-auto">
            <!-- Top Header -->
            <div class="bg-white shadow-sm sticky top-0 z-10">
                <div class="px-8 py-4 flex justify-between items-center">
                    <div>
                        <h2 class="text-2xl font-bold text-gray-800">Payments Management</h2>
                        <p class="text-gray-500 text-sm">Track and manage all payment transactions</p>
                    </div>
                    <div class="flex items-center space-x-4">
                        <div class="w-10 h-10 gradient-bg rounded-full flex items-center justify-center cursor-pointer">
                            <span class="text-white font-semibold"><?php echo substr($_SESSION['user_name'], 0, 2); ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Content -->
            <div class="p-8 animate-fade-in">

                <!-- Stats Cards -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                    <div class="bg-white rounded-2xl p-6 shadow-lg card-hover">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="text-gray-500 text-sm font-semibold mb-1">Pending Payments</p>
                                <h3 class="text-3xl font-bold text-yellow-600"><?php echo $pendingCount; ?></h3>
                            </div>
                            <div class="w-12 h-12 bg-yellow-100 rounded-xl flex items-center justify-center">
                                <i class="fas fa-clock text-yellow-600 text-xl"></i>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-2xl p-6 shadow-lg card-hover">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="text-gray-500 text-sm font-semibold mb-1">Paid Payments</p>
                                <h3 class="text-3xl font-bold text-green-600"><?php echo $paidCount; ?></h3>
                            </div>
                            <div class="w-12 h-12 bg-green-100 rounded-xl flex items-center justify-center">
                                <i class="fas fa-check-circle text-green-600 text-xl"></i>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-2xl p-6 shadow-lg card-hover">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="text-gray-500 text-sm font-semibold mb-1">Total Revenue</p>
                                <h3 class="text-3xl font-bold text-blue-600">$<?php echo number_format($totalRevenue, 2); ?></h3>
                            </div>
                            <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center">
                                <i class="fas fa-dollar-sign text-blue-600 text-xl"></i>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-2xl p-6 shadow-lg card-hover">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="text-gray-500 text-sm font-semibold mb-1">Total Bookings</p>
                                <h3 class="text-3xl font-bold text-gray-800"><?php echo $pendingCount + $paidCount; ?></h3>
                            </div>
                            <div class="w-12 h-12 bg-purple-100 rounded-xl flex items-center justify-center">
                                <i class="fas fa-ticket-alt text-purple-600 text-xl"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Payment Methods Stats -->
                <?php if (count($methodStats) > 0): ?>
                    <div class="bg-white rounded-2xl shadow-lg p-6 mb-8">
                        <h3 class="text-lg font-bold text-gray-800 mb-4">
                            <i class="fas fa-chart-pie mr-2 text-purple-600"></i>
                            Payment Methods Breakdown
                        </h3>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <?php foreach ($methodStats as $stat): ?>
                                <div class="bg-gray-50 rounded-lg p-4">
                                    <div class="flex justify-between items-center">
                                        <div>
                                            <i class="fas <?php echo $stat['payment_method'] == 'cash' ? 'fa-money-bill' : ($stat['payment_method'] == 'card' ? 'fa-credit-card' : 'fa-globe'); ?> text-2xl text-purple-600"></i>
                                            <p class="text-sm text-gray-600 mt-1"><?php echo ucfirst($stat['payment_method']); ?></p>
                                        </div>
                                        <div class="text-right">
                                            <p class="text-2xl font-bold text-gray-800"><?php echo $stat['count']; ?></p>
                                            <p class="text-sm text-gray-500">$<?php echo number_format($stat['total'], 2); ?></p>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (isset($success)): ?>
                    <div class="mb-6 p-4 bg-green-50 border-l-4 border-green-500 rounded-lg">
                        <div class="flex items-center">
                            <i class="fas fa-check-circle text-green-500 mr-3"></i>
                            <span class="text-green-700"><?php echo $success; ?></span>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (isset($error)): ?>
                    <div class="mb-6 p-4 bg-red-50 border-l-4 border-red-500 rounded-lg">
                        <div class="flex items-center">
                            <i class="fas fa-exclamation-circle text-red-500 mr-3"></i>
                            <span class="text-red-700"><?php echo $error; ?></span>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Filters -->
                <div class="bg-white rounded-2xl shadow-lg mb-6 p-4">
                    <div class="flex flex-wrap gap-4 items-center justify-between">
                        <div class="flex gap-4">
                            <a href="payments.php?filter=all" class="px-4 py-2 <?php echo $filter == 'all' ? 'gradient-bg text-white' : 'bg-gray-200 text-gray-700'; ?> rounded-lg transition">
                                All Payments
                            </a>
                            <a href="payments.php?filter=pending" class="px-4 py-2 <?php echo $filter == 'pending' ? 'gradient-bg text-white' : 'bg-gray-200 text-gray-700'; ?> rounded-lg transition">
                                Pending Only
                            </a>
                        </div>

                        <div class="flex gap-2">
                            <input type="text" id="searchInput" placeholder="Search by user or event..."
                                class="px-4 py-2 border rounded-lg focus:outline-none focus:border-purple-500">
                        </div>
                    </div>
                </div>

                <!-- Payments Table -->
                <div class="bg-white rounded-2xl shadow-lg overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Booking ID</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">User</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Event</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Amount</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Payment Method</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Transaction ID</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Status</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Date</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200" id="paymentsTable">
                                <?php foreach ($bookings as $booking): ?>
                                    <tr class="hover:bg-gray-50 transition"
                                        data-user="<?php echo strtolower($booking['user_name']); ?>"
                                        data-event="<?php echo strtolower($booking['event_title']); ?>">

                                        <td class="px-6 py-4">
                                            <span class="text-sm font-bold text-purple-600">#<?php echo $booking['id']; ?></span>
                                        </td>

                                        <td class="px-6 py-4">
                                            <div class="flex items-center">
                                                <div class="w-8 h-8 gradient-bg rounded-full flex items-center justify-center mr-3">
                                                    <span class="text-white text-xs font-semibold"><?php echo substr($booking['user_name'], 0, 2); ?></span>
                                                </div>
                                                <div>
                                                    <p class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($booking['user_name']); ?></p>
                                                    <p class="text-xs text-gray-500"><?php echo htmlspecialchars($booking['user_email']); ?></p>
                                                </div>
                                            </div>
                                        </td>

                                        <td class="px-6 py-4">
                                            <p class="text-sm text-gray-900"><?php echo htmlspecialchars(substr($booking['event_title'], 0, 40)); ?></p>
                                        </td>

                                        <td class="px-6 py-4">
                                            <span class="text-sm font-bold text-gray-900">$<?php echo number_format($booking['total_amount'], 2); ?></span>
                                        </td>

                                        <td class="px-6 py-4">
                                            <form method="POST" action="" class="inline">
                                                <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                                <select name="payment_method" onchange="this.form.submit()"
                                                    class="text-sm border rounded px-2 py-1 focus:outline-none focus:border-purple-500">
                                                    <option value="cash" <?php echo $booking['payment_method'] == 'cash' ? 'selected' : ''; ?>>Cash</option>
                                                    <option value="card" <?php echo $booking['payment_method'] == 'card' ? 'selected' : ''; ?>>Card</option>
                                                    <option value="online" <?php echo $booking['payment_method'] == 'online' ? 'selected' : ''; ?>>Online</option>
                                                </select>
                                                <input type="hidden" name="update_payment" value="1">
                                                <input type="hidden" name="transaction_id" value="<?php echo $booking['transaction_id']; ?>">
                                                <input type="hidden" name="payment_status" value="<?php echo $booking['payment_status']; ?>">
                                            </form>
                                        </td>

                                        <td class="px-6 py-4">
                                            <input type="text" value="<?php echo htmlspecialchars($booking['transaction_id']); ?>"
                                                placeholder="Transaction ID"
                                                class="text-sm border rounded px-2 py-1 w-32 focus:outline-none focus:border-purple-500"
                                                id="trans_<?php echo $booking['id']; ?>">
                                        </td>

                                        <td class="px-6 py-4">
                                            <select id="status_<?php echo $booking['id']; ?>"
                                                class="text-sm border rounded px-2 py-1 focus:outline-none focus:border-purple-500">
                                                <option value="pending" <?php echo $booking['payment_status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                <option value="paid" <?php echo $booking['payment_status'] == 'paid' ? 'selected' : ''; ?>>Paid</option>
                                            </select>
                                        </td>

                                        <td class="px-6 py-4 text-sm text-gray-500">
                                            <?php echo date('M d, Y', strtotime($booking['created_at'])); ?>
                                        </td>

                                        <td class="px-6 py-4">
                                            <button onclick="updatePayment(<?php echo $booking['id']; ?>)"
                                                class="bg-purple-600 text-white px-3 py-1 rounded-lg hover:bg-purple-700 transition text-sm">
                                                <i class="fas fa-save mr-1"></i> Save
                                            </button>
                                        </td>

                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <?php if (count($bookings) == 0): ?>
                        <div class="text-center py-12">
                            <i class="fas fa-credit-card text-6xl text-gray-300 mb-4"></i>
                            <h3 class="text-xl font-bold text-gray-600">No Payments Found</h3>
                            <p class="text-gray-500">There are no payment records yet.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Search functionality
        document.getElementById('searchInput').addEventListener('keyup', function() {
            let searchValue = this.value.toLowerCase();
            let rows = document.querySelectorAll('#paymentsTable tr');

            rows.forEach(row => {
                let user = row.getAttribute('data-user');
                let event = row.getAttribute('data-event');

                if (user.includes(searchValue) || event.includes(searchValue)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });

        // Update payment
        function updatePayment(bookingId) {
            let paymentMethod = document.querySelector(`#paymentsTable select[name="payment_method"]`) ?
                document.querySelector(`#paymentsTable select[name="payment_method"]`).value : 'cash';
            let transactionId = document.getElementById(`trans_${bookingId}`).value;
            let paymentStatus = document.getElementById(`status_${bookingId}`).value;

            // Create form and submit
            let form = document.createElement('form');
            form.method = 'POST';
            form.action = '';

            let inputs = {
                'booking_id': bookingId,
                'payment_method': paymentMethod,
                'transaction_id': transactionId,
                'payment_status': paymentStatus,
                'update_payment': 1
            };

            for (let key in inputs) {
                let input = document.createElement('input');
                input.type = 'hidden';
                input.name = key;
                input.value = inputs[key];
                form.appendChild(input);
            }

            document.body.appendChild(form);
            form.submit();
        }
    </script>

</body>

</html>