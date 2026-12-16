<?php

session_start();

include("config/db.php");


// --------------------------------------------------
// STAFF LOGIN CHECK
// --------------------------------------------------

if (!isset($_SESSION['staff_id']) || $_SESSION['role'] != "staff") {

    header("Location: login.php");
    exit();

}


// --------------------------------------------------
// GET STAFF DETAILS
// --------------------------------------------------

$staff_id = $_SESSION['staff_id'];

$responsible_department = $_SESSION['responsible_department'];


// --------------------------------------------------
// GET DEPARTMENT ID
// --------------------------------------------------

$department_id = 0;

$stmt_department = $conn->prepare(
    "SELECT id
     FROM departments
     WHERE department_name = ?"
);

$stmt_department->bind_param(
    "s",
    $responsible_department
);

$stmt_department->execute();

$result_department = $stmt_department->get_result();

if ($result_department->num_rows > 0) {

    $department_row = $result_department->fetch_assoc();

    $department_id = $department_row['id'];

}

$stmt_department->close();


// --------------------------------------------------
// GET QUERY ID
// --------------------------------------------------

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {

    header("Location: staff_queries.php");
    exit();

}

$query_id = intval($_GET['id']);


// --------------------------------------------------
// UPDATE QUERY
// --------------------------------------------------

if (isset($_POST['update_query'])) {

    $status = trim($_POST['status']);
    $reply = trim($_POST['reply']);


    // Allowed statuses

    $allowed_status = array(
        "Pending",
        "In Progress",
        "Resolved",
        "Closed"
    );


    if (!in_array($status, $allowed_status, true)) {

        header(
            "Location: staff_query_details.php?id="
            . $query_id
            . "&error=invalid"
        );

        exit();

    }


    // Reply is required

    if ($reply == "") {

        header(
            "Location: staff_query_details.php?id="
            . $query_id
            . "&error=reply"
        );

        exit();

    }


    // --------------------------------------------------
    // IF RESOLVED OR CLOSED
    // SAVE STAFF WHO HANDLED AND COMPLETED THE QUERY
    // --------------------------------------------------

    if ($status == "Resolved" || $status == "Closed") {

        $stmt_update = $conn->prepare(
            "UPDATE queries
             SET
                 status = ?,
                 reply = ?,
                 assigned_staff_id = ?,
                 resolved_by_staff_id = ?
             WHERE id = ?
             AND department_id = ?"
        );

        $stmt_update->bind_param(
            "ssiiii",
            $status,
            $reply,
            $staff_id,
            $staff_id,
            $query_id,
            $department_id
        );

    }


    // --------------------------------------------------
    // IF PENDING OR IN PROGRESS
    // --------------------------------------------------

    else {

        if ($status == "Pending") {

            // ------------------------------------------
            // PENDING
            // No assigned staff
            // No completed staff
            // ------------------------------------------

            $stmt_update = $conn->prepare(
                "UPDATE queries
                 SET
                     status = ?,
                     reply = ?,
                     assigned_staff_id = NULL,
                     resolved_by_staff_id = NULL
                 WHERE id = ?
                 AND department_id = ?"
            );

            $stmt_update->bind_param(
                "ssii",
                $status,
                $reply,
                $query_id,
                $department_id
            );

        }

        else {

            // ------------------------------------------
            // IN PROGRESS
            // Current staff becomes assigned staff
            // Completed staff remains NULL
            // ------------------------------------------

            $stmt_update = $conn->prepare(
                "UPDATE queries
                 SET
                     status = ?,
                     reply = ?,
                     assigned_staff_id = ?,
                     resolved_by_staff_id = NULL
                 WHERE id = ?
                 AND department_id = ?"
            );

            $stmt_update->bind_param(
                "ssiii",
                $status,
                $reply,
                $staff_id,
                $query_id,
                $department_id
            );

        }

    }


    // --------------------------------------------------
    // EXECUTE UPDATE
    // --------------------------------------------------

    if ($stmt_update->execute()) {

        $stmt_update->close();

        header(
            "Location: staff_query_details.php?id="
            . $query_id
            . "&updated=1"
        );

        exit();

    }

    $stmt_update->close();

}


// --------------------------------------------------
// SUCCESS / ERROR MESSAGE
// --------------------------------------------------

