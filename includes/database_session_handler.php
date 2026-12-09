<?php
declare(strict_types=1);

final class DatabaseSessionHandler implements SessionHandlerInterface
{
    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string|false
    {
        $statement = db()->prepare(
            "SELECT payload FROM app_sessions
             WHERE session_id = ?
               AND updated_at > CURRENT_TIMESTAMP - (CAST(? AS INTEGER) * INTERVAL '1 second')"
        );
        $statement->execute([$id, max(1, (int) ini_get('session.gc_maxlifetime'))]);
        $payload = $statement->fetchColumn();

        return $payload === false ? '' : (string) $payload;
    }

    public function write(string $id, string $data): bool
    {
        $statement = db()->prepare(
            'INSERT INTO app_sessions (session_id, payload, updated_at)
             VALUES (?, ?, CURRENT_TIMESTAMP)
             ON CONFLICT (session_id) DO UPDATE
             SET payload = EXCLUDED.payload, updated_at = EXCLUDED.updated_at'
        );
        $statement->execute([$id, $data]);

        return true;
    }

    public function destroy(string $id): bool
    {
        $statement = db()->prepare('DELETE FROM app_sessions WHERE session_id = ?');
        $statement->execute([$id]);

        return true;
    }

    public function gc(int $max_lifetime): int|false
    {
        $statement = db()->prepare(
            "DELETE FROM app_sessions
             WHERE updated_at <= CURRENT_TIMESTAMP - (CAST(? AS INTEGER) * INTERVAL '1 second')"
        );
        $statement->execute([$max_lifetime]);

        return $statement->rowCount();
    }
}
