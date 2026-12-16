<?php
session_start();

include("../config/db.php");

$error = "";

// Already logged-in admin
if (
    isset($_SESSION['admin_id']) &&
    isset($_SESSION['role']) &&
    $_SESSION['role'] === "admin"
) {
    header("Location: admin_dashboard.php");
    exit();
}

// ADMIN LOGIN
if (isset($_POST['login'])) {

    $username = trim($_POST['username'] ?? "");
    $password = $_POST['password'] ?? "";

    // Same password file used by admin_change_password.php
    $password_file = __DIR__ . "/admin_password.txt";

    // Default credentials
    $admin_username = "admin";
    $admin_password = "admin123";

    // Read the updated password
    if (file_exists($password_file)) {

        $saved_password = file_get_contents($password_file);

        if ($saved_password !== false && trim($saved_password) !== "") {
            $admin_password = trim($saved_password);
        }
    }

    // Check login details
    if (
        $username === $admin_username &&
        $password === $admin_password
    ) {

        session_regenerate_id(true);

        $_SESSION['admin_id'] = 1;
        $_SESSION['admin_username'] = $username;
        $_SESSION['role'] = "admin";

        header("Location: admin_dashboard.php");
        exit();

    } else {

        $error = "Invalid admin username or password.";

    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Login | Student Query Management System</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            font-family: 'Segoe UI', Arial, sans-serif;
            background: linear-gradient(135deg, #071b3a, #0b3f87, #1261c9);
            overflow-x: hidden;
            position: relative;
        }

        /* Decorative background circles */

        body::before {
            content: "";
            position: fixed;
            width: 350px;
            height: 350px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.06);
            top: -100px;
            left: -100px;
            pointer-events: none;
        }

        body::after {
            content: "";
            position: fixed;
            width: 400px;
            height: 400px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.05);
            bottom: -150px;
            right: -100px;
            pointer-events: none;
        }

        .login-container {
            width: 100%;
            max-width: 500px;
            position: relative;
            z-index: 1;
            animation: fadeIn 0.7s ease;
        }

        .login-card {
            background: #ffffff;
            padding: 38px;
            border-radius: 18px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.30);
        }

        .login-header {
            text-align: center;
            margin-bottom: 28px;
        }

        .admin-icon {
            width: 82px;
            height: 82px;
            margin: 0 auto 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: linear-gradient(135deg, #dbeafe, #bfdbfe);
            border: 4px solid #eff6ff;
            box-shadow: 0 5px 15px rgba(37, 99, 235, 0.15);
        }

        .admin-icon svg {
            width: 42px;
            height: 42px;
            stroke: #174ea6;
        }

        .login-header h2 {
            color: #102a56;
            font-size: 30px;
            font-weight: 750;
            margin-bottom: 8px;
        }

        .login-header p {
            color: #64748b;
            font-size: 14px;
            line-height: 1.6;
            margin-bottom: 0;
        }

        .form-label {
            color: #263b5c;
            font-weight: 600;
            font-size: 14px;
            margin-bottom: 8px;
        }

        .form-control {
            width: 100%;
            min-height: 48px;
            border: 1px solid #d6deeb;
            border-radius: 9px;
            padding: 12px 14px;
            font-size: 14px;
            background-color: #f8fafc;
            transition: all 0.25s ease;
        }

        .form-control:focus {
            background-color: #ffffff;
            border-color: #2875df;
            box-shadow: 0 0 0 3px rgba(40, 117, 223, 0.12);
        }

        .password-wrapper {
            position: relative;
        }

        .password-wrapper .form-control {
            padding-right: 65px;
        }

        .toggle-password {
            position: absolute;
            top: 50%;
            right: 12px;
            transform: translateY(-50%);
            border: none;
            background: transparent;
            color: #2563eb;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }

        .toggle-password:hover {
            color: #102a56;
        }

        .login-btn {
            width: 100%;
            min-height: 49px;
            margin-top: 8px;
            border: none;
            border-radius: 9px;
            background: linear-gradient(135deg, #1261c9, #1746a2);
            color: #ffffff;
            font-size: 16px;
            font-weight: 700;
            letter-spacing: 0.3px;
            box-shadow: 0 5px 14px rgba(18, 97, 201, 0.25);
            transition: all 0.25s ease;
        }

        .login-btn:hover {
            background: linear-gradient(135deg, #0b4fae, #103780);
            box-shadow: 0 8px 18px rgba(18, 97, 201, 0.35);
            transform: translateY(-1px);
        }

        .login-btn:active {
            transform: translateY(0);
        }

        .error-message {
            border-radius: 9px;
            font-size: 14px;
            margin-bottom: 20px;
        }

        .security-note {
            display: flex;
            align-items: flex-start;
            gap: 9px;
            margin-top: 22px;
            padding: 13px;
            border-radius: 9px;
            background: #f0f6ff;
            color: #425878;
            font-size: 12px;
            line-height: 1.6;
        }

        .security-note span {
            font-size: 17px;
        }

        .back-home {
            display: block;
            margin-top: 24px;
            text-align: center;
            color: #245db5;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            transition: color 0.2s ease;
        }

        .back-home:hover {
            color: #071b3a;
            text-decoration: underline;
        }

        .footer-text {
            text-align: center;
            margin-top: 22px;
            color: rgba(255, 255, 255, 0.75);
            font-size: 12px;
            line-height: 1.6;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(15px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @media (max-width: 576px) {
            body {
                padding: 16px;
            }

            .login-card {
                padding: 28px 22px;
                border-radius: 15px;
            }

            .login-header h2 {
                font-size: 26px;
            }

            .admin-icon {
                width: 72px;
                height: 72px;
            }

            .admin-icon svg {
                width: 36px;
                height: 36px;
            }
        }
    </style>

</head>

<body>

    <div class="login-container">

        <div class="login-card">

            <div class="login-header">

                <div class="admin-icon">

                    <svg
                        xmlns="http://www.w3.org/2000/svg"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke-width="1.8"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z"></path>
                        <rect x="8" y="10" width="8" height="7" rx="1.5"></rect>
                        <path d="M10 10V8a2 2 0 0 1 4 0v2"></path>
                    </svg>

                </div>

                <h2>Admin Login</h2>

                <p>
                    Student Query Management System
                    <br>
                    Sign in to access the Admin Dashboard
                </p>

            </div>

            <?php if ($error !== ""): ?>

                <div class="alert alert-danger error-message" role="alert">
                    <strong>Login Failed!</strong>
                    <?php echo htmlspecialchars($error); ?>
                </div>

            <?php endif; ?>

            <form method="POST" action="" autocomplete="off">

                <div class="mb-4">

                    <label for="username" class="form-label">
                        Admin Username
                    </label>

                    <input
                        type="text"
                        name="username"
                        id="username"
                        class="form-control"
                        placeholder="Enter your admin username"
                        autocomplete="off"
                        required
                    >

                </div>

                <div class="mb-4">

                    <label for="password" class="form-label">
                        Password
                    </label>

                    <div class="password-wrapper">

                        <input
                            type="password"
                            name="password"
                            id="password"
                            class="form-control"
                            placeholder="Enter your password"
                            autocomplete="new-password"
                            required
                        >

                        <button
                            type="button"
                            class="toggle-password"
                            id="toggleButton"
                            onclick="togglePassword()"
                        >
                            Show
                        </button>

                    </div>

                </div>

                <button
                    type="submit"
                    name="login"
                    class="login-btn"
                >
                    Login to Dashboard
                </button>

            </form>

            <div class="security-note">
                <span>🔒</span>

                <div>
                    <strong>Secure Admin Access</strong><br>
                    This login is for authorized administrators
                    of the Student Query Management System.
                </div>
            </div>

            <a href="../index.php" class="back-home">
                &#8592; Back to Home
            </a>

        </div>

        <div class="footer-text">
            &copy; <?php echo date("Y"); ?>
            Student Query Management System
            <br>
            Admin Panel
        </div>

    </div>

    <script>
        function togglePassword() {

            const passwordInput = document.getElementById("password");
            const toggleButton = document.getElementById("toggleButton");

            if (passwordInput.type === "password") {

                passwordInput.type = "text";
                toggleButton.textContent = "Hide";

            } else {

                passwordInput.type = "password";
                toggleButton.textContent = "Show";

            }
        }
    </script>

</body>
</html>
