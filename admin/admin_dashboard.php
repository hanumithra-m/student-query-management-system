
<?php

session_start();

include("../config/db.php");

/*
==================================================
CHECK ADMIN LOGIN
==================================================
*/

if (
    !isset($_SESSION['admin_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== "admin"
) {
    header("Location: admin_login.php");
    exit();
}

/*
==================================================
TOTAL STUDENTS
==================================================
*/

$total_students = 0;

$student_query = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM students"
);

if ($student_query) {
    $student_data = mysqli_fetch_assoc($student_query);
    $total_students = $student_data['total'];
}

/*
==================================================
TOTAL STAFF
==================================================
*/

$total_staff = 0;

$staff_query = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM staff"
);

if ($staff_query) {
    $staff_data = mysqli_fetch_assoc($staff_query);
    $total_staff = $staff_data['total'];
}

/*
==================================================
TOTAL QUERIES
==================================================
*/

$total_queries = 0;

$query_result = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM queries"
);

if ($query_result) {
    $query_data = mysqli_fetch_assoc($query_result);
    $total_queries = $query_data['total'];
}

/*
==================================================
PENDING QUERIES
==================================================
*/

$pending_queries = 0;

$pending_result = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total
     FROM queries
     WHERE status = 'Pending'"
);

if ($pending_result) {
    $pending_data = mysqli_fetch_assoc($pending_result);
    $pending_queries = $pending_data['total'];
}

/*
==================================================
RECENT QUERIES
==================================================
*/

