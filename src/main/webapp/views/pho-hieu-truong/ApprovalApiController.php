<?php
/**
 * API JSON của module-approval (URL theo mục 6 của kế hoạch).
 *   GET  /api/approvals/pending                    ?page=
 *   POST /api/activities/{id}/approve              {note?}
 *   POST /api/activities/{id}/reject               {note}   (bắt buộc)
 *   POST /api/activities/{id}/request-edit         {note}   (bắt buộc)
 *   GET  /api/activities/{id}/reviews
 */
final class ApprovalApiController extends Controller
{
    public function pending(array $params = []): void
    {
        $result = ApprovalService::queue($this->request->all());
        $this->success(['level' => $result['level'], 'items' => $result['items'], 'pagination' => $result['pager']]);
    }

    public function approve(array $params): void
    {
        $this->decide($params, 'approve');
    }

    public function reject(array $params): void
    {
        $this->decide($params, 'reject');
    }

    public function requestEdit(array $params): void
    {
        $this->decide($params, 'request_edit');
    }

    public function reviews(array $params): void
    {
        $history = ApprovalService::history((int) $params['id']);
        if ($history === null) {
            $this->error('Không tìm thấy hoạt động.', 404);
        }
        $this->success(['items' => $history]);
    }

    private function decide(array $params, string $decision): void
    {
        $result = ApprovalService::decide((int) $params['id'], $decision, $this->request->string('note'));
        if (!$result['ok']) {
            $this->error($result['message'], $result['status'], $result['errors']);
        }
        $this->success($result['item'], $result['message'], $result['status']);
    }
}
