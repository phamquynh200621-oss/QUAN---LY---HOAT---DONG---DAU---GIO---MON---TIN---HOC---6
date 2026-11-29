<?php
/**
 * Nghiệp vụ thống kê và báo cáo.
 *
 * MDVI2.1 Thống kê kết quả theo lớp / khối (dòng 18)
 *   Input : khoảng ngày, lớp, khối, bài học, hoạt động
 *   Process: chỉ tính kết quả đã lưu chính thức; tổng hợp số lượt, số học sinh, điểm trung bình, phân bố mức đánh giá
 *   Output: tổng quan + bảng theo lớp, theo khối, theo bài học
 * Báo cáo hoạt động (Tổ trưởng): số hoạt động theo bài học, giáo viên, hình thức, kèm số theo trạng thái duyệt.
 * Báo cáo quản trị (dòng 25, chỉ Admin): tài khoản, hoạt động, kết quả sử dụng.
 * "Xuất báo cáo": trang in /reports/print, dùng chức năng In / Lưu PDF của trình duyệt.
 */
final class ReportService
{
    public const SYSTEM_CRITERIA = ['accounts' => 'Tài khoản', 'activities' => 'Hoạt động', 'results' => 'Kết quả sử dụng'];

    public const ACTIVITY_STATUS_LABELS = ActivityService::STATUS_LABELS;

    // ======================= Báo cáo =======================

    /**
     * @param array<string,mixed> $input
     * @return array<string,mixed>
     */
    public static function results(array $input): array
    {
        $f = self::resultFilters($input);

        $ratingCounts = ReportModel::resultRatings($f);
        $ratedTotal   = array_sum($ratingCounts);
        $ratings      = [];
        foreach (ResultService::RATINGS as $label) {
            $count     = $ratingCounts[$label] ?? 0;
            $ratings[] = ['name' => $label, 'total' => $count, 'percent' => $ratedTotal > 0 ? round($count * 100 / $ratedTotal, 1) : 0.0];
        }

        return [
            'filters'  => $f,
            'summary'  => ReportModel::resultSummary($f),
            'by_class' => ReportModel::resultByClass($f),
            'by_grade' => ReportModel::resultByGrade($f),
            'by_lesson'=> ReportModel::resultByLesson($f),
            'ratings'  => $ratings,
        ];
    }

    /**
     * @param array<string,mixed> $input
     * @return array<string,mixed>
     */
    public static function activities(array $input): array
    {
        $f = self::activityFilters($input);
        return [
            'filters'    => $f,
            'summary'    => ReportModel::activitySummary($f),
            'by_lesson'  => ReportModel::activityByLesson($f),
            'by_teacher' => ReportModel::activityByTeacher($f),
            'by_type'    => ReportModel::activityByType($f),
        ];
    }

    /**
     * @param array<string,mixed> $input criteria = accounts | activities | results
     * @return array<string,mixed>
     */
    public static function system(array $input): array
    {
        $criteria = isset($input['criteria']) && isset(self::SYSTEM_CRITERIA[$input['criteria']]) ? (string) $input['criteria'] : 'accounts';
        $f        = ['from' => self::date($input['from'] ?? ''), 'to' => self::date($input['to'] ?? '')];

        $data = match ($criteria) {
            'accounts'   => ['by_role' => ReportModel::accountsByRole()] + ReportModel::accountActivity($f),
            'activities' => ['by_status' => self::labelled(ReportModel::activitiesByStatus($f), ActivityService::STATUS_LABELS)],
            default      => [
                'sessions' => self::labelled(ReportModel::sessionsByStatus($f), SessionService::STATUS_LABELS),
                'results'  => self::labelled(ReportModel::resultsBySaveStatus($f), ResultService::SAVE_LABELS),
            ],
        };

        return ['criteria' => $criteria, 'criteria_label' => self::SYSTEM_CRITERIA[$criteria], 'filters' => $f, 'data' => $data];
    }

    // ======================= Bộ lọc =======================

    /** @param array<string,mixed> $input @return array<string,mixed> */
    public static function resultFilters(array $input): array
    {
        return [
            'from'        => self::date($input['from'] ?? ''),
            'to'          => self::date($input['to'] ?? ''),
            'class_id'    => self::positiveInt($input['class_id'] ?? ''),
            'grade'       => self::positiveInt($input['grade'] ?? ''),
            'lesson_id'   => self::positiveInt($input['lesson_id'] ?? ''),
            'activity_id' => self::positiveInt($input['activity_id'] ?? ''),
        ];
    }

