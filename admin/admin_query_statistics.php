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

$total_queries = 0;
$pending_queries = 0;
$in_progress_queries = 0;
$resolved_queries = 0;
$closed_queries = 0;
$archived_queries = 0;

$sql = "SELECT COUNT(*) AS total FROM queries";
$result = mysqli_query($conn, $sql);

if ($result) {
    $row = mysqli_fetch_assoc($result);
    $total_queries = (int)$row['total'];
}

$sql = "SELECT COUNT(*) AS total FROM queries WHERE LOWER(status) = 'pending'";
$result = mysqli_query($conn, $sql);

if ($result) {
    $row = mysqli_fetch_assoc($result);
    $pending_queries = (int)$row['total'];
}

$sql = "SELECT COUNT(*) AS total FROM queries WHERE LOWER(status) = 'in progress'";
$result = mysqli_query($conn, $sql);

if ($result) {
    $row = mysqli_fetch_assoc($result);
    $in_progress_queries = (int)$row['total'];
}

$sql = "SELECT COUNT(*) AS total FROM queries WHERE LOWER(status) = 'resolved'";
$result = mysqli_query($conn, $sql);

if ($result) {
    $row = mysqli_fetch_assoc($result);
    $resolved_queries = (int)$row['total'];
}

$sql = "SELECT COUNT(*) AS total FROM queries WHERE LOWER(status) = 'closed'";
$result = mysqli_query($conn, $sql);

if ($result) {
    $row = mysqli_fetch_assoc($result);
    $closed_queries = (int)$row['total'];
}

$sql = "SELECT COUNT(*) AS total FROM queries WHERE is_archived = 1";
$result = mysqli_query($conn, $sql);

if ($result) {
    $row = mysqli_fetch_assoc($result);
    $archived_queries = (int)$row['total'];
}

$active_queries = $total_queries - $archived_queries;

if ($active_queries < 0) {
    $active_queries = 0;
}

$department_statistics = [];

$sql = "
    SELECT
        d.department_name,
        COUNT(q.id) AS total_queries
    FROM departments d
    LEFT JOIN queries q
        ON q.department_id = d.id
    GROUP BY d.id, d.department_name
    ORDER BY total_queries DESC, d.department_name ASC
";

$result = mysqli_query($conn, $sql);

if ($result) {

    while ($row = mysqli_fetch_assoc($result)) {
        $department_statistics[] = $row;
    }

}

$category_statistics = [];

$sql = "
    SELECT
        c.category_name,
        COUNT(q.id) AS total_queries
    FROM categories c
    LEFT JOIN queries q
        ON q.category_id = c.id
    GROUP BY c.id, c.category_name
    ORDER BY total_queries DESC, c.category_name ASC
";

$result = mysqli_query($conn, $sql);