$recent_queries = mysqli_query(
    $conn,
    "SELECT *
     FROM queries
     ORDER BY id DESC
     LIMIT 5"
);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard - Student Query Management System</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    >

    <style>

        * { box-sizing: border-box; }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f4f7fb;
            color: #263238;
        }

        /* SIDEBAR */

        .sidebar {
            width: 260px;
            min-height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            background: linear-gradient(180deg, #071b3a, #0d3d78);
            padding: 25px 15px;
            z-index: 1000;
            transition: 0.3s;
        }

        .brand {
            color: white;
            text-align: center;
            padding: 10px 5px 28px;
            border-bottom: 1px solid rgba(255,255,255,0.12);
            margin-bottom: 20px;
        }

        .brand-icon {
            width: 62px;
            height: 62px;
            margin: 0 auto 10px;
            background: rgba(255,255,255,0.12);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
        }

        .brand h4 {
            font-size: 17px;
            margin: 0;
            font-weight: 700;
        }

        .brand p {
            font-size: 11px;
            margin: 5px 0 0;
            color: #c8d8ee;
        }

        /* SIDEBAR MENU */

        .menu-title {
            color: #8faed4;
            font-size: 10px;
            font-weight: bold;
            letter-spacing: 1px;
            margin: 20px 12px 8px;
            text-transform: uppercase;
        }

        .sidebar a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 14px;
            margin-bottom: 5px;
            border-radius: 9px;
            text-decoration: none;
            color: #d8e5f5;
            font-size: 14px;
            transition: 0.25s;
        }

        .sidebar a i {
            font-size: 17px;
            width: 20px;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: rgba(255,255,255,0.13);
            color: white;
        }

        .logout-link {
            margin-top: 25px;
            background: rgba(220,53,69,0.15);
        }

        .logout-link:hover {
            background: rgba(220,53,69,0.35) !important;
        }

        /* MAIN CONTENT */

        .main-content {
            margin-left: 260px;
            min-height: 100vh;
            padding: 30px;
        }

        /* TOP HEADER */

        .top-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 30px;
        }

        .page-title h2 {
            margin: 0;
            color: #102a43;
            font-size: 27px;
            font-weight: 700;
        }

        .page-title p {
            margin: 6px 0 0;
            color: #6c757d;
            font-size: 14px;
        }

        .admin-profile {
            display: flex;
            align-items: center;
            gap: 10px;
            background: white;
            padding: 9px 14px;
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
        }

        .profile-icon {
            width: 38px;
            height: 38px;
            background: #e8f0ff;
            color: #0d6efd;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 19px;
        }

        .profile-text strong {
            display: block;
            font-size: 13px;
            color: #263238;
        }

        .profile-text span {
            font-size: 11px;
            color: #6c757d;
        }

        /* STAT CARDS */

        .stats-row { margin-bottom: 30px; }

        .stat-card {
            background: white;
            border-radius: 14px;
            padding: 22px;
            min-height: 145px;
            box-shadow: 0 5px 18px rgba(0,0,0,0.06);
            position: relative;
            overflow: hidden;
            transition: 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.10);
        }

        .stat-card::after {
            content: "";
            position: absolute;
            width: 90px;
            height: 90px;
            border-radius: 50%;
            right: -30px;
            bottom: -35px;
            opacity: 0.08;
        }

        .student-card::after { background: #0d6efd; }
        .staff-card::after { background: #20a46a; }
        .query-card::after { background: #7544d8; }
        .pending-card::after { background: #f0a33a; }

        .stat-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .stat-title {
            color: #6c757d;
            font-size: 13px;
            font-weight: 600;
        }

        .stat-icon {
            width: 45px;
            height: 45px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 21px;
        }

        .student-icon { background: #e8f0ff; color: #0d6efd; }
        .staff-icon { background: #e7f7ef; color: #20a46a; }
        .query-icon { background: #f0ebff; color: #7544d8; }
        .pending-icon { background: #fff4df; color: #d88900; }

        .stat-number {
            font-size: 32px;
            font-weight: 700;
            margin-top: 18px;
            color: #102a43;
        }

        /* CONTENT CARD */

        .content-card {
            background: white;
            border-radius: 14px;
            padding: 22px;
            box-shadow: 0 5px 18px rgba(0,0,0,0.06);
        }

        .card-header-custom {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #edf0f4;
        }

        .card-header-custom h5 {
            margin: 0;
            font-weight: 700;
            color: #102a43;
        }

        .view-all-btn {
            background: #eef4ff;
            color: #0d6efd;
            text-decoration: none;
            padding: 8px 14px;
            border-radius: 7px;
            font-size: 12px;
            font-weight: 600;
            transition: 0.2s;
        }

        .view-all-btn:hover {
            background: #0d6efd;
            color: white;
        }

        /* TABLE */

        .table { margin-bottom: 0; }

        .table thead th {
            background: #f7f9fc;
            color: #52616b;
            font-size: 12px;
            border: none;
            padding: 13px;
        }

        .table tbody td {
            font-size: 13px;
            padding: 14px 13px;
            vertical-align: middle;
            border-color: #edf0f4;
        }

        .status-badge {
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            display: inline-block;
        }

        .status-pending { background: #fff4df; color: #c97900; }
        .status-progress { background: #e8f0ff; color: #0d6efd; }
        .status-resolved { background: #e7f7ef; color: #198754; }
        .status-other { background: #f0f1f3; color: #6c757d; }

        /* MOBILE MENU */

        .mobile-menu-btn {
            display: none;
            border: none;
            background: #071b3a;
            color: white;
            width: 42px;
            height: 42px;
            border-radius: 9px;
            font-size: 20px;
        }

        .sidebar-overlay { display: none; }

        /* RESPONSIVE */

        @media (max-width: 991px) {

            .sidebar { transform: translateX(-100%); }

            .sidebar.show { transform: translateX(0); }

            .sidebar-overlay {
                position: fixed;
                display: none;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0,0,0,0.4);
                z-index: 999;
            }

            .sidebar-overlay.show { display: block; }

            .main-content {
                margin-left: 0;
                padding: 22px;
            }

            .mobile-menu-btn {
                display: flex;
                align-items: center;
                justify-content: center;
            }
        }

        @media (max-width: 576px) {

            .main-content { padding: 16px; }

            .top-header {
                align-items: flex-start;
                gap: 15px;
                margin-bottom: 22px;
            }

            .page-title h2 { font-size: 22px; }
            .page-title p { font-size: 12px; }
            .admin-profile { display: none; }
            .stat-number { font-size: 28px; }
            .content-card { padding: 15px; }
            .table-responsive { font-size: 12px; }
        }

    </style>

</head>

<body>

<!-- SIDEBAR OVERLAY -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- SIDEBAR -->
<aside class="sidebar" id="sidebar">

    <div class="brand">

        <div class="brand-icon">
            <i class="bi bi-shield-lock-fill"></i>
        </div>

        <h4>Admin Panel</h4>

        <p>Student Query Management System</p>

    </div>

    <div class="menu-title">Main Menu</div>

    <a href="admin_dashboard.php" class="active">
        <i class="bi bi-grid-fill"></i>
        Dashboard
    </a>

    <a href="admin_students.php">
        <i class="bi bi-people-fill"></i>
        Students
    </a>

    <a href="admin_staff.php">
        <i class="bi bi-person-workspace"></i>
        Staff
    </a>

    <a href="admin_queries.php">
        <i class="bi bi-chat-left-text-fill"></i>
        All Queries
    </a>

    <div class="menu-title">Account</div>

    <a href="admin_profile.php">
        <i class="bi bi-person-circle"></i>
        Admin Profile
    </a>

    <a href="admin_change_password.php">
        <i class="bi bi-key-fill"></i>
        Change Password
    </a>

    <a href="admin_logout.php" class="logout-link">
        <i class="bi bi-box-arrow-right"></i>
        Logout
    </a>

</aside>

<!-- MAIN CONTENT -->
<main class="main-content">

    <!-- TOP HEADER -->
    <div class="top-header">

        <div class="d-flex align-items-start gap-3">

            <button class="mobile-menu-btn" id="mobileMenuBtn">
                <i class="bi bi-list"></i>
            </button>

            <div class="page-title">

                <h2>
                    Welcome,
                    <?php
                    echo htmlspecialchars(
                        $_SESSION['admin_username'] ?? 'Admin'
                    );
                    ?> 👋
                </h2>

                <p>
                    Manage students, staff and queries from one place.
                </p>

            </div>

        </div>

        <div class="admin-profile">

            <div class="profile-icon">
                <i class="bi bi-person-fill"></i>
            </div>

            <div class="profile-text">

                <strong>
                    <?php
                    echo htmlspecialchars(
                        $_SESSION['admin_username'] ?? 'Admin'
                    );
                    ?>
                </strong>

                <span>System Administrator</span>

            </div>

        </div>

    </div>

    <!-- STATISTICS -->
    <div class="row g-4 stats-row">

        <!-- TOTAL STUDENTS -->
        <div class="col-xl-3 col-md-6">
            <div class="stat-card student-card">

                <div class="stat-top">

                    <span class="stat-title">Total Students</span>

                    <div class="stat-icon student-icon">
                        <i class="bi bi-people-fill"></i>
                    </div>

                </div>

                <div class="stat-number">
                    <?php echo $total_students; ?>
                </div>

            </div>
        </div>

        <!-- TOTAL STAFF -->
        <div class="col-xl-3 col-md-6">
            <div class="stat-card staff-card">

                <div class="stat-top">

                    <span class="stat-title">Total Staff</span>

                    <div class="stat-icon staff-icon">
                        <i class="bi bi-person-workspace"></i>
                    </div>

                </div>

                <div class="stat-number">
                    <?php echo $total_staff; ?>
                </div>

            </div>
        </div>

        <!-- TOTAL QUERIES -->
        <div class="col-xl-3 col-md-6">
            <div class="stat-card query-card">

                <div class="stat-top">

                    <span class="stat-title">Total Queries</span>

                    <div class="stat-icon query-icon">
                        <i class="bi bi-chat-left-text-fill"></i>
                    </div>

                </div>

                <div class="stat-number">
                    <?php echo $total_queries; ?>
                </div>

            </div>
        </div>

        <!-- PENDING QUERIES -->
        <div class="col-xl-3 col-md-6">
            <div class="stat-card pending-card">

                <div class="stat-top">

                    <span class="stat-title">Pending Queries</span>

                    <div class="stat-icon pending-icon">
                        <i class="bi bi-hourglass-split"></i>
                    </div>

                </div>

                <div class="stat-number">
                    <?php echo $pending_queries; ?>
                </div>

            </div>
        </div>

    </div>

    <!-- RECENT QUERIES -->
    <div class="content-card">

        <div class="card-header-custom">

            <h5>
                <i class="bi bi-clock-history me-2"></i>
                Recent Queries
            </h5>

            <a href="admin_queries.php" class="view-all-btn">
                View All
            </a>

        </div>

        <div class="table-responsive">

            <table class="table">

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Student</th>
                        <th>Category</th>
                        <th>Department</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                <?php

                if (
                    $recent_queries &&
                    mysqli_num_rows($recent_queries) > 0
                ) {

                    while ($row = mysqli_fetch_assoc($recent_queries)) {

                        $status = isset($row['status'])
                            ? $row['status']
                            : 'Pending';

                        $status_class = 'status-other';

                        if (strtolower($status) === 'pending') {
                            $status_class = 'status-pending';
                        } elseif (strtolower($status) === 'in progress') {
                            $status_class = 'status-progress';
                        } elseif (strtolower($status) === 'resolved') {
                            $status_class = 'status-resolved';
                        }

                ?>

                    <tr>

                        <td>
                            #<?php
                            echo htmlspecialchars(
                                (string)($row['id'] ?? '')
                            );
                            ?>
                        </td>

                        <td>
                            <?php
                            echo htmlspecialchars(
                                (string)($row['student_name'] ?? 'Student')
                            );
                            ?>
                        </td>

                        <td>
                            <?php
                            echo htmlspecialchars(
                                (string)($row['category'] ?? '-')
                            );
                            ?>
                        </td>

                        <td>
                            <?php
                            echo htmlspecialchars(
                                (string)($row['department'] ?? '-')
                            );
                            ?>
                        </td>

                        <td>
                            <span class="status-badge <?php echo $status_class; ?>">
                                <?php echo htmlspecialchars($status); ?>
                            </span>
                        </td>

                    </tr>

                <?php

                    }

                } else {

                ?>

                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">
                            <i class="bi bi-inbox me-2"></i>
                            No queries found.
                        </td>
                    </tr>

                <?php } ?>

                </tbody>

            </table>

        </div>

    </div>

</main>

<!-- JAVASCRIPT -->
<script>

const mobileMenuBtn = document.getElementById("mobileMenuBtn");
const sidebar = document.getElementById("sidebar");
const sidebarOverlay = document.getElementById("sidebarOverlay");

mobileMenuBtn.addEventListener("click", function() {

    sidebar.classList.toggle("show");
    sidebarOverlay.classList.toggle("show");

});

sidebarOverlay.addEventListener("click", function() {

    sidebar.classList.remove("show");
    sidebarOverlay.classList.remove("show");

});

</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
