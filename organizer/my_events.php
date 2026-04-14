<?php
require_once '../config/db.php';
require_once '../auth/auth_check.php';

// Check if user is organizer
checkRole(['organizer']);

$organizer_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Handle Delete Event
if (isset($_GET['delete_id'])) {
    $event_id = $_GET['delete_id'];

    // Check if event has bookings
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM bookings WHERE event_id = ?");
    $stmt->execute([$event_id]);
    $bookingCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    if ($bookingCount > 0) {
        $error = "Cannot delete event because it has $bookingCount booking(s)";
    } else {
        // Delete tickets first
        $stmt = $pdo->prepare("DELETE FROM tickets WHERE event_id = ?");
        $stmt->execute([$event_id]);

        // Delete event
        $stmt = $pdo->prepare("DELETE FROM events WHERE id = ? AND user_id = ?");
        if ($stmt->execute([$event_id, $organizer_id])) {
            $success = "Event deleted successfully";
        } else {
            $error = "Failed to delete event";
        }
    }
}

// Handle Edit Event
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_event'])) {
    $event_id = $_POST['event_id'];
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $event_date = $_POST['event_date'];
    $location = trim($_POST['location']);

    if (empty($title) || empty($description) || empty($event_date) || empty($location)) {
        $error = "Please fill in all required fields";
    } else {
        $stmt = $pdo->prepare("UPDATE events SET title = ?, description = ?, event_date = ?, location = ? WHERE id = ? AND user_id = ?");
        if ($stmt->execute([$title, $description, $event_date, $location, $event_id, $organizer_id])) {
            $success = "Event updated successfully";
        } else {
            $error = "Failed to update event";
        }
    }
}

// Handle Add/Edit Ticket
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_tickets'])) {
    $event_id = $_POST['event_id'];

    // Delete existing tickets
    $stmt = $pdo->prepare("DELETE FROM tickets WHERE event_id = ?");
    $stmt->execute([$event_id]);

    // Insert new tickets
    $ticket_names = $_POST['ticket_name'];
    $ticket_prices = $_POST['ticket_price'];
    $ticket_quantities = $_POST['ticket_quantity'];

    $ticket_count = 0;
    for ($i = 0; $i < count($ticket_names); $i++) {
        if (!empty($ticket_names[$i]) && $ticket_quantities[$i] > 0) {
            $stmt = $pdo->prepare("INSERT INTO tickets (event_id, name, price, quantity) VALUES (?, ?, ?, ?)");
            $stmt->execute([$event_id, $ticket_names[$i], $ticket_prices[$i], $ticket_quantities[$i]]);
            $ticket_count++;
        }
    }

    if ($ticket_count > 0) {
        $success = "Tickets updated successfully";
    } else {
        $error = "Please add at least one ticket type";
    }
}

