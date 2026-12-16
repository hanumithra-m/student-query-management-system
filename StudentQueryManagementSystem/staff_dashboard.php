<?php
session_start();
include("config/db.php");

/* =========================================================
   STAFF LOGIN CHECK
========================================================= */

if (!isset($_SESSION['staff_id']) || $_SESSION['role'] != "staff") {
    header("Location: login.php");
    exit();
}


/* =========================================================
   STAFF DETAILS
========================================================= */

$staff_id = $_SESSION['staff_id'];
$staff_name = $_SESSION['staff_name'] ?? "Staff";
$staff_email = $_SESSION['staff_email'] ?? "";
$responsible_department = $_SESSION['responsible_department'] ?? "";


/* =========================================================
   GET DEPARTMENT ID
========================================================= */

$department_id = 0;

if (!empty($responsible_department)) {

    $dept_stmt = $conn->prepare(
        "SELECT id
         FROM departments
         WHERE department_name = ?"
    );

    $dept_stmt->bind_param(
        "s",
        $responsible_department
    );

    $dept_stmt->execute();

    $dept_result = $dept_stmt->get_result();

    if ($dept_row = $dept_result->fetch_assoc()) {
        $department_id = $dept_row['id'];
    }

    $dept_stmt->close();
}


/* =========================================================
   TOTAL QUERIES
========================================================= */

$total_queries = 0;

if ($department_id > 0) {

    $stmt = $conn->prepare(
        "SELECT COUNT(*) AS total
         FROM queries
         WHERE department_id = ?"
    );

    $stmt->bind_param("i", $department_id);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        $total_queries = $row['total'];
    }

    $stmt->close();
}


/* =========================================================
   PENDING QUERIES
========================================================= */

$pending_queries = 0;

if ($department_id > 0) {

    $stmt = $conn->prepare(
        "SELECT COUNT(*) AS total
         FROM queries
         WHERE department_id = ?
         AND status = 'Pending'"
    );

    $stmt->bind_param("i", $department_id);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        $pending_queries = $row['total'];
    }

    $stmt->close();
}


/* =========================================================
   RESOLVED QUERIES
========================================================= */

$resolved_queries = 0;

if ($department_id > 0) {

    $stmt = $conn->prepare(
        "SELECT COUNT(*) AS total
         FROM queries
         WHERE department_id = ?
         AND status = 'Resolved'"
    );

    $stmt->bind_param("i", $department_id);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        $resolved_queries = $row['total'];
    }

    $stmt->close();
}


/* =========================================================
   CLOSED QUERIES
========================================================= */

$closed_queries = 0;

if ($department_id > 0) {

    $stmt = $conn->prepare(
        "SELECT COUNT(*) AS total
         FROM queries
         WHERE department_id = ?
         AND status = 'Closed'"
    );

    $stmt->bind_param("i", $department_id);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        $closed_queries = $row['total'];
    }

    $stmt->close();
}


/* =========================================================
   RECENT QUERIES
========================================================= */

$recent_result = false;

if ($department_id > 0) {

    $recent_stmt = $conn->prepare(
        "SELECT
            queries.id,
            queries.subject,
            queries.status,
            queries.created_at,
            categories.category_name,
            students.name AS student_name

         FROM queries

         INNER JOIN categories
            ON queries.category_id = categories.id

         INNER JOIN students
            ON queries.student_id = students.id

         WHERE queries.department_id = ?

         ORDER BY queries.created_at DESC

         LIMIT 5"
    );

    $recent_stmt->bind_param(
        "i",
        $department_id
    );

    $recent_stmt->execute();

    $recent_result = $recent_stmt->get_result();
}

?>


