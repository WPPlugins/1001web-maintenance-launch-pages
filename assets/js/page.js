/* 1001Web Maintenance & Launch Pages - compte a rebours, panneau, modales, Turnstile. Donnees : window.mgeniusPage */
var mgeniusPage = window.mgeniusPage || { ajaxUrl: '', i18n: {} };
var mgeniusI18n = mgeniusPage.i18n;

function mgeniusToggleSidebar() {
    const sidebar = document.getElementById('mg-sidebar');
    const trigger = document.getElementById('mg-sidebar-trigger');

    if (sidebar && trigger) {
        const isOpen = sidebar.classList.toggle('mg-sidebar-open');
        trigger.classList.toggle('mg-trigger-open');
        trigger.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        sidebar.setAttribute('aria-hidden', isOpen ? 'false' : 'true');
        trigger.setAttribute('aria-label', isOpen
            ? trigger.getAttribute('data-label-close') || mgeniusI18n.closePanel
            : mgeniusI18n.openPanel
        );
    }
}

// Ouverture et fermeture du panneau latéral (anciens attributs onclick).
(function() {
    var trigger = document.getElementById('mg-sidebar-trigger');
    var closeBtn = document.querySelector('#mg-sidebar .mg-sidebar-close');
    if (trigger) { trigger.addEventListener('click', function() { mgeniusToggleSidebar(); }); }
    if (closeBtn) { closeBtn.addEventListener('click', function() { mgeniusToggleSidebar(); }); }
})();

document.addEventListener('click', function(e) {
    const sidebar = document.getElementById('mg-sidebar');
    const trigger = document.getElementById('mg-sidebar-trigger');

    if (sidebar && sidebar.classList.contains('mg-sidebar-open')) {
        if (!sidebar.contains(e.target) && !trigger.contains(e.target)) {
            sidebar.classList.remove('mg-sidebar-open');
            trigger.classList.remove('mg-trigger-open');
            trigger.setAttribute('aria-expanded', 'false');
            sidebar.setAttribute('aria-hidden', 'true');
        }
    }
});

(function() {
    const countdownEl = document.getElementById('mg-countdown');
    if (!countdownEl) return;

    const targetTimestamp = parseInt(countdownEl.dataset.target) * 1000;
    const endText = countdownEl.dataset.endText;
    const showDays = countdownEl.dataset.showDays === '1';
    const showHours = countdownEl.dataset.showHours === '1';
    const showMinutes = countdownEl.dataset.showMinutes === '1';
    const showSeconds = countdownEl.dataset.showSeconds === '1';
    const autoDisable = countdownEl.dataset.autoDisable === '1';
    const homeUrl = countdownEl.dataset.homeUrl || '/';

    const daysEl = document.getElementById('mg-countdown-days');
    const hoursEl = document.getElementById('mg-countdown-hours');
    const minutesEl = document.getElementById('mg-countdown-minutes');
    const secondsEl = document.getElementById('mg-countdown-seconds');

    function updateCountdown() {
        const now = Date.now();
        const diff = targetTimestamp - now;

        if (diff <= 0) {
            // v2.9.183 — ended: the timer stops (it used to schedule a new
            // redirect every second).
            if (timer) { clearInterval(timer); timer = null; }
            if (autoDisable && mgeniusRedirectAllowed()) {
                countdownEl.innerHTML = '<div class="mg-countdown-ended">🚀 ' + mgeniusI18n.redirectingHtml + '</div>';
                setTimeout(function() {
                    window.location.href = homeUrl;
                }, 1500);
            } else {
                // Texte insere comme texte, jamais comme HTML.
                const endedEl = document.createElement('div');
                endedEl.className = 'mg-countdown-ended';
                endedEl.textContent = endText;
                countdownEl.textContent = '';
                countdownEl.appendChild(endedEl);
            }
            return;
        }

        const days = Math.floor(diff / (1000 * 60 * 60 * 24));
        const hours = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
        const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
        const seconds = Math.floor((diff % (1000 * 60)) / 1000);

        if (daysEl && showDays) daysEl.textContent = String(days).padStart(2, '0');
        if (hoursEl && showHours) hoursEl.textContent = String(hours).padStart(2, '0');
        if (minutesEl && showMinutes) minutesEl.textContent = String(minutes).padStart(2, '0');
        if (secondsEl && showSeconds) secondsEl.textContent = String(seconds).padStart(2, '0');
    }

    // v2.9.183 — a visitor whose clock runs ahead of the server would be
    // sent back to this page again and again: at most 3 redirects per
    // countdown and browser tab, then the end text is shown.
    function mgeniusRedirectAllowed() {
        try {
            var key = 'mgeniusCountdownRedirects_' + targetTimestamp;
            var done = parseInt(window.sessionStorage.getItem(key) || '0', 10) || 0;
            if (done >= 3) { return false; }
            window.sessionStorage.setItem(key, String(done + 1));
        } catch (e) { /* storage unavailable: redirect as before */ }
        return true;
    }

    var timer = null;
    updateCountdown();
    if (targetTimestamp - Date.now() > 0) {
        timer = setInterval(updateCountdown, 1000);
    }
})();

