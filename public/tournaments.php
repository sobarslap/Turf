<?php
require_once __DIR__ . '/../connect.php';

// Check if user is logged in
$is_logged_in = isset($_SESSION['role']) && $_SESSION['role'] === 'User';
$user_id = $_SESSION['user_id'] ?? null;

// Fetch all approved tournaments with turf info
$query = "SELECT t.tournament_id, t.tournament_name, t.start_date, t.end_date, t.description, 
                 t.ticket_price, t.max_participants,
                 tf.turf_name, tf.location,
                 (SELECT COALESCE(SUM(ticket_count), 0) FROM tournament_bookings 
                  WHERE tournament_id = t.tournament_id AND booking_status != 'cancelled') as total_booked,
                 (SELECT ROUND(AVG(rating), 1) FROM tournament_reviews WHERE tournament_id = t.tournament_id) as avg_rating,
                 (SELECT COUNT(*) FROM tournament_reviews WHERE tournament_id = t.tournament_id) as review_count
          FROM tournaments t
          JOIN turfs tf ON t.turf_id = tf.turf_id
          ORDER BY t.start_date DESC";
$result = $conn->query($query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tournaments - Instant Turf</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <style>
        :root {
            --gold: #d4af37;
            --gold-light: #f5e6a3;
            --gold-dark: #b8960c;
            --navy: #1a1a2e;
            --navy-light: #2d2d44;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            background: #f8f6f0;
            min-height: 100vh;
        }
        
        .page-navbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            background: rgba(26, 26, 46, 0.98);
            backdrop-filter: blur(10px);
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.3);
            padding: 1rem 0;
            border-bottom: 1px solid rgba(212, 175, 55, 0.2);
        }
        
        .page-navbar .navbar-brand {
            color: var(--gold);
            font-weight: 800;
        }
        
        .page-navbar .nav-link {
            color: #e5e5e5;
        }
        
        .page-navbar .nav-link:hover,
        .page-navbar .nav-link.active {
            color: var(--gold);
        }
        
        .page-content {
            padding-top: 100px;
            padding-bottom: 4rem;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
        }
        
        .page-header {
            text-align: center;
            margin-bottom: 3rem;
        }
        
        .page-title {
            font-size: 2.5rem;
            font-weight: 800;
            color: var(--navy);
            margin-bottom: 0.5rem;
        }
        
        .page-title span {
            background: linear-gradient(135deg, var(--gold) 0%, var(--gold-dark) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .page-subtitle {
            font-size: 1.1rem;
            color: #64748b;
        }
        
        .tournaments-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
            gap: 2rem;
        }
        
        .tournament-card {
            background: #fff;
            border-radius: 1rem;
            box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.08);
            overflow: hidden;
            transition: all 0.3s ease;
            border: 1px solid #e8e4d9;
        }
        
        .tournament-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px rgba(212, 175, 55, 0.15);
            border-color: var(--gold);
        }
        
        .tournament-card-header {
            background: linear-gradient(135deg, var(--navy) 0%, var(--navy-light) 100%);
            padding: 1.5rem;
            position: relative;
            overflow: hidden;
        }
        
        .tournament-card-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -30%;
            width: 150px;
            height: 150px;
            background: rgba(212, 175, 55, 0.1);
            border-radius: 50%;
        }
        
        .tournament-card-header.upcoming {
            background: linear-gradient(135deg, #166534 0%, #14532d 100%);
        }
        
        .tournament-card-header.ongoing {
            background: linear-gradient(135deg, #d97706 0%, #b45309 100%);
        }
        
        .tournament-card-header.ended {
            background: linear-gradient(135deg, #6b7280 0%, #4b5563 100%);
        }
        
        .tournament-icon {
            width: 50px;
            height: 50px;
            background: rgba(255, 255, 255, 0.15);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1rem;
        }
        
        .tournament-icon svg {
            width: 28px;
            height: 28px;
            color: var(--gold);
        }
        
        .tournament-name {
            color: #fff;
            font-size: 1.35rem;
            font-weight: 700;
            margin: 0;
        }
        
        .tournament-status {
            position: absolute;
            top: 1rem;
            right: 1rem;
            padding: 0.35rem 0.85rem;
            border-radius: 50px;
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        
        .tournament-status.upcoming {
            background: var(--gold);
            color: var(--navy);
        }
        
        .tournament-status.ongoing {
            background: #fff;
            color: #d97706;
        }
        
        .tournament-status.ended {
            background: #9ca3af;
            color: #fff;
        }
        
        .tournament-card-body {
            padding: 1.5rem;
        }
        
        .tournament-venue {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--navy);
            font-weight: 600;
            margin-bottom: 0.375rem;
        }
        
        .tournament-venue svg {
            width: 18px;
            height: 18px;
            color: var(--gold-dark);
        }
        
        .tournament-location {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: #64748b;
            font-size: 0.9rem;
            margin-bottom: 1.25rem;
        }
        
        .tournament-location svg {
            width: 16px;
            height: 16px;
        }
        
        .tournament-info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            padding: 1rem;
            background: #f8f6f0;
            border-radius: 0.75rem;
            margin-bottom: 1rem;
        }
        
        .tournament-info-item {
            text-align: center;
        }
        
        .tournament-info-label {
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #64748b;
            margin-bottom: 0.25rem;
        }
        
        .tournament-info-value {
            font-size: 0.95rem;
            font-weight: 700;
            color: var(--navy);
        }
        
        .tournament-info-value.price {
            color: var(--gold-dark);
        }
        
        .tournament-info-value.sold-out {
            color: #dc2626;
        }
        
        .tournament-description {
            color: #64748b;
            font-size: 0.9rem;
            line-height: 1.6;
            margin-bottom: 1rem;
        }
        
        .tournament-rating {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }
        
        .rating-stars {
            color: #fbbf24;
            font-size: 1rem;
        }
        
        .rating-value {
            font-weight: 700;
            color: var(--navy);
        }
        
        .rating-count {
            color: #64748b;
            font-size: 0.85rem;
        }
        
        .tournament-action {
            display: flex;
            gap: 1rem;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .btn-book-now {
            flex: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            background: linear-gradient(135deg, var(--gold) 0%, var(--gold-dark) 100%);
            color: var(--navy);
            font-size: 0.95rem;
            font-weight: 700;
            border-radius: 0.5rem;
            text-decoration: none;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(212, 175, 55, 0.3);
        }
        
        .btn-book-now:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(212, 175, 55, 0.4);
        }
        
        .btn-book-now.disabled {
            background: #e5e7eb;
            color: #9ca3af;
            cursor: not-allowed;
            box-shadow: none;
        }
        
        .btn-book-now.disabled:hover {
            transform: none;
        }
        
        .no-tournaments {
            text-align: center;
            padding: 6rem 2rem;
            background: #fff;
            border-radius: 1rem;
            box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.08);
        }
        
        .no-tournaments svg {
            width: 100px;
            height: 100px;
            color: #d1d5db;
            margin-bottom: 1.5rem;
        }
        
        .no-tournaments h3 {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--navy);
            margin-bottom: 0.5rem;
        }
        
        .no-tournaments p {
            color: #64748b;
            margin-bottom: 1.5rem;
        }
        
        .footer {
            background: #0a0a14;
            color: #94a3b8;
            padding: 3rem 2rem;
            text-align: center;
            border-top: 1px solid rgba(212, 175, 55, 0.1);
        }
        
        .footer-brand {
            font-size: 1.5rem;
            font-weight: 800;
            background: linear-gradient(135deg, var(--gold) 0%, var(--gold-light) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 0.5rem;
        }
        
        .footer-links {
            display: flex;
            justify-content: center;
            gap: 2rem;
            margin: 1.5rem 0;
            flex-wrap: wrap;
        }
        
        .footer-links a {
            color: #94a3b8;
            text-decoration: none;
            transition: color 0.3s;
        }
        
        .footer-links a:hover {
            color: var(--gold);
        }
        
        @media (max-width: 768px) {
            .page-title {
                font-size: 2rem;
            }
            
            .tournaments-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="page-navbar">
        <div class="navbar-container">
            <a href="home.php" class="navbar-brand">Instant Turf</a>
            <ul class="navbar-nav">
                <li><a href="home.php" class="nav-link">Home</a></li>
                <li><a href="home.php#features" class="nav-link">Features</a></li>
                <li><a href="home.php#gallery" class="nav-link">Gallery</a></li>
                <li><a href="tournaments.php" class="nav-link active">Tournaments</a></li>
                <?php if ($is_logged_in): ?>
                    <li><a href="../pages/user/tournament_history.php" class="btn btn-primary btn-sm">My Account</a></li>
                <?php else: ?>
                    <li><a href="login.php" class="btn btn-outline btn-sm">Log In</a></li>
                    <li><a href="signup.php" class="btn btn-primary btn-sm">Sign Up</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>

    <!-- Page Content -->
    <div class="page-content">
        <div class="container">
            <div class="page-header">
                <h1 class="page-title">Upcoming <span>Tournaments</span></h1>
                <p class="page-subtitle">Book tickets for exciting sports tournaments at premium venues</p>
            </div>
            
            <?php if ($result && $result->num_rows > 0): ?>
                <div class="tournaments-grid">
                    <?php while ($row = $result->fetch_assoc()): 
                        $today = date('Y-m-d');
                        $start_date = $row['start_date'];
                        $end_date = $row['end_date'];
                        
                        if ($today < $start_date) {
                            $status = 'upcoming';
                            $status_text = 'Upcoming';
                        } elseif ($today >= $start_date && $today <= $end_date) {
                            $status = 'ongoing';
                            $status_text = 'Live Now';
                        } else {
                            $status = 'ended';
                            $status_text = 'Ended';
                        }
                        
                        $ticket_price = $row['ticket_price'] ?? 500;
                        $max_participants = $row['max_participants'] ?? 100;
                        $total_booked = $row['total_booked'] ?? 0;
                        $spots_left = $max_participants - $total_booked;
                        $avg_rating = $row['avg_rating'] ?? 0;
                        $review_count = $row['review_count'] ?? 0;
                        // Allow booking for upcoming AND ongoing tournaments
                        $can_book = ($status === 'upcoming' || $status === 'ongoing') && $spots_left > 0;
                    ?>
                        <div class="tournament-card">
                            <div class="tournament-card-header <?php echo $status; ?>">
                                <span class="tournament-status <?php echo $status; ?>"><?php echo $status_text; ?></span>
                                <div class="tournament-icon">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"></path>
                                        <path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"></path>
                                        <path d="M4 22h16"></path>
                                        <path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"></path>
                                    </svg>
                                </div>
                                <h3 class="tournament-name"><?php echo htmlspecialchars($row['tournament_name']); ?></h3>
                            </div>
                            <div class="tournament-card-body">
                                <div class="tournament-venue">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                                        <line x1="3" y1="9" x2="21" y2="9"></line>
                                        <line x1="9" y1="21" x2="9" y2="9"></line>
                                    </svg>
                                    <?php echo htmlspecialchars($row['turf_name']); ?>
                                </div>
                                <div class="tournament-location">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                                        <circle cx="12" cy="10" r="3"></circle>
                                    </svg>
                                    <?php echo htmlspecialchars($row['location']); ?>
                                </div>
                                
                                <div class="tournament-info-grid">
                                    <div class="tournament-info-item">
                                        <div class="tournament-info-label">Start Date</div>
                                        <div class="tournament-info-value"><?php echo date('d M Y', strtotime($start_date)); ?></div>
                                    </div>
                                    <div class="tournament-info-item">
                                        <div class="tournament-info-label">End Date</div>
                                        <div class="tournament-info-value"><?php echo date('d M Y', strtotime($end_date)); ?></div>
                                    </div>
                                    <div class="tournament-info-item">
                                        <div class="tournament-info-label">Ticket Price</div>
                                        <div class="tournament-info-value price"><?php echo number_format($ticket_price); ?> BDT</div>
                                    </div>
                                    <div class="tournament-info-item">
                                        <div class="tournament-info-label">Availability</div>
                                        <div class="tournament-info-value <?php echo $spots_left <= 0 ? 'sold-out' : ''; ?>">
                                            <?php echo $spots_left > 0 ? "$spots_left spots left" : "Sold Out"; ?>
                                        </div>
                                    </div>
                                </div>
                                
                                <?php if (!empty($row['description'])): ?>
                                    <p class="tournament-description"><?php echo htmlspecialchars(substr($row['description'], 0, 120)) . (strlen($row['description']) > 120 ? '...' : ''); ?></p>
                                <?php endif; ?>
                                
                                <?php if ($review_count > 0): ?>
                                    <div class="tournament-rating">
                                        <span class="rating-stars">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <?php echo $i <= round($avg_rating) ? '★' : '☆'; ?>
                                            <?php endfor; ?>
                                        </span>
                                        <span class="rating-value"><?php echo $avg_rating; ?></span>
                                        <span class="rating-count">(<?php echo $review_count; ?> reviews)</span>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="tournament-action">
                                    <?php if ($can_book): ?>
                                        <?php if ($is_logged_in): ?>
                                            <a href="../pages/user/tournament_history.php" class="btn-book-now">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                                                    <line x1="16" y1="2" x2="16" y2="6"></line>
                                                    <line x1="8" y1="2" x2="8" y2="6"></line>
                                                    <line x1="3" y1="10" x2="21" y2="10"></line>
                                                </svg>
                                                Book Now
                                            </a>
                                        <?php else: ?>
                                            <a href="login.php?redirect=tournaments" class="btn-book-now">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path>
                                                    <polyline points="10 17 15 12 10 7"></polyline>
                                                    <line x1="15" y1="12" x2="3" y2="12"></line>
                                                </svg>
                                                Login to Book
                                            </a>
                                        <?php endif; ?>
                                    <?php elseif ($status === 'ended'): ?>
                                        <span class="btn-book-now disabled">Tournament Ended</span>
                                    <?php elseif ($spots_left <= 0): ?>
                                        <span class="btn-book-now disabled">Sold Out</span>
                                    <?php else: ?>
                                        <span class="btn-book-now disabled">Booking Closed</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="no-tournaments">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"></path>
                        <path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"></path>
                        <path d="M4 22h16"></path>
                        <path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"></path>
                    </svg>
                    <h3>No Tournaments Available</h3>
                    <p>Check back later for upcoming tournaments at our premium venues.</p>
                    <a href="home.php" class="btn-book-now" style="display: inline-flex; width: auto;">
                        Browse Turfs Instead
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Footer -->
    <footer class="footer">
        <div class="footer-brand">Instant Turf</div>
        <p>Your premium destination for booking sports venues.</p>
        <div class="footer-links">
            <a href="home.php">Home</a>
            <a href="home.php#features">Features</a>
            <a href="tournaments.php">Tournaments</a>
            <a href="login.php">Login</a>
            <a href="signup.php">Sign Up</a>
        </div>
        <p>&copy; <?php echo date('Y'); ?> Instant Turf. All rights reserved.</p>
    </footer>
</body>
</html>
