<?php
session_start();
include("config/db.php");


/* =========================
   STUDENT LOGIN CHECK
========================= */

if (
    !isset($_SESSION['student_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] != "student"
) {
    header("Location: login.php");
    exit();
}


$student_id = $_SESSION['student_id'];
$student_name = $_SESSION['student_name'] ?? "Student";

$success_message = "";


/* =========================
   SUCCESS MESSAGE
========================= */

if (isset($_GET['success'])) {

    if ($_GET['success'] == "4") {
        $success_message = "Query restored successfully.";
    }

}


/* =========================
   FETCH ARCHIVED QUERIES
========================= */

$sql = "SELECT
            q.id,
            q.subject,
            q.description,
            q.status,
            q.reply,
            q.created_at,
            q.updated_at,
            q.is_archived,
            c.category_name,
            d.department_name
        FROM queries q
        INNER JOIN categories c
            ON q.category_id = c.id
        INNER JOIN departments d
            ON q.department_id = d.id
        WHERE q.student_id = ?
        AND q.is_archived = 1
        ORDER BY q.created_at DESC";


$stmt = $conn->prepare($sql);

$stmt->bind_param(
    "i",
    $student_id
);

$stmt->execute();

$result = $stmt->get_result();

$total_archived = $result->num_rows;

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
    Archived Queries - Student Query Management System
</title>


<link
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
    rel="stylesheet"
>


<link
    rel="stylesheet"
    href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
>


<style>

/* =========================
   BODY
========================= */

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f4f7fb;
}


/* =========================
   TOP NAVBAR
========================= */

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


/* =========================
   SIDEBAR
========================= */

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


/* =========================
   MAIN CONTENT
========================= */

.main-content {
    margin-left: 240px;
    padding: 100px 35px 40px;
}


/* =========================
   PAGE TITLE
========================= */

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


/* =========================
   PAGE HEADER
========================= */

.query-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
}


.query-buttons {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}


/* =========================
   BACK TO MY QUERIES
========================= */

.back-btn {
    background: #071b3a;
    color: white;
    padding: 11px 20px;
    border-radius: 7px;
    text-decoration: none;
    display: inline-block;
}


.back-btn:hover {
    background: #123a70;
    color: white;
}


/* =========================
   GENERATE ALL PDF
========================= */

.generate-all-btn {
    background: #1261c9;
    color: white;
    padding: 11px 20px;
    border-radius: 7px;
    text-decoration: none;
    display: inline-block;
}


.generate-all-btn:hover {
    background: #0d4fa8;
    color: white;
}


/* =========================
   SUCCESS MESSAGE
========================= */

.success-message {
    background: #d1fae5;
    color: #065f46;
    border: 1px solid #a7f3d0;
    border-radius: 7px;
    padding: 12px 15px;
    margin-bottom: 25px;
}


/* =========================
   SUMMARY CARD
========================= */

.summary-card {
    background: white;
    border-radius: 14px;
    padding: 20px 25px;
    box-shadow: 0 4px 18px rgba(0,0,0,.08);
    margin-bottom: 25px;
}


.summary-title {
    color: #6c757d;
    font-size: 14px;
    margin-bottom: 5px;
}


.summary-number {
    color: #071b3a;
    font-size: 28px;
    font-weight: 700;
}


/* =========================
   QUERY CARD
========================= */

.queries-card {
    background: white;
    border-radius: 14px;
    padding: 30px;
    box-shadow: 0 4px 18px rgba(0,0,0,.08);
}


.queries-card-header {
    padding-bottom: 20px;
    margin-bottom: 20px;
    border-bottom: 1px solid #e5e5e5;
}


.queries-card-header h3 {
    margin: 0;
    color: #071b3a;
    font-weight: 700;
}


/* =========================
   TABLE
========================= */

.table-container {
    width: 100%;
    overflow-x: auto;
}


.queries-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 900px;
}


.queries-table th {
    background: #f4f7fb;
    color: #071b3a;
    font-size: 14px;
    font-weight: 600;
    padding: 14px 12px;
    text-align: left;
    border-bottom: 1px solid #e5e5e5;
}


.queries-table td {
    padding: 14px 12px;
    font-size: 14px;
    color: #555;
    border-bottom: 1px solid #e5e5e5;
    vertical-align: middle;
}


.queries-table tr:last-child td {
    border-bottom: none;
}


/* =========================
   STATUS
========================= */

.status {
    display: inline-block;
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
}


.status-resolved {
    background: #d1e7dd;
    color: #0f5132;
}


.status-closed {
    background: #e2e3e5;
    color: #41464b;
}


/* =========================
   VIEW BUTTON
========================= */

.view-btn {
    background: #1261c9;
    color: white;
    padding: 7px 12px;
    border: none;
    border-radius: 7px;
    font-size: 13px;
}


