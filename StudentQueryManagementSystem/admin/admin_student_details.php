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

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: admin_students.php");
    exit();
}

$student_id = intval($_GET['id']);

$student_sql = "
    SELECT
        id,
        name,
        register_no,
        department,
        year,
        email
    FROM students
    WHERE id = ?
    LIMIT 1
";

$student_stmt = mysqli_prepare($conn, $student_sql);
mysqli_stmt_bind_param($student_stmt, "i", $student_id);
mysqli_stmt_execute($student_stmt);

$student_result = mysqli_stmt_get_result($student_stmt);

if (mysqli_num_rows($student_result) == 0) {
    mysqli_stmt_close($student_stmt);
    header("Location: admin_students.php");
    exit();
}

$student = mysqli_fetch_assoc($student_result);

mysqli_stmt_close($student_stmt);


$query_sql = "
    SELECT
        q.id,
        q.subject,
        q.status,
        q.created_at,
        q.is_archived,
        c.category_name,
        d.department_name
    FROM queries q
    INNER JOIN categories c
        ON q.category_id = c.id
    INNER JOIN departments d
        ON q.department_id = d.id
    WHERE q.student_id = ?
    ORDER BY q.created_at DESC
";

$query_stmt = mysqli_prepare($conn, $query_sql);
mysqli_stmt_bind_param($query_stmt, "i", $student_id);
mysqli_stmt_execute($query_stmt);

$query_result = mysqli_stmt_get_result($query_stmt);

