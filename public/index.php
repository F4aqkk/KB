<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

$page = $_GET['page'] ?? 'home';
$pages = [
    'home' => 'Главная',
    'register' => 'Регистрация',
    'login' => 'Вход',
    'profile' => 'Личный кабинет',
    'logout' => 'Выход',
    'catalog' => 'Каталог',
    'offer' => 'Публикация',
    'mine' => 'Мои публикации',
    'new-offer' => 'Новая публикация',
    'edit-offer' => 'Редактирование публикации',
    'delete-offer' => 'Удаление публикации',
    'requests' => 'Заявки',
    'send-request' => 'Отправка заявки',
    'request-status' => 'Изменение статуса',
];
if (!is_string($page) || !isset($pages[$page])) {
    http_response_code(404);
    exit('Страница не найдена.');
}

$user = null;
if (isset($_SESSION['user_id'])) {
    $query = $pdo->prepare('SELECT id, name, email, bio, skills, created_at FROM users WHERE id = ?');
    $query->execute([$_SESSION['user_id']]);
    $user = $query->fetch() ?: null;
    if ($user === null) {
        unset($_SESSION['user_id']);
    }
}

if (in_array($page, ['profile', 'logout', 'mine', 'new-offer', 'edit-offer', 'delete-offer', 'requests', 'send-request', 'request-status'], true) && $user === null) {
    redirect('login');
}
if (in_array($page, ['register', 'login'], true) && $user !== null) {
    redirect('profile');
}

$method = $_SERVER['REQUEST_METHOD'];
$allowedMethods = match ($page) {
    'logout', 'delete-offer', 'send-request', 'request-status' => ['POST'],
    'home', 'catalog', 'offer', 'mine', 'requests' => ['GET', 'HEAD'],
    default => ['GET', 'HEAD', 'POST'],
};
if (!in_array($method, $allowedMethods, true)) {
    header('Allow: ' . implode(', ', $allowedMethods));
    http_response_code(405);
    exit('Метод не поддерживается.');
}

$errors = [];
$name = $user['name'] ?? '';
$email = $user['email'] ?? '';
$bio = $user['bio'] ?? '';
$skills = $user['skills'] ?? '';

if ($method === 'POST') {
    if (!hash_equals($_SESSION['csrf'], field('csrf', false))) {
        http_response_code(403);
        exit('Форма устарела. Откройте страницу заново.');
    }

    if ($page === 'logout') {
        $_SESSION = [];
        session_regenerate_id(true);
        redirect('home');
    }

    if ($page === 'register' || $page === 'profile') {
        $name = field('name');
        if (mb_strlen($name) < 2 || mb_strlen($name) > 80 || str_contains($name, "\0")) {
            $errors[] = 'Введите имя длиной от 2 до 80 символов.';
        }
    }

    if ($page === 'register' || $page === 'login') {
        $email = strtolower(field('email'));
        $password = field('password', false);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
            $errors[] = 'Введите корректный адрес электронной почты.';
        }
        if ($password === '' || strlen($password) > 72 || str_contains($password, "\0")) {
            $errors[] = 'Введите пароль длиной до 72 байт.';
        } elseif ($page === 'register' && mb_strlen($password) < 8) {
            $errors[] = 'Придумайте пароль минимум из 8 символов.';
        }
    }

    if ($page === 'profile') {
        $bio = field('bio');
        $skills = field('skills');
        if (mb_strlen($bio) > 1000 || str_contains($bio, "\0")) {
            $errors[] = 'Описание должно содержать не более 1000 символов.';
        }
        if (mb_strlen($skills) > 300 || str_contains($skills, "\0")) {
            $errors[] = 'Список навыков должен содержать не более 300 символов.';
        }
        if (!$errors) {
            $update = $pdo->prepare('UPDATE users SET name = ?, bio = ?, skills = ? WHERE id = ?');
            $update->execute([$name, $bio, $skills, $user['id']]);
            $_SESSION['notice'] = 'Профиль сохранён.';
            redirect('profile');
        }
    }

    if (!$errors && $page === 'register') {
        $insert = $pdo->prepare(
            'INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?) ON CONFLICT(email) DO NOTHING'
        );
        $insert->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
        if ($insert->rowCount() === 1) {
            $_SESSION['notice'] = 'Аккаунт создан. Войдите, чтобы открыть кабинет.';
            redirect('login');
        }
        $errors[] = 'Этот адрес электронной почты уже зарегистрирован.';
    }

    if (!$errors && $page === 'login') {
        $query = $pdo->prepare('SELECT id, password_hash FROM users WHERE email = ?');
        $query->execute([$email]);
        $account = $query->fetch();
        if ($account && password_verify($password, $account['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION = ['user_id' => (int) $account['id']];
            redirect('profile');
        }
        $errors[] = 'Неверная почта или пароль.';
    }

}

$marketPages = ['catalog', 'offer', 'mine', 'new-offer', 'edit-offer', 'delete-offer', 'requests', 'send-request', 'request-status'];
if (in_array($page, $marketPages, true)) {
    require dirname(__DIR__) . '/src/market.php';
}
if ($errors) {
    http_response_code(422);
}

$notice = $_SESSION['notice'] ?? '';
unset($_SESSION['notice']);
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pages[$page]) ?> · Колледж.Банк</title>
    <link rel="stylesheet" href="/styles.css">
