<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Gigs - Elevator X</title>
    <link rel="icon" href="img/favicon.ico" type="image/x-icon">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body, html {
            font-family: 'Arial', sans-serif;
            background: linear-gradient(135deg, #0f3460, #16537e, #1a252f);
            color: white;
            min-height: 100vh;
        }

        /* Header Styles */
        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 50px;
            background: rgba(0, 0, 0, 0.3);
            backdrop-filter: blur(10px);
        }

        .logo {
            display: flex;
            align-items: center;
        }

        .logo h1 {
            color: #1e90ff;
            font-size: 24px;
        }

        nav {
            display: flex;
            gap: 30px;
            align-items: center;
        }

        nav a {
            color: white;
            text-decoration: none;
            font-size: 16px;
            padding: 10px 20px;
            border-radius: 25px;
            transition: all 0.3s ease;
        }

        nav a:hover, nav a.active {
            background-color: #1e90ff;
            transform: translateY(-2px);
        }

        .login-btn {
            background: linear-gradient(45deg, #1e90ff, #00bfff);
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 25px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .login-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(30, 144, 255, 0.4);
        }

        /* Main Content */
        .main-container {
            padding: 50px 20px;
            max-width: 1200px;
            margin: 0 auto;
        }

        .page-header {
            text-align: center;
            margin-bottom: 50px;
        }

        .page-title {
            font-size: 48px;
            margin-bottom: 20px;
            color: #1e90ff;
        }

        .page-subtitle {
            font-size: 18px;
            color: #ccc;
            max-width: 600px;
            margin: 0 auto;
            line-height: 1.6;
        }

        /* Gigs Grid */
        .gigs-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 30px;
            margin-bottom: 50px;
        }

        .gig-card {
            background: rgba(0, 0, 0, 0.4);
            backdrop-filter: blur(15px);
            border: 1px solid rgba(30, 144, 255, 0.3);
            border-radius: 20px;
            padding: 30px;
            transition: all 0.3s ease;
        }

        .gig-card:hover {
            transform: translateY(-5px);
            border-color: #1e90ff;
            box-shadow: 0 10px 30px rgba(30, 144, 255, 0.2);
        }

        .gig-title {
            font-size: 22px;
            font-weight: bold;
            margin-bottom: 15px;
            color: #1e90ff;
        }

        .gig-info {
            margin-bottom: 10px;
            color: #ccc;
            font-size: 14px;
        }

        .gig-info strong {
            color: #1e90ff;
        }

        .gig-description {
            color: #ddd;
            line-height: 1.6;
            margin-bottom: 25px;
            font-size: 15px;
        }

        .gig-details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 25px;
        }

        .gig-detail {
            text-align: center;
            padding: 15px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 10px;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .gig-detail-label {
            font-size: 12px;
            color: #aaa;
            margin-bottom: 5px;
        }

        .gig-detail-value {
            font-size: 16px;
            font-weight: 600;
            color: #1e90ff;
        }

        .invest-btn {
            width: 100%;
            background: linear-gradient(45deg, #1e90ff, #00bfff);
            color: white;
            padding: 15px;
            border: none;
            border-radius: 25px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }

        .invest-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(30, 144, 255, 0.4);
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            header {
                padding: 15px 20px;
                flex-direction: column;
                gap: 15px;
            }

            nav {
                gap: 15px;
                flex-wrap: wrap;
            }

            .main-container {
                padding: 30px 15px;
            }

            .gigs-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }

            .page-title {
                font-size: 36px;
            }

            .gig-details {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="logo">
            <h1>Elevator X</h1>
        </div>
        <nav>
            <a href="index.php">Home</a>
            <a href="JoinUs.php">Join Us</a>
            <a href="LearnX/learnx_home.php">Learn-X</a>
            <a href="Gigs.php" class="active">Gigs</a>
            <a href="Mentorship/M_index.php">Mentorship</a>
            <a href="JoinUs.php" class="login-btn">Login / Register</a>
        </nav>
    </header>

    <div class="main-container">
        <div class="page-header">
            <h1 class="page-title">Browse Investment Opportunities</h1>
            <p class="page-subtitle">
                Discover innovative startups and connect with entrepreneurs looking for funding
            </p>
        </div>

        <!-- Gigs Grid -->
        <div class="gigs-grid">
            <!-- Gig 1 -->
            <div class="gig-card">
                <h3 class="gig-title">AI-Powered Healthcare Platform</h3>
                <div class="gig-info"><strong>Entrepreneur:</strong> Dr. Sarah K.</div>
                <div class="gig-info"><strong>Location:</strong> San Francisco, CA</div>
                <div class="gig-info"><strong>Stage:</strong> MVP Ready</div>
                <p class="gig-description">
                    Revolutionary healthcare platform using artificial intelligence to improve patient outcomes and reduce medical costs through predictive analytics.
                </p>
                <div class="gig-details">
                    <div class="gig-detail">
                        <div class="gig-detail-label">Funding Needed</div>
                        <div class="gig-detail-value">$250K - $500K</div>
                    </div>
                    <div class="gig-detail">
                        <div class="gig-detail-label">Equity Offered</div>
                        <div class="gig-detail-value">15% - 20%</div>
                    </div>
                </div>
                <a href="JoinUs.php" class="invest-btn">Start Invest</a>
            </div>

            <!-- Gig 2 -->
            <div class="gig-card">
                <h3 class="gig-title">Sustainable E-commerce Solution</h3>
                <div class="gig-info"><strong>Entrepreneur:</strong> Mike R.</div>
                <div class="gig-info"><strong>Location:</strong> New York, NY</div>
                <div class="gig-info"><strong>Stage:</strong> Prototype</div>
                <p class="gig-description">
                    Eco-friendly e-commerce platform promoting sustainable products with carbon-neutral shipping and packaging solutions.
                </p>
                <div class="gig-details">
                    <div class="gig-detail">
                        <div class="gig-detail-label">Funding Needed</div>
                        <div class="gig-detail-value">$100K - $250K</div>
                    </div>
                    <div class="gig-detail">
                        <div class="gig-detail-label">Equity Offered</div>
                        <div class="gig-detail-value">10% - 15%</div>
                    </div>
                </div>
                <a href="JoinUs.php" class="invest-btn">Start Invest</a>
            </div>

            <!-- Gig 3 -->
            <div class="gig-card">
                <h3 class="gig-title">FinTech Payment Gateway</h3>
                <div class="gig-info"><strong>Entrepreneur:</strong> Alex T.</div>
                <div class="gig-info"><strong>Location:</strong> London, UK</div>
                <div class="gig-info"><strong>Stage:</strong> Beta Testing</div>
                <p class="gig-description">
                    Next-generation payment processing system with enhanced security, lower fees, and seamless integration for businesses.
                </p>
                <div class="gig-details">
                    <div class="gig-detail">
                        <div class="gig-detail-label">Funding Needed</div>
                        <div class="gig-detail-value">$500K - $1M</div>
                    </div>
                    <div class="gig-detail">
                        <div class="gig-detail-label">Equity Offered</div>
                        <div class="gig-detail-value">12% - 18%</div>
                    </div>
                </div>
                <a href="JoinUs.php" class="invest-btn">Start Invest</a>
            </div>

            <!-- Gig 4 -->
            <div class="gig-card">
                <h3 class="gig-title">VR Education Platform</h3>
                <div class="gig-info"><strong>Entrepreneur:</strong> Lisa P.</div>
                <div class="gig-info"><strong>Location:</strong> Toronto, Canada</div>
                <div class="gig-info"><strong>Stage:</strong> Concept</div>
                <p class="gig-description">
                    Immersive virtual reality platform for educational institutions, making learning interactive and engaging for students.
                </p>
                <div class="gig-details">
                    <div class="gig-detail">
                        <div class="gig-detail-label">Funding Needed</div>
                        <div class="gig-detail-value">$300K - $750K</div>
                    </div>
                    <div class="gig-detail">
                        <div class="gig-detail-label">Equity Offered</div>
                        <div class="gig-detail-value">20% - 25%</div>
                    </div>
                </div>
                <a href="JoinUs.php" class="invest-btn">Start Invest</a>
            </div>

            <!-- Gig 5 -->
            <div class="gig-card">
                <h3 class="gig-title">Smart Home Energy System</h3>
                <div class="gig-info"><strong>Entrepreneur:</strong> David L.</div>
                <div class="gig-info"><strong>Location:</strong> Austin, TX</div>
                <div class="gig-info"><strong>Stage:</strong> MVP Ready</div>
                <p class="gig-description">
                    IoT-based smart home energy management system that optimizes electricity usage and integrates renewable energy sources.
                </p>
                <div class="gig-details">
                    <div class="gig-detail">
                        <div class="gig-detail-label">Funding Needed</div>
                        <div class="gig-detail-value">$400K - $800K</div>
                    </div>
                    <div class="gig-detail">
                        <div class="gig-detail-label">Equity Offered</div>
                        <div class="gig-detail-value">15% - 20%</div>
                    </div>
                </div>
                <a href="JoinUs.php" class="invest-btn">Start Invest</a>
            </div>

            <!-- Gig 6 -->
            <div class="gig-card">
                <h3 class="gig-title">Food Delivery Drone Service</h3>
                <div class="gig-info"><strong>Entrepreneur:</strong> Emma W.</div>
                <div class="gig-info"><strong>Location:</strong> Seattle, WA</div>
                <div class="gig-info"><strong>Stage:</strong> Pilot Program</div>
                <p class="gig-description">
                    Autonomous drone delivery service for restaurants and grocery stores, reducing delivery time and costs.
                </p>
                <div class="gig-details">
                    <div class="gig-detail">
                        <div class="gig-detail-label">Funding Needed</div>
                        <div class="gig-detail-value">$1M - $2M</div>
                    </div>
                    <div class="gig-detail">
                        <div class="gig-detail-label">Equity Offered</div>
                        <div class="gig-detail-value">25% - 30%</div>
                    </div>
                </div>
                <a href="JoinUs.php" class="invest-btn">Start Invest</a>
            </div>
        </div>
    </div>
</body>
</html>