<?php
session_start();
include("config/db.php");

$error = "";

if (isset($_POST['login'])) {

    $role = $_POST['role'];
    $identifier = trim($_POST['identifier']);
    $password = $_POST['password'];

    $selected_department = isset($_POST['department'])
        ? trim($_POST['department'])
        : "";

    /*
    ==========================================
    STUDENT LOGIN
    ==========================================
    */

    if ($role === "student") {

        if (empty($identifier) || empty($password)) {

            $error = "Please enter email and password.";

        } else {

            $stmt = $conn->prepare(
                "SELECT * FROM students
                 WHERE email = ?
                 AND password = ?"
            );

            $stmt->bind_param(
                "ss",
                $identifier,
                $password
            );

            $stmt->execute();

            $result = $stmt->get_result();

            if ($result->num_rows === 1) {

                $student = $result->fetch_assoc();

                $_SESSION['student_id'] = $student['id'];
                $_SESSION['student_name'] = $student['name'];
                $_SESSION['student_email'] = $student['email'];
                $_SESSION['role'] = "student";

                header("Location: student_dashboard.php");
                exit();

            } else {

                $error = "Invalid student email or password.";
            }

            $stmt->close();
        }
    }


    /*
    ==========================================
    STAFF LOGIN
    ==========================================
    */

    elseif ($role === "staff") {

        if (
            empty($identifier) ||
            empty($password) ||
            empty($selected_department)
        ) {

            $error = "Please enter all staff login details.";

        } else {

            $stmt = $conn->prepare(
                "SELECT * FROM staff
                 WHERE (staff_id = ? OR email = ?)
                 AND password = ?"
            );

            $stmt->bind_param(
                "sss",
                $identifier,
                $identifier,
                $password
            );

            $stmt->execute();

            $result = $stmt->get_result();

            if ($result->num_rows === 1) {

                $staff = $result->fetch_assoc();

                $_SESSION['staff_id'] = $staff['id'];
                $_SESSION['staff_number'] = $staff['staff_id'];
                $_SESSION['staff_name'] = $staff['name'];
                $_SESSION['staff_email'] = $staff['email'];

                $_SESSION['responsible_department'] =
                    $selected_department;

                $_SESSION['role'] = "staff";

                header("Location: staff_dashboard.php");
                exit();

            } else {

                $error = "Invalid staff ID/email or password.";
            }

            $stmt->close();
        }
    }

    else {

        $error = "Please select a valid login type.";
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

    <title>
        Login - Student Query Management System
    </title>

    <!-- Bootstrap 5 -->

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <!-- Bootstrap Icons -->

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    >

    <link
        rel="stylesheet"
        href="/StudentQueryManagementSystem/css/style.css?v=11"
    >

    <style>

        * {
            box-sizing: border-box;
        }

        body {

            margin: 0;

            min-height: 100vh;

            font-family: Arial, sans-serif;

            /*
            =====================================
            SAME STYLE AS STUDENT / STAFF REGISTER
            =====================================
            */

            background:
                linear-gradient(
                    135deg,
                    #071b3a 0%,
                    #0d3d78 50%,
                    #1261c9 100%
                );

            position: relative;

            overflow-x: hidden;
        }


        /*
        ==========================================
        BACKGROUND DECORATION
        ==========================================
        */

        body::before {

            content: "";

            position: fixed;

            width: 320px;
            height: 320px;

            background: rgba(255, 255, 255, 0.08);

            border-radius: 50%;

            top: -120px;
            left: -100px;

            filter: blur(2px);

            pointer-events: none;
        }


        body::after {

            content: "";

            position: fixed;

            width: 380px;
            height: 380px;

            background: rgba(255, 255, 255, 0.07);

            border-radius: 50%;

            bottom: -160px;
            right: -120px;

            pointer-events: none;
        }


        /*
        ==========================================
        LOGIN WRAPPER
        ==========================================
        */

        .login-wrapper {

            min-height: 100vh;

            display: flex;

            align-items: center;

            justify-content: center;

            padding: 30px 15px;

            position: relative;

            z-index: 1;
        }


        /*
        ==========================================
        LOGIN CARD
        ==========================================
        */

        .login-card {

            width: 100%;

            max-width: 500px;

            background: #ffffff;

            padding: 35px;

            border-radius: 18px;

            box-shadow:
                0 20px 50px rgba(0, 0, 0, 0.25);

            animation: cardAppear 0.6s ease;
        }


        @keyframes cardAppear {

            from {

                opacity: 0;

                transform:
                    translateY(25px)
                    scale(0.98);
            }

            to {

                opacity: 1;

                transform:
                    translateY(0)
                    scale(1);
            }
        }


        /*
        ==========================================
        LOGIN ICON
        ==========================================
        */

        .login-icon {

            width: 75px;

            height: 75px;

            margin: 0 auto 15px;

            border-radius: 50%;

            background:
                linear-gradient(
                    135deg,
                    #e8f0ff,
                    #dceaff
                );

            color: #1261c9;

            display: flex;

            justify-content: center;

            align-items: center;

            font-size: 34px;

            box-shadow:
                0 8px 20px rgba(
                    18,
                    97,
                    201,
                    0.15
                );
        }


        /*
        ==========================================
        TITLE
        ==========================================
        */

        .login-title {

            text-align: center;

            color: #071b3a;

            font-weight: 700;

            margin-bottom: 5px;
        }


        .login-subtitle {

            text-align: center;

            color: #6c757d;

            margin-bottom: 25px;
        }


        /*
        ==========================================
        FORM
        ==========================================
        */

        .form-label {

            font-weight: 600;

            color: #263238;
        }


        .form-control,
        .form-select {

            min-height: 48px;

            border-radius: 10px;

            border: 1px solid #d9e2ec;

            transition: 0.3s;
        }


        .form-control:hover,
        .form-select:hover {

            border-color: #9dbbe5;
        }


        .form-control:focus,
        .form-select:focus {

            border-color: #1261c9;

            box-shadow:
                0 0 0 0.2rem
                rgba(
                    18,
                    97,
                    201,
                    0.12
                );
        }


        /*
        ==========================================
        LOGIN BUTTON
        ==========================================
        */

        .login-btn {

            width: 100%;

            min-height: 50px;

            border: none;

            border-radius: 10px;

            background:
                linear-gradient(
                    135deg,
                    #071b3a,
                    #1261c9
                );

            color: white;

            font-size: 16px;

            font-weight: 600;

            transition: 0.3s;

            box-shadow:
                0 6px 15px
                rgba(
                    18,
                    97,
                    201,
                    0.25
                );
        }


        .login-btn:hover {

            background:
                linear-gradient(
                    135deg,
                    #1261c9,
                    #071b3a
                );

            transform: translateY(-2px);

            box-shadow:
                0 9px 20px
                rgba(
                    18,
                    97,
                    201,
                    0.30
                );
        }


        /*
        ==========================================
        REGISTER LINKS
        ==========================================
        */

        .register-links {

            text-align: center;

            margin-top: 20px;

            color: #6c757d;
        }


        .register-links a {

            text-decoration: none;

            color: #1261c9;

            font-weight: 600;

            transition: 0.2s;
        }


        .register-links a:hover {

            color: #071b3a;

            text-decoration: underline;
        }


        /*
        ==========================================
        HOME LINK
        ==========================================
        */

        .home-link {

            text-align: center;

            margin-top: 14px;
        }


        .home-link a {

            text-decoration: none;

            color: #6c757d;

            transition: 0.2s;
        }


        .home-link a:hover {

            color: #1261c9;
        }


        /*
        ==========================================
        STAFF DEPARTMENT BOX
        ==========================================
        */

        #staffDepartmentBox {

            display: none;
        }


        .department-info {

            font-size: 13px;

            color: #6c757d;

            margin-top: 5px;
        }


        /*
        ==========================================
        ERROR MESSAGE
        ==========================================
        */

        .alert {

            border-radius: 10px;

            font-size: 14px;
        }


        /*
        ==========================================
        MOBILE
        ==========================================
        */

        @media (max-width: 576px) {

            .login-wrapper {

                padding: 20px 12px;
            }


            .login-card {

                padding: 25px 18px;

                border-radius: 14px;
            }


            .login-title {

                font-size: 24px;
            }


            .login-subtitle {

                font-size: 14px;
            }


            .login-icon {

                width: 68px;

                height: 68px;

                font-size: 30px;
            }


            .register-links {

                font-size: 14px;

                line-height: 1.8;
            }

        }


        @media (max-width: 400px) {

            .login-card {

                padding: 20px 15px;
            }


            .login-title {

                font-size: 22px;
            }


            .login-subtitle {

                font-size: 13px;
            }

        }

    </style>

</head>

<body>


<div class="login-wrapper">

    <div class="login-card">

        <div class="login-icon">

            <i class="bi bi-person-circle"></i>

        </div>


        <h2 class="login-title">
            Login
        </h2>


        <p class="login-subtitle">
            Student Query Management System
        </p>


        <?php if (!empty($error)) { ?>

            <div class="alert alert-danger alert-dismissible fade show">

                <?php echo htmlspecialchars($error); ?>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                ></button>

            </div>

        <?php } ?>


        <form method="POST" action="">


            <!-- LOGIN TYPE -->

            <div class="mb-3">

                <label class="form-label">
                    Login As
                </label>

                <select
                    name="role"
                    id="role"
                    class="form-select"
                    required
                >

                    <option value="">
                        Select Login Type
                    </option>


                    <option
                        value="student"
                        <?php

                        if (
                            isset($_POST['role']) &&
                            $_POST['role'] === 'student'
                        ) {

                            echo 'selected';
                        }

                        ?>
                    >

                        Student

                    </option>


                    <option
                        value="staff"
                        <?php

                        if (
                            isset($_POST['role']) &&
                            $_POST['role'] === 'staff'
                        ) {

                            echo 'selected';
                        }

                        ?>
                    >

                        Staff

                    </option>

                </select>

            </div>


            <!-- IDENTIFIER -->

            <div class="mb-3">

                <label
                    class="form-label"
                    id="identifierLabel"
                >

                    Email Address

                </label>


                <input
                    type="text"
                    name="identifier"
                    id="identifier"
                    class="form-control"
                    placeholder="Enter your email"
                    value="<?php

                        echo isset($_POST['identifier'])
                            ? htmlspecialchars(
                                $_POST['identifier']
                            )
                            : '';

                    ?>"
                    required
                >

            </div>


            <!-- STAFF DEPARTMENT -->

            <div
                class="mb-3"
                id="staffDepartmentBox"
            >

                <label class="form-label">

                    Responsible Department

                </label>


                <select
                    name="department"
                    id="department"
                    class="form-select"
                >

                    <option value="">
                        Select Department
                    </option>


                    <option value="Plumbing & Maintenance">
                        Plumbing & Maintenance
                    </option>


                    <option value="IT & Network Support">
                        IT & Network Support
                    </option>


                    <option value="Fees">
                        Fees
                    </option>


                    <option value="Hostel Administration">
                        Hostel Administration
                    </option>


                    <option value="Transport Department">
                        Transport Department
                    </option>


                    <option value="Library Department">
                        Library Department
                    </option>


                    <option value="Electrical Maintenance">
                        Electrical Maintenance
                    </option>


                    <option value="Canteen">
                        Canteen
                    </option>


                    <option value="Infrastructure & Furniture">
                        Infrastructure & Furniture
                    </option>


                    <option value="Cleanliness">
                        Cleanliness
                    </option>

                </select>


                <div class="department-info">

                    Select the department you are responsible for.

                </div>

            </div>


            <!-- PASSWORD -->

            <div class="mb-4">

                <label class="form-label">
                    Password
                </label>


                <input
                    type="password"
                    name="password"
                    id="password"
                    class="form-control"
                    placeholder="Enter your password"
                    required
                >

            </div>


            <!-- LOGIN BUTTON -->

            <button
                type="submit"
                name="login"
                class="login-btn"
            >

                <i class="bi bi-box-arrow-in-right me-2"></i>

                Login

            </button>


        </form>


        <div class="register-links">

            Don't have an account?

            <a href="student_register.php">
                Student Register
            </a>

            <span class="mx-1">|</span>

            <a href="staff_register.php">
                Staff Register
            </a>

        </div>


        <div class="home-link">

            <a href="index.php">

                <i class="bi bi-arrow-left"></i>

                Back to Home

            </a>

        </div>

    </div>

</div>


<script>

    const roleSelect =
        document.getElementById("role");

    const identifierLabel =
        document.getElementById("identifierLabel");

    const identifier =
        document.getElementById("identifier");

    const staffDepartmentBox =
        document.getElementById("staffDepartmentBox");

    const department =
        document.getElementById("department");


    function updateLoginForm() {

        const role = roleSelect.value;


        /*
        ============================
        STUDENT
        ============================
        */

        if (role === "student") {

            identifierLabel.textContent =
                "Email Address";

            identifier.placeholder =
                "Enter your email";

            staffDepartmentBox.style.display =
                "none";

            department.required = false;

        }


        /*
        ============================
        STAFF
        ============================
        */

        else if (role === "staff") {

            identifierLabel.textContent =
                "Staff ID / Email";

            identifier.placeholder =
                "Enter Staff ID or Email";

            staffDepartmentBox.style.display =
                "block";

            department.required = true;

        }


        /*
        ============================
        DEFAULT
        ============================
        */

        else {

            identifierLabel.textContent =
                "Email Address";

            identifier.placeholder =
                "Enter your email";

            staffDepartmentBox.style.display =
                "none";

            department.required = false;
        }

    }


    roleSelect.addEventListener(
        "change",
        updateLoginForm
    );


    // Run when page loads

    updateLoginForm();

</script>


<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js">
</script>

</body>

</html>
