<?php

session_start();

include("config/db.php");


// ==================================================
// SESSION CHECK
// ==================================================

if (!isset($_SESSION['role'])) {

    header("Location: login.php");

    exit();
}


$role = $_SESSION['role'];


// ==================================================
// QUERY ID CHECK
// ==================================================

if (
    !isset($_GET['id']) ||
    !is_numeric($_GET['id'])
) {

    die("Invalid Query ID.");
}


$query_id = (int) $_GET['id'];


// ==================================================
// STUDENT
// ==================================================

if ($role == "student") {


    if (!isset($_SESSION['student_id'])) {

        header("Location: login.php");

        exit();
    }


    $student_id = $_SESSION['student_id'];


    $sql = "
        SELECT

            q.id,

            q.subject,

            q.status,

            q.created_at,

            q.updated_at,

            q.reply,

            c.category_name,

            d.department_name,

            s.name AS student_name,

            assigned.name AS assigned_staff,

            resolved.name AS completed_by_staff

        FROM queries q

        INNER JOIN categories c
            ON q.category_id = c.id

        INNER JOIN departments d
            ON q.department_id = d.id

        INNER JOIN students s
            ON q.student_id = s.id

        LEFT JOIN staff assigned
            ON q.assigned_staff_id = assigned.id

        LEFT JOIN staff resolved
            ON q.resolved_by_staff_id = resolved.id

        WHERE q.id = ?

        AND q.student_id = ?
    ";


    $stmt = $conn->prepare($sql);


    $stmt->bind_param(
        "ii",
        $query_id,
        $student_id
    );
}


// ==================================================
// STAFF
// ==================================================

