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
