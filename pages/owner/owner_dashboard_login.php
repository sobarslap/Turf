<?php
session_start();
require_once __DIR__ . '/../../connect.php';

if (!isset($_SESSION['owner_id'])) {
    header("Location: ../../public/login.php"); 
    exit;
}

$owner_id = $_SESSION['owner_id'];

// Get owner info
$owner_query = "SELECT username, turf_name, email FROM owners WHERE owner_id = ?";
$owner_stmt = $conn->prepare($owner_query);
$owner_stmt->bind_param("i", $owner_id);
$owner_stmt->execute();
$owner_result = $owner_stmt->get_result();
$owner_data = $owner_result->fetch_assoc();
$owner_name = $owner_data['username'] ?? 'Owner';

// Get accepted turfs
$query = "SELECT t.*, tt.capacity, tt.price_per_slot 
          FROM turfs t 
          LEFT JOIN turf_types tt ON t.turf_id = tt.turf_id 
          WHERE t.owner_id = ? AND t.status = 'accepted'";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $owner_id);
$stmt->execute();
$result = $stmt->get_result();
$turf_count = $result->num_rows;

// Get pending turfs
$pending_query = "SELECT COUNT(*) as count FROM turfs WHERE owner_id = ? AND status = 'pending'";
$pending_stmt = $conn->prepare($pending_query);
$pending_stmt->bind_param("i", $owner_id);
$pending_stmt->execute();
$pending_result = $pending_stmt->get_result();
$pending_count = $pending_result->fetch_assoc()['count'];

// Get total bookings
$bookings_query = "SELECT COUNT(*) as count FROM bookings b 
                   JOIN turfs t ON b.turf_id = t.turf_id 
                   WHERE t.owner_id = ?";
$bookings_stmt = $conn->prepare($bookings_query);
$bookings_stmt->bind_param("i", $owner_id);
$bookings_stmt->execute();
$bookings_result = $bookings_stmt->get_result();
$total_bookings = $bookings_result->fetch_assoc()['count'];

// Get recent bookings
$recent_query = "SELECT b.*, t.turf_name, u.username 
                 FROM bookings b 
                 JOIN turfs t ON b.turf_id = t.turf_id 
                 JOIN users u ON b.user_id = u.user_id 
                 WHERE t.owner_id = ? 
                 ORDER BY b.created_at DESC LIMIT 5";
$recent_stmt = $conn->prepare($recent_query);
$recent_stmt->bind_param("i", $owner_id);
$recent_stmt->execute();
$recent_bookings = $recent_stmt->get_result();

// Get total lifetime earnings
$total_earnings_query = "SELECT COALESCE(SUM(p.amount), 0) as total_earnings
    FROM payments p
    JOIN bookings b ON p.booking_id = b.booking_id
    JOIN turfs t ON b.turf_id = t.turf_id
    WHERE t.owner_id = ? AND b.payment_status = 'paid'";
$total_earnings_stmt = $conn->prepare($total_earnings_query);
$total_earnings_stmt->bind_param("i", $owner_id);
$total_earnings_stmt->execute();
$total_earnings_result = $total_earnings_stmt->get_result();
$total_earnings = $total_earnings_result->fetch_assoc()['total_earnings'] ?? 0;

// Get this month's earnings
$month_earnings_query = "SELECT COALESCE(SUM(p.amount), 0) as month_earnings
    FROM payments p
    JOIN bookings b ON p.booking_id = b.booking_id
    JOIN turfs t ON b.turf_id = t.turf_id
    WHERE t.owner_id = ? 
      AND b.payment_status = 'paid'
      AND MONTH(b.booking_date) = MONTH(CURRENT_DATE())
      AND YEAR(b.booking_date) = YEAR(CURRENT_DATE())";
$month_earnings_stmt = $conn->prepare($month_earnings_query);
$month_earnings_stmt->bind_param("i", $owner_id);
$month_earnings_stmt->execute();
$month_earnings_result = $month_earnings_stmt->get_result();
$month_earnings = $month_earnings_result->fetch_assoc()['month_earnings'] ?? 0;