.view-btn:hover {
    background: #0d4fa8;
}


/* =========================
   PDF BUTTON
========================= */

.pdf-btn {
    background: #dc3545;
    color: white;
    padding: 7px 12px;
    border-radius: 7px;
    text-decoration: none;
    font-size: 13px;
    margin-left: 5px;
}


.pdf-btn:hover {
    background: #bb2d3b;
    color: white;
}


/* =========================
   RESTORE BUTTON
========================= */

.restore-btn {
    background: #198754;
    color: white;
    padding: 7px 12px;
    border-radius: 7px;
    text-decoration: none;
    font-size: 13px;
    margin-left: 5px;
}


.restore-btn:hover {
    background: #157347;
    color: white;
}


/* =========================
   EMPTY STATE
========================= */

.empty-state {
    text-align: center;
    padding: 50px 20px;
    color: #6c757d;
}


.empty-state i {
    font-size: 50px;
    color: #6c757d;
    margin-bottom: 15px;
}


.empty-state h5 {
    color: #071b3a;
    margin-bottom: 8px;
}


.empty-state p {
    margin-bottom: 20px;
}


/* =========================
   MODAL
========================= */

.modal-header {
    background: #071b3a;
    color: white;
}


.modal-header .btn-close {
    filter: brightness(0) invert(1);
}


.modal-title {
    font-size: 18px;
}


.detail-label {
    font-size: 13px;
    color: #6c757d;
    margin-bottom: 5px;
}


.detail-value {
    font-size: 14px;
    color: #071b3a;
    font-weight: 500;
    line-height: 1.5;
}


.detail-box {
    background: #f4f7fb;
    border-radius: 7px;
    padding: 14px;
    margin-top: 5px;
}


.description-box {
    white-space: pre-wrap;
    line-height: 1.6;
}


.reply-box {
    background: #eaf3ff;
    border-left: 4px solid #1261c9;
    padding: 14px;
    border-radius: 6px;
    white-space: pre-wrap;
    line-height: 1.6;
}


.generate-pdf-modal {
    background: #dc3545;
    color: white;
    padding: 10px 16px;
    border-radius: 7px;
    text-decoration: none;
}


.generate-pdf-modal:hover {
    background: #bb2d3b;
    color: white;
}


/* =========================
   MENU BUTTON
========================= */

.menu-btn {
    display: none;
    background: transparent;
    border: none;
    color: white;
    font-size: 25px;
}


/* =========================
   MOBILE
========================= */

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


    .query-top {
        flex-direction: column;
        align-items: flex-start;
        gap: 15px;
    }


    .query-buttons {
        width: 100%;
        flex-direction: column;
    }


    .back-btn,
    .generate-all-btn {
        width: 100%;
        text-align: center;
    }


    .queries-card {
        padding: 20px;
    }


    .modal-dialog {
        margin: 15px;
    }

}


/* =========================
   SMALL MOBILE
========================= */

@media(max-width:480px) {

    .brand {
        font-size: 14px;
    }


    .brand i {
        font-size: 22px;
    }


    .queries-card {
        padding: 16px;
    }

}

</style>

</head>


<body>


<!-- =========================
     TOP NAVBAR
========================= -->

<div class="top-navbar">

    <button
        class="menu-btn"
        onclick="toggleSidebar()">

        <i class="bi bi-list"></i>

    </button>


    <div class="brand">

        <i class="bi bi-mortarboard-fill"></i>

        <span>
            Student Query Management System
        </span>

    </div>


    <div class="student-info">

        <i class="bi bi-person-circle"></i>

        <span>
            Welcome, Student
        </span>

    </div>

</div>


<!-- =========================
     SIDEBAR
========================= -->

<div
    class="sidebar"
    id="sidebar">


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


    <a
        href="archived_queries.php"
        class="active">

        <i class="bi bi-archive"></i>

        Archived Queries

    </a>


    <a href="student_profile.php">

        <i class="bi bi-person"></i>

        Profile

    </a>


    <a href="student_change_password.php">

        <i class="bi bi-key"></i>

        Change Password

    </a>


    <a
        href="logout.php"
        class="logout">

        <i class="bi bi-box-arrow-right"></i>

        Logout

    </a>


</div>


<!-- =========================
     MAIN CONTENT
========================= -->

