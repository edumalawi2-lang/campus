<?php
require_once dirname(__DIR__) . '/includes/auth.php';

$sessionUser = current_user();
if ($sessionUser !== null) {
    header('Location: ' . (user_has_role($sessionUser, 'admin') ? '../admin/dashboard' : 'dashboard'));
    exit;
}

$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_is_valid()) {
        $error = 'Your session expired. Please try signing in again.';
    } else {
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $user = filter_var($email, FILTER_VALIDATE_EMAIL) ? find_user_by_email($email) : null;

        if ($user !== null && isset($user['password']) && password_verify($password, $user['password'])) {
            if ($user['roles'] === []) {
                $error = $user['role_request_status'] === 'rejected'
                    ? 'Your role request was not approved. Please contact a newsroom administrator.'
                    : 'Your account is waiting for an administrator to approve your selected role or roles.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id' => (string) $user['id'],
                    'name' => (string) $user['name'],
                    'email' => (string) $user['email'],
                    'role' => (string) $user['role'],
                    'roles' => $user['roles'],
                    'profile_image' => $user['profile_image'] ?? null,
                    'profile_bio' => $user['profile_bio'] ?? '',
                ];
                header('Location: ' . (user_has_role($user, 'admin') ? '../admin/dashboard' : 'dashboard'));
                exit;
            }
        } else {
            $error = 'That email and password combination did not match.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in | Campus Buzz Media</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="auth-page">
    <header class="site-header auth-header">
        <a class="brand" href="index"><span class="brand-mark">CBM</span><span class="brand-copy"><strong>Campus Buzz</strong><small>MEDIA · MZUZU UNIVERSITY</small></span></a>
        <a class="text-link" href="index">← Back to home</a>
    </header>
    <main class="auth-layout">
        <section class="auth-aside">
            <p class="eyebrow"><span class="eyebrow-dot"></span> YOUR NEWSROOM AWAITS</p>
            <h1>Good stories<br>start with <em>you.</em></h1>
            <p>Sign in to pick up where you left off and keep the campus conversation going.</p>
            <div class="aside-decoration"><span>CBM</span><b>✳</b></div>
        </section>
        <section class="auth-card">
            <p class="eyebrow">WELCOME BACK</p>
            <h2>Sign in</h2>
            <p class="form-intro">Use your newsroom account to continue.</p>
            <?php if ($error !== ''): ?><p class="form-alert" role="alert"><?= e($error) ?></p><?php endif; ?>
            <form method="post" action="login">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <label for="email">Email address</label>
                <input id="email" name="email" type="email" autocomplete="email" value="<?= e($email) ?>" placeholder="you@university.edu" required>
                <label for="password">Password</label>
                <input id="password" name="password" type="password" autocomplete="current-password" placeholder="Enter your password" required>
                <button class="button form-submit" type="submit">Sign in to your newsroom <span aria-hidden="true">↗</span></button>
            </form>
            <p class="form-switch">New to the newsroom? <a href="register">Create an account</a>.</p>
        </section>
    </main>
    <footer class="auth-footer"><span>INDEPENDENT STUDENT MEDIA</span><span>© <?= date('Y') ?> CAMPUS BUZZ MEDIA</span></footer>
</body>
</html>
