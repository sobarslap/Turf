<?php
require_once __DIR__ . '/../connect.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    // SQL to check users, admins, and owners based on the username
    $sql = "SELECT 'User' AS role, username, password,user_id as id FROM users WHERE username = ?
            UNION
            SELECT 'Admin' AS role, username, password,admin_id as id FROM  admins WHERE username = ?
            UNION
            SELECT 'Owner' AS role, username, password,owner_id as id FROM owners WHERE username = ?";
    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        die("SQL error: " . $conn->error);
    }

    $stmt->bind_param("sss", $username, $username, $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();

        // Verify the password
        if (password_verify($password, $row['password'])) {
            
            $_SESSION['username'] = $row['username'];
            $_SESSION['role'] = $row['role'];
            

            // Redirect based on the role
            if ($row['role'] === 'Admin') {
                $_SESSION['admin_id'] = $row['id'];
                header("Location: ../pages/admin/admin_dashboard.php");
            } elseif ($row['role'] === 'User') {
                $_SESSION['user_id'] = $row['id'];
                header("Location: ../pages/user/user_dashboard.php");
            } elseif ($row['role'] === 'Owner') {
                $_SESSION['owner_id'] = $row['id'];
                header("Location: ../pages/owner/owner_dashboard_login.php");
            }
            exit;
        } else {
            $error = "Invalid password.";
        }
    } else {
        $error = "No account found with that username.";
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Instant Turf</title>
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
        
        .auth-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            background: linear-gradient(135deg, #0a0a14 0%, var(--navy) 50%, #0a0a14 100%);
            padding: 2rem;
            padding-top: 100px;
        }
        
        .auth-card {
            background: var(--white);
            border-radius: var(--radius-xl);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.4);
            width: 100%;
            max-width: 440px;
            padding: 3rem;
            margin-left: 5%;
            position: relative;
            z-index: 1;
        }
        
        .auth-illustration {
            position: fixed;
            top: 0;
            right: 0;
            width: 50%;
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
            width: 200px;
            height: 200px;
            margin-bottom: 2rem;
            color: var(--navy);
        }
        
        .password-toggle {
            position: absolute;
            right: 1rem;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--gray-400);
            cursor: pointer;
            padding: 0.25rem;
        }
        
        .password-toggle:hover {
            color: var(--gray-600);
        }
        
        .form-group-password {
            position: relative;
        }
        
        .auth-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .auth-logo {
            font-size: 1.75rem;
            font-weight: 800;
            color: var(--gold);
            text-decoration: none;
            display: block;
            margin-bottom: 1.5rem;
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
        
        @media (max-width: 1024px) {
            .auth-illustration {
                display: none;
            }
            
            .auth-container {
                justify-content: center;
            }
            
            .auth-card {
                margin-left: 0;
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
        <div class="auth-card animate-fade-in">
            <div class="auth-header">
                <a href="home.php" class="auth-logo">Instant Turf</a>
                <h1 class="auth-title">Welcome Back</h1>
                <p class="auth-subtitle">Sign in to continue booking turfs</p>
            </div>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-danger">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="login.php" id="loginForm">
                <div class="form-group">
                    <label class="form-label" for="username">Username</label>
                    <input 
                        type="text" 
                        id="username"
                        name="username" 
                        class="form-input" 
                        placeholder="Enter your username"
                        value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                        required
                    >
                </div>
                
                <div class="form-group form-group-password">
                    <label class="form-label" for="password">Password</label>
                    <input 
                        type="password" 
                        id="password"
                        name="password" 
                        class="form-input" 
                        placeholder="Enter your password"
                        required
                    >
                    <button type="button" class="password-toggle" onclick="togglePassword()">
                        <svg id="eyeIcon" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                    </button>
                </div>
                
                <button type="submit" class="btn btn-primary btn-block btn-lg" style="background: linear-gradient(135deg, var(--gold) 0%, var(--gold-dark) 100%); color: var(--navy);">
                    Sign In
                </button>
            </form>
            
            <div class="auth-footer">
                Don't have an account? <a href="signup.php">Sign Up</a>
            </div>
        </div>
        
        <div class="auth-illustration">
            <div class="auth-illustration-content">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
                </svg>
                <h2>Book Your Perfect Turf</h2>
                <p>Join thousands of sports enthusiasts who book their favorite turfs through Instant Turf every day.</p>
            </div>
        </div>
    </div>
    
    <script>
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const eyeIcon = document.getElementById('eyeIcon');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                eyeIcon.innerHTML = '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line>';
            } else {
                passwordInput.type = 'password';
                eyeIcon.innerHTML = '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle>';
            }
        }
        
        // Form validation
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const username = document.getElementById('username').value.trim();
            const password = document.getElementById('password').value.trim();
            
            if (username.length < 3) {
                e.preventDefault();
                alert('Username must be at least 3 characters long');
                return;
            }
            
            if (password.length < 4) {
                e.preventDefault();
                alert('Password must be at least 4 characters long');
                return;
            }
        });
    </script>
</body>
</html>
