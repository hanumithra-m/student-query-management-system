<?php
session_start();
include("config/db.php");

if (
    !isset($_SESSION['staff_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] != "staff"
) {
    header("Location: login.php");
    exit();
}

$staff_id = $_SESSION['staff_id'];
$staff_name = $_SESSION['staff_name'] ?? "Staff";
$responsible_department = $_SESSION['responsible_department'] ?? "";

// Success Messages
$success_message = "";

if (isset($_GET['success'])) {
    if ($_GET['success'] == 3) {
        $success_message = "Query archived successfully.";
    }

    if ($_GET['success'] == 4) {
        $success_message = "Query restored successfully.";
    }
}

// Get Department ID
$department_id = 0;

$stmt = $conn->prepare("
    SELECT id
    FROM departments
    WHERE department_name = ?
    LIMIT 1
");

$stmt->bind_param("s", $responsible_department);
$stmt->execute();

$result_department = $stmt->get_result();

if ($result_department->num_rows > 0) {
    $department_data = $result_department->fetch_assoc();
    $department_id = $department_data['id'];
}

$stmt->close();

// Filter Values
$search = $_GET['search'] ?? "";
$status_filter = $_GET['status'] ?? "";
$category_filter = $_GET['category'] ?? "";

// Get Categories for Filter
$categories = [];

$category_result = $conn->query("
    SELECT id, category_name
    FROM categories
    ORDER BY category_name ASC
");

if ($category_result) {
    while ($category_row = $category_result->fetch_assoc()) {
        $categories[] = $category_row;
    }
}

// Get Queries
$queries = [];

if ($department_id > 0) {
    $sql = "
        SELECT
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
            s.register_no
        FROM queries q
        INNER JOIN categories c
            ON q.category_id = c.id
        INNER JOIN departments d
            ON q.department_id = d.id
        INNER JOIN students s
            ON q.student_id = s.id
        WHERE q.department_id = ?
        AND q.is_archived = 0
    ";

    $params = [$department_id];
    $types = "i";

    // Search Filter
    if ($search != "") {
        $sql .= "
            AND (
                s.name LIKE ?
                OR s.register_no LIKE ?
                OR q.subject LIKE ?
                OR q.description LIKE ?
            )
        ";

        $search_value = "%" . $search . "%";

        $params[] = $search_value;
        $params[] = $search_value;
        $params[] = $search_value;
        $params[] = $search_value;

        $types .= "ssss";
    }

    // Status Filter
    if ($status_filter != "") {
        $sql .= " AND q.status = ? ";

        $params[] = $status_filter;
        $types .= "s";
    }

    // Category Filter
    if ($category_filter != "" && is_numeric($category_filter)) {
        $sql .= " AND q.category_id = ? ";

        $params[] = (int)$category_filter;
        $types .= "i";
    }

    $sql .= " ORDER BY q.created_at DESC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $queries[] = $row;
    }

    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>View Queries - Student Query Management System</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"
        rel="stylesheet">

    <style>
        /* BASIC */

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            color: #333;
            min-height: 100vh;
        }

        /* TOP NAVBAR - MATCHING STAFF DASHBOARD */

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
            min-width: 0;
        }

        .brand-icon {
            width: 28px;
            height: 28px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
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

        /* MOBILE MENU BUTTON */

        .mobile-menu-btn {
            display: none;
            background: transparent;
            border: none;
            color: white;
            font-size: 26px;
            cursor: pointer;
            padding: 0;
        }

        /* SIDEBAR - MATCHING STAFF DASHBOARD */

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

        .sidebar i {
            font-size: 18px;
            flex-shrink: 0;
        }

        /* MAIN CONTENT */

        .main-content {
            margin-left: 240px;
            padding: 100px 30px 30px;
        }

        /* PAGE HEADER */

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            margin-bottom: 25px;
            flex-wrap: wrap;
        }

        .page-title h1 {
            color: #0b1f3a;
            font-size: 28px;
            margin-bottom: 7px;
        }

        .page-title p {
            color: #777;
            font-size: 14px;
        }

        .header-buttons {
            display: flex;
            gap: 10px;
            align-items: center;
            flex-wrap: wrap;
        }

        .pdf-btn {
            background: #dc3545;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: bold;
            transition: 0.3s;
        }

        .pdf-btn:hover {
            background: #b02a37;
        }

        .archived-btn {
            background: #0b1f3a;
            color: white;
            padding: 11px 18px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 14px;
            font-weight: bold;
            transition: 0.3s;
        }

        .archived-btn:hover {
            background: #1b3b64;
        }

        /* SUCCESS MESSAGE */

        .success-message {
            background: #d1e7dd;
            color: #0f5132;
            border: 1px solid #badbcc;
            padding: 13px 16px;
            border-radius: 7px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        /* FILTER BOX */

        .filter-box {
            background: white;
            border-radius: 10px;
            box-shadow: 0 3px 12px rgba(0, 0, 0, 0.08);
            padding: 20px;
            margin-bottom: 25px;
        }

        .filter-title {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #0b1f3a;
            font-size: 17px;
            font-weight: bold;
            margin-bottom: 15px;
        }

        .filter-form {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr auto auto;
            gap: 12px;
            align-items: end;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 7px;
        }

        .filter-group label {
            font-size: 13px;
            font-weight: bold;
            color: #555;
        }

        .filter-input,
        .filter-select {
            width: 100%;
            height: 42px;
            border: 1px solid #d5d9de;
            border-radius: 6px;
            padding: 0 12px;
            font-size: 14px;
            outline: none;
            background: white;
        }

        .filter-input:focus,
        .filter-select:focus {
            border-color: #0b1f3a;
        }

        .filter-btn {
            height: 42px;
            padding: 0 18px;
            border: none;
            border-radius: 6px;
            background: #0b1f3a;
            color: white;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
        }

        .filter-btn:hover {
            background: #1b3b64;
        }

        .clear-btn {
            height: 42px;
            padding: 0 18px;
            border-radius: 6px;
            background: #6c757d;
            color: white;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            font-weight: bold;
        }

        .clear-btn:hover {
            background: #565e64;
        }

        .filter-result {
            margin-top: 15px;
            color: #777;
            font-size: 13px;
        }

        /* TABLE CONTAINER */

        .table-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 3px 12px rgba(0, 0, 0, 0.08);
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 950px;
        }

        th {
            background: #0b1f3a;
            color: white;
            padding: 15px 12px;
            text-align: left;
            font-size: 14px;
        }

        td {
            padding: 14px 12px;
            border-bottom: 1px solid #eeeeee;
            font-size: 14px;
            vertical-align: middle;
        }

        tr:hover td {
            background: #f8f9fa;
        }

        .query-id {
            font-weight: bold;
            color: #0b1f3a;
        }

        .student-name {
            font-weight: bold;
            color: #333;
        }

        .register-no {
            color: #777;
            font-size: 12px;
            margin-top: 3px;
        }

        .category {
            background: #eef3f8;
            color: #0b1f3a;
            padding: 6px 10px;
            border-radius: 5px;
            display: inline-block;
            font-size: 12px;
            font-weight: bold;
        }

        /* STATUS */

        .status {
            padding: 6px 11px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            display: inline-block;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-in-progress {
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

        .status-default {
            background: #e2e3e5;
            color: #41464b;
        }

        /* ACTION BUTTONS */

        .actions {
            display: flex;
            gap: 7px;
            flex-wrap: wrap;
        }

        .action-btn {
            text-decoration: none;
            padding: 7px 10px;
            border-radius: 5px;
            font-size: 12px;
            font-weight: bold;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: 0.3s;
        }

        .view-btn {
            background: #0b1f3a;
            color: white;
        }

        .view-btn:hover {
            background: #1b3b64;
        }

        .pdf-small-btn {
            background: #dc3545;
            color: white;
        }

        .pdf-small-btn:hover {
            background: #b02a37;
        }

        .archive-btn {
            background: #6c757d;
            color: white;
        }

        .archive-btn:hover {
            background: #565e64;
        }

        /* EMPTY STATE */

        .empty-box {
            background: white;
            padding: 60px 25px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 3px 12px rgba(0, 0, 0, 0.08);
        }

        .empty-box i {
            font-size: 55px;
            color: #adb5bd;
            margin-bottom: 15px;
        }

        .empty-box h3 {
            color: #0b1f3a;
            margin-bottom: 8px;
        }

        .empty-box p {
            color: #777;
            font-size: 14px;
        }

        /* RESPONSIVE - MATCHING STAFF DASHBOARD */

        @media (max-width: 1100px) {
            .filter-form {
                grid-template-columns: 1fr 1fr;
            }
        }

        @media (max-width: 992px) {
            .sidebar {
                left: -240px;
                width: 220px;
                transition: left 0.3s ease;
                box-shadow: 4px 0 12px rgba(0, 0, 0, 0.15);
            }

            .sidebar.show {
                left: 0;
            }

            .main-content {
                margin-left: 0;
                padding: 95px 25px 35px;
            }

            .mobile-menu-btn {
                display: block;
            }

            .brand-title {
                font-size: 18px;
            }

            .page-title h1 {
                font-size: 26px;
            }
        }

        @media (max-width: 768px) {
            .dashboard-navbar {
                height: 65px;
                padding: 0 20px;
                justify-content: flex-start;
                gap: 10px;
            }

            .mobile-menu-btn {
                margin-right: 10px;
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

            .brand-title {
                font-size: 16px;
            }

            .brand-icon {
                display: none;
            }

            .profile-icon {
                font-size: 28px;
            }

            .staff-welcome {
                display: none;
            }

            .navbar-right {
                margin-left: auto;
            }

            .main-content {
                padding: 90px 18px 30px;
            }

            .page-title h1 {
                font-size: 24px;
            }

            .page-header {
                align-items: flex-start;
            }

            .header-buttons {
                width: 100%;
            }

            .pdf-btn,
            .archived-btn {
                flex: 1;
                text-align: center;
            }

            .filter-form {
                grid-template-columns: 1fr;
            }

            .filter-btn,
            .clear-btn {
                width: 100%;
            }
        }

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

            .main-content {
                padding: 85px 12px 25px;
            }

            .page-title h1 {
                font-size: 24px;
            }

            .page-title p {
                font-size: 13px;
            }

            .header-buttons {
                flex-direction: column;
                width: 100%;
            }

            .pdf-btn,
            .archived-btn {
                width: 100%;
            }

            .filter-box {
                padding: 18px;
            }
        }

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

            .main-content {
                padding-left: 12px;
                padding-right: 12px;
            }

            .filter-box {
                padding: 15px;
            }
        }
    </style>
</head>

<body>

    <!-- TOP NAVBAR -->

    <nav class="dashboard-navbar">
        <div class="navbar-left">

            <button
                class="mobile-menu-btn"
                onclick="toggleSidebar()"
                type="button"
                aria-label="Toggle menu">

                <i class="bi bi-list"></i>
            </button>

            <div class="brand-icon">
                <i class="bi bi-mortarboard-fill"></i>
            </div>

            <div class="brand-title">
                Student Query Management System
            </div>
        </div>

        <div class="navbar-right">
            <span class="staff-welcome">
                Welcome,
                <?php echo htmlspecialchars($staff_name); ?>
            </span>

            <i class="bi bi-person-circle profile-icon"></i>
        </div>
    </nav>

    <!-- SIDEBAR -->

    <div class="sidebar" id="sidebar">

        <a href="staff_dashboard.php">
            <i class="bi bi-speedometer2"></i>
            <span>Dashboard</span>
        </a>

        <a href="staff_queries.php" class="active">
            <i class="bi bi-list-check"></i>
            <span>Queries</span>
        </a>

        <a href="staff_profile.php">
            <i class="bi bi-person"></i>
            <span>Profile</span>
        </a>

        <a href="staff_change_password.php">
            <i class="bi bi-key"></i>
            <span>Change Password</span>
        </a>

        <a href="logout.php" class="logout">
            <i class="bi bi-box-arrow-right"></i>
            <span>Logout</span>
        </a>

    </div>

    <!-- MAIN CONTENT -->

    <div class="main-content">

        <!-- PAGE HEADER -->

        <div class="page-header">

            <div class="page-title">
                <h1>View Queries</h1>
                <p>Manage queries assigned to your department.</p>
            </div>

            <div class="header-buttons">

                <!-- GENERATE ALL PDF -->

                <a
                    href="generate_all_queries_pdf.php?search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status_filter); ?>&category=<?php echo urlencode($category_filter); ?>"
                    target="_blank"
                    class="pdf-btn"
                    style="padding:11px 20px; display:inline-block;">

                    <i class="bi bi-file-earmark-pdf"></i>
                    Generate All PDF
                </a>

                <!-- ARCHIVED QUERIES -->

                <a
                    href="staff_archived_queries.php"
                    class="archived-btn">

                    <i class="bi bi-archive-fill"></i>
                    Archived Queries
                </a>

            </div>
        </div>

        <!-- SUCCESS MESSAGE -->

        <?php if (!empty($success_message)) { ?>
            <div class="success-message">
                <i class="bi bi-check-circle-fill"></i>
                <?php echo htmlspecialchars($success_message); ?>
            </div>
        <?php } ?>

        <!-- FILTER BOX -->

        <div class="filter-box">

            <div class="filter-title">
                <i class="bi bi-funnel-fill"></i>
                Filter Queries
            </div>

            <form
                method="GET"
                action="staff_queries.php"
                class="filter-form">

                <!-- SEARCH -->

                <div class="filter-group">
                    <label for="search">Search</label>

                    <input
                        type="text"
                        id="search"
                        name="search"
                        class="filter-input"
                        placeholder="Student name, register no, subject..."
                        value="<?php echo htmlspecialchars($search); ?>">
                </div>

                <!-- STATUS -->

                <div class="filter-group">
                    <label for="status">Status</label>

                    <select
                        id="status"
                        name="status"
                        class="filter-select">

                        <option value="">All Status</option>

                        <option
                            value="Pending"
                            <?php
                            if ($status_filter == "Pending") {
                                echo "selected";
                            }
                            ?>>

                            Pending
                        </option>

                        <option
                            value="In Progress"
                            <?php
                            if ($status_filter == "In Progress") {
                                echo "selected";
                            }
                            ?>>

                            In Progress
                        </option>

                        <option
                            value="Resolved"
                            <?php
                            if ($status_filter == "Resolved") {
                                echo "selected";
                            }
                            ?>>

                            Resolved
                        </option>

                        <option
                            value="Closed"
                            <?php
                            if ($status_filter == "Closed") {
                                echo "selected";
                            }
                            ?>>

                            Closed
                        </option>

                    </select>
                </div>

                <!-- CATEGORY -->

                <div class="filter-group">
                    <label for="category">Category</label>

                    <select
                        id="category"
                        name="category"
                        class="filter-select">

                        <option value="">All Categories</option>

                        <?php foreach ($categories as $category) { ?>
                            <option
                                value="<?php echo $category['id']; ?>"
                                <?php
                                if ($category_filter == $category['id']) {
                                    echo "selected";
                                }
                                ?>>

                                <?php
                                echo htmlspecialchars(
                                    $category['category_name']
                                );
                                ?>

                            </option>
                        <?php } ?>

                    </select>
                </div>

                <!-- FILTER BUTTON -->

                <button
                    type="submit"
                    class="filter-btn">

                    <i class="bi bi-funnel-fill"></i>
                    Filter
                </button>

                <!-- CLEAR BUTTON -->

                <a
                    href="staff_queries.php"
                    class="clear-btn">

                    <i class="bi bi-x-circle"></i>
                    Clear
                </a>

            </form>

            <?php
            if (
                $search != "" ||
                $status_filter != "" ||
                $category_filter != ""
            ) {
            ?>

                <div class="filter-result">
                    <i class="bi bi-info-circle"></i>
                    Showing
                    <strong><?php echo count($queries); ?></strong>
                    matching quer<?php echo count($queries) == 1 ? "y" : "ies"; ?>.
                </div>

            <?php } ?>

        </div>

        <!-- QUERIES TABLE -->

        <?php if (count($queries) > 0) { ?>

            <div class="table-container">

                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Student</th>
                            <th>Category</th>
                            <th>Subject</th>
                            <th>Status</th>
                            <th>Created Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($queries as $query) { ?>

                            <tr>

                                <!-- ID -->

                                <td>
                                    <div class="query-id">
                                        #<?php
                                        echo htmlspecialchars($query['id']);
                                        ?>
                                    </div>
                                </td>

                                <!-- STUDENT -->

                                <td>
                                    <div class="student-name">
                                        <?php
                                        echo htmlspecialchars(
                                            $query['student_name']
                                        );
                                        ?>
                                    </div>

                                    <div class="register-no">
                                        <?php
                                        echo htmlspecialchars(
                                            $query['register_no']
                                        );
                                        ?>
                                    </div>
                                </td>

                                <!-- CATEGORY -->

                                <td>
                                    <span class="category">
                                        <?php
                                        echo htmlspecialchars(
                                            $query['category_name']
                                        );
                                        ?>
                                    </span>
                                </td>

                                <!-- SUBJECT -->

                                <td>
                                    <?php
                                    echo htmlspecialchars($query['subject']);
                                    ?>
                                </td>

                                <!-- STATUS -->

                                <td>
                                    <?php
                                    $status = strtolower(
                                        trim($query['status'])
                                    );

                                    $status_class = "status-default";

                                    if ($status == "pending") {
                                        $status_class = "status-pending";
                                    } elseif (
                                        $status == "in progress" ||
                                        $status == "in-progress"
                                    ) {
                                        $status_class = "status-in-progress";
                                    } elseif ($status == "resolved") {
                                        $status_class = "status-resolved";
                                    } elseif ($status == "closed") {
                                        $status_class = "status-closed";
                                    }
                                    ?>

                                    <span class="status <?php echo $status_class; ?>">
                                        <?php
                                        echo htmlspecialchars($query['status']);
                                        ?>
                                    </span>
                                </td>

                                <!-- CREATED DATE -->

                                <td>
                                    <?php
                                    echo date(
                                        "d-m-Y h:i A",
                                        strtotime($query['created_at'])
                                    );
                                    ?>
                                </td>

                                <!-- ACTIONS -->

                                <td>
                                    <div class="actions">

                                        <!-- VIEW -->

                                        <a
                                            href="staff_query_details.php?id=<?php echo $query['id']; ?>"
                                            class="action-btn view-btn">

                                            <i class="bi bi-eye-fill"></i>
                                            View
                                        </a>

                                        <!-- PDF -->

                                        <a
                                            href="generate_query_pdf.php?id=<?php echo $query['id']; ?>"
                                            target="_blank"
                                            class="action-btn pdf-small-btn">

                                            <i class="bi bi-file-earmark-pdf-fill"></i>
                                            PDF
                                        </a>

                                        <!-- ARCHIVE -->

                                        <?php
                                        if (
                                            strtolower(trim($query['status'])) == "resolved" ||
                                            strtolower(trim($query['status'])) == "closed"
                                        ) {
                                        ?>

                                            <a
                                                href="staff_archive_query.php?id=<?php echo $query['id']; ?>"
                                                class="action-btn archive-btn"
                                                onclick="return confirm('Are you sure you want to archive this query?');">

                                                <i class="bi bi-archive-fill"></i>
                                                Archive
                                            </a>

                                        <?php } ?>

                                    </div>
                                </td>

                            </tr>

                        <?php } ?>

                    </tbody>
                </table>

            </div>

        <?php } else { ?>

            <div class="empty-box">
                <i class="bi bi-chat-left-text"></i>

                <h3>No Queries Found</h3>

                <p>
                    <?php
                    if (
                        $search != "" ||
                        $status_filter != "" ||
                        $category_filter != ""
                    ) {
                        echo "No queries match the selected filter.";
                    } else {
                        echo "There are currently no active queries assigned to your department.";
                    }
                    ?>
                </p>
            </div>

        <?php } ?>

    </div>

    <!-- JAVASCRIPT -->

    <script>
        function toggleSidebar() {
            document.getElementById("sidebar").classList.toggle("show");
        }
    </script>

</body>
</html>