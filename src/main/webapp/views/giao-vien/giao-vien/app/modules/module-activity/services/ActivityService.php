<?php
/**
 * Nghiệp vụ hoạt động khởi động (dòng 7, 8, 9 của bảng phân quyền).
 *
 * MDII1.1 Thêm hoạt động
 *   Input : tên, mô tả, nội dung, chủ đề, bài học, hình thức, bộ câu hỏi và đáp án, tệp đính kèm
 *   Process: kiểm tra bắt buộc, bài học thuộc chủ đề, tệp hợp lệ; lưu cả hoạt động, câu hỏi, đáp án, tệp trong một giao dịch
 *   Output: hoạt động mới với trạng thái theo vai trò (G1): Admin = đã duyệt, Tổ trưởng = chờ cấp trường, Giáo viên = chờ tổ trưởng
 * MDII1.2 Sửa hoạt động
 *   Giáo viên chỉ sửa hoạt động của mình, Tổ trưởng sửa toàn tổ, Admin sửa tất cả (phạm vi lấy từ bảng phân quyền).
 *   Sau khi sửa, hoạt động của người không phải Admin phải duyệt lại (G2) từ cấp của người sửa.
 * MDII1.3 Xóa hoạt động: xóa mềm (chuyển sang "ngừng sử dụng").
 * MDII2.1 / 2.2 Xem chi tiết và tệp đính kèm: người xem chỉ thấy hoạt động được phép (xem visibility()).
 *
 * Kết quả trả về: ['ok'=>bool, 'status'=>int, 'message'=>string, 'errors'=>array, 'item'=>mixed]
 */
final class ActivityService
{
    public const STATUS_LABELS = [
        'pending_team'   => 'Chờ tổ trưởng duyệt',
        'pending_school' => 'Chờ cấp trường duyệt',
        'approved'       => 'Đã duyệt',
        'rejected'       => 'Bị từ chối',
        'need_edit'      => 'Cần chỉnh sửa',
        'inactive'       => 'Ngừng sử dụng',
    ];

    public const STATUS_BADGES = [
        'pending_team'   => 'text-bg-warning',
        'pending_school' => 'text-bg-warning',
        'approved'       => 'text-bg-success',
        'rejected'       => 'text-bg-danger',
        'need_edit'      => 'text-bg-info',
        'inactive'       => 'text-bg-secondary',
    ];

    private const MAX_QUESTIONS = 50;
    private const MAX_ANSWERS   = 8;
    private const MAX_FILES     = 10;

    private const EXT_MIME = [
        'pdf'  => 'application/pdf',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'png'  => 'image/png',
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'mp4'  => 'video/mp4',
        'zip'  => 'application/zip',
    ];

    // ======================= Quyền xem / sửa =======================

    /**
     * Điều kiện SQL giới hạn hoạt động người dùng hiện tại được xem (module-search dùng lại).
     * Admin: tất cả; Phó Hiệu trưởng và Tổ trưởng: mọi hoạt động chưa ngừng sử dụng;
     * Giáo viên: hoạt động đã duyệt và hoạt động của chính mình.
     * @return array{0:string,1:array<int,mixed>} [mệnh đề SQL, tham số]
     */
    public static function visibility(string $alias = 'a'): array
    {
        $role = Auth::user()['role_code'] ?? '';
        if ($role === 'ADMIN') {
            return ['1 = 1', []];
        }
        if ($role === 'GV') {
            return ["({$alias}.status <> 'inactive' AND ({$alias}.status = 'approved' OR {$alias}.created_by = ?))", [(int) Auth::id()]];
        }
        return ["{$alias}.status <> 'inactive'", []];
    }

    /** @param array<string,mixed> $activity */
    public static function canView(array $activity): bool
    {
        $role = Auth::user()['role_code'] ?? '';
        if ($role === 'ADMIN') {
            return true;
        }
        if ($activity['status'] === 'inactive') {
            return false;
        }
        if ($role === 'GV') {
            return $activity['status'] === 'approved' || (int) $activity['created_by'] === (int) Auth::id();
        }
        return true;
    }

    /** @param array<string,mixed> $activity */
    public static function canEdit(array $activity): bool
    {
        if (!in_array(Permission::level(8), ['T', 'Q'], true) || $activity['status'] === 'inactive') {
            return false;
        }
        return Permission::scope(8) === 'own' ? (int) $activity['created_by'] === (int) Auth::id() : true;
    }

    /** Trạng thái ban đầu khi tạo (G1). */
    private static function initialStatus(): string
    {
        return match (Auth::user()['role_code'] ?? '') {
            'ADMIN' => 'approved',
            'TTCM'  => 'pending_school',
            default => 'pending_team',
        };
    }