$message = "";
$message_type = "";

if (isset($_GET['updated']) && $_GET['updated'] == "1") {

    $message = "Query updated successfully.";
    $message_type = "success";

}

if (isset($_GET['error'])) {

    if ($_GET['error'] == "reply") {

        $message = "Please enter a reply.";
        $message_type = "danger";

    }

    if ($_GET['error'] == "invalid") {

        $message = "Invalid status selected.";
        $message_type = "danger";

    }

}


// --------------------------------------------------
// FETCH QUERY DETAILS
// --------------------------------------------------

$stmt_query = $conn->prepare(
    "SELECT
        q.id,
        q.student_id,
        q.category_id,
        q.department_id,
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
        s.email AS student_email,

        assigned.name AS assigned_staff_name,
        assigned.staff_id AS assigned_staff_id,

        resolved.name AS completed_by_name,
        resolved.staff_id AS completed_by_staff_id

     FROM queries q

     INNER JOIN categories c
        ON q.category_id = c.id

     INNER JOIN departments d
        ON q.department_id = d.id

     INNER JOIN students s
        ON q.student_id = s.id

     LEFT JOIN staff assigned
        ON q.assigned_staff_id = assigned.id

     LEFT JOIN staff resolved
        ON q.resolved_by_staff_id = resolved.id

     WHERE q.id = ?
     AND q.department_id = ?"
);


$stmt_query->bind_param(
    "ii",
    $query_id,
    $department_id
);

$stmt_query->execute();

$result_query = $stmt_query->get_result();


if ($result_query->num_rows == 0) {

    $stmt_query->close();

    header("Location: staff_queries.php");
    exit();

}


$query = $result_query->fetch_assoc();

