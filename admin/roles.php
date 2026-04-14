<?php
require_once '../config/db.php';
require_once '../auth/auth_check.php';

// Check if user is admin
checkRole(['admin']);

// Handle Add Role
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_role'])) {
    $name = trim(strtolower($_POST['name']));

    $error = '';
    $success = '';

    if (empty($name)) {
        $error = "Role name is required";
    } else {
        // Check if role exists
        $stmt = $pdo->prepare("SELECT id FROM roles WHERE name = ?");
        $stmt->execute([$name]);
        if ($stmt->rowCount() > 0) {
            $error = "Role already exists";
        } else {
            $stmt = $pdo->prepare("INSERT INTO roles (name) VALUES (?)");
            if ($stmt->execute([$name])) {
                $success = "Role added successfully";
            } else {
                $error = "Failed to add role";
            }
        }
    }
}

// Handle Edit Role
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_role'])) {
    $role_id = $_POST['role_id'];
    $name = trim(strtolower($_POST['name']));

    $error = '';
    $success = '';

    if (empty($name)) {
        $error = "Role name is required";
    } else {
        // Check if role exists for other roles
        $stmt = $pdo->prepare("SELECT id FROM roles WHERE name = ? AND id != ?");
        $stmt->execute([$name, $role_id]);
        if ($stmt->rowCount() > 0) {
            $error = "Role already exists";
        } else {
            $stmt = $pdo->prepare("UPDATE roles SET name = ? WHERE id = ?");
            if ($stmt->execute([$name, $role_id])) {
                $success = "Role updated successfully";
            } else {
                $error = "Failed to update role";
            }
        }
    }
}

// Handle Delete Role
if (isset($_GET['delete_id'])) {
    $role_id = $_GET['delete_id'];

    // Check if role has users
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM users WHERE role_id = ?");
    $stmt->execute([$role_id]);
    $userCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    if ($userCount > 0) {
        $error = "Cannot delete role because it has $userCount user(s) assigned";
    } else {
        $stmt = $pdo->prepare("DELETE FROM roles WHERE id = ?");
        if ($stmt->execute([$role_id])) {
            $success = "Role deleted successfully";
        } else {
            $error = "Failed to delete role";
        }
    }
}

