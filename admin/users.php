<?php
require_once '../config/db.php';
require_once '../auth/auth_check.php';

// Check if user is admin
checkRole(['admin']);

// Handle Add User
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_user'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $role_id = $_POST['role_id'];

    $error = '';
    $success = '';

    if (empty($name) || empty($email) || empty($password)) {
        $error = "Please fill in all fields";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format";
    } else {
        // Check if email exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->rowCount() > 0) {
            $error = "Email already exists";
        } else {
            $stmt = $pdo->prepare("INSERT INTO users (role_id, name, email, password) VALUES (?, ?, ?, ?)");
            if ($stmt->execute([$role_id, $name, $email, $password])) {
                $success = "User added successfully";
            } else {
                $error = "Failed to add user";
            }
        }
    }
}

// Handle Edit User
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_user'])) {
    $user_id = $_POST['user_id'];
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $role_id = $_POST['role_id'];
    $password = !empty($_POST['password']) ? $_POST['password'] : null;

    $error = '';
    $success = '';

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
            if ($password) {
                $stmt = $pdo->prepare("UPDATE users SET role_id = ?, name = ?, email = ?, password = ? WHERE id = ?");
                $stmt->execute([$role_id, $name, $email, $password, $user_id]);
            } else {
                $stmt = $pdo->prepare("UPDATE users SET role_id = ?, name = ?, email = ? WHERE id = ?");
                $stmt->execute([$role_id, $name, $email, $user_id]);
            }
            $success = "User updated successfully";
        }
    }
}

// Handle Delete User
if (isset($_GET['delete_id'])) {
    $user_id = $_GET['delete_id'];

    // Don't allow admin to delete themselves
    if ($user_id == $_SESSION['user_id']) {
        $error = "You cannot delete your own account";
    } else {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        if ($stmt->execute([$user_id])) {
            $success = "User deleted successfully";
        } else {
            $error = "Failed to delete user";
        }
    }
}

