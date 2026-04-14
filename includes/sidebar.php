<?php
// Only show sidebar for logged-in users
if (!isset($_SESSION['user_id'])) return;

$userRole = $_SESSION['role'] ?? '';
$userName = $_SESSION['user_name'] ?? '';
$currentPage = basename($_SERVER['PHP_SELF']);

// Define menu items based on user role
$menuItems = [];

if ($userRole == 'admin') {
    $menuItems = [
        ['href' => BASE_URL . 'admin/dashboard.php', 'icon' => 'fa-tachometer-alt', 'label' => 'Dashboard'],
        ['href' => BASE_URL . 'admin/users.php', 'icon' => 'fa-users', 'label' => 'Manage Users'],
        ['href' => BASE_URL . 'admin/roles.php', 'icon' => 'fa-user-tag', 'label' => 'Manage Roles'],
        ['href' => BASE_URL . 'admin/events.php', 'icon' => 'fa-calendar-check', 'label' => 'All Events'],
        ['href' => BASE_URL . 'admin/bookings.php', 'icon' => 'fa-ticket-alt', 'label' => 'All Bookings'],
        ['href' => BASE_URL . 'admin/payments.php', 'icon' => 'fa-credit-card', 'label' => 'Payments'],
        ['href' => BASE_URL . 'admin/profile.php', 'icon' => 'fa-user-circle', 'label' => 'My Profile']
    ];
} elseif ($userRole == 'organizer') {
    $menuItems = [
        ['href' => BASE_URL . 'organizer/dashboard.php', 'icon' => 'fa-tachometer-alt', 'label' => 'Dashboard'],
        ['href' => BASE_URL . 'organizer/create_event.php', 'icon' => 'fa-plus-circle', 'label' => 'Create Event'],
        ['href' => BASE_URL . 'organizer/my_events.php', 'icon' => 'fa-calendar-check', 'label' => 'My Events'],
        ['href' => BASE_URL . 'organizer/bookings.php', 'icon' => 'fa-ticket-alt', 'label' => 'Bookings'],
        ['href' => BASE_URL . 'organizer/payments.php', 'icon' => 'fa-credit-card', 'label' => 'Payments'],
        ['href' => BASE_URL . 'organizer/profile.php', 'icon' => 'fa-user-circle', 'label' => 'My Profile']
    ];
} else {
    // Regular user
    $menuItems = [
        ['href' => BASE_URL . 'user/dashboard.php', 'icon' => 'fa-tachometer-alt', 'label' => 'Dashboard'],
        ['href' => BASE_URL . 'user/events.php', 'icon' => 'fa-calendar-alt', 'label' => 'Browse Events'],
        ['href' => BASE_URL . 'user/my_bookings.php', 'icon' => 'fa-ticket-alt', 'label' => 'My Bookings'],
        ['href' => BASE_URL . 'user/payments.php', 'icon' => 'fa-credit-card', 'label' => 'Payments'],
        ['href' => BASE_URL . 'user/profile.php', 'icon' => 'fa-user-circle', 'label' => 'My Profile']
    ];
}

// Helper function to check active page
function isActive($page, $currentPage)
{
    // Handle both absolute and relative paths
    $pageName = basename($page);
    return $currentPage === $pageName ? 'active' : '';
}
?>

