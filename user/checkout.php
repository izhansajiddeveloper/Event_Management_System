<?php
require_once '../config/db.php';
require_once '../auth/auth_check.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['event_id']) || !isset($_POST['tickets'])) {
    header("Location: events.php");
    exit;
}

$event_id = $_POST['event_id'];
$requested_tickets = $_POST['tickets']; // Array of ticket_id => quantity

// Fetch Event Details
$stmt = $pdo->prepare("SELECT e.*, u.name as organizer_name FROM events e JOIN users u ON e.user_id = u.id WHERE e.id = ?");
$stmt->execute([$event_id]);
$event = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$event) {
    header("Location: events.php");
    exit;
}

// Prepare order summary
$order_items = [];
$grand_total = 0;
$total_quantity = 0;

foreach ($requested_tickets as $ticket_id => $qty) {
    if ($qty > 0) {
        $stmt = $pdo->prepare("SELECT * FROM tickets WHERE id = ? AND event_id = ?");
        $stmt->execute([$ticket_id, $event_id]);
        $ticket = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($ticket) {
            $subtotal = $ticket['price'] * $qty;
            $order_items[] = [
                'id' => $ticket['id'],
                'name' => $ticket['name'],
                'price' => $ticket['price'],
                'quantity' => $qty,
                'subtotal' => $subtotal
            ];
            $grand_total += $subtotal;
            $total_quantity += $qty;
        }
    }
}

if (empty($order_items)) {
    header("Location: event_detail.php?id=" . $event_id . "&error=no_tickets");
    exit;
}

