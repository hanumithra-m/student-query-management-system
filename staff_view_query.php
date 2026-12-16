```php
<?php

session_start();

include("config/db.php");


// ==================================================
// STAFF LOGIN CHECK
// ==================================================

if (
    !isset($_SESSION['staff_id']) ||
    $_SESSION['role'] != "staff"
) {
    header("Location: login.php");
    exit();
}


$staff_id = $_SESSION['staff_id'];


// ==================================================
// QUERY ID CHECK
// ==================================================

if (
    !isset($_GET['id']) ||
    !is_numeric($_GET['id'])
) {
    header("Location: staff_dashboard.php");
    exit();
}


$query_id = (int) $_GET['id'];


// ==================================================
// GET STAFF DETAILS
// ==================================================

$staff_sql = "
    SELECT
        id,
        staff_id,
        name,
        email,
        responsible_department

    FROM staff

    WHERE id = '$staff_id'

    LIMIT 1
";


$staff_result = mysqli_query(
    $conn,
    $staff_sql
);


if (
    !$staff_result ||
    mysqli_num_rows($staff_result) == 0
) {
    session_destroy();

    header("Location: login.php");

    exit();
}


$staff = mysqli_fetch_assoc(
    $staff_result
);


$staff_name =
    $staff['name'];

$staff_email =
    $staff['email'];

$responsible_department =
    $staff['responsible_department'];


// ==================================================
// GET DEPARTMENT ID
// ==================================================

$department_name_safe =
    mysqli_real_escape_string(
        $conn,
        $responsible_department
    );


$department_sql = "
    SELECT
        id,
        department_name

    FROM departments

    WHERE department_name =
    '$department_name_safe'

    LIMIT 1
";


$department_result =
    mysqli_query(
        $conn,
        $department_sql
    );


if (
    !$department_result ||
    mysqli_num_rows($department_result) == 0
) {
    die("Responsible department not found.");
}


$department =
    mysqli_fetch_assoc(
        $department_result
    );


$department_id =
    $department['id'];


// ==================================================
// UPDATE QUERY
// ==================================================

$update_error = "";


if (
    $_SERVER["REQUEST_METHOD"] == "POST" &&
    isset($_POST['update_query'])
) {


    $new_status =
        isset($_POST['status'])
        ? trim($_POST['status'])
        : "";


    $new_reply =
        isset($_POST['reply'])
        ? trim($_POST['reply'])
        : "";


    // ----------------------------------------------
    // ALLOWED STATUS VALUES
    // ----------------------------------------------

    $allowed_status = array(
        "Pending",
        "In Progress",
        "Resolved",
        "Closed"
    );


    if (
        !in_array(
            $new_status,
            $allowed_status
        )
    ) {

        $update_error =
            "Invalid status selected.";

    }

    elseif (
        $new_reply == ""
    ) {

        $update_error =
            "Please enter a reply.";

    }

    else {


        // ==========================================
        // GET STUDENT ID + DETAILS
        // ==========================================

        $student_sql = "
            SELECT
                s.id AS student_id,
                s.name AS student_name,
                s.email AS student_email

            FROM queries q

            INNER JOIN students s
            ON q.student_id = s.id

            WHERE q.id = '$query_id'

            AND q.department_id =
            '$department_id'

            LIMIT 1
        ";


        $student_result =
            mysqli_query(
                $conn,
                $student_sql
            );


        if (
            !$student_result ||
            mysqli_num_rows($student_result) == 0
        ) {

            $update_error =
                "Query not found or you are not authorized to update this query.";

        }

        else {


            $student_data =
                mysqli_fetch_assoc(
                    $student_result
                );


            $notification_student_id =
                (int) $student_data['student_id'];


            $student_name =
                $student_data['student_name'];


            $student_email =
                $student_data['student_email'];


            // ======================================
            // UPDATE QUERY TABLE
            // ======================================

            $update_stmt = mysqli_prepare(
                $conn,

                "UPDATE queries
                 SET
                    status = ?,
                    reply = ?
                 WHERE id = ?
                 AND department_id = ?"
            );


            if ($update_stmt) {


                mysqli_stmt_bind_param(
                    $update_stmt,
                    "ssii",
                    $new_status,
                    $new_reply,
                    $query_id,
                    $department_id
                );


                if (
                    mysqli_stmt_execute(
                        $update_stmt
                    )
                ) {


                    mysqli_stmt_close(
                        $update_stmt
                    );


                    // ==================================
                    // CREATE NOTIFICATION
                    // ==================================

                    $notification_message =
                        "Your Query #" .
                        $query_id .
                        " has been updated. Status: " .
                        $new_status;


                    $notification_stmt =
                        mysqli_prepare(
                            $conn,

                            "INSERT INTO notifications
                            (
                                student_id,
                                query_id,
                                message,
                                is_read
                            )
                            VALUES
                            (
                                ?,
                                ?,
                                ?,
                                0
                            )"
                        );


                    if ($notification_stmt) {


                        mysqli_stmt_bind_param(
                            $notification_stmt,
                            "iis",
                            $notification_student_id,
                            $query_id,
                            $notification_message
                        );


                        mysqli_stmt_execute(
                            $notification_stmt
                        );


                        mysqli_stmt_close(
                            $notification_stmt
                        );
                    }


                    // ==================================
                    // REDIRECT
                    // ==================================

                    header(
                        "Location: staff_view_query.php?id=" .
                        $query_id .
                        "&updated=1"
                    );

                    exit();

                }

                else {


                    $update_error =
                        "Failed to update the query.";


                    mysqli_stmt_close(
                        $update_stmt
                    );
                }

            }

            else {

                $update_error =
                    "Database error while updating the query.";
            }
        }
    }
}


// ==================================================
// GET QUERY DETAILS
// ==================================================

$query_sql = "
    SELECT

        q.id,
        q.subject,
        q.description,
        q.status,
        q.reply,
        q.created_at,
        q.updated_at,

        c.category_name,

        d.department_name,

        s.name AS student_name,
        s.register_no,
        s.department AS student_department,
        s.year AS student_year,
        s.email AS student_email

    FROM queries q

    INNER JOIN categories c
    ON q.category_id = c.id

    INNER JOIN departments d
    ON q.department_id = d.id

    INNER JOIN students s
    ON q.student_id = s.id

    WHERE q.id = '$query_id'

    AND q.department_id = '$department_id'

    LIMIT 1
";


$query_result =
    mysqli_query(
        $conn,
        $query_sql
    );


if (
    !$query_result ||
    mysqli_num_rows($query_result) == 0
) {

    header(
        "Location: staff_dashboard.php"
    );

    exit();
}


$query =
    mysqli_fetch_assoc(
        $query_result
    );


// ==================================================
// STATUS CLASS
// ==================================================

$status_class = "";


if (
    $query['status'] == "Pending"
) {

    $status_class =
        "status-pending";

}

elseif (
    $query['status'] == "In Progress"
) {

    $status_class =
        "status-progress";

}

elseif (
    $query['status'] == "Resolved"
) {

    $status_class =
        "status-resolved";

}

elseif (
    $query['status'] == "Closed"
) {

    $status_class =
        "status-closed";
}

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
        View Query - Student Query Management System
    </title>


    <!-- Bootstrap -->

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >


    <!-- Bootstrap Icons -->

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"
    >


    <!-- Project CSS -->

    <link
        rel="stylesheet"
        href="/StudentQueryManagementSystem/css/style.css?v=3"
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


        /* ==========================================
           NAVBAR
        ========================================== */

        .dashboard-navbar {

            height: 70px;

            background: #071b3a;

            position: fixed;

            top: 0;

            left: 0;

            width: 100%;

            z-index: 1000;

            display: flex;

            align-items: center;

            justify-content: space-between;

            padding: 0 25px;
        }


        .navbar-left {

            display: flex;

            align-items: center;

            gap: 12px;
        }


        .brand-icon {

            color: #ffffff;

            font-size: 26px;
        }


        .brand-title {

            color: #ffffff;

            font-size: 19px;

            font-weight: 600;
        }


        .navbar-right {

            display: flex;

            align-items: center;

            gap: 15px;
        }


        .staff-welcome {

            color: #ffffff;

            font-size: 15px;
        }


        .profile-icon {

            width: 38px;

            height: 38px;

            border-radius: 50%;

            background: #ffffff;

            color: #071b3a;

            display: flex;

            align-items: center;

            justify-content: center;

            font-size: 20px;
        }


        .mobile-menu-btn {

            display: none;

            background: none;

            border: none;

            color: #ffffff;

            font-size: 25px;
        }


        /* ==========================================
           SIDEBAR
        ========================================== */

        .sidebar {

            position: fixed;

            top: 70px;

            left: 0;

            width: 240px;

            height: calc(100vh - 70px);

            background: #071b3a;

            z-index: 999;

            padding-top: 20px;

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

            transition: 0.2s;
        }


        .sidebar a:hover {

            background: #123a70;

            color: #ffffff;
        }


        .sidebar a.active {

            background: #1261c9;

            color: #ffffff;
        }


        .sidebar a.logout {

            color: #ffb3b3;
        }


        .sidebar a.logout:hover {

            background: #8b1e1e;

            color: #ffffff;
        }


        /* ==========================================
           MAIN
        ========================================== */

        .dashboard-main {

            margin-left: 240px;

            padding: 100px 35px 40px;
        }


        .dashboard-heading h2 {

            color: #071b3a;

            font-size: 28px;

            font-weight: 700;

            margin-bottom: 5px;
        }


        .dashboard-heading p {

            color: #6c757d;

            font-size: 15px;

            margin-bottom: 25px;
        }


        /* ==========================================
           BACK BUTTON
        ========================================== */

        .back-btn {

            display: inline-flex;

            align-items: center;

            gap: 7px;

            background: #1261c9;

            color: #ffffff;

            text-decoration: none;

            padding: 9px 16px;

            border-radius: 6px;

            font-size: 13px;

            margin-bottom: 20px;

            transition: 0.2s;
        }


        .back-btn:hover {

            background: #0d4fa8;

            color: #ffffff;
        }


        /* ==========================================
           DETAIL CARD
        ========================================== */

        .detail-card {

            background: #ffffff;

            border-radius: 12px;

            padding: 25px;

            margin-bottom: 25px;

            box-shadow:
                0 4px 15px rgba(0,0,0,0.07);
        }


        .query-header {

            display: flex;

            align-items: center;

            justify-content: space-between;

            gap: 15px;

            padding-bottom: 18px;

            border-bottom: 1px solid #eeeeee;

            margin-bottom: 20px;
        }


        .query-id {

            color: #071b3a;

            font-size: 20px;

            font-weight: 700;
        }


        .query-subject {

            color: #555555;

            font-size: 14px;

            margin-top: 5px;
        }


        /* ==========================================
           STATUS
        ========================================== */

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


        .status-progress {

            background: #cfe2ff;

            color: #084298;
        }


        .status-resolved {

            background: #d1e7dd;

            color: #0f5132;
        }


        .status-closed {

            background: #e2e3e5;

            color: #41464b;
        }


        /* ==========================================
           SECTION TITLE
        ========================================== */

        .detail-title {

            color: #071b3a;

            font-size: 18px;

            font-weight: 700;

            margin-bottom: 18px;
        }


        /* ==========================================
           INFO GRID
        ========================================== */

        .info-grid {

            display: grid;

            grid-template-columns:
                repeat(2, minmax(0, 1fr));

            gap: 18px;
        }


        .info-item {

            background: #f7f9fc;

            padding: 15px;

            border-radius: 8px;
        }


        .info-label {

            color: #777777;

            font-size: 12px;

            margin-bottom: 5px;
        }


        .info-value {

            color: #333333;

            font-size: 14px;

            font-weight: 600;

            word-break: break-word;
        }


        /* ==========================================
           DESCRIPTION
        ========================================== */

        .description-box {

            background: #f7f9fc;

            border-radius: 8px;

            padding: 18px;

            color: #444444;

            font-size: 14px;

            line-height: 1.7;

            white-space: pre-wrap;
        }


        /* ==========================================
           PREVIOUS REPLY
        ========================================== */

        .old-reply {

            background: #e5efff;

            border-left: 4px solid #1261c9;

            border-radius: 6px;

            padding: 18px;

            color: #444444;

            font-size: 14px;

            line-height: 1.7;

            white-space: pre-wrap;
        }


        .no-reply {

            color: #777777;

            font-size: 14px;

            font-style: italic;
        }


        /* ==========================================
           FORM
        ========================================== */

        .form-label {

            color: #071b3a;

            font-size: 14px;

            font-weight: 600;

            margin-bottom: 7px;
        }


        .form-control,
        .form-select {

            border: 1px solid #d9dee7;

            border-radius: 7px;

            padding: 11px 13px;

            font-size: 14px;
        }


        .form-control:focus,
        .form-select:focus {

            border-color: #1261c9;

            box-shadow:
                0 0 0 0.2rem
                rgba(18,97,201,0.12);
        }


        textarea.form-control {

            min-height: 140px;

            resize: vertical;
        }


        .update-btn {

            background: #1261c9;

            color: #ffffff;

            border: none;

            padding: 11px 20px;

            border-radius: 7px;

            font-size: 14px;

            font-weight: 600;

            transition: 0.2s;
        }


        .update-btn:hover {

            background: #0d4fa8;
        }


        /* ==========================================
           ALERT
        ========================================== */

        .custom-alert {

            border-radius: 8px;

            font-size: 14px;

            margin-bottom: 20px;
        }


        /* ==========================================
           RESPONSIVE
        ========================================== */

        @media (max-width: 992px) {

            .sidebar {

                width: 220px;
            }


            .dashboard-main {

                margin-left: 220px;
            }


            .brand-title {

                font-size: 17px;
            }

        }


        @media (max-width: 768px) {

            .dashboard-navbar {

                height: 65px;

                padding: 0 18px;
            }


            .sidebar {

                top: 65px;

                left: -240px;

                width: 240px;

                height: calc(100vh - 65px);
            }


            .sidebar.show {

                left: 0;
            }


            .dashboard-main {

                margin-left: 0;

                padding: 90px 18px 30px;
            }


            .brand-icon {

                display: none;
            }


            .brand-title {

                font-size: 15px;
            }


            .staff-welcome {

                display: none;
            }


            .profile-icon {

                width: 28px;

                height: 28px;

                font-size: 15px;
            }


            .mobile-menu-btn {

                display: block;
            }


            .dashboard-heading h2 {

                font-size: 24px;
            }


            .detail-card {

                padding: 18px;
            }


            .query-header {

                align-items: flex-start;
            }


            .info-grid {

                grid-template-columns: 1fr;
            }

        }


        @media (max-width: 480px) {

            .brand-title {

                font-size: 13px;
            }


            .dashboard-main {

                padding:
                    90px 12px 30px;
            }


            .dashboard-heading h2 {

                font-size: 22px;
            }


            .dashboard-heading p {

                font-size: 13px;
            }


            .detail-card {

                padding: 14px;
            }


            .query-header {

                flex-direction: column;
            }


            .query-id {

                font-size: 18px;
            }


            .info-item {

                padding: 13px;
            }

        }

    </style>

</head>


<body>


<!-- ==================================================
     NAVBAR
================================================== -->

<nav class="dashboard-navbar">


    <div class="navbar-left">


        <button
            class="mobile-menu-btn"
            onclick="toggleSidebar()"
        >

            <i class="bi bi-list"></i>

        </button>


        <i class="bi bi-mortarboard-fill brand-icon"></i>


        <span class="brand-title">

            Student Query Management System

        </span>


    </div>


    <div class="navbar-right">


        <span class="staff-welcome">

            Welcome,
            <?php
            echo htmlspecialchars(
                $staff_name
            );
            ?>

        </span>


        <div class="profile-icon">

            <i class="bi bi-person-fill"></i>

        </div>


    </div>


</nav>



<!-- ==================================================
     SIDEBAR
================================================== -->

<div
    class="sidebar"
    id="sidebar"
>


    <a
        href="staff_dashboard.php"
    >

        <i class="bi bi-speedometer2"></i>

        Dashboard

    </a>


    <a
        href="staff_queries.php"
        class="active"
    >

        <i class="bi bi-question-circle"></i>

        Student Queries

    </a>


    <a
        href="staff_profile.php"
    >

        <i class="bi bi-person"></i>

        My Profile

    </a>


    <a
        href="#"
    >

        <i class="bi bi-key"></i>

        Change Password

    </a>


    <a
        href="logout.php"
        class="logout"
    >

        <i class="bi bi-box-arrow-right"></i>

        Logout

    </a>


</div>



<!-- ==================================================
     MAIN
================================================== -->

<main class="dashboard-main">


    <div class="dashboard-heading">


        <h2>

            View Student Query

        </h2>


        <p>

            Review the student's query and send a response.

        </p>


    </div>



    <!-- BACK BUTTON -->

    <a
        href="staff_queries.php"
        class="back-btn"
    >

        <i class="bi bi-arrow-left"></i>

        Back to Queries

    </a>



    <!-- ==================================================
         SUCCESS MESSAGE
    ================================================== -->

    <?php

    if (
        isset($_GET['updated']) &&
        $_GET['updated'] == "1"
    ) {

    ?>

        <div
            class="alert alert-success custom-alert"
        >

            <i class="bi bi-check-circle-fill"></i>

            Query updated successfully.
            Student notification has been created.

        </div>

    <?php

    }



    if (
        $update_error != ""
    ) {

    ?>

        <div
            class="alert alert-danger custom-alert"
        >

            <i class="bi bi-exclamation-circle-fill"></i>

            <?php

            echo htmlspecialchars(
                $update_error
            );

            ?>

        </div>

    <?php

    }



    <!-- ==================================================
         QUERY HEADER + STUDENT DETAILS
    ================================================== -->

    ?>


    <div class="detail-card">


        <div class="query-header">


            <div>


                <div class="query-id">

                    Query #
                    <?php
                    echo $query['id'];
                    ?>

                </div>


                <div class="query-subject">

                    <?php

                    echo htmlspecialchars(
                        $query['subject']
                    );

                    ?>

                </div>


            </div>


            <span
                class="status-badge
                <?php
                echo $status_class;
                ?>"
            >

                <?php

                echo htmlspecialchars(
                    $query['status']
                );

                ?>

            </span>


        </div>



        <!-- STUDENT DETAILS -->

        <h4 class="detail-title">

            <i class="bi bi-person-fill"></i>

            Student Details

        </h4>



        <div class="info-grid">


            <div class="info-item">


                <div class="info-label">

                    Student Name

                </div>


                <div class="info-value">

                    <?php

                    echo htmlspecialchars(
                        $query['student_name']
                    );

                    ?>

                </div>


            </div>



            <div class="info-item">


                <div class="info-label">

                    Register Number

                </div>


                <div class="info-value">

                    <?php

                    echo htmlspecialchars(
                        $query['register_no']
                    );

                    ?>

                </div>


            </div>



            <div class="info-item">


                <div class="info-label">

                    Email

                </div>


                <div class="info-value">

                    <?php

                    echo htmlspecialchars(
                        $query['student_email']
                    );

                    ?>

                </div>


            </div>



            <div class="info-item">


                <div class="info-label">

                    Year

                </div>


                <div class="info-value">

                    <?php

                    echo htmlspecialchars(
                        $query['student_year']
                    );

                    ?>

                </div>


            </div>



            <div class="info-item">


                <div class="info-label">

                    Student Department

                </div>


                <div class="info-value">

                    <?php

                    echo htmlspecialchars(
                        $query['student_department']
                    );

                    ?>

                </div>


            </div>



            <div class="info-item">


                <div class="info-label">

                    Responsible Department

                </div>


                <div class="info-value">

                    <?php

                    echo htmlspecialchars(
                        $query['department_name']
                    );

                    ?>

                </div>


            </div>


        </div>


    </div>



    <!-- ==================================================
         QUERY DETAILS
    ================================================== -->

    <div class="detail-card">


        <h4 class="detail-title">

            <i class="bi bi-chat-left-text-fill"></i>

            Query Details

        </h4>



        <div class="info-grid">


            <div class="info-item">


                <div class="info-label">

                    Category

                </div>


                <div class="info-value">

                    <?php

                    echo htmlspecialchars(
                        $query['category_name']
                    );

                    ?>

                </div>


            </div>



            <div class="info-item">


                <div class="info-label">

                    Submitted Date

                </div>


                <div class="info-value">

                    <?php

                    echo date(
                        "d-m-Y h:i A",
                        strtotime(
                            $query['created_at']
                        )
                    );

                    ?>

                </div>


            </div>



            <div
                class="info-item"
                style="grid-column:1 / -1;"
            >


                <div class="info-label">

                    Subject

                </div>


                <div class="info-value">

                    <?php

                    echo htmlspecialchars(
                        $query['subject']
                    );

                    ?>

                </div>


            </div>


        </div>



        <div style="margin-top:20px;">


            <div
                class="info-label"
                style="margin-bottom:8px;"
            >

                Description

            </div>


            <div class="description-box">

                <?php

                echo htmlspecialchars(
                    $query['description']
                );

                ?>

            </div>


        </div>


    </div>



    <!-- ==================================================
         PREVIOUS REPLY
    ================================================== -->

    <div class="detail-card">


        <h4 class="detail-title">

            <i class="bi bi-reply-fill"></i>

            Staff Response

        </h4>



        <?php

        if (
            !empty($query['reply'])
        ) {

        ?>

            <div class="old-reply">

                <?php

                echo htmlspecialchars(
                    $query['reply']
                );

                ?>

            </div>

        <?php

        } else {

        ?>

            <div class="no-reply">

                No reply has been sent for this query yet.

            </div>

        <?php

        }


        ?>


    </div>



    <!-- ==================================================
         UPDATE QUERY
    ================================================== -->

    <div class="detail-card">


        <h4 class="detail-title">

            <i class="bi bi-pencil-square"></i>

            Update Query

        </h4>



        <form
            method="POST"
            action=""
        >


            <!-- STATUS -->

            <div class="mb-3">


                <label
                    for="status"
                    class="form-label"
                >

                    Query Status

                </label>


                <select
                    name="status"
                    id="status"
                    class="form-select"
                    required
                >


                    <option
                        value="Pending"
                        <?php

                        if (
                            $query['status']
                            == "Pending"
                        ) {

                            echo "selected";
                        }

                        ?>
                    >

                        Pending

                    </option>



                    <option
                        value="In Progress"
                        <?php

                        if (
                            $query['status']
                            == "In Progress"
                        ) {

                            echo "selected";
                        }

                        ?>
                    >

                        In Progress

                    </option>



                    <option
                        value="Resolved"
                        <?php

                        if (
                            $query['status']
                            == "Resolved"
                        ) {

                            echo "selected";
                        }

                        ?>
                    >

                        Resolved

                    </option>



                    <option
                        value="Closed"
                        <?php

                        if (
                            $query['status']
                            == "Closed"
                        ) {

                            echo "selected";
                        }

                        ?>
                    >

                        Closed

                    </option>


                </select>


            </div>



            <!-- REPLY -->

            <div class="mb-3">


                <label
                    for="reply"
                    class="form-label"
                >

                    Reply to Student

                </label>


                <textarea
                    name="reply"
                    id="reply"
                    class="form-control"
                    placeholder="Enter your reply to the student..."
                    required><?php

                    echo htmlspecialchars(
                        $query['reply'] ?? ''
                    );

                    ?></textarea>


            </div>



            <!-- SUBMIT -->

            <button
                type="submit"
                name="update_query"
                class="update-btn"
            >

                <i class="bi bi-send-fill"></i>

                Update & Send Notification

            </button>


        </form>


    </div>


</main>



<!-- ==================================================
     JAVASCRIPT
================================================== -->

<script>

function toggleSidebar() {

    const sidebar =
        document.getElementById("sidebar");

    sidebar.classList.toggle("show");

}

</script>


</body>

</html>
```
