<?php

session_start();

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

$current_username = $_SESSION['admin_username'] ?? "admin";


if (isset($_POST['update_username'])) {

    $new_username = trim($_POST['admin_username'] ?? "");

    if ($new_username === "") {

        $message = "Username cannot be empty.";
        $message_type = "danger";

    } elseif (strlen($new_username) < 3) {

        $message = "Username must contain at least 3 characters.";
        $message_type = "danger";

    } else {

        $_SESSION['admin_username'] = $new_username;

        $current_username = $new_username;

        $message = "Admin username updated successfully for this session.";
        $message_type = "success";
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>

<title>Admin Settings</title>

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


/* Navbar */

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


/* Sidebar */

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


/* Main */

.main-content {
    margin-left: 240px;
    padding: 100px 35px 40px;
    min-height: 100vh;
}


/* Header */

.page-header {
    margin-bottom: 25px;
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


/* Settings Card */

.settings-card {
    background: white;
    max-width: 850px;
    border-radius: 14px;
    padding: 30px;
    box-shadow: 0 4px 18px rgba(0, 0, 0, 0.08);
    margin-bottom: 25px;
}

.settings-title {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 25px;
}

.settings-title i {
    width: 48px;
    height: 48px;
    border-radius: 50%;
    background: #eef6ff;
    color: #1261c9;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 23px;
}

.settings-title h2 {
    color: #071b3a;
    font-size: 21px;
    margin: 0;
}

.settings-title p {
    color: #777;
    font-size: 13px;
    margin: 4px 0 0;
}


/* Form */

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    color: #071b3a;
    font-weight: 600;
    font-size: 14px;
    margin-bottom: 8px;
}

.form-control {
    width: 100%;
    height: 46px;
    border: 1px solid #d7dee8;
    border-radius: 8px;
    padding: 0 14px;
    font-size: 14px;
    outline: none;
    transition: 0.3s;
}

.form-control:focus {
    border-color: #1261c9;
    box-shadow: 0 0 0 3px rgba(18, 97, 201, 0.1);
}

.update-btn {
    border: none;
    background: #1261c9;
    color: white;
    padding: 11px 20px;
    border-radius: 8px;
    font-size: 14px;
    cursor: pointer;
    transition: 0.3s;
}

.update-btn:hover {
    background: #0d4f9f;
}


/* Info Cards */

.info-grid {
    max-width: 850px;
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
}

.info-card {
    background: white;
    border-radius: 14px;
    padding: 23px;
    box-shadow: 0 4px 18px rgba(0, 0, 0, 0.08);
}

.info-card i {
    font-size: 28px;
    color: #1261c9;
}

.info-card h3 {
    color: #071b3a;
    font-size: 18px;
    margin: 12px 0 7px;
}

.info-card p {
    color: #777;
    font-size: 14px;
    line-height: 1.6;
    margin: 0;
}


/* Alert */

.alert-box {
    max-width: 850px;
    margin-bottom: 20px;
    padding: 13px 16px;
    border-radius: 8px;
    font-size: 14px;
}

.alert-success {
    background: #e9f8ef;
    color: #18733c;
    border: 1px solid #bce7cb;
}

.alert-danger {
    background: #fff0f0;
    color: #a52828;
    border: 1px solid #f0bcbc;
}


/* Responsive */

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

}


@media (max-width: 768px) {

    .main-content {
        padding: 90px 18px 30px;
    }

    .page-header h1 {
        font-size: 24px;
    }

    .settings-card {
        padding: 22px;
    }

    .info-grid {
        grid-template-columns: 1fr;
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

    .settings-card {
        padding: 18px;
    }

    .info-card {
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

    .settings-card {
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
            <?php
            echo htmlspecialchars(
                $current_username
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

    <a href="admin_reports.php">
        <i class="bi bi-file-earmark-bar-graph"></i>
        Reports
    </a>

    <a href="admin_settings.php" class="active">
        <i class="bi bi-gear"></i>
        Settings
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

        <h1>
            Admin Settings
        </h1>

        <p>
            Manage your administrator account settings.
        </p>

    </div>


    <?php if ($message != "") { ?>

        <div
            class="alert-box
            <?php
            echo $message_type == "success"
                ? "alert-success"
                : "alert-danger";
            ?>"
        >

            <?php
            echo htmlspecialchars($message);
            ?>

        </div>

    <?php } ?>


    <div class="settings-card">

        <div class="settings-title">

            <i class="bi bi-person-gear"></i>

            <div>

                <h2>
                    Administrator Account
                </h2>

                <p>
                    Update the administrator username.
                </p>

            </div>

        </div>


        <form
            method="POST"
            action=""
        >

            <div class="form-group">

                <label for="admin_username">
                    Admin Username
                </label>

                <input
                    type="text"
                    id="admin_username"
                    name="admin_username"
                    class="form-control"
                    value="<?php
                    echo htmlspecialchars(
                        $current_username
                    );
                    ?>"
                    required
                >

            </div>


            <button
                type="submit"
                name="update_username"
                class="update-btn"
            >

                <i class="bi bi-check-circle"></i>

                Update Username

            </button>

        </form>

    </div>


    <div class="info-grid">


        <div class="info-card">

            <i class="bi bi-shield-check"></i>

            <h3>
                Account Status
            </h3>

            <p>
                Your administrator account is currently active
                and can access all admin panel features.
            </p>

        </div>


        <div class="info-card">

            <i class="bi bi-database-check"></i>

            <h3>
                Database
            </h3>

            <p>
                The admin panel is connected to the
                Student Query Management System database.
            </p>

        </div>


        <div class="info-card">

            <i class="bi bi-lock"></i>

            <h3>
                Security
            </h3>

            <p>
                Use the Change Password page to manage
                administrator password settings.
            </p>

        </div>


        <div class="info-card">

            <i class="bi bi-info-circle"></i>

            <h3>
                System Settings
            </h3>

            <p>
                Additional administrator settings can be
                added here in the future.
            </p>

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
