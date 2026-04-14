<?php
require_once '../config/db.php';
require_once '../auth/auth_check.php';

// Check if user is admin
checkRole(['admin']);

// Handle Mark as Paid
if (isset($_GET['mark_paid_id'])) {
    $booking_id = $_GET['mark_paid_id'];

    $stmt = $pdo->prepare("UPDATE bookings SET payment_status = 'paid', status = 'confirmed' WHERE id = ?");
    if ($stmt->execute([$booking_id])) {
        $success = "Payment marked as paid. Booking confirmed!";
    } else {
        $error = "Failed to update payment status";
    }
}

// Handle Mark as Pending Payment
if (isset($_GET['mark_pending_id'])) {
    $booking_id = $_GET['mark_pending_id'];

    $stmt = $pdo->prepare("UPDATE bookings SET payment_status = 'pending', status = 'pending' WHERE id = ?");
    if ($stmt->execute([$booking_id])) {
        $success = "Payment status updated to pending";
    } else {
        $error = "Failed to update payment status";
    }
}

// Handle Delete Booking
if (isset($_GET['delete_id'])) {
    $booking_id = $_GET['delete_id'];

    $stmt = $pdo->prepare("DELETE FROM bookings WHERE id = ?");
    if ($stmt->execute([$booking_id])) {
        $success = "Booking deleted successfully";
    } else {
        $error = "Failed to delete booking";
    }
}