    /** @param array<string,mixed> $input @return array<string,mixed> */
    public static function activityFilters(array $input): array
    {
        return [
            'from'       => self::date($input['from'] ?? ''),
            'to'         => self::date($input['to'] ?? ''),
            'lesson_id'  => self::positiveInt($input['lesson_id'] ?? ''),
            'teacher_id' => self::positiveInt($input['teacher_id'] ?? ''),
            'type_id'    => self::positiveInt($input['type_id'] ?? ''),
        ];
    }

    /** Danh sách cho các ô lọc. @return array<string,mixed> */
    public static function options(): array
    {
        return SearchService::filterOptions() + [
            'classes'    => Student::classes(null),
            'grades'     => ReportModel::grades(),
            'activities' => Result::activityOptions(null),
            'teachers'   => ReportModel::creators(),
        ];
    }

    /**
     * Mô tả các bộ lọc đang áp dụng, dùng cho đầu trang in.
     * @param array<string,mixed> $filters
     * @param array<string,mixed> $options kết quả của options()
     * @return string[]
     */
    public static function describe(array $filters, array $options): array
    {
        $lines = [];
        if (($filters['from'] ?? null) !== null) { $lines[] = 'Từ ngày: ' . date('d/m/Y', strtotime((string) $filters['from'])); }
        if (($filters['to'] ?? null) !== null)   { $lines[] = 'Đến ngày: ' . date('d/m/Y', strtotime((string) $filters['to'])); }
        if (($filters['grade'] ?? null) !== null) { $lines[] = 'Khối: ' . $filters['grade']; }

        $pick = static function (array $rows, string $key, int $id, string $field): ?string {
            foreach ($rows as $row) {
                if ((int) $row[$key] === $id) {
                    return (string) $row[$field];
                }
            }
            return null;
        };

        if (($filters['class_id'] ?? null) !== null && ($name = $pick($options['classes'], 'id', $filters['class_id'], 'code')) !== null) {
            $lines[] = 'Lớp: ' . $name;
        }
        if (($filters['activity_id'] ?? null) !== null && ($name = $pick($options['activities'], 'id', $filters['activity_id'], 'title')) !== null) {
            $lines[] = 'Hoạt động: ' . $name;
        }
        if (($filters['type_id'] ?? null) !== null && ($name = $pick($options['types'], 'id', $filters['type_id'], 'name')) !== null) {
            $lines[] = 'Hình thức: ' . $name;
        }
        if (($filters['teacher_id'] ?? null) !== null && ($name = $pick($options['teachers'], 'id', $filters['teacher_id'], 'full_name')) !== null) {
            $lines[] = 'Giáo viên: ' . $name;
        }
        if (($filters['lesson_id'] ?? null) !== null) {
            foreach ($options['lessonsByTopic'] as $lessons) {
                if (($name = $pick($lessons, 'id', $filters['lesson_id'], 'name')) !== null) {
                    $lines[] = 'Bài học: ' . $name;
                    break;
                }
            }
        }
        return $lines;
    }

    // ======================= Định dạng cho view =======================

    /** Số thập phân kiểu Việt Nam; null thì trả dấu gạch. */
    public static function number(mixed $value, int $decimals = 2): string
    {
        return $value === null || $value === '' ? '—' : number_format((float) $value, $decimals, ',', '.');
    }

    /** Phần trăm chiều rộng thanh biểu đồ so với giá trị lớn nhất. @param array<int,array<string,mixed>> $rows */
    public static function maxOf(array $rows, string $key): int
    {
        $max = 0;
        foreach ($rows as $row) {
            $max = max($max, (int) $row[$key]);
        }
        return $max;
    }

    public static function barWidth(int|float $value, int|float $max): int
    {
        return $max > 0 ? (int) round($value * 100 / $max) : 0;
    }

    // ======================= Hỗ trợ =======================

    /**
     * @param array<string,int> $counts trạng thái => số lượng
     * @param array<string,string> $labels
     * @return array<int,array{name:string,total:int}>
     */
    private static function labelled(array $counts, array $labels): array
    {
        $rows = [];
        foreach ($labels as $code => $label) {
            $rows[] = ['name' => $label, 'total' => $counts[$code] ?? 0];
        }
        return $rows;
    }

    private static function date(mixed $value): ?string
    {
        $text = is_scalar($value) ? trim((string) $value) : '';
        $date = DateTime::createFromFormat('Y-m-d', $text);
        return ($date !== false && $date->format('Y-m-d') === $text) ? $text : null;
    }

    private static function positiveInt(mixed $value): ?int
    {
        $text = is_scalar($value) ? trim((string) $value) : '';
        return ($text !== '' && ctype_digit($text) && (int) $text > 0) ? (int) $text : null;
    }
}
