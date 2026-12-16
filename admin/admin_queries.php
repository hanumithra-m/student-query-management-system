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


/* =========================================================
   FILTER VALUES
========================================================= */

$search = isset($_GET['search'])
    ? trim($_GET['search'])
    : "";

$status_filter = isset($_GET['status'])
    ? trim($_GET['status'])
    : "";

$category_filter = isset($_GET['category'])
    ? (int)$_GET['category']
    : 0;


/* =========================================================
   ALLOWED STATUS VALUES
========================================================= */

$allowed_statuses = [
    "Pending",
    "In Progress",
    "Resolved",
    "Closed"
];

if (
    $status_filter !== "" &&
    !in_array($status_filter, $allowed_statuses)
) {
    $status_filter = "";
}


/* =========================================================
   FETCH CATEGORIES
========================================================= */

$category_sql = "
    SELECT id, category_name
    FROM categories
    ORDER BY category_name ASC
";

$category_result = mysqli_query($conn, $category_sql);

if (!$category_result) {
    die("Error fetching categories: " . mysqli_error($conn));
}


/* =========================================================
   FETCH ALL QUERIES WITH FILTERS
========================================================= */

$sql = "SELECT
            q.id,
            q.subject,
            q.description,
            q.status,
            q.reply,
            q.created_at,
            q.updated_at,
            q.is_archived,

            c.category_name,
            d.department_name,

            s.name AS student_name,
            s.register_no,

            assigned.name AS assigned_staff,
            resolved.name AS completed_by_staff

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

        WHERE 1=1";


/* =========================================================
   SEARCH FILTER
========================================================= */

if ($search !== "") {

    $safe_search = mysqli_real_escape_string(
        $conn,
        $search
    );

    $sql .= "
        AND (
            s.name LIKE '%$safe_search%'
            OR s.register_no LIKE '%$safe_search%'
            OR q.subject LIKE '%$safe_search%'
            OR q.description LIKE '%$safe_search%'
            OR c.category_name LIKE '%$safe_search%'
            OR d.department_name LIKE '%$safe_search%'
        )
    ";
}


/* =========================================================
   STATUS FILTER
========================================================= */

if ($status_filter !== "") {

    $safe_status = mysqli_real_escape_string(
        $conn,
        $status_filter
    );

    $sql .= "
        AND q.status = '$safe_status'
    ";
}


/* =========================================================
   CATEGORY FILTER
========================================================= */

if ($category_filter > 0) {

    $sql .= "
        AND q.category_id = $category_filter
    ";
}


/* =========================================================
   ORDER
========================================================= */

$sql .= "
    ORDER BY q.created_at DESC
";


$result = mysqli_query($conn, $sql);