$total_queries = mysqli_num_rows($query_result);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Details - Admin Panel</title>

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

        .back-btn {
            background: #071b3a;
            color: white;
            text-decoration: none;
            padding: 10px 17px;
            border-radius: 8px;
            font-size: 14px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: 0.3s;
        }

        .back-btn:hover {
            background: #123a70;
            color: white;
        }

        .student-card {
            background: white;
            border-radius: 14px;
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.08);
            padding: 30px;
            margin-bottom: 25px;
        }

        .student-top {
            display: flex;
            align-items: center;
            gap: 20px;
            padding-bottom: 25px;
            border-bottom: 1px solid #eeeeee;
            margin-bottom: 10px;
        }

        .student-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: #eef6ff;
            color: #1261c9;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 38px;
            flex-shrink: 0;
        }

        .student-top h2 {
            color: #071b3a;
            font-size: 24px;
            margin-bottom: 6px;
        }

        .student-top p {
            color: #777;
            margin: 0;
            font-size: 14px;
        }

        .details-grid {
            display: grid;
            grid-template-columns: 220px 1fr;
        }

        .detail-row {
            display: contents;
        }

        .detail-label,
        .detail-value {
            padding: 17px 10px;
            border-bottom: 1px solid #eeeeee;
        }

        .detail-label {
            color: #071b3a;
            font-weight: 600;
        }

        .detail-value {
            color: #555;
        }

        .account-pill {
            display: inline-block;
            background: #eef6ff;
            color: #1261c9;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
        }

        .query-section {
            background: white;
            border-radius: 14px;
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.08);
            padding: 30px;
        }

        .section-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .section-header h2 {
            color: #071b3a;
            font-size: 21px;
            margin: 0;
        }

        .query-count {
            background: #eef6ff;
            color: #1261c9;
            padding: 7px 13px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
        }

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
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
            background: #f8fbff;
        }

        .status {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
        }

        .status.pending {
            background: #fff4d6;
            color: #a66a00;
        }

        .status.in-progress {
            background: #e5f1ff;
            color: #1261c9;
        }

        .status.resolved {
            background: #e4f8eb;
            color: #18864b;
        }

        .status.closed {
            background: #eeeeee;
            color: #555;
        }

        .status.other {
            background: #f1e8ff;
            color: #7141b8;
        }

        .archived-badge {
            display: inline-block;
            margin-left: 6px;
            background: #f0f0f0;
            color: #666;
            padding: 3px 7px;
            border-radius: 10px;
            font-size: 10px;
            font-weight: 600;
        }

        .view-btn {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: #1261c9;
            color: white;
            text-decoration: none;
            padding: 7px 11px;
            border-radius: 6px;
            font-size: 12px;
            white-space: nowrap;
            transition: 0.3s;
        }

        .view-btn:hover {
            background: #0d4f9f;
            color: white;
        }

        .empty-state {
            text-align: center;
            padding: 45px 20px;
            color: #777;
        }

        .empty-state i {
            font-size: 45px;
            color: #b8c4d6;
            display: block;
            margin-bottom: 12px;
        }

        .empty-state h3 {
            color: #071b3a;
            font-size: 19px;
            margin-bottom: 7px;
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

            .page-header h1 {
                font-size: 24px;
            }

            .student-card,
            .query-section {
                padding: 22px;
            }

            .details-grid {
                grid-template-columns: 180px 1fr;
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

            .student-card,
            .query-section {
                padding: 18px;
            }

            .page-header {
                align-items: flex-start;
            }

            .page-header h1 {
                font-size: 22px;
            }

            .student-top {
                flex-direction: column;
                text-align: center;
            }

            .student-avatar {
                width: 75px;
                height: 75px;
                font-size: 35px;
            }

            .details-grid {
                grid-template-columns: 1fr;
            }

            .detail-row {
                display: grid;
                grid-template-columns: 1fr;
            }

            .detail-label {
                border-bottom: none;
                padding-bottom: 5px;
            }

            .detail-value {
                padding-top: 5px;
            }

        }

        @media (max-width: 400px) {

            .brand {
                font-size: 13px;
            }

            .brand i {
                font-size: 20px;
            }

            .student-card,
            .query-section {
                padding: 15px;
            }

            .detail-label,
            .detail-value {
                padding-left: 5px;
                padding-right: 5px;
            }

        }

    </style>

</head>

<body>

    <nav class="top-navbar">

        <div style="display:flex; align-items:center; gap:15px;">

            <button
                class="menu-btn"
                onclick="toggleSidebar()"
                aria-label="Toggle Menu"
            >
                <i class="bi bi-list"></i>
            </button>

            <div class="brand">
                <i class="bi bi-mortarboard-fill"></i>
                <span>Student Query Management System</span>
            </div>

        </div>

        <div class="admin-info">
            <i class="bi bi-shield-lock-fill"></i>
            <span>Welcome, <?php echo htmlspecialchars($_SESSION['admin_username']); ?></span>
        </div>

    </nav>


    <div class="sidebar" id="sidebar">

        <a href="admin_dashboard.php">
            <i class="bi bi-speedometer2"></i>
            Dashboard
        </a>

        <a href="admin_students.php" class="active">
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
                <h1>Student Details</h1>
                <p>View complete student information and query history.</p>
            </div>

            <a href="admin_students.php" class="back-btn">
                <i class="bi bi-arrow-left"></i>
                Back to Students
            </a>

        </div>


        <div class="student-card">

            <div class="student-top">

                <div class="student-avatar">
                    <i class="bi bi-person-fill"></i>
                </div>

                <div>
                    <h2>
                        <?php echo htmlspecialchars($student['name']); ?>
                    </h2>

                    <p>
                        Register No:
                        <?php echo htmlspecialchars($student['register_no']); ?>
                    </p>
                </div>

            </div>


            <div class="details-grid">

                <div class="detail-row">

                    <div class="detail-label">
                        Name
                    </div>

                    <div class="detail-value">
                        <?php echo htmlspecialchars($student['name']); ?>
                    </div>

                </div>


                <div class="detail-row">

                    <div class="detail-label">
                        Register Number
                    </div>

                    <div class="detail-value">
                        <?php echo htmlspecialchars($student['register_no']); ?>
                    </div>

                </div>


                <div class="detail-row">

                    <div class="detail-label">
                        Department
                    </div>

                    <div class="detail-value">
                        <?php echo htmlspecialchars($student['department']); ?>
                    </div>

                </div>


                <div class="detail-row">

                    <div class="detail-label">
                        Year
                    </div>

                    <div class="detail-value">
                        <?php echo htmlspecialchars($student['year']); ?>
                    </div>

                </div>


                <div class="detail-row">

                    <div class="detail-label">
                        Email Address
                    </div>

                    <div class="detail-value">
                        <?php echo htmlspecialchars($student['email']); ?>
                    </div>

                </div>


                <div class="detail-row">

                    <div class="detail-label">
                        Account Type
                    </div>

                    <div class="detail-value">
                        <span class="account-pill">
                            Student
                        </span>
                    </div>

                </div>

            </div>

        </div>


        <div class="query-section">

            <div class="section-header">

                <h2>
                    <i class="bi bi-list-check"></i>
                    Query History
                </h2>

                <span class="query-count">
                    <?php echo $total_queries; ?> Queries
                </span>

            </div>


            <?php if ($total_queries > 0) { ?>

                <div class="table-wrapper">

                    <table>

                        <thead>

                            <tr>

                                <th>Query ID</th>

                                <th>Subject</th>

                                <th>Category</th>

                                <th>Department</th>

                                <th>Status</th>

                                <th>Date</th>

                                <th>Action</th>

                            </tr>

                        </thead>

                        <tbody>

                            <?php while ($query = mysqli_fetch_assoc($query_result)) { ?>

                                <?php

                                $status = strtolower(trim($query['status']));

                                $status_class = "other";

                                if ($status == "pending") {
                                    $status_class = "pending";
                                } elseif ($status == "in progress" || $status == "in-progress") {
                                    $status_class = "in-progress";
                                } elseif ($status == "resolved") {
                                    $status_class = "resolved";
                                } elseif ($status == "closed") {
                                    $status_class = "closed";
                                }

                                ?>

                                <tr>

                                    <td>
                                        #<?php echo $query['id']; ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($query['subject']); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($query['category_name']); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($query['department_name']); ?>
                                    </td>

                                    <td>

                                        <span class="status <?php echo $status_class; ?>">
                                            <?php echo htmlspecialchars(ucwords($query['status'])); ?>
                                        </span>

                                        <?php if ((int)$query['is_archived'] === 1) { ?>

                                            <span class="archived-badge">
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

                                        <a
                                            href="admin_query_details.php?id=<?php echo $query['id']; ?>"
                                            class="view-btn"
                                        >
                                            <i class="bi bi-eye"></i>
                                            View
                                        </a>

                                    </td>

                                </tr>

                            <?php } ?>

                        </tbody>

                    </table>

                </div>

            <?php } else { ?>

                <div class="empty-state">

                    <i class="bi bi-inbox"></i>

                    <h3>No Queries Found</h3>

                    <p>
                        This student has not raised any queries yet.
                    </p>

                </div>

            <?php } ?>

        </div>

    </main>


    <script>

        function toggleSidebar() {
            document.getElementById("sidebar").classList.toggle("show");
        }

    </script>

</body>

</html>

<?php

mysqli_stmt_close($query_stmt);

?>
