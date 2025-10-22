<?php
require_once 'auth.php';

header('Content-Type: application/json');
$response = ['status' => 'error', 'message' => 'Invalid Request'];

if (!$rbac->isLoggedIn() || !$rbac->isUserInGroup('Admin')) {
    $response['message'] = 'Authentication Failed.';
    echo json_encode($response);
    exit();
}

$action = $_POST['action'] ?? null;

switch ($action) {
    case 'update_user_groups':
        $userId = $_POST['user_id'] ?? 0;
        if ($userId > 0) {
            $assignedGroups = $_POST['groups'] ?? [];
            foreach ($rbac->getAllGroups() as $group) {
                if (in_array($group['id'], $assignedGroups)) $rbac->assignUserToGroup($userId, $group['id']);
                else $rbac->removeUserFromGroup($userId, $group['id']);
            }
            $response = ['status' => 'success', 'message' => 'User groups updated successfully!'];
        }
        break;

    case 'create_user':
        $username = $_POST['username']; $password = $_POST['password'];
        if ($rbac->registerUser($username, $password)) {
            $newUserId = $rbac->pdo->lastInsertId();
            $response = ['status' => 'success', 'message' => 'User created.', 'newUser' => ['id' => $newUserId, 'username' => $username]];
        } else { $response['message'] = 'Error: Username may already exist.'; }
        break;

    case 'delete_user':
        $userId = $_POST['user_id'] ?? 0;
        if ($userId == $rbac->getCurrentUserId()) { $response['message'] = 'Error: Cannot delete your own account.'; } 
        elseif ($rbac->deleteUser($userId)) { $response = ['status' => 'success', 'message' => 'User deleted.', 'deletedUserId' => $userId]; } 
        else { $response['message'] = 'Error: Primary admin (ID 1) cannot be deleted.'; }
        break;

    case 'create_group':
        $groupName = $_POST['group_name'];
        if ($rbac->createGroup($groupName)) {
            $newGroupId = $rbac->pdo->lastInsertId();
            $response = ['status' => 'success', 'message' => 'Group created.', 'newGroup' => ['id' => $newGroupId, 'name' => $groupName]];
        } else { $response['message'] = 'Error: Group may already exist.'; }
        break;
        
    case 'update_group_permissions':
        $groupId = $_POST['group_id'] ?? 0;
        if($groupId > 0) {
            $assignedApps = $_POST['apps'] ?? [];
            foreach ($rbac->getAllApps() as $app) {
                if (in_array($app['id'], $assignedApps)) $rbac->grantPermission($groupId, $app['id']);
                else $rbac->revokePermission($groupId, $app['id']);
            }
            $response = ['status' => 'success', 'message' => 'Group permissions updated.'];
        }
        break;

    case 'create_app':
        $appName = $_POST['app_name']; $description = $_POST['description']; $url = $_POST['url'] ?? '';
        if ($rbac->createApp($appName, $description, $url)) {
            $newAppId = $rbac->pdo->lastInsertId();
            $response = ['status' => 'success', 'message' => 'App registered.', 'newApp' => ['id' => $newAppId, 'name' => $appName, 'description' => $description, 'url' => $url]];
        } else { $response['message'] = 'Error: App name may already exist.'; }
        break;

    case 'delete_app':
        $appId = $_POST['app_id'] ?? 0;
        if ($rbac->deleteApp($appId)) {
            $response = ['status' => 'success', 'message' => 'App deleted successfully.', 'deletedAppId' => $appId];
        } else { $response['message'] = 'Error: Could not delete app. The admin-panel cannot be deleted.'; }
        break;
}

echo json_encode($response);
exit();