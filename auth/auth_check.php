<?php
// This file is used to check authentication on protected pages
// Include this file at the top of any page that requires login

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    // Store the requested URL to redirect back after login
    $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];

    // Redirect to login page
    header("Location: ../auth/login.php");
    exit();
}

// Optional: Function to check specific role access
function checkRole($allowedRoles = [])
{
    if (!empty($allowedRoles) && !in_array($_SESSION['role'], $allowedRoles)) {
        // If user doesn't have required role, redirect to appropriate dashboard
        if ($_SESSION['role'] == 'admin') {
            header("Location: " . BASE_URL . "admin/dashboard.php");
        } elseif ($_SESSION['role'] == 'organizer') {
            header("Location: " . BASE_URL . "organizer/dashboard.php");
        } else {
            header("Location: " . BASE_URL . "user/dashboard.php");
        }
        exit();
    }
}

// Optional: Function to check if user is admin
function isAdmin()
{
    return isset($_SESSION['role']) && $_SESSION['role'] == 'admin';
}

// Optional: Function to check if user is organizer
function isOrganizer()
{
    return isset($_SESSION['role']) && $_SESSION['role'] == 'organizer';
}

// Optional: Function to check if user is regular user
function isUser()
{
    return isset($_SESSION['role']) && $_SESSION['role'] == 'user';
}

// Optional: Get current user info
function getCurrentUser($pdo)
{
    if (isset($_SESSION['user_id'])) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    return null;
}
