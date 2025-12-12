<?php
require_once __DIR__ . '/../../connect.php';
session_start();

if (!isset($_SESSION['owner_id'])) {
    header("Location: ../../public/login.php");
    exit;
}

$owner_id = $_SESSION['owner_id'];

// Get owner info
$sql = "SELECT username, turf_name FROM owners WHERE owner_id = ?";
$stmt = $conn->prepare($sql);
if ($stmt) {
    $stmt->bind_param("i", $owner_id);
    $stmt->execute();
    $stmt->bind_result($username, $existing_turf_name);
    $stmt->fetch();
    $stmt->close();
} else {
    die("Error fetching owner details: " . $conn->error);
}

$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $turf_name = trim($_POST['turf_name']);
    $location = trim($_POST['location']);
    $contact = trim($_POST['contact']);
    $facilities = isset($_POST['facilities']) ? implode(', ', $_POST['facilities']) : '';
    
    // Validate contact
    if (!preg_match('/^[0-9]{10,15}$/', $contact)) {
        $error_message = "Contact number must be 10-15 digits (numbers only)";
    } else {
        // Convert 12-hour format to 24-hour format
        $opening_time_12hr = $_POST['opening_time'];
        $closing_time_12hr = $_POST['closing_time'];
        $opening_time_24hr = date("H:i:s", strtotime($opening_time_12hr));
        $closing_time_24hr = date("H:i:s", strtotime($closing_time_12hr));
        
        $special_notes = trim($_POST['special_notes']);
        $status = 'pending'; 

        $query = "INSERT INTO turfs (turf_name, location, contact, facilities, opening_time, closing_time, special_notes, owner_id, status)
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($query);
        if ($stmt) {
            $stmt->bind_param("sssssssis", $turf_name, $location, $contact, $facilities, $opening_time_24hr, $closing_time_24hr, $special_notes, $owner_id, $status);
            if ($stmt->execute()) {
                $turf_id = $stmt->insert_id;

                foreach ($_POST['turf_types'] as $type) {
                    $type_name = $type['type_name'];
                    $capacity = max(0, intval($type['capacity']));
                    $price_per_slot = max(0, intval($type['price_per_slot']));
                    $slot_duration = intval($type['slot_duration']);

                    $type_query = "INSERT INTO turf_types (turf_id, type_name, capacity, price_per_slot, slot_duration)
                                   VALUES (?, ?, ?, ?, ?)";
                    $type_stmt = $conn->prepare($type_query);
                    if ($type_stmt) {
                        $type_stmt->bind_param("isiii", $turf_id, $type_name, $capacity, $price_per_slot, $slot_duration);
                        $type_stmt->execute();
                        $type_stmt->close();
                    }
                }
                header("Location: ../../public/success.php");
                exit;
            } else {
                $error_message = "Error submitting turf: " . $stmt->error;
            }
        } else {
            $error_message = "Error preparing query: " . $conn->error;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Turf - Instant Turf</title>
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
        
        .form-card {
            background: var(--white);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-md);
            overflow: hidden;
            max-width: 800px;
        }
        
        .form-card-header {
            padding: 1.5rem;
            border-bottom: 1px solid var(--gray-100);
            background: var(--gray-50);
        }
        
        .form-card-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--gray-800);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .form-card-body {
            padding: 1.5rem;
        }
        
        .form-section {
            margin-bottom: 2rem;
            padding-bottom: 2rem;
            border-bottom: 1px solid var(--gray-100);
        }
        
        .form-section:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }
        
        .form-section-title {
            font-size: 1rem;
            font-weight: 600;
            color: var(--gray-700);
            margin-bottom: 1rem;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        
        .facilities-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 0.75rem;
        }
        
        .facility-option {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1rem;
            border: 2px solid var(--gray-200);
            border-radius: var(--radius-md);
            cursor: pointer;
            transition: var(--transition);
        }
        
        .facility-option:has(input:checked) {
            border-color: var(--primary);
            background: var(--primary-light);
        }
        
        .facility-option input {
            accent-color: var(--primary);
        }
        
        .facility-option span {
            font-size: 0.9rem;
            color: var(--gray-700);
        }
        
        .type-section {
            background: var(--gray-50);
            padding: 1.25rem;
            border-radius: var(--radius-md);
            margin-top: 1rem;
        }
        
        .type-section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }
        
        .type-section-title {
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--gray-700);
        }
        
        .type-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
        }
        
        @media (max-width: 768px) {
            .form-row,
            .facilities-grid,
            .type-grid {
                grid-template-columns: 1fr;
            }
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
            <a href="owner_dashboard.php" class="sidebar-link active">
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
            <h1 class="page-title">Add New Turf</h1>
            <p class="page-subtitle">Submit your turf details for approval</p>
        </div>
        
        <?php if ($error_message): ?>
            <div class="alert alert-danger mb-3"><?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>
        
        <div class="form-card">
            <div class="form-card-header">
                <h2 class="form-card-title">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                        <line x1="3" y1="9" x2="21" y2="9"></line>
                        <line x1="9" y1="21" x2="9" y2="9"></line>
                    </svg>
                    Turf Information
                </h2>
            </div>
            <div class="form-card-body">
                <form method="POST" action="" id="turfForm">
                    <!-- Basic Info -->
                    <div class="form-section">
                        <h3 class="form-section-title">Basic Information</h3>
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Turf Name</label>
                                <input type="text" name="turf_name" class="form-input" placeholder="e.g., Green Valley Turf" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Location</label>
                                <input type="text" name="location" class="form-input" placeholder="e.g., Dhanmondi, Dhaka" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Contact Number</label>
                            <input type="tel" name="contact" class="form-input" placeholder="01XXXXXXXXX" pattern="[0-9]{10,15}" required>
                            <span class="form-hint">10-15 digits, numbers only</span>
                        </div>
                    </div>
                    
                    <!-- Facilities -->
                    <div class="form-section">
                        <h3 class="form-section-title">Facilities</h3>
                        <div class="facilities-grid">
                            <label class="facility-option">
                                <input type="checkbox" name="facilities[]" value="Floodlights">
                                <span>Floodlights</span>
                            </label>
                            <label class="facility-option">
                                <input type="checkbox" name="facilities[]" value="Parking">
                                <span>Parking</span>
                            </label>
                            <label class="facility-option">
                                <input type="checkbox" name="facilities[]" value="Changing Rooms">
                                <span>Changing Rooms</span>
                            </label>
                            <label class="facility-option">
                                <input type="checkbox" name="facilities[]" value="Equipment Rental">
                                <span>Equipment Rental</span>
                            </label>
                        </div>
                    </div>
                    
                    <!-- Operating Hours -->
                    <div class="form-section">
                        <h3 class="form-section-title">Operating Hours</h3>
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Opening Time</label>
                                <select name="opening_time" class="form-input" required>
                                    <option value="">Select Opening Time</option>
                                    <?php
                                    for ($h = 5; $h <= 23; $h++) {
                                        $hour = $h % 12 == 0 ? 12 : $h % 12;
                                        $ampm = $h < 12 ? 'AM' : 'PM';
                                        $display = sprintf("%02d:00 %s", $hour, $ampm);
                                        echo "<option value='{$display}'>{$display}</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Closing Time</label>
                                <select name="closing_time" class="form-input" required>
                                    <option value="">Select Closing Time</option>
                                    <?php
                                    for ($h = 5; $h <= 23; $h++) {
                                        $hour = $h % 12 == 0 ? 12 : $h % 12;
                                        $ampm = $h < 12 ? 'AM' : 'PM';
                                        $display = sprintf("%02d:00 %s", $hour, $ampm);
                                        echo "<option value='{$display}'>{$display}</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Turf Type -->
                    <div class="form-section">
                        <h3 class="form-section-title">Turf Type & Pricing</h3>
                        <div class="type-section">
                            <div class="type-section-header">
                                <span class="type-section-title">Primary Turf Type</span>
                            </div>
                            <div class="type-grid">
                                <div class="form-group">
                                    <label class="form-label">Sport Type</label>
                                    <select name="turf_types[0][type_name]" class="form-input" required>
                                        <option value="Football">Football</option>
                                        <option value="Cricket">Cricket</option>
                                        <option value="Badminton">Badminton</option>
                                        <option value="Other">Other</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Capacity (players)</label>
                                    <input type="number" name="turf_types[0][capacity]" class="form-input" placeholder="e.g., 10" min="1" required>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Price per Slot (BDT)</label>
                                    <input type="number" name="turf_types[0][price_per_slot]" class="form-input" placeholder="e.g., 2000" min="0" required>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Slot Duration (hours)</label>
                                    <input type="number" name="turf_types[0][slot_duration]" class="form-input" placeholder="e.g., 1" min="1" value="1" required>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Special Notes -->
                    <div class="form-section">
                        <h3 class="form-section-title">Additional Information</h3>
                        <div class="form-group">
                            <label class="form-label">Special Notes (Optional)</label>
                            <textarea name="special_notes" class="form-input" rows="4" placeholder="Any additional information about your turf..."></textarea>
                        </div>
                    </div>
                    
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                                <polyline points="22 4 12 14.01 9 11.01"></polyline>
                            </svg>
                            Submit for Approval
                        </button>
                        <a href="owner_dashboard_login.php" class="btn btn-ghost btn-lg">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </main>
    
    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('open');
        }
        
        // Contact validation
        document.querySelector('input[name="contact"]').addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9]/g, '');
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
