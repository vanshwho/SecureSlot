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

        <a class="navbar-brand fw-semibold" href="/">
            SecureSlot
        </a>

        <div class="d-flex align-items-center gap-3">

            <a href="/doctors" class="btn btn-link text-white text-decoration-none">Doctors</a>
            <?php if (\App\Core\Session::check()): ?>
                <?php if (\App\Core\Session::user()['role'] === 'admin'): ?>
                    <a href="/admin" class="btn btn-link text-white text-decoration-none">Admin</a>
                <?php else: ?>
                    <a href="/my-bookings" class="btn btn-link text-white text-decoration-none">My appointments</a>
                <?php endif; ?>
                <span class="navbar-text text-white">
                    Hello,
                    <?= \App\Core\View::escape(
                        \App\Core\Session::user()['name']
                    ) ?>
                </span>

                <form method="POST" action="/logout" class="m-0">
                    <input
                        type="hidden"
                        name="_token"
                        value="<?= \App\Core\View::escape(
                            \App\Core\Csrf::token()
                        ) ?>"
                    >

                    <button type="submit" class="btn btn-outline-light btn-sm">
                        Logout
                    </button>
                </form>

            <?php else: ?>

                <a href="/login" class="btn btn-outline-light btn-sm">
                    Login
                </a>

                <a href="/register" class="btn btn-light btn-sm">
                    Register
                </a>

            <?php endif; ?>

        </div>
    </div>
</nav>
<main class="container py-5">

    <?php if ($success = \App\Core\Session::getFlash('success')): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?= \App\Core\View::escape($success) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($error = \App\Core\Session::getFlash('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?= \App\Core\View::escape($error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?= $content ?>

</main>
<footer class="border-top py-4">
    <div class="container small text-secondary">SecureSlot · Built with PHP and MySQL</div>
</footer>
<script src="/assets/js/app.js" defer></script>
</body>
</html>