</head>
<body>
<header class="top">
    <nav aria-label="Основная навигация">
        <a class="brand" href="/">Колледж<span>.Банк</span></a>
        <a href="/?page=catalog">Каталог</a>
        <?php if ($user): ?>
            <a href="/?page=mine">Мои публикации</a>
            <a href="/?page=requests">Заявки</a>
            <a href="/?page=profile">Кабинет</a>
            <form method="post" action="/?page=logout">
                <?= csrfInput() ?>
                <button class="quiet">Выйти</button>
            </form>
        <?php else: ?>
            <a href="/?page=login">Войти</a>
            <a href="/?page=register">Регистрация</a>
        <?php endif ?>
    </nav>
</header>
<main>
    <?php if ($notice): ?>
        <p class="notice" role="status"><?= e($notice) ?></p>
    <?php endif ?>
    <?php if ($errors): ?>
        <ul class="errors" role="alert">
            <?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach ?>
        </ul>
    <?php endif ?>

    <?php if ($page === 'home'): ?>
        <section class="hero">
            <h1>Студенты помогают друг другу</h1>
            <p>Колледж.Банк — площадка для обмена знаниями и поиска партнёров для учебных проектов.</p>
            <a class="button" href="/?page=catalog">Открыть каталог</a>
        </section>
    <?php elseif (in_array($page, $marketPages, true)): ?>
        <?php require dirname(__DIR__) . '/src/market-view.php'; ?>
    <?php else: ?>
        <section class="panel">
            <h1><?= e($pages[$page]) ?></h1>
            <?php if ($page === 'profile'): ?>
                <dl class="details">
                    <div><dt>Электронная почта</dt><dd><?= e($email) ?></dd></div>
                    <div><dt>Дата регистрации</dt><dd><?= e(substr($user['created_at'], 0, 10)) ?></dd></div>
                </dl>
            <?php endif ?>
            <form class="fields" method="post" action="/?page=<?= e($page) ?>">
                <?= csrfInput() ?>
                <?php if ($page !== 'login'): ?>
                    <label>Имя<input name="name" autocomplete="name" value="<?= e($name) ?>" required minlength="2" maxlength="80"></label>
                <?php endif ?>
                <?php if ($page === 'profile'): ?>
                    <label>О себе<textarea name="bio" maxlength="1000" rows="4"><?= e($bio) ?></textarea></label>
                    <label>Навыки<input name="skills" maxlength="300" value="<?= e($skills) ?>"></label>
                <?php else: ?>
                    <label>Электронная почта<input name="email" type="email" autocomplete="username" maxlength="254" value="<?= e($email) ?>" required></label>
                    <label>Пароль<input name="password" type="password" autocomplete="<?= $page === 'login' ? 'current-password' : 'new-password' ?>" <?= $page === 'register' ? 'minlength="8" ' : '' ?>required></label>
                <?php endif ?>
                <button><?= match ($page) {
                    'profile' => 'Сохранить профиль',
                    'register' => 'Создать аккаунт',
                    'login' => 'Войти',
                } ?></button>
            </form>
        </section>
    <?php endif ?>
</main>
</body>
</html>
