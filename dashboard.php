<?php
require_once 'auth.php';
if (!$rbac->isLoggedIn() || !$rbac->isUserInGroup('Admin')) {
    header('Location: access_denied.php');
    exit();
}
$users = $rbac->getAllUsers();
$groups = $rbac->getAllGroups();
$apps = $rbac->getAllApps();
$currentUserId = $rbac->getCurrentUserId();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <div style="display: flex; justify-content: space-between; align-items: center;">
        <h1>Admin Dashboard</h1>
        <a href="logout.php">Logout</a>
    </div>
    <div id="ajax-message-container"></div>

    <h2>User Management</h2>
    <form method="post" class="form-inline ajax-form" id="create-user-form">
        <input type="hidden" name="action" value="create_user">
        <div><label for="username">Username:</label><input type="text" id="username" name="username" required></div>
        <div><label for="password">Password:</label><input type="password" id="password" name="password" required></div>
        <button type="submit">Create User</button>
    </form>
    <h3>Existing Users</h3>
    <table>
        <thead><tr><th>Username</th><th>Assign Groups</th><th>Actions</th></tr></thead>
        <tbody id="users-table-body">
            <?php foreach($users as $user): ?>
            <tr id="user-row-<?= $user['id'] ?>">
                <td><?= htmlspecialchars($user['username']) ?></td>
                <td>
                    <form method="post" class="ajax-form">
                        <input type="hidden" name="action" value="update_user_groups"><input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                        <div class="user-groups-checkboxes">
                        <?php $userGroups = $rbac->getUserGroups($user['id']); foreach($groups as $group): ?>
                            <label><input type="checkbox" name="groups[]" value="<?= $group['id'] ?>" <?= in_array($group['id'], $userGroups) ? 'checked' : '' ?>> <?= htmlspecialchars($group['group_name']) ?></label>
                        <?php endforeach; ?>
                        </div><button type="submit">Update</button>
                    </form>
                </td>
                <td>
                    <form method="post" class="ajax-form" data-confirm="Are you sure you want to permanently delete this user?">
                        <input type="hidden" name="action" value="delete_user"><input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                        <button type="submit" class="delete-btn" <?= ($user['id'] == $currentUserId || $user['id'] == 1) ? 'disabled' : '' ?>>Delete</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <hr style="margin: 30px 0;">

    <h2>Group & Permission Management</h2>
    <form method="post" class="form-inline ajax-form" id="create-group-form">
        <input type="hidden" name="action" value="create_group">
        <div><label for="group_name">Group Name:</label><input type="text" id="group_name" name="group_name" required></div>
        <button type="submit">Create Group</button>
    </form>
    <h3>Existing Groups</h3>
    <table>
        <thead><tr><th>Group Name</th><th>Assign App Permissions</th></tr></thead>
        <tbody id="groups-table-body">
            <?php foreach($groups as $group): ?>
            <tr id="group-row-<?= $group['id'] ?>">
                <td><?= htmlspecialchars($group['group_name']) ?></td>
                <td>
                    <form method="post" class="ajax-form">
                        <input type="hidden" name="action" value="update_group_permissions"><input type="hidden" name="group_id" value="<?= $group['id'] ?>">
                        <div class="group-permissions-checkboxes">
                        <?php $groupPermissions = $rbac->getGroupPermissions($group['id']); foreach($apps as $app): ?>
                            <label data-app-id="<?= $app['id'] ?>"><input type="checkbox" name="apps[]" value="<?= $app['id'] ?>" <?= in_array($app['id'], $groupPermissions) ? 'checked' : '' ?>> <?= htmlspecialchars($app['app_name']) ?></label>
                        <?php endforeach; ?>
                        </div><button type="submit">Update</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <hr style="margin: 30px 0;">
    
    <h2>App Management</h2>
    <form method="post" class="form-inline ajax-form" id="create-app-form">
        <input type="hidden" name="action" value="create_app">
        <div><label for="app_name">App Name (Identifier):</label><input type="text" id="app_name" name="app_name" required></div>
        <div><label for="description">Description:</label><input type="text" id="description" name="description"></div>
        <button type="submit">Register App</button>
    </form>
    <h3>Registered Apps</h3>
    <table>
        <thead><tr><th>App Name</th><th>Description</th><th>Actions</th></tr></thead>
        <tbody id="apps-table-body">
            <?php foreach($apps as $app): ?>
            <tr id="app-row-<?= $app['id'] ?>">
                <td><?= htmlspecialchars($app['app_name']) ?></td>
                <td><?= htmlspecialchars($app['description']) ?></td>
                <td>
                    <form method="post" class="ajax-form" data-confirm="Are you sure? This will remove the permission from all groups.">
                        <input type="hidden" name="action" value="delete_app"><input type="hidden" name="app_id" value="<?= $app['id'] ?>">
                        <button type="submit" class="delete-btn" <?= ($app['id'] == 1) ? 'disabled' : '' ?>>Delete</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const messageContainer = document.getElementById('ajax-message-container');

    function showMessage(message, status) {
        const messageDiv = document.createElement('div');
        messageDiv.className = `message ${status}`;
        messageDiv.textContent = message;
        messageContainer.innerHTML = '';
        messageContainer.appendChild(messageDiv);
        setTimeout(() => {
            messageDiv.style.transition = 'opacity 0.5s';
            messageDiv.style.opacity = '0';
            setTimeout(() => messageDiv.remove(), 500);
        }, 3000);
    }

    function addNewAppToUI(app) {
        const appsTableBody = document.getElementById('apps-table-body');
        const newRowHTML = `<tr id="app-row-${app.id}"><td>${app.name}</td><td>${app.description}</td><td><form method="post" class="ajax-form" data-confirm="Are you sure? This will remove the permission from all groups."><input type="hidden" name="action" value="delete_app"><input type="hidden" name="app_id" value="${app.id}"><button type="submit" class="delete-btn">Delete</button></form></td></tr>`;
        appsTableBody.insertAdjacentHTML('beforeend', newRowHTML);
        const permissionForms = document.querySelectorAll('.group-permissions-checkboxes');
        permissionForms.forEach(formDiv => {
            formDiv.insertAdjacentHTML('beforeend', ` <label data-app-id="${app.id}"><input type="checkbox" name="apps[]" value="${app.id}"> ${app.name}</label>`);
        });
    }

    function addNewGroupToUI(group) {
        const groupsTableBody = document.getElementById('groups-table-body');
        const apps = <?php echo json_encode($apps); ?>;
        let appCheckboxesHTML = '';
        apps.forEach(app => { appCheckboxesHTML += `<label data-app-id="${app.id}"><input type="checkbox" name="apps[]" value="${app.id}"> ${app.app_name}</label> `; });
        const newRowHTML = `<tr id="group-row-${group.id}"><td>${group.name}</td><td><form method="post" class="ajax-form"><input type="hidden" name="action" value="update_group_permissions"><input type="hidden" name="group_id" value="${group.id}"><div class="group-permissions-checkboxes">${appCheckboxesHTML}</div><button type="submit">Update</button></form></td></tr>`;
        groupsTableBody.insertAdjacentHTML('beforeend', newRowHTML);
        const userForms = document.querySelectorAll('.user-groups-checkboxes');
        userForms.forEach(formDiv => {
            formDiv.insertAdjacentHTML('beforeend', ` <label><input type="checkbox" name="groups[]" value="${group.id}"> ${group.name}</label>`);
        });
    }
    
    function addNewUserToUI(user) {
        const usersTableBody = document.getElementById('users-table-body');
        const groups = <?php echo json_encode($groups); ?>;
        let groupCheckboxesHTML = '';
        groups.forEach(group => { groupCheckboxesHTML += `<label><input type="checkbox" name="groups[]" value="${group.id}"> ${group.group_name}</label> `; });
        const newRowHTML = `<tr id="user-row-${user.id}"><td>${user.username}</td><td><form method="post" class="ajax-form"><input type="hidden" name="action" value="update_user_groups"><input type="hidden" name="user_id" value="${user.id}"><div class="user-groups-checkboxes">${groupCheckboxesHTML}</div><button type="submit">Update</button></form></td><td><form method="post" class="ajax-form" data-confirm="Are you sure you want to permanently delete this user?"><input type="hidden" name="action" value="delete_user"><input type="hidden" name="user_id" value="${user.id}"><button type="submit" class="delete-btn">Delete</button></form></td></tr>`;
        usersTableBody.insertAdjacentHTML('beforeend', newRowHTML);
    }

    document.body.addEventListener('submit', function(event) {
        if (!event.target.classList.contains('ajax-form')) return;
        event.preventDefault();
        const form = event.target;
        const formData = new FormData(form);
        const action = formData.get('action');
        const confirmMessage = form.dataset.confirm;
        if (confirmMessage && !confirm(confirmMessage)) return;

        fetch('api.php', { method: 'POST', body: formData })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                showMessage(data.message, 'success');
                if(form.id && form.id.startsWith('create-')) form.reset();

                if (action === 'create_app' && data.newApp) addNewAppToUI(data.newApp);
                if (action === 'create_group' && data.newGroup) addNewGroupToUI(data.newGroup);
                if (action === 'create_user' && data.newUser) addNewUserToUI(data.newUser);
                if (action === 'delete_user' && data.deletedUserId) document.getElementById(`user-row-${data.deletedUserId}`).remove();
                if (action === 'delete_app' && data.deletedAppId) {
                    document.getElementById(`app-row-${data.deletedAppId}`).remove();
                    document.querySelectorAll(`label[data-app-id="${data.deletedAppId}"]`).forEach(el => el.remove());
                }
            } else { showMessage(data.message, 'error'); }
        })
        .catch(error => { console.error('Error:', error); showMessage('A network error occurred.', 'error'); });
    });
});
</script>
</body>
</html>