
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

$message = "";
$message_type = "";

/*
==================================================
PASSWORD STORAGE FILE
==================================================
*/

$password_file = __DIR__ . "/admin_password.txt";

/*
==================================================
GET CURRENT ADMIN PASSWORD
==================================================
*/

if (file_exists($password_file)) {

    $admin_password = file_get_contents($password_file);

    if ($admin_password === false || $admin_password === "") {
        $admin_password = "admin123";
    }

} else {

    $admin_password = "admin123";
}

/*
==================================================
CHANGE PASSWORD
==================================================
*/

if (isset($_POST['change_password'])) {

    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (
        trim($current_password) === "" ||
        trim($new_password) === "" ||
        trim($confirm_password) === ""
    ) {

        $message = "Please fill in all fields.";
        $message_type = "error";

    } elseif ($current_password !== $admin_password) {

        $message = "Current password is incorrect.";
        $message_type = "error";

    } elseif ($new_password !== $confirm_password) {

        $message = "New password and confirm password do not match.";
        $message_type = "error";

    } elseif ($current_password === $new_password) {

        $message = "New password must be different from the current password.";
        $message_type = "error";

    } else {

        /*
        ==========================================
        SAVE NEW PASSWORD
        ==========================================
        */

        $saved = file_put_contents(
            $password_file,
            $new_password,
            LOCK_EX
        );

        if ($saved !== false) {

            $admin_password = $new_password;

            $message = "Admin password changed successfully. You can now use your new password to log in.";
            $message_type = "success";

        } else {

            $message = "Unable to save the new password. Check your hosting folder permissions.";
            $message_type = "error";
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Change Password - Admin Panel</title>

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
            display: flex;
            justify-content: space-between;
            align-items: center;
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

        .password-card {
            max-width: 700px;
            margin: 0 auto;
            background: white;
            border-radius: 14px;
            padding: 35px;
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.08);
        }

        .password-icon {
            width: 80px;
            height: 80px;
            margin: 0 auto 20px;
            border-radius: 50%;
            background: #eef6ff;
            color: #1261c9;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 38px;
        }

        .password-card h2 {
            text-align: center;
            color: #071b3a;
            font-size: 24px;
            margin-bottom: 8px;
        }

        .password-card .subtitle {
            text-align: center;
            color: #777;
            margin-bottom: 30px;
            font-size: 14px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            color: #071b3a;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .input-box {
            position: relative;
        }

        .input-box > i:first-child {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #1261c9;
            font-size: 18px;
        }

        .input-box input {
            width: 100%;
            padding: 13px 45px;
            border: 1px solid #d7dce5;
            border-radius: 8px;
            outline: none;
            font-size: 15px;
            transition: 0.3s;
        }

        .input-box input:focus {
            border-color: #1261c9;
            box-shadow: 0 0 0 3px rgba(18, 97, 201, 0.1);
        }

        .toggle-password {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #777 !important;
            cursor: pointer;
            left: auto !important;
        }

        .btn-row {
            display: flex;
            gap: 12px;
            margin-top: 25px;
        }

        .btn-change {
            flex: 1;
            border: none;
            background: #1261c9;
            color: white;
            padding: 13px 20px;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
        }

        .btn-change:hover {
            background: #0d4fa8;
        }

        .btn-cancel {
            flex: 1;
            text-align: center;
            text-decoration: none;
            background: #071b3a;
            color: white;
            padding: 13px 20px;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 600;
            transition: 0.3s;
        }

        .btn-cancel:hover {
            background: #123a70;
            color: white;
        }

        .message {
            padding: 13px 15px;
            border-radius: 8px;
            margin-bottom: 22px;
            font-size: 14px;
            line-height: 1.5;
            overflow-wrap: anywhere;
        }

        .message.success {
            background: #eaf8ef;
            color: #18743b;
            border: 1px solid #b8e5c7;
        }

        .message.error {
            background: #fff0f0;
            color: #b42318;
            border: 1px solid #f0b8b8;
        }

        .password-note {
            margin-top: 22px;
            padding: 14px 16px;
            background: #f4f7fb;
            border-radius: 8px;
            color: #666;
            font-size: 13px;
            line-height: 1.6;
        }

        .password-note i {
            color: #1261c9;
            margin-right: 6px;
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

            .password-card {
                padding: 25px 22px;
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

            .password-card {
                padding: 20px 18px;
            }

            .password-icon {
                width: 70px;
                height: 70px;
                font-size: 32px;
            }

            .btn-row {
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

            .password-card {
                padding: 18px 15px;
            }
        }

    </style>

</head>

<body>

<nav class="top-navbar">

    <div style="display:flex;align-items:center;gap:15px;">

        <button type="button" class="menu-btn" onclick="toggleSidebar()">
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
            Welcome, <?php echo htmlspecialchars($_SESSION['admin_username'] ?? 'Admin'); ?>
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

    <a href="admin_profile.php">
        <i class="bi bi-person"></i>
        Profile
    </a>

    <a href="admin_change_password.php" class="active">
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
            <h1>Change Password</h1>
            <p>Update your administrator account password.</p>
        </div>
    </div>

    <div class="password-card">

        <div class="password-icon">
            <i class="bi bi-shield-lock-fill"></i>
        </div>

        <h2>Change Admin Password</h2>

        <p class="subtitle">
            Enter your current password and create a new password.
        </p>

        <?php if ($message !== "") { ?>

            <div class="message <?php echo htmlspecialchars($message_type); ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>

        <?php } ?>

        <form method="POST" action="" autocomplete="off">

            <div class="form-group">

                <label for="current_password">Current Password</label>

                <div class="input-box">

                    <i class="bi bi-lock-fill"></i>

                    <input
                        type="password"
                        name="current_password"
                        id="current_password"
                        placeholder="Enter current password"
                        autocomplete="current-password"
                        required
                    >

                    <i
                        class="bi bi-eye toggle-password"
                        onclick="togglePassword('current_password', this)"
                    ></i>

                </div>

            </div>

            <div class="form-group">

                <label for="new_password">New Password</label>

                <div class="input-box">

                    <i class="bi bi-key-fill"></i>

                    <input
                        type="password"
                        name="new_password"
                        id="new_password"
                        placeholder="Enter new password"
                        autocomplete="new-password"
                        required
                    >

                    <i
                        class="bi bi-eye toggle-password"
                        onclick="togglePassword('new_password', this)"
                    ></i>

                </div>

            </div>

            <div class="form-group">

                <label for="confirm_password">Confirm New Password</label>

                <div class="input-box">

                    <i class="bi bi-key-fill"></i>

                    <input
                        type="password"
                        name="confirm_password"
                        id="confirm_password"
                        placeholder="Confirm new password"
                        autocomplete="new-password"
                        required
                    >

                    <i
                        class="bi bi-eye toggle-password"
                        onclick="togglePassword('confirm_password', this)"
                    ></i>

                </div>

            </div>

            <div class="btn-row">

                <button
                    type="submit"
                    name="change_password"
                    class="btn-change"
                >
                    <i class="bi bi-check-circle"></i>
                    Change Password
                </button>

                <a href="admin_profile.php" class="btn-cancel">
                    <i class="bi bi-arrow-left"></i>
                    Cancel
                </a>

            </div>

        </form>

        <div class="password-note">
            <i class="bi bi-info-circle-fill"></i>
            After a successful password change, use your new password
            on the Admin Login page.
        </div>

    </div>

</main>

<script>

function toggleSidebar() {
    document.getElementById("sidebar").classList.toggle("show");
}

function togglePassword(inputId, icon) {

    const input = document.getElementById(inputId);

    if (input.type === "password") {

        input.type = "text";
        icon.classList.remove("bi-eye");
        icon.classList.add("bi-eye-slash");

    } else {

        input.type = "password";
        icon.classList.remove("bi-eye-slash");
        icon.classList.add("bi-eye");

    }
}

</script>

</body>
</html>
