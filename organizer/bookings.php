<?php
require_once '../config/db.php';
require_once '../auth/auth_check.php';

// Check if user is organizer
checkRole(['organizer']);

$organizer_id = $_SESSION['user_id'];
$error = '';
$success = $_SESSION['success'] ?? '';
unset($_SESSION['success']);
$alert_error = $_SESSION['error'] ?? '';
unset($_SESSION['error']);

// Handle Mark as Paid (Confirm Payment)
if (isset($_GET['mark_paid_id'])) {
    $booking_id = $_GET['mark_paid_id'];

    $stmt = $pdo->prepare("UPDATE bookings SET payment_status = 'paid', status = 'confirmed' WHERE id = ?");
    if ($stmt->execute([$booking_id])) {
        $_SESSION['success'] = "Payment confirmed! Booking is now active.";
        header("Location: bookings.php");
        exit();
    } else {
        $error = "Failed to update payment";
    }
}

// Handle Edit Payment from Modal
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_booking_modal'])) {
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
            $_SESSION['success'] = "Payment record updated successfully";
            header("Location: bookings.php");
            exit();
        } else {
            $error = "Failed to update payment";
        }
    } else {
        $error = "Unauthorized action";
    }
}



// Get all bookings for organizer's approved events
$stmt = $pdo->prepare("
    SELECT b.*, u.name as user_name, u.email as user_email, 
           e.title as event_title, e.event_date, e.location, e.status as event_status,
           (SELECT SUM(quantity) FROM booking_details WHERE booking_id = b.id) as ticket_count
    FROM bookings b 
    JOIN users u ON b.user_id = u.id 
    JOIN events e ON b.event_id = e.id 
    WHERE e.user_id = ? AND e.status = 'approved'
    ORDER BY 
        CASE WHEN b.payment_status = 'pending' THEN 0 ELSE 1 END,
        b.created_at DESC
");
$stmt->execute([$organizer_id]);
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM bookings b 
                       JOIN events e ON b.event_id = e.id 
                       WHERE e.user_id = ? AND e.status = 'approved'");
$stmt->execute([$organizer_id]);
$totalBookings = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM bookings b 
                       JOIN events e ON b.event_id = e.id 
                       WHERE e.user_id = ? AND e.status = 'approved' AND b.payment_status = 'paid'");
$stmt->execute([$organizer_id]);
$paidBookings = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM bookings b 
                       JOIN events e ON b.event_id = e.id 
                       WHERE e.user_id = ? AND e.status = 'approved' AND b.payment_status = 'pending'");
$stmt->execute([$organizer_id]);
$pendingPayments = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $pdo->prepare("SELECT SUM(b.total_amount) as total FROM bookings b 
                       JOIN events e ON b.event_id = e.id 
                       WHERE e.user_id = ? AND e.status = 'approved' AND b.payment_status = 'paid'");
$stmt->execute([$organizer_id]);
$totalRevenue = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

// Get approved events for dropdown in create booking modal
$stmt = $pdo->prepare("SELECT id, title FROM events WHERE user_id = ? AND status = 'approved' ORDER BY created_at DESC");
$stmt->execute([$organizer_id]);
$approvedEvents = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Bookings Manager | EventHub</title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts: Inter -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', sans-serif;
        }

        body {
            background: #f0f2f5;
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
            background: linear-gradient(135deg, #f5f7fb 0%, #eef2f8 100%);
        }

        .top-nav-glass {
            backdrop-filter: blur(20px);
            background: rgba(255, 255, 255, 0.8);
            border-bottom: 1px solid rgba(203, 213, 225, 0.5);
            position: sticky;
            top: 0;
            z-index: 99;
            padding: 0.9rem 2rem;
        }

        .stat-modern {
            background: white;
            border-radius: 28px;
            padding: 1.3rem 1.5rem;
            border: 1px solid #eef2ff;
            transition: all 0.25s;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.02);
        }

        .stat-modern:hover {
            transform: translateY(-3px);
            box-shadow: 0 20px 25px -12px rgba(0, 0, 0, 0.08);
        }

        .booking-table-wrapper {
            background: white;
            border-radius: 28px;
            border: 1px solid #eef2f0;
            overflow-x: auto;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.03);
        }

        .booking-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            font-size: 0.85rem;
        }

        .booking-table thead th {
            background: #fafcff;
            padding: 1rem 1.2rem;
            font-weight: 700;
            color: #1e293b;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            border-bottom: 1px solid #e9edf2;
        }

        .booking-table td {
            padding: 1rem 1.2rem;
            vertical-align: middle;
            border-bottom: 1px solid #f1f3f8;
            color: #1e293b;
            font-weight: 500;
        }

        .booking-table tr:hover td {
            background-color: #fefce8;
            transition: 0.1s;
        }

        .badge-status {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 12px;
            border-radius: 40px;
            font-size: 0.7rem;
            font-weight: 800;
        }

        .badge-paid {
            background: #e0f2fe;
            color: #0369a1;
        }

        .badge-pending {
            background: #fff3e3;
            color: #b45309;
        }

        .badge-cancelled {
            background: #ffe4e2;
            color: #b91c1c;
        }

        .badge-refunded {
            background: #f5f3ff;
            color: #7c3aed;
        }

        .action-icon-group {
            display: flex;
            gap: 8px;
            justify-content: flex-end;
        }

        .action-btn {
            width: 32px;
            height: 32px;
            border-radius: 10px;
            background: #f1f5f9;
            border: none;
            color: #475569;
            transition: 0.2s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .action-btn:hover {
            background: #e0e7ff;
            color: #4f46e5;
            transform: scale(1.05);
        }

        .action-btn.danger:hover {
            background: #fee2e2;
            color: #dc2626;
        }

        .btn-primary-glow {
            background: linear-gradient(105deg, #4f46e5 0%, #7c3aed 100%);
            border: none;
            color: white;
            font-weight: 600;
            padding: 0.6rem 1.5rem;
            border-radius: 40px;
            transition: 0.2s;
            box-shadow: 0 4px 12px rgba(79, 70, 229, 0.25);
        }

        .btn-primary-glow:hover {
            transform: translateY(-1px);
            filter: brightness(1.02);
            color: white;
        }

        .empty-illustration {
            text-align: center;
            padding: 4rem;
            background: white;
            border-radius: 36px;
        }

        .ticket-card {
            transition: all 0.2s;
        }

        .ticket-card:hover {
            background: #f8fafc !important;
        }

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

            .top-nav-glass {
                padding: 0.75rem 1rem;
            }
        }
    </style>
</head>

<body>
    <div class="dashboard-wrapper">
        <div class="sidebar-wrapper" id="sidebarWrapper">
            <?php include '../includes/sidebar.php'; ?>
        </div>

        <div class="main-content">
            <nav class="top-nav-glass d-flex justify-content-between align-items-center flex-wrap">
                <div class="d-flex align-items-center gap-3">
                    <button id="mobileToggle" class="d-md-none btn btn-light p-2 rounded-circle border-0 shadow-sm">
                        <i class="fas fa-bars"></i>
                    </button>
                    <div>
                        <h5 class="fw-bold mb-0" style="letter-spacing: -0.3px;"> Booking Hub</h5>
                        <p class="text-muted small fw-medium mb-0">Manage reservations & confirm payments</p>
                    </div>
                </div>
                <div class="d-flex gap-3 mt-2 mt-sm-0">
                    
                    <div class="rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 42px; height: 42px; background: linear-gradient(145deg, #6366f1, #a855f7);">
                        <span class="text-white fw-bold"><?php echo substr($_SESSION['user_name'] ?? 'OR', 0, 2); ?></span>
                    </div>
                </div>
            </nav>

            <div class="p-4 p-xl-5">
                <?php if (!empty($success)): ?>
                    <div class="alert alert-success border-0 rounded-4 shadow-sm d-flex align-items-center gap-3 mb-4 animate-fade-in">
                        <i class="fas fa-check-circle fa-lg"></i> <?php echo htmlspecialchars($success); ?>
                    </div>
                <?php endif; ?>
                <?php if (!empty($error) || !empty($alert_error)): ?>
                    <div class="alert alert-danger border-0 rounded-4 shadow-sm d-flex align-items-center gap-3 mb-4 animate-fade-in">
                        <i class="fas fa-exclamation-triangle fa-lg"></i> <?php echo htmlspecialchars($error ?: $alert_error); ?>
                    </div>
                <?php endif; ?>

                <div class="row g-4 mb-5">
                    <div class="col-md-3 col-6">
                        <div class="stat-modern">
                            <div class="d-flex justify-content-between">
                                <div><span class="text-secondary text-uppercase fw-bold small">Total Bookings</span>
                                    <h2 class="fw-extrabold mt-1 mb-0"><?php echo $totalBookings; ?></h2>
                                </div>
                                <div class="bg-primary bg-opacity-10 p-3 rounded-3"><i class="fas fa-ticket-alt text-primary"></i></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="stat-modern">
                            <div class="d-flex justify-content-between">
                                <div><span class="text-secondary text-uppercase fw-bold small">Paid</span>
                                    <h2 class="fw-extrabold mt-1 mb-0 text-emerald-600"><?php echo $paidBookings; ?></h2>
                                </div>
                                <div class="bg-emerald-50 p-3 rounded-3"><i class="fas fa-check-circle text-emerald-500"></i></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="stat-modern">
                            <div class="d-flex justify-content-between">
                                <div><span class="text-secondary text-uppercase fw-bold small">Pending</span>
                                    <h2 class="fw-extrabold mt-1 mb-0 text-amber-600"><?php echo $pendingPayments; ?></h2>
                                </div>
                                <div class="bg-amber-50 p-3 rounded-3"><i class="fas fa-clock text-amber-500"></i></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="stat-modern">
                            <div class="d-flex justify-content-between">
                                <div><span class="text-secondary text-uppercase fw-bold small">Revenue</span>
                                    <h2 class="fw-extrabold mt-1 mb-0 text-purple-600">Rs <?php echo number_format($totalRevenue, 0); ?></h2>
                                </div>
                                <div class="bg-purple-50 p-3 rounded-3"><i class="fas fa-dollar-sign text-purple-500"></i></div>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if (count($bookings) > 0): ?>
                    <div class="booking-table-wrapper">
                        <table class="booking-table">
                            <thead>
                                <tr>
                                    <th>Booking ID</th>
                                    <th>Customer</th>
                                    <th>Event</th>
                                    <th>Date</th>
                                    <th>Amount</th>
                                    <th>Payment Status</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($bookings as $booking): ?>
                                    <tr>
                                        <td class="fw-bold">#<?php echo $booking['id']; ?></td>
                                        <td>
                                            <div><span class="fw-semibold"><?php echo htmlspecialchars($booking['user_name']); ?></span><br><small class="text-muted"><?php echo htmlspecialchars($booking['user_email']); ?></small></div>
                                        </td>
                                        <td><?php echo htmlspecialchars($booking['event_title']); ?><br><small class="text-muted"><?php echo date('M d, Y', strtotime($booking['event_date'])); ?></small></td>
                                        <td><?php echo date('h:i A', strtotime($booking['event_date'])); ?></td>
                                        <td><span class="fw-black">Rs <?php echo number_format($booking['total_amount'], 2); ?></span><br><small class="text-muted"><?php echo $booking['ticket_count']; ?> ticket(s)</small></td>
                                        <td><?php
                                            $pStatus = $booking['payment_status'];
                                            if ($pStatus == 'paid') $statusClass = 'badge-paid';
                                            else if ($pStatus == 'pending') $statusClass = 'badge-pending';
                                            else if ($pStatus == 'refunded') $statusClass = 'badge-refunded';
                                            else $statusClass = 'badge-cancelled';
                                            ?>
                                            <span class="badge-status <?php echo $statusClass; ?>"><i class="fas <?php echo $pStatus == 'paid' ? 'fa-check-circle' : ($pStatus == 'pending' ? 'fa-hourglass-half' : ($pStatus == 'refunded' ? 'fa-undo' : 'fa-ban')); ?>"></i> <?php echo ucfirst($pStatus); ?></span>
                                        </td>
                                        <td class="text-end">
                                            <div class="action-icon-group">
                                                <button onclick="viewBookingDetails(<?php echo $booking['id']; ?>)" class="action-btn" title="Details"><i class="fas fa-eye"></i></button>
                                                <?php if ($booking['payment_status'] == 'pending'): ?>
                                                    <button onclick="markAsPaid(<?php echo $booking['id']; ?>)" class="action-btn" style="background:#e6f7ec;color:#15803d;" title="Mark Paid"><i class="fas fa-check-double"></i></button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-illustration shadow-sm text-center py-5">
                        <div class="bg-light rounded-circle mx-auto d-flex align-items-center justify-content-center mb-4" style="width: 90px; height: 90px;"><i class="fas fa-receipt fa-3x text-secondary"></i></div>
                        <h5 class="fw-bold">No bookings yet</h5>
                        <p class="text-muted">When customers book your approved events, they'll appear here.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>



    <!-- View Booking Modal -->
    <div class="modal fade" id="viewBookingModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 rounded-4 shadow-lg">
                <div class="bg-dark text-white p-4 rounded-top-4 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0"><i class="fas fa-receipt me-2 text-primary"></i> Booking Details</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-0" id="bookingDetailsContent">
                    <!-- Loaded via JS -->
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Booking Modal -->
    <div class="modal fade" id="editBookingModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 rounded-4 shadow-lg">
                <div class="bg-primary text-white p-4 rounded-top-4">
                    <h5 class="fw-bold mb-0"><i class="fas fa-edit me-2"></i> Update Payment</h5>
                </div>
                <form method="POST">
                    <div class="modal-body p-4">
                        <input type="hidden" name="booking_id" id="edit_booking_id">
                        <input type="hidden" name="edit_booking_modal" value="1">

                        <div class="mb-4">
                            <label class="small text-muted fw-bold text-uppercase mb-2 d-block">Booking For</label>
                            <div class="p-3 bg-light rounded-3">
                                <div class="fw-bold" id="edit_customer_name">Customer Name</div>
                                <div class="small text-muted" id="edit_event_title">Event Title</div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold small">Payment Method</label>
                            <select name="payment_method" id="edit_payment_method" class="form-select border-0 bg-light rounded-3 py-2">
                                <option value="cash">Cash</option>
                                <option value="card">Card</option>
                                <option value="online">Online Transfer</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold small">Transaction ID (Optional)</label>
                            <input type="text" name="transaction_id" id="edit_transaction_id" class="form-control border-0 bg-light rounded-3 py-2" placeholder="Reference number">
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold small">Payment Status</label>
                            <select name="payment_status" id="edit_payment_status" class="form-select border-0 bg-light rounded-3 py-2">
                                <option value="pending">Pending</option>
                                <option value="paid">Paid</option>
                                <option value="refunded">Refunded</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-4 pt-0">
                        <button type="button" class="btn btn-light rounded-pill px-4 fw-bold" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary-glow rounded-pill px-4">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>



    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('mobileToggle')?.addEventListener('click', () => document.getElementById('sidebarWrapper').classList.toggle('show'));

        function loadTicketsForEvent(eventId) {
            const container = document.getElementById('ticketDynamicContainer');
            if (!eventId) {
                container.innerHTML = '<div class="text-muted text-center py-3"><i class="fas fa-info-circle"></i> Select an event to load available ticket tiers</div>';
                return;
            }

            container.innerHTML = '<div class="text-center py-3"><i class="fas fa-spinner fa-spin"></i> Loading tickets...</div>';

            fetch(`get_event_tickets.php?event_id=${eventId}`)
                .then(res => res.json())
                .then(data => {
                    if (data.tickets && data.tickets.length > 0) {
                        let html = '<div class="fw-bold mb-3">🎫 Select ticket quantities:</div><div class="row g-3">';
                        let hasAvailable = false;

                        data.tickets.forEach(ticket => {
                            if (ticket.available > 0) {
                                hasAvailable = true;
                                html += `
                                <div class="col-md-6">
                                    <div class="ticket-card border rounded-3 p-3 bg-white">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <div>
                                                <strong class="fs-6">${escapeHtml(ticket.name)}</strong>
                                                <div class="text-muted small">Rs ${ticket.price} per ticket</div>
                                            </div>
                                            <span class="badge bg-success bg-opacity-10 text-success">${ticket.available} available</span>
                                        </div>
                                        <div class="mt-2">
                                            <label class="small fw-bold">Quantity:</label>
                                            <input type="number" name="tickets[${ticket.id}]" min="0" max="${ticket.available}" value="0" 
                                                   class="form-control mt-1" style="width: 100px;" 
                                                   onchange="updateTotalPreview()">
                                        </div>
                                    </div>
                                </div>
                            `;
                            } else {
                                html += `
                                <div class="col-md-6">
                                    <div class="border rounded-3 p-3 bg-light opacity-50">
                                        <div class="d-flex justify-content-between">
                                            <div><strong>${escapeHtml(ticket.name)}</strong><br><small>$${ticket.price}</small></div>
                                            <span class="badge bg-danger">Sold Out</span>
                                        </div>
                                    </div>
                                </div>
                            `;
                            }
                        });

                        if (!hasAvailable) {
                            html = '<div class="alert alert-warning mb-0">⚠️ All ticket types for this event are sold out!</div>';
                        } else {
                            html += '</div><div class="mt-3 pt-2 border-top"><div class="d-flex justify-content-end"><strong>Total: $<span id="previewTotal">0.00</span></strong></div></div>';
                        }

                        container.innerHTML = html;
                    } else {
                        container.innerHTML = '<div class="alert alert-warning mb-0">⚠️ No active ticket tiers found for this event. Please add tickets first.</div>';
                    }
                })
                .catch(err => {
                    console.error(err);
                    container.innerHTML = '<div class="alert alert-danger mb-0">❌ Error loading tickets. Please refresh and try again.</div>';
                });
        }

        function updateTotalPreview() {
            let total = 0;
            const container = document.getElementById('ticketDynamicContainer');
            const inputs = container.querySelectorAll('input[type="number"]');
            inputs.forEach(input => {
                const quantity = parseInt(input.value) || 0;
                const card = input.closest('.ticket-card');
                if (card) {
                    const priceText = card.querySelector('.text-muted.small')?.innerText || '';
                    const priceMatch = priceText.match(/\$([\d.]+)/);
                    if (priceMatch && quantity > 0) {
                        total += parseFloat(priceMatch[1]) * quantity;
                    }
                }
            });
            const previewSpan = document.getElementById('previewTotal');
            if (previewSpan) previewSpan.innerText = total.toFixed(2);
        }

        function markAsPaid(id) {
            Swal.fire({
                title: 'Confirm Payment',
                text: 'Mark booking as paid?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#10b981'
            }).then(res => {
                if (res.isConfirmed) window.location.href = `bookings.php?mark_paid_id=${id}`;
            });
        }

        function cancelBooking(id) {
            Swal.fire({
                title: 'Cancel Booking?',
                text: 'This action cannot be undone',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#f43f5e'
            }).then(res => {
                if (res.isConfirmed) window.location.href = `bookings.php?cancel_id=${id}`;
            });
        }

        function viewBookingDetails(id) {
            fetch(`get_booking_details.php?id=${id}`).then(r => r.json()).then(d => {
                if (d.success) {
                    let ticketsHtml = '';
                    if (d.tickets && d.tickets.length) {
                        ticketsHtml = '<div class="mt-3"><strong>Tickets Breakdown:</strong><div class="mt-2">';
                        d.tickets.forEach(t => {
                            ticketsHtml += `
                                <div class="py-3 border-bottom">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="fw-bold text-gray-800">${escapeHtml(t.name)} x ${t.quantity}</span>
                                        <span class="text-muted small">Rs ${parseFloat(t.price).toLocaleString()} / ticket</span>
                                    </div>
                                    <div class="text-indigo-600 fw-black fs-5">
                                        Rs ${(t.price * t.quantity).toLocaleString()}
                                    </div>
                                </div>`;
                        });
                        ticketsHtml += '</div></div>';
                    }
                    document.getElementById('bookingDetailsContent').innerHTML = `
                        <div class="p-4">
                            <div class="row g-4">
                                <div class="col-md-6">
                                    <h6 class="text-uppercase text-muted fw-bold small mb-2">Customer Info</h6>
                                    <div class="fw-bold fs-5">${escapeHtml(d.booking.user_name)}</div>
                                    <div class="text-muted">${escapeHtml(d.booking.user_email)}</div>
                                </div>
                                <div class="col-md-6 text-md-end">
                                    <h6 class="text-uppercase text-muted fw-bold small mb-2">Booking Status</h6>
                                    <span class="badge-status ${d.booking.payment_status === 'paid' ? 'badge-paid' : 'badge-pending'} px-3 py-2">
                                        ${d.booking.payment_status.toUpperCase()}
                                    </span>
                                </div>
                                <div class="col-12">
                                    <hr class="my-0">
                                </div>
                                <div class="col-md-7">
                                    <h6 class="text-uppercase text-muted fw-bold small mb-2">Event Details</h6>
                                    <div class="fw-bold">${escapeHtml(d.booking.event_title)}</div>
                                    <div class="text-muted"><i class="far fa-calendar-alt me-1"></i> ${new Date(d.booking.event_date).toLocaleString()}</div>
                                </div>
                                <div class="col-md-5 text-md-end">
                                    <h6 class="text-uppercase text-muted fw-bold small mb-2">Payment Details</h6>
                                    <div class="small">Method: <strong>${d.booking.payment_method || 'Not specified'}</strong></div>
                                    ${d.booking.transaction_id ? `<div class="small">Ref: <strong>${d.booking.transaction_id}</strong></div>` : ''}
                                </div>
                                <div class="col-12">
                                    <div class="bg-light rounded-4 p-4 mt-2">
                                        <h6 class="text-uppercase text-muted fw-bold small mb-4">Tickets Breakdown</h6>
                                        ${ticketsHtml}
                                        <div class="d-flex justify-content-between mt-4 pt-3 border-top">
                                            <span class="h5 fw-bold mb-0">Total Amount</span>
                                            <span class="h5 fw-black text-primary mb-0">Rs ${parseFloat(d.booking.total_amount).toLocaleString()}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer bg-light border-0 p-4 rounded-bottom-4">
                            <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Close</button>
                            ${d.booking.payment_status === 'pending' ? 
                                `<button onclick="markAsPaid(${d.booking.id})" class="btn btn-success rounded-pill px-4 fw-bold">
                                    <i class="fas fa-check-double me-2"></i> Mark as Paid
                                </button>` : ''
                            }
                        </div>
                    `;
                    new bootstrap.Modal(document.getElementById('viewBookingModal')).show();
                }
            });
        }

        function openEditBookingModal(id) {
            fetch(`get_booking_details.php?id=${id}`).then(r => r.json()).then(d => {
                if (d.success) {
                    document.getElementById('edit_booking_id').value = d.booking.id;
                    document.getElementById('edit_payment_method').value = d.booking.payment_method || 'cash';
                    document.getElementById('edit_transaction_id').value = d.booking.transaction_id || '';
                    document.getElementById('edit_payment_status').value = d.booking.payment_status || 'pending';
                    document.getElementById('edit_status').value = d.booking.status || 'pending';
                    
                    document.getElementById('edit_customer_name').innerText = d.booking.user_name;
                    document.getElementById('edit_event_title').innerText = d.booking.event_title;
                    
                    new bootstrap.Modal(document.getElementById('editBookingModal')).show();
                }
            });
        }

        function escapeHtml(str) {
            if (!str) return '';
            return str.replace(/[&<>]/g, function(m) {
                if (m === '&') return '&amp;';
                if (m === '<') return '&lt;';
                if (m === '>') return '&gt;';
                return m;
            });
        }
    </script>
</body>

</html>