    /** Trạng thái sau khi sửa (G2); null = giữ nguyên (Admin). */
    private static function statusAfterEdit(): ?string
    {
        return match (Auth::user()['role_code'] ?? '') {
            'ADMIN' => null,
            'TTCM'  => 'pending_school',
            default => 'pending_team',
        };
    }

    /** Dòng ghi chú dưới nút Lưu của form. */
    public static function submitNote(bool $editing): string
    {
        $role = Auth::user()['role_code'] ?? '';
        if ($role === 'ADMIN') {
            return 'Hoạt động do Admin tạo hoặc sửa được duyệt ngay.';
        }
        $next = $role === 'TTCM' ? 'cấp trường (Phó Hiệu trưởng)' : 'Tổ trưởng, sau đó đến cấp trường';
        return ($editing ? 'Sau khi lưu, hoạt động phải được duyệt lại: ' : 'Sau khi lưu, hoạt động chờ duyệt: ') . $next . '.';
    }

    /** Các danh sách chọn cho form. @return array{topics:array,lessons:array,types:array} */
    public static function formOptions(): array
    {
        return ['topics' => Activity::topics(), 'lessons' => Activity::lessons(), 'types' => Activity::types()];
    }

    // ======================= Đọc =======================

    /** Chi tiết hoạt động kèm câu hỏi, đáp án, tệp; null nếu không có hoặc không được xem. @return array<string,mixed>|null */
    public static function find(int $id): ?array
    {
        $row = Activity::findById($id);
        if ($row === null || !self::canView($row)) {
            return null;
        }
        return self::present($row);
    }

    /** Tệp đính kèm nếu người dùng được xem hoạt động chứa nó. @return array<string,mixed>|null */
    public static function attachmentForDownload(int $attachmentId): ?array
    {
        $attachment = Activity::findAttachment($attachmentId);
        if ($attachment === null) {
            return null;
        }
        $activity = Activity::findById((int) $attachment['activity_id']);
        return ($activity !== null && self::canView($activity)) ? $attachment : null;
    }

    public static function attachmentPath(string $storedName): string
    {
        return STORAGE_PATH . '/uploads/activities/' . basename($storedName);
    }

    public static function mimeForExtension(string $ext): string
    {
        return self::EXT_MIME[strtolower($ext)] ?? 'application/octet-stream';
    }

    // ======================= Ghi =======================

    /**
     * @param array<string,mixed> $input
     * @param array<string,mixed>|null $files $_FILES['files']
     */
    public static function create(array $input, ?array $files): array
    {
        [$data, $questions, $errors] = self::sanitize($input, null);
        $uploads = self::normalizeFiles($files);
        if (($fileError = self::validateFiles($uploads, 0)) !== null) {
            $errors['files'] = $fileError;
        }
        if ($errors !== []) {
            return self::fail(422, 'Vui lòng kiểm tra lại thông tin.', $errors);
        }

        $data['created_by'] = (int) Auth::id();
        $data['status']     = self::initialStatus();

        $moved = [];
        try {
            $id = Database::transaction(static function () use ($data, $questions, $uploads, &$moved): int {
                $newId = Activity::add($data);
                Activity::replaceQuestions($newId, $questions);
                self::storeFiles($newId, $uploads, $moved);
                return $newId;
            });
        } catch (Throwable $e) {
            foreach ($moved as $path) {
                @unlink($path);
            }
            Logger::error('Không lưu được hoạt động: ' . $e->getMessage());
            return self::fail(500, 'Không lưu được hoạt động. Hãy thử lại.');
        }

        Logger::activity('create_activity', 'activity', 'Thêm hoạt động: ' . $data['title'], 'success', null, 'activity', $id);
        return self::done(201, 'Đã lưu hoạt động.', self::find($id));
    }

