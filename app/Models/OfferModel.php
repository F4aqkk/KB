<?php
declare(strict_types=1);

final class OfferModel
{
    private const SORT_SQL = [
        'new' => 'o.created_at DESC, o.id DESC',
        'old' => 'o.created_at ASC, o.id ASC',
        'title-asc' => 'o.title ASC, o.id ASC',
        'title-desc' => 'o.title DESC, o.id DESC',
    ];

    public function __construct(private PDO $pdo)
    {
    }

    public function getActive(string $search, string $type, string $category, string $sort, int $requested): array
    {
        $where = " WHERE o.status = 'active'";
        $params = [];
        if ($search !== '') {
            $this->pdo->sqliteCreateFunction('kb_fold', static fn(string $value): string => mb_strtolower($value, 'UTF-8'), 1);
            $pattern = '%' . strtr(mb_strtolower($search, 'UTF-8'), ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            $where .= " AND (kb_fold(o.title) LIKE ? ESCAPE '!' OR kb_fold(o.description) LIKE ? ESCAPE '!')";
            $params = [$pattern, $pattern];
        }
        if ($type !== '') {
            $where .= ' AND o.type = ?';
            $params[] = $type;
        }
        if ($category !== '') {
            $where .= ' AND o.category = ?';
            $params[] = $category;
        }
        $count = $this->pdo->prepare('SELECT COUNT(*) FROM offers o' . $where);
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $last = max(1, (int) ceil($total / 10));
        $current = min($last, max(1, $requested ?: 1));
        $list = $this->pdo->prepare(
            'SELECT o.id, o.title, o.description, o.type, o.category, o.created_at, u.name AS author
             FROM offers o JOIN users u ON u.id = o.user_id' . $where .
            ' ORDER BY ' . self::SORT_SQL[$sort] . ' LIMIT ? OFFSET ?'
        );
        foreach ($params as $index => $value) {
            $list->bindValue($index + 1, $value);
        }
        $list->bindValue(count($params) + 1, 10, PDO::PARAM_INT);
        $list->bindValue(count($params) + 2, ($current - 1) * 10, PDO::PARAM_INT);
        $list->execute();
        $offers = $list->fetchAll();
        return compact('offers', 'total', 'last', 'current');
    }
}