// Get all roles
$stmt = $pdo->query("SELECT * FROM roles ORDER BY id");
$roles = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get user count for each role
$roleStats = [];
foreach ($roles as $role) {
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM users WHERE role_id = ?");
    $stmt->execute([$role['id']]);
    $roleStats[$role['id']] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Roles - Admin Panel</title>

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

        .role-badge {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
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
                        <h2 class="text-2xl font-bold text-gray-800">Manage Roles</h2>
                        <p class="text-gray-500 text-sm">Create, edit, and manage user roles & permissions</p>
                    </div>
                    <div class="flex items-center space-x-4">
                        <button onclick="openAddModal()" class="gradient-bg text-white px-5 py-2 rounded-lg hover:shadow-lg transition flex items-center">
                            <i class="fas fa-plus mr-2"></i>
                            Add New Role
                        </button>
                        <div class="w-10 h-10 gradient-bg rounded-full flex items-center justify-center cursor-pointer">
                            <span class="text-white font-semibold"><?php echo substr($_SESSION['user_name'], 0, 2); ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Content -->
            <div class="p-8 animate-fade-in">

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

                <!-- Role Cards -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
                    <?php foreach ($roles as $role): ?>
                        <div class="bg-white rounded-2xl shadow-lg card-hover overflow-hidden">
                            <div class="role-badge p-4 text-white">
                                <div class="flex justify-between items-center">
                                    <div>
                                        <i class="fas <?php
                                                        echo $role['name'] == 'admin' ? 'fa-crown' : ($role['name'] == 'organizer' ? 'fa-chalkboard-user' : 'fa-user');
                                                        ?> text-3xl mb-2"></i>
                                        <h3 class="text-xl font-bold mt-2"><?php echo ucfirst($role['name']); ?></h3>
                                    </div>
                                    <div class="text-right">
                                        <p class="text-3xl font-bold"><?php echo $roleStats[$role['id']]; ?></p>
                                        <p class="text-sm opacity-90">Users</p>
                                    </div>
                                </div>
                            </div>
                            <div class="p-4">
                                <div class="flex justify-between items-center">
                                    <span class="text-sm text-gray-500">
                                        <i class="fas fa-id-card mr-1"></i> ID: #<?php echo $role['id']; ?>
                                    </span>
                                    <div class="flex space-x-3">
                                        <button onclick="openEditModal(<?php echo $role['id']; ?>, '<?php echo $role['name']; ?>')"
                                            class="text-blue-600 hover:text-blue-800 transition">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <?php if ($role['name'] != 'admin' && $role['name'] != 'organizer' && $role['name'] != 'user'): ?>
                                            <button onclick="confirmDelete(<?php echo $role['id']; ?>, '<?php echo $role['name']; ?>', <?php echo $roleStats[$role['id']]; ?>)"
                                                class="text-red-600 hover:text-red-800 transition">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        <?php else: ?>
                                            <span class="text-gray-400 cursor-not-allowed" title="System role cannot be deleted">
                                                <i class="fas fa-lock"></i>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Roles Table -->
                <div class="bg-white rounded-2xl shadow-lg card-hover">
                    <div class="p-6 border-b border-gray-200">
                        <h3 class="text-lg font-bold text-gray-800">
                            <i class="fas fa-list mr-2 text-purple-600"></i>
                            Roles Details
                        </h3>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">ID</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Role Name</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Users Count</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Created Date</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php foreach ($roles as $role): ?>
                                    <tr class="hover:bg-gray-50 transition">
                                        <td class="px-6 py-4 text-sm font-medium text-gray-900">#<?php echo $role['id']; ?></td>
                                        <td class="px-6 py-4">
                                            <div class="flex items-center">
                                                <div class="w-8 h-8 rounded-full flex items-center justify-center mr-3 <?php
                                                                                                                        echo $role['name'] == 'admin' ? 'bg-red-100 text-red-600' : ($role['name'] == 'organizer' ? 'bg-blue-100 text-blue-600' : 'bg-green-100 text-green-600');
                                                                                                                        ?>">
                                                    <i class="fas <?php
                                                                    echo $role['name'] == 'admin' ? 'fa-crown' : ($role['name'] == 'organizer' ? 'fa-chalkboard-user' : 'fa-user');
                                                                    ?> text-sm"></i>
                                                </div>
                                                <span class="text-sm font-semibold text-gray-900"><?php echo ucfirst($role['name']); ?></span>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span class="px-2 py-1 text-xs rounded-full bg-purple-100 text-purple-700">
                                                <?php echo $roleStats[$role['id']]; ?> users
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-500"><?php echo date('M d, Y', strtotime($role['created_at'])); ?></td>
                                        <td class="px-6 py-4">
                                            <div class="flex space-x-3">
                                                <button onclick="openEditModal(<?php echo $role['id']; ?>, '<?php echo $role['name']; ?>')"
                                                    class="text-blue-600 hover:text-blue-800 transition">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <?php if ($role['name'] != 'admin' && $role['name'] != 'organizer' && $role['name'] != 'user'): ?>
                                                    <button onclick="confirmDelete(<?php echo $role['id']; ?>, '<?php echo $role['name']; ?>', <?php echo $roleStats[$role['id']]; ?>)"
                                                        class="text-red-600 hover:text-red-800 transition">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                <?php else: ?>
                                                    <span class="text-gray-400 cursor-not-allowed" title="System role cannot be deleted">
                                                        <i class="fas fa-lock"></i>
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Info Box -->
                <div class="mt-6 p-4 bg-blue-50 rounded-lg border border-blue-200">
                    <div class="flex items-start">
                        <i class="fas fa-info-circle text-blue-600 text-xl mr-3 mt-1"></i>
                        <div>
                            <h4 class="font-semibold text-blue-800 mb-1">About Roles</h4>
                            <p class="text-sm text-blue-700">
                                <strong>Admin:</strong> Full system access •
                                <strong>Organizer:</strong> Can create and manage events •
                                <strong>User:</strong> Can browse and book tickets
                            </p>
                            <p class="text-xs text-blue-600 mt-2">
                                <i class="fas fa-lock mr-1"></i> System roles (Admin, Organizer, User) cannot be deleted for security reasons.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Role Modal -->
    <div id="addModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 modal-transition">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md mx-4 transform transition-all">
            <div class="gradient-bg rounded-t-2xl p-6">
                <div class="flex justify-between items-center">
                    <h3 class="text-xl font-bold text-white">
                        <i class="fas fa-plus-circle mr-2"></i>
                        Add New Role
                    </h3>
                    <button onclick="closeAddModal()" class="text-white hover:text-gray-200">
                        <i class="fas fa-times text-2xl"></i>
                    </button>
                </div>
            </div>

            <form method="POST" action="" class="p-6">
                <div class="mb-4">
                    <label class="block text-gray-700 font-semibold mb-2">Role Name</label>
                    <input type="text" name="name" required
                        class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-purple-500"
                        placeholder="e.g., manager, editor, viewer">
                    <p class="text-xs text-gray-500 mt-1">Role name will be stored in lowercase</p>
                </div>

                <div class="mb-4 p-3 bg-gray-50 rounded-lg">
                    <p class="text-sm text-gray-600">
                        <i class="fas fa-shield-alt mr-1 text-purple-600"></i>
                        New roles will have basic permissions. You can assign this role to users after creation.
                    </p>
                </div>

                <div class="flex space-x-3">
                    <button type="submit" name="add_role" class="flex-1 gradient-bg text-white py-2 rounded-lg hover:shadow-lg transition">
                        Add Role
                    </button>
                    <button type="button" onclick="closeAddModal()" class="flex-1 bg-gray-300 text-gray-700 py-2 rounded-lg hover:bg-gray-400 transition">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Role Modal -->
    <div id="editModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 modal-transition">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md mx-4 transform transition-all">
            <div class="gradient-bg rounded-t-2xl p-6">
                <div class="flex justify-between items-center">
                    <h3 class="text-xl font-bold text-white">
                        <i class="fas fa-edit mr-2"></i>
                        Edit Role
                    </h3>
                    <button onclick="closeEditModal()" class="text-white hover:text-gray-200">
                        <i class="fas fa-times text-2xl"></i>
                    </button>
                </div>
            </div>

            <form method="POST" action="" class="p-6">
                <input type="hidden" name="role_id" id="edit_role_id">

                <div class="mb-4">
                    <label class="block text-gray-700 font-semibold mb-2">Role Name</label>
                    <input type="text" name="name" id="edit_role_name" required
                        class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-purple-500">
                    <p class="text-xs text-gray-500 mt-1">Role name will be stored in lowercase</p>
                </div>

                <div class="flex space-x-3">
                    <button type="submit" name="edit_role" class="flex-1 gradient-bg text-white py-2 rounded-lg hover:shadow-lg transition">
                        Update Role
                    </button>
                    <button type="button" onclick="closeEditModal()" class="flex-1 bg-gray-300 text-gray-700 py-2 rounded-lg hover:bg-gray-400 transition">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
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
        function openEditModal(roleId, roleName) {
            document.getElementById('edit_role_id').value = roleId;
            document.getElementById('edit_role_name').value = roleName;

            document.getElementById('editModal').classList.remove('hidden');
            document.getElementById('editModal').classList.add('flex');
        }

        function closeEditModal() {
            document.getElementById('editModal').classList.add('hidden');
            document.getElementById('editModal').classList.remove('flex');
        }

        // Delete confirmation
        function confirmDelete(roleId, roleName, userCount) {
            if (userCount > 0) {
                Swal.fire({
                    title: 'Cannot Delete Role',
                    html: `Role "${roleName}" has <strong>${userCount} user(s)</strong> assigned.<br><br>Please reassign or delete these users first.`,
                    icon: 'warning',
                    confirmButtonColor: '#3085d6',
                    confirmButtonText: 'OK'
                });
            } else {
                Swal.fire({
                    title: 'Are you sure?',
                    text: `You are about to delete role "${roleName}". This action cannot be undone!`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Yes, delete it!',
                    cancelButtonText: 'Cancel'
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = `roles.php?delete_id=${roleId}`;
                    }
                });
            }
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