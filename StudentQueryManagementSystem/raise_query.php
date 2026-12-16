<?php
session_start();
include("config/db.php");

if (!isset($_SESSION['email'])) {
    header("Location: login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Raise Query - Student Query Management System</title>

    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f5f7fb;
            color: #222;
        }

        /* HEADER */
        .header {
            height: 60px;
            background: #142238;
            color: white;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 25px;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 17px;
            font-weight: bold;
        }

        .logo i {
            font-size: 22px;
        }

        .profile-icon {
            font-size: 18px;
        }

        /* LAYOUT */
        .main-container {
            display: flex;
            min-height: calc(100vh - 60px);
        }

        /* SIDEBAR */
        .sidebar {
            width: 220px;
            background: #1b2d45;
            color: white;
            padding-top: 15px;
        }

        .sidebar a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 13px 20px;
            color: white;
            text-decoration: none;
            font-size: 14px;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #1674d1;
        }

        .sidebar i {
            width: 18px;
        }

        /* CONTENT */
        .content {
            flex: 1;
            padding: 35px;
        }

        .query-card {
            background: white;
            max-width: 850px;
            margin: auto;
            padding: 28px 35px;
            border-radius: 5px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        }

        .query-card h2 {
            font-size: 22px;
            margin-bottom: 25px;
            color: #222;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 8px;
        }

        .form-group select,
        .form-group input,
        .form-group textarea {
            width: 100%;
            border: 1px solid #d7dce2;
            border-radius: 4px;
            padding: 11px 12px;
            font-size: 14px;
            outline: none;
            background: white;
        }

        .form-group select:focus,
        .form-group input:focus,
        .form-group textarea:focus {
            border-color: #1674d1;
        }

        .form-group textarea {
            height: 120px;
            resize: vertical;
        }

        .file-box {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .file-box input {
            padding: 8px;
        }

        .submit-btn {
            background: #176dcc;
            color: white;
            border: none;
            padding: 11px 24px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            font-weight: bold;
        }

        .submit-btn:hover {
            background: #0d5cad;
        }

        /* RESPONSIVE */
        @media (max-width: 768px) {

            .header {
                padding: 0 15px;
            }

            .logo {
                font-size: 14px;
            }

            .main-container {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
                padding: 0;
            }

            .sidebar a {
                display: inline-flex;
                padding: 12px 10px;
                font-size: 12px;
            }

            .content {
                padding: 20px 15px;
            }

            .query-card {
                padding: 22px;
            }
        }

        @media (max-width: 480px) {

            .sidebar {
                overflow-x: auto;
                white-space: nowrap;
            }

            .sidebar a {
                padding: 12px 8px;
            }

            .content {
                padding: 15px 10px;
            }

            .query-card {
                padding: 18px;
            }

            .query-card h2 {
                font-size: 19px;
            }
        }
    </style>
</head>

<body>

    <!-- HEADER -->
    <div class="header">

        <div class="logo">
            <i class="fa-solid fa-graduation-cap"></i>
            <span>Student Query Management System</span>
        </div>

        <div class="profile-icon">
            <i class="fa-regular fa-user"></i>
        </div>

    </div>


    <div class="main-container">

        <!-- SIDEBAR -->
        <div class="sidebar">

            <a href="student_dashboard.php">
                <i class="fa-solid fa-house"></i>
                Dashboard
            </a>

            <a href="raise_query.php" class="active">
                <i class="fa-regular fa-square-plus"></i>
                Raise Query
            </a>

            <a href="my_queries.php">
                <i class="fa-regular fa-file-lines"></i>
                My Queries
            </a>

            <a href="profile.php">
                <i class="fa-regular fa-user"></i>
                Profile
            </a>

            <a href="change_password.php">
                <i class="fa-solid fa-key"></i>
                Change Password
            </a>

            <a href="logout.php">
                <i class="fa-solid fa-right-from-bracket"></i>
                Logout
            </a>

        </div>


        <!-- MAIN CONTENT -->
        <div class="content">

            <div class="query-card">

                <h2>Raise New Query</h2>

                <form action="submit_query.php" method="POST"
                    enctype="multipart/form-data">

                    <!-- CATEGORY -->
                    <div class="form-group">

                        <label>Category</label>

                        <select name="category" id="category" required>

                            <option value="">Select Category</option>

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

                            <option value="Other">
                                Other
                            </option>

                        </select>

                    </div>


                    <!-- DEPARTMENT -->
                    <div class="form-group">

                        <label>Department</label>

                        <select name="department" id="department" required>

                            <option value="">
                                Select Department
                            </option>

                            <option value="Academic Department">
                                Academic Department
                            </option>

                            <option value="Examination Department">
                                Examination Department
                            </option>

                            <option value="Accounts Department">
                                Accounts Department
                            </option>

                            <option value="Library Department">
                                Library Department
                            </option>

                            <option value="Hostel Department">
                                Hostel Department
                            </option>

                            <option value="Transport Department">
                                Transport Department
                            </option>

                            <option value="IT Support Department">
                                IT Support Department
                            </option>

                            <option value="Administration Department">
                                Administration Department
                            </option>

                            <option value="Scholarship Department">
                                Scholarship Department
                            </option>

                            <option value="Placement Department">
                                Placement Department
                            </option>

                        </select>

                    </div>


                    <!-- SUBJECT -->
                    <div class="form-group">

                        <label>Subject</label>

                        <input type="text"
                            name="subject"
                            placeholder="Enter subject"
                            required>

                    </div>


                    <!-- DESCRIPTION -->
                    <div class="form-group">

                        <label>Description</label>

                        <textarea
                            name="description"
                            placeholder="Enter your query in detail..."
                            required></textarea>

                    </div>


                    <!-- ATTACHMENT -->
                    <div class="form-group">

                        <label>Attachment (Optional)</label>

                        <div class="file-box">

                            <input type="file"
                                name="attachment">

                        </div>

                    </div>


                    <!-- SUBMIT -->
                    <button type="submit"
                        name="submit"
                        class="submit-btn">

                        Submit Query

                    </button>

                </form>

            </div>

        </div>

    </div>

</body>

</html>