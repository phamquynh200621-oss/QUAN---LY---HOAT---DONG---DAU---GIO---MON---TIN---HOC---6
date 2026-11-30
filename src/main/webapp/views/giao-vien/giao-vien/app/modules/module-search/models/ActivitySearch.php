<?php
/** Model ActivitySearch: truy vấn chỉ đọc để tìm, lọc, phân loại hoạt động. */
final class ActivitySearch extends Model
{
    private const JOINS = 'FROM activities a
        JOIN topics t ON t.id = a.topic_id
        JOIN lessons l ON l.id = a.lesson_id
        JOIN activity_types y ON y.id = a.type_id
        JOIN users u ON u.id = a.created_by';

    /**
     * @param array<string,mixed> $f bộ lọc (xem SearchService::filters)
     * @param array{0:string,1:array<int,mixed>} $visibility điều kiện quyền xem từ ActivityService::visibility()
     * @return array<int,array<string,mixed>>
     */
    public static function search(array $f, array $visibility, int $limit, int $offset): array
    {
        [$where, $params] = self::where($f, $visibility);
        $limit  = max(1, $limit);
        $offset = max(0, $offset);

        return self::all(
            'SELECT a.id, a.title, a.status, a.created_by, a.updated_at,
                    t.name AS topic_name, l.name AS lesson_name, y.name AS type_name, u.full_name AS creator_name '
            . self::JOINS . " WHERE {$where} ORDER BY a.updated_at DESC, a.id DESC LIMIT {$limit} OFFSET {$offset}",
            $params
        );
    }

    /** @param array<string,mixed> $f @param array{0:string,1:array<int,mixed>} $visibility */
    public static function count(array $f, array $visibility): int
    {
        [$where, $params] = self::where($f, $visibility);
        $row = self::one('SELECT COUNT(*) AS total ' . self::JOINS . " WHERE {$where}", $params);
        return (int) ($row['total'] ?? 0);
    }

    /**
     * Dữ liệu để phân nhóm (tối đa $max dòng).
     * @param string $by 'topic' hoặc 'type' (quyết định thứ tự sắp xếp)
     * @return array<int,array<string,mixed>>
     */
    public static function forGrouping(array $f, array $visibility, string $by, int $max): array
    {
        [$where, $params] = self::where($f, $visibility);
        $order = $by === 'type'
            ? 'y.name, t.sort_order, t.name, l.sort_order, l.name, a.title'
            : 't.sort_order, t.name, l.sort_order, l.name, a.title';
        $max = max(1, $max);

        return self::all(
            'SELECT a.id, a.title, a.status, a.topic_id, a.type_id,
                    t.name AS topic_name, l.name AS lesson_name, y.name AS type_name '
            . self::JOINS . " WHERE {$where} ORDER BY {$order} LIMIT {$max}",
            $params
        );
    }

    /** @return array{0:string,1:array<int,mixed>} */
    private static function where(array $f, array $visibility): array
    {
        [$visibleSql, $params] = $visibility;
        $sql = ['(' . $visibleSql . ')'];

        // Không chọn trạng thái thì ẩn hoạt động đã ngừng sử dụng
        if ($f['status'] !== null) {
            $sql[]    = 'a.status = ?';
            $params[] = $f['status'];
        } else {
            $sql[] = "a.status <> 'inactive'";
        }
        if ($f['q'] !== null) {
            $sql[]    = 'a.title LIKE ?';
            $params[] = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $f['q']) . '%';
        }
        foreach (['topic_id' => 'a.topic_id', 'lesson_id' => 'a.lesson_id', 'type_id' => 'a.type_id'] as $key => $column) {
            if ($f[$key] !== null) {
                $sql[]    = $column . ' = ?';
                $params[] = $f[$key];
            }
        }
        if ($f['mine'] !== null) {
            $sql[]    = 'a.created_by = ?';
            $params[] = (int) Auth::id();
        }
        return [implode(' AND ', $sql), $params];
    }
}
