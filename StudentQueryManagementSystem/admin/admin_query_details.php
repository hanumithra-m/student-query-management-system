<?php

session_start();

include("../config/db.php");

if (
    !isset($_SESSION['admin_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== "admin"
) {
    header("Location: admin_login.php");
    exit();
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: admin_queries.php");
    exit();
}

$query_id = intval($_GET['id']);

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
            s.department AS student_department,
            s.year,
            s.email AS student_email
        FROM queries q
        INNER JOIN categories c ON q.category_id = c.id
        INNER JOIN departments d ON q.department_id = d.id
        INNER JOIN students s ON q.student_id = s.id
        WHERE q.id = ?
        LIMIT 1";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Database error.");
}

mysqli_stmt_bind_param($stmt, "i", $query_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) == 0) {
    mysqli_stmt_close($stmt);
    header("Location: admin_queries.php");
    exit();
}

$query = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

$status = strtolower(trim($query['status']));

$status_class = "status-default";

if ($status === "pending") {
    $status_class = "status-pending";
} elseif ($status === "in progress" || $status === "in-progress") {
    $status_class = "status-in-progress";
} elseif ($status === "resolved") {
    $status_class = "status-resolved";
} elseif ($status === "closed") {
    $status_class = "status-closed";
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Query Details - Admin Panel</title>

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
            gap: 15px;
            margin-bottom: 25px;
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
            gap: 10px;
            flex-wrap: wrap;
        }

        .back-btn,
        .pdf-btn {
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

        .back-btn {
            background: #071b3a;
        }

        .back-btn:hover {
            background: #123a70;
            color: white;
        }

        .pdf-btn {
            background: #dc2626;
        }

        .pdf-btn:hover {
            background: #b91c1c;
            color: white;
        }

        .content-card {
            background: white;
            border-radius: 14px;
            padding: 30px;
            box-shadow: 0 4px 18px rgba(0,0,0,0.08);
            margin-bottom: 25px;
        }

        .card-title {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #071b3a;
            font-size: 19px;
            font-weight: 700;
            margin-bottom: 22px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eeeeee;
        }

        .card-title i {
            color: #1261c9;
        }

        .detail-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 22px;
        }

        .detail-item {
            min-width: 0;
        }

        .detail-label {
            font-size: 12px;
            color: #777;
            margin-bottom: 6px;
        }

        .detail-value {
            font-size: 15px;
            color: #071b3a;
            font-weight: 600;
            word-break: break-word;
        }

        .status {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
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
            padding: 6px 11px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }

        .subject-box {
            background: #f7f9fc;
            border-left: 4px solid #1261c9;
            padding: 17px;
            border-radius: 8px;
            color: #071b3a;
            font-size: 17px;
            font-weight: 600;
        }

        .text-box {
            background: #f7f9fc;
            border-radius: 10px;
            padding: 18px;
            color: #555;
            line-height: 1.7;
            white-space: pre-wrap;
            word-break: break-word;
            min-height: 80px;
        }

        .reply-box {
            background: #eef6ff;
            border-radius: 10px;
            padding: 18px;
            color: #1261c9;
            line-height: 1.7;
            white-space: pre-wrap;
            word-break: break-word;
            min-height: 70px;
        }

        .student-info {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 18px;
        }

        .student-item {
            background: #f7f9fc;
            border-radius: 9px;
            padding: 15px;
        }

        .student-item .detail-label {
            margin-bottom: 5px;
        }

        .student-item .detail-value {
            font-size: 14px;
        }

        .menu-btn {
            display: none;
            border: none;
            background: transparent;
            color: white;
            font-size: 24px;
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

            .detail-grid {
                grid-template-columns: repeat(2, 1fr);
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

            .content-card {
                padding: 22px;
            }

            .detail-grid {
                grid-template-columns: 1fr;
            }

            .student-info {
                grid-template-columns: 1fr;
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

            .content-card {
                padding: 18px;
            }

            .header-buttons {
                width: 100%;
            }

            .back-btn,
            .pdf-btn {
                flex: 1;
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
            Welcome, <?php echo htmlspecialchars($_SESSION['admin_username']); ?>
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

    <a href="admin_queries.php" class="active">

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

    <a href="admin_logout.php" class="logout">

        <i class="bi bi-box-arrow-right"></i>

        Logout

    </a>

</div>


<div class="main-content">

    <div class="page-header">

        <div>

            <h1>Query Details</h1>

            <p>
                View complete information about this student query.
            </p>

        </div>

        <div class="header-buttons">

            <a href="admin_queries.php" class="back-btn">

                <i class="bi bi-arrow-left"></i>

                Back to Queries

            </a>

            <a
                href="../generate_query_pdf.php?id=<?php echo $query['id']; ?>"
                class="pdf-btn"
                target="_blank"
            >

                <i class="bi bi-file-earmark-pdf"></i>

                Generate PDF

            </a>

        </div>

    </div>


    <div class="content-card">

        <div class="card-title">

            <i class="bi bi-list-check"></i>

            Query Information

        </div>


        <div class="detail-grid">

            <div class="detail-item">

                <div class="detail-label">
                    Query ID
                </div>

                <div class="detail-value">
                    #<?php echo htmlspecialchars($query['id']); ?>
                </div>

            </div>


            <div class="detail-item">

                <div class="detail-label">
                    Category
                </div>

                <div class="detail-value">
                    <?php echo htmlspecialchars($query['category_name']); ?>
                </div>

            </div>


            <div class="detail-item">

                <div class="detail-label">
                    Department
                </div>

                <div class="detail-value">
                    <?php echo htmlspecialchars($query['department_name']); ?>
                </div>

            </div>


            <div class="detail-item">

                <div class="detail-label">
                    Status
                </div>

                <div class="detail-value">

                    <span class="status <?php echo $status_class; ?>">

                        <?php echo htmlspecialchars($query['status']); ?>

                    </span>

                </div>

            </div>


            <div class="detail-item">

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


            <div class="detail-item">

                <div class="detail-label">
                    Last Updated
                </div>

                <div class="detail-value">

                    <?php

                    if (!empty($query['updated_at'])) {

                        echo date(
                            "d-m-Y h:i A",
                            strtotime($query['updated_at'])
                        );

                    } else {

                        echo "-";

                    }

                    ?>

                </div>

            </div>


            <div class="detail-item">

                <div class="detail-label">
                    Archive Status
                </div>

                <div class="detail-value">

                    <?php if ((int)$query['is_archived'] === 1) { ?>

                        <span class="archived-badge">
                            Archived
                        </span>

                    <?php } else { ?>

                        <span class="status status-default">
                            Active
                        </span>

                    <?php } ?>

                </div>

            </div>

        </div>

    </div>


    <div class="content-card">

        <div class="card-title">

            <i class="bi bi-chat-square-text"></i>

            Query Content

        </div>


        <div style="margin-bottom:20px;">

            <div class="detail-label">
                Subject
            </div>

            <div class="subject-box">

                <?php echo htmlspecialchars($query['subject']); ?>

            </div>

        </div>


        <div>

            <div class="detail-label">
                Description
            </div>

            <div class="text-box">

                <?php

                echo nl2br(
                    htmlspecialchars($query['description'])
                );

                ?>

            </div>

        </div>

    </div>


    <div class="content-card">

        <div class="card-title">

            <i class="bi bi-person-circle"></i>

            Student Information

        </div>


        <div class="student-info">

            <div class="student-item">

                <div class="detail-label">
                    Student Name
                </div>

                <div class="detail-value">

                    <?php
                    echo htmlspecialchars($query['student_name']);
                    ?>

                </div>

            </div>


            <div class="student-item">

                <div class="detail-label">
                    Register Number
                </div>

                <div class="detail-value">

                    <?php
                    echo htmlspecialchars($query['register_no']);
                    ?>

                </div>

            </div>


            <div class="student-item">

                <div class="detail-label">
                    Email Address
                </div>

                <div class="detail-value">

                    <?php
                    echo htmlspecialchars($query['student_email']);
                    ?>

                </div>

            </div>


            <div class="student-item">

                <div class="detail-label">
                    Student Department
                </div>

                <div class="detail-value">

                    <?php
                    echo htmlspecialchars($query['student_department']);
                    ?>

                </div>

            </div>


            <div class="student-item">

                <div class="detail-label">
                    Year
                </div>

                <div class="detail-value">

                    <?php
                    echo htmlspecialchars($query['year']);
                    ?>

                </div>

            </div>

        </div>

    </div>


    <div class="content-card">

        <div class="card-title">

            <i class="bi bi-reply-fill"></i>

            Staff Reply

        </div>


        <div class="reply-box">

            <?php

            if (!empty($query['reply'])) {

                echo nl2br(
                    htmlspecialchars($query['reply'])
                );

            } else {

                echo "No reply has been provided yet.";

            }

            ?>

        </div>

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

</body>

</html>
