<?php
session_start();
require_once __DIR__ . '/../../connect.php';

if (!isset($_SESSION['owner_id'])) {
    header("Location: ../../public/login.php");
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

$query = "
    SELECT 
        t.turf_id, 
        t.turf_name, 
        b.booking_id,
        b.booking_date, 
        b.time_slot,
        b.status as booking_status,
        b.created_at,
        u.username as customer_name,
        u.email as customer_email,
        tt.price_per_slot
    FROM turfs t
    LEFT JOIN bookings b ON t.turf_id = b.turf_id
    LEFT JOIN users u ON b.user_id = u.user_id
    LEFT JOIN turf_types tt ON t.turf_id = tt.turf_id
    WHERE t.owner_id = ?
    ORDER BY t.turf_id, b.booking_date DESC, b.time_slot";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $owner_id);
$stmt->execute();
$result = $stmt->get_result();

$turf_bookings = [];
while ($row = $result->fetch_assoc()) {
    $turf_id = $row['turf_id'];
    $turf_name = $row['turf_name'];

    if (!isset($turf_bookings[$turf_id])) {
        $turf_bookings[$turf_id] = [
            'turf_name' => $turf_name,
            'bookings' => [],
        ];
    }

    if ($row['booking_date'] !== null) {
        $turf_bookings[$turf_id]['bookings'][] = [
            'booking_id' => $row['booking_id'],
            'customer_name' => $row['customer_name'],
            'customer_email' => $row['customer_email'],
            'booking_date' => $row['booking_date'],
            'time_slot' => $row['time_slot'],
            'status' => $row['booking_status'],
            'price' => $row['price_per_slot'],
            'created_at' => $row['created_at'],
        ];
    }
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Bookings - Instant Turf</title>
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
        
        /* Turf Section */
        .turf-section {
            background: var(--white);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-md);
            margin-bottom: 2rem;
            overflow: hidden;
        }
        
        .turf-section-header {
            padding: 1.25rem 1.5rem;
            background: linear-gradient(135deg, #1e3a5f 0%, #2d5a87 100%);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .turf-section-name {
            font-size: 1.1rem;
            font-weight: 700;
            color: white;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .turf-section-name svg {
            width: 20px;
            height: 20px;
        }
        
        .booking-count {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: var(--radius-full);
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .turf-section-body {
            padding: 0;
        }
        
        /* Bookings Table */
        .bookings-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .bookings-table th {
            text-align: left;
            padding: 1rem 1.5rem;
            background: var(--gray-50);
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--gray-500);
            text-transform: uppercase;
            letter-spacing: 0.05em;
            border-bottom: 1px solid var(--gray-100);
        }
        
        .bookings-table td {
            padding: 1rem 1.5rem;
            border-bottom: 1px solid var(--gray-100);
            font-size: 0.9rem;
            color: var(--gray-700);
        }
        
        .bookings-table tr:last-child td {
            border-bottom: none;
        }
        
        .bookings-table tr:hover {
            background: var(--gray-50);
        }
        
        .customer-info {
            display: flex;
            flex-direction: column;
            gap: 0.125rem;
        }
        
        .customer-name {
            font-weight: 600;
            color: var(--gray-800);
        }
        
        .customer-email {
            font-size: 0.8rem;
            color: var(--gray-500);
        }
        
        .booking-status {
            display: inline-block;
            padding: 0.25rem 0.625rem;
            border-radius: var(--radius-full);
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .booking-status.reserved, .booking-status.confirmed {
            background: #dcfce7;
            color: #16a34a;
        }
        
        .booking-status.hold, .booking-status.pending {
            background: #fef3c7;
            color: #d97706;
        }
        
        .booking-status.cancelled {
            background: #fee2e2;
            color: #dc2626;
        }
        
        .booking-status.completed {
            background: #dbeafe;
            color: #2563eb;
        }
        
        .booking-price {
            font-weight: 600;
            color: var(--primary);
        }
        
        .no-bookings-message {
            padding: 2rem 1.5rem;
            text-align: center;
            color: var(--gray-500);
            font-style: italic;
        }
        
        .no-turfs {
            text-align: center;
            padding: 4rem 2rem;
            background: var(--white);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-md);
        }
        
        .no-turfs svg {
            width: 80px;
            height: 80px;
            color: var(--gray-300);
            margin-bottom: 1.5rem;
        }
        
        .no-turfs h3 {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--gray-700);
            margin-bottom: 0.5rem;
        }
        
        .no-turfs p {
            color: var(--gray-500);
            margin-bottom: 1.5rem;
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
            
            .bookings-table {
                display: block;
                overflow-x: auto;
            }
        }
        
        /* Responsive table for mobile */
        @media (max-width: 768px) {
            .bookings-table thead {
                display: none;
            }
            
            .bookings-table tr {
                display: block;
                padding: 1rem;
                border-bottom: 1px solid var(--gray-100);
            }
            
            .bookings-table td {
                display: flex;
                justify-content: space-between;
                padding: 0.5rem 0;
                border: none;
            }
            
            .bookings-table td:before {
                content: attr(data-label);
                font-weight: 600;
                color: var(--gray-500);
                font-size: 0.75rem;
                text-transform: uppercase;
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
            <a href="owner_bookCheck.php" class="sidebar-link active">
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
            <h1 class="page-title">Turf Bookings</h1>
            <p class="page-subtitle">View and manage bookings for your turfs</p>
        </div>
        
        <?php if (empty($turf_bookings)): ?>
            <div class="no-turfs">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                    <line x1="16" y1="2" x2="16" y2="6"></line>
                    <line x1="8" y1="2" x2="8" y2="6"></line>
                    <line x1="3" y1="10" x2="21" y2="10"></line>
                </svg>
                <h3>No Turfs or Bookings Found</h3>
                <p>You haven't added any turfs yet, or there are no bookings.</p>
                <a href="owner_dashboard.php" class="btn btn-primary">Add Your First Turf</a>
            </div>
        <?php else: ?>
            <?php foreach ($turf_bookings as $turf_id => $turf_data): ?>
                <div class="turf-section">
                    <div class="turf-section-header">
                        <span class="turf-section-name">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"></circle>
                                <path d="M12 2a14.5 14.5 0 0 0 0 20"></path>
                                <path d="M12 2a14.5 14.5 0 0 1 0 20"></path>
                                <path d="M2 12h20"></path>
                            </svg>
                            <?php echo htmlspecialchars($turf_data['turf_name']); ?>
                        </span>
                        <span class="booking-count">
                            <?php echo count($turf_data['bookings']); ?> booking<?php echo count($turf_data['bookings']) !== 1 ? 's' : ''; ?>
                        </span>
                    </div>
                    <div class="turf-section-body">
                        <?php if (empty($turf_data['bookings'])): ?>
                            <p class="no-bookings-message">No bookings for this turf yet.</p>
                        <?php else: ?>
                            <table class="bookings-table">
                                <thead>
                                    <tr>
                                        <th>Customer</th>
                                        <th>Date</th>
                                        <th>Time Slot</th>
                                        <th>Status</th>
                                        <th>Price</th>
                                        <th>Booked On</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($turf_data['bookings'] as $booking): ?>
                                        <tr>
                                            <td data-label="Customer">
                                                <div class="customer-info">
                                                    <span class="customer-name"><?php echo htmlspecialchars($booking['customer_name']); ?></span>
                                                    <span class="customer-email"><?php echo htmlspecialchars($booking['customer_email']); ?></span>
                                                </div>
                                            </td>
                                            <td data-label="Date">
                                                <?php echo date('D, d M Y', strtotime($booking['booking_date'])); ?>
                                            </td>
                                            <td data-label="Time Slot">
                                                <?php echo htmlspecialchars($booking['time_slot']); ?>
                                            </td>
                                            <td data-label="Status">
                                                <span class="booking-status <?php echo strtolower($booking['status']); ?>">
                                                    <?php echo htmlspecialchars($booking['status']); ?>
                                                </span>
                                            </td>
                                            <td data-label="Price">
                                                <span class="booking-price">
                                                    <?php echo $booking['price'] ? number_format($booking['price']) . ' BDT' : 'N/A'; ?>
                                                </span>
                                            </td>
                                            <td data-label="Booked On">
                                                <?php echo date('d M Y, g:i A', strtotime($booking['created_at'])); ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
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
    </script>
</body>
</html>

<?php
$conn->close();
?>
