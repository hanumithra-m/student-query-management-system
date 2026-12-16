<?php

session_start();

include("../config/db.php");

// Admin login check
if (
    !isset($_SESSION['admin_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== "admin"
) {
    header("Location: admin_login.php");
    exit();
}


// Fetch all students
$sql = "SELECT id, name, register_no, department, year, email
        FROM students
        ORDER BY id DESC";

$result = mysqli_query($conn, $sql);

if (!$result) {
    die("Error fetching students: " . mysqli_error($conn));
}

?>


<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Students - Admin Panel</title>


    <!-- Bootstrap -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <!-- Bootstrap Icons -->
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


        /* =========================
           TOP NAVBAR
        ========================== */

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


        /* =========================
           SIDEBAR
        ========================== */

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


        /* =========================
           MAIN CONTENT
        ========================== */

        .main-content {
            margin-left: 240px;

            padding: 100px 35px 40px;

            min-height: 100vh;
        }


        /* =========================
           PAGE HEADER
        ========================== */

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;

            margin-bottom: 25px;

            gap: 15px;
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


        .back-btn {
            background: #071b3a;

            color: white;

            text-decoration: none;

            padding: 10px 18px;

            border-radius: 8px;

            font-size: 14px;

            display: inline-flex;

            align-items: center;

            gap: 8px;

            transition: 0.3s;
        }


        .back-btn:hover {
            background: #1261c9;

            color: white;
        }


        /* =========================
           SUMMARY CARD
        ========================== */

        .summary-card {
            background: white;

            border-radius: 14px;

            padding: 20px 25px;

            margin-bottom: 20px;

            box-shadow: 0 4px 18px rgba(0,0,0,0.08);

            display: flex;

            align-items: center;

            gap: 15px;
        }


        .summary-icon {
            width: 50px;
            height: 50px;

            border-radius: 12px;

            background: #eef6ff;

            color: #1261c9;

            display: flex;

            align-items: center;

            justify-content: center;

            font-size: 24px;
        }


        .summary-text h3 {
            margin: 0;

            color: #071b3a;

            font-size: 24px;

            font-weight: 700;
        }


        .summary-text p {
            margin: 2px 0 0;

            color: #777;

            font-size: 14px;
        }


        /* =========================
           TABLE CARD
        ========================== */

        .table-card {
            background: white;

            border-radius: 14px;

            padding: 25px;

            box-shadow: 0 4px 18px rgba(0,0,0,0.08);

            overflow: hidden;
        }


        .table-responsive {
            overflow-x: auto;
        }


        table {
            width: 100%;

            border-collapse: collapse;

            min-width: 850px;
        }


        thead {
            background: #071b3a;

            color: white;
        }


        th {
            padding: 14px 12px;

            font-size: 14px;

            font-weight: 600;

            white-space: nowrap;
        }


        td {
            padding: 14px 12px;

            border-bottom: 1px solid #eeeeee;

            font-size: 14px;

            color: #555;

            vertical-align: middle;
        }


        tbody tr:hover {
            background: #f7faff;
        }


        .student-id {
            font-weight: 700;

            color: #1261c9;
        }


        .student-name {
            font-weight: 600;

            color: #071b3a;
        }


        .register-number {
            font-weight: 600;

            color: #555;
        }


        .email {
            color: #1261c9;

            word-break: break-word;
        }


        .department {
            background: #eef6ff;

            color: #1261c9;

            padding: 5px 10px;

            border-radius: 20px;

            font-size: 12px;

            font-weight: 600;

            display: inline-block;

            white-space: nowrap;
        }


        .year {
            white-space: nowrap;
        }


        .empty-state {
            text-align: center;

            padding: 50px 20px;

            color: #777;
        }


        .empty-state i {
            font-size: 50px;

            color: #b7c5d9;

            display: block;

            margin-bottom: 15px;
        }


        .empty-state h4 {
            color: #071b3a;

            margin-bottom: 8px;
        }


        /* =========================
           MOBILE MENU BUTTON
        ========================== */

        .menu-btn {
            display: none;

            border: none;

            background: transparent;

            color: white;

            font-size: 24px;
        }


        /* =========================
           RESPONSIVE
        ========================== */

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


            .page-header {
                align-items: flex-start;

                flex-direction: column;
            }


            .page-header h1 {
                font-size: 24px;
            }


            .table-card {
                padding: 18px;
            }


            .summary-card {
                padding: 18px;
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


            .table-card {
                padding: 15px;
            }


            .summary-card {
                padding: 15px;
            }

        }


        @media (max-width: 400px) {

            .brand {
                font-size: 13px;
            }


            .brand i {
                font-size: 20px;
            }

        }

    </style>

</head>


<body>


<!-- =========================
     TOP NAVBAR
========================== -->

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
            Welcome, <?php echo htmlspecialchars($_SESSION['admin_username']); ?>
        </span>

    </div>

</div>


<!-- =========================
     SIDEBAR
========================== -->

<div class="sidebar" id="sidebar">

    <a href="admin_dashboard.php">

        <i class="bi bi-speedometer2"></i>

        Dashboard

    </a>


    <a href="admin_students.php" class="active">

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


    <a href="admin_profile.php">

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


<!-- =========================
     MAIN CONTENT
========================== -->

<div class="main-content">


    <!-- PAGE HEADER -->

    <div class="page-header">

        <div>

            <h1>Students</h1>

            <p>
                View the complete list of registered students.
            </p>

        </div>


        <a href="admin_dashboard.php" class="back-btn">

            <i class="bi bi-arrow-left"></i>

            Dashboard

        </a>

    </div>


    <!-- STUDENT COUNT -->

    <div class="summary-card">

        <div class="summary-icon">

            <i class="bi bi-people-fill"></i>

        </div>


        <div class="summary-text">

            <h3>
                <?php echo mysqli_num_rows($result); ?>
            </h3>

            <p>
                Total Registered Students
            </p>

        </div>

    </div>


    <!-- STUDENT TABLE -->

    <div class="table-card">

        <?php if (mysqli_num_rows($result) > 0) { ?>

            <div class="table-responsive">

                <table>

                    <thead>

                        <tr>

                            <th>ID</th>

                            <th>Student Name</th>

                            <th>Register No.</th>

                            <th>Department</th>

                            <th>Year</th>

                            <th>Email Address</th>

                        </tr>

                    </thead>


                    <tbody>

                        <?php while ($student = mysqli_fetch_assoc($result)) { ?>

                            <tr>

                                <td>

                                    <span class="student-id">

                                        #<?php echo htmlspecialchars($student['id']); ?>

                                    </span>

                                </td>


                                <td>

                                    <span class="student-name">

                                        <?php echo htmlspecialchars($student['name']); ?>

                                    </span>

                                </td>


                                <td>

                                    <span class="register-number">

                                        <?php echo htmlspecialchars($student['register_no']); ?>

                                    </span>

                                </td>


                                <td>

                                    <span class="department">

                                        <?php echo htmlspecialchars($student['department']); ?>

                                    </span>

                                </td>


                                <td>

                                    <span class="year">

                                        <?php echo htmlspecialchars($student['year']); ?>

                                    </span>

                                </td>


                                <td>

                                    <span class="email">

                                        <?php echo htmlspecialchars($student['email']); ?>

                                    </span>

                                </td>

                            </tr>

                        <?php } ?>

                    </tbody>

                </table>

            </div>


        <?php } else { ?>

            <div class="empty-state">

                <i class="bi bi-people"></i>

                <h4>No Students Found</h4>

                <p>
                    There are currently no registered students.
                </p>

            </div>

        <?php } ?>

    </div>


</div>


<!-- =========================
     JAVASCRIPT
========================== -->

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
