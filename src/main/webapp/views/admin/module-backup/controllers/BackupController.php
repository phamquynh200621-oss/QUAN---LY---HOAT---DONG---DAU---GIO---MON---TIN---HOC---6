<?php
/** Các trang của module-backup: danh sách, cấu hình tự động, phục hồi từ tệp tải lên. */
final class BackupController extends Controller
{
    /** GET /backups */
    public function index(array $params = []): void
    {
        $data = BackupService::list($this->request->all());

        $this->view('module-backup::index', $data + [
            'title'       => 'Sao lưu và phục hồi',
            'scopes'      => BackupService::SCOPE_LABELS,
            'types'       => BackupService::TYPE_LABELS,
            'zipOk'       => BackupService::zipAvailable(),
            'zipEncrypted'=> BackupService::zipPassword() !== '',
            'baseUrl'     => url('/backups'),
            'apiPath'     => url('/api/backups'),
            'settingsUrl' => url('/backups/settings'),
            'restoreUrl'  => url('/backups/restore'),
            'logUrl'      => module_exists('module-log') ? url('/logs/backups') : null,
            'scripts'     => [module_asset('backup', 'js/backup.js')],
        ]);
    }

    /** GET /backups/settings */
    public function settings(array $params = []): void
    {
        $cronPath = str_replace('/', '\\', BASE_PATH) . '\\scripts\\backup_cron.php';

        $this->view('module-backup::settings', [
            'title'        => 'Cấu hình sao lưu tự động',
            'settings'     => BackupService::settings(),
            'zipOk'        => BackupService::zipAvailable(),
            'zipEncrypted' => BackupService::zipPassword() !== '',
            'cronCommand'  => 'C:\\xampp\\php\\php.exe "' . $cronPath . '"',
            'apiUrl'       => url('/api/backup-settings'),
            'backupsUrl'   => url('/backups'),
            'scripts'      => [module_asset('backup', 'js/backup.js')],
        ]);
    }

    /** GET /backups/restore */
    public function restorePage(array $params = []): void
    {
        $this->view('module-backup::restore', [
            'title'       => 'Phục hồi từ tệp sao lưu',
            'apiUrl'      => url('/api/backups/restore-upload'),
            'backupsUrl'  => url('/backups'),
            'zipEncrypted'=> BackupService::zipPassword() !== '',
            'scripts'     => [module_asset('backup', 'js/backup.js')],
        ]);
    }
}
