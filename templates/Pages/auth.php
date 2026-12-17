<section class="auth-card">

            <h2><?= $pageTitle ?></h2>

            <?php if (!$isRegister &&
                $registered === '1'): ?>

                <p class="success-message">
                    Registration successful. You can now log in.
                </p>

            <?php endif; ?>

            <form
                method="post"
                action="/api/auth"
                data-auth-action="<?= $action ?>"
                class="auth-form"
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars(
                        $csrfToken,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"
                >

                <label for="email">Email address</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    maxlength="254"
                    autocomplete="email"
                    required
                >

                <label for="password">Password</label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    autocomplete="<?= $isRegister
                        ? 'new-password'
                        : 'current-password' ?>"
                    required
                >

                <?php if ($isRegister): ?>

                    <small>
                        Use at least 12 bytes
                        (maximum 72 bytes).
                    </small>

                <?php endif; ?>

                <button type="submit">
                    <?= $pageTitle ?>
                </button>

                <p class="form-message" role="status"></p>

            </form>

            <?php if ($isRegister): ?>

                <p>
                    Already have an account?
                    <a href="/auth">Log in</a>
                </p>

            <?php else: ?>

                <p>
                    Do not have an account?
                    <a href="/auth?mode=register">
                        Register
                    </a>
                </p>

            <?php endif; ?>

            <noscript>
                JavaScript is required to submit this form.
            </noscript>

        </section>