// Logic for processing final payment (Form submission to itself or another handler)
if (isset($_POST['process_payment'])) {
    $payment_method = $_POST['payment_method'];
    $user_id = $_SESSION['user_id'];
    
    try {
        $pdo->beginTransaction();
        
        // 1. Create Booking
        // payment_status: 'paid' for simulation or 'pending' for cash? 
        // User implied "MAKE PAYMENT" so let's mark as 'paid' if simulation.
        $payment_status = ($payment_method == 'cash') ? 'pending' : 'paid';
        $status = ($payment_status == 'paid') ? 'confirmed' : 'pending';
        
        $stmt = $pdo->prepare("INSERT INTO bookings (user_id, event_id, total_amount, payment_method, payment_status, status) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$user_id, $event_id, $grand_total, $payment_method, $payment_status, $status]);
        $booking_id = $pdo->lastInsertId();
        
        // 2. Create Booking Tickets & Update Inventory
        foreach ($order_items as $item) {
            // Check availability again
            $check = $pdo->prepare("SELECT quantity FROM tickets WHERE id = ? FOR UPDATE");
            $check->execute([$item['id']]);
            $current_qty = $check->fetchColumn();
            
            if ($current_qty < $item['quantity']) {
                throw new Exception("Sorry, " . $item['name'] . " tickets are sold out.");
            }
            
            // Insert junction
            $stmt = $pdo->prepare("INSERT INTO booking_details (booking_id, ticket_id, quantity, price_at_time) VALUES (?, ?, ?, ?)");
            $stmt->execute([$booking_id, $item['id'], $item['quantity'], $item['price']]);
            
            // Update inventory
            $stmt = $pdo->prepare("UPDATE tickets SET quantity = quantity - ? WHERE id = ?");
            $stmt->execute([$item['quantity'], $item['id']]);
        }
        
        $pdo->commit();
        header("Location: payment_success.php?booking_id=" . $booking_id);
        exit;
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - EventHub</title>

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
        }

        * { font-family: 'Plus Jakarta Sans', sans-serif; }
        body { background-color: var(--bg-main); }
        
        .checkout-card {
            background: white;
            border-radius: 32px;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.04);
            border: 1px solid rgba(226, 232, 240, 0.8);
        }

        .payment-option {
            border: 2px solid #f1f5f9;
            border-radius: 20px;
            padding: 1.5rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .payment-option:hover {
            border-color: var(--primary);
        }

        .payment-option.active {
            border-color: var(--primary);
            background: #f5f3ff;
        }

        .form-check-input:checked + .payment-option {
            border-color: var(--primary);
            background: #f5f3ff;
        }
    </style>
</head>

<body class="bg-gray-50 py-12">
    <div class="container" style="max-width: 900px;">
        <div class="mb-8 flex items-center justify-between">
            <button onclick="history.back()" class="text-gray-500 font-bold hover:text-indigo-600 transition">
                <i class="fas fa-arrow-left mr-2"></i> Back to Event
            </button>
            <h2 class="text-2xl font-black text-gray-800">Checkout</h2>
            <div class="w-20"></div>
        </div>

        <?php if (isset($error)): ?>
            <div class="bg-red-50 text-red-600 p-4 rounded-2xl mb-6 border border-red-100 flex items-center gap-3">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <div class="row g-8">
            <!-- Left Side: Payment Form -->
            <div class="col-lg-7">
                <div class="checkout-card p-8">
                    <h4 class="font-black text-gray-800 mb-8">Payment Method</h4>
                    
                    <form action="" method="POST" id="paymentForm">
                        <input type="hidden" name="event_id" value="<?php echo $event_id; ?>">
                        <?php foreach ($requested_tickets as $tid => $tqty): ?>
                            <input type="hidden" name="tickets[<?php echo $tid; ?>]" value="<?php echo $tqty; ?>">
                        <?php endforeach; ?>
                        
                        <div class="space-y-4 mb-8">
                            <label class="block cursor-pointer">
                                <input type="radio" name="payment_method" value="card" class="hidden" checked>
                                <div class="payment-option active" onclick="setPaymentMethod(this)">
                                    <div class="flex justify-between items-center">
                                        <div class="flex items-center gap-4">
                                            <div class="w-12 h-12 bg-indigo-50 rounded-xl flex items-center justify-center text-indigo-600">
                                                <i class="fas fa-credit-card"></i>
                                            </div>
                                            <div>
                                                <p class="font-bold text-gray-800 mb-0">Credit / Debit Card</p>
                                                <p class="text-xs text-gray-400 font-medium mb-0">Pay securely with your card</p>
                                            </div>
                                        </div>
                                        <div class="w-6 h-6 border-2 border-indigo-600 rounded-full flex items-center justify-center">
                                            <div class="w-3 h-3 bg-indigo-600 rounded-full"></div>
                                        </div>
                                    </div>
                                    
                                    <!-- Dummy Card Form -->
                                    <div class="mt-6 pt-6 border-t border-gray-100 grid grid-cols-2 gap-4">
                                        <div class="col-span-2">
                                            <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-2 block">Card Number</label>
                                            <input type="text" placeholder="XXXX XXXX XXXX XXXX" class="w-full bg-gray-50 border-0 rounded-xl px-4 py-3 focus:ring-2 focus:ring-indigo-500 transition">
                                        </div>
                                        <div>
                                            <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-2 block">Expiry</label>
                                            <input type="text" placeholder="MM/YY" class="w-full bg-gray-50 border-0 rounded-xl px-4 py-3 focus:ring-2 focus:ring-indigo-500 transition">
                                        </div>
                                        <div>
                                            <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-2 block">CVV</label>
                                            <input type="password" placeholder="***" class="w-full bg-gray-50 border-0 rounded-xl px-4 py-3 focus:ring-2 focus:ring-indigo-500 transition">
                                        </div>
                                    </div>
                                </div>
                            </label>

                            <label class="block cursor-pointer">
                                <input type="radio" name="payment_method" value="cash" class="hidden">
                                <div class="payment-option" onclick="setPaymentMethod(this)">
                                    <div class="flex justify-between items-center">
                                        <div class="flex items-center gap-4">
                                            <div class="w-12 h-12 bg-emerald-50 rounded-xl flex items-center justify-center text-emerald-600">
                                                <i class="fas fa-money-bill-wave"></i>
                                            </div>
                                            <div>
                                                <p class="font-bold text-gray-800 mb-0">Cash at Venue</p>
                                                <p class="text-xs text-gray-400 font-medium mb-0">Pay when you arrive</p>
                                            </div>
                                        </div>
                                        <div class="w-6 h-6 border-2 border-gray-200 rounded-full flex items-center justify-center check-dot">
                                            <div class="w-3 h-3 bg-indigo-600 rounded-full hidden"></div>
                                        </div>
                                    </div>
                                </div>
                            </label>
                        </div>

                        <button type="submit" name="process_payment" class="w-full bg-indigo-600 text-white py-4 rounded-2xl font-black text-lg shadow-xl shadow-indigo-200 hover:bg-indigo-700 transition">
                            Confirm and Pay Rs <?php echo number_format($grand_total, 2); ?>
                        </button>
                    </form>
                </div>
            </div>

            <!-- Right Side: Order Summary -->
            <div class="col-lg-5">
                <div class="checkout-card p-8">
                    <h5 class="font-black text-gray-800 mb-6">Order Summary</h5>
                    
                    <div class="flex items-center gap-4 mb-8">
                        <img src="https://images.unsplash.com/photo-1540575467063-178a50c2df87?w=200&h=200&fit=crop" class="w-16 h-16 rounded-2xl object-cover" alt="">
                        <div>
                            <h6 class="font-bold text-gray-800 mb-1"><?php echo htmlspecialchars($event['title']); ?></h6>
                            <p class="text-xs text-gray-400 font-medium mb-0"><i class="fas fa-calendar mr-1"></i> <?php echo date('d M, Y', strtotime($event['event_date'])); ?></p>
                        </div>
                    </div>

                    <div class="space-y-4 mb-8">
                        <?php foreach ($order_items as $item): ?>
                            <div class="flex justify-between items-center">
                                <div>
                                    <p class="font-bold text-gray-700 mb-0"><?php echo htmlspecialchars($item['name']); ?></p>
                                    <p class="text-xs text-gray-400 font-medium mb-0"><?php echo $item['quantity']; ?> x Rs <?php echo number_format($item['price'], 2); ?></p>
                                </div>
                                <p class="font-black text-gray-800">Rs <?php echo number_format($item['subtotal'], 2); ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="pt-6 border-t border-gray-100 flex justify-between items-center">
                        <span class="text-lg font-bold text-gray-400 uppercase tracking-widest text-[11px]">Grand Total</span>
                        <span class="text-2xl font-black text-indigo-600">Rs <?php echo number_format($grand_total, 2); ?></span>
                    </div>
                </div>

                <div class="mt-8 text-center px-4">
                    <p class="text-xs text-gray-400 font-medium leading-relaxed">
                        By clicking "Confirm and Pay", you agree to EventHub's Terms & Conditions. Tickets are non-refundable after purchase.
                    </p>
                </div>
            </div>
        </div>
    </div>

    <script>
        function setPaymentMethod(element) {
            // Remove active class from all options
            document.querySelectorAll('.payment-option').forEach(opt => {
                opt.classList.remove('active');
                opt.querySelector('.check-dot').style.borderColor = '#e2e8f0';
                opt.querySelector('.check-dot div').classList.add('hidden');
            });
            
            // Add active class to selected
            element.classList.add('active');
            element.querySelector('.check-dot').style.borderColor = '#6366f1';
            element.querySelector('.check-dot div').classList.remove('hidden');
            
            // Set radio button
            element.closest('label').querySelector('input[type="radio"]').checked = true;
        }
    </script>
</body>

</html>
