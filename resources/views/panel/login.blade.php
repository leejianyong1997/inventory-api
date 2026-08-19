{{-- Login card --}}
<div id="login-view" class="login-wrap hidden">
    <div class="login-card">
        <div class="login-head">
            <span class="brand"><span class="tick"></span>Stockroom Console</span>
            <p>Inventory API · Operator access</p>
        </div>
        <form class="login-body" id="login-form" novalidate>
            <div class="field">
                <label for="login-email">Email</label>
                <input id="login-email" type="email" autocomplete="username" required>
                <div class="error" data-err="email"></div>
            </div>
            <div class="field">
                <label for="login-password">Password</label>
                <input id="login-password" type="password" autocomplete="current-password" required>
                <div class="error" data-err="password"></div>
            </div>
            <button type="submit" class="btn btn-primary btn-block" id="login-btn">Sign in</button>
            <div class="login-hint">Seeded account: admin@example.com / password</div>
        </form>
    </div>
</div>
