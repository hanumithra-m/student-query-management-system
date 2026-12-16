<?php

session_start();

if (
    !isset($_SESSION['admin_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] != "admin"
) {
    header("Location: admin_login.php");
    exit();
}

include("../config/db.php");

/*
|--------------------------------------------------------------------------
| FPDF Library
|--------------------------------------------------------------------------
| If your existing generate_query_pdf.php uses a different FPDF path,
| use that same path here.
|--------------------------------------------------------------------------
*/

require_once("../fpdf/fpdf.php");


/*
|--------------------------------------------------------------------------
| Get Overall Counts
|--------------------------------------------------------------------------
*/

function getCount($conn, $sql)
{
    $result = mysqli_query($conn, $sql);

    if ($result) {

        $row = mysqli_fetch_assoc($result);

        return (int)$row['total'];
    }

    return 0;
}


$total_students = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM students"
);


$total_staff = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM staff"
);


$total_queries = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM queries"
);


$pending_queries = getCount(
    $conn,
    "SELECT COUNT(*) AS total
     FROM queries
     WHERE LOWER(status) = 'pending'"
);


$in_progress_queries = getCount(
    $conn,
    "SELECT COUNT(*) AS total
     FROM queries
     WHERE LOWER(status) = 'in progress'"
);


$resolved_queries = getCount(
    $conn,
    "SELECT COUNT(*) AS total
     FROM queries
     WHERE LOWER(status) = 'resolved'"
);


$closed_queries = getCount(
    $conn,
    "SELECT COUNT(*) AS total
     FROM queries
     WHERE LOWER(status) = 'closed'"
);


$archived_queries = getCount(
    $conn,
    "SELECT COUNT(*) AS total
     FROM queries
     WHERE is_archived = 1"
);


/*
|--------------------------------------------------------------------------
| Department-wise Data
|--------------------------------------------------------------------------
*/

$department_sql = "
    SELECT
        d.department_name,
        COUNT(q.id) AS total_queries
    FROM departments d
    LEFT JOIN queries q
        ON q.department_id = d.id
    GROUP BY d.id, d.department_name
    ORDER BY total_queries DESC,
             d.department_name ASC
";

$department_result = mysqli_query(
    $conn,
    $department_sql
);


/*
|--------------------------------------------------------------------------
| Category-wise Data
|--------------------------------------------------------------------------
*/

$category_sql = "
    SELECT
        c.category_name,
        COUNT(q.id) AS total_queries
    FROM categories c
    LEFT JOIN queries q
        ON q.category_id = c.id
    GROUP BY c.id, c.category_name
    ORDER BY total_queries DESC,
             c.category_name ASC
";

$category_result = mysqli_query(
    $conn,
    $category_sql
);


/*
|--------------------------------------------------------------------------
| Create PDF
|--------------------------------------------------------------------------
*/

$pdf = new FPDF(
    'P',
    'mm',
    'A4'
);

$pdf->SetAutoPageBreak(
    true,
    15
);

$pdf->AddPage();


/*
|--------------------------------------------------------------------------
| Title
|--------------------------------------------------------------------------
*/

$pdf->SetFont(
    'Arial',
    'B',
    18
);

$pdf->Cell(
    0,
    10,
    'Student Query Management System',
    0,
    1,
    'C'
);


$pdf->SetFont(
    'Arial',
    'B',
    15
);

$pdf->Cell(
    0,
    9,
    'Admin System Report',
    0,
    1,
    'C'
);


$pdf->Ln(5);


/*
|--------------------------------------------------------------------------
| Generated Date
|--------------------------------------------------------------------------
*/

$pdf->SetFont(
    'Arial',
    '',
    10
);

$pdf->Cell(
    0,
    7,
    'Generated Date: ' . date('d-m-Y h:i A'),
    0,
    1,
    'R'
);


$pdf->Ln(5);


/*
|--------------------------------------------------------------------------
| Overall Summary
|--------------------------------------------------------------------------
*/

$pdf->SetFont(
    'Arial',
    'B',
    13
);

$pdf->Cell(
    0,
    8,
    'Overall Summary',
    0,
    1
);


$pdf->SetFont(
    'Arial',
    '',
    11
);


/*
|--------------------------------------------------------------------------
| Summary Table Header
|--------------------------------------------------------------------------
*/

$pdf->SetFillColor(
    7,
    27,
    58
);

$pdf->SetTextColor(
    255,
    255,
    255
);

