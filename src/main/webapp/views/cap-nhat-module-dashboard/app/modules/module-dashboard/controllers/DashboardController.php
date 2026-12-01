<?php
/** Trang tổng quan theo vai trò. */
final class DashboardController extends Controller
{
    public function index(array $params = []): void
    {
        $this->view('module-dashboard::index', DashboardService::build() + [
            'title'  => 'Tổng quan',
            'styles' => [module_asset('dashboard', 'css/dashboard.css')],
        ]);
    }
}