$stmt_query->close();

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >

    <title>Query Details - Staff</title>


    <!-- Bootstrap -->

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >


    <!-- Custom CSS -->

    <link
        rel="stylesheet"
        href="css/style.css?v=3"
    >


    <style>

        * {
            box-sizing: border-box;
        }


        body {

            margin: 0;

            background: #f4f7fb;

            font-family: Arial, Helvetica, sans-serif;

        }


        /* ------------------------------------------
           NAVBAR
        ------------------------------------------ */

        .top-navbar {

            height: 70px;

            background: #071b3a;

            color: white;

            position: fixed;

            top: 0;

            left: 0;

            right: 0;

            z-index: 1000;

            display: flex;

            align-items: center;

            justify-content: space-between;

            padding: 0 25px;

        }


        .brand-name {

            font-size: 20px;

            font-weight: 700;

            color: white;

        }


        .menu-btn {

            display: none;

            border: none;

            background: transparent;

            color: white;

            font-size: 26px;

            cursor: pointer;

        }


        .staff-name {

            font-size: 14px;

            color: #dce8ff;

        }


        /* ------------------------------------------
           SIDEBAR
        ------------------------------------------ */

        .sidebar {

            position: fixed;

            top: 70px;

            left: 0;

            width: 240px;

            height: calc(100vh - 70px);

            background: #071b3a;

            padding: 25px 15px;

            z-index: 999;

            overflow-y: auto;

        }


        .sidebar a {

            display: block;

            text-decoration: none;

            color: #dce8ff;

            padding: 13px 15px;

            border-radius: 8px;

            margin-bottom: 7px;

            font-size: 15px;

            transition: 0.2s;

        }


        .sidebar a:hover {

            background: #102d58;

            color: white;

        }


        .sidebar a.active {

            background: #1261c9;

            color: white;

        }


        /* ------------------------------------------
           MAIN CONTENT
        ------------------------------------------ */

        .main-content {

            margin-left: 240px;

            padding: 100px 35px 40px;

            min-height: 100vh;

        }


        .page-title {

            font-size: 28px;

            font-weight: 700;

            color: #071b3a;

            margin-bottom: 8px;

        }


        .page-subtitle {

            color: #6b7280;

            margin-bottom: 25px;

        }


        /* ------------------------------------------
           ALERT
        ------------------------------------------ */

        .alert-box {

            margin-bottom: 20px;

        }


        /* ------------------------------------------
           QUERY CARD
        ------------------------------------------ */

        .query-card {

            background: white;

            border-radius: 12px;

            padding: 25px;

            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.06);

            margin-bottom: 20px;

        }


        .section-title {

            font-size: 19px;

            font-weight: 700;

            color: #071b3a;

            margin-bottom: 20px;

            padding-bottom: 10px;

            border-bottom: 1px solid #e5e7eb;

        }


        .detail-row {

            display: grid;

            grid-template-columns: 190px 1fr;

            gap: 15px;

            padding: 11px 0;

            border-bottom: 1px solid #f0f0f0;

        }


        .detail-row:last-child {

            border-bottom: none;

        }


        .detail-label {

            font-weight: 600;

            color: #4b5563;

        }


        .detail-value {

            color: #111827;

            word-break: break-word;

        }


        /* ------------------------------------------
           STAFF NAME
        ------------------------------------------ */

        .staff-name-display {

            display: inline-flex;

            align-items: center;

            gap: 7px;

            color: #1261c9;

            font-weight: 600;

        }


        .staff-name-display i {

            font-size: 16px;

        }


        .not-completed {

            color: #777;

        }


        /* ------------------------------------------
           STATUS
        ------------------------------------------ */

        .status-badge {

            display: inline-block;

            padding: 6px 12px;

            border-radius: 20px;

            font-size: 13px;

            font-weight: 600;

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


        /* ------------------------------------------
           DESCRIPTION / REPLY
        ------------------------------------------ */

        .text-box {

            background: #f8fafc;

            border: 1px solid #e5e7eb;

            border-radius: 8px;

            padding: 15px;

            line-height: 1.6;

            white-space: pre-wrap;

            word-break: break-word;

        }


        /* ------------------------------------------
           FORM
        ------------------------------------------ */

        .form-label {

            font-weight: 600;

            color: #374151;

        }


        .form-control,
        .form-select {

            border-radius: 8px;

            padding: 11px 12px;

        }


        .form-control:focus,
        .form-select:focus {

            border-color: #1261c9;

            box-shadow: 0 0 0 0.15rem rgba(18, 97, 201, 0.15);

        }


        .update-btn {

            background: #1261c9;

            color: white;

            border: none;

            border-radius: 8px;

            padding: 11px 22px;

            font-weight: 600;

        }


        .update-btn:hover {

            background: #0d4fa8;

            color: white;

        }


        .back-btn {

            background: #e9eef5;

            color: #071b3a;

            border: none;

            border-radius: 8px;

            padding: 11px 22px;

            font-weight: 600;

            text-decoration: none;

            display: inline-block;

        }


        .back-btn:hover {

            background: #dce4ef;

            color: #071b3a;

        }


        /* ------------------------------------------
           RESPONSIVE
        ------------------------------------------ */

        @media (max-width: 991px) {

            .sidebar {

                left: -250px;

                transition: 0.3s;

            }


            .sidebar.show {

                left: 0;

            }


            .main-content {

                margin-left: 0;

                padding: 95px 20px 30px;

            }


            .menu-btn {

                display: block;

            }

        }


        @media (max-width: 600px) {

            .top-navbar {

                padding: 0 15px;

            }


            .brand-name {

                font-size: 16px;

            }


            .staff-name {

                display: none;

            }


            .main-content {

                padding: 90px 12px 25px;

            }


            .page-title {

                font-size: 23px;

            }


            .query-card {

                padding: 18px;

            }


            .detail-row {

                grid-template-columns: 1fr;

                gap: 5px;

            }


            .update-btn,
            .back-btn {

                width: 100%;

                text-align: center;

                margin-bottom: 10px;

            }

        }

    </style>

</head>


<body>


<!-- ==========================================
     TOP NAVBAR
========================================== -->

<div class="top-navbar">

    <div class="d-flex align-items-center gap-3">

        <button
            class="menu-btn"
            onclick="toggleSidebar()"
        >
            ☰
        </button>


        <div class="brand-name">
            Staff Panel
        </div>

    </div>


    <div class="staff-name">

        Welcome,
        <?php echo htmlspecialchars($_SESSION['staff_name']); ?>

    </div>

</div>



<!-- ==========================================
     SIDEBAR
========================================== -->

<div
    class="sidebar"
    id="sidebar"
>

    <a href="staff_dashboard.php">

        Dashboard

    </a>


    <a
        href="staff_queries.php"
        class="active"
    >

        Queries

    </a>


    <a href="staff_profile.php">

        Profile

    </a>


    <a href="staff_change_password.php">

        Change Password

    </a>


    <a href="logout.php">

        Logout

    </a>

</div>



<!-- ==========================================
     MAIN CONTENT
========================================== -->

<div class="main-content">


    <div class="page-title">

        Query Details

    </div>


    <div class="page-subtitle">

        View the student query and update its status.

    </div>



    <!-- ======================================
         ALERT MESSAGE
    ====================================== -->

    <?php if ($message != "") { ?>

        <div
            class="alert alert-<?php echo $message_type; ?> alert-box"
        >

            <?php echo htmlspecialchars($message); ?>

        </div>

    <?php } ?>



    <!-- ======================================
         STUDENT INFORMATION
    ====================================== -->

    <div class="query-card">

        <div class="section-title">

            Student Information

        </div>


        <div class="detail-row">

            <div class="detail-label">
                Name
            </div>

            <div class="detail-value">

                <?php
                echo htmlspecialchars($query['student_name']);
                ?>

            </div>

        </div>


        <div class="detail-row">

            <div class="detail-label">
                Register Number
            </div>

            <div class="detail-value">

                <?php
                echo htmlspecialchars($query['register_no']);
                ?>

            </div>

        </div>


        <div class="detail-row">

            <div class="detail-label">
                Department
            </div>

            <div class="detail-value">

                <?php
                echo htmlspecialchars($query['student_department']);
                ?>

            </div>

        </div>


        <div class="detail-row">

            <div class="detail-label">
                Year
            </div>

            <div class="detail-value">

                <?php
                echo htmlspecialchars($query['student_year']);
                ?>

            </div>

        </div>


        <div class="detail-row">

            <div class="detail-label">
                Email
            </div>

            <div class="detail-value">

                <?php
                echo htmlspecialchars($query['student_email']);
                ?>

            </div>

        </div>

    </div>



    <!-- ======================================
         QUERY INFORMATION
    ====================================== -->

    <div class="query-card">

        <div class="section-title">

            Query Information

        </div>


        <div class="detail-row">

            <div class="detail-label">
                Query ID
            </div>

            <div class="detail-value">

                #<?php
                echo htmlspecialchars($query['id']);
                ?>

            </div>

        </div>


        <div class="detail-row">

            <div class="detail-label">
                Category
            </div>

            <div class="detail-value">

                <?php
                echo htmlspecialchars($query['category_name']);
                ?>

            </div>

        </div>


        <div class="detail-row">

            <div class="detail-label">
                Responsible Department
            </div>

            <div class="detail-value">

                <?php
                echo htmlspecialchars($query['department_name']);
                ?>

            </div>

        </div>


        <div class="detail-row">

            <div class="detail-label">
                Subject
            </div>

            <div class="detail-value">

                <?php
                echo htmlspecialchars($query['subject']);
                ?>

            </div>

        </div>


        <div class="detail-row">

            <div class="detail-label">
                Status
            </div>

            <div class="detail-value">


                <?php

                if ($query['status'] == "Pending") {

                    echo '<span class="status-badge status-pending">Pending</span>';

                }

                elseif ($query['status'] == "In Progress") {

                    echo '<span class="status-badge status-progress">In Progress</span>';

                }

                elseif ($query['status'] == "Resolved") {

                    echo '<span class="status-badge status-resolved">Resolved</span>';

                }

                elseif ($query['status'] == "Closed") {

                    echo '<span class="status-badge status-closed">Closed</span>';

                }

                ?>

            </div>

        </div>


        <!-- ======================================
             ASSIGNED / HANDLING STAFF
        ====================================== -->

        <div class="detail-row">

            <div class="detail-label">
                Assigned / Handling Staff
            </div>

            <div class="detail-value">

                <?php

                if (!empty($query['assigned_staff_name'])) {

                    echo '<span class="staff-name-display">
                            <i class="bi bi-person-check"></i>
                            ' .
                            htmlspecialchars(
                                $query['assigned_staff_name']
                            ) .
                            '
                          </span>';

                }

                else {

                    echo '<span class="not-completed">
                            Not Assigned Yet
                          </span>';

                }

                ?>

            </div>

        </div>


        <!-- ======================================
             COMPLETED BY STAFF
        ====================================== -->

        <?php if (
            ($query['status'] == "Resolved" ||
             $query['status'] == "Closed") &&
            !empty($query['completed_by_name'])
        ) { ?>

            <div class="detail-row">

                <div class="detail-label">
                    Completed By Staff
                </div>

                <div class="detail-value">

                    <?php

                    echo '<span class="staff-name-display">
                            <i class="bi bi-person-check-fill"></i>
                            ' .
                            htmlspecialchars(
                                $query['completed_by_name']
                            ) .
                            '
                          </span>';

                    ?>

                    <?php if (!empty($query['completed_by_staff_id'])) { ?>

                        <span class="text-muted">

                            (<?php
                            echo htmlspecialchars(
                                $query['completed_by_staff_id']
                            );
                            ?>)

                        </span>

                    <?php } ?>

                </div>

            </div>

        <?php } ?>


        <div class="detail-row">

            <div class="detail-label">
                Submitted Date
            </div>

            <div class="detail-value">

                <?php
                echo date(
                    "d-m-Y h:i A",
                    strtotime($query['created_at'])
                );
                ?>

            </div>

        </div>


        <div class="detail-row">

            <div class="detail-label">
                Last Updated
            </div>

            <div class="detail-value">

                <?php
                echo date(
                    "d-m-Y h:i A",
                    strtotime($query['updated_at'])
                );
                ?>

            </div>

        </div>

    </div>



    <!-- ======================================
         STUDENT DESCRIPTION
    ====================================== -->

    <div class="query-card">

        <div class="section-title">

            Student Description

        </div>


        <div class="text-box">

            <?php
            echo nl2br(
                htmlspecialchars($query['description'])
            );
            ?>

        </div>

    </div>



    <!-- ======================================
         STAFF REPLY
    ====================================== -->

    <div class="query-card">

        <div class="section-title">

            Staff Reply

        </div>


        <div class="text-box">

            <?php

            if (!empty(trim($query['reply'] ?? ""))) {

                echo nl2br(
                    htmlspecialchars($query['reply'])
                );

            }

            else {

                echo "No reply yet.";

            }

            ?>

        </div>

    </div>



    <!-- ======================================
         UPDATE QUERY
    ====================================== -->

    <div class="query-card">

        <div class="section-title">

            Update Query

        </div>


        <form
            method="POST"
            action=""
        >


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
                        if ($query['status'] == "Pending")
                            echo "selected";
                        ?>
                    >
                        Pending
                    </option>


                    <option
                        value="In Progress"
                        <?php
                        if ($query['status'] == "In Progress")
                            echo "selected";
                        ?>
                    >
                        In Progress
                    </option>


                    <option
                        value="Resolved"
                        <?php
                        if ($query['status'] == "Resolved")
                            echo "selected";
                        ?>
                    >
                        Resolved
                    </option>


                    <option
                        value="Closed"
                        <?php
                        if ($query['status'] == "Closed")
                            echo "selected";
                        ?>
                    >
                        Closed
                    </option>

                </select>

            </div>



            <div class="mb-3">

                <label
                    for="reply"
                    class="form-label"
                >

                    Staff Reply

                </label>


                <textarea
                    name="reply"
                    id="reply"
                    rows="6"
                    class="form-control"
                    placeholder="Enter your reply to the student..."
                    required
                ><?php
                echo htmlspecialchars($query['reply'] ?? '');
                ?></textarea>

            </div>



            <div class="d-flex flex-wrap gap-2">

                <a
                    href="staff_queries.php"
                    class="back-btn"
                >

                    ← Back to Queries

                </a>


                <button
                    type="submit"
                    name="update_query"
                    class="update-btn"
                >

                    Update Query

                </button>

            </div>


        </form>

    </div>


</div>



<!-- ==========================================
     SIDEBAR SCRIPT
========================================== -->

<script>

function toggleSidebar() {

    document
        .getElementById("sidebar")
        .classList
        .toggle("show");

}

</script>


<!-- Bootstrap Icons -->

<link
    href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"
    rel="stylesheet"
>


</body>

</html>