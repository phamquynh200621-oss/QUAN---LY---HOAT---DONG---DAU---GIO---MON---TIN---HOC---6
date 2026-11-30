<?php
/**
 * API JSON của module-search (chỉ đọc).
 *   GET /api/activities          ?q&topic_id&lesson_id&type_id&status&mine&page
 *   GET /api/activities/grouped  ?by=topic|type&lesson_id&q&...
 */
final class SearchApiController extends Controller
{
    public function index(array $params = []): void
    {
        $result = SearchService::listing($this->request->all());
        $this->success(['items' => $result['items'], 'pagination' => $result['pager']]);
    }

    public function grouped(array $params = []): void
    {
        $result = SearchService::grouped($this->request->all());
        $this->success([
            'by'        => $result['by'],
            'groups'    => $result['groups'],
            'total'     => $result['total'],
            'truncated' => $result['truncated'],
        ]);
    }
}
