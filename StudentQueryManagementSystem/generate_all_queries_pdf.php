<?php

session_start();

include("config/db.php");


/* =========================================================
   LOGIN CHECK
   Supports Student, Staff and Admin reports
========================================================= */

if (!isset($_SESSION['role'])) {

    header("Location: login.php");

    exit();
}


$role = $_SESSION['role'];


// =========================================================
// STUDENT LOGIN CHECK
// =========================================================

if ($role == "student") {

    if (!isset($_SESSION['student_id'])) {

        header("Location: login.php");

        exit();
    }
}


// =========================================================
// STAFF LOGIN CHECK
// =========================================================

elseif ($role == "staff") {

    if (!isset($_SESSION['staff_id'])) {

        header("Location: login.php");

        exit();
    }
}


// =========================================================
// ADMIN LOGIN CHECK
// =========================================================

elseif ($role == "admin") {

    if (!isset($_SESSION['admin_id'])) {

        header("Location: admin_login.php");

        exit();
    }
}


// =========================================================
// INVALID ROLE
// =========================================================

else {

    header("Location: login.php");

    exit();
}


/* =========================================================
   FILTERS
========================================================= */

$search = isset($_GET['search'])
    ? trim($_GET['search'])
    : "";

$status = isset($_GET['status'])
    ? trim($_GET['status'])
    : "";

$category = isset($_GET['category'])
    ? trim($_GET['category'])
    : "";


/* =========================================================
   ALLOWED STATUS
========================================================= */

$allowed_status = array(

    "Pending",
    "In Progress",
    "Resolved",
    "Closed"

);


if (
    $status != "" &&
    !in_array($status, $allowed_status)
) {

    $status = "";
}


/* =========================================================
   CATEGORY VALIDATION
========================================================= */

$category_id = 0;


