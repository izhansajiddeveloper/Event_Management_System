<?php
require_once '../config/db.php';
require_once '../auth/auth_check.php';

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Handle Booking Cancellation
if (isset($_GET['cancel_id'])) {
    $booking_id = $_GET['cancel_id'];

    // Verify booking belongs to user and is NOT already cancelled or paid
    $stmt = $pdo->prepare("SELECT status, payment_status, event_id FROM bookings WHERE id = ? AND user_id = ?");
    $stmt->execute([$booking_id, $user_id]);
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($booking && $booking['status'] !== 'cancelled') {
        // Can only cancel if pending or organizer allows? 
        // For now, let's allow cancelling any non-cancelled booking (refund logic could be added later)
        try {
            $pdo->beginTransaction();

            // Update booking status
            $upd = $pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ?");
            $upd->execute([$booking_id]);

            // Restore ticket quantities
            $stmt = $pdo->prepare("SELECT ticket_id, quantity FROM booking_details WHERE booking_id = ?");
            $stmt->execute([$booking_id]);
            $details = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($details as $detail) {
                $restore = $pdo->prepare("UPDATE tickets SET quantity = quantity + ? WHERE id = ?");
                $restore->execute([$detail['quantity'], $detail['ticket_id']]);
            }

            $pdo->commit();
            $success = "Booking #BK-{$booking_id} has been cancelled successfully.";
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Failed to cancel booking. Please try again.";
        }
    } else {
        $error = "Unauthorized action or booking already cancelled.";
    }
}

