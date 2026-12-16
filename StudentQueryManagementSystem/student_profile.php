<?php

session_start();

include("config/db.php");


/* ==============================
   STUDENT LOGIN CHECK
============================== */

if (
    !isset($_SESSION['student_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] != "student"
) {
    header("Location: login.php");
    exit();
}


/* ==============================
   SESSION DETAILS
============================== */

$student_id = $_SESSION['student_id'];

$student_name = $_SESSION['student_name'] ?? "";

$student_email = $_SESSION['student_email'] ?? "";


/* ==============================
   GET STUDENT DETAILS
============================== */

$student = null;

$stmt = $conn->prepare(
    "SELECT id, name, register_no, department, year, email
     FROM students
     WHERE id = ?"
);

$stmt->bind_param("i", $student_id);

$stmt->execute();

$result = $stmt->get_result();


if ($result->num_rows > 0) {

    $student = $result->fetch_assoc();

    $student_name = $student['name'];

    $student_email = $student['email'];

}


$stmt->close();

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        My Profile - Student Query Management System
    </title>


    <!-- ==============================
         BOOTSTRAP
    ============================== -->

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >


    <!-- ==============================
         BOOTSTRAP ICONS
    ============================== -->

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

            font-family: Arial, Helvetica, sans-serif;

            background: #f4f7fb;

            color: #222;

        }


        /* ==============================
           TOP NAVBAR
        ============================== */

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


        .student-info {

            display: flex;

            align-items: center;

            gap: 10px;

            font-size: 15px;

        }


        .student-info i {

            font-size: 30px;

        }


        /* ==============================
           MENU BUTTON
        ============================== */

        .menu-btn {

            display: none;

            background: transparent;

            border: none;

            color: white;

            font-size: 25px;

            cursor: pointer;

        }


        /* ==============================
           SIDEBAR
        ============================== */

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


        /* ==============================
           ACTIVE PROFILE
        ============================== */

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


        /* ==============================
           MAIN CONTENT
        ============================== */

        .main-content {

            margin-left: 240px;

            padding: 100px 35px 40px;

            min-height: 100vh;

        }


        /* ==============================
           PAGE HEADER
        ============================== */

        .page-header {

            margin-bottom: 25px;

        }


        .page-header h1 {

            font-size: 28px;

            font-weight: 700;

            color: #071b3a;

            margin-bottom: 5px;

        }


        .page-header p {

            color: #697586;

            font-size: 14px;

            margin: 0;

        }


        /* ==============================
           PROFILE CARD
        ============================== */

        .profile-card {

            background: white;

            border-radius: 14px;

            box-shadow:
                0 4px 18px rgba(0, 0, 0, 0.08);

            padding: 30px;

            max-width: 900px;

            margin: 0 auto;

        }


        /* ==============================
           PROFILE HEADER
        ============================== */

        .profile-header {

            display: flex;

            align-items: center;

            gap: 20px;

            padding-bottom: 25px;

            margin-bottom: 25px;

            border-bottom: 1px solid #e5e5e5;

        }


        .profile-icon {

            width: 85px;

            height: 85px;

            border-radius: 50%;

            background: #1261c9;

            color: white;

            display: flex;

            align-items: center;

            justify-content: center;

            font-size: 40px;

            flex-shrink: 0;

        }


        .profile-header h2 {

            color: #071b3a;

            font-size: 23px;

            font-weight: 700;

            margin-bottom: 5px;

        }


        .profile-header p {

            color: #6b7280;

            font-size: 14px;

            margin: 0;

        }


        /* ==============================
           STUDENT DETAILS
        ============================== */

        .details-container {

            width: 100%;

        }


        .detail-row {

            display: grid;

            grid-template-columns: 220px 1fr;

            padding: 17px 10px;

            border-bottom: 1px solid #eeeeee;

        }


        .detail-row:last-child {

            border-bottom: none;

        }


        .detail-label {

            font-weight: 600;

            color: #071b3a;

        }


        .detail-value {

            color: #555;

            word-break: break-word;

        }


        /* ==============================
           ACCOUNT TYPE
        ============================== */

        .account-type {

            display: inline-block;

            background: #eef6ff;

            color: #1261c9;

            padding: 5px 12px;

            border-radius: 20px;

            font-size: 13px;

            font-weight: 600;

        }


        /* ==============================
           BUTTON AREA
        ============================== */

        .button-area {

            display: flex;

            gap: 12px;

            margin-top: 25px;

            padding-top: 25px;

            border-top: 1px solid #e8edf3;

        }


        /* ==============================
           DASHBOARD BUTTON
        ============================== */

        .dashboard-btn {

            background: #1261c9;

            color: white;

            padding: 11px 20px;

            border-radius: 8px;

            text-decoration: none;

            font-size: 14px;

            font-weight: 600;

            transition: 0.3s;

        }


        .dashboard-btn:hover {

            background: #0e4fa8;

            color: white;

        }


        /* ==============================
           PASSWORD BUTTON
        ============================== */

        .password-btn {

            background: #071b3a;

            color: white;

            padding: 11px 20px;

            border-radius: 8px;

            text-decoration: none;

            font-size: 14px;

            font-weight: 600;

            transition: 0.3s;

        }


        .password-btn:hover {

            background: #123a70;

            color: white;

        }


        /* ==============================
           RESPONSIVE
        ============================== */

        @media (max-width: 992px) {

            .sidebar {

                left: -240px;

                transition: 0.3s;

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

                margin-right: 10px;

            }


            .top-navbar {

                padding: 0 20px;

                justify-content: flex-start;

            }


            .brand {

                font-size: 18px;

            }


            .student-info {

                margin-left: auto;

            }

        }


        /* ==============================
           TABLET
        ============================== */

        @media (max-width: 768px) {

            .main-content {

                padding: 90px 18px 30px;

            }


            .page-header h1 {

                font-size: 24px;

            }


            .profile-card {

                padding: 22px;

                max-width: 100%;

            }


            .detail-row {

                grid-template-columns: 1fr;

                gap: 6px;

            }


            .profile-header {

                align-items: flex-start;

            }

        }


        /* ==============================
           SMALL MOBILE
        ============================== */

        @media (max-width: 576px) {

            .top-navbar {

                height: 65px;

            }


            .sidebar {

                top: 65px;

                height: calc(100vh - 65px);

            }


            .brand {

                font-size: 15px;

            }


            .brand i {

                font-size: 23px;

            }


            .student-info span {

                display: none;

            }


            .student-info i {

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

                align-items: center;

            }


            .profile-icon {

                width: 75px;

                height: 75px;

                font-size: 35px;

            }


            .profile-header h2 {

                font-size: 20px;

            }


            .button-area {

                flex-direction: column;

            }


            .dashboard-btn,

            .password-btn {

                width: 100%;

                text-align: center;

            }

        }


        /* ==============================
           EXTRA SMALL MOBILE
        ============================== */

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


<!-- ==============================
     TOP NAVBAR
============================== -->

<div class="top-navbar">


    <div
        style="
            display:flex;
            align-items:center;
            gap:10px;
        "
    >

        <button
            class="menu-btn"
            onclick="toggleSidebar()"
        >

            <i class="bi bi-list"></i>

        </button>


        <div class="brand">

            <i class="bi bi-mortarboard-fill"></i>

            <span>
                Student Query Management System
            </span>

        </div>

    </div>


    <div class="student-info">

        <i class="bi bi-person-circle"></i>

        <span>

            Welcome,

            <?php
            echo htmlspecialchars($student_name);
            ?>

        </span>

    </div>


</div>



<!-- ==============================
     SIDEBAR
============================== -->

<div
    class="sidebar"
    id="sidebar"
>


    <a href="student_dashboard.php">

        <i class="bi bi-speedometer2"></i>

        Dashboard

    </a>


    <a href="submit_query.php">

        <i class="bi bi-plus-circle"></i>

        Raise Query

    </a>


    <a href="view_queries.php">

        <i class="bi bi-list-check"></i>

        My Queries

    </a>


    <!-- PROFILE -->

    <a
        href="student_profile.php"
        class="active"
    >

        <i class="bi bi-person"></i>

        Profile

    </a>


    <!-- CHANGE PASSWORD -->

    <a href="student_change_password.php">

        <i class="bi bi-key"></i>

        Change Password

    </a>


    <!-- LOGOUT -->

    <a
        href="logout.php"
        class="logout"
    >

        <i class="bi bi-box-arrow-right"></i>

        Logout

    </a>


</div>



<!-- ==============================
     MAIN CONTENT
============================== -->

<div class="main-content">


    <!-- PAGE HEADER -->

    <div class="page-header">

        <h1>
            My Profile
        </h1>

        <p>
            View your student account information.
        </p>

    </div>



    <?php if ($student): ?>


        <!-- PROFILE CARD -->

        <div class="profile-card">


            <!-- ==============================
                 PROFILE HEADER
            ============================== -->

            <div class="profile-header">


                <div class="profile-icon">

                    <i class="bi bi-person-fill"></i>

                </div>


                <div>

                    <h2>

                        <?php

                        echo htmlspecialchars(
                            $student['name']
                        );

                        ?>

                    </h2>


                    <p>
                        Student Account
                    </p>

                </div>


            </div>



            <!-- ==============================
                 DETAILS
            ============================== -->

            <div class="details-container">


                <!-- NAME -->

                <div class="detail-row">

                    <div class="detail-label">

                        Name

                    </div>


                    <div class="detail-value">

                        <?php

                        echo htmlspecialchars(
                            $student['name']
                        );

                        ?>

                    </div>

                </div>



                <!-- REGISTER NUMBER -->

                <div class="detail-row">

                    <div class="detail-label">

                        Register Number

                    </div>


                    <div class="detail-value">

                        <?php

                        echo htmlspecialchars(
                            $student['register_no']
                        );

                        ?>

                    </div>

                </div>



                <!-- DEPARTMENT -->

                <div class="detail-row">

                    <div class="detail-label">

                        Department

                    </div>


                    <div class="detail-value">

                        <?php

                        echo htmlspecialchars(
                            $student['department']
                        );

                        ?>

                    </div>

                </div>



                <!-- YEAR -->

                <div class="detail-row">

                    <div class="detail-label">

                        Year

                    </div>


                    <div class="detail-value">

                        <?php

                        echo htmlspecialchars(
                            $student['year']
                        );

                        ?>

                    </div>

                </div>



                <!-- EMAIL -->

                <div class="detail-row">

                    <div class="detail-label">

                        Email Address

                    </div>


                    <div class="detail-value">

                        <?php

                        echo htmlspecialchars(
                            $student['email']
                        );

                        ?>

                    </div>

                </div>



                <!-- ACCOUNT TYPE -->

                <div class="detail-row">

                    <div class="detail-label">

                        Account Type

                    </div>


                    <div class="detail-value">

                        <span class="account-type">

                            Student

                        </span>

                    </div>

                </div>


            </div>



            <!-- ==============================
                 BUTTONS
            ============================== -->

            <div class="button-area">


                <a
                    href="student_dashboard.php"
                    class="dashboard-btn"
                >

                    <i class="bi bi-arrow-left"></i>

                    Back to Dashboard

                </a>


                <a
                    href="student_change_password.php"
                    class="password-btn"
                >

                    <i class="bi bi-key"></i>

                    Change Password

                </a>


            </div>


        </div>


    <?php else: ?>


        <div class="alert alert-danger">

            Unable to load student profile.

        </div>


    <?php endif; ?>


</div>



<!-- ==============================
     JAVASCRIPT
============================== -->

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
