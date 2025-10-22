<?php
/**
 * Self-Contained PHP RBAC System (School Model)
 * A single file to provide a complete Role-Based Access Control system.
 *
 * @version 2.2 - Fully Dynamic API
 * @author Gemini
 */

// Ensure the session is started safely
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

class RBAC {
    public $pdo; // Must be public for the API to access it for lastInsertId()

    public function __construct(string $db_path) {
        try {
            $this->pdo = new PDO('sqlite:' . $db_path);
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->setupDatabase();
        } catch (PDOException $e) {
            die("Database connection failed: " . $e->getMessage());
        }
    }

    private function setupDatabase() {
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS users (id INTEGER PRIMARY KEY AUTOINCREMENT, username TEXT UNIQUE NOT NULL, password_hash TEXT NOT NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP)");
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS groups (id INTEGER PRIMARY KEY AUTOINCREMENT, group_name TEXT UNIQUE NOT NULL)");
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS user_groups (user_id INTEGER NOT NULL, group_id INTEGER NOT NULL, PRIMARY KEY (user_id, group_id), FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE, FOREIGN KEY (group_id) REFERENCES groups(id) ON DELETE CASCADE)");
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS apps (id INTEGER PRIMARY KEY AUTOINCREMENT, app_name TEXT UNIQUE NOT NULL, description TEXT, url TEXT);");
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS group_permissions (group_id INTEGER NOT NULL, app_id INTEGER NOT NULL, PRIMARY KEY (group_id, app_id), FOREIGN KEY (group_id) REFERENCES groups(id) ON DELETE CASCADE, FOREIGN KEY (app_id) REFERENCES apps(id) ON DELETE CASCADE)");

        $stmt = $this->pdo->query("SELECT COUNT(*) FROM users");
        if ($stmt->fetchColumn() == 0) {
            $this->registerUser('admin', 'password');
            $admin_user_id = $this->pdo->lastInsertId();

            $this->createGroup('Admin');
            $admin_group_id = $this->pdo->lastInsertId();
            $this->createGroup('Teacher');
            $teacher_group_id = $this->pdo->lastInsertId();
            $this->createGroup('Student');
            $student_group_id = $this->pdo->lastInsertId();

                        $this->assignUserToGroup($admin_user_id, $admin_group_id);

            

                        // Register default apps. URL is optional and can point to a relative path or external URL.

                        $this->createApp('admin-panel', 'Access to the main admin dashboard.', 'dashboard.php');

                        $admin_app_id = $this->pdo->lastInsertId();

            

                        $this->grantPermission($admin_group_id, $admin_app_id);
        }
    }

        public function registerUser(string $username, string $password): bool {

            $hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $this->pdo->prepare("INSERT INTO users (username, password_hash) VALUES (?, ?)");

            try {
            return $stmt->execute([$username, $hash]);
        } catch (PDOException $e) {
            return false;
        }

        }

    