$pdf->Cell(
    100,
    9,
    'Report Item',
    1,
    0,
    'L',
    true
);

$pdf->Cell(
    80,
    9,
    'Count',
    1,
    1,
    'C',
    true
);


$pdf->SetTextColor(
    0,
    0,
    0
);


/*
|--------------------------------------------------------------------------
| Summary Rows
|--------------------------------------------------------------------------
*/

$summary = [

    'Total Students' => $total_students,

    'Total Staff' => $total_staff,

    'Total Queries' => $total_queries,

    'Pending Queries' => $pending_queries,

    'In Progress Queries' => $in_progress_queries,

    'Resolved Queries' => $resolved_queries,

    'Closed Queries' => $closed_queries,

    'Archived Queries' => $archived_queries

];


foreach ($summary as $label => $count) {

    $pdf->Cell(
        100,
        8,
        $label,
        1,
        0,
        'L'
    );

    $pdf->Cell(
        80,
        8,
        $count,
        1,
        1,
        'C'
    );
}


$pdf->Ln(8);


/*
|--------------------------------------------------------------------------
| Department-wise Report
|--------------------------------------------------------------------------
*/

$pdf->SetFont(
    'Arial',
    'B',
    13
);

$pdf->Cell(
    0,
    8,
    'Department-wise Query Report',
    0,
    1
);


$pdf->SetFont(
    'Arial',
    '',
    10
);


$pdf->SetFillColor(
    7,
    27,
    58
);

$pdf->SetTextColor(
    255,
    255,
    255
);


$pdf->Cell(
    125,
    9,
    'Department',
    1,
    0,
    'L',
    true
);

$pdf->Cell(
    55,
    9,
    'Total Queries',
    1,
    1,
    'C',
    true
);


$pdf->SetTextColor(
    0,
    0,
    0
);


if (
    $department_result &&
    mysqli_num_rows($department_result) > 0
) {

    while (
        $row = mysqli_fetch_assoc(
            $department_result
        )
    ) {

        $department_name =
            $row['department_name'];

        $total =
            $row['total_queries'];


        $pdf->Cell(
            125,
            8,
            $department_name,
            1,
            0,
            'L'
        );

        $pdf->Cell(
            55,
            8,
            $total,
            1,
            1,
            'C'
        );
    }

} else {

    $pdf->Cell(
        180,
        8,
        'No department data available.',
        1,
        1,
        'C'
    );
}


$pdf->Ln(8);


/*
|--------------------------------------------------------------------------
| Category-wise Report
|--------------------------------------------------------------------------
*/

$pdf->SetFont(
    'Arial',
    'B',
    13
);

$pdf->Cell(
    0,
    8,
    'Category-wise Query Report',
    0,
    1
);


$pdf->SetFont(
    'Arial',
    '',
    10
);


$pdf->SetFillColor(
    7,
    27,
    58
);

$pdf->SetTextColor(
    255,
    255,
    255
);


$pdf->Cell(
    125,
    9,
    'Category',
    1,
    0,
    'L',
    true
);

$pdf->Cell(
    55,
    9,
    'Total Queries',
    1,
    1,
    'C',
    true
);


$pdf->SetTextColor(
    0,
    0,
    0
);


if (
    $category_result &&
    mysqli_num_rows($category_result) > 0
) {

    while (
        $row = mysqli_fetch_assoc(
            $category_result
        )
    ) {

        $category_name =
            $row['category_name'];

        $total =
            $row['total_queries'];


        $pdf->Cell(
            125,
            8,
            $category_name,
            1,
            0,
            'L'
        );

        $pdf->Cell(
            55,
            8,
            $total,
            1,
            1,
            'C'
        );
    }

} else {

    $pdf->Cell(
        180,
        8,
        'No category data available.',
        1,
        1,
        'C'
    );
}


/*
|--------------------------------------------------------------------------
| Footer
|--------------------------------------------------------------------------
*/

$pdf->Ln(10);

$pdf->SetFont(
    'Arial',
    'I',
    9
);

$pdf->Cell(
    0,
    7,
    'Generated by Administrator',
    0,
    1,
    'C'
);


/*
|--------------------------------------------------------------------------
| Output PDF
|--------------------------------------------------------------------------
*/

$file_name =
    'admin_system_report_' .
    date('Ymd_His') .
    '.pdf';


$pdf->Output(
    'D',
    $file_name
);

exit();

?>