function mgeniusOnNotifyTurnstileSuccess(token) {
    const hiddenInput = document.getElementById('mg-notify-turnstile-token');
    if (hiddenInput) hiddenInput.value = token;
}

function mgeniusOnVisitorTurnstileSuccess(token) {
    const hiddenInput = document.getElementById('mg-visitor-turnstile-token');
    if (hiddenInput) hiddenInput.value = token;
}

(function() {
    const notifyModal = document.getElementById('mg-notify-modal');
    const notifyBtn = document.getElementById('mg-notify-btn');
    const notifyClose = document.getElementById('mg-notify-close');
    const notifyForm = document.getElementById('mg-notify-form');
    const notifyError = document.getElementById('mg-notify-error');
    const notifySuccess = document.getElementById('mg-notify-success');
    const formContainer = document.getElementById('mg-notify-form-container');

    function openNotifyModal() {
        notifyModal.style.display = 'flex';
        notifyModal.setAttribute('aria-hidden', 'false');
        const firstInput = notifyModal.querySelector('input[type="email"]');
        if (firstInput) { setTimeout(function() { firstInput.focus(); }, 50); }
    }
    function closeNotifyModal() {
        notifyModal.style.display = 'none';
        notifyModal.setAttribute('aria-hidden', 'true');
        if (notifyBtn) { notifyBtn.focus(); }
    }

    // Tous les elements utilises doivent exister : notifyClose et
    // notifyForm etaient affectes sans etre testes.
    if (notifyBtn && notifyModal && notifyClose && notifyForm) {
        notifyBtn.onclick = openNotifyModal;

        notifyClose.onclick = closeNotifyModal;

        notifyModal.onclick = function(e) {
            if (e.target === notifyModal) {
                closeNotifyModal();
            }
        };

        notifyForm.onsubmit = function(e) {
            e.preventDefault();
            const email = document.getElementById('mg-notify-email').value;
            const turnstileToken = document.getElementById('mg-notify-turnstile-token');
            const submitBtn = notifyForm.querySelector('button');

            if (turnstileToken && !turnstileToken.value) {
                notifyError.textContent = mgeniusI18n.turnstileRequired;
                notifyError.style.display = 'block';
                return;
            }

            submitBtn.disabled = true;
            submitBtn.textContent = '...';
            notifyError.style.display = 'none';

            let bodyData = 'action=mgenius_subscribe_notification&nonce=' + encodeURIComponent(mgeniusVisitorNonce) + '&email=' + encodeURIComponent(email);
            if (turnstileToken && turnstileToken.value) {
                bodyData += '&turnstile_token=' + encodeURIComponent(turnstileToken.value);
            }

            fetch(mgeniusPage.ajaxUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: bodyData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    formContainer.style.display = 'none';
                    notifySuccess.textContent = data.data.message;
                    notifySuccess.style.display = 'block';
                } else {
                    notifyError.textContent = data.data.message;
                    notifyError.style.display = 'block';
                    submitBtn.disabled = false;
                    submitBtn.textContent = mgeniusI18n.send;
                    if (typeof turnstile !== 'undefined') turnstile.reset();
                }
            })
            .catch(error => {
                notifyError.textContent = mgeniusI18n.connectionError;
                notifyError.style.display = 'block';
                submitBtn.disabled = false;
                submitBtn.textContent = mgeniusI18n.send;
            });
        };
    }
})();

