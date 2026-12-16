<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>P.K.R. Arts College for Women - Student Query Management System</title>


    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, Helvetica, sans-serif;
        }


        html,
        body {
            width: 100%;
            min-height: 100%;
            scroll-behavior: smooth;
        }


        body {
            background: #f5f8fc;
            color: #1f2937;
            overflow-x: hidden;
        }


        /* ================= NAVBAR ================= */

        .navbar {

            width: 100%;
            min-height: 86px;

            background:
                linear-gradient(
                    90deg,
                    #071b3a,
                    #0c2e5f,
                    #123f7d
                );

            display: flex;
            align-items: center;
            justify-content: space-between;

            padding: 0 5%;

            color: white;

            position: relative;
            z-index: 100;
        }


        /* ================= COLLEGE LOGO + NAME ================= */

        .logo {

            display: flex;
            align-items: center;

            gap: 14px;

            color: white;

            font-size: 17px;

            font-weight: bold;

            white-space: nowrap;
        }


        .college-logo {

            width: 75px;
            height: 75px;

            object-fit: contain;

            background: white;

            border-radius: 50%;

            padding: 6px;

            flex-shrink: 0;

            box-shadow:
                0 4px 14px
                rgba(0, 0, 0, 0.22);
        }


        .logo-text {

            display: flex;

            flex-direction: column;

            gap: 4px;

            line-height: 1.2;
        }


        .college-name {

            font-size: 20px;

            font-weight: 800;

            color: #ffffff;

            letter-spacing: 0.2px;
        }


        .system-name {

            font-size: 14px;

            font-weight: 500;

            color: #cfe1ff;

            letter-spacing: 0.2px;
        }


        .nav-right {

            display: flex;
            align-items: center;

            gap: 30px;
        }


        .nav-links {

            display: flex;
            align-items: center;

            gap: 25px;
        }


        .nav-links a {

            color: #eef5ff;

            text-decoration: none;

            font-size: 13px;

            font-weight: 500;

            transition: 0.3s;

            position: relative;
        }


        .nav-links a::after {

            content: "";

            position: absolute;

            width: 0;

            height: 2px;

            background: #60a5fa;

            left: 0;

            bottom: -6px;

            transition: 0.3s;
        }


        .nav-links a:hover {

            color: #60a5fa;
        }


        .nav-links a:hover::after {

            width: 100%;
        }


        .nav-buttons {

            display: flex;

            gap: 9px;
        }


        .login-btn,
        .register-btn {

            border: none;

            padding: 10px 18px;

            border-radius: 7px;

            color: white;

            font-size: 13px;

            font-weight: 600;

            cursor: pointer;

            text-decoration: none;

            display: inline-block;

            transition: 0.3s;
        }


        .login-btn {

            background: #1769d1;

            box-shadow:
                0 4px 12px
                rgba(23, 105, 209, 0.25);
        }


        .register-btn {

            background: #20a46a;

            box-shadow:
                0 4px 12px
                rgba(32, 164, 106, 0.25);
        }


        .login-btn:hover {

            background: #0f56b5;

            transform: translateY(-2px);
        }


        .register-btn:hover {

            background: #168653;

            transform: translateY(-2px);
        }


        /* ================= HERO ================= */

        .hero {

            width: 100%;

            min-height: calc(100vh - 78px - 45px);

            display: flex;

            align-items: center;

            justify-content: space-between;

            padding: 65px 8%;

            background:
                radial-gradient(
                    circle at 10% 20%,
                    rgba(96, 165, 250, 0.13),
                    transparent 30%
                ),
                radial-gradient(
                    circle at 90% 70%,
                    rgba(37, 99, 235, 0.10),
                    transparent 30%
                ),
                #f8fafc;

            position: relative;

            overflow: hidden;
        }


        .hero::before {

            content: "";

            position: absolute;

            width: 300px;
            height: 300px;

            border-radius: 50%;

            background: rgba(37, 99, 235, 0.05);

            top: -120px;
            right: -100px;
        }


        .hero-content {

            width: 50%;

            max-width: 650px;

            position: relative;

            z-index: 2;
        }


        .welcome {

            display: inline-block;

            font-size: 15px;

            color: #1769d1;

            margin-bottom: 12px;

            font-weight: 700;

            background: #eaf3ff;

            padding: 7px 14px;

            border-radius: 20px;
        }


        .college-heading {

            font-size: 18px;

            color: #142f5c;

            font-weight: 800;

            margin-bottom: 12px;

            line-height: 1.4;
        }


        .hero-title {

            font-size: clamp(34px, 4vw, 55px);

            line-height: 1.12;

            color: #0c3268;

            font-weight: 800;

            max-width: 650px;

            letter-spacing: -1px;
        }


        .hero-title span {

            color: #1769d1;
        }


        .hero-description {

            margin-top: 20px;

            font-size: 16px;

            line-height: 1.7;

            color: #4b5563;

            max-width: 570px;
        }


        .hero-buttons {

            margin-top: 28px;

            display: flex;

            gap: 13px;
        }


        .student-login {

            background:
                linear-gradient(
                    135deg,
                    #1769d1,
                    #0d4fa8
                );

            color: white;

            padding: 13px 25px;

            border-radius: 7px;

            text-decoration: none;

            font-size: 14px;

            font-weight: bold;

            box-shadow:
                0 7px 18px
                rgba(23, 105, 209, 0.25);

            transition: 0.3s;
        }


        .hero-register {

            background:
                linear-gradient(
                    135deg,
                    #20a46a,
                    #168653
                );

            color: white;

            padding: 13px 26px;

            border-radius: 7px;

            text-decoration: none;

            font-size: 14px;

            font-weight: bold;

            cursor: pointer;

            border: none;

            box-shadow:
                0 7px 18px
                rgba(32, 164, 106, 0.25);

            transition: 0.3s;
        }


        .student-login:hover,
        .hero-register:hover {

            transform: translateY(-3px);
        }


        /* ================= HERO IMAGE ================= */

        .hero-image {

            width: 45%;

            min-height: 400px;

            display: flex;

            justify-content: center;

            align-items: center;

            position: relative;
        }


        .illustration-bg {

            width: min(460px, 90%);

            height: 270px;

            background:
                linear-gradient(
                    135deg,
                    #eaf2ff,
                    #dbeafe
                );

            border-radius: 50%;

            position: absolute;

            box-shadow:
                0 20px 50px
                rgba(37, 99, 235, 0.08);
        }


        .computer {

            width: 245px;

            height: 160px;

            background: #ffffff;

            border: 10px solid #193c82;

            border-radius: 10px;

            position: relative;

            z-index: 2;

            box-shadow:
                0 12px 25px
                rgba(0, 0, 0, 0.14);

            animation: floatComputer 4s ease-in-out infinite;
        }


        @keyframes floatComputer {

            0%,
            100% {
                transform: translateY(0);
            }

            50% {
                transform: translateY(-9px);
            }
        }


        .computer-screen {

            height: 100%;

            padding: 17px;

            background: #f4f7fc;
        }


        .question-box {

            width: 48px;

            height: 48px;

            background:
                linear-gradient(
                    135deg,
                    #7544d8,
                    #5831b1
                );

            color: white;

            font-size: 32px;

            font-weight: bold;

            display: flex;

            align-items: center;

            justify-content: center;

            border-radius: 7px;

            float: left;

            margin-right: 12px;

            box-shadow:
                0 5px 10px
                rgba(117, 68, 216, 0.25);
        }


        .screen-lines {

            padding-top: 7px;
        }


        .screen-line {

            height: 8px;

            background: #dce4f2;

            margin-bottom: 9px;

            border-radius: 5px;
        }


        .screen-button {

            width: 60px;

            height: 17px;

            background: #1976d2;

            border-radius: 3px;

            margin-top: 7px;
        }


        .monitor-stand {

            position: absolute;

            width: 40px;

            height: 25px;

            background: #193c82;

            bottom: -31px;

            left: calc(50% - 20px);
        }


        .monitor-base {

            position: absolute;

            width: 105px;

            height: 9px;

            background: #193c82;

            bottom: -40px;

            left: calc(50% - 52px);

            border-radius: 5px;
        }


        .book {

            position: absolute;

            bottom: 50px;

            left: 12%;

            z-index: 3;

            animation: floatSmall 4s ease-in-out infinite;
        }


        .book-one {

            width: 85px;

            height: 13px;

            background: #e86d52;

            border-radius: 3px;

            transform: rotate(4deg);
        }


        .book-two {

            width: 95px;

            height: 13px;

            background: #f0a33a;

            border-radius: 3px;

            margin-top: 4px;
        }


        .plant {

            position: absolute;

            right: 12%;

            bottom: 48px;

            z-index: 3;

            animation: floatSmall 4.5s ease-in-out infinite;
        }


        @keyframes floatSmall {

            0%,
            100% {
                transform: translateY(0);
            }

            50% {
                transform: translateY(-6px);
            }
        }


        .pot {

            width: 45px;

            height: 45px;

            background: #d98252;

            border-radius: 4px 4px 12px 12px;
        }


        .leaf {

            width: 21px;

            height: 43px;

            background: #39a66b;

            border-radius: 100% 0 100% 0;

            position: absolute;

            bottom: 35px;

            left: 8px;

            transform: rotate(-25deg);
        }


        .leaf-two {

            width: 21px;

            height: 43px;

            background: #45b878;

            border-radius: 0 100% 0 100%;

            position: absolute;

            bottom: 35px;

            right: 5px;

            transform: rotate(25deg);
        }


        /* ================= FEATURES ================= */

        .features-section {

            width: 100%;

            background: #f8fafc;

            padding: 30px 7% 45px;
        }


        .features-title {

            text-align: center;

            font-size: 23px;

            color: #14233a;

            margin-bottom: 25px;

            font-weight: 800;
        }


        .features-title::after {

            content: "";

            display: block;

            width: 45px;

            height: 3px;

            background: #1769d1;

            margin: 9px auto 0;

            border-radius: 10px;
        }


        .features {

            width: 100%;

            max-width: 1200px;

            display: grid;

            grid-template-columns: repeat(4, 1fr);

            gap: 20px;

            margin: auto;
        }


        .feature-card {

            background: white;

            border: 1px solid #e5eaf1;

            border-radius: 13px;

            min-height: 155px;

            padding: 23px 17px;

            text-align: center;

            box-shadow:
                0 5px 18px
                rgba(15, 23, 42, 0.05);

            transition:
                transform 0.3s,
                box-shadow 0.3s,
                border-color 0.3s;
        }


        .feature-card:hover {

            transform: translateY(-7px);

            border-color: #c9dcf8;

            box-shadow:
                0 12px 28px
                rgba(15, 23, 42, 0.10);
        }


        .feature-icon {

            width: 52px;

            height: 52px;

            margin: 0 auto 11px;

            display: flex;

            align-items: center;

            justify-content: center;

            background: #eef5ff;

            border-radius: 13px;

            font-size: 26px;
        }


        .feature-card h3 {

            font-size: 15px;

            margin-bottom: 8px;

            color: #14233a;
        }


        .feature-card p {

            font-size: 12px;

            color: #667085;

            line-height: 1.6;
        }


        /* ================= FOOTER ================= */

        .footer {

            width: 100%;

            min-height: 50px;

            background:
                linear-gradient(
                    90deg,
                    #071b3a,
                    #14233a
                );

            color: #dce4ee;

            display: flex;

            justify-content: center;

            align-items: center;

            text-align: center;

            padding: 12px;

            font-size: 11px;

            line-height: 1.6;
        }


        /* ================= REGISTER MODAL ================= */

        .modal {

            display: none;

            position: fixed;

            z-index: 1000;

            left: 0;

            top: 0;

            width: 100%;

            height: 100%;

            background:
                rgba(4, 15, 35, 0.65);

            backdrop-filter: blur(4px);

            justify-content: center;

            align-items: center;

            padding: 20px;
        }


        .modal-box {

            background: white;

            width: 100%;

            max-width: 400px;

            padding: 32px;

            border-radius: 16px;

            text-align: center;

            box-shadow:
                0 20px 60px
                rgba(0, 0, 0, 0.25);

            animation: modalOpen 0.25s ease;
        }


        @keyframes modalOpen {

            from {

                opacity: 0;

                transform: scale(0.92);
            }

            to {

                opacity: 1;

                transform: scale(1);
            }
        }


        .modal-icon {

            width: 60px;

            height: 60px;

            margin: 0 auto 12px;

            background: #eef5ff;

            border-radius: 50%;

            display: flex;

            align-items: center;

            justify-content: center;

            font-size: 28px;
        }


        .modal-box h2 {

            font-size: 23px;

            margin-bottom: 8px;

            color: #14233a;
        }


        .modal-box p {

            font-size: 13px;

            color: #666;

            margin-bottom: 22px;
        }


        .modal-option {

            display: flex;

            align-items: center;

            justify-content: center;

            gap: 8px;

            width: 100%;

            padding: 13px;

            margin-bottom: 11px;

            border-radius: 7px;

            text-decoration: none;

            color: white;

            font-size: 14px;

            font-weight: bold;

            transition: 0.3s;
        }


        .student-option {

            background:
                linear-gradient(
                    135deg,
                    #1769d1,
                    #0f56b5
                );
        }


        .staff-option {

            background:
                linear-gradient(
                    135deg,
                    #20a46a,
                    #168653
                );
        }


        .modal-option:hover {

            transform: translateY(-2px);

            color: white;
        }


        .close-btn {

            border: none;

            background: #eef0f3;

            color: #444;

            padding: 10px 24px;

            border-radius: 7px;

            cursor: pointer;

            font-size: 13px;

            transition: 0.3s;
        }


        .close-btn:hover {

            background: #dfe3e8;
        }


        /* ================= TABLET ================= */

        @media (max-width: 1000px) {

            .navbar {

                padding: 0 4%;
            }


            .college-logo {

                width: 58px;

                height: 58px;
            }


            .college-name {

                font-size: 15px;
            }


            .system-name {

                font-size: 11px;
            }


            .nav-right {

                gap: 18px;
            }


            .nav-links {

                gap: 15px;
            }


            .hero {

                padding: 50px 5%;
            }


            .hero-title {

                font-size: 40px;
            }


            .hero-image {

                min-height: 330px;
            }


            .computer {

                width: 215px;

                height: 140px;
            }


            .illustration-bg {

                height: 220px;
            }


            .features {

                grid-template-columns: repeat(2, 1fr);
            }

        }


        /* ================= MOBILE ================= */

        @media (max-width: 750px) {

            .navbar {

                min-height: auto;

                padding: 14px 20px;

                flex-direction: column;

                gap: 15px;
            }


            .logo {

                font-size: 13px;

                width: 100%;

                justify-content: center;

                white-space: normal;

                text-align: left;
            }


            .college-logo {

                width: 55px;

                height: 55px;

                flex-shrink: 0;
            }


            .logo-text {

                text-align: left;
            }


            .college-name {

                font-size: 14px;
            }


            .system-name {

                font-size: 10px;
            }


            .nav-right {

                width: 100%;

                flex-direction: column;

                gap: 15px;
            }


            .nav-links {

                justify-content: center;

                gap: 18px;

                width: 100%;
            }


            .nav-links a {

                font-size: 12px;
            }


            .nav-buttons {

                justify-content: center;
            }


            .hero {

                min-height: auto;

                flex-direction: column;

                text-align: center;

                padding: 45px 20px 25px;
            }


            .hero-content {

                width: 100%;

                max-width: 700px;
            }


            .welcome {

                font-size: 13px;
            }


            .college-heading {

                font-size: 15px;

                line-height: 1.5;
            }


            .hero-title {

                font-size: 32px;
            }


            .hero-description {

                font-size: 14px;

                margin-left: auto;

                margin-right: auto;
            }


            .hero-buttons {

                justify-content: center;

                flex-wrap: wrap;
            }


            .hero-image {

                width: 100%;

                min-height: 320px;

                margin-top: 20px;
            }


            .illustration-bg {

                width: 330px;

                max-width: 85%;

                height: 190px;
            }


            .computer {

                width: 200px;

                height: 130px;

                border-width: 8px;
            }


            .question-box {

                width: 40px;

                height: 40px;

                font-size: 27px;
            }


            .book {

                left: 10%;

                bottom: 35px;

                transform: scale(0.8);
            }


            .plant {

                right: 10%;

                bottom: 35px;

                transform: scale(0.8);
            }


            .features-section {

                padding: 30px 20px 35px;
            }


            .features {

                grid-template-columns: repeat(2, 1fr);

                gap: 12px;
            }


            .feature-card {

                min-height: 135px;
            }

        }


        /* ================= SMALL MOBILE ================= */

        @media (max-width: 500px) {

            .logo {

                white-space: normal;

                text-align: left;

                justify-content: flex-start;
            }


            .college-logo {

                width: 50px;

                height: 50px;
            }


            .college-name {

                font-size: 12px;
            }


            .system-name {

                font-size: 9px;
            }


            .nav-links {

                gap: 12px;
            }


            .nav-links a {

                font-size: 11px;
            }


            .login-btn,
            .register-btn {

                padding: 8px 14px;

                font-size: 11px;
            }


            .hero {

                padding: 35px 15px 15px;
            }


            .hero-title {

                font-size: 27px;
            }


            .hero-description {

                font-size: 13px;
            }


            .hero-buttons {

                flex-direction: column;

                align-items: center;
            }


            .student-login,
            .hero-register {

                width: 180px;

                text-align: center;
            }


            .hero-image {

                min-height: 280px;

                transform: scale(0.85);

                margin-top: 0;
            }


            .features {

                grid-template-columns: 1fr;
            }


            .feature-card {

                min-height: 120px;
            }


            .modal-box {

                padding: 27px 20px;
            }


            .footer {

                font-size: 9px;
            }

        }

    </style>

