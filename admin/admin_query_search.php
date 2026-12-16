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

$search = isset($_GET['search']) ? trim($_GET['search']) : "";
$status = isset($_GET['status']) ? trim($_GET['status']) : "";
$department = isset($_GET['department']) ? trim($_GET['department']) : "";
$category = isset($_GET['category']) ? trim($_GET['category']) : "";

$departments = [];
$categories = [];
$queries = [];

$department_sql = "SELECT id, department_name FROM departments ORDER BY department_name ASC";
$department_result = mysqli_query($conn, $department_sql);

if ($department_result) {
    while ($row = mysqli_fetch_assoc($department_result)) {
        $departments[] = $row;
    }
}

$category_sql = "SELECT id, category_name FROM categories ORDER BY id ASC";
$category_result = mysqli_query($conn, $category_sql);

if ($category_result) {
    while ($row = mysqli_fetch_assoc($category_result)) {
        $categories[] = $row;
    }
}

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
    INNER JOIN categories c ON q.category_id = c.id
    INNER JOIN departments d ON q.department_id = d.id
    INNER JOIN students s ON q.student_id = s.id
    WHERE 1=1
";

$params = [];
$types = "";

if ($search !== "") {

    $sql .= "
        AND (
            q.subject LIKE ?
            OR q.description LIKE ?
            OR s.name LIKE ?
            OR s.register_no LIKE ?
            OR c.category_name LIKE ?
            OR d.department_name LIKE ?
        )
    ";

    $search_value = "%" . $search . "%";

    $params[] = $search_value;
    $params[] = $search_value;
    $params[] = $search_value;
    $params[] = $search_value;
    $params[] = $search_value;
    $params[] = $search_value;

    $types .= "ssssss";
}

if ($status !== "") {

    $sql .= " AND LOWER(q.status) = LOWER(?) ";

    $params[] = $status;
    $types .= "s";
}

if ($department !== "" && is_numeric($department)) {

    $sql .= " AND q.department_id = ? ";

    $params[] = (int)$department;
    $types .= "i";
}

if ($category !== "" && is_numeric($category)) {

    $sql .= " AND q.category_id = ? ";

    $params[] = (int)$category;
    $types .= "i";
}

$sql .= " ORDER BY q.created_at DESC";

$stmt = mysqli_prepare($conn, $sql);

if ($stmt) {

    if (count($params) > 0) {

        mysqli_stmt_bind_param($stmt, $types, ...$params);

    }

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    if ($result) {

        while ($row = mysqli_fetch_assoc($result)) {
            $queries[] = $row;
        }

    }

    mysqli_stmt_close($stmt);
}

