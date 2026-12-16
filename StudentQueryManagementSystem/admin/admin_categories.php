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

$categories = [];

$sql = "SELECT id, category_name FROM categories ORDER BY id ASC";
$result = mysqli_query($conn, $sql);

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $categories[] = $row;
    }
}

$total_categories = count($categories);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Categories - Admin Panel</title>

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

        .summary-card {
            background: white;
            border-radius: 14px;
            padding: 22px 25px;
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.08);
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 18px;
        }

        .summary-icon {
            width: 58px;
            height: 58px;
            border-radius: 12px;
            background: #eef6ff;
            color: #1261c9;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 27px;
            flex-shrink: 0;
        }

        .summary-text h3 {
            margin: 0 0 5px;
            color: #071b3a;
            font-size: 15px;
            font-weight: 600;
        }

        .summary-text p {
            margin: 0;
            color: #1261c9;
            font-size: 28px;
            font-weight: 700;
        }

        .table-card {
            background: white;
            border-radius: 14px;
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.08);
            overflow: hidden;
        }

        .table-header {
            padding: 20px 25px;
            border-bottom: 1px solid #eeeeee;
        }

        .table-header h2 {
            margin: 0;
            color: #071b3a;
            font-size: 20px;
        }

        .table-responsive {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 550px;
        }

        table th {
            background: #f7f9fc;
            color: #071b3a;
            font-size: 14px;
            font-weight: 600;
            padding: 15px 18px;
            text-align: left;
            white-space: nowrap;
        }

        table td {
            padding: 15px 18px;
            border-top: 1px solid #eeeeee;
            color: #555;
            font-size: 14px;
            vertical-align: middle;
        }

        table tr:hover td {
            background: #fafcff;
        }

        .category-number {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: #eef6ff;
            color: #1261c9;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
        }

        .category-name {
            color: #071b3a;
            font-weight: 600;
        }

        .empty-state {
            text-align: center;
            padding: 55px 20px;
            color: #777;
        }

        .empty-state i {
            display: block;
            font-size: 50px;
            color: #b8c5d8;
            margin-bottom: 15px;
        }

        .empty-state h3 {
            color: #071b3a;
            font-size: 20px;
            margin-bottom: 8px;
        }

        .empty-state p {
            margin: 0;
            font-size: 14px;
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

        }

        @media (max-width: 768px) {

            .main-content {
                padding: 90px 18px 30px;
            }

            .page-header h1 {
                font-size: 24px;
            }

            .summary-card {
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

            .summary-card {
                padding: 18px;
            }

            .table-header {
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

        <a href="admin_categories.php" class="active">
            <i class="bi bi-tags"></i>
            Categories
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

            <h1>Categories</h1>

            <p>
                View all query categories available in the Student Query Management System.
            </p>

        </div>


        <div class="summary-card">

            <div class="summary-icon">
                <i class="bi bi-tags-fill"></i>
            </div>

            <div class="summary-text">

                <h3>Total Categories</h3>

                <p>
                    <?php echo $total_categories; ?>
                </p>

            </div>

        </div>


        <div class="table-card">

            <div class="table-header">

                <h2>Query Category List</h2>

            </div>


            <?php if ($total_categories > 0) { ?>

                <div class="table-responsive">

                    <table>

                        <thead>

                            <tr>

                                <th>ID</th>

                                <th>Category Name</th>

                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach ($categories as $category) { ?>

                                <tr>

                                    <td>

                                        <div class="category-number">

                                            <?php
                                            echo htmlspecialchars($category['id']);
                                            ?>

                                        </div>

                                    </td>

                                    <td>

                                        <div class="category-name">

                                            <?php
                                            echo htmlspecialchars($category['category_name']);
                                            ?>

                                        </div>

                                    </td>

                                </tr>

                            <?php } ?>

                        </tbody>

                    </table>

                </div>

            <?php } else { ?>

                <div class="empty-state">

                    <i class="bi bi-tags"></i>

                    <h3>No Categories Found</h3>

                    <p>
                        No query categories are currently available in the database.
                    </p>

                </div>

            <?php } ?>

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