// Get all bookings for user with event details
$stmt = $pdo->prepare("SELECT b.*, e.title as event_title, e.event_date, e.location, e.id as event_id
                       FROM bookings b 
                       JOIN events e ON b.event_id = e.id 
                       WHERE b.user_id = ? 
                       ORDER BY b.created_at DESC");
$stmt->execute([$user_id]);
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate statistics
$totalBookings = count($bookings);
$upcomingEvents = 0;
$completedEvents = 0;
$cancelledEvents = 0;

foreach ($bookings as $booking) {
    $eventDate = strtotime($booking['event_date']);
    $today = strtotime(date('Y-m-d'));

    if ($booking['status'] == 'cancelled') {
        $cancelledEvents++;
    } elseif ($eventDate >= $today && $booking['status'] !== 'cancelled') {
        $upcomingEvents++;
    } elseif ($eventDate < $today && $booking['status'] !== 'cancelled') {
        $completedEvents++;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings - EventHub</title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700;14..32,800&display=swap" rel="stylesheet">
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- PDF & QR Libraries -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.0/dist/JsBarcode.all.min.js"></script>

    <style>
        :root {
            --primary: #6366f1;
            --primary-dark: #4f46e5;
            --secondary: #a855f7;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --dark: #0f172a;
            --light: #f8fafc;
            --gray: #64748b;
            --card-shadow: 0 20px 35px -12px rgba(0, 0, 0, 0.05);
            --hover-shadow: 0 25px 40px -15px rgba(99, 102, 241, 0.15);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #f7f9fc;
            overflow: hidden;
        }

        .dashboard-wrapper {
            display: flex;
            height: 100vh;
            width: 100%;
        }

        .sidebar-wrapper {
            width: 280px;
            flex-shrink: 0;
            transition: all 0.3s ease;
        }

        .main-content {
            flex: 1;
            overflow-y: auto;
            background: linear-gradient(145deg, #f8fafc 0%, #f1f5f9 100%);
        }

        .main-content::-webkit-scrollbar {
            width: 6px;
        }

        .main-content::-webkit-scrollbar-track {
            background: #e2e8f0;
            border-radius: 10px;
        }

        .main-content::-webkit-scrollbar-thumb {
            background: #94a3b8;
            border-radius: 10px;
        }

        /* Top Navigation */
        .top-nav {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(203, 213, 225, 0.5);
            position: sticky;
            top: 0;
            z-index: 40;
            padding: 1rem 2rem;
        }

        /* Stat Cards */
        .stat-card {
            background: white;
            border-radius: 24px;
            padding: 1.5rem;
            border: 1px solid #eef2ff;
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--hover-shadow);
            border-color: var(--primary);
        }

        .stat-icon {
            width: 52px;
            height: 52px;
            border-radius: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
        }

        .stat-value {
            font-size: 1.8rem;
            font-weight: 800;
            color: var(--dark);
            letter-spacing: -0.02em;
        }

        .stat-label {
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--gray);
        }

        /* Booking Card */
        .booking-card {
            background: white;
            border-radius: 24px;
            border: 1px solid #eef2ff;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            overflow: hidden;
            margin-bottom: 1.5rem;
        }

        .booking-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--hover-shadow);
            border-color: var(--primary);
        }

        /* Status Badges */
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            border-radius: 30px;
            font-size: 0.7rem;
            font-weight: 700;
            letter-spacing: 0.02em;
        }

        .status-confirmed,
        .status-paid {
            background: #ecfdf5;
            color: #10b981;
            border: 1px solid #d1fae5;
        }

        .status-pending {
            background: #fffbeb;
            color: #f59e0b;
            border: 1px solid #fef3c7;
        }

        .status-cancelled {
            background: #fef2f2;
            color: #ef4444;
            border: 1px solid #fee2e2;
        }

        /* Action Buttons */
        .btn-action {
            padding: 8px 18px;
            border-radius: 30px;
            font-size: 0.75rem;
            font-weight: 600;
            transition: all 0.2s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-view {
            background: #f1f5f9;
            color: var(--dark);
            border: 1px solid #e2e8f0;
        }

        .btn-view:hover {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }

        .btn-cancel {
            background: #fef2f2;
            color: var(--danger);
            border: 1px solid #fee2e2;
        }

        .btn-cancel:hover {
            background: var(--danger);
            color: white;
            border-color: var(--danger);
        }

        .btn-print {
            background: #f1f5f9;
            color: var(--gray);
            border: 1px solid #e2e8f0;
        }

        .btn-print:hover {
            background: var(--dark);
            color: white;
            border-color: var(--dark);
        }

        /* Filter Bar */
        .filter-bar {
            background: white;
            border-radius: 20px;
            padding: 1rem 1.5rem;
            margin-bottom: 1.5rem;
            border: 1px solid #eef2ff;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            background: white;
            border-radius: 24px;
            border: 1px solid #eef2ff;
        }

        /* Event Info Footer */
        .card-footer-info {
            background: #f8fafc;
            padding: 0.75rem 1.5rem;
            border-top: 1px solid #eef2ff;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.5rem;
        }

        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .animate-fadeInUp {
            animation: fadeInUp 0.4s ease forwards;
        }

        /* Responsive */
        @media (max-width: 992px) {
            .sidebar-wrapper {
                position: fixed;
                left: -300px;
                z-index: 1050;
                height: 100vh;
                background: white;
                box-shadow: 2px 0 20px rgba(0, 0, 0, 0.1);
            }

            .sidebar-wrapper.show {
                left: 0;
            }

            .top-nav {
                padding: 0.875rem 1.25rem;
            }

            .stat-value {
                font-size: 1.4rem;
            }
        }

        @media (max-width: 768px) {
            .stat-card {
                padding: 1rem;
            }

            .stat-icon {
                width: 40px;
                height: 40px;
                font-size: 1rem;
            }

            .stat-value {
                font-size: 1.2rem;
            }

            .booking-card .row>div {
                margin-bottom: 1rem;
            }

            .card-footer-info {
                flex-direction: column;
                text-align: center;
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
            <nav class="top-nav d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-3">
                    <button id="mobileToggle" class="btn p-0 d-lg-none text-dark">
                        <i class="fas fa-bars fs-5"></i>
                    </button>
                    <div>
                        <h5 class="fw-bold text-dark mb-0">My Bookings</h5>
                        <p class="small text-secondary mb-0">Manage your event tickets</p>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <div class="bg-white rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 42px; height: 42px;">
                        <span class="fw-bold text-primary"><?php echo substr($_SESSION['user_name'], 0, 1); ?></span>
                    </div>
                </div>
            </nav>

            <div class="p-4 p-lg-5">
                <!-- Alert Messages -->
                <?php if ($success): ?>
                    <div class="alert alert-success border-0 rounded-3 mb-4 animate-fadeInUp" style="background: #ecfdf5; color: #10b981;">
                        <i class="fas fa-check-circle me-2"></i> <?php echo $success; ?>
                    </div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert alert-danger border-0 rounded-3 mb-4 animate-fadeInUp" style="background: #fef2f2; color: #ef4444;">
                        <i class="fas fa-exclamation-circle me-2"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <!-- Statistics Cards -->
                <div class="row g-4 mb-5">
                    <div class="col-sm-6 col-lg-3">
                        <div class="stat-card animate-fadeInUp" style="animation-delay: 0s;">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                                    <i class="fas fa-ticket-alt"></i>
                                </div>
                            </div>
                            <div>
                                <div class="stat-value"><?php echo $totalBookings; ?></div>
                                <div class="stat-label">Total Bookings</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <div class="stat-card animate-fadeInUp" style="animation-delay: 0.05s;">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div class="stat-icon bg-success bg-opacity-10 text-success">
                                    <i class="fas fa-calendar-check"></i>
                                </div>
                            </div>
                            <div>
                                <div class="stat-value"><?php echo $upcomingEvents; ?></div>
                                <div class="stat-label">Upcoming</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <div class="stat-card animate-fadeInUp" style="animation-delay: 0.1s;">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div class="stat-icon bg-gray bg-opacity-10 text-secondary">
                                    <i class="fas fa-check-circle"></i>
                                </div>
                            </div>
                            <div>
                                <div class="stat-value"><?php echo $completedEvents; ?></div>
                                <div class="stat-label">Completed</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <div class="stat-card animate-fadeInUp" style="animation-delay: 0.15s;">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div class="stat-icon bg-danger bg-opacity-10 text-danger">
                                    <i class="fas fa-ban"></i>
                                </div>
                            </div>
                            <div>
                                <div class="stat-value"><?php echo $cancelledEvents; ?></div>
                                <div class="stat-label">Cancelled</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filter Bar -->
                <div class="filter-bar animate-fadeInUp" style="animation-delay: 0.2s;">
                    <div class="row g-3 align-items-center">
                        <div class="col-md-5">
                            <div class="position-relative">
                                <i class="fas fa-search position-absolute top-50 start-0 translate-middle-y ms-3 text-muted" style="font-size: 0.8rem;"></i>
                                <input type="text" id="searchInput" class="form-control ps-5 rounded-pill" placeholder="Search by event name...">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <select id="statusFilter" class="form-select rounded-pill">
                                <option value="all">All Status</option>
                                <option value="confirmed">Confirmed</option>
                                <option value="pending">Pending</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>
                        <div class="col-md-4 text-md-end">
                            <div class="d-flex gap-2 justify-content-md-end">
                                <button class="btn btn-outline-secondary btn-sm rounded-pill px-3" onclick="window.print()">
                                    <i class="fas fa-print me-1"></i> Print
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Bookings List -->
                <?php if (count($bookings) > 0): ?>
                    <div id="bookingsContainer">
                        <?php foreach ($bookings as $booking): ?>
                            <div class="booking-card animate-fadeInUp"
                                data-status="<?php echo $booking['status']; ?>"
                                data-event="<?php echo strtolower(htmlspecialchars($booking['event_title'])); ?>">
                                <div class="p-4 p-lg-5">
                                    <div class="row align-items-center">
                                        <div class="col-md-4">
                                            <div class="d-flex align-items-center gap-3">
                                                <div class="bg-light rounded-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                                                    <i class="fas fa-calendar-alt text-primary fs-4"></i>
                                                </div>
                                                <div>
                                                    <h6 class="fw-bold text-dark mb-1"><?php echo htmlspecialchars($booking['event_title']); ?></h6>
                                                    <p class="text-muted small mb-0">#BK-<?php echo str_pad($booking['id'], 6, '0', STR_PAD_LEFT); ?></p>
                                                </div>
                                            </div>
                                            <!-- Absolute Positioned QR Code (Small, Top Right) -->
                                            <div class="bg-white p-1 rounded-2 border shadow-sm position-absolute" style="top: 15px; right: 15px; width: 50px; height: 50px;">
                                                <div class="card-qr-code" data-id="BK-<?php echo $booking['id']; ?>" style="width: 42px; height: 42px;"></div>
                                            </div>
                                        </div>

                                        <div class="col-md-2">
                                            <div class="mb-2 mb-md-0">
                                                <div class="text-muted small text-uppercase fw-bold mb-1">Event Date</div>
                                                <div class="fw-semibold text-dark"><?php echo date('d M Y', strtotime($booking['event_date'])); ?></div>
                                                <div class="small text-muted"><?php echo date('h:i A', strtotime($booking['event_date'])); ?></div>
                                            </div>
                                        </div>

                                        <div class="col-md-2">
                                            <div class="mb-2 mb-md-0">
                                                <div class="text-muted small text-uppercase fw-bold mb-1">Amount</div>
                                                <div class="fw-bold text-primary fs-5">Rs <?php echo number_format($booking['total_amount'], 0); ?></div>
                                            </div>
                                        </div>

                                        <div class="col-md-2">
                                            <div class="mb-2 mb-md-0">
                                                <div class="text-muted small text-uppercase fw-bold mb-1">Status</div>
                                                <span class="status-badge status-<?php echo $booking['status']; ?>">
                                                    <i class="fas <?php echo $booking['status'] == 'confirmed' ? 'fa-check-circle' : ($booking['status'] == 'pending' ? 'fa-clock' : 'fa-times-circle'); ?>"></i>
                                                    <?php echo ucfirst($booking['status']); ?>
                                                </span>
                                            </div>
                                        </div>

                                        <div class="col-md-2">
                                            <div class="d-flex gap-2 justify-content-md-end">
                                                <button onclick="viewBooking(<?php echo $booking['id']; ?>)" class="btn-action btn-view">
                                                    <i class="fas fa-eye"></i> <span class="d-none d-md-inline">View</span>
                                                </button>
                                                <?php if ($booking['status'] !== 'cancelled'): ?>
                                                    <button onclick="confirmCancel(<?php echo $booking['id']; ?>)" class="btn-action btn-cancel">
                                                        <i class="fas fa-times"></i> <span class="d-none d-md-inline">Cancel</span>
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-footer-info">
                                    <div class="d-flex align-items-center gap-2">
                                        <i class="fas fa-map-marker-alt text-primary small"></i>
                                        <span class="small text-muted"><?php echo htmlspecialchars($booking['location']); ?></span>
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <?php if ($booking['status'] == 'confirmed'): ?>
                                            <button onclick="handleTicketAction(<?php echo $booking['id']; ?>, 'download')" class="btn-print btn-action" title="Download PDF">
                                                <i class="fas fa-download"></i> Download
                                            </button>
                                            <button onclick="handleTicketAction(<?php echo $booking['id']; ?>, 'print')" class="btn-view btn-action" title="Print Tickets">
                                                <i class="fas fa-print"></i> Print
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state animate-fadeInUp">
                        <div class="mb-4">
                            <i class="fas fa-ticket-alt text-muted" style="font-size: 4rem; opacity: 0.3;"></i>
                        </div>
                        <h5 class="fw-bold text-dark mb-2">No Bookings Yet</h5>
                        <p class="text-muted mb-4">You haven't booked any events. Start exploring amazing events!</p>
                        <a href="events.php" class="btn btn-primary rounded-pill px-4 py-2">
                            <i class="fas fa-search me-2"></i> Browse Events
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Booking Details Modal -->
    <div class="modal fade" id="bookingModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 rounded-4 shadow-lg" id="modalContent">
                <div class="text-center p-5">
                    <div class="spinner-border text-primary" role="status"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Sidebar toggle
        const mobileToggle = document.getElementById('mobileToggle');
        const sidebar = document.getElementById('sidebarWrapper');

        if (mobileToggle) {
            mobileToggle.addEventListener('click', () => {
                sidebar.classList.toggle('show');
            });
        }

        // Close sidebar when clicking outside
        document.addEventListener('click', (e) => {
            if (window.innerWidth <= 992 && sidebar && sidebar.classList.contains('show')) {
                if (!sidebar.contains(e.target) && e.target !== mobileToggle && !mobileToggle?.contains(e.target)) {
                    sidebar.classList.remove('show');
                }
            }
        });

        window.addEventListener('resize', () => {
            if (window.innerWidth > 992 && sidebar) {
                sidebar.classList.remove('show');
            }
        });

        // Filter functionality
        const searchInput = document.getElementById('searchInput');
        const statusFilter = document.getElementById('statusFilter');
        const bookingCards = document.querySelectorAll('.booking-card');

        function filterBookings() {
            const searchTerm = searchInput?.value.toLowerCase() || '';
            const statusValue = statusFilter?.value || 'all';

            bookingCards.forEach(card => {
                const eventName = card.getAttribute('data-event') || '';
                const cardStatus = card.getAttribute('data-status') || '';

                const matchesSearch = eventName.includes(searchTerm);
                const matchesStatus = statusValue === 'all' || cardStatus === statusValue;

                card.style.display = matchesSearch && matchesStatus ? '' : 'none';
            });
        }

        if (searchInput) searchInput.addEventListener('keyup', filterBookings);
        if (statusFilter) statusFilter.addEventListener('change', filterBookings);

        // Cancel booking confirmation
        function confirmCancel(bookingId) {
            Swal.fire({
                title: 'Cancel Booking?',
                text: "Are you sure you want to cancel this booking? This action cannot be undone.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, cancel it',
                cancelButtonText: 'No, keep it'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = `my_bookings.php?cancel_id=${bookingId}`;
                }
            });
        }

        // View booking details
        function viewBooking(bookingId) {
            const modal = new bootstrap.Modal(document.getElementById('bookingModal'));
            const modalContent = document.getElementById('modalContent');

            modal.show();
            modalContent.innerHTML = `
                <div class="text-center p-5">
                    <div class="spinner-border text-primary" role="status"></div>
                    <p class="mt-3 text-muted">Loading booking details...</p>
                </div>
            `;

            // Fetch booking details
            fetch(`../organizer/get_booking_details.php?id=${bookingId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        let ticketsHtml = '';
                        data.tickets.forEach(ticket => {
                            ticketsHtml += `
                                <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                                    <div>
                                        <span class="fw-semibold">${ticket.name}</span>
                                        <div class="small text-muted">Quantity: ${ticket.quantity}</div>
                                    </div>
                                    <div class="fw-bold">Rs ${(ticket.price * ticket.quantity).toLocaleString()}</div>
                                </div>
                            `;
                        });

                        modalContent.innerHTML = `
                            <div class="modal-header border-0 pb-0">
                                <h5 class="modal-title fw-bold">Booking Details</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body pt-0">
                                <div class="bg-light rounded-3 p-3 mb-4">
                                    <div class="row">
                                        <div class="col-6">
                                            <div class="small text-muted text-uppercase fw-bold">Booking ID</div>
                                            <div class="fw-bold">#BK-${String(data.booking.id).padStart(6, '0')}</div>
                                        </div>
                                        <div class="col-6">
                                            <div class="small text-muted text-uppercase fw-bold">Booked On</div>
                                            <div>${new Date(data.booking.created_at).toLocaleDateString()}</div>
                                        </div>
                                    </div>
                                </div>
                                
                                <h6 class="fw-bold mb-3">Event Information</h6>
                                <div class="mb-4">
                                    <div class="fw-semibold text-dark">${data.booking.event_title}</div>
                                    <div class="small text-muted">
                                        <i class="fas fa-calendar me-1"></i> ${new Date(data.booking.event_date).toLocaleString()}<br>
                                        <i class="fas fa-map-marker-alt me-1"></i> ${data.booking.location}
                                    </div>
                                </div>
                                
                                <h6 class="fw-bold mb-3">Ticket Details</h6>
                                <div class="bg-light rounded-3 p-3 mb-4">
                                    ${ticketsHtml}
                                    <div class="d-flex justify-content-between align-items-center pt-2 mt-2 border-top">
                                        <span class="fw-bold">Total Amount</span>
                                        <span class="fw-bold text-primary fs-5">Rs ${parseFloat(data.booking.total_amount).toLocaleString()}</span>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-6">
                                        <div class="small text-muted text-uppercase fw-bold">Booking Status</div>
                                        <span class="status-badge status-${data.booking.status} mt-1">${data.booking.status.toUpperCase()}</span>
                                    </div>
                                    <div class="col-6">
                                        <div class="small text-muted text-uppercase fw-bold">Payment Status</div>
                                        <span class="status-badge status-${data.booking.payment_status} mt-1">${data.booking.payment_status.toUpperCase()}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer border-0">
                                <button class="btn btn-primary rounded-pill px-4" onclick="printBooking(${bookingId})">
                                    <i class="fas fa-print me-2"></i> Print Ticket
                                </button>
                                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Close</button>
                            </div>
                        `;
                    } else {
                        modalContent.innerHTML = `
                            <div class="modal-header border-0 pb-0">
                                <h5 class="modal-title fw-bold">Error</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body text-center py-5">
                                <i class="fas fa-exclamation-triangle text-warning fs-1 mb-3"></i>
                                <p>Failed to load booking details. Please try again.</p>
                            </div>
                        `;
                    }
                })
                .catch(() => {
                    modalContent.innerHTML = `
                        <div class="modal-header border-0 pb-0">
                            <h5 class="modal-title fw-bold">Error</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body text-center py-5">
                            <i class="fas fa-exclamation-triangle text-warning fs-1 mb-3"></i>
                            <p>Failed to load booking details. Please try again.</p>
                        </div>
                    `;
                });
        }

        // Enhanced Ticket Handler
        function handleTicketAction(bookingId, actionType) {
            Swal.fire({
                title: 'Preparing Tickets...',
                text: 'Preparing individual passes for each guest.',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            fetch(`../organizer/get_booking_details.php?id=${bookingId}`)
                .then(r => r.json())
                .then(d => {
                    if (!d.success) throw new Error('Data fetch failed');

                    // Create container for ticket strips
                    const container = document.createElement('div');
                    container.style.width = '800px';
                    container.style.background = '#fff';
                    container.style.position = 'absolute';
                    container.style.left = '-9999px';
                    container.style.padding = '20px';
                    document.body.appendChild(container);

                    let ticketPromises = [];

                    // Loop through each ticket type in the booking
                    d.tickets.forEach(ticketType => {
                        // Generate individual pass for each seat within this type
                        for (let i = 1; i <= ticketType.quantity; i++) {
                            const ticketId = `TKT-${d.booking.id}-${ticketType.id}-${i}`;
                            const ticketBox = document.createElement('div');
                            ticketBox.className = 'ticket-strip';
                            ticketBox.style.display = 'flex';
                            ticketBox.style.height = '240px';
                            ticketBox.style.width = '700px';
                            ticketBox.style.marginBottom = '40px';
                            ticketBox.style.borderRadius = '15px';
                            ticketBox.style.overflow = 'hidden';
                            ticketBox.style.boxShadow = '0 10px 30px rgba(0,0,0,0.1)';
                            ticketBox.style.fontFamily = "'Inter', sans-serif text-transform: uppercase";

                            ticketBox.innerHTML = `
                                <!-- Main Body (Orange/Red) -->
                                <div style="flex: 1; background: linear-gradient(135deg, #FF8C00 0%, #FF4500 100%); padding: 30px; position: relative; color: white;">
                                    <div style="font-size: 32px; font-weight: 900; letter-spacing: -1px; margin-bottom: 5px;">Event TICKET</div>
                                    <div style="font-size: 14px; font-weight: 700; opacity: 0.9; margin-bottom: 25px;">Num: ${ticketId}</div>
                                    
                                    <div style="border: 2px solid rgba(255,255,255,0.3); border-radius: 8px; padding: 15px; background: rgba(0,0,0,0.05);">
                                        <div style="font-size: 20px; font-weight: 800; margin-bottom: 5px;">${d.booking.event_title}</div>
                                        <div style="display: flex; gap: 20px; font-size: 11px; font-weight: 700; border-top: 1px solid rgba(255,255,255,0.2); padding-top: 10px; margin-top: 5px;">
                                            <div><i class="far fa-calendar-alt"></i> ${new Date(d.booking.event_date).toLocaleDateString()}</div>
                                            <div><i class="far fa-clock"></i> ${new Date(d.booking.event_date).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})}</div>
                                            <div><i class="fas fa-map-marker-alt"></i> ${d.booking.location}</div>
                                        </div>
                                    </div>
                                    <div style="position: absolute; bottom: 30px; left: 30px; font-size: 11px; font-weight: 800; background: #fff; color: #FF4500; padding: 5px 12px; border-radius: 20px;">
                                        ${ticketType.name} PASS
                                    </div>
                                </div>
                                <!-- Ticket Stub (White) -->
                                <div style="width: 200px; background: #fff; padding: 20px; border-left: 2px dashed #FF4500; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; color: #333;">
                                    <div style="transform: rotate(90deg); position: absolute; right: -45px; top: 110px; width: 220px; font-size: 14px; font-weight: 900; color: #1e293b; opacity: 0.1;">Event TICKET</div>
                                    <div id="qr-${ticketId}" style="margin-bottom: 15px; border: 1px solid #f0f0f0; padding: 5px; border-radius: 8px;"></div>
                                    <div style="font-size: 10px; font-weight: 800; color: #94a3b8; text-transform: uppercase;">Ticket Num</div>
                                    <div style="font-size: 14px; font-weight: 900; color: #1e293b; margin-bottom: 10px;">${i.toString().padStart(4, '0')}</div>
                                    <svg id="barcode-${ticketId}"></svg>
                                </div>
                            `;

                            container.appendChild(ticketBox);

                            // Generate QR
                            new QRCode(document.getElementById(`qr-${ticketId}`), {
                                text: ticketId,
                                width: 70,
                                height: 70,
                                colorDark: "#1e293b",
                                colorLight: "#ffffff",
                                correctLevel: QRCode.CorrectLevel.H
                            });

                            // Generate Barcode
                            JsBarcode(`#barcode-${ticketId}`, ticketId, {
                                format: "CODE128",
                                width: 1.2,
                                height: 30,
                                displayValue: false,
                                margin: 0
                            });
                        }
                    });

                    if (actionType === 'download') {
                        html2canvas(container, {
                            scale: 2
                        }).then(canvas => {
                            const {
                                jsPDF
                            } = window.jspdf;
                            const pdf = new jsPDF('p', 'mm', 'a4');
                            const imgData = canvas.toDataURL('image/png');
                            const pdfWidth = pdf.internal.pageSize.getWidth();
                            const pdfHeight = (canvas.height * pdfWidth) / canvas.width;

                            pdf.addImage(imgData, 'PNG', 0, 0, pdfWidth, pdfHeight);
                            pdf.save(`Booking_Passes_#BK-${d.booking.id}.pdf`);

                            document.body.removeChild(container);
                            Swal.close();
                        });
                    } else {
                        // Print Mode
                        html2canvas(container, {
                            scale: 2
                        }).then(canvas => {
                            const printWindow = window.open('', '_blank');
                            printWindow.document.write(`
                                <html>
                                <head><title>Print Pass #BK-${d.booking.id}</title></head>
                                <body style="margin: 0; display: flex; justify-content: center; align-items: center; background: #f0f0f0;">
                                    <img src="${canvas.toDataURL('image/png')}" style="max-width: 100%; height: auto; box-shadow: 0 0 20px rgba(0,0,0,0.1); margin: 40px;">
                                    <script>window.onload = function() { window.print(); window.close(); };<\/script>
                                </body>
                                </html>
                            `);
                            printWindow.document.close();
                            document.body.removeChild(container);
                            Swal.close();
                        });
                    }
                })
                .catch(err => {
                    console.error(err);
                    Swal.fire('Error', 'Failed to generate tickets.', 'error');
                });
        }
    </script>
</body>

</html>