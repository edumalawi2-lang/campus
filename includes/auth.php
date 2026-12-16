<?php
declare(strict_types=1);

require_once __DIR__ . '/database.php';

date_default_timezone_set('Africa/Blantyre');

if (session_status() === PHP_SESSION_NONE) {
    $useDatabaseSessions = getenv('SESSION_STORAGE') === 'database'
        || getenv('VERCEL') === '1';
    if ($useDatabaseSessions) {
        require_once __DIR__ . '/database_session_handler.php';
        session_set_save_handler(new DatabaseSessionHandler(), true);
    }

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => getenv('VERCEL') === '1'
            || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_is_valid(): bool
{
    return isset($_POST['csrf_token'], $_SESSION['csrf_token'])
        && is_string($_POST['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']);
}

function newsroom_roles(): array
{
    return ['reporter', 'writer', 'editor', 'publisher'];
}

function user_has_role(array $user, array|string $roles): bool
{
    $assignedRoles = isset($user['roles']) && is_array($user['roles'])
        ? $user['roles']
        : [(string) ($user['role'] ?? '')];

    foreach ((array) $roles as $role) {
        if (in_array($role, $assignedRoles, true)) {
            return true;
        }
    }

    return false;
}

function active_user_roles(string $userId): array
{
    $statement = database_connection()->prepare(
        "SELECT role FROM user_roles WHERE user_id = :user_id
         ORDER BY FIELD(role, 'admin', 'publisher', 'editor', 'reporter', 'writer')"
    );
    $statement->execute([':user_id' => $userId]);
    return $statement->fetchAll(PDO::FETCH_COLUMN);
}

function pending_user_role_requests(): array
{
    $statement = database_connection()->query(
        "SELECT r.id, r.user_id, r.role, r.requested_at, u.name, u.email
         FROM user_role_requests r
         JOIN users u ON u.id = r.user_id
         WHERE r.status = 'pending'
         ORDER BY r.requested_at ASC, r.id ASC"
    );

    $requests = [];
    foreach ($statement->fetchAll() as $row) {
        $userId = (string) $row['user_id'];
        if (!isset($requests[$userId])) {
            $requests[$userId] = [
                'user_id' => $userId,
                'name' => (string) $row['name'],
                'email' => (string) $row['email'],
                'requested_at' => (string) $row['requested_at'],
                'roles' => [],
            ];
        }
        $requests[$userId]['roles'][] = (string) $row['role'];
    }

    return array_values($requests);
}

function all_users(): array
{
    $pdo = database_connection();
    $users = $pdo->query(
        "SELECT u.id, u.name, u.email, u.password, u.role, u.profile_image, u.profile_bio, u.created_at,
                (SELECT r.status FROM user_role_requests r
                 WHERE r.user_id = u.id ORDER BY r.id DESC LIMIT 1) AS role_request_status
         FROM users u
         ORDER BY u.created_at ASC, u.id ASC"
    );
    $members = $users->fetchAll();
    $roleStatement = $pdo->query(
        "SELECT user_id, role FROM user_roles
         ORDER BY FIELD(role, 'admin', 'publisher', 'editor', 'reporter', 'writer')"
    );
    $rolesByUser = [];
    foreach ($roleStatement->fetchAll() as $row) {
        $rolesByUser[(string) $row['user_id']][] = (string) $row['role'];
    }

    foreach ($members as &$member) {
        $member['roles'] = $rolesByUser[(string) $member['id']] ?? [];
    }
    unset($member);

    return $members;
}

function user_count(): int
{
    return (int) database_connection()->query('SELECT COUNT(*) FROM users')->fetchColumn();
}

function administrator_count(): int
{
    return (int) database_connection()->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
}

function create_user(string $name, string $email, string $password, string $requestedRole): string
{
    $pdo = database_connection();
    $email = strtolower(trim($email));

    if (!in_array($requestedRole, ['admin', 'reporter', 'writer', 'editor', 'publisher'], true)) {
        throw new RuntimeException('The selected newsroom role is not valid.');
    }

    $pdo->beginTransaction();
    try {
        $existing = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
        $existing->execute([':email' => $email]);
        if ($existing->fetch() !== false) {
            $pdo->rollBack();
            return 'duplicate';
        }

        $userId = bin2hex(random_bytes(8));
        $statement = $pdo->prepare(
            'INSERT INTO users (id, name, email, password, role, created_at)
             VALUES (:id, :name, :email, :password, :role, :created_at)'
        );
        $statement->execute([
            ':id' => $userId,
            ':name' => $name,
            ':email' => $email,
            ':password' => password_hash($password, PASSWORD_DEFAULT),
            ':role' => $requestedRole,
            ':created_at' => date('Y-m-d H:i:s'),
        ]);

        $roleStatement = $pdo->prepare(
            'INSERT INTO user_roles (user_id, role) VALUES (:user_id, :role)'
        );
        $roleStatement->execute([':user_id' => $userId, ':role' => $requestedRole]);
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }

    return $requestedRole;
}

function register_user(string $name, string $email, string $password, array $requestedRoles): string
{
    $name = trim($name);
    $email = strtolower(trim($email));
    foreach ($requestedRoles as $role) {
        if (!is_string($role) || !in_array($role, newsroom_roles(), true)) {
            throw new InvalidArgumentException('Choose one or more valid newsroom roles.');
        }
    }
    $requestedRoles = array_values(array_unique($requestedRoles));
    if ($requestedRoles === []) {
        throw new InvalidArgumentException('Choose one or more valid newsroom roles.');
    }

    $pdo = database_connection();
    $pdo->beginTransaction();
    try {
        $existing = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
        $existing->execute([':email' => $email]);
        if ($existing->fetch() !== false) {
            $pdo->rollBack();
            return 'duplicate';
        }

        $userId = bin2hex(random_bytes(8));
        $statement = $pdo->prepare(
            'INSERT INTO users (id, name, email, password, role, created_at)
             VALUES (:id, :name, :email, :password, :role, :created_at)'
        );
        $statement->execute([
            ':id' => $userId,
            ':name' => $name,
            ':email' => $email,
            ':password' => password_hash($password, PASSWORD_DEFAULT),
            ':role' => $requestedRoles[0],
            ':created_at' => date('Y-m-d H:i:s'),
        ]);

        $request = $pdo->prepare(
            "INSERT INTO user_role_requests (user_id, role, requested_at)
             VALUES (:user_id, :role, :requested_at)"
        );
        foreach ($requestedRoles as $role) {
            $request->execute([
                ':user_id' => $userId,
                ':role' => $role,
                ':requested_at' => date('Y-m-d H:i:s'),
            ]);
        }
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }

    return 'registered';
}

function review_user_role_requests(string $userId, string $adminId, bool $approve): void
{
    $pdo = database_connection();
    $pdo->beginTransaction();
    try {
        $request = $pdo->prepare(
            "SELECT role FROM user_role_requests
             WHERE user_id = :user_id AND status = 'pending'
             ORDER BY id ASC FOR UPDATE"
        );
        $request->execute([':user_id' => $userId]);
        $roles = $request->fetchAll(PDO::FETCH_COLUMN);
        if ($roles === []) {
            throw new InvalidArgumentException('There are no pending role requests for this account.');
        }

        if ($approve) {
            $primaryRole = (string) $roles[0];
            $updateUser = $pdo->prepare('UPDATE users SET role = :role WHERE id = :id');
            $updateUser->execute([':role' => $primaryRole, ':id' => $userId]);

            $grantRole = $pdo->prepare(
                'INSERT IGNORE INTO user_roles (user_id, role) VALUES (:user_id, :role)'
            );
            foreach ($roles as $role) {
                $grantRole->execute([':user_id' => $userId, ':role' => $role]);
            }
        }

        $status = $approve ? 'approved' : 'rejected';
        $review = $pdo->prepare(
            'UPDATE user_role_requests
             SET status = :status, reviewed_by = :reviewed_by, reviewed_at = :reviewed_at
             WHERE user_id = :user_id AND status = :pending_status'
        );
        $review->execute([
            ':status' => $status,
            ':reviewed_by' => $adminId,
            ':reviewed_at' => date('Y-m-d H:i:s'),
            ':user_id' => $userId,
            ':pending_status' => 'pending',
        ]);
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function create_first_admin(string $name, string $email, string $password): string
{
    $pdo = database_connection();
    $lock = $pdo->query("SELECT GET_LOCK('campus_buzz_initial_admin', 10)")->fetchColumn();
    if ((int) $lock !== 1) {
        throw new RuntimeException('Could not lock initial newsroom setup. Please try again.');
    }

    try {
        if (administrator_count() !== 0) {
            return 'setup-closed';
        }

        return create_user($name, $email, $password, 'admin');
    } finally {
        $pdo->query("SELECT RELEASE_LOCK('campus_buzz_initial_admin')");
    }
}

function find_user_by_email(string $email): ?array
{
    $statement = database_connection()->prepare(
        'SELECT id, name, email, password, role, profile_image, profile_bio, created_at FROM users WHERE email = :email LIMIT 1'
    );
    $statement->execute([':email' => strtolower(trim($email))]);
    $user = $statement->fetch();
    if ($user !== false) {
        $user['roles'] = active_user_roles((string) $user['id']);
        $status = database_connection()->prepare(
            'SELECT status FROM user_role_requests WHERE user_id = :user_id ORDER BY id DESC LIMIT 1'
        );
        $status->execute([':user_id' => $user['id']]);
        $user['role_request_status'] = $status->fetchColumn() ?: null;
    }
    return $user !== false ? $user : null;
}

function find_user_by_id(string $userId): ?array
{
    $statement = database_connection()->prepare(
        'SELECT id, name, email, password, role, profile_image, profile_bio, created_at
         FROM users WHERE id = :id LIMIT 1'
    );
    $statement->execute([':id' => $userId]);
    $user = $statement->fetch();
    if ($user !== false) {
        $user['roles'] = active_user_roles((string) $user['id']);
    }
    return $user !== false ? $user : null;
}

function find_user_profile_image(string $userId): ?string
{
    $statement = database_connection()->prepare(
        'SELECT profile_image FROM users WHERE id = :id LIMIT 1'
    );
    $statement->execute([':id' => $userId]);
    $profileImage = $statement->fetchColumn();
    return is_string($profileImage) && $profileImage !== '' ? $profileImage : null;
}

function find_user_profile_bio(string $userId): string
{
    $statement = database_connection()->prepare(
        'SELECT profile_bio FROM users WHERE id = :id LIMIT 1'
    );
    $statement->execute([':id' => $userId]);
    $profileBio = $statement->fetchColumn();
    return is_string($profileBio) ? $profileBio : '';
}

function current_user(): ?array
{
    if (!isset($_SESSION['user']) || !is_array($_SESSION['user'])) {
        return null;
    }

    $userId = $_SESSION['user']['id'] ?? null;
    if (!is_string($userId) || !preg_match('/\A[a-f0-9]{16}\z/i', $userId)) {
        $_SESSION = [];
        session_regenerate_id(true);
        return null;
    }

    $statement = database_connection()->prepare(
        'SELECT id, name, email, role, profile_image, profile_bio FROM users WHERE id = :id LIMIT 1'
    );
    $statement->execute([':id' => strtolower($userId)]);
    $user = $statement->fetch();
    if ($user !== false) {
        $user['roles'] = active_user_roles((string) $user['id']);
    }
    if ($user === false || $user['roles'] === []) {
        $_SESSION = [];
        session_regenerate_id(true);
        return null;
    }

    $_SESSION['user'] = $user;
    return $user;
}

function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        header('Location: ../pages/login');
        exit;
    }

    return $user;
}

function role_label(string $role): string
{
    return ucfirst($role);
}