</head>


<body>


<!-- ================= NAVBAR ================= -->

<header class="navbar">


    <div class="logo">


        <!-- COLLEGE LOGO -->

        <img
            src="/StudentQueryManagementSystem/images/college_logo.png"
            alt="P.K.R. Arts College for Women Logo"
            class="college-logo"
        >


        <!-- COLLEGE NAME -->

        <div class="logo-text">

            <div class="college-name">

                P.K.R. Arts College for Women (Autonomous)

            </div>


            <div class="system-name">

                Student Query Management System

            </div>

        </div>


    </div>


    <div class="nav-right">


        <nav class="nav-links">

            <a href="/StudentQueryManagementSystem/index.php">
                Home
            </a>


            <a href="/StudentQueryManagementSystem/about_us.php">
                About Us
            </a>

        </nav>


        <div class="nav-buttons">


            <!-- LOGIN -->

            <a
                href="/StudentQueryManagementSystem/login.php"
                class="login-btn">

                Login

            </a>


            <!-- REGISTER -->

            <button
                class="register-btn"
                onclick="openRegisterModal()">

                Register

            </button>


        </div>

    </div>

</header>



<!-- ================= HERO SECTION ================= -->

<section class="hero" id="home">


    <div class="hero-content">


        <div class="welcome">

            Welcome to Student Support

        </div>


        <div class="college-heading">

            P.K.R. Arts College for Women (Autonomous)

        </div>


        <h1 class="hero-title">

            Student Query<br>

            <span>
                Management System
            </span>

        </h1>


        <p class="hero-description">

            An online platform to raise your academic and
            administrative queries, track their status,
            and receive quick responses from the
            responsible department.

        </p>


        <div class="hero-buttons">


            <!-- LOGIN -->

            <a
                href="/StudentQueryManagementSystem/login.php"
                class="student-login">

                Login

            </a>


            <!-- REGISTER -->

            <button
                class="hero-register"
                onclick="openRegisterModal()">

                Register

            </button>

        </div>

    </div>



    <!-- ================= HERO ILLUSTRATION ================= -->

    <div class="hero-image">


        <div class="illustration-bg"></div>


        <div class="computer">


            <div class="computer-screen">


                <div class="question-box">
                    ?
                </div>


                <div class="screen-lines">

                    <div class="screen-line"></div>

                    <div class="screen-line"></div>

                    <div class="screen-line"></div>

                    <div class="screen-button"></div>

                </div>

            </div>


            <div class="monitor-stand"></div>

            <div class="monitor-base"></div>

        </div>


        <div class="book">

            <div class="book-one"></div>

            <div class="book-two"></div>

        </div>


        <div class="plant">

            <div class="leaf"></div>

            <div class="leaf-two"></div>

            <div class="pot"></div>

        </div>

    </div>

