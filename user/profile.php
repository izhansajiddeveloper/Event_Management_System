<?php
require_once '../config/db.php';
require_once '../auth/auth_check.php';

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Fetch User Details
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Handle Profile Update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    
    if (empty($name) || empty($email)) {
        $error = "Please fill in all fields";
    } else {
        $upd = $pdo->prepare("UPDATE users SET name = ?, email = ? WHERE id = ?");
        if ($upd->execute([$name, $email, $user_id])) {
            $_SESSION['user_name'] = $name;
            $success = "Profile updated successfully";
            // Refresh user data
            $user['name'] = $name;
            $user['email'] = $email;
        } else {
            $error = "Update failed";
        }
    }
}

// Handle Password Change
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    $current_pass = $_POST['current_password'];
    $new_pass = $_POST['new_password'];
    $confirm_pass = $_POST['confirm_password'];
    
    // Check if current password matches (plain text as per current system)
    if ($current_pass !== $user['password']) {
        $error = "Current password is incorrect";
    } elseif (strlen($new_pass) < 4) {
        $error = "New password must be at least 4 characters";
    } elseif ($new_pass !== $confirm_pass) {
        $error = "Passwords do not match";
    } else {
        $upd = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        if ($upd->execute([$new_pass, $user_id])) {
            $success = "Password changed successfully";
            $user['password'] = $new_pass;
        } else {
            $error = "Password update failed";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - EventHub</title>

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

        * { font-family: 'Plus Jakarta Sans', sans-serif; }
        body { background-color: var(--bg-main); overflow: hidden; }

        .dashboard-wrapper { display: flex; height: 100vh; width: 100%; }
        .main-content { 
            flex: 1; 
            overflow-y: auto; 
            background: radial-gradient(circle at top right, rgba(99, 102, 241, 0.05), transparent);
        }

        .top-nav {
            backdrop-filter: blur(12px);
            background: rgba(255, 255, 255, 0.8);
            border-bottom: 1px solid rgba(226, 232, 240, 0.8);
            position: sticky;
            top: 0;
            z-index: 50;
        }

        .profile-card {
            background: white;
            border-radius: 32px;
            border: 1px solid rgba(226, 232, 240, 0.8);
            box-shadow: var(--card-shadow);
            overflow: hidden;
        }

        .profile-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            padding: 3rem;
            color: white;
            text-align: center;
        }

        .avatar-large {
            width: 120px;
            height: 120px;
            background: white;
            border-radius: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto -60px;
            box-shadow: 0 15px 30px rgba(0,0,0,0.1);
            position: relative;
            z-index: 10;
            color: var(--primary);
            font-size: 3rem;
            font-weight: 800;
        }

        .form-label {
            font-size: 0.75rem;
            font-weight: 800;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 0.75rem;
        }

        .form-control {
            border-radius: 16px;
            padding: 12px 16px;
            border: 1.5px solid #f1f5f9;
            background: #f8fafc;
            font-weight: 500;
            transition: all 0.2s;
        }

        .form-control:focus {
            background: white;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.1);
        }

        .btn-update {
            background: var(--primary);
            color: white;
            border: none;
            padding: 14px;
            border-radius: 16px;
            font-weight: 800;
            width: 100%;
            transition: all 0.3s ease;
        }

        .btn-update:hover {
            background: var(--secondary);
            transform: translateY(-2px);
            box-shadow: 0 10px 20px -5px rgba(99, 102, 241, 0.4);
        }

        @media (max-width: 768px) {
            .sidebar-wrapper {
                position: fixed;
                left: -280px;
                transition: left 0.3s ease;
                z-index: 1000;
                height: 100vh;
            }
            .sidebar-wrapper.show { left: 0; }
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
            <nav class="top-nav px-6 py-4 flex justify-between items-center">
                <div class="flex items-center gap-4">
                    <button id="mobileToggle" class="md:hidden text-gray-600">
                        <i class="fas fa-bars text-xl"></i>
                    </button>
                    <div>
                        <h5 class="font-extrabold text-gray-800 mb-0">My Profile</h5>
                        <p class="text-xs text-gray-500 font-medium">Manage your personal information</p>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <div class="h-10 w-10 bg-indigo-100 rounded-full flex items-center justify-center shadow-sm">
                        <span class="text-indigo-600 font-bold"><?php echo substr($_SESSION['user_name'], 0, 1); ?></span>
                    </div>
                </div>
            </nav>

            <div class="p-6 md:p-8">
                <!-- Status Alerts -->
                <?php if ($success): ?>
                    <div class="bg-emerald-50 text-emerald-700 p-4 rounded-2xl mb-8 border border-emerald-100 flex items-center gap-3">
                        <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                    </div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="bg-rose-50 text-rose-700 p-4 rounded-2xl mb-8 border border-rose-100 flex items-center gap-3">
                        <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <div class="row g-8">
                    <div class="col-lg-12 mb-12">
                        <div class="profile-card">
                            <div class="profile-header">
                                <h1 class="text-3xl font-black mb-2"><?php echo htmlspecialchars($user['name']); ?></h1>
                                <p class="text-indigo-100 opacity-80 mb-0"><?php echo htmlspecialchars($user['email']); ?></p>
                            </div>
                            <div class="avatar-large">
                                <?php echo substr($user['name'], 0, 1); ?>
                            </div>
                            
                            <div class="p-8 pt-20">
                                <div class="row g-8">
                                    <!-- Profile Settings -->
                                    <div class="col-md-6 border-e md:pe-8">
                                        <h5 class="font-black text-gray-800 mb-8"><i class="fas fa-user-edit mr-3 text-indigo-500"></i> Profile Info</h5>
                                        <form action="" method="POST">
                                            <div class="mb-4">
                                                <label class="form-label">Full Name</label>
                                                <input type="text" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" class="form-control" placeholder="Your name">
                                            </div>
                                            <div class="mb-6">
                                                <label class="form-label">Email Address</label>
                                                <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" class="form-control" placeholder="your@email.com">
                                            </div>
                                            <button type="submit" name="update_profile" class="btn-update">Update Profile</button>
                                        </form>
                                    </div>

                                    <!-- Security Settings -->
                                    <div class="col-md-6 md:ps-8">
                                        <h5 class="font-black text-gray-800 mb-8"><i class="fas fa-shield-alt mr-3 text-indigo-500"></i> Security</h5>
                                        <form action="" method="POST">
                                            <div class="mb-4">
                                                <label class="form-label">Current Password</label>
                                                <input type="text" name="current_password" value="<?php echo htmlspecialchars($user['password']); ?>" class="form-control" placeholder="••••••••">
                                            </div>
                                            <div class="row g-4 mb-6">
                                                <div class="col-6">
                                                    <label class="form-label">New Password</label>
                                                    <input type="password" name="new_password" class="form-control" placeholder="New pass">
                                                </div>
                                                <div class="col-6">
                                                    <label class="form-label">Confirm New</label>
                                                    <input type="password" name="confirm_password" class="form-control" placeholder="Confirm">
                                                </div>
                                            </div>
                                            <button type="submit" name="change_password" class="btn-update bg-gray-800 hover:bg-black">Change Password</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Sidebar Toggle
        const mobileToggle = document.getElementById('mobileToggle');
        const sidebar = document.getElementById('sidebarWrapper');
        mobileToggle.addEventListener('click', () => {
            sidebar.classList.toggle('show');
        });
    </script>
</body>

</html>
