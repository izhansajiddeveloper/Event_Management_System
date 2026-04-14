<?php
require_once '../config/db.php';
require_once '../auth/auth_check.php';

// Pagination and Filters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$price_max = isset($_GET['price_max']) ? (float)$_GET['price_max'] : 0;
$date_filter = isset($_GET['date']) ? $_GET['date'] : '';

// Build Query
$query = "SELECT e.*, u.name as organizer_name, 
          (SELECT MIN(price) FROM tickets WHERE event_id = e.id) as min_price,
          (SELECT COUNT(*) FROM tickets WHERE event_id = e.id AND quantity > 0) as has_tickets
          FROM events e 
          JOIN users u ON e.user_id = u.id 
          WHERE e.status = 'approved'";

$params = [];

if ($search) {
    $query .= " AND (e.title LIKE ? OR e.location LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($price_max > 0) {
    $query .= " AND (SELECT MIN(price) FROM tickets WHERE event_id = e.id) <= ?";
    $params[] = $price_max;
}

if ($date_filter) {
    $query .= " AND DATE(e.event_date) = ?";
    $params[] = $date_filter;
} else {
    // By default, show future events only
    $query .= " AND e.event_date >= CURDATE()";
}

$query .= " ORDER BY e.event_date ASC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$events = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Events - EventHub</title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700;14..32,800&display=swap" rel="stylesheet">
    <!-- Flatpickr -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">

    <style>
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

        /* Dashboard Layout */
        .dashboard-wrapper {
            display: flex;
            height: 100vh;
            width: 100%;
        }

        /* Sidebar Styling */
        .sidebar-wrapper {
            width: 280px;
            flex-shrink: 0;
            transition: all 0.3s ease;
        }

        /* Main Content Area */
        .main-content {
            flex: 1;
            overflow-y: auto;
            background: linear-gradient(145deg, #f8fafc 0%, #f1f5f9 100%);
        }

        /* Custom Scrollbar */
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
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(203, 213, 225, 0.5);
            position: sticky;
            top: 0;
            z-index: 40;
            padding: 1rem 2rem;
        }

        /* Horizontal Filter Bar */
        .filter-bar {
            background: white;
            border-radius: 20px;
            padding: 1.25rem 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.03);
            border: 1px solid #e9ecef;
        }

        .filter-group {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            flex-wrap: wrap;
        }

        .filter-label {
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #6c757d;
            margin-bottom: 0;
            white-space: nowrap;
        }

        .filter-input {
            border-radius: 12px !important;
            padding: 0.5rem 1rem !important;
            font-size: 0.85rem !important;
            border: 1px solid #dee2e6 !important;
            background: white;
            min-width: 180px;
        }

        .filter-input:focus {
            border-color: #6366f1 !important;
            box-shadow: 0 0 0 2px rgba(99, 102, 241, 0.1) !important;
        }

        .btn-filter {
            background: #0f172a;
            color: white;
            border: none;
            border-radius: 12px;
            padding: 0.5rem 1.25rem;
            font-size: 0.85rem;
            font-weight: 600;
            transition: all 0.2s;
        }

        .btn-filter:hover {
            background: #6366f1;
            transform: translateY(-1px);
        }

        .btn-reset {
            background: #f1f5f9;
            color: #475569;
            border: none;
            border-radius: 12px;
            padding: 0.5rem 1.25rem;
            font-size: 0.85rem;
            font-weight: 600;
            transition: all 0.2s;
            text-decoration: none;
        }

        .btn-reset:hover {
            background: #e2e8f0;
            color: #0f172a;
        }

        /* Table Styles */
        .events-table-container {
            background: white;
            border-radius: 24px;
            border: 1px solid #e9ecef;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.02);
        }

        .table {
            margin-bottom: 0;
        }

        .table thead th {
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            color: #1e293b;
            font-weight: 700;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 1rem 1rem;
        }

        .table tbody td {
            padding: 1rem;
            vertical-align: middle;
            border-bottom: 1px solid #f1f5f9;
            color: #334155;
            font-size: 0.85rem;
        }

        .table tbody tr:hover {
            background: #fefce8;
            transition: background 0.2s ease;
        }

        .event-title-cell {
            font-weight: 700;
            color: #0f172a;
        }

        .badge-price {
            background: #e0e7ff;
            color: #4f46e5;
            padding: 4px 12px;
            border-radius: 30px;
            font-weight: 600;
            font-size: 0.75rem;
            display: inline-block;
        }

        .btn-view {
            background: none;
            border: 1px solid #e2e8f0;
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            color: #4f46e5;
            text-decoration: none;
            transition: all 0.2s;
        }

        .btn-view:hover {
            background: #4f46e5;
            color: white;
            border-color: #4f46e5;
        }

        .empty-state {
            text-align: center;
            padding: 3rem;
            background: white;
            border-radius: 24px;
        }

        /* Mobile Search */
        .mobile-search {
            display: none;
        }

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

            .filter-group {
                flex-direction: column;
                align-items: stretch;
            }

            .filter-label {
                margin-bottom: 0.25rem;
            }

            .filter-input {
                width: 100%;
            }

            .btn-filter,
            .btn-reset {
                width: 100%;
                text-align: center;
            }

            .mobile-search {
                display: block;
                margin-bottom: 1rem;
            }

            .desktop-search {
                display: none;
            }
        }

        @media (max-width: 768px) {
            .table thead {
                display: none;
            }

            .table tbody td {
                display: block;
                text-align: right;
                padding: 0.75rem 1rem;
                position: relative;
                border-bottom: none;
            }

            .table tbody td::before {
                content: attr(data-label);
                position: absolute;
                left: 1rem;
                font-weight: 700;
                font-size: 0.7rem;
                text-transform: uppercase;
                color: #6c757d;
            }

            .table tbody tr {
                display: block;
                margin-bottom: 1rem;
                border: 1px solid #e9ecef;
                border-radius: 16px;
                background: white;
            }

            .table tbody tr:last-child {
                margin-bottom: 0;
            }

            .events-table-container {
                background: transparent;
                border: none;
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
            <!-- Top Navigation Bar -->
            <nav class="top-nav d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-3">
                    <button id="mobileToggle" class="btn p-0 d-lg-none text-dark">
                        <i class="fas fa-bars fs-5"></i>
                    </button>
                    <div>
                        <h5 class="fw-bold text-dark mb-0">Discover Events</h5>
                        <p class="small text-secondary mb-0">Find experiences that inspire you</p>
                    </div>
                </div>

                <div class="desktop-search">
                    <form action="" method="GET" class="d-flex">
                        <div class="position-relative">
                            <i class="fas fa-search position-absolute top-50 start-0 translate-middle-y ms-3 text-secondary" style="font-size: 0.8rem;"></i>
                            <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search events..." class="form-control ps-5" style="border-radius: 40px; width: 260px;">
                        </div>
                    </form>
                </div>

                <div class="d-flex align-items-center gap-3">
                    <div class="bg-white rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 42px; height: 42px;">
                        <span class="fw-bold text-indigo-600"><?php echo substr($_SESSION['user_name'], 0, 1); ?></span>
                    </div>
                </div>
            </nav>

            <div class="p-4 p-lg-5">
                <!-- Mobile Search -->
                <div class="mobile-search">
                    <form action="" method="GET">
                        <div class="position-relative">
                            <i class="fas fa-search position-absolute top-50 start-0 translate-middle-y ms-3 text-secondary"></i>
                            <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" class="form-control ps-5" placeholder="Search events or locations...">
                        </div>
                    </form>
                </div>

                <!-- Horizontal Filter Bar -->
                <div class="filter-bar">
                    <form action="" method="GET" class="row g-3 align-items-end">
                        <div class="col-md-3">
                            <div class="filter-group">
                                <label class="filter-label">Date</label>
                                <input type="text" name="date" id="date_filter" value="<?php echo htmlspecialchars($date_filter); ?>" class="filter-input form-control" placeholder="Select date">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="filter-group">
                                <label class="filter-label">Max Price (Rs)</label>
                                <input type="number" name="price_max" value="<?php echo $price_max > 0 ? $price_max : ''; ?>" class="filter-input form-control" placeholder="Any price">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="filter-group">
                                <label class="filter-label">&nbsp;</label>
                                <div class="d-flex gap-2 w-100">
                                    <button type="submit" class="btn-filter flex-grow-1">Apply Filters</button>
                                    <a href="events.php" class="btn-reset flex-grow-1 text-center">Reset</a>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Events Table -->
                <?php if (count($events) > 0): ?>
                    <div class="events-table-container">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Event</th>
                                    <th>Date & Time</th>
                                    <th>Location</th>
                                    <th>Organizer</th>
                                    <th>Price</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($events as $event): ?>
                                    <tr>
                                        <td data-label="Event" class="event-title-cell">
                                            <?php echo htmlspecialchars($event['title']); ?>
                                        </td>
                                        <td data-label="Date & Time">
                                            <?php echo date('M d, Y', strtotime($event['event_date'])); ?><br>
                                            <small class="text-muted"><?php echo date('h:i A', strtotime($event['event_date'])); ?></small>
                                        </td>
                                        <td data-label="Location">
                                            <i class="fas fa-map-marker-alt me-1 text-muted" style="font-size: 0.7rem;"></i>
                                            <?php echo htmlspecialchars($event['location']); ?>
                                        </td>
                                        <td data-label="Organizer">
                                            <i class="fas fa-user-circle me-1 text-muted"></i>
                                            <?php echo htmlspecialchars($event['organizer_name']); ?>
                                        </td>
                                        <td data-label="Price">
                                            <span class="badge-price">
                                                <?php echo $event['min_price'] !== null ? 'Rs ' . number_format($event['min_price'], 0) : 'Free'; ?>
                                            </span>
                                        </td>
                                        <td data-label="Action">
                                            <a href="event_detail.php?id=<?php echo $event['id']; ?>" class="btn-view text-decoration-none">
                                                View <i class="fas fa-arrow-right ms-1"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-calendar-alt text-secondary mb-3" style="font-size: 3rem; opacity: 0.5;"></i>
                        <h4 class="fw-bold text-dark">No events found</h4>
                        <p class="text-secondary mb-4">We couldn't find any events matching your criteria.</p>
                        <a href="events.php" class="btn-filter text-decoration-none px-4 py-2 d-inline-block rounded-pill">Clear all filters</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script>
        // Sidebar toggle for mobile
        const mobileToggle = document.getElementById('mobileToggle');
        const sidebar = document.getElementById('sidebarWrapper');
        if (mobileToggle) {
            mobileToggle.addEventListener('click', () => {
                sidebar.classList.toggle('show');
            });
        }

        // Initialize Flatpickr for date picker
        flatpickr("#date_filter", {
            dateFormat: "Y-m-d",
            altInput: true,
            altFormat: "F j, Y",
            placeholder: "Select a date",
            allowInput: false
        });

        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', (e) => {
            if (window.innerWidth <= 992 && sidebar.classList.contains('show')) {
                if (!sidebar.contains(e.target) && e.target !== mobileToggle && !mobileToggle.contains(e.target)) {
                    sidebar.classList.remove('show');
                }
            }
        });

        // Handle window resize
        window.addEventListener('resize', () => {
            if (window.innerWidth > 992) {
                sidebar.classList.remove('show');
            }
        });
    </script>
</body>

</html>