    /**
     * @param array<string,mixed> $input
     * @param array<string,mixed>|null $files
     */
    public static function update(int $id, array $input, ?array $files): array
    {
        $existing = Activity::findById($id);
        if ($existing === null || !self::canView($existing)) {
            return self::fail(404, 'Không tìm thấy hoạt động.');
        }
        if (!self::canEdit($existing)) {
            return self::fail(403, 'Bạn không có quyền sửa hoạt động này.');
        }

        [$data, $questions, $errors] = self::sanitize($input, $existing);

        // Tệp xóa (chỉ tính tệp thuộc hoạt động này) và tệp thêm
        $current   = Activity::attachments($id);
        $currentId = array_map('intval', array_column($current, 'id'));
        $remove    = array_values(array_intersect(self::intList($input['remove_file_ids'] ?? []), $currentId));
        $uploads   = self::normalizeFiles($files);
        if (($fileError = self::validateFiles($uploads, count($current) - count($remove))) !== null) {
            $errors['files'] = $fileError;
        }
        if ($errors !== []) {
            return self::fail(422, 'Vui lòng kiểm tra lại thông tin.', $errors);
        }

        $newStatus = self::statusAfterEdit();
        if ($newStatus !== null) {
            $data['status'] = $newStatus;
        }

        $moved   = [];
        $removed = [];
        try {
            Database::transaction(static function () use ($id, $data, $questions, $uploads, $remove, &$moved, &$removed): void {
                Activity::change($id, $data);
                Activity::replaceQuestions($id, $questions);
                $removed = Activity::removeAttachments($id, $remove);
                self::storeFiles($id, $uploads, $moved);
            });
        } catch (Throwable $e) {
            foreach ($moved as $path) {
                @unlink($path);
            }
            Logger::error('Không sửa được hoạt động #' . $id . ': ' . $e->getMessage());
            return self::fail(500, 'Không lưu được thay đổi. Hãy thử lại.');
        }

        foreach ($removed as $stored) {
            @unlink(self::attachmentPath((string) $stored));   // chỉ xóa tệp sau khi giao dịch đã thành công
        }

        Logger::activity('update_activity', 'activity', 'Sửa hoạt động: ' . $data['title'], 'success', null, 'activity', $id);
        return self::done(200, 'Đã cập nhật hoạt động.', self::find($id));
    }

    public static function delete(int $id): array
    {
        $existing = Activity::findById($id);
        if ($existing === null || !self::canView($existing)) {
            return self::fail(404, 'Không tìm thấy hoạt động.');
        }
        if (!self::canEdit($existing)) {
            return self::fail(403, 'Bạn không có quyền xóa hoạt động này.');
        }

        Activity::softDelete($id);
        Logger::activity('delete_activity', 'activity', 'Xóa hoạt động: ' . $existing['title'], 'success', null, 'activity', $id);
        return self::done(200, 'Đã xóa hoạt động.', null);
    }

    // ======================= Kiểm tra dữ liệu =======================

    /**
     * @param array<string,mixed> $input
     * @param array<string,mixed>|null $existing hoạt động đang sửa (null khi tạo)
     * @return array{0:array<string,mixed>,1:array<int,array<string,mixed>>,2:array<string,string>}
     */
    private static function sanitize(array $input, ?array $existing): array
    {
        $text = static fn (string $key): string => isset($input[$key]) && is_scalar($input[$key]) ? trim((string) $input[$key]) : '';

        $strings = ['title' => $text('title'), 'description' => $text('description'), 'content' => $text('content')];
        $errors  = Validator::validate(
            $strings,
            ['title' => 'required|max:255', 'description' => 'max:5000', 'content' => 'max:20000'],
            ['title' => 'Tên hoạt động', 'description' => 'Mô tả', 'content' => 'Nội dung']
        );

        $topicId  = ctype_digit($text('topic_id'))  ? (int) $text('topic_id')  : 0;
        $lessonId = ctype_digit($text('lesson_id')) ? (int) $text('lesson_id') : 0;
        $typeId   = ctype_digit($text('type_id'))   ? (int) $text('type_id')   : 0;

        if ($topicId < 1) {
            $errors['topic_id'] = 'Hãy chọn chủ đề.';
        }
        if ($lessonId < 1) {
            $errors['lesson_id'] = 'Hãy chọn bài học.';
        }
        if ($topicId > 0 && $lessonId > 0) {
            $pair = Activity::lessonInTopic($lessonId, $topicId);
            if ($pair === null) {
                $errors['lesson_id'] = 'Bài học không thuộc chủ đề đã chọn.';
            } else {
                $changed = $existing === null || (int) $existing['topic_id'] !== $topicId || (int) $existing['lesson_id'] !== $lessonId;
                if ($changed && ($pair['lesson_status'] !== 'active' || $pair['topic_status'] !== 'active')) {
                    $errors['lesson_id'] = 'Chủ đề hoặc bài học này đã ngừng sử dụng.';
                }
            }
        }

        if ($typeId < 1) {
            $errors['type_id'] = 'Hãy chọn hình thức hoạt động.';
        } else {
            $type = Activity::typeInfo($typeId);
            if ($type === null) {
                $errors['type_id'] = 'Hình thức hoạt động không hợp lệ.';
            } elseif ($type['status'] !== 'active' && ($existing === null || (int) $existing['type_id'] !== $typeId)) {
                $errors['type_id'] = 'Hình thức này đã ngừng sử dụng.';
            }
        }

        [$questions, $questionError] = self::parseQuestions($input['questions'] ?? []);
        if ($questionError !== null) {
            $errors['questions'] = $questionError;
        }

        $data = [
            'title'       => $strings['title'],
            'description' => $strings['description'] === '' ? null : $strings['description'],
            'content'     => $strings['content'] === '' ? null : $strings['content'],
            'topic_id'    => $topicId,
            'lesson_id'   => $lessonId,
            'type_id'     => $typeId,
        ];
        return [$data, $questions, $errors];
    }

