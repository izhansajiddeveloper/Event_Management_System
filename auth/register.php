<?php
require_once '../config/db.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: " . BASE_URL);
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Validation
    if (empty($name) || empty($email) || empty($password)) {
        $error = "Please fill in all fields";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address";
    } elseif (strlen($password) < 4) {
        $error = "Password must be at least 4 characters";
    } elseif ($password != $confirm_password) {
        $error = "Passwords do not match";
    } else {
        // Check if email already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->rowCount() > 0) {
            $error = "Email already registered";
        } else {
            // Get default role for users (regular user)
            $stmt = $pdo->prepare("SELECT id FROM roles WHERE name = 'user'");
            $stmt->execute();
            $role = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$role) {
                // Insert user role if not exists
                $stmt = $pdo->prepare("INSERT INTO roles (name) VALUES ('user')");
                $stmt->execute();
                $role_id = $pdo->lastInsertId();
            } else {
                $role_id = $role['id'];
            }

            // Insert new user with plain password
            $stmt = $pdo->prepare("INSERT INTO users (role_id, name, email, password) VALUES (?, ?, ?, ?)");
            if ($stmt->execute([$role_id, $name, $email, $password])) {
                // Automatically redirect to login page after registration
                header("Location: login.php?msg=" . urlencode("Registration successful! Please login to continue."));
                exit();
            } else {
                $error = "Registration failed. Please try again.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - EventHub</title>

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <style>
        * {
            font-family: 'Inter', sans-serif;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
            }

            to {
                opacity: 1;
            }
        }

        .animate-slide-up {
            animation: slideUp 0.6s ease-out;
        }

        .animate-fade-in {
            animation: fadeIn 0.8s ease-out;
        }

        .gradient-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        .gradient-text {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .input-focus:focus {
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
            border-color: #667eea;
        }
    </style>
</head>

<body class="gradient-bg min-h-screen flex items-center justify-center p-4">

    <div class="absolute inset-0 overflow-hidden">
        <div class="absolute top-20 left-10 w-72 h-72 bg-white rounded-full mix-blend-overlay filter blur-3xl opacity-10 animate-pulse"></div>
        <div class="absolute bottom-20 right-10 w-96 h-96 bg-white rounded-full mix-blend-overlay filter blur-3xl opacity-10 animate-pulse" style="animation-delay: 1s;"></div>
    </div>

    <div class="relative z-10 w-full max-w-md animate-slide-up">
        <!-- Logo/Brand -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-20 h-20 bg-white rounded-2xl shadow-2xl mb-4">
                <i class="fas fa-calendar-alt text-4xl gradient-text"></i>
            </div>
            <h1 class="text-4xl font-bold text-white mb-2">Join EventHub</h1>
            <p class="text-white/80">Create your free account today</p>
        </div>

        <!-- Register Card -->
        <div class="bg-white rounded-3xl shadow-2xl p-8">
            <?php if ($error): ?>
                <div class="mb-6 p-4 bg-red-50 border-l-4 border-red-500 rounded-lg animate-fade-in">
                    <div class="flex items-center">
                        <i class="fas fa-exclamation-circle text-red-500 mr-3"></i>
                        <span class="text-red-700"><?php echo $error; ?></span>
                    </div>
                </div>
            <?php endif; ?>


            <form method="POST" action="">
                <div class="mb-4">
                    <label class="block text-gray-700 font-semibold mb-2">
                        <i class="fas fa-user mr-2 text-purple-600"></i>
                        Full Name
                    </label>
                    <input type="text"
                        name="name"
                        value="<?php echo isset($name) ? htmlspecialchars($name) : ''; ?>"
                        required
                        class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none input-focus transition"
                        placeholder="John Doe">
                </div>

                <div class="mb-4">
                    <label class="block text-gray-700 font-semibold mb-2">
                        <i class="fas fa-envelope mr-2 text-purple-600"></i>
                        Email Address
                    </label>
                    <input type="email"
                        name="email"
                        value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>"
                        required
                        class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none input-focus transition"
                        placeholder="you@example.com">
                </div>

                <div class="mb-4">
                    <label class="block text-gray-700 font-semibold mb-2">
                        <i class="fas fa-lock mr-2 text-purple-600"></i>
                        Password
                    </label>
                    <input type="password"
                        name="password"
                        required
                        class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none input-focus transition"
                        placeholder="Create a password (min 4 characters)">
                </div>

                <div class="mb-6">
                    <label class="block text-gray-700 font-semibold mb-2">
                        <i class="fas fa-check-circle mr-2 text-purple-600"></i>
                        Confirm Password
                    </label>
                    <input type="password"
                        name="confirm_password"
                        required
                        class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none input-focus transition"
                        placeholder="Confirm your password">
                </div>

                <div class="mb-6">
                    <label class="flex items-center">
                        <input type="checkbox" required class="w-4 h-4 text-purple-600 rounded focus:ring-purple-500">
                        <span class="ml-2 text-gray-600 text-sm">
                            I agree to the <a href="#" class="text-purple-600 hover:text-purple-700">Terms of Service</a> and
                            <a href="#" class="text-purple-600 hover:text-purple-700">Privacy Policy</a>
                        </span>
                    </label>
                </div>

                <button type="submit"
                    class="w-full gradient-bg text-white font-bold py-3 rounded-xl hover:shadow-lg transition transform hover:scale-105 duration-300">
                    <i class="fas fa-user-plus mr-2"></i>
                    Create Account
                </button>
            </form>

            <div class="mt-6 text-center">
                <p class="text-gray-600">
                    Already have an account?
                    <a href="<?php echo BASE_URL; ?>auth/login.php" class="text-purple-600 font-semibold hover:text-purple-700">
                        Sign In
                    </a>
                </p>
            </div>

            <div class="mt-8 pt-6 border-t border-gray-200">
                <div class="text-center text-sm text-gray-500">
                    <i class="fas fa-lock mr-1"></i>
                    Your information is safe with us
                </div>
            </div>
        </div>

        <!-- Info Note -->
        <div class="mt-6 text-center text-white/70 text-sm">
            <p>
                <i class="fas fa-info-circle mr-1"></i>
                By registering, you'll get access to browse events and book tickets
            </p>
        </div>
    </div>

</body>

</html>