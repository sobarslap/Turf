<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instant Turf - Premium Sports Venue Booking</title>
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
        
        .hero {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #0a0a14 0%, var(--navy) 50%, #0a0a14 100%);
            position: relative;
            overflow: hidden;
        }
        
        .hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><circle cx="50" cy="50" r="40" fill="none" stroke="%23d4af37" stroke-width="0.3" opacity="0.1"/></svg>') repeat;
            background-size: 120px 120px;
            animation: moveBackground 25s linear infinite;
        }
        
        .hero::after {
            content: '';
            position: absolute;
            top: 20%;
            right: 10%;
            width: 400px;
            height: 400px;
            background: radial-gradient(circle, rgba(212, 175, 55, 0.15) 0%, transparent 70%);
            border-radius: 50%;
            filter: blur(60px);
        }
        
        @keyframes moveBackground {
            from { transform: translateX(0) translateY(0); }
            to { transform: translateX(120px) translateY(120px); }
        }
        
        .hero-content {
            text-align: center;
            z-index: 2;
            padding: 2rem;
            max-width: 900px;
        }
        
        .hero-badge {
            display: inline-block;
            padding: 0.5rem 1.25rem;
            background: rgba(212, 175, 55, 0.15);
            color: var(--gold);
            border-radius: 50px;
            font-size: 0.9rem;
            font-weight: 600;
            margin-bottom: 1.5rem;
            border: 1px solid rgba(212, 175, 55, 0.3);
            letter-spacing: 0.05em;
        }
        
        .hero-title {
            font-size: 4rem;
            font-weight: 800;
            color: #fff;
            margin-bottom: 1.5rem;
            line-height: 1.1;
        }
        
        .hero-title span {
            background: linear-gradient(135deg, var(--gold) 0%, var(--gold-light) 50%, var(--gold) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .hero-subtitle {
            font-size: 1.25rem;
            color: #a0a0b0;
            margin-bottom: 2.5rem;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
            line-height: 1.7;
        }
        
        .hero-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
        }
        
        .hero-buttons .btn-primary {
            background: linear-gradient(135deg, var(--gold) 0%, var(--gold-dark) 100%);
            color: #1a1a2e;
            font-weight: 700;
            box-shadow: 0 8px 30px rgba(212, 175, 55, 0.3);
        }
        
        .hero-buttons .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 40px rgba(212, 175, 55, 0.4);
        }
        
        .hero-buttons .btn-outline {
            border-color: var(--gold);
            color: var(--gold);
        }
        
        .hero-buttons .btn-outline:hover {
            background: rgba(212, 175, 55, 0.1);
        }
        
        .hero-stats {
            display: flex;
            justify-content: center;
            gap: 4rem;
            margin-top: 4rem;
            flex-wrap: wrap;
        }
        
        .hero-stat {
            text-align: center;
        }
        
        .hero-stat-value {
            font-size: 2.5rem;
            font-weight: 800;
            background: linear-gradient(135deg, var(--gold) 0%, var(--gold-light) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .hero-stat-label {
            color: #64748b;
            font-size: 0.9rem;
            margin-top: 0.25rem;
        }
        
        .features {
            padding: 6rem 2rem;
            background: #f8f6f0;
        }
        
        .features-container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .section-header {
            text-align: center;
            margin-bottom: 4rem;
        }
        
        .section-title {
            font-size: 2.5rem;
            font-weight: 800;
            color: var(--navy);
            margin-bottom: 1rem;
        }
        
        .section-subtitle {
            font-size: 1.1rem;
            color: #64748b;
            max-width: 600px;
            margin: 0 auto;
        }
        
        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
        }
        
        .feature-card {
            background: #fff;
            padding: 2rem;
            border-radius: 1rem;
            box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.08);
            transition: all 0.3s ease;
            border: 1px solid #e8e4d9;
        }
        
        .feature-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px rgba(212, 175, 55, 0.15);
            border-color: var(--gold);
        }
        
        .feature-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, var(--gold) 0%, var(--gold-dark) 100%);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1.5rem;
            box-shadow: 0 4px 15px rgba(212, 175, 55, 0.3);
        }
        
        .feature-icon svg {
            width: 30px;
            height: 30px;
            color: var(--navy);
        }
        
        .feature-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--navy);
            margin-bottom: 0.75rem;
        }
        
        .feature-description {
            color: #64748b;
            line-height: 1.7;
        }
        
        .cta-section {
            padding: 6rem 2rem;
            background: linear-gradient(135deg, var(--navy) 0%, #0a0a14 100%);
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .cta-section::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 600px;
            height: 600px;
            background: radial-gradient(circle, rgba(212, 175, 55, 0.1) 0%, transparent 60%);
            border-radius: 50%;
        }
        
        .cta-title {
            font-size: 2.5rem;
            font-weight: 800;
            color: #fff;
            margin-bottom: 1rem;
            position: relative;
            z-index: 1;
        }
        
        .cta-subtitle {
            font-size: 1.1rem;
            color: #a0a0b0;
            margin-bottom: 2rem;
            max-width: 500px;
            margin-left: auto;
            margin-right: auto;
            position: relative;
            z-index: 1;
        }
        
        .cta-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 1rem 2.5rem;
            background: linear-gradient(135deg, var(--gold) 0%, var(--gold-dark) 100%);
            color: var(--navy);
            font-size: 1.1rem;
            font-weight: 700;
            border-radius: 50px;
            text-decoration: none;
            transition: all 0.3s ease;
            box-shadow: 0 10px 30px rgba(212, 175, 55, 0.3);
            position: relative;
            z-index: 1;
        }
        
        .cta-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 40px rgba(212, 175, 55, 0.4);
        }
        
        .footer {
            background: #0a0a14;
            color: #94a3b8;
            padding: 4rem 2rem 2rem;
            border-top: 1px solid rgba(212, 175, 55, 0.1);
        }
        
        .footer-content {
            max-width: 1200px;
            margin: 0 auto;
            text-align: center;
        }
        
        .footer-brand {
            font-size: 1.75rem;
            font-weight: 800;
            background: linear-gradient(135deg, var(--gold) 0%, var(--gold-light) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 1rem;
        }
        
        .footer-links {
            display: flex;
            justify-content: center;
            gap: 2rem;
            margin: 2rem 0;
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
        
        .footer-copyright {
            padding-top: 2rem;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            font-size: 0.9rem;
        }
        
        /* Premium Gallery Section */
        .gallery-section {
            padding: 6rem 2rem;
            background: linear-gradient(135deg, var(--navy) 0%, #0f0f1f 100%);
        }
        
        .gallery-container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .gallery-header {
            text-align: center;
            margin-bottom: 4rem;
        }
        
        .gallery-title {
            font-size: 2.5rem;
            font-weight: 800;
            color: #fff;
            margin-bottom: 1rem;
        }
        
        .gallery-title span {
            background: linear-gradient(135deg, var(--gold) 0%, var(--gold-light) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .gallery-subtitle {
            font-size: 1.1rem;
            color: #a0a0b0;
            max-width: 600px;
            margin: 0 auto;
        }
        
        .gallery-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.5rem;
        }
        
        .gallery-item {
            position: relative;
            border-radius: 1rem;
            overflow: hidden;
            aspect-ratio: 4/3;
            cursor: pointer;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.3);
            border: 2px solid transparent;
            transition: all 0.4s ease;
        }
        
        .gallery-item:hover {
            transform: translateY(-10px) scale(1.02);
            box-shadow: 0 20px 50px rgba(212, 175, 55, 0.3);
            border-color: var(--gold);
        }
        
        .gallery-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }
        
        .gallery-item:hover img {
            transform: scale(1.1);
        }
        
        .gallery-overlay {
            position: absolute;
            inset: 0;
            background: linear-gradient(to top, rgba(26, 26, 46, 0.9) 0%, transparent 60%);
            opacity: 0;
            transition: opacity 0.3s ease;
            display: flex;
            align-items: flex-end;
            padding: 1.5rem;
        }
        
        .gallery-item:hover .gallery-overlay {
            opacity: 1;
        }
        
        .gallery-caption {
            color: #fff;
        }
        
        .gallery-caption h4 {
            font-size: 1.1rem;
            font-weight: 700;
            margin-bottom: 0.25rem;
            color: var(--gold);
        }
        
        .gallery-caption p {
            font-size: 0.9rem;
            color: #a0a0b0;
        }
        
        .gallery-badge {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: linear-gradient(135deg, var(--gold) 0%, var(--gold-dark) 100%);
            color: var(--navy);
            padding: 0.375rem 0.875rem;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            box-shadow: 0 4px 15px rgba(212, 175, 55, 0.4);
        }
        
        /* Gallery Modal */
        .gallery-modal {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.95);
            z-index: 2000;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }
        
        .gallery-modal.active {
            display: flex;
        }
        
        .gallery-modal img {
            max-width: 90%;
            max-height: 90vh;
            border-radius: 1rem;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
            border: 3px solid var(--gold);
        }
        
        .gallery-modal-close {
            position: absolute;
            top: 2rem;
            right: 2rem;
            background: var(--gold);
            color: var(--navy);
            border: none;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            font-size: 1.5rem;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .gallery-modal-close:hover {
            transform: scale(1.1);
            box-shadow: 0 8px 25px rgba(212, 175, 55, 0.5);
        }
        
        @media (max-width: 768px) {
            .gallery-grid {
                grid-template-columns: 1fr;
            }
            
            .gallery-title {
                font-size: 2rem;
            }
        }
        
        @media (min-width: 769px) and (max-width: 1024px) {
            .gallery-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        /* Contact Modal */
        .contact-modal {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.8);
            backdrop-filter: blur(4px);
            z-index: 2000;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }
        
        .contact-modal.active {
            display: flex;
        }
        
        .contact-card {
            background: #fff;
            border-radius: 1.5rem;
            padding: 2.5rem;
            max-width: 400px;
            width: 100%;
            position: relative;
            animation: fadeIn 0.3s ease;
            border: 2px solid rgba(212, 175, 55, 0.2);
        }
        
        .contact-close {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: none;
            border: none;
            font-size: 1.5rem;
            color: #94a3b8;
            cursor: pointer;
            transition: color 0.3s;
        }
        
        .contact-close:hover {
            color: var(--navy);
        }
        
        .contact-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--navy);
            margin-bottom: 1.5rem;
            text-align: center;
        }
        
        .contact-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem;
            background: #f8f6f0;
            border-radius: 0.75rem;
            margin-bottom: 0.75rem;
        }
        
        .contact-icon {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, var(--gold) 0%, var(--gold-dark) 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--navy);
        }
        
        .contact-info h4 {
            font-size: 0.85rem;
            color: #64748b;
            font-weight: 500;
        }
        
        .contact-info p {
            font-size: 1rem;
            color: var(--navy);
            font-weight: 600;
        }
        
        @media (max-width: 768px) {
            .hero-title {
                font-size: 2.5rem;
            }
            
            .hero-stats {
                gap: 2rem;
            }
            
            .hero-stat-value {
                font-size: 2rem;
            }
            
            .section-title {
                font-size: 2rem;
            }
            
            .cta-title {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="home-navbar">
        <div class="navbar-container">
            <a href="#" class="navbar-brand">Instant Turf</a>
            <ul class="navbar-nav">
                <li><a href="#" class="nav-link active">Home</a></li>
                <li><a href="#features" class="nav-link">Features</a></li>
                <li><a href="#gallery" class="nav-link">Gallery</a></li>
                <li><a href="tournaments.php" class="nav-link">Tournaments</a></li>
                <li><a href="#" class="nav-link" onclick="toggleContact()">Contact</a></li>
                <li><a href="login.php" class="btn btn-outline btn-sm">Log In</a></li>
                <li><a href="signup.php" class="btn btn-primary btn-sm">Sign Up</a></li>
            </ul>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-content">
            <span class="hero-badge">Premium Sports Venue Booking</span>
            <h1 class="hero-title">
                Book Your<br><span>Premium Turf</span><br>Instantly
            </h1>
            <p class="hero-subtitle">
                Discover the finest sports venues in your area. Book premium turfs 
                with real-time availability and secure payments. Your game starts here.
            </p>
            <div class="hero-buttons">
                <a href="signup.php" class="btn btn-primary btn-lg">Get Started Free</a>
                <a href="#features" class="btn btn-outline btn-lg">Learn More</a>
            </div>
            <div class="hero-stats">
                <div class="hero-stat">
                    <div class="hero-stat-value">50+</div>
                    <div class="hero-stat-label">Premium Turfs</div>
                </div>
                <div class="hero-stat">
                    <div class="hero-stat-value">1000+</div>
                    <div class="hero-stat-label">Happy Players</div>
                </div>
                <div class="hero-stat">
                    <div class="hero-stat-value">24/7</div>
                    <div class="hero-stat-label">Instant Booking</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features" id="features">
        <div class="features-container">
            <div class="section-header">
                <h2 class="section-title">Why Choose Instant Turf?</h2>
                <p class="section-subtitle">
                    We make booking premium sports venues simple, fast, and hassle-free.
                </p>
            </div>
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                    </div>
                    <h3 class="feature-title">Easy Search</h3>
                    <p class="feature-description">
                        Find turfs by location, sport type, price, and availability. 
                        Filter results to match your exact requirements.
                    </p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <h3 class="feature-title">Real-Time Availability</h3>
                    <p class="feature-description">
                        Check slot availability instantly. No more back-and-forth calls 
                        or waiting for confirmation.
                    </p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path>
                        </svg>
                    </div>
                    <h3 class="feature-title">Secure Payments</h3>
                    <p class="feature-description">
                        Pay securely using bKash, Nagad, or card. Your transactions 
                        are protected with industry-standard encryption.
                    </p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <h3 class="feature-title">Instant Confirmation</h3>
                    <p class="feature-description">
                        Get immediate booking confirmation. Receive details via 
                        email and never miss your game.
                    </p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                        </svg>
                    </div>
                    <h3 class="feature-title">Venue Details</h3>
                    <p class="feature-description">
                        View facilities, photos, operating hours, and reviews 
                        before making your decision.
                    </p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <h3 class="feature-title">Best Prices</h3>
                    <p class="feature-description">
                        Compare prices across venues and find the best deals. 
                        No hidden fees or surprises.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Premium Gallery Section -->
    <section class="gallery-section" id="gallery">
        <div class="gallery-container">
            <div class="gallery-header">
                <h2 class="gallery-title">Our <span>Premium</span> Venues</h2>
                <p class="gallery-subtitle">
                    Explore our world-class sports facilities. Every turf is maintained to the highest standards.
                </p>
            </div>
            <div class="gallery-grid">
                <div class="gallery-item" onclick="openGalleryModal('assets/p1.jpg')">
                    <img src="assets/p1.jpg" alt="Premium Turf 1" loading="lazy">
                    <span class="gallery-badge">Featured</span>
                    <div class="gallery-overlay">
                        <div class="gallery-caption">
                            <h4>Premium Football Turf</h4>
                            <p>Professional grade artificial grass</p>
                        </div>
                    </div>
                </div>
                <div class="gallery-item" onclick="openGalleryModal('assets/p2.jpg')">
                    <img src="assets/p2.jpg" alt="Premium Turf 2" loading="lazy">
                    <span class="gallery-badge">Popular</span>
                    <div class="gallery-overlay">
                        <div class="gallery-caption">
                            <h4>Night Game Ready</h4>
                            <p>State-of-the-art floodlights</p>
                        </div>
                    </div>
                </div>
                <div class="gallery-item" onclick="openGalleryModal('assets/p3.jpg')">
                    <img src="assets/p3.jpg" alt="Premium Turf 3" loading="lazy">
                    <span class="gallery-badge">New</span>
                    <div class="gallery-overlay">
                        <div class="gallery-caption">
                            <h4>Multi-Sport Arena</h4>
                            <p>Perfect for all sports activities</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta-section">
        <h2 class="cta-title">Ready to Play?</h2>
        <p class="cta-subtitle">
            Join thousands of players who book premium turfs with Instant Turf every day.
        </p>
        <a href="signup.php" class="cta-btn">
            Create Free Account
            <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"></path>
            </svg>
        </a>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="footer-content">
            <div class="footer-brand">Instant Turf</div>
            <p>Your premium destination for booking sports venues.</p>
            <div class="footer-links">
                <a href="#">Home</a>
                <a href="#features">Features</a>
                <a href="tournaments.php">Tournaments</a>
                <a href="#" onclick="toggleContact()">Contact</a>
                <a href="login.php">Login</a>
                <a href="signup.php">Sign Up</a>
            </div>
            <div class="footer-copyright">
                &copy; <?php echo date('Y'); ?> Instant Turf. All rights reserved.
            </div>
        </div>
    </footer>

    <!-- Contact Modal -->
    <div class="contact-modal" id="contactModal">
        <div class="contact-card">
            <button class="contact-close" onclick="toggleContact()">&times;</button>
            <h3 class="contact-title">Contact Us</h3>
            <div class="contact-item">
                <div class="contact-icon">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path>
                    </svg>
                </div>
                <div class="contact-info">
                    <h4>Phone</h4>
                    <p>01747572247</p>
                </div>
            </div>
            <div class="contact-item">
                <div class="contact-icon">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path>
                    </svg>
                </div>
                <div class="contact-info">
                    <h4>Phone</h4>
                    <p>01876891502</p>
                </div>
            </div>
            <div class="contact-item">
                <div class="contact-icon">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                    </svg>
                </div>
                <div class="contact-info">
                    <h4>Email</h4>
                    <p>contact@instantturf.com</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Gallery Modal -->
    <div class="gallery-modal" id="galleryModal">
        <button class="gallery-modal-close" onclick="closeGalleryModal()">&times;</button>
        <img src="" alt="Gallery Image" id="galleryModalImage">
    </div>

    <script>
        function toggleContact() {
            const modal = document.getElementById('contactModal');
            modal.classList.toggle('active');
        }
        
        // Gallery Modal Functions
        function openGalleryModal(imageSrc) {
            const modal = document.getElementById('galleryModal');
            const modalImage = document.getElementById('galleryModalImage');
            modalImage.src = imageSrc;
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
        }
        
        function closeGalleryModal() {
            const modal = document.getElementById('galleryModal');
            modal.classList.remove('active');
            document.body.style.overflow = '';
        }
        
        // Close gallery modal on outside click
        document.getElementById('galleryModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeGalleryModal();
            }
        });
        
        // Close modal on outside click
        document.getElementById('contactModal').addEventListener('click', function(e) {
            if (e.target === this) {
                toggleContact();
            }
        });
        
        // Close modals with Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeGalleryModal();
                document.getElementById('contactModal').classList.remove('active');
            }
        });
        
        // Smooth scroll for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                const href = this.getAttribute('href');
                if (href !== '#') {
                    e.preventDefault();
                    document.querySelector(href).scrollIntoView({
                        behavior: 'smooth'
                    });
                }
            });
        });
    </script>
    
</body>
</html>
