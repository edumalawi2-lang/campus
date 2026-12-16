<?php
require_once dirname(__DIR__) . '/includes/auth.php';

$sessionUser = current_user();
if ($sessionUser !== null) {
    header('Location: ' . (user_has_role($sessionUser, 'admin') ? '../admin/dashboard' : 'dashboard'));
    exit;
}

if (administrator_count() !== 0) {
    header('Location: login');
    exit;
}

$error = '';
$name = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirmation = (string) ($_POST['password_confirmation'] ?? '');

    if (!csrf_is_valid()) {
        $error = 'Your session expired. Please submit the form again.';
    } elseif (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
        $error = 'Enter a name between 2 and 80 characters.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid email address.';
    } elseif (strlen($password) < 10) {
        $error = 'Choose a password with at least 10 characters.';
    } elseif ($password !== $confirmation) {
        $error = 'The passwords do not match.';
    } else {
        $createdRole = create_first_admin($name, $email, $password);
        if ($createdRole === 'duplicate') {
            $error = 'An account with that email already exists.';
        } elseif ($createdRole === 'setup-closed') {
            header('Location: login');
            exit;
        } else {
            $newUser = find_user_by_email($email);
            if ($newUser === null) {
                throw new RuntimeException('The initial administrator account could not be loaded.');
            }

            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id' => (string) $newUser['id'],
                'name' => (string) $newUser['name'],
                'email' => (string) $newUser['email'],
                'role' => (string) $newUser['role'],
                'roles' => $newUser['roles'],
                'profile_image' => $newUser['profile_image'] ?? null,
                'profile_bio' => $newUser['profile_bio'] ?? '',
            ];
            header('Location: ../admin/dashboard');
            exit;
        }
    }

    if (administrator_count() !== 0) {
        header('Location: login');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Set up newsroom | Campus Buzz Media</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="auth-page">
    <header class="site-header auth-header">
        <a class="brand" href="index"><span class="brand-mark">CBM</span><span class="brand-copy"><strong>Campus Buzz</strong><small>MEDIA · MZUZU UNIVERSITY</small></span></a>
        <a class="text-link" href="index">← Back to home</a>
    </header>
    <main class="auth-layout">
        <section class="auth-aside">
            <p class="eyebrow"><span class="eyebrow-dot"></span> NEWSROOM SETUP</p>
            <h1>Start the<br>conversation.</h1>
            <p>Create the first administrator account. After setup, only an administrator can add newsroom members.</p>
            <div class="aside-decoration"><span>CBM</span><b>✳</b></div>
        </section>
        <section class="auth-card">
            <p class="eyebrow">ONE-TIME SETUP</p>
            <h2>Create administrator</h2>
            <p class="form-intro">This setup closes after the first account is created.</p>
            <?php if ($error !== ''): ?><p class="form-alert" role="alert"><?= e($error) ?></p><?php endif; ?>
            <form method="post" action="setup">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <label for="name">Full name</label>
                <input id="name" name="name" type="text" autocomplete="name" value="<?= e($name) ?>" placeholder="Your name" minlength="2" maxlength="80" required>
                <label for="email">Email address</label>
                <input id="email" name="email" type="email" autocomplete="email" value="<?= e($email) ?>" placeholder="you@university.edu" required>
                <label for="password">Password <span class="label-hint">At least 10 characters</span></label>
                <input id="password" name="password" type="password" autocomplete="new-password" minlength="10" placeholder="Create a password" required>
                <label for="password_confirmation">Confirm password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="10" placeholder="Enter it again" required>
                <button class="button form-submit" type="submit">Set up newsroom <span aria-hidden="true">↗</span></button>
            </form>
        </section>
    </main>
    <footer class="auth-footer"><span>INDEPENDENT STUDENT MEDIA</span><span>© <?= date('Y') ?> CAMPUS BUZZ MEDIA</span></footer>
</body>
</html>
