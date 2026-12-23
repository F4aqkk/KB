    <div class="heading">
        <h1><?= e($pages[$page]) ?></h1>
        <?php if ($user): ?><a class="button" href="<?= url('new-offer') ?>">Добавить публикацию</a><?php endif ?>
    </div>
    <?php if ($page === 'catalog'): ?>
        <form class="filters" method="get" action="/">
            <input type="hidden" name="page" value="catalog">
            <label>Поиск<input name="q" value="<?= e($search) ?>" maxlength="100" placeholder="Название или описание"></label>
            <label>Тип<select name="type">
                <option value="">Все типы</option>
                <?php foreach ($types as $key => $label): ?>
                    <option value="<?= e($key) ?>" <?= $key === $type ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach ?>
            </select></label>
            <label>Категория<select name="category">
                <option value="">Все категории</option>
                <?php foreach ($categories as $key => $label): ?>
                    <option value="<?= e($key) ?>" <?= $key === $category ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach ?>
            </select></label>
            <label>Сортировка<select name="sort">
                <?php foreach ($orders as $key => $label): ?>
                    <option value="<?= e($key) ?>" <?= $key === $sort ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach ?>
            </select></label>
            <button>Найти</button>
            <a href="<?= url('catalog') ?>">Сбросить</a>
        </form>
        <p class="muted">Найдено публикаций: <?= $total ?></p>
    <?php endif ?>
    <?php if (!$offers): ?>
        <p class="panel"><?= $page === 'mine' ? 'У вас пока нет публикаций.' : 'Подходящих публикаций пока нет.' ?></p>
    <?php endif ?>
    <div class="cards">
        <?php foreach ($offers as $item): ?>
            <article class="card">
                <p class="tag"><?= e($categories[$item['category']]) ?> · <?= e($types[$item['type']]) ?></p>
                <h2><a href="<?= e(url('offer', ['id' => $item['id']])) ?>"><?= e($item['title']) ?></a></h2>
                <p><?= e(mb_strimwidth($item['description'], 0, 180, '…')) ?></p>
                <footer class="muted">
                    <?= e($page === 'mine' ? $offerStatuses[$item['status']] : $item['author']) ?>
                    · <time datetime="<?= e(substr($item['created_at'], 0, 10)) ?>"><?= e(substr($item['created_at'], 0, 10)) ?></time>
                </footer>
            </article>
        <?php endforeach ?>
    </div>
    <?php if ($page === 'catalog' && $last > 1): ?>
        <div class="pagination" role="navigation" aria-label="Страницы каталога">
            <?php if ($current > 1): ?><a href="<?= e(url('catalog', $filters + ['p' => $current - 1])) ?>">Назад</a><?php endif ?>
            <span aria-current="page">Страница <?= $current ?> из <?= $last ?></span>
            <?php if ($current < $last): ?><a href="<?= e(url('catalog', $filters + ['p' => $current + 1])) ?>">Вперёд</a><?php endif ?>
        </div>
    <?php endif ?>
