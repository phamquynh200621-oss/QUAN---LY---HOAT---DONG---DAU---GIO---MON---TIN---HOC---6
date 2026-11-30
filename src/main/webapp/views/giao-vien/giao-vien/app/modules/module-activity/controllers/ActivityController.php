<?php
/** Các trang của module-activity: form thêm, form sửa, chi tiết và tải tệp đính kèm. */
final class ActivityController extends Controller
{
    /** GET /activities/create */
    public function create(array $params = []): void
    {
        $this->form(null);
    }

    /** GET /activities/{id}/edit */
    public function edit(array $params): void
    {
        $activity = ActivityService::find((int) $params['id']);
        if ($activity === null) {
            Response::abort(404, 'Không tìm thấy hoạt động.', false);
        }
        if (!$activity['can_edit']) {
            Response::abort(403, 'Bạn không có quyền sửa hoạt động này.', false);
        }
        $this->form($activity);
    }

    /** GET /activities/{id} */
    public function show(array $params): void
    {
        $activity = ActivityService::find((int) $params['id']);
        if ($activity === null) {
            Response::abort(404, 'Không tìm thấy hoạt động hoặc bạn không có quyền xem.', false);
        }

        $this->view('module-activity::show', [
            'title'    => $activity['title'],
            'activity' => $activity,
            'canAdd'   => Permission::can(7, 'T'),
            'listUrl'  => url('/activities'),
            'badges'   => ActivityService::STATUS_BADGES,
        ]);
    }

    /** GET /files/attachments/{id} - tệp nằm ngoài thư mục public nên phải tải qua controller. */
    public function download(array $params): void
    {
        $attachment = ActivityService::attachmentForDownload((int) $params['id']);
        if ($attachment === null) {
            Response::abort(404, 'Không tìm thấy tệp hoặc bạn không có quyền xem.', false);
        }

        $path = ActivityService::attachmentPath((string) $attachment['stored_name']);
        if (!is_file($path)) {
            Response::abort(404, 'Tệp này không còn trên máy chủ. Hãy liên hệ người tạo hoạt động.', false);
        }

        $ext      = strtolower(pathinfo((string) $attachment['stored_name'], PATHINFO_EXTENSION));
        $inline   = in_array($ext, ['pdf', 'png', 'jpg', 'jpeg'], true);
        $original = (string) $attachment['original_name'];
        $ascii    = preg_replace('/[^A-Za-z0-9._-]+/', '_', $original) ?: 'tep-dinh-kem';

        header('Content-Type: ' . ActivityService::mimeForExtension($ext));
        header('Content-Length: ' . filesize($path));
        header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . $ascii . "\"; filename*=UTF-8''" . rawurlencode($original));
        header('X-Content-Type-Options: nosniff');
        readfile($path);
        exit;
    }

    /** @param array<string,mixed>|null $activity null khi thêm mới */
    private function form(?array $activity): void
    {
        $editing = $activity !== null;
        $allowed = (array) Config::get('app.upload.allowed_ext', []);

        $this->view('module-activity::form', ActivityService::formOptions() + [
            'title'      => $editing ? 'Sửa hoạt động' : 'Thêm hoạt động',
            'activity'   => $activity,
            'note'       => ActivityService::submitNote($editing),
            'apiUrl'     => $editing ? url('/api/activities/' . $activity['id']) : url('/api/activities'),
            'showBase'   => url('/activities'),
            'cancelUrl'  => $editing ? url('/activities/' . $activity['id']) : url('/activities'),
            'allowedExt' => $allowed,
            'maxMb'      => (int) round(((int) Config::get('app.upload.max_size', 10485760)) / 1048576),
            'scripts'    => [module_asset('activity', 'js/activity-form.js')],
        ]);
    }
}
