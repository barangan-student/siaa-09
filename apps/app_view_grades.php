<?php
require_once '../auth.php';

if (!$rbac->canAccess('view-grades')) {
    header('Location: ../access_denied.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student Grades</title>
    <!-- CORRECTED STYLESHEET PATH -->
    <link rel="stylesheet" href="../style.css"> 
</head>
<body>
<div class="container">
    <div style="display: flex; justify-content: space-between; align-items: center;">
        <h1>Student Grades</h1>
        <nav>
            <a href="../portal.php">Back to Portal</a>
            <a href="../logout.php">Logout</a>
        </nav>
    </div>

    <p>This page is only visible to users with 'view-grades' permission (e.g., Teachers).</p>
    
    <table>
        <thead>
            <tr>
                <th>Student Name</th>
                <th>Grade</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Alice Smith</td>
                <td><strong>95%</strong></td>
            </tr>
            <tr>
                <td>Bob Johnson</td>
                <td><strong>82%</strong></td>
            </tr>
            <tr>
                <td>Charlie Brown</td>
                <td><strong>88%</strong></td>
            </tr>
        </tbody>
    </table>
</div>
</body>
</html>