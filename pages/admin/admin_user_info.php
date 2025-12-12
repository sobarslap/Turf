<?php
session_start();
require_once __DIR__ . '/../../connect.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    header('Location: ../../public/login.php');
    exit;
}

$admin_name = isset($_SESSION['username']) ? $_SESSION['username'] : 'Admin';
$current_admin_id = isset($_SESSION['admin_id']) ? $_SESSION['admin_id'] : null;

// Check if current admin is superadmin
$is_superadmin = ($admin_name === 'superadmin');

if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: ../../public/login.php');
    exit;
}

$message = '';
$message_type = '';

// Handle delete user
if (isset($_POST['delete_user'])) {
    $user_id = intval($_POST['user_id']);
    try {
        $conn->begin_transaction();
        // Delete related bookings first
        $delete_bookings = "DELETE FROM bookings WHERE user_id = ?";
        $stmt = $conn->prepare($delete_bookings);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        
        // Delete user
        $delete_user = "DELETE FROM users WHERE user_id = ?";
        $stmt = $conn->prepare($delete_user);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $conn->commit();
        $message = "User deleted successfully!";
        $message_type = "success";
    } catch (Exception $e) {
        $conn->rollback();
        $message = "Error deleting user: " . $e->getMessage();
        $message_type = "error";
    }
}

// Handle delete owner
if (isset($_POST['delete_owner'])) {
    $owner_id = intval($_POST['owner_id']);
    try {
        $conn->begin_transaction();
        
        // Get turfs owned by this owner
        $get_turfs = "SELECT turf_id FROM turfs WHERE owner_id = ?";
        $stmt = $conn->prepare($get_turfs);
        $stmt->bind_param("i", $owner_id);
        $stmt->execute();
        $turfs_result = $stmt->get_result();
        
        while ($turf = $turfs_result->fetch_assoc()) {
            // Delete bookings for each turf
            $delete_bookings = "DELETE FROM bookings WHERE turf_id = ?";
            $stmt2 = $conn->prepare($delete_bookings);
            $stmt2->bind_param("i", $turf['turf_id']);
            $stmt2->execute();
            
            // Delete turf types
            $delete_types = "DELETE FROM turf_types WHERE turf_id = ?";
            $stmt2 = $conn->prepare($delete_types);
            $stmt2->bind_param("i", $turf['turf_id']);
            $stmt2->execute();
            
            // Delete tournament requests
            $delete_tournaments = "DELETE FROM tournament_requests WHERE turf_id = ?";
            $stmt2 = $conn->prepare($delete_tournaments);
            $stmt2->bind_param("i", $turf['turf_id']);
            $stmt2->execute();
        }
        
        // Delete turfs
        $delete_turfs = "DELETE FROM turfs WHERE owner_id = ?";
        $stmt = $conn->prepare($delete_turfs);
        $stmt->bind_param("i", $owner_id);
        $stmt->execute();
        
        // Delete owner
        $delete_owner = "DELETE FROM owners WHERE owner_id = ?";
        $stmt = $conn->prepare($delete_owner);
        $stmt->bind_param("i", $owner_id);
        $stmt->execute();
        
        $conn->commit();
        $message = "Turf owner and all related data deleted successfully!";
        $message_type = "success";
    } catch (Exception $e) {
        $conn->rollback();
        $message = "Error deleting owner: " . $e->getMessage();
        $message_type = "error";
    }
}

