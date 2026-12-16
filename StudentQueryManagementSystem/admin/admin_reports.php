<?php

session_start();
include("../config/db.php");

if (
    !isset($_SESSION['admin_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] != "admin"
) {
    header("Location: admin_login.php");
    exit();
}

function getCount($conn, $sql)
{
    $result = mysqli_query($conn, $sql);

    if ($result) {
        $row = mysqli_fetch_assoc($result);
        return (int)$row['total'];
    }

    return 0;
}

$total_students = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM students"
);

$total_staff = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM staff"
);

$total_queries = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM queries"
);

$pending_queries = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM queries WHERE LOWER(status) = 'pending'"
);

$in_progress_queries = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM queries WHERE LOWER(status) = 'in progress'"
);

$resolved_queries = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM queries WHERE LOWER(status) = 'resolved'"
);

$closed_queries = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM queries WHERE LOWER(status) = 'closed'"
);

$archived_queries = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM queries WHERE is_archived = 1"
);

$department_sql = "
    SELECT
        d.department_name,
        COUNT(q.id) AS total_queries
    FROM departments d
    LEFT JOIN queries q
        ON q.department_id = d.id
    GROUP BY d.id, d.department_name
    ORDER BY total_queries DESC, d.department_name ASC
";

$department_result = mysqli_query($conn, $department_sql);

$category_sql = "
    SELECT
        c.category_name,
        COUNT(q.id) AS total_queries
    FROM categories c
    LEFT JOIN queries q
        ON q.category_id = c.id
    GROUP BY c.id, c.category_name
    ORDER BY total_queries DESC, c.category_name ASC
";

$category_result = mysqli_query($conn, $category_sql);

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Admin Reports</title>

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
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    margin-bottom: 25px;
    flex-wrap: wrap;
}

.page-header h1 {
    color: #071b3a;
    font-size: 30px;
    font-weight: 700;
    margin-bottom: 5px;
}

.page-header p {
    color: #777;
    margin: 0;
    font-size: 15px;
}

.pdf-btn {
    background: #1261c9;
    color: white;
    text-decoration: none;
    padding: 10px 17px;
    border-radius: 8px;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 14px;
    transition: 0.3s;
}

.pdf-btn:hover {
    background: #0d4f9f;
    color: white;
}

.stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
    margin-bottom: 25px;
}

.stat-card {
    background: white;
    border-radius: 14px;
    padding: 22px;
    box-shadow: 0 4px 18px rgba(0, 0, 0, 0.08);
}

.stat-card i {
    font-size: 28px;
    color: #1261c9;
}

.stat-card h2 {
    margin-top: 12px;
    color: #071b3a;
    font-size: 27px;
}

.stat-card p {
    color: #777;
    margin: 0;
    font-size: 14px;
}

.report-card {
    background: white;
    border-radius: 14px;
    padding: 25px;
    box-shadow: 0 4px 18px rgba(0, 0, 0, 0.08);
    margin-bottom: 25px;
}

.report-card h2 {
    color: #071b3a;
    font-size: 21px;
    margin-bottom: 20px;
}

.table-wrapper {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    min-width: 600px;
    border-collapse: collapse;
}

thead {
    background: #071b3a;
    color: white;
}

th {
    padding: 14px 12px;
    text-align: left;
    font-size: 14px;
    font-weight: 600;
}

td {
    padding: 14px 12px;
    border-bottom: 1px solid #eeeeee;
    font-size: 14px;
    color: #555;
}

tbody tr:hover {
    background: #f8fbff;
}

.empty-state {
    text-align: center;
    padding: 35px 15px;
    color: #777;
}

.empty-state i {
    font-size: 40px;
    display: block;
    margin-bottom: 10px;
    color: #b8c4d6;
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

    .stats {
        grid-template-columns: repeat(2, 1fr);
    }

    .top-navbar {
        padding: 0 20px;
    }

    .brand {
        font-size: 18px;
    }

}

@media (max-width: 768px) {

    .main-content {
        padding: 90px 18px 30px;
    }

    .page-header h1 {
        font-size: 24px;
    }

    .report-card {
        padding: 22px;
    }

}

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

    .admin-info span {
        display: none;
    }

    .admin-info i {
        font-size: 27px;
    }

    .main-content {
        padding: 85px 12px 25px;
    }

    .stats {
        grid-template-columns: 1fr;
    }

    .report-card {
        padding: 18px;
    }

    .page-header {
        align-items: flex-start;
    }

    .pdf-btn {
        width: 100%;
        justify-content: center;
    }

}

@media (max-width: 400px) {

    .brand {
        font-size: 13px;
    }

    .brand i {
        font-size: 20px;
    }

    .stat-card {
        padding: 18px;
    }

    .report-card {
        padding: 15px;
    }

}

</style>

</head>

<body>

