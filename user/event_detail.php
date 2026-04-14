<?php
require_once '../config/db.php';
require_once '../auth/auth_check.php';

if (!isset($_GET['id'])) {
    header("Location: events.php");
    exit;
}

$event_id = $_GET['id'];

// Fetch Event Details
$stmt = $pdo->prepare("SELECT e.*, u.name as organizer_name, u.email as organizer_email 
                       FROM events e 
                       JOIN users u ON e.user_id = u.id 
                       WHERE e.id = ? AND e.status = 'approved'");
$stmt->execute([$event_id]);
$event = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$event) {
    header("Location: events.php");
    exit;
}

// Fetch Ticket Tiers
$stmt = $pdo->prepare("SELECT * FROM tickets WHERE event_id = ? AND quantity > 0");
$stmt->execute([$event_id]);
$tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Check if any tickets were already purchased for this event (to show remaining)
// Assuming we'll subtract from 'quantity' in the DB when purchased, 
// or I should calculate remaining if 'quantity' is total capacity.
// For now, let's treat 'quantity' as current availability.

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($event['title']); ?> - EventHub</title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary: #6366f1;
            --secondary: #a855f7;
            --bg-main: #f8fafc;
            --card-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.04), 0 8px 10px -6px rgba(0, 0, 0, 0.04);
        }

        * {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }

        body {
            background-color: var(--bg-main);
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
            background: white;
        }

        .event-hero {
            height: 400px;
            position: relative;
            overflow: hidden;
        }

        .event-hero-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .event-overlay {
            position: absolute;
            inset: 0;
            background: linear-gradient(to top, rgba(0, 0, 0, 0.8) 0%, rgba(0, 0, 0, 0.2) 60%, transparent 100%);
        }

        .event-header-content {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            padding: 3rem;
            color: white;
        }

        .glass-card {
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: 24px;
            box-shadow: var(--card-shadow);
        }

        .info-pill {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            padding: 8px 16px;
            border-radius: 12px;
            font-size: 0.9rem;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .ticket-card {
            border: 2px solid #f1f5f9;
            border-radius: 20px;
            padding: 1.5rem;
            transition: all 0.3s ease;
            cursor: pointer;
            background: white;
        }

        .ticket-card:hover {
            border-color: var(--primary);
            background: #f5f3ff;
        }

        .ticket-card.selected {
            border-color: var(--primary);
            background: #f5f3ff;
            box-shadow: 0 10px 15px -3px rgba(99, 102, 241, 0.1);
        }

        .qty-controls {
            display: flex;
            align-items: center;
            gap: 15px;
            background: #f8fafc;
            padding: 8px 12px;
            border-radius: 12px;
        }

        .qty-btn {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            border: none;
            background: white;
            color: var(--primary);
            font-weight: 800;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
            transition: all 0.2s;
        }

        .qty-btn:hover {
            background: var(--primary);
            color: white;
        }

        .sticky-booking {
            position: sticky;
            top: 100px;
        }

        .organizer-avatar {
            width: 50px;
            height: 50px;
            border-radius: 16px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 800;
        }

        @media (max-width: 991px) {
            .event-hero {
                height: 300px;
            }

            .event-header-content {
                padding: 1.5rem;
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
            <!-- Hero Section -->
            <div class="event-hero">
                <img src="https://images.unsplash.com/photo-1540575467063-178a50c2df87?w=1600&h=800&fit=crop" class="event-hero-img" alt="">
                <div class="event-overlay"></div>
                <div class="event-header-content">
                    <div class="container">
                        <div class="flex flex-wrap gap-2 mb-4">
                            <span class="info-pill"><i class="fas fa-calendar"></i> <?php echo date('l, d F Y', strtotime($event['event_date'])); ?></span>
                            <span class="info-pill"><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($event['location']); ?></span>
                        </div>
                        <h1 class="text-4xl lg:text-6xl font-black mb-4"><?php echo htmlspecialchars($event['title']); ?></h1>
                        <div class="flex items-center gap-3">
                            <div class="organizer-avatar">
                                <?php echo substr($event['organizer_name'], 0, 2); ?>
                            </div>
                            <div>
                                <p class="text-white/60 text-xs font-bold uppercase tracking-widest mb-0">Organized by</p>
                                <p class="text-white font-bold mb-0"><?php echo htmlspecialchars($event['organizer_name']); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
                <button onclick="history.back()" class="absolute top-6 left-6 w-10 h-10 bg-white/20 backdrop-blur rounded-full flex items-center justify-center text-white hover:bg-white/40 transition z-20">
                    <i class="fas fa-arrow-left"></i>
                </button>
            </div>

            <div class="container py-12">
                <div class="row g-12">
                    <!-- Left Column: Details -->
                    <div class="col-lg-7">
                        <section class="mb-12">
                            <h4 class="font-black text-gray-800 mb-6 flex items-center gap-3">
                                <i class="fas fa-info-circle text-indigo-600"></i> About this Event
                            </h4>
                            <div class="text-gray-600 leading-relaxed text-lg whitespace-pre-line">
                                <?php echo htmlspecialchars($event['description']); ?>
                            </div>
                        </section>

                        <section class="mb-12">
                            <h4 class="font-black text-gray-800 mb-6 flex items-center gap-3">
                                <i class="fas fa-clock text-indigo-600"></i> Event Schedule
                            </h4>
                            <div class="bg-gray-50 rounded-[32px] p-8 border border-gray-100">
                                <div class="flex items-start gap-4 mb-6">
                                    <div class="bg-white w-12 h-12 rounded-2xl flex items-center justify-center shadow-sm text-indigo-600 font-black">
                                        <i class="fas fa-play"></i>
                                    </div>
                                    <div>
                                        <p class="font-bold text-gray-800 mb-0">Event Starts</p>
                                        <p class="text-gray-500 mb-0"><?php echo date('h:i A', strtotime($event['event_date'])); ?> onwards</p>
                                    </div>
                                </div>
                                <div class="flex items-start gap-4">
                                    <div class="bg-white w-12 h-12 rounded-2xl flex items-center justify-center shadow-sm text-indigo-600 font-black">
                                        <i class="fas fa-map-pin"></i>
                                    </div>
                                    <div>
                                        <p class="font-bold text-gray-800 mb-0">Venue Access</p>
                                        <p class="text-gray-500 mb-0">Entry opens 30 mins before the start time at <?php echo htmlspecialchars($event['location']); ?>.</p>
                                    </div>
                                </div>
                            </div>
                        </section>
                    </div>

                    <!-- Right Column: Booking -->
                    <div class="col-lg-5">
                        <div class="sticky-booking">
                            <div class="glass-card p-6 md:p-8">
                                <h4 class="font-black text-gray-800 mb-6">Select Tickets</h4>

                                <form action="checkout.php" method="POST" id="bookingForm">
                                    <input type="hidden" name="event_id" value="<?php echo $event_id; ?>">

                                    <div class="space-y-4 mb-8">
                                        <?php if (count($tickets) > 0): ?>
                                            <?php foreach ($tickets as $ticket): ?>
                                                <div class="ticket-card" onclick="selectTicket(<?php echo $ticket['id']; ?>)">
                                                    <div class="flex justify-between items-start mb-2">
                                                        <div>
                                                            <h6 class="font-black text-gray-800 mb-1"><?php echo htmlspecialchars($ticket['name']); ?></h6>
                                                            <p class="text-indigo-600 font-bold mb-0 text-sm">Rs <?php echo number_format($ticket['price'], 2); ?></p>
                                                        </div>
                                                        <div class="qty-controls" onclick="event.stopPropagation()">
                                                            <button type="button" class="qty-btn" onclick="updateQty(<?php echo $ticket['id']; ?>, -1, <?php echo $ticket['price']; ?>)">-</button>
                                                            <span class="font-bold w-6 text-center" id="qty-<?php echo $ticket['id']; ?>">0</span>
                                                            <button type="button" class="qty-btn" onclick="updateQty(<?php echo $ticket['id']; ?>, 1, <?php echo $ticket['price']; ?>)">+</button>
                                                            <input type="hidden" name="tickets[<?php echo $ticket['id']; ?>]" id="input-<?php echo $ticket['id']; ?>" value="0">
                                                        </div>
                                                    </div>
                                                    <p class="text-xs text-gray-400 font-medium mb-0"><?php echo $ticket['quantity']; ?> tickets remaining</p>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <div class="alert alert-warning py-4 px-6 rounded-2xl">
                                                <i class="fas fa-exclamation-triangle mr-2"></i> No tickets available for this event.
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="pt-6 border-t border-gray-100 flex justify-between items-center mb-6">
                                        <div>
                                            <p class="text-xs text-gray-400 font-bold uppercase tracking-wider mb-0">Total Amount</p>
                                            <p class="text-2xl font-black text-gray-800 mb-0">Rs <span id="totalDisplay">0.00</span></p>
                                        </div>
                                        <div class="text-right">
                                            <p class="text-xs text-gray-400 font-bold uppercase tracking-wider mb-0">Tickets</p>
                                            <p class="text-lg font-black text-indigo-600 mb-0" id="totalQtyDisplay">0</p>
                                        </div>
                                    </div>

                                    <button type="submit" id="submitBtn" class="w-full bg-indigo-600 text-white py-4 rounded-2xl font-black text-lg shadow-xl shadow-indigo-200 hover:bg-indigo-700 transition disabled:opacity-50 disabled:cursor-not-allowed" disabled>
                                        Book Tickets Now
                                    </button>
                                    <p class="text-center text-xs text-gray-400 mt-4 font-bold uppercase tracking-tight">
                                        <i class="fas fa-lock mr-1"></i> Secure Payment Processing
                                    </p>
                                </form>
                            </div>

                            <div class="mt-8 border-2 border-dashed border-gray-200 rounded-[32px] p-6 text-center">
                                <h6 class="font-bold text-gray-800 mb-1">Need Help?</h6>
                                <p class="text-xs text-gray-500 mb-0">Contact organizer at<br><span class="text-indigo-600"><?php echo $event['organizer_email']; ?></span></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let totalAmount = 0;
        let totalQty = 0;

        function updateQty(id, delta, price) {
            const qtySpan = document.getElementById(`qty-${id}`);
            const input = document.getElementById(`input-${id}`);
            let currentQty = parseInt(qtySpan.innerText);

            let newQty = currentQty + delta;
            if (newQty < 0) newQty = 0;
            // Max limit could be added here based on availability

            qtySpan.innerText = newQty;
            input.value = newQty;

            recalculate();
        }

        function recalculate() {
            totalAmount = 0;
            totalQty = 0;

            const inputs = document.querySelectorAll('input[name^="tickets"]');
            inputs.forEach(input => {
                const qty = parseInt(input.value);
                const id = input.id.split('-')[1];
                // Finding price from the button logic or data attribute
                // For simplicity, I'll just find the price text near it
                const card = input.closest('.ticket-card');
                const priceText = card.querySelector('.text-indigo-600').innerText;
                const price = parseFloat(priceText.replace('Rs ', '').replace(',', ''));

                totalAmount += qty * price;
                totalQty += qty;

                if (qty > 0) {
                    card.classList.add('selected');
                } else {
                    card.classList.remove('selected');
                }
            });

            document.getElementById('totalDisplay').innerText = totalAmount.toLocaleString(undefined, {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
            document.getElementById('totalQtyDisplay').innerText = totalQty;

            const submitBtn = document.getElementById('submitBtn');
            submitBtn.disabled = totalQty === 0;
        }

        // Sidebar logic
        const sidebar = document.getElementById('sidebarWrapper');

        function toggleSidebar() {
            sidebar.classList.toggle('show');
        }
    </script>
</body>

</html>