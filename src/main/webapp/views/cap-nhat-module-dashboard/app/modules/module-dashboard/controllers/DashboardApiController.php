<?php
/** API JSON: GET /api/dashboard - dữ liệu tổng quan của người dùng hiện tại (cards, lists, actions). */
final class DashboardApiController extends Controller
{
    public function index(array $params = []): void
    {
        $this->success(DashboardService::build());
    }
}
