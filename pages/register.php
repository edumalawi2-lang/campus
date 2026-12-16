<?php
require_once dirname(__DIR__) . '/includes/auth.php';

$sessionUser = current_user();
if ($sessionUser !== null) {
    header('Location: ' . (user_has_role($sessionUser, 'admin') ? '../admin/dashboard' : 'dashboard'));
    exit;
}

$error = '';
$notice = is_string($_SESSION['registration_notice'] ?? null)
    ? $_SESSION['registration_notice']
    : '';
unset($_SESSION['registration_notice']);
$name = '';
$email = '';
$selectedRoles = [];
$availableRoles = newsroom_roles();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim(is_string($_POST['name'] ?? null) ? $_POST['name'] : '');
    $email = strtolower(trim(is_string($_POST['email'] ?? null) ? $_POST['email'] : ''));
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $confirmation = is_string($_POST['password_confirmation'] ?? null)
        ? $_POST['password_confirmation']
        : '';
    $postedRoles = is_array($_POST['roles'] ?? null) ? $_POST['roles'] : [];
    $selectedRoles = array_values(array_unique(array_filter(
        $postedRoles,
        static fn ($role): bool => is_string($role)
    )));

    if (!csrf_is_valid()) {
        $error = 'Your session expired. Please submit the form again.';
    } elseif (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
        $error = 'Enter a name between 2 and 80 characters.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 255) {
        $error = 'Enter a valid email address.';
    } elseif (strlen($password) < 10 || strlen($password) > 255) {
        $error = 'Choose a password between 10 and 255 characters.';
    } elseif ($password !== $confirmation) {
        $error = 'The passwords do not match.';
    } elseif ($selectedRoles === [] || count(array_diff($selectedRoles, $availableRoles)) > 0) {
        $error = 'Choose one or more valid newsroom roles.';
    } else {
        try {
            $result = register_user($name, $email, $password, $selectedRoles);
            if ($result === 'duplicate') {
                $error = 'An account with that email address already exists.';
            } else {
                $_SESSION['registration_notice'] = 'Your registration is submitted. You can sign in after an administrator approves your selected role or roles.';
                header('Location: register');
                exit;
            }
        } catch (InvalidArgumentException $exception) {
            $error = $exception->getMessage();
        } catch (PDOException $exception) {
            error_log('Public registration failed: ' . $exception->getMessage());
            $error = 'Your registration could not be completed. Please try again later.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Join the newsroom | Campus Buzz Media</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="auth-page">
    <header class="site-header auth-header">
        <a class="brand" href="index"><span class="brand-mark">CBM</span><span class="brand-copy"><strong>Campus Buzz</strong><small>MEDIA · MZUZU UNIVERSITY</small></span></a>
        <a class="text-link" href="index">← Back to home</a>
    </header>
    <main class="auth-layout register-layout">
        <section class="auth-aside">
            <p class="eyebrow"><span class="eyebrow-dot"></span> JOIN THE NEWSROOM</p>
            <h1>Your voice<br>belongs <em>here.</em></h1>
            <p>Tell us how you would like to contribute. An administrator will review your role request before your newsroom account is activated.</p>
            <div class="aside-decoration"><span>CBM</span><b>✳</b></div>
        </section>
        <section class="auth-card">
            <p class="eyebrow">NEW ACCOUNT</p>
            <h2>Create an account</h2>
            <p class="form-intro">Select one or more newsroom roles. Administrator access is assigned separately.</p>
            <?php if ($error !== ''): ?><p class="form-alert" role="alert"><?= e($error) ?></p><?php endif; ?>
            <?php if ($notice !== ''): ?><p class="setup-notice" role="status"><?= e($notice) ?></p><?php endif; ?>
            <form method="post" action="register">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <label for="name">Full name</label>
                <input id="name" name="name" type="text" autocomplete="name" value="<?= e($name) ?>" placeholder="Your name" minlength="2" maxlength="80" required>
                <label for="email">Email address</label>
                <input id="email" name="email" type="email" autocomplete="email" value="<?= e($email) ?>" placeholder="you@university.edu" maxlength="255" required>
                <fieldset class="role-choice-group">
                    <legend>Newsroom role(s)</legend>
                    <?php foreach ($availableRoles as $role): ?>
                        <label class="role-choice">
                            <input type="checkbox" name="roles[]" value="<?= e($role) ?>"<?= in_array($role, $selectedRoles, true) ? ' checked' : '' ?>>
                            <span><?= e(role_label($role)) ?></span>
                        </label>
                    <?php endforeach; ?>
                </fieldset>
                <label for="password">Password <span class="label-hint">At least 10 characters</span></label>
                <input id="password" name="password" type="password" autocomplete="new-password" minlength="10" maxlength="255" required>
                <label for="password_confirmation">Confirm password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="10" maxlength="255" required>
                <button class="button form-submit" type="submit">Request newsroom access <span aria-hidden="true">↗</span></button>
            </form>
            <p class="form-switch">Already have an account? <a href="login">Sign in</a></p>
        </section>
    </main>
    <footer class="auth-footer"><span>INDEPENDENT STUDENT MEDIA</span><span>© <?= date('Y') ?> CAMPUS BUZZ MEDIA</span></footer>
</body>
</html>
