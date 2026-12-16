<?php
session_start();
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>About Us - Student Query Management System</title>

    <!-- Bootstrap -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <!-- Bootstrap Icons -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"
        rel="stylesheet"
    >

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f4f7fb;
            color: #333;
        }


        /* ==============================
           NAVBAR
        ============================== */

        .navbar-custom {
            background: #071b3a;
            height: 70px;
            padding: 0 6%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            box-shadow: 0 3px 15px rgba(0,0,0,0.15);
        }

        .brand {
            color: white;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 20px;
            font-weight: 600;
        }

        .brand i {
            font-size: 28px;
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .nav-links a {
            color: #dbe5f5;
            text-decoration: none;
            padding: 9px 15px;
            border-radius: 7px;
            font-size: 14px;
            transition: 0.3s;
        }

        .nav-links a:hover {
            background: #123a70;
            color: white;
        }

        .nav-links .login-btn {
            background: #1261c9;
            color: white;
            margin-left: 5px;
        }

        .nav-links .login-btn:hover {
            background: #0d4fa8;
        }


        /* ==============================
           HERO SECTION
        ============================== */

        .hero {
            min-height: 480px;
            margin-top: 70px;
            background:
                linear-gradient(
                    135deg,
                    #071b3a,
                    #0d3d78,
                    #1261c9
                );

            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 70px 20px;

            position: relative;
            overflow: hidden;
        }

        .hero::before {
            content: "";
            position: absolute;
            width: 350px;
            height: 350px;
            border-radius: 50%;
            background: rgba(255,255,255,0.06);
            top: -130px;
            left: -100px;
        }

        .hero::after {
            content: "";
            position: absolute;
            width: 450px;
            height: 450px;
            border-radius: 50%;
            background: rgba(255,255,255,0.05);
            bottom: -250px;
            right: -120px;
        }

        .hero-content {
            max-width: 850px;
            position: relative;
            z-index: 2;
        }

        .hero-icon {
            width: 90px;
            height: 90px;
            background: rgba(255,255,255,0.13);
            border: 1px solid rgba(255,255,255,0.25);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 25px;
            backdrop-filter: blur(5px);
        }

        .hero-icon i {
            font-size: 42px;
            color: white;
        }

        .hero h1 {
            color: white;
            font-size: 44px;
            font-weight: 700;
            margin-bottom: 18px;
        }

        .hero h1 span {
            color: #8ec5ff;
        }

        .hero p {
            color: #e3edfb;
            font-size: 17px;
            line-height: 1.8;
            max-width: 720px;
            margin: auto;
        }


        /* ==============================
           MAIN SECTION
        ============================== */

        .content-section {
            padding: 70px 7%;
        }

        .section-title {
            text-align: center;
            margin-bottom: 50px;
        }

        .section-title h2 {
            color: #071b3a;
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 12px;
        }

        .section-title p {
            color: #6c757d;
            font-size: 15px;
            max-width: 650px;
            margin: auto;
            line-height: 1.7;
        }


        /* ==============================
           ABOUT CARD
        ============================== */

        .about-card {
            background: white;
            border-radius: 18px;
            padding: 40px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.08);
            max-width: 1050px;
            margin: auto;
        }

        .about-card p {
            color: #555;
            font-size: 15px;
            line-height: 1.9;
            margin-bottom: 18px;
        }

        .about-card p:last-child {
            margin-bottom: 0;
        }


        /* ==============================
           FEATURE CARDS
        ============================== */

        .features {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 25px;
            max-width: 1100px;
            margin: 0 auto;
        }

        .feature-card {
            background: white;
            border-radius: 16px;
            padding: 30px 25px;
            text-align: center;
            box-shadow: 0 5px 20px rgba(0,0,0,0.07);
            border: 1px solid #edf1f6;
            transition: 0.3s;
        }

        .feature-card:hover {
            transform: translateY(-7px);
            box-shadow: 0 12px 28px rgba(0,0,0,0.12);
        }

        .feature-icon {
            width: 65px;
            height: 65px;
            border-radius: 15px;
            background: #eef6ff;
            color: #1261c9;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
        }

        .feature-icon i {
            font-size: 29px;
        }

        .feature-card h3 {
            color: #071b3a;
            font-size: 19px;
            margin-bottom: 12px;
        }

        .feature-card p {
            color: #6c757d;
            font-size: 14px;
            line-height: 1.7;
            margin: 0;
        }


        /* ==============================
           HOW IT WORKS
        ============================== */

        .steps-section {
            background: #eef4fb;
        }

        .steps {
            max-width: 1050px;
            margin: auto;
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
        }

        .step {
            background: white;
            border-radius: 15px;
            padding: 28px 20px;
            text-align: center;
            box-shadow: 0 4px 16px rgba(0,0,0,0.06);
        }

        .step-number {
            width: 48px;
            height: 48px;
            background: #1261c9;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 18px;
            font-weight: bold;
            font-size: 17px;
        }

        .step h3 {
            color: #071b3a;
            font-size: 17px;
            margin-bottom: 8px;
        }

        .step p {
            color: #6c757d;
            font-size: 13px;
            line-height: 1.6;
            margin: 0;
        }


        /* ==============================
           CTA
        ============================== */

        .cta {
            background: #071b3a;
            text-align: center;
            padding: 70px 20px;
        }

        .cta h2 {
            color: white;
            font-size: 30px;
            margin-bottom: 12px;
        }

        .cta p {
            color: #cbd7e8;
            font-size: 15px;
            margin-bottom: 25px;
        }

        .cta-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #1261c9;
            color: white;
            text-decoration: none;
            padding: 12px 24px;
            border-radius: 8px;
            font-size: 14px;
            transition: 0.3s;
        }

        .cta-btn:hover {
            background: #0d4fa8;
            color: white;
        }


        /* ==============================
           FOOTER
        ============================== */

        footer {
            background: #04142d;
            color: #9eacc0;
            text-align: center;
            padding: 20px;
            font-size: 13px;
        }

        footer p {
            margin: 0;
        }


        /* ==============================
           MOBILE MENU
        ============================== */

        .mobile-menu-btn {
            display: none;
            border: none;
            background: none;
            color: white;
            font-size: 27px;
        }


        /* ==============================
           RESPONSIVE
        ============================== */

        @media (max-width: 992px) {

            .navbar-custom {
                padding: 0 25px;
            }

            .features {
                grid-template-columns: 1fr 1fr;
            }

            .steps {
                grid-template-columns: 1fr 1fr;
            }

        }


        @media (max-width: 768px) {

            .navbar-custom {
                height: 65px;
            }

            .brand {
                font-size: 16px;
            }

            .brand i {
                font-size: 23px;
            }

            .nav-links {
                display: none;
                position: absolute;
                top: 65px;
                left: 0;
                right: 0;
                background: #071b3a;
                padding: 15px 20px;
                flex-direction: column;
                align-items: stretch;
            }

            .nav-links.show {
                display: flex;
            }

            .nav-links a {
                text-align: center;
                padding: 12px;
            }

            .mobile-menu-btn {
                display: block;
            }

            .hero {
                margin-top: 65px;
                min-height: 430px;
                padding: 55px 20px;
            }

            .hero h1 {
                font-size: 34px;
            }

            .hero p {
                font-size: 15px;
            }

            .content-section {
                padding: 55px 20px;
            }

            .section-title h2 {
                font-size: 27px;
            }

            .about-card {
                padding: 28px 22px;
            }

            .features {
                grid-template-columns: 1fr;
            }

            .steps {
                grid-template-columns: 1fr;
            }

        }


        @media (max-width: 480px) {

            .navbar-custom {
                padding: 0 15px;
            }

            .brand {
                font-size: 14px;
            }

            .brand i {
                font-size: 20px;
            }

            .hero h1 {
                font-size: 29px;
            }

            .hero-icon {
                width: 75px;
                height: 75px;
            }

            .hero-icon i {
                font-size: 34px;
            }

            .content-section {
                padding: 45px 14px;
            }

            .about-card {
                padding: 22px 18px;
            }

        }

    </style>

