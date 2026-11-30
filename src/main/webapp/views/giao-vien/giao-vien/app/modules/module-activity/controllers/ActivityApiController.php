<?php
/**
 * API JSON của module-activity (URL theo mục 6 của kế hoạch).
 *   GET    /api/activities/{id}
 *   GET    /api/activities/{id}/attachments
 *   POST   /api/activities          multipart hoặc JSON: title, description, content, topic_id, lesson_id, type_id,
 *                                   questions (mảng JSON hoặc chuỗi JSON), files[] (chỉ multipart)
 *   PUT    /api/activities/{id}     như POST, thêm remove_file_ids[]. Form có tệp gửi POST + _method=PUT.
 *   DELETE /api/activities/{id}     xóa mềm
 * Quyền kiểm tra bằng middleware ở routes.php; phạm vi (bài của mình / toàn tổ) kiểm tra trong ActivityService.
 */
final class ActivityApiController extends Controller
{
    public function show(array $params): void
    {
        $activity = ActivityService::find((int) $params['id']);
        if ($activity === null) {
            $this->error('Không tìm thấy hoạt động.', 404);
        }
        $this->success($activity);
    }

    public function attachments(array $params): void
    {
        $activity = ActivityService::find((int) $params['id']);
        if ($activity === null) {
            $this->error('Không tìm thấy hoạt động.', 404);
        }
        $this->success(['items' => $activity['attachments']]);
    }

    public function store(array $params = []): void
    {
        $this->respond(ActivityService::create($this->request->all(), $this->request->file('files')));
    }

    public function update(array $params): void
    {
        $this->respond(ActivityService::update((int) $params['id'], $this->request->all(), $this->request->file('files')));
    }

    public function destroy(array $params): void
    {
        $this->respond(ActivityService::delete((int) $params['id']));
    }

    /** @param array<string,mixed> $result kết quả của ActivityService */
    private function respond(array $result): void
    {
        if (!$result['ok']) {
            $this->error($result['message'], $result['status'], $result['errors']);
        }
        $this->success($result['item'], $result['message'], $result['status']);
    }
}
