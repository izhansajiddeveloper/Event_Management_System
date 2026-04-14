<?php
require_once '../config/db.php';
require_once '../auth/auth_check.php';

// Check if user is admin
checkRole(['admin']);

// Handle Approve Event
if (isset($_GET['approve_id'])) {
    $event_id = $_GET['approve_id'];

    $stmt = $pdo->prepare("UPDATE events SET status = 'approved' WHERE id = ?");
    if ($stmt->execute([$event_id])) {
        $success = "Event approved successfully";
    } else {
        $error = "Failed to approve event";
    }
}

// Handle Reject Event
if (isset($_GET['reject_id'])) {
    $event_id = $_GET['reject_id'];

    $stmt = $pdo->prepare("UPDATE events SET status = 'pending' WHERE id = ?");
    if ($stmt->execute([$event_id])) {
        $success = "Event rejected and moved to pending";
    } else {
        $error = "Failed to reject event";
    }
}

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
        $stmt = $pdo->prepare("DELETE FROM events WHERE id = ?");
        if ($stmt->execute([$event_id])) {
            $success = "Event deleted successfully";
        } else {
            $error = "Failed to delete event";
        }
    }
}

// Get all events with organizer info
$stmt = $pdo->query("SELECT e.*, u.name as organizer_name, u.email as organizer_email,
                     (SELECT COUNT(*) FROM tickets WHERE event_id = e.id) as ticket_count,
                     (SELECT COUNT(*) FROM bookings WHERE event_id = e.id) as booking_count
                     FROM events e 
                     LEFT JOIN users u ON e.user_id = u.id 
                     ORDER BY 
                         CASE WHEN e.status = 'pending' THEN 0 ELSE 1 END,
                         e.created_at DESC");
$events = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$stmt = $pdo->query("SELECT COUNT(*) as total FROM events");
$totalEvents = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM events WHERE status = 'approved'");
$approvedEvents = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM events WHERE status = 'pending'");
$pendingEvents = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Events - Admin Panel</title>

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

        .event-card {
            transition: all 0.3s ease;
        }

        .event-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 30px -10px rgba(0, 0, 0, 0.15);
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
                        <h2 class="text-2xl font-bold text-gray-800">Manage Events</h2>
                        <p class="text-gray-500 text-sm">View, approve, and manage all events</p>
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
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                    <div class="bg-white rounded-2xl p-6 shadow-lg card-hover">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="text-gray-500 text-sm font-semibold mb-1">Total Events</p>
                                <h3 class="text-3xl font-bold text-gray-800"><?php echo $totalEvents; ?></h3>
                            </div>
                            <div class="w-12 h-12 bg-purple-100 rounded-xl flex items-center justify-center">
                                <i class="fas fa-calendar-alt text-purple-600 text-xl"></i>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-2xl p-6 shadow-lg card-hover">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="text-gray-500 text-sm font-semibold mb-1">Approved Events</p>
                                <h3 class="text-3xl font-bold text-green-600"><?php echo $approvedEvents; ?></h3>
                            </div>
                            <div class="w-12 h-12 bg-green-100 rounded-xl flex items-center justify-center">
                                <i class="fas fa-check-circle text-green-600 text-xl"></i>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-2xl p-6 shadow-lg card-hover">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="text-gray-500 text-sm font-semibold mb-1">Pending Events</p>
                                <h3 class="text-3xl font-bold text-yellow-600"><?php echo $pendingEvents; ?></h3>
                            </div>
                            <div class="w-12 h-12 bg-yellow-100 rounded-xl flex items-center justify-center">
                                <i class="fas fa-clock text-yellow-600 text-xl"></i>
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
                            <input type="text" id="searchInput" placeholder="Search events by title, organizer, or location..."
                                class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-purple-500">
                        </div>
                        <select id="statusFilter" class="px-4 py-2 border rounded-lg focus:outline-none focus:border-purple-500">
                            <option value="all">All Events</option>
                            <option value="approved">Approved</option>
                            <option value="pending">Pending</option>
                        </select>
                    </div>
                </div>

                <!-- Events Grid -->
                <div class="grid grid-cols-1 lg:grid-cols-2 xl:grid-cols-3 gap-6" id="eventsGrid">
                    <?php foreach ($events as $event): ?>
                        <div class="bg-white rounded-2xl shadow-lg overflow-hidden event-card"
                            data-status="<?php echo $event['status']; ?>"
                            data-title="<?php echo strtolower($event['title']); ?>"
                            data-organizer="<?php echo strtolower($event['organizer_name']); ?>"
                            data-location="<?php echo strtolower($event['location']); ?>">

                            <!-- Event Image -->
                            <div class="relative h-48 overflow-hidden">
                                <img src="https://images.unsplash.com/photo-1505236858219-8359eb29e329?w=400&h=250&fit=crop"
                                    alt="<?php echo $event['title']; ?>"
                                    class="w-full h-full object-cover">
                                <div class="absolute top-4 right-4">
                                    <span class="status-badge px-3 py-1 rounded-full text-xs font-semibold
                                    <?php echo $event['status'] == 'approved' ? 'bg-green-500 text-white' : 'bg-yellow-500 text-white'; ?>">
                                        <?php echo ucfirst($event['status']); ?>
                                    </span>
                                </div>
                                <div class="absolute bottom-4 left-4">
                                    <span class="bg-black bg-opacity-50 text-white px-2 py-1 rounded text-xs">
                                        <i class="fas fa-ticket-alt mr-1"></i> <?php echo $event['ticket_count']; ?> Ticket Types
                                    </span>
                                </div>
                            </div>

                            <!-- Event Info -->
                            <div class="p-6">
                                <h3 class="text-xl font-bold text-gray-800 mb-2"><?php echo htmlspecialchars($event['title']); ?></h3>
                                <p class="text-gray-600 text-sm mb-4 line-clamp-2"><?php echo htmlspecialchars(substr($event['description'], 0, 120)); ?>...</p>

                                <div class="space-y-2 mb-4">
                                    <div class="flex items-center text-gray-500 text-sm">
                                        <i class="fas fa-calendar mr-2 text-purple-600 w-4"></i>
                                        <span><?php echo date('F j, Y - g:i A', strtotime($event['event_date'])); ?></span>
                                    </div>
                                    <div class="flex items-center text-gray-500 text-sm">
                                        <i class="fas fa-map-marker-alt mr-2 text-purple-600 w-4"></i>
                                        <span><?php echo htmlspecialchars($event['location']); ?></span>
                                    </div>
                                    <div class="flex items-center text-gray-500 text-sm">
                                        <i class="fas fa-user mr-2 text-purple-600 w-4"></i>
                                        <span>Organizer: <?php echo htmlspecialchars($event['organizer_name']); ?></span>
                                    </div>
                                    <div class="flex items-center text-gray-500 text-sm">
                                        <i class="fas fa-shopping-cart mr-2 text-purple-600 w-4"></i>
                                        <span><?php echo $event['booking_count']; ?> Bookings</span>
                                    </div>
                                </div>

                                <div class="flex gap-2">
                                    <?php if ($event['status'] == 'pending'): ?>
                                        <button onclick="approveEvent(<?php echo $event['id']; ?>)"
                                            class="flex-1 bg-green-500 text-white px-3 py-2 rounded-lg hover:bg-green-600 transition">
                                            <i class="fas fa-check mr-1"></i> Approve
                                        </button>
                                        <button onclick="rejectEvent(<?php echo $event['id']; ?>)"
                                            class="flex-1 bg-yellow-500 text-white px-3 py-2 rounded-lg hover:bg-yellow-600 transition">
                                            <i class="fas fa-times mr-1"></i> Reject
                                        </button>
                                    <?php else: ?>
                                        <button onclick="viewEventDetails(<?php echo $event['id']; ?>)"
                                            class="flex-1 bg-blue-500 text-white px-3 py-2 rounded-lg hover:bg-blue-600 transition">
                                            <i class="fas fa-eye mr-1"></i> View Details
                                        </button>
                                    <?php endif; ?>

                                    <button onclick="confirmDelete(<?php echo $event['id']; ?>, '<?php echo addslashes($event['title']); ?>', <?php echo $event['booking_count']; ?>)"
                                        class="px-3 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 transition">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <?php if (count($events) == 0): ?>
                    <div class="text-center py-12">
                        <i class="fas fa-calendar-times text-6xl text-gray-300 mb-4"></i>
                        <h3 class="text-xl font-bold text-gray-600">No Events Found</h3>
                        <p class="text-gray-500">There are no events in the system yet.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- View Event Modal -->
    <div id="viewModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 modal-transition">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl mx-4 transform transition-all max-h-[90vh] overflow-y-auto">
            <div class="gradient-bg rounded-t-2xl p-6 sticky top-0">
                <div class="flex justify-between items-center">
                    <h3 class="text-xl font-bold text-white">
                        <i class="fas fa-calendar-alt mr-2"></i>
                        Event Details
                    </h3>
                    <button onclick="closeViewModal()" class="text-white hover:text-gray-200">
                        <i class="fas fa-times text-2xl"></i>
                    </button>
                </div>
            </div>
            <div class="p-6" id="eventDetailsContent">
                <!-- Dynamic content will be loaded here -->
            </div>
        </div>
    </div>

    <script>
        // Search and filter functionality
        function filterEvents() {
            let searchValue = document.getElementById('searchInput').value.toLowerCase();
            let statusValue = document.getElementById('statusFilter').value;
            let cards = document.querySelectorAll('#eventsGrid > div');

            cards.forEach(card => {
                let status = card.getAttribute('data-status');
                let title = card.getAttribute('data-title');
                let organizer = card.getAttribute('data-organizer');
                let location = card.getAttribute('data-location');

                let matchesStatus = (statusValue === 'all' || status === statusValue);
                let matchesSearch = (title.includes(searchValue) ||
                    organizer.includes(searchValue) ||
                    location.includes(searchValue));

                if (matchesStatus && matchesSearch) {
                    card.style.display = '';
                } else {
                    card.style.display = 'none';
                }
            });
        }

        document.getElementById('searchInput').addEventListener('keyup', filterEvents);
        document.getElementById('statusFilter').addEventListener('change', filterEvents);

        // Approve Event
        function approveEvent(eventId) {
            Swal.fire({
                title: 'Approve Event?',
                text: "This event will be visible to all users",
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, approve it!',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = `events.php?approve_id=${eventId}`;
                }
            });
        }

        // Reject Event
        function rejectEvent(eventId) {
            Swal.fire({
                title: 'Reject Event?',
                text: "This event will be moved back to pending",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ffc107',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, reject it!',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = `events.php?reject_id=${eventId}`;
                }
            });
        }

        // View Event Details
        function viewEventDetails(eventId) {
            // Fetch event details via AJAX
            fetch(`get_event.php?id=${eventId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        let event = data.event;
                        let tickets = data.tickets;

                        let ticketsHtml = '';
                        if (tickets.length > 0) {
                            ticketsHtml = '<div class="mt-4"><h4 class="font-bold text-gray-800 mb-2">Ticket Types</h4><div class="space-y-2">';
                            tickets.forEach(ticket => {
                                ticketsHtml += `
                                    <div class="flex justify-between items-center p-3 bg-gray-50 rounded-lg">
                                        <div>
                                            <span class="font-semibold">${ticket.name}</span>
                                            <span class="text-sm text-gray-500 ml-2">(Qty: ${ticket.quantity})</span>
                                        </div>
                                        <span class="font-bold text-purple-600">$${parseFloat(ticket.price).toFixed(2)}</span>
                                    </div>
                                `;
                            });
                            ticketsHtml += '</div></div>';
                        }

                        document.getElementById('eventDetailsContent').innerHTML = `
                            <div class="mb-4">
                                <img src="https://images.unsplash.com/photo-1505236858219-8359eb29e329?w=600&h=300&fit=crop" 
                                     class="w-full h-64 object-cover rounded-lg mb-4">
                                
                                <h3 class="text-2xl font-bold text-gray-800 mb-2">${event.title}</h3>
                                
                                <div class="flex items-center mb-4">
                                    <span class="px-3 py-1 rounded-full text-xs font-semibold ${event.status === 'approved' ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700'}">
                                        ${event.status.toUpperCase()}
                                    </span>
                                </div>
                                
                                <p class="text-gray-600 mb-4">${event.description}</p>
                                
                                <div class="space-y-3">
                                    <div class="flex items-center">
                                        <i class="fas fa-calendar w-6 text-purple-600"></i>
                                        <span>${new Date(event.event_date).toLocaleString()}</span>
                                    </div>
                                    <div class="flex items-center">
                                        <i class="fas fa-map-marker-alt w-6 text-purple-600"></i>
                                        <span>${event.location}</span>
                                    </div>
                                    <div class="flex items-center">
                                        <i class="fas fa-user w-6 text-purple-600"></i>
                                        <span>Organized by: ${event.organizer_name}</span>
                                    </div>
                                    <div class="flex items-center">
                                        <i class="fas fa-envelope w-6 text-purple-600"></i>
                                        <span>${event.organizer_email}</span>
                                    </div>
                                    <div class="flex items-center">
                                        <i class="fas fa-clock w-6 text-purple-600"></i>
                                        <span>Created: ${new Date(event.created_at).toLocaleDateString()}</span>
                                    </div>
                                </div>
                                
                                ${ticketsHtml}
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

        // Delete confirmation
        function confirmDelete(eventId, eventTitle, bookingCount) {
            if (bookingCount > 0) {
                Swal.fire({
                    title: 'Cannot Delete Event',
                    html: `Event "${eventTitle}" has <strong>${bookingCount} booking(s)</strong>.<br><br>Cannot delete events with existing bookings.`,
                    icon: 'warning',
                    confirmButtonColor: '#3085d6',
                    confirmButtonText: 'OK'
                });
            } else {
                Swal.fire({
                    title: 'Are you sure?',
                    text: `You are about to delete "${eventTitle}". This action cannot be undone!`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Yes, delete it!',
                    cancelButtonText: 'Cancel'
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = `events.php?delete_id=${eventId}`;
                    }
                });
            }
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