// Handle create admin (superadmin only)
if (isset($_POST['create_admin']) && $is_superadmin) {
    $new_username = trim($_POST['admin_username']);
    $new_email = trim($_POST['admin_email']);
    $new_password = $_POST['admin_password'];
    $new_contact = trim($_POST['admin_contact']);
    
    if (empty($new_username) || empty($new_email) || empty($new_password)) {
        $message = "All fields are required!";
        $message_type = "error";
    } else {
        // Check if username already exists
        $check = $conn->prepare("SELECT admin_id FROM admins WHERE username = ?");
        $check->bind_param("s", $new_username);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $message = "Username already exists!";
            $message_type = "error";
        } else {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $insert = $conn->prepare("INSERT INTO admins (username, email, password, contact) VALUES (?, ?, ?, ?)");
            $insert->bind_param("sssi", $new_username, $new_email, $hashed_password, $new_contact);
            if ($insert->execute()) {
                $message = "Admin created successfully!";
                $message_type = "success";
            } else {
                $message = "Error creating admin!";
                $message_type = "error";
            }
        }
    }
}

// Handle edit admin (superadmin only)
if (isset($_POST['edit_admin']) && $is_superadmin) {
    $edit_id = intval($_POST['edit_admin_id']);
    $edit_username = trim($_POST['edit_username']);
    $edit_email = trim($_POST['edit_email']);
    $edit_contact = trim($_POST['edit_contact']);
    $edit_password = $_POST['edit_password'];
    
    // Don't allow editing superadmin
    $check_super = $conn->prepare("SELECT username FROM admins WHERE admin_id = ?");
    $check_super->bind_param("i", $edit_id);
    $check_super->execute();
    $admin_row = $check_super->get_result()->fetch_assoc();
    
    if ($admin_row && $admin_row['username'] === 'superadmin') {
        $message = "Cannot edit superadmin account from here!";
        $message_type = "error";
    } else {
        if (!empty($edit_password)) {
            $hashed = password_hash($edit_password, PASSWORD_DEFAULT);
            $update = $conn->prepare("UPDATE admins SET username = ?, email = ?, password = ?, contact = ? WHERE admin_id = ?");
            $update->bind_param("sssii", $edit_username, $edit_email, $hashed, $edit_contact, $edit_id);
        } else {
            $update = $conn->prepare("UPDATE admins SET username = ?, email = ?, contact = ? WHERE admin_id = ?");
            $update->bind_param("ssii", $edit_username, $edit_email, $edit_contact, $edit_id);
        }
        
        if ($update->execute()) {
            $message = "Admin updated successfully!";
            $message_type = "success";
        } else {
            $message = "Error updating admin!";
            $message_type = "error";
        }
    }
}

// Handle delete admin (superadmin only)
if (isset($_POST['delete_admin']) && $is_superadmin) {
    $delete_id = intval($_POST['admin_id']);
    
    // Check if trying to delete superadmin
    $check = $conn->prepare("SELECT username FROM admins WHERE admin_id = ?");
    $check->bind_param("i", $delete_id);
    $check->execute();
    $admin_row = $check->get_result()->fetch_assoc();
    
    if ($admin_row && $admin_row['username'] === 'superadmin') {
        $message = "Cannot delete the superadmin account!";
        $message_type = "error";
    } else {
        $delete = $conn->prepare("DELETE FROM admins WHERE admin_id = ?");
        $delete->bind_param("i", $delete_id);
        if ($delete->execute()) {
            $message = "Admin deleted successfully!";
            $message_type = "success";
        } else {
            $message = "Error deleting admin!";
            $message_type = "error";
        }
    }
}

// Get pending counts for badges
$tournament_request_query = "SELECT COUNT(*) AS count FROM tournament_requests WHERE status = 'pending'";
$tournament_request_result = $conn->query($tournament_request_query);
$pending_tournament_requests = $tournament_request_result->fetch_assoc()['count'];

$turf_request_query = "SELECT COUNT(*) AS count FROM turfs WHERE status = 'pending'";
$turf_request_result = $conn->query($turf_request_query);
$pending_turf_requests = $turf_request_result->fetch_assoc()['count'];

// Get active tab
$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'users';

// Get users (created_at may not exist in older schemas)
$users_query = "SELECT user_id, username, email, first_name, last_name, contact FROM users ORDER BY user_id DESC";
$users_result = $conn->query($users_query);
$users_count = $users_result->num_rows;

