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


/* =========================
   CHECK QUERY ID
========================= */

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {

    header("Location: view_queries.php");
    exit();

}


$query_id = intval($_GET['id']);


/* =========================
   CHECK QUERY
   Only student's own
   Resolved / Closed query
========================= */

$check_sql = "
    SELECT id, status, is_archived
    FROM queries
    WHERE id = ?
    AND student_id = ?
    LIMIT 1
";


$check_stmt = mysqli_prepare($conn, $check_sql);

mysqli_stmt_bind_param(
    $check_stmt,
    "ii",
    $query_id,
    $student_id
);

mysqli_stmt_execute($check_stmt);

$check_result = mysqli_stmt_get_result($check_stmt);


if (mysqli_num_rows($check_result) == 0) {

    mysqli_stmt_close($check_stmt);

    header("Location: view_queries.php");
    exit();

}


$query = mysqli_fetch_assoc($check_result);

mysqli_stmt_close($check_stmt);


/* =========================
   ALREADY ARCHIVED
========================= */

if ((int)$query['is_archived'] === 1) {

    header("Location: view_queries.php");
    exit();

}


/* =========================
   ALLOW ONLY
   RESOLVED / CLOSED
========================= */

$status = strtolower(trim($query['status']));


if ($status !== "resolved" && $status !== "closed") {

    header("Location: view_queries.php");
    exit();

}


/* =========================
   ARCHIVE QUERY
========================= */

$archive_sql = "
    UPDATE queries
    SET is_archived = 1
    WHERE id = ?
    AND student_id = ?
    AND is_archived = 0
";


$archive_stmt = mysqli_prepare($conn, $archive_sql);

mysqli_stmt_bind_param(
    $archive_stmt,
    "ii",
    $query_id,
    $student_id
);


if (mysqli_stmt_execute($archive_stmt)) {

    mysqli_stmt_close($archive_stmt);

    header("Location: view_queries.php?success=3");
    exit();

}


mysqli_stmt_close($archive_stmt);

header("Location: view_queries.php");
exit();

?>