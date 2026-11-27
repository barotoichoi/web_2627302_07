<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$authError = '';
$authSuccess = '';
$activeTab = 'login';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'login') {
        $activeTab = 'login';
        $accountInput = trim($_POST['account'] ?? '');
        $passwordInput = trim($_POST['password'] ?? '');

        if ($accountInput !== '' && $passwordInput !== '') {
            $_SESSION['user_account'] = $accountInput;
        } else {
            $authError = 'Please enter both your email/phone and password.';
        }
    } elseif ($_POST['action'] === 'register') {
        $activeTab = 'register';
        $regAccount = trim($_POST['reg_account'] ?? '');
        $regPassword = $_POST['reg_password'] ?? '';
        $regConfirmPassword = $_POST['reg_confirm_password'] ?? '';

        if ($regAccount === '' || $regPassword === '' || $regConfirmPassword === '') {
            $authError = 'Please fill in all required registration fields.';
        } elseif ($regPassword !== $regConfirmPassword) {
            $authError = 'Passwords do not match. Please try again.';
        } else {
            $_SESSION['user_account'] = $regAccount;
            $authSuccess = 'Account registered successfully!';
        }
    }
}
?>

<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
    .uni-modal-overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(15, 23, 42, 0.4);
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 9999;
        opacity: 0;
        visibility: hidden;
        transition: all 0.25s ease;
        padding: 16px;
        font-family: 'Plus Jakarta Sans', sans-serif;
    }

    .uni-modal-overlay.active {
        opacity: 1;
        visibility: visible;
    }

    .uni-modal-box {
        position: relative;
        background: #ffffff;
        width: 100%;
        max-width: 440px;
        border-radius: 26px;
        padding: 34px 32px 28px;
        box-shadow: 0 24px 48px -12px rgba(15, 23, 42, 0.18);
        text-align: center;
        transform: scale(0.92);
        transition: transform 0.28s cubic-bezier(0.34, 1.56, 0.64, 1);
    }

    .uni-modal-overlay.active .uni-modal-box {
        transform: scale(1);
    }

    .uni-btn-close {
        position: absolute;
        top: 18px;
        right: 18px;
        width: 34px;
        height: 34px;
        background: #f1f5f9;
        border: none;
        border-radius: 50%;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #475569;
        transition: 0.2s;
    }

    .uni-btn-close:hover {
        background: #e2e8f0;
        color: #0f172a;
    }

    .uni-header-icon {
        width: 52px;
        height: 52px;
        background: #dbeafe;
        color: #1d4ed8;
        border-radius: 16px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 14px;
    }

    .uni-modal-title {
        font-size: 22px;
        font-weight: 800;
        color: #0f172a;
        margin-bottom: 6px;
        letter-spacing: -0.3px;
    }

    .uni-modal-subtitle {
        font-size: 13px;
        color: #64748b;
        margin-bottom: 20px;
    }

    .uni-auth-tabs {
        display: grid;
        grid-template-columns: 1fr 1fr;
        background: #eef2ff;
        padding: 4px;
        border-radius: 14px;
        margin-bottom: 22px;
        gap: 4px;
    }

    .uni-tab-btn {
        border: none;
        background: transparent;
        padding: 10px 12px;
        border-radius: 11px;
        font-size: 14px;
        font-weight: 600;
        color: #475569;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .uni-tab-btn:hover {
        color: #0f172a;
    }

    .uni-tab-btn.active {
        background: #ffffff;
        color: #0f172a;
        font-weight: 700;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.08);
    }

    .uni-auth-panel {
        display: none;
    }

    .uni-auth-panel.active {
        display: block;
    }

    .uni-form-group {
        text-align: left;
        margin-bottom: 15px;
    }

    .uni-form-group label {
        display: block;
        font-size: 13px;
        font-weight: 700;
        color: #1e293b;
        margin-bottom: 7px;
    }

    .uni-input-wrapper {
        position: relative;
        display: flex;
        align-items: center;
        background-color: #eef2ff;
        border-radius: 12px;
        padding: 0 14px;
        border: 1.5px solid transparent;
        transition: 0.2s;
    }

    .uni-input-wrapper:focus-within {
        background-color: #ffffff;
        border-color: #3b82f6;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.14);
    }

    .uni-input-wrapper svg {
        color: #475569;
        flex-shrink: 0;
    }

    .uni-input-wrapper input {
        width: 100%;
        padding: 13px 10px;
        background: transparent;
        border: none;
        outline: none;
        font-size: 14px;
        color: #1e293b;
    }

    .uni-input-wrapper input::placeholder {
        color: #94a3b8;
    }

    .uni-toggle-password {
        cursor: pointer;
        color: #64748b;
        transition: color 0.15s;
    }

    .uni-toggle-password:hover {
        color: #0f172a;
    }

    .uni-options-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 13px;
        margin: 16px 0 22px;
    }

    .uni-remember-me {
        display: flex;
        align-items: center;
        gap: 8px;
        color: #334155;
        font-weight: 500;
        cursor: pointer;
        user-select: none;
    }

    .uni-remember-me input {
        width: 16px;
        height: 16px;
        accent-color: #0284c7;
        cursor: pointer;
        border-radius: 4px;
    }

    .uni-forgot-link {
        color: #0284c7;
        text-decoration: none;
        font-weight: 600;
    }

    .uni-forgot-link:hover {
        text-decoration: underline;
    }

    .uni-btn-submit {
        width: 100%;
        padding: 13.5px;
        background-color: #f59e0b;
        color: #0f172a;
        font-size: 15px;
        font-weight: 700;
        border: none;
        border-radius: 13px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        box-shadow: 0 8px 20px rgba(245, 158, 11, 0.32);
        transition: all 0.2s ease;
        margin-top: 6px;
    }

    .uni-btn-submit:hover {
        background-color: #ea9423;
        transform: translateY(-1px);
    }

    .uni-footer-text {
        margin-top: 20px;
        font-size: 13px;
        color: #64748b;
    }

    .uni-footer-text a {
        color: #0284c7;
        font-weight: 700;
        text-decoration: none;
    }

    .uni-footer-text a:hover {
        text-decoration: underline;
    }

    .uni-auth-alert {
        background: #fee2e2;
        color: #b91c1c;
        font-size: 13px;
        padding: 10px 12px;
        border-radius: 10px;
        margin-bottom: 14px;
        text-align: left;
    }
