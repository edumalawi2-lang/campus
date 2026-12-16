<?php
declare(strict_types=1);

final class DatabaseSessionHandler implements SessionHandlerInterface
{
    private array $locks = [];

    public function open(string $path, string $name): bool
    {
        database_connection();
        return true;
    }

    public function close(): bool
    {
        $pdo = database_connection();
        $statement = $pdo->prepare('SELECT RELEASE_LOCK(:lock_name)');
        foreach (array_keys($this->locks) as $lockName) {
            $statement->execute([':lock_name' => $lockName]);
            unset($this->locks[$lockName]);
        }

        return true;
    }

    public function read(string $id): string|false
    {
        $lockName = 'cbm-session-' . substr(hash('sha256', $id), 0, 48);
        $lock = database_connection()->prepare('SELECT GET_LOCK(:lock_name, 10)');
        $lock->execute([':lock_name' => $lockName]);
        if ((int) $lock->fetchColumn() !== 1) {
            throw new RuntimeException('Could not lock the newsroom session. Please try again.');
        }
        $this->locks[$lockName] = true;

        $statement = database_connection()->prepare(
            'SELECT data FROM app_sessions WHERE id = :id AND expires_at > :now LIMIT 1'
        );
        $statement->execute([
            ':id' => $id,
            ':now' => time(),
        ]);
        $data = $statement->fetchColumn();

        return is_string($data) ? $data : '';
    }

    public function write(string $id, string $data): bool
    {
        $lifetime = max(1, (int) ini_get('session.gc_maxlifetime'));
        $statement = database_connection()->prepare(
            'INSERT INTO app_sessions (id, data, expires_at)
             VALUES (:id, :data, :expires_at)
             ON DUPLICATE KEY UPDATE data = VALUES(data), expires_at = VALUES(expires_at)'
        );

        return $statement->execute([
            ':id' => $id,
            ':data' => $data,
            ':expires_at' => time() + $lifetime,
        ]);
    }

    public function destroy(string $id): bool
    {
        $statement = database_connection()->prepare('DELETE FROM app_sessions WHERE id = :id');
        return $statement->execute([':id' => $id]);
    }

    public function gc(int $max_lifetime): int|false
    {
        $statement = database_connection()->prepare('DELETE FROM app_sessions WHERE expires_at <= :expires_at');
        if (!$statement->execute([':expires_at' => time()])) {
            return false;
        }

        return $statement->rowCount();
    }
}