if (!$result) {
    die("Error fetching queries: " . mysqli_error($conn));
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

    <title>Queries - Admin Panel</title>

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

        .header-buttons {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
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

        .generate-all-btn {
            background: #dc2626;
            color: white;
            text-decoration: none;
            padding: 10px 18px;
            border-radius: 8px;
            font-size: 14px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: 0.3s;
            font-weight: 600;
        }

        .generate-all-btn:hover {
            background: #b91c1c;
            color: white;
        }

        /* =========================================
           FILTER SECTION
        ========================================= */

        .filter-card {
            background: white;
            border-radius: 14px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 18px rgba(0,0,0,0.08);
        }

        .filter-title {
            color: #071b3a;
            font-size: 16px;
            font-weight: 700;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .filter-form {
            display: grid;
            grid-template-columns: 1.5fr 1fr 1fr auto auto;
            gap: 12px;
            align-items: end;
        }

        .filter-group label {
            display: block;
            color: #555;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 6px;
        }

        .filter-control {
            width: 100%;
            height: 42px;
            border: 1px solid #d8dee8;
            border-radius: 8px;
            padding: 0 12px;
            font-size: 14px;
            outline: none;
            background: white;
            color: #333;
        }

        .filter-control:focus {
            border-color: #1261c9;
            box-shadow: 0 0 0 3px rgba(18,97,201,0.10);
        }

        .filter-btn {
            height: 42px;
            border: none;
            background: #1261c9;
            color: white;
            padding: 0 18px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            cursor: pointer;
            transition: 0.3s;
            text-decoration: none;
        }

        .filter-btn:hover {
            background: #0d4fa8;
            color: white;
        }

        .reset-btn {
            height: 42px;
            border: none;
            background: #e5e7eb;
            color: #374151;
            padding: 0 18px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            text-decoration: none;
            transition: 0.3s;
        }

        .reset-btn:hover {
            background: #d1d5db;
            color: #111827;
        }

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
            min-width: 1250px;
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

        .query-id {
            font-weight: 700;
            color: #1261c9;
            white-space: nowrap;
        }

        .student-name {
            font-weight: 600;
            color: #071b3a;
            white-space: nowrap;
        }

        .register-no {
            white-space: nowrap;
        }

        .subject {
            font-weight: 600;
            color: #333;
            max-width: 220px;
        }

        .category {
            background: #eef6ff;
            color: #1261c9;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
            white-space: nowrap;
        }

        .department {
            white-space: nowrap;
        }

        .staff-name {
            font-weight: 600;
            color: #071b3a;
            white-space: nowrap;
        }

        .not-assigned,
        .not-completed {
            color: #888;
            font-size: 13px;
            white-space: nowrap;
        }

        .status {
            padding: 6px 11px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
            white-space: nowrap;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-in-progress {
            background: #e0f2fe;
            color: #0369a1;
        }

        .status-resolved {
            background: #d1fae5;
            color: #065f46;
        }

        .status-closed {
            background: #e5e7eb;
            color: #374151;
        }

        .status-default {
            background: #f1f5f9;
            color: #475569;
        }

        .archived-badge {
            background: #ede9fe;
            color: #6d28d9;
            padding: 5px 9px;
            border-radius: 15px;
            font-size: 11px;
            font-weight: 600;
            display: inline-block;
            margin-left: 5px;
        }

        .action-buttons {
            display: flex;
            gap: 7px;
            white-space: nowrap;
        }

        .action-btn {
            width: 35px;
            height: 35px;
            border-radius: 7px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            transition: 0.3s;
        }

        .view-btn {
            background: #e8f1ff;
            color: #1261c9;
        }

        .view-btn:hover {
            background: #1261c9;
            color: white;
        }

        .pdf-btn {
            background: #ffe9e9;
            color: #dc2626;
        }

        .pdf-btn:hover {
            background: #dc2626;
            color: white;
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

        .menu-btn {
            display: none;
            border: none;
            background: transparent;
            color: white;
            font-size: 24px;
        }

        .modal-content {
            border: none;
            border-radius: 14px;
            overflow: hidden;
        }

        .modal-header {
            background: #071b3a;
            color: white;
        }

        .modal-header .btn-close {
            filter: invert(1);
        }

        .detail-label {
            font-size: 12px;
            color: #777;
            margin-bottom: 4px;
        }

        .detail-value {
            font-size: 14px;
            color: #071b3a;
            font-weight: 600;
        }

        .description-box,
        .reply-box {
            background: #f7f9fc;
            border-radius: 10px;
            padding: 15px;
            color: #555;
            line-height: 1.6;
            white-space: pre-wrap;
            word-break: break-word;
        }

        .reply-box {
            background: #eef6ff;
        }

        @media (max-width: 1100px) {

            .filter-form {
                grid-template-columns: 1fr 1fr;
            }

            .filter-group:first-child {
                grid-column: 1 / -1;
            }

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

            .page-header {
                align-items: flex-start;
                flex-direction: column;
            }

            .page-header h1 {
                font-size: 24px;
            }

            .header-buttons {
                width: 100%;
            }

            .back-btn,
            .generate-all-btn {
                justify-content: center;
            }

            .filter-form {
                grid-template-columns: 1fr;
            }

            .filter-group:first-child {
                grid-column: auto;
            }

            .filter-btn,
            .reset-btn {
                width: 100%;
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

            .header-buttons {
                flex-direction: column;
                align-items: stretch;
            }

            .back-btn,
            .generate-all-btn {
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
            Welcome,
            <?php
            echo htmlspecialchars(
                $_SESSION['admin_username']
            );
            ?>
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

    <a
        href="admin_queries.php"
        class="active"
    >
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

    <a
        href="admin_logout.php"
        class="logout"
    >
        <i class="bi bi-box-arrow-right"></i>
        Logout
    </a>

</div>


<div class="main-content">


    <div class="page-header">

        <div>

            <h1>
                All Queries
            </h1>

            <p>
                View all student queries submitted through the system.
            </p>

        </div>


        <div class="header-buttons">

            <!-- GENERATE ALL PDF -->

            <a
                href="../generate_all_queries_pdf.php<?php
                    $pdf_params = [];

                    if ($search !== "") {
                        $pdf_params['search'] = $search;
                    }

                    if ($status_filter !== "") {
                        $pdf_params['status'] = $status_filter;
                    }

                    if ($category_filter > 0) {
                        $pdf_params['category'] = $category_filter;
                    }

                    if (!empty($pdf_params)) {
                        echo '?' . http_build_query($pdf_params);
                    }
                ?>"
                class="generate-all-btn"
                target="_blank"
                title="Generate All Queries PDF"
            >

                <i class="bi bi-file-earmark-pdf-fill"></i>

                Generate All PDF

            </a>


            <!-- DASHBOARD -->

            <a
                href="admin_dashboard.php"
                class="back-btn"
            >

                <i class="bi bi-arrow-left"></i>

                Dashboard

            </a>

        </div>

    </div>


    <!-- =========================================
         FILTER SECTION
    ========================================== -->

    <div class="filter-card">

        <div class="filter-title">

            <i class="bi bi-funnel-fill"></i>

            Filter Queries

        </div>


        <form
            method="GET"
            action="admin_queries.php"
            class="filter-form"
        >


            <!-- SEARCH -->

            <div class="filter-group">

                <label>
                    Search
                </label>

                <input
                    type="text"
                    name="search"
                    class="filter-control"
                    placeholder="Student, Register No, Subject, Department..."
                    value="<?php echo htmlspecialchars($search); ?>"
                >

            </div>


            <!-- CATEGORY -->

            <div class="filter-group">

                <label>
                    Filter by Category
                </label>

                <select
                    name="category"
                    class="filter-control"
                >

                    <option value="0">
                        All Categories
                    </option>

                    <?php while ($category = mysqli_fetch_assoc($category_result)) { ?>

                        <option
                            value="<?php echo $category['id']; ?>"
                            <?php
                            if (
                                $category_filter ==
                                $category['id']
                            ) {
                                echo "selected";
                            }
                            ?>
                        >

                            <?php
                            echo htmlspecialchars(
                                $category['category_name']
                            );
                            ?>

                        </option>

                    <?php } ?>

                </select>

            </div>


            <!-- STATUS -->

            <div class="filter-group">

                <label>
                    Status
                </label>

                <select
                    name="status"
                    class="filter-control"
                >

                    <option value="">
                        All Status
                    </option>

                    <option
                        value="Pending"
                        <?php
                        if ($status_filter === "Pending") {
                            echo "selected";
                        }
                        ?>
                    >
                        Pending
                    </option>

                    <option
                        value="In Progress"
                        <?php
                        if ($status_filter === "In Progress") {
                            echo "selected";
                        }
                        ?>
                    >
                        In Progress
                    </option>

                    <option
                        value="Resolved"
                        <?php
                        if ($status_filter === "Resolved") {
                            echo "selected";
                        }
                        ?>
                    >
                        Resolved
                    </option>

                    <option
                        value="Closed"
                        <?php
                        if ($status_filter === "Closed") {
                            echo "selected";
                        }
                        ?>
                    >
                        Closed
                    </option>

                </select>

            </div>


            <!-- FILTER BUTTON -->

            <div class="filter-group">

                <button
                    type="submit"
                    class="filter-btn"
                >

                    <i class="bi bi-funnel"></i>

                    Filter

                </button>

            </div>


            <!-- RESET BUTTON -->

            <div class="filter-group">

                <a
                    href="admin_queries.php"
                    class="reset-btn"
                >

                    <i class="bi bi-arrow-counterclockwise"></i>

                    Reset

                </a>

            </div>


        </form>

    </div>


    <!-- SUMMARY -->

    <div class="summary-card">

        <div class="summary-icon">

            <i class="bi bi-list-check"></i>

        </div>


        <div class="summary-text">

            <h3>

                <?php
                echo mysqli_num_rows($result);
                ?>

            </h3>

            <p>
                Queries Found
            </p>

        </div>

    </div>


    <div class="table-card">

        <?php if (mysqli_num_rows($result) > 0) { ?>

            <div class="table-responsive">

                <table>

                    <thead>

                        <tr>

                            <th>
                                Query ID
                            </th>

                            <th>
                                Student
                            </th>

                            <th>
                                Register No.
                            </th>

                            <th>
                                Subject
                            </th>

                            <th>
                                Category
                            </th>

                            <th>
                                Department
                            </th>

                            <th>
                                Status
                            </th>

                            <th>
                                Handled By Staff
                            </th>

                            <th>
                                Date
                            </th>

                            <th>
                                Action
                            </th>

                        </tr>

                    </thead>


                    <tbody>

                        <?php while ($query = mysqli_fetch_assoc($result)) { ?>

                            <?php

                            $status =
                                strtolower(
                                    trim(
                                        $query['status']
                                    )
                                );

                            $status_class =
                                "status-default";

                            if ($status === "pending") {

                                $status_class =
                                    "status-pending";

                            } elseif (
                                $status === "in progress" ||
                                $status === "in-progress"
                            ) {

                                $status_class =
                                    "status-in-progress";

                            } elseif ($status === "resolved") {

                                $status_class =
                                    "status-resolved";

                            } elseif ($status === "closed") {

                                $status_class =
                                    "status-closed";
                            }

                            ?>

                            <tr>

                                <td>

                                    <span class="query-id">

                                        #<?php
                                        echo htmlspecialchars(
                                            $query['id']
                                        );
                                        ?>

                                    </span>

                                </td>


                                <td>

                                    <span class="student-name">

                                        <?php
                                        echo htmlspecialchars(
                                            $query['student_name']
                                        );
                                        ?>

                                    </span>

                                </td>


                                <td>

                                    <span class="register-no">

                                        <?php
                                        echo htmlspecialchars(
                                            $query['register_no']
                                        );
                                        ?>

                                    </span>

                                </td>


                                <td>

                                    <div class="subject">

                                        <?php
                                        echo htmlspecialchars(
                                            $query['subject']
                                        );
                                        ?>

                                    </div>

                                </td>


                                <td>

                                    <span class="category">

                                        <?php
                                        echo htmlspecialchars(
                                            $query['category_name']
                                        );
                                        ?>

                                    </span>

                                </td>


                                <td>

                                    <span class="department">

                                        <?php
                                        echo htmlspecialchars(
                                            $query['department_name']
                                        );
                                        ?>

                                    </span>

                                </td>


                                <td>

                                    <span
                                        class="status <?php echo $status_class; ?>"
                                    >

                                        <?php
                                        echo htmlspecialchars(
                                            $query['status']
                                        );
                                        ?>

                                    </span>


                                    <?php
                                    if (
                                        (int)$query['is_archived'] === 1
                                    ) {
                                    ?>

                                        <span class="archived-badge">
                                            Archived
                                        </span>

                                    <?php } ?>

                                </td>


                                <td>

                                    <?php
                                    if (
                                        !empty(
                                            $query['assigned_staff']
                                        )
                                    ) {
                                    ?>

                                        <span class="staff-name">

                                            <i class="bi bi-person-check"></i>

                                            <?php
                                            echo htmlspecialchars(
                                                $query['assigned_staff']
                                            );
                                            ?>

                                        </span>

                                    <?php
                                    } else {
                                    ?>

                                        <span class="not-assigned">
                                            Not Assigned Yet
                                        </span>

                                    <?php } ?>

                                </td>


                                <td>

                                    <?php

                                    echo date(
                                        "d-m-Y",
                                        strtotime(
                                            $query['created_at']
                                        )
                                    );

                                    ?>

                                </td>


                                <td>

                                    <div class="action-buttons">

                                        <button
                                            type="button"
                                            class="action-btn view-btn"
                                            data-bs-toggle="modal"
                                            data-bs-target="#queryModal<?php echo $query['id']; ?>"
                                            title="View Query"
                                        >

                                            <i class="bi bi-eye"></i>

                                        </button>


                                        <a
                                            href="../generate_query_pdf.php?id=<?php echo $query['id']; ?>"
                                            class="action-btn pdf-btn"
                                            target="_blank"
                                            title="Generate PDF"
                                        >

                                            <i class="bi bi-file-earmark-pdf"></i>

                                        </a>

                                    </div>

                                </td>

                            </tr>


                            <!-- VIEW QUERY MODAL -->

                            <div
                                class="modal fade"
                                id="queryModal<?php echo $query['id']; ?>"
                                tabindex="-1"
                                aria-hidden="true"
                            >

                                <div
                                    class="modal-dialog modal-lg modal-dialog-centered"
                                >

                                    <div class="modal-content">

                                        <div class="modal-header">

                                            <h5 class="modal-title">

                                                <i class="bi bi-list-check"></i>

                                                Query #<?php
                                                echo htmlspecialchars(
                                                    $query['id']
                                                );
                                                ?>

                                            </h5>


                                            <button
                                                type="button"
                                                class="btn-close"
                                                data-bs-dismiss="modal"
                                            ></button>

                                        </div>


                                        <div class="modal-body">

                                            <div class="row g-4">


                                                <div class="col-md-4">

                                                    <div class="detail-label">
                                                        Student
                                                    </div>

                                                    <div class="detail-value">

                                                        <?php
                                                        echo htmlspecialchars(
                                                            $query['student_name']
                                                        );
                                                        ?>

                                                    </div>

                                                </div>


                                                <div class="col-md-4">

                                                    <div class="detail-label">
                                                        Register Number
                                                    </div>

                                                    <div class="detail-value">

                                                        <?php
                                                        echo htmlspecialchars(
                                                            $query['register_no']
                                                        );
                                                        ?>

                                                    </div>

                                                </div>


                                                <div class="col-md-4">

                                                    <div class="detail-label">
                                                        Status
                                                    </div>

                                                    <div class="detail-value">

                                                        <?php
                                                        echo htmlspecialchars(
                                                            $query['status']
                                                        );
                                                        ?>

                                                    </div>

                                                </div>


                                                <div class="col-md-6">

                                                    <div class="detail-label">
                                                        Category
                                                    </div>

                                                    <div class="detail-value">

                                                        <?php
                                                        echo htmlspecialchars(
                                                            $query['category_name']
                                                        );
                                                        ?>

                                                    </div>

                                                </div>


                                                <div class="col-md-6">

                                                    <div class="detail-label">
                                                        Department
                                                    </div>

                                                    <div class="detail-value">

                                                        <?php
                                                        echo htmlspecialchars(
                                                            $query['department_name']
                                                        );
                                                        ?>

                                                    </div>

                                                </div>


                                                <div class="col-md-6">

                                                    <div class="detail-label">
                                                        Submitted Date
                                                    </div>

                                                    <div class="detail-value">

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


                                                <div class="col-md-6">

                                                    <div class="detail-label">
                                                        Last Updated
                                                    </div>

                                                    <div class="detail-value">

                                                        <?php

                                                        if (
                                                            !empty(
                                                                $query['updated_at']
                                                            )
                                                        ) {

                                                            echo date(
                                                                "d-m-Y h:i A",
                                                                strtotime(
                                                                    $query['updated_at']
                                                                )
                                                            );

                                                        } else {

                                                            echo "-";

                                                        }

                                                        ?>

                                                    </div>

                                                </div>


                                                <div class="col-md-6">

                                                    <div class="detail-label">
                                                        Handled By Staff
                                                    </div>

                                                    <div class="detail-value">

                                                        <?php

                                                        if (
                                                            !empty(
                                                                $query['assigned_staff']
                                                            )
                                                        ) {

                                                            echo htmlspecialchars(
                                                                $query['assigned_staff']
                                                            );

                                                        } else {

                                                            echo "Not Assigned Yet";

                                                        }

                                                        ?>

                                                    </div>

                                                </div>


                                                <div class="col-md-6">

                                                    <div class="detail-label">
                                                        Completed By Staff
                                                    </div>

                                                    <div class="detail-value">

                                                        <?php

                                                        if (
                                                            !empty(
                                                                $query['completed_by_staff']
                                                            )
                                                        ) {

                                                            echo htmlspecialchars(
                                                                $query['completed_by_staff']
                                                            );

                                                        } else {

                                                            echo "Not Completed Yet";

                                                        }

                                                        ?>

                                                    </div>

                                                </div>


                                                <div class="col-12">

                                                    <div class="detail-label">
                                                        Subject
                                                    </div>

                                                    <div class="detail-value">

                                                        <?php
                                                        echo htmlspecialchars(
                                                            $query['subject']
                                                        );
                                                        ?>

                                                    </div>

                                                </div>


                                                <div class="col-12">

                                                    <div class="detail-label">
                                                        Description
                                                    </div>

                                                    <div class="description-box">

                                                        <?php

                                                        echo nl2br(
                                                            htmlspecialchars(
                                                                $query['description']
                                                            )
                                                        );

                                                        ?>

                                                    </div>

                                                </div>


                                                <div class="col-12">

                                                    <div class="detail-label">
                                                        Staff Reply
                                                    </div>

                                                    <div class="reply-box">

                                                        <?php

                                                        if (
                                                            !empty(
                                                                trim(
                                                                    $query['reply'] ?? ""
                                                                )
                                                            )
                                                        ) {

                                                            echo nl2br(
                                                                htmlspecialchars(
                                                                    $query['reply']
                                                                )
                                                            );

                                                        } else {

                                                            echo "No reply yet.";

                                                        }

                                                        ?>

                                                    </div>

                                                </div>


                                            </div>

                                        </div>


                                        <div class="modal-footer">

                                            <a
                                                href="../generate_query_pdf.php?id=<?php echo $query['id']; ?>"
                                                class="btn btn-danger"
                                                target="_blank"
                                            >

                                                <i class="bi bi-file-earmark-pdf"></i>

                                                Generate PDF

                                            </a>


                                            <button
                                                type="button"
                                                class="btn btn-secondary"
                                                data-bs-dismiss="modal"
                                            >

                                                Close

                                            </button>

                                        </div>

                                    </div>

                                </div>

                            </div>

                        <?php } ?>

                    </tbody>

                </table>

            </div>


        <?php } else { ?>

            <div class="empty-state">

                <i class="bi bi-inbox"></i>

                <h4>
                    No Queries Found
                </h4>

                <p>
                    No queries match the selected filters.
                </p>

            </div>

        <?php } ?>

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


<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js">
</script>


</body>

</html>