// Get all bookings with details
$stmt = $pdo->query("SELECT b.*, u.name as user_name, u.email as user_email, 
                            e.title as event_title, e.event_date, e.location,
                            (SELECT COUNT(*) FROM booking_details WHERE booking_id = b.id) as ticket_types_count
                     FROM bookings b 
                     JOIN users u ON b.user_id = u.id 
                     JOIN events e ON b.event_id = e.id 
                     ORDER BY 
                         CASE 
                             WHEN b.payment_status = 'pending' THEN 0 
                             ELSE 1 
                         END,
                         b.created_at DESC");
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$stmt = $pdo->query("SELECT COUNT(*) as total FROM bookings");
$totalBookings = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM bookings WHERE payment_status = 'paid'");
$paidBookings = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM bookings WHERE payment_status = 'pending'");
$pendingPayments = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $pdo->query("SELECT SUM(total_amount) as total FROM bookings WHERE payment_status = 'paid'");
$totalRevenue = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Bookings - Admin Panel</title>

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

        .status-badge {
            transition: all 0.3s ease;
        }

        .booking-row {
            transition: all 0.3s ease;
        }

        .booking-row:hover {
            background-color: #f9fafb;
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
                        <h2 class="text-2xl font-bold text-gray-800">Manage Bookings</h2>
                        <p class="text-gray-500 text-sm">View, track, and manage all ticket bookings and payments</p>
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
                                <p class="text-gray-500 text-sm font-semibold mb-1">Total Bookings</p>
                                <h3 class="text-3xl font-bold text-gray-800"><?php echo number_format($totalBookings); ?></h3>
                            </div>
                            <div class="w-12 h-12 bg-purple-100 rounded-xl flex items-center justify-center">
                                <i class="fas fa-ticket-alt text-purple-600 text-xl"></i>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-2xl p-6 shadow-lg card-hover">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="text-gray-500 text-sm font-semibold mb-1">Paid Bookings</p>
                                <h3 class="text-3xl font-bold text-green-600"><?php echo number_format($paidBookings); ?></h3>
                            </div>
                            <div class="w-12 h-12 bg-green-100 rounded-xl flex items-center justify-center">
                                <i class="fas fa-check-circle text-green-600 text-xl"></i>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-2xl p-6 shadow-lg card-hover">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="text-gray-500 text-sm font-semibold mb-1">Pending Payments</p>
                                <h3 class="text-3xl font-bold text-yellow-600"><?php echo number_format($pendingPayments); ?></h3>
                            </div>
                            <div class="w-12 h-12 bg-yellow-100 rounded-xl flex items-center justify-center">
                                <i class="fas fa-clock text-yellow-600 text-xl"></i>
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
                </div>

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
                    <div class="flex flex-wrap gap-4">
                        <div class="flex-1">
                            <input type="text" id="searchInput" placeholder="Search by booking ID, user name, email, or event..."
                                class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-purple-500">
                        </div>
                        <select id="paymentFilter" class="px-4 py-2 border rounded-lg focus:outline-none focus:border-purple-500">
                            <option value="all">All Payments</option>
                            <option value="paid">Paid</option>
                            <option value="pending">Pending</option>
                        </select>
                        <input type="date" id="dateFilter" class="px-4 py-2 border rounded-lg focus:outline-none focus:border-purple-500">
                        <button onclick="resetFilters()" class="px-4 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600 transition">
                            <i class="fas fa-undo-alt mr-1"></i> Reset
                        </button>
                    </div>
                </div>

                <!-- Bookings Table -->
                <div class="bg-white rounded-2xl shadow-lg overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Booking ID</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">User</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Event</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Amount</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Payment Status</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Payment Method</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Transaction ID</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Booked On</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200" id="bookingsTable">
                                <?php foreach ($bookings as $booking): ?>
                                    <tr class="booking-row"
                                        data-id="<?php echo $booking['id']; ?>"
                                        data-payment="<?php echo $booking['payment_status']; ?>"
                                        data-date="<?php echo date('Y-m-d', strtotime($booking['created_at'])); ?>"
                                        data-user="<?php echo strtolower($booking['user_name'] . ' ' . $booking['user_email']); ?>"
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
                                            <p class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars(substr($booking['event_title'], 0, 40)); ?></p>
                                            <p class="text-xs text-gray-500">
                                                <i class="fas fa-map-marker-alt mr-1"></i> <?php echo htmlspecialchars(substr($booking['location'], 0, 30)); ?>
                                            </p>
                                        </td>

                                        <td class="px-6 py-4">
                                            <span class="text-sm font-bold text-gray-900">$<?php echo number_format($booking['total_amount'], 2); ?></span>
                                            <p class="text-xs text-gray-500"><?php echo $booking['ticket_types_count']; ?> ticket type(s)</p>
                                        </td>

                                        <td class="px-6 py-4">
                                            <span class="status-badge px-2 py-1 text-xs rounded-full 
                                            <?php echo $booking['payment_status'] == 'paid' ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700'; ?>">
                                                <i class="fas <?php echo $booking['payment_status'] == 'paid' ? 'fa-check-circle' : 'fa-clock'; ?> mr-1"></i>
                                                <?php echo ucfirst($booking['payment_status']); ?>
                                            </span>
                                        </td>

                                        <td class="px-6 py-4">
                                            <span class="text-sm text-gray-600">
                                                <?php echo $booking['payment_method'] ? ucfirst($booking['payment_method']) : '-'; ?>
                                            </span>
                                        </td>

                                        <td class="px-6 py-4">
                                            <span class="text-sm text-gray-600">
                                                <?php echo $booking['transaction_id'] ? htmlspecialchars($booking['transaction_id']) : '-'; ?>
                                            </span>
                                        </td>

                                        <td class="px-6 py-4 text-sm text-gray-500">
                                            <i class="far fa-calendar-check mr-1"></i>
                                            <?php echo date('M d, Y', strtotime($booking['created_at'])); ?>
                                        </td>

                                        <td class="px-6 py-4">
                                            <div class="flex space-x-2">
                                                <button onclick="viewBookingDetails(<?php echo $booking['id']; ?>)"
                                                    class="text-blue-600 hover:text-blue-800 transition" title="View Details">
                                                    <i class="fas fa-eye"></i>
                                                </button>

                                                <?php if ($booking['payment_status'] == 'pending'): ?>
                                                    <button onclick="markAsPaid(<?php echo $booking['id']; ?>)"
                                                        class="text-green-600 hover:text-green-800 transition" title="Mark as Paid">
                                                        <i class="fas fa-check-circle"></i>
                                                    </button>
                                                <?php else: ?>
                                                    <button onclick="markAsPending(<?php echo $booking['id']; ?>)"
                                                        class="text-yellow-600 hover:text-yellow-800 transition" title="Mark as Pending">
                                                        <i class="fas fa-clock"></i>
                                                    </button>
                                                <?php endif; ?>

                                                <button onclick="confirmDelete(<?php echo $booking['id']; ?>, <?php echo $booking['id']; ?>)"
                                                    class="text-red-600 hover:text-red-800 transition" title="Delete Booking">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <?php if (count($bookings) == 0): ?>
                        <div class="text-center py-12">
                            <i class="fas fa-ticket-alt text-6xl text-gray-300 mb-4"></i>
                            <h3 class="text-xl font-bold text-gray-600">No Bookings Found</h3>
                            <p class="text-gray-500">There are no bookings in the system yet.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- View Booking Modal -->
    <div id="viewModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 modal-transition">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-3xl mx-4 transform transition-all max-h-[90vh] overflow-y-auto">
            <div class="gradient-bg rounded-t-2xl p-6 sticky top-0">
                <div class="flex justify-between items-center">
                    <h3 class="text-xl font-bold text-white">
                        <i class="fas fa-ticket-alt mr-2"></i>
                        Booking & Payment Details
                    </h3>
                    <button onclick="closeViewModal()" class="text-white hover:text-gray-200">
                        <i class="fas fa-times text-2xl"></i>
                    </button>
                </div>
            </div>
            <div class="p-6" id="bookingDetailsContent">
                <!-- Dynamic content will be loaded here -->
            </div>
        </div>
    </div>

    <script>
        // Search and filter functionality
        function filterBookings() {
            let searchValue = document.getElementById('searchInput').value.toLowerCase();
            let paymentValue = document.getElementById('paymentFilter').value;
            let dateValue = document.getElementById('dateFilter').value;
            let rows = document.querySelectorAll('#bookingsTable tr');

            rows.forEach(row => {
                let id = row.getAttribute('data-id');
                let payment = row.getAttribute('data-payment');
                let date = row.getAttribute('data-date');
                let user = row.getAttribute('data-user');
                let event = row.getAttribute('data-event');

                let matchesPayment = (paymentValue === 'all' || payment === paymentValue);
                let matchesDate = (dateValue === '' || date === dateValue);
                let matchesSearch = (searchValue === '' ||
                    id.includes(searchValue) ||
                    user.includes(searchValue) ||
                    event.includes(searchValue));

                if (matchesPayment && matchesDate && matchesSearch) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        }

        document.getElementById('searchInput').addEventListener('keyup', filterBookings);
        document.getElementById('paymentFilter').addEventListener('change', filterBookings);
        document.getElementById('dateFilter').addEventListener('change', filterBookings);

        function resetFilters() {
            document.getElementById('searchInput').value = '';
            document.getElementById('paymentFilter').value = 'all';
            document.getElementById('dateFilter').value = '';
            filterBookings();
        }

        // View Booking Details
        function viewBookingDetails(bookingId) {
            fetch(`get_booking.php?id=${bookingId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        let booking = data.booking;
                        let details = data.details;

                        let detailsHtml = '';
                        if (details.length > 0) {
                            detailsHtml = '<div class="mt-6"><h4 class="font-bold text-gray-800 mb-3">Ticket Details</h4><div class="space-y-2">';
                            details.forEach(detail => {
                                detailsHtml += `
                                    <div class="flex justify-between items-center p-3 bg-gray-50 rounded-lg">
                                        <div>
                                            <span class="font-semibold">${detail.ticket_name}</span>
                                            <span class="text-sm text-gray-500 ml-2">x ${detail.quantity}</span>
                                        </div>
                                        <span class="font-bold text-purple-600">$${parseFloat(detail.price * detail.quantity).toFixed(2)}</span>
                                    </div>
                                `;
                            });
                            detailsHtml += `
                                <div class="flex justify-between items-center p-3 bg-purple-50 rounded-lg font-bold">
                                    <span>Total Amount</span>
                                    <span class="text-purple-600">$${parseFloat(booking.total_amount).toFixed(2)}</span>
                                </div>
                            </div></div>`;
                        }

                        document.getElementById('bookingDetailsContent').innerHTML = `
                            <div class="mb-4">
                                <div class="flex justify-between items-start mb-4">
                                    <div>
                                        <h3 class="text-2xl font-bold text-gray-800 mb-1">Booking #${booking.id}</h3>
                                        <p class="text-gray-500">Booked on ${new Date(booking.created_at).toLocaleString()}</p>
                                    </div>
                                    <div class="text-right">
                                        <span class="px-3 py-1 rounded-full text-sm font-semibold ${booking.payment_status === 'paid' ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700'}">
                                            <i class="fas ${booking.payment_status === 'paid' ? 'fa-check-circle' : 'fa-clock'} mr-1"></i>
                                            ${booking.payment_status.toUpperCase()}
                                        </span>
                                    </div>
                                </div>
                                
                                <div class="grid grid-cols-2 gap-4 mb-6">
                                    <div class="bg-gray-50 p-4 rounded-lg">
                                        <h4 class="font-semibold text-gray-700 mb-2">
                                            <i class="fas fa-user mr-2 text-purple-600"></i>User Information
                                        </h4>
                                        <p class="text-sm"><strong>Name:</strong> ${booking.user_name}</p>
                                        <p class="text-sm"><strong>Email:</strong> ${booking.user_email}</p>
                                    </div>
                                    
                                    <div class="bg-gray-50 p-4 rounded-lg">
                                        <h4 class="font-semibold text-gray-700 mb-2">
                                            <i class="fas fa-calendar-alt mr-2 text-purple-600"></i>Event Information
                                        </h4>
                                        <p class="text-sm"><strong>Event:</strong> ${booking.event_title}</p>
                                        <p class="text-sm"><strong>Date:</strong> ${new Date(booking.event_date).toLocaleString()}</p>
                                        <p class="text-sm"><strong>Location:</strong> ${booking.location}</p>
                                    </div>
                                </div>
                                
                                <div class="bg-gray-50 p-4 rounded-lg mb-6">
                                    <h4 class="font-semibold text-gray-700 mb-2">
                                        <i class="fas fa-credit-card mr-2 text-purple-600"></i>Payment Information
                                    </h4>
                                    <p class="text-sm"><strong>Payment Method:</strong> ${booking.payment_method ? booking.payment_method.toUpperCase() : 'Not specified'}</p>
                                    <p class="text-sm"><strong>Transaction ID:</strong> ${booking.transaction_id ? booking.transaction_id : 'N/A'}</p>
                                    <p class="text-sm"><strong>Payment Status:</strong> ${booking.payment_status.toUpperCase()}</p>
                                </div>
                                
                                ${detailsHtml}
                            </div>
                        `;
                        document.getElementById('viewModal').classList.remove('hidden');
                        document.getElementById('viewModal').classList.add('flex');
                    }
                });
        }

        function closeViewModal() {
            document.getElementById('viewModal').classList.add('hidden');
            document.getElementById('viewModal').classList.remove('flex');
        }

        // Mark as Paid
        function markAsPaid(bookingId) {
            Swal.fire({
                title: 'Mark as Paid?',
                text: "This will confirm the booking and mark payment as completed.",
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, mark as paid!',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = `bookings.php?mark_paid_id=${bookingId}`;
                }
            });
        }

        // Mark as Pending
        function markAsPending(bookingId) {
            Swal.fire({
                title: 'Mark as Pending?',
                text: "This will set payment status to pending and booking will be on hold.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ffc107',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, mark as pending!',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = `bookings.php?mark_pending_id=${bookingId}`;
                }
            });
        }

        // Delete confirmation
        function confirmDelete(bookingId, bookingNumber) {
            Swal.fire({
                title: 'Are you sure?',
                text: `You are about to delete Booking #${bookingNumber}. This action cannot be undone!`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete it!',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = `bookings.php?delete_id=${bookingId}`;
                }
            });
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            let viewModal = document.getElementById('viewModal');
            if (event.target === viewModal) {
                closeViewModal();
            }
        }
    </script>

</body>

</html>