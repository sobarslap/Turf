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
$message = '';
$error = '';

// Handle tournament booking
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'book_tournament') {
        $tournament_id = intval($_POST['tournament_id']);
        $ticket_count = intval($_POST['ticket_count']);
        
        if ($ticket_count < 1 || $ticket_count > 10) {
            $error = "You can book between 1 and 10 tickets.";
        } else {
            // Get tournament details
            $tour_query = "SELECT ticket_price, max_participants, start_date, end_date FROM tournaments WHERE tournament_id = ?";
            $tour_stmt = $conn->prepare($tour_query);
            $tour_stmt->bind_param("i", $tournament_id);
            $tour_stmt->execute();
            $tour_result = $tour_stmt->get_result();
            $tournament = $tour_result->fetch_assoc();
            
            if ($tournament) {
                // Check if tournament is still ongoing or upcoming
                $today = date('Y-m-d');
                if ($today > $tournament['end_date']) {
                    $error = "This tournament has ended. You cannot book tickets.";
                } else {
                    $ticket_price = $tournament['ticket_price'] ?? 500;
                    $total_amount = $ticket_price * $ticket_count;
                    
                    // Check available spots
                    $spots_query = "SELECT COALESCE(SUM(ticket_count), 0) as booked FROM tournament_bookings WHERE tournament_id = ? AND booking_status != 'cancelled'";
                    $spots_stmt = $conn->prepare($spots_query);
                    $spots_stmt->bind_param("i", $tournament_id);
                    $spots_stmt->execute();
                    $spots_result = $spots_stmt->get_result();
                    $booked_count = $spots_result->fetch_assoc()['booked'];
                    
                    $max_participants = $tournament['max_participants'] ?? 100;
                    $available = $max_participants - $booked_count;
                    
                    if ($ticket_count > $available) {
                        $error = "Only $available spots available. Please reduce ticket count.";
                    } else {
                        // Create new booking (allow multiple bookings per user)
                        $insert_query = "INSERT INTO tournament_bookings (tournament_id, user_id, ticket_count, ticket_price, total_amount) VALUES (?, ?, ?, ?, ?)";
                        $insert_stmt = $conn->prepare($insert_query);
                        $insert_stmt->bind_param("iiidd", $tournament_id, $user_id, $ticket_count, $ticket_price, $total_amount);
                        
                        if ($insert_stmt->execute()) {
                            $message = "Successfully booked $ticket_count ticket(s) for " . number_format($total_amount) . " BDT!";
                        } else {
                            $error = "Failed to book tickets. Please try again.";
                        }
                    }
                }
            }
        }
    } elseif ($_POST['action'] === 'submit_review') {
        $tournament_id = intval($_POST['tournament_id']);
        $booking_id = intval($_POST['booking_id']);
        $rating = intval($_POST['rating']);
        $review_text = trim($_POST['review_text'] ?? '');
        
        if ($rating < 1 || $rating > 5) {
            $error = "Please select a rating between 1 and 5 stars.";
        } else {
            // Always insert new review (keep history of all reviews)
            $insert_query = "INSERT INTO tournament_reviews (tournament_id, user_id, booking_id, rating, review_text) VALUES (?, ?, ?, ?, ?)";
            $insert_stmt = $conn->prepare($insert_query);
            $insert_stmt->bind_param("iiiis", $tournament_id, $user_id, $booking_id, $rating, $review_text);
            if ($insert_stmt->execute()) {
                $message = "Thank you for your review!";
            } else {
                $error = "Failed to submit review.";
            }
        }
    } elseif ($_POST['action'] === 'cancel_booking') {
        $booking_id = intval($_POST['booking_id']);
        
        // Verify ownership and check if tournament hasn't started
        $verify_query = "SELECT tb.*, t.start_date FROM tournament_bookings tb 
                        JOIN tournaments t ON tb.tournament_id = t.tournament_id 
                        WHERE tb.booking_id = ? AND tb.user_id = ?";
        $verify_stmt = $conn->prepare($verify_query);
        $verify_stmt->bind_param("ii", $booking_id, $user_id);
        $verify_stmt->execute();
        $verify_result = $verify_stmt->get_result();
        $booking = $verify_result->fetch_assoc();
        
        if ($booking) {
            if (strtotime($booking['start_date']) <= strtotime('today')) {
                $error = "Cannot cancel booking after tournament has started.";
            } else {
                $cancel_query = "UPDATE tournament_bookings SET booking_status = 'cancelled' WHERE booking_id = ?";
                $cancel_stmt = $conn->prepare($cancel_query);
                $cancel_stmt->bind_param("i", $booking_id);
                if ($cancel_stmt->execute()) {
                    $message = "Booking cancelled successfully.";
                } else {
                    $error = "Failed to cancel booking.";
                }
            }
        } else {
            $error = "Booking not found.";
        }
    }
}

