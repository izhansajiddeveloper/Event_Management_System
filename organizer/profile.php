<?php
require_once '../config/db.php';
require_once '../auth/auth_check.php';

// Check if user is logged in
checkRole(['organizer']);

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

// Get organizer statistics
$stmt = $pdo->prepare("SELECT COUNT(*) as total_events FROM events WHERE user_id = ?");
$stmt->execute([$user_id]);
$totalEvents = $stmt->fetch(PDO::FETCH_ASSOC)['total_events'];

$stmt = $pdo->prepare("SELECT COUNT(b.id) as total_bookings FROM bookings b 
                       JOIN events e ON b.event_id = e.id 
                       WHERE e.user_id = ?");
$stmt->execute([$user_id]);
$totalBookings = $stmt->fetch(PDO::FETCH_ASSOC)['total_bookings'];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Organizer Profile - EventHub</title>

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
            --accent: #f43f5e;
            --bg-main: #f8fafc;
            --glass: rgba(255, 255, 255, 0.7);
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
            position: relative;
            background: radial-gradient(circle at top right, rgba(99, 102, 241, 0.05), transparent),
                        radial-gradient(circle at bottom left, rgba(168, 85, 247, 0.05), transparent);
        }

        .top-nav {
            backdrop-filter: blur(12px);
            background: var(--glass);
            border-bottom: 1px solid rgba(226, 232, 240, 0.8);
            position: sticky;
            top: 0;
            z-index: 50;
        }

        .profile-card {
            background: white;
            border-radius: 24px;
            box-shadow: var(--card-shadow);
            overflow: hidden;
        }

        .gradient-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            padding: 2rem;
            color: white;
        }

        .stat-badge {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(4px);
            padding: 0.5rem 1rem;
            border-radius: 12px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .form-control {
            border-radius: 12px;
            padding: 0.75rem 1rem;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
        }

        .form-control:focus {
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.1);
            border-color: var(--primary);
        }

        .btn-update {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 12px;
            font-weight: 700;
            transition: all 0.3s ease;
        }

        .btn-update:hover {
            transform: scale(1.02);
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3);
            color: white;
        }

        /* Sidebar Responsive */
        @media (max-width: 768px) {
            .sidebar-wrapper {
                position: fixed;
                left: -280px;
                transition: left 0.3s ease;
                z-index: 1000;
            }
            .sidebar-wrapper.show {
                left: 0;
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
            <!-- Top Navigation -->
            <nav class="top-nav px-6 py-3 flex justify-between items-center">
                <div class="flex items-center gap-4">
                    <button id="mobileToggle" class="md:hidden text-gray-600">
                        <i class="fas fa-bars text-xl"></i>
                    </button>
                    <div>
                        <h5 class="font-extrabold text-gray-800 mb-0">My Profile</h5>
                        <p class="text-xs text-gray-500 font-medium">Manage your organizer profile</p>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <div class="h-10 w-10 bg-indigo-100 rounded-full flex items-center justify-center">
                        <span class="text-indigo-600 font-bold"><?php echo substr($user['name'], 0, 2); ?></span>
                    </div>
                </div>
            </nav>

            <div class="p-6">
                <!-- Status Messages -->
                <?php if ($success): ?>
                    <div class="bg-emerald-100 border-l-4 border-emerald-500 text-emerald-700 p-4 rounded-lg mb-6 flex items-center shadow-sm">
                        <i class="fas fa-check-circle mr-3"></i> <?php echo $success; ?>
                    </div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="bg-rose-100 border-l-4 border-rose-500 text-rose-700 p-4 rounded-lg mb-6 flex items-center shadow-sm">
                        <i class="fas fa-exclamation-circle mr-3"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <div class="row g-6">
                    <!-- Profile Info Column -->
                    <div class="col-lg-8">
                        <div class="profile-card">
                            <div class="gradient-header">
                                <div class="flex items-center gap-6">
                                    <div class="h-24 w-24 bg-white/20 backdrop-blur-md rounded-3xl flex items-center justify-center border border-white/30">
                                        <i class="fas fa-user-circle text-4xl"></i>
                                    </div>
                                    <div>
                                        <h3 class="text-2xl font-black mb-1"><?php echo htmlspecialchars($user['name']); ?></h3>
                                        <div class="flex gap-3 mt-2">
                                            <span class="stat-badge"><i class="fas fa-calendar mr-2"></i><?php echo $totalEvents; ?> Events</span>
                                            <span class="stat-badge"><i class="fas fa-ticket-alt mr-2"></i><?php echo $totalBookings; ?> Bookings</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="p-8">
                                <h5 class="font-bold text-gray-800 mb-6">Personal Details</h5>
                                <form method="POST">
                                    <div class="row g-4">
                                        <div class="col-md-6">
                                            <label class="form-label font-bold text-gray-600 text-sm small">FULL NAME</label>
                                            <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label font-bold text-gray-600 text-sm small">EMAIL ADDRESS</label>
                                            <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                        </div>
                                        <div class="col-12 mt-4">
                                            <button type="submit" name="update_profile" class="btn-update">
                                                Update Information
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Security Column -->
                    <div class="col-lg-4">
                        <div class="profile-card">
                            <div class="p-6 border-b bg-gray-50/50">
                                <h5 class="font-bold text-gray-800 mb-0"><i class="fas fa-shield-alt mr-2 text-indigo-500"></i> Security</h5>
                            </div>
                            <div class="p-6">
                                <form method="POST">
                                    <div class="mb-4">
                                        <label class="form-label font-bold text-gray-600 text-sm small">CURRENT PASSWORD</label>
                                        <input type="text" name="current_password" class="form-control" value="<?php echo htmlspecialchars($user['password']); ?>" required>
                                    </div>
                                    <div class="mb-4">
                                        <label class="form-label font-bold text-gray-600 text-sm small">NEW PASSWORD</label>
                                        <input type="password" name="new_password" class="form-control" required>
                                    </div>
                                    <div class="mb-4">
                                        <label class="form-label font-bold text-gray-600 text-sm small">CONFIRM NEW PASSWORD</label>
                                        <input type="password" name="confirm_password" class="form-control" required>
                                    </div>
                                    <button type="submit" name="update_password" class="btn-update w-full" style="background: #1f2937;">
                                        Change Password
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const mobileToggle = document.getElementById('mobileToggle');
        const sidebar = document.getElementById('sidebarWrapper');
        mobileToggle.addEventListener('click', () => sidebar.classList.toggle('show'));
    </script>
</body>

</html>