<div class="main-content">


    <!-- =========================
         PAGE HEADER
    ========================= -->

    <div class="query-top">


        <div>

            <h1 class="page-title">

                Archived Queries

            </h1>


            <p class="page-subtitle">

                View and manage your archived queries.

            </p>

        </div>


        <div class="query-buttons">


            <!-- BACK TO MY QUERIES -->

            <a
                href="view_queries.php"
                class="back-btn">

                <i class="bi bi-arrow-left"></i>

                My Queries

            </a>


            <?php if ($total_archived > 0) { ?>

                <!-- GENERATE ALL ARCHIVED PDF -->

                <a
                    href="generate_all_queries_pdf.php?status=all&archived=1"
                    target="_blank"
                    class="generate-all-btn">

                    <i class="bi bi-file-earmark-pdf-fill"></i>

                    Generate All PDF

                </a>

            <?php } ?>


        </div>

    </div>


    <!-- =========================
         SUCCESS MESSAGE
    ========================= -->

    <?php if ($success_message != "") { ?>

        <div class="success-message">

            <i class="bi bi-check-circle-fill"></i>

            <?php echo htmlspecialchars($success_message); ?>

        </div>

    <?php } ?>


    <!-- =========================
         TOTAL ARCHIVED
    ========================= -->

    <div class="summary-card">

        <div class="summary-title">

            Total Archived Queries

        </div>


        <div class="summary-number">

            <?php echo $total_archived; ?>

        </div>

    </div>


    <!-- =========================
         QUERIES CARD
    ========================= -->

    <div class="queries-card">


        <div class="queries-card-header">

            <h3>

                Archived Query History

            </h3>

        </div>


        <?php if ($total_archived > 0) { ?>


            <div class="table-container">


                <table class="queries-table">


                    <thead>

                        <tr>

                            <th>
                                Query ID
                            </th>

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
                                Action
                            </th>

                        </tr>

                    </thead>


                    <tbody>


                    <?php while ($row = $result->fetch_assoc()) { ?>


                        <?php

                        $status = strtolower(
                            trim($row['status'])
                        );


                        $status_class =
                            "status-resolved";


                        if ($status == "closed") {

                            $status_class =
                                "status-closed";

                        }

                        ?>


                        <tr>


                            <td>

                                #<?php echo $row['id']; ?>

                            </td>


                            <td>

                                <?php

                                echo htmlspecialchars(
                                    $row['subject']
                                );

                                ?>

                            </td>


                            <td>

                                <?php

                                echo htmlspecialchars(
                                    $row['category_name']
                                );

                                ?>

                            </td>


                            <td>

                                <?php

                                echo htmlspecialchars(
                                    $row['department_name']
                                );

                                ?>

                            </td>


                            <td>

                                <span
                                    class="status <?php echo $status_class; ?>">

                                    <?php

                                    echo htmlspecialchars(
                                        $row['status']
                                    );

                                    ?>

                                </span>

                            </td>


                            <td>

                                <?php

                                echo date(
                                    "d-m-Y",
                                    strtotime(
                                        $row['created_at']
                                    )
                                );

                                ?>

                            </td>


                            <td>


                                <!-- VIEW -->

                                <button
                                    type="button"
                                    class="view-btn"
                                    data-bs-toggle="modal"
                                    data-bs-target="#queryModal<?php echo $row['id']; ?>">

                                    <i class="bi bi-eye"></i>

                                    View

                                </button>


                                <!-- PDF -->

                                <a
                                    href="generate_query_pdf.php?id=<?php echo $row['id']; ?>"
                                    target="_blank"
                                    class="pdf-btn">

                                    <i class="bi bi-file-earmark-pdf"></i>

                                    PDF

                                </a>


                                <!-- RESTORE -->

                                <a
                                    href="restore_query.php?id=<?php echo $row['id']; ?>"
                                    class="restore-btn"
                                    onclick="return confirm('Are you sure you want to restore this query?');">

                                    <i class="bi bi-arrow-counterclockwise"></i>

                                    Restore

                                </a>


                            </td>

                        </tr>


                        <!-- =========================
                             QUERY MODAL
                        ========================= -->

                        <div
                            class="modal fade"
                            id="queryModal<?php echo $row['id']; ?>"
                            tabindex="-1"
                            aria-hidden="true">


                            <div
                                class="modal-dialog modal-lg modal-dialog-centered">


                                <div class="modal-content">


                                    <!-- MODAL HEADER -->

                                    <div class="modal-header">


                                        <h5 class="modal-title">

                                            <i class="bi bi-file-text"></i>

                                            Archived Query Details

                                        </h5>


                                        <button
                                            type="button"
                                            class="btn-close"
                                            data-bs-dismiss="modal">
                                        </button>


                                    </div>


                                    <!-- MODAL BODY -->

                                    <div class="modal-body">


                                        <div class="row g-3">


                                            <!-- QUERY ID -->

                                            <div class="col-md-4">

                                                <div class="detail-label">

                                                    Query ID

                                                </div>


                                                <div class="detail-value">

                                                    #<?php echo $row['id']; ?>

                                                </div>

                                            </div>


                                            <!-- STATUS -->

                                            <div class="col-md-4">

                                                <div class="detail-label">

                                                    Status

                                                </div>


                                                <div class="detail-value">


                                                    <span
                                                        class="status <?php echo $status_class; ?>">

                                                        <?php

                                                        echo htmlspecialchars(
                                                            $row['status']
                                                        );

                                                        ?>

                                                    </span>


                                                </div>

                                            </div>


                                            <!-- CATEGORY -->

                                            <div class="col-md-4">

                                                <div class="detail-label">

                                                    Category

                                                </div>


                                                <div class="detail-value">

                                                    <?php

                                                    echo htmlspecialchars(
                                                        $row['category_name']
                                                    );

                                                    ?>

                                                </div>

                                            </div>


                                            <!-- DEPARTMENT -->

                                            <div class="col-md-4">

                                                <div class="detail-label">

                                                    Department

                                                </div>


                                                <div class="detail-value">

                                                    <?php

                                                    echo htmlspecialchars(
                                                        $row['department_name']
                                                    );

                                                    ?>

                                                </div>

                                            </div>


                                            <!-- SUBMITTED DATE -->

                                            <div class="col-md-4">

                                                <div class="detail-label">

                                                    Submitted Date

                                                </div>


                                                <div class="detail-value">

                                                    <?php

                                                    echo date(
                                                        "d-m-Y h:i A",
                                                        strtotime(
                                                            $row['created_at']
                                                        )
                                                    );

                                                    ?>

                                                </div>

                                            </div>


                                            <!-- LAST UPDATED -->

                                            <div class="col-md-4">

                                                <div class="detail-label">

                                                    Last Updated

                                                </div>

                                                <div class="detail-value">


                                                    <?php

                                                    if (
                                                        !empty(
                                                            $row['updated_at']
                                                        )
                                                    ) {

                                                        echo date(
                                                            "d-m-Y h:i A",
                                                            strtotime(
                                                                $row['updated_at']
                                                            )
                                                        );

                                                    } else {

                                                        echo "Not Updated";

                                                    }

                                                    ?>


                                                </div>

                                            </div>


                                            <!-- SUBJECT -->

                                            <div class="col-12">

                                                <div class="detail-label">

                                                    Subject

                                                </div>


                                                <div class="detail-box">

                                                    <?php

                                                    echo htmlspecialchars(
                                                        $row['subject']
                                                    );

                                                    ?>

                                                </div>

                                            </div>


                                            <!-- DESCRIPTION -->

                                            <div class="col-12">

                                                <div class="detail-label">

                                                    Description

                                                </div>


                                                <div
                                                    class="detail-box description-box">

                                                    <?php

                                                    echo htmlspecialchars(
                                                        $row['description']
                                                    );

                                                    ?>

                                                </div>

                                            </div>


                                            <!-- STAFF REPLY -->

                                            <div class="col-12">

                                                <div class="detail-label">

                                                    Staff Reply

                                                </div>


                                                <?php if (!empty($row['reply'])) { ?>


                                                    <div class="reply-box">

                                                        <?php

                                                        echo htmlspecialchars(
                                                            $row['reply']
                                                        );

                                                        ?>

                                                    </div>


                                                <?php } else { ?>


                                                    <div class="detail-box">

                                                        No reply yet.

                                                    </div>


                                                <?php } ?>


                                            </div>


                                        </div>

                                    </div>


                                    <!-- MODAL FOOTER -->

                                    <div class="modal-footer">


                                        <!-- GENERATE PDF -->

                                        <a
                                            href="generate_query_pdf.php?id=<?php echo $row['id']; ?>"
                                            target="_blank"
                                            class="generate-pdf-modal">

                                            <i class="bi bi-file-earmark-pdf-fill"></i>

                                            Generate PDF

                                        </a>


                                        <!-- RESTORE -->

                                        <a
                                            href="restore_query.php?id=<?php echo $row['id']; ?>"
                                            class="btn btn-success"
                                            onclick="return confirm('Are you sure you want to restore this query?');">

                                            <i class="bi bi-arrow-counterclockwise"></i>

                                            Restore

                                        </a>


                                        <!-- CLOSE -->

                                        <button
                                            type="button"
                                            class="btn btn-secondary"
                                            data-bs-dismiss="modal">

                                            Close

                                        </button>


                                    </div>


                                </div>

                            </div>

                        </div>


                    <?php } ?>


                    </tbody>


                </table>


            </div>


        <?php } else { ?>


            <!-- =========================
                 EMPTY STATE
            ========================= -->

            <div class="empty-state">


                <i class="bi bi-archive"></i>


                <h5>

                    No Archived Queries

                </h5>


                <p>

                    You have not archived any resolved or closed queries yet.

                </p>


                <a
                    href="view_queries.php"
                    class="back-btn">

                    <i class="bi bi-arrow-left"></i>

                    Back to My Queries

                </a>


            </div>


        <?php } ?>


    </div>


</div>


<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js">
</script>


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