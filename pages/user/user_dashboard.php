<?php
session_start();
require_once __DIR__ . '/../../connect.php';

// Check if the user is logged in and is a User
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'User') {
    header("Location: ../../public/login.php");
    exit;
}
$username = $_SESSION['username'];
$user_id = $_SESSION['user_id'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard - Instant Turf</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../public/css/style.css">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: var(--gray-50);
        }
        
        /* Custom sidebar for user */
        .sidebar {
            background: linear-gradient(180deg, #1f2937 0%, #111827 100%);
        }
        
        .sidebar-user {
            padding: 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            margin-bottom: 1rem;
        }
        
        .sidebar-user-avatar {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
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
        
        /* Filters redesign */
        .filters-card {
            background: var(--white);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-md);
            padding: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .filters-title {
            font-size: 1rem;
            font-weight: 600;
            color: var(--gray-700);
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .filters-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 1rem;
            align-items: end;
        }
        
        .filter-group label {
            display: block;
            font-size: 0.8rem;
            font-weight: 500;
            color: var(--gray-600);
            margin-bottom: 0.375rem;
        }
        
        .filter-input {
            width: 100%;
            padding: 0.625rem 0.875rem;
            font-size: 0.9rem;
            border: 2px solid var(--gray-200);
            border-radius: var(--radius-md);
            background: var(--white);
            transition: var(--transition);
        }
        
        .filter-input:focus {
            outline: none;
            border-color: var(--primary);
        }
        
        /* Turf cards grid */
        .turfs-section-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--gray-800);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .turfs-count {
            background: var(--primary-light);
            color: var(--primary-dark);
            font-size: 0.8rem;
            padding: 0.25rem 0.75rem;
            border-radius: var(--radius-full);
        }
        
        .turf-card-image {
            height: 160px;
            background: linear-gradient(135deg, var(--primary-light) 0%, #e0f2fe 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }
        
        .turf-card-image svg {
            width: 48px;
            height: 48px;
            color: var(--primary);
        }
        
        .turf-card-badge {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: var(--success);
            color: white;
            font-size: 0.7rem;
            font-weight: 600;
            padding: 0.25rem 0.5rem;
            border-radius: var(--radius-sm);
        }
        
        .turf-card-body {
            padding: 1.25rem;
        }
        
        .turf-card-name {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--gray-900);
            margin-bottom: 0.5rem;
        }
        
        .turf-card-location {
            display: flex;
            align-items: center;
            gap: 0.375rem;
            color: var(--gray-500);
            font-size: 0.875rem;
            margin-bottom: 0.75rem;
        }
        
        .turf-card-location svg {
            width: 14px;
            height: 14px;
        }
        
        .turf-card-details {
            display: flex;
            gap: 1rem;
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--gray-100);
        }
        
        .turf-detail {
            display: flex;
            flex-direction: column;
        }
        
        .turf-detail-label {
            font-size: 0.75rem;
            color: var(--gray-400);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        
        .turf-detail-value {
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--gray-700);
        }
        
        .turf-card-price {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .turf-price-amount {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--primary);
        }
        
        .turf-price-unit {
            font-size: 0.8rem;
            color: var(--gray-500);
            font-weight: 400;
        }
        
        /* Modal redesign */
        .modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.6);
            backdrop-filter: blur(4px);
            z-index: 1000;
            justify-content: center;
            align-items: center;
            padding: 1rem;
        }
        
        .modal-overlay.active {
            display: flex;
        }
        
        .booking-modal {
            background: var(--white);
            border-radius: var(--radius-xl);
            width: 100%;
            max-width: 500px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: var(--shadow-xl);
        }
        
        .booking-modal-header {
            padding: 1.5rem;
            border-bottom: 1px solid var(--gray-100);
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }
        
        .booking-modal-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--gray-900);
        }
        
        .booking-modal-location {
            color: var(--gray-500);
            font-size: 0.875rem;
            margin-top: 0.25rem;
        }
        
        .modal-close-btn {
            background: var(--gray-100);
            border: none;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            color: var(--gray-500);
            transition: var(--transition);
        }
        
        .modal-close-btn:hover {
            background: var(--gray-200);
            color: var(--gray-700);
        }
        
        .booking-modal-body {
            padding: 1.5rem;
        }
        
        .booking-info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
            margin-bottom: 1.5rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid var(--gray-100);
        }
        
        .booking-info-item {
            background: var(--gray-50);
            padding: 0.75rem 1rem;
            border-radius: var(--radius-md);
        }
        
        .booking-info-label {
            font-size: 0.75rem;
            color: var(--gray-500);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        
        .booking-info-value {
            font-size: 1rem;
            font-weight: 600;
            color: var(--gray-800);
        }
        
        .booking-form-section {
            margin-bottom: 1.5rem;
        }
        
        .booking-form-title {
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--gray-700);
            margin-bottom: 1rem;
        }
        
        .payment-methods {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 0.75rem;
            margin-bottom: 1rem;
        }
        
        .payment-method {
            position: relative;
        }
        
        .payment-method input {
            position: absolute;
            opacity: 0;
        }
        
        .payment-method label {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.375rem;
            padding: 0.75rem;
            border: 2px solid var(--gray-200);
            border-radius: var(--radius-md);
            cursor: pointer;
            transition: var(--transition);
            font-size: 0.8rem;
            font-weight: 500;
            color: var(--gray-600);
        }
        
        .payment-method input:checked + label {
            border-color: var(--primary);
            background: var(--primary-light);
            color: var(--primary-dark);
        }
        
        .booking-modal-footer {
            padding: 1.5rem;
            border-top: 1px solid var(--gray-100);
            background: var(--gray-50);
        }
        
        .no-turfs {
            text-align: center;
            padding: 3rem;
            color: var(--gray-500);
        }
        
        .no-turfs svg {
            width: 64px;
            height: 64px;
            color: var(--gray-300);
            margin-bottom: 1rem;
        }
        
        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        
        .animate-spin {
            animation: spin 1s linear infinite;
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
            color: var(--primary);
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
            <a href="../../public/home.php" class="sidebar-brand">Instant Turf</a>
        </div>
        
        <div class="sidebar-user">
            <div class="sidebar-user-avatar">
                <?php echo strtoupper(substr($username, 0, 1)); ?>
            </div>
            <div class="sidebar-user-name"><?php echo htmlspecialchars($username); ?></div>
            <div class="sidebar-user-role">User Account</div>
        </div>
        
        <nav class="sidebar-nav">
            <a href="user_dashboard.php" class="sidebar-link active">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="3" width="7" height="7"></rect>
                    <rect x="14" y="3" width="7" height="7"></rect>
                    <rect x="14" y="14" width="7" height="7"></rect>
                    <rect x="3" y="14" width="7" height="7"></rect>
                </svg>
                Browse Turfs
            </a>
            <a href="turf_history.php" class="sidebar-link">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <polyline points="12 6 12 12 16 14"></polyline>
                </svg>
                My Bookings
            </a>
            <a href="tournament_history.php" class="sidebar-link">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"></path>
                    <path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"></path>
                    <path d="M4 22h16"></path>
                    <path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"></path>
                    <path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"></path>
                    <path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"></path>
                </svg>
                Tournaments
            </a>
            <a href="user_profile.php" class="sidebar-link">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                    <circle cx="12" cy="7" r="4"></circle>
                </svg>
                My Profile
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
            <h1 class="page-title">Browse Turfs</h1>
            <p class="page-subtitle">Find and book the perfect turf for your game</p>
        </div>
        
        <!-- Filters -->
        <div class="filters-card">
            <div class="filters-title">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
                </svg>
                Filter Turfs
            </div>
            <form method="GET" class="filters-grid">
                <div class="filter-group">
                    <label>Location</label>
                    <input type="text" name="location" class="filter-input" placeholder="Enter location" value="<?php echo isset($_GET['location']) ? htmlspecialchars($_GET['location']) : ''; ?>">
                </div>
                <div class="filter-group">
                    <label>Min Price (BDT)</label>
                    <input type="number" name="min_price" class="filter-input" placeholder="0" value="<?php echo isset($_GET['min_price']) ? htmlspecialchars($_GET['min_price']) : ''; ?>">
                </div>
                <div class="filter-group">
                    <label>Max Price (BDT)</label>
                    <input type="number" name="max_price" class="filter-input" placeholder="5000" value="<?php echo isset($_GET['max_price']) ? htmlspecialchars($_GET['max_price']) : ''; ?>">
                </div>
                <div class="filter-group">
                    <label>Min Capacity</label>
                    <input type="number" name="capacity" class="filter-input" placeholder="5" value="<?php echo isset($_GET['capacity']) ? htmlspecialchars($_GET['capacity']) : ''; ?>">
                </div>
                <div class="filter-group">
                    <label>Time Slot</label>
                    <select name="time_slot" class="filter-input">
                        <option value="">Any Time</option>
                        <?php
                        for ($i = 0; $i < 24; $i++) {
                            $start = sprintf("%02d:00", $i);
                            $end = sprintf("%02d:00", ($i + 1) % 24);
                            $selected = (isset($_GET['time_slot']) && $_GET['time_slot'] === "$start-$end") ? 'selected' : '';
                            echo "<option value='$start-$end' $selected>$start - $end</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="filter-group">
                    <button type="submit" class="btn btn-primary btn-block">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="11" cy="11" r="8"></circle>
                            <path d="m21 21-4.3-4.3"></path>
                        </svg>
                        Search
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Turfs Grid -->
        <section>
            <?php
            $query = "SELECT t.turf_id, t.turf_name, t.location, tt.capacity, tt.price_per_slot, t.opening_time, t.closing_time
                      FROM turfs t
                      JOIN turf_types tt ON t.turf_id = tt.turf_id
                      WHERE t.status = 'accepted'";

            if (!empty($_GET['location'])) {
                $location = "%" . $conn->real_escape_string($_GET['location']) . "%";
                $query .= " AND t.location LIKE '$location'";
            }

            if (!empty($_GET['min_price'])) {
                $min_price = (float)$_GET['min_price'];
                $query .= " AND tt.price_per_slot >= $min_price";
            }

            if (!empty($_GET['max_price'])) {
                $max_price = (float)$_GET['max_price'];
                $query .= " AND tt.price_per_slot <= $max_price";
            }

            if (!empty($_GET['capacity'])) {
                $capacity = (int)$_GET['capacity'];
                $query .= " AND tt.capacity >= $capacity";
            }

            $result = $conn->query($query);
            $turf_count = $result ? $result->num_rows : 0;
            ?>
            
            <h2 class="turfs-section-title">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                    <line x1="3" y1="9" x2="21" y2="9"></line>
                    <line x1="9" y1="21" x2="9" y2="9"></line>
                </svg>
                Available Turfs
                <span class="turfs-count"><?php echo $turf_count; ?> found</span>
            </h2>
            
            <?php if ($result && $result->num_rows > 0): ?>
                <div class="turf-grid">
                    <?php while ($row = $result->fetch_assoc()): 
                        $turf_id = htmlspecialchars($row['turf_id']);
                        $turf_name = htmlspecialchars($row['turf_name']);
                        $location = htmlspecialchars($row['location']);
                        $price = htmlspecialchars($row['price_per_slot']);
                        $capacity = htmlspecialchars($row['capacity']);
                        $opening_time = htmlspecialchars($row['opening_time']);
                        $closing_time = htmlspecialchars($row['closing_time']);
                    ?>
                        <div class="turf-card">
                            <div class="turf-card-image">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="10"></circle>
                                    <path d="M12 2a14.5 14.5 0 0 0 0 20"></path>
                                    <path d="M12 2a14.5 14.5 0 0 1 0 20"></path>
                                    <path d="M2 12h20"></path>
                                </svg>
                                <span class="turf-card-badge">Available</span>
                            </div>
                            <div class="turf-card-body">
                                <h3 class="turf-card-name"><?php echo $turf_name; ?></h3>
                                <div class="turf-card-location">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                                        <circle cx="12" cy="10" r="3"></circle>
                                    </svg>
                                    <?php echo $location; ?>
                                </div>
                                <div class="turf-card-details">
                                    <div class="turf-detail">
                                        <span class="turf-detail-label">Capacity</span>
                                        <span class="turf-detail-value"><?php echo $capacity; ?> players</span>
                                    </div>
                                    <div class="turf-detail">
                                        <span class="turf-detail-label">Hours</span>
                                        <span class="turf-detail-value"><?php echo date('g A', strtotime($opening_time)); ?> - <?php echo date('g A', strtotime($closing_time)); ?></span>
                                    </div>
                                </div>
                                <div class="turf-card-price">
                                    <div>
                                        <span class="turf-price-amount"><?php echo number_format($price); ?> BDT</span>
                                        <span class="turf-price-unit">/ slot</span>
                                    </div>
                                    <form method="POST" action="user_dashboard.php">
                                        <input type="hidden" name="turf_id" value="<?php echo $turf_id; ?>">
                                        <input type="hidden" name="turf_name" value="<?php echo $turf_name; ?>">
                                        <input type="hidden" name="location" value="<?php echo $location; ?>">
                                        <input type="hidden" name="price" value="<?php echo $price; ?>">
                                        <input type="hidden" name="capacity" value="<?php echo $capacity; ?>">
                                        <input type="hidden" name="opening_time" value="<?php echo $opening_time; ?>">
                                        <input type="hidden" name="closing_time" value="<?php echo $closing_time; ?>">
                                        <button type="submit" name="see_details" class="btn btn-primary btn-sm">
                                            Book Now
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="no-turfs">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <path d="m15 9-6 6"></path>
                        <path d="m9 9 6 6"></path>
                    </svg>
                    <h3>No Turfs Found</h3>
                    <p>Try adjusting your filters or check back later</p>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <?php
    // Booking Modal
    if (isset($_POST['see_details'])) {
        $turf_id = htmlspecialchars($_POST['turf_id']);
        $turf_name = htmlspecialchars($_POST['turf_name']);
        $location = htmlspecialchars($_POST['location']);
        $price = htmlspecialchars($_POST['price']);
        $capacity = htmlspecialchars($_POST['capacity']);
        $opening_time = htmlspecialchars($_POST['opening_time']);
        $closing_time = htmlspecialchars($_POST['closing_time']);
    ?>
    <div class="modal-overlay active" id="bookingModal">
        <div class="booking-modal">
            <div class="booking-modal-header">
                <div>
                    <h3 class="booking-modal-title"><?php echo $turf_name; ?></h3>
                    <p class="booking-modal-location">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display: inline; vertical-align: middle;">
                            <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                            <circle cx="12" cy="10" r="3"></circle>
                        </svg>
                        <?php echo $location; ?>
                    </p>
                </div>
                <button class="modal-close-btn" onclick="closeModal()">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>
            </div>
            
            <form id="bookingForm" method="POST">
                <div class="booking-modal-body">
                    <div class="booking-info-grid">
                        <div class="booking-info-item">
                            <div class="booking-info-label">Price</div>
                            <div class="booking-info-value"><?php echo number_format($price); ?> BDT</div>
                        </div>
                        <div class="booking-info-item">
                            <div class="booking-info-label">Capacity</div>
                            <div class="booking-info-value"><?php echo $capacity; ?> players</div>
                        </div>
                    </div>
                    
                    <!-- Hidden Fields -->
                    <input type="hidden" name="turf_id" value="<?php echo $turf_id; ?>">
                    <input type="hidden" name="user_id" value="<?php echo $_SESSION['user_id']; ?>">
                    <input type="hidden" name="price" value="<?php echo $price; ?>">
                    
                    <!-- Booking Section -->
                    <div class="booking-form-section">
                        <div class="booking-form-title">Select Date & Time</div>
                        <div class="form-group">
                            <label class="form-label">Booking Date</label>
                            <select name="booking_date" required class="form-input">
                                <?php
                                for($i = 0; $i < 7; $i++) {
                                    $date = date('Y-m-d', strtotime("+$i days"));
                                    $display_date = date('l, d M Y', strtotime("+$i days"));
                                    echo "<option value='{$date}'>{$display_date}</option>";
                                }
                                ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Time Slot</label>
                            <select name="time_slot" required class="form-input">
                                <?php
                                $start_time = strtotime($opening_time);
                                $end_time = strtotime($closing_time);
                                
                                // Get booked slots
                                $booked_query = "SELECT time_slot FROM bookings 
                                               WHERE turf_id = ? 
                                               AND booking_date = CURDATE()
                                               AND status IN ('hold', 'reserved')";
                                $stmt = $conn->prepare($booked_query);
                                $stmt->bind_param("i", $turf_id);
                                $stmt->execute();
                                $booked_result = $stmt->get_result();
                                $booked_slots = [];
                                
                                while($row = $booked_result->fetch_assoc()) {
                                    $booked_slots[] = $row['time_slot'];
                                }
                                
                                while ($start_time < $end_time) {
                                    $slot_start = date('H:i', $start_time);
                                    $slot_end = date('H:i', strtotime('+1 hour', $start_time));
                                    $time_slot = "$slot_start-$slot_end";
                                    $display_slot = date('g:i A', $start_time) . ' - ' . date('g:i A', strtotime('+1 hour', $start_time));
                                    
                                    if (!in_array($time_slot, $booked_slots)) {
                                        echo "<option value='$time_slot'>$display_slot</option>";
                                    }
                                    $start_time = strtotime('+1 hour', $start_time);
                                }
                                ?>
                            </select>
                        </div>
                    </div>
                    
                    <!-- Payment Section -->
                    <div class="booking-form-section">
                        <div class="booking-form-title">Payment Method</div>
                        <div class="payment-methods">
                            <div class="payment-method">
                                <input type="radio" name="payment_method" id="bkash" value="bkash" required>
                                <label for="bkash">bKash</label>
                            </div>
                            <div class="payment-method">
                                <input type="radio" name="payment_method" id="nagad" value="nagad">
                                <label for="nagad">Nagad</label>
                            </div>
                            <div class="payment-method">
                                <input type="radio" name="payment_method" id="rocket" value="rocket">
                                <label for="rocket">Rocket</label>
                            </div>
                        </div>
                        
                        <div id="payment-fields" style="display: none;">
                            <div class="form-group">
                                <label class="form-label">Phone Number</label>
                                <input type="tel" name="phone_number" class="form-input" placeholder="01XXXXXXXXX" pattern="[0-9]{11}">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Transaction ID</label>
                                <input type="text" name="transaction_id" class="form-input" placeholder="Enter transaction ID">
                            </div>
                            <input type="hidden" name="amount" value="<?php echo $price; ?>">
                        </div>
                    </div>
                </div>
                
                <div class="booking-modal-footer">
                    <button type="submit" class="btn btn-primary btn-block btn-lg">
                        Confirm Booking - <?php echo number_format($price); ?> BDT
                    </button>
                </div>
            </form>
        </div>
    </div>
    <?php } ?>
    
    <script>
        function closeModal() {
            document.getElementById('bookingModal').classList.remove('active');
            // Reset form if exists
            const form = document.getElementById('bookingForm');
            if (form) form.reset();
            // Hide result message
            const resultDiv = document.getElementById('bookingResult');
            if (resultDiv) resultDiv.style.display = 'none';
            // Show form again
            const formContent = document.querySelector('.booking-modal-body');
            const formFooter = document.querySelector('.booking-modal-footer');
            if (formContent) formContent.style.display = 'block';
            if (formFooter) formFooter.style.display = 'block';
        }
        
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('open');
        }
        
        // Close modal when clicking outside
        document.getElementById('bookingModal')?.addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });
        
        // Handle booking form submission via AJAX
        document.getElementById('bookingForm')?.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const form = this;
            const formData = new FormData(form);
            const submitBtn = form.querySelector('button[type="submit"]');
            const originalBtnText = submitBtn.innerHTML;
            
            // Show loading state
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<svg class="animate-spin" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg> Processing...';
            
            fetch('../../public/submit_payment.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.text())
            .then(html => {
                // Parse the response
                const isSuccess = html.includes('success') || html.includes('confirmed');
                const isError = html.includes('error') || html.includes('Error') || html.includes('already booked');
                
                // Extract message
                let message = 'Booking processed';
                const messageMatch = html.match(/message-text[^>]*>([^<]+)/);
                if (messageMatch) {
                    message = messageMatch[1];
                }
                
                // Hide form, show result
                const formContent = document.querySelector('.booking-modal-body');
                const formFooter = document.querySelector('.booking-modal-footer');
                formContent.style.display = 'none';
                formFooter.style.display = 'none';
                
                // Create or update result div
                let resultDiv = document.getElementById('bookingResult');
                if (!resultDiv) {
                    resultDiv = document.createElement('div');
                    resultDiv.id = 'bookingResult';
                    form.parentNode.insertBefore(resultDiv, form);
                }
                
                resultDiv.style.display = 'block';
                resultDiv.innerHTML = `
                    <div style="padding: 3rem 2rem; text-align: center;">
                        <div style="width: 80px; height: 80px; margin: 0 auto 1.5rem; border-radius: 50%; display: flex; align-items: center; justify-content: center; ${isSuccess ? 'background: #dcfce7;' : 'background: #fee2e2;'}">
                            ${isSuccess ? 
                                '<svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#16a34a" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>' :
                                '<svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#dc2626" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>'
                            }
                        </div>
                        <h3 style="font-size: 1.5rem; font-weight: 700; color: ${isSuccess ? '#16a34a' : '#dc2626'}; margin-bottom: 0.5rem;">
                            ${isSuccess ? 'Booking Confirmed!' : 'Booking Failed'}
                        </h3>
                        <p style="color: #64748b; margin-bottom: 2rem;">${message}</p>
                        <div style="display: flex; gap: 1rem; justify-content: center;">
                            ${isSuccess ? 
                                '<a href="turf_history.php" class="btn btn-primary">View My Bookings</a>' : 
                                ''
                            }
                            <button type="button" onclick="closeModal()" class="btn ${isSuccess ? 'btn-ghost' : 'btn-primary'}">
                                ${isSuccess ? 'Continue Browsing' : 'Try Again'}
                            </button>
                        </div>
                    </div>
                `;
            })
            .catch(error => {
                console.error('Error:', error);
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalBtnText;
                alert('An error occurred. Please try again.');
            });
        });
        
        // Payment fields toggle
        document.querySelectorAll('input[name="payment_method"]').forEach(radio => {
            radio.addEventListener('change', function() {
                const paymentFields = document.getElementById('payment-fields');
                const inputs = paymentFields.querySelectorAll('input');
                
                if (this.checked) {
                    paymentFields.style.display = 'block';
                    inputs.forEach(input => {
                        if (input.type !== 'hidden') {
                            input.required = true;
                        }
                    });
                }
            });
        });
        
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