// Fetch all approved tournaments with turf info
$query = "SELECT t.tournament_id, t.tournament_name, t.start_date, t.end_date, t.description, 
                 t.ticket_price, t.max_participants,
                 tf.turf_name, tf.location, tf.turf_id,
                 (SELECT COALESCE(SUM(ticket_count), 0) FROM tournament_bookings 
                  WHERE tournament_id = t.tournament_id AND booking_status != 'cancelled') as total_booked
          FROM tournaments t
          JOIN turfs tf ON t.turf_id = tf.turf_id
          ORDER BY t.start_date DESC";
$stmt = $conn->prepare($query);
$stmt->execute();
$result = $stmt->get_result();

// Pre-fetch user's bookings per tournament
$user_bookings_query = "SELECT tb.*, t.tournament_id 
                        FROM tournament_bookings tb
                        JOIN tournaments t ON tb.tournament_id = t.tournament_id
                        WHERE tb.user_id = ? AND tb.booking_status != 'cancelled'
                        ORDER BY tb.created_at DESC";
$user_bookings_stmt = $conn->prepare($user_bookings_query);
$user_bookings_stmt->bind_param("i", $user_id);
$user_bookings_stmt->execute();
$user_bookings_result = $user_bookings_stmt->get_result();
$user_bookings = [];
while ($b = $user_bookings_result->fetch_assoc()) {
    if (!isset($user_bookings[$b['tournament_id']])) {
        $user_bookings[$b['tournament_id']] = [];
    }
    $user_bookings[$b['tournament_id']][] = $b;
}

// Pre-fetch user's reviews per tournament
$user_reviews_query = "SELECT tr.*, t.tournament_id 
                       FROM tournament_reviews tr
                       JOIN tournaments t ON tr.tournament_id = t.tournament_id
                       WHERE tr.user_id = ?
                       ORDER BY tr.created_at DESC";
$user_reviews_stmt = $conn->prepare($user_reviews_query);
$user_reviews_stmt->bind_param("i", $user_id);
$user_reviews_stmt->execute();
$user_reviews_result = $user_reviews_stmt->get_result();
$user_reviews = [];
while ($r = $user_reviews_result->fetch_assoc()) {
    if (!isset($user_reviews[$r['tournament_id']])) {
        $user_reviews[$r['tournament_id']] = [];
    }
    $user_reviews[$r['tournament_id']][] = $r;
}

// Get user's booked tournaments for My Bookings tab
$my_bookings_query = "SELECT tb.*, t.tournament_name, t.start_date, t.end_date, tf.turf_name
                      FROM tournament_bookings tb
                      JOIN tournaments t ON tb.tournament_id = t.tournament_id
                      JOIN turfs tf ON t.turf_id = tf.turf_id
                      WHERE tb.user_id = ? AND tb.booking_status != 'cancelled'
                      ORDER BY tb.created_at DESC";