<nav class="top-navbar">

    <div style="display:flex;align-items:center;gap:15px;">

        <button
            class="menu-btn"
            onclick="toggleSidebar()"
            aria-label="Toggle Menu"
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

    <div class="admin-info">

        <i class="bi bi-shield-lock-fill"></i>

        <span>
            Welcome,
            <?php echo htmlspecialchars($_SESSION['admin_username']); ?>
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
        <i class="bi bi-building"></i>
        Departments
    </a>

    <a href="admin_categories.php">
        <i class="bi bi-grid"></i>
        Categories
    </a>

    <a href="admin_query_statistics.php">
        <i class="bi bi-bar-chart"></i>
        Query Statistics
    </a>

    <a href="admin_query_search.php">
        <i class="bi bi-search"></i>
        Search Queries
    </a>

    <a href="admin_reports.php" class="active">
        <i class="bi bi-file-earmark-bar-graph"></i>
        Reports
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

        <div>

            <h1>
                System Reports
            </h1>

            <p>
                View an overall report of the Student Query Management System.
            </p>

        </div>

        <a
            href="admin_generate_report_pdf.php"
            class="pdf-btn"
        >
            <i class="bi bi-file-earmark-pdf"></i>
            Generate Report PDF
        </a>

    </div>


    <div class="stats">

        <div class="stat-card">

            <i class="bi bi-people"></i>

            <h2>
                <?php echo $total_students; ?>
            </h2>

            <p>
                Total Students
            </p>

        </div>


        <div class="stat-card">

            <i class="bi bi-person-badge"></i>

            <h2>
                <?php echo $total_staff; ?>
            </h2>

            <p>
                Total Staff
            </p>

        </div>


        <div class="stat-card">

            <i class="bi bi-list-check"></i>

            <h2>
                <?php echo $total_queries; ?>
            </h2>

            <p>
                Total Queries
            </p>

        </div>


        <div class="stat-card">

            <i class="bi bi-clock-history"></i>

            <h2>
                <?php echo $pending_queries; ?>
            </h2>

            <p>
                Pending Queries
            </p>

        </div>


        <div class="stat-card">

            <i class="bi bi-arrow-repeat"></i>

            <h2>
                <?php echo $in_progress_queries; ?>
            </h2>

            <p>
                In Progress
            </p>

        </div>


        <div class="stat-card">

            <i class="bi bi-check-circle"></i>

            <h2>
                <?php echo $resolved_queries; ?>
            </h2>

            <p>
                Resolved Queries
            </p>

        </div>


        <div class="stat-card">

            <i class="bi bi-x-circle"></i>

            <h2>
                <?php echo $closed_queries; ?>
            </h2>

            <p>
                Closed Queries
            </p>

        </div>


        <div class="stat-card">

            <i class="bi bi-archive"></i>

            <h2>
                <?php echo $archived_queries; ?>
            </h2>

            <p>
                Archived Queries
            </p>

        </div>

    </div>


    <div class="report-card">

        <h2>
            <i class="bi bi-building"></i>
            Department-wise Queries
        </h2>

        <div class="table-wrapper">

            <table>

                <thead>

                    <tr>

                        <th>
                            Department
                        </th>

                        <th>
                            Total Queries
                        </th>

                    </tr>

                </thead>

                <tbody>

                <?php

                if (
                    $department_result &&
                    mysqli_num_rows($department_result) > 0
                ) {

                    while (
                        $row = mysqli_fetch_assoc($department_result)
                    ) {

                ?>

                    <tr>

                        <td>
                            <?php
                            echo htmlspecialchars(
                                $row['department_name']
                            );
                            ?>
                        </td>

                        <td>
                            <?php
                            echo $row['total_queries'];
                            ?>
                        </td>

                    </tr>

                <?php

                    }

                } else {

                ?>

                    <tr>

                        <td colspan="2">

                            <div class="empty-state">

                                <i class="bi bi-inbox"></i>

                                No department data found.

                            </div>

                        </td>

                    </tr>

                <?php } ?>

                </tbody>

            </table>

        </div>

    </div>


    <div class="report-card">

        <h2>
            <i class="bi bi-grid"></i>
            Category-wise Queries
        </h2>

        <div class="table-wrapper">

            <table>

                <thead>

                    <tr>

                        <th>
                            Category
                        </th>

                        <th>
                            Total Queries
                        </th>

                    </tr>

                </thead>

                <tbody>

                <?php

                if (
                    $category_result &&
                    mysqli_num_rows($category_result) > 0
                ) {

                    while (
                        $row = mysqli_fetch_assoc($category_result)
                    ) {

                ?>

                    <tr>

                        <td>
                            <?php
                            echo htmlspecialchars(
                                $row['category_name']
                            );
                            ?>
                        </td>

                        <td>
                            <?php
                            echo $row['total_queries'];
                            ?>
                        </td>

                    </tr>

                <?php

                    }

                } else {

                ?>

                    <tr>

                        <td colspan="2">

                            <div class="empty-state">

                                <i class="bi bi-inbox"></i>

                                No category data found.

                            </div>

                        </td>

                    </tr>

                <?php } ?>

                </tbody>

            </table>

        </div>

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
