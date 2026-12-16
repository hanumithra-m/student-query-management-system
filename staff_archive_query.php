<?php

session_start();

include("config/db.php");


/* =========================
   STAFF LOGIN CHECK
========================= */

if (
    !isset($_SESSION['staff_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] != "staff"
) {
    header("Location: login.php");
    exit();
}


$staff_id = $_SESSION['staff_id'];

$responsible_department =
    $_SESSION['responsible_department'] ?? "";


/* =========================
   CHECK QUERY ID
========================= */

if (
    !isset($_GET['id']) ||
    !is_numeric($_GET['id'])
) {
    header("Location: staff_queries.php");
    exit();
}


$query_id = (int) $_GET['id'];


/* =========================
   GET DEPARTMENT ID
========================= */

$department_sql = "
    SELECT id
    FROM departments
    WHERE department_name = ?
    LIMIT 1
";

$department_stmt =
    mysqli_prepare(
        $conn,
        $department_sql
    );

if (!$department_stmt) {
    die("Database error.");
}

mysqli_stmt_bind_param(
    $department_stmt,
    "s",
    $responsible_department
);

mysqli_stmt_execute(
    $department_stmt
);

$department_result =
    mysqli_stmt_get_result(
        $department_stmt
    );

if (
    mysqli_num_rows(
        $department_result
    ) == 0
) {
    mysqli_stmt_close(
        $department_stmt
    );

    die("Responsible department not found.");
}

$department =
    mysqli_fetch_assoc(
        $department_result
    );

$department_id =
    (int) $department['id'];

mysqli_stmt_close(
    $department_stmt
);


/* =========================
   CHECK QUERY
   - Same department
   - Active query
   - Resolved / Closed only
========================= */

$check_sql = "
    SELECT
        id,
        status,
        is_archived
    FROM queries
    WHERE id = ?
    AND department_id = ?
    AND is_archived = 0
    LIMIT 1
";

$check_stmt =
    mysqli_prepare(
        $conn,
        $check_sql
    );

if (!$check_stmt) {
    die("Database error.");
}

mysqli_stmt_bind_param(
    $check_stmt,
    "ii",
    $query_id,
    $department_id
);

mysqli_stmt_execute(
    $check_stmt
);

$check_result =
    mysqli_stmt_get_result(
        $check_stmt
    );


if (
    mysqli_num_rows(
        $check_result
    ) == 0
) {
    mysqli_stmt_close(
        $check_stmt
    );

    header(
        "Location: staff_queries.php"
    );
    exit();
}


$query =
    mysqli_fetch_assoc(
        $check_result
    );

mysqli_stmt_close(
    $check_stmt
);


/* =========================
   ONLY RESOLVED / CLOSED
   CAN BE ARCHIVED
========================= */

$status =
    strtolower(
        trim(
            $query['status']
        )
    );

if (
    $status != "resolved" &&
    $status != "closed"
) {
    header(
        "Location: staff_queries.php"
    );
    exit();
}


/* =========================
   ARCHIVE QUERY
========================= */

$archive_sql = "
    UPDATE queries
    SET is_archived = 1
    WHERE id = ?
    AND department_id = ?
    AND is_archived = 0
";

$archive_stmt =
    mysqli_prepare(
        $conn,
        $archive_sql
    );

if (!$archive_stmt) {
    die("Database error.");
}

mysqli_stmt_bind_param(
    $archive_stmt,
    "ii",
    $query_id,
    $department_id
);

mysqli_stmt_execute(
    $archive_stmt
);

$affected_rows =
    mysqli_stmt_affected_rows(
        $archive_stmt
    );

mysqli_stmt_close(
    $archive_stmt
);


/* =========================
   REDIRECT
========================= */

if ($affected_rows > 0) {

    header(
        "Location: staff_queries.php?success=3"
    );
    exit();

} else {

    header(
        "Location: staff_queries.php"
    );
    exit();

}

?>