// Get all users with roles
$stmt = $pdo->query("SELECT u.*, r.name as role_name 
                     FROM users u 
                     LEFT JOIN roles r ON u.role_id = r.id 
                     ORDER BY u.created_at DESC");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all roles for dropdown
$stmt = $pdo->query("SELECT * FROM roles ORDER BY name");
$roles = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get user data for editing (if edit_id is set)
$editUser = null;
if (isset($_GET['edit_id'])) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_GET['edit_id']]);
    $editUser = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Admin Panel</title>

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

        .modal-transition {
            transition: all 0.3s ease;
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
                        <h2 class="text-2xl font-bold text-gray-800">Manage Users</h2>
                        <p class="text-gray-500 text-sm">View, add, edit, and manage system users</p>
                    </div>
                    <div class="flex items-center space-x-4">
                        <button onclick="openAddModal()" class="gradient-bg text-white px-5 py-2 rounded-lg hover:shadow-lg transition flex items-center">
                            <i class="fas fa-plus mr-2"></i>
                            Add New User
                        </button>
                        <div class="w-10 h-10 gradient-bg rounded-full flex items-center justify-center cursor-pointer">
                            <span class="text-white font-semibold"><?php echo substr($_SESSION['user_name'], 0, 2); ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Content -->
            <div class="p-8 animate-fade-in">
                <!-- Users Table -->
                <div class="bg-white rounded-2xl shadow-lg card-hover">
                    <div class="p-6 border-b border-gray-200">
                        <div class="flex justify-between items-center">
                            <h3 class="text-lg font-bold text-gray-800">
                                <i class="fas fa-users mr-2 text-purple-600"></i>
                                All Users
                            </h3>
                            <div class="flex space-x-2">
                                <div class="relative">
                                    <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
                                    <input type="text" id="searchInput" placeholder="Search users..." class="pl-10 pr-4 py-2 border rounded-lg focus:outline-none focus:border-purple-500">
                                </div>
                            </div>
                        </div>
                    </div>

                    <?php if (isset($success)): ?>
                        <div class="mx-6 mt-4 p-4 bg-green-50 border-l-4 border-green-500 rounded-lg">
                            <div class="flex items-center">
                                <i class="fas fa-check-circle text-green-500 mr-3"></i>
                                <span class="text-green-700"><?php echo $success; ?></span>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($error)): ?>
                        <div class="mx-6 mt-4 p-4 bg-red-50 border-l-4 border-red-500 rounded-lg">
                            <div class="flex items-center">
                                <i class="fas fa-exclamation-circle text-red-500 mr-3"></i>
                                <span class="text-red-700"><?php echo $error; ?></span>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="overflow-x-auto">
                        <table class="w-full" id="usersTable">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">ID</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">User</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Email</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Role</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Joined Date</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Status</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php foreach ($users as $user): ?>
                                    <tr class="hover:bg-gray-50 transition user-row">
                                        <td class="px-6 py-4 text-sm font-medium text-gray-900">#<?php echo $user['id']; ?></td>
                                        <td class="px-6 py-4">
                                            <div class="flex items-center">
                                                <div class="w-10 h-10 gradient-bg rounded-full flex items-center justify-center mr-3">
                                                    <span class="text-white text-sm font-semibold"><?php echo substr($user['name'], 0, 2); ?></span>
                                                </div>
                                                <span class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($user['name']); ?></span>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-600"><?php echo htmlspecialchars($user['email']); ?></td>
                                        <td class="px-6 py-4">
                                            <span class="px-2 py-1 text-xs rounded-full 
                                            <?php echo $user['role_name'] == 'admin' ? 'bg-red-100 text-red-700' : ($user['role_name'] == 'organizer' ? 'bg-blue-100 text-blue-700' : 'bg-green-100 text-green-700'); ?>">
                                                <?php echo ucfirst($user['role_name'] ?? 'User'); ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-500"><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                        <td class="px-6 py-4">
                                            <span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-700">
                                                <i class="fas fa-circle text-green-500 text-xs mr-1"></i> Active
                                            </span>
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="flex space-x-2">
                                                <button onclick="openEditModal(<?php echo $user['id']; ?>)"
                                                    class="text-blue-600 hover:text-blue-800 transition">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                                    <button onclick="confirmDelete(<?php echo $user['id']; ?>)"
                                                        class="text-red-600 hover:text-red-800 transition">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add User Modal -->
    <div id="addModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 modal-transition">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md mx-4 transform transition-all">
            <div class="gradient-bg rounded-t-2xl p-6">
                <div class="flex justify-between items-center">
                    <h3 class="text-xl font-bold text-white">
                        <i class="fas fa-user-plus mr-2"></i>
                        Add New User
                    </h3>
                    <button onclick="closeAddModal()" class="text-white hover:text-gray-200">
                        <i class="fas fa-times text-2xl"></i>
                    </button>
                </div>
            </div>

            <form method="POST" action="" class="p-6">
                <div class="mb-4">
                    <label class="block text-gray-700 font-semibold mb-2">Full Name</label>
                    <input type="text" name="name" required class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-purple-500">
                </div>

                <div class="mb-4">
                    <label class="block text-gray-700 font-semibold mb-2">Email Address</label>
                    <input type="email" name="email" required class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-purple-500">
                </div>

                <div class="mb-4">
                    <label class="block text-gray-700 font-semibold mb-2">Password</label>
                    <input type="password" name="password" required class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-purple-500">
                </div>

                <div class="mb-6">
                    <label class="block text-gray-700 font-semibold mb-2">Role</label>
                    <select name="role_id" required class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-purple-500">
                        <?php foreach ($roles as $role): ?>
                            <option value="<?php echo $role['id']; ?>"><?php echo ucfirst($role['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="flex space-x-3">
                    <button type="submit" name="add_user" class="flex-1 gradient-bg text-white py-2 rounded-lg hover:shadow-lg transition">
                        Add User
                    </button>
                    <button type="button" onclick="closeAddModal()" class="flex-1 bg-gray-300 text-gray-700 py-2 rounded-lg hover:bg-gray-400 transition">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit User Modal -->
    <div id="editModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 modal-transition">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md mx-4 transform transition-all">
            <div class="gradient-bg rounded-t-2xl p-6">
                <div class="flex justify-between items-center">
                    <h3 class="text-xl font-bold text-white">
                        <i class="fas fa-user-edit mr-2"></i>
                        Edit User
                    </h3>
                    <button onclick="closeEditModal()" class="text-white hover:text-gray-200">
                        <i class="fas fa-times text-2xl"></i>
                    </button>
                </div>
            </div>

            <form method="POST" action="" class="p-6">
                <input type="hidden" name="user_id" id="edit_user_id">

                <div class="mb-4">
                    <label class="block text-gray-700 font-semibold mb-2">Full Name</label>
                    <input type="text" name="name" id="edit_name" required class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-purple-500">
                </div>

                <div class="mb-4">
                    <label class="block text-gray-700 font-semibold mb-2">Email Address</label>
                    <input type="email" name="email" id="edit_email" required class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-purple-500">
                </div>

                <div class="mb-4">
                    <label class="block text-gray-700 font-semibold mb-2">
                        New Password <span class="text-gray-400 text-sm">(Leave blank to keep current)</span>
                    </label>
                    <input type="password" name="password" class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-purple-500">
                </div>

                <div class="mb-6">
                    <label class="block text-gray-700 font-semibold mb-2">Role</label>
                    <select name="role_id" id="edit_role_id" required class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-purple-500">
                        <?php foreach ($roles as $role): ?>
                            <option value="<?php echo $role['id']; ?>"><?php echo ucfirst($role['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="flex space-x-3">
                    <button type="submit" name="edit_user" class="flex-1 gradient-bg text-white py-2 rounded-lg hover:shadow-lg transition">
                        Update User
                    </button>
                    <button type="button" onclick="closeEditModal()" class="flex-1 bg-gray-300 text-gray-700 py-2 rounded-lg hover:bg-gray-400 transition">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Search functionality
        document.getElementById('searchInput').addEventListener('keyup', function() {
            let searchValue = this.value.toLowerCase();
            let rows = document.querySelectorAll('.user-row');

            rows.forEach(row => {
                let text = row.textContent.toLowerCase();
                if (text.includes(searchValue)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });

        // Add Modal Functions
        function openAddModal() {
            document.getElementById('addModal').classList.remove('hidden');
            document.getElementById('addModal').classList.add('flex');
        }

        function closeAddModal() {
            document.getElementById('addModal').classList.add('hidden');
            document.getElementById('addModal').classList.remove('flex');
        }

        // Edit Modal Functions
        function openEditModal(userId) {
            // Fetch user data via AJAX
            fetch(`get_user.php?id=${userId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('edit_user_id').value = data.user.id;
                        document.getElementById('edit_name').value = data.user.name;
                        document.getElementById('edit_email').value = data.user.email;
                        document.getElementById('edit_role_id').value = data.user.role_id;

                        document.getElementById('editModal').classList.remove('hidden');
                        document.getElementById('editModal').classList.add('flex');
                    }
                });
        }

        function closeEditModal() {
            document.getElementById('editModal').classList.add('hidden');
            document.getElementById('editModal').classList.remove('flex');
        }

        // Delete confirmation
        function confirmDelete(userId) {
            Swal.fire({
                title: 'Are you sure?',
                text: "You won't be able to revert this!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete it!',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = `users.php?delete_id=${userId}`;
                }
            });
        }

        // Close modals when clicking outside
        window.onclick = function(event) {
            let addModal = document.getElementById('addModal');
            let editModal = document.getElementById('editModal');

            if (event.target === addModal) {
                closeAddModal();
            }
            if (event.target === editModal) {
                closeEditModal();
            }
        }
    </script>

</body>

</html>