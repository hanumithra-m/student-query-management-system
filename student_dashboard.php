<?php
session_start();
include("config/db.php");

/* ==============================
   STUDENT LOGIN CHECK
============================== */

if (!isset($_SESSION['student_id']) || $_SESSION['role'] != "student") {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION['student_id'];
$student_name = $_SESSION['student_name'];


/* ==============================
   TOTAL QUERIES
============================== */

$total_query = "
    SELECT COUNT(*) AS total
    FROM queries
    WHERE student_id = '$student_id'
";

$total_result = mysqli_query($conn, $total_query);
$total_data = mysqli_fetch_assoc($total_result);

$total_queries = $total_data['total'];


/* ==============================
   PENDING QUERIES
============================== */

$pending_query = "
    SELECT COUNT(*) AS total
    FROM queries
    WHERE student_id = '$student_id'
    AND status = 'Pending'
";

$pending_result = mysqli_query($conn, $pending_query);
$pending_data = mysqli_fetch_assoc($pending_result);

$pending_queries = $pending_data['total'];


/* ==============================
   RESOLVED QUERIES
============================== */

$resolved_query = "
    SELECT COUNT(*) AS total
    FROM queries
    WHERE student_id = '$student_id'
    AND status = 'Resolved'
";

$resolved_result = mysqli_query($conn, $resolved_query);
$resolved_data = mysqli_fetch_assoc($resolved_result);

$resolved_queries = $resolved_data['total'];


/* ==============================
   CLOSED QUERIES
============================== */

$closed_query = "
    SELECT COUNT(*) AS total
    FROM queries
    WHERE student_id = '$student_id'
    AND status = 'Closed'
";

$closed_result = mysqli_query($conn, $closed_query);
$closed_data = mysqli_fetch_assoc($closed_result);

$closed_queries = $closed_data['total'];


/* ==============================
   RECENT QUERIES
============================== */

$recent_query = "
    SELECT
        queries.id,
        queries.subject,
        queries.status,
        queries.created_at,
        categories.category_name

    FROM queries

    INNER JOIN categories
        ON queries.category_id = categories.id

    WHERE queries.student_id = '$student_id'

    ORDER BY queries.created_at DESC

    LIMIT 5
";

$recent_result = mysqli_query($conn, $recent_query);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Student Dashboard - Student Query Management System</title>


    <!-- ==============================
         BOOTSTRAP
    ============================== -->

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">


    <!-- ==============================
         BOOTSTRAP ICONS
    ============================== -->

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">


    <!-- ==============================
         CUSTOM CSS
    ============================== -->

    <link
        rel="stylesheet"
        href="/StudentQueryManagementSystem/css/style.css?v=3">


    <style>

        /* =========================================
           BASIC
        ========================================= */

        * {
            box-sizing: border-box;
        }


        body {
            margin: 0;
            padding: 0;

            font-family: Arial, sans-serif;

            background: #f4f7fb;

            color: #333;
        }


        /* =========================================
           TOP NAVBAR
        ========================================= */

        .dashboard-navbar {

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


        .navbar-left {

            display: flex;

            align-items: center;

            gap: 12px;
        }


        .brand-icon {

            width: 40px;
            height: 40px;

            display: flex;

            align-items: center;
            justify-content: center;
        }


        .brand-icon i {

            font-size: 28px;
        }


        .brand-title {

            font-size: 20px;

            font-weight: 600;

            white-space: nowrap;
        }


        .navbar-right {

            display: flex;

            align-items: center;

            gap: 10px;
        }


        .student-welcome {

            font-size: 15px;
        }


        .profile-icon {

            font-size: 30px;
        }


        /* =========================================
           MOBILE MENU BUTTON
        ========================================= */

        .mobile-menu-btn {

            display: none;

            background: transparent;

            border: none;

            color: white;

            font-size: 25px;

            cursor: pointer;

            padding: 0;
        }


        /* =========================================
           SIDEBAR
        ========================================= */

        .sidebar {

            position: fixed;

            top: 70px;

            left: 0;

            width: 240px;

            height: calc(100vh - 70px);

            background: #071b3a;

            padding-top: 20px;

            z-index: 999;
        }


        .sidebar a {

            display: flex;

            align-items: center;

            gap: 13px;

            padding: 14px 22px;

            color: #dbe5f5;

            text-decoration: none;

            font-size: 15px;

            transition: .3s;
        }


        .sidebar a:hover {

            background: #123a70;

            color: white;
        }


        /* ONLY DASHBOARD ACTIVE */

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


        /* =========================================
           MAIN CONTENT
        ========================================= */

        .dashboard-main {

            margin-left: 240px;

            padding: 100px 35px 40px;

            min-height: 100vh;
        }


        /* =========================================
           DASHBOARD HEADING
        ========================================= */

        .dashboard-heading {

            display: flex;

            justify-content: space-between;

            align-items: center;

            margin-bottom: 30px;
        }


        .dashboard-heading h2 {

            margin: 0;

            color: #071b3a;

            font-size: 28px;

            font-weight: 700;
        }


        .dashboard-heading p {

            margin: 6px 0 0;

            color: #6c757d;

            font-size: 15px;
        }


        .desktop-welcome {

            color: #555;

            font-size: 15px;
        }


        .desktop-welcome strong {

            color: #071b3a;
        }


        /* =========================================
           STATISTICS CARDS
        ========================================= */

        .stat-card {

            background: white;

            border-radius: 12px;

            padding: 22px;

            min-height: 135px;

            display: flex;

            align-items: center;

            justify-content: space-between;

            box-shadow:
                0 4px 15px rgba(0, 0, 0, 0.07);

            transition: 0.3s;
        }


        .stat-card:hover {

            transform: translateY(-3px);

            box-shadow:
                0 7px 20px rgba(0, 0, 0, 0.10);
        }


        .stat-content p {

            margin: 0 0 8px;

            color: #777;

            font-size: 14px;
        }


        .stat-content h3 {

            margin: 0;

            color: #071b3a;

            font-size: 30px;

            font-weight: 700;
        }


        .stat-icon {

            width: 52px;
            height: 52px;

            border-radius: 12px;

            display: flex;

            align-items: center;

            justify-content: center;

            font-size: 24px;
        }


        .total-icon {

            background: #e5efff;

            color: #1261c9;
        }


        .pending-icon {

            background: #fff3cd;

            color: #b88600;
        }


        .resolved-icon {

            background: #d1e7dd;

            color: #198754;
        }


        .closed-icon {

            background: #e2e3e5;

            color: #495057;
        }


        /* =========================================
           RECENT SECTION
        ========================================= */

        .recent-section {

            background: white;

            margin-top: 30px;

            border-radius: 12px;

            padding: 25px;

            box-shadow:
                0 4px 15px rgba(0, 0, 0, 0.07);
        }


        .section-header {

            display: flex;

            justify-content: space-between;

            align-items: center;

            margin-bottom: 20px;
        }


        .section-header h4 {

            margin: 0;

            color: #071b3a;

            font-size: 20px;

            font-weight: 700;
        }


        .section-header p {

            margin: 5px 0 0;

            color: #777;

            font-size: 14px;
        }


        .view-all-btn {

            background: #1261c9;

            color: white;

            text-decoration: none;

            padding: 9px 16px;

            border-radius: 6px;

            font-size: 13px;

            transition: 0.3s;
        }


        .view-all-btn:hover {

            background: #0d4fa8;

            color: white;
        }


        /* =========================================
           TABLE
        ========================================= */

        .table-responsive {

            width: 100%;

            overflow-x: auto;
        }


        .dashboard-table {

            width: 100%;

            min-width: 700px;

            border-collapse: collapse;
        }


        .dashboard-table th {

            background: #071b3a;

            color: white;

            padding: 14px;

            text-align: left;

            font-size: 14px;

            white-space: nowrap;
        }


        .dashboard-table td {

            padding: 14px;

            border-bottom: 1px solid #eeeeee;

            font-size: 14px;

            color: #444;

            vertical-align: middle;
        }


        .dashboard-table tbody tr:hover {

            background: #f7faff;
        }


        /* =========================================
           STATUS BADGES
        ========================================= */

        .status-badge {

            display: inline-block;

            padding: 6px 12px;

            border-radius: 20px;

            font-size: 12px;

            font-weight: 600;

            white-space: nowrap;
        }


        .status-pending {

            background: #fff3cd;

            color: #856404;
        }


        .status-resolved {

            background: #d1e7dd;

            color: #0f5132;
        }


        .status-closed {

            background: #e2e3e5;

            color: #41464b;
        }


        .no-query {

            text-align: center;

            padding: 40px !important;

            color: #777 !important;
        }


        /* =========================================
           TABLET
        ========================================= */

        @media (max-width: 992px) {

            .sidebar {

                width: 220px;
            }


            .dashboard-main {

                margin-left: 220px;

                padding-left: 25px;

                padding-right: 25px;
            }


            .brand-title {

                font-size: 17px;
            }

        }


        /* =========================================
           MOBILE
        ========================================= */

        @media (max-width: 768px) {

            /* Navbar */

            .dashboard-navbar {

                padding: 0 15px;

                justify-content: flex-start;

                gap: 10px;
            }


            .mobile-menu-btn {

                display: block;

                margin-right: 10px;
            }


            .brand-icon {

                display: none;
            }


            .brand-title {

                font-size: 16px;

                white-space: normal;

                line-height: normal;
            }


            .student-welcome {

                display: none;
            }


            .profile-icon {

                font-size: 30px;
            }


            .navbar-right {

                margin-left: auto;
            }


            /* Sidebar */

            .sidebar {

                top: 70px;

                left: -240px;

                width: 240px;

                height: calc(100vh - 70px);

                transition: .3s;
            }


            .sidebar.show {

                left: 0;
            }


            /* Main */

            .dashboard-main {

                margin-left: 0;

                padding: 95px 18px 30px;
            }


            .dashboard-heading {

                display: block;

                margin-bottom: 25px;
            }


            .dashboard-heading h2 {

                font-size: 24px;
            }


            .desktop-welcome {

                display: none;
            }


            /* Cards */

            .stat-card {

                min-height: 120px;

                padding: 18px;
            }


            .stat-content h3 {

                font-size: 27px;
            }


            /* Recent */

            .recent-section {

                padding: 18px;

                margin-top: 25px;
            }


            .section-header {

                gap: 15px;

                align-items: flex-start;
            }


            .section-header h4 {

                font-size: 18px;
            }


            .view-all-btn {

                white-space: nowrap;
            }

        }


        /* =========================================
           SMALL MOBILE
        ========================================= */

        @media (max-width: 480px) {

            .brand-title {

                font-size: 14px;
            }


            .dashboard-main {

                padding-left: 12px;

                padding-right: 12px;
            }


            .dashboard-heading h2 {

                font-size: 22px;
            }


            .dashboard-heading p {

                font-size: 13px;
            }


            .stat-card {

                min-height: 105px;

                padding: 15px;
            }


            .stat-content p {

                font-size: 13px;
            }


            .stat-content h3 {

                font-size: 25px;
            }


            .stat-icon {

                width: 45px;
                height: 45px;

                font-size: 20px;
            }


            .recent-section {

                padding: 14px;
            }


            .section-header {

                flex-direction: column;
            }


            .view-all-btn {

                align-self: flex-end;
            }

        }

    </style>

</head>


<body>


<!-- =========================================
     TOP NAVBAR
========================================= -->

<nav class="dashboard-navbar">


    <div class="navbar-left">


        <!-- MOBILE MENU BUTTON -->

        <button
            class="mobile-menu-btn"
            onclick="toggleSidebar()"
            type="button">

            <i class="bi bi-list"></i>

        </button>


        <!-- LOGO -->

        <div class="brand-icon">

            <i class="bi bi-mortarboard-fill"></i>

        </div>


        <!-- TITLE -->

        <div class="brand-title">

            Student Query Management System

        </div>


    </div>


    <!-- RIGHT SIDE -->

    <div class="navbar-right">


        <span class="student-welcome">

            Welcome,
            <?php echo htmlspecialchars($student_name); ?>

        </span>


        <i class="bi bi-person-circle profile-icon"></i>


    </div>


</nav>



<!-- =========================================
     SIDEBAR
========================================= -->

<div class="sidebar" id="sidebar">


    <!-- DASHBOARD -->

    <a
        href="student_dashboard.php"
        class="active">

        <i class="bi bi-speedometer2"></i>

        <span>Dashboard</span>

    </a>


    <!-- RAISE QUERY -->

    <a href="submit_query.php">

        <i class="bi bi-plus-circle"></i>

        <span>Raise Query</span>

    </a>


    <!-- MY QUERIES -->

    <a href="view_queries.php">

        <i class="bi bi-list-check"></i>

        <span>My Queries</span>

    </a>


    <!-- PROFILE -->

    <a href="student_profile.php">

        <i class="bi bi-person"></i>

        <span>Profile</span>

    </a>


    <!-- CHANGE PASSWORD -->

    <a href="student_change_password.php">

        <i class="bi bi-key"></i>

        <span>Change Password</span>

    </a>


    <!-- LOGOUT -->

    <a
        href="logout.php"
        class="logout">

        <i class="bi bi-box-arrow-right"></i>

        <span>Logout</span>

    </a>


</div>



<!-- =========================================
     MAIN CONTENT
========================================= -->

<main class="dashboard-main">


    <!-- =====================================
         DASHBOARD HEADING
    ====================================== -->

    <div class="dashboard-heading">


        <div>

            <h2>
                Dashboard
            </h2>


            <p>
                Overview of your submitted queries
            </p>

        </div>


        <div class="desktop-welcome">

            Welcome,

            <strong>
                <?php echo htmlspecialchars($student_name); ?>
            </strong>

        </div>


    </div>



    <!-- =====================================
         STATISTICS
    ====================================== -->

    <div class="row g-3">


        <!-- TOTAL -->

        <div class="col-xl-3 col-lg-6 col-md-6 col-12">

            <div class="stat-card">


                <div class="stat-content">

                    <p>
                        Total Queries
                    </p>


                    <h3>
                        <?php echo $total_queries; ?>
                    </h3>

                </div>


                <div class="stat-icon total-icon">

                    <i class="bi bi-chat-square-text"></i>

                </div>


            </div>

        </div>



        <!-- PENDING -->

        <div class="col-xl-3 col-lg-6 col-md-6 col-12">

            <div class="stat-card">


                <div class="stat-content">

                    <p>
                        Pending Queries
                    </p>


                    <h3>
                        <?php echo $pending_queries; ?>
                    </h3>

                </div>


                <div class="stat-icon pending-icon">

                    <i class="bi bi-hourglass-split"></i>

                </div>


            </div>

        </div>



        <!-- RESOLVED -->

        <div class="col-xl-3 col-lg-6 col-md-6 col-12">

            <div class="stat-card">


                <div class="stat-content">

                    <p>
                        Resolved Queries
                    </p>


                    <h3>
                        <?php echo $resolved_queries; ?>
                    </h3>

                </div>


                <div class="stat-icon resolved-icon">

                    <i class="bi bi-check-circle"></i>

                </div>


            </div>

        </div>



        <!-- CLOSED -->

        <div class="col-xl-3 col-lg-6 col-md-6 col-12">

            <div class="stat-card">


                <div class="stat-content">

                    <p>
                        Closed Queries
                    </p>


                    <h3>
                        <?php echo $closed_queries; ?>
                    </h3>

                </div>


                <div class="stat-icon closed-icon">

                    <i class="bi bi-x-circle"></i>

                </div>


            </div>

        </div>


    </div>



    <!-- =====================================
         RECENT QUERIES
    ====================================== -->

    <div class="recent-section">


        <div class="section-header">


            <div>

                <h4>
                    Recent Queries
                </h4>


                <p>
                    Your latest submitted queries
                </p>

            </div>


            <a
                href="view_queries.php"
                class="view-all-btn">

                View All

            </a>


        </div>



        <!-- TABLE -->

        <div class="table-responsive">


            <table class="dashboard-table">


                <thead>

                    <tr>

                        <th>
                            Query ID
                        </th>


                        <th>
                            Subject
                        </th>


                        <th>
                            Category
                        </th>


                        <th>
                            Status
                        </th>


                        <th>
                            Date
                        </th>

                    </tr>

                </thead>


                <tbody>


                <?php

                if (
                    $recent_result &&
                    mysqli_num_rows($recent_result) > 0
                ) {

                    while (
                        $query = mysqli_fetch_assoc($recent_result)
                    ) {

                        $status = $query['status'];

                ?>


                    <tr>


                        <td>

                            Q<?php
                            echo str_pad(
                                $query['id'],
                                3,
                                '0',
                                STR_PAD_LEFT
                            );
                            ?>

                        </td>


                        <td>

                            <?php
                            echo htmlspecialchars(
                                $query['subject']
                            );
                            ?>

                        </td>


                        <td>

                            <?php
                            echo htmlspecialchars(
                                $query['category_name']
                            );
                            ?>

                        </td>


                        <td>


                            <?php

                            if ($status == "Pending") {

                                echo '
                                <span class="status-badge status-pending">
                                    Pending
                                </span>';

                            }

                            elseif ($status == "Resolved") {

                                echo '
                                <span class="status-badge status-resolved">
                                    Resolved
                                </span>';

                            }

                            elseif ($status == "Closed") {

                                echo '
                                <span class="status-badge status-closed">
                                    Closed
                                </span>';

                            }

                            else {

                                echo '
                                <span class="status-badge">
                                    '
                                    . htmlspecialchars($status) .
                                '
                                </span>';

                            }

                            ?>


                        </td>


                        <td>

                            <?php

                            echo date(
                                "d M Y",
                                strtotime(
                                    $query['created_at']
                                )
                            );

                            ?>

                        </td>


                    </tr>


                <?php

                    }

                }

                else {

                ?>


                    <tr>

                        <td
                            colspan="5"
                            class="no-query">

                            No queries submitted yet.

                        </td>

                    </tr>


                <?php

                }

                ?>


                </tbody>


            </table>


        </div>


    </div>


</main>



<!-- =========================================
     JAVASCRIPT
========================================= -->

<script>

function toggleSidebar() {

    const sidebar =
        document.getElementById("sidebar");

    sidebar.classList.toggle("show");

}

</script>


</body>

</html>
