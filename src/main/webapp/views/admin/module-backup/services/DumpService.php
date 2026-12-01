<?php
/**
 * Xuất và nạp dữ liệu dạng SQL thuần bằng PHP (không phụ thuộc chương trình mysqldump, nên chạy được với
 * mọi bản MySQL/MariaDB). Tệp có định dạng "mỗi câu lệnh một dòng" để kiểm tra chặt trước khi nạp.
 *
 * AN TOÀN KHI PHỤC HỒI: tệp có thể đến từ bên ngoài (tải lên), nên validate() chỉ chấp nhận đúng các dạng câu lệnh
 * do write() sinh ra (SET, DROP TABLE, CREATE TABLE, INSERT chỉ chứa chuỗi/NULL), mỗi dòng đúng một câu lệnh,
 * và chỉ trên các bảng thuộc phạm vi. Bất kỳ dòng nào lạ thì từ chối toàn bộ tệp, chưa chạy câu nào.
 *
 * Không đưa vào bản sao lưu: password_resets (tạm thời), system_logs (nhật ký kiểm toán),
 * backups / backup_settings / backup_logs (chính dữ liệu sao lưu).
 */
final class DumpService
{
    public const FULL = [
        'roles', 'functions', 'role_permissions', 'users', 'classes', 'teacher_classes', 'students',
        'topics', 'lessons', 'activity_types', 'activities', 'activity_attachments', 'activity_questions',
        'activity_answers', 'activity_reviews', 'notifications', 'class_sessions', 'results', 'result_histories',
    ];
    public const ACTIVITIES = [
        'topics', 'lessons', 'activity_types', 'activities', 'activity_attachments',
        'activity_questions', 'activity_answers', 'activity_reviews',
    ];
    public const RESULTS = ['class_sessions', 'results', 'result_histories'];

    private const FORBIDDEN_IN_CREATE = '/\b(SELECT|INSERT|DROP|GRANT|SLEEP|BENCHMARK|LOAD_FILE|OUTFILE|DUMPFILE)\b/i';

    /** Danh sách bảng theo phạm vi; null nếu phạm vi không tồn tại. @return string[]|null */
    public static function tables(string $scope): ?array
    {
        return match ($scope) {
            'full'       => self::FULL,
            'activities' => self::ACTIVITIES,
            'results'    => self::RESULTS,
            default      => null,
        };
    }