if ($result) {

    while ($row = mysqli_fetch_assoc($result)) {
        $category_statistics[] = $row;
    }

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Query Statistics - Admin Panel</title>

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
            color: #222;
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

        .navbar-left {
            display: flex;
            align-items: center;
            gap: 15px;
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

        .menu-btn {
            display: none;
            background: transparent;
            border: none;
            color: white;
            font-size: 25px;
            cursor: pointer;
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
            font-size: 30px;
            color: #071b3a;
            margin-bottom: 5px;
        }

        .page-header p {
            margin: 0;
            color: #666;
            font-size: 15px;
        }

        .stat-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 14px;
            padding: 22px;
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.08);
            display: flex;
            align-items: center;
            gap: 18px;
        }

        .stat-icon {
            width: 58px;
            height: 58px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 27px;
            flex-shrink: 0;
        }

        .stat-icon.total {
            background: #eef6ff;
            color: #1261c9;
        }

        .stat-icon.pending {
            background: #fff5df;
            color: #d58b00;
        }

        .stat-icon.progress {
            background: #edf1ff;
            color: #5b5bd6;
        }

        .stat-icon.resolved {
            background: #eaf8ef;
            color: #18743b;
        }

        .stat-icon.closed {
            background: #f0f0f0;
            color: #555;
        }

        .stat-icon.archived {
            background: #f3ecff;
            color: #7a42c8;
        }

        .stat-content h3 {
            margin: 0 0 5px;
            color: #071b3a;
            font-size: 14px;
            font-weight: 600;
        }

        .stat-content p {
            margin: 0;
            color: #1261c9;
            font-size: 27px;
            font-weight: 700;
        }

        .statistics-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
        }

        .statistics-card {
            background: white;
            border-radius: 14px;
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.08);
            overflow: hidden;
        }

        .card-header-custom {
            padding: 20px 25px;
            border-bottom: 1px solid #eeeeee;
        }

        .card-header-custom h2 {
            margin: 0;
            color: #071b3a;
            font-size: 19px;
        }

        .card-header-custom p {
            margin: 5px 0 0;
            color: #777;
            font-size: 13px;
        }

        .statistics-body {
            padding: 22px 25px;
        }

        .statistics-row {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 0;
            border-bottom: 1px solid #eeeeee;
        }

        .statistics-row:last-child {
            border-bottom: none;
        }

        .row-icon {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: #eef6ff;
            color: #1261c9;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            font-size: 16px;
        }

        .row-details {
            flex: 1;
            min-width: 0;
        }

        .row-details h4 {
            margin: 0 0 6px;
            color: #071b3a;
            font-size: 14px;
            font-weight: 600;
            word-break: break-word;
        }

        .progress-bar-container {
            width: 100%;
            height: 7px;
            background: #edf0f5;
            border-radius: 10px;
            overflow: hidden;
        }

        .progress-bar-fill {
            height: 100%;
            background: #1261c9;
            border-radius: 10px;
            transition: width 0.3s;
        }

        .row-count {
            min-width: 35px;
            text-align: right;
            color: #1261c9;
            font-weight: 700;
            font-size: 14px;
        }

        .empty-state {
            text-align: center;
            padding: 35px 15px;
            color: #777;
        }

        .empty-state i {
            display: block;
            font-size: 42px;
            color: #b8c5d8;
            margin-bottom: 12px;
        }

        .empty-state p {
            margin: 0;
            font-size: 14px;
        }

        .summary-box {
            background: white;
            border-radius: 14px;
            padding: 22px 25px;
            margin-top: 25px;
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.08);
        }

        .summary-box h2 {
            margin: 0 0 8px;
            color: #071b3a;
            font-size: 19px;
        }

        .summary-box p {
            margin: 0;
            color: #666;
            font-size: 14px;
            line-height: 1.6;
        }

        @media (max-width: 1100px) {

            .stat-grid {
                grid-template-columns: repeat(2, 1fr);
            }

        }

        @media (max-width: 992px) {

            .menu-btn {
                display: block;
            }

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

            .brand {
                font-size: 18px;
            }

            .statistics-grid {
                grid-template-columns: 1fr;
            }

        }

        @media (max-width: 768px) {

            .main-content {
                padding: 90px 18px 30px;
            }

            .page-header h1 {
                font-size: 24px;
            }

            .stat-grid {
                grid-template-columns: 1fr;
            }

            .stat-card {
                padding: 20px;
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

            .page-header h1 {
                font-size: 22px;
            }

            .stat-card {
                padding: 18px;
            }

            .statistics-body {
                padding: 18px;
            }

            .card-header-custom {
                padding: 18px;
            }

            .summary-box {
                padding: 18px;
            }

        }

        @media (max-width: 400px) {

            .brand {
                font-size: 13px;
            }

            .brand i {
                font-size: 20px;
            }

            .stat-icon {
                width: 50px;
                height: 50px;
                font-size: 23px;
            }

            .stat-content p {
                font-size: 24px;
            }

        }

    </style>

</head>

<body>

    <nav class="top-navbar">

        <div class="navbar-left">

            <button class="menu-btn" onclick="toggleSidebar()">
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
                <?php echo htmlspecialchars($_SESSION['admin_username'] ?? 'Admin'); ?>
            </span>

        </div>

    </nav>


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

        <a href="admin_departments.php">
            <i class="bi bi-diagram-3"></i>
            Departments
        </a>

        <a href="admin_categories.php">
            <i class="bi bi-tags"></i>
            Categories
        </a>

        <a href="admin_query_statistics.php" class="active">
            <i class="bi bi-bar-chart-line"></i>
            Query Statistics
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


    <main class="main-content">

        <div class="page-header">

            <h1>Query Statistics</h1>

            <p>
                View an overview of query status, departments and categories.
            </p>

        </div>


        <div class="stat-grid">

            <div class="stat-card">

                <div class="stat-icon total">
                    <i class="bi bi-list-check"></i>
                </div>

                <div class="stat-content">

                    <h3>Total Queries</h3>

                    <p>
                        <?php echo $total_queries; ?>
                    </p>

                </div>

            </div>


            <div class="stat-card">

                <div class="stat-icon pending">
                    <i class="bi bi-hourglass-split"></i>
                </div>

                <div class="stat-content">

                    <h3>Pending</h3>

                    <p>
                        <?php echo $pending_queries; ?>
                    </p>

                </div>

            </div>


            <div class="stat-card">

                <div class="stat-icon progress">
                    <i class="bi bi-arrow-repeat"></i>
                </div>

                <div class="stat-content">

                    <h3>In Progress</h3>

                    <p>
                        <?php echo $in_progress_queries; ?>
                    </p>

                </div>

            </div>


            <div class="stat-card">

                <div class="stat-icon resolved">
                    <i class="bi bi-check-circle"></i>
                </div>

                <div class="stat-content">

                    <h3>Resolved</h3>

                    <p>
                        <?php echo $resolved_queries; ?>
                    </p>

                </div>

            </div>


            <div class="stat-card">

                <div class="stat-icon closed">
                    <i class="bi bi-x-circle"></i>
                </div>

                <div class="stat-content">

                    <h3>Closed</h3>

                    <p>
                        <?php echo $closed_queries; ?>
                    </p>

                </div>

            </div>


            <div class="stat-card">

                <div class="stat-icon archived">
                    <i class="bi bi-archive"></i>
                </div>

                <div class="stat-content">

                    <h3>Archived</h3>

                    <p>
                        <?php echo $archived_queries; ?>
                    </p>

                </div>

            </div>

        </div>


        <div class="statistics-grid">


            <div class="statistics-card">

                <div class="card-header-custom">

                    <h2>
                        <i class="bi bi-building"></i>
                        Department-wise Queries
                    </h2>

                    <p>
                        Number of queries assigned to each department.
                    </p>

                </div>


                <div class="statistics-body">

                    <?php if (count($department_statistics) > 0) { ?>

                        <?php

                        $max_department_queries = 0;

                        foreach ($department_statistics as $item) {

                            $count = (int)$item['total_queries'];

                            if ($count > $max_department_queries) {
                                $max_department_queries = $count;
                            }

                        }

                        ?>

                        <?php foreach ($department_statistics as $item) { ?>

                            <?php

                            $count = (int)$item['total_queries'];

                            if ($max_department_queries > 0) {
                                $percentage = ($count / $max_department_queries) * 100;
                            } else {
                                $percentage = 0;
                            }

                            ?>

                            <div class="statistics-row">

                                <div class="row-icon">
                                    <i class="bi bi-building"></i>
                                </div>

                                <div class="row-details">

                                    <h4>
                                        <?php
                                        echo htmlspecialchars($item['department_name']);
                                        ?>
                                    </h4>

                                    <div class="progress-bar-container">

                                        <div
                                            class="progress-bar-fill"
                                            style="width: <?php echo $percentage; ?>%;"
                                        ></div>

                                    </div>

                                </div>

                                <div class="row-count">
                                    <?php echo $count; ?>
                                </div>

                            </div>

                        <?php } ?>

                    <?php } else { ?>

                        <div class="empty-state">

                            <i class="bi bi-bar-chart"></i>

                            <p>
                                No department statistics available.
                            </p>

                        </div>

                    <?php } ?>

                </div>

            </div>


            <div class="statistics-card">

                <div class="card-header-custom">

                    <h2>
                        <i class="bi bi-tags"></i>
                        Category-wise Queries
                    </h2>

                    <p>
                        Number of queries raised under each category.
                    </p>

                </div>


                <div class="statistics-body">

                    <?php if (count($category_statistics) > 0) { ?>

                        <?php

                        $max_category_queries = 0;

                        foreach ($category_statistics as $item) {

                            $count = (int)$item['total_queries'];

                            if ($count > $max_category_queries) {
                                $max_category_queries = $count;
                            }

                        }

                        ?>

                        <?php foreach ($category_statistics as $item) { ?>

                            <?php

                            $count = (int)$item['total_queries'];

                            if ($max_category_queries > 0) {
                                $percentage = ($count / $max_category_queries) * 100;
                            } else {
                                $percentage = 0;
                            }

                            ?>

                            <div class="statistics-row">

                                <div class="row-icon">
                                    <i class="bi bi-tag"></i>
                                </div>

                                <div class="row-details">

                                    <h4>
                                        <?php
                                        echo htmlspecialchars($item['category_name']);
                                        ?>
                                    </h4>

                                    <div class="progress-bar-container">

                                        <div
                                            class="progress-bar-fill"
                                            style="width: <?php echo $percentage; ?>%;"
                                        ></div>

                                    </div>

                                </div>

                                <div class="row-count">
                                    <?php echo $count; ?>
                                </div>

                            </div>

                        <?php } ?>

                    <?php } else { ?>

                        <div class="empty-state">

                            <i class="bi bi-bar-chart"></i>

                            <p>
                                No category statistics available.
                            </p>

                        </div>

                    <?php } ?>

                </div>

            </div>

        </div>


        <div class="summary-box">

            <h2>
                <i class="bi bi-info-circle"></i>
                Query Overview
            </h2>

            <p>
                The statistics shown above are calculated directly from the
                queries stored in the system. Department and category counts
                include all queries, including archived queries.
            </p>

        </div>

    </main>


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

