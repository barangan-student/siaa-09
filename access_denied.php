<?php require_once 'auth.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Access Denied</title>
    <link rel="stylesheet" href="admin/style.css">
</head>
<body>
<div class="container">
    <h1>403 - Access Denied</h1>
    <p>You do not have the required permissions to view this page.</p>
    <nav>
        <?php if ($rbac->isLoggedIn()): ?>
            <?php if ($rbac->isUserInGroup('Admin')): ?>
                <a href="dashboard.php">Return to Admin Dashboard</a>
            <?php else: ?>
                <a href="portal.php">Return to User Portal</a>
            <?php endif; ?>
        <?php else: ?>
            <a href="login.php">Login</a>
        <?php endif; ?>
    </nav>
</div>
</body>
</html>