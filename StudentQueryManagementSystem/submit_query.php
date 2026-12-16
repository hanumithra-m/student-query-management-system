<?php
session_start();
include("config/db.php");

if (!isset($_SESSION['student_id']) || $_SESSION['role'] != "student") {
    header("Location: login.php");
    exit();
}

$error = "";


/* =========================
   GET ALL CATEGORIES
========================= */

$sql = "SELECT categories.id,
               categories.category_name,
               departments.department_name
        FROM categories
        INNER JOIN departments
        ON categories.department_id = departments.id

        ORDER BY

        /* =========================
           DEPARTMENT ORDER
        ========================= */

        CASE departments.department_name

            WHEN 'Plumbing & Maintenance' THEN 1
            WHEN 'IT & Network Support' THEN 2
            WHEN 'Fees' THEN 3
            WHEN 'Hostel Administration' THEN 4
            WHEN 'Transport Department' THEN 5
            WHEN 'Library Department' THEN 6
            WHEN 'Electrical Maintenance' THEN 7
            WHEN 'Canteen' THEN 8
            WHEN 'Infrastructure & Furniture' THEN 9
            WHEN 'Cleanliness' THEN 10

            ELSE 99

        END,

        /* =========================
           CATEGORY ORDER
        ========================= */

        CASE categories.category_name

            /* Plumbing & Maintenance */

            WHEN 'Water Not Coming' THEN 1
            WHEN 'Water Leakage' THEN 2
            WHEN 'Pipe / Tap Problem' THEN 3
            WHEN 'Other Plumbing Problem' THEN 4


            /* IT & Network Support */

            WHEN 'Wi-Fi Not Working' THEN 1
            WHEN 'Internet Not Working' THEN 2
            WHEN 'Slow Internet' THEN 3
            WHEN 'Other IT / Network Problem' THEN 4


            /* Fees */

            WHEN 'Fee Payment Problem' THEN 1
            WHEN 'Fee Receipt Problem' THEN 2
            WHEN 'Scholarship / Financial Query' THEN 3
            WHEN 'Other Fees Problem' THEN 4


            /* Hostel Administration */

            WHEN 'Hostel Room Problem' THEN 1
            WHEN 'Hostel Facility Problem' THEN 2
            WHEN 'Hostel Food Problem' THEN 3
            WHEN 'Other Hostel Problem' THEN 4


            /* Transport Department */

            WHEN 'Bus Timing Problem' THEN 1
            WHEN 'Bus Route Problem' THEN 2
            WHEN 'Other Transport Problem' THEN 3


            /* Library Department */

            WHEN 'Book Availability' THEN 1
            WHEN 'Book Issue / Return Problem' THEN 2
            WHEN 'Other Library Problem' THEN 3


            /* Electrical Maintenance */

            WHEN 'Fan Problem' THEN 1
            WHEN 'Light Problem' THEN 2
            WHEN 'Power Supply Problem' THEN 3
            WHEN 'Other Electrical Problem' THEN 4


            /* Canteen */

            WHEN 'Food Quality Problem' THEN 1
            WHEN 'Canteen Facility Problem' THEN 2
            WHEN 'Food Availability Problem' THEN 3
            WHEN 'Other Canteen Problem' THEN 4


            /* Infrastructure & Furniture */

            WHEN 'Bench / Chair Problem' THEN 1
            WHEN 'Classroom Door / Window Problem' THEN 2
            WHEN 'Building Damage' THEN 3
            WHEN 'Other Infrastructure Problem' THEN 4


            /* Cleanliness */

            WHEN 'Classroom Cleaning Problem' THEN 1
            WHEN 'Washroom Cleaning Problem' THEN 2
            WHEN 'Garbage / Waste Problem' THEN 3
            WHEN 'Other Cleanliness Problem' THEN 4

            ELSE 99

        END";


$result = mysqli_query($conn, $sql);


/* =========================
   SUBMIT QUERY
========================= */

