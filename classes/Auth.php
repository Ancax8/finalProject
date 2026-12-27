<?php

require_once __DIR__ . '/User.php';

/** Authentication session, role guard, and remember-me token service. */
final class Auth
{
    private ?mysqli $connection;

    public function __construct(?mysqli $connection = null)
    {
        $this->connection = $connection;
    }

    public function rememberCookieIsSecure(): bool
    {
        return !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off';
    }

    public function rememberCookieOptions(int $expires): array
    {
        return [
            'expires' => $expires,
            'path' => '/',
            'secure' => $this->rememberCookieIsSecure(),
            'httponly' => true,
            'samesite' => 'Lax',
        ];
    }

    public function clearRememberCookie(): void
    {
        setcookie(REMEMBER_COOKIE_NAME, '', $this->rememberCookieOptions(time() - 3600));
        unset($_COOKIE[REMEMBER_COOKIE_NAME]);
    }

    public function rememberTokenHashFromCookie(): ?string
    {
        $token = (string) ($_COOKIE[REMEMBER_COOKIE_NAME] ?? '');
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        return hash('sha256', $token);
    }

    public function revokeRememberMe(mysqli $db): void
    {
        $tokenHash = $this->rememberTokenHashFromCookie();
        if ($tokenHash !== null) {
            try {
                $stmt = $db->prepare('DELETE FROM remember_tokens WHERE token_hash = ?');
                if ($stmt) {
                    $stmt->bind_param('s', $tokenHash);
                    $stmt->execute();
                    $stmt->close();
                }
            } catch (Throwable $error) {
                error_log('Remember Me token revocation failed.');
            }
        }
        $this->clearRememberCookie();
    }

    public function issueRememberMe(mysqli $db, int $idUser): bool
    {
        $this->revokeRememberMe($db);

        try {
            $token = bin2hex(random_bytes(32));
        } catch (Throwable $error) {
            error_log('Remember Me token generation failed.');
            return false;
        }

        $tokenHash = hash('sha256', $token);
        $expiresAt = gmdate('Y-m-d H:i:s', time() + (30 * 24 * 60 * 60));
        try {
            $stmt = $db->prepare('INSERT INTO remember_tokens (id_user, token_hash, expires_at) VALUES (?, ?, ?)');
            if (!$stmt) {
                error_log('Remember Me token could not be stored.');
                return false;
            }

            $stmt->bind_param('iss', $idUser, $tokenHash, $expiresAt);
            $stored = $stmt->execute();
            $stmt->close();
        } catch (Throwable $error) {
            error_log('Remember Me token could not be stored.');
            return false;
        }

        if (!$stored) {
            error_log('Remember Me token could not be stored.');
            return false;
        }

        setcookie(REMEMBER_COOKIE_NAME, $token, $this->rememberCookieOptions(time() + (30 * 24 * 60 * 60)));
        $_COOKIE[REMEMBER_COOKIE_NAME] = $token;
        return true;
    }

    public function setUserSession(array $user): void
    {
        $sessionData = User::fromDatabaseRow($user)->toSessionData();
        session_regenerate_id(true);
        $_SESSION['user_id'] = $sessionData['id_user'];
        $_SESSION['username'] = $sessionData['username'];
        $_SESSION['nama'] = $sessionData['fullname'];
        $_SESSION['id_role'] = $sessionData['id_role'];
        $_SESSION['role_name'] = $sessionData['role_name'];
        $_SESSION['gambar'] = $sessionData['gambar'];
    }

    public function login(array $user, bool $rememberRequested, mysqli $db): bool
    {
        $this->setUserSession($user);
        if ($rememberRequested) {
            return $this->issueRememberMe($db, (int) $user['id_user']);
        }
        $this->revokeRememberMe($db);
        return true;
    }

    public function generateOtp(): string
    {
        return (string) random_int(100000, 999999);
    }

    public function hashCredential(string $credential): string
    {
        return password_hash($credential, PASSWORD_DEFAULT);
    }

    public function verifyCredential(string $credential, string $hash): bool
    {
        return password_verify($credential, $hash);
    }

    public function logout(mysqli $db): void
    {
        $this->revokeRememberMe($db);
    }

