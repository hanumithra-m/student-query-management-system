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

$message = "";
$message_type = "";

if (isset($_POST['update_query'])) {

    $query_id = intval($_POST['query_id']);
    $status = trim($_POST['status']);
    $reply = trim($_POST['reply']);

    if ($query_id <= 0) {

        $message = "Invalid query.";
        $message_type = "danger";

    } elseif ($status == "") {

        $message = "Please select a status.";
        $message_type = "danger";

    } else {

        $update_sql = "
            UPDATE queries
            SET
                status = ?,
                reply = ?,
                updated_at = NOW()
            WHERE id = ?
        ";

        $stmt = mysqli_prepare($conn, $update_sql);

        mysqli_stmt_bind_param(
            $stmt,
            "ssi",
            $status,
            $reply,
            $query_id
        );

        if (mysqli_stmt_execute($stmt)) {

            $message = "Query updated successfully.";
            $message_type = "success";

        } else {

            $message = "Unable to update query.";
            $message_type = "danger";

        }

        mysqli_stmt_close($stmt);
    }
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: admin_queries.php");
    exit();
}

$query_id = intval($_GET['id']);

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
        s.register_no,
        s.department AS student_department,
        s.year,
        s.email AS student_email
    FROM queries q
    INNER JOIN categories c ON q.category_id = c.id
    INNER JOIN departments d ON q.department_id = d.id
    INNER JOIN students s ON q.student_id = s.id
    WHERE q.id = ?
    LIMIT 1
";

$stmt = mysqli_prepare($conn, $sql);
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

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Manage Query - Admin Panel</title>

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
}

.page-header{
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:15px;
    flex-wrap:wrap;
    margin-bottom:25px;
}

.page-header h1{
    color:#071b3a;
    font-size:30px;
    margin-bottom:5px;
}

.page-header p{
    color:#777;
    margin:0;
}

.header-actions{
    display:flex;
    gap:10px;
    flex-wrap:wrap;
}

.btn-custom{
    text-decoration:none;
    padding:10px 16px;
    border-radius:8px;
    display:inline-flex;
    align-items:center;
    gap:7px;
    color:white;
    border:none;
    cursor:pointer;
}

.back-btn{
    background:#071b3a;
}

.pdf-btn{
    background:#1261c9;
}

.card-box{
    background:white;
    border-radius:14px;
    padding:30px;
    margin-bottom:25px;
    box-shadow:0 4px 18px rgba(0,0,0,.08);
}

.section-title{
    color:#071b3a;
    font-size:20px;
    margin-bottom:20px;
}

.info-grid{
    display:grid;
    grid-template-columns:repeat(3,1fr);
    gap:18px;
}

.info-item{
    background:#f7f9fc;
    padding:17px;
    border-radius:9px;
}

.info-item label{
    display:block;
    color:#777;
    font-size:12px;
    margin-bottom:7px;
}

.info-item strong{
    color:#071b3a;
    font-size:14px;
}

.content-box{
    background:#f8faff;
    border-left:4px solid #1261c9;
    padding:18px;
    border-radius:7px;
    white-space:pre-wrap;
    line-height:1.6;
    color:#555;
}

.form-label{
    font-weight:600;
    color:#071b3a;
}

.form-control,
.form-select{
    padding:11px 13px;
    border-radius:8px;
}

.update-btn{
    background:#1261c9;
    color:white;
    border:none;
    padding:11px 20px;
    border-radius:8px;
    cursor:pointer;
}

.alert{
    border-radius:9px;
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

    .info-grid{
        grid-template-columns:1fr;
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

    <a href="admin_staff.php">
        <i class="bi bi-person-badge"></i>
        Staff
    </a>

    <a href="admin_queries.php" class="active">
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
            <h1>Manage Query #<?php echo $query['id']; ?></h1>
            <p>Update query status and provide an administrative reply.</p>
        </div>

        <div class="header-actions">

            <a
                href="admin_queries.php"
                class="btn-custom back-btn"
            >
                <i class="bi bi-arrow-left"></i>
                Back
            </a>

            <a
                href="../generate_query_pdf.php?id=<?php echo $query['id']; ?>"
                class="btn-custom pdf-btn"
            >
                <i class="bi bi-file-earmark-pdf"></i>
                PDF
            </a>

        </div>

    </div>

    <?php if ($message != "") { ?>

        <div class="alert alert-<?php echo $message_type; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>

    <?php } ?>

    <div class="card-box">

        <h2 class="section-title">
            <i class="bi bi-info-circle"></i>
            Query Information
        </h2>

        <div class="info-grid">

            <div class="info-item">
                <label>Query ID</label>
                <strong>#<?php echo $query['id']; ?></strong>
            </div>

            <div class="info-item">
                <label>Category</label>
                <strong>
                    <?php echo htmlspecialchars($query['category_name']); ?>
                </strong>
            </div>

            <div class="info-item">
                <label>Department</label>
                <strong>
                    <?php echo htmlspecialchars($query['department_name']); ?>
                </strong>
            </div>

            <div class="info-item">
                <label>Student</label>
                <strong>
                    <?php echo htmlspecialchars($query['student_name']); ?>
                </strong>
            </div>

            <div class="info-item">
                <label>Register Number</label>
                <strong>
                    <?php echo htmlspecialchars($query['register_no']); ?>
                </strong>
            </div>

            <div class="info-item">
                <label>Submitted Date</label>
                <strong>
                    <?php echo date("d M Y, h:i A", strtotime($query['created_at'])); ?>
                </strong>
            </div>

        </div>

    </div>

    <div class="card-box">

        <h2 class="section-title">
            <i class="bi bi-chat-left-text"></i>
            Query Content
        </h2>

        <p>
            <strong>
                <?php echo htmlspecialchars($query['subject']); ?>
            </strong>
        </p>

        <div class="content-box">
            <?php echo htmlspecialchars($query['description']); ?>
        </div>

    </div>

    <div class="card-box">

        <h2 class="section-title">
            <i class="bi bi-pencil-square"></i>
            Update Query
        </h2>

        <form method="POST">

            <input
                type="hidden"
                name="query_id"
                value="<?php echo $query['id']; ?>"
            >

            <div class="mb-3">

                <label class="form-label">
                    Status
                </label>

                <select name="status" class="form-select" required>

                    <option value="Pending"
                        <?php if (strtolower($query['status']) == "pending") echo "selected"; ?>>
                        Pending
                    </option>

                    <option value="In Progress"
                        <?php if (strtolower($query['status']) == "in progress") echo "selected"; ?>>
                        In Progress
                    </option>

                    <option value="Resolved"
                        <?php if (strtolower($query['status']) == "resolved") echo "selected"; ?>>
                        Resolved
                    </option>

                    <option value="Closed"
                        <?php if (strtolower($query['status']) == "closed") echo "selected"; ?>>
                        Closed
                    </option>

                </select>

            </div>

            <div class="mb-3">

                <label class="form-label">
                    Staff / Admin Reply
                </label>

                <textarea
                    name="reply"
                    class="form-control"
                    rows="6"
                    placeholder="Enter reply for the student..."
                ><?php echo htmlspecialchars($query['reply'] ?? ''); ?></textarea>

            </div>

            <button type="submit" name="update_query" class="update-btn">

                <i class="bi bi-check-circle"></i>
                Update Query

            </button>

        </form>

    </div>

</main>

<script>

function toggleSidebar() {
    document.getElementById("sidebar").classList.toggle("show");
}

</script>

</body>

</html>
