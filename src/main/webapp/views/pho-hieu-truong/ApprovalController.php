<?php
/** Trang hàng chờ duyệt và trang duyệt một hoạt động. */
final class ApprovalController extends Controller
{
    /** GET /approvals */
    public function index(array $params = []): void
    {
        $data = ApprovalService::queue($this->request->all());

        $this->view('module-approval::index', $data + [
            'title'       => 'Duyệt hoạt động',
            'levelLabels' => ['team' => 'Hoạt động đang chờ Tổ trưởng duyệt', 'school' => 'Hoạt động đang chờ cấp trường duyệt'],
            'baseUrl'     => url('/approvals'),
            'filters'     => [],
            'scripts'     => [module_asset('approval', 'js/approval.js')],
        ]);
    }

    /** GET /approvals/{id} */
    public function review(array $params): void
    {
        $data = ApprovalService::reviewData((int) $params['id']);
        if ($data === null) {
            Response::abort(404, 'Không tìm thấy hoạt động.', false);
        }

        $this->view('module-approval::review', $data + [
            'title'     => 'Duyệt: ' . $data['activity']['title'],
            'listUrl'   => url('/approvals'),
            'detailUrl' => url('/activities/' . $data['activity']['id']),
            'apiBase'   => url('/api/activities/' . $data['activity']['id']),
            'badges'    => ActivityService::STATUS_BADGES,
            'scripts'   => [module_asset('approval', 'js/approval.js')],
        ]);
    }
}
