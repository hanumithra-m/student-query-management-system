<?php

session_start();

if (
    !isset($_SESSION['admin_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== "admin"
) {
    header("Location: admin_login.php");
    exit();
}

include("../config/db.php");

$admin_username = $_SESSION['admin_username'] ?? "admin";

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Profile - Admin Panel</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    >

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f4f7fb;
            color: #333;
        }

        .top-navbar {
            height: 70px;
            background: #071b3a;
            color: white;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 25px;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 20px;
            font-weight: 600;
        }

        .brand i {
            font-size: 28px;
        }

        .admin-info {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 15px;
        }

        .admin-info i {
            font-size: 30px;
        }

        .sidebar {
            position: fixed;
            top: 70px;
            left: 0;
            width: 240px;
            height: calc(100vh - 70px);
            background: #071b3a;
            padding-top: 20px;
            z-index: 999;
            transition: 0.3s;
        }

        .sidebar a {
            display: flex;
            align-items: center;
            gap: 13px;
            padding: 14px 22px;
            color: #dbe5f5;
            text-decoration: none;
            font-size: 15px;
            transition: 0.3s;
        }

        .sidebar a:hover {
            background: #123a70;
            color: white;
        }

        .sidebar a.active {
            background: #1261c9;
            color: white;
        }

        .sidebar a.logout {
            color: #ffb3b3;
        }

        .sidebar a.logout:hover {
            background: #8b1e1e;
            color: white;
        }

        .main-content {
            margin-left: 240px;
            padding: 100px 35px 40px;
            min-height: 100vh;
        }

        .page-header {
            margin-bottom: 25px;
        }

        .page-header h1 {
            color: #071b3a;
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .page-header p {
            color: #666;
            margin: 0;
            font-size: 15px;
        }

        .profile-card {
            background: white;
            border-radius: 14px;
            padding: 35px;
            box-shadow: 0 4px 18px rgba(0,0,0,0.08);
            max-width: 900px;
            margin: auto;
        }

        .profile-header {
            display: flex;
            align-items: center;
            gap: 22px;
            padding-bottom: 25px;
            border-bottom: 1px solid #eeeeee;
            margin-bottom: 10px;
        }

        .profile-icon {
            width: 85px;
            height: 85px;
            border-radius: 50%;
            background: #eef6ff;
            color: #1261c9;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
            flex-shrink: 0;
        }

        .profile-header h2 {
            color: #071b3a;
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .profile-header p {
            color: #777;
            margin: 0;
            font-size: 14px;
        }

        .details {
            margin-top: 10px;
        }

        .detail-row {
            display: grid;
            grid-template-columns: 220px 1fr;
            align-items: center;
            padding: 17px 10px;
            border-bottom: 1px solid #eeeeee;
        }

        .detail-label {
            color: #071b3a;
            font-weight: 700;
            font-size: 14px;
        }

        .detail-value {
            color: #555;
            font-size: 14px;
        }

        .account-type {
            display: inline-block;
            background: #eef6ff;
            color: #1261c9;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 700;
        }

        .button-area {
            display: flex;
            gap: 12px;
            margin-top: 25px;
            flex-wrap: wrap;
        }

        .dashboard-btn,
        .password-btn {
            text-decoration: none;
            padding: 11px 18px;
            border-radius: 8px;
            font-size: 14px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: 0.3s;
        }

        .dashboard-btn {
            background: #1261c9;
            color: white;
        }

        .dashboard-btn:hover {
            background: #0d4fa8;
            color: white;
        }

        .password-btn {
            background: #071b3a;
            color: white;
        }

        .password-btn:hover {
            background: #123a70;
            color: white;
        }

        .menu-btn {
            display: none;
            border: none;
            background: transparent;
            color: white;
            font-size: 24px;
        }

        @media (max-width: 992px) {

            .sidebar {
                left: -240px;
            }

            .sidebar.show {
                left: 0;
            }

            .main-content {
                margin-left: 0;
                padding: 95px 25px 35px;
            }

            .menu-btn {
                display: block;
            }

            .top-navbar {
                padding: 0 20px;
            }

            .brand {
                font-size: 18px;
            }

            .admin-info {
                margin-left: auto;
            }

        }

        @media (max-width: 768px) {

            .main-content {
                padding: 90px 18px 30px;
            }

            .page-header h1 {
                font-size: 24px;
            }

            .profile-card {
                padding: 22px;
            }

            .detail-row {
                grid-template-columns: 180px 1fr;
            }

        }

        @media (max-width: 576px) {

            .top-navbar {
                height: 65px;
                padding: 0 15px;
            }

            .sidebar {
                top: 65px;
                height: calc(100vh - 65px);
            }

            .brand {
                font-size: 15px;
                gap: 8px;
            }

            .brand i {
                font-size: 23px;
            }

            .admin-info span {
                display: none;
            }

            .admin-info i {
                font-size: 27px;
            }

            .main-content {
                padding: 85px 12px 25px;
            }

            .profile-card {
                padding: 18px;
            }

            .profile-header {
                flex-direction: column;
                text-align: center;
            }

            .profile-icon {
                width: 75px;
                height: 75px;
                font-size: 35px;
            }

            .detail-row {
                grid-template-columns: 1fr;
                gap: 7px;
                padding: 14px 5px;
            }

            .button-area {
                flex-direction: column;
            }

            .dashboard-btn,
            .password-btn {
                width: 100%;
            }

        }

        @media (max-width: 400px) {

            .brand {
                font-size: 13px;
            }

            .brand i {
                font-size: 20px;
            }

            .profile-card {
                padding: 15px;
            }

            .detail-row {
                padding: 14px 5px;
            }

        }

    </style>

</head>

<body>

<div class="top-navbar">

    <div style="display:flex; align-items:center; gap:12px;">

        <button
            class="menu-btn"
            onclick="toggleSidebar()"
            aria-label="Toggle Menu"
        >
            <i class="bi bi-list"></i>
        </button>

        <div class="brand">

            <i class="bi bi-shield-lock-fill"></i>

            <span>Admin Panel</span>

        </div>

    </div>

    <div class="admin-info">

        <i class="bi bi-person-circle"></i>

        <span>
            Welcome, <?php echo htmlspecialchars($admin_username); ?>
        </span>

    </div>

</div>


<div class="sidebar" id="sidebar">

    <a href="admin_dashboard.php">

        <i class="bi bi-speedometer2"></i>

        Dashboard

    </a>

    <a href="admin_students.php">

        <i class="bi bi-people"></i>

        Students

    </a>

    <a href="admin_staff.php">

        <i class="bi bi-person-badge"></i>

        Staff

    </a>

    <a href="admin_queries.php">

        <i class="bi bi-list-check"></i>

        Queries

    </a>

    <a href="admin_profile.php" class="active">

        <i class="bi bi-person"></i>

        Profile

    </a>

    <a href="admin_change_password.php">

        <i class="bi bi-key"></i>

        Change Password

    </a>

    <a href="admin_logout.php" class="logout">

        <i class="bi bi-box-arrow-right"></i>

        Logout

    </a>

</div>


<div class="main-content">

    <div class="page-header">

        <h1>My Profile</h1>

        <p>
            View your administrator account information.
        </p>

    </div>


    <div class="profile-card">

        <div class="profile-header">

            <div class="profile-icon">

                <i class="bi bi-shield-lock-fill"></i>

            </div>

            <div>

                <h2>
                    <?php echo htmlspecialchars($admin_username); ?>
                </h2>

                <p>
                    System Administrator
                </p>

            </div>

        </div>


        <div class="details">

            <div class="detail-row">

                <div class="detail-label">
                    Username
                </div>

                <div class="detail-value">
                    <?php echo htmlspecialchars($admin_username); ?>
                </div>

            </div>


            <div class="detail-row">

                <div class="detail-label">
                    Account Type
                </div>

                <div class="detail-value">

                    <span class="account-type">
                        Administrator
                    </span>

                </div>

            </div>


            <div class="detail-row">

                <div class="detail-label">
                    Account Status
                </div>

                <div class="detail-value">

                    <span class="account-type">
                        Active
                    </span>

                </div>

            </div>

        </div>


        <div class="button-area">

            <a
                href="admin_dashboard.php"
                class="dashboard-btn"
            >

                <i class="bi bi-speedometer2"></i>

                Dashboard

            </a>


            <a
                href="admin_change_password.php"
                class="password-btn"
            >

                <i class="bi bi-key"></i>

                Change Password

            </a>

        </div>

    </div>

</div>


<script>

function toggleSidebar() {

    document
        .getElementById("sidebar")
        .classList
        .toggle("show");

}

</script>

</body>

</html>