// Get owners
$owners_query = "SELECT o.*, COUNT(t.turf_id) as turf_count FROM owners o LEFT JOIN turfs t ON o.owner_id = t.owner_id GROUP BY o.owner_id ORDER BY o.owner_id DESC";
$owners_result = $conn->query($owners_query);
$owners_count = $owners_result->num_rows;

// Get admins
$admins_query = "SELECT admin_id, username, email, contact FROM admins ORDER BY admin_id ASC";
$admins_result = $conn->query($admins_query);
$admins_count = $admins_result->num_rows;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - Instant Turf</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../public/css/style.css">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: var(--gray-50);
        }
        
        .sidebar {
            background: linear-gradient(180deg, #1e3a5f 0%, #0f2744 100%);
        }
        
        .sidebar-user {
            padding: 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            margin-bottom: 1rem;
        }
        
        .sidebar-user-avatar {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, var(--secondary) 0%, var(--secondary-dark) 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 0.75rem;
        }
        
        .sidebar-user-name {
            color: white;
            font-weight: 600;
            font-size: 1rem;
        }
        
        .sidebar-user-role {
            color: var(--gray-400);
            font-size: 0.875rem;
        }
        
        .page-header {
            margin-bottom: 2rem;
        }
        
        .page-title {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--gray-900);
            margin-bottom: 0.5rem;
        }
        
        .page-subtitle {
            color: var(--gray-500);
        }
        
        /* Tabs */
        .tabs-container {
            margin-bottom: 1.5rem;
        }
        
        .tabs {
            display: flex;
            gap: 0.5rem;
            background: var(--white);
            padding: 0.5rem;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow);
        }
        
        .tab-btn {
            padding: 0.75rem 1.5rem;
            border: none;
            background: transparent;
            border-radius: var(--radius-md);
            font-size: 0.875rem;
            font-weight: 500;
            color: var(--gray-600);
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
        }
        
        .tab-btn:hover {
            background: var(--gray-100);
            color: var(--gray-800);
        }
        
        .tab-btn.active {
            background: var(--secondary);
            color: white;
        }
        
        .tab-count {
            background: rgba(255,255,255,0.2);
            padding: 0.125rem 0.5rem;
            border-radius: var(--radius-full);
            font-size: 0.75rem;
        }
        
        .tab-btn:not(.active) .tab-count {
            background: var(--gray-200);
        }
        
        /* Cards */
        .dashboard-card {
            background: var(--white);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-md);
            overflow: hidden;
        }
        
        .dashboard-card-header {
            padding: 1.25rem 1.5rem;
            border-bottom: 1px solid var(--gray-100);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .dashboard-card-title {
            font-size: 1rem;
            font-weight: 600;
            color: var(--gray-800);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        /* Table */
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .data-table th,
        .data-table td {
            padding: 1rem 1.5rem;
            text-align: left;
            font-size: 0.875rem;
        }
        
        .data-table th {
            background: var(--gray-50);
            font-weight: 600;
            color: var(--gray-600);
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        
        .data-table tr:not(:last-child) td {
            border-bottom: 1px solid var(--gray-100);
        }
        
        .data-table tr:hover td {
            background: var(--gray-50);
        }
        
        /* Buttons */
        .btn-action {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: var(--radius-md);
            font-size: 0.75rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
        }
        
        .btn-delete {
            background: var(--danger);
            color: white;
        }
        
        .btn-delete:hover {
            background: #b91c1c;
        }
        
        .btn-edit {
            background: var(--secondary);
            color: white;
        }
        
        .btn-edit:hover {
            background: var(--secondary-dark);
        }
        
        .btn-create {
            background: var(--success);
            color: white;
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: var(--radius-md);
            font-size: 0.875rem;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .btn-create:hover {
            background: var(--success-dark);
        }
        
        .action-btns {
            display: flex;
            gap: 0.5rem;
        }
        
        /* Alert */
        .alert {
            padding: 1rem 1.5rem;
            border-radius: var(--radius-md);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .alert-success {
            background: var(--success-light);
            color: var(--success-dark);
            border: 1px solid var(--success);
        }
        
        .alert-error {
            background: var(--danger-light);
            color: #991b1b;
            border: 1px solid var(--danger);
        }
        
        /* Modal */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(4px);
        }
        
        .modal.show {
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .modal-content {
            background-color: var(--white);
            padding: 2rem;
            border-radius: var(--radius-lg);
            width: 90%;
            max-width: 500px;
            box-shadow: var(--shadow-xl);
        }
        
        .modal-header {
            margin-bottom: 1.5rem;
        }
        
        .modal-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--gray-900);
        }
        
        .modal-body {
            margin-bottom: 1.5rem;
        }
        
        .form-group {
            margin-bottom: 1rem;
        }
        
        .form-label {
            display: block;
            font-size: 0.875rem;
            font-weight: 500;
            color: var(--gray-700);
            margin-bottom: 0.5rem;
        }
        
        .form-input {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid var(--gray-300);
            border-radius: var(--radius-md);
            font-size: 0.875rem;
            transition: var(--transition);
        }
        
        .form-input:focus {
            outline: none;
            border-color: var(--secondary);
            box-shadow: 0 0 0 3px rgba(30, 58, 95, 0.1);
        }
        
        .modal-footer {
            display: flex;
            justify-content: flex-end;
            gap: 1rem;
        }
        
        .btn-cancel {
            background: var(--gray-200);
            color: var(--gray-700);
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: var(--radius-md);
            font-weight: 600;
            cursor: pointer;
        }
        
        .btn-submit {
            background: var(--secondary);
            color: white;
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: var(--radius-md);
            font-weight: 600;
            cursor: pointer;
        }
        
        .btn-danger {
            background: var(--danger);
            color: white;
        }
        
        /* Empty state */
        .empty-state {
            padding: 4rem 2rem;
            text-align: center;
        }
        
        .empty-state-icon {
            width: 80px;
            height: 80px;
            background: var(--gray-100);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            color: var(--gray-400);
        }
        
        .empty-state-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--gray-700);
            margin-bottom: 0.5rem;
        }
        
        .empty-state-text {
            color: var(--gray-500);
        }
        
        /* Badge */
        .role-badge {
            display: inline-flex;
            padding: 0.25rem 0.75rem;
            border-radius: var(--radius-full);
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .role-badge.superadmin {
            background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%);
            color: #78350f;
        }
        
        .role-badge.admin {
            background: var(--secondary);
            color: white;
        }
        
        /* Sidebar dropdown */
        .sidebar-dropdown {
            overflow: hidden;
            transition: max-height 0.3s ease;
        }
        
        .sidebar-dropdown.collapsed {
            max-height: 0;
        }
        
        .sidebar-dropdown.expanded {
            max-height: 200px;
        }
        
        .sidebar-link.has-dropdown {
            cursor: pointer;
        }
        
        .sidebar-link.has-dropdown::after {
            content: '';
            margin-left: auto;
            width: 0;
            height: 0;
            border-left: 5px solid transparent;
            border-right: 5px solid transparent;
            border-top: 5px solid currentColor;
            transition: transform 0.3s ease;
        }
        
        .sidebar-link.has-dropdown.expanded::after {
            transform: rotate(180deg);
        }
        
        .sidebar-sublink {
            padding: 0.5rem 1rem 0.5rem 3rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            color: var(--gray-400);
            text-decoration: none;
            font-size: 0.875rem;
            transition: var(--transition);
        }
        
        .sidebar-sublink:hover {
            color: white;
            background: rgba(255,255,255,0.1);
        }
        
        .sidebar-sublink.active {
            color: white;
            background: rgba(255,255,255,0.15);
        }
        
        /* Mobile */
        @media (max-width: 1024px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .sidebar.open {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
            }
        }
        
        .mobile-header {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            background: var(--white);
            padding: 1rem 1.5rem;
            box-shadow: var(--shadow);
            z-index: 50;
            align-items: center;
            justify-content: space-between;
        }
        
        .mobile-header-brand {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--secondary);
        }
        
        .mobile-menu-btn {
            background: none;
            border: none;
            padding: 0.5rem;
            cursor: pointer;
            color: var(--gray-600);
        }
        
        @media (max-width: 1024px) {
            .mobile-header {
                display: flex;
            }
            
            .main-content {
                padding-top: 5rem;
            }
            
            .tabs {
                flex-wrap: wrap;
            }
            
            .data-table {
                display: block;
                overflow-x: auto;
            }
        }
    </style>
