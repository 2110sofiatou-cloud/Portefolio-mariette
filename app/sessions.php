<?php
declare(strict_types=1);

/* Sessions enregistrées dans la base (table sessions), partagées entre les serveurs de Vercel */
final class DbSessions implements SessionHandlerInterface
{
    public function open(string $path, string $name): bool
    {
        db()->exec('CREATE TABLE IF NOT EXISTS sessions (id VARCHAR(128) PRIMARY KEY, data TEXT NOT NULL, seen INTEGER NOT NULL)');
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string|false
    {
        $data = query('SELECT data FROM sessions WHERE id = ? AND seen > ?', [$id, time() - (int) ini_get('session.gc_maxlifetime')])->fetchColumn();
        return $data === false ? '' : base64_decode((string) $data);
    }

    public function write(string $id, string $data): bool
    {
        query('INSERT INTO sessions (id, data, seen) VALUES (?, ?, ?) ON CONFLICT (id) DO UPDATE SET data = EXCLUDED.data, seen = EXCLUDED.seen',
            [$id, base64_encode($data), time()]);
        return true;
    }

    public function destroy(string $id): bool
    {
        query('DELETE FROM sessions WHERE id = ?', [$id]);
        return true;
    }

    public function gc(int $max): int|false
    {
        return query('DELETE FROM sessions WHERE seen < ?', [time() - $max])->rowCount();
    }
}
