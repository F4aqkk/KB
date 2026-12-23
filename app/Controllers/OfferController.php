<?php
declare(strict_types=1);

final class OfferController
{
    public function __construct(private OfferModel $model)
    {
    }

    public function index(array $query, array $types, array $categories): array
    {
        $orders = [
            'new' => 'Сначала новые',
            'old' => 'Сначала старые',
            'title-asc' => 'По названию ↑',
            'title-desc' => 'По названию ↓',
        ];
        $search = is_string($query['q'] ?? null) && mb_check_encoding($query['q'], 'UTF-8')
            ? mb_substr(trim(str_replace("\0", '', $query['q'])), 0, 100) : '';
        $type = is_string($query['type'] ?? null) && isset($types[$query['type']]) ? $query['type'] : '';
        $category = is_string($query['category'] ?? null) && isset($categories[$query['category']]) ? $query['category'] : '';
        $sort = is_string($query['sort'] ?? null) && isset($orders[$query['sort']]) ? $query['sort'] : 'new';
        $requested = filter_var($query['p'] ?? 1, FILTER_VALIDATE_INT) ?: 1;
        $filters = array_filter(['q' => $search, 'type' => $type, 'category' => $category, 'sort' => $sort], 'strlen');
        return $this->model->getActive($search, $type, $category, $sort, $requested)
            + compact('search', 'type', 'category', 'sort', 'orders', 'filters');
    }
}