</head>
<body>
    <!-- Mobile Header -->
    <div class="mobile-header">
        <span class="mobile-header-brand">Instant Turf</span>
        <button class="mobile-menu-btn" onclick="toggleSidebar()">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="3" y1="12" x2="21" y2="12"></line>
                <line x1="3" y1="6" x2="21" y2="6"></line>
                <line x1="3" y1="18" x2="21" y2="18"></line>
            </svg>
        </button>
    </div>
    
    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <a href="admin_dashboard.php" class="sidebar-brand">Instant Turf</a>
        </div>
        
        <div class="sidebar-user">
            <div class="sidebar-user-avatar">
                <?php echo strtoupper(substr($admin_name, 0, 1)); ?>
            </div>
            <div class="sidebar-user-name"><?php echo htmlspecialchars($admin_name); ?></div>
            <div class="sidebar-user-role"><?php echo $is_superadmin ? 'Super Administrator' : 'Administrator'; ?></div>
        </div>
        
        <nav class="sidebar-nav">
            <a href="admin_dashboard.php" class="sidebar-link">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="3" width="7" height="7"></rect>
                    <rect x="14" y="3" width="7" height="7"></rect>
                    <rect x="14" y="14" width="7" height="7"></rect>
                    <rect x="3" y="14" width="7" height="7"></rect>
                </svg>
                Dashboard
            </a>
            <a href="admin_manage.php" class="sidebar-link">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                    <line x1="3" y1="9" x2="21" y2="9"></line>
                    <line x1="9" y1="21" x2="9" y2="9"></line>
                </svg>
                Manage Turfs
            </a>
            <a href="turf_requests.php" class="sidebar-link">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                    <polyline points="14 2 14 8 20 8"></polyline>
                    <line x1="12" y1="18" x2="12" y2="12"></line>
                    <line x1="9" y1="15" x2="15" y2="15"></line>
                </svg>
                Turf Requests
                <?php if ($pending_turf_requests > 0): ?>
                    <span class="notification-dot"></span>
                <?php endif; ?>
            </a>
            <a href="admin_tournament.php" class="sidebar-link">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"></path>
                    <path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"></path>
                    <path d="M4 22h16"></path>
                    <path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"></path>
                    <path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"></path>
                    <path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"></path>
                </svg>
                Tournaments
                <?php if ($pending_tournament_requests > 0): ?>
                    <span class="notification-dot"></span>
                <?php endif; ?>
            </a>
            
            <!-- User Management with Dropdown -->
            <div class="sidebar-link has-dropdown expanded active" onclick="toggleDropdown(this)">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                </svg>
                User Management
            </div>
            <div class="sidebar-dropdown expanded">
                <a href="?tab=users" class="sidebar-sublink <?php echo $active_tab === 'users' ? 'active' : ''; ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                    Users
                </a>
                <a href="?tab=owners" class="sidebar-sublink <?php echo $active_tab === 'owners' ? 'active' : ''; ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                        <polyline points="9 22 9 12 15 12 15 22"></polyline>
                    </svg>
                    Turf Owners
                </a>
                <?php if ($is_superadmin): ?>
                <a href="?tab=admins" class="sidebar-sublink <?php echo $active_tab === 'admins' ? 'active' : ''; ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                    </svg>
                    Admin Management
                </a>
                <?php endif; ?>
            </div>
            
            <a href="admin_booked_turfs.php" class="sidebar-link">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                    <line x1="16" y1="2" x2="16" y2="6"></line>
                    <line x1="8" y1="2" x2="8" y2="6"></line>
                    <line x1="3" y1="10" x2="21" y2="10"></line>
                </svg>
                All Bookings
            </a>
            <a href="admin_profile.php" class="sidebar-link">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                    <circle cx="12" cy="7" r="4"></circle>
                </svg>
                My Profile
            </a>
            <a href="?logout=true" class="sidebar-link" style="margin-top: auto; color: #ef4444;">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                    <polyline points="16 17 21 12 16 7"></polyline>
                    <line x1="21" y1="12" x2="9" y2="12"></line>
                </svg>
                Logout
            </a>
        </nav>
    </aside>
    
    <!-- Main Content -->
    <main class="main-content">
        <div class="page-header">
            <h1 class="page-title">User Management</h1>
            <p class="page-subtitle">Manage users, turf owners, and administrators</p>
        </div>
        
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <?php if ($message_type === 'success'): ?>
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                        <polyline points="22 4 12 14.01 9 11.01"></polyline>
                    <?php else: ?>
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="8" x2="12" y2="12"></line>
                        <line x1="12" y1="16" x2="12.01" y2="16"></line>
                    <?php endif; ?>
                </svg>
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        
        <!-- Tabs -->
        <div class="tabs-container">
            <div class="tabs">
                <a href="?tab=users" class="tab-btn <?php echo $active_tab === 'users' ? 'active' : ''; ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                    Users
                    <span class="tab-count"><?php echo $users_count; ?></span>
                </a>
                <a href="?tab=owners" class="tab-btn <?php echo $active_tab === 'owners' ? 'active' : ''; ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                        <polyline points="9 22 9 12 15 12 15 22"></polyline>
                    </svg>
                    Turf Owners
                    <span class="tab-count"><?php echo $owners_count; ?></span>
                </a>
                <?php if ($is_superadmin): ?>
                <a href="?tab=admins" class="tab-btn <?php echo $active_tab === 'admins' ? 'active' : ''; ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                    </svg>
                    Admins
                    <span class="tab-count"><?php echo $admins_count; ?></span>
                </a>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Users Tab -->
        <?php if ($active_tab === 'users'): ?>
        <div class="dashboard-card">
            <div class="dashboard-card-header">
                <h3 class="dashboard-card-title">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                    Registered Users
                </h3>
            </div>
            <?php if ($users_count > 0): ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Contact</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($user = $users_result->fetch_assoc()): ?>
                    <tr>
                        <td>#<?php echo $user['user_id']; ?></td>
                        <td><strong><?php echo htmlspecialchars($user['username']); ?></strong></td>
                        <td><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></td>
                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                        <td><?php echo htmlspecialchars($user['contact']); ?></td>
                        <td>
                            <button class="btn-action btn-delete" onclick="confirmDeleteUser(<?php echo $user['user_id']; ?>, '<?php echo htmlspecialchars($user['username']); ?>')">Delete</button>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="empty-state">
                <div class="empty-state-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                </div>
                <h3 class="empty-state-title">No Users Yet</h3>
                <p class="empty-state-text">There are no registered users at this time.</p>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <!-- Owners Tab -->
        <?php if ($active_tab === 'owners'): ?>
        <div class="dashboard-card">
            <div class="dashboard-card-header">
                <h3 class="dashboard-card-title">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                        <polyline points="9 22 9 12 15 12 15 22"></polyline>
                    </svg>
                    Turf Owners
                </h3>
            </div>
            <?php if ($owners_count > 0): ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Contact</th>
                        <th>Turfs</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $owners_result->data_seek(0);
                    while ($owner = $owners_result->fetch_assoc()): 
                    ?>
                    <tr>
                        <td>#<?php echo $owner['owner_id']; ?></td>
                        <td><strong><?php echo htmlspecialchars($owner['username']); ?></strong></td>
                        <td><?php echo htmlspecialchars($owner['first_name'] . ' ' . $owner['last_name']); ?></td>
                        <td><?php echo htmlspecialchars($owner['email']); ?></td>
                        <td><?php echo htmlspecialchars($owner['contact']); ?></td>
                        <td><?php echo $owner['turf_count']; ?> turf(s)</td>
                        <td>
                            <button class="btn-action btn-delete" onclick="confirmDeleteOwner(<?php echo $owner['owner_id']; ?>, '<?php echo htmlspecialchars($owner['username']); ?>')">Delete</button>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="empty-state">
                <div class="empty-state-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                        <polyline points="9 22 9 12 15 12 15 22"></polyline>
                    </svg>
                </div>
                <h3 class="empty-state-title">No Turf Owners Yet</h3>
                <p class="empty-state-text">There are no registered turf owners at this time.</p>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <!-- Admins Tab (Superadmin only) -->
        <?php if ($active_tab === 'admins' && $is_superadmin): ?>
        <div class="dashboard-card">
            <div class="dashboard-card-header">
                <h3 class="dashboard-card-title">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                    </svg>
                    Administrators
                </h3>
                <button class="btn-create" onclick="showCreateAdminModal()">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="12" y1="5" x2="12" y2="19"></line>
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                    </svg>
                    Add Admin
                </button>
            </div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Contact</th>
                        <th>Role</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $admins_result->data_seek(0);
                    while ($admin = $admins_result->fetch_assoc()): 
                    $is_super = ($admin['username'] === 'superadmin');
                    ?>
                    <tr>
                        <td>#<?php echo $admin['admin_id']; ?></td>
                        <td><strong><?php echo htmlspecialchars($admin['username']); ?></strong></td>
                        <td><?php echo htmlspecialchars($admin['email']); ?></td>
                        <td><?php echo htmlspecialchars($admin['contact']); ?></td>
                        <td>
                            <span class="role-badge <?php echo $is_super ? 'superadmin' : 'admin'; ?>">
                                <?php echo $is_super ? 'Super Admin' : 'Admin'; ?>
                            </span>
                        </td>
                        <td>
                            <?php if (!$is_super): ?>
                            <div class="action-btns">
                                <button class="btn-action btn-edit" onclick="showEditAdminModal(<?php echo $admin['admin_id']; ?>, '<?php echo htmlspecialchars($admin['username']); ?>', '<?php echo htmlspecialchars($admin['email']); ?>', '<?php echo htmlspecialchars($admin['contact']); ?>')">Edit</button>
                                <button class="btn-action btn-delete" onclick="confirmDeleteAdmin(<?php echo $admin['admin_id']; ?>, '<?php echo htmlspecialchars($admin['username']); ?>')">Delete</button>
                            </div>
                            <?php else: ?>
                            <span style="color: var(--gray-400); font-size: 0.75rem;">Protected</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </main>
    
    <!-- Delete User Modal -->
    <div id="deleteUserModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Delete User</h3>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete user <strong id="deleteUserName"></strong>? This will also delete all their bookings. This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <form method="POST">
                    <input type="hidden" name="user_id" id="deleteUserId">
                    <button type="button" class="btn-cancel" onclick="closeModal('deleteUserModal')">Cancel</button>
                    <button type="submit" name="delete_user" class="btn-submit btn-danger">Delete User</button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Delete Owner Modal -->
    <div id="deleteOwnerModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Delete Turf Owner</h3>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete owner <strong id="deleteOwnerName"></strong>? This will also delete all their turfs, bookings, and tournament requests. This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <form method="POST">
                    <input type="hidden" name="owner_id" id="deleteOwnerId">
                    <button type="button" class="btn-cancel" onclick="closeModal('deleteOwnerModal')">Cancel</button>
                    <button type="submit" name="delete_owner" class="btn-submit btn-danger">Delete Owner</button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Delete Admin Modal -->
    <div id="deleteAdminModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Delete Admin</h3>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete admin <strong id="deleteAdminName"></strong>? This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <form method="POST">
                    <input type="hidden" name="admin_id" id="deleteAdminId">
                    <button type="button" class="btn-cancel" onclick="closeModal('deleteAdminModal')">Cancel</button>
                    <button type="submit" name="delete_admin" class="btn-submit btn-danger">Delete Admin</button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Create Admin Modal -->
    <div id="createAdminModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Create New Admin</h3>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="form-group">
                        <label class="form-label">Username</label>
                        <input type="text" name="admin_username" class="form-input" required placeholder="Enter username">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Email</label>
                        <input type="email" name="admin_email" class="form-input" required placeholder="Enter email">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Password</label>
                        <input type="password" name="admin_password" class="form-input" required placeholder="Enter password">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Contact</label>
                        <input type="number" name="admin_contact" class="form-input" placeholder="Enter contact number">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel" onclick="closeModal('createAdminModal')">Cancel</button>
                    <button type="submit" name="create_admin" class="btn-submit">Create Admin</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Edit Admin Modal -->
    <div id="editAdminModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Edit Admin</h3>
            </div>
            <form method="POST">
                <input type="hidden" name="edit_admin_id" id="editAdminId">
                <div class="modal-body">
                    <div class="form-group">
                        <label class="form-label">Username</label>
                        <input type="text" name="edit_username" id="editUsername" class="form-input" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Email</label>
                        <input type="email" name="edit_email" id="editEmail" class="form-input" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">New Password (leave empty to keep current)</label>
                        <input type="password" name="edit_password" class="form-input" placeholder="Enter new password">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Contact</label>
                        <input type="number" name="edit_contact" id="editContact" class="form-input">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel" onclick="closeModal('editAdminModal')">Cancel</button>
                    <button type="submit" name="edit_admin" class="btn-submit">Update Admin</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('open');
        }
        
        function toggleDropdown(element) {
            element.classList.toggle('expanded');
            const dropdown = element.nextElementSibling;
            dropdown.classList.toggle('expanded');
            dropdown.classList.toggle('collapsed');
        }
        
        function showModal(modalId) {
            document.getElementById(modalId).classList.add('show');
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('show');
        }
        
        // Delete User
        function confirmDeleteUser(userId, username) {
            document.getElementById('deleteUserId').value = userId;
            document.getElementById('deleteUserName').textContent = username;
            showModal('deleteUserModal');
        }
        
        // Delete Owner
        function confirmDeleteOwner(ownerId, username) {
            document.getElementById('deleteOwnerId').value = ownerId;
            document.getElementById('deleteOwnerName').textContent = username;
            showModal('deleteOwnerModal');
        }
        
        // Delete Admin
        function confirmDeleteAdmin(adminId, username) {
            document.getElementById('deleteAdminId').value = adminId;
            document.getElementById('deleteAdminName').textContent = username;
            showModal('deleteAdminModal');
        }
        
        // Create Admin
        function showCreateAdminModal() {
            showModal('createAdminModal');
        }
        
        // Edit Admin
        function showEditAdminModal(adminId, username, email, contact) {
            document.getElementById('editAdminId').value = adminId;
            document.getElementById('editUsername').value = username;
            document.getElementById('editEmail').value = email;
            document.getElementById('editContact').value = contact;
            showModal('editAdminModal');
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.classList.remove('show');
            }
        }
        
        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(e) {
            const sidebar = document.getElementById('sidebar');
            const menuBtn = document.querySelector('.mobile-menu-btn');
            
            if (window.innerWidth <= 1024 && 
                !sidebar.contains(e.target) && 
                !menuBtn.contains(e.target) && 
                sidebar.classList.contains('open')) {
                sidebar.classList.remove('open');
            }
        });
    </script>
</body>
</html>
