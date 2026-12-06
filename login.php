                        ? 'Sign in to view full PDFs and track download requests.'
                        : 'Register using your PUP institutional credentials.') ?>
            </p>
        </div>

        <?php if ($user): ?>
            <div class="signed-in-card">
                <div>
                    <strong><?= e($user['full_name']) ?></strong>
                    <span><?= e($user['student_id']) ?> &middot; <?= e($user['program']) ?> (<?= e(ucfirst($user['role'])) ?>)</span>
                    <small><?= e($user['email']) ?></small>
                </div>
                <a class="auth-submit" href="<?= e(url('account.php')) ?>">My Account &amp; Download Requests</a>
                <?php if (is_admin($user)): ?>
                    <a class="auth-submit" href="<?= e(url('admin/index.php')) ?>">Open Admin Dashboard</a>
                <?php endif; ?>
                <a class="outline-button" style="justify-content:center;" href="<?= e(url('logout.php?token=' . urlencode(csrf_token()))) ?>">Sign out</a>
            </div>
        <?php else: ?>
            <form method="post" action="<?= e(url('login.php?mode=' . $mode . ($next !== 'index.php' ? '&next=' . urlencode($next) : ''))) ?>">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="<?= e($mode) ?>">
                <input type="hidden" name="next" value="<?= e($next) ?>">

                <?php if ($mode === 'register'): ?>
                    <label>
                        <span>Full name</span>
                        <div class="field">
                            <input name="full_name" autocomplete="name" value="<?= e($form['full_name']) ?>" placeholder="Juan M. Dela Cruz" required>
                        </div>
                    </label>
                    <label>
                        <span>Student / Faculty ID</span>
                        <div class="field">
                            <input name="student_id" value="<?= e($form['student_id']) ?>" placeholder="2024-00000-MN-0" required>
                        </div>
                    </label>
                    <label>
                        <span>Diploma program</span>
                        <div class="field">
                            <select name="program" required>
                                <option value="" disabled <?= $form['program'] === '' ? 'selected' : '' ?>>Select your program</option>
                                <?php foreach (ITECH_PROGRAMS as $code => $label): ?>
                                    <option value="<?= e($code) ?>" <?= $form['program'] === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </label>
                <?php endif; ?>

                <label>
                    <span>Institutional email</span>
                    <div class="field">
                        <input name="email" type="email" autocomplete="email" value="<?= e($form['email']) ?>" placeholder="name@iskolarngbayan.pup.edu.ph" required>
                    </div>
                </label>

                <label>
                    <span>Password</span>
                    <div class="field">
                        <input name="password" type="password" minlength="8" autocomplete="<?= $mode === 'login' ? 'current-password' : 'new-password' ?>" placeholder="At least 8 characters" required>
                        <button type="button" class="toggle-password" aria-label="Show password" aria-pressed="false">
                            <svg class="icon-eye" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                            <svg class="icon-eye-off" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="display:none">
                                <path d="M17.94 17.94A10.9 10.9 0 0 1 12 19c-6.5 0-10-7-10-7a18.5 18.5 0 0 1 5.06-5.94"/>
                                <path d="M9.9 4.24A10.9 10.9 0 0 1 12 5c6.5 0 10 7 10 7a18.5 18.5 0 0 1-2.16 3.19"/>
                                <path d="M1 1l22 22"/>
                            </svg>
                        </button>
                    </div>
                </label>

                <div class="privacy-notice">
                    <div class="privacy-notice-heading">
                        <strong>Data Privacy Notice</strong>
                    </div>
                    <p>
                        In accordance with the Data Privacy Act of 2012 (Republic Act No. 10173), your
                        information is processed only for account verification, repository access, and
                        institutional research services.
                    </p>
                    <?php if ($mode === 'register'): ?>
                        <label class="privacy-consent">
                            <input type="checkbox" name="privacy_consent" value="1" required>
                            <span>I consent to this processing and will use repository documents for legitimate academic purposes.</span>
                        </label>
                    <?php endif; ?>
                </div>

                <?php if ($message !== ''): ?>
                    <p class="form-message <?= e($messageType) ?>" role="alert"><?= e($message) ?></p>
                <?php endif; ?>

                <button class="auth-submit" type="submit">
                    <?= $mode === 'login' ? 'Sign in to ScholarLocal' : 'Create account' ?>
                </button>
            </form>

            <div class="auth-links">
                <?php if ($mode === 'login' && $selfRegEnabled): ?>
                    <a href="<?= e(url('login.php?mode=register' . ($next !== 'index.php' ? '&next=' . urlencode($next) : ''))) ?>">Register a new account</a>
                    <span>&middot;</span>
                <?php elseif ($mode === 'register'): ?>
                    <a href="<?= e(url('login.php?mode=login' . ($next !== 'index.php' ? '&next=' . urlencode($next) : ''))) ?>">Return to sign in</a>
                    <span>&middot;</span>
                <?php endif; ?>
                <a href="<?= e(url('admin/login.php')) ?>">Repository staff portal</a>
            </div>
        <?php endif; ?>

        <p class="security-note">Student sessions and repository staff access are kept separate.</p>
    </section>
</main>

<script>
document.querySelectorAll('.toggle-password').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var input = btn.parentElement.querySelector('input');
        var show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.setAttribute('aria-pressed', show ? 'true' : 'false');
        btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        btn.querySelector('.icon-eye').style.display = show ? 'none' : '';
        btn.querySelector('.icon-eye-off').style.display = show ? '' : 'none';
    });