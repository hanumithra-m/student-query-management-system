<?php

session_start();

error_reporting(E_ALL);
ini_set('display_errors', 1);

include("config/db.php");

$message = "";
$message_type = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $name = trim($_POST['name'] ?? "");
    $register_no = trim($_POST['register_no'] ?? "");
    $department = trim($_POST['department'] ?? "");
    $year = trim($_POST['year'] ?? "");
    $email = trim($_POST['email'] ?? "");
    $password = $_POST['password'] ?? "";
    $confirm_password = $_POST['confirm_password'] ?? "";


    /* -----------------------------
       BASIC VALIDATION
    ------------------------------ */

    if (
        $name == "" ||
        $register_no == "" ||
        $department == "" ||
        $year == "" ||
        $email == "" ||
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


    else {

        /* -----------------------------
           CHECK EXISTING REGISTER NUMBER
        ------------------------------ */

        $check_register = mysqli_prepare(
            $conn,
            "SELECT id FROM students
             WHERE register_no = ?
             LIMIT 1"
        );

        if (!$check_register) {

            $message = "Database error: " . mysqli_error($conn);
            $message_type = "error";

        } else {

            mysqli_stmt_bind_param(
                $check_register,
                "s",
                $register_no
            );

            mysqli_stmt_execute($check_register);

            mysqli_stmt_store_result($check_register);

            if (mysqli_stmt_num_rows($check_register) > 0) {

                $message = "Register Number already registered.";
                $message_type = "error";

                mysqli_stmt_close($check_register);

            } else {

                mysqli_stmt_close($check_register);


                /* -----------------------------
                   CHECK EXISTING EMAIL
                ------------------------------ */

                $check_email = mysqli_prepare(
                    $conn,
                    "SELECT id FROM students
                     WHERE email = ?
                     LIMIT 1"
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
                           INSERT STUDENT

                           Password is kept as plain text
                           according to current project flow
                        ------------------------------ */

                        $stmt = mysqli_prepare(
                            $conn,
                            "INSERT INTO students
                            (name, register_no, department, year, email, password)
                            VALUES (?, ?, ?, ?, ?, ?)"
                        );

                        if (!$stmt) {

                            $message = "Database error: " . mysqli_error($conn);
                            $message_type = "error";

                        } else {

                            mysqli_stmt_bind_param(
                                $stmt,
                                "ssssss",
                                $name,
                                $register_no,
                                $department,
                                $year,
                                $email,
                                $password
                            );


                            if (mysqli_stmt_execute($stmt)) {

                                mysqli_stmt_close($stmt);

                                echo "<script>
                                        alert('Registration Successful! Please login.');
                                        window.location.href='login.php';
                                      </script>";

                                exit();

                            } else {

                                $message = "Registration Failed: " .
                                           mysqli_stmt_error($stmt);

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

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Student Registration - Student Query Management System</title>


    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }


        body {

            font-family: Arial, sans-serif;

            background:
                linear-gradient(
                    135deg,
                    #071b3a,
                    #1261c9
                );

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

            box-shadow:
                0 10px 35px
                rgba(0, 0, 0, 0.2);
        }


        .header {

            text-align: center;

            margin-bottom: 25px;
        }


        /* STUDENT DOLL */

        .student-doll {

            font-size: 58px;

            line-height: 1;

            margin-bottom: 12px;

            display: flex;

            justify-content: center;

            align-items: center;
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

            box-shadow:
                0 0 0 3px
                rgba(18, 97, 201, 0.1);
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


            .student-doll {

                font-size: 52px;
            }


            .header h1 {

                font-size: 23px;
            }

        }


        @media (max-width: 400px) {

            .register-container {

                padding: 22px 16px;
            }


            .student-doll {

                font-size: 48px;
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


        <!-- Student Doll -->

        <div class="student-doll">
            🧑‍🎓
        </div>


        <h1>
            Student Registration
        </h1>


        <p>
            Create your student account
        </p>


    </div>


    <?php if ($message != "") { ?>

        <div class="message <?php echo $message_type; ?>">

            <?php echo htmlspecialchars($message); ?>

        </div>

    <?php } ?>


    <form method="POST"
          action="student_register.php">


        <!-- Student Name -->

        <div class="form-group">

            <label for="name">
                Student Name
            </label>

            <input
                type="text"
                id="name"
                name="name"
                placeholder="Enter your name"
                value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>"
                required>

        </div>


        <!-- Register Number -->

        <div class="form-group">

            <label for="register_no">
                Register Number
            </label>

            <input
                type="text"
                id="register_no"
                name="register_no"
                placeholder="Enter register number"
                value="<?php echo htmlspecialchars($_POST['register_no'] ?? ''); ?>"
                required>

        </div>


        <!-- Department -->

        <div class="form-group">

            <label for="department">
                Department
            </label>

            <input
                type="text"
                id="department"
                name="department"
                placeholder="Example: Computer Science"
                value="<?php echo htmlspecialchars($_POST['department'] ?? ''); ?>"
                required>

        </div>


        <!-- Year -->

        <div class="form-group">

            <label for="year">
                Year
            </label>

            <select
                name="year"
                id="year"
                required>

                <option value="">
                    Select Year
                </option>


                <option value="1st Year"
                    <?php
                    echo (($_POST['year'] ?? '') == "1st Year")
                        ? "selected"
                        : "";
                    ?>>
                    1st Year
                </option>


                <option value="2nd Year"
                    <?php
                    echo (($_POST['year'] ?? '') == "2nd Year")
                        ? "selected"
                        : "";
                    ?>>
                    2nd Year
                </option>


                <option value="3rd Year"
                    <?php
                    echo (($_POST['year'] ?? '') == "3rd Year")
                        ? "selected"
                        : "";
                    ?>>
                    3rd Year
                </option>

            </select>

        </div>


        <!-- Email -->

        <div class="form-group">

            <label for="email">
                Email Address
            </label>

            <input
                type="email"
                id="email"
                name="email"
                placeholder="Enter your email"
                value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                required>

        </div>


        <!-- Password -->

        <div class="form-group">

            <label for="password">
                Password
            </label>

            <input
                type="password"
                id="password"
                name="password"
                placeholder="Enter your password"
                required>

        </div>


        <!-- Confirm Password -->

        <div class="form-group">

            <label for="confirm_password">
                Confirm Password
            </label>

            <input
                type="password"
                id="confirm_password"
                name="confirm_password"
                placeholder="Confirm your password"
                required>

        </div>


        <!-- Register Button -->

        <button
            type="submit"
            name="register"
            class="register-btn">

            Register

        </button>


    </form>


    <div class="bottom-text">

        Already have an account?

        <a href="login.php">
            Login
        </a>

    </div>


</div>


</body>

</html>