if (
    $category != "" &&
    ctype_digit($category)
) {

    $category_id = (int)$category;


    $check_category = $conn->prepare("
        SELECT id
        FROM categories
        WHERE id = ?
        LIMIT 1
    ");


    $check_category->bind_param(
        "i",
        $category_id
    );


    $check_category->execute();


    $cat_check_result =
        $check_category->get_result();


    if (
        $cat_check_result->num_rows == 0
    ) {

        $category_id = 0;
    }


    $check_category->close();
}


/* =========================================================
   GET RESPONSIBLE DEPARTMENT FOR STAFF
========================================================= */

$staff_department_id = 0;

$staff_department_name = "";

$error_message = "";


if ($role == "staff") {

    $responsible_department =
        $_SESSION['responsible_department'] ?? "";


    if ($responsible_department == "") {

        $error_message =
            "Responsible department is not available in your login session.";

    } else {


        $dept_stmt = $conn->prepare("
            SELECT
                id,
                department_name

            FROM departments

            WHERE department_name = ?

            LIMIT 1
        ");


        $dept_stmt->bind_param(
            "s",
            $responsible_department
        );


        $dept_stmt->execute();


        $dept_result =
            $dept_stmt->get_result();


        if (
            $dept_result->num_rows > 0
        ) {


            $dept_row =
                $dept_result->fetch_assoc();


            $staff_department_id =
                (int)$dept_row['id'];


            $staff_department_name =
                $dept_row['department_name'];

        } else {


            $error_message =
                "Responsible department was not found.";
        }


        $dept_stmt->close();
    }
}


/* =========================================================
   FETCH QUERIES
========================================================= */

$queries = array();


if ($error_message == "") {


    /* =====================================================
       STUDENT QUERY REPORT
    ===================================================== */

    if ($role == "student") {


        $student_id =
            (int)$_SESSION['student_id'];


        $sql = "

            SELECT

                q.id,

                q.subject,

                q.description,

                q.status,

                q.reply,

                q.created_at,

                q.updated_at,

                c.category_name,

                d.department_name,

                assigned.name AS assigned_staff,

                resolved.name AS completed_by_staff

            FROM queries q

            INNER JOIN categories c
                ON q.category_id = c.id

            INNER JOIN departments d
                ON q.department_id = d.id

            LEFT JOIN staff assigned
                ON q.assigned_staff_id = assigned.id

            LEFT JOIN staff resolved
                ON q.resolved_by_staff_id = resolved.id

            WHERE q.student_id = ?

            AND q.is_archived = 0

        ";


        $params =
            array($student_id);


        $types = "i";
    }


    /* =====================================================
       STAFF QUERY REPORT
    ===================================================== */

    elseif ($role == "staff") {


        $sql = "

            SELECT

                q.id,

                q.subject,

                q.description,

                q.status,

                q.reply,

                q.created_at,

                q.updated_at,

                c.category_name,

                d.department_name,

                s.name AS student_name,

                s.register_no,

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

            WHERE q.department_id = ?

            AND q.is_archived = 0

        ";


        $params =
            array($staff_department_id);


        $types = "i";
    }


    /* =====================================================
       ADMIN QUERY REPORT
    ===================================================== */

    else {


        /*
         * IMPORTANT:
         * Admin can view all queries.
         *
         * No is_archived = 0 restriction here,
         * because admin_queries.php displays all queries,
         * including archived queries.
         */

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

            WHERE 1=1

        ";


        $params = array();

        $types = "";
    }


    /* =====================================================
       SEARCH FILTER
    ===================================================== */

    if ($search != "") {


        if ($role == "student") {


            $sql .= "

                AND (

                    q.subject LIKE ?

                    OR q.description LIKE ?

                    OR c.category_name LIKE ?

                    OR d.department_name LIKE ?

                )

            ";

        } else {


            $sql .= "

                AND (

                    s.name LIKE ?

                    OR s.register_no LIKE ?

                    OR q.subject LIKE ?

                    OR q.description LIKE ?

                    OR c.category_name LIKE ?

                    OR d.department_name LIKE ?

                )

            ";
        }


        $like =
            "%" . $search . "%";


        if ($role == "student") {

            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;

            $types .= "ssss";

        } else {

            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;

            $types .= "ssssss";
        }
    }


    /* =====================================================
       STATUS FILTER
    ===================================================== */

    if ($status != "") {


        $sql .= "

            AND q.status = ?

        ";


        $params[] =
            $status;


        $types .= "s";
    }


    /* =====================================================
       CATEGORY FILTER
    ===================================================== */

    if ($category_id > 0) {


        $sql .= "

            AND q.category_id = ?

        ";


        $params[] =
            $category_id;


        $types .= "i";
    }


    /* =====================================================
       ORDER
    ===================================================== */

    $sql .= "

        ORDER BY q.created_at DESC

    ";


    $stmt =
        $conn->prepare($sql);


    if ($stmt) {


        if (!empty($params)) {


            $stmt->bind_param(
                $types,
                ...$params
            );
        }


        $stmt->execute();


        $result =
            $stmt->get_result();


        while (
            $row =
            $result->fetch_assoc()
        ) {

            $queries[] =
                $row;
        }


        $stmt->close();

    } else {


        $error_message =
            "Unable to generate the query report.";
    }
}


/* =========================================================
   CATEGORY NAME FOR PDF FILTER DISPLAY
========================================================= */

$selected_category_name = "";


if ($category_id > 0) {


    $cat_name_stmt =
        $conn->prepare("

            SELECT category_name

            FROM categories

            WHERE id = ?

            LIMIT 1

        ");


    if ($cat_name_stmt) {


        $cat_name_stmt->bind_param(
            "i",
            $category_id
        );


        $cat_name_stmt->execute();


        $cat_name_result =
            $cat_name_stmt->get_result();


        if (
            $cat_name_result->num_rows > 0
        ) {


            $cat_name_row =
                $cat_name_result->fetch_assoc();


            $selected_category_name =
                $cat_name_row['category_name'];
        }


        $cat_name_stmt->close();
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
    All Queries PDF - Student Query Management System
</title>

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 25px;
    background: #f4f6f9;
    color: #222;
    font-family: Arial, Helvetica, sans-serif;
}

.report {
    width: 100%;
    max-width: 1120px;
    margin: auto;
    background: #fff;
    padding: 28px;
    box-shadow: 0 3px 14px rgba(0,0,0,.10);
}

.header {
    text-align: center;
    border-bottom: 2px solid #0b1f3a;
    padding-bottom: 16px;
    margin-bottom: 18px;
}

.header h1 {
    margin: 0;
    color: #0b1f3a;
    font-size: 24px;
}

.header p {
    margin: 7px 0 0;
    color: #666;
    font-size: 13px;
}

.info-box {
    margin-bottom: 18px;
    padding: 12px 15px;
    background: #f4f6f9;
    border-left: 4px solid #0b1f3a;
}

.info-box strong {
    color: #0b1f3a;
}

.filter-info {
    font-size: 12px;
    color: #666;
    margin-top: 7px;
    line-height: 1.7;
}

.filter-label {
    font-weight: bold;
    color: #0b1f3a;
}

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 1000px;
}

th {
    background: #0b1f3a;
    color: white;
    padding: 10px 8px;
    font-size: 11px;
    text-align: left;
}

td {
    border: 1px solid #ddd;
    padding: 9px 8px;
    font-size: 11px;
    vertical-align: top;
}

.main-row td {
    border-top: 1px solid #ddd;
}

.details-row td {
    background: #fafafa;
    font-size: 10.5px;
}

.details-grid {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: 10px;
}

.detail-item {
    padding: 7px;
    border: 1px solid #e1e1e1;
    background: #fff;
}

.detail-label {
    display: block;
    font-weight: bold;
    color: #0b1f3a;
    margin-bottom: 4px;
}

.reply-box {
    margin-top: 10px;
    border: 1px solid #ddd;
    padding: 9px;
    background: #fff;
}

.no-data {
    text-align: center;
    padding: 30px;
    border: 1px solid #ddd;
    color: #777;
}

.print-btn {
    display: inline-block;
    margin-bottom: 18px;
    padding: 10px 18px;
    border: 0;
    border-radius: 6px;
    background: #0b1f3a;
    color: #fff;
    cursor: pointer;
    font-weight: bold;
}

.print-btn:hover {
    background: #1b3b64;
}

.footer {
    text-align: center;
    margin-top: 22px;
    padding-top: 12px;
    border-top: 1px solid #ddd;
    font-size: 10px;
    color: #777;
}

.not-assigned {
    color: #777;
    font-style: italic;
}

.not-completed {
    color: #777;
    font-style: italic;
}

.no-reply {
    color: #777;
    font-style: italic;
}

.archived-text {
    color: #6d28d9;
    font-weight: bold;
}

@media print {

    body {
        background: white;
        padding: 0;
    }

    .report {
        max-width: none;
        box-shadow: none;
        padding: 0;
    }

    .print-btn {
        display: none;
    }

    @page {
        size: A4 landscape;
        margin: 10mm;
    }
}

@media (max-width: 700px) {

    body {
        padding: 10px;
    }

    .report {
        padding: 15px;
    }

    .header h1 {
        font-size: 20px;
    }

    .details-grid {
        grid-template-columns: 1fr 1fr;
    }
}

@media (max-width: 450px) {

    .details-grid {
        grid-template-columns: 1fr;
    }
}

</style>

</head>

<body>

<div class="report">

    <button
        class="print-btn"
        onclick="window.print();"
    >
        Print / Save as PDF
    </button>


    <div class="header">

        <h1>
            P.K.R. Arts College for Women (Autonomous)
        </h1>

        <p>
            Student Query Management System - Query Report
        </p>

    </div>


    <div class="info-box">


        <!-- =========================================
             STUDENT
        ========================================== -->

        <?php if ($role == "student") { ?>

            <div>

                <strong>
                    Student Name:
                </strong>

                <?php

                echo htmlspecialchars(
                    $_SESSION['student_name'] ?? "Student"
                );

                ?>

            </div>


        <!-- =========================================
             STAFF
        ========================================== -->

        <?php } elseif ($role == "staff") { ?>

            <div>

                <strong>
                    Department:
                </strong>

                <?php

                echo htmlspecialchars(
                    $staff_department_name
                );

                ?>

            </div>


        <!-- =========================================
             ADMIN
        ========================================== -->

        <?php } else { ?>

            <div>

                <strong>
                    Report Generated By:
                </strong>

                Administrator

            </div>

        <?php } ?>


        <!-- =========================================
             FILTER DETAILS
        ========================================== -->

        <div class="filter-info">

            <?php

            $filter_parts = array();


            if ($search != "") {

                $filter_parts[] =
                    "<span class='filter-label'>Search:</span> " .
                    htmlspecialchars($search);
            }


            if ($status != "") {

                $filter_parts[] =
                    "<span class='filter-label'>Status:</span> " .
                    htmlspecialchars($status);

            } else {

                $filter_parts[] =
                    "<span class='filter-label'>Status:</span> All Status";
            }


            if ($category_id > 0) {

                $filter_parts[] =
                    "<span class='filter-label'>Category:</span> " .
                    htmlspecialchars(
                        $selected_category_name
                    );

            } else {

                $filter_parts[] =
                    "<span class='filter-label'>Category:</span> All Categories";
            }


            if (
                count($filter_parts) > 0
            ) {

                echo implode(
                    " &nbsp; | &nbsp; ",
                    $filter_parts
                );

            }

            ?>

        </div>

    </div>


    <?php if ($error_message != "") { ?>


        <div class="no-data">

            <?php

            echo htmlspecialchars(
                $error_message
            );

            ?>

        </div>


    <?php } elseif (count($queries) == 0) { ?>


        <div class="no-data">

            No queries found for the selected filter.

        </div>


    <?php } else { ?>


        <div class="table-wrap">


            <table>


                <thead>

                    <tr>


                        <th>
                            Query ID
                        </th>


                        <?php if (
                            $role == "staff" ||
                            $role == "admin"
                        ) { ?>

                            <th>
                                Student
                            </th>

                        <?php } ?>


                        <th>
                            Subject
                        </th>


                        <th>
                            Category
                        </th>


                        <th>
                            Department
                        </th>


                        <th>
                            Status
                        </th>


                        <th>
                            Date
                        </th>


                        <th>
                            Handled By Staff
                        </th>


                    </tr>

                </thead>


                <tbody>


                <?php foreach (
                    $queries as $query
                ) { ?>


                    <tr class="main-row">


                        <td>

                            <strong>

                                #<?php

                                echo htmlspecialchars(
                                    $query['id']
                                );

                                ?>

                            </strong>

                        </td>


                        <?php if (
                            $role == "staff" ||
                            $role == "admin"
                        ) { ?>


                            <td>

                                <strong>

                                    <?php

                                    echo htmlspecialchars(
                                        $query['student_name']
                                    );

                                    ?>

                                </strong>


                                <br>


                                <small>

                                    <?php

                                    echo htmlspecialchars(
                                        $query['register_no']
                                    );

                                    ?>

                                </small>

                            </td>


                        <?php } ?>


                        <td>

                            <?php

                            echo htmlspecialchars(
                                $query['subject']
                            );

                            ?>

                        </td>


                        <td>

                            <?php

                            echo htmlspecialchars(
                                $query['category_name']
                            );

                            ?>

                        </td>


                        <td>

                            <?php

                            echo htmlspecialchars(
                                $query['department_name']
                            );

                            ?>

                        </td>


                        <td class="status">

                            <?php

                            echo htmlspecialchars(
                                $query['status']
                            );

                            ?>

                        </td>


                        <td>

                            <?php

                            echo date(
                                "d-m-Y h:i A",
                                strtotime(
                                    $query['created_at']
                                )
                            );

                            ?>

                        </td>


                        <td>


                            <?php

                            if (
                                !empty(
                                    $query['assigned_staff']
                                )
                            ) {


                                echo htmlspecialchars(
                                    $query['assigned_staff']
                                );


                            } else {


                                echo '<span class="not-assigned">
                                        Not Assigned Yet
                                      </span>';
                            }

                            ?>


                        </td>


                    </tr>


                    <tr class="details-row">


                        <td
                            colspan="<?php

                            if (
                                $role == "staff" ||
                                $role == "admin"
                            ) {

                                echo "8";

                            } else {

                                echo "7";
                            }

                            ?>"
                        >


                            <div class="details-grid">


                                <!-- SUBMITTED DATE -->

                                <div class="detail-item">


                                    <span class="detail-label">

                                        Submitted Date

                                    </span>


                                    <?php

                                    echo date(
                                        "d-m-Y h:i A",
                                        strtotime(
                                            $query['created_at']
                                        )
                                    );

                                    ?>


                                </div>


                                <!-- LAST UPDATED -->

                                <div class="detail-item">


                                    <span class="detail-label">

                                        Last Updated

                                    </span>


                                    <?php

                                    if (
                                        !empty(
                                            $query['updated_at']
                                        )
                                    ) {

                                        echo date(
                                            "d-m-Y h:i A",
                                            strtotime(
                                                $query['updated_at']
                                            )
                                        );

                                    } else {

                                        echo "-";

                                    }

                                    ?>


                                </div>


                                <!-- HANDLED BY STAFF -->

                                <div class="detail-item">


                                    <span class="detail-label">

                                        Handled By Staff

                                    </span>


                                    <?php

                                    if (
                                        !empty(
                                            $query['assigned_staff']
                                        )
                                    ) {


                                        echo htmlspecialchars(
                                            $query['assigned_staff']
                                        );


                                    } else {


                                        echo '<span class="not-assigned">
                                                Not Assigned Yet
                                              </span>';
                                    }

                                    ?>


                                </div>


                                <!-- COMPLETED BY STAFF -->

                                <div class="detail-item">


                                    <span class="detail-label">

                                        Completed By Staff

                                    </span>


                                    <?php

                                    if (
                                        !empty(
                                            $query['completed_by_staff']
                                        )
                                    ) {


                                        echo htmlspecialchars(
                                            $query['completed_by_staff']
                                        );


                                    } else {


                                        echo '<span class="not-completed">
                                                Not Completed Yet
                                              </span>';
                                    }

                                    ?>


                                </div>


                                <!-- STAFF REPLY -->

                                <div class="detail-item">


                                    <span class="detail-label">

                                        Staff Reply

                                    </span>


                                    <?php

                                    if (
                                        !empty(
                                            trim(
                                                $query['reply'] ?? ""
                                            )
                                        )
                                    ) {


                                        echo nl2br(
                                            htmlspecialchars(
                                                $query['reply']
                                            )
                                        );


                                    } else {


                                        echo '<span class="no-reply">
                                                No reply yet.
                                              </span>';
                                    }

                                    ?>


                                </div>


                            </div>


                            <?php if (
                                $role == "admin" &&
                                isset($query['is_archived']) &&
                                (int)$query['is_archived'] === 1
                            ) { ?>

                                <div
                                    class="archived-text"
                                    style="margin-top:10px;"
                                >

                                    Archived Query

                                </div>

                            <?php } ?>


                        </td>


                    </tr>


                <?php } ?>


                </tbody>


            </table>


        </div>


    <?php } ?>


    <div class="footer">

        Generated from Student Query Management System

    </div>


</div>

</body>

</html>

