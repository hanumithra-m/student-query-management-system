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
    header("Location: admin_staff.php");
    exit();
}

$staff_id = intval($_GET['id']);

$sql = "
    SELECT
        id,
        staff_id,
        name,
        email,
        responsible_department
    FROM staff
    WHERE id = ?
    LIMIT 1
";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $staff_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) == 0) {
    mysqli_stmt_close($stmt);
    header("Location: admin_staff.php");
    exit();
}

$staff = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

$query_sql = "
    SELECT
        q.id,
        q.subject,
        q.status,
        q.created_at,
        q.is_archived,
        c.category_name,
        d.department_name,
        s.name AS student_name,
        s.register_no
    FROM queries q
    INNER JOIN categories c ON q.category_id = c.id
    INNER JOIN departments d ON q.department_id = d.id
    INNER JOIN students s ON q.student_id = s.id
    WHERE d.department_name = ?
    ORDER BY q.created_at DESC
";

$query_stmt = mysqli_prepare($conn, $query_sql);
mysqli_stmt_bind_param(
    $query_stmt,
    "s",
    $staff['responsible_department']
);
mysqli_stmt_execute($query_stmt);

$query_result = mysqli_stmt_get_result($query_stmt);
$total_queries = mysqli_num_rows($query_result);

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Staff Details - Admin Panel</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<style>

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
}

body{
    font-family:Arial,sans-serif;
    background:#f4f7fb;
    color:#333;
}

.top-navbar{
    height:70px;
    background:#071b3a;
    color:white;
    display:flex;
    align-items:center;
    justify-content:space-between;
    padding:0 25px;
    position:fixed;
    top:0;
    left:0;
    right:0;
    z-index:1000;
}

.brand{
    display:flex;
    align-items:center;
    gap:12px;
    font-size:20px;
    font-weight:600;
}

.brand i{
    font-size:28px;
}

.admin-info{
    display:flex;
    align-items:center;
    gap:10px;
    font-size:15px;
}

.admin-info i{
    font-size:30px;
}

.menu-btn{
    display:none;
    background:none;
    border:none;
    color:white;
    font-size:25px;
}

.sidebar{
    position:fixed;
    top:70px;
    left:0;
    width:240px;
    height:calc(100vh - 70px);
    background:#071b3a;
    padding-top:20px;
    z-index:999;
    overflow-y:auto;
}

.sidebar a{
    display:flex;
    align-items:center;
    gap:13px;
    padding:14px 22px;
    color:#dbe5f5;
    text-decoration:none;
    font-size:15px;
    transition:.3s;
}

.sidebar a:hover{
    background:#123a70;
}

.sidebar a.active{
    background:#1261c9;
    color:white;
}

.sidebar a.logout{
    color:#ffb3b3;
}

.sidebar a.logout:hover{
    background:#8b1e1e;
    color:white;
}

.main-content{
    margin-left:240px;
    padding:100px 35px 40px;
    min-height:100vh;
}

.page-header{
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:15px;
    margin-bottom:25px;
    flex-wrap:wrap;
}

.page-header h1{
    color:#071b3a;
    font-size:30px;
    font-weight:700;
    margin-bottom:5px;
}

.page-header p{
    color:#777;
    margin:0;
}

.back-btn{
    background:#071b3a;
    color:white;
    text-decoration:none;
    padding:10px 17px;
    border-radius:8px;
    display:inline-flex;
    align-items:center;
    gap:8px;
}

.back-btn:hover{
    background:#123a70;
    color:white;
}

.card-box{
    background:white;
    border-radius:14px;
    box-shadow:0 4px 18px rgba(0,0,0,.08);
    padding:30px;
    margin-bottom:25px;
}

.staff-top{
    display:flex;
    align-items:center;
    gap:20px;
    padding-bottom:25px;
    border-bottom:1px solid #eee;
    margin-bottom:10px;
}

.staff-avatar{
    width:80px;
    height:80px;
    border-radius:50%;
    background:#eef6ff;
    color:#1261c9;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:38px;
}

.staff-top h2{
    color:#071b3a;
    font-size:24px;
    margin-bottom:6px;
}

.staff-top p{
    color:#777;
    margin:0;
}

.details-grid{
    display:grid;
    grid-template-columns:220px 1fr;
}

.detail-label,
.detail-value{
    padding:17px 10px;
    border-bottom:1px solid #eee;
}

.detail-label{
    color:#071b3a;
    font-weight:600;
}

.detail-value{
    color:#555;
}

.pill{
    display:inline-block;
    background:#eef6ff;
    color:#1261c9;
    padding:5px 12px;
    border-radius:20px;
    font-size:13px;
    font-weight:600;
}

.section-title{
    color:#071b3a;
    font-size:21px;
    margin-bottom:20px;
}

.table-wrapper{
    overflow-x:auto;
}

table{
    width:100%;
    min-width:900px;
    border-collapse:collapse;
}

thead{
    background:#071b3a;
    color:white;
}

th,td{
    padding:14px 12px;
    border-bottom:1px solid #eee;
    font-size:14px;
    text-align:left;
}

