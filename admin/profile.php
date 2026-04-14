<?php
require_once '../config/db.php';
require_once '../auth/auth_check.php';

// Check if user is logged in
checkRole(['admin', 'organizer', 'user']);

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Handle Profile Update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);

    if (empty($name) || empty($email)) {
        $error = "Name and email are required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format";
    } else {
        // Check if email exists for other users
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$email, $user_id]);
        if ($stmt->rowCount() > 0) {
            $error = "Email already exists";
        } else {
            $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ? WHERE id = ?");
            if ($stmt->execute([$name, $email, $user_id])) {
                $_SESSION['user_name'] = $name;
                $_SESSION['user_email'] = $email;
                $success = "Profile updated successfully";
            } else {
                $error = "Failed to update profile";
            }
        }
    }
}

// Handle Password Update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    // Verify current password
    $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user['password'] != $current_password) {
        $error = "Current password is incorrect";
    } elseif (strlen($new_password) < 4) {
        $error = "New password must be at least 4 characters";
    } elseif ($new_password != $confirm_password) {
        $error = "New passwords do not match";
    } else {
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        if ($stmt->execute([$new_password, $user_id])) {
            $success = "Password updated successfully";
        } else {
            $error = "Failed to update password";
        }
    }
}

// Get user data
$stmt = $pdo->prepare("SELECT u.*, r.name as role_name 
                       FROM users u 
                       LEFT JOIN roles r ON u.role_id = r.id 
                       WHERE u.id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Get user statistics
$stmt = $pdo->prepare("SELECT COUNT(*) as total_bookings FROM bookings WHERE user_id = ?");
$stmt->execute([$user_id]);
$totalBookings = $stmt->fetch(PDO::FETCH_ASSOC)['total_bookings'];

// Get recent activity
$stmt = $pdo->prepare("SELECT b.*, e.title as event_title 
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
    <title>My Profile - EventHub</title>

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

        .form-input:focus {
            outline: none;
            border-color: #667eea;
            ring: 2px solid #667eea;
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
                        <h2 class="text-2xl font-bold text-gray-800">My Profile</h2>
                        <p class="text-gray-500 text-sm">Manage your account information and preferences</p>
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
                    <div class="bg-white rounded-2xl shadow-lg card-hover p-6">
                        <div class="flex justify-between items-center">
                            <div>
                                <p class="text-gray-500 text-sm mb-1">Total Bookings</p>
                                <h3 class="text-3xl font-bold text-purple-600"><?php echo $totalBookings; ?></h3>
                            </div>
                            <div class="w-12 h-12 bg-purple-100 rounded-xl flex items-center justify-center">
                                <i class="fas fa-ticket-alt text-purple-600 text-xl"></i>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-2xl shadow-lg card-hover p-6">
                        <div class="flex justify-between items-center">
                            <div>
                                <p class="text-gray-500 text-sm mb-1">Member Since</p>
                                <h3 class="text-3xl font-bold text-purple-600"><?php echo date('M Y', strtotime($user['created_at'])); ?></h3>
                            </div>
                            <div class="w-12 h-12 bg-purple-100 rounded-xl flex items-center justify-center">
                                <i class="fas fa-calendar-alt text-purple-600 text-xl"></i>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-2xl shadow-lg card-hover p-6">
                        <div class="flex justify-between items-center">
                            <div>
                                <p class="text-gray-500 text-sm mb-1">Account Role</p>
                                <h3 class="text-3xl font-bold text-purple-600"><?php echo ucfirst($user['role_name']); ?></h3>
                            </div>
                            <div class="w-12 h-12 bg-purple-100 rounded-xl flex items-center justify-center">
                                <i class="fas fa-user-tag text-purple-600 text-xl"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if ($success): ?>
                    <div class="mb-6 p-4 bg-green-50 border-l-4 border-green-500 rounded-lg">
                        <div class="flex items-center">
                            <i class="fas fa-check-circle text-green-500 mr-3"></i>
                            <span class="text-green-700"><?php echo $success; ?></span>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="mb-6 p-4 bg-red-50 border-l-4 border-red-500 rounded-lg">
                        <div class="flex items-center">
                            <i class="fas fa-exclamation-circle text-red-500 mr-3"></i>
                            <span class="text-red-700"><?php echo $error; ?></span>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                    <!-- Profile Information -->
                    <div class="bg-white rounded-2xl shadow-lg card-hover">
                        <div class="gradient-bg rounded-t-2xl p-6">
                            <h3 class="text-lg font-bold text-white">
                                <i class="fas fa-user-edit mr-2"></i>
                                Profile Information
                            </h3>
                        </div>
                        <div class="p-6">
                            <form method="POST" action="">
                                <div class="mb-4">
                                    <label class="block text-gray-700 font-semibold mb-2">
                                        <i class="fas fa-user mr-2 text-purple-600"></i>
                                        Full Name
                                    </label>
                                    <input type="text" name="name" required
                                        value="<?php echo htmlspecialchars($user['name']); ?>"
                                        class="form-input w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-purple-500">
                                </div>

                                <div class="mb-4">
                                    <label class="block text-gray-700 font-semibold mb-2">
                                        <i class="fas fa-envelope mr-2 text-purple-600"></i>
                                        Email Address
                                    </label>
                                    <input type="email" name="email" required
                                        value="<?php echo htmlspecialchars($user['email']); ?>"
                                        class="form-input w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-purple-500">
                                </div>

                                <div class="mb-6">
                                    <label class="block text-gray-700 font-semibold mb-2">
                                        <i class="fas fa-tag mr-2 text-purple-600"></i>
                                        Role
                                    </label>
                                    <input type="text" disabled
                                        value="<?php echo ucfirst($user['role_name']); ?>"
                                        class="w-full px-4 py-2 border rounded-lg bg-gray-50 text-gray-600">
                                    <p class="text-xs text-gray-400 mt-1">Role cannot be changed</p>
                                </div>

                                <button type="submit" name="update_profile"
                                    class="w-full gradient-bg text-white py-2 rounded-lg hover:shadow-lg transition">
                                    <i class="fas fa-save mr-2"></i> Update Profile
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Change Password -->
                    <div class="bg-white rounded-2xl shadow-lg card-hover">
                        <div class="gradient-bg rounded-t-2xl p-6">
                            <h3 class="text-lg font-bold text-white">
                                <i class="fas fa-lock mr-2"></i>
                                Change Password
                            </h3>
                        </div>
                        <div class="p-6">
                            <form method="POST" action="">
                                <div class="mb-4">
                                    <label class="block text-gray-700 font-semibold mb-2">
                                        <i class="fas fa-key mr-2 text-purple-600"></i>
                                        Current Password
                                    </label>
                                    <input type="password" name="current_password" required
                                        class="form-input w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-purple-500">
                                </div>

                                <div class="mb-4">
                                    <label class="block text-gray-700 font-semibold mb-2">
                                        <i class="fas fa-lock mr-2 text-purple-600"></i>
                                        New Password
                                    </label>
                                    <input type="password" name="new_password" required
                                        class="form-input w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-purple-500">
                                    <p class="text-xs text-gray-400 mt-1">Minimum 4 characters</p>
                                </div>

                                <div class="mb-6">
                                    <label class="block text-gray-700 font-semibold mb-2">
                                        <i class="fas fa-check-circle mr-2 text-purple-600"></i>
                                        Confirm New Password
                                    </label>
                                    <input type="password" name="confirm_password" required
                                        class="form-input w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-purple-500">
                                </div>

                                <button type="submit" name="update_password"
                                    class="w-full bg-amber-500 hover:bg-amber-600 text-white py-2 rounded-lg hover:shadow-lg transition">
                                    <i class="fas fa-key mr-2"></i> Change Password
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Recent Activity -->
                <div class="mt-8 bg-white rounded-2xl shadow-lg card-hover">
                    <div class="gradient-bg rounded-t-2xl p-6">
                        <h3 class="text-lg font-bold text-white">
                            <i class="fas fa-history mr-2"></i>
                            Recent Activity
                        </h3>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Event</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Amount</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Status</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Payment</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Date</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php if (count($recentBookings) > 0): ?>
                                    <?php foreach ($recentBookings as $booking): ?>
                                        <tr class="hover:bg-gray-50 transition">
                                            <td class="px-6 py-4">
                                                <div class="flex items-center">
                                                    <div class="w-10 h-10 gradient-bg rounded-full flex items-center justify-center mr-3">
                                                        <i class="fas fa-calendar-alt text-white text-sm"></i>
                                                    </div>
                                                    <div>
                                                        <p class="font-semibold text-gray-900"><?php echo htmlspecialchars($booking['event_title']); ?></p>
                                                        <p class="text-xs text-gray-500">Booking #<?php echo $booking['id']; ?></p>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 font-bold text-gray-900">$<?php echo number_format($booking['total_amount'], 2); ?></td>
                                            <td class="px-6 py-4">
                                                <span class="px-2 py-1 text-xs rounded-full <?php echo $booking['status'] == 'confirmed' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
                                                    <?php echo ucfirst($booking['status']); ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4">
                                                <span class="px-2 py-1 text-xs rounded-full <?php echo $booking['payment_status'] == 'paid' ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700'; ?>">
                                                    <?php echo ucfirst($booking['payment_status']); ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 text-gray-500 text-sm">
                                                <i class="far fa-calendar mr-1"></i>
                                                <?php echo date('M d, Y', strtotime($booking['created_at'])); ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="px-6 py-8 text-center">
                                            <i class="fas fa-inbox text-4xl text-gray-300 mb-3 block"></i>
                                            <p class="text-gray-500">No recent activity</p>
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

</body>

</html>