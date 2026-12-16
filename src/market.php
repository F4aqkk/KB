<?php
declare(strict_types=1);

$types = ['offer' => 'Предлагаю помощь', 'seek' => 'Ищу помощь'];
$categories = ['programming' => 'Программирование', 'design' => 'Дизайн', 'math' => 'Математика', 'other' => 'Другое'];
$offerStatuses = ['active' => 'Активна', 'closed' => 'Закрыта'];
$requestStatuses = ['pending' => 'Ожидает решения', 'accepted' => 'Принята', 'rejected' => 'Отклонена', 'cancelled' => 'Отменена'];
$userId = $user['id'] ?? null;

switch ($page) {
    case 'catalog':
        $orders = [
            'new' => ['o.created_at DESC, o.id DESC', 'Сначала новые'],
            'old' => ['o.created_at ASC, o.id ASC', 'Сначала старые'],
            'title-asc' => ['o.title ASC, o.id ASC', 'По названию ↑'],
            'title-desc' => ['o.title DESC, o.id DESC', 'По названию ↓'],
        ];
        $search = is_string($_GET['q'] ?? null) && mb_check_encoding($_GET['q'], 'UTF-8')
            ? mb_substr(trim(str_replace("\0", '', $_GET['q'])), 0, 100) : '';
        $type = is_string($_GET['type'] ?? null) && isset($types[$_GET['type']]) ? $_GET['type'] : '';
        $category = is_string($_GET['category'] ?? null) && isset($categories[$_GET['category']]) ? $_GET['category'] : '';
        $sort = is_string($_GET['sort'] ?? null) && isset($orders[$_GET['sort']]) ? $_GET['sort'] : 'new';
        $where = " WHERE o.status = 'active'";
        $params = [];
        if ($search !== '') {
            $pdo->sqliteCreateFunction('kb_fold', static fn(string $value): string => mb_strtolower($value, 'UTF-8'), 1);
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
        $count = $pdo->prepare('SELECT COUNT(*) FROM offers o' . $where);
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $last = max(1, (int) ceil($total / 10));
        $requested = filter_var($_GET['p'] ?? 1, FILTER_VALIDATE_INT);
        $current = min($last, max(1, $requested ?: 1));
        $list = $pdo->prepare(
            'SELECT o.id, o.title, o.description, o.type, o.category, o.created_at, u.name AS author
             FROM offers o JOIN users u ON u.id = o.user_id' . $where .
            ' ORDER BY ' . $orders[$sort][0] . ' LIMIT ? OFFSET ?'
        );
        foreach ($params as $index => $value) {
            $list->bindValue($index + 1, $value);
        }
        $list->bindValue(count($params) + 1, 10, PDO::PARAM_INT);
        $list->bindValue(count($params) + 2, ($current - 1) * 10, PDO::PARAM_INT);
        $list->execute();
        $offers = $list->fetchAll();
        $filters = array_filter(['q' => $search, 'type' => $type, 'category' => $category, 'sort' => $sort], 'strlen');
        break;

    case 'mine':
        $list = $pdo->prepare(
            "SELECT id, title, description, type, category, status, created_at
             FROM offers WHERE user_id = ? AND status <> 'deleted' ORDER BY id DESC"
        );
        $list->execute([$userId]);
        $offers = $list->fetchAll();
        break;

    case 'offer':
    case 'new-offer':
    case 'edit-offer':
    case 'delete-offer':
    case 'send-request':
        $offer = ['title' => '', 'description' => '', 'type' => '', 'category' => '', 'status' => 'active'];
        if ($page !== 'new-offer') {
            $id = inputId($_GET['id'] ?? null);
            $query = $pdo->prepare(
                "SELECT o.id, o.user_id, o.title, o.description, o.type, o.category, o.status,
                        o.created_at, u.name AS author
                 FROM offers o JOIN users u ON o.user_id = u.id
                 WHERE o.id = ? AND o.status <> 'deleted'"
            );
            $query->execute([$id]);
            $offer = $query->fetch();
            if (!$offer) {
                fail(404, 'Публикация не найдена.');
            }
            $isAuthor = $offer['user_id'] === $userId;
            if (in_array($page, ['edit-offer', 'delete-offer'], true) && !$isAuthor) {
                fail(403, 'Изменять публикацию может только её автор.');
            }
        }
        if ($page === 'delete-offer') {
            if (field('confirm') !== 'yes') {
                fail(422, 'Подтвердите удаление публикации.');
            }
            $delete = $pdo->prepare("UPDATE offers SET status = 'deleted', updated_at = CURRENT_TIMESTAMP WHERE id = ? AND user_id = ?");
            $delete->execute([$id, $userId]);
            $_SESSION['notice'] = 'Публикация удалена из каталога.';
            redirect('mine');
        }
        if ($page === 'send-request') {
            if ($isAuthor) {
                fail(403, 'Отклик на свою публикацию недоступен.');
            }
            if ($offer['status'] !== 'active') {
                fail(409, 'Публикация закрыта.');
            }
            $message = field('message');
            if ($message === '' || mb_strlen($message) > 1000 || str_contains($message, "\0")) {
                $errors[] = 'Введите сообщение длиной от 1 до 1000 символов.';
                $page = 'offer';
                break;
            }
            $insert = $pdo->prepare(
                "INSERT INTO requests (offer_id, sender_id, receiver_id, message)
                 SELECT id, ?, user_id, ? FROM offers WHERE id = ? AND status = 'active' AND user_id <> ?
                 ON CONFLICT (offer_id, sender_id) DO NOTHING"
            );
            $insert->execute([$userId, $message, $id, $userId]);
            if ($insert->rowCount() === 0) {
                fail(409, 'Заявка уже существует или публикация больше недоступна.');
            }
            $_SESSION['notice'] = 'Заявка отправлена.';
            redirect('requests');
        }
        if ($page === 'offer') {
            break;
        }
        if ($method === 'POST') {
            $offer['title'] = field('title');
            $offer['description'] = field('description');
            $offer['type'] = field('type');
            $offer['category'] = field('category');
            $offer['status'] = $page === 'new-offer' ? 'active' : field('status');
            if (mb_strlen($offer['title']) < 3 || mb_strlen($offer['title']) > 100 || str_contains($offer['title'], "\0")) {
                $errors[] = 'Введите заголовок длиной от 3 до 100 символов.';
            }
            if ($offer['description'] === '' || mb_strlen($offer['description']) > 2000 || str_contains($offer['description'], "\0")) {
                $errors[] = 'Введите описание длиной от 1 до 2000 символов.';
            }
            if (!isset($types[$offer['type']], $categories[$offer['category']], $offerStatuses[$offer['status']])) {
                $errors[] = 'Выберите допустимый тип, категорию и статус.';
            }
            if ($errors) {
                break;
            }
            $values = [$offer['title'], $offer['description'], $offer['type'], $offer['category'], $offer['status']];
            if ($page === 'new-offer') {
                $write = $pdo->prepare('INSERT INTO offers (title, description, type, category, status, user_id) VALUES (?, ?, ?, ?, ?, ?)');
                $write->execute([...$values, $userId]);
                $id = (int) $pdo->lastInsertId();
            } else {
                $write = $pdo->prepare(
                    "UPDATE offers SET title = ?, description = ?, type = ?, category = ?, status = ?, updated_at = CURRENT_TIMESTAMP
                     WHERE id = ? AND user_id = ? AND status <> 'deleted'"
                );
                $write->execute([...$values, $id, $userId]);
                if (!$write->rowCount()) {
                    fail(409, 'Публикация больше недоступна.');
                }
            }
            $_SESSION['notice'] = 'Публикация сохранена.';
            header('Location: ' . url('offer', ['id' => $id]), true, 303);
            exit;
        }
        break;

    case 'requests':
        $incoming = ($_GET['tab'] ?? '') === 'incoming';
        $ownerColumn = $incoming ? 'receiver_id' : 'sender_id';
        $peerColumn = $incoming ? 'sender_id' : 'receiver_id';
        $list = $pdo->prepare(
            "SELECT r.id, r.message, r.status, r.created_at, o.id AS offer_id, o.title, o.status AS offer_status, u.name AS peer
             FROM requests r JOIN offers o ON o.id = r.offer_id JOIN users u ON u.id = r.$peerColumn
             WHERE r.$ownerColumn = ? ORDER BY r.id DESC"
        );
        $list->execute([$userId]);
        $requests = $list->fetchAll();
        break;

    case 'request-status':
        $id = inputId($_GET['id'] ?? null);
        $action = field('status');
        if (!in_array($action, ['accepted', 'rejected', 'cancelled'], true)) {
            fail(422, 'Неизвестный статус заявки.');
        }
        $incoming = $action !== 'cancelled';
        $ownerColumn = $incoming ? 'receiver_id' : 'sender_id';
        $update = $pdo->prepare(
            "UPDATE requests SET status = ?, updated_at = CURRENT_TIMESTAMP
             WHERE id = ? AND $ownerColumn = ? AND status = 'pending'"
        );
        $update->execute([$action, $id, $userId]);
        if (!$update->rowCount()) {
            $check = $pdo->prepare("SELECT id FROM requests WHERE id = ? AND $ownerColumn = ?");
            $check->execute([$id, $userId]);
            if (!$check->fetchColumn()) {
                fail(403, 'Действие недоступно для этой заявки.');
            }
            fail(409, 'Решение по заявке уже принято.');
        }
        $_SESSION['notice'] = 'Статус заявки обновлён.';
        header('Location: ' . url('requests', ['tab' => $incoming ? 'incoming' : 'outgoing']), true, 303);
        exit;
}
