<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">

        <div class="card shadow-sm border-0">
            <div class="card-body p-4">

                <h2 class="mb-2">Welcome Back</h2>

                <p class="text-secondary mb-4">
                    Login to your SecureSlot account.
                </p>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <?php foreach ($errors as $error): ?>
                            <div><?= \App\Core\View::escape($error) ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="/login">

                    <input
                        type="hidden"
                        name="_token"
                        value="<?= \App\Core\View::escape($csrfToken) ?>"
                    >

                    <div class="mb-3">
                        <label class="form-label">Email Address</label>

                        <input
                            type="email"
                            name="email"
                            class="form-control"
                            value="<?= \App\Core\View::escape($old['email'] ?? '') ?>"
                            autocomplete="username"
                            required
                        >
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Password</label>

                        <input
                            type="password"
                            name="password"
                            class="form-control"
                            autocomplete="current-password"
                            required
                        >
                    </div>

                    <button class="btn btn-primary w-100" type="submit">
                        Login
                    </button>

                </form>

                <p class="text-center mt-4 mb-0">
                    Don't have an account?
                    <a href="/register">Register</a>
                </p>

            </div>
        </div>

    </div>
</div>