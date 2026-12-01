<?php
/** Model BackupSetting (bảng backup_settings): cấu hình sao lưu tự động (một dòng duy nhất). */
final class BackupSetting extends Model
{
    /** @return array<string,mixed> */
    public static function get(): array
    {
        return self::one('SELECT id, frequency, run_time, storage_path, max_keep, enabled FROM backup_settings ORDER BY id LIMIT 1')
            ?? ['id' => null, 'frequency' => 'daily', 'run_time' => '02:00:00', 'storage_path' => 'storage/backups', 'max_keep' => 10, 'enabled' => 0];
    }

    /** @param array<string,mixed> $data frequency, run_time, storage_path, max_keep, enabled */
    public static function save(array $data, int $userId): void
    {
        $current = self::one('SELECT id FROM backup_settings ORDER BY id LIMIT 1');
        if ($current === null) {
            self::insert(
                'INSERT INTO backup_settings (frequency, run_time, storage_path, max_keep, enabled, updated_by) VALUES (?, ?, ?, ?, ?, ?)',
                [$data['frequency'], $data['run_time'], $data['storage_path'], $data['max_keep'], $data['enabled'], $userId]
            );
            return;
        }
        self::run(
            'UPDATE backup_settings SET frequency = ?, run_time = ?, storage_path = ?, max_keep = ?, enabled = ?, updated_by = ? WHERE id = ?',
            [$data['frequency'], $data['run_time'], $data['storage_path'], $data['max_keep'], $data['enabled'], $userId, $current['id']]
        );
    }
}