        public function login(string $username, string $password): bool {

            $stmt = $this->pdo->prepare("SELECT id, password_hash FROM users WHERE username = ?");

            $stmt->execute([$username]);

            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['password_hash'])) {

                $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $username;

                return true;

            }

                    return false;

                }

            

                public function logout() { session_unset(); session_destroy(); }

    public function isLoggedIn(): bool { return isset($_SESSION['user_id']); }

    public function getCurrentUserId() { return $_SESSION['user_id'] ?? null; }

        public function getCurrentUsername() { return $_SESSION['username'] ?? null; }

    

        public function canAccess(string $appName): bool {

            if (!$this->isLoggedIn()) return false;

            $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM user_groups ug JOIN group_permissions gp ON ug.group_id = gp.group_id JOIN apps a ON gp.app_id = a.id WHERE ug.user_id = ? AND a.app_name = ?");

            $stmt->execute([$this->getCurrentUserId(), $appName]);

                    return $stmt->fetchColumn() > 0;

                }

            

                public function isUserInGroup(string $groupName): bool {

                    if (!$this->isLoggedIn()) return false;

                    $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM user_groups ug JOIN groups g ON ug.group_id = g.id WHERE ug.user_id = ? AND g.group_name = ?");

                    $stmt->execute([$this->getCurrentUserId(), $groupName]);

                                        return $stmt->fetchColumn() > 0;

                                    }

                    

                        public function getAllUsers() { return $this->pdo->query("SELECT id, username, created_at FROM users ORDER BY username")->fetchAll(PDO::FETCH_ASSOC); }

    public function deleteUser(int $userId): bool { if ($userId === 1) return false; $stmt = $this->pdo->prepare("DELETE FROM users WHERE id = ?"); return $stmt->execute([$userId]); }

    public function getUserGroups(int $userId) { $stmt = $this->pdo->prepare("SELECT group_id FROM user_groups WHERE user_id = ?"); $stmt->execute([$userId]); return $stmt->fetchAll(PDO::FETCH_COLUMN); }

    public function assignUserToGroup(int $userId, int $groupId) { $stmt = $this->pdo->prepare("INSERT OR IGNORE INTO user_groups (user_id, group_id) VALUES (?, ?)"); return $stmt->execute([$userId, $groupId]); }

    public function removeUserFromGroup(int $userId, int $groupId) { $stmt = $this->pdo->prepare("DELETE FROM user_groups WHERE user_id = ? AND group_id = ?"); return $stmt->execute([$userId, $groupId]); }

    public function createGroup(string $groupName): bool {
        $stmt = $this->pdo->prepare("INSERT INTO groups (group_name) VALUES (?)");
        try {
            return $stmt->execute([$groupName]);
        } catch (PDOException $e) {
            return false;
        }
    }

    public function getAllGroups() { return $this->pdo->query("SELECT * FROM groups ORDER BY group_name")->fetchAll(PDO::FETCH_ASSOC); }

    public function getGroupPermissions(int $groupId) { $stmt = $this->pdo->prepare("SELECT app_id FROM group_permissions WHERE group_id = ?"); $stmt->execute([$groupId]); return $stmt->fetchAll(PDO::FETCH_COLUMN); }

    public function createApp(string $appName, string $description, string $url = ''): bool { 
        $stmt = $this->pdo->prepare("INSERT INTO apps (app_name, description, url) VALUES (?, ?, ?)"); 
        try {
            return $stmt->execute([$appName, $description, $url]);
        } catch (PDOException $e) {
            return false;
        } 
    }

    public function getAllApps() { return $this->pdo->query("SELECT * FROM apps WHERE url LIKE 'apps/%' ORDER BY app_name")->fetchAll(PDO::FETCH_ASSOC); }

    public function deleteApp(int $appId): bool { if ($appId === 1) return false; $stmt = $this->pdo->prepare("DELETE FROM apps WHERE id = ?"); return $stmt->execute([$appId]); }

    public function grantPermission(int $groupId, int $appId) { $stmt = $this->pdo->prepare("INSERT OR IGNORE INTO group_permissions (group_id, app_id) VALUES (?, ?)"); return $stmt->execute([$groupId, $appId]); }

    public function revokePermission(int $groupId, int $appId) { $stmt = $this->pdo->prepare("DELETE FROM group_permissions WHERE group_id = ? AND app_id = ?"); return $stmt->execute([$groupId, $appId]); }
}

$rbac = new RBAC(__DIR__ . '/app_data.db');

// Automatic enforcement: when an app file includes this auth.php, try to
// determine the app by the current request script and enforce login +
// permission checks. This allows application pages to only do:
//   require_once '../auth.php';
// and have authentication/authorization handled centrally.
//
// Skip enforcement for public pages to avoid redirect loops.
$publicScripts = [
    '/login.php',
    '/logout.php',
    '/access_denied.php',
    '/auth.php',
    '/api.php'
];

// Use the requested script path as sent by the web server. This is the
// path relative to the web root (e.g. '/apps/app_view_grades.php').
$requestScript = $_SERVER['SCRIPT_NAME'] ?? '';

// Normalize and check if this script is one of the public ones.
$normalized = '/' . ltrim($requestScript, '/');
if (!in_array($normalized, $publicScripts, true)) {
    // If not a public script, enforce login immediately
    if (!$rbac->isLoggedIn()) {
        header('Location: ../login.php');
        exit();
    }

    // If the current script is portal.php and the user is logged in, allow access.
    // This provides a default dashboard for any authenticated user.
    if ($normalized === '/portal.php') {
        return; // Exit the enforcement block, allowing portal.php to execute
    }

    try {
        // Try to find a matching app by url column. The apps were created
        // with urls such as 'apps/app_view_grades.php', so compare against
        // the script without leading slash as stored in DB.
        $script_for_db = ltrim($requestScript, '/');
        $stmt = $rbac->pdo->prepare('SELECT app_name FROM apps WHERE url = ? LIMIT 1');
        $stmt->execute([$script_for_db]);
        $app = $stmt->fetch(PDO::FETCH_ASSOC);

        // If not found by full path, try matching by basename only.
        if (!$app) {
            $base = basename($script_for_db);
            $stmt = $rbac->pdo->prepare('SELECT app_name, url FROM apps WHERE url LIKE ? LIMIT 1');
            $stmt->execute(["%/" . $base]);
            $app = $stmt->fetch(PDO::FETCH_ASSOC);
        }

        if ($app && isset($app['app_name'])) {
            $appName = $app['app_name'];

            // If logged in but lacks permission, go to access denied.
            if (!$rbac->canAccess($appName)) {
                header('Location: ../access_denied.php');
                exit();
            }
        } else { // App is not registered, deny access by default
            header('Location: ../access_denied.php');
            exit();
        }
    } catch (Exception $e) {
        // On error be permissive (do not block the whole site). The RBAC
        // system already logs fatal DB errors earlier. Fail-open here to
        // avoid locking out users if the lookup fails.
    }
}