if (isset($_POST['submit_query'])) {

    $student_id = $_SESSION['student_id'];
    $category_id = $_POST['category_id'];
    $subject = trim($_POST['subject']);
    $description = trim($_POST['description']);


    /* =========================
       VALIDATION
    ========================= */

    if (empty($category_id) || empty($subject) || empty($description)) {

        $error = "Please fill all the fields.";

    } else {


        /* =========================
           GET DEPARTMENT ID
           FROM CATEGORY
        ========================= */

        $dept_sql = "SELECT department_id
                     FROM categories
                     WHERE id = '$category_id'";

        $dept_result = mysqli_query($conn, $dept_sql);


        if ($dept_result && mysqli_num_rows($dept_result) > 0) {

            $dept_row = mysqli_fetch_assoc($dept_result);

            $department_id = $dept_row['department_id'];


            /* =========================
               INSERT QUERY
            ========================= */

            $insert_sql = "INSERT INTO queries
                           (
                               student_id,
                               category_id,
                               department_id,
                               subject,
                               description,
                               status
                           )
                           VALUES
                           (
                               '$student_id',
                               '$category_id',
                               '$department_id',
                               '$subject',
                               '$description',
                               'Pending'
                           )";


            if (mysqli_query($conn, $insert_sql)) {

                /* =========================
                   SUCCESS
                ========================= */

                header("Location: student_dashboard.php?success=1");
                exit();

            } else {

                $error = "Something went wrong. Please try again.";

            }

        } else {

            $error = "Invalid category selected.";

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

    <title>
        Raise Query - Student Query Management System
    </title>


    <!-- =========================
         BOOTSTRAP CSS
    ========================= -->

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">


    <!-- =========================
         BOOTSTRAP ICONS
    ========================= -->

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">


    <!-- =========================
         CUSTOM CSS
    ========================= -->

    <link rel="stylesheet"
          href="/StudentQueryManagementSystem/css/style.css?v=2">


    <style>

        .query-page {
            min-height: calc(100vh - 70px);
            background: #f5f7fb;
            padding: 35px;
        }


        .query-container {
            max-width: 900px;
            margin: auto;
        }


        .query-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        }


        .query-title {
            color: #102a43;
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 8px;
        }


        .query-subtitle {
            color: #6c757d;
            margin-bottom: 30px;
        }


        .form-label {
            font-weight: 600;
            color: #263238;
        }


        .form-control,
        .form-select {
            border-radius: 8px;
            padding: 12px;
            border: 1px solid #d8dee8;
        }


        .form-control:focus,
        .form-select:focus {
            border-color: #1976d2;
            box-shadow: 0 0 0 0.2rem rgba(25,118,210,0.15);
        }


        textarea.form-control {
            min-height: 150px;
            resize: vertical;
        }


        .department-box {
            background: #eef5ff;
            border: 1px solid #cfe2ff;
            color: #174a7c;
            font-weight: 600;
        }


        .submit-btn {
            background: #1976d2;
            color: white;
            border: none;
            padding: 12px 28px;
            border-radius: 8px;
            font-weight: 600;
        }


        .submit-btn:hover {
            background: #125ca5;
            color: white;
        }


        .back-btn {
            color: #1976d2;
            text-decoration: none;
            font-weight: 600;
        }


        .back-btn:hover {
            text-decoration: underline;
        }


        @media (max-width: 768px) {

            .query-page {
                padding: 20px 15px;
            }


            .query-card {
                padding: 22px 18px;
            }


            .query-title {
                font-size: 24px;
            }


            .submit-btn {
                width: 100%;
            }

        }

    </style>

</head>


<body>


<!-- =========================
     NAVBAR
========================= -->

<nav class="dashboard-navbar">

    <div class="navbar-left">

        <div class="brand-icon">

            <i class="bi bi-mortarboard-fill"></i>

        </div>


        <div class="brand-title">

            Student Query Management System

        </div>

    </div>


    <div class="navbar-right">

        <span class="student-welcome">

            Welcome,

            <?php
            echo htmlspecialchars($_SESSION['student_name']);
            ?>

        </span>


        <div class="profile-icon">

            <i class="bi bi-person-fill"></i>

        </div>

    </div>

</nav>



<!-- =========================
     MAIN CONTENT
========================= -->

<div class="query-page">

    <div class="query-container">


        <!-- =========================
             BACK TO DASHBOARD
        ========================= -->

        <div class="mb-3">

            <a href="student_dashboard.php"
               class="back-btn">

                <i class="bi bi-arrow-left"></i>

                Back to Dashboard

            </a>

        </div>



        <!-- =========================
             QUERY CARD
        ========================= -->

        <div class="query-card">


            <h1 class="query-title">

                Raise a Query

            </h1>


            <p class="query-subtitle">

                Submit your problem or complaint to the concerned department.

            </p>



            <!-- =========================
                 ERROR MESSAGE
            ========================= -->

            <?php if (!empty($error)) { ?>

                <div class="alert alert-danger">

                    <i class="bi bi-exclamation-triangle-fill"></i>

                    <?php echo htmlspecialchars($error); ?>

                </div>

            <?php } ?>



            <!-- =========================
                 FORM
            ========================= -->

            <form method="POST"
                  action="">



                <!-- =========================
                     PROBLEM CATEGORY
                ========================= -->

                <div class="mb-4">

                    <label class="form-label">

                        Problem Category

                    </label>


                    <select name="category_id"
                            id="category_id"
                            class="form-select"
                            required>


                        <option value="">

                            -- Select Your Problem --

                        </option>


                        <?php

                        $current_department = "";


                        if ($result && mysqli_num_rows($result) > 0) {

                            while ($row = mysqli_fetch_assoc($result)) {


                                /* =========================
                                   CREATE DEPARTMENT GROUP
                                ========================= */

                                if ($current_department != $row['department_name']) {


                                    if ($current_department != "") {

                                        echo "</optgroup>";

                                    }


                                    $current_department =
                                        $row['department_name'];


                                    echo "<optgroup label='" .
                                         htmlspecialchars(
                                             $current_department
                                         ) .
                                         "'>";

                                }


                                /* =========================
                                   CATEGORY OPTION
                                ========================= */

                                echo "<option value='" .
                                     $row['id'] .
                                     "' data-department='" .
                                     htmlspecialchars(
                                         $row['department_name']
                                     ) .
                                     "'>" .
                                     htmlspecialchars(
                                         $row['category_name']
                                     ) .
                                     "</option>";

                            }


                            if ($current_department != "") {

                                echo "</optgroup>";

                            }

                        }

                        ?>

                    </select>

                </div>



                <!-- =========================
                     RESPONSIBLE DEPARTMENT
                ========================= -->

                <div class="mb-4">

                    <label class="form-label">

                        Responsible Department

                    </label>


                    <input type="text"
                           id="department"
                           class="form-control department-box"
                           placeholder="Department will appear automatically"
                           readonly>

                </div>



                <!-- =========================
                     SUBJECT
                ========================= -->

                <div class="mb-4">

                    <label class="form-label">

                        Subject

                    </label>


                    <input type="text"
                           name="subject"
                           class="form-control"
                           placeholder="Enter your query subject"
                           maxlength="200"
                           required>

                </div>



                <!-- =========================
                     DESCRIPTION
                ========================= -->

                <div class="mb-4">

                    <label class="form-label">

                        Description

                    </label>


                    <textarea name="description"
                              class="form-control"
                              placeholder="Explain your problem in detail..."
                              required></textarea>

                </div>



                <!-- =========================
                     BUTTONS
                ========================= -->

                <div class="d-flex justify-content-between align-items-center gap-3 flex-wrap">


                    <a href="student_dashboard.php"
                       class="btn btn-light">

                        Cancel

                    </a>


                    <button type="submit"
                            name="submit_query"
                            class="submit-btn">

                        <i class="bi bi-send-fill"></i>

                        Submit Query

                    </button>

                </div>


            </form>

        </div>

    </div>

</div>



<!-- =========================
     AUTO DEPARTMENT
========================= -->

<script>

document.getElementById("category_id").addEventListener("change", function () {

    let selectedOption =
        this.options[this.selectedIndex];


    let department =
        selectedOption.getAttribute("data-department");


    document.getElementById("department").value =
        department ? department : "";

});

</script>


</body>

</html>