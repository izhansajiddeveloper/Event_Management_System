<?php
require_once '../config/db.php';
require_once '../auth/auth_check.php';

// Check if user is organizer
checkRole(['organizer']);

$organizer_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Handle Update Payment (Organizers can mark as paid)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_payment'])) {
    $booking_id = $_POST['booking_id'];
    $payment_method = $_POST['payment_method'];
    $transaction_id = $_POST['transaction_id'];
    $payment_status = $_POST['payment_status'];

    // Verify this booking belongs to an event of this organizer
    $check_stmt = $pdo->prepare("SELECT b.id FROM bookings b JOIN events e ON b.event_id = e.id WHERE b.id = ? AND e.user_id = ?");
    $check_stmt->execute([$booking_id, $organizer_id]);

    if ($check_stmt->rowCount() > 0) {
        $booking_status = ($payment_status == 'paid') ? 'confirmed' : (($payment_status == 'refunded') ? 'cancelled' : 'pending');
        $stmt = $pdo->prepare("UPDATE bookings SET payment_method = ?, transaction_id = ?, payment_status = ?, status = ? WHERE id = ?");
        if ($stmt->execute([$payment_method, $transaction_id, $payment_status, $booking_status, $booking_id])) {
            $success = "Payment record updated successfully";
        } else {
            $error = "Failed to update payment";
        }
    } else {
        $error = "Unauthorized action";
    }
}

// Handle Edit Booking via Modal
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_booking_modal'])) {
    $booking_id = $_POST['booking_id'];
    $payment_method = $_POST['payment_method'];
    $transaction_id = $_POST['transaction_id'];
    $payment_status = $_POST['payment_status'];

    $check_stmt = $pdo->prepare("SELECT b.id FROM bookings b JOIN events e ON b.event_id = e.id WHERE b.id = ? AND e.user_id = ?");
    $check_stmt->execute([$booking_id, $organizer_id]);

    if ($check_stmt->rowCount() > 0) {
        $booking_status = ($payment_status == 'paid') ? 'confirmed' : (($payment_status == 'refunded') ? 'cancelled' : 'pending');
        $stmt = $pdo->prepare("UPDATE bookings SET payment_method = ?, transaction_id = ?, payment_status = ?, status = ? WHERE id = ?");
        if ($stmt->execute([$payment_method, $transaction_id, $payment_status, $booking_status, $booking_id])) {
            $success = "Payment record updated successfully";
        } else {
            $error = "Failed to update payment";
        }
    } else {
        $error = "Unauthorized action";
    }
}

// Handle Mark as Paid (Quick Action)
if (isset($_GET['mark_paid_id'])) {
    $booking_id = $_GET['mark_paid_id'];

    $check_stmt = $pdo->prepare("SELECT b.id FROM bookings b JOIN events e ON b.event_id = e.id WHERE b.id = ? AND e.user_id = ?");
    $check_stmt->execute([$booking_id, $organizer_id]);

    if ($check_stmt->rowCount() > 0) {
        $stmt = $pdo->prepare("UPDATE bookings SET payment_status = 'paid', status = 'confirmed' WHERE id = ?");
        if ($stmt->execute([$booking_id])) {
            $success = "Payment marked as paid successfully";
        } else {
            $error = "Failed to update payment";
        }
    } else {
        $error = "Unauthorized action";
    }
}

// Get all bookings for organizer's events
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$query = "SELECT b.*, u.name as user_name, u.email as user_email, e.title as event_title 
          FROM bookings b 
          JOIN users u ON b.user_id = u.id 
          JOIN events e ON b.event_id = e.id 
          WHERE e.user_id = ?";

if ($filter == 'pending') {
    $query .= " AND b.payment_status = 'pending'";
}