$total_results = count($queries);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Search Queries - Admin Panel</title>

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

        .filter-card {
            background: white;
            border-radius: 14px;
            padding: 25px;
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.08);
            margin-bottom: 25px;
        }

        .filter-title {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #071b3a;
            font-size: 19px;
            font-weight: 600;
            margin-bottom: 20px;
        }

        .filter-title i {
            color: #1261c9;
        }

        .filter-grid {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr auto;
            gap: 15px;
            align-items: end;
        }

        .form-group label {
            display: block;
            color: #071b3a;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 7px;
        }

        .form-control,
        .form-select {
            width: 100%;
            min-height: 43px;
            border: 1px solid #d7dce5;
            border-radius: 8px;
            padding: 9px 12px;
            font-size: 14px;
            outline: none;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #1261c9;
            box-shadow: 0 0 0 3px rgba(18, 97, 201, 0.1);
        }

        .search-btn {
            min-height: 43px;
            border: none;
            background: #1261c9;
            color: white;
            padding: 9px 18px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            white-space: nowrap;
        }

        .search-btn:hover {
            background: #0d4fa8;
        }

        .clear-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 43px;
            margin-top: 8px;
            color: #071b3a;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
        }

        .clear-btn:hover {
            color: #1261c9;
        }

        .result-card {
            background: white;
            border-radius: 14px;
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.08);
            overflow: hidden;
        }

        .result-header {
            padding: 20px 25px;
            border-bottom: 1px solid #eeeeee;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
        }

        .result-header h2 {
            margin: 0;
            color: #071b3a;
            font-size: 20px;
        }

        .result-count {
            background: #eef6ff;
            color: #1261c9;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
            white-space: nowrap;
        }

        .table-responsive {
            overflow-x: auto;
        }

        table {
            width: 100%;
            min-width: 1050px;
            border-collapse: collapse;
        }

        table th {
            background: #f7f9fc;
            color: #071b3a;
            font-size: 13px;
            font-weight: 600;
            padding: 15px;
            text-align: left;
            white-space: nowrap;
        }

        table td {
            padding: 15px;
            border-top: 1px solid #eeeeee;
            color: #555;
            font-size: 13px;
            vertical-align: middle;
        }

        table tr:hover td {
            background: #fafcff;
        }

        .query-id {
            font-weight: 700;
            color: #1261c9;
        }

        .student-name {
            color: #071b3a;
            font-weight: 600;
            margin-bottom: 3px;
        }

        .register-no {
            color: #888;
            font-size: 12px;
        }

        .subject {
            color: #071b3a;
            font-weight: 600;
            max-width: 220px;
        }

        .status {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            white-space: nowrap;
        }

        .status.pending {
            background: #fff5df;
            color: #b56d00;
        }

        .status.in-progress {
            background: #edf1ff;
            color: #4e4eb8;
        }

        .status.resolved {
            background: #eaf8ef;
            color: #18743b;
        }

        .status.closed {
            background: #eeeeee;
            color: #555;
        }

        .status.default {
            background: #eef6ff;
            color: #1261c9;
        }

        .archived-badge {
            display: inline-block;
            margin-top: 5px;
            background: #f3ecff;
            color: #7a42c8;
            padding: 4px 8px;
            border-radius: 15px;
            font-size: 10px;
            font-weight: 600;
        }

        .action-buttons {
            display: flex;
            gap: 7px;
            white-space: nowrap;
        }

        .action-btn {
            width: 34px;
            height: 34px;
            border-radius: 7px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            font-size: 15px;
            transition: 0.3s;
        }

        .view-btn {
            background: #eef6ff;
            color: #1261c9;
        }

        .view-btn:hover {
            background: #1261c9;
            color: white;
        }

        .pdf-btn {
            background: #fff0f0;
            color: #c62828;
        }

        .pdf-btn:hover {
            background: #c62828;
            color: white;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #777;
        }

        .empty-state i {
            display: block;
            font-size: 52px;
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

        @media (max-width: 1200px) {

            .filter-grid {
                grid-template-columns: 1fr 1fr;
            }

            .search-field {
                grid-column: 1 / -1;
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

        }

        @media (max-width: 768px) {

            .main-content {
                padding: 90px 18px 30px;
            }

            .page-header h1 {
                font-size: 24px;
            }

            .filter-grid {
                grid-template-columns: 1fr;
            }

            .search-field {
                grid-column: auto;
            }

            .search-btn {
                width: 100%;
            }

            .result-header {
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

            .page-header h1 {
                font-size: 22px;
            }

            .filter-card {
                padding: 18px;
            }

            .result-header {
                align-items: flex-start;
                flex-direction: column;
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

            <button
                class="menu-btn"
                onclick="toggleSidebar()"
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
                    $_SESSION['admin_username'] ?? 'Admin'
                );
                ?>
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

        <a href="admin_queries.php" class="active">
            <i class="bi bi-list-check"></i>
            Queries
        </a>

        <a href="admin_query_search.php">
            <i class="bi bi-search"></i>
            Search Queries
        </a>

        <a href="admin_departments.php">
            <i class="bi bi-diagram-3"></i>
            Departments
        </a>

        <a href="admin_categories.php">
            <i class="bi bi-tags"></i>
            Categories
        </a>

        <a href="admin_query_statistics.php">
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

            <h1>Search Queries</h1>

            <p>
                Search and filter all student queries.
            </p>

        </div>


        <div class="filter-card">

            <div class="filter-title">

                <i class="bi bi-funnel-fill"></i>

                Search & Filter

            </div>


            <form method="GET" action="admin_query_search.php">

                <div class="filter-grid">

                    <div class="form-group search-field">

                        <label>
                            Search
                        </label>

                        <input
                            type="text"
                            name="search"
                            class="form-control"
                            value="<?php echo htmlspecialchars($search); ?>"
                            placeholder="Search subject, student, register no., category or department"
                        >

                    </div>


                    <div class="form-group">

                        <label>
                            Status
                        </label>

                        <select
                            name="status"
                            class="form-select"
                        >

                            <option value="">
                                All Status
                            </option>

                            <option
                                value="Pending"
                                <?php
                                echo ($status === "Pending") ? "selected" : "";
                                ?>
                            >
                                Pending
                            </option>

                            <option
                                value="In Progress"
                                <?php
                                echo ($status === "In Progress") ? "selected" : "";
                                ?>
                            >
                                In Progress
                            </option>

                            <option
                                value="Resolved"
                                <?php
                                echo ($status === "Resolved") ? "selected" : "";
                                ?>
                            >
                                Resolved
                            </option>

                            <option
                                value="Closed"
                                <?php
                                echo ($status === "Closed") ? "selected" : "";
                                ?>
                            >
                                Closed
                            </option>

                        </select>

                    </div>


                    <div class="form-group">

                        <label>
                            Department
                        </label>

                        <select
                            name="department"
                            class="form-select"
                        >

                            <option value="">
                                All Departments
                            </option>

                            <?php foreach ($departments as $item) { ?>

                                <option
                                    value="<?php echo $item['id']; ?>"
                                    <?php
                                    echo (
                                        (string)$department ===
                                        (string)$item['id']
                                    )
                                    ? "selected"
                                    : "";
                                    ?>
                                >
                                    <?php
                                    echo htmlspecialchars(
                                        $item['department_name']
                                    );
                                    ?>
                                </option>

                            <?php } ?>

                        </select>

                    </div>


                    <div class="form-group">

                        <label>
                            Category
                        </label>

                        <select
                            name="category"
                            class="form-select"
                        >

                            <option value="">
                                All Categories
                            </option>

                            <?php foreach ($categories as $item) { ?>

                                <option
                                    value="<?php echo $item['id']; ?>"
                                    <?php
                                    echo (
                                        (string)$category ===
                                        (string)$item['id']
                                    )
                                    ? "selected"
                                    : "";
                                    ?>
                                >
                                    <?php
                                    echo htmlspecialchars(
                                        $item['category_name']
                                    );
                                    ?>
                                </option>

                            <?php } ?>

                        </select>

                    </div>


                    <div class="form-group">

                        <button
                            type="submit"
                            class="search-btn"
                        >
                            <i class="bi bi-search"></i>
                            Search
                        </button>

                        <a
                            href="admin_query_search.php"
                            class="clear-btn"
                        >
                            Clear
                        </a>

                    </div>

                </div>

            </form>

        </div>


        <div class="result-card">

            <div class="result-header">

                <h2>
                    Query Results
                </h2>

                <span class="result-count">

                    <?php
                    echo $total_results;
                    ?>

                    Result<?php echo ($total_results != 1) ? "s" : ""; ?>

                </span>

            </div>


            <?php if ($total_results > 0) { ?>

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
                                    Date
                                </th>

                                <th>
                                    Action
                                </th>

                            </tr>

                        </thead>


                        <tbody>

                            <?php foreach ($queries as $query) { ?>

                                <?php

                                $status_class = strtolower(
                                    trim($query['status'])
                                );

                                $status_class = str_replace(
                                    " ",
                                    "-",
                                    $status_class
                                );

                                if (
                                    !in_array(
                                        $status_class,
                                        [
                                            "pending",
                                            "in-progress",
                                            "resolved",
                                            "closed"
                                        ]
                                    )
                                ) {
                                    $status_class = "default";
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

                                        <?php
                                        echo htmlspecialchars(
                                            $query['category_name']
                                        );
                                        ?>

                                    </td>


                                    <td>

                                        <?php
                                        echo htmlspecialchars(
                                            $query['department_name']
                                        );
                                        ?>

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


                                        <?php if ((int)$query['is_archived'] === 1) { ?>

                                            <br>

                                            <span class="archived-badge">

                                                <i class="bi bi-archive"></i>

                                                Archived

                                            </span>

                                        <?php } ?>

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

                                            <a
                                                href="admin_query_details.php?id=<?php echo $query['id']; ?>"
                                                class="action-btn view-btn"
                                                title="View Query"
                                            >
                                                <i class="bi bi-eye"></i>
                                            </a>


                                            <a
                                                href="../generate_query_pdf.php?id=<?php echo $query['id']; ?>"
                                                class="action-btn pdf-btn"
                                                title="Generate PDF"
                                                target="_blank"
                                            >
                                                <i class="bi bi-file-earmark-pdf"></i>
                                            </a>

                                        </div>

                                    </td>

                                </tr>

                            <?php } ?>

                        </tbody>

                    </table>

                </div>

            <?php } else { ?>

                <div class="empty-state">

                    <i class="bi bi-search"></i>

                    <h3>
                        No Queries Found
                    </h3>

                    <p>
                        No queries match the selected search or filter criteria.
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