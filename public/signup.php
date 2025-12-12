<?php
require_once __DIR__ . '/../connect.php';
session_start();
$message = "";
$errors = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $username = trim($_POST['username']);
    $password_raw = trim($_POST['password']);
    $password = password_hash($password_raw, PASSWORD_DEFAULT);
    $email = trim($_POST['email']);
    $contact = trim($_POST['contact']);
    $role = trim($_POST['role']);
    
    // Validation
    if (strlen($username) < 3) {
        $errors[] = "Username must be at least 3 characters long";
    }
    
    if (strlen($password_raw) < 6) {
        $errors[] = "Password must be at least 6 characters long";
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address";
    }
    
    // Phone validation - must be numeric and 10-15 digits
    if (!preg_match('/^[0-9]{10,15}$/', $contact)) {
        $errors[] = "Contact number must be 10-15 digits (numbers only)";
    }
    
    if (empty($errors)) {
        if ($role === 'user') {
            $gender = trim($_POST['gender']);
            $age = intval($_POST['age']);
            
            if ($age < 10 || $age > 100) {
                $errors[] = "Age must be between 10 and 100";
            }
            
            if (empty($errors)) {
                $sql = "INSERT INTO users (first_name, last_name, username, password, email, contact, gender, age) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);
                if ($stmt) {
                    $stmt->bind_param("sssssssi", $first_name, $last_name, $username, $password, $email, $contact, $gender, $age);
                    if ($stmt->execute()) {
                        $_SESSION['user_id'] = $stmt->insert_id;
                        $_SESSION['username'] = $username;
                        $_SESSION['role'] = 'User';
                        header("Location: ../pages/user/user_dashboard.php");
                        exit;
                    } else {
                        if (strpos($stmt->error, 'Duplicate') !== false) {
                            $errors[] = "Username or email already exists";
                        } else {
                            $errors[] = "Registration failed: " . $stmt->error;
                        }
                    }
                }
            }
        } else if ($role === 'owner') {
            $turf_name = trim($_POST['turf_name']);
            
            if (strlen($turf_name) < 3) {
                $errors[] = "Turf name must be at least 3 characters long";
            }
            
            if (empty($errors)) {
                $sql = "INSERT INTO owners (first_name, last_name, username, password, email, contact, turf_name) VALUES (?, ?, ?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);
                if ($stmt) {
                    $stmt->bind_param("sssssss", $first_name, $last_name, $username, $password, $email, $contact, $turf_name);
                    if ($stmt->execute()) {
                        $_SESSION['owner_id'] = $stmt->insert_id;
                        $_SESSION['username'] = $username;
                        $_SESSION['role'] = 'Owner';
                        header("Location: ../pages/owner/owner_dashboard.php");
                        exit;
                    } else {
                        if (strpos($stmt->error, 'Duplicate') !== false) {
                            $errors[] = "Username or email already exists";
                        } else {
                            $errors[] = "Registration failed: " . $stmt->error;
                        }
                    }
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up - Instant Turf</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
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
            margin: 0;
            padding: 0;
        }
        
        /* Navbar Styles */
        .home-navbar {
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
        
        .home-navbar .navbar-brand {
            color: var(--gold);
            font-weight: 800;
        }
        
        .home-navbar .nav-link {
            color: #e5e5e5;
        }
        
        .home-navbar .nav-link:hover,
        .home-navbar .nav-link.active {
            color: var(--gold);
        }
        
        .auth-illustration {
            position: fixed;
            top: 0;
            left: 0;
            width: 45%;
            height: 100%;
            background: linear-gradient(135deg, var(--gold) 0%, var(--gold-dark) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 0;
        }
        
        .auth-illustration-content {
            text-align: center;
            color: var(--navy);
            padding: 2rem;
        }
        
        .auth-illustration h2 {
            font-size: 2.5rem;
            color: var(--navy);
            margin-bottom: 1rem;
        }
        
        .auth-illustration p {
            font-size: 1.1rem;
            opacity: 0.8;
            max-width: 400px;
            color: var(--navy);
        }
        
        .auth-illustration svg {
            width: 180px;
            height: 180px;
            margin-bottom: 2rem;
            color: var(--navy);
        }
        
        .auth-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            background: linear-gradient(135deg, #0a0a14 0%, var(--navy) 50%, #0a0a14 100%);
            padding: 2rem;
            padding-top: 100px;
        }
        
        .auth-card {
            background: var(--white);
            border-radius: var(--radius-xl);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.4);
            width: 100%;
            max-width: 500px;
            padding: 2.5rem;
            margin-right: 5%;
            position: relative;
            z-index: 1;
            max-height: 90vh;
            overflow-y: auto;
        }
        
        .auth-header {
            text-align: center;
            margin-bottom: 1.5rem;
        }
        
        .auth-logo {
            font-size: 1.75rem;
            font-weight: 800;
            color: var(--gold);
            text-decoration: none;
            display: block;
            margin-bottom: 1rem;
        }
        
        .auth-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--navy);
            margin-bottom: 0.5rem;
        }
        
        .auth-subtitle {
            color: #6b7280;
            font-size: 0.95rem;
        }
        
        .auth-footer {
            text-align: center;
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid #e5e7eb;
            color: #6b7280;
        }
        
        .auth-footer a {
            color: var(--gold);
            font-weight: 600;
            text-decoration: none;
        }
        
        .auth-footer a:hover {
            color: var(--gold-dark);
            text-decoration: underline;
        }
        
        .role-selector {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        
        .role-option {
            flex: 1;
            position: relative;
        }
        
        .role-option input {
            position: absolute;
            opacity: 0;
            width: 0;
            height: 0;
        }
        
        .role-option label {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.5rem;
            padding: 1rem;
            border: 2px solid var(--gray-200);
            border-radius: var(--radius-lg);
            cursor: pointer;
            transition: var(--transition);
            text-align: center;
        }
        
        .role-option label svg {
            width: 32px;
            height: 32px;
            color: var(--gray-400);
            transition: var(--transition);
        }
        
        .role-option label span {
            font-weight: 600;
            color: var(--gray-600);
            transition: var(--transition);
        }
        
        .role-option input:checked + label {
            border-color: var(--gold);
            background: rgba(212, 175, 55, 0.1);
        }
        
        .role-option input:checked + label svg {
            color: var(--gold);
        }
        
        .role-option input:checked + label span {
            color: var(--gold-dark);
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        
        .role-specific {
            display: none;
            animation: fadeIn 0.3s ease;
        }
        
        .role-specific.active {
            display: block;
        }
        
        .password-requirements {
            font-size: 0.8rem;
            color: var(--gray-500);
            margin-top: 0.25rem;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        @media (max-width: 1024px) {
            .auth-illustration {
                display: none;
            }
            
            .auth-container {
                justify-content: center;
            }
            
            .auth-card {
                margin-right: 0;
            }
        }
        
        @media (max-width: 480px) {
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .auth-card {
                padding: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="home-navbar">
        <div class="navbar-container">
            <a href="home.php" class="navbar-brand">Instant Turf</a>
            <ul class="navbar-nav">
                <li><a href="home.php" class="nav-link">Home</a></li>
                <li><a href="home.php#features" class="nav-link">Features</a></li>
                <li><a href="home.php#gallery" class="nav-link">Gallery</a></li>
                <li><a href="login.php" class="btn btn-outline btn-sm" style="border-color: var(--gold); color: var(--gold);">Log In</a></li>
                <li><a href="signup.php" class="btn btn-primary btn-sm" style="background: linear-gradient(135deg, var(--gold) 0%, var(--gold-dark) 100%); color: var(--navy);">Sign Up</a></li>
            </ul>
        </div>
    </nav>

    <div class="auth-container">
        <div class="auth-illustration">
            <div class="auth-illustration-content">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                    <circle cx="8.5" cy="7" r="4"></circle>
                    <line x1="20" y1="8" x2="20" y2="14"></line>
                    <line x1="23" y1="11" x2="17" y2="11"></line>
                </svg>
                <h2>Join Instant Turf Today</h2>
                <p>Create your account and start booking the best turfs in your area. It only takes a minute!</p>
            </div>
        </div>
        
        <div class="auth-card animate-fade-in">
            <div class="auth-header">
                <a href="home.php" class="auth-logo">Instant Turf</a>
                <h1 class="auth-title">Create Account</h1>
                <p class="auth-subtitle">Fill in your details to get started</p>
            </div>
            
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <?php foreach ($errors as $error): ?>
                        <div><?php echo htmlspecialchars($error); ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <form action="signup.php" method="POST" id="signupForm">
                <!-- Role Selector -->
                <div class="role-selector">
                    <div class="role-option">
                        <input type="radio" name="role" id="role-user" value="user" <?php echo (!isset($_POST['role']) || $_POST['role'] === 'user') ? 'checked' : ''; ?>>
                        <label for="role-user">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                <circle cx="12" cy="7" r="4"></circle>
                            </svg>
                            <span>User</span>
                        </label>
                    </div>
                    <div class="role-option">
                        <input type="radio" name="role" id="role-owner" value="owner" <?php echo (isset($_POST['role']) && $_POST['role'] === 'owner') ? 'checked' : ''; ?>>
                        <label for="role-owner">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                                <polyline points="9 22 9 12 15 12 15 22"></polyline>
                            </svg>
                            <span>Turf Owner</span>
                        </label>
                    </div>
                </div>
                
                <!-- Name Fields -->
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="first_name">First Name</label>
                        <input 
                            type="text" 
                            id="first_name"
                            name="first_name" 
                            class="form-input" 
                            placeholder="John"
                            value="<?php echo isset($_POST['first_name']) ? htmlspecialchars($_POST['first_name']) : ''; ?>"
                            required
                        >
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="last_name">Last Name</label>
                        <input 
                            type="text" 
                            id="last_name"
                            name="last_name" 
                            class="form-input" 
                            placeholder="Doe"
                            value="<?php echo isset($_POST['last_name']) ? htmlspecialchars($_POST['last_name']) : ''; ?>"
                            required
                        >
                    </div>
                </div>
                
                <!-- Username -->
                <div class="form-group">
                    <label class="form-label" for="username">Username</label>
                    <input 
                        type="text" 
                        id="username"
                        name="username" 
                        class="form-input" 
                        placeholder="johndoe123"
                        value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                        required
                        minlength="3"
                    >
                </div>
                
                <!-- Email -->
                <div class="form-group">
                    <label class="form-label" for="email">Email</label>
                    <input 
                        type="email" 
                        id="email"
                        name="email" 
                        class="form-input" 
                        placeholder="john@example.com"
                        value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                        required
                    >
                </div>
                
                <!-- Password -->
                <div class="form-group">
                    <label class="form-label" for="password">Password</label>
                    <input 
                        type="password" 
                        id="password"
                        name="password" 
                        class="form-input" 
                        placeholder="Create a strong password"
                        required
                        minlength="6"
                    >
                    <span class="password-requirements">At least 6 characters</span>
                </div>
                
                <!-- Contact -->
                <div class="form-group">
                    <label class="form-label" for="contact">Contact Number</label>
                    <input 
                        type="tel" 
                        id="contact"
                        name="contact" 
                        class="form-input" 
                        placeholder="1234567890"
                        value="<?php echo isset($_POST['contact']) ? htmlspecialchars($_POST['contact']) : ''; ?>"
                        required
                        pattern="[0-9]{10,15}"
                        title="Enter 10-15 digit phone number (numbers only)"
                    >
                    <span class="form-hint">10-15 digits, numbers only</span>
                </div>
                
                <!-- User specific fields -->
                <div id="user-fields" class="role-specific">
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="gender">Gender</label>
                            <select name="gender" id="gender" class="form-input">
                                <option value="">Select Gender</option>
                                <option value="Male" <?php echo (isset($_POST['gender']) && $_POST['gender'] === 'Male') ? 'selected' : ''; ?>>Male</option>
                                <option value="Female" <?php echo (isset($_POST['gender']) && $_POST['gender'] === 'Female') ? 'selected' : ''; ?>>Female</option>
                                <option value="Other" <?php echo (isset($_POST['gender']) && $_POST['gender'] === 'Other') ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="age">Age</label>
                            <input 
                                type="number" 
                                id="age"
                                name="age" 
                                class="form-input" 
                                placeholder="25"
                                value="<?php echo isset($_POST['age']) ? htmlspecialchars($_POST['age']) : ''; ?>"
                                min="10"
                                max="100"
                            >
                        </div>
                    </div>
                </div>
                
                <!-- Owner specific fields -->
                <div id="owner-fields" class="role-specific">
                    <div class="form-group">
                        <label class="form-label" for="turf_name">Turf Name</label>
                        <input 
                            type="text" 
                            id="turf_name"
                            name="turf_name" 
                            class="form-input" 
                            placeholder="Green Valley Turf"
                            value="<?php echo isset($_POST['turf_name']) ? htmlspecialchars($_POST['turf_name']) : ''; ?>"
                        >
                        <span class="form-hint">The name of your turf business</span>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary btn-block btn-lg mt-2" style="background: linear-gradient(135deg, var(--gold) 0%, var(--gold-dark) 100%); color: var(--navy);">
                    Create Account
                </button>
            </form>
            
            <div class="auth-footer">
                Already have an account? <a href="login.php">Sign In</a>
            </div>
        </div>
    </div>
    
    <script>
        // Role switching
        function updateRoleFields() {
            const userFields = document.getElementById('user-fields');
            const ownerFields = document.getElementById('owner-fields');
            const isUser = document.getElementById('role-user').checked;
            
            if (isUser) {
                userFields.classList.add('active');
                ownerFields.classList.remove('active');
                
                // Update required fields
                document.getElementById('gender').required = true;
                document.getElementById('age').required = true;
                document.getElementById('turf_name').required = false;
            } else {
                userFields.classList.remove('active');
                ownerFields.classList.add('active');
                
                // Update required fields
                document.getElementById('gender').required = false;
                document.getElementById('age').required = false;
                document.getElementById('turf_name').required = true;
            }
        }
        
        document.querySelectorAll('input[name="role"]').forEach(radio => {
            radio.addEventListener('change', updateRoleFields);
        });
        
        // Initialize on page load
        updateRoleFields();
        
        // Form validation
        document.getElementById('signupForm').addEventListener('submit', function(e) {
            const contact = document.getElementById('contact').value.trim();
            const password = document.getElementById('password').value;
            const email = document.getElementById('email').value.trim();
            
            // Phone validation
            if (!/^[0-9]{10,15}$/.test(contact)) {
                e.preventDefault();
                alert('Contact number must be 10-15 digits (numbers only). No spaces, dashes, or special characters.');
                document.getElementById('contact').focus();
                return;
            }
            
            // Password validation
            if (password.length < 6) {
                e.preventDefault();
                alert('Password must be at least 6 characters long');
                document.getElementById('password').focus();
                return;
            }
            
            // Email validation
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                e.preventDefault();
                alert('Please enter a valid email address');
                document.getElementById('email').focus();
                return;
            }
            
            // User specific validation
            if (document.getElementById('role-user').checked) {
                const age = parseInt(document.getElementById('age').value);
                if (age < 10 || age > 100) {
                    e.preventDefault();
                    alert('Age must be between 10 and 100');
                    document.getElementById('age').focus();
                    return;
                }
            }
            
            // Owner specific validation
            if (document.getElementById('role-owner').checked) {
                const turfName = document.getElementById('turf_name').value.trim();
                if (turfName.length < 3) {
                    e.preventDefault();
                    alert('Turf name must be at least 3 characters long');
                    document.getElementById('turf_name').focus();
                    return;
                }
            }
        });
        
        // Prevent non-numeric input in contact field
        document.getElementById('contact').addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9]/g, '');
        });
    </script>
</body>
</html>
