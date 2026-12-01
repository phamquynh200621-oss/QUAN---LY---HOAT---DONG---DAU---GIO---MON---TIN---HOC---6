<?php
/**
 * Nghiệp vụ sao lưu (dòng 19, 20, 21; MDVII1.1 sao lưu thủ công, 1.2 cấu hình tự động, 1.3 quản lý danh sách).
 *
 * Bản sao lưu là một tệp ZIP chứa: manifest.json (phiên bản, phạm vi, danh sách bảng), database.sql (dữ liệu)
 * và thư mục uploads/ (tệp đính kèm hoạt động, ảnh đại diện) tùy phạm vi.
 * Phạm vi: full (toàn bộ) · activities (hoạt động, danh mục chủ đề/bài học/hình thức, câu hỏi, tệp) · results (phiên và kết quả).
 * Mã hóa: nếu config app.backup.zip_password có giá trị thì ZIP được mã hóa AES-256; để trống thì không mã hóa.
 * Lưu tại thư mục cấu hình (mặc định storage/backups, ngoài thư mục public); lưu SHA-256 để kiểm tra toàn vẹn khi phục hồi.
 * Sao lưu tự động: scripts/backup_cron.php chạy bằng Windows Task Scheduler, tự quyết định đã tới kỳ hay chưa.
 * Mỗi lần sao lưu ghi một dòng backup_logs (BackupRun). Bản tự động cũ hơn max_keep bị dọn; bản thủ công không bao giờ tự xóa.
 *
 * Kết quả: ['ok'=>bool, 'status'=>int, 'message'=>string, 'errors'=>array, 'item'=>mixed]
 */
final class BackupService
{
    public const PER_PAGE = 20;
    public const SCOPE_LABELS = [
        'full'       => 'Toàn bộ dữ liệu',
        'activities' => 'Hoạt động (kèm danh mục, câu hỏi, tệp)',
        'results'    => 'Phiên và kết quả học sinh',
    ];
    public const TYPE_LABELS = ['manual' => 'Thủ công', 'auto' => 'Tự động'];

    // ======================= Điều kiện môi trường =======================

    public static function zipAvailable(): bool
    {
        return class_exists('ZipArchive');
    }

    public static function zipPassword(): string
    {
        return (string) Config::get('app.backup.zip_password', '');
    }

    // ======================= Tạo bản sao lưu =======================

