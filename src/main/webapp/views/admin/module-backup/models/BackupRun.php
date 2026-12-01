<?php
/**
 * Model BackupRun: GHI bảng backup_logs (mỗi lần sao lưu hoặc phục hồi một dòng).
 * Bảng này được module-log đọc ở trang "Nhật ký sao lưu và phục hồi" (lớp BackupLog, chỉ đọc).
 */
final class BackupRun extends Model
{
    public static function log(
        ?int $backupId,
        string $operation,
        string $status,
        string $startedAt,
        ?string $finishedAt,
        ?int $fileSize,
        ?string $message,
        ?int $userId
    ): void {
        self::insert(
            'INSERT INTO backup_logs (backup_id, operation, status, started_at, finished_at, file_size, message, performed_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$backupId, $operation, $status, $startedAt, $finishedAt, $fileSize, $message === null ? null : mb_substr($message, 0, 500), $userId]
        );
    }
}
