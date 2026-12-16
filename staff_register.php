<?php

session_start();

error_reporting(E_ALL);
ini_set('display_errors', 1);

include("config/db.php");

$message = "";
$message_type = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $name = trim($_POST['name'] ?? "");
    $staff_id = trim($_POST['staff_id'] ?? "");
    $email = trim($_POST['email'] ?? "");
    $responsible_department = trim($_POST['responsible_department'] ?? "");
    $password = $_POST['password'] ?? "";
    $confirm_password = $_POST['confirm_password'] ?? "";

    /* -----------------------------
       BASIC VALIDATION
    ------------------------------ */

    if (
        $name == "" ||
        $staff_id == "" ||
        $email == "" ||
        $responsible_department == "" ||
        $password == "" ||
        $confirm_password == ""
    ) {
        $message = "Please fill all the fields.";
        $message_type = "error";
    }

    /* -----------------------------
       PASSWORD CHECK
    ------------------------------ */

    elseif ($password !== $confirm_password) {

        $message = "Passwords do not match.";
        $message_type = "error";
    }

    /* -----------------------------
       CHECK EXISTING STAFF ID
    ------------------------------ */

    else {

        $check_staff = mysqli_prepare(
            $conn,
            "SELECT id FROM staff WHERE staff_id = ? LIMIT 1"
        );

        if (!$check_staff) {

            $message = "Database error: " . mysqli_error($conn);
            $message_type = "error";

        } else {

            mysqli_stmt_bind_param(
                $check_staff,
                "s",
                $staff_id
            );

            mysqli_stmt_execute($check_staff);

            mysqli_stmt_store_result($check_staff);

            if (mysqli_stmt_num_rows($check_staff) > 0) {

                $message = "Staff ID already registered.";
                $message_type = "error";

                mysqli_stmt_close($check_staff);

            } else {

                mysqli_stmt_close($check_staff);

                /* -----------------------------
                   CHECK EXISTING EMAIL
                ------------------------------ */

                $check_email = mysqli_prepare(
                    $conn,
                    "SELECT id FROM staff WHERE email = ? LIMIT 1"
                );

                if (!$check_email) {

                    $message = "Database error: " . mysqli_error($conn);
                    $message_type = "error";

                } else {

                    mysqli_stmt_bind_param(
                        $check_email,
                        "s",
                        $email
                    );

                    mysqli_stmt_execute($check_email);

                    mysqli_stmt_store_result($check_email);

                    if (mysqli_stmt_num_rows($check_email) > 0) {

                        $message = "Email already registered.";
                        $message_type = "error";

                        mysqli_stmt_close($check_email);

                    } else {

                        mysqli_stmt_close($check_email);

                        /* -----------------------------
                           INSERT STAFF
                           Password kept as plain text
                           according to current project flow
                        ------------------------------ */

                        $stmt = mysqli_prepare(
                            $conn,
                            "INSERT INTO staff
                            (staff_id, name, email, responsible_department, password)
                            VALUES (?, ?, ?, ?, ?)"
                        );

                        if (!$stmt) {

                            $message = "Database error: " . mysqli_error($conn);
                            $message_type = "error";

                        } else {

                            mysqli_stmt_bind_param(
                                $stmt,
                                "sssss",
                                $staff_id,
                                $name,
                                $email,
                                $responsible_department,
                                $password
                            );

                            if (mysqli_stmt_execute($stmt)) {

                                mysqli_stmt_close($stmt);

                                echo "<script>
                                        alert('Staff registration successful! Please login.');
                                        window.location.href='login.php';
                                      </script>";
                                exit();

                            } else {

                                $message = "Registration failed: " . mysqli_stmt_error($stmt);
                                $message_type = "error";

                                mysqli_stmt_close($stmt);
                            }
                        }
                    }
                }
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Staff Registration - Student Query Management System</title>

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #071b3a, #1261c9);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 30px 15px;
        }

        .register-container {
            width: 100%;
            max-width: 520px;
            background: white;
            padding: 35px;
            border-radius: 15px;
            box-shadow: 0 10px 35px rgba(0, 0, 0, 0.2);
        }

        .header {
            text-align: center;
            margin-bottom: 25px;
        }

        .header .icon {
            width: 75px;
            height: 75px;
            margin: 0 auto 15px;
            background: #eef6ff;
            color: #1261c9;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 35px;
        }

        .header h1 {
            color: #071b3a;
            font-size: 27px;
            margin-bottom: 8px;
        }

        .header p {
            color: #666;
            font-size: 14px;
        }

        .message {
            padding: 12px 15px;
            border-radius: 7px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .message.error {
            background: #ffe5e5;
            color: #b00020;
            border: 1px solid #ffb3b3;
        }

        .message.success {
            background: #e7f8ed;
            color: #16753b;
            border: 1px solid #a8dfba;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            margin-bottom: 7px;
            color: #071b3a;
            font-size: 14px;
            font-weight: 600;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px 13px;
            border: 1px solid #d5dce5;
            border-radius: 7px;
            font-size: 14px;
            outline: none;
            background: white;
        }

        .form-group input:focus,
        .form-group select:focus {
            border-color: #1261c9;
            box-shadow: 0 0 0 3px rgba(18, 97, 201, 0.1);
        }

        .register-btn {
            width: 100%;
            padding: 13px;
            border: none;
            border-radius: 7px;
            background: #1261c9;
            color: white;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 5px;
        }

        .register-btn:hover {
            background: #0d4fa8;
        }

        .bottom-text {
            text-align: center;
            margin-top: 20px;
            color: #666;
            font-size: 14px;
        }

        .bottom-text a {
            color: #1261c9;
            text-decoration: none;
            font-weight: 600;
        }

        .bottom-text a:hover {
            text-decoration: underline;
        }

        @media (max-width: 576px) {

            body {
                padding: 20px 12px;
            }

            .register-container {
                padding: 25px 20px;
            }

            .header h1 {
                font-size: 23px;
            }

        }

        @media (max-width: 400px) {

            .register-container {
                padding: 22px 16px;
            }

            .header h1 {
                font-size: 21px;
            }

        }

    </style>

</head>

<body>

<div class="register-container">

    <div class="header">

        <div class="icon">
            👨‍💼
        </div>

        <h1>Staff Registration</h1>

        <p>Create your staff account</p>

    </div>


    <?php if ($message != "") { ?>

        <div class="message <?php echo $message_type; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>

    <?php } ?>


    <form method="POST" action="staff_register.php">

        <div class="form-group">

            <label for="name">Full Name</label>

            <input
                type="text"
                id="name"
                name="name"
                placeholder="Enter your full name"
                value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>"
                required
            >

        </div>


        <div class="form-group">

            <label for="staff_id">Staff ID</label>

            <input
                type="text"
                id="staff_id"
                name="staff_id"
                placeholder="Enter your staff ID"
                value="<?php echo htmlspecialchars($_POST['staff_id'] ?? ''); ?>"
                required
            >

        </div>


        <div class="form-group">

            <label for="email">Email Address</label>

            <input
                type="email"
                id="email"
                name="email"
                placeholder="Enter your email"
                value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                required
            >

        </div>


        <div class="form-group">

            <label for="responsible_department">
                Responsible Department
            </label>

            <select
                name="responsible_department"
                id="responsible_department"
                required
            >

                <option value="">Select Department</option>

                <option value="Academic Department"
                    <?php echo (($_POST['responsible_department'] ?? '') == "Academic Department") ? "selected" : ""; ?>>
                    Academic Department
                </option>

                <option value="Examination Department"
                    <?php echo (($_POST['responsible_department'] ?? '') == "Examination Department") ? "selected" : ""; ?>>
                    Examination Department
                </option>

                <option value="Accounts Department"
                    <?php echo (($_POST['responsible_department'] ?? '') == "Accounts Department") ? "selected" : ""; ?>>
                    Accounts Department
                </option>

                <option value="Placement Department"
                    <?php echo (($_POST['responsible_department'] ?? '') == "Placement Department") ? "selected" : ""; ?>>
                    Placement Department
                </option>

                <option value="Admission Department"
                    <?php echo (($_POST['responsible_department'] ?? '') == "Admission Department") ? "selected" : ""; ?>>
                    Admission Department
                </option>

                <option value="Scholarship Department"
                    <?php echo (($_POST['responsible_department'] ?? '') == "Scholarship Department") ? "selected" : ""; ?>>
                    Scholarship Department
                </option>

                <option value="Transport Department"
                    <?php echo (($_POST['responsible_department'] ?? '') == "Transport Department") ? "selected" : ""; ?>>
                    Transport Department
                </option>

                <option value="Hostel Department"
                    <?php echo (($_POST['responsible_department'] ?? '') == "Hostel Department") ? "selected" : ""; ?>>
                    Hostel Department
                </option>

                <option value="IT Department"
                    <?php echo (($_POST['responsible_department'] ?? '') == "IT Department") ? "selected" : ""; ?>>
                    IT Department
                </option>

                <option value="Other"
                    <?php echo (($_POST['responsible_department'] ?? '') == "Other") ? "selected" : ""; ?>>
                    Other
                </option>

            </select>

        </div>


        <div class="form-group">

            <label for="password">Password</label>

            <input
                type="password"
                id="password"
                name="password"
                placeholder="Enter your password"
                required
            >

        </div>


        <div class="form-group">

            <label for="confirm_password">Confirm Password</label>

            <input
                type="password"
                id="confirm_password"
                name="confirm_password"
                placeholder="Confirm your password"
                required
            >

        </div>


        <button type="submit" class="register-btn">
            Register
        </button>

    </form>


    <div class="bottom-text">

        Already have an account?

        <a href="login.php">Login</a>

    </div>

</div>

</body>

</html>
