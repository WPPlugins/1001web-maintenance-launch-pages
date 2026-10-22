/* 1001Web Maintenance & Launch Pages - assistant de demarrage. Donnees : window.mgeniusWizard (wp_add_inline_script). */
(function(){
    var D = window.mgeniusWizard;
    if (!D) return;
    var selectedPreset = 'default';
    var totalSteps = 5;

    // v2.9.174 — messages composés par ton (titre + phrase de base + retour + contact).
    var mgWizSite  = D.site;
    var mgWizTones = D.tones;
    var mgWizAt = D.at;
    var mgWizToneIndex = {};
    function mgWizFill(tpl, value) { return String(tpl).split('%s').join(value); }
    function mgWizCompose(tone) {
        var list = mgWizTones[tone];
        if (!list || !list.length) { return; }
        var i = mgWizToneIndex[tone] || 0;
        var t = list[i % list.length];
        mgWizToneIndex[tone] = i + 1; // un 2e clic propose une autre version
        var site = mgWizSite;
        // Ponctuation finale retirée sauf le point d'une abréviation (« a.m. »).
        var ret = (document.getElementById('mg-wiz-return').value || '').trim().replace(/[!?;:,\s]+$/, '');
        // v2.9.177 — seule une heure (« 9 am », « 9:30 », « 14 h ») reçoit « at » :
        // « 15 minutes » ou « 10 October » restent tels quels.
        if (/^\d{1,2}([:h.]\d{2})?\s*(a\.?m\.?|p\.?m\.?|h)?$/i.test(ret)) { ret = mgWizFill(mgWizAt, ret); }
        var contact = (document.getElementById('mg-wiz-contact').value || '').trim().replace(/[.!?;:,\s]+$/, '');
        var title = mgWizFill(t.title, site);
        var msg = mgWizFill(t.base, site);
        msg += ' ' + (ret ? mgWizFill(t.ret, ret) : t.noret);
        if (contact) { msg += ' ' + mgWizFill(t.contact, contact); }
        msg = msg.replace(/\.\./g, '.');
        document.getElementById('mg-wiz-title').value = title;
        document.getElementById('mg-wiz-message').value = msg;
        document.querySelectorAll('.mg-wiz-tone').forEach(function(b) { b.classList.toggle('is-active', b.getAttribute('data-tone') === tone); });
    }
    document.querySelectorAll('.mg-wiz-tone').forEach(function(b) {
        b.addEventListener('click', function() { mgWizCompose(b.getAttribute('data-tone')); });
    });

    document.getElementById('mg-wiz-visitor-enabled').addEventListener('change', function(){
        document.getElementById('mg-wiz-password-field').style.display = this.checked ? '' : 'none';
    });

    // Mot de passe exige si l'acces visiteur est coche (sauf si un
    // mot de passe existe deja) : sinon l'acces s'activait sans mot de passe.
    var mgWizHasPassword = !!D.hasPassword;
    function mgWizardPasswordOk() {
        var cb = document.getElementById('mg-wiz-visitor-enabled');
        var pw = document.getElementById('mg-wiz-password');
        var err = document.getElementById('mg-wiz-password-error');
        var ok = !cb.checked || mgWizHasPassword || (pw && pw.value.trim() !== '');
        if (err) { err.style.display = ok ? 'none' : 'block'; }
        if (!ok && pw) { pw.style.borderColor = '#DC2626'; pw.focus(); }
        return ok;
    }

    function mgWizRgba(hex, opacity) {
        var h = String(hex).replace('#', '');
        if (h.length === 3) { h = h.charAt(0) + h.charAt(0) + h.charAt(1) + h.charAt(1) + h.charAt(2) + h.charAt(2); }
        if (!/^[0-9a-fA-F]{6}$/.test(h)) { h = 'ffffff'; }
        var a = Math.max(0, Math.min(100, parseInt(opacity, 10) || 0)) / 100;
        return 'rgba(' + parseInt(h.substr(0, 2), 16) + ',' + parseInt(h.substr(2, 2), 16) + ',' + parseInt(h.substr(4, 2), 16) + ',' + a + ')';
    }

    window.mgWizardNext = function(step) {
        var mgStep3 = document.querySelector('.mg-wizard-step[data-step="3"]');
        if (step === 4 && mgStep3 && mgStep3.style.display !== 'none' && !mgWizardPasswordOk()) { return; }
        document.querySelectorAll('.mg-wizard-step').forEach(function(el){ el.style.display = 'none'; });
        document.querySelector('.mg-wizard-step[data-step="'+step+'"]').style.display = '';
        var pct = (step / totalSteps) * 100;
        document.getElementById('mg-wizard-progress').style.width = pct + '%';
        var rocket = document.getElementById('mg-wiz-rocket');
        rocket.style.left = 'calc(' + pct + '% - 10px)';
        rocket.className = '';

        if (step === 5) {
            var title = document.getElementById('mg-wiz-title').value || D.defaultTitle;
            var msg = document.getElementById('mg-wiz-message').value || D.defaultMessage;
            document.getElementById('mg-wiz-preview-title').textContent = title;
            document.getElementById('mg-wiz-preview-message').textContent = msg.length > 80 ? msg.substring(0, 80) + '...' : msg;

            var presetData = D.presets;
            if (presetData[selectedPreset]) {
                var p = presetData[selectedPreset];
                var preview = document.getElementById('mg-wiz-preview');
                var bg = 'linear-gradient(135deg,' + p.bg_color_1 + ' 0%,' + p.bg_color_2 + ' 100%)';
                if (p.bg_image_url) {
                    preview.style.backgroundImage = 'url(' + p.bg_image_url + ')';
                    preview.style.backgroundSize = 'cover';
                    preview.style.backgroundPosition = 'center';
                } else {
                    preview.style.backgroundImage = 'none';
                    preview.style.background = bg;
                }
                document.getElementById('mg-wiz-preview-title').style.color = p.title_color;
                document.getElementById('mg-wiz-preview-message').style.color = p.message_color;
                // Carte de l'apercu aux couleurs du design, comme
                // la vraie page : les designs a carte foncee ont un texte clair.
                var card = document.getElementById('mg-wiz-preview-card');
                if (card) {
                    card.style.background = mgWizRgba(p.container_bg_color || '#ffffff', p.container_bg_opacity != null ? p.container_bg_opacity : 95);
                }
            }
        }
    };

    window.mgWizardSelectPreset = function(btn, preset) {
        document.querySelectorAll('.mg-wiz-preset').forEach(function(el){ 
            el.style.borderColor = 'transparent'; 
            el.style.transform = 'none';
        });
        btn.style.borderColor = '#667eea';
        btn.style.transform = 'scale(1.05)';
        selectedPreset = preset;
    };


    // Une seule requete par fin d'assistant (un double clic n'en
    // envoie pas deux), et le credit est lu dans la case de l'etape 4.
    var mgWizBusy = false;
    function mgWizShowError(msg) {
        var el = document.getElementById('mg-wiz-error');
        if (el) { el.textContent = msg; el.hidden = false; }
    }
    window.mgWizardFinish = function(activate) {
        var mgErr = document.getElementById('mg-wiz-error');
        if (mgErr) { mgErr.hidden = true; }
        if (mgWizBusy) { return; }
        mgWizBusy = true;
        var data = {
            action: 'mgenius_wizard_save',
            nonce: mgeniusAdmin.nonce,
            title: document.getElementById('mg-wiz-title').value,
            message: document.getElementById('mg-wiz-message').value,
            preset: selectedPreset,
            visitor_enabled: document.getElementById('mg-wiz-visitor-enabled').checked ? 1 : 0,
            visitor_password: document.getElementById('mg-wiz-password').value,
            show_powered_by: document.getElementById('mg-wiz-credit').checked ? 1 : 0,
            activate: activate ? 1 : 0
        };

        var rocket = document.getElementById('mg-wiz-rocket');
        var btn = document.getElementById('mg-wiz-activate');

        if (activate) {
            rocket.className = 'launched';
            btn.innerHTML = '🚀🔥 ' + D.i18n.launchingHtml;
            setTimeout(function(){ rocket.className = 'liftoff'; }, 800);
        }

        jQuery.post(ajaxurl, data, function(response) {
            if (response.success) {
                // Le panneau « ce que recoit un visiteur » est
                // affiche apres le rechargement (admin.js le relit).
                if (response.data && response.data.visitor) {
                    try { window.sessionStorage.setItem('mgenius_visitor_check', JSON.stringify(response.data.visitor)); } catch (e) {}
                }
                setTimeout(function(){
                    document.getElementById('mg-wizard-overlay').style.opacity = '0';
                    document.getElementById('mg-wizard-overlay').style.transition = 'opacity 0.3s';
                    setTimeout(function(){ location.reload(); }, 300);
                }, activate ? 1200 : 0);
            } else {
                mgWizBusy = false;
                mgWizShowError((response.data && response.data.message) || D.i18n.saveError);
                rocket.className = '';
                if (btn) btn.innerHTML = '🚀 ' + D.i18n.launchHtml;
            }
        }).fail(function() {
            // Echec reseau : l'assistant redevient utilisable.
            mgWizBusy = false;
            rocket.className = '';
            if (btn) btn.innerHTML = '🚀 ' + D.i18n.launchHtml;
            mgWizShowError(D.i18n.connError);
        });
    };

    window.mgWizardComplete = function() {
        jQuery.post(ajaxurl, { action: 'mgenius_wizard_save', nonce: mgeniusAdmin.nonce, skip: 1 }, function(){
            document.getElementById('mg-wizard-overlay').style.opacity = '0';
            document.getElementById('mg-wizard-overlay').style.transition = 'opacity 0.3s';
            setTimeout(function(){ document.getElementById('mg-wizard-overlay').remove(); }, 300);
        });
    };

    var defaultBtn = document.querySelector('.mg-wiz-preset[data-preset="default"]');
    if (defaultBtn) {
        defaultBtn.style.borderColor = '#667eea';
        defaultBtn.style.transform = 'scale(1.05)';
    }
})();
