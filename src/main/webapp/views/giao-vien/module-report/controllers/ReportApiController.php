<?php
/**
 * API JSON của module-report (chỉ đọc; URL theo mục 6 của kế hoạch).
 *   GET /api/reports/results     ?from&to&class_id&grade&lesson_id&activity_id
 *   GET /api/reports/activities  ?from&to&lesson_id&teacher_id&type_id
 *   GET /api/reports/system      ?from&to&criteria=accounts|activities|results   (chỉ Admin)
 */
final class ReportApiController extends Controller
{
    public function results(array $params = []): void
    {
        $this->success(ReportService::results($this->request->all()));
    }

    public function activities(array $params = []): void
    {
        $this->success(ReportService::activities($this->request->all()));
    }

    public function system(array $params = []): void
    {
        $this->success(ReportService::system($this->request->all()));
    }
}
