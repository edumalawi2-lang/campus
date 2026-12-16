<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/profile_images.php';
$user = require_login();

if (!user_has_role($user, 'admin')) {
    header('Location: ../pages/dashboard');
    exit;
}

$memberId = is_string($_GET['edit'] ?? null) ? strtolower(trim($_GET['edit'])) : '';
$editingMember = $memberId !== '' && preg_match('/\A[a-f0-9]{16}\z/', $memberId)
    ? find_user_by_id($memberId)
    : null;
$formError = '';
$notice = '';
$memberValues = [
    'name' => (string) ($editingMember['name'] ?? ''),
    'email' => (string) ($editingMember['email'] ?? ''),
    'role' => (string) ($editingMember['role'] ?? 'writer'),
];

if ($memberId !== '' && $editingMember === null) {
    http_response_code(404);
    $formError = 'That member could not be found.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_is_valid()) {
        $formError = 'Your session expired. Please submit the form again.';
    } elseif (($_POST['action'] ?? '') === 'review-role-requests') {
        $requestedUserId = is_string($_POST['user_id'] ?? null)
            ? strtolower(trim($_POST['user_id']))
            : '';
        $decision = is_string($_POST['decision'] ?? null) ? $_POST['decision'] : '';
        if (!preg_match('/\A[a-f0-9]{16}\z/', $requestedUserId)) {
            http_response_code(404);
            $formError = 'That registration could not be found.';
        } elseif (!in_array($decision, ['approve', 'reject'], true)) {
            $formError = 'Choose whether to approve or reject the role request.';
        } else {
            try {
                review_user_role_requests(
                    $requestedUserId,
                    (string) $user['id'],
                    $decision === 'approve'
                );
                header('Location: members?notice=' . ($decision === 'approve' ? 'approved' : 'rejected'));
                exit;
            } catch (InvalidArgumentException $error) {
                $formError = $error->getMessage();
            } catch (PDOException $error) {
                error_log('Role request review failed: ' . $error->getMessage());
                $formError = 'The role request could not be reviewed. Please try again later.';
            }
        }
    } elseif (($_POST['action'] ?? '') === 'delete-member') {
        $postedMemberId = is_string($_POST['member_id'] ?? null) ? strtolower(trim($_POST['member_id'])) : '';

        if (!preg_match('/\A[a-f0-9]{16}\z/', $postedMemberId)) {
            http_response_code(404);
            $formError = 'That member could not be found.';
        } elseif (($_POST['delete_confirmation'] ?? '') !== 'yes') {
            $formError = 'Confirm that you want to permanently delete this member.';
        } elseif ((string) $user['id'] === $postedMemberId) {
            $formError = 'You cannot delete the account you are currently using.';
        } else {
            try {
                $pdo = database_connection();
                $pdo->beginTransaction();

                $memberQuery = $pdo->prepare(
                    'SELECT role, profile_image FROM users WHERE id = :id FOR UPDATE'
                );
                $memberQuery->execute([':id' => $postedMemberId]);
                $memberToDelete = $memberQuery->fetch();

                if ($memberToDelete === false) {
                    $pdo->rollBack();
                    http_response_code(404);
                    $formError = 'That member could not be found.';
                } else {
                    if ($memberToDelete['role'] === 'admin') {
                        $admins = $pdo->query(
                            "SELECT id FROM users WHERE role = 'admin' FOR UPDATE"
                        )->fetchAll(PDO::FETCH_COLUMN);
                        if (count($admins) <= 1) {
                            $pdo->rollBack();
                            $formError = 'The last administrator cannot be deleted.';
                        }
                    }

                    if ($formError === '') {
                        $articleQuery = $pdo->prepare(
                            'SELECT id FROM articles WHERE author_id = :author_id LIMIT 1 FOR UPDATE'
                        );
                        $articleQuery->execute([':author_id' => $postedMemberId]);
                        if ($articleQuery->fetchColumn() !== false) {
                            $pdo->rollBack();
                            $formError = 'This member has authored stories and cannot be deleted, so story attribution is preserved.';
                        } else {
                            $deleteQuery = $pdo->prepare('DELETE FROM users WHERE id = :id');
                            $deleteQuery->execute([':id' => $postedMemberId]);
                            $pdo->commit();

                            $profileImage = $memberToDelete['profile_image'] ?? null;
                            if (is_string($profileImage) && $profileImage !== '') {
                                remove_stored_media_image(
                                    profile_image_storage_directory(),
                                    $postedMemberId,
                                    $profileImage
                                );
                            }

                            header('Location: members?notice=deleted');
                            exit;
                        }
                    }
                }
            } catch (PDOException $error) {
                if (isset($pdo) && $pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Member deletion failed: ' . $error->getMessage());
                $formError = 'The member account could not be deleted. Please try again later.';
            }
        }
    } elseif (($_POST['action'] ?? '') !== 'update-member') {
        $formError = 'Choose a valid member action.';
    } else {
        $postedMemberId = is_string($_POST['member_id'] ?? null) ? strtolower(trim($_POST['member_id'])) : '';
        $editingMember = preg_match('/\A[a-f0-9]{16}\z/', $postedMemberId)
            ? find_user_by_id($postedMemberId)
            : null;
        $memberValues = [
            'name' => trim((string) ($_POST['name'] ?? '')),
            'email' => strtolower(trim((string) ($_POST['email'] ?? ''))),
            'role' => is_string($_POST['role'] ?? null) ? $_POST['role'] : '',
        ];
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $passwordConfirmation = is_string($_POST['password_confirmation'] ?? null)
            ? $_POST['password_confirmation']
            : '';

        if ($editingMember === null) {
            http_response_code(404);
            $formError = 'That member could not be found.';
        } elseif (mb_strlen($memberValues['name']) < 2 || mb_strlen($memberValues['name']) > 80) {
            $formError = 'Enter a member name between 2 and 80 characters.';
        } elseif (!filter_var($memberValues['email'], FILTER_VALIDATE_EMAIL)
            || mb_strlen($memberValues['email']) > 255) {
            $formError = 'Enter a valid email address.';
        } elseif (!in_array($memberValues['role'], ['admin', 'reporter', 'writer', 'editor', 'publisher'], true)) {
            $formError = 'Choose a valid newsroom role.';
        } elseif ($password !== '' && (strlen($password) < 10 || strlen($password) > 255)) {
            $formError = 'A new password must be between 10 and 255 characters.';
        } elseif ($password !== '' && $password !== $passwordConfirmation) {
            $formError = 'The password confirmation does not match.';
        } else {
            try {
                $pdo = database_connection();
                $duplicate = $pdo->prepare('SELECT id FROM users WHERE email = :email AND id <> :id LIMIT 1');
                $duplicate->execute([':email' => $memberValues['email'], ':id' => $postedMemberId]);
                if ($duplicate->fetch() !== false) {
                    $formError = 'Another member already uses this email address.';
                } elseif ($editingMember['role'] === 'admin' && $memberValues['role'] !== 'admin') {
                    $adminCount = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
                    if ($adminCount <= 1) {
                        $formError = 'The last administrator cannot be changed to another role.';
                    }
                }
            } catch (PDOException $error) {
                error_log('Member validation failed: ' . $error->getMessage());
                $formError = 'The member account could not be checked. Please try again later.';
            }

            if ($formError === '') {
                try {
                    $pdo->beginTransaction();
                    if ($password !== '') {
                        $statement = $pdo->prepare(
                            'UPDATE users SET name = :name, email = :email, role = :role, password = :password WHERE id = :id'
                        );
                        $statement->execute([
                            ':name' => $memberValues['name'],
                            ':email' => $memberValues['email'],
                            ':role' => $memberValues['role'],
                            ':password' => password_hash($password, PASSWORD_DEFAULT),
                            ':id' => $postedMemberId,
                        ]);
                    } else {
                        $statement = $pdo->prepare(
                            'UPDATE users SET name = :name, email = :email, role = :role WHERE id = :id'
                        );
                        $statement->execute([
                            ':name' => $memberValues['name'],
                            ':email' => $memberValues['email'],
                            ':role' => $memberValues['role'],
                            ':id' => $postedMemberId,
                        ]);
                    }

                    $removeRoles = $pdo->prepare('DELETE FROM user_roles WHERE user_id = :user_id');
                    $removeRoles->execute([':user_id' => $postedMemberId]);
                    $addRole = $pdo->prepare(
                        'INSERT INTO user_roles (user_id, role) VALUES (:user_id, :role)'
                    );
                    $addRole->execute([
                        ':user_id' => $postedMemberId,
                        ':role' => $memberValues['role'],
                    ]);
                    $pdo->commit();

                    if ((string) $user['id'] === $postedMemberId) {
                        $_SESSION['user']['name'] = $memberValues['name'];
                        $_SESSION['user']['email'] = $memberValues['email'];
                        $_SESSION['user']['role'] = $memberValues['role'];
                        $_SESSION['user']['roles'] = [$memberValues['role']];
                        header('Location: ../pages/dashboard?notice=member-updated');
                    } else {
                        header('Location: members?notice=updated');
                    }
                    exit;
                } catch (PDOException $error) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    error_log('Member update failed: ' . $error->getMessage());
                    $formError = 'The member account could not be updated. Please try again later.';
                }
            }
        }
    }
}

if (($_GET['notice'] ?? '') === 'updated') {
    $notice = 'Member account updated successfully.';
} elseif (($_GET['notice'] ?? '') === 'deleted') {
    $notice = 'Member account deleted successfully.';
} elseif (($_GET['notice'] ?? '') === 'approved') {
    $notice = 'Registration and selected roles approved.';
} elseif (($_GET['notice'] ?? '') === 'rejected') {
    $notice = 'Role request rejected.';
}

define('DASHBOARD_CONTROLLER', true);
$pageBase = '../pages/';
$dashboardPage = 'members';
require dirname(__DIR__) . '/includes/dashboard_view.php';