<style>
    :root {
        --sidebar-bg: #0f172a;
        --sidebar-link-hover: rgba(255, 255, 255, 0.1);
        --sidebar-link-active: linear-gradient(135deg, #6366f1 0%, #a855f7 100%);
        --sidebar-text: #94a3b8;
        --sidebar-text-active: #ffffff;
    }

    .sidebar-container {
        width: 280px;
        height: 100vh;
        background: var(--sidebar-bg);
        display: flex;
        flex-direction: column;
        color: white;
        transition: all 0.3s ease;
        box-shadow: 4px 0 15px rgba(0, 0, 0, 0.1);
        z-index: 1000;
        position: sticky;
        top: 0;
    }

    .sidebar-header {
        padding: 2rem 1.5rem;
        border-bottom: 1px solid rgba(255, 255, 255, 0.05);
    }

    .logo-box {
        width: 45px;
        height: 45px;
        background: var(--sidebar-link-active);
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3);
    }

    .sidebar-menu {
        flex: 1;
        padding: 1.5rem 1rem;
        overflow-y: auto;
        -ms-overflow-style: none;  /* IE and Edge */
        scrollbar-width: none;  /* Firefox */
    }

    .sidebar-menu::-webkit-scrollbar {
        display: none;  /* Chrome, Safari and Opera */
    }

    .menu-label {
        color: rgba(255, 255, 255, 0.3);
        font-size: 0.7rem;
        text-transform: uppercase;
        letter-spacing: 1.5px;
        font-weight: 700;
        margin-bottom: 1rem;
        padding-left: 0.5rem;
    }

    .sidebar-link {
        display: flex;
        align-items: center;
        padding: 0.85rem 1rem;
        color: var(--sidebar-text);
        text-decoration: none;
        border-radius: 12px;
        margin-bottom: 0.5rem;
        transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        font-weight: 500;
    }

    .sidebar-link:hover {
        background: var(--sidebar-link-hover);
        color: white;
        transform: translateX(5px);
    }

    .sidebar-link.active {
        background: var(--sidebar-link-active);
        color: var(--sidebar-text-active);
        box-shadow: 0 4px 15px rgba(99, 102, 241, 0.3);
    }

    .sidebar-link i {
        font-size: 1.1rem;
        margin-right: 1rem;
        width: 20px;
        text-align: center;
    }

    .sidebar-footer {
        padding: 1.5rem;
        border-top: 1px solid rgba(255, 255, 255, 0.05);
        background: rgba(0, 0, 0, 0.1);
    }

    .user-profile {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 1.5rem;
    }

    .user-avatar {
        width: 40px;
        height: 40px;
        background: rgba(255, 255, 255, 0.05);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 1px solid rgba(255, 255, 255, 0.1);
    }

    .logout-btn {
        width: 100%;
        padding: 0.75rem;
        background: linear-gradient(135deg, #ef4444 0%, #b91c1c 100%);
        color: white;
        border: none;
        border-radius: 10px;
        font-weight: 600;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        transition: all 0.3s ease;
        text-decoration: none;
        font-size: 0.9rem;
    }

    .logout-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3);
        color: white;
    }

    @media (max-width: 768px) {
        .sidebar-container {
            width: 0;
            overflow: hidden;
            position: fixed;
            height: 100%;
        }
        .sidebar-container.show {
            width: 280px;
        }
    }
</style>

<aside class="sidebar-container" id="sidebar">
    <div class="sidebar-header">
        <div class="d-flex align-items-center gap-3">
            <div class="logo-box">
                <i class="fas fa-calendar-alt text-white"></i>
            </div>
            <div>
                <h4 class="mb-0 fw-bold tracking-tight">EventHub</h4>
                <p class="text-xs text-muted mb-0" style="font-size: 0.75rem;">
                    <?php echo $userRole == 'admin' ? 'Administration' : ($userRole == 'organizer' ? 'Organizer' : 'User Panel'); ?>
                </p>
            </div>
        </div>
    </div>

    <div class="sidebar-menu">
        <p class="menu-label">Main Console</p>
        <?php foreach ($menuItems as $item): ?>
            <?php $activeClass = isActive($item['href'], $currentPage); ?>
            <a href="<?php echo $item['href']; ?>" class="sidebar-link <?php echo $activeClass; ?>">
                <i class="fas <?php echo $item['icon']; ?>"></i>
                <span><?php echo $item['label']; ?></span>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="sidebar-footer">
        <div class="user-profile">
            <div class="user-avatar">
                <i class="fas fa-user-shield text-indigo-400"></i>
            </div>
            <div class="overflow-hidden">
                <p class="mb-0 fw-semibold text-truncate" style="font-size: 0.9rem;"><?php echo htmlspecialchars($userName); ?></p>
                <p class="text-xs text-muted mb-0" style="font-size: 0.7rem;"><?php echo ucfirst($userRole); ?></p>
            </div>
        </div>
        <a href="<?php echo BASE_URL; ?>auth/logout.php" class="logout-btn">
            <i class="fas fa-sign-out-alt"></i>
            <span>Log Out Account</span>
        </a>
    </div>
</aside>