    public static function create(string $scope, string $type, string $note = '', ?int $userId = null): array
    {
        $tables = DumpService::tables($scope);
        if ($tables === null) {
            return self::fail(422, 'Phạm vi sao lưu không hợp lệ.');
        }
        if (!self::zipAvailable()) {
            return self::fail(500, 'PHP chưa bật extension zip. Mở php.ini, bật dòng extension=zip rồi khởi động lại Apache.');
        }
        $note = mb_substr(trim($note), 0, 255);

        @set_time_limit(300);
        $started = date('Y-m-d H:i:s');
        $dir     = self::ensureDir();
        if ($dir === null) {
            return self::fail(500, 'Không tạo được thư mục lưu bản sao lưu.');
        }

        $name    = 'hddg-' . date('Ymd-His') . "-{$scope}-{$type}.zip";
        $zipPath = $dir . '/' . $name;
        $tmpDir  = STORAGE_PATH . '/tmp';
        $tmpSql  = $tmpDir . '/dump-' . bin2hex(random_bytes(6)) . '.sql';

        try {
            if (!is_dir($tmpDir) && !@mkdir($tmpDir, 0775, true)) {
                throw new RuntimeException('Không tạo được thư mục tạm.');
            }
            DumpService::write($tmpSql, $tables);

            $zip = new ZipArchive();
            if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Không tạo được tệp ZIP.');
            }
            $zip->addFile($tmpSql, 'database.sql');
            $zip->addFromString('manifest.json', json_encode([
                'format'     => 'HDDG-BACKUP',
                'version'    => 1,
                'scope'      => $scope,
                'tables'     => $tables,
                'created_at' => $started,
            ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
            self::addUploads($zip, $scope);

            $password = self::zipPassword();
            if ($password !== '' && defined('ZipArchive::EM_AES_256')) {
                $zip->setPassword($password);
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $zip->setEncryptionIndex($i, ZipArchive::EM_AES_256);
                }
            }
            if ($zip->close() !== true) {
                throw new RuntimeException('Không ghi được tệp ZIP.');
            }
        } catch (Throwable $e) {
            @unlink($zipPath);
            @unlink($tmpSql);
            self::logRun(null, 'backup', 'failed', $started, null, $e->getMessage(), $userId);
            Logger::error('Sao lưu thất bại: ' . $e->getMessage());
            return self::fail(500, 'Sao lưu thất bại: ' . $e->getMessage());
        }
        @unlink($tmpSql);

        $size     = (int) filesize($zipPath);
        $checksum = (string) hash_file('sha256', $zipPath);
        $id = Backup::add($name, self::relativePath($zipPath), $scope, $type, $note === '' ? null : $note, $size, $checksum, $userId);

        self::logRun($id, 'backup', 'success', $started, $size, $note !== '' ? $note : self::SCOPE_LABELS[$scope], $userId);
        Logger::activity('create_backup', 'backup', 'Sao lưu ' . self::SCOPE_LABELS[$scope] . " ({$type}): {$name}", 'success', $userId, 'backup', $id);

        if ($type === 'auto') {
            self::enforceRetention();
        }
        return self::done(201, 'Đã tạo bản sao lưu.', self::present(Backup::find($id) ?? []));
    }

    /** Thêm tệp đính kèm / ảnh đại diện vào ZIP theo phạm vi. */
    private static function addUploads(ZipArchive $zip, string $scope): void
    {
        $dirs = $scope === 'full' ? ['activities', 'avatars'] : ($scope === 'activities' ? ['activities'] : []);
        foreach ($dirs as $sub) {
            foreach (glob(STORAGE_PATH . '/uploads/' . $sub . '/*') ?: [] as $file) {
                if (is_file($file) && preg_match('/^[A-Za-z0-9._-]+$/', basename($file)) === 1) {
                    $zip->addFile($file, 'uploads/' . $sub . '/' . basename($file));
                }
            }
        }
    }

    // ======================= Danh sách, tải, xóa =======================

    /**
     * @param array<string,mixed> $input
     * @return array{items:array,filters:array,pager:array}
     */
    public static function list(array $input): array
    {
        $date = static function (string $k) use ($input): ?string {
            $text = isset($input[$k]) && is_scalar($input[$k]) ? trim((string) $input[$k]) : '';
            $d = DateTime::createFromFormat('Y-m-d', $text);
            return ($d !== false && $d->format('Y-m-d') === $text) ? $text : null;
        };
        $type = isset($input['type']) && is_string($input['type']) && isset(self::TYPE_LABELS[$input['type']]) ? $input['type'] : null;
        $filters = ['from' => $date('from'), 'to' => $date('to'), 'type' => $type];

        $total = Backup::count($filters);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page  = min($pages, max(1, (int) ($input['page'] ?? 1)));

        $items = array_map([self::class, 'present'], Backup::search($filters, self::PER_PAGE, ($page - 1) * self::PER_PAGE));
        return ['items' => $items, 'filters' => $filters, 'pager' => ['page' => $page, 'pages' => $pages, 'total' => $total, 'per_page' => self::PER_PAGE]];
    }

    /** Đường dẫn tuyệt đối và tên tệp để tải về; null nếu không có hoặc tệp đã mất. @return array{path:string,name:string}|null */
    public static function fileFor(int $id): ?array
    {
        $backup = Backup::find($id);
        if ($backup === null) {
            return null;
        }
        $path = self::absolutePath((string) $backup['file_path']);
        return ($path !== null && is_file($path)) ? ['path' => $path, 'name' => (string) $backup['file_name']] : null;
    }

    public static function delete(int $id): array
    {
        $backup = Backup::find($id);
        if ($backup === null) {
            return self::fail(404, 'Không tìm thấy bản sao lưu.');
        }
        $path = self::absolutePath((string) $backup['file_path']);
        if ($path !== null && is_file($path) && !@unlink($path)) {
            return self::fail(500, 'Không xóa được tệp sao lưu trên ổ đĩa. Kiểm tra quyền ghi của thư mục.');
        }
        Backup::remove($id);
        Logger::activity('delete_backup', 'backup', 'Xóa bản sao lưu: ' . $backup['file_name'], 'success', null, 'backup', $id);
        return self::done(200, 'Đã xóa bản sao lưu và tệp trên ổ đĩa.', null);
    }

    /** Xóa các bản tự động cũ vượt quá max_keep. */
    private static function enforceRetention(): void
    {
        $keep = (int) BackupSetting::get()['max_keep'];
        foreach (Backup::autoBeyond($keep) as $old) {
            $path = self::absolutePath((string) $old['file_path']);
            if ($path !== null && is_file($path)) {
                @unlink($path);
            }
            Backup::remove((int) $old['id']);
        }
    }

    // ======================= Cấu hình tự động =======================

    /** @return array<string,mixed> */
    public static function settings(): array
    {
        $s = BackupSetting::get();
        return [
            'frequency'    => $s['frequency'],
            'run_time'     => substr((string) $s['run_time'], 0, 5),
            'storage_path' => $s['storage_path'],
            'max_keep'     => (int) $s['max_keep'],
            'enabled'      => (bool) $s['enabled'],
        ];
    }

    /** @param array<string,mixed> $input */
    public static function saveSettings(array $input, int $userId): array
    {
        $text = static fn (string $k): string => isset($input[$k]) && is_scalar($input[$k]) ? trim((string) $input[$k]) : '';
        $errors = [];

        $frequency = $text('frequency');
        if (!in_array($frequency, ['daily', 'weekly'], true)) {
            $errors['frequency'] = 'Hãy chọn tần suất hằng ngày hoặc hằng tuần.';
        }
        $time = $text('run_time');
        if (preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time) !== 1) {
            $errors['run_time'] = 'Giờ chạy phải có dạng HH:MM, ví dụ 02:00.';
        }
        $path = str_replace('\\', '/', $text('storage_path'));
        if ($path === '' || preg_match('#^[A-Za-z0-9_./-]+$#', $path) !== 1 || str_contains($path, '..') || str_starts_with($path, '/')) {
            $errors['storage_path'] = 'Thư mục lưu phải là đường dẫn tương đối trong dự án (chữ không dấu, số, / _ - .), ví dụ storage/backups.';
        }
        $keep = $text('max_keep');
        if (!ctype_digit($keep) || (int) $keep < 1 || (int) $keep > 100) {
            $errors['max_keep'] = 'Số bản giữ lại phải từ 1 đến 100.';
        }
        if ($errors !== []) {
            return self::fail(422, 'Vui lòng kiểm tra lại cấu hình.', $errors);
        }

        $path = trim($path, '/');
        // Thử tạo thư mục để báo lỗi sớm nếu không ghi được (ví dụ thiếu dung lượng/quyền)
        $abs = BASE_PATH . '/' . $path;
        if (!is_dir($abs) && !@mkdir($abs, 0775, true)) {
            return self::fail(422, 'Không tạo được thư mục lưu. Kiểm tra quyền ghi.', ['storage_path' => 'Không tạo được thư mục này.']);
        }

        BackupSetting::save([
            'frequency'    => $frequency,
            'run_time'     => $time . ':00',
            'storage_path' => $path,
            'max_keep'     => (int) $keep,
            'enabled'      => !empty($input['enabled']) && (string) $input['enabled'] !== '0' ? 1 : 0,
        ], $userId);

        Logger::activity('update_backup_settings', 'backup', 'Cập nhật cấu hình sao lưu tự động', 'success', $userId);
        return self::done(200, 'Đã lưu cấu hình sao lưu tự động.', self::settings());
    }

