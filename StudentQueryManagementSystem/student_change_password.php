<?php
session_start();
include("config/db.php");

if (!isset($_SESSION['student_id']) || $_SESSION['role'] != "student") {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION['student_id'];

$message = "";
$message_type = "";

if (isset($_POST['change_password'])) {

    $current_password = trim($_POST['current_password'] ?? "");
    $new_password = trim($_POST['new_password'] ?? "");
    $confirm_password = trim($_POST['confirm_password'] ?? "");

    if ($current_password == "" || $new_password == "" || $confirm_password == "") {

        $message = "Please fill all the fields.";
        $message_type = "danger";

    } elseif ($new_password != $confirm_password) {

        $message = "New password and confirm password do not match.";
        $message_type = "danger";

    } elseif ($current_password == $new_password) {

        $message = "New password must be different from your current password.";
        $message_type = "danger";

    } else {

        // Check current password
        $sql = "SELECT password FROM students WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $student_id);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows == 1) {

            $student = $result->fetch_assoc();
            $stored_password = $student['password'];

            // Current password check
            if ($current_password != $stored_password) {

                $message = "Current password is incorrect.";
                $message_type = "danger";

            } else {

                // Update new password
                $update_sql = "UPDATE students SET password = ? WHERE id = ?";
                $update_stmt = $conn->prepare($update_sql);
                $update_stmt->bind_param("si", $new_password, $student_id);

                if ($update_stmt->execute()) {

                    $message = "Password changed successfully!";
                    $message_type = "success";

                } else {

                    $message = "Failed to change password. Please try again.";
                    $message_type = "danger";
                }

                $update_stmt->close();
            }

        } else {

            $message = "Student account not found.";
            $message_type = "danger";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Change Password - Student Query Management System</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<link rel="stylesheet"
href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<style>

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f4f7fb;
}

/* TOP NAVBAR */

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

.student-info {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 15px;
}

.student-info i {
    font-size: 30px;
}

/* SIDEBAR */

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
    transition: .3s;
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

/* MAIN CONTENT */

.main-content {
    margin-left: 240px;
    padding: 100px 35px 40px;
}

.page-title {
    font-size: 28px;
    font-weight: 700;
    color: #071b3a;
    margin-bottom: 5px;
}

.page-subtitle {
    color: #6c757d;
    margin-bottom: 30px;
}

/* PASSWORD CARD */

.password-card {
    background: white;
    border-radius: 14px;
    padding: 30px;
    box-shadow: 0 4px 18px rgba(0,0,0,.08);
    max-width: 700px;
}

.password-header {
    display: flex;
    align-items: center;
    gap: 20px;
    padding-bottom: 25px;
    margin-bottom: 25px;
    border-bottom: 1px solid #e5e5e5;
}

.password-icon {
    width: 75px;
    height: 75px;
    border-radius: 50%;
    background: #1261c9;
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 38px;
    flex-shrink: 0;
}

.password-header h3 {
    margin: 0;
    color: #071b3a;
    font-weight: 700;
}

.password-header p {
    margin: 5px 0 0;
    color: #777;
}

/* FORM */

.form-label {
    font-weight: 600;
    color: #071b3a;
}

.form-control {
    padding: 12px;
    border-radius: 7px;
}

.form-control:focus {
    border-color: #1261c9;
    box-shadow: 0 0 0 0.2rem rgba(18,97,201,.15);
}

.change-btn {
    background: #071b3a;
    color: white;
    padding: 11px 20px;
    border: none;
    border-radius: 7px;
    transition: .3s;
}

.change-btn:hover {
    background: #123a70;
    color: white;
}

.back-btn {
    margin-top: 15px;
    background: #e9eef5;
    color: #071b3a;
    padding: 11px 20px;
    border-radius: 7px;
    text-decoration: none;
    display: inline-block;
}

.back-btn:hover {
    background: #d9e2ef;
    color: #071b3a;
}

.menu-btn {
    display: none;
    background: transparent;
    border: none;
    color: white;
    font-size: 25px;
}

/* MOBILE */

@media(max-width:768px) {

    .top-navbar {
        padding: 0 15px;
        justify-content: flex-start;
        gap: 10px;
    }

    .brand {
        font-size: 16px;
    }

    .brand i {
        font-size: 24px;
    }

    .student-info {
        margin-left: auto;
    }

    .student-info span {
        display: none;
    }

    .menu-btn {
        display: block;
        margin-right: 10px;
    }

    .sidebar {
        left: -240px;
        transition: .3s;
    }

    .sidebar.show {
        left: 0;
    }

    .main-content {
        margin-left: 0;
        padding: 95px 18px 30px;
    }

    .page-title {
        font-size: 24px;
    }

    .password-card {
        padding: 20px;
        max-width: 100%;
    }
}

@media(max-width:480px) {

    .brand {
        font-size: 14px;
    }

    .brand i {
        font-size: 22px;
    }

    .password-icon {
        width: 60px;
        height: 60px;
        font-size: 30px;
    }

    .password-header {
        gap: 15px;
    }

    .password-header h3 {
        font-size: 20px;
    }

    .password-card {
        padding: 16px;
    }

    .change-btn,
    .back-btn {
        width: 100%;
        text-align: center;
    }
}

</style>

</head>

<body>

<!-- TOP NAVBAR -->

<div class="top-navbar">

    <button class="menu-btn" onclick="toggleSidebar()">
        <i class="bi bi-list"></i>
    </button>

    <div class="brand">
        <i class="bi bi-mortarboard-fill"></i>
        <span>Student Query Management System</span>
    </div>

    <div class="student-info">
        <i class="bi bi-person-circle"></i>
        <span>Welcome, Student</span>
    </div>

</div>


<!-- SIDEBAR -->

<div class="sidebar" id="sidebar">

    <a href="student_dashboard.php">
        <i class="bi bi-speedometer2"></i>
        Dashboard
    </a>

    <a href="submit_query.php">
        <i class="bi bi-plus-circle"></i>
        Raise Query
    </a>

    <a href="view_queries.php">
        <i class="bi bi-list-check"></i>
        My Queries
    </a>

    <a href="student_profile.php">
        <i class="bi bi-person"></i>
        Profile
    </a>

    <a href="student_change_password.php" class="active">
        <i class="bi bi-key"></i>
        Change Password
    </a>

    <a href="logout.php" class="logout">
        <i class="bi bi-box-arrow-right"></i>
        Logout
    </a>

</div>


<!-- MAIN CONTENT -->

<div class="main-content">

    <h1 class="page-title">Change Password</h1>

    <p class="page-subtitle">
        Update your student account password
    </p>


    <div class="password-card">

        <div class="password-header">

            <div class="password-icon">
                <i class="bi bi-key-fill"></i>
            </div>

            <div>
                <h3>Change Password</h3>
                <p>Enter your current password and create a new one.</p>
            </div>

        </div>


        <?php if ($message != "") { ?>

            <div class="alert alert-<?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>

        <?php } ?>


        <form method="POST" action="student_change_password.php">

            <div class="mb-3">

                <label class="form-label">
                    Current Password
                </label>

                <input
                    type="password"
                    name="current_password"
                    class="form-control"
                    required
                >

            </div>


            <div class="mb-3">

                <label class="form-label">
                    New Password
                </label>

                <input
                    type="password"
                    name="new_password"
                    class="form-control"
                    required
                >

            </div>


            <div class="mb-4">

                <label class="form-label">
                    Confirm New Password
                </label>

                <input
                    type="password"
                    name="confirm_password"
                    class="form-control"
                    required
                >

            </div>


            <button type="submit" name="change_password" class="change-btn">
                <i class="bi bi-check-circle"></i>
                Change Password
            </button>

            <a href="student_dashboard.php" class="back-btn">
                <i class="bi bi-arrow-left"></i>
                Back to Dashboard
            </a>

        </form>

    </div>

</div>


<script>

function toggleSidebar() {
    document.getElementById("sidebar").classList.toggle("show");
}

</script>

</body>
</html>