</section>



<!-- ================= FEATURES ================= -->

<section class="features-section">


    <h2 class="features-title">
        Our Features
    </h2>


    <div class="features">


        <div class="feature-card">


            <div class="feature-icon">
                🖥️
            </div>


            <h3>
                Raise Queries
            </h3>


            <p>
                Submit your academic and
                administrative queries easily.
            </p>

        </div>



        <div class="feature-card">


            <div class="feature-icon">
                📊
            </div>


            <h3>
                Track Status
            </h3>


            <p>
                Track the current status
                of your submitted queries.
            </p>

        </div>



        <div class="feature-card">


            <div class="feature-icon">
                💡
            </div>


            <h3>
                Quick Response
            </h3>


            <p>
                Get responses from the
                responsible department.
            </p>

        </div>



        <div class="feature-card">


            <div class="feature-icon">
                🛡️
            </div>


            <h3>
                Secure &amp; Easy
            </h3>


            <p>
                Simple, secure and
                easy-to-use system.
            </p>

        </div>


    </div>

</section>



<!-- ================= FOOTER ================= -->

<footer class="footer">

    © 2026 P.K.R. Arts College for Women (Autonomous).
    Student Query Management System.
    All rights reserved.

</footer>



<!-- ================= REGISTER MODAL ================= -->