// Get all events by this organizer
$stmt = $pdo->prepare("SELECT e.*, 
                       (SELECT COUNT(*) FROM tickets WHERE event_id = e.id) as ticket_count,
                       (SELECT COUNT(*) FROM bookings WHERE event_id = e.id) as booking_count,
                       (SELECT SUM(total_amount) FROM bookings WHERE event_id = e.id AND payment_status = 'paid') as revenue
                       FROM events e 
                       WHERE e.user_id = ? 
                       ORDER BY e.created_at DESC");
$stmt->execute([$organizer_id]);
$events = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM events WHERE user_id = ?");
$stmt->execute([$organizer_id]);
$totalEvents = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM events WHERE user_id = ? AND status = 'approved'");
$stmt->execute([$organizer_id]);
$approvedEvents = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM events WHERE user_id = ? AND status = 'pending'");
$stmt->execute([$organizer_id]);
$pendingEvents = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $pdo->prepare("SELECT SUM(b.total_amount) as total FROM bookings b 
                       JOIN events e ON b.event_id = e.id 
                       WHERE e.user_id = ? AND b.payment_status = 'paid'");
$stmt->execute([$organizer_id]);
$totalRevenue = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

// Calculate total ticket types across all events
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM tickets t 
                       JOIN events e ON t.event_id = e.id 
                       WHERE e.user_id = ?");
$stmt->execute([$organizer_id]);
$totalTicketTypes = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>EventHub | Organizer Command Center</title>

    <!-- Bootstrap 5 CSS (Dark/Light Compatible) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts: Inter + Space Grotesk -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,600;14..32,700;14..32,800&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Flatpickr + SweetAlert2 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: #f1f5f9;
            font-family: 'Inter', sans-serif;
            overflow-x: hidden;
        }

        /* Premium gradient & glassmorphism */
        :root {
            --primary-dark: #4f46e5;
            --primary: #6366f1;
            --primary-soft: #818cf8;
            --secondary: #ec4899;
            --dark-slate: #0f172a;
            --glass-bg: rgba(255, 255, 255, 0.75);
            --border-light: rgba(203, 213, 225, 0.5);
        }

        .dashboard-wrapper {
            display: flex;
            height: 100vh;
            width: 100%;
            position: relative;
        }

        /* main scroll area */
        .main-content {
            flex: 1;
            overflow-y: auto;
            background: linear-gradient(145deg, #f8fafc 0%, #f1f5f9 100%);
        }

        /* top nav */
        .top-nav-modern {
            backdrop-filter: blur(16px);
            background: rgba(255, 255, 255, 0.85);
            border-bottom: 1px solid var(--border-light);
            position: sticky;
            top: 0;
            z-index: 100;
            padding: 0.85rem 2rem;
        }

        /* stat cards - minimal but elevated */
        .stat-glass {
            background: white;
            border-radius: 28px;
            padding: 1.4rem 1.5rem;
            border: 1px solid rgba(226, 232, 240, 0.9);
            box-shadow: 0 8px 20px -6px rgba(0, 0, 0, 0.05);
            transition: all 0.2s ease;
        }

        .stat-glass:hover {
            transform: translateY(-3px);
            box-shadow: 0 20px 25px -12px rgba(0, 0, 0, 0.1);
        }

        /* premium button */
        .btn-premium-glow {
            background: linear-gradient(105deg, #4f46e5 0%, #7c3aed 100%);
            border: none;
            color: white;
            font-weight: 600;
            padding: 0.6rem 1.5rem;
            border-radius: 40px;
            font-size: 0.9rem;
            letter-spacing: -0.2px;
            transition: all 0.3s;
            box-shadow: 0 4px 8px rgba(79, 70, 229, 0.2);
        }

        .btn-premium-glow:hover {
            transform: scale(1.02);
            background: linear-gradient(105deg, #6366f1, #8b5cf6);
            box-shadow: 0 10px 20px -5px rgba(99, 102, 241, 0.4);
            color: white;
        }

        /* Data table container (replaces cards) */
        .events-table-wrapper {
            background: white;
            border-radius: 32px;
            border: 1px solid #e9eef3;
            overflow-x: auto;
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.04);
            backdrop-filter: blur(2px);
        }

        .custom-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            font-size: 0.9rem;
        }

        .custom-table thead tr {
            background: #f9fafb;
            border-bottom: 1px solid #eef2f6;
        }

        .custom-table th {
            padding: 1.2rem 1.2rem;
            font-weight: 700;
            color: #1e293b;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            border-bottom: 1px solid #e2e8f0;
        }

        .custom-table td {
            padding: 1rem 1.2rem;
            vertical-align: middle;
            border-bottom: 1px solid #f0f2f5;
            color: #1f2937;
            font-weight: 500;
        }

        .custom-table tr:hover td {
            background-color: #fefce8;
            transition: 0.1s;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            border-radius: 40px;
            font-size: 0.7rem;
            font-weight: 800;
            background: #f1f5f9;
            color: #334155;
            width: fit-content;
        }

        .status-badge.approved {
            background: #e0f2fe;
            color: #0369a1;
        }

        .status-badge.pending {
            background: #fff3e3;
            color: #b45309;
        }

        .status-badge.rejected {
            background: #ffe4e2;
            color: #b91c1c;
        }

        .action-group {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .icon-btn {
            background: #f1f5f9;
            border: none;
            width: 34px;
            height: 34px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #475569;
            transition: 0.2s;
        }

        .icon-btn:hover {
            background: #e0e7ff;
            color: #4f46e5;
            transform: translateY(-2px);
        }

        .icon-btn.danger:hover {
            background: #fee2e2;
            color: #dc2626;
        }

        .event-title-cell {
            font-weight: 700;
            color: #0f172a;
        }

        .revenue-text {
            font-weight: 800;
            color: #059669;
        }

        .empty-state-modern {
            text-align: center;
            padding: 4rem 2rem;
            background: white;
            border-radius: 40px;
        }

        /* modal refinements */
        .modal-modern .modal-content {
            border-radius: 32px;
            border: none;
            box-shadow: 0 30px 40px -20px rgba(0, 0, 0, 0.3);
        }

        .modal-header-gradient {
            background: linear-gradient(120deg, #4f46e5, #a855f7);
            padding: 1.2rem 1.5rem;
            border-radius: 32px 32px 0 0;
        }

        @media (max-width: 992px) {

            .custom-table th,
            .custom-table td {
                padding: 0.9rem 0.8rem;
            }

            .action-group {
                gap: 4px;
            }
        }

        @media (max-width: 768px) {
            .top-nav-modern {
                padding: 0.75rem 1rem;
                flex-wrap: wrap;
            }

            .stat-glass {
                padding: 1rem;
            }
        }
    </style>
</head>

<body>
    <div class="dashboard-wrapper">
        <!-- Sidebar (imported) -->
        <div class="sidebar-wrapper" id="sidebarWrapper">
            <?php include '../includes/sidebar.php'; ?>
        </div>

        <!-- Main content: Table-centric layout -->
        <div class="main-content">
            <nav class="top-nav-modern d-flex justify-content-between align-items-center flex-wrap">
                <div class="d-flex align-items-center gap-3">
                    <button id="mobileToggle" class="d-md-none btn btn-light p-2 rounded-circle border-0 shadow-sm">
                        <i class="fas fa-bars"></i>
                    </button>
                    <div>
                        <h5 class="fw-bold mb-0" style="font-family: 'Space Grotesk', monospace; letter-spacing: -0.3px;"> My Events</h5>
                        <span class="text-muted small fw-semibold">Real-time event intelligence</span>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-3 mt-2 mt-sm-0">
                    <a href="create_event.php" class="btn-premium-glow d-flex align-items-center gap-2">
                        <i class="fas fa-plus-circle"></i> Launch Event
                    </a>
                    <div class="rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 42px; height: 42px; background: linear-gradient(145deg, #6366f1, #a855f7);">
                        <span class="text-white fw-bold"><?php echo substr($_SESSION['user_name'] ?? 'AD', 0, 2); ?></span>
                    </div>
                </div>
            </nav>

            <div class="p-4 p-xl-5">
                <!-- Flash messages with modern style -->
                <?php if (!empty($success)): ?>
                    <div class="alert alert-success border-0 rounded-4 shadow-sm d-flex align-items-center gap-3 mb-4" style="background: #e6f7ec;">
                        <i class="fas fa-check-circle fa-lg text-success"></i>
                        <div class="fw-semibold"><?php echo htmlspecialchars($success); ?></div>
                    </div>
                <?php endif; ?>
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger border-0 rounded-4 shadow-sm d-flex align-items-center gap-3 mb-4" style="background: #ffe9e9;">
                        <i class="fas fa-exclamation-triangle fa-lg text-danger"></i>
                        <div class="fw-semibold"><?php echo htmlspecialchars($error); ?></div>
                    </div>
                <?php endif; ?>

                <!-- Stats row (modernized) -->
                <div class="row g-4 mb-5">
                    <div class="col-sm-6 col-xl-3">
                        <div class="stat-glass d-flex justify-content-between align-items-center">
                            <div><span class="text-secondary text-uppercase fw-bold small">Total events</span>
                                <h2 class="fw-extrabold mt-1 mb-0"><?php echo $totalEvents; ?></h2>
                            </div>
                            <div class="rounded-circle bg-primary bg-opacity-10 p-3"><i class="fas fa-calendar-week fa-xl text-primary"></i></div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <div class="stat-glass d-flex justify-content-between align-items-center">
                            <div><span class="text-secondary text-uppercase fw-bold small">Approved</span>
                                <h2 class="fw-extrabold mt-1 mb-0 text-emerald-600"><?php echo $approvedEvents; ?></h2>
                            </div>
                            <div class="rounded-circle bg-success bg-opacity-10 p-3"><i class="fas fa-check-double fa-xl text-success"></i></div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <div class="stat-glass d-flex justify-content-between align-items-center">
                            <div><span class="text-secondary text-uppercase fw-bold small">Ticket tiers</span>
                                <h2 class="fw-extrabold mt-1 mb-0"><?php echo $totalTicketTypes; ?></h2>
                            </div>
                            <div class="rounded-circle bg-warning bg-opacity-10 p-3"><i class="fas fa-ticket-alt fa-xl text-warning"></i></div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <div class="stat-glass d-flex justify-content-between align-items-center">
                            <div><span class="text-secondary text-uppercase fw-bold small">Revenue (paid)</span>
                                <h2 class="fw-extrabold mt-1 mb-0 text-purple-700">Rs<?php echo number_format($totalRevenue, 0); ?></h2>
                            </div>
                            <div class="rounded-circle bg-purple bg-opacity-10 p-3"><i class="fas fa-chart-line fa-xl text-purple"></i></div>
                        </div>
                    </div>
                </div>

                <!-- TABLE VIEW: replace old card grid -->
                <?php if (count($events) > 0): ?>
                    <div class="events-table-wrapper">
                        <table class="custom-table">
                            <thead>
                                <tr>
                                    <th>Event Title</th>
                                    <th>Date & Time</th>
                                    <th>Location</th>
                                    <th>Status</th>
                                    <th>Bookings</th>
                                    <th>Ticket Types</th>
                                    <th>Revenue</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($events as $event): ?>
                                    <tr>
                                        <td class="event-title-cell">
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="badge bg-light rounded-circle p-2" style="width:32px;height:32px; background:#eef2ff !important;"><i class="fas fa-calendar-alt text-primary"></i></span>
                                                <?php echo htmlspecialchars($event['title']); ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="d-flex flex-column">
                                                <span class="fw-semibold"><?php echo date('M d, Y', strtotime($event['event_date'])); ?></span>
                                                <small class="text-muted"><?php echo date('h:i A', strtotime($event['event_date'])); ?></small>
                                            </div>
                                        </td>
                                        <td><i class="fas fa-map-pin text-muted me-1"></i> <?php echo htmlspecialchars($event['location']); ?></td>
                                        <td>
                                            <span class="status-badge <?php echo $event['status']; ?>">
                                                <i class="fas <?php echo $event['status'] == 'approved' ? 'fa-check-circle' : ($event['status'] == 'pending' ? 'fa-clock' : 'fa-times-circle'); ?>"></i>
                                                <?php echo ucfirst($event['status']); ?>
                                            </span>
                                        </td>
                                        <td class="fw-bold"><?php echo $event['booking_count']; ?></td>
                                        <td><?php echo $event['ticket_count']; ?></td>
                                        <td class="revenue-text">Rs<?php echo number_format($event['revenue'] ?? 0, 0); ?></td>
                                        <td class="text-end">
                                            <div class="action-group justify-content-end">
                                                <button onclick="openEditModal(<?php echo $event['id']; ?>)" class="icon-btn" title="Edit Event"><i class="fas fa-pen"></i></button>
                                                <button onclick="openTicketModal(<?php echo $event['id']; ?>)" class="icon-btn" title="Ticket tiers"><i class="fas fa-tags"></i></button>
                                                <button onclick="confirmDelete(<?php echo $event['id']; ?>, '<?php echo addslashes($event['title']); ?>', <?php echo $event['booking_count']; ?>)" class="icon-btn danger" title="Delete"><i class="fas fa-trash-alt"></i></button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-4 text-muted small text-center d-flex justify-content-between align-items-center">
                        <span><i class="far fa-eye"></i> Showing <?php echo count($events); ?> active experiences</span>
                        <span><i class="fas fa-chart-simple"></i> Manage tiers & track revenue from table</span>
                    </div>
                <?php else: ?>
                    <div class="empty-state-modern shadow-sm text-center">
                        <div class="bg-light rounded-circle mx-auto d-flex align-items-center justify-content-center mb-4" style="width: 90px; height: 90px;">
                            <i class="fas fa-calendar-slash fa-3x text-secondary"></i>
                        </div>
                        <h4 class="fw-bold">No events published yet</h4>
                        <p class="text-muted mb-4">Your event portfolio is empty. Start by creating your first experience.</p>
                        <a href="create_event.php" class="btn-premium-glow px-4"><i class="fas fa-sparkle me-2"></i>Create first event</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Edit Event Modal (refined) -->
    <div class="modal fade modal-modern" id="editEventModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header-gradient text-white d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0"><i class="fas fa-pen-fancy me-2"></i>Edit Experience</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="p-4">
                        <input type="hidden" name="event_id" id="edit_event_id">
                        <div class="mb-3"><label class="fw-semibold small text-secondary">Title</label><input type="text" name="title" id="edit_title" class="form-control rounded-3" required></div>
                        <div class="mb-3"><label class="fw-semibold small text-secondary">Description</label><textarea name="description" id="edit_description" rows="3" class="form-control rounded-3" required></textarea></div>
                        <div class="row g-3 mb-3">
                            <div class="col-6"><label class="fw-semibold small text-secondary">Event DateTime</label><input type="text" name="event_date" id="edit_event_date" class="form-control rounded-3" required></div>
                            <div class="col-6"><label class="fw-semibold small text-secondary">Location</label><input type="text" name="location" id="edit_location" class="form-control rounded-3" required></div>
                        </div>
                        <button type="submit" name="edit_event" class="btn-premium-glow w-100 mt-2">Update Event</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Ticket Management Modal (with dynamic tiers) -->
    <div class="modal fade modal-modern" id="ticketModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header-gradient text-white d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0"><i class="fas fa-layer-group me-2"></i>Ticket Architecture</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="p-4">
                        <input type="hidden" name="event_id" id="ticket_event_id">
                        <div id="ticketsModalContainer" class="mb-4" style="max-height: 420px; overflow-y: auto;"></div>
                        <div class="d-flex gap-3 flex-wrap">
                            <button type="button" id="addTicketModalBtn" class="btn btn-light border-2 border-dashed rounded-4 py-2 flex-grow-1" style="border:2px dashed #cbd5e1;"><i class="fas fa-plus-circle me-1"></i> Add ticket tier</button>
                            <button type="submit" name="save_tickets" class="btn-premium-glow px-4">💾 Save all tiers</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Ticket Row Template (modern) -->
    <template id="ticketModalTemplate">
        <div class="ticket-tier-card mb-3 p-3 bg-light rounded-4 shadow-sm border-0">
            <div class="row g-3 align-items-center">
                <div class="col-md-5"><input type="text" name="ticket_name[]" class="form-control" placeholder="e.g., VIP, General" required></div>
                <div class="col-md-3"><input type="number" step="0.01" name="ticket_price[]" class="form-control" placeholder="Price $" required></div>
                <div class="col-md-2"><input type="number" name="ticket_quantity[]" class="form-control" placeholder="Capacity" required></div>
                <div class="col-md-2 text-end"><button type="button" class="btn btn-sm btn-outline-danger rounded-3 removeTicketModalBtn"><i class="fas fa-trash-can"></i></button></div>
            </div>
        </div>
    </template>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let editPickerInstance = null;

        // Sidebar toggle for mobile
        const mobileBtn = document.getElementById('mobileToggle');
        if (mobileBtn) {
            mobileBtn.addEventListener('click', () => {
                document.getElementById('sidebarWrapper').classList.toggle('show');
            });
        }

        // EDIT MODAL: fetch event data
        function openEditModal(eventId) {
            fetch(`get_event_data.php?id=${eventId}`)
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('edit_event_id').value = data.event.id;
                        document.getElementById('edit_title').value = data.event.title;
                        document.getElementById('edit_description').value = data.event.description;
                        document.getElementById('edit_location').value = data.event.location;
                        if (editPickerInstance) editPickerInstance.destroy();
                        editPickerInstance = flatpickr("#edit_event_date", {
                            enableTime: true,
                            dateFormat: "Y-m-d H:i:S",
                            defaultDate: data.event.event_date,
                            time_24hr: false
                        });
                        new bootstrap.Modal(document.getElementById('editEventModal')).show();
                    } else {
                        Swal.fire('Error', 'Could not fetch event details', 'error');
                    }
                }).catch(() => Swal.fire('Network error', 'Unable to load event', 'error'));
        }

        // TICKET MODAL logic with dynamic rows
        function openTicketModal(eventId) {
            document.getElementById('ticket_event_id').value = eventId;
            fetch(`get_event_data.php?id=${eventId}`)
                .then(res => res.json())
                .then(data => {
                    const container = document.getElementById('ticketsModalContainer');
                    container.innerHTML = '';
                    if (data.tickets && data.tickets.length > 0) {
                        data.tickets.forEach(ticket => addTicketRowToModal(ticket.name, ticket.price, ticket.quantity));
                    } else {
                        addTicketRowToModal('', '', '');
                    }
                    new bootstrap.Modal(document.getElementById('ticketModal')).show();
                }).catch(() => Swal.fire('Warning', 'Could not load ticket data', 'info'));
        }

        function addTicketRowToModal(name = '', price = '', qty = '') {
            const template = document.getElementById('ticketModalTemplate');
            const clone = template.content.cloneNode(true);
            const inputs = clone.querySelectorAll('input');
            if (inputs[0]) inputs[0].value = name;
            if (inputs[1]) inputs[1].value = price;
            if (inputs[2]) inputs[2].value = qty;
            const removeBtn = clone.querySelector('.removeTicketModalBtn');
            if (removeBtn) {
                removeBtn.addEventListener('click', function(e) {
                    const card = this.closest('.ticket-tier-card');
                    const allCards = document.querySelectorAll('#ticketsModalContainer .ticket-tier-card');
                    if (allCards.length > 1) {
                        card.remove();
                    } else {
                        Swal.fire('Minimum required', 'At least one ticket type is mandatory', 'warning');
                    }
                });
            }
            document.getElementById('ticketsModalContainer').appendChild(clone);
        }

        document.getElementById('addTicketModalBtn')?.addEventListener('click', () => {
            addTicketRowToModal('', '', '');
        });

        // DELETE confirmation with style (SweetAlert2)
        function confirmDelete(id, title, bookingCount) {
            if (bookingCount > 0) {
                Swal.fire({
                    icon: 'error',
                    title: 'Cannot delete event',
                    text: `"${title}" has ${bookingCount} confirmed booking(s). Refund or manage bookings first.`,
                    background: '#fff',
                    confirmButtonColor: '#dc2626'
                });
                return;
            }
            Swal.fire({
                title: 'Permanently archive?',
                html: `You are about to delete <strong>${escapeHtml(title)}</strong>. This action is irreversible.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#f43f5e',
                confirmButtonText: 'Yes, delete event',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = `my_events.php?delete_id=${id}`;
                }
            });
        }

        // view details placeholder (optional interactive)
        function viewEventDetails(id) {
            Swal.fire({
                title: '✨ Event Insights',
                html: `Detailed analytics dashboard coming in v2.0. Event ID: ${id}`,
                icon: 'info',
                confirmButtonText: 'Got it'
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

        // Fix any missing click for event details - not necessary but added for consistency
        window.viewEventDetails = viewEventDetails;
    </script>
</body>

</html>