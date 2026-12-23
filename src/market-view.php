<?php if ($page === 'catalog' || $page === 'mine'): ?>
    <?php require dirname(__DIR__) . '/app/Views/offers/index.php'; ?>
<?php elseif ($page === 'offer'): ?>
    <p><a href="<?= url('catalog') ?>">К каталогу</a></p>
    <article class="panel detail">
        <p class="tag"><?= e($categories[$offer['category']]) ?> · <?= e($types[$offer['type']]) ?> · <?= e($offerStatuses[$offer['status']]) ?></p>
        <h1><?= e($offer['title']) ?></h1>
        <p class="muted"><?= e($offer['author']) ?> · <?= e(substr($offer['created_at'], 0, 10)) ?></p>
        <p class="description"><?= e($offer['description']) ?></p>
        <?php if ($isAuthor): ?>
            <a class="button" href="<?= e(url('edit-offer', ['id' => $id])) ?>">Редактировать</a>
            <form class="delete-form" method="post" action="<?= e(url('delete-offer', ['id' => $id])) ?>">
                <?= csrfInput() ?>
                <label class="check"><input type="checkbox" name="confirm" value="yes" required> Подтверждаю удаление</label>
                <button class="danger">Удалить публикацию</button>
            </form>
        <?php elseif ($offer['status'] === 'active' && $user): ?>
            <form class="fields" method="post" action="<?= e(url('send-request', ['id' => $id])) ?>">
                <?= csrfInput() ?>
                <label>Сообщение автору<textarea name="message" maxlength="1000" rows="4" required><?= e($message ?? '') ?></textarea></label>
                <button>Отправить заявку</button>
            </form>
        <?php elseif ($offer['status'] === 'active'): ?>
            <a class="button" href="<?= url('login') ?>">Войти, чтобы откликнуться</a>
        <?php endif ?>
    </article>
<?php elseif ($page === 'new-offer' || $page === 'edit-offer'): ?>
    <section class="panel">
        <h1><?= e($pages[$page]) ?></h1>
        <form class="fields" method="post" action="<?= e(url($page, isset($id) ? ['id' => $id] : [])) ?>">
            <?= csrfInput() ?>
            <label>Заголовок<input name="title" minlength="3" maxlength="100" value="<?= e($offer['title']) ?>" required></label>
            <label>Описание<textarea name="description" maxlength="2000" rows="6" required><?= e($offer['description']) ?></textarea></label>
            <?php foreach (['type' => ['Тип', $types], 'category' => ['Категория', $categories]] as $field => [$label, $options]): ?>
                <label><?= e($label) ?><select name="<?= e($field) ?>" required>
                    <option value="">Выберите значение</option>
                    <?php foreach ($options as $key => $option): ?>
                        <option value="<?= e($key) ?>" <?= $key === $offer[$field] ? 'selected' : '' ?>><?= e($option) ?></option>
                    <?php endforeach ?>
                </select></label>
            <?php endforeach ?>
            <?php if ($page === 'edit-offer'): ?>
                <label>Статус<select name="status" required>
                    <?php foreach ($offerStatuses as $key => $label): ?>
                        <option value="<?= e($key) ?>" <?= $key === $offer['status'] ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach ?>
                </select></label>
            <?php endif ?>
            <button>Сохранить публикацию</button>
        </form>
    </section>
<?php elseif ($page === 'requests'): ?>
    <div class="heading"><h1>Заявки</h1></div>
    <div class="tabs" role="navigation" aria-label="Списки заявок">
        <a href="<?= e(url('requests', ['tab' => 'outgoing'])) ?>" <?= $incoming ? '' : 'aria-current="page"' ?>>Исходящие</a>
        <a href="<?= e(url('requests', ['tab' => 'incoming'])) ?>" <?= $incoming ? 'aria-current="page"' : '' ?>>Входящие</a>
    </div>
    <?php if (!$requests): ?><p class="panel">В этом списке пока нет заявок.</p><?php endif ?>
    <div class="cards">
        <?php foreach ($requests as $item): ?>
            <article class="card">
                <p class="tag"><?= e($requestStatuses[$item['status']]) ?></p>
                <h2>
                    <?php if ($item['offer_status'] === 'deleted'): ?>
                        <?= e($item['title']) ?> <small>(удалена)</small>
                    <?php else: ?>
                        <a href="<?= e(url('offer', ['id' => $item['offer_id']])) ?>"><?= e($item['title']) ?></a>
                    <?php endif ?>
                </h2>
                <p class="muted"><?= $incoming ? 'От кого' : 'Кому' ?>: <?= e($item['peer']) ?> · <?= e(substr($item['created_at'], 0, 10)) ?></p>
                <p class="description"><?= e($item['message']) ?></p>
                <?php if ($item['status'] === 'pending'): ?>
                    <form class="actions" method="post" action="<?= e(url('request-status', ['id' => $item['id']])) ?>">
                        <?= csrfInput() ?>
                        <?php if ($incoming): ?>
                            <button name="status" value="accepted">Принять</button>
                            <button class="danger" name="status" value="rejected">Отклонить</button>
                        <?php else: ?>
                            <button class="danger" name="status" value="cancelled">Отменить</button>
                        <?php endif ?>
                    </form>
                <?php endif ?>
            </article>
        <?php endforeach ?>
    </div>
<?php endif ?>