elseif ($role == "staff") {


    if (
        !isset($_SESSION['staff_id']) ||
        !isset($_SESSION['responsible_department'])
    ) {

        header("Location: login.php");

        exit();
    }


    $responsible_department =
        $_SESSION['responsible_department'];


    // ----------------------------------------------
    // GET DEPARTMENT ID
    // ----------------------------------------------

    $dept_stmt = $conn->prepare("
        SELECT id

        FROM departments

        WHERE department_name = ?
    ");


    $dept_stmt->bind_param(
        "s",
        $responsible_department
    );


    $dept_stmt->execute();


    $dept_result =
        $dept_stmt->get_result();


    if ($dept_result->num_rows == 0) {

        die("Department not found.");
    }


    $dept =
        $dept_result->fetch_assoc();


    $department_id =
        $dept['id'];


    $dept_stmt->close();


    // ----------------------------------------------
    // GET QUERY
    // ----------------------------------------------

    $sql = "
        SELECT

            q.id,

            q.subject,

            q.status,

            q.created_at,

            q.updated_at,

            q.reply,

            c.category_name,

            d.department_name,

            s.name AS student_name,

            assigned.name AS assigned_staff,

            resolved.name AS completed_by_staff

        FROM queries q

        INNER JOIN categories c
            ON q.category_id = c.id

        INNER JOIN departments d
            ON q.department_id = d.id

        INNER JOIN students s
            ON q.student_id = s.id

        LEFT JOIN staff assigned
            ON q.assigned_staff_id = assigned.id

        LEFT JOIN staff resolved
            ON q.resolved_by_staff_id = resolved.id

        WHERE q.id = ?

        AND q.department_id = ?
    ";


    $stmt = $conn->prepare($sql);


    $stmt->bind_param(
        "ii",
        $query_id,
        $department_id
    );
}


// ==================================================
// ADMIN
// ==================================================

elseif ($role == "admin") {


    if (!isset($_SESSION['admin_id'])) {

        header("Location: admin_login.php");

        exit();
    }


    // ----------------------------------------------
    // ADMIN CAN VIEW ANY QUERY
    // ----------------------------------------------

    $sql = "
        SELECT

            q.id,

            q.subject,

            q.status,

            q.created_at,

            q.updated_at,

            q.reply,

            c.category_name,

            d.department_name,

            s.name AS student_name,

            assigned.name AS assigned_staff,

            resolved.name AS completed_by_staff

        FROM queries q

        INNER JOIN categories c
            ON q.category_id = c.id

        INNER JOIN departments d
            ON q.department_id = d.id

        INNER JOIN students s
            ON q.student_id = s.id

        LEFT JOIN staff assigned
            ON q.assigned_staff_id = assigned.id

        LEFT JOIN staff resolved
            ON q.resolved_by_staff_id = resolved.id

        WHERE q.id = ?
    ";


    $stmt = $conn->prepare($sql);


    $stmt->bind_param(
        "i",
        $query_id
    );
}


// ==================================================
// INVALID ROLE
// ==================================================

else {

    header("Location: login.php");

    exit();
}


// ==================================================
// CHECK STATEMENT
// ==================================================

if (!$stmt) {

    die("Database query preparation failed.");
}


// ==================================================
// EXECUTE
// ==================================================

$stmt->execute();


$result =
    $stmt->get_result();


if ($result->num_rows == 0) {

    die("Query not found.");
}


$row =
    $result->fetch_assoc();


$stmt->close();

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
        Query #<?php echo htmlspecialchars($row['id']); ?>
    </title>


    <style>

        * {
            box-sizing: border-box;
        }


        body {

            margin: 0;

            padding: 25px;

            background: #eeeeee;

            font-family:
                Arial,
                Helvetica,
                sans-serif;

            color: #222;
        }


        /* =========================================
           PRINT BUTTON
        ========================================= */

        .print-buttons {

            text-align: center;

            margin-bottom: 20px;
        }


        .print-btn {

            background: #071b3a;

            color: white;

            border: none;

            padding: 10px 20px;

            border-radius: 6px;

            font-size: 14px;

            cursor: pointer;
        }


        .print-btn:hover {

            background: #1261c9;
        }


        /* =========================================
           REPORT CONTAINER
        ========================================= */

        .report-container {

            width: 100%;

            max-width: 1100px;

            margin: auto;

            background: white;

            padding: 30px;

            box-shadow:
                0 0 10px
                rgba(0, 0, 0, 0.15);
        }


        /* =========================================
           COLLEGE HEADER
        ========================================= */

        .college-header {

            text-align: center;

            border-bottom: 2px solid #071b3a;

            padding-bottom: 12px;

            margin-bottom: 20px;
        }


        .college-name {

            font-size: 24px;

            font-weight: bold;

            color: #071b3a;
        }


        /* =========================================
           STUDENT DETAILS
        ========================================= */

        .student-details {

            border: 1px solid #cccccc;

            background: #f8f9fa;

            padding: 10px 14px;

            margin-bottom: 18px;

            font-size: 14px;
        }


        .student-label {

            font-weight: bold;

            color: #071b3a;
        }


        /* =========================================
           MAIN QUERY TABLE
        ========================================= */

        .query-table {

            width: 100%;

            border-collapse: collapse;

            table-layout: fixed;

            font-size: 12px;
        }


        .query-table th {

            background: #071b3a;

            color: white;

            padding: 8px 6px;

            border: 1px solid #071b3a;

            text-align: center;

            font-size: 11px;
        }


        .query-table td {

            border: 1px solid #cccccc;

            padding: 8px 6px;

            vertical-align: middle;

            word-wrap: break-word;

            overflow-wrap: anywhere;
        }


        .query-id {

            width: 8%;

            text-align: center;
        }


        .subject {

            width: 24%;

            text-align: left;
        }


        .category {

            width: 19%;

            text-align: left;
        }


        .department {

            width: 21%;

            text-align: left;
        }


        .status-column {

            width: 12%;

            text-align: center;
        }


        .date-column {

            width: 16%;

            text-align: center;
        }


        /* =========================================
           QUERY ROW
        ========================================= */

        .query-row {

            page-break-inside: avoid;
        }


        .query-row td {

            background: white;
        }


        /* =========================================
           DETAILS ROW
        ========================================= */

        .details-table {

            width: 100%;

            border-collapse: collapse;

            margin-top: -1px;

            table-layout: fixed;
        }


        .details-table td {

            border: 1px solid #cccccc;

            background: #f7f7f7;

            padding: 7px 8px;

            font-size: 10.5px;

            color: #444;

            vertical-align: middle;

            word-wrap: break-word;
        }


        .details-label {

            font-weight: bold;

            color: #071b3a;
        }


        /* =========================================
           STAFF REPLY
        ========================================= */

        .staff-reply-box {

            margin-top: 15px;

            border: 1px solid #cccccc;

            background: #f7f7f7;

            page-break-inside: avoid;
        }


        .staff-reply-title {

            background: #071b3a;

            color: white;

            padding: 8px 10px;

            font-size: 11px;

            font-weight: bold;
        }


        .staff-reply-content {

            padding: 10px;

            min-height: 55px;

            font-size: 11px;

            line-height: 1.5;

            color: #333;

            white-space: pre-wrap;

            word-wrap: break-word;

            overflow-wrap: anywhere;
        }


        .no-reply {

            color: #777;

            font-style: italic;
        }


        /* =========================================
           STAFF NAME
        ========================================= */

        .not-assigned {

            color: #777;

            font-style: italic;
        }


        .not-completed {

            color: #777;

            font-style: italic;
        }


        /* =========================================
           STATUS
        ========================================= */

        .status {

            font-weight: bold;

            white-space: nowrap;
        }


        .pending {

            color: #856404;
        }


        .in-progress {

            color: #0056b3;
        }


        .resolved {

            color: #146c43;
        }


        .closed {

            color: #41464b;
        }


        /* =========================================
           PRINT
        ========================================= */

        @media print {

            @page {

                size: A4 landscape;

                margin: 10mm;
            }


            body {

                background: white;

                padding: 0;
            }


            .print-buttons {

                display: none;
            }


            .report-container {

                max-width: none;

                margin: 0;

                padding: 0;

                box-shadow: none;
            }


            .college-name {

                font-size: 22px;
            }


            .query-table {

                font-size: 10.5px;
            }


            .query-table th {

                font-size: 10px;

                padding: 6px 4px;
            }


            .query-table td {

                padding: 6px 4px;
            }


            .details-table td {

                font-size: 9.5px;

                padding: 5px 6px;
            }


            .staff-reply-title {

                font-size: 10px;

                padding: 6px 8px;
            }


            .staff-reply-content {

                font-size: 9.5px;

                padding: 7px 8px;
            }

        }


        /* =========================================
           MOBILE
        ========================================= */

        @media screen and (max-width: 768px) {

            body {

                padding: 10px;
            }


            .report-container {

                padding: 15px;
            }


            .college-name {

                font-size: 19px;
            }


            .query-table {

                font-size: 10px;
            }


            .query-table th {

                font-size: 9px;

                padding: 6px 3px;
            }


            .query-table td {

                padding: 5px 3px;
            }


            .details-table td {

                font-size: 9px;

                padding: 5px;
            }


            .staff-reply-title {

                font-size: 10px;

                padding: 7px;
            }


            .staff-reply-content {

                font-size: 9px;

                padding: 7px;
            }

        }

    </style>

</head>


<body>


<!-- =========================================
     PRINT BUTTON
========================================= -->

<div class="print-buttons">

    <button
        class="print-btn"
        onclick="window.print()"
    >

        Print / Save as PDF

    </button>

</div>



<!-- =========================================
     REPORT CONTAINER
========================================= -->

<div class="report-container">


    <!-- =====================================
         COLLEGE NAME
    ====================================== -->

    <div class="college-header">

        <div class="college-name">

            P.K.R. Arts College for Women (Autonomous)

        </div>

    </div>



    <!-- =====================================
         STUDENT NAME
    ====================================== -->

    <div class="student-details">

        <span class="student-label">

            Student Name:

        </span>

        <?php

        echo htmlspecialchars(
            $row['student_name']
        );

        ?>

    </div>



    <!-- =====================================
         QUERY TABLE
    ====================================== -->

    <table class="query-table">


        <thead>

            <tr>

                <th class="query-id">

                    Query ID

                </th>


                <th class="subject">

                    Subject

                </th>


                <th class="category">

                    Category

                </th>


                <th class="department">

                    Department

                </th>


                <th class="status-column">

                    Status

                </th>


                <th class="date-column">

                    Date

                </th>

            </tr>

        </thead>


        <tbody>


            <tr class="query-row">


                <!-- QUERY ID -->

                <td class="query-id">

                    #

                    <?php

                    echo htmlspecialchars(
                        $row['id']
                    );

                    ?>

                </td>



                <!-- SUBJECT -->

                <td class="subject">

                    <?php

                    echo htmlspecialchars(
                        $row['subject']
                    );

                    ?>

                </td>



                <!-- CATEGORY -->

                <td class="category">

                    <?php

                    echo htmlspecialchars(
                        $row['category_name']
                    );

                    ?>

                </td>



                <!-- DEPARTMENT -->

                <td class="department">

                    <?php

                    echo htmlspecialchars(
                        $row['department_name']
                    );

                    ?>

                </td>



                <!-- STATUS -->

                <td class="status-column">


                    <?php

                    $status_class = "";


                    if (
                        $row['status']
                        == "Pending"
                    ) {

                        $status_class =
                            "pending";

                    } elseif (
                        $row['status']
                        == "In Progress"
                    ) {

                        $status_class =
                            "in-progress";

                    } elseif (
                        $row['status']
                        == "Resolved"
                    ) {

                        $status_class =
                            "resolved";

                    } elseif (
                        $row['status']
                        == "Closed"
                    ) {

                        $status_class =
                            "closed";
                    }

                    ?>


                    <span
                        class="status
                        <?php
                        echo $status_class;
                        ?>"
                    >

                        <?php

                        echo htmlspecialchars(
                            $row['status']
                        );

                        ?>

                    </span>


                </td>



                <!-- DATE -->

                <td class="date-column">

                    <?php

                    echo date(
                        "d-m-Y",
                        strtotime(
                            $row['created_at']
                        )
                    );

                    ?>

                </td>


            </tr>


        </tbody>


    </table>



    <!-- =====================================
         DATE + STAFF DETAILS
    ====================================== -->

    <table class="details-table">

        <tbody>

            <tr>


                <!-- SUBMITTED DATE -->

                <td style="width: 25%;">

                    <span class="details-label">

                        Submitted Date:

                    </span>

                    <?php

                    echo date(
                        "d-m-Y h:i A",
                        strtotime(
                            $row['created_at']
                        )
                    );

                    ?>

                </td>



                <!-- LAST UPDATED -->

                <td style="width: 25%;">

                    <span class="details-label">

                        Last Updated:

                    </span>

                    <?php

                    echo date(
                        "d-m-Y h:i A",
                        strtotime(
                            $row['updated_at']
                        )
                    );

                    ?>

                </td>



                <!-- HANDLED BY STAFF -->

                <td style="width: 25%;">

                    <span class="details-label">

                        Handled By Staff:

                    </span>


                    <?php

                    if (
                        !empty(
                            $row['assigned_staff']
                        )
                    ) {

                        echo htmlspecialchars(
                            $row['assigned_staff']
                        );

                    } else {

                        echo '<span class="not-assigned">
                                Not Assigned Yet
                              </span>';
                    }

                    ?>

                </td>



                <!-- COMPLETED BY STAFF -->

                <td style="width: 25%;">

                    <span class="details-label">

                        Completed By Staff:

                    </span>


                    <?php

                    if (
                        !empty(
                            $row['completed_by_staff']
                        )
                    ) {

                        echo htmlspecialchars(
                            $row['completed_by_staff']
                        );

                    } else {

                        echo '<span class="not-completed">
                                Not Completed Yet
                              </span>';
                    }

                    ?>

                </td>


            </tr>

        </tbody>

    </table>



    <!-- =====================================
         STAFF REPLY
    ====================================== -->

    <div class="staff-reply-box">


        <div class="staff-reply-title">

            Staff Reply

        </div>


        <div class="staff-reply-content">

            <?php

            if (
                isset($row['reply']) &&
                trim($row['reply']) !== ""
            ) {

                echo nl2br(
                    htmlspecialchars(
                        $row['reply']
                    )
                );

            } else {

                echo '<span class="no-reply">
                        No staff reply yet.
                      </span>';
            }

            ?>

        </div>


    </div>


</div>


</body>

</html>