<?php
require_once '../config/db.php';
require_once '../auth/auth_check.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is admin
checkRole(['admin']);

// Get statistics
// Total users
$stmt = $pdo->query("SELECT COUNT(*) as total FROM users");
$totalUsers = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Total events
$stmt = $pdo->query("SELECT COUNT(*) as total FROM events");
$totalEvents = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Total bookings
$stmt = $pdo->query("SELECT COUNT(*) as total FROM bookings");
$totalBookings = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Total revenue (Real payments only)
$stmt = $pdo->query("SELECT SUM(total_amount) as total FROM bookings WHERE payment_status = 'paid'");
$totalRevenue = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

// Pending events
$stmt = $pdo->query("SELECT COUNT(*) as total FROM events WHERE status = 'pending'");
$pendingEvents = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Recent bookings
$stmt = $pdo->query("SELECT b.*, u.name as user_name, e.title as event_title 
                     FROM bookings b 
                     JOIN users u ON b.user_id = u.id 
                     JOIN events e ON b.event_id = e.id 
                     ORDER BY b.created_at DESC LIMIT 5");
$recentBookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Recent users
$stmt = $pdo->query("SELECT u.*, r.name as role_name 
                     FROM users u 
                     LEFT JOIN roles r ON u.role_id = r.id 
                     ORDER BY u.created_at DESC LIMIT 5");
$recentUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Monthly data for chart (Last 12 months, real payments for revenue)
$stmt = $pdo->prepare("SELECT 
                        DATE_FORMAT(created_at, '%b') as month, 
                        COUNT(*) as total_bookings,
                        SUM(CASE WHEN payment_status = 'paid' THEN total_amount ELSE 0 END) as revenue
                     FROM bookings 
                     WHERE created_at >= DATE_SUB(NOW(), INTERVAL 11 MONTH)
                     GROUP BY DATE_FORMAT(created_at, '%b'), MONTH(created_at)
                     ORDER BY MIN(created_at) ASC");
$stmt->execute();
$monthlyDataResults = $stmt->fetchAll(PDO::FETCH_ASSOC);

$months = [];
$bookingsCount = [];
$revenueData = [];

// Fill in missing months logic (last 12 months)
$allMonths = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
$currentMonthNum = (int)date('n');

for ($i = 11; $i >= 0; $i--) {
    $monthIndex = ($currentMonthNum - $i - 1 + 12) % 12;
    $monthName = $allMonths[$monthIndex];
    $months[] = $monthName;

    $found = false;
    foreach ($monthlyDataResults as $data) {
        if ($data['month'] == $monthName) {
            $bookingsCount[] = (int)$data['total_bookings'];
            $revenueData[] = (float)$data['revenue'];
            $found = true;
            break;
        }
    }
    if (!$found) {
        $bookingsCount[] = 0;
        $revenueData[] = 0;
    }
}

// Define BASE_URL if not defined
if (!defined('BASE_URL')) {
    define('BASE_URL', '/');
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - EventHub</title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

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

        .stat-card {
            background: linear-gradient(135deg, #ffffff 0%, #f8f9ff 100%);
        }

        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb {
            background: #888;
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #555;
        }

        body {
            margin: 0;
            padding: 0;
            overflow-x: hidden;
        }

        .dashboard-wrapper {
            display: flex;
            min-height: 100vh;
            width: 100%;
        }

        .main-content {
            flex: 1;
            overflow-y: auto;
            background: #f9fafb;
        }

        @media (max-width: 768px) {
            .sidebar-wrapper {
                position: fixed;
                top: 0;
                left: 0;
                height: 100vh;
                z-index: 1000;
                transform: translateX(-100%);
                transition: transform 0.3s ease;
                width: 280px;
            }

            .sidebar-wrapper.show {
                transform: translateX(0);
            }

            .overlay {
                display: none;
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: rgba(0, 0, 0, 0.5);
                z-index: 999;
            }

            .overlay.show {
                display: block;
            }
        }
    </style>
</head>

<body>
    <div class="dashboard-wrapper">
        <div class="overlay" id="overlay"></div>
        <div class="sidebar-wrapper" id="sidebarWrapper">
            <?php include '../includes/sidebar.php'; ?>
        </div>

        <div class="main-content">
            <!-- Top Header -->
            <div class="bg-white shadow-sm sticky-top z-10">
                <div class="px-4 py-3 flex justify-between items-center">
                    <button class="btn btn-link d-md-none text-gray-600 p-0" id="mobileMenuToggle"><i class="fas fa-bars fa-lg"></i></button>
                    <div class="flex-1">
                        <h2 class="text-xl md:text-2xl font-bold text-gray-800">Dashboard</h2>
                        <p class="text-gray-500 text-sm">Welcome back, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</p>
                    </div>
                    <div class="flex items-center space-x-3 md:space-x-4">
                        <div class="relative"><i class="fas fa-bell text-gray-400 text-lg md:text-xl cursor-pointer hover:text-gray-600"></i><span class="absolute -top-1 -right-2 w-4 h-4 bg-red-500 rounded-full text-white text-xs flex items-center justify-center">3</span></div>
                        <div class="w-8 h-8 md:w-10 md:h-10 gradient-bg rounded-full flex items-center justify-center cursor-pointer">
                            <span class="text-white font-semibold text-sm md:text-base"><?php echo substr($_SESSION['user_name'], 0, 2); ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Content Area -->
            <div class="p-4 md:p-6 lg:p-8 animate-fade-in">
                <!-- Stats Cards -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 md:gap-6 mb-6 md:mb-8">
                    <div class="stat-card rounded-2xl p-4 md:p-6 shadow-lg card-hover">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="text-gray-500 text-xs md:text-sm font-semibold mb-1">Total Users</p>
                                <h3 class="text-2xl md:text-3xl font-bold text-gray-800"><?php echo number_format($totalUsers); ?></h3>
                                <p class="text-green-600 text-xs mt-2"><i class="fas fa-arrow-up"></i> +12% from last month</p>
                            </div>
                            <div class="w-10 h-10 md:w-12 md:h-12 gradient-bg rounded-xl flex items-center justify-center"><i class="fas fa-users text-white text-base md:text-xl"></i></div>
                        </div>
                    </div>
                    <div class="stat-card rounded-2xl p-4 md:p-6 shadow-lg card-hover">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="text-gray-500 text-xs md:text-sm font-semibold mb-1">Total Events</p>
                                <h3 class="text-2xl md:text-3xl font-bold text-gray-800"><?php echo number_format($totalEvents); ?></h3>
                                <p class="text-yellow-600 text-xs mt-2"><i class="fas fa-clock"></i> <?php echo $pendingEvents; ?> pending</p>
                            </div>
                            <div class="w-10 h-10 md:w-12 md:h-12 bg-blue-500 rounded-xl flex items-center justify-center"><i class="fas fa-calendar-alt text-white text-base md:text-xl"></i></div>
                        </div>
                    </div>
                    <div class="stat-card rounded-2xl p-4 md:p-6 shadow-lg card-hover">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="text-gray-500 text-xs md:text-sm font-semibold mb-1">Total Bookings</p>
                                <h3 class="text-2xl md:text-3xl font-bold text-gray-800"><?php echo number_format($totalBookings); ?></h3>
                                <p class="text-green-600 text-xs mt-2"><i class="fas fa-check-circle"></i> Tracking frequency</p>
                            </div>
                            <div class="w-10 h-10 md:w-12 md:h-12 bg-green-500 rounded-xl flex items-center justify-center"><i class="fas fa-ticket-alt text-white text-base md:text-xl"></i></div>
                        </div>
                    </div>
                    <div class="stat-card rounded-2xl p-4 md:p-6 shadow-lg card-hover">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="text-gray-500 text-xs md:text-sm font-semibold mb-1">Total Revenue</p>
                                <h3 class="text-2xl md:text-3xl font-bold text-gray-800">Rs <?php echo number_format($totalRevenue, 0); ?></h3>
                                <p class="text-green-600 text-xs mt-2"><i class="fas fa-chart-line"></i> Real payments</p>
                            </div>
                            <div class="w-10 h-10 md:w-12 md:h-12 bg-purple-500 rounded-xl flex items-center justify-center"><i class="fas fa-dollar-sign text-white text-base md:text-xl"></i></div>
                        </div>
                    </div>
                </div>

                <!-- Charts Section -->
                <div class="grid grid-cols-2 gap-6 mb-8">
                    <!-- Bookings Pulse Chart -->
                    <div class="bg-white rounded-2xl shadow-lg p-6 md:p-8 card-hover">
                        <div class="flex justify-between items-center mb-6">
                            <h3 class="text-lg md:text-xl font-bold text-gray-800"><i class="fas fa-chart-line mr-2 text-purple-600"></i>Monthly Bookings Pulse</h3>
                            <span class="text-xs font-black uppercase tracking-widest text-indigo-500 bg-indigo-50 px-3 py-1 rounded-full">Annual Trend</span>
                        </div>
                        <div style="height: 350px;"><canvas id="bookingsChart"></canvas></div>
                    </div>

                    <!-- Revenue Scale Chart -->
                    <div class="bg-white rounded-2xl shadow-lg p-6 md:p-8 card-hover">
                        <div class="flex justify-between items-center mb-6">
                            <h3 class="text-lg md:text-xl font-bold text-gray-800"><i class="fas fa-chart-bar mr-2 text-green-600"></i>Revenue Scale</h3>
                            <span class="text-xs font-black uppercase tracking-widest text-emerald-500 bg-emerald-50 px-3 py-1 rounded-full">Real Payments (Rs)</span>
                        </div>
                        <div style="height: 350px;"><canvas id="revenueChart"></canvas></div>
                    </div>
                </div>

                <!-- Recent Tables Row -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                    <!-- Recent Bookings -->
                    <div class="bg-white rounded-2xl shadow-lg card-hover overflow-hidden">
                        <div class="p-4 md:p-6 border-b border-gray-200 flex justify-between items-center">
                            <h3 class="text-base md:text-lg font-bold text-gray-800"><i class="fas fa-history mr-2 text-blue-600"></i>Recent Bookings</h3>
                            <a href="bookings.php" class="text-purple-600 hover:text-purple-700 text-sm font-semibold">View All →</a>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[500px]">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">User</th>
                                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Amount</th>
                                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    <?php foreach ($recentBookings as $b): ?>
                                        <tr class="hover:bg-gray-50 transition">
                                            <td class="px-6 py-3">
                                                <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($b['user_name']); ?></div>
                                                <div class="text-xs text-gray-500"><?php echo htmlspecialchars(substr($b['event_title'], 0, 30)); ?>...</div>
                                            </td>
                                            <td class="px-6 py-3 text-sm font-bold text-gray-900">Rs <?php echo number_format($b['total_amount'], 0); ?></td>
                                            <td class="px-6 py-3"><span class="px-2 py-1 text-xs rounded-full <?php echo $b['payment_status'] == 'paid' ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700'; ?>"><?php echo $b['payment_status']; ?></span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- New Users -->
                    <div class="bg-white rounded-2xl shadow-lg card-hover overflow-hidden">
                        <div class="p-4 md:p-6 border-b border-gray-200 flex justify-between items-center">
                            <h3 class="text-base md:text-lg font-bold text-gray-800"><i class="fas fa-user-plus mr-2 text-green-600"></i>New Users</h3>
                            <a href="users.php" class="text-purple-600 hover:text-purple-700 text-sm font-semibold">Manage →</a>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[500px]">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">User</th>
                                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Role</th>
                                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Joined</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    <?php foreach ($recentUsers as $u): ?>
                                        <tr>
                                            <td class="px-6 py-3 flex items-center">
                                                <div class="w-8 h-8 gradient-bg rounded-full flex items-center justify-center mr-3 text-white text-xs font-bold"><?php echo substr($u['name'], 0, 1); ?></div>
                                                <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($u['name']); ?></div>
                                            </td>
                                            <td class="px-6 py-3"><span class="px-2 py-1 text-xs rounded-full bg-purple-100 text-purple-700"><?php echo $u['role_name'] ?? 'User'; ?></span></td>
                                            <td class="px-6 py-3 text-xs text-gray-500"><?php echo date('M d, Y', strtotime($u['created_at'])); ?></td>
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

    <script>
        const mobileMenuToggle = document.getElementById('mobileMenuToggle');
        const sidebarWrapper = document.getElementById('sidebarWrapper');
        const overlay = document.getElementById('overlay');

        if (mobileMenuToggle) {
            mobileMenuToggle.addEventListener('click', () => {
                sidebarWrapper.classList.toggle('show');
                overlay.classList.toggle('show');
            });
        }
        if (overlay) {
            overlay.addEventListener('click', () => {
                sidebarWrapper.classList.remove('show');
                overlay.classList.remove('show');
            });
        }

        const months = <?php echo json_encode($months); ?>;

        // Bookings Chart
        new Chart(document.getElementById('bookingsChart'), {
            type: 'line',
            data: {
                labels: months,
                datasets: [{
                    label: 'Bookings',
                    data: <?php echo json_encode($bookingsCount); ?>,
                    borderColor: '#667eea',
                    backgroundColor: 'rgba(102, 126, 234, 0.1)',
                    borderWidth: 3,
                    tension: 0.4,
                    fill: true,
                    pointBackgroundColor: '#764ba2',
                    pointRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false
            }
        });

        // Revenue Chart
        new Chart(document.getElementById('revenueChart'), {
            type: 'bar',
            data: {
                labels: months,
                datasets: [{
                    label: 'Revenue (Rs)',
                    data: <?php echo json_encode($revenueData); ?>,
                    backgroundColor: '#10b981',
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        ticks: {
                            callback: v => 'Rs ' + v
                        }
                    }
                }
            }
        });
    </script>
</body>

</html>