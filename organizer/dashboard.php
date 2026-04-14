<?php
require_once '../config/db.php';
require_once '../auth/auth_check.php';

// Check if user is organizer
checkRole(['organizer']);

$organizer_id = $_SESSION['user_id'];

// Get statistics
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM events WHERE user_id = ?");
$stmt->execute([$organizer_id]);
$totalEvents = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM bookings b 
                       JOIN events e ON b.event_id = e.id 
                       WHERE e.user_id = ?");
$stmt->execute([$organizer_id]);
$totalBookings = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $pdo->prepare("SELECT SUM(b.total_amount) as total FROM bookings b 
                       JOIN events e ON b.event_id = e.id 
                       WHERE e.user_id = ? AND b.payment_status = 'paid'");
$stmt->execute([$organizer_id]);
$totalRevenue = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM events WHERE user_id = ? AND status = 'pending'");
$stmt->execute([$organizer_id]);
$pendingEvents = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM events WHERE user_id = ? AND event_date > NOW() AND status = 'approved'");
$stmt->execute([$organizer_id]);
$upcomingEvents = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $pdo->prepare("SELECT b.*, u.name as user_name, u.email as user_email, e.title as event_title, e.event_date
                       FROM bookings b 
                       JOIN users u ON b.user_id = u.id 
                       JOIN events e ON b.event_id = e.id 
                       WHERE e.user_id = ? 
                       ORDER BY b.created_at DESC LIMIT 5");
$stmt->execute([$organizer_id]);
$recentBookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("SELECT * FROM events WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
$stmt->execute([$organizer_id]);
$recentEvents = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle Mark as Paid from Dashboard
if (isset($_GET['mark_paid_id'])) {
    $booking_id = $_GET['mark_paid_id'];
    $check_stmt = $pdo->prepare("SELECT b.id FROM bookings b JOIN events e ON b.event_id = e.id WHERE b.id = ? AND e.user_id = ?");
    $check_stmt->execute([$booking_id, $organizer_id]);
    if ($check_stmt->rowCount() > 0) {
        $stmt = $pdo->prepare("UPDATE bookings SET payment_status = 'paid', status = 'confirmed' WHERE id = ?");
        if ($stmt->execute([$booking_id])) {
            header("Location: dashboard.php?success=Payment marked as paid");
            exit;
        }
    }
}

// Monthly revenue chart data - Last 12 months
$stmt = $pdo->prepare("SELECT 
                        DATE_FORMAT(b.created_at, '%b') as month,
                        MONTH(b.created_at) as month_num,
                        SUM(b.total_amount) as revenue,
                        COUNT(b.id) as bookings_count
                       FROM bookings b 
                       JOIN events e ON b.event_id = e.id 
                       WHERE e.user_id = ? AND b.payment_status = 'paid' 
                       AND b.created_at >= DATE_SUB(NOW(), INTERVAL 11 MONTH)
                       GROUP BY MONTH(b.created_at), DATE_FORMAT(b.created_at, '%b')
                       ORDER BY month_num ASC");
$stmt->execute([$organizer_id]);
$monthlyData = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fill in missing months with zero values
$allMonths = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
$currentMonth = (int)date('n');
$last12Months = [];
$revenueData = [];
$bookingsCount = [];

for ($i = 11; $i >= 0; $i--) {
    $monthIndex = ($currentMonth - $i - 1 + 12) % 12;
    $last12Months[] = $allMonths[$monthIndex];
    $revenueData[$monthIndex] = 0;
    $bookingsCount[$monthIndex] = 0;
}

foreach ($monthlyData as $data) {
    $monthName = $data['month'];
    $monthIndex = array_search($monthName, $allMonths);
    if ($monthIndex !== false) {
        $revenueData[$monthIndex] = (float)$data['revenue'];
        $bookingsCount[$monthIndex] = (int)$data['bookings_count'];
    }
}

// Reorder to show last 12 months in order
$orderedMonths = [];
$orderedRevenue = [];
$orderedBookings = [];
for ($i = 11; $i >= 0; $i--) {
    $monthIndex = ($currentMonth - $i - 1 + 12) % 12;
    $orderedMonths[] = $allMonths[$monthIndex];
    $orderedRevenue[] = $revenueData[$monthIndex];
    $orderedBookings[] = $bookingsCount[$monthIndex];
}

// Get bookings volume per event for donut chart
$stmt = $pdo->prepare("SELECT e.title, COUNT(b.id) as count 
                       FROM bookings b 
                       JOIN events e ON b.event_id = e.id 
                       WHERE e.user_id = ? 
                       GROUP BY e.id 
                       ORDER BY count DESC 
                       LIMIT 5");
$stmt->execute([$organizer_id]);
$eventBookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

$eventTitles = [];
$eventCounts = [];
foreach ($eventBookings as $eb) {
    $eventTitles[] = strlen($eb['title']) > 20 ? substr($eb['title'], 0, 20) . '...' : $eb['title'];
    $eventCounts[] = (int)$eb['count'];
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Organizer Dashboard - EventHub</title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        :root {
            --primary: #6366f1;
            --primary-dark: #4f46e5;
            --secondary: #a855f7;
            --accent: #f43f5e;
            --success: #10b981;
            --warning: #f59e0b;
            --bg-main: #f8fafc;
            --glass: rgba(255, 255, 255, 0.7);
            --card-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.04), 0 8px 10px -6px rgba(0, 0, 0, 0.04);
            --card-shadow-lg: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }

        * {
            font-family: 'Plus Jakarta Sans', sans-serif;
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: linear-gradient(135deg, #f5f7fb 0%, #eef2f8 100%);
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
            background: radial-gradient(circle at top right, rgba(99, 102, 241, 0.03), transparent);
        }

        /* Modern Glass Navigation */
        .top-nav-glass {
            backdrop-filter: blur(20px);
            background: rgba(255, 255, 255, 0.85);
            border-bottom: 1px solid rgba(203, 213, 225, 0.5);
            position: sticky;
            top: 0;
            z-index: 99;
            padding: 0.9rem 2rem;
        }

        /* Stat Cards */
        .stat-card-premium {
            background: white;
            border-radius: 28px;
            padding: 1.5rem;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: var(--card-shadow);
            border: 1px solid rgba(226, 232, 240, 0.6);
        }

        .stat-card-premium:hover {
            transform: translateY(-5px);
            box-shadow: var(--card-shadow-lg);
        }

        .gradient-icon {
            width: 56px;
            height: 56px;
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            font-size: 1.5rem;
        }

        /* Chart Containers */
        .chart-container-premium {
            background: white;
            border-radius: 28px;
            padding: 1.5rem;
            box-shadow: var(--card-shadow);
            border: 1px solid rgba(226, 232, 240, 0.6);
            transition: all 0.3s ease;
        }

        .chart-container-premium:hover {
            box-shadow: var(--card-shadow-lg);
        }

        /* Table Container */
        .table-container-premium {
            background: white;
            border-radius: 28px;
            overflow: hidden;
            box-shadow: var(--card-shadow);
            border: 1px solid rgba(226, 232, 240, 0.6);
        }

        .status-badge {
            padding: 5px 12px;
            border-radius: 40px;
            font-size: 0.7rem;
            font-weight: 800;
            letter-spacing: 0.03em;
        }

        .status-paid {
            background: #e0f2fe;
            color: #0369a1;
        }

        .status-pending {
            background: #fff3e3;
            color: #b45309;
        }

        .status-cancelled {
            background: #ffe4e2;
            color: #b91c1c;
        }

        .btn-create-premium {
            background: linear-gradient(105deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            border: none;
            padding: 0.8rem 1.8rem;
            border-radius: 40px;
            font-weight: 700;
            transition: all 0.3s ease;
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3);
        }

        .btn-create-premium:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(99, 102, 241, 0.4);
            color: white;
        }

        /* Custom scrollbar */
        .main-content::-webkit-scrollbar {
            width: 6px;
        }

        .main-content::-webkit-scrollbar-track {
            background: var(--gray-200);
            border-radius: 10px;
        }

        .main-content::-webkit-scrollbar-thumb {
            background: var(--primary);
            border-radius: 10px;
        }

        @media (max-width: 768px) {
            .sidebar-wrapper {
                position: fixed;
                left: -280px;
                transition: left 0.3s ease;
                z-index: 1000;
                height: 100vh;
            }

            .sidebar-wrapper.show {
                left: 0;
            }

            .top-nav-glass {
                padding: 0.75rem 1rem;
            }
        }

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

        .animate-fade-up {
            animation: fadeInUp 0.5s ease-out forwards;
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
            <nav class="top-nav-glass d-flex justify-content-between align-items-center flex-wrap">
                <div class="d-flex align-items-center gap-3">
                    <button id="mobileToggle" class="d-md-none btn btn-light p-2 rounded-circle border-0 shadow-sm">
                        <i class="fas fa-bars"></i>
                    </button>
                    <div>
                        <h5 class="fw-bold mb-0" style="letter-spacing: -0.3px;">Dashboard</h5>
                        <p class="text-muted small fw-medium mb-0">Organizer Command Center</p>
                    </div>
                </div>
                <div class="d-flex gap-3 align-items-center mt-2 mt-sm-0">
                    <div class="d-none d-sm-block text-end me-2">
                        <span class="text-sm fw-bold text-gray-800"><?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                        <br>
                        <span class="text-xs text-muted fw-semibold">Verified Organizer</span>
                    </div>
                    <div class="rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 44px; height: 44px; background: linear-gradient(145deg, var(--primary), var(--secondary));">
                        <span class="text-white fw-bold"><?php echo substr($_SESSION['user_name'] ?? 'OR', 0, 2); ?></span>
                    </div>
                </div>
            </nav>

            <!-- Dashboard Body -->
            <div class="p-4 p-xl-5">
                <!-- Header -->
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-5 gap-3">
                    <div>
                        <h2 class="display-6 fw-black text-gray-900 tracking-tight">Dashboard</h2>
                        <p class="text-muted fw-medium">Real-time insights and activity for your managed events.</p>
                    </div>
                    <a href="create_event.php" class="btn-create-premium">
                        <i class="fas fa-plus-circle me-2"></i> Launch New Event
                    </a>
                </div>

                <!-- Stats Grid -->
                <div class="row g-4 mb-5">
                    <div class="col-sm-6 col-xl-3">
                        <div class="stat-card-premium d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted text-uppercase fw-bold small mb-1">Total Events</p>
                                <h2 class="fw-extrabold mb-0"><?php echo number_format($totalEvents); ?></h2>
                                <small class="text-warning fw-semibold"><i class="fas fa-clock me-1"></i><?php echo $pendingEvents; ?> Pending</small>
                            </div>
                            <div class="gradient-icon">
                                <i class="fas fa-calendar-alt"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <div class="stat-card-premium d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted text-uppercase fw-bold small mb-1">Total Bookings</p>
                                <h2 class="fw-extrabold mb-0"><?php echo number_format($totalBookings); ?></h2>
                                <small class="text-success fw-semibold"><i class="fas fa-trending-up me-1"></i>Overall Sales</small>
                            </div>
                            <div class="gradient-icon" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%);">
                                <i class="fas fa-ticket-alt"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <div class="stat-card-premium d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted text-uppercase fw-bold small mb-1">Revenue</p>
                                <h2 class="fw-extrabold mb-0">Rs <?php echo number_format($totalRevenue, 0); ?></h2>
                                <small class="text-amber-600 fw-semibold"><i class="fas fa-check-circle me-1"></i>Paid Orders</small>
                            </div>
                            <div class="gradient-icon" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);">
                                <i class="fas fa-dollar-sign"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <div class="stat-card-premium d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted text-uppercase fw-bold small mb-1">Upcoming</p>
                                <h2 class="fw-extrabold mb-0"><?php echo number_format($upcomingEvents); ?></h2>
                                <small class="text-primary fw-semibold"><i class="fas fa-bolt me-1"></i>Fully Approved</small>
                            </div>
                            <div class="gradient-icon" style="background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);">
                                <i class="fas fa-calendar-check"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Charts Section - Two Columns -->
                <div class="row g-4 mb-5">
                    <!-- Monthly Revenue Chart -->
                    <div class="col-lg-7">
                        <div class="chart-container-premium">
                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <h5 class="fw-bold text-gray-800 mb-0"><i class="fas fa-chart-line me-2" style="color: var(--primary);"></i>Monthly Revenue</h5>
                                <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-2 rounded-pill small fw-bold">Last 12 Months</span>
                            </div>
                            <div style="position: relative; height: 340px;">
                                <canvas id="revenueChart"></canvas>
                            </div>
                        </div>
                    </div>

                    <!-- Bookings Volume Donut Chart -->
                    <div class="col-lg-5">
                        <div class="chart-container-premium">
                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <h5 class="fw-bold text-gray-800 mb-0"><i class="fas fa-chart-pie me-2" style="color: var(--secondary);"></i>Top Events</h5>
                                <span class="badge bg-purple bg-opacity-10 text-purple px-3 py-2 rounded-pill small fw-bold">By Bookings</span>
                            </div>
                            <div style="position: relative; height: 340px;">
                                <canvas id="bookingsChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Bookings Table -->
                <div class="row">
                    <div class="col-12">
                        <div class="table-container-premium">
                            <div class="px-4 py-3 bg-light bg-opacity-50 border-bottom d-flex justify-content-between align-items-center">
                                <h5 class="fw-bold text-gray-800 mb-0"><i class="fas fa-receipt me-2" style="color: var(--primary);"></i>Recent Event Bookings</h5>
                                <a href="bookings.php" class="text-primary fw-bold text-decoration-none small">View All <i class="fas fa-arrow-right ms-1"></i></a>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-hover mb-0 align-middle">
                                    <thead class="bg-light">
                                        <tr>
                                            <th class="border-0 text-muted small fw-bold px-4 py-3">Booking ID</th>
                                            <th class="border-0 text-muted small fw-bold px-4 py-3">Customer</th>
                                            <th class="border-0 text-muted small fw-bold px-4 py-3">Event</th>
                                            <th class="border-0 text-muted small fw-bold px-4 py-3">Amount</th>
                                            <th class="border-0 text-muted small fw-bold px-4 py-3">Status</th>
                                            <th class="border-0 text-muted small fw-bold px-4 py-3">Date</th>
                                            <th class="border-0 text-muted small fw-bold px-4 py-3 text-end">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (count($recentBookings) > 0): ?>
                                            <?php foreach ($recentBookings as $booking): ?>
                                                <tr>
                                                    <td class="px-4 py-3">
                                                        <span class="fw-bold text-primary">#BK-<?php echo $booking['id']; ?></span>
                                                    </td>
                                                    <td class="px-4 py-3">
                                                        <div class="d-flex align-items-center gap-2">
                                                            <div class="rounded-circle bg-light d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                                                                <span class="fw-bold text-muted small"><?php echo substr($booking['user_name'], 0, 1); ?></span>
                                                            </div>
                                                            <div>
                                                                <div class="fw-semibold small"><?php echo htmlspecialchars($booking['user_name']); ?></div>
                                                                <div class="text-muted small"><?php echo htmlspecialchars($booking['user_email']); ?></div>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td class="px-4 py-3">
                                                        <div class="fw-semibold small"><?php echo htmlspecialchars(strlen($booking['event_title']) > 30 ? substr($booking['event_title'], 0, 30) . '...' : $booking['event_title']); ?></div>
                                                        <div class="text-muted small"><?php echo date('M d, Y', strtotime($booking['event_date'])); ?></div>
                                                    </td>
                                                    <td class="px-4 py-3 fw-bold">Rs <?php echo number_format($booking['total_amount'], 2); ?></td>
                                                    <td class="px-4 py-3">
                                                        <span class="status-badge status-<?php echo $booking['payment_status']; ?>">
                                                            <?php echo ucfirst($booking['payment_status']); ?>
                                                        </span>
                                                    </td>
                                                    <td class="px-4 py-3 text-muted small"><?php echo date('d M Y', strtotime($booking['created_at'])); ?></td>
                                                    <td class="px-4 py-3 text-end">
                                                        <button class="btn btn-sm btn-light rounded-circle p-2" onclick="viewBooking(<?php echo $booking['id']; ?>)" title="View Details">
                                                            <i class="fas fa-eye text-muted"></i>
                                                        </button>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="7" class="text-center py-5">
                                                    <i class="fas fa-inbox fa-3x text-muted mb-3 d-block"></i>
                                                    <p class="text-muted mb-0">No bookings found yet.</p>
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
        </div>
    </div>

    <!-- View Booking Modal -->
    <div class="modal fade" id="viewBookingModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                <div class="modal-header border-0 bg-light p-4">
                    <div class="d-flex align-items-center gap-3">
                        <div class="bg-primary bg-opacity-10 p-3 rounded-4">
                            <i class="fas fa-receipt text-primary fs-4"></i>
                        </div>
                        <div>
                            <h5 class="modal-title fw-black text-gray-900" id="bookingModalLabel">Booking Receipt</h5>
                            <p class="text-muted small fw-medium mb-0" id="bookingModalIdText">#BK-000</p>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-0" id="bookingDetailsContent">
                    <div class="p-5 text-center">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Mobile Sidebar Toggle
        const mobileToggle = document.getElementById('mobileToggle');
        const sidebar = document.getElementById('sidebarWrapper');

        if (mobileToggle) {
            mobileToggle.addEventListener('click', () => {
                sidebar.classList.toggle('show');
            });
        }

        // Close sidebar on outside click for mobile
        document.addEventListener('click', (e) => {
            if (window.innerWidth <= 768 && sidebar && !sidebar.contains(e.target) && e.target !== mobileToggle && mobileToggle && !mobileToggle.contains(e.target)) {
                sidebar.classList.remove('show');
            }
        });

        // Chart Data from PHP
        const months = <?php echo json_encode($orderedMonths); ?>;
        const revenueData = <?php echo json_encode($orderedRevenue); ?>;
        const bookingsCount = <?php echo json_encode($orderedBookings); ?>;
        const eventTitles = <?php echo json_encode($eventTitles); ?>;
        const eventCounts = <?php echo json_encode($eventCounts); ?>;

        // Revenue Line Chart
        const revenueCtx = document.getElementById('revenueChart').getContext('2d');
        new Chart(revenueCtx, {
            type: 'line',
            data: {
                labels: months,
                datasets: [{
                    label: 'Revenue ($)',
                    data: revenueData,
                    borderColor: '#6366f1',
                    backgroundColor: 'rgba(99, 102, 241, 0.05)',
                    borderWidth: 3,
                    pointBackgroundColor: '#ffffff',
                    pointBorderColor: '#6366f1',
                    pointBorderWidth: 2,
                    pointRadius: 5,
                    pointHoverRadius: 8,
                    pointHoverBackgroundColor: '#6366f1',
                    pointHoverBorderColor: '#ffffff',
                    pointHoverBorderWidth: 2,
                    tension: 0.4,
                    fill: true,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: '#1e293b',
                        titleColor: '#ffffff',
                        bodyColor: '#cbd5e1',
                        padding: 12,
                        callbacks: {
                            label: function(context) {
                                return `Revenue: Rs ${context.raw.toLocaleString()}`;
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: '#e2e8f0',
                            drawBorder: false,
                        },
                        ticks: {
                            callback: function(value) {
                                return 'Rs ' + value.toLocaleString();
                            },
                            stepSize: revenueData.length > 0 ? Math.ceil(Math.max(...revenueData) / 5) : 1000
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                },
                interaction: {
                    intersect: false,
                    mode: 'index'
                }
            }
        });

        // Bookings Donut Chart
        const bookingsCtx = document.getElementById('bookingsChart').getContext('2d');

        // Only create chart if there is data
        let chartConfig = {
            type: 'doughnut',
            data: {
                labels: eventTitles.length > 0 ? eventTitles : ['No Data'],
                datasets: [{
                    data: eventTitles.length > 0 ? eventCounts : [1],
                    backgroundColor: ['#6366f1', '#a855f7', '#ec4899', '#f97316', '#10b981', '#06b6d4'],
                    borderWidth: 0,
                    borderRadius: 8,
                    spacing: 5,
                    cutout: '65%',
                    hoverOffset: 15,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            usePointStyle: true,
                            padding: 15,
                            font: {
                                size: 11,
                                weight: 'bold'
                            },
                            boxWidth: 10,
                        }
                    },
                    tooltip: {
                        backgroundColor: '#1e293b',
                        callbacks: {
                            label: function(context) {
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = ((context.raw / total) * 100).toFixed(1);
                                return `${context.label}: ${context.raw} bookings (${percentage}%)`;
                            }
                        }
                    }
                }
            }
        };

        // If no bookings, show empty state message
        if (eventTitles.length === 0) {
            chartConfig.data.datasets[0].data = [1];
            chartConfig.data.labels = ['No bookings yet'];
            chartConfig.options.plugins.tooltip = {
                enabled: false
            };
        }

        new Chart(bookingsCtx, chartConfig);

        // View Booking function (Enhanced)
        function viewBooking(bookingId) {
            const content = document.getElementById('bookingDetailsContent');
            const label = document.getElementById('bookingModalIdText');
            label.innerText = `#BK-${bookingId}`;
            content.innerHTML = '<div class="p-5 text-center"><div class="spinner-border text-primary"></div></div>';

            new bootstrap.Modal(document.getElementById('viewBookingModal')).show();

            fetch(`get_booking_details.php?id=${bookingId}`)
                .then(r => r.json())
                .then(d => {
                    if (d.success) {
                        let ticketsHtml = '';
                        if (d.tickets && d.tickets.length) {
                            ticketsHtml = '<div class="mt-3"><strong>Tickets Breakdown:</strong><div class="mt-2 text-start">';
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

                        content.innerHTML = `
                            <div class="p-4 text-start">
                                <div class="row g-4">
                                    <div class="col-md-6">
                                        <h6 class="text-uppercase text-muted fw-bold small mb-2">Customer Info</h6>
                                        <div class="fw-bold fs-5">${escapeHtml(d.booking.user_name)}</div>
                                        <div class="text-muted">${escapeHtml(d.booking.user_email)}</div>
                                    </div>
                                    <div class="col-md-6 text-md-end">
                                        <h6 class="text-uppercase text-muted fw-bold small mb-2">Booking Status</h6>
                                        <span class="status-badge status-${d.booking.payment_status} px-3 py-2">
                                            ${d.booking.payment_status.toUpperCase()}
                                        </span>
                                    </div>
                                    <div class="col-12"><hr class="my-0"></div>
                                    <div class="col-md-7">
                                        <h6 class="text-uppercase text-muted fw-bold small mb-2">Event Details</h6>
                                        <div class="fw-bold">${escapeHtml(d.booking.event_title)}</div>
                                        <div class="text-muted small"><i class="far fa-calendar-alt me-1"></i> ${new Date(d.booking.event_date).toLocaleString()}</div>
                                        <div class="text-muted small"><i class="fas fa-map-marker-alt me-1"></i> ${escapeHtml(d.booking.location)}</div>
                                    </div>
                                    <div class="col-md-5 text-md-end">
                                        <h6 class="text-uppercase text-muted fw-bold small mb-2">Payment Info</h6>
                                        <div class="small">Method: <strong>${d.booking.payment_method || 'N/A'}</strong></div>
                                        ${d.booking.transaction_id ? `<div class="small">Ref: <strong>${d.booking.transaction_id}</strong></div>` : ''}
                                    </div>
                                    <div class="col-12">
                                        <div class="bg-light rounded-4 p-4 mt-2">
                                            <h6 class="text-uppercase text-muted fw-bold small mb-3">Order Summary</h6>
                                            ${ticketsHtml}
                                            <div class="d-flex justify-content-between mt-4 pt-3 border-top">
                                                <span class="h5 fw-bold mb-0 text-gray-800">Total Amount</span>
                                                <span class="h5 fw-black text-indigo-600 mb-0">Rs ${parseFloat(d.booking.total_amount).toLocaleString()}</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer bg-light border-0 p-4 rounded-bottom-4">
                                <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Close</button>
                                ${d.booking.payment_status === 'pending' ? 
                                    `<button onclick="markAsPaid(${d.booking.id})" class="btn btn-success rounded-pill px-4 fw-bold shadow-sm">
                                        <i class="fas fa-check-double me-2"></i> Confirm Payment
                                    </button>` : ''
                                }
                            </div>
                        `;
                    }
                });
        }

        function markAsPaid(bookingId) {
            Swal.fire({
                title: 'Confirm Payment',
                text: "Mark this booking as paid?",
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#10b981',
                confirmButtonText: 'Yes, Confirm'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = `dashboard.php?mark_paid_id=${bookingId}`;
                }
            });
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