    /**
     * Bộ câu hỏi gửi lên là mảng (JSON) hoặc chuỗi JSON (form multipart).
     * @return array{0:array<int,array<string,mixed>>,1:?string} [câu hỏi đã chuẩn hóa, thông báo lỗi]
     */
    private static function parseQuestions(mixed $raw): array
    {
        if (is_string($raw)) {
            $raw = trim($raw) === '' ? [] : json_decode($raw, true);
        }
        if (!is_array($raw)) {
            return [[], 'Dữ liệu câu hỏi không hợp lệ.'];
        }
        if (count($raw) > self::MAX_QUESTIONS) {
            return [[], 'Mỗi hoạt động tối đa ' . self::MAX_QUESTIONS . ' câu hỏi.'];
        }

        $questions = [];
        foreach (array_values($raw) as $i => $q) {
            $n = $i + 1;
            if (!is_array($q)) {
                return [[], "Câu hỏi số {$n} không hợp lệ."];
            }
            $text = isset($q['text']) && is_scalar($q['text']) ? trim((string) $q['text']) : '';
            $explanation = isset($q['explanation']) && is_scalar($q['explanation']) ? trim((string) $q['explanation']) : '';
            if ($text === '') {
                return [[], "Câu hỏi số {$n} chưa có nội dung."];
            }
            if (mb_strlen($text) > 1000 || mb_strlen($explanation) > 1000) {
                return [[], "Câu hỏi số {$n} hoặc phần giải thích dài quá 1000 ký tự."];
            }

            $rawAnswers = isset($q['answers']) && is_array($q['answers']) ? array_values($q['answers']) : [];
            if (count($rawAnswers) > self::MAX_ANSWERS) {
                return [[], "Câu hỏi số {$n} có quá " . self::MAX_ANSWERS . ' đáp án.'];
            }

            $answers    = [];
            $hasCorrect = false;
            foreach ($rawAnswers as $a) {
                $answerText = is_array($a) && isset($a['text']) && is_scalar($a['text']) ? trim((string) $a['text']) : '';
                if ($answerText === '') {
                    return [[], "Câu hỏi số {$n} có đáp án để trống."];
                }
                if (mb_strlen($answerText) > 500) {
                    return [[], "Câu hỏi số {$n} có đáp án dài quá 500 ký tự."];
                }
                $correct    = filter_var($a['is_correct'] ?? false, FILTER_VALIDATE_BOOLEAN);
                $hasCorrect = $hasCorrect || $correct;
                $answers[]  = ['text' => $answerText, 'is_correct' => $correct];
            }
            if ($answers !== [] && !$hasCorrect) {
                return [[], "Câu hỏi số {$n} cần ít nhất một đáp án đúng."];
            }
            $questions[] = ['text' => $text, 'explanation' => $explanation, 'answers' => $answers];
        }
        return [$questions, null];
    }

