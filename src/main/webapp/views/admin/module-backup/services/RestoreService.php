<?php
/**
 * Nghiệp vụ phục hồi dữ liệu từ bản sao lưu (dòng 22; MDVII2.1).
 *
 * Các lớp bảo vệ, theo thứ tự:
 *  1. Admin phải tích xác nhận và nhập lại mật khẩu của chính mình.
 *  2. Kiểm tra toàn vẹn: tệp trong danh sách phải khớp SHA-256 đã lưu; tệp tải lên phải mở được, đúng định dạng
 *     HDDG-BACKUP v1, phạm vi và danh sách bảng tương thích; toàn bộ database.sql được kiểm tra từng dòng
 *     (DumpService::validate) trước khi chạy bất kỳ câu lệnh nào.
 *  3. Tự động tạo bản sao lưu an toàn ("Tự động trước khi phục hồi") của toàn bộ dữ liệu hiện tại.
 *  4. Bật chế độ bảo trì (storage/maintenance.lock): người khác nhận 503 trong lúc phục hồi.
 *  5. Nạp dữ liệu và tệp đính kèm. Nếu lỗi giữa chừng, tự hoàn tác bằng bản sao lưu an toàn ở bước 3.
 * Kết quả mỗi lần phục hồi được ghi vào backup_logs.
 * Lưu ý: phục hồi thay thế dữ liệu của các bảng trong phạm vi bằng nội dung bản sao lưu. Phục hồi phạm vi
 * "activities" hoặc "results" có thể lệch tham chiếu với dữ liệu mới tạo ở bảng khác, nên nên ưu tiên phạm vi "full".
 *
 * Kết quả: ['ok'=>bool, 'status'=>int, 'message'=>string, 'errors'=>array, 'item'=>mixed]
 */
final class RestoreService
{
    private const MAX_UPLOAD_BYTES = 209715200;   // 200 MB

    public static function fromBackup(int $backupId, string $adminPassword, bool $confirm): array
    {
        if (($error = self::guard($adminPassword, $confirm)) !== null) {
            return $error;
        }

        $backup = Backup::find($backupId);
        if ($backup === null) {
            return self::fail(404, 'Không tìm thấy bản sao lưu.');
        }
        $path = BackupService::absolutePath((string) $backup['file_path']);
        if ($path === null || !is_file($path)) {
            return self::fail(409, 'Tệp sao lưu không còn trên ổ đĩa.');
        }
        if (!hash_equals((string) $backup['checksum'], (string) hash_file('sha256', $path))) {
            return self::fail(409, 'Tệp sao lưu đã bị thay đổi hoặc hỏng (sai mã kiểm tra SHA-256). Không phục hồi.');
        }

        return self::restoreZip($path, $backupId);
    }

    /** @param array<string,mixed>|null $file phần tử của $_FILES */
    public static function fromUpload(?array $file, string $adminPassword, bool $confirm): array
    {
        if (($error = self::guard($adminPassword, $confirm)) !== null) {
            return $error;
        }

        if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return self::fail(422, 'Hãy chọn tệp sao lưu (.zip).', ['file' => 'Hãy chọn tệp sao lưu.']);
        }
        if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $file['size'] > self::MAX_UPLOAD_BYTES) {
            return self::fail(422, 'Tệp quá lớn so với giới hạn tải lên của máy chủ.', ['file' => 'Tệp quá lớn.']);
        }
        if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            return self::fail(422, 'Tải tệp lên thất bại, hãy thử lại.', ['file' => 'Tải tệp lên thất bại.']);
        }
        if (strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION)) !== 'zip') {
            return self::fail(422, 'Chỉ nhận tệp .zip.', ['file' => 'Chỉ nhận tệp .zip.']);
        }

        return self::restoreZip($file['tmp_name'], null);
    }

    // ======================= Thực hiện =======================

    private static function guard(string $adminPassword, bool $confirm): ?array
    {
        if (!$confirm) {
            return self::fail(422, 'Hãy tích ô xác nhận trước khi phục hồi.', ['confirm' => 'Hãy tích ô xác nhận.']);
        }
        $hash = Backup::userPasswordHash((int) Auth::id());
        if ($adminPassword === '' || $hash === null || !password_verify($adminPassword, $hash)) {
            return self::fail(403, 'Mật khẩu xác nhận không đúng.', ['admin_password' => 'Mật khẩu xác nhận không đúng.']);
        }
        if (!BackupService::zipAvailable()) {
            return self::fail(500, 'PHP chưa bật extension zip. Mở php.ini, bật dòng extension=zip rồi khởi động lại Apache.');
        }
        return null;
    }

    private static function restoreZip(string $zipPath, ?int $backupId): array
    {
        @set_time_limit(600);
        $started = date('Y-m-d H:i:s');
        $userId  = (int) Auth::id();
        $size    = (int) filesize($zipPath);

        // --- 2. Mở, kiểm tra manifest và nội dung SQL ---
        $loaded = self::load($zipPath);
        if (is_string($loaded)) {
            BackupService::logRun($backupId, 'restore', 'failed', $started, $size, $loaded, $userId);
            return self::fail(422, $loaded);
        }

        // --- 3. Bản sao lưu an toàn của dữ liệu hiện tại ---
        $safety = BackupService::create('full', 'auto', 'Tự động trước khi phục hồi', $userId);
        if (!$safety['ok']) {
            @unlink($loaded['sql']);
            $message = 'Không tạo được bản sao lưu an toàn nên chưa phục hồi gì: ' . $safety['message'];
            BackupService::logRun($backupId, 'restore', 'failed', $started, $size, $message, $userId);
            return self::fail(500, $message);
        }
        $safetyId = (int) $safety['item']['id'];

        // --- 4, 5. Bảo trì, nạp dữ liệu, hoàn tác nếu lỗi ---
        $lock = STORAGE_PATH . '/maintenance.lock';
        @file_put_contents($lock, date('c'));
        try {
            DumpService::execute($loaded['sql']);
            self::restoreFiles($zipPath, $loaded['scope']);
        } catch (Throwable $e) {
            $rolledBack = self::rollback($safetyId);
            @unlink($lock);
            @unlink($loaded['sql']);

            $message = 'Phục hồi lỗi: ' . $e->getMessage() . ' ' . ($rolledBack
                ? 'Dữ liệu đã được hoàn tác về trạng thái trước khi phục hồi.'
                : 'Không tự hoàn tác được, hãy phục hồi thủ công từ bản "Tự động trước khi phục hồi" mới nhất.');
            Logger::error($message);
            BackupService::logRun($backupId, 'restore', 'failed', $started, $size, $message, $userId);
            return self::fail(500, $message);
        }
        @unlink($lock);
        @unlink($loaded['sql']);

        BackupService::logRun($backupId, 'restore', 'success', $started, $size, 'Phục hồi phạm vi: ' . (BackupService::SCOPE_LABELS[$loaded['scope']] ?? $loaded['scope']), $userId);
        Logger::activity('restore_backup', 'backup', 'Phục hồi dữ liệu (' . $loaded['scope'] . ')', 'success', $userId, 'backup', $backupId);

        return self::done(200, 'Đã phục hồi dữ liệu. Nếu tài khoản của bạn không còn trong bản sao lưu, bạn sẽ phải đăng nhập lại.', [
            'scope'     => $loaded['scope'],
            'safety_id' => $safetyId,
        ]);
    }

    /**
     * Mở ZIP, kiểm tra manifest, giải nén database.sql ra tệp tạm và kiểm tra từng dòng.
     * @return array{sql:string,scope:string}|string mảng khi hợp lệ, chuỗi là thông báo lỗi
     */
    private static function load(string $zipPath): array|string
    {
        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            return 'Tệp không phải bản sao lưu hợp lệ (không mở được ZIP).';
        }
        $password = BackupService::zipPassword();
        if ($password !== '') {
            $zip->setPassword($password);
        }

        $manifestRaw = $zip->getFromName('manifest.json');
        if ($manifestRaw === false) {
            $zip->close();
            return 'Không đọc được bản sao lưu: sai mật khẩu nén (kiểm tra zip_password trong config/app.php) hoặc tệp bị hỏng.';
        }
        $manifest = json_decode($manifestRaw, true);
        $tables   = is_array($manifest) && isset($manifest['scope']) && is_string($manifest['scope']) ? DumpService::tables($manifest['scope']) : null;

        if (!is_array($manifest) || ($manifest['format'] ?? '') !== 'HDDG-BACKUP' || (int) ($manifest['version'] ?? 0) !== 1 || $tables === null) {
            $zip->close();
            return 'Bản sao lưu không tương thích (sai định dạng hoặc phiên bản).';
        }
        $listed = isset($manifest['tables']) && is_array($manifest['tables']) ? $manifest['tables'] : [];
        if ($listed === [] || array_diff($listed, $tables) !== []) {
            $zip->close();
            return 'Bản sao lưu không tương thích (danh sách bảng không khớp phiên bản hiện tại).';
        }

        $sql = $zip->getFromName('database.sql');
        $zip->close();
        if ($sql === false) {
            return 'Bản sao lưu thiếu tệp dữ liệu database.sql.';
        }

        $tmpDir = STORAGE_PATH . '/tmp';
        if (!is_dir($tmpDir) && !@mkdir($tmpDir, 0775, true)) {
            return 'Không tạo được thư mục tạm.';
        }
        $tmpSql = $tmpDir . '/restore-' . bin2hex(random_bytes(6)) . '.sql';
        if (file_put_contents($tmpSql, $sql) === false) {
            return 'Không ghi được tệp tạm.';
        }

        $error = DumpService::validate($tmpSql, $listed);
        if ($error !== null) {
            @unlink($tmpSql);
            return 'Nội dung bản sao lưu không hợp lệ, chưa phục hồi gì. ' . $error;
        }
        return ['sql' => $tmpSql, 'scope' => $manifest['scope']];
    }

    /** Chép tệp đính kèm / ảnh đại diện trong ZIP về storage/uploads (tên tệp được kiểm tra chặt). */
    private static function restoreFiles(string $zipPath, string $scope): void
    {
        $subs = $scope === 'full' ? ['activities', 'avatars'] : ($scope === 'activities' ? ['activities'] : []);
        if ($subs === []) {
            return;
        }

        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            throw new RuntimeException('Không mở lại được ZIP để chép tệp đính kèm.');
        }
        if (BackupService::zipPassword() !== '') {
            $zip->setPassword(BackupService::zipPassword());
        }

        try {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entry = (string) $zip->getNameIndex($i);
                if (preg_match('#^uploads/(activities|avatars)/([A-Za-z0-9._-]+)$#', $entry, $m) !== 1 || !in_array($m[1], $subs, true)) {
                    continue;
                }
                $data = $zip->getFromIndex($i);
                if ($data === false) {
                    throw new RuntimeException("Không đọc được tệp {$entry} trong bản sao lưu.");
                }
                $dir = STORAGE_PATH . '/uploads/' . $m[1];
                if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
                    throw new RuntimeException('Không tạo được thư mục ' . $dir);
                }
                if (file_put_contents($dir . '/' . $m[2], $data) === false) {
                    throw new RuntimeException("Không ghi được tệp {$m[2]}.");
                }
            }
        } finally {
            $zip->close();
        }
    }

    /** Hoàn tác bằng bản sao lưu an toàn. @return bool true nếu hoàn tác thành công */
    private static function rollback(int $safetyBackupId): bool
    {
        try {
            $backup = Backup::find($safetyBackupId);
            $path   = $backup === null ? null : BackupService::absolutePath((string) $backup['file_path']);
            if ($path === null || !is_file($path)) {
                return false;
            }
            $loaded = self::load($path);
            if (is_string($loaded)) {
                return false;
            }
            DumpService::execute($loaded['sql']);
            self::restoreFiles($path, $loaded['scope']);
            @unlink($loaded['sql']);
            return true;
        } catch (Throwable $e) {
            Logger::error('Hoàn tác thất bại: ' . $e->getMessage());
            return false;
        }
    }

    private static function fail(int $status, string $message, array $errors = []): array
    {
        return ['ok' => false, 'status' => $status, 'message' => $message, 'errors' => $errors, 'item' => null];
    }

    private static function done(int $status, string $message, mixed $item): array
    {
        return ['ok' => true, 'status' => $status, 'message' => $message, 'errors' => [], 'item' => $item];
    }
}
