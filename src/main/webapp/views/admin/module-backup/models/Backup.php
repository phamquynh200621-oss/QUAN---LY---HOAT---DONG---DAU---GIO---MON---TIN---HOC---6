<?php
/** Model Backup (bảng backups): danh sách bản sao lưu đã tạo. */
final class Backup extends Model
{
    public static function add(string $fileName, string $filePath, string $scope, string $type, ?string $note, int $size, string $checksum, ?int $userId): int
    {
        return self::insert(
            'INSERT INTO backups (file_name, file_path, scope, type, note, file_size, checksum, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$fileName, $filePath, $scope, $type, $note, $size, $checksum, $userId]
        );
    }

    /** @return array<string,mixed>|null */
    public static function find(int $id): ?array
    {
        return self::one(
            'SELECT b.id, b.file_name, b.file_path, b.scope, b.type, b.note, b.file_size, b.checksum, b.created_at, u.full_name AS creator_name
               FROM backups b LEFT JOIN users u ON u.id = b.created_by WHERE b.id = ? LIMIT 1',
            [$id]
        );
    }

    /**
     * @param array{from:?string,to:?string,type:?string} $f
     * @return array<int,array<string,mixed>>
     */
    public static function search(array $f, int $limit, int $offset): array
    {
        [$where, $params] = self::where($f);
        $limit  = max(1, $limit);
        $offset = max(0, $offset);
        return self::all(
            "SELECT b.id, b.file_name, b.file_path, b.scope, b.type, b.note, b.file_size, b.created_at, u.full_name AS creator_name
               FROM backups b LEFT JOIN users u ON u.id = b.created_by {$where}
              ORDER BY b.created_at DESC, b.id DESC LIMIT {$limit} OFFSET {$offset}",
            $params
        );
    }

    /** @param array{from:?string,to:?string,type:?string} $f */
    public static function count(array $f): int
    {
        [$where, $params] = self::where($f);
        $row = self::one("SELECT COUNT(*) AS total FROM backups b {$where}", $params);
        return (int) ($row['total'] ?? 0);
    }

    public static function remove(int $id): void
    {
        self::run('DELETE FROM backups WHERE id = ?', [$id]);
    }

    /** Thời điểm (Unix) của bản sao lưu tự động gần nhất. */
    public static function lastAutoTimestamp(): ?int
    {
        $row = self::one("SELECT UNIX_TIMESTAMP(MAX(created_at)) AS ts FROM backups WHERE type = 'auto'");
        return ($row === null || $row['ts'] === null) ? null : (int) $row['ts'];
    }

    /** Bản sao lưu tự động nằm ngoài $keep bản mới nhất (để dọn dẹp). @return array<int,array<string,mixed>> */
    public static function autoBeyond(int $keep): array
    {
        $keep = max(0, $keep);
        return self::all("SELECT id, file_path FROM backups WHERE type = 'auto' ORDER BY created_at DESC, id DESC LIMIT 1000 OFFSET {$keep}");
    }

    public static function userPasswordHash(int $userId): ?string
    {
        $row = self::one('SELECT password_hash FROM users WHERE id = ? LIMIT 1', [$userId]);
        return $row === null ? null : (string) $row['password_hash'];
    }

    /** @param array{from:?string,to:?string,type:?string} $f @return array{0:string,1:array<int,mixed>} */
    private static function where(array $f): array
    {
        $sql    = [];
        $params = [];
        if ($f['from'] !== null) { $sql[] = 'b.created_at >= ?'; $params[] = $f['from'] . ' 00:00:00'; }
        if ($f['to'] !== null)   { $sql[] = 'b.created_at <= ?'; $params[] = $f['to'] . ' 23:59:59'; }
        if ($f['type'] !== null) { $sql[] = 'b.type = ?';        $params[] = $f['type']; }
        return [$sql === [] ? '' : 'WHERE ' . implode(' AND ', $sql), $params];
    }
}
