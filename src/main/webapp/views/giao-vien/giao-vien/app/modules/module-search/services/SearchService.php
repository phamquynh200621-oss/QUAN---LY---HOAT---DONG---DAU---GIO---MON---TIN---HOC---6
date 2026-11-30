<?php
/**
 * Nghiệp vụ tra cứu hoạt động.
 *
 * MDIII1.1 Tìm kiếm theo tên: không phân biệt hoa thường; không có kết quả thì trả danh sách rỗng (view báo "không tìm thấy").
 * MDIII2.1 / 2.2 Lọc theo chủ đề, bài học (kết hợp được với nhau và với hình thức, trạng thái, "của tôi").
 * MDIV Phân loại theo chủ đề hoặc hình thức hoạt động, kèm số lượng từng nhóm.
 * Mọi kết quả đều giới hạn theo quyền xem (ActivityService::visibility).
 */
final class SearchService
{
    public const PER_PAGE   = 20;
    public const GROUP_MAX  = 500;   // số hoạt động tối đa hiển thị ở trang phân loại

    /**
     * @param array<string,mixed> $input thường là $request->all()
     * @return array{items:array<int,array<string,mixed>>,filters:array<string,mixed>,pager:array<string,int>}
     */
    public static function listing(array $input): array
    {
        $filters    = self::filters($input);
        $visibility = ActivityService::visibility();

        $total = ActivitySearch::count($filters, $visibility);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page  = min($pages, max(1, (int) ($input['page'] ?? 1)));
        $pager = ['page' => $page, 'pages' => $pages, 'total' => $total, 'per_page' => self::PER_PAGE];

        $items = array_map(static function (array $row): array {
            $row['id']           = (int) $row['id'];
            $row['status_label'] = ActivityService::STATUS_LABELS[$row['status']] ?? $row['status'];
            return $row;
        }, ActivitySearch::search($filters, $visibility, self::PER_PAGE, ($page - 1) * self::PER_PAGE));

        return ['items' => $items, 'filters' => $filters, 'pager' => $pager];
    }

    /**
     * @param array<string,mixed> $input by = topic | type
     * @return array{by:string,groups:array<int,array<string,mixed>>,total:int,filters:array<string,mixed>,truncated:bool}
     */
    public static function grouped(array $input): array
    {
        $by      = (isset($input['by']) && $input['by'] === 'type') ? 'type' : 'topic';
        $filters = self::filters($input);
        $rows    = ActivitySearch::forGrouping($filters, ActivityService::visibility(), $by, self::GROUP_MAX);

        $groups = [];
        foreach ($rows as $row) {
            $id   = (int) ($by === 'type' ? $row['type_id'] : $row['topic_id']);
            $name = (string) ($by === 'type' ? $row['type_name'] : $row['topic_name']);
            if (!isset($groups[$id])) {
                $groups[$id] = ['id' => $id, 'name' => $name, 'count' => 0, 'items' => []];
            }
            $groups[$id]['count']++;
            $groups[$id]['items'][] = [
                'id'           => (int) $row['id'],
                'title'        => $row['title'],
                'lesson_name'  => $row['lesson_name'],
                'topic_name'   => $row['topic_name'],
                'type_name'    => $row['type_name'],
                'status'       => $row['status'],
                'status_label' => ActivityService::STATUS_LABELS[$row['status']] ?? $row['status'],
            ];
        }

        return [
            'by'        => $by,
            'groups'    => array_values($groups),
            'total'     => count($rows),
            'filters'   => $filters,
            'truncated' => count($rows) >= self::GROUP_MAX,
        ];
    }

    /**
     * Chuẩn hóa tham số lọc.
     * @param array<string,mixed> $input
     * @return array{q:?string,topic_id:?int,lesson_id:?int,type_id:?int,status:?string,mine:?int}
     */
    public static function filters(array $input): array
    {
        $int = static fn (string $key): ?int => (isset($input[$key]) && is_scalar($input[$key])
            && ctype_digit((string) $input[$key]) && (int) $input[$key] > 0) ? (int) $input[$key] : null;

        $q = isset($input['q']) && is_scalar($input['q']) ? trim((string) $input['q']) : '';

        $status = isset($input['status']) && is_string($input['status']) && isset(ActivityService::STATUS_LABELS[$input['status']])
            ? $input['status'] : null;
        if ($status === 'inactive' && (Auth::user()['role_code'] ?? '') !== 'ADMIN') {
            $status = null;   // chỉ Admin được xem hoạt động đã ngừng sử dụng
        }

        $mine = !empty($input['mine']) && (string) $input['mine'] !== '0' ? 1 : null;

        return [
            'q'         => $q === '' ? null : mb_substr($q, 0, 100),
            'topic_id'  => $int('topic_id'),
            'lesson_id' => $int('lesson_id'),
            'type_id'   => $int('type_id'),
            'status'    => $status,
            'mine'      => $mine,
        ];
    }

    /**
     * Danh sách chọn cho bộ lọc; bài học nhóm theo chủ đề.
     * @return array{topics:array,types:array,lessonsByTopic:array<int,array<int,array<string,mixed>>>}
     */
    public static function filterOptions(): array
    {
        $byTopic = [];
        foreach (Activity::lessons() as $lesson) {
            $byTopic[(int) $lesson['topic_id']][] = $lesson;
        }
        return ['topics' => Activity::topics(), 'types' => Activity::types(), 'lessonsByTopic' => $byTopic];
    }

    /** Các trạng thái được phép chọn ở bộ lọc của người dùng hiện tại. @return array<string,string> */
    public static function statusOptions(): array
    {
        $options = ActivityService::STATUS_LABELS;
        if ((Auth::user()['role_code'] ?? '') !== 'ADMIN') {
            unset($options['inactive']);
        }
        return $options;
    }
}