tbody tr:hover{
    background:#f8fbff;
}

.status{
    display:inline-block;
    padding:5px 10px;
    border-radius:20px;
    font-size:12px;
    font-weight:600;
}

.pending{
    background:#fff4d6;
    color:#a66a00;
}

.in-progress{
    background:#e5f1ff;
    color:#1261c9;
}

.resolved{
    background:#e4f8eb;
    color:#18864b;
}

.closed{
    background:#eee;
    color:#555;
}

.other{
    background:#f1e8ff;
    color:#7141b8;
}

.view-btn{
    background:#1261c9;
    color:white;
    text-decoration:none;
    padding:7px 11px;
    border-radius:6px;
    font-size:12px;
}

.view-btn:hover{
    background:#0d4f9f;
    color:white;
}

.empty{
    text-align:center;
    padding:40px;
    color:#777;
}

@media(max-width:992px){

    .menu-btn{
        display:block;
    }

    .sidebar{
        left:-240px;
        transition:.3s;
    }

    .sidebar.show{
        left:0;
    }

    .main-content{
        margin-left:0;
        padding:95px 25px 35px;
    }

}

@media(max-width:768px){

    .main-content{
        padding:90px 18px 30px;
    }

    .card-box{
        padding:22px;
    }

}

@media(max-width:576px){

    .top-navbar{
        height:65px;
    }

    .sidebar{
        top:65px;
        height:calc(100vh - 65px);
    }

    .brand{
        font-size:15px;
    }

    .brand i{
        font-size:23px;
    }

    .admin-info span{
        display:none;
    }

    .main-content{
        padding:85px 12px 25px;
    }

    .card-box{
        padding:18px;
    }

    .staff-top{
        flex-direction:column;
        text-align:center;
    }

    .details-grid{
        grid-template-columns:1fr;
    }

    .detail-label{
        border-bottom:none;
        padding-bottom:5px;
    }

    .detail-value{
        padding-top:5px;
    }

}

</style>

</head>

<body>

<nav class="top-navbar">

    <div style="display:flex;align-items:center;gap:15px;">

        <button class="menu-btn" onclick="toggleSidebar()">
            <i class="bi bi-list"></i>
        </button>

        <div class="brand">
            <i class="bi bi-mortarboard-fill"></i>
            <span>Student Query Management System</span>
        </div>

    </div>

    <div class="admin-info">
        <i class="bi bi-shield-lock-fill"></i>
        <span>
            Welcome, <?php echo htmlspecialchars($_SESSION['admin_username']); ?>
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

    <a href="admin_staff.php" class="active">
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
            <h1>Staff Details</h1>
            <p>View complete staff information and department queries.</p>
        </div>

        <a href="admin_staff.php" class="back-btn">
            <i class="bi bi-arrow-left"></i>
            Back to Staff
        </a>

    </div>

    <div class="card-box">

        <div class="staff-top">

            <div class="staff-avatar">
                <i class="bi bi-person-badge-fill"></i>
            </div>

            <div>

                <h2>
                    <?php echo htmlspecialchars($staff['name']); ?>
                </h2>

                <p>
                    Staff ID:
                    <?php echo htmlspecialchars($staff['staff_id']); ?>
                </p>

            </div>

        </div>

        <div class="details-grid">

            <div class="detail-label">Name</div>
            <div class="detail-value">
                <?php echo htmlspecialchars($staff['name']); ?>
            </div>

            <div class="detail-label">Staff ID</div>
            <div class="detail-value">
                <?php echo htmlspecialchars($staff['staff_id']); ?>
            </div>

            <div class="detail-label">Email Address</div>
            <div class="detail-value">
                <?php echo htmlspecialchars($staff['email']); ?>
            </div>

            <div class="detail-label">Responsible Department</div>
            <div class="detail-value">
                <?php echo htmlspecialchars($staff['responsible_department']); ?>
            </div>

            <div class="detail-label">Account Type</div>
            <div class="detail-value">
                <span class="pill">Staff</span>
            </div>

        </div>

    </div>

    <div class="card-box">

        <h2 class="section-title">
            <i class="bi bi-list-check"></i>
            Department Query History
        </h2>

        <?php if ($total_queries > 0) { ?>

            <div class="table-wrapper">

                <table>

                    <thead>

                        <tr>
                            <th>Query ID</th>
                            <th>Student</th>
                            <th>Register No.</th>
                            <th>Subject</th>
                            <th>Category</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Action</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php while ($query = mysqli_fetch_assoc($query_result)) {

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

                            <td>#<?php echo $query['id']; ?></td>

                            <td>
                                <?php echo htmlspecialchars($query['student_name']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($query['register_no']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($query['subject']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($query['category_name']); ?>
                            </td>

                            <td>

                                <span class="status <?php echo $status_class; ?>">
                                    <?php echo htmlspecialchars(ucwords($query['status'])); ?>
                                </span>

                            </td>

                            <td>
                                <?php echo date("d M Y", strtotime($query['created_at'])); ?>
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

            <div class="empty">
                <i class="bi bi-inbox" style="font-size:40px;"></i>
                <p>No queries found for this department.</p>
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