<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>
        Staff Dashboard - Student Query Management System
    </title>


    <!-- BOOTSTRAP -->

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">


    <!-- BOOTSTRAP ICONS -->

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">


    <!-- CUSTOM CSS -->

    <link
        rel="stylesheet"
        href="/StudentQueryManagementSystem/css/style.css?v=3">


    <style>

        /* =========================================
           BASIC
        ========================================= */

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }


        body {
            margin: 0;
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

            width: 28px;
            height: 28px;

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

            margin-left: auto;
        }


        .staff-welcome {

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

            font-size: 26px;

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

            overflow-y: auto;
        }


        .sidebar a {

            display: flex;

            align-items: center;

            gap: 13px;

            width: 100%;

            padding: 14px 22px;

            color: #dbe5f5;

            text-decoration: none;

            font-size: 15px;

            transition: 0.3s;

            border: none;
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

            text-align: right;
        }


        .desktop-welcome strong {

            color: #071b3a;
        }


        .department-name {

            display: block;

            margin-top: 4px;

            color: #1261c9;

            font-size: 13px;

            font-weight: 600;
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

            min-width: 800px;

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


        .status-progress {

            background: #cfe2ff;

            color: #084298;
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

                left: -240px;

                transition: left 0.3s ease;

                box-shadow:
                    4px 0 12px rgba(0, 0, 0, 0.15);
            }


            .sidebar.show {

                left: 0;
            }


            .dashboard-main {

                margin-left: 0;

                padding: 95px 25px 35px;
            }


            .mobile-menu-btn {

                display: block;
            }


            .brand-title {

                font-size: 18px;
            }


            .dashboard-heading h2 {

                font-size: 26px;
            }

        }


        /* =========================================
           MOBILE
        ========================================= */

        @media (max-width: 768px) {

            .dashboard-navbar {

                height: 65px;

                padding: 0 20px;
            }


            .sidebar {

                top: 65px;

                height: calc(100vh - 65px);
            }


            .brand-title {

                font-size: 16px;
            }


            .profile-icon {

                font-size: 28px;
            }


            .staff-welcome {

                display: none;
            }


            .dashboard-main {

                padding: 90px 18px 30px;
            }


            .dashboard-heading {

                display: block;

                margin-bottom: 25px;
            }


            .dashboard-heading h2 {

                font-size: 24px;
            }


            .dashboard-heading p {

                font-size: 14px;
            }


            .desktop-welcome {

                display: none;
            }


            .stat-card {

                min-height: 120px;

                padding: 18px;
            }


            .stat-content h3 {

                font-size: 27px;
            }


            .recent-section {

                padding: 22px;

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

        @media (max-width: 576px) {

            .dashboard-navbar {

                height: 65px;

                padding: 0 15px;
            }


            .brand-title {

                font-size: 15px;

                line-height: 18px;

                white-space: normal;
            }


            .brand-icon {

                width: 23px;
                height: 23px;
            }


            .brand-icon i {

                font-size: 23px;
            }


            .profile-icon {

                font-size: 27px;
            }


            .dashboard-main {

                padding: 85px 12px 25px;
            }


            .dashboard-heading h2 {

                font-size: 24px;
            }


            .dashboard-heading p {

                font-size: 13px;
            }


            .stat-card {

                min-height: 110px;

                padding: 16px;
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

                padding: 18px;
            }


            .section-header {

                flex-direction: column;

                align-items: flex-start;
            }


            .view-all-btn {

                align-self: flex-end;
            }

        }


        /* =========================================
           EXTRA SMALL MOBILE
        ========================================= */

        @media (max-width: 400px) {

            .brand-title {

                font-size: 13px;
            }


            .brand-icon {

                width: 20px;
                height: 20px;
            }


            .brand-icon i {

                font-size: 20px;
            }


            .dashboard-main {

                padding-left: 12px;

                padding-right: 12px;
            }


            .recent-section {

                padding: 15px;
            }


            .stat-card {

                padding: 15px;
            }

        }

    </style>

</head>


<body>


<!-- =====================================================
     TOP NAVBAR
====================================================== -->

<nav class="dashboard-navbar">


    <div class="navbar-left">


        <!-- MOBILE MENU -->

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


        <span class="staff-welcome">

            Welcome,
            <?php
            echo htmlspecialchars($staff_name);
            ?>

        </span>


        <i class="bi bi-person-circle profile-icon"></i>


    </div>


</nav>



<!-- =====================================================
     SIDEBAR
====================================================== -->

<div class="sidebar" id="sidebar">


    <!-- DASHBOARD -->

    <a
        href="staff_dashboard.php"
        class="active">

        <i class="bi bi-speedometer2"></i>

        <span>Dashboard</span>

    </a>


    <!-- QUERIES -->

    <a href="staff_queries.php">

        <i class="bi bi-list-check"></i>

        <span>Queries</span>

    </a>


    <!-- PROFILE -->

    <a href="staff_profile.php">

        <i class="bi bi-person"></i>

        <span>Profile</span>

    </a>


    <!-- CHANGE PASSWORD -->

    <a href="staff_change_password.php">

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



<!-- =====================================================
     MAIN CONTENT
====================================================== -->

<main class="dashboard-main">


    <!-- DASHBOARD HEADING -->

    <div class="dashboard-heading">


        <div>

            <h2>
                Dashboard
            </h2>


            <p>
                Overview of queries assigned to your department
            </p>

        </div>


        <div class="desktop-welcome">

            Welcome,

            <strong>
                <?php
                echo htmlspecialchars($staff_name);
                ?>
            </strong>


            <span class="department-name">

                <?php
                echo htmlspecialchars(
                    $responsible_department
                );
                ?>

            </span>

        </div>


    </div>



    <!-- =================================================
         STATISTICS
    ================================================== -->

    <div class="row g-3">


        <!-- TOTAL -->

        <div class="col-xl-3 col-lg-6 col-md-6 col-12">

            <div class="stat-card">


                <div class="stat-content">

                    <p>
                        Total Queries
                    </p>


                    <h3>
                        <?php
                        echo $total_queries;
                        ?>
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
                        <?php
                        echo $pending_queries;
                        ?>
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
                        <?php
                        echo $resolved_queries;
                        ?>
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
                        <?php
                        echo $closed_queries;
                        ?>
                    </h3>

                </div>


                <div class="stat-icon closed-icon">

                    <i class="bi bi-x-circle"></i>

                </div>


            </div>

        </div>


    </div>



    <!-- =================================================
         RECENT QUERIES
    ================================================== -->

    <div class="recent-section">


        <div class="section-header">


            <div>

                <h4>
                    Recent Queries
                </h4>


                <p>
                    Latest queries assigned to your department
                </p>

            </div>


            <a
                href="staff_queries.php"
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
                            Student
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
                        $query = mysqli_fetch_assoc(
                            $recent_result
                        )
                    ) {

                        $status = $query['status'];

                ?>


                    <tr>


                        <!-- QUERY ID -->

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


                        <!-- STUDENT -->

                        <td>

                            <?php

                            echo htmlspecialchars(
                                $query['student_name']
                            );

                            ?>

                        </td>


                        <!-- SUBJECT -->

                        <td>

                            <?php

                            echo htmlspecialchars(
                                $query['subject']
                            );

                            ?>

                        </td>


                        <!-- CATEGORY -->

                        <td>

                            <?php

                            echo htmlspecialchars(
                                $query['category_name']
                            );

                            ?>

                        </td>


                        <!-- STATUS -->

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

                            elseif ($status == "In Progress") {

                                echo '
                                <span class="status-badge status-progress">
                                    In Progress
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


                        <!-- DATE -->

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
                            colspan="6"
                            class="no-query">

                            No queries assigned to your department yet.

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



<!-- =====================================================
     JAVASCRIPT
====================================================== -->

<script>

function toggleSidebar() {

    const sidebar =
        document.getElementById("sidebar");

    sidebar.classList.toggle("show");

}

</script>


</body>

</html>
