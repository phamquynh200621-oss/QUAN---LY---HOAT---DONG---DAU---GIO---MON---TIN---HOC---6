<?php
/**
 * API JSON của module-backup (URL theo mục 6 của kế hoạch). Chỉ Admin.
 *   GET    /api/backups                    ?from&to&type&page
 *   POST   /api/backups                    {scope: full|activities|results, note}
 *   GET    /api/backups/{id}/download      tải tệp ZIP
 *   DELETE /api/backups/{id}
 *   GET    /api/backup-settings
 *   PUT    /api/backup-settings            {frequency, run_time, storage_path, max_keep, enabled}
 *   POST   /api/backups/{id}/restore       {admin_password, confirm: true}
 *   POST   /api/backups/restore-upload     multipart: file (.zip), admin_password, confirm
 */
final class BackupApiController extends Controller
{
    public function index(array $params = []): void
    {
        $result = BackupService::list($this->request->all());
        $this->success(['items' => $result['items'], 'pagination' => $result['pager']]);
    }

    public function create(array $params = []): void
    {
        $this->respond(BackupService::create($this->request->string('scope'), 'manual', $this->request->string('note'), (int) Auth::id()));
    }

    public function download(array $params): void
    {
        $file = BackupService::fileFor((int) $params['id']);
        if ($file === null) {
            $this->error('Không tìm thấy bản sao lưu hoặc tệp đã mất.', 404);
        }

        Logger::activity('download_backup', 'backup', 'Tải bản sao lưu: ' . $file['name'], 'success', null, 'backup', (int) $params['id']);
        header('Content-Type: application/zip');
        header('Content-Length: ' . filesize($file['path']));
        header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9._-]+/', '_', $file['name']) . '"');
        header('X-Content-Type-Options: nosniff');
        readfile($file['path']);
        exit;
    }

    public function destroy(array $params): void
    {
        $this->respond(BackupService::delete((int) $params['id']));
    }

    public function showSettings(array $params = []): void
    {
        $this->success(BackupService::settings());
    }

    public function saveSettings(array $params = []): void
    {
        $this->respond(BackupService::saveSettings($this->request->all(), (int) Auth::id()));
    }

    public function restore(array $params): void
    {
        $this->respond(RestoreService::fromBackup(
            (int) $params['id'],
            $this->request->raw('admin_password'),
            $this->isTrue($this->request->input('confirm'))
        ));
    }

    public function restoreUpload(array $params = []): void
    {
        $this->respond(RestoreService::fromUpload(
            $this->request->file('file'),
            $this->request->raw('admin_password'),
            $this->isTrue($this->request->input('confirm'))
        ));
    }

    private function isTrue(mixed $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    /** @param array<string,mixed> $result */
    private function respond(array $result): void
    {
        if (!$result['ok']) {
            $this->error($result['message'], $result['status'], $result['errors']);
        }
        $this->success($result['item'], $result['message'], $result['status']);
    }
}
