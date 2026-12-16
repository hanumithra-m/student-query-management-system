<?php

session_start();

include("config/db.php");

/* ==============================
   STAFF LOGIN CHECK
============================== */

if (
    !isset($_SESSION['staff_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] != "staff"
) {
    header("Location: login.php");
    exit();
}

$staff_id = $_SESSION['staff_id'];

$responsible_department = $_SESSION['responsible_department'] ?? "";


/* ==============================
   CHECK QUERY ID
============================== */

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: staff_archived_queries.php");
    exit();
}

$query_id = intval($_GET['id']);


/* ==============================
   GET STAFF DEPARTMENT
============================== */

$department_sql = "
    SELECT id
    FROM departments
    WHERE department_name = ?
    LIMIT 1
";

$department_stmt = mysqli_prepare($conn, $department_sql);

if (!$department_stmt) {
    header("Location: staff_archived_queries.php");
    exit();
}

mysqli_stmt_bind_param(
    $department_stmt,
    "s",
    $responsible_department
);

mysqli_stmt_execute($department_stmt);

$department_result = mysqli_stmt_get_result($department_stmt);

if (mysqli_num_rows($department_result) == 0) {
    mysqli_stmt_close($department_stmt);
    header("Location: staff_archived_queries.php");
    exit();
}

$department = mysqli_fetch_assoc($department_result);

$department_id = $department['id'];

mysqli_stmt_close($department_stmt);


/* ==============================
   CHECK ARCHIVED QUERY
============================== */

$check_sql = "
    SELECT id, is_archived
    FROM queries
    WHERE id = ?
    AND department_id = ?
    AND is_archived = 1
    LIMIT 1
";

$check_stmt = mysqli_prepare($conn, $check_sql);

if (!$check_stmt) {
    header("Location: staff_archived_queries.php");
    exit();
}

mysqli_stmt_bind_param(
    $check_stmt,
    "ii",
    $query_id,
    $department_id
);

mysqli_stmt_execute($check_stmt);

$check_result = mysqli_stmt_get_result($check_stmt);

if (mysqli_num_rows($check_result) == 0) {
    mysqli_stmt_close($check_stmt);
    header("Location: staff_archived_queries.php");
    exit();
}

mysqli_stmt_close($check_stmt);


/* ==============================
   RESTORE QUERY
============================== */

$restore_sql = "
    UPDATE queries
    SET is_archived = 0
    WHERE id = ?
    AND department_id = ?
    AND is_archived = 1
";

$restore_stmt = mysqli_prepare($conn, $restore_sql);

if (!$restore_stmt) {
    header("Location: staff_archived_queries.php");
    exit();
}

mysqli_stmt_bind_param(
    $restore_stmt,
    "ii",
    $query_id,
    $department_id
);

if (mysqli_stmt_execute($restore_stmt)) {

    mysqli_stmt_close($restore_stmt);

    header("Location: staff_archived_queries.php?success=4");
    exit();
}

mysqli_stmt_close($restore_stmt);

header("Location: staff_archived_queries.php");
exit();

?>