<div
    class="modal"
    id="registerModal">


    <div class="modal-box">


        <div class="modal-icon">
            📝
        </div>


        <h2>
            Create an Account
        </h2>


        <p>
            Select the account type you want to create
        </p>


        <!-- STUDENT REGISTER -->

        <a
            href="/StudentQueryManagementSystem/student_register.php"
            class="modal-option student-option">

            🧑‍🎓
            Student Registration

        </a>


        <!-- STAFF REGISTER -->

        <a
            href="/StudentQueryManagementSystem/staff_register.php"
            class="modal-option staff-option">

            👨‍💼
            Staff Registration

        </a>


        <button
            class="close-btn"
            onclick="closeRegisterModal()">

            Cancel

        </button>

    </div>

</div>



<!-- ================= JAVASCRIPT ================= -->

<script>


function openRegisterModal() {

    document.getElementById("registerModal").style.display = "flex";

}


function closeRegisterModal() {

    document.getElementById("registerModal").style.display = "none";

}


window.onclick = function(event) {

    let modal =
        document.getElementById("registerModal");


    if (event.target === modal) {

        modal.style.display = "none";

    }

};


document.addEventListener(
    "keydown",
    function(event) {

        if (event.key === "Escape") {

            closeRegisterModal();

        }

    }
);


</script>


</body>

</html>