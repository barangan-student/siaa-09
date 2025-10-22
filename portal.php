<?php
require_once 'auth.php';

// This is the portal for standard users.
// Block access if the user is not logged in.
if (!$rbac->isLoggedIn()) {
    header('Location: login.php');
    exit();
}

// If an Admin accidentally lands here, redirect them to their correct dashboard.
if ($rbac->isUserInGroup('Admin')) {
    header('Location: dashboard.php');
    exit();
}

// Fetch all possible apps to dynamically build the menu
$allApps = $rbac->getAllApps();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>User Portal</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <div style="display: flex; justify-content: space-between; align-items: center;">
        <h1>Welcome, <?= htmlspecialchars($rbac->getCurrentUsername()) ?>!</h1>
        <a href="logout.php">Logout</a>
    </div>

    <h2>Your Available Applications</h2>
    <p>You have access to the following pages based on your assigned role.</p>
    
    <nav>
        <?php
            $accessibleAppCount = 0;
            // Loop through all registered apps
            foreach ($allApps as $app) {
                // Check if the current user has permission for this app
                if ($rbac->canAccess($app['app_name'])) {
                    $accessibleAppCount++;
                    // Create a user-friendly link text from the app name
                    $linkText = ucwords(str_replace('-', ' ', $app['app_name']));
                    // Use the app's configured URL when present; otherwise construct the conventional file path
                    $url = !empty($app['url']) ? $app['url'] : "apps/app_" . str_replace('-', '_', $app['app_name']) . ".php";
                    // If the URL looks external (starts with http), open in a new tab
                    $target = (strpos($url, 'http') === 0) ? ' target="_blank" rel="noopener"' : '';
                    echo "<a href='" . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . "'{$target}>" . htmlspecialchars($linkText, ENT_QUOTES, 'UTF-8') . "</a> ";
                }
            }

            if ($accessibleAppCount === 0) {
                echo "<p>You have not been assigned access to any applications. Please contact an administrator.</p>";
            }
        ?>
    </nav>
</div>
</body>
</html>