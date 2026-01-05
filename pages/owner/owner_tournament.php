<?php
session_start();
require_once __DIR__ . '/../../connect.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Owner') {
    header('Location: ../../public/login.php');
    exit;
}

$owner_id = $_SESSION['owner_id'];

// Get owner info
$sql = "SELECT username FROM owners WHERE owner_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $owner_id);
$stmt->execute();
$stmt->bind_result($username);
$stmt->fetch();
$stmt->close();

// Get owner's turfs for dropdown
$turfs_query = "SELECT turf_id, turf_name FROM turfs WHERE owner_id = ? AND status = 'accepted'";
$stmt = $conn->prepare($turfs_query);
$stmt->bind_param("i", $owner_id);
$stmt->execute();
$turfs_result = $stmt->get_result();
$owner_turfs = [];
while ($row = $turfs_result->fetch_assoc()) {
    $owner_turfs[] = $row;
}
$stmt->close();

// Get existing tournament requests
$requests_query = "SELECT tr.*, t.turf_name 
                   FROM tournament_requests tr 
                   JOIN turfs t ON tr.turf_id = t.turf_id 
                   WHERE tr.owner_id = ? 
                   ORDER BY tr.request_id DESC";
$stmt = $conn->prepare($requests_query);
$stmt->bind_param("i", $owner_id);
$stmt->execute();
$requests_result = $stmt->get_result();
$tournament_requests = [];
while ($row = $requests_result->fetch_assoc()) {
    $tournament_requests[] = $row;
}
$stmt->close();

$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $turf_id = $_POST['turf_id'];
    $tournament_name = trim($_POST['tournament_name']);
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $ticket_price = floatval($_POST['ticket_price']);
    $max_participants = intval($_POST['max_participants']);
    $description = trim($_POST['description']);

    // Validate turf belongs to owner
    $check_query = "SELECT turf_id FROM turfs WHERE turf_id = ? AND owner_id = ?";
    $stmt = $conn->prepare($check_query);
    $stmt->bind_param("ii", $turf_id, $owner_id);
    $stmt->execute();
    $check_result = $stmt->get_result();
    
    if ($check_result->num_rows === 0) {
        $error_message = "Invalid turf selected.";
    } elseif (strtotime($end_date) < strtotime($start_date)) {
        $error_message = "End date must be after start date.";
    } elseif ($ticket_price < 0) {
        $error_message = "Ticket price cannot be negative.";
    } elseif ($max_participants < 1) {
        $error_message = "Max participants must be at least 1.";
    } else {
        $query = "INSERT INTO tournament_requests (turf_id, owner_id, tournament_name, start_date, end_date, description, ticket_price, max_participants)
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("iissssdi", $turf_id, $owner_id, $tournament_name, $start_date, $end_date, $description, $ticket_price, $max_participants);
        
        if ($stmt->execute()) {
            $success_message = "Tournament request submitted successfully! Waiting for admin approval.";
            // Refresh the page to show new request
            header("Location: owner_tournament.php?success=1");
            exit;
        } else {
            $error_message = "Error submitting request: " . $stmt->error;
        }
    }
}