</head>

<body>


<!-- ==============================
     NAVBAR
============================== -->

<nav class="navbar-custom">

    <a href="index.php" class="brand">

        <i class="bi bi-mortarboard-fill"></i>

        <span>Student Query Management System</span>

    </a>


    <button
        type="button"
        class="mobile-menu-btn"
        onclick="toggleMenu()">

        <i class="bi bi-list"></i>

    </button>


    <div class="nav-links" id="navLinks">

        <a href="index.php">
            <i class="bi bi-house"></i>
            Home
        </a>

        <a href="about_us.php">
            <i class="bi bi-info-circle"></i>
            About Us
        </a>

        <a href="login.php" class="login-btn">
            <i class="bi bi-box-arrow-in-right"></i>
            Login
        </a>

    </div>

</nav>


<!-- ==============================
     HERO
============================== -->

<section class="hero">

    <div class="hero-content">

        <div class="hero-icon">

            <i class="bi bi-chat-square-text-fill"></i>

        </div>

        <h1>
            About <span>Our System</span>
        </h1>

        <p>
            A simple, secure and efficient platform designed to help
            students raise their queries and communicate with the
            appropriate department easily.
        </p>

    </div>

</section>


<!-- ==============================
     ABOUT SYSTEM
============================== -->

<section class="content-section">

    <div class="section-title">

        <h2>What Is Our System?</h2>

        <p>
            Making student support faster, easier and more organized.
        </p>

    </div>


    <div class="about-card">

        <p>
            The <strong>Student Query Management System</strong> is a
            web-based platform developed to simplify the process of
            submitting and managing student queries within an
            educational institution.
        </p>

        <p>
            Instead of visiting different departments personally,
            students can submit their problems online by selecting
            the appropriate category and department. The submitted
            query is then made available to the responsible staff
            member.
        </p>

        <p>
            Staff members can review the queries assigned to their
            department, provide replies and update the query status.
            Students can track their queries and view staff responses
            from their account.
        </p>

        <p>
            The system also provides features such as query history,
            PDF generation, query archiving and restoration, making
            the complete query management process more organized
            and transparent.
        </p>

    </div>

