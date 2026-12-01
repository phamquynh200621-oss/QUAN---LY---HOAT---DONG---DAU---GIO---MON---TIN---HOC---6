<?php
/**
 * Nghiệp vụ phê duyệt hoạt động (dòng 10; MDII3.1 tiếp nhận, 3.2 từ chối, 3.3 yêu cầu chỉnh sửa).
 *
 * Hai cấp duyệt (G1):
 *   Tổ trưởng (phạm vi 'team_level')  duyệt hoạt động 'pending_team'   -> Tiếp nhận: 'pending_school'
 *   Phó Hiệu trưởng (phạm vi 'school') duyệt hoạt động 'pending_school' -> Tiếp nhận: 'approved'
 * Từ chối -> 'rejected' (bắt buộc ghi lý do); Yêu cầu chỉnh sửa -> 'need_edit' (bắt buộc ghi nội dung cần sửa).
 * Người tạo sửa xong thì hoạt động được nộp lại (xem ActivityService::update).
 * Mỗi quyết định ghi vào activity_reviews, gửi thông báo cho người tạo, ghi nhật ký; cả ba việc nằm trong một giao dịch.
 * Không ai duyệt hoạt động do chính mình tạo.
 *
 * Kết quả: ['ok'=>bool, 'status'=>int, 'message'=>string, 'errors'=>array, 'item'=>mixed]
 */
final class ApprovalService
{
    public const PER_PAGE = 20;

    public const LEVEL_LABELS    = ['team' => 'Tổ trưởng', 'school' => 'Cấp trường'];
    public const DECISION_LABELS = ['approve' => 'Tiếp nhận', 'reject' => 'Từ chối', 'request_edit' => 'Yêu cầu chỉnh sửa'];
    public const DECISION_BADGES = ['approve' => 'text-bg-success', 'reject' => 'text-bg-danger', 'request_edit' => 'text-bg-warning'];

    private const PENDING_STATUS = ['team' => 'pending_team', 'school' => 'pending_school'];

    /** Cấp duyệt của người dùng hiện tại: 'team', 'school' hoặc null nếu không có quyền duyệt. */
    public static function level(): ?string
    {
        if (!Permission::can(10, 'D')) {
            return null;
        }
        return match (Permission::scope(10)) {
            'team_level' => 'team',
            'school'     => 'school',
            default      => null,
        };
    }

    /**
     * Hàng chờ ở cấp của người dùng.
     * @param array<string,mixed> $input
     * @return array{level:?string,items:array<int,array<string,mixed>>,pager:array<string,int>}
     */
    public static function queue(array $input): array
    {
        $level = self::level();
        if ($level === null) {
            return ['level' => null, 'items' => [], 'pager' => ['page' => 1, 'pages' => 1, 'total' => 0, 'per_page' => self::PER_PAGE]];
        }

        $status = self::PENDING_STATUS[$level];
        $total  = ActivityReview::countPending($status);
        $pages  = max(1, (int) ceil($total / self::PER_PAGE));
        $page   = min($pages, max(1, (int) ($input['page'] ?? 1)));

        $items = array_map(static function (array $row): array {
            $row['id'] = (int) $row['id'];
            return $row;
        }, ActivityReview::pending($status, self::PER_PAGE, ($page - 1) * self::PER_PAGE));

        return [
            'level' => $level,
            'items' => $items,
            'pager' => ['page' => $page, 'pages' => $pages, 'total' => $total, 'per_page' => self::PER_PAGE],
        ];
    }

    /**
     * Dữ liệu trang duyệt: hoạt động, lịch sử duyệt, và người dùng có được duyệt ngay lúc này không.
     * @return array{activity:array<string,mixed>,history:array<int,array<string,mixed>>,canAct:bool,reason:string}|null
     */
    public static function reviewData(int $activityId): ?array
    {
        $activity = ActivityService::find($activityId);
        if ($activity === null) {
            return null;
        }

        $reason = self::blockReason($activity);
        return [
            'activity' => $activity,
            'history'  => self::history($activityId) ?? [],
            'canAct'   => $reason === '',
            'reason'   => $reason,
        ];
    }

    /** Lịch sử duyệt (đã trình bày); null nếu không được xem hoạt động. @return array<int,array<string,mixed>>|null */
    public static function history(int $activityId): ?array
    {
        if (ActivityService::find($activityId) === null) {
            return null;
        }
        return array_map(static fn (array $r): array => [
            'id'             => (int) $r['id'],
            'level'          => $r['level'],
            'level_label'    => self::LEVEL_LABELS[$r['level']] ?? $r['level'],
            'decision'       => $r['decision'],
            'decision_label' => self::DECISION_LABELS[$r['decision']] ?? $r['decision'],
            'decision_badge' => self::DECISION_BADGES[$r['decision']] ?? 'text-bg-secondary',
            'note'           => (string) $r['note'],
            'reviewer_name'  => $r['reviewer_name'],
            'created_at'     => $r['created_at'],
        ], ActivityReview::forActivity($activityId));
    }