$my_bookings_stmt = $conn->prepare($my_bookings_query);
$my_bookings_stmt->bind_param("i", $user_id);
$my_bookings_stmt->execute();
$my_bookings_result = $my_bookings_stmt->get_result();
$my_bookings_count = $my_bookings_result->num_rows;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tournaments - Instant Turf</title>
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
        
        .alert {
            padding: 1rem 1.5rem;
            border-radius: var(--radius-lg);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .alert-success {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #86efac;
        }
        
        .alert-error {
            background: #fee2e2;
            color: #dc2626;
            border: 1px solid #fca5a5;
        }
        
        /* Tabs */
        .tabs {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 2rem;
            border-bottom: 2px solid var(--gray-200);
            padding-bottom: 0;
        }
        
        .tab-btn {
            padding: 0.75rem 1.5rem;
            border: none;
            background: none;
            cursor: pointer;
            font-size: 0.95rem;
            font-weight: 600;
            color: var(--gray-500);
            border-bottom: 2px solid transparent;
            margin-bottom: -2px;
            transition: all 0.2s;
        }
        
        .tab-btn:hover {
            color: var(--primary);
        }
        
        .tab-btn.active {
            color: var(--primary);
            border-bottom-color: var(--primary);
        }
        
        .tab-badge {
            background: var(--primary);
            color: white;
            font-size: 0.7rem;
            padding: 0.15rem 0.5rem;
            border-radius: 9999px;
            margin-left: 0.5rem;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        /* Tournament Cards */
        .tournaments-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
            gap: 1.5rem;
        }
        
        .tournament-card {
            background: var(--white);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-md);
            overflow: hidden;
            transition: var(--transition);
        }
        
        .tournament-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-lg);
        }
        
        .tournament-card.booked {
            border: 2px solid var(--primary);
        }
        
        .tournament-card-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            padding: 1.25rem;
            position: relative;
        }
        
        .tournament-card-header.ended {
            background: linear-gradient(135deg, #6b7280 0%, #4b5563 100%);
        }
        
        .tournament-card-header::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 80px;
            height: 80px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            transform: translate(30%, -30%);
        }
        
        .tournament-header-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 0.5rem;
        }
        
        .tournament-icon {
            width: 48px;
            height: 48px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .tournament-icon svg {
            width: 24px;
            height: 24px;
            color: white;
        }
        
        .booked-badge {
            background: white;
            color: var(--primary-dark);
            font-size: 0.7rem;
            font-weight: 700;
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            text-transform: uppercase;
        }
        
        .tournament-name {
            color: white;
            font-size: 1.25rem;
            font-weight: 700;
            margin: 0;
        }
        
        .tournament-card-body {
            padding: 1.25rem;
        }
        
        .tournament-venue {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--gray-700);
            font-weight: 600;
            margin-bottom: 0.5rem;
        }
        
        .tournament-venue svg {
            width: 16px;
            height: 16px;
            color: var(--primary);
        }
        
        .tournament-location {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--gray-500);
            font-size: 0.875rem;
            margin-bottom: 1rem;
        }
        
        .tournament-location svg {
            width: 14px;
            height: 14px;
        }
        
        .tournament-info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            padding: 1rem;
            background: var(--gray-50);
            border-radius: var(--radius-md);
            margin-bottom: 1rem;
        }
        
        .tournament-info-item {
            text-align: center;
        }
        
        .tournament-info-label {
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--gray-500);
            margin-bottom: 0.25rem;
        }
        
        .tournament-info-value {
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--gray-800);
        }
        
        .tournament-info-value.price {
            color: var(--primary-dark);
        }
        
        .tournament-description {
            color: var(--gray-600);
            font-size: 0.875rem;
            line-height: 1.5;
            margin-bottom: 1rem;
        }
        
        .tournament-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
            flex-wrap: wrap;
        }
        
        .tournament-status {
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            padding: 0.375rem 0.75rem;
            border-radius: var(--radius-full);
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .status-upcoming {
            background: #fef3c7;
            color: #d97706;
        }
        
        .status-ongoing {
            background: #dcfce7;
            color: #16a34a;
        }
        
        .status-ended {
            background: var(--gray-100);
            color: var(--gray-500);
        }
        
        .spots-left {
            font-size: 0.8rem;
            color: var(--gray-500);
        }
        
        .spots-left strong {
            color: var(--primary);
        }
        
        /* Booking Form */
        .booking-form {
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid var(--gray-200);
        }
        
        .booking-form-row {
            display: flex;
            gap: 0.75rem;
            align-items: flex-end;
        }
        
        .booking-form-group {
            flex: 1;
        }
        
        .booking-form-group label {
            display: block;
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--gray-600);
            margin-bottom: 0.25rem;
        }
        
        .booking-form-group input {
            width: 100%;
            padding: 0.5rem 0.75rem;
            border: 1px solid var(--gray-300);
            border-radius: var(--radius-md);
            font-size: 0.875rem;
        }
        
        .btn-book {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            border: none;
            padding: 0.5rem 1.25rem;
            border-radius: var(--radius-md);
            font-size: 0.875rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .btn-book:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(34, 197, 94, 0.3);
        }
        
        /* Your Booking Info */
        .your-booking {
            margin-top: 1rem;
            padding: 1rem;
            background: linear-gradient(135deg, rgba(34, 197, 94, 0.1) 0%, rgba(34, 197, 94, 0.05) 100%);
            border-radius: var(--radius-md);
            border: 1px solid rgba(34, 197, 94, 0.2);
        }
        
        .your-booking-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.5rem;
        }
        
        .your-booking-title {
            font-size: 0.8rem;
            font-weight: 700;
            color: var(--primary-dark);
            text-transform: uppercase;
        }
        
        .your-booking-details {
            font-size: 0.875rem;
            color: var(--gray-700);
        }
        
        .btn-cancel {
            background: #fee2e2;
            color: #dc2626;
            border: none;
            padding: 0.35rem 0.75rem;
            border-radius: var(--radius-md);
            font-size: 0.75rem;
            font-weight: 600;
            cursor: pointer;
        }
        
        .btn-cancel:hover {
            background: #fecaca;
        }
        
        /* Review Form */
        .review-section {
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid var(--gray-200);
        }
        
        .review-title {
            font-size: 0.85rem;
            font-weight: 600;
            color: var(--gray-700);
            margin-bottom: 0.75rem;
        }
        
        .star-rating {
            display: flex;
            gap: 0.25rem;
            margin-bottom: 0.75rem;
        }
        
        .star-rating input {
            display: none;
        }
        
        .star-rating label {
            cursor: pointer;
            font-size: 1.5rem;
            color: var(--gray-300);
            transition: color 0.2s;
        }
        
        .star-rating label:hover,
        .star-rating label:hover ~ label,
        .star-rating input:checked ~ label {
            color: #fbbf24;
        }
        
        .star-rating:hover label {
            color: var(--gray-300);
        }
        
        .star-rating label:hover,
        .star-rating label:hover ~ label {
            color: #fbbf24;
        }
        
        .star-rating {
            flex-direction: row-reverse;
            justify-content: flex-end;
        }
        
        .star-rating input:checked + label,
        .star-rating input:checked + label ~ label {
            color: #fbbf24;
        }
        
        .review-textarea {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid var(--gray-300);
            border-radius: var(--radius-md);
            font-size: 0.875rem;
            resize: vertical;
            min-height: 80px;
            margin-bottom: 0.75rem;
        }
        
        .btn-review {
            background: #fbbf24;
            color: #78350f;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: var(--radius-md);
            font-size: 0.8rem;
            font-weight: 600;
            cursor: pointer;
        }
        
        .btn-review:hover {
            background: #f59e0b;
        }
        
        /* Existing Review Display */
        .existing-review {
            background: #fffbeb;
            border: 1px solid #fde68a;
            border-radius: var(--radius-md);
            padding: 1rem;
            margin-top: 1rem;
        }
        
        .existing-review-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.5rem;
        }
        
        .existing-review-stars {
            color: #fbbf24;
            font-size: 1rem;
        }
        
        .existing-review-label {
            font-size: 0.7rem;
            color: #92400e;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .existing-review-text {
            font-size: 0.875rem;
            color: var(--gray-700);
            font-style: italic;
        }
        
        .btn-book-again {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            text-decoration: none;
            padding: 0.5rem 1rem;
            border-radius: var(--radius-md);
            font-size: 0.8rem;
            font-weight: 600;
            transition: all 0.2s;
        }
        
        .btn-book-again:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(34, 197, 94, 0.3);
        }
        
        /* My Bookings Table */
        .bookings-table {
            background: var(--white);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-md);
            overflow: hidden;
        }
        
        .bookings-table table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .bookings-table th,
        .bookings-table td {
            padding: 1rem 1.25rem;
            text-align: left;
            font-size: 0.875rem;
        }
        
        .bookings-table th {
            background: var(--gray-50);
            font-weight: 600;
            color: var(--gray-600);
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        
        .bookings-table tr:not(:last-child) td {
            border-bottom: 1px solid var(--gray-100);
        }
        
        .no-tournaments {
            text-align: center;
            padding: 4rem 2rem;
            background: var(--white);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-md);
        }
        
        .no-tournaments svg {
            width: 80px;
            height: 80px;
            color: var(--gray-300);
            margin-bottom: 1.5rem;
        }
        
        .no-tournaments h3 {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--gray-700);
            margin-bottom: 0.5rem;
        }
        
        .no-tournaments p {
            color: var(--gray-500);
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
            
            .tournaments-grid {
                grid-template-columns: 1fr;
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
            <a href="user_dashboard.php" class="sidebar-link">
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
            <a href="tournament_history.php" class="sidebar-link active">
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
            <h1 class="page-title">Tournaments</h1>
            <p class="page-subtitle">Book tickets for upcoming tournaments and share your experience</p>
        </div>
        
        <?php if ($message): ?>
            <div class="alert alert-success">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                    <polyline points="22 4 12 14.01 9 11.01"></polyline>
                </svg>
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <!-- Tabs -->
        <div class="tabs">
            <button class="tab-btn active" onclick="showTab('all-tournaments')">
                All Tournaments
            </button>
            <button class="tab-btn" onclick="showTab('my-bookings')">
                My Bookings
                <?php if ($my_bookings_count > 0): ?>
                    <span class="tab-badge"><?php echo $my_bookings_count; ?></span>
                <?php endif; ?>
            </button>
        </div>
        
        <!-- All Tournaments Tab -->
        <div id="all-tournaments" class="tab-content active">
            <?php if ($result && $result->num_rows > 0): ?>
                <div class="tournaments-grid">
                    <?php while ($row = $result->fetch_assoc()): 
                        $tournament_id = $row['tournament_id'];
                        $today = date('Y-m-d');
                        $start_date = $row['start_date'];
                        $end_date = $row['end_date'];
                        
                        // Determine tournament status
                        if ($today < $start_date) {
                            $status = 'upcoming';
                            $status_text = 'Upcoming';
                        } elseif ($today >= $start_date && $today <= $end_date) {
                            $status = 'ongoing';
                            $status_text = 'Ongoing';
                        } else {
                            $status = 'ended';
                            $status_text = 'Ended';
                        }
                        
                        // Get user's bookings and reviews for this tournament
                        $my_tour_bookings = $user_bookings[$tournament_id] ?? [];
                        $my_tour_reviews = $user_reviews[$tournament_id] ?? [];
                        $is_booked = count($my_tour_bookings) > 0;
                        $has_reviews = count($my_tour_reviews) > 0;
                        $latest_booking = $is_booked ? $my_tour_bookings[0] : null;
                        
                        $ticket_price = $row['ticket_price'] ?? 500;
                        $max_participants = $row['max_participants'] ?? 100;
                        $total_booked = $row['total_booked'] ?? 0;
                        $spots_left = $max_participants - $total_booked;
                        
                        // Can book if ongoing/upcoming and spots available
                        $can_book = ($status === 'upcoming' || $status === 'ongoing') && $spots_left > 0;
                        // Can review anytime as long as user has booked
                        $can_review = $is_booked;
                    ?>
                        <div class="tournament-card <?php echo $is_booked ? 'booked' : ''; ?>">
                            <div class="tournament-card-header <?php echo $status === 'ended' ? 'ended' : ''; ?>">
                                <div class="tournament-header-top">
                                    <div class="tournament-icon">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"></path>
                                            <path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"></path>
                                            <path d="M4 22h16"></path>
                                            <path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"></path>
                                        </svg>
                                    </div>
                                    <?php if ($is_booked): ?>
                                        <span class="booked-badge">Booked (<?php echo count($my_tour_bookings); ?>)</span>
                                    <?php endif; ?>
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
                                        <div class="tournament-info-label">Spots Left</div>
                                        <div class="tournament-info-value"><?php echo $spots_left; ?> / <?php echo $max_participants; ?></div>
                                    </div>
                                </div>
                                
                                <?php if (!empty($row['description'])): ?>
                                    <p class="tournament-description"><?php echo htmlspecialchars($row['description']); ?></p>
                                <?php endif; ?>
                                
                                <div class="tournament-footer">
                                    <span class="tournament-status status-<?php echo $status; ?>">
                                        <?php if ($status === 'ongoing'): ?>
                                            <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="currentColor">
                                                <circle cx="12" cy="12" r="6"></circle>
                                            </svg>
                                        <?php endif; ?>
                                        <?php echo $status_text; ?>
                                    </span>
                                </div>
                                
                                <?php if ($is_booked): ?>
                                    <!-- Show All Booking Details -->
                                    <div class="your-booking">
                                        <div class="your-booking-header">
                                            <span class="your-booking-title">Your Bookings</span>
                                        </div>
                                        <?php 
                                        $total_tickets = 0;
                                        $total_spent = 0;
                                        foreach ($my_tour_bookings as $booking): 
                                            $total_tickets += $booking['ticket_count'];
                                            $total_spent += $booking['total_amount'];
                                        ?>
                                            <div class="your-booking-details" style="display: flex; justify-content: space-between; align-items: center; padding: 0.5rem 0; border-bottom: 1px dashed var(--gray-200);">
                                                <span><?php echo $booking['ticket_count']; ?> ticket(s) - <?php echo number_format($booking['total_amount']); ?> BDT</span>
                                                <span style="font-size: 0.7rem; color: var(--gray-500);"><?php echo date('d M Y', strtotime($booking['created_at'])); ?></span>
                                            </div>
                                        <?php endforeach; ?>
                                        <div style="font-weight: 600; margin-top: 0.5rem; color: var(--primary-dark);">
                                            Total: <?php echo $total_tickets; ?> tickets - <?php echo number_format($total_spent); ?> BDT
                                        </div>
                                    </div>
                                    
                                    <?php if ($has_reviews): ?>
                                        <!-- Show Review History -->
                                        <div class="review-history" style="margin-top: 1rem;">
                                            <div style="font-size: 0.8rem; font-weight: 600; color: var(--gray-600); margin-bottom: 0.5rem;">Your Review History</div>
                                            <?php foreach ($my_tour_reviews as $review): ?>
                                                <div class="existing-review" style="margin-bottom: 0.5rem;">
                                                    <div class="existing-review-header">
                                                        <span class="existing-review-stars">
                                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                                <?php echo $i <= $review['rating'] ? '★' : '☆'; ?>
                                                            <?php endfor; ?>
                                                        </span>
                                                        <span style="font-size: 0.7rem; color: var(--gray-500);"><?php echo date('d M Y', strtotime($review['created_at'])); ?></span>
                                                    </div>
                                                    <?php if (!empty($review['review_text'])): ?>
                                                        <p class="existing-review-text">"<?php echo htmlspecialchars($review['review_text']); ?>"</p>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($can_review): ?>
                                        <!-- New Review Form -->
                                        <form method="POST" class="review-section">
                                            <input type="hidden" name="action" value="submit_review">
                                            <input type="hidden" name="tournament_id" value="<?php echo $tournament_id; ?>">
                                            <input type="hidden" name="booking_id" value="<?php echo $latest_booking['booking_id']; ?>">
                                            
                                            <div class="review-title"><?php echo $has_reviews ? 'Add Another Review' : 'Rate this tournament'; ?></div>
                                            
                                            <div class="star-rating">
                                                <input type="radio" name="rating" value="5" id="star5-<?php echo $tournament_id; ?>">
                                                <label for="star5-<?php echo $tournament_id; ?>">★</label>
                                                <input type="radio" name="rating" value="4" id="star4-<?php echo $tournament_id; ?>">
                                                <label for="star4-<?php echo $tournament_id; ?>">★</label>
                                                <input type="radio" name="rating" value="3" id="star3-<?php echo $tournament_id; ?>">
                                                <label for="star3-<?php echo $tournament_id; ?>">★</label>
                                                <input type="radio" name="rating" value="2" id="star2-<?php echo $tournament_id; ?>">
                                                <label for="star2-<?php echo $tournament_id; ?>">★</label>
                                                <input type="radio" name="rating" value="1" id="star1-<?php echo $tournament_id; ?>" checked>
                                                <label for="star1-<?php echo $tournament_id; ?>">★</label>
                                            </div>
                                            
                                            <textarea name="review_text" class="review-textarea" placeholder="Share your experience (optional)..."></textarea>
                                            
                                            <button type="submit" class="btn-review">Submit Review</button>
                                        </form>
                                    <?php endif; ?>
                                    
                                    <?php if ($can_book): ?>
                                        <!-- Book Again Form -->
                                        <form method="POST" class="booking-form" style="margin-top: 1rem;">
                                            <input type="hidden" name="action" value="book_tournament">
                                            <input type="hidden" name="tournament_id" value="<?php echo $tournament_id; ?>">
                                            <div style="font-size: 0.85rem; font-weight: 600; color: var(--gray-700); margin-bottom: 0.5rem;">Book More Tickets</div>
                                            <div class="booking-form-row">
                                                <div class="booking-form-group">
                                                    <label>Number of Tickets</label>
                                                    <input type="number" name="ticket_count" value="1" min="1" max="10">
                                                </div>
                                                <button type="submit" class="btn-book-again">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                        <path d="M12 5v14M5 12h14"/>
                                                    </svg>
                                                    Book Again
                                                </button>
                                            </div>
                                        </form>
                                    <?php endif; ?>
                                    
                                <?php elseif ($can_book): ?>
                                    <!-- First Time Booking Form -->
                                    <form method="POST" class="booking-form">
                                        <input type="hidden" name="action" value="book_tournament">
                                        <input type="hidden" name="tournament_id" value="<?php echo $tournament_id; ?>">
                                        <div class="booking-form-row">
                                            <div class="booking-form-group">
                                                <label>Number of Tickets</label>
                                                <input type="number" name="ticket_count" value="1" min="1" max="10">
                                            </div>
                                            <button type="submit" class="btn-book">Book Now</button>
                                        </div>
                                    </form>
                                <?php endif; ?>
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
                    <p>Check back later for upcoming tournaments</p>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- My Bookings Tab -->
        <div id="my-bookings" class="tab-content">
            <?php if ($my_bookings_count > 0): ?>
                <div class="bookings-table">
                    <table>
                        <thead>
                            <tr>
                                <th>Tournament</th>
                                <th>Venue</th>
                                <th>Dates</th>
                                <th>Tickets</th>
                                <th>Amount</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($booking = $my_bookings_result->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($booking['tournament_name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($booking['turf_name']); ?></td>
                                    <td><?php echo date('d M', strtotime($booking['start_date'])); ?> - <?php echo date('d M Y', strtotime($booking['end_date'])); ?></td>
                                    <td><?php echo $booking['ticket_count']; ?></td>
                                    <td><?php echo number_format($booking['total_amount']); ?> BDT</td>
                                    <td>
                                        <span class="tournament-status status-<?php echo $booking['booking_status'] === 'confirmed' ? 'ongoing' : 'upcoming'; ?>">
                                            <?php echo ucfirst($booking['booking_status']); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="no-tournaments">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                        <line x1="16" y1="2" x2="16" y2="6"></line>
                        <line x1="8" y1="2" x2="8" y2="6"></line>
                        <line x1="3" y1="10" x2="21" y2="10"></line>
                    </svg>
                    <h3>No Bookings Yet</h3>
                    <p>Book tickets for upcoming tournaments to see them here</p>
                </div>
            <?php endif; ?>
        </div>
    </main>
    
    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('open');
        }
        
        function showTab(tabId) {
            // Hide all tabs
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            
            // Show selected tab
            document.getElementById(tabId).classList.add('active');
            event.target.classList.add('active');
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