    public function restoreRememberSession(): bool
    {
        if (isset($_SESSION['user_id'], $_SESSION['id_role'])) {
            return false;
        }

        $tokenHash = $this->rememberTokenHashFromCookie();
        if ($tokenHash === null) {
            if (isset($_COOKIE[REMEMBER_COOKIE_NAME])) {
                $this->clearRememberCookie();
            }
            return false;
        }

        $db = $this->database();
        try {
            $db->begin_transaction();
            $stmt = $db->prepare(
                'SELECT u.id_user, u.id_role, u.fullname, u.username, u.gambar, r.role_name, rt.id_token
                 FROM remember_tokens rt
                 INNER JOIN users u ON u.id_user = rt.id_user
                 INNER JOIN roles r ON r.id_role = u.id_role
                 WHERE rt.token_hash = ? AND rt.expires_at > UTC_TIMESTAMP() AND u.status = 1
                 LIMIT 1 FOR UPDATE'
            );
            if (!$stmt) {
                $db->rollback();
                return false;
            }

            $stmt->bind_param('s', $tokenHash);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            $roleId = (int) ($user['id_role'] ?? 0);
            if (!$user || !in_array($roleId, [1, 2, 3, 4], true)) {
                $delete = $db->prepare('DELETE FROM remember_tokens WHERE token_hash = ?');
                if ($delete) {
                    $delete->bind_param('s', $tokenHash);
                    $delete->execute();
                    $delete->close();
                }
                $db->commit();
                $this->clearRememberCookie();
                return false;
            }

            $newToken = bin2hex(random_bytes(32));
            $newHash = hash('sha256', $newToken);
            $newExpiresAt = gmdate('Y-m-d H:i:s', time() + (30 * 24 * 60 * 60));
            $update = $db->prepare(
                'UPDATE remember_tokens SET token_hash = ?, expires_at = ? WHERE id_token = ? AND token_hash = ?'
            );
            if (!$update) {
                $db->rollback();
                return false;
            }
            $idToken = (int) $user['id_token'];
            $update->bind_param('ssis', $newHash, $newExpiresAt, $idToken, $tokenHash);
            $updated = $update->execute() && $update->affected_rows === 1;
            $update->close();

            if (!$updated) {
                $db->rollback();
                $this->clearRememberCookie();
                return false;
            }

            $db->commit();
            setcookie(REMEMBER_COOKIE_NAME, $newToken, $this->rememberCookieOptions(time() + (30 * 24 * 60 * 60)));
            $_COOKIE[REMEMBER_COOKIE_NAME] = $newToken;
            $this->setUserSession($user);
            return true;
        } catch (Throwable $error) {
            try {
                $db->rollback();
            } catch (Throwable $ignored) {
            }
            error_log('Remember Me authentication failed.');
            $this->clearRememberCookie();
            return false;
        }
    }

    public function dashboardUrlForRole(int $roleId): ?string
    {
        return match ($roleId) {
            1 => 'dashboardSuper.php',
            2 => 'dashboardAdmin.php',
            3 => 'dashboardAkuntan.php',
            4 => 'pages/dashboardUser.php',
            default => null,
        };
    }

    public function requireLogin(array $allowedRoles): void
    {
        if (DEVELOPMENT_MODE && isset($_GET['dev_role'])) {
            $roleDev = (int) $_GET['dev_role'];
            if (in_array($roleDev, $allowedRoles, true)) {
                $_SESSION['user_id'] = $_SESSION['user_id'] ?? 'dev';
                $_SESSION['id_role'] = $roleDev;
                return;
            }
            http_response_code(403);
            exit('Role development tidak diizinkan untuk halaman ini.');
        }

        if (!isset($_SESSION['user_id'], $_SESSION['id_role'])) {
            $this->restoreRememberSession();
        }

        if (!isset($_SESSION['user_id'], $_SESSION['id_role'])) {
            $isNestedRequest = preg_match('~/(pages|features)/~', $_SERVER['SCRIPT_NAME'] ?? '') === 1;
            header('Location: ' . ($isNestedRequest ? '../form.php' : 'form.php'));
            exit;
        }

        $idRole = (int) $_SESSION['id_role'];
        if (!in_array($idRole, $allowedRoles, true)) {
            $destination = $this->dashboardUrlForRole($idRole);
            if ($destination === null) {
                $_SESSION = [];
                session_destroy();
                $this->clearRememberCookie();
                header('Location: form.php');
                exit;
            }

            if (preg_match('~/(pages|features)/~', $_SERVER['SCRIPT_NAME'] ?? '') === 1) {
                $destination = '../' . $destination;
            }
            header('Location: ' . $destination);
            exit;
        }
    }

    private function database(): mysqli
    {
        if ($this->connection instanceof mysqli) {
            return $this->connection;
        }

        if (!isset($GLOBALS['db']) || !($GLOBALS['db'] instanceof mysqli)) {
            require_once dirname(__DIR__) . '/connect.php';
        }
        $this->connection = $GLOBALS['db'];
        return $this->connection;
    }
}
