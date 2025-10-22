<?php
require_once '../auth.php';

// This is the "lock". It checks for the 'view-homework' permission.
// If the user is not in a group with this permission, they are blocked.
if (!$rbac->canAccess('view-homework')) {
    header('Location: ../access_denied.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Homework Assignments</title>
    <link rel="stylesheet" href="../style.css"> 
</head>
<body>
<div class="container">
    <div style="display: flex; justify-content: space-between; align-items: center;">
        <h1>Homework Assignments</h1>
        <nav>
            <a href="../portal.php">Back to Portal</a>
            <a href="../logout.php">Logout</a>
        </nav>
    </div>

    <p>This page is visible to users with 'view-homework' permission (e.g., Teachers and Students).</p>
    
    <h2>This Week's Assignments</h2>
    <ul>
        <li><strong>Math:</strong> Complete exercises 1-15 on page 45. Due Friday.</li>
        <li><strong>History:</strong> Read Chapter 3 and prepare a one-page summary. Due Wednesday.</li>
        <li><strong>Science:</strong> Finish the lab report for the frog dissection. Due Monday.</li>
    </ul>
</div>
</body>
</html>