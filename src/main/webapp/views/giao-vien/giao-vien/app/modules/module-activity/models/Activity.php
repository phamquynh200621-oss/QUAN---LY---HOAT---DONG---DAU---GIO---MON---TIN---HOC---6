<?php
/**
 * Model Activity: bảng activities và các bảng con (câu hỏi, đáp án, tệp đính kèm).
 * Chỉ chứa câu lệnh SQL; quy tắc nghiệp vụ nằm ở ActivityService.
 */
final class Activity extends Model
{
    private const COLUMNS = 'a.id, a.title, a.description, a.content, a.topic_id, a.lesson_id, a.type_id, a.created_by,
        a.status, a.created_at, a.updated_at,
        t.name AS topic_name, l.name AS lesson_name, y.name AS type_name, u.full_name AS creator_name';

    private const JOINS = 'FROM activities a
        JOIN topics t ON t.id = a.topic_id
        JOIN lessons l ON l.id = a.lesson_id
        JOIN activity_types y ON y.id = a.type_id
        JOIN users u ON u.id = a.created_by';

    /** @return array<string,mixed>|null */
    public static function findById(int $id): ?array
    {
        return self::one('SELECT ' . self::COLUMNS . ' ' . self::JOINS . ' WHERE a.id = ? LIMIT 1', [$id]);
    }

    /** @param array<string,mixed> $data */
    public static function add(array $data): int
    {
        $columns = implode(', ', array_keys($data));
        $marks   = implode(', ', array_fill(0, count($data), '?'));
        return self::insert("INSERT INTO activities ({$columns}) VALUES ({$marks})", array_values($data));
    }

    /** @param array<string,mixed> $data */
    public static function change(int $id, array $data): void
    {
        $set = implode(', ', array_map(static fn (string $c): string => $c . ' = ?', array_keys($data)));
        self::run("UPDATE activities SET {$set} WHERE id = ?", array_merge(array_values($data), [$id]));
    }

    /** Xóa mềm: giữ dữ liệu để lịch sử tổ chức và kết quả vẫn còn. */
    public static function softDelete(int $id): void
    {
        self::run("UPDATE activities SET status = 'inactive', deleted_at = NOW() WHERE id = ?", [$id]);
    }

    // ---- Câu hỏi và đáp án ------------------------------------------------

    /** @return array<int,array<string,mixed>> mỗi câu hỏi kèm mảng 'answers' */
    public static function questions(int $activityId): array
    {
        $questions = self::all(
            'SELECT id, question_text, explanation FROM activity_questions WHERE activity_id = ? ORDER BY sort_order, id',
            [$activityId]
        );
        if ($questions === []) {
            return [];
        }

        $ids   = array_map('intval', array_column($questions, 'id'));
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $answers = self::all(
            "SELECT id, question_id, answer_text, is_correct FROM activity_answers
              WHERE question_id IN ({$marks}) ORDER BY sort_order, id",
            $ids
        );

        $byQuestion = [];
        foreach ($answers as $answer) {
            $byQuestion[(int) $answer['question_id']][] = $answer;
        }
        foreach ($questions as &$question) {
            $question['answers'] = $byQuestion[(int) $question['id']] ?? [];
        }
        unset($question);
        return $questions;
    }

    /**
     * Thay toàn bộ bộ câu hỏi (gọi trong giao dịch).
     * @param array<int,array{text:string,explanation:string,answers:array<int,array{text:string,is_correct:bool}>}> $questions
     */
    public static function replaceQuestions(int $activityId, array $questions): void
    {
        self::run('DELETE FROM activity_questions WHERE activity_id = ?', [$activityId]);   // đáp án xóa theo (ON DELETE CASCADE)

        foreach (array_values($questions) as $i => $question) {
            $questionId = self::insert(
                'INSERT INTO activity_questions (activity_id, question_text, explanation, sort_order) VALUES (?, ?, ?, ?)',
                [$activityId, $question['text'], $question['explanation'] === '' ? null : $question['explanation'], $i]
            );
            foreach (array_values($question['answers']) as $j => $answer) {
                self::insert(
                    'INSERT INTO activity_answers (question_id, answer_text, is_correct, sort_order) VALUES (?, ?, ?, ?)',
                    [$questionId, $answer['text'], $answer['is_correct'] ? 1 : 0, $j]
                );
            }
        }
    }

    // ---- Tệp đính kèm -----------------------------------------------------

    /** @return array<int,array<string,mixed>> */
    public static function attachments(int $activityId): array
    {
        return self::all(
            'SELECT id, original_name, stored_name, mime_type, file_size FROM activity_attachments WHERE activity_id = ? ORDER BY id',
            [$activityId]
        );
    }

    public static function addAttachment(int $activityId, string $originalName, string $storedName, string $mime, int $size): void
    {
        self::insert(
            'INSERT INTO activity_attachments (activity_id, original_name, stored_name, mime_type, file_size) VALUES (?, ?, ?, ?, ?)',
            [$activityId, $originalName, $storedName, $mime, $size]
        );
    }

    /** @return array<string,mixed>|null */
    public static function findAttachment(int $attachmentId): ?array
    {
        return self::one(
            'SELECT id, activity_id, original_name, stored_name, mime_type, file_size FROM activity_attachments WHERE id = ? LIMIT 1',
            [$attachmentId]
        );
    }

    /** Xóa các tệp thuộc hoạt động; trả về tên tệp đã lưu để xóa khỏi ổ đĩa. @param int[] $ids @return string[] */
    public static function removeAttachments(int $activityId, array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        $marks  = implode(',', array_fill(0, count($ids), '?'));
        $params = array_merge([$activityId], $ids);
        $rows   = self::all("SELECT stored_name FROM activity_attachments WHERE activity_id = ? AND id IN ({$marks})", $params);
        self::run("DELETE FROM activity_attachments WHERE activity_id = ? AND id IN ({$marks})", $params);
        return array_column($rows, 'stored_name');
    }

    // ---- Danh mục dùng cho form và kiểm tra --------------------------------

    /** @return array<int,array<string,mixed>> */
    public static function topics(): array
    {
        return self::all('SELECT id, name, status FROM topics ORDER BY sort_order, name');
    }

    /** @return array<int,array<string,mixed>> */
    public static function lessons(): array
    {
        return self::all('SELECT id, topic_id, name, status FROM lessons ORDER BY sort_order, name');
    }

    /** @return array<int,array<string,mixed>> */
    public static function types(): array
    {
        return self::all('SELECT id, name, status FROM activity_types ORDER BY name');
    }

    /** Trạng thái bài học và chủ đề nếu bài học thuộc đúng chủ đề, ngược lại null. @return array<string,mixed>|null */
    public static function lessonInTopic(int $lessonId, int $topicId): ?array
    {
        return self::one(
            'SELECT l.status AS lesson_status, t.status AS topic_status
               FROM lessons l JOIN topics t ON t.id = l.topic_id WHERE l.id = ? AND t.id = ? LIMIT 1',
            [$lessonId, $topicId]
        );
    }

    /** @return array<string,mixed>|null */
    public static function typeInfo(int $typeId): ?array
    {
        return self::one('SELECT id, status FROM activity_types WHERE id = ? LIMIT 1', [$typeId]);
    }
}