    /**
     * Gọi bởi scripts/backup_cron.php: chạy sao lưu tự động nếu đã bật và đã tới kỳ.
     * @return array{ran:bool,message:string}
     */
    public static function runScheduled(): array
    {
        $s = self::settings();
        if (!$s['enabled']) {
            return ['ran' => false, 'message' => 'Sao lưu tự động đang tắt.'];
        }

        $now = time();
        if ($now < (int) strtotime(date('Y-m-d') . ' ' . $s['run_time'] . ':00')) {
            return ['ran' => false, 'message' => 'Chưa tới giờ chạy hôm nay (' . $s['run_time'] . ').'];
        }
        $interval = $s['frequency'] === 'weekly' ? 604800 : 86400;
        $last     = Backup::lastAutoTimestamp();
        if ($last !== null && ($now - $last) < ($interval - 3600)) {
            return ['ran' => false, 'message' => 'Chưa tới kỳ sao lưu tiếp theo.'];
        }

        $result = self::create('full', 'auto', 'Sao lưu tự động', null);
        return ['ran' => $result['ok'], 'message' => $result['message']];
    }

    // ======================= Hỗ trợ (dùng chung với RestoreService) =======================

    /** Ghi backup_logs mà không làm hỏng luồng chính nếu lỗi (ví dụ người thực hiện không còn sau khi phục hồi). */
    public static function logRun(?int $backupId, string $operation, string $status, string $startedAt, ?int $size, ?string $message, ?int $userId): void
    {
        try {
            BackupRun::log($backupId, $operation, $status, $startedAt, date('Y-m-d H:i:s'), $size, $message, $userId);
        } catch (Throwable $e) {
            Logger::error('Không ghi được backup_logs: ' . $e->getMessage());
        }
    }

