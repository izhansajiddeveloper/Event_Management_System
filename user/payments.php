<?php
require_once '../config/db.php';
require_once '../auth/auth_check.php';

$user_id = $_SESSION['user_id'];

// Get all bookings (which represent payments) for user
$stmt = $pdo->prepare("SELECT b.*, e.title as event_title, e.event_date, e.location
                       FROM bookings b 
                       JOIN events e ON b.event_id = e.id 
                       WHERE b.user_id = ? 
                       ORDER BY b.created_at DESC");
$stmt->execute([$user_id]);
$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate stats for the header
$totalPaid = 0;
$pendingAmount = 0;
$cancelledAmount = 0;
$totalBookings = 0;

foreach ($payments as $p) {
    $totalBookings++;
    if ($p['payment_status'] == 'paid') {
        $totalPaid += $p['total_amount'];
    } elseif ($p['payment_status'] == 'pending') {
        $pendingAmount += $p['total_amount'];
    } elseif ($p['payment_status'] == 'cancelled') {
        $cancelledAmount += $p['total_amount'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payments - EventHub</title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700;14..32,800&display=swap" rel="stylesheet">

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

        /* Table Container */
        .table-container {
            background: white;
            border-radius: 24px;
            border: 1px solid #eef2ff;
            overflow: hidden;
            transition: all 0.3s;
        }

        .table-container:hover {
            box-shadow: var(--card-shadow);
        }

        .table thead th {
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            color: var(--gray);
            font-weight: 700;
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            padding: 1rem 1.25rem;
        }

        .table tbody td {
            padding: 1rem 1.25rem;
            vertical-align: middle;
            border-bottom: 1px solid #f1f5f9;
            color: var(--dark);
            font-size: 0.85rem;
        }

        .table tbody tr {
            transition: all 0.2s;
        }

        .table tbody tr:hover {
            background: #fefce8;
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

        /* Payment Method Badge */
        .method-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #f1f5f9;
            padding: 5px 12px;
            border-radius: 30px;
            font-size: 0.7rem;
            font-weight: 600;
            color: var(--gray);
        }

        /* Invoice Number */
        .invoice-number {
            font-weight: 700;
            color: var(--primary);
            font-size: 0.85rem;
            font-family: 'Inter', monospace;
            letter-spacing: 0.5px;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
        }

        /* Filter Bar */
        .filter-bar {
            background: white;
            border-radius: 20px;
            padding: 1rem 1.5rem;
            margin-bottom: 1.5rem;
            border: 1px solid #eef2ff;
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

            .filter-bar .row {
                flex-direction: column;
                gap: 0.5rem;
            }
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
                        <h5 class="fw-bold text-dark mb-0">Payments</h5>
                        <p class="small text-secondary mb-0">Manage your transaction history</p>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <div class="bg-white rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 42px; height: 42px;">
                        <span class="fw-bold text-primary"><?php echo substr($_SESSION['user_name'], 0, 1); ?></span>
                    </div>
                </div>
            </nav>

            <div class="p-4 p-lg-5">
                <!-- Stats Cards Row -->
                <div class="row g-4 mb-5">
                    <div class="col-sm-6 col-lg-3">
                        <div class="stat-card animate-fadeInUp" style="animation-delay: 0s;">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                                    <i class="fas fa-wallet"></i>
                                </div>
                            </div>
                            <div>
                                <div class="stat-value">Rs <?php echo number_format($totalPaid, 0); ?></div>
                                <div class="stat-label">Total Spent</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <div class="stat-card animate-fadeInUp" style="animation-delay: 0.05s;">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                                    <i class="fas fa-clock"></i>
                                </div>
                            </div>
                            <div>
                                <div class="stat-value">Rs <?php echo number_format($pendingAmount, 0); ?></div>
                                <div class="stat-label">Pending Dues</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <div class="stat-card animate-fadeInUp" style="animation-delay: 0.1s;">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div class="stat-icon bg-danger bg-opacity-10 text-danger">
                                    <i class="fas fa-ban"></i>
                                </div>
                            </div>
                            <div>
                                <div class="stat-value">Rs <?php echo number_format($cancelledAmount, 0); ?></div>
                                <div class="stat-label">Cancelled</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <div class="stat-card animate-fadeInUp" style="animation-delay: 0.15s;">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div class="stat-icon bg-success bg-opacity-10 text-success">
                                    <i class="fas fa-ticket-alt"></i>
                                </div>
                            </div>
                            <div>
                                <div class="stat-value"><?php echo $totalBookings; ?></div>
                                <div class="stat-label">Total Bookings</div>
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
                                <input type="text" id="searchInput" class="form-control ps-5 rounded-pill" placeholder="Search by event or invoice...">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <select id="statusFilter" class="form-select rounded-pill">
                                <option value="all">All Status</option>
                                <option value="paid">Paid</option>
                                <option value="pending">Pending</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>
                        <div class="col-md-4 text-md-end">
                            <div class="d-flex gap-2 justify-content-md-end">
                                <button class="btn btn-outline-secondary btn-sm rounded-pill px-3" onclick="exportToCSV()">
                                    <i class="fas fa-download me-1"></i> Export
                                </button>
                                <button class="btn btn-primary btn-sm rounded-pill px-3" onclick="window.print()">
                                    <i class="fas fa-print me-1"></i> Print
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Transactions Table -->
                <div class="table-container animate-fadeInUp" style="animation-delay: 0.25s;">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0" id="transactionsTable">
                            <thead>
                                <tr>
                                    <th>Invoice #</th>
                                    <th>Event</th>
                                    <th>Date</th>
                                    <th>Payment Method</th>
                                    <th>Status</th>
                                    <th class="text-end">Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($payments) > 0): ?>
                                    <?php foreach ($payments as $payment): ?>
                                        <tr data-status="<?php echo $payment['payment_status']; ?>"
                                            data-event="<?php echo strtolower(htmlspecialchars($payment['event_title'])); ?>"
                                            data-invoice="<?php echo 'INV-' . str_pad($payment['id'], 6, '0', STR_PAD_LEFT); ?>">
                                            <td>
                                                <span class="invoice-number">#INV-<?php echo str_pad($payment['id'], 6, '0', STR_PAD_LEFT); ?></span>
                                            </td>
                                            <td>
                                                <div class="fw-semibold text-dark"><?php echo htmlspecialchars($payment['event_title']); ?></div>
                                                <small class="text-muted"><?php echo htmlspecialchars($payment['location']); ?></small>
                                            </td>
                                            <td>
                                                <?php echo date('d M Y', strtotime($payment['created_at'])); ?><br>
                                                <small class="text-muted"><?php echo date('h:i A', strtotime($payment['created_at'])); ?></small>
                                            </td>
                                            <td>
                                                <span class="method-badge">
                                                    <i class="fas <?php echo $payment['payment_method'] == 'card' ? 'fa-credit-card' : ($payment['payment_method'] == 'bank' ? 'fa-university' : 'fa-money-bill-wave'); ?>"></i>
                                                    <?php echo ucfirst($payment['payment_method'] ?? 'N/A'); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="status-badge status-<?php echo $payment['payment_status']; ?>">
                                                    <i class="fas <?php echo $payment['payment_status'] == 'paid' ? 'fa-check-circle' : ($payment['payment_status'] == 'pending' ? 'fa-clock' : 'fa-times-circle'); ?>"></i>
                                                    <?php echo ucfirst($payment['payment_status']); ?>
                                                </span>
                                            </td>
                                            <td class="text-end">
                                                <span class="fw-bold text-dark">Rs <?php echo number_format($payment['total_amount'], 2); ?></span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6">
                                            <div class="empty-state">
                                                <i class="fas fa-receipt text-muted mb-3" style="font-size: 3rem; opacity: 0.5;"></i>
                                                <h6 class="fw-bold text-dark">No transactions yet</h6>
                                                <p class="small text-muted">Your payment history will appear here once you make a booking</p>
                                                <a href="events.php" class="btn btn-primary rounded-pill px-4 mt-2">
                                                    <i class="fas fa-ticket-alt me-2"></i>Browse Events
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php if (count($payments) > 8): ?>
                        <div class="px-4 py-3 border-top text-center bg-light bg-opacity-25">
                            <button class="btn btn-link text-primary text-decoration-none fw-semibold" id="loadMoreBtn">
                                Load More Transactions <i class="fas fa-arrow-down ms-2"></i>
                            </button>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Summary Footer (if there are payments) -->
                <?php if (count($payments) > 0): ?>
                    <div class="mt-4 text-center">
                        <p class="small text-muted mb-0">
                            <i class="fas fa-shield-alt me-1"></i> All transactions are securely processed
                        </p>
                    </div>
                <?php endif; ?>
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

        // Close sidebar when clicking outside on mobile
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
        const tableRows = document.querySelectorAll('#transactionsTable tbody tr:not(.no-hover)');

        function filterTable() {
            const searchTerm = searchInput?.value.toLowerCase() || '';
            const statusValue = statusFilter?.value || 'all';

            let visibleCount = 0;

            tableRows.forEach(row => {
                if (row.cells && row.cells.length >= 6) {
                    const eventName = row.getAttribute('data-event') || row.cells[1]?.textContent.toLowerCase() || '';
                    const invoiceNum = row.getAttribute('data-invoice') || row.cells[0]?.textContent.toLowerCase() || '';
                    const rowStatus = row.getAttribute('data-status') || '';

                    const matchesSearch = eventName.includes(searchTerm) || invoiceNum.includes(searchTerm);
                    const matchesStatus = statusValue === 'all' || rowStatus === statusValue;

                    if (matchesSearch && matchesStatus) {
                        row.style.display = '';
                        visibleCount++;
                    } else {
                        row.style.display = 'none';
                    }
                }
            });

            // Show/hide load more button based on visible rows
            const loadMoreBtn = document.getElementById('loadMoreBtn');
            if (loadMoreBtn) {
                const hiddenRows = Array.from(tableRows).filter(row => row.style.display === 'none' && row.getAttribute('data-hidden') !== 'true');
                loadMoreBtn.style.display = visibleCount > 8 && hiddenRows.length > 0 ? 'block' : 'none';
            }
        }

        if (searchInput) searchInput.addEventListener('keyup', filterTable);
        if (statusFilter) statusFilter.addEventListener('change', filterTable);

        // Load more functionality
        const loadMoreBtn = document.getElementById('loadMoreBtn');
        if (loadMoreBtn && tableRows.length > 8) {
            let visibleCount = 8;

            // Initially hide rows beyond 8
            for (let i = 8; i < tableRows.length; i++) {
                tableRows[i].style.display = 'none';
                tableRows[i].setAttribute('data-hidden', 'true');
            }

            loadMoreBtn.addEventListener('click', () => {
                visibleCount += 8;
                for (let i = 0; i < tableRows.length && i < visibleCount; i++) {
                    if (tableRows[i].style.display === 'none') {
                        tableRows[i].style.display = '';
                        tableRows[i].removeAttribute('data-hidden');
                    }
                }
                if (visibleCount >= tableRows.length) {
                    loadMoreBtn.style.display = 'none';
                }
            });
        }

        // Export to CSV function
        function exportToCSV() {
            const rows = [];
            const headers = ['Invoice #', 'Event', 'Location', 'Date', 'Payment Method', 'Status', 'Amount'];
            rows.push(headers);

            const visibleRows = Array.from(tableRows).filter(row => row.style.display !== 'none');

            visibleRows.forEach(row => {
                const invoice = row.cells[0]?.innerText.trim() || '';
                const event = row.cells[1]?.querySelector('.fw-semibold')?.innerText.trim() || row.cells[1]?.innerText.trim() || '';
                const location = row.cells[1]?.querySelector('small')?.innerText.trim() || '';
                const date = row.cells[2]?.innerText.trim().split('\n')[0] || '';
                const method = row.cells[3]?.innerText.trim() || '';
                const status = row.cells[4]?.innerText.trim() || '';
                const amount = row.cells[5]?.innerText.trim() || '';

                rows.push([invoice, event, location, date, method, status, amount]);
            });

            const csvContent = rows.map(row => row.map(cell => `"${cell.replace(/"/g, '""')}"`).join(',')).join('\n');
            const blob = new Blob([csvContent], {
                type: 'text/csv;charset=utf-8;'
            });
            const link = document.createElement('a');
            const url = URL.createObjectURL(blob);
            link.setAttribute('href', url);
            link.setAttribute('download', `payments_export_${new Date().toISOString().split('T')[0]}.csv`);
            link.style.visibility = 'hidden';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }
    </script>
</body>

</html>