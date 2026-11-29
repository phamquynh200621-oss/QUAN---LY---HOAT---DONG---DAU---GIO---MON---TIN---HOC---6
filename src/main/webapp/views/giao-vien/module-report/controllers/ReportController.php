<?php
/** Các trang báo cáo: thống kê, báo cáo quản trị và trang in. */
final class ReportController extends Controller
{
    /** GET /reports?type=results|activities */
    public function index(array $params = []): void
    {
        $input   = $this->request->all();
        $type    = $this->request->string('type') === 'activities' ? 'activities' : 'results';
        $options = ReportService::options();
        $report  = $type === 'activities' ? ReportService::activities($input) : ReportService::results($input);

        $this->view('module-report::index', $options + [
            'title'     => 'Thống kê, báo cáo',
            'type'      => $type,
            'report'    => $report,
            'filters'   => $report['filters'],
            'isAdmin'   => Permission::can(25, 'Q'),
            'baseUrl'   => url('/reports'),
            'printUrl'  => url('/reports/print?' . http_build_query(array_merge($this->cleanQuery($input), ['type' => $type]))),
            'styles'    => [module_asset('report', 'css/report.css')],
            'scripts'   => [module_asset('report', 'js/report.js')],
        ]);
    }

    /** GET /reports/system?criteria=accounts|activities|results */
    public function system(array $params = []): void
    {
        $input  = $this->request->all();
        $report = ReportService::system($input);

        $this->view('module-report::system', [
            'title'    => 'Báo cáo quản trị',
            'report'   => $report,
            'filters'  => $report['filters'],
            'criteria' => ReportService::SYSTEM_CRITERIA,
            'baseUrl'  => url('/reports/system'),
            'reportsUrl' => url('/reports'),
            'printUrl' => url('/reports/print?' . http_build_query(array_merge($this->cleanQuery($input), ['type' => 'system']))),
            'styles'   => [module_asset('report', 'css/report.css')],
            'scripts'  => [module_asset('report', 'js/report.js')],
        ]);
    }

    /** GET /reports/print?type=results|activities|system - trang in / lưu PDF. */
    public function print(array $params = []): void
    {
        $input = $this->request->all();
        $type  = $this->request->string('type');
        $type  = in_array($type, ['results', 'activities', 'system'], true) ? $type : 'results';

        // Kiểm tra quyền theo loại báo cáo (route chỉ yêu cầu đăng nhập)
        if (($type === 'system' && !Permission::can(25, 'Q')) || ($type !== 'system' && !Permission::can(18, 'C'))) {
            Response::abort(403, 'Bạn không có quyền xem báo cáo này.', false);
        }

        $options = ReportService::options();
        $report  = match ($type) {
            'activities' => ReportService::activities($input),
            'system'     => ReportService::system($input),
            default      => ReportService::results($input),
        };

        $titles = ['results' => 'Báo cáo thống kê kết quả học sinh', 'activities' => 'Báo cáo hoạt động khởi động', 'system' => 'Báo cáo quản trị hệ thống'];
        $user   = Auth::user();

        $this->view('module-report::print', $options + [
            'title'       => $titles[$type],
            'type'        => $type,
            'report'      => $report,
            'filterLines' => ReportService::describe($report['filters'], $options),
            'printedAt'   => date('d/m/Y H:i'),
            'author'      => $user['full_name'] . ' (' . $user['role_name'] . ')',
            'styles'      => [module_asset('report', 'css/report.css')],
            'scripts'     => [module_asset('report', 'js/report.js')],
        ], 'layouts/print');
    }

    /** Giữ lại các tham số lọc hợp lệ để dựng liên kết in. @param array<string,mixed> $input @return array<string,string> */
    private function cleanQuery(array $input): array
    {
        $keep = ['from', 'to', 'class_id', 'grade', 'lesson_id', 'activity_id', 'teacher_id', 'type_id', 'criteria'];
        $out  = [];
        foreach ($keep as $key) {
            if (isset($input[$key]) && is_scalar($input[$key]) && trim((string) $input[$key]) !== '') {
                $out[$key] = trim((string) $input[$key]);
            }
        }
        return $out;
    }
}
