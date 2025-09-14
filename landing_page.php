<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CaterLink - Catering Management System</title>

    <!-- Fonts & Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root {
            --primary: #E53E3E;
            --primary-dark: #C53030;
            --secondary: #FED7D7;
            --accent: #F59E0B;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            font-family: 'Inter', sans-serif;
            color: #111827;
            line-height: 1.6;
        }

        /* Navbar Styles */
        .navbar {
            background: transparent;
            backdrop-filter: blur(10px);
            position: fixed;
            top: 0;
            width: 100%;
            z-index: 1000;
            padding: 15px 0;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .navdiv {
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .logo a {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .logo-text {
            font-size: 24px;
            font-weight: 700;
            color: var(--primary);
        }

        .navbar ul {
            display: flex;
            list-style: none;
            gap: 30px;
        }

        .navbar a {
            text-decoration: none;
            color: #374151;
            font-weight: 500;
            transition: color 0.3s ease;
        }

        .navbar a:hover {
            color: var(--primary);
        }

        /* Hero Section */
        .hero {
            background: linear-gradient(rgba(0, 0, 0, 0.65), rgba(0, 0, 0, 0.65)),
                url('https://images.unsplash.com/photo-1414235077428-338989a2e8c0?ixlib=rb-4.0.3&auto=format&fit=crop&w=1950&q=80') center/cover no-repeat;
            color: white;
            text-align: center;
            padding: 180px 20px 100px;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }

        .hero h1 {
            font-size: 4rem;
            font-weight: 700;
            margin-bottom: 20px;
            color: white;
        }

        .hero p {
            font-size: 1.25rem;
            max-width: 700px;
            margin: 0 auto 40px;
            opacity: 0.9;
        }

        .btn-primary {
            background: var(--primary);
            color: white;
            padding: 12px 30px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            transition: background 0.3s ease;
            display: inline-block;
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }

        /* Features Section */
        .features {
            padding: 100px 20px;
            background: #f9fafb;
            text-align: center;
        }

        .features h2 {
            font-size: 2.5rem;
            margin-bottom: 60px;
            color: #1f2937;
        }

        .feature-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 40px;
            max-width: 1200px;
            margin: 0 auto;
        }

        .feature {
            background: white;
            padding: 40px 30px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            transition: transform 0.3s ease;
        }

        .feature:hover {
            transform: translateY(-5px);
        }

        .feature i {
            font-size: 3rem;
            color: var(--primary);
            margin-bottom: 20px;
        }

        .feature h3 {
            font-size: 1.5rem;
            margin-bottom: 15px;
            color: #1f2937;
        }

        .feature p {
            color: #6b7280;
        }

        /* About Section */
        .about {
            padding: 100px 20px;
            text-align: center;
            background: white;
        }

        .about h2 {
            font-size: 2.5rem;
            margin-bottom: 30px;
            color: #1f2937;
        }

        .about p {
            max-width: 800px;
            margin: 0 auto;
            font-size: 1.1rem;
            color: #4b5563;
            line-height: 1.8;
        }

        .about strong {
            color: var(--primary);
        }

        /* Footer */
        footer {
            background: #1f2937;
            color: white;
            text-align: center;
            padding: 60px 20px 40px;
        }

        footer p {
            margin: 10px 0;
            color: #d1d5db;
        }

        footer a {
            color: #d1d5db;
            text-decoration: none;
        }

        footer a:hover {
            color: white;
        }

        .footer-icons {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin: 20px 0;
        }

        .footer-icons a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.1);
            transition: background 0.3s ease;
        }

        .footer-icons a:hover {
            background: var(--primary);
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .navbar ul {
                gap: 15px;
            }

            .hero h1 {
                font-size: 2.5rem;
            }

            .hero p {
                font-size: 1.1rem;
            }

            .feature-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 480px) {
            .navdiv {
                flex-direction: column;
                gap: 15px;
            }

            .navbar ul {
                flex-wrap: wrap;
                justify-content: center;
            }

            .hero {
                padding: 150px 20px 80px;
            }

            .hero h1 {
                font-size: 2rem;
            }
        }
    </style>
</head>

<body>
    <!-- Navbar -->
    <nav class="navbar">
        <div class="navdiv">
            <div class="logo">
                <a href="#">
                    <span class="logo-text"><img src="resources\images\img1.png" alt="logo"
                            style="width:50px; height:auto;">aterLink</span>
                </a>
            </div>
            <ul>
                <li><a href="#home" class="nav-link smoothScroll">Home</a></li>
                <li><a href="#features" class="nav-link smoothScroll">Features</a></li>
                <li><a href="#about-us" class="nav-link smoothScroll">About Us</a></li>
                <li><a href="login.php" class="nav-link smoothScroll">Sign In</a></li>
            </ul>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero" id="home">
        <h1>CATERLINK</h1>
        <p>
            The all-in-one catering management platform — from event reservations to
            inventory tracking and booking. Work smarter, faster, and more efficiently.
        </p>
        <a href="login.php" class="btn-primary">Get Started</a>
    </section>

    <!-- Features Section -->
    <section class="features" id="features">
        <h2>Why Choose CaterLink?</h2>
        <div class="feature-grid">
            <div class="feature">
                <i class="fas fa-calendar-check"></i>
                <h3>Event Booking</h3>
                <p>Easily manage event reservations and keep track of schedules with a smart calendar system.</p>
            </div>
            <div class="feature">
                <i class="fas fa-boxes"></i>
                <h3>Inventory Management</h3>
                <p>Track supplies and ingredients effortlessly with real-time inventory updates.</p>
            </div>
            <div class="feature">
                <i class="fas fa-chart-line"></i>
                <h3>Analytics</h3>
                <p>Gain insights into your business with detailed reports and performance tracking.</p>
            </div>
        </div>
    </section>

    <!-- About Section -->
    <section class="about" id="about-us">
        <h2>About Us</h2>
        <p>
            At <strong>CaterLink</strong>, we're passionate about empowering catering businesses with
            cutting-edge technology. Our mission is to provide an intuitive, all-in-one solution
            that simplifies daily operations, saves time and helps you deliver exceptional events
            for your clients.
        </p>
    </section>

    <!-- Footer -->
    <footer>
        <p><i class="fas fa-phone-alt"></i> 123-4567-8910</p>
        <p>
            <i class="fas fa-envelope"></i>
            <a href="mailto:caterlink@gmail.com">caterlink@gmail.com</a>
        </p>
        <div class="footer-icons">
            <a href="#"><i class="fab fa-facebook"></i></a>
            <a href="#"><i class="fab fa-twitter"></i></a>
            <a href="#"><i class="fab fa-instagram"></i></a>
        </div>
        <p style="margin-top: 15px;">&copy; 2025 <strong>CaterLink</strong>. All rights reserved.</p>
    </footer>

    <script>
        // Smooth scrolling for navigation links
        document.querySelectorAll('.nav-link').forEach(link => {
            link.addEventListener('click', function (e) {
                e.preventDefault();
                const targetId = this.getAttribute('href');
                const targetElement = document.querySelector(targetId);

                if (targetElement) {
                    window.scrollTo({
                        top: targetElement.offsetTop - 80, // Adjust for navbar height
                        behavior: 'smooth'
                    });
                }
            });
        });
    </script>
</body>

</html>