    /**
     * Ghi một quyết định duyệt.
     * @param string $decision approve | reject | request_edit
     */
    public static function decide(int $activityId, string $decision, string $note): array
    {
        if (!isset(self::DECISION_LABELS[$decision])) {
            return self::fail(422, 'Quyết định không hợp lệ.');
        }
        $note = trim($note);
        if ($decision !== 'approve' && $note === '') {
            $label = $decision === 'reject' ? 'lý do từ chối' : 'nội dung cần chỉnh sửa';
            return self::fail(422, "Hãy ghi {$label}.", ['note' => "Hãy ghi {$label}."]);
        }
        if (mb_strlen($note) > 1000) {
            return self::fail(422, 'Ghi chú không được vượt quá 1000 ký tự.', ['note' => 'Ghi chú quá dài.']);
        }

        $activity = ActivityService::find($activityId);
        if ($activity === null) {
            return self::fail(404, 'Không tìm thấy hoạt động.');
        }
        $reason = self::blockReason($activity);
        if ($reason !== '') {
            return self::fail(409, $reason);
        }

        $level  = (string) self::level();
        $from   = self::PENDING_STATUS[$level];
        $to     = match ($decision) {
            'approve' => $level === 'team' ? 'pending_school' : 'approved',
            'reject'  => 'rejected',
            default   => 'need_edit',
        };
        $userId = (int) Auth::id();

        $done = Database::transaction(static function () use ($activity, $decision, $note, $level, $from, $to, $userId): bool {
            if (ActivityReview::transition((int) $activity['id'], $from, $to) !== 1) {
                return false;   // người khác vừa xử lý hoạt động này
            }
            ActivityReview::add((int) $activity['id'], $userId, $level, $decision, $note);
            self::notifyCreator($activity, $decision, $level, $note);
            return true;
        });

        if (!$done) {
            return self::fail(409, 'Hoạt động này vừa được xử lý bởi người khác. Hãy tải lại danh sách.');
        }

        Logger::activity(
            $decision . '_activity', 'approval',
            self::DECISION_LABELS[$decision] . ' (' . self::LEVEL_LABELS[$level] . '): ' . $activity['title'],
            'success', $userId, 'activity', (int) $activity['id']
        );

        $messages = [
            'approve'      => $level === 'team' ? 'Đã tiếp nhận, hoạt động chuyển lên cấp trường duyệt.' : 'Đã duyệt hoạt động.',
            'reject'       => 'Đã từ chối hoạt động.',
            'request_edit' => 'Đã yêu cầu người tạo chỉnh sửa.',
        ];
        return self::done(200, $messages[$decision], ['id' => (int) $activity['id'], 'status' => $to]);
    }

    /** Lý do người dùng hiện tại chưa duyệt được hoạt động này; chuỗi rỗng nghĩa là được duyệt. @param array<string,mixed> $activity */
    private static function blockReason(array $activity): string
    {
        $level = self::level();
        if ($level === null) {
            return 'Bạn không có quyền duyệt hoạt động.';
        }
        if ((int) $activity['created_by'] === (int) Auth::id()) {
            return 'Bạn không thể duyệt hoạt động do chính mình tạo.';
        }
        if ($activity['status'] !== self::PENDING_STATUS[$level]) {
            return 'Hoạt động này hiện không ở hàng chờ duyệt của bạn (trạng thái: ' . ($activity['status_label'] ?? $activity['status']) . ').';
        }
        return '';
    }

    /** @param array<string,mixed> $activity */
    private static function notifyCreator(array $activity, string $decision, string $level, string $note): void
    {
        $creatorId = (int) $activity['created_by'];
        $title     = $activity['title'];

        [$type, $heading, $text] = match (true) {
            $decision === 'approve' && $level === 'team'
                => ['forwarded', "Hoạt động «{$title}» đã được Tổ trưởng tiếp nhận", 'Hoạt động đang chờ cấp trường duyệt.' . ($note !== '' ? "\nGhi chú: {$note}" : '')],
            $decision === 'approve'
                => ['approved', "Hoạt động «{$title}» đã được duyệt", 'Giáo viên có thể chọn hoạt động này để tổ chức cho lớp.' . ($note !== '' ? "\nGhi chú: {$note}" : '')],
            $decision === 'reject'
                => ['rejected', "Hoạt động «{$title}» bị từ chối", "Lý do: {$note}"],
            default
                => ['need_edit', "Hoạt động «{$title}» cần chỉnh sửa", "Nội dung cần sửa: {$note}"],
        };

        NotificationService::notify($creatorId, (int) $activity['id'], $type, $heading, $text);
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