    /** @return int[] */
    private static function intList(mixed $value): array
    {
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            $value   = is_array($decoded) ? $decoded : ($value === '' ? [] : explode(',', $value));
        }
        if (!is_array($value)) {
            return [];
        }
        $ints = [];
        foreach ($value as $item) {
            if (is_scalar($item) && ctype_digit((string) $item) && (int) $item > 0) {
                $ints[(int) $item] = (int) $item;
            }
        }
        return array_values($ints);
    }

    // ======================= Tệp đính kèm =======================

    /**
     * Chuẩn hóa $_FILES['files'] (một tệp hoặc nhiều tệp) thành danh sách, bỏ qua ô không chọn tệp.
     * @param array<string,mixed>|null $files
     * @return array<int,array{name:string,tmp_name:string,size:int,error:int}>
     */
    private static function normalizeFiles(?array $files): array
    {
        if ($files === null || !isset($files['name'])) {
            return [];
        }
        if (!is_array($files['name'])) {
            $files = array_map(static fn ($v): array => [$v], $files);
        }

        $list = [];
        foreach ($files['name'] as $i => $name) {
            $error = (int) ($files['error'][$i] ?? UPLOAD_ERR_NO_FILE);
            if ($error === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $list[] = [
                'name'     => (string) $name,
                'tmp_name' => (string) ($files['tmp_name'][$i] ?? ''),
                'size'     => (int) ($files['size'][$i] ?? 0),
                'error'    => $error,
            ];
        }
        return $list;
    }

    /** @param array<int,array{name:string,tmp_name:string,size:int,error:int}> $uploads @return string|null thông báo lỗi */
    private static function validateFiles(array $uploads, int $keepCount): ?string
    {
        $maxSize = (int) Config::get('app.upload.max_size', 10 * 1024 * 1024);
        $allowed = (array) Config::get('app.upload.allowed_ext', array_keys(self::EXT_MIME));

        if ($keepCount + count($uploads) > self::MAX_FILES) {
            return 'Mỗi hoạt động tối đa ' . self::MAX_FILES . ' tệp đính kèm.';
        }
        foreach ($uploads as $file) {
            $name = $file['name'];
            if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $file['size'] > $maxSize) {
                return "Tệp «{$name}» vượt quá " . round($maxSize / 1048576) . ' MB.';
            }
            if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
                return "Tệp «{$name}» tải lên thất bại.";
            }
            if (!in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), $allowed, true)) {
                return "Tệp «{$name}» không thuộc loại cho phép (" . implode(', ', $allowed) . ').';
            }
        }
        return null;
    }

    /**
     * Lưu tệp vào storage/uploads/activities với tên ngẫu nhiên, ghi bảng activity_attachments.
     * @param array<int,array{name:string,tmp_name:string,size:int,error:int}> $uploads
     * @param string[] $moved ghi lại đường dẫn đã lưu để hoàn tác khi lỗi
     */
    private static function storeFiles(int $activityId, array $uploads, array &$moved): void
    {
        if ($uploads === []) {
            return;
        }
        $dir = STORAGE_PATH . '/uploads/activities';
        if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
            throw new RuntimeException('Không tạo được thư mục ' . $dir);
        }

        foreach ($uploads as $file) {
            $ext    = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $stored = bin2hex(random_bytes(16)) . '.' . $ext;
            $path   = $dir . '/' . $stored;
            if (!move_uploaded_file($file['tmp_name'], $path)) {
                throw new RuntimeException('Không lưu được tệp ' . $file['name']);
            }
            $moved[] = $path;
            Activity::addAttachment($activityId, mb_substr($file['name'], 0, 255), $stored, self::mimeForExtension($ext), $file['size']);
        }
    }

    // ======================= Trình bày =======================

    /**
     * @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    private static function present(array $row): array
    {
        $id = (int) $row['id'];

        $questions = array_map(static fn (array $q): array => [
            'id'          => (int) $q['id'],
            'text'        => $q['question_text'],
            'explanation' => (string) $q['explanation'],
            'answers'     => array_map(static fn (array $a): array => [
                'id'         => (int) $a['id'],
                'text'       => $a['answer_text'],
                'is_correct' => (bool) $a['is_correct'],
            ], $q['answers']),
        ], Activity::questions($id));

        $attachments = array_map(static fn (array $f): array => [
            'id'           => (int) $f['id'],
            'name'         => $f['original_name'],
            'size'         => (int) $f['file_size'],
            'size_label'   => self::formatBytes((int) $f['file_size']),
            'download_url' => url('/files/attachments/' . (int) $f['id']),
            'exists'       => is_file(self::attachmentPath((string) $f['stored_name'])),
        ], Activity::attachments($id));

        return [
            'id'            => $id,
            'title'         => $row['title'],
            'description'   => (string) $row['description'],
            'content'       => (string) $row['content'],
            'topic_id'      => (int) $row['topic_id'],
            'topic_name'    => $row['topic_name'],
            'lesson_id'     => (int) $row['lesson_id'],
            'lesson_name'   => $row['lesson_name'],
            'type_id'       => (int) $row['type_id'],
            'type_name'     => $row['type_name'],
            'created_by'    => (int) $row['created_by'],
            'creator_name'  => $row['creator_name'],
            'status'        => $row['status'],
            'status_label'  => self::STATUS_LABELS[$row['status']] ?? $row['status'],
            'created_at'    => $row['created_at'],
            'updated_at'    => $row['updated_at'],
            'can_edit'      => self::canEdit($row),
            'questions'     => $questions,
            'attachments'   => $attachments,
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
