<?php
require_once '../config/db.php';
require_once '../auth/auth_check.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$userName = $_SESSION['user_name'] ?? 'Guest';

// 1. Total Bookings
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM bookings WHERE user_id = ?");
$stmt->execute([$user_id]);
$totalBookings = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// 2. Confirmed/Paid Bookings
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM bookings WHERE user_id = ? AND payment_status = 'paid'");
$stmt->execute([$user_id]);
$paidBookings = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// 3. Upcoming Events (Events user has booked that are in the future)
$stmt = $pdo->prepare("SELECT COUNT(DISTINCT e.id) as total 
                       FROM events e 
                       JOIN bookings b ON e.id = b.event_id 
                       WHERE b.user_id = ? AND e.event_date > NOW() AND b.status != 'cancelled'");
$stmt->execute([$user_id]);
$upcomingEventsCount = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// 4. Total Spent
$stmt = $pdo->prepare("SELECT SUM(total_amount) as total FROM bookings WHERE user_id = ? AND payment_status = 'paid'");
$stmt->execute([$user_id]);
$totalSpent = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

// 5. Total Tickets Owned
$stmt = $pdo->prepare("SELECT SUM(bd.quantity) as total 
                       FROM booking_details bd 
                       JOIN bookings b ON bd.booking_id = b.id 
                       WHERE b.user_id = ? AND b.status != 'cancelled'");
$stmt->execute([$user_id]);
$totalTickets = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

// Monthly Spending Chart Data (Includes all bookings for trends)
$stmt = $pdo->prepare("SELECT 
                        DATE_FORMAT(b.created_at, '%b') as month,
                        MONTH(b.created_at) as month_num,
                        SUM(b.total_amount) as amount
                       FROM bookings b 
                       WHERE b.user_id = ? AND b.status != 'cancelled' 
                       AND b.created_at >= DATE_SUB(NOW(), INTERVAL 11 MONTH)
                       GROUP BY month, month_num
                       ORDER BY month_num ASC");
$stmt->execute([$user_id]);
$monthlySpending = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Prepare Chart Arrays
$allMonths = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
$currentMonth = (int)date('n');
$orderedMonths = [];
$orderedSpending = [];

for ($i = 11; $i >= 0; $i--) {
    $monthIndex = ($currentMonth - $i - 1 + 12) % 12;
    $monthName = $allMonths[$monthIndex];
    $orderedMonths[] = $monthName;

    $found = false;
    foreach ($monthlySpending as $data) {
        if ($data['month'] == $monthName) {
            $orderedSpending[] = (float)$data['amount'];
            $found = true;
            break;
        }
    }
    if (!$found) $orderedSpending[] = 0;
}

// Ticket Distribution per Event (Donut)
$stmt = $pdo->prepare("SELECT e.title, SUM(bd.quantity) as total_tickets 
                       FROM booking_details bd 
                       JOIN bookings b ON bd.booking_id = b.id 
                       JOIN events e ON b.event_id = e.id 
                       WHERE b.user_id = ? AND b.status != 'cancelled' 
                       GROUP BY e.id 
                       ORDER BY total_tickets DESC 
                       LIMIT 5");
$stmt->execute([$user_id]);
$eventTickets = $stmt->fetchAll(PDO::FETCH_ASSOC);

$eventTitles = [];
$ticketCounts = [];
foreach ($eventTickets as $et) {
    $eventTitles[] = strlen($et['title']) > 20 ? substr($et['title'], 0, 20) . '...' : $et['title'];
    $ticketCounts[] = (int)$et['total_tickets'];
}

// Recent Bookings
$stmt = $pdo->prepare("SELECT b.*, e.title as event_title, e.event_date, e.location
                       FROM bookings b 
                       JOIN events e ON b.event_id = e.id 
                       WHERE b.user_id = ? 
                       ORDER BY b.created_at DESC LIMIT 5");
$stmt->execute([$user_id]);
$recentBookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard - EventHub</title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary: #6366f1;
            --primary-dark: #4f46e5;
            --secondary: #a855f7;
            --accent: #f43f5e;
            --success: #10b981;
            --warning: #f59e0b;
            --bg-main: #f8fafc;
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

        /* Top Nav Glassmorphism */
        .top-nav-glass {
            backdrop-filter: blur(20px);
            background: rgba(255, 255, 255, 0.85);
            border-bottom: 1px solid rgba(203, 213, 225, 0.5);
            position: sticky;
            top: 0;
            z-index: 99;
            padding: 0.9rem 2rem;
        }

        /* Premium Stat Cards */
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
        }

        /* Table Design */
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

        .btn-action-premium {
            background: linear-gradient(105deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            border: none;
            padding: 0.8rem 1.8rem;
            border-radius: 40px;
            font-weight: 700;
            transition: all 0.3s ease;
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3);
        }

        .btn-action-premium:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(99, 102, 241, 0.4);
            color: white;
        }

        .main-content::-webkit-scrollbar {
            width: 6px;
        }

        .main-content::-webkit-scrollbar-track {
            background: #f1f5f9;
        }

        .main-content::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 10px;
        }

        @media (max-width: 768px) {
            .sidebar-wrapper {
                position: fixed;
                left: -280px;
                transition: 0.3s;
                z-index: 1000;
            }

            .sidebar-wrapper.show {
                left: 0;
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
        <div class="sidebar-wrapper" id="sidebarWrapper">
            <?php include '../includes/sidebar.php'; ?>
        </div>

        <div class="main-content">
            <!-- Navigation -->
            <nav class="top-nav-glass d-flex justify-content-between align-items-center flex-wrap">
                <div class="d-flex align-items-center gap-3">
                    <button id="mobileToggle" class="d-md-none btn btn-light p-2 rounded-circle border-0 shadow-sm">
                        <i class="fas fa-bars"></i>
                    </button>
                    <div>
                        <h5 class="fw-bold mb-0">My Dashboard</h5>
                        <p class="text-muted small fw-medium mb-0">Personal Event Overview</p>
                    </div>
                </div>
                <div class="d-flex gap-3 align-items-center">
                    <div class="d-none d-sm-block text-end me-2">
                        <span class="text-sm fw-bold"><?php echo htmlspecialchars($userName); ?></span>
                        <br><span class="text-xs text-muted">Event Enthusiast</span>
                    </div>
                    <div class="rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 44px; height: 44px; background: linear-gradient(145deg, var(--primary), var(--secondary)); color:white;">
                        <strong><?php echo substr($userName, 0, 1); ?></strong>
                    </div>
                </div>
            </nav>

            <div class="p-4 p-xl-5">
                <!-- Welcome Header -->
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-5 gap-3 animate-fade-up">
                    <div>
                        <h2 class="display-6 fw-black text-gray-900 tracking-tight">Welcome back, <?php echo explode(' ', $userName)[0]; ?>! 🎉</h2>
                        <p class="text-muted fw-medium">Here's what's happening with your bookings and upcoming experiences.</p>
                    </div>
                    <a href="events.php" class="btn-action-premium text-decoration-none">
                        <i class="fas fa-search me-2"></i> Explore Events
                    </a>
                </div>

                <!-- Stats Grid -->
                <div class="row g-4 mb-5 animate-fade-up">
                    <div class="col-sm-6 col-xl-3">
                        <div class="stat-card-premium d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted text-uppercase fw-bold small mb-1">Total Bookings</p>
                                <h2 class="fw-extrabold mb-0"><?php echo number_format($totalBookings); ?></h2>
                                <small class="text-success fw-semibold"><i class="fas fa-check-circle me-1"></i><?php echo $paidBookings; ?> Confirmed</small>
                            </div>
                            <div class="gradient-icon"><i class="fas fa-calendar-check"></i></div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <div class="stat-card-premium d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted text-uppercase fw-bold small mb-1">Upcoming Events</p>
                                <h2 class="fw-extrabold mb-0"><?php echo number_format($upcomingEventsCount); ?></h2>
                                <small class="text-info fw-semibold"><i class="fas fa-clock me-1"></i>Active soon</small>
                            </div>
                            <div class="gradient-icon" style="background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);"><i class="fas fa-map-marker-alt"></i></div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <div class="stat-card-premium d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted text-uppercase fw-bold small mb-1">Total Spent</p>
                                <h2 class="fw-extrabold mb-0">Rs <?php echo number_format($totalSpent, 0); ?></h2>
                                <small class="text-amber-600 fw-semibold"><i class="fas fa-wallet me-1"></i>Lifetime Value</small>
                            </div>
                            <div class="gradient-icon" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);"><i class="fas fa-coins"></i></div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <div class="stat-card-premium d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted text-uppercase fw-bold small mb-1">Tickets Owned</p>
                                <h2 class="fw-extrabold mb-0"><?php echo number_format($totalTickets); ?></h2>
                                <small class="text-purple-600 fw-semibold"><i class="fas fa-ticket-alt me-1"></i>Total Passes</small>
                            </div>
                            <div class="gradient-icon" style="background: linear-gradient(135deg, #a855f7 0%, #db2777 100%);"><i class="fas fa-ticket"></i></div>
                        </div>
                    </div>
                </div>

                <!-- Charts -->
                <div class="row g-4 mb-5 animate-fade-up">
                    <div class="col-lg-7">
                        <div class="chart-container-premium">
                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <h5 class="fw-bold text-gray-800 mb-0"><i class="fas fa-chart-line me-2 text-primary"></i>Spending Trends</h5>
                                <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-2 rounded-pill small fw-bold">Last 12 Months</span>
                            </div>
                            <div style="height: 300px;"><canvas id="spendingChart"></canvas></div>
                        </div>
                    </div>
                    <div class="col-lg-5">
                        <div class="chart-container-premium">
                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <h5 class="fw-bold text-gray-800 mb-0"><i class="fas fa-chart-pie me-2 text-secondary"></i>Ticket Volume</h5>
                                <span class="badge bg-purple bg-opacity-10 text-purple px-3 py-2 rounded-pill small fw-bold">By Events</span>
                            </div>
                            <div style="height: 300px;"><canvas id="ticketChart"></canvas></div>
                        </div>
                    </div>
                </div>

                <!-- Table -->
                <div class="row animate-fade-up">
                    <div class="col-12">
                        <div class="table-container-premium">
                            <div class="px-4 py-3 bg-light bg-opacity-50 border-bottom d-flex justify-content-between align-items-center">
                                <h5 class="fw-bold text-gray-800 mb-0"><i class="fas fa-history me-2 text-primary"></i>Recent Orders</h5>
                                <a href="my_bookings.php" class="text-primary fw-bold text-decoration-none small">View All <i class="fas fa-arrow-right ms-1"></i></a>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-hover mb-0 align-middle">
                                    <thead class="bg-light">
                                        <tr>
                                            <th class="border-0 px-4 py-3 text-muted small fw-bold">Order ID</th>
                                            <th class="border-0 px-4 py-3 text-muted small fw-bold">Event</th>
                                            <th class="border-0 px-4 py-3 text-muted small fw-bold">Amount</th>
                                            <th class="border-0 px-4 py-3 text-muted small fw-bold">Status</th>
                                            <th class="border-0 px-4 py-3 text-muted small fw-bold">Date</th>
                                            <th class="border-0 px-4 py-3 text-muted small fw-bold text-end">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recentBookings as $b): ?>
                                            <tr>
                                                <td class="px-4 py-3"><span class="fw-bold text-primary">#BK-<?php echo $b['id']; ?></span></td>
                                                <td class="px-4 py-3">
                                                    <div class="d-flex align-items-center gap-3">
                                                        <div class="bg-white p-1 rounded-2 border shadow-sm" style="width: 50px; height: 50px;">
                                                            <div class="card-qr-code" data-id="BK-<?php echo $b['id']; ?>" style="width: 42px; height: 42px;"></div>
                                                        </div>
                                                        <div>
                                                            <div class="fw-semibold text-gray-800 text-truncate" style="max-width: 250px;"><?php echo htmlspecialchars($b['event_title']); ?></div>
                                                            <div class="text-muted small"><?php echo htmlspecialchars($b['location']); ?></div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="px-4 py-3 fw-bold">Rs <?php echo number_format($b['total_amount'], 0); ?></td>
                                                <td class="px-4 py-3">
                                                    <span class="status-badge status-<?php echo $b['payment_status']; ?>">
                                                        <?php echo ucfirst($b['payment_status']); ?>
                                                    </span>
                                                </td>
                                                <td class="px-4 py-3 text-muted small"><?php echo date('d M Y', strtotime($b['created_at'])); ?></td>
                                                <td class="px-4 py-3 text-end">
                                                    <div class="d-flex gap-2 justify-content-end">
                                                        <button onclick="viewBooking(<?php echo $b['id']; ?>)" class="btn btn-sm btn-light rounded-circle shadow-sm" title="View Details">
                                                            <i class="fas fa-eye text-muted"></i>
                                                        </button>
                                                        <?php if ($b['payment_status'] == 'paid' || $b['status'] == 'confirmed'): ?>
                                                            <button onclick="handleTicketAction(<?php echo $b['id']; ?>, 'download')" class="btn btn-sm btn-white rounded-circle shadow-sm border border-gray-200" title="Download Tickets">
                                                                <i class="fas fa-file-download text-primary"></i>
                                                            </button>
                                                            <button onclick="handleTicketAction(<?php echo $b['id']; ?>, 'print')" class="btn btn-sm btn-white rounded-circle shadow-sm border border-gray-200" title="Print Tickets">
                                                                <i class="fas fa-print text-secondary"></i>
                                                            </button>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal -->
    <div class="modal fade" id="viewBookingModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                <div class="modal-header border-0 bg-light p-4">
                    <div class="d-flex align-items-center gap-3">
                        <div class="bg-primary bg-opacity-10 p-3 rounded-4"><i class="fas fa-receipt text-primary fs-4"></i></div>
                        <div>
                            <h5 class="modal-title fw-black text-gray-900">Booking Receipt</h5>
                            <p class="text-muted small fw-medium mb-0" id="bookingModalIdText">#BK-000</p>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-0" id="bookingDetailsContent">
                    <div class="p-5 text-center">
                        <div class="spinner-border text-primary"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Visualization Libraries -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.0/dist/JsBarcode.all.min.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Debugging Data Integrity
            const months = <?php echo json_encode($orderedMonths); ?>;
            const spendingData = <?php echo json_encode($orderedSpending); ?>;
            const eventTitles = <?php echo json_encode($eventTitles); ?>;
            const ticketCounts = <?php echo json_encode($ticketCounts); ?>;

            console.log('Dashboard Analytics initialized:', {
                months,
                spendingData,
                eventTitles,
                ticketCounts
            });

            // 1. Spending Chart Initialization
            const spendingCtx = document.getElementById('spendingChart');
            if (spendingCtx) {
                new Chart(spendingCtx, {
                    type: 'line',
                    data: {
                        labels: months,
                        datasets: [{
                            label: 'Spending',
                            data: spendingData,
                            borderColor: '#6366f1',
                            backgroundColor: 'rgba(99, 102, 241, 0.05)',
                            borderWidth: 3,
                            tension: 0.4,
                            fill: true,
                            pointRadius: 4,
                            pointBackgroundColor: '#ffffff',
                            pointBorderColor: '#6366f1',
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                display: false
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                grid: {
                                    color: '#f1f5f9'
                                },
                                ticks: {
                                    font: {
                                        family: "'Plus Jakarta Sans'"
                                    }
                                }
                            },
                            x: {
                                grid: {
                                    display: false
                                },
                                ticks: {
                                    font: {
                                        family: "'Plus Jakarta Sans'"
                                    }
                                }
                            }
                        }
                    }
                });
            }

            // 2. Donut Chart Initialization
            const ticketCtx = document.getElementById('ticketChart');
            if (ticketCtx) {
                new Chart(ticketCtx, {
                    type: 'doughnut',
                    data: {
                        labels: eventTitles.length > 0 ? eventTitles : ['No Data'],
                        datasets: [{
                            data: eventTitles.length > 0 ? ticketCounts : [1],
                            backgroundColor: ['#6366f1', '#a855f7', '#ec4899', '#f97316', '#10b981'],
                            borderWidth: 0,
                            cutout: '70%',
                            borderRadius: 10,
                            spacing: 5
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
                                    padding: 20,
                                    font: {
                                        family: "'Plus Jakarta Sans'",
                                        size: 11
                                    }
                                }
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        return `${context.label}: ${context.raw} Tickets`;
                                    }
                                }
                            }
                        }
                    }
                });
            }
        });

        // Mobile Toggle
        document.getElementById('mobileToggle').addEventListener('click', () => {
            document.getElementById('sidebarWrapper').classList.toggle('show');
        });

        function viewBooking(id) {
            const content = document.getElementById('bookingDetailsContent');
            document.getElementById('bookingModalIdText').innerText = `#BK-${id}`;
            content.innerHTML = '<div class="p-5 text-center"><div class="spinner-border text-primary"></div></div>';
            new bootstrap.Modal(document.getElementById('viewBookingModal')).show();

            fetch(`../organizer/get_booking_details.php?id=${id}`)
                .then(r => r.json())
                .then(d => {
                    if (d.success) {
                        let ticketsHtml = '';
                        d.tickets.forEach(t => {
                            ticketsHtml += `
                                <div class="py-3 border-bottom d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="fw-bold text-gray-800">${t.name} x ${t.quantity}</div>
                                        <div class="text-muted small">Rs ${parseFloat(t.price).toLocaleString()} / ticket</div>
                                    </div>
                                    <div class="text-indigo-600 fw-black fs-5">Rs ${(t.price * t.quantity).toLocaleString()}</div>
                                </div>`;
                        });

                        content.innerHTML = `
                            <div class="p-4">
                                <div class="row g-4">
                                    <div class="col-md-7">
                                        <h6 class="text-uppercase text-muted fw-bold small mb-2">Event Info</h6>
                                        <div class="fw-bold fs-5">${d.booking.event_title}</div>
                                        <div class="text-muted small"><i class="far fa-calendar-alt me-1"></i> ${new Date(d.booking.event_date).toLocaleString()}</div>
                                        <div class="text-muted small"><i class="fas fa-map-marker-alt me-1"></i> ${d.booking.location}</div>
                                    </div>
                                    <div class="col-md-5 text-md-end">
                                        <h6 class="text-uppercase text-muted fw-bold small mb-2">Booking Status</h6>
                                        <span class="status-badge status-${d.booking.payment_status} px-3 py-2 text-uppercase">${d.booking.payment_status}</span>
                                    </div>
                                    <div class="col-12"><div class="bg-light rounded-4 p-4">
                                        <h6 class="text-uppercase text-muted fw-bold small mb-3">Order Summary</h6>
                                        ${ticketsHtml}
                                        <div class="d-flex justify-content-between mt-4 pt-3 border-top">
                                            <span class="h5 fw-bold text-gray-800">Grand Total</span>
                                            <span class="h5 fw-black text-indigo-600">Rs ${parseFloat(d.booking.total_amount).toLocaleString()}</span>
                                        </div>
                                    </div></div>
                                </div>
                            </div>
                            <div class="modal-footer bg-light border-0 p-4 rounded-bottom-4">
                                <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Close</button>
                                ${d.booking.payment_status === 'pending' && !d.booking.payment_method ? 
                                    `<a href="checkout.php?booking_id=${d.booking.id}" class="btn btn-success rounded-pill px-4 fw-bold shadow-sm">Pay Now</a>` : ''
                                }
                                ${(d.booking.payment_status === 'paid' || d.booking.status === 'confirmed') ? 
                                    `<div class="btn-group">
                                        <button onclick="handleTicketAction(${d.booking.id}, 'download')" class="btn btn-primary rounded-start-pill px-4 fw-bold shadow-sm">
                                            <i class="fas fa-download me-2"></i> Download
                                        </button>
                                        <button onclick="handleTicketAction(${d.booking.id}, 'print')" class="btn btn-dark rounded-end-pill px-4 fw-bold shadow-sm">
                                            <i class="fas fa-print me-2"></i> Print
                                        </button>
                                    </div>` : ''
                                }
                            </div>`;
                    }
                });
        }

        // Professional Ticket Generator (Image-Matched)
        function handleTicketAction(bookingId, actionType) {
            Swal.fire({
                title: 'Generating Passes...',
                text: 'Individual tickets are being prepared for your guests.',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            fetch(`../organizer/get_booking_details.php?id=${bookingId}`)
                .then(r => r.json())
                .then(d => {
                    if (!d.success) throw new Error('Data Error');

                    const container = document.createElement('div');
                    container.style.width = '800px';
                    container.style.background = '#fff';
                    container.style.position = 'absolute';
                    container.style.left = '-9999px';
                    container.style.padding = '20px';
                    document.body.appendChild(container);

                    d.tickets.forEach(ticketType => {
                        for (let i = 1; i <= ticketType.quantity; i++) {
                            const ticketId = `TKT-${d.booking.id}-${ticketType.id}-${i}`;
                            const ticketBox = document.createElement('div');
                            ticketBox.style.display = 'flex';
                            ticketBox.style.height = '240px';
                            ticketBox.style.width = '700px';
                            ticketBox.style.marginBottom = '40px';
                            ticketBox.style.borderRadius = '15px';
                            ticketBox.style.overflow = 'hidden';
                            ticketBox.style.boxShadow = '0 10px 30px rgba(0,0,0,0.1)';
                            ticketBox.style.fontFamily = "'Plus Jakarta Sans', sans-serif";
                            ticketBox.innerHTML = `
                                <!-- VIP BOARDING PASS DESIGN -->
                                <div style="flex: 1; background: #fff; padding: 35px; position: relative; border-right: 2px dashed #e2e8f0;">
                                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 25px;">
                                        <div>
                                            <div style="font-size: 10px; font-weight: 800; color: #6366f1; text-transform: uppercase; letter-spacing: 2px; margin-bottom: 5px;">Official Entry Pass</div>
                                            <h2 style="font-size: 28px; font-weight: 900; color: #1e293b; margin: 0; line-height: 1.1; letter-spacing: -1px;">${d.booking.event_title}</h2>
                                        </div>
                                        <div style="background: #f1f5f9; padding: 10px 18px; border-radius: 12px; text-align: right;">
                                            <div style="font-size: 10px; font-weight: 700; color: #94a3b8; text-transform: uppercase;">Category</div>
                                            <div style="font-size: 14px; font-weight: 900; color: #6366f1;">${ticketType.name}</div>
                                        </div>
                                    </div>
                                    
                                    <div style="display: grid; grid-template-columns: 1fr 1.2fr; gap: 30px; margin-bottom: 25px; background: #f8fafc; padding: 20px; border-radius: 16px;">
                                        <div>
                                            <div style="font-size: 9px; font-weight: 800; color: #94a3b8; text-transform: uppercase; margin-bottom: 4px;">Venue & Location</div>
                                            <div style="font-size: 13px; font-weight: 800; color: #334155;"><i class="fas fa-map-marker-alt" style="color:#6366f1"></i> ${d.booking.location}</div>
                                        </div>
                                        <div style="display: flex; gap: 20px;">
                                            <div>
                                                <div style="font-size: 9px; font-weight: 800; color: #94a3b8; text-transform: uppercase; margin-bottom: 4px;">Date</div>
                                                <div style="font-size: 13px; font-weight: 800; color: #334155;">${new Date(d.booking.event_date).toLocaleDateString()}</div>
                                            </div>
                                            <div>
                                                <div style="font-size: 9px; font-weight: 800; color: #94a3b8; text-transform: uppercase; margin-bottom: 4px;">Time</div>
                                                <div style="font-size: 13px; font-weight: 800; color: #334155;">${new Date(d.booking.event_date).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})}</div>
                                            </div>
                                        </div>
                                    </div>

                                    <div style="display: flex; justify-content: space-between; align-items: flex-end;">
                                        <div>
                                            <div style="font-size: 9px; font-weight: 800; color: #94a3b8; text-transform: uppercase; margin-bottom: 4px;">Passenger Name</div>
                                            <div style="font-size: 18px; font-weight: 900; color: #1e293b;">${d.booking.user_name}</div>
                                        </div>
                                        <div style="text-align: right;">
                                            <div style="font-size: 10px; font-weight: 800; color: #1e293b; background: #e0f2fe; padding: 6px 12px; border-radius: 8px;">Order Ref: #BK-${d.booking.id}</div>
                                        </div>
                                    </div>

                                    <div style="position: absolute; top: -15px; right: -15px; width: 30px; height: 30px; border-radius: 50%; background: #fff;"></div>
                                    <div style="position: absolute; bottom: -15px; right: -15px; width: 30px; height: 30px; border-radius: 50%; background: #fff;"></div>
                                </div>

                                <div style="width: 220px; background: #1e293b; color: white; padding: 25px; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; position: relative; overflow: hidden;">
                                    <div style="position: absolute; top: 15px; font-size: 10px; font-weight: 800; letter-spacing: 4px; opacity: 0.5;">ADMIT ONE</div>
                                    <div id="qr-d-${ticketId}" style="background: white; padding: 10px; border-radius: 12px; margin-bottom: 15px; box-shadow: 0 10px 20px rgba(0,0,0,0.2);"></div>
                                    <div style="font-size: 11px; font-weight: 900; color: #6366f1; letter-spacing: 1px; margin-bottom: 5px;">PASS NO</div>
                                    <div style="font-size: 16px; font-weight: 900; letter-spacing: 2px;">${i.toString().padStart(4, '0')}</div>
                                    <div style="position: absolute; bottom: 15px; width: 100%; text-align: center;">
                                        <svg id="barcode-d-${ticketId}" style="filter: invert(1); opacity: 0.8;"></svg>
                                    </div>
                                    <div style="position: absolute; right: -40px; top: 50%; transform: rotate(-90deg) translateY(-50%); font-size: 40px; font-weight: 900; color: rgba(255,255,255,0.03); white-space: nowrap;">EVENT HUB PASS</div>
                                </div>
                            `;

                            container.appendChild(ticketBox);
                            new QRCode(document.getElementById(`qr-d-${ticketId}`), {
                                text: ticketId,
                                width: 85,
                                height: 85,
                                colorDark: "#000",
                                colorLight: "#fff"
                            });
                            JsBarcode(`#barcode-d-${ticketId}`, ticketId, {
                                format: "CODE128",
                                width: 1.2,
                                height: 25,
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
                            pdf.save(`Tickets_#BK-${d.booking.id}.pdf`);
                            document.body.removeChild(container);
                            Swal.close();
                        });
                    } else {
                        html2canvas(container, {
                            scale: 2
                        }).then(canvas => {
                            const printWindow = window.open('', '_blank');
                            printWindow.document.write(`<html><body style="margin:20px; text-align:center;"><img src="${canvas.toDataURL('image/png')}" style="max-width:100%"><script>window.onload=function(){window.print();window.close();}<\/script></body></html>`);
                            printWindow.document.close();
                            document.body.removeChild(container);
                            Swal.close();
                        });
                    }
                }).catch(err => {
                    console.error('Error generating tickets:', err);
                    Swal.fire('Error', 'There was an issue generating your tickets. Please try again later.', 'error');
                });
        }

        // Generate card QR codes on load
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('.card-qr-code').forEach(el => {
                const size = el.style.width ? parseInt(el.style.width) : 42;
                new QRCode(el, {
                    text: el.getAttribute('data-id'),
                    width: size,
                    height: size,
                    colorDark: "#1e293b",
                    colorLight: "#ffffff",
                    correctLevel: QRCode.CorrectLevel.M
                });
            });
        });
    </script>
</body>

</html>