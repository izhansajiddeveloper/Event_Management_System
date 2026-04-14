<?php
require_once '../config/db.php';
require_once '../auth/auth_check.php';

// Check if user is organizer
checkRole(['organizer']);

$organizer_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_event'])) {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $event_date = $_POST['event_date'];
    $event_time = $_POST['event_time'];
    $location = trim($_POST['location']);

    // Combine date and time
    $full_event_date = $event_date . ' ' . $event_time . ':00';

    if (empty($title) || empty($description) || empty($event_date) || empty($event_time) || empty($location)) {
        $error = "Please fill in all required fields";
    } else {
        // Insert event - NO image column
        $stmt = $pdo->prepare("INSERT INTO events (user_id, title, description, event_date, location, status) 
                               VALUES (?, ?, ?, ?, ?, 'pending')");

        if ($stmt->execute([$organizer_id, $title, $description, $full_event_date, $location])) {
            $event_id = $pdo->lastInsertId();

            // Insert tickets
            $ticket_names = $_POST['ticket_name'];
            $ticket_prices = $_POST['ticket_price'];
            $ticket_quantities = $_POST['ticket_quantity'];

            $ticket_inserted = false;
            for ($i = 0; $i < count($ticket_names); $i++) {
                if (!empty($ticket_names[$i]) && $ticket_quantities[$i] > 0) {
                    $stmt = $pdo->prepare("INSERT INTO tickets (event_id, name, price, quantity) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$event_id, $ticket_names[$i], $ticket_prices[$i], $ticket_quantities[$i]]);
                    $ticket_inserted = true;
                }
            }

            if ($ticket_inserted) {
                $success = "Event launched successfully and is pending approval!";
            } else {
                $success = "Event created! You can add tickets later from My Events page.";
            }
            $_POST = array();
        } else {
            $error = "Failed to create event. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Launch Event | EventHub</title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts: Plus Jakarta Sans -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Flatpickr -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        :root {
            --primary: #6366f1;
            --primary-dark: #4f46e5;
            --secondary: #a855f7;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --dark: #0f172a;
            --gray-100: #f8fafc;
            --gray-200: #f1f5f9;
            --gray-300: #e2e8f0;
            --gray-400: #cbd5e1;
            --gray-500: #94a3b8;
            --gray-600: #64748b;
            --gray-700: #475569;
            --gray-800: #1e293b;
            --card-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.04), 0 8px 10px -6px rgba(0, 0, 0, 0.04);
            --card-shadow-lg: 0 25px 35px -12px rgba(0, 0, 0, 0.1);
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

        /* Form Card Design */
        .form-card-modern {
            background: white;
            border-radius: 32px;
            box-shadow: var(--card-shadow);
            border: 1px solid var(--gray-200);
            transition: all 0.3s ease;
            overflow: hidden;
        }

        .form-card-modern:hover {
            box-shadow: var(--card-shadow-lg);
        }

        .card-header-premium {
            background: linear-gradient(120deg, var(--primary) 0%, var(--secondary) 100%);
            padding: 1.25rem 2rem;
            position: relative;
            overflow: hidden;
        }

        .card-header-premium::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 200px;
            height: 200px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
        }

        .form-label-modern {
            font-size: 0.7rem;
            font-weight: 800;
            color: var(--gray-500);
            text-transform: uppercase;
            letter-spacing: 0.08em;
            margin-bottom: 0.5rem;
            display: block;
        }

        .form-control-modern,
        .form-select-modern {
            border-radius: 18px;
            padding: 0.85rem 1.25rem;
            border: 1.5px solid var(--gray-200);
            background: var(--gray-100);
            font-size: 0.9rem;
            font-weight: 500;
            transition: all 0.2s ease;
            width: 100%;
        }

        .form-control-modern:focus,
        .form-select-modern:focus {
            border-color: var(--primary);
            background: white;
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.1);
            outline: none;
        }

        textarea.form-control-modern {
            resize: vertical;
        }

        /* Ticket Tier Card */
        .ticket-tier-card {
            background: var(--gray-100);
            border-radius: 24px;
            padding: 1.25rem;
            margin-bottom: 1rem;
            border: 2px solid transparent;
            transition: all 0.2s ease;
            position: relative;
        }

        .ticket-tier-card:hover {
            border-color: var(--primary);
            background: white;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }

        /* Premium Button */
        .btn-premium-gradient {
            background: linear-gradient(105deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            border: none;
            padding: 0.9rem 2rem;
            border-radius: 40px;
            font-weight: 700;
            font-size: 0.9rem;
            transition: all 0.3s ease;
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3);
        }

        .btn-premium-gradient:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 20px -8px rgba(99, 102, 241, 0.4);
            color: white;
        }

        .btn-outline-premium {
            background: transparent;
            border: 2px dashed var(--primary);
            color: var(--primary);
            padding: 0.8rem;
            border-radius: 20px;
            font-weight: 700;
            transition: all 0.2s;
            width: 100%;
        }

        .btn-outline-premium:hover {
            background: var(--primary);
            color: white;
            border-style: solid;
        }

        /* Launch Card */
        .launch-card-modern {
            background: linear-gradient(135deg, #f8fafc 0%, #eef2ff 100%);
            border-radius: 28px;
            padding: 2rem;
            text-align: center;
            border: 1px solid rgba(99, 102, 241, 0.1);
        }

        /* Alert Styles */
        .alert-modern {
            border-radius: 20px;
            border: none;
            padding: 1rem 1.5rem;
            font-weight: 500;
        }

        /* Remove button */
        .remove-ticket-btn {
            background: rgba(239, 68, 68, 0.1);
            border: none;
            width: 38px;
            height: 38px;
            border-radius: 14px;
            color: var(--danger);
            transition: all 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .remove-ticket-btn:hover {
            background: var(--danger);
            color: white;
            transform: scale(1.05);
        }

        /* Animations */
        @keyframes fadeSlideUp {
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
            animation: fadeSlideUp 0.5s ease-out;
        }

        /* Mobile Sidebar */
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

            .card-header-premium {
                padding: 1rem 1.25rem;
            }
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
                        <h5 class="fw-bold mb-0" style="letter-spacing: -0.3px;"> Create New Event</h5>
                        <p class="text-muted small fw-medium mb-0">Launch your experience in minutes</p>
                    </div>
                </div>
                <div class="d-flex gap-3 align-items-center mt-2 mt-sm-0">
                    <a href="my_events.php" class="text-secondary small fw-bold text-decoration-none px-3 py-2 rounded-3 hover-bg-light transition">
                        <i class="fas fa-arrow-left me-1"></i> Back to Events
                    </a>
                    <div class="rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 42px; height: 42px; background: linear-gradient(145deg, var(--primary), var(--secondary));">
                        <span class="text-white fw-bold"><?php echo substr($_SESSION['user_name'] ?? 'OR', 0, 2); ?></span>
                    </div>
                </div>
            </nav>

            <div class="container py-4 py-lg-5" style="max-width: 1100px;">
                <!-- Alerts -->
                <?php if ($success): ?>
                    <div class="alert alert-success alert-modern bg-success bg-opacity-10 text-success border-0 mb-4 d-flex align-items-center gap-3 animate-fade-up">
                        <i class="fas fa-check-circle fa-lg"></i>
                        <span class="fw-semibold"><?php echo $success; ?></span>
                    </div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert alert-danger alert-modern bg-danger bg-opacity-10 text-danger border-0 mb-4 d-flex align-items-center gap-3 animate-fade-up">
                        <i class="fas fa-exclamation-triangle fa-lg"></i>
                        <span class="fw-semibold"><?php echo $error; ?></span>
                    </div>
                <?php endif; ?>

                <form method="POST" id="createEventForm">
                    <!-- SECTION 1: EVENT DETAILS -->
                    <div class="form-card-modern mb-4 animate-fade-up">
                        <div class="card-header-premium d-flex align-items-center gap-2">
                            <i class="fas fa-calendar-alt fa-lg"></i>
                            <h6 class="mb-0 fw-black tracking-wide text-white">Event Information</h6>
                        </div>
                        <div class="p-4 p-lg-5">
                            <div class="mb-4">
                                <label class="form-label-modern">
                                    <i class="fas fa-heading me-1" style="color: var(--primary);"></i> Event Title
                                </label>
                                <input type="text" name="title" class="form-control-modern" placeholder="e.g., Summer Music Festival 2024" value="<?php echo isset($_POST['title']) ? htmlspecialchars($_POST['title']) : ''; ?>" required>
                            </div>

                            <div class="mb-4">
                                <label class="form-label-modern">
                                    <i class="fas fa-align-left me-1" style="color: var(--primary);"></i> Description
                                </label>
                                <textarea name="description" rows="5" class="form-control-modern" placeholder="Describe your event - what makes it special? Include schedule, highlights, and important details..." required><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                            </div>

                            <div class="row g-4">
                                <div class="col-md-4">
                                    <label class="form-label-modern">
                                        <i class="fas fa-calendar-day me-1" style="color: var(--primary);"></i> Event Date
                                    </label>
                                    <input type="text" name="event_date" id="event_date" class="form-control-modern" placeholder="Select date" value="<?php echo isset($_POST['event_date']) ? htmlspecialchars($_POST['event_date']) : ''; ?>" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label-modern">
                                        <i class="fas fa-clock me-1" style="color: var(--primary);"></i> Start Time
                                    </label>
                                    <input type="text" name="event_time" id="event_time" class="form-control-modern" placeholder="Select time" value="<?php echo isset($_POST['event_time']) ? htmlspecialchars($_POST['event_time']) : ''; ?>" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label-modern">
                                        <i class="fas fa-map-marker-alt me-1" style="color: var(--primary);"></i> Venue / Location
                                    </label>
                                    <input type="text" name="location" class="form-control-modern" placeholder="City, Venue, or Online Link" value="<?php echo isset($_POST['location']) ? htmlspecialchars($_POST['location']) : ''; ?>" required>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- SECTION 2: TICKET TIERS -->
                    <div class="form-card-modern mb-4 animate-fade-up" style="animation-delay: 0.1s;">
                        <div class="card-header-premium d-flex align-items-center gap-2">
                            <i class="fas fa-ticket-alt fa-lg"></i>
                            <h6 class="mb-0 fw-black tracking-wide text-white">Ticket Tiers</h6>
                        </div>
                        <div class="p-4 p-lg-5">
                            <div id="ticketsContainer" class="mb-4">
                                <!-- Default Ticket Tier -->
                                <div class="ticket-tier-card" id="ticketTemplate">
                                    <div class="row g-3 align-items-end">
                                        <div class="col-md-5">
                                            <label class="form-label-modern text-muted">TIER NAME</label>
                                            <input type="text" name="ticket_name[]" class="form-control-modern" placeholder="VIP, Early Bird, Standard..." required>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label-modern text-muted">PRICE ($)</label>
                                            <input type="number" name="ticket_price[]" class="form-control-modern" step="0.01" min="0" placeholder="0.00" required>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label-modern text-muted">QUANTITY</label>
                                            <input type="number" name="ticket_quantity[]" class="form-control-modern" min="1" placeholder="Available seats" required>
                                        </div>
                                        <div class="col-md-1 text-center">
                                            <button type="button" class="remove-ticket-btn" title="Remove tier">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <button type="button" id="addTicketBtn" class="btn-outline-premium">
                                <i class="fas fa-plus-circle me-2"></i> Add Another Ticket Tier
                            </button>
                            <div class="mt-3 small text-muted">
                                <i class="fas fa-info-circle"></i> At least one ticket tier is required. You can add more later.
                            </div>
                        </div>
                    </div>

                    <!-- SECTION 3: LAUNCH -->
                    <div class="form-card-modern animate-fade-up" style="animation-delay: 0.2s;">
                        <div class="card-header-premium d-flex align-items-center gap-2">
                            <i class="fas fa-rocket fa-lg"></i>
                            <h6 class="mb-0 fw-black tracking-wide text-white">Publish Event</h6>
                        </div>
                        <div class="p-4 p-lg-5">
                            <div class="launch-card-modern">
                                <div class="mb-4">
                                    <i class="fas fa-megaphone fa-4x" style="color: var(--primary); opacity: 0.6;"></i>
                                </div>
                                <h5 class="fw-bold text-gray-800 mb-2">Ready to Launch?</h5>
                                <p class="text-muted mb-4" style="max-width: 500px; margin: 0 auto;">
                                    Your event will be reviewed by our admin team before going live.<br>
                                    This ensures quality and security for all attendees.
                                </p>
                                <button type="submit" name="create_event" class="btn-premium-gradient px-5">
                                    <i class="fas fa-paper-plane me-2"></i> Submit for Review
                                </button>
                                <div class="mt-4">
                                    <span class="badge bg-light text-muted px-3 py-2 rounded-pill">
                                        <i class="fas fa-shield-alt me-1"></i> Secure & Reliable
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Initialize Flatpickr for Date
        flatpickr("#event_date", {
            dateFormat: "Y-m-d",
            minDate: "today",
            altInput: true,
            altFormat: "F j, Y",
            placeholder: "Select event date",
            theme: "light"
        });

        // Initialize Flatpickr for Time
        flatpickr("#event_time", {
            enableTime: true,
            noCalendar: true,
            dateFormat: "H:i",
            time_24hr: true,
            altInput: true,
            altFormat: "h:i K",
            placeholder: "Select start time",
            theme: "light"
        });

        // Add Ticket Tier Functionality
        const addTicketBtn = document.getElementById('addTicketBtn');
        const ticketsContainer = document.getElementById('ticketsContainer');
        const ticketTemplate = document.getElementById('ticketTemplate');

        function createTicketCard() {
            const clone = ticketTemplate.cloneNode(true);
            clone.removeAttribute('id');
            // Clear input values
            clone.querySelectorAll('input').forEach(input => input.value = '');
            // Add remove functionality
            const removeBtn = clone.querySelector('.remove-ticket-btn');
            removeBtn.onclick = function() {
                const cards = document.querySelectorAll('.ticket-tier-card:not(#ticketTemplate)');
                if (cards.length >= 1) {
                    clone.remove();
                } else {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Cannot Remove',
                        text: 'At least one ticket tier is required for your event.',
                        confirmButtonColor: '#6366f1'
                    });
                }
            };
            ticketsContainer.appendChild(clone);
            // Smooth scroll
            setTimeout(() => clone.scrollIntoView({
                behavior: 'smooth',
                block: 'center'
            }), 100);
        }

        addTicketBtn.addEventListener('click', createTicketCard);

        // Handle remove for existing default ticket (only if there are others)
        const defaultRemoveBtn = document.querySelector('#ticketTemplate .remove-ticket-btn');
        defaultRemoveBtn.onclick = function() {
            const cards = document.querySelectorAll('.ticket-tier-card:not(#ticketTemplate)');
            if (cards.length > 0) {
                document.getElementById('ticketTemplate').remove();
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Required Field',
                    text: 'You need at least one ticket tier to create an event.',
                    confirmButtonColor: '#6366f1'
                });
            }
        };

        // Mobile Sidebar Toggle
        const mobileToggle = document.getElementById('mobileToggle');
        if (mobileToggle) {
            mobileToggle.addEventListener('click', () => {
                document.getElementById('sidebarWrapper').classList.toggle('show');
            });
        }

        // Form validation before submit
        const form = document.getElementById('createEventForm');
        form.addEventListener('submit', function(e) {
            const ticketCards = document.querySelectorAll('.ticket-tier-card');
            let hasValidTicket = false;

            ticketCards.forEach(card => {
                const name = card.querySelector('input[name="ticket_name[]"]')?.value;
                const qty = card.querySelector('input[name="ticket_quantity[]"]')?.value;
                if (name && name.trim() !== '' && qty && parseInt(qty) > 0) {
                    hasValidTicket = true;
                }
            });

            if (!hasValidTicket) {
                e.preventDefault();
                Swal.fire({
                    icon: 'error',
                    title: 'Missing Ticket Tiers',
                    text: 'Please add at least one valid ticket tier with a name and quantity.',
                    confirmButtonColor: '#6366f1'
                });
            }
        });
    </script>
</body>

</html>