$query .= " ORDER BY b.created_at DESC";
$stmt = $pdo->prepare($query);
$stmt->execute([$organizer_id]);
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics for organizer
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM bookings b JOIN events e ON b.event_id = e.id WHERE e.user_id = ? AND b.payment_status = 'pending'");
$stmt->execute([$organizer_id]);
$pendingCount = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM bookings b JOIN events e ON b.event_id = e.id WHERE e.user_id = ? AND b.payment_status = 'paid'");
$stmt->execute([$organizer_id]);
$paidCount = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $pdo->prepare("SELECT SUM(b.total_amount) as total FROM bookings b JOIN events e ON b.event_id = e.id WHERE e.user_id = ? AND b.payment_status = 'paid'");
$stmt->execute([$organizer_id]);
$totalRevenue = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM bookings b JOIN events e ON b.event_id = e.id WHERE e.user_id = ? AND b.payment_status = 'refunded'");
$stmt->execute([$organizer_id]);
$refundedCount = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Get payment method stats
$stmt = $pdo->prepare("SELECT payment_method, COUNT(*) as count, SUM(total_amount) as total 
                       FROM bookings b 
                       JOIN events e ON b.event_id = e.id 
                       WHERE e.user_id = ? AND b.payment_status = 'paid' AND b.payment_method IS NOT NULL 
                       GROUP BY payment_method");
$stmt->execute([$organizer_id]);
$methodStats = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Organizer Payments - EventHub</title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        :root {
            --primary: #6366f1;
            --secondary: #a855f7;
            --accent: #f43f5e;
            --bg-main: #f8fafc;
            --glass: rgba(255, 255, 255, 0.7);
            --card-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.04), 0 8px 10px -6px rgba(0, 0, 0, 0.04);
        }

        * {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }

        body {
            background-color: var(--bg-main);
            overflow: hidden;
        }

        .dashboard-wrapper {
            display: flex;
            height: 100vh;
            width: 100%;
        }

        .main-content {
            flex: 1;
            overflow-y: auto;
            position: relative;
            background: radial-gradient(circle at top right, rgba(99, 102, 241, 0.05), transparent),
                radial-gradient(circle at bottom left, rgba(168, 85, 247, 0.05), transparent);
        }

        .top-nav {
            backdrop-filter: blur(12px);
            background: var(--glass);
            border-bottom: 1px solid rgba(226, 232, 240, 0.8);
            position: sticky;
            top: 0;
            z-index: 50;
        }

        .stat-card {
            border: none;
            border-radius: 20px;
            background: white;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: var(--card-shadow);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }

        .table-container {
            background: white;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: var(--card-shadow);
        }

        .status-badge {
            padding: 6px 12px;
            border-radius: 10px;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
        }

        .gradient-icon {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }

        select,
        input {
            font-size: 0.85rem !important;
            border-radius: 8px !important;
        }

        .modal-content {
            border-radius: 20px;
            overflow: hidden;
        }

        /* Sidebar Responsive */
        @media (max-width: 768px) {
            .sidebar-wrapper {
                position: fixed;
                left: -280px;
                transition: left 0.3s ease;
                z-index: 1000;
            }

            .sidebar-wrapper.show {
                left: 0;
            }
        }
    </style>
</head>