</section>


<!-- ==============================
     FEATURES
============================== -->

<section class="content-section">

    <div class="section-title">

        <h2>Why Use Our System?</h2>

        <p>
            Everything students and staff need for smooth query management.
        </p>

    </div>


    <div class="features">


        <div class="feature-card">

            <div class="feature-icon">

                <i class="bi bi-lightning-charge-fill"></i>

            </div>

            <h3>Easy to Use</h3>

            <p>
                Students can submit queries through a simple and
                user-friendly interface without complicated steps.
            </p>

        </div>


        <div class="feature-card">

            <div class="feature-icon">

                <i class="bi bi-shield-check"></i>

            </div>

            <h3>Secure</h3>

            <p>
                Separate student and staff login systems help keep
                account information and queries organized securely.
            </p>

        </div>


        <div class="feature-card">

            <div class="feature-icon">

                <i class="bi bi-clock-history"></i>

            </div>

            <h3>Track Queries</h3>

            <p>
                Students can easily monitor their submitted queries,
                responses and current status.
            </p>

        </div>


        <div class="feature-card">

            <div class="feature-icon">

                <i class="bi bi-building"></i>

            </div>

            <h3>Department Based</h3>

            <p>
                Queries are directed to the appropriate responsible
                department for better handling.
            </p>

        </div>


        <div class="feature-card">

            <div class="feature-icon">

                <i class="bi bi-file-earmark-pdf"></i>

            </div>

            <h3>PDF Reports</h3>

            <p>
                Students and staff can generate PDF copies of
                individual or multiple queries when required.
            </p>

        </div>


        <div class="feature-card">

            <div class="feature-icon">

                <i class="bi bi-archive"></i>

            </div>

            <h3>Archive & Restore</h3>

            <p>
                Resolved and closed queries can be archived and
                restored whenever needed.
            </p>

        </div>


    </div>

</section>


<!-- ==============================
     HOW IT WORKS
============================== -->

<section class="content-section steps-section">

    <div class="section-title">

        <h2>How It Works</h2>

        <p>
            Managing a student query is simple with four easy steps.
        </p>

    </div>


    <div class="steps">


        <div class="step">

            <div class="step-number">
                1
            </div>

            <h3>Login</h3>

            <p>
                Students log in to their account using their
                registered credentials.
            </p>

        </div>


        <div class="step">

            <div class="step-number">
                2
            </div>

            <h3>Raise Query</h3>

            <p>
                Select a problem category and department,
                then submit the query.
            </p>

        </div>


        <div class="step">

            <div class="step-number">
                3
            </div>

            <h3>Staff Response</h3>

            <p>
                The responsible staff member reviews the query
                and provides a response.
            </p>

        </div>


        <div class="step">

            <div class="step-number">
                4
            </div>

            <h3>Track & Resolve</h3>

            <p>
                Students can view the response and track the
                query until it is resolved.
            </p>

        </div>


    </div>

</section>


<!-- ==============================
     CALL TO ACTION
============================== -->

<section class="cta">

    <h2>Have a Query?</h2>

    <p>
        Login to your account and raise your query today.
    </p>

    <a href="login.php" class="cta-btn">

        <i class="bi bi-box-arrow-in-right"></i>

        Login Now

    </a>

</section>


<!-- ==============================
     FOOTER
============================== -->

<footer>

    <p>
        © <?php echo date("Y"); ?>
        Student Query Management System.
        All Rights Reserved.
    </p>

</footer>


<!-- ==============================
     JAVASCRIPT
============================== -->

<script>

function toggleMenu() {

    document
        .getElementById("navLinks")
        .classList
        .toggle("show");

}

</script>

</body>

</html>
