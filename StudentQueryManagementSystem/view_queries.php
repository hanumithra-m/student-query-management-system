<?php
session_start();
include("config/db.php");

if (!isset($_SESSION['student_id']) || $_SESSION['role'] != "student") {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION['student_id'];
$student_name = $_SESSION['student_name'];
$success_message = "";

if (isset($_GET['success']) && $_GET['success'] == "3") {
    $success_message = "Query archived successfully.";
}

$selected_status = isset($_GET['status']) ? $_GET['status'] : 'all';

$allowed_status = array(
    'all',
    'pending',
    'in-progress',
    'resolved',
    'closed'
);

if (!in_array($selected_status, $allowed_status)) {
    $selected_status = 'all';
}

$selected_category = isset($_GET['category']) ? $_GET['category'] : 'all';

if ($selected_category !== 'all' && !ctype_digit($selected_category)) {
    $selected_category = 'all';
}

$categories = array();

$category_stmt = $conn->prepare("
    SELECT id, category_name
    FROM categories
    ORDER BY category_name ASC
");

$category_stmt->execute();
$category_result = $category_stmt->get_result();

while ($category_row = $category_result->fetch_assoc()) {
    $categories[] = $category_row;
}

$category_stmt->close();

$queries = array();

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
        assigned.name AS assigned_staff,
        rs.name AS completed_by_staff
    FROM queries q
    INNER JOIN categories c
        ON q.category_id = c.id
    INNER JOIN departments d
        ON q.department_id = d.id
    LEFT JOIN staff assigned
        ON q.assigned_staff_id = assigned.id
    LEFT JOIN staff rs
        ON q.resolved_by_staff_id = rs.id
    WHERE q.student_id = ?
    AND q.is_archived = 0
";

$params = array($student_id);
$types = "i";

if ($selected_status != 'all') {

    $status_map = array(
        'pending' => 'Pending',
        'in-progress' => 'In Progress',
        'resolved' => 'Resolved',
        'closed' => 'Closed'
    );

    $status_value = $status_map[$selected_status];

    $sql .= " AND q.status = ?";
    $types .= "s";
    $params[] = $status_value;
}

if ($selected_category != 'all') {
    $sql .= " AND q.category_id = ?";
    $types .= "i";
    $params[] = (int)$selected_category;
}

$sql .= " ORDER BY q.created_at DESC";

$stmt = $conn->prepare($sql);

$bind_values = array();
$bind_values[] = $types;

foreach ($params as $key => $value) {
    $bind_values[] = &$params[$key];
}

call_user_func_array(array($stmt, 'bind_param'), $bind_values);

$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $queries[] = $row;
}

$stmt->close();

$filter_title = "All Queries";

if ($selected_status == "pending") {
    $filter_title = "Pending Queries";
} elseif ($selected_status == "in-progress") {
    $filter_title = "In Progress Queries";
} elseif ($selected_status == "resolved") {
    $filter_title = "Resolved Queries";
} elseif ($selected_status == "closed") {
    $filter_title = "Closed Queries";
}

if ($selected_category != 'all') {
    foreach ($categories as $cat) {
        if ((string)$cat['id'] === (string)$selected_category) {
            $filter_title .= " - " . $cat['category_name'];
            break;
        }
    }
}

$pdf_status = "";

if ($selected_status == "pending") {
    $pdf_status = "Pending";
} elseif ($selected_status == "in-progress") {
    $pdf_status = "In Progress";
} elseif ($selected_status == "resolved") {
    $pdf_status = "Resolved";
} elseif ($selected_status == "closed") {
    $pdf_status = "Closed";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Queries - Student Query Management System</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link
        rel="stylesheet"
        href="css/style.css?v=3">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #f5f7fb;
            font-family: Arial, sans-serif;
        }

        /* NAVBAR */

        .top-navbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: 70px;
            background: #071b3a;
            z-index: 1000;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 25px;
            color: white;
        }

        .navbar-left {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .menu-btn {
            display: none;
            border: none;
            background: transparent;
            color: white;
            font-size: 25px;
            cursor: pointer;
        }

        .brand-icon {
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .brand-icon i {
            font-size: 28px;
        }

        .navbar-title {
            font-size: 20px;
            font-weight: 600;
            white-space: nowrap;
        }

        .navbar-right {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .user-icon {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: #1261c9;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 18px;
        }

        .user-name {
            font-size: 15px;
            font-weight: 500;
        }

        /* SIDEBAR - MATCHES DASHBOARD */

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

        .sidebar a.active {
            background: #1261c9;
            color: white;
        }

        .sidebar .logout-link {
            margin-top: 0;
            color: #ffb3b3;
        }

        .sidebar .logout-link:hover {
            background: #8b1e1e;
            color: white;
        }

        /* MAIN CONTENT */

        .main-content {
            margin-left: 240px;
            padding: 100px 35px 40px;
            min-height: 100vh;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            margin-bottom: 25px;
        }

        .page-title {
            margin: 0;
            color: #071b3a;
            font-size: 30px;
            font-weight: 700;
        }

        .page-subtitle {
            margin-top: 6px;
            color: #6c757d;
            font-size: 14px;
        }

        .archive-btn {
            text-decoration: none;
            background: #071b3a;
            color: white;
            padding: 10px 17px;
            border-radius: 7px;
            font-size: 14px;
            white-space: nowrap;
        }

        .archive-btn:hover {
            background: #1261c9;
            color: white;
        }

        .generate-all-btn {
            text-decoration: none;
            background: #198754;
            color: white;
            padding: 10px 17px;
            border-radius: 7px;
            font-size: 14px;
            white-space: nowrap;
        }

        .generate-all-btn:hover {
            background: #146c43;
            color: white;
        }

        .header-buttons {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* SUCCESS MESSAGE */

        .success-message {
            background: #d1e7dd;
            color: #0f5132;
            border: 1px solid #badbcc;
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        /* FILTER */

        .filter-section {
            background: white;
            padding: 18px 20px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 25px;
        }

        .filter-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
        }

        .filter-label {
            color: #071b3a;
            font-size: 16px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .filter-form {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 10px;
            flex-wrap: wrap;
        }

        .filter-select {
            min-width: 210px;
            border: 1px solid #ced4da;
            border-radius: 7px;
            padding: 9px 12px;
            font-size: 14px;
            outline: none;
            background: white;
        }

        .filter-select:focus {
            border-color: #1261c9;
            box-shadow: 0 0 0 0.15rem rgba(18,97,201,0.15);
        }

        .filter-btn {
            border: none;
            background: #1261c9;
            color: white;
            padding: 9px 17px;
            border-radius: 7px;
            font-size: 14px;
        }

        .filter-btn:hover {
            background: #0d4fa8;
        }

        /* QUERY CARD */

        .query-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            overflow: hidden;
        }

        .query-card-header {
            padding: 20px 22px;
            border-bottom: 1px solid #e9ecef;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .query-card-title {
            margin: 0;
            color: #071b3a;
            font-size: 19px;
            font-weight: 600;
        }

        .query-count {
            background: #e8f1ff;
            color: #1261c9;
            padding: 5px 11px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
        }

        .table-responsive {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            margin: 0;
        }

        th {
            background: #f8f9fa !important;
            color: #071b3a !important;
            font-size: 13px;
            white-space: nowrap;
        }

        td {
            font-size: 14px;
            vertical-align: middle;
        }

        .subject-text {
            font-weight: 600;
            color: #071b3a;
            max-width: 230px;
        }

        /* STATUS BADGES */

        .status-badge {
            display: inline-block;
            padding: 6px 11px;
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

        .view-btn {
            background: #1261c9;
            color: white;
            border: none;
            padding: 7px 12px;
            border-radius: 6px;
            font-size: 13px;
        }

        .view-btn:hover {
            background: #0d4fa8;
            color: white;
        }

        .pdf-btn {
            background: #dc3545;
            color: white;
            border: none;
            padding: 7px 12px;
            border-radius: 6px;
            font-size: 13px;
            text-decoration: none;
            display: inline-block;
        }

        .pdf-btn:hover {
            background: #bb2d3b;
            color: white;
        }

        .archive-query-btn {
            background: #6c757d;
            color: white;
            border: none;
            padding: 7px 12px;
            border-radius: 6px;
            font-size: 13px;
            text-decoration: none;
            display: inline-block;
        }

        .archive-query-btn:hover {
            background: #565e64;
            color: white;
        }

        .action-buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }

        .staff-name {
            font-size: 13px;
            color: #0f5132;
            font-weight: 600;
        }

        .not-completed {
            font-size: 13px;
            color: #6c757d;
        }

        /* EMPTY STATE */

        .empty-state {
            text-align: center;
            padding: 60px 20px;
        }

        .empty-state i {
            font-size: 55px;
            color: #adb5bd;
        }

        .empty-state h4 {
            margin-top: 15px;
            color: #071b3a;
            font-size: 20px;
        }

        .empty-state p {
            color: #6c757d;
            margin-bottom: 20px;
        }

        .raise-query-btn {
            display: inline-block;
            text-decoration: none;
            background: #1261c9;
            color: white;
            padding: 10px 18px;
            border-radius: 7px;
        }

        .raise-query-btn:hover {
            background: #0d4fa8;
            color: white;
        }

        /* MODAL */

        .modal-header {
            background: #071b3a;
            color: white;
        }

        .modal-header .btn-close {
            filter: brightness(0) invert(1);
        }

        .detail-label {
            font-size: 12px;
            color: #6c757d;
            margin-bottom: 4px;
        }

        .detail-value {
            font-size: 14px;
            color: #212529;
            margin-bottom: 15px;
        }

        .description-box,
        .reply-box {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            white-space: pre-wrap;
            word-break: break-word;
        }

        .reply-box {
            background: #e8f1ff;
        }

        /* RESPONSIVE */

        @media (max-width: 991px) {
            .sidebar {
                left: -240px;
                transition: 0.3s;
            }

            .sidebar.show {
                left: 0;
            }

            .main-content {
                margin-left: 0;
                padding: 95px 20px 35px;
            }

            .menu-btn {
                display: block;
            }

            .filter-row {
                align-items: flex-start;
                flex-direction: column;
            }

            .filter-form {
                width: 100%;
            }

            .filter-select {
                flex: 1;
                width: 100%;
                min-width: 0;
            }
        }

        @media (max-width: 767px) {
            .brand-icon {
                display: none;
            }

            .top-navbar {
                padding: 0 15px;
            }

            .navbar-title {
                font-size: 17px;
            }

            .user-name {
                display: none;
            }

            .page-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .page-title {
                font-size: 25px;
            }

            .header-buttons {
                width: 100%;
                flex-direction: column;
            }

            .archive-btn,
            .generate-all-btn {
                width: 100%;
                text-align: center;
            }

            .filter-form {
                flex-direction: column;
                align-items: stretch;
            }

            .filter-select,
            .filter-btn {
                width: 100%;
            }

            .query-card-header {
                padding: 16px;
            }

            th,
            td {
                font-size: 12px;
                white-space: nowrap;
            }

            .subject-text {
                max-width: 160px;
                white-space: normal;
            }
        }

        @media (max-width: 480px) {
            .main-content {
                padding-left: 12px;
                padding-right: 12px;
            }

            .navbar-title {
                font-size: 15px;
            }

            .query-card-title {
                font-size: 16px;
            }

            .query-count {
                font-size: 11px;
            }

            .filter-section {
                padding: 15px;
            }
        }
    </style>
</head>

<body>

    <!-- TOP NAVBAR -->

    <div class="top-navbar">
        <div class="navbar-left">

            <button
                class="menu-btn"
                onclick="toggleSidebar()"
                type="button">
                <i class="bi bi-list"></i>
            </button>

            <div class="brand-icon">
                <i class="bi bi-mortarboard-fill"></i>
            </div>

            <div class="navbar-title">
                Student Query Management System
            </div>
        </div>

        <div class="navbar-right">
            <div class="user-icon">
                <i class="bi bi-person"></i>
            </div>

            <span class="user-name">
                <?php echo htmlspecialchars($student_name); ?>
            </span>
        </div>
    </div>

    <!-- SIDEBAR -->

    <div class="sidebar" id="sidebar">

        <a href="student_dashboard.php">
            <i class="bi bi-speedometer2"></i>
            <span>Dashboard</span>
        </a>

        <a href="submit_query.php">
            <i class="bi bi-plus-circle"></i>
            <span>Raise Query</span>
        </a>

        <a href="view_queries.php" class="active">
            <i class="bi bi-list-check"></i>
            <span>My Queries</span>
        </a>

        <a href="student_profile.php">
            <i class="bi bi-person-circle"></i>
            <span>Profile</span>
        </a>

        <a href="student_change_password.php">
            <i class="bi bi-lock"></i>
            <span>Change Password</span>
        </a>

        <a href="logout.php" class="logout-link">
            <i class="bi bi-box-arrow-right"></i>
            <span>Logout</span>
        </a>

    </div>

    <!-- MAIN CONTENT -->

    <div class="main-content">

        <!-- PAGE HEADER -->

        <div class="page-header">
            <div>
                <h1 class="page-title">My Queries</h1>
                <p class="page-subtitle">
                    View and track all your submitted queries.
                </p>
            </div>

            <div class="header-buttons">

                <a
                    href="archived_queries.php"
                    class="archive-btn">
                    <i class="bi bi-archive"></i>
                    Archived Queries
                </a>

                <a
                    href="generate_all_queries_pdf.php?status=<?php echo urlencode($pdf_status); ?>&category=<?php echo urlencode($selected_category); ?>"
                    target="_blank"
                    class="generate-all-btn">
                    <i class="bi bi-file-earmark-pdf"></i>
                    Generate All PDF
                </a>

            </div>
        </div>

        <!-- SUCCESS MESSAGE -->

        <?php if ($success_message != "") { ?>
            <div class="success-message">
                <i class="bi bi-check-circle"></i>
                <?php echo htmlspecialchars($success_message); ?>
            </div>
        <?php } ?>

        <!-- FILTER SECTION -->

        <div class="filter-section">
            <div class="filter-row">

                <div class="filter-label">
                    <i class="bi bi-funnel"></i>
                    Filter Queries
                </div>

                <form
                    method="GET"
                    action="view_queries.php"
                    class="filter-form">

                    <select name="status" class="filter-select">

                        <option
                            value="all"
                            <?php echo ($selected_status == "all") ? "selected" : ""; ?>>
                            All Status
                        </option>

                        <option
                            value="pending"
                            <?php echo ($selected_status == "pending") ? "selected" : ""; ?>>
                            Pending
                        </option>

                        <option
                            value="in-progress"
                            <?php echo ($selected_status == "in-progress") ? "selected" : ""; ?>>
                            In Progress
                        </option>

                        <option
                            value="resolved"
                            <?php echo ($selected_status == "resolved") ? "selected" : ""; ?>>
                            Resolved
                        </option>

                        <option
                            value="closed"
                            <?php echo ($selected_status == "closed") ? "selected" : ""; ?>>
                            Closed
                        </option>

                    </select>

                    <select name="category" class="filter-select">

                        <option
                            value="all"
                            <?php echo ($selected_category == "all") ? "selected" : ""; ?>>
                            All Categories
                        </option>

                        <?php foreach ($categories as $category) { ?>
                            <option
                                value="<?php echo htmlspecialchars($category['id']); ?>"
                                <?php echo ((string)$selected_category === (string)$category['id']) ? "selected" : ""; ?>>
                                <?php echo htmlspecialchars($category['category_name']); ?>
                            </option>
                        <?php } ?>

                    </select>

                    <button type="submit" class="filter-btn">
                        <i class="bi bi-funnel"></i>
                        Apply Filter
                    </button>

                </form>

            </div>
        </div>

        <!-- QUERY CARD -->

        <div class="query-card">

            <div class="query-card-header">
                <h2 class="query-card-title">
                    <?php echo htmlspecialchars($filter_title); ?>
                </h2>

                <span class="query-count">
                    <?php echo count($queries); ?>
                    Query<?php echo count($queries) != 1 ? "ies" : ""; ?>
                </span>
            </div>

            <?php if (count($queries) > 0) { ?>

                <div class="table-responsive">

                    <table class="table table-hover align-middle mb-0">

                        <thead>
                            <tr>
                                <th>Query ID</th>
                                <th>Subject</th>
                                <th>Category</th>
                                <th>Department</th>
                                <th>Status</th>
                                <th>Handled By Staff</th>
                                <th>Date</th>
                                <th>Action</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($queries as $query) { ?>

                                <tr>

                                    <td>
                                        <strong>
                                            #<?php echo htmlspecialchars($query['id']); ?>
                                        </strong>
                                    </td>

                                    <td>
                                        <div class="subject-text">
                                            <?php echo htmlspecialchars($query['subject']); ?>
                                        </div>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($query['category_name']); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($query['department_name']); ?>
                                    </td>

                                    <td>
                                        <?php
                                        if ($query['status'] == "Pending") {
                                            echo '<span class="status-badge status-pending">Pending</span>';
                                        } elseif ($query['status'] == "In Progress") {
                                            echo '<span class="status-badge status-progress">In Progress</span>';
                                        } elseif ($query['status'] == "Resolved") {
                                            echo '<span class="status-badge status-resolved">Resolved</span>';
                                        } elseif ($query['status'] == "Closed") {
                                            echo '<span class="status-badge status-closed">Closed</span>';
                                        } else {
                                            echo '<span class="status-badge">' .
                                                htmlspecialchars($query['status']) .
                                                '</span>';
                                        }
                                        ?>
                                    </td>

                                    <td>
                                        <?php
                                        if (!empty($query['assigned_staff'])) {
                                            echo '<span class="staff-name">
                                                <i class="bi bi-person-check"></i> ' .
                                                htmlspecialchars($query['assigned_staff']) .
                                                '</span>';
                                        } else {
                                            echo '<span class="not-completed">Not Assigned Yet</span>';
                                        }
                                        ?>
                                    </td>

                                    <td>
                                        <?php
                                        echo date(
                                            "d M Y",
                                            strtotime($query['created_at'])
                                        );
                                        ?>
                                    </td>

                                    <td>
                                        <div class="action-buttons">

                                            <button
                                                type="button"
                                                class="view-btn"
                                                data-bs-toggle="modal"
                                                data-bs-target="#queryModal<?php echo $query['id']; ?>">
                                                <i class="bi bi-eye"></i>
                                                View
                                            </button>

                                            <a
                                                href="generate_query_pdf.php?id=<?php echo $query['id']; ?>"
                                                target="_blank"
                                                class="pdf-btn">
                                                <i class="bi bi-file-earmark-pdf"></i>
                                                PDF
                                            </a>

                                            <?php
                                            if (
                                                $query['status'] == "Resolved" ||
                                                $query['status'] == "Closed"
                                            ) {
                                            ?>

                                                <a
                                                    href="archive_query.php?id=<?php echo $query['id']; ?>"
                                                    class="archive-query-btn"
                                                    onclick="return confirm('Are you sure you want to archive this query?');">
                                                    <i class="bi bi-archive"></i>
                                                    Archive
                                                </a>

                                            <?php } ?>

                                        </div>
                                    </td>

                                </tr>

                                <!-- QUERY DETAILS MODAL -->

                                <div
                                    class="modal fade"
                                    id="queryModal<?php echo $query['id']; ?>"
                                    tabindex="-1"
                                    aria-hidden="true">

                                    <div class="modal-dialog modal-lg modal-dialog-scrollable">

                                        <div class="modal-content">

                                            <div class="modal-header">

                                                <h5 class="modal-title">
                                                    <i class="bi bi-chat-square-text"></i>
                                                    Query Details -
                                                    #<?php echo htmlspecialchars($query['id']); ?>
                                                </h5>

                                                <button
                                                    type="button"
                                                    class="btn-close"
                                                    data-bs-dismiss="modal">
                                                </button>

                                            </div>

                                            <div class="modal-body">

                                                <div class="row">

                                                    <div class="col-md-4">
                                                        <div class="detail-label">Status</div>

                                                        <div class="detail-value">
                                                            <?php
                                                            if ($query['status'] == "Pending") {
                                                                echo '<span class="status-badge status-pending">Pending</span>';
                                                            } elseif ($query['status'] == "In Progress") {
                                                                echo '<span class="status-badge status-progress">In Progress</span>';
                                                            } elseif ($query['status'] == "Resolved") {
                                                                echo '<span class="status-badge status-resolved">Resolved</span>';
                                                            } elseif ($query['status'] == "Closed") {
                                                                echo '<span class="status-badge status-closed">Closed</span>';
                                                            } else {
                                                                echo htmlspecialchars($query['status']);
                                                            }
                                                            ?>
                                                        </div>
                                                    </div>

                                                    <div class="col-md-4">
                                                        <div class="detail-label">Category</div>

                                                        <div class="detail-value">
                                                            <?php
                                                            echo htmlspecialchars(
                                                                $query['category_name']
                                                            );
                                                            ?>
                                                        </div>
                                                    </div>

                                                    <div class="col-md-4">
                                                        <div class="detail-label">Department</div>

                                                        <div class="detail-value">
                                                            <?php
                                                            echo htmlspecialchars(
                                                                $query['department_name']
                                                            );
                                                            ?>
                                                        </div>
                                                    </div>

                                                    <div class="col-md-6">
                                                        <div class="detail-label">Submitted Date</div>

                                                        <div class="detail-value">
                                                            <?php
                                                            echo date(
                                                                "d M Y, h:i A",
                                                                strtotime($query['created_at'])
                                                            );
                                                            ?>
                                                        </div>
                                                    </div>

                                                    <div class="col-md-6">
                                                        <div class="detail-label">Last Updated</div>

                                                        <div class="detail-value">
                                                            <?php
                                                            echo date(
                                                                "d M Y, h:i A",
                                                                strtotime($query['updated_at'])
                                                            );
                                                            ?>
                                                        </div>
                                                    </div>

                                                    <div class="col-12">
                                                        <div class="detail-label">Handled By Staff</div>

                                                        <div class="detail-value">
                                                            <?php
                                                            if (!empty($query['assigned_staff'])) {
                                                                echo '<span class="staff-name">
                                                                    <i class="bi bi-person-check"></i> ' .
                                                                    htmlspecialchars($query['assigned_staff']) .
                                                                    '</span>';
                                                            } else {
                                                                echo '<span class="not-completed">
                                                                    Not Assigned Yet
                                                                    </span>';
                                                            }
                                                            ?>
                                                        </div>
                                                    </div>

                                                </div>

                                                <div class="detail-label">Subject</div>

                                                <div class="detail-value">
                                                    <strong>
                                                        <?php
                                                        echo htmlspecialchars(
                                                            $query['subject']
                                                        );
                                                        ?>
                                                    </strong>
                                                </div>

                                                <div class="detail-label">Description</div>

                                                <div class="description-box mb-4">
                                                    <?php
                                                    echo nl2br(
                                                        htmlspecialchars(
                                                            $query['description']
                                                        )
                                                    );
                                                    ?>
                                                </div>

                                                <div class="detail-label">Staff Reply</div>

                                                <div class="reply-box">
                                                    <?php
                                                    if (!empty($query['reply'])) {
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

                                            <div class="modal-footer">

                                                <a
                                                    href="generate_query_pdf.php?id=<?php echo $query['id']; ?>"
                                                    target="_blank"
                                                    class="pdf-btn">
                                                    <i class="bi bi-file-earmark-pdf"></i>
                                                    Generate PDF
                                                </a>

                                                <button
                                                    type="button"
                                                    class="btn btn-secondary"
                                                    data-bs-dismiss="modal">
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

                <!-- EMPTY STATE -->

                <div class="empty-state">

                    <i class="bi bi-inbox"></i>

                    <h4>
                        No <?php echo htmlspecialchars($filter_title); ?> Found
                    </h4>

                    <p>
                        There are no queries available under this filter.
                    </p>

                    <a
                        href="submit_query.php"
                        class="raise-query-btn">
                        <i class="bi bi-plus-circle"></i>
                        Raise New Query
                    </a>

                </div>

            <?php } ?>

        </div>

    </div>

    <script
        src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js">
    </script>

    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById("sidebar");
            sidebar.classList.toggle("show");
        }
    </script>

</body>
</html>