<body>
    <div class="dashboard-wrapper">
        <!-- Sidebar -->
        <div class="sidebar-wrapper" id="sidebarWrapper">
            <?php include '../includes/sidebar.php'; ?>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Top Navigation -->
            <nav class="top-nav px-6 py-3 flex justify-between items-center">
                <div class="flex items-center gap-4">
                    <button id="mobileToggle" class="md:hidden text-gray-600">
                        <i class="fas fa-bars text-xl"></i>
                    </button>
                    <div>
                        <h5 class="font-extrabold text-gray-800 mb-0">Event Payments</h5>
                        <p class="text-xs text-gray-500 font-medium">Revenue tracking for your events</p>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <div class="h-10 w-10 bg-indigo-100 rounded-full flex items-center justify-center">
                        <span class="text-indigo-600 font-bold"><?php echo substr($_SESSION['user_name'], 0, 2); ?></span>
                    </div>
                </div>
            </nav>

            <div class="p-6">
                <!-- Status Messages -->
                <?php if ($success): ?>
                    <div class="bg-emerald-100 border-l-4 border-emerald-500 text-emerald-700 p-4 rounded-lg mb-6 flex items-center shadow-sm">
                        <i class="fas fa-check-circle mr-3"></i> <?php echo $success; ?>
                    </div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="bg-rose-100 border-l-4 border-rose-500 text-rose-700 p-4 rounded-lg mb-6 flex items-center shadow-sm">
                        <i class="fas fa-exclamation-circle mr-3"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <!-- Stats Cards -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                    <div class="stat-card p-6 border-b-4 border-indigo-500">
                        <div class="flex justify-between items-start">
                            <div class="gradient-icon bg-indigo-500 shadow-lg shadow-indigo-100">
                                <i class="fas fa-wallet text-sm"></i>
                            </div>
                            <div class="text-right">
                                <p class="text-gray-400 text-[10px] font-black uppercase mb-1 tracking-wider">Total Revenue</p>
                                <h3 class="text-xl font-black text-gray-800">Rs <?php echo number_format($totalRevenue, 2); ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="stat-card p-6 border-b-4 border-emerald-500">
                        <div class="flex justify-between items-start">
                            <div class="gradient-icon bg-emerald-500 shadow-lg shadow-emerald-100">
                                <i class="fas fa-check-double text-sm"></i>
                            </div>
                            <div class="text-right">
                                <p class="text-gray-400 text-[10px] font-black uppercase mb-1 tracking-wider">Paid Bookings</p>
                                <h3 class="text-xl font-black text-gray-800"><?php echo $paidCount; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="stat-card p-6 border-b-4 border-amber-500">
                        <div class="flex justify-between items-start">
                            <div class="gradient-icon bg-amber-500 shadow-lg shadow-amber-100">
                                <i class="fas fa-hourglass-half text-sm"></i>
                            </div>
                            <div class="text-right">
                                <p class="text-gray-400 text-[10px] font-black uppercase mb-1 tracking-wider">Pending</p>
                                <h3 class="text-xl font-black text-gray-800"><?php echo $pendingCount; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="stat-card p-6 border-b-4 border-rose-500">
                        <div class="flex justify-between items-start">
                            <div class="gradient-icon bg-rose-500 shadow-lg shadow-rose-100">
                                <i class="fas fa-undo text-sm"></i>
                            </div>
                            <div class="text-right">
                                <p class="text-gray-400 text-[10px] font-black uppercase mb-1 tracking-wider">Refunded</p>
                                <h3 class="text-xl font-black text-gray-800"><?php echo $refundedCount; ?></h3>
                            </div>
                        </div>
                    </div>
                </div>

               
                <!-- Filters & Search -->
                <div class="flex flex-col md:flex-row justify-between items-center mb-6 gap-4">
                    <div class="flex gap-2">
                        <a href="?filter=all" class="px-4 py-2 rounded-xl text-sm font-bold <?php echo $filter == 'all' ? 'bg-indigo-600 text-white' : 'bg-white text-gray-600 hover:bg-gray-50'; ?> shadow-sm transition">All Records</a>
                        <a href="?filter=pending" class="px-4 py-2 rounded-xl text-sm font-bold <?php echo $filter == 'pending' ? 'bg-indigo-600 text-white' : 'bg-white text-gray-600 hover:bg-gray-50'; ?> shadow-sm transition">Pending Only</a>
                    </div>
                    <div class="relative w-full md:w-72">
                        <i class="fas fa-search absolute left-4 top-1/2 -translate-y-1/2 text-gray-400"></i>
                        <input type="text" id="paySearch" placeholder="Filter by event or email..." class="w-full pl-10 pr-4 py-2 bg-white border-0 shadow-sm rounded-xl focus:ring-2 focus:ring-indigo-500">
                    </div>
                </div>

                <!-- Payments Table -->
                <div class="table-container">
                    <div class="overflow-x-auto">
                        <table class="table table-hover mb-0">
                            <thead class="bg-gray-50/50">
                                <tr>
                                    <th class="px-6 py-4 text-xs font-bold text-gray-400 uppercase tracking-widest border-0">TXID</th>
                                    <th class="px-6 py-4 text-xs font-bold text-gray-400 uppercase tracking-widest border-0">Customer</th>
                                    <th class="px-6 py-4 text-xs font-bold text-gray-400 uppercase tracking-widest border-0">Event Title</th>
                                    <th class="px-6 py-4 text-xs font-bold text-gray-400 uppercase tracking-widest border-0">Amount</th>
                                    <th class="px-6 py-4 text-xs font-bold text-gray-400 uppercase tracking-widest border-0">Method / Gateway</th>
                                    <th class="px-6 py-4 text-xs font-bold text-gray-400 uppercase tracking-widest border-0">Status</th>
                                    <th class="px-6 py-4 text-xs font-bold text-gray-400 uppercase tracking-widest border-0 text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody id="payTableBody">
                                <?php if (count($bookings) > 0): ?>
                                    <?php foreach ($bookings as $booking): ?>
                                        <tr class="align-middle" data-booking-id="<?php echo $booking['id']; ?>">
                                            <td class="px-6 py-4 border-0">
                                                <span class="font-bold text-indigo-600">#BK-<?php echo $booking['id']; ?></span>
                                            </td>
                                            <td class="px-6 py-4 border-0">
                                                <div class="font-bold text-gray-800 text-sm"><?php echo htmlspecialchars($booking['user_name']); ?></div>
                                                <div class="text-xs text-gray-400 font-medium"><?php echo htmlspecialchars($booking['user_email']); ?></div>
                                            </td>
                                            <td class="px-6 py-4 border-0 font-semibold text-sm text-gray-600">
                                                <?php echo htmlspecialchars($booking['event_title']); ?>
                                            </td>
                                            <td class="px-6 py-4 border-0 font-black text-gray-900">
                                                Rs <?php echo number_format($booking['total_amount'], 2); ?>
                                            </td>
                                            <td class="px-6 py-4 border-0">
                                                <span class="badge bg-gray-100 text-gray-700 px-3 py-2 rounded-lg">
                                                    <i class="fas <?php echo $booking['payment_method'] == 'cash' ? 'fa-money-bill' : ($booking['payment_method'] == 'card' ? 'fa-credit-card' : 'fa-globe'); ?> mr-1"></i>
                                                    <?php echo ucfirst($booking['payment_method'] ?? 'Cash'); ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 border-0">
                                                <?php
                                                $pStatus = $booking['payment_status'];
                                                $pClass = $pStatus == 'paid' ? 'bg-emerald-100 text-emerald-700' : ($pStatus == 'refunded' ? 'bg-blue-100 text-blue-700' : 'bg-amber-100 text-amber-700');
                                                ?>
                                                <span class="status-badge <?php echo $pClass; ?>">
                                                    <?php echo ucfirst($pStatus); ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 border-0 text-right">
                                                <div class="flex gap-2 justify-end">
                                                    <?php if ($booking['payment_status'] == 'pending'): ?>
                                                        <button onclick="markAsPaid(<?php echo $booking['id']; ?>)" class="bg-emerald-500 text-white px-3 py-2 rounded-lg hover:bg-emerald-600 transition" title="Mark as Paid">
                                                            <i class="fas fa-check-circle"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                    <button onclick="openEditModal(<?php echo $booking['id']; ?>, '<?php echo addslashes($booking['payment_method'] ?? ''); ?>', '<?php echo addslashes($booking['transaction_id'] ?? ''); ?>', '<?php echo $booking['payment_status']; ?>')" class="bg-indigo-500 text-white px-3 py-2 rounded-lg hover:bg-indigo-600 transition" title="Edit Payment">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="p-12 text-center">
                                            <i class="fas fa-receipt text-gray-300 text-5xl mb-3 d-block"></i>
                                            <p class="text-gray-400 font-bold mt-2">No payment records found.</p>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Payment Modal -->
    <div class="modal fade" id="editPaymentModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-2xl">
                <div class="bg-gradient-to-r from-indigo-600 to-purple-600 p-5 text-white">
                    <div class="flex justify-between items-center">
                        <h5 class="font-bold mb-0">
                            <i class="fas fa-credit-card mr-2"></i> Edit Payment Details
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                </div>
                <form method="POST" action="">
                    <div class="p-6">
                        <input type="hidden" name="booking_id" id="modal_booking_id">
                        <input type="hidden" name="edit_booking_modal" value="1">

                        <div class="mb-4">
                            <label class="form-label fw-bold text-gray-600 text-sm mb-2">
                                <i class="fas fa-tag mr-1 text-indigo-500"></i> Payment Method
                            </label>
                            <select name="payment_method" id="modal_payment_method" class="form-select rounded-xl border-gray-200 focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="cash">Cash</option>
                                <option value="card">Card Payment</option>
                                <option value="online">Online Transfer</option>
                            </select>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold text-gray-600 text-sm mb-2">
                                <i class="fas fa-hashtag mr-1 text-indigo-500"></i> Transaction ID (Optional)
                            </label>
                            <input type="text" name="transaction_id" id="modal_transaction_id" class="form-control rounded-xl border-gray-200 focus:border-indigo-500 focus:ring-indigo-500" placeholder="Enter transaction reference">
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold text-gray-600 text-sm mb-2">
                                <i class="fas fa-chart-line mr-1 text-indigo-500"></i> Payment Status
                            </label>
                            <select name="payment_status" id="modal_payment_status" class="form-select rounded-xl border-gray-200 focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="pending">Pending</option>
                                <option value="paid">Paid</option>
                                <option value="refunded">Refunded</option>
                            </select>
                        </div>

                        <div class="bg-amber-50 rounded-xl p-3 mb-4 text-sm text-amber-700">
                            <i class="fas fa-info-circle mr-2"></i>
                            Changing status to "Paid" will confirm the booking automatically.
                        </div>

                        <div class="flex gap-3">
                            <button type="submit" class="flex-1 bg-indigo-600 text-white py-2 rounded-xl font-bold hover:bg-indigo-700 transition">
                                <i class="fas fa-save mr-2"></i> Save Changes
                            </button>
                            <button type="button" class="flex-1 bg-gray-200 text-gray-700 py-2 rounded-xl font-bold hover:bg-gray-300 transition" data-bs-dismiss="modal">
                                <i class="fas fa-times mr-2"></i> Cancel
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('mobileToggle').addEventListener('click', () => {
            document.getElementById('sidebarWrapper').classList.toggle('show');
        });

        // Simple Search
        document.getElementById('paySearch').addEventListener('keyup', (e) => {
            const term = e.target.value.toLowerCase();
            const rows = document.querySelectorAll('#payTableBody tr');
            rows.forEach(row => {
                const text = row.innerText.toLowerCase();
                row.style.display = text.includes(term) ? '' : 'none';
            });
        });

        // Mark as Paid function
        function markAsPaid(bookingId) {
            Swal.fire({
                title: 'Confirm Payment',
                text: "Mark this payment as completed? This will confirm the booking.",
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#10b981',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, mark as paid',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = `payments.php?mark_paid_id=${bookingId}`;
                }
            });
        }

        // Open Edit Modal
        function openEditModal(bookingId, paymentMethod, transactionId, paymentStatus) {
            document.getElementById('modal_booking_id').value = bookingId;
            document.getElementById('modal_payment_method').value = paymentMethod || 'cash';
            document.getElementById('modal_transaction_id').value = transactionId || '';
            document.getElementById('modal_payment_status').value = paymentStatus || 'pending';

            new bootstrap.Modal(document.getElementById('editPaymentModal')).show();
        }

        function escapeHtml(str) {
            if (!str) return '';
            const div = document.createElement('div');
            div.textContent = str;
            return div.innerHTML;
        }
    </script>
</body>

</html>