</style>

<div class="uni-modal-overlay <?= $authError !== '' ? 'active' : '' ?>" id="loginModal">
    <div class="uni-modal-box">
        <button type="button" class="uni-btn-close" id="closeLoginBtn" aria-label="Close">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
        </button>

        <div class="uni-header-icon">
            <svg width="25" height="25" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M12 20h9"></path>
                <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path>
            </svg>
        </div>

        <h2 class="uni-modal-title">Welcome to UniStationery</h2>
        <p class="uni-modal-subtitle">Experience premium stationery &amp; Japanese-standard notebooks</p>

        <div class="uni-auth-tabs" role="tablist">
            <button type="button" class="uni-tab-btn <?= $activeTab === 'login' ? 'active' : '' ?>" data-tab="login">Sign In</button>
            <button type="button" class="uni-tab-btn <?= $activeTab === 'register' ? 'active' : '' ?>" data-tab="register">Sign Up</button>
        </div>

        <?php if ($authError !== ''): ?>
            <div class="uni-auth-alert"><?= htmlspecialchars($authError) ?></div>
        <?php endif; ?>

        <div class="uni-auth-panel <?= $activeTab === 'login' ? 'active' : '' ?>" id="panel-login">
            <form method="POST" action="">
                <input type="hidden" name="action" value="login">

                <div class="uni-form-group">
                    <label for="uniLoginAccount">Email or Phone Number</label>
                    <div class="uni-input-wrapper">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="2"></rect><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"></path></svg>
                        <input type="text" id="uniLoginAccount" name="account" placeholder="Enter your email or phone number" required>
                    </div>
                </div>

                <div class="uni-form-group">
                    <label for="uniLoginPass">Password</label>
                    <div class="uni-input-wrapper">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                        <input type="password" id="uniLoginPass" name="password" placeholder="Enter your password" required>
                        <svg class="uni-toggle-password js-toggle-pass" data-target="uniLoginPass" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                    </div>
                </div>

                <div class="uni-options-row">
                    <label class="uni-remember-me">
                        <input type="checkbox" name="remember" checked>
                        <span>Remember me</span>
                    </label>
                    <a href="#" class="uni-forgot-link">Forgot password?</a>
                </div>

                <button type="submit" class="uni-btn-submit">
                    Sign In <span>&rarr;</span>
                </button>
            </form>

            <div class="uni-footer-text">
                Don't have an account? <a href="#" class="js-switch-auth" data-target-tab="register">Sign up now</a>
            </div>
        </div>

        <div class="uni-auth-panel <?= $activeTab === 'register' ? 'active' : '' ?>" id="panel-register">
            <form method="POST" action="" id="uniRegisterForm">
                <input type="hidden" name="action" value="register">

                <div class="uni-form-group">
                    <label for="uniRegAccount">Email or Phone Number</label>
                    <div class="uni-input-wrapper">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="2"></rect><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"></path></svg>
                        <input type="text" id="uniRegAccount" name="reg_account" placeholder="Enter your email or phone number" required>
                    </div>
                </div>

                <div class="uni-form-group">
                    <label for="uniRegPass">Password</label>
                    <div class="uni-input-wrapper">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                        <input type="password" id="uniRegPass" name="reg_password" placeholder="Create a password" required>
                        <svg class="uni-toggle-password js-toggle-pass" data-target="uniRegPass" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                    </div>
                </div>

                <div class="uni-form-group">
                    <label for="uniRegConfirmPass">Confirm Password</label>
                    <div class="uni-input-wrapper">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                        <input type="password" id="uniRegConfirmPass" name="reg_confirm_password" placeholder="Re-enter your password" required>
                        <svg class="uni-toggle-password js-toggle-pass" data-target="uniRegConfirmPass" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                    </div>
                </div>

                <button type="submit" class="uni-btn-submit">
                    Sign Up <span>&rarr;</span>
                </button>
            </form>

            <div class="uni-footer-text">
                Already have an account? <a href="#" class="js-switch-auth" data-target-tab="login">Sign in now</a>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const openLoginBtns = document.querySelectorAll('.js-open-login-modal');
    const closeLoginBtn = document.getElementById('closeLoginBtn');
    const loginModal = document.getElementById('loginModal');
    const tabBtns = document.querySelectorAll('.uni-tab-btn');
    const authPanels = document.querySelectorAll('.uni-auth-panel');
    const switchLinks = document.querySelectorAll('.js-switch-auth');
    const togglePassIcons = document.querySelectorAll('.js-toggle-pass');
    const registerForm = document.getElementById('uniRegisterForm');

    if (!loginModal) return;

    function switchAuthTab(targetTab) {
        tabBtns.forEach(btn => {
            btn.classList.toggle('active', btn.dataset.tab === targetTab);
        });
        authPanels.forEach(panel => {
            panel.classList.toggle('active', panel.id === 'panel-' + targetTab);
        });
    }

    tabBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            switchAuthTab(btn.dataset.tab);
        });
    });

    switchLinks.forEach(link => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            switchAuthTab(link.dataset.targetTab);
        });
    });

    openLoginBtns.forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            switchAuthTab('login');
            loginModal.classList.add('active');
        });
    });

    if (closeLoginBtn) {
        closeLoginBtn.addEventListener('click', () => {
            loginModal.classList.remove('active');
        });
    }

    loginModal.addEventListener('click', (e) => {
        if (e.target === loginModal) {
            loginModal.classList.remove('active');
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && loginModal.classList.contains('active')) {
            loginModal.classList.remove('active');
        }
    });

    togglePassIcons.forEach(icon => {
        icon.addEventListener('click', () => {
            const targetInput = document.getElementById(icon.dataset.target);
            if (targetInput) {
                targetInput.type = targetInput.type === 'password' ? 'text' : 'password';
            }
        });
    });

    if (registerForm) {
        registerForm.addEventListener('submit', (e) => {
            const pass = document.getElementById('uniRegPass').value;
            const confirmPass = document.getElementById('uniRegConfirmPass').value;
            if (pass !== confirmPass) {
                e.preventDefault();
                alert('Passwords do not match!');
            }
        });
    }
});
</script>