    public static function absolutePath(string $relative): ?string
    {
        $relative = str_replace('\\', '/', $relative);
        if ($relative === '' || str_contains($relative, '..') || str_starts_with($relative, '/')) {
            return null;
        }
        return BASE_PATH . '/' . $relative;
    }

    private static function relativePath(string $absolute): string
    {
        $base = str_replace('\\', '/', BASE_PATH) . '/';
        $abs  = str_replace('\\', '/', $absolute);
        return str_starts_with($abs, $base) ? substr($abs, strlen($base)) : $abs;
    }

    private static function ensureDir(): ?string
    {
        $path = (string) BackupSetting::get()['storage_path'];
        $abs  = (self::absolutePath($path) ?? STORAGE_PATH . '/backups');
        if (!is_dir($abs) && !@mkdir($abs, 0775, true)) {
            return null;
        }
        $guard = $abs . '/.htaccess';
        if (!is_file($guard)) {
            @file_put_contents($guard, "Require all denied\n");
        }
        return rtrim(str_replace('\\', '/', $abs), '/');
    }

    /**
     * @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    private static function present(array $row): array
    {
        if ($row === []) {
            return [];
        }
        $path   = self::absolutePath((string) $row['file_path']);
        $exists = $path !== null && is_file($path);
        $intact = $exists && (int) filesize($path) === (int) $row['file_size'];

        return [
            'id'            => (int) $row['id'],
            'file_name'     => $row['file_name'],
            'scope'         => $row['scope'],
            'scope_label'   => self::SCOPE_LABELS[$row['scope']] ?? $row['scope'],
            'type'          => $row['type'],
            'type_label'    => self::TYPE_LABELS[$row['type']] ?? $row['type'],
            'note'          => (string) $row['note'],
            'file_size'     => (int) $row['file_size'],
            'size_label'    => self::formatBytes((int) $row['file_size']),
            'created_at'    => $row['created_at'],
            'creator_name'  => (string) $row['creator_name'],
            'exists'        => $exists,
            'integrity'     => !$exists ? 'missing' : ($intact ? 'ok' : 'changed'),
        ];
    }

    private static function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes . ' B';
        }
        if ($bytes < 1048576) {
            return number_format($bytes / 1024, 1, ',', '.') . ' KB';
        }
        return number_format($bytes / 1048576, 1, ',', '.') . ' MB';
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
