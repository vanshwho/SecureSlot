<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= \App\Core\View::escape($appName ?? 'SecureSlot') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/assets/css/app.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container">
        <a class="navbar-brand fw-semibold" href="/">SecureSlot</a>
        <span class="navbar-text text-white-50">Clinic appointments, made simpler</span>
    </div>
</nav>
<main class="container py-5">
    <?= $content ?>
</main>
<footer class="border-top py-4">
    <div class="container small text-secondary">SecureSlot · Built with PHP and MySQL</div>
</footer>
<script src="/assets/js/app.js" defer></script>
</body>
</html>