if (isset($_GET['success'])) {
    $success_message = "Tournament request submitted successfully! Waiting for admin approval.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request Tournament - Instant Turf</title>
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
            background: linear-gradient(135deg, var(--warning) 0%, #d97706 100%);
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
        
        .content-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
        }
        
        @media (max-width: 1200px) {
            .content-grid {
                grid-template-columns: 1fr;
            }
        }
        
        /* Form Card */
        .form-card {
            background: var(--white);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-md);
            overflow: hidden;
        }
        
        .form-card-header {
            padding: 1.25rem 1.5rem;
            border-bottom: 1px solid var(--gray-100);
            background: var(--gray-50);
        }
        
        .form-card-title {
            font-size: 1rem;
            font-weight: 600;
            color: var(--gray-800);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .form-card-title svg {
            width: 20px;
            height: 20px;
            color: var(--primary);
        }
        
        .form-card-body {
            padding: 1.5rem;
        }
        
        /* Requests List */
        .requests-card {
            background: var(--white);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-md);
            overflow: hidden;
        }
        
        .requests-list {
            max-height: 500px;
            overflow-y: auto;
        }
        
        .request-item {
            padding: 1.25rem 1.5rem;
            border-bottom: 1px solid var(--gray-100);
            transition: var(--transition);
        }
        
        .request-item:last-child {
            border-bottom: none;
        }
        
        .request-item:hover {
            background: var(--gray-50);
        }
        
        .request-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 0.75rem;
        }
        
        .request-name {
            font-size: 1rem;
            font-weight: 600;
            color: var(--gray-800);
        }
        
        .request-turf {
            font-size: 0.8rem;
            color: var(--gray-500);
            margin-top: 0.125rem;
        }
        
        .request-status {
            padding: 0.25rem 0.625rem;
            border-radius: var(--radius-full);
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .request-status.pending {
            background: #fef3c7;
            color: #d97706;
        }
        
        .request-status.approved {
            background: #dcfce7;
            color: #16a34a;
        }
        
        .request-status.rejected {
            background: #fee2e2;
            color: #dc2626;
        }
        
        .request-dates {
            display: flex;
            gap: 1.5rem;
            margin-bottom: 0.5rem;
        }
        
        .request-date {
            font-size: 0.8rem;
            color: var(--gray-600);
            display: flex;
            align-items: center;
            gap: 0.375rem;
        }
        
        .request-date svg {
            width: 14px;
            height: 14px;
            color: var(--gray-400);
        }
        
        .request-description {
            font-size: 0.85rem;
            color: var(--gray-500);
            line-height: 1.5;
        }
        
        .no-requests {
            padding: 3rem 1.5rem;
            text-align: center;
            color: var(--gray-500);
        }
        
        .no-requests svg {
            width: 48px;
            height: 48px;
            color: var(--gray-300);
            margin-bottom: 1rem;
        }
        
        /* Alerts */
        .alert {
            padding: 1rem 1.25rem;
            border-radius: var(--radius-md);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .alert-success {
            background: #dcfce7;
            color: #16a34a;
            border: 1px solid #bbf7d0;
        }
        
        .alert-error {
            background: #fee2e2;
            color: #dc2626;
            border: 1px solid #fecaca;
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
            color: var(--warning);
        }
        
        .mobile-menu-btn {
            background: none;
            border: none;
            padding: 0.5rem;
            cursor: pointer;
            color: var(--gray-600);
        }
        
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
            
            .mobile-header {
                display: flex;
            }
            
            .main-content {
                padding-top: 5rem;
            }
        }
    </style>
</head>
<body>
    <!-- Mobile Header -->
    <div class="mobile-header">
        <span class="mobile-header-brand">Owner Panel</span>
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
            <a href="owner_dashboard_login.php" class="sidebar-brand">Instant Turf</a>
        </div>
        
        <div class="sidebar-user">
            <div class="sidebar-user-avatar">
                <?php echo strtoupper(substr($username, 0, 1)); ?>
            </div>
            <div class="sidebar-user-name"><?php echo htmlspecialchars($username); ?></div>
            <div class="sidebar-user-role">Turf Owner</div>
        </div>
        
        <nav class="sidebar-nav">
            <a href="owner_dashboard_login.php" class="sidebar-link">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="3" width="7" height="7"></rect>
                    <rect x="14" y="3" width="7" height="7"></rect>
                    <rect x="14" y="14" width="7" height="7"></rect>
                    <rect x="3" y="14" width="7" height="7"></rect>
                </svg>
                Dashboard
            </a>
            <a href="owner_dashboard.php" class="sidebar-link">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                Add New Turf
            </a>
            <a href="owner_bookCheck.php" class="sidebar-link">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                    <line x1="16" y1="2" x2="16" y2="6"></line>
                    <line x1="8" y1="2" x2="8" y2="6"></line>
                    <line x1="3" y1="10" x2="21" y2="10"></line>
                </svg>
                View Bookings
            </a>
            <a href="owner_tournament.php" class="sidebar-link active">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"></path>
                    <path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"></path>
                    <path d="M4 22h16"></path>
                    <path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"></path>
                </svg>
                Tournaments
            </a>
            <a href="../../public/logout.php" class="sidebar-link" style="margin-top: auto; color: #ef4444;">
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
            <h1 class="page-title">Request Tournament</h1>
            <p class="page-subtitle">Submit a tournament request for admin approval</p>
        </div>
        
        <?php if ($success_message): ?>
            <div class="alert alert-success">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                    <polyline points="22 4 12 14.01 9 11.01"></polyline>
                </svg>
                <?php echo htmlspecialchars($success_message); ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error_message): ?>
            <div class="alert alert-error">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="15" y1="9" x2="9" y2="15"></line>
                    <line x1="9" y1="9" x2="15" y2="15"></line>
                </svg>
                <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>
        
        <div class="content-grid">
            <!-- Request Form -->
            <div class="form-card">
                <div class="form-card-header">
                    <h2 class="form-card-title">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"></path>
                            <path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"></path>
                            <path d="M4 22h16"></path>
                            <path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"></path>
                        </svg>
                        New Tournament Request
                    </h2>
                </div>
                <div class="form-card-body">
                    <?php if (empty($owner_turfs)): ?>
                        <div class="no-requests">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"></circle>
                                <line x1="12" y1="8" x2="12" y2="12"></line>
                                <line x1="12" y1="16" x2="12.01" y2="16"></line>
                            </svg>
                            <p>You don't have any approved turfs yet. Add a turf first and wait for admin approval.</p>
                            <a href="owner_dashboard.php" class="btn btn-primary" style="margin-top: 1rem;">Add New Turf</a>
                        </div>
                    <?php else: ?>
                        <form method="POST" action="">
                            <div class="form-group">
                                <label class="form-label">Select Turf</label>
                                <select name="turf_id" class="form-input" required>
                                    <option value="">Choose a turf...</option>
                                    <?php foreach ($owner_turfs as $turf): ?>
                                        <option value="<?php echo $turf['turf_id']; ?>">
                                            <?php echo htmlspecialchars($turf['turf_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Tournament Name</label>
                                <input type="text" name="tournament_name" class="form-input" placeholder="e.g., Summer Football Cup 2024" required>
                            </div>
                            
                            <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                                <div class="form-group">
                                    <label class="form-label">Start Date</label>
                                    <input type="date" name="start_date" class="form-input" min="<?php echo date('Y-m-d'); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">End Date</label>
                                    <input type="date" name="end_date" class="form-input" min="<?php echo date('Y-m-d'); ?>" required>
                                </div>
                            </div>
                            
                            <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                                <div class="form-group">
                                    <label class="form-label">Ticket Price (BDT)</label>
                                    <input type="number" name="ticket_price" class="form-input" min="0" step="0.01" placeholder="e.g., 500" required>
                                    <small style="color: var(--gray-500); font-size: 0.75rem;">Price per ticket for spectators</small>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Max Participants</label>
                                    <input type="number" name="max_participants" class="form-input" min="1" max="10000" placeholder="e.g., 100" required>
                                    <small style="color: var(--gray-500); font-size: 0.75rem;">Maximum number of tickets available</small>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Description (Optional)</label>
                                <textarea name="description" class="form-input" rows="4" placeholder="Describe the tournament, rules, prizes, etc."></textarea>
                            </div>
                            
                            <button type="submit" class="btn btn-primary btn-block">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <line x1="22" y1="2" x2="11" y2="13"></line>
                                    <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                                </svg>
                                Submit Request
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Previous Requests -->
            <div class="requests-card">
                <div class="form-card-header">
                    <h2 class="form-card-title">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 16 14"></polyline>
                        </svg>
                        Your Requests
                    </h2>
                </div>
                <div class="requests-list">
                    <?php if (empty($tournament_requests)): ?>
                        <div class="no-requests">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"></path>
                                <path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"></path>
                                <path d="M4 22h16"></path>
                                <path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"></path>
                            </svg>
                            <p>No tournament requests yet.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($tournament_requests as $request): ?>
                            <div class="request-item">
                                <div class="request-header">
                                    <div>
                                        <div class="request-name"><?php echo htmlspecialchars($request['tournament_name']); ?></div>
                                        <div class="request-turf"><?php echo htmlspecialchars($request['turf_name']); ?></div>
                                    </div>
                                    <span class="request-status <?php echo strtolower($request['status'] ?? 'pending'); ?>">
                                        <?php echo htmlspecialchars($request['status'] ?? 'Pending'); ?>
                                    </span>
                                </div>
                                <div class="request-dates">
                                    <span class="request-date">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                                            <line x1="16" y1="2" x2="16" y2="6"></line>
                                            <line x1="8" y1="2" x2="8" y2="6"></line>
                                            <line x1="3" y1="10" x2="21" y2="10"></line>
                                        </svg>
                                        <?php echo date('d M Y', strtotime($request['start_date'])); ?>
                                    </span>
                                    <span class="request-date">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <line x1="5" y1="12" x2="19" y2="12"></line>
                                            <polyline points="12 5 19 12 12 19"></polyline>
                                        </svg>
                                        <?php echo date('d M Y', strtotime($request['end_date'])); ?>
                                    </span>
                                </div>
                                <div class="request-dates" style="margin-top: 0.5rem;">
                                    <span class="request-date">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <line x1="12" y1="1" x2="12" y2="23"></line>
                                            <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
                                        </svg>
                                        ৳<?php echo number_format($request['ticket_price'] ?? 0, 2); ?>/ticket
                                    </span>
                                    <span class="request-date">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                            <circle cx="9" cy="7" r="4"></circle>
                                        </svg>
                                        Max: <?php echo number_format($request['max_participants'] ?? 0); ?> tickets
                                    </span>
                                </div>
                                <?php if (!empty($request['description'])): ?>
                                    <p class="request-description"><?php echo htmlspecialchars(substr($request['description'], 0, 100)) . (strlen($request['description']) > 100 ? '...' : ''); ?></p>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
    
    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('open');
        }
        
        // Date validation
        document.querySelector('input[name="start_date"]')?.addEventListener('change', function() {
            document.querySelector('input[name="end_date"]').min = this.value;
        });
        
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

<?php
$conn->close();
?>