// Get last 6 months earnings for chart
$chart_data_query = "SELECT 
    DATE_FORMAT(b.booking_date, '%Y-%m') as month,
    DATE_FORMAT(b.booking_date, '%b %Y') as month_label,
    COALESCE(SUM(p.amount), 0) as earnings,
    COUNT(b.booking_id) as bookings
    FROM bookings b
    JOIN turfs t ON b.turf_id = t.turf_id
    LEFT JOIN payments p ON b.booking_id = p.booking_id
    WHERE t.owner_id = ? 
      AND b.payment_status = 'paid'
      AND b.booking_date >= DATE_SUB(CURRENT_DATE(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(b.booking_date, '%Y-%m'), DATE_FORMAT(b.booking_date, '%b %Y')
    ORDER BY month ASC";
$chart_stmt = $conn->prepare($chart_data_query);
$chart_stmt->bind_param("i", $owner_id);
$chart_stmt->execute();
$chart_result = $chart_stmt->get_result();

$chart_labels = [];
$chart_earnings = [];
$chart_bookings = [];
while ($row = $chart_result->fetch_assoc()) {
    $chart_labels[] = $row['month_label'];
    $chart_earnings[] = (float)$row['earnings'];
    $chart_bookings[] = (int)$row['bookings'];
}

// Get per-turf analytics
$turf_analytics_query = "SELECT 
    t.turf_id,
    t.turf_name,
    COUNT(b.booking_id) as total_bookings,
    COALESCE(SUM(p.amount), 0) as total_earnings
    FROM turfs t
    LEFT JOIN bookings b ON t.turf_id = b.turf_id AND b.payment_status = 'paid'
    LEFT JOIN payments p ON b.booking_id = p.booking_id
    WHERE t.owner_id = ? AND t.status = 'accepted'
    GROUP BY t.turf_id, t.turf_name
    ORDER BY total_earnings DESC";
$turf_analytics_stmt = $conn->prepare($turf_analytics_query);
$turf_analytics_stmt->bind_param("i", $owner_id);
$turf_analytics_stmt->execute();
$turf_analytics_result = $turf_analytics_stmt->get_result();

// Get tournament stats for owner's turfs
$tournament_stats_query = "SELECT 
    COUNT(DISTINCT tour.tournament_id) as total_tournaments,
    COALESCE(SUM(tb.total_amount), 0) as tournament_earnings,
    COALESCE(SUM(tb.ticket_count), 0) as total_tickets_sold,
    COUNT(DISTINCT tb.booking_id) as total_tournament_bookings
    FROM tournaments tour
    JOIN turfs t ON tour.turf_id = t.turf_id
    LEFT JOIN tournament_bookings tb ON tour.tournament_id = tb.tournament_id AND tb.booking_status != 'cancelled'
    WHERE t.owner_id = ?";
$tournament_stats_stmt = $conn->prepare($tournament_stats_query);
$tournament_stats_stmt->bind_param("i", $owner_id);
$tournament_stats_stmt->execute();
$tournament_stats_result = $tournament_stats_stmt->get_result();
$tournament_stats = $tournament_stats_result->fetch_assoc();
$total_tournaments = $tournament_stats['total_tournaments'] ?? 0;
$tournament_earnings = $tournament_stats['tournament_earnings'] ?? 0;
$total_tickets_sold = $tournament_stats['total_tickets_sold'] ?? 0;
$total_tournament_bookings = $tournament_stats['total_tournament_bookings'] ?? 0;

// Get tournament-wise breakdown
$tournament_breakdown_query = "SELECT 
    tour.tournament_id,
    tour.tournament_name,
    tour.start_date,
    tour.end_date,
    t.turf_name,
    COUNT(tb.booking_id) as bookings_count,
    COALESCE(SUM(tb.ticket_count), 0) as tickets_sold,
    COALESCE(SUM(tb.total_amount), 0) as earnings,
    COALESCE(AVG(tr.rating), 0) as avg_rating,
    COUNT(tr.review_id) as review_count
    FROM tournaments tour
    JOIN turfs t ON tour.turf_id = t.turf_id
    LEFT JOIN tournament_bookings tb ON tour.tournament_id = tb.tournament_id AND tb.booking_status != 'cancelled'
    LEFT JOIN tournament_reviews tr ON tour.tournament_id = tr.tournament_id
    WHERE t.owner_id = ?
    GROUP BY tour.tournament_id, tour.tournament_name, tour.start_date, tour.end_date, t.turf_name
    ORDER BY tour.start_date DESC";
$tournament_breakdown_stmt = $conn->prepare($tournament_breakdown_query);
$tournament_breakdown_stmt->bind_param("i", $owner_id);
$tournament_breakdown_stmt->execute();
$tournament_breakdown_result = $tournament_breakdown_stmt->get_result();

// Get recent tournament reviews for owner's turfs
$tournament_reviews_query = "SELECT 
    tr.rating,
    tr.review_text,
    tr.created_at,
    u.username,
    tour.tournament_name,
    t.turf_name
    FROM tournament_reviews tr
    JOIN tournaments tour ON tr.tournament_id = tour.tournament_id
    JOIN turfs t ON tour.turf_id = t.turf_id
    JOIN users u ON tr.user_id = u.user_id
    WHERE t.owner_id = ?
    ORDER BY tr.created_at DESC
    LIMIT 10";
$tournament_reviews_stmt = $conn->prepare($tournament_reviews_query);
$tournament_reviews_stmt->bind_param("i", $owner_id);
$tournament_reviews_stmt->execute();
$tournament_reviews_result = $tournament_reviews_stmt->get_result();

// Get recent tournament bookings (detailed list)
$tournament_bookings_query = "SELECT 
    tb.booking_id,
    tb.ticket_count,
    tb.ticket_price,
    tb.total_amount,
    tb.booking_status,
    tb.created_at,
    u.username,
    u.email,
    tour.tournament_name,
    tour.start_date,
    tour.end_date,
    t.turf_name
    FROM tournament_bookings tb
    JOIN tournaments tour ON tb.tournament_id = tour.tournament_id
    JOIN turfs t ON tour.turf_id = t.turf_id
    JOIN users u ON tb.user_id = u.user_id
    WHERE t.owner_id = ? AND tb.booking_status != 'cancelled'
    ORDER BY tb.created_at DESC
    LIMIT 20";
$tournament_bookings_stmt = $conn->prepare($tournament_bookings_query);
$tournament_bookings_stmt->bind_param("i", $owner_id);
$tournament_bookings_stmt->execute();
$tournament_bookings_result = $tournament_bookings_stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Owner Dashboard - Instant Turf</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../public/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: var(--white);
            padding: 1.5rem;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-md);
            display: flex;
            align-items: flex-start;
            gap: 1rem;
        }
        
        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: var(--radius-md);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        
        .stat-icon.primary {
            background: var(--primary-light);
            color: var(--primary-dark);
        }
        
        .stat-icon.secondary {
            background: #dbeafe;
            color: var(--secondary-dark);
        }
        
        .stat-icon.warning {
            background: var(--warning-light);
            color: #b45309;
        }
        
        .stat-icon.success {
            background: #dcfce7;
            color: #166534;
        }
        
        .stat-icon.earnings {
            background: #fef3c7;
            color: #92400e;
        }
        
        .chart-container {
            position: relative;
            height: 300px;
            width: 100%;
        }
        
        .stat-content {
            flex: 1;
        }
        
        .stat-value {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--gray-900);
            line-height: 1;
            margin-bottom: 0.25rem;
        }
        
        .stat-label {
            font-size: 0.875rem;
            color: var(--gray-500);
        }
        
        .turf-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .turf-card {
            background: var(--white);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-md);
            overflow: hidden;
        }
        
        .turf-card-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            padding: 1.5rem;
            color: white;
        }
        
        .turf-card-name {
            font-size: 1.25rem;
            font-weight: 700;
            margin-bottom: 0.25rem;
        }
        
        .turf-card-location {
            display: flex;
            align-items: center;
            gap: 0.375rem;
            font-size: 0.875rem;
            opacity: 0.9;
        }
        
        .turf-card-body {
            padding: 1.5rem;
        }
        
        .turf-detail-row {
            display: flex;
            justify-content: space-between;
            padding: 0.75rem 0;
            border-bottom: 1px solid var(--gray-100);
        }
        
        .turf-detail-row:last-child {
            border-bottom: none;
        }
        
        .turf-detail-label {
            font-size: 0.875rem;
            color: var(--gray-500);
        }
        
        .turf-detail-value {
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--gray-800);
        }
        
        .dashboard-card {
            background: var(--white);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-md);
            overflow: hidden;
            margin-bottom: 2rem;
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
        
        .recent-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .recent-table th,
        .recent-table td {
            padding: 1rem 1.5rem;
            text-align: left;
            font-size: 0.875rem;
        }
        
        .recent-table th {
            background: var(--gray-50);
            font-weight: 600;
            color: var(--gray-600);
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        
        .recent-table tr:not(:last-child) td {
            border-bottom: 1px solid var(--gray-100);
        }
        
        .status-badge {
            display: inline-flex;
            padding: 0.25rem 0.75rem;
            font-size: 0.75rem;
            font-weight: 600;
            border-radius: var(--radius-full);
        }
        
        .status-badge.reserved {
            background: var(--success-light);
            color: var(--primary-dark);
        }
        
        .status-badge.hold {
            background: var(--warning-light);
            color: #92400e;
        }
        
        .status-badge.pending {
            background: #dbeafe;
            color: var(--secondary-dark);
        }
        
        .status-badge.status-confirmed {
            background: #dcfce7;
            color: #16a34a;
        }
        
        .status-badge.status-cancelled {
            background: #fee2e2;
            color: #dc2626;
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: var(--gray-500);
        }
        
        .empty-state svg {
            width: 64px;
            height: 64px;
            color: var(--gray-300);
            margin-bottom: 1rem;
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
                <?php echo strtoupper(substr($owner_name, 0, 1)); ?>
            </div>
            <div class="sidebar-user-name"><?php echo htmlspecialchars($owner_name); ?></div>
            <div class="sidebar-user-role">Turf Owner</div>
        </div>
        
        <nav class="sidebar-nav">
            <a href="owner_dashboard_login.php" class="sidebar-link active">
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
            <a href="owner_tournament.php" class="sidebar-link">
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
            <h1 class="page-title">Welcome back, <?php echo htmlspecialchars($owner_name); ?>!</h1>
            <p class="page-subtitle">Manage your turfs and view bookings</p>
        </div>
        
        <!-- Stats Grid -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon primary">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                        <line x1="3" y1="9" x2="21" y2="9"></line>
                        <line x1="9" y1="21" x2="9" y2="9"></line>
                    </svg>
                </div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo $turf_count; ?></div>
                    <div class="stat-label">Active Turfs</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon secondary">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                        <line x1="16" y1="2" x2="16" y2="6"></line>
                        <line x1="8" y1="2" x2="8" y2="6"></line>
                        <line x1="3" y1="10" x2="21" y2="10"></line>
                    </svg>
                </div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo $total_bookings; ?></div>
                    <div class="stat-label">Total Bookings</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon warning">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <polyline points="12 6 12 12 16 14"></polyline>
                    </svg>
                </div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo $pending_count; ?></div>
                    <div class="stat-label">Pending Approval</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon success">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="12" y1="1" x2="12" y2="23"></line>
                        <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
                    </svg>
                </div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo number_format($total_earnings); ?> BDT</div>
                    <div class="stat-label">Total Earnings</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon earnings">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                        <line x1="16" y1="2" x2="16" y2="6"></line>
                        <line x1="8" y1="2" x2="8" y2="6"></line>
                        <line x1="3" y1="10" x2="21" y2="10"></line>
                        <line x1="12" y1="14" x2="12" y2="18"></line>
                        <path d="M15 16H9"></path>
                    </svg>
                </div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo number_format($month_earnings); ?> BDT</div>
                    <div class="stat-label">This Month</div>
                </div>
            </div>
        </div>
        
        <!-- Earnings Analytics Section -->
        <div class="dashboard-card" style="margin-bottom: 2rem;">
            <div class="dashboard-card-header">
                <h3 class="dashboard-card-title">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="18" y1="20" x2="18" y2="10"></line>
                        <line x1="12" y1="20" x2="12" y2="4"></line>
                        <line x1="6" y1="20" x2="6" y2="14"></line>
                    </svg>
                    Monthly Earnings (Last 6 Months)
                </h3>
            </div>
            <div class="dashboard-card-body" style="padding: 1.5rem;">
                <?php if (count($chart_labels) > 0): ?>
                    <div class="chart-container">
                        <canvas id="earningsChart"></canvas>
                    </div>
                <?php else: ?>
                    <div class="empty-state" style="padding: 2rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="color: var(--gray-300); margin-bottom: 1rem;">
                            <line x1="18" y1="20" x2="18" y2="10"></line>
                            <line x1="12" y1="20" x2="12" y2="4"></line>
                            <line x1="6" y1="20" x2="6" y2="14"></line>
                        </svg>
                        <h3 style="color: var(--gray-600); margin-bottom: 0.5rem;">No Earnings Data Yet</h3>
                        <p style="color: var(--gray-500);">Earnings will appear here once you have paid bookings.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Turf Performance Table -->
        <div class="dashboard-card" style="margin-bottom: 2rem;">
            <div class="dashboard-card-header">
                <h3 class="dashboard-card-title">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 3v18h18"></path>
                        <path d="M18.7 8l-5.1 5.2-2.8-2.7L7 14.3"></path>
                    </svg>
                    Turf Performance
                </h3>
            </div>
            <div class="dashboard-card-body" style="padding: 0;">
                <table class="recent-table">
                    <thead>
                        <tr>
                            <th>Turf Name</th>
                            <th>Total Bookings</th>
                            <th>Total Earnings</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($turf_analytics_result && $turf_analytics_result->num_rows > 0): ?>
                            <?php while ($turf_data = $turf_analytics_result->fetch_assoc()): ?>
                                <tr>
                                    <td style="font-weight: 500;"><?php echo htmlspecialchars($turf_data['turf_name']); ?></td>
                                    <td><?php echo number_format($turf_data['total_bookings']); ?> bookings</td>
                                    <td style="font-weight: 600; color: var(--primary-dark);"><?php echo number_format($turf_data['total_earnings']); ?> BDT</td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" style="text-align: center; color: var(--gray-500); padding: 2rem;">No turf data available</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Tournament Analytics Section -->
        <?php if ($total_tournaments > 0): ?>
        <h2 style="font-size: 1.25rem; font-weight: 600; color: var(--gray-800); margin-bottom: 1rem; margin-top: 2rem;">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align: middle; margin-right: 0.5rem;">
                <path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"></path>
                <path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"></path>
                <path d="M4 22h16"></path>
                <path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"></path>
            </svg>
            Tournament Analytics
        </h2>
        
        <!-- Tournament Stats Cards -->
        <div class="stats-grid" style="margin-bottom: 1.5rem;">
            <div class="stat-card">
                <div class="stat-icon" style="background: #fef3c7; color: #d97706;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"></path>
                        <path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"></path>
                        <path d="M4 22h16"></path>
                        <path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"></path>
                    </svg>
                </div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo $total_tournaments; ?></div>
                    <div class="stat-label">Total Tournaments</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: #dbeafe; color: #2563eb;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                        <circle cx="9" cy="7" r="4"></circle>
                        <path d="M22 21v-2a4 4 0 0 0-3-3.87"></path>
                        <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                    </svg>
                </div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo number_format($total_tickets_sold); ?></div>
                    <div class="stat-label">Tickets Sold</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon success">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="12" y1="1" x2="12" y2="23"></line>
                        <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
                    </svg>
                </div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo number_format($tournament_earnings); ?> BDT</div>
                    <div class="stat-label">Tournament Earnings</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: #f3e8ff; color: #9333ea;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                        <line x1="16" y1="2" x2="16" y2="6"></line>
                        <line x1="8" y1="2" x2="8" y2="6"></line>
                        <line x1="3" y1="10" x2="21" y2="10"></line>
                        <path d="m9 16 2 2 4-4"></path>
                    </svg>
                </div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo number_format($total_tournament_bookings); ?></div>
                    <div class="stat-label">Total Bookings</div>
                </div>
            </div>
        </div>
        
        <!-- Tournament Breakdown Table -->
        <div class="dashboard-card" style="margin-bottom: 2rem;">
            <div class="dashboard-card-header">
                <h3 class="dashboard-card-title">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"></path>
                        <path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"></path>
                        <path d="M4 22h16"></path>
                        <path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"></path>
                    </svg>
                    Tournament Performance
                </h3>
            </div>
            <div class="dashboard-card-body" style="padding: 0; overflow-x: auto;">
                <table class="recent-table">
                    <thead>
                        <tr>
                            <th>Tournament</th>
                            <th>Venue</th>
                            <th>Dates</th>
                            <th>Bookings</th>
                            <th>Tickets</th>
                            <th>Earnings</th>
                            <th>Rating</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($tournament_breakdown_result && $tournament_breakdown_result->num_rows > 0): ?>
                            <?php while ($tour = $tournament_breakdown_result->fetch_assoc()): 
                                $today = date('Y-m-d');
                                if ($today < $tour['start_date']) {
                                    $status_class = 'warning';
                                } elseif ($today >= $tour['start_date'] && $today <= $tour['end_date']) {
                                    $status_class = 'success';
                                } else {
                                    $status_class = 'secondary';
                                }
                            ?>
                                <tr>
                                    <td style="font-weight: 500;"><?php echo htmlspecialchars($tour['tournament_name']); ?></td>
                                    <td><?php echo htmlspecialchars($tour['turf_name']); ?></td>
                                    <td style="font-size: 0.8rem;">
                                        <?php echo date('d M', strtotime($tour['start_date'])); ?> - <?php echo date('d M Y', strtotime($tour['end_date'])); ?>
                                    </td>
                                    <td style="font-weight: 600; color: var(--primary);"><?php echo number_format($tour['bookings_count']); ?></td>
                                    <td><?php echo number_format($tour['tickets_sold']); ?></td>
                                    <td style="font-weight: 600; color: var(--primary-dark);"><?php echo number_format($tour['earnings']); ?> BDT</td>
                                    <td>
                                        <?php if ($tour['review_count'] > 0): ?>
                                            <span style="color: #fbbf24;">
                                                <?php echo number_format($tour['avg_rating'], 1); ?> ★
                                            </span>
                                            <span style="font-size: 0.75rem; color: var(--gray-500);">
                                                (<?php echo $tour['review_count']; ?>)
                                            </span>
                                        <?php else: ?>
                                            <span style="color: var(--gray-400);">No reviews</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" style="text-align: center; color: var(--gray-500); padding: 2rem;">No tournament data available</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Recent Tournament Bookings List -->
        <?php if ($tournament_bookings_result && $tournament_bookings_result->num_rows > 0): ?>
        <div class="dashboard-card" style="margin-bottom: 2rem;">
            <div class="dashboard-card-header">
                <h3 class="dashboard-card-title">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                        <circle cx="9" cy="7" r="4"></circle>
                        <path d="M22 21v-2a4 4 0 0 0-3-3.87"></path>
                        <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                    </svg>
                    Recent Tournament Bookings
                </h3>
            </div>
            <div class="dashboard-card-body" style="padding: 0; overflow-x: auto;">
                <table class="recent-table">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Tournament</th>
                            <th>Venue</th>
                            <th>Tickets</th>
                            <th>Amount</th>
                            <th>Booked On</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($tb = $tournament_bookings_result->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <div style="font-weight: 500;"><?php echo htmlspecialchars($tb['username']); ?></div>
                                    <div style="font-size: 0.75rem; color: var(--gray-500);"><?php echo htmlspecialchars($tb['email']); ?></div>
                                </td>
                                <td>
                                    <div style="font-weight: 500;"><?php echo htmlspecialchars($tb['tournament_name']); ?></div>
                                    <div style="font-size: 0.75rem; color: var(--gray-500);">
                                        <?php echo date('d M', strtotime($tb['start_date'])); ?> - <?php echo date('d M', strtotime($tb['end_date'])); ?>
                                    </div>
                                </td>
                                <td style="font-size: 0.85rem;"><?php echo htmlspecialchars($tb['turf_name']); ?></td>
                                <td style="font-weight: 600; color: var(--primary);"><?php echo $tb['ticket_count']; ?></td>
                                <td style="font-weight: 600; color: var(--primary-dark);"><?php echo number_format($tb['total_amount']); ?> BDT</td>
                                <td style="font-size: 0.85rem; color: var(--gray-500);">
                                    <?php echo date('M d, Y', strtotime($tb['created_at'])); ?>
                                    <div style="font-size: 0.7rem;"><?php echo date('h:i A', strtotime($tb['created_at'])); ?></div>
                                </td>
                                <td>
                                    <span class="status-badge status-<?php echo $tb['booking_status']; ?>">
                                        <?php echo ucfirst($tb['booking_status']); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Tournament Reviews -->
        <!-- DEBUG: Reviews count = <?php echo $tournament_reviews_result ? $tournament_reviews_result->num_rows : 'NULL'; ?> -->
        <?php if ($tournament_reviews_result && $tournament_reviews_result->num_rows > 0): ?>
        <div class="dashboard-card" style="margin-bottom: 2rem;">
            <div class="dashboard-card-header">
                <h3 class="dashboard-card-title">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                    </svg>
                    Recent Tournament Reviews
                </h3>
            </div>
            <div class="dashboard-card-body" style="padding: 1.5rem;">
                <div style="display: flex; flex-direction: column; gap: 1rem;">
                    <?php while ($review = $tournament_reviews_result->fetch_assoc()): ?>
                        <div style="background: var(--gray-50); border-radius: var(--radius-md); padding: 1rem; border-left: 4px solid #fbbf24;">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.5rem;">
                                <div>
                                    <span style="font-weight: 600; color: var(--gray-800);"><?php echo htmlspecialchars($review['username']); ?></span>
                                    <span style="color: var(--gray-400); margin: 0 0.5rem;">•</span>
                                    <span style="font-size: 0.85rem; color: var(--gray-500);"><?php echo htmlspecialchars($review['tournament_name']); ?></span>
                                </div>
                                <div style="color: #fbbf24; font-size: 0.9rem;">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <?php echo $i <= $review['rating'] ? '★' : '☆'; ?>
                                    <?php endfor; ?>
                                </div>
                            </div>
                            <?php if (!empty($review['review_text'])): ?>
                                <p style="color: var(--gray-600); font-size: 0.9rem; margin: 0; font-style: italic;">
                                    "<?php echo htmlspecialchars($review['review_text']); ?>"
                                </p>
                            <?php endif; ?>
                            <div style="font-size: 0.75rem; color: var(--gray-400); margin-top: 0.5rem;">
                                <?php echo date('M d, Y', strtotime($review['created_at'])); ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>
        <?php endif; ?>
        
        <!-- My Turfs -->
        <h2 style="font-size: 1.25rem; font-weight: 600; color: var(--gray-800); margin-bottom: 1rem;">My Turfs</h2>
        
        <?php if ($turf_count > 0): ?>
            <div class="turf-grid">
                <?php 
                $result->data_seek(0);
                while ($row = $result->fetch_assoc()): 
                ?>
                    <div class="turf-card">
                        <div class="turf-card-header">
                            <div class="turf-card-name"><?php echo htmlspecialchars($row['turf_name']); ?></div>
                            <div class="turf-card-location">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                                    <circle cx="12" cy="10" r="3"></circle>
                                </svg>
                                <?php echo htmlspecialchars($row['location']); ?>
                            </div>
                        </div>
                        <div class="turf-card-body">
                            <div class="turf-detail-row">
                                <span class="turf-detail-label">Contact</span>
                                <span class="turf-detail-value"><?php echo htmlspecialchars($row['contact']); ?></span>
                            </div>
                            <div class="turf-detail-row">
                                <span class="turf-detail-label">Facilities</span>
                                <span class="turf-detail-value"><?php echo htmlspecialchars($row['facilities'] ?: 'N/A'); ?></span>
                            </div>
                            <div class="turf-detail-row">
                                <span class="turf-detail-label">Hours</span>
                                <span class="turf-detail-value">
                                    <?php 
                                    $open = $row['opening_time'] ? date('g:i A', strtotime($row['opening_time'])) : '';
                                    $close = $row['closing_time'] ? date('g:i A', strtotime($row['closing_time'])) : '';
                                    echo "$open - $close";
                                    ?>
                                </span>
                            </div>
                            <?php if (!empty($row['capacity'])): ?>
                            <div class="turf-detail-row">
                                <span class="turf-detail-label">Capacity</span>
                                <span class="turf-detail-value"><?php echo $row['capacity']; ?> players</span>
                            </div>
                            <?php endif; ?>
                            <?php if (!empty($row['price_per_slot'])): ?>
                            <div class="turf-detail-row">
                                <span class="turf-detail-label">Price</span>
                                <span class="turf-detail-value"><?php echo number_format($row['price_per_slot']); ?> BDT/slot</span>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="dashboard-card">
                <div class="empty-state">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                        <line x1="3" y1="9" x2="21" y2="9"></line>
                        <line x1="9" y1="21" x2="9" y2="9"></line>
                    </svg>
                    <h3>No Active Turfs</h3>
                    <p>You don't have any accepted turfs yet. Add a new turf to get started!</p>
                    <a href="owner_dashboard.php" class="btn btn-primary mt-2">Add New Turf</a>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Recent Bookings -->
        <div class="dashboard-card">
            <div class="dashboard-card-header">
                <h3 class="dashboard-card-title">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <polyline points="12 6 12 12 16 14"></polyline>
                    </svg>
                    Recent Bookings
                </h3>
                <a href="owner_bookCheck.php" class="btn btn-ghost btn-sm">View All</a>
            </div>
            <div class="dashboard-card-body" style="padding: 0;">
                <table class="recent-table">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Turf</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($recent_bookings && $recent_bookings->num_rows > 0): ?>
                            <?php while ($booking = $recent_bookings->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($booking['username']); ?></td>
                                    <td><?php echo htmlspecialchars($booking['turf_name']); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($booking['booking_date'])); ?></td>
                                    <td><?php echo htmlspecialchars($booking['time_slot']); ?></td>
                                    <td>
                                        <span class="status-badge <?php echo strtolower($booking['status']); ?>">
                                            <?php echo ucfirst($booking['status']); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" style="text-align: center; color: var(--gray-500); padding: 2rem;">No recent bookings</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
    
    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('open');
        }
        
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
        
        // Initialize Earnings Chart
        <?php if (count($chart_labels) > 0): ?>
        const ctx = document.getElementById('earningsChart').getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($chart_labels); ?>,
                datasets: [
                    {
                        label: 'Earnings (BDT)',
                        data: <?php echo json_encode($chart_earnings); ?>,
                        backgroundColor: 'rgba(34, 197, 94, 0.6)',
                        borderColor: 'rgb(34, 197, 94)',
                        borderWidth: 2,
                        borderRadius: 6,
                        yAxisID: 'y'
                    },
                    {
                        label: 'Bookings',
                        data: <?php echo json_encode($chart_bookings); ?>,
                        backgroundColor: 'rgba(59, 130, 246, 0.6)',
                        borderColor: 'rgb(59, 130, 246)',
                        borderWidth: 2,
                        borderRadius: 6,
                        yAxisID: 'y1'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            usePointStyle: true,
                            padding: 20
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0, 0, 0, 0.8)',
                        padding: 12,
                        titleFont: {
                            size: 14,
                            weight: 'bold'
                        },
                        bodyFont: {
                            size: 13
                        },
                        callbacks: {
                            label: function(context) {
                                let label = context.dataset.label || '';
                                if (label) {
                                    label += ': ';
                                }
                                if (context.dataset.label === 'Earnings (BDT)') {
                                    label += new Intl.NumberFormat().format(context.raw) + ' BDT';
                                } else {
                                    label += context.raw + ' bookings';
                                }
                                return label;
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: {
                            display: false
                        }
                    },
                    y: {
                        type: 'linear',
                        display: true,
                        position: 'left',
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Earnings (BDT)'
                        },
                        ticks: {
                            callback: function(value) {
                                return new Intl.NumberFormat().format(value);
                            }
                        }
                    },
                    y1: {
                        type: 'linear',
                        display: true,
                        position: 'right',
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Bookings'
                        },
                        grid: {
                            drawOnChartArea: false
                        }
                    }
                }
            }
        });
        <?php endif; ?>
    </script>
</body>
</html>