    /** Ghi dữ liệu các bảng ra tệp SQL. @param string[] $tables */
    public static function write(string $path, array $tables): void
    {
        $pdo = Database::pdo();
        $h   = fopen($path, 'wb');
        if ($h === false) {
            throw new RuntimeException('Không ghi được tệp tạm ' . $path);
        }

        try {
            fwrite($h, "-- HDDG-BACKUP v1\n-- Tao luc " . date('Y-m-d H:i:s') . "\n");
            fwrite($h, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n");

            foreach ($tables as $table) {
                $row = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(PDO::FETCH_NUM);
                if ($row === false) {
                    throw new RuntimeException("Không đọc được cấu trúc bảng {$table}");
                }
                $create = preg_replace('/\s*[\r\n]+\s*/', ' ', (string) $row[1]);
                fwrite($h, "DROP TABLE IF EXISTS `{$table}`;\n{$create};\n");

                $stmt    = $pdo->query("SELECT * FROM `{$table}`");
                $columns = null;
                $batch   = [];
                while (($data = $stmt->fetch(PDO::FETCH_ASSOC)) !== false) {
                    if ($columns === null) {
                        $columns = '`' . implode('`, `', array_keys($data)) . '`';
                    }
                    $values = [];
                    foreach ($data as $value) {
                        $values[] = $value === null ? 'NULL' : $pdo->quote((string) $value);
                    }
                    $batch[] = '(' . implode(', ', $values) . ')';
                    if (count($batch) >= 100) {
                        fwrite($h, "INSERT INTO `{$table}` ({$columns}) VALUES " . implode(', ', $batch) . ";\n");
                        $batch = [];
                    }
                }
                if ($batch !== []) {
                    fwrite($h, "INSERT INTO `{$table}` ({$columns}) VALUES " . implode(', ', $batch) . ";\n");
                }
            }
            fwrite($h, "SET FOREIGN_KEY_CHECKS=1;\n");
        } finally {
            fclose($h);
        }
    }

    /**
     * Kiểm tra tệp SQL trước khi nạp.
     * @param string[] $allowedTables
     * @return string|null thông báo lỗi, hoặc null nếu hợp lệ
     */
    public static function validate(string $path, array $allowedTables): ?string
    {
        $h = fopen($path, 'rb');
        if ($h === false) {
            return 'Không đọc được tệp dữ liệu.';
        }
        $allowed = array_flip($allowedTables);
        $n = 0;
        $hasCreate = false;

        try {
            while (($line = fgets($h)) !== false) {
                $n++;
                $line = rtrim($line, "\r\n");
                if ($line === '' || str_starts_with($line, '-- ')) {
                    continue;
                }
                if (in_array($line, ['SET NAMES utf8mb4;', 'SET FOREIGN_KEY_CHECKS=0;', 'SET FOREIGN_KEY_CHECKS=1;'], true)) {
                    continue;
                }

                if (preg_match('/^DROP TABLE IF EXISTS `(\w+)`;$/', $line, $m) === 1) {
                    if (!isset($allowed[$m[1]])) {
                        return "Dòng {$n}: bảng {$m[1]} không thuộc phạm vi sao lưu.";
                    }
                    continue;
                }

                if (preg_match('/^CREATE TABLE `(\w+)` \(/', $line, $m) === 1) {
                    if (!isset($allowed[$m[1]])) {
                        return "Dòng {$n}: bảng {$m[1]} không thuộc phạm vi sao lưu.";
                    }
                    if (!self::singleStatement($line) || preg_match(self::FORBIDDEN_IN_CREATE, self::stripQuoted($line)) === 1) {
                        return "Dòng {$n}: câu lệnh tạo bảng không hợp lệ.";
                    }
                    $hasCreate = true;
                    continue;
                }

                if (preg_match('/^INSERT INTO `(\w+)` \(`\w+`(?:, `\w+`)*\) VALUES \(/', $line, $m) === 1) {
                    if (!isset($allowed[$m[1]])) {
                        return "Dòng {$n}: bảng {$m[1]} không thuộc phạm vi sao lưu.";
                    }
                    $valuesPart = substr($line, (int) strpos($line, ') VALUES (') + 9);
                    $rest       = str_replace('NULL', '', self::stripQuoted($valuesPart));
                    if (!self::singleStatement($line) || preg_match('/^[\s,();]*$/', $rest) !== 1) {
                        return "Dòng {$n}: câu lệnh chèn dữ liệu không hợp lệ.";
                    }
                    continue;
                }

                return "Dòng {$n}: câu lệnh không được phép trong tệp sao lưu.";
            }
        } finally {
            fclose($h);
        }

        return $hasCreate ? null : 'Tệp dữ liệu không chứa cấu trúc bảng nào.';
    }

    /** Chạy các câu lệnh của tệp đã qua validate(). Ném ngoại lệ khi có lỗi. */
    public static function execute(string $path): void
    {
        $pdo = Database::pdo();
        $h   = fopen($path, 'rb');
        if ($h === false) {
            throw new RuntimeException('Không đọc được tệp dữ liệu.');
        }
        try {
            while (($line = fgets($h)) !== false) {
                $line = rtrim($line, "\r\n");
                if ($line === '' || str_starts_with($line, '-- ')) {
                    continue;
                }
                $pdo->exec($line);
            }
        } finally {
            fclose($h);
            try {
                $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
            } catch (Throwable $e) {
                // bỏ qua: kết nối sẽ đóng cuối yêu cầu
            }
        }
    }

    /** Dòng chỉ chứa đúng một câu lệnh, kết thúc bằng ; và không có chú thích. */
    private static function singleStatement(string $line): bool
    {
        if (!str_ends_with($line, ';')) {
            return false;
        }
        $plain = self::stripQuoted($line);
        return substr_count($plain, ';') === 1
            && str_ends_with($plain, ';')
            && !str_contains($plain, '/*')
            && !str_contains($plain, '--')
            && !str_contains($plain, '#');
    }

    /** Bỏ nội dung trong nháy đơn và nháy ngược để phân tích phần còn lại của câu lệnh. */
    private static function stripQuoted(string $s): string
    {
        $out = '';
        $len = strlen($s);
        for ($i = 0; $i < $len; $i++) {
            $c = $s[$i];
            if ($c === "'" || $c === '`') {
                for ($i++; $i < $len; $i++) {
                    if ($c === "'" && $s[$i] === '\\') {
                        $i++;
                        continue;
                    }
                    if ($s[$i] === $c) {
                        if ($i + 1 < $len && $s[$i + 1] === $c) {   // nháy đôi: ký tự nháy nằm trong chuỗi
                            $i++;
                            continue;
                        }
                        break;
                    }
                }
                continue;
            }
            $out .= $c;
        }
        return $out;
    }
}