(function() {
    const modal = document.getElementById('mg-visitor-modal');
    const btn = document.getElementById('mg-visitor-btn');
    const closeBtn = document.getElementById('mg-modal-close');
    const form = document.getElementById('mg-visitor-form');
    const submitBtn = document.getElementById('mg-visitor-submit');
    const errorMsg = document.getElementById('mg-error-message');
    const passwordInput = document.getElementById('mg-visitor-password-input');
    const togglePassword = document.getElementById('mg-toggle-password');
    const eyeIcon = document.getElementById('mg-eye-icon');
    const eyeOffIcon = document.getElementById('mg-eye-off-icon');

    // Garde : le HTML de l'acces visiteur n'est rendu que si l'option est
    // activee. Sans cette verification, btn.onclick lancait
    // « Cannot set properties of null » et TOUT le script suivant etait
    // perdu — Lottie, compte a rebours et suivi de visite inclus.
    if (!modal || !btn || !form || !closeBtn || !togglePassword) { return; }

    var labelShow = mgeniusI18n.showPassword;
    var labelHide = mgeniusI18n.hidePassword;

    togglePassword.onclick = function(e) {
        e.preventDefault();
        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            eyeIcon.style.display = 'none';
            eyeOffIcon.style.display = 'block';
            togglePassword.setAttribute('aria-label', labelHide);
            togglePassword.setAttribute('aria-pressed', 'true');
        } else {
            passwordInput.type = 'password';
            eyeIcon.style.display = 'block';
            eyeOffIcon.style.display = 'none';
            togglePassword.setAttribute('aria-label', labelShow);
            togglePassword.setAttribute('aria-pressed', 'false');
        }
        passwordInput.focus();
    };

    function openVisitorModal() {
        modal.style.display = 'block';
        modal.setAttribute('aria-hidden', 'false');
        setTimeout(function() { passwordInput.focus(); }, 100);
    }
    function closeVisitorModal() {
        modal.style.display = 'none';
        modal.setAttribute('aria-hidden', 'true');
        errorMsg.style.display = 'none';
        form.reset();
        passwordInput.type = 'password';
        eyeIcon.style.display = 'block';
        eyeOffIcon.style.display = 'none';
        if (btn) { btn.focus(); }
    }

    btn.onclick = openVisitorModal;

    closeBtn.onclick = closeVisitorModal;

    window.onclick = function(event) {
        if (event.target === modal) {
            closeVisitorModal();
        }
    }

    form.onsubmit = function(e) {
        e.preventDefault();

        const password = passwordInput.value;
        const turnstileToken = document.getElementById('mg-visitor-turnstile-token');

        if (turnstileToken && !turnstileToken.value) {
            errorMsg.textContent = mgeniusI18n.turnstileRequired;
            errorMsg.style.display = 'block';
            return;
        }

        errorMsg.style.display = 'none';
        submitBtn.textContent = mgeniusI18n.verifying;
        submitBtn.disabled = true;

        var ajaxUrl = mgeniusPage.ajaxUrl;
        var nonceXhr = new XMLHttpRequest();
        nonceXhr.open('POST', ajaxUrl, true);
        nonceXhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        nonceXhr.onload = function() {
            var freshNonce = mgeniusVisitorNonce;
            try {
                var r = JSON.parse(nonceXhr.responseText);
                if (r.success && r.data.nonce) freshNonce = r.data.nonce;
            } catch(ex) {}
            doLogin(freshNonce);
        };
        nonceXhr.onerror = function() {
            doLogin(mgeniusVisitorNonce);
        };
        nonceXhr.send('action=mgenius_refresh_nonce');

        function doLogin(nonce) {
            const xhr = new XMLHttpRequest();
            xhr.open('POST', ajaxUrl, true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');

            xhr.onload = function() {
                try {
                    if (xhr.status === 200) {
                        const response = JSON.parse(xhr.responseText);
                        if (response.success) {
                            setTimeout(function() {
                                if (window.location.search.indexOf('mgenius_preview') !== -1) {
                                    // v2.9.183 — site address, also right in a subfolder.
                                    window.location.href = mgeniusPage.homeUrl || '/';
                                } else {
                                    window.location.reload();
                                }
                            }, 300);
                        } else {
                            errorMsg.textContent = response.data.message || mgeniusI18n.error;
                            errorMsg.style.display = 'block';
                            submitBtn.textContent = mgeniusI18n.enter;
                            submitBtn.disabled = false;
                            passwordInput.focus();
                            if (typeof turnstile !== 'undefined') turnstile.reset();
                        }
                    } else {
                        errorMsg.textContent = mgeniusI18n.error || 'Server error. Please try again.';
                        errorMsg.style.display = 'block';
                        submitBtn.textContent = mgeniusI18n.enter;
                        submitBtn.disabled = false;
                    }
                } catch(e) {
                    errorMsg.textContent = mgeniusI18n.error || 'Server error. Please try again.';
                    errorMsg.style.display = 'block';
                    submitBtn.textContent = mgeniusI18n.enter;
                    submitBtn.disabled = false;
                }
            };

            xhr.onerror = function() {
                errorMsg.textContent = mgeniusI18n.error || 'Connection error. Please try again.';
                errorMsg.style.display = 'block';
                submitBtn.textContent = mgeniusI18n.enter;
                submitBtn.disabled = false;
            };

            xhr.timeout = 15000;
            xhr.ontimeout = function() {
                errorMsg.textContent = mgeniusI18n.error || 'Request timed out. Please try again.';
                errorMsg.style.display = 'block';
                submitBtn.textContent = mgeniusI18n.enter;
                submitBtn.disabled = false;
            };

            let sendData = 'action=mgenius_visitor_login&password=' + encodeURIComponent(password) + '&nonce=' + encodeURIComponent(nonce);
            if (turnstileToken && turnstileToken.value) {
                sendData += '&turnstile_token=' + encodeURIComponent(turnstileToken.value);
            }
            xhr.send(sendData);
        }
    };
})();
