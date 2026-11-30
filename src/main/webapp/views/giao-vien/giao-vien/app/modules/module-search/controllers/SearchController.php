<?php
/** Trang danh sách / tra cứu và trang phân loại hoạt động. */
final class SearchController extends Controller
{
    /** GET /activities */
    public function index(array $params = []): void
    {
        $data = SearchService::listing($this->request->all());

        $this->view('module-search::index', $data + SearchService::filterOptions() + [
            'title'         => 'Hoạt động khởi động',
            'statusOptions' => SearchService::statusOptions(),
            'badges'        => ActivityService::STATUS_BADGES,
            'canAdd'        => Permission::can(7, 'T'),
            'baseUrl'       => url('/activities'),
            'groupedUrl'    => url('/activities/grouped'),
            'scripts'       => [module_asset('search', 'js/search.js')],
        ]);
    }

    /** GET /activities/grouped */
    public function grouped(array $params = []): void
    {
        $data = SearchService::grouped($this->request->all());

        $this->view('module-search::grouped', $data + SearchService::filterOptions() + [
            'title'         => 'Phân loại hoạt động',
            'statusOptions' => SearchService::statusOptions(),
            'badges'        => ActivityService::STATUS_BADGES,
            'canAdd'        => Permission::can(7, 'T'),
            'listUrl'       => url('/activities'),
            'baseUrl'       => url('/activities/grouped'),
        ]);
    }
}
