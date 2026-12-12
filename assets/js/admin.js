/**
 * Maintenance GENIUS - Admin JS
 * 
 * Utilise mgeniusAdmin passé via wp_localize_script:
 * - mgeniusAdmin.ajaxurl
 * - mgeniusAdmin.nonce
 * - mgeniusAdmin.preview_url
 * - mgeniusAdmin.version
 */

/* v2.9.186 — jQuery.trim() est déprécié (jQuery Migrate 3.6, WordPress 7.2) et retiré
   dans jQuery 4 : même résultat que $.trim() (null/undefined → chaîne vide). */
function mgeniusTrim(v) {
    return (v === null || v === undefined ? '' : String(v)).trim();
}

jQuery(document).ready(function($) {
    'use strict';

    /* v2.9.174 — confirmation dans une vraie fenêtre de l'interface au lieu de
       confirm() du navigateur (boîte native jugée brutale, et bloquante). Le
       geste confirmé est rejoué : le gestionnaire reçoit alors true. */
    function mgConfirmDialog(message, onOk, onCancel) {
        var i = (window.mgeniusAdmin && mgeniusAdmin.i18n) || {};
        var $ov = $('#mg-confirm-overlay');
        if (!$ov.length) {
            $ov = $('<div id="mg-confirm-overlay" class="mg-confirm-overlay" role="dialog" aria-modal="true" aria-labelledby="mg-confirm-msg" hidden>'
                + '<div class="mg-confirm-box"><p id="mg-confirm-msg" class="mg-confirm-msg"></p>'
                + '<div class="mg-confirm-actions"><button type="button" class="mg-btn mg-btn-secondary mg-confirm-cancel"></button>'
                + '<button type="button" class="mg-btn mg-btn-primary mg-confirm-ok"></button></div></div></div>');
            $('body').append($ov);
        }
        $ov.find('.mg-confirm-cancel').text(i.cancel || 'Cancel');
        $ov.find('.mg-confirm-ok').text(i.confirm_ok || 'Continue');
        $ov.find('.mg-confirm-msg').text(message);
        var $prev = $(document.activeElement);
        function close(ok) {
            $ov.prop('hidden', true).off('.mgc');
            $(document).off('keydown.mgc');
            if ($prev.length) { $prev.trigger('focus'); }
            if (ok && onOk) { onOk(); }
            if (!ok && onCancel) { onCancel(); }
        }
        $ov.prop('hidden', false);
        $ov.on('click.mgc', '.mg-confirm-ok', function() { close(true); });
        $ov.on('click.mgc', '.mg-confirm-cancel', function() { close(false); });
        $ov.on('click.mgc', function(e) { if (e.target === $ov[0]) { close(false); } });
        $(document).on('keydown.mgc', function(e) { if (e.key === 'Escape') { close(false); } });
        $ov.find('.mg-confirm-ok').trigger('focus');
    }
    window.mgConfirmDialog = mgConfirmDialog;

    window.mgConfirmGate = function(el, message, evt, onCancel) {
        var $el = $(el);
        if ($el.data('mgConfirmed')) { $el.removeData('mgConfirmed'); return true; }
        mgConfirmDialog(message, function() { $el.data('mgConfirmed', true); $el.trigger(evt || 'click'); }, onCancel);
        return false;
    };
});

jQuery(document).ready(function($) {
    'use strict';


    function mgShowTab($btn) {
        if (!$btn || !$btn.length) { return; }
        // v2.9.174 — changer d'onglet ne referme plus les sections ouvertes :
        // le champ principal (titre) restait caché.
        var tabName = $btn.attr('data-tab');
        var panels = $btn.attr('data-panels');
        $('.mg-tab').removeClass('active');
        $btn.addClass('active');
        $('.mg-tab-content').removeClass('active').hide();
        if (panels) {
            panels.split(/[\s,]+/).forEach(function(id) {
                if (id) { $('#' + id).addClass('active').show(); }
            });
        } else {
            $('#tab-' + tabName).addClass('active').show();
        }
        // Une section au moins ouverte dans l'onglet affiché.
        $('.mg-tab-content.active').each(function() {
            var $tab = $(this);
            if (!$tab.find('.mg-accordion.is-open:visible').length) {
                var $first = $tab.find('.mg-accordion:visible').first();
                $first.addClass('is-open').children('.mg-accordion-body').show();
            }
        });
    }
    window.mgShowTab = mgShowTab;

    // v2.9.175 — l'onglet ouvert vit dans l'adresse (#tab=access) : un
    // rechargement le garde, une nouvelle visite (lien Settings, fin de
    // l'assistant) repart sur Général. Plus de mémoire permanente.
    window.mgTabGet = function() {
        var m = /^#tab=([a-z0-9_-]+)$/i.exec(window.location.hash || '');
        if (m) { return m[1]; }
        // v2.9.186 — a link that lost its #tab= (login redirect, email)
        // can name the tab in the query string: ?mgenius_tab=…
        var q = /[?&]mgenius_tab=([a-z0-9_-]+)/i.exec(window.location.search || '');
        return q ? q[1] : '';
    };
    window.mgTabSet = function(tab) {
        if (!tab) { return; }
        try { window.history.replaceState(null, '', window.location.pathname + window.location.search + '#tab=' + tab); } catch (e) {}
    };
    try { localStorage.removeItem('mgenius_active_tab'); } catch (e) {}

    function mgApplyUiMode(mode) {
        if (mode !== 'expert') { mode = 'simple'; }
        $('.mg-wrapper').removeClass('mg-mode-simple mg-mode-expert').addClass('mg-mode-' + mode);
        $('.mg-mode-seg').removeClass('is-active').filter('[data-mode="' + mode + '"]').addClass('is-active');
        if (mode === 'simple' && $('.mg-tab.active').first().attr('data-mg-level') === 'advanced') {
            mgShowTab($('.mg-tab[data-tab="general"]'));
            window.mgTabSet('general');
        }
        if (mode === 'simple' && window.mgBgRestore) { window.mgBgRestore(); }
    }
    window.mgApplyUiMode = mgApplyUiMode;
    $(document).on('click', '.mg-mode-seg, .mg-mode-hint-link', function() {
        var m = $(this).attr('data-mode');
        if (!m) { return; }
        try { localStorage.setItem('mgenius_ui_mode', m); } catch (e) {}
        mgApplyUiMode(m);
    });

    $(document).on('click', '.mg-tab', function(e) {
        e.preventDefault();
        e.stopPropagation();
        mgShowTab($(this));
        window.mgTabSet($(this).attr('data-tab'));
    });

    setTimeout(function() {
        // Restaurer l'onglet sauvegardé
        var savedTab = window.mgTabGet();
        var $btn = savedTab ? $('.mg-tab[data-tab="' + savedTab + '"]') : $();
        if (!$btn.length) { $btn = $('.mg-tab.active').first(); }
        if (!$btn.length) { $btn = $('.mg-tab').first(); }
        mgShowTab($btn);
        var mgSavedMode = 'simple';
        try { mgSavedMode = localStorage.getItem('mgenius_ui_mode') || 'simple'; } catch (e) {}
        mgApplyUiMode(mgSavedMode);
    }, 100);

    // Toutes les fonctions sont disponibles sans restriction.

    if (typeof $.fn.wpColorPicker !== 'undefined') {
        $('.mg-color-picker').wpColorPicker();
    }

    $('.mg-opacity-slider').on('input', function() {
        var targetId = $(this).data('target');
        var value = $(this).val();
        var suffix = targetId.includes('width') || targetId.includes('padding') || targetId.includes('radius') ? 'px' : '%';
        $('#' + targetId).text(value + suffix);
    });

    $('#mg-title-size, #mg-message-size').on('input', function() {
        $(this).siblings('.mg-range-value').text($(this).val() + 'px');
    });

    $('#mg-logo-size').on('input', function() {
        $(this).siblings('.mg-range-value').text($(this).val() + 'px');
    });

    $('#mg-reset-font-sizes').on('click', function() {
        $('#mg-title-size').val(42).siblings('.mg-range-value').text('42px');
        $('#mg-message-size').val(18).siblings('.mg-range-value').text('18px');
        showNotice(mgeniusAdmin.i18n.h1h2_reset, 'success');
    });

    $('#mg-notification-enabled').on('change', function() {
        $('#mg-cd-emails-line').prop('hidden', !$(this).is(':checked'));
        if ($(this).is(':checked')) {
            $('#mg-notification-options').slideDown();
        } else {
            $('#mg-notification-options').slideUp();
        }
    });

    $('#mg-turnstile-enabled').on('change', function() {
        if ($(this).is(':checked')) {
            $('#mg-turnstile-options').slideDown();
        } else {
            $('#mg-turnstile-options').slideUp();
        }
    });

    // Compte à rebours : les champs sont en heure du SITE.
    function mgPad2(n) { return (n < 10 ? '0' : '') + n; }
    function mgCountdownTargetMs() {
        var date = $('#mg-countdown-date').val();
        var time = $('#mg-countdown-time').val() || '00:00';
        if (!date || !/^\d{4}-\d{2}-\d{2}$/.test(date)) { return 0; }
        var d = date.split('-'), t = time.split(':');
        return Date.UTC(+d[0], +d[1] - 1, +d[2], +t[0] || 0, +t[1] || 0) - (parseInt(mgeniusAdmin.tz_offset, 10) || 0) * 1000;
    }
    function mgPrefillCountdown() {
        // Dans une heure, arrondi aux 5 minutes, en heure du site.
        var ms = Date.now() + 3600000 + (parseInt(mgeniusAdmin.tz_offset, 10) || 0) * 1000;
        ms = Math.ceil(ms / 300000) * 300000;
        var d = new Date(ms);
        $('#mg-countdown-date').val(d.getUTCFullYear() + '-' + mgPad2(d.getUTCMonth() + 1) + '-' + mgPad2(d.getUTCDate()));
        $('#mg-countdown-time').val(mgPad2(d.getUTCHours()) + ':' + mgPad2(d.getUTCMinutes()));
    }
    function mgUpdateCountdownNote(extra) {
        var $note = $('#mg-countdown-note');
        if (!$note.length) { return; }
        if (!$('#mg-countdown-enabled').is(':checked')) { $note.hide().empty(); return; }
        $note.empty();
        var t = mgCountdownTargetMs();
        if (extra) {
            $note.append($('<p class="mg-countdown-note-line is-info"></p>').text(extra));
        }
        if (!t || t <= Date.now()) {
            $note.append($('<p class="mg-countdown-note-line is-warn"></p>').text(mgeniusAdmin.i18n.countdown_past));
        }
        if ($('#mg-toggle').length && !$('#mg-toggle').is(':checked')) {
            var $line = $('<p class="mg-countdown-note-line is-warn"></p>').text(mgeniusAdmin.i18n.countdown_mm_off + ' ');
            $line.append($('<button type="button" class="mg-btn mg-btn-primary mg-countdown-turn-on"></button>').text(mgeniusAdmin.i18n.countdown_turn_on));
            $note.append($line);
        }
        $note.toggle($note.children().length > 0);
    }
    window.mgUpdateCountdownNote = mgUpdateCountdownNote;

    $('#mg-countdown-enabled').on('change', function() {
        if ($(this).is(':checked')) {
            var extra = '';
            var t = mgCountdownTargetMs();
            if (!t || t <= Date.now()) {
                // Date absente ou passée : on propose « dans une heure » avant
                // l'enregistrement automatique, qui la refuserait sinon.
                mgPrefillCountdown();
                extra = mgeniusAdmin.i18n.countdown_prefill;
            }
            $('#mg-countdown-options').slideDown();
            mgUpdateCountdownNote(extra);
        } else {
            $('#mg-countdown-options').slideUp();
            mgUpdateCountdownNote();
        }
    });
    $('#mg-countdown-date, #mg-countdown-time').on('change', function() { mgUpdateCountdownNote(); });
    $(document).on('click', '.mg-countdown-turn-on', function() {
        var $t = $('#mg-toggle');
        if ($t.length && !$t.is(':checked')) { $t.prop('checked', true).trigger('change'); }
    });
    $('#mg-toggle').on('change', function() { setTimeout(function() { mgUpdateCountdownNote(); }, 0); });
    mgUpdateCountdownNote();

    $('#mg-countdown-time').on('focus', function() {
        if (!$(this).val() || $(this).val() === '00:00') {
            const now = new Date();
            const hours = String(now.getHours()).padStart(2, '0');
            const minutes = String(now.getMinutes()).padStart(2, '0');
            $(this).val(hours + ':' + minutes);
        }
    });

    $('#mg-countdown-date').on('focus', function() {
        if (!$(this).val()) {
            const tomorrow = new Date();
            tomorrow.setDate(tomorrow.getDate() + 1);
            const year = tomorrow.getFullYear();
            const month = String(tomorrow.getMonth() + 1).padStart(2, '0');
            const day = String(tomorrow.getDate()).padStart(2, '0');
            $(this).val(year + '-' + month + '-' + day);
        }
    });

    $('#mg-export-emails').on('click', function() {
        $.ajax({
            url: mgeniusAdmin.ajaxurl,
            type: 'POST',
            data: {
                action: 'mgenius_export_notification_emails',
                nonce: mgeniusAdmin.nonce
            },
            success: function(response) {
                if (response.success && response.data.csv) {
                    var blob = new Blob([response.data.csv], { type: 'text/csv;charset=utf-8;' });
                    var link = document.createElement('a');
                    link.href = URL.createObjectURL(blob);
                    link.download = 'maintenance-genius-emails-' + new Date().toISOString().split('T')[0] + '.csv';
                    link.click();
                    showNotice(mgeniusAdmin.i18n.csv_exported, 'success');
                } else {
                    showNotice(mgeniusAdmin.i18n.no_email_export, 'warning');
                }
            }
        });
    });

    $('#mg-clear-emails').on('click', function() {
        if (window.mgConfirmGate(this, mgeniusAdmin.i18n.confirm_delete_emails)) {
            $.ajax({
                url: mgeniusAdmin.ajaxurl,
                type: 'POST',
                data: {
                    action: 'mgenius_clear_notification_emails',
                    nonce: mgeniusAdmin.nonce
                },
                success: function(response) {
                    if (response.success) {
                        $('#mg-email-count').text('0');
                        $('#mg-export-emails, #mg-clear-emails').hide();
                        showNotice(mgeniusAdmin.i18n.emails_deleted, 'success');
                    }
                }
            });
        }
    });


    // Carte « Last update check » (onglet Général) : mise à jour
    // en direct, texte inséré comme texte.
    function mgRefreshHealthCard(health) {
        var $card = $('#mg-health-card');
        if (!$card.length || !health || !health.status) { return; }
        var i18n = mgeniusAdmin.i18n || {};
        $card.attr('class', 'mg-health-card is-' + health.status);
        $('#mg-health-card-lang').remove(); // v2.9.181 — résultat neuf, dans la langue de l'utilisateur
        $('#mg-health-card-date').text(i18n.hc_just_now || '');
        var $v = $('#mg-health-card-verdict').empty();
        var label = i18n['hc_' + health.status];
        if (label) { $v.append($('<strong></strong>').text(label), document.createTextNode(' — ')); }
        $v.append(document.createTextNode(health.message || ''));
        var $list = $('#mg-health-card-list').empty();
        $.each(health.checks || [], function(i, c) {
            $list.append($('<li></li>').addClass('is-' + (c.status || 'ok')).append(
                $('<span class="mg-health-card-url"></span>').text(c.url || ''),
                $('<span class="mg-health-card-note"></span>').text(c.note || (c.status === 'ok' ? (i18n.hc_same || '') : ''))
            ));
        });
        $('#mg-health-recheck').prop('hidden', !(health.checks && health.checks.length));
    }
    function mgRefreshHealthCardPending(baseline) {
        var $card = $('#mg-health-card');
        if (!$card.length || !baseline || !baseline.message) { return; }
        $card.attr('class', 'mg-health-card is-pending');
        $('#mg-health-card-date').text('');
        $('#mg-health-card-verdict').text(baseline.message);
        $('#mg-health-card-list').empty();
        $('#mg-health-recheck').prop('hidden', true);
    }
    window.mgRefreshHealthCard = mgRefreshHealthCard;
    window.mgRefreshHealthCardPending = mgRefreshHealthCardPending;

    $(document).on('click', '#mg-health-recheck', function() {
        var $b = $(this).prop('disabled', true);
        var txt = $b.text();
        $b.text(mgeniusAdmin.i18n.hc_checking || '…');
        $.post(mgeniusAdmin.ajaxurl, { action: 'mgenius_health_recheck', nonce: mgeniusAdmin.nonce }, function(r) {
            if (r && r.success && r.data) { mgShowHealthReport(r.data.health); }
            else { showNotice((r && r.data && r.data.message) || mgeniusAdmin.i18n.error_generic || 'Error', 'error'); }
        }).fail(function() {
            showNotice(mgeniusAdmin.i18n.connection_error || 'Error', 'error');
        }).always(function() { $b.prop('disabled', false).text(txt); });
    });

    // Rapport de sortie de maintenance : affiché quand le site vient de
    // redevenir public. Silencieux si tout est conforme à l'état d'avant.
    function mgShowHealthReport(health) {
        if (!health || !health.status) { return; }
        // Comparaison impossible : on l'explique au lieu de se taire.
        if (health.status === 'unavailable' || health.status === 'unverified') { showNotice(health.message, 'warning'); mgRefreshHealthCard(health); return; }
        if (health.status === 'ok') { showNotice(health.message, 'success'); mgRefreshHealthCard(health); return; }
        mgRefreshHealthCard(health);

        var isFail = health.status === 'fail';
        var $panel = $('#mg-health-panel');
        if (!$panel.length) {
            $panel = $('<div id="mg-health-panel" class="mg-health-panel" role="alert" aria-live="assertive"></div>');
            $('body').append($panel);
        }

        var rows = '';
        $.each(health.checks || [], function(i, c) {
            if (c.status === 'ok') { return; }
            rows += '<li class="mg-health-row is-' + c.status + '">'
                  + '<span class="mg-health-url"></span>'
                  + '<span class="mg-health-note"></span>'
                  + '</li>';
        });

        $panel.html(
            '<div class="mg-health-inner">'
          + '  <div class="mg-health-head">'
          + '    <span class="mg-health-icon">' + (isFail ? '\u26a0' : '\u25cf') + '</span>'
          + '    <strong class="mg-health-title"></strong>'
          + '  </div>'
          + '  <ul class="mg-health-list"></ul>'
          + '  <div class="mg-health-actions">'
          + '    <button type="button" class="mg-btn mg-btn-primary" id="mg-health-reenable"></button>'
          + '    <button type="button" class="mg-btn mg-btn-secondary" id="mg-health-dismiss"></button>'
          + '  </div>'
          + '</div>'
        ).removeClass('is-ok mg-health-panel-vc').toggleClass('is-fail', isFail).toggleClass('is-warn', !isFail);

        $panel.find('.mg-health-title').text(health.message);
        $panel.find('.mg-health-list').html(rows);

        var idx = 0;
        $.each(health.checks || [], function(i, c) {
            if (c.status === 'ok') { return; }
            var $row = $panel.find('.mg-health-row').eq(idx++);
            $row.find('.mg-health-url').text(c.url);
            $row.find('.mg-health-note').text(c.note);
        });

        $panel.find('#mg-health-reenable').text(mgeniusAdmin.i18n.health_reenable || 'Put the site back in maintenance');
        $panel.find('#mg-health-dismiss').text(mgeniusAdmin.i18n.health_dismiss || 'Leave it online');
        $panel.show();
    }

    $(document).on('click', '#mg-health-dismiss', function() {
        $('#mg-health-panel').hide();
    });

    // Résultat de la vérification « ce que reçoit un visiteur »,
    // lancée par le serveur juste après l'activation de la maintenance.
    // Affiché dans tous les cas, y compris quand tout est correct : c'est la
    // preuve que la maintenance est réellement en place.
    function mgShowVisitorCheck(visitor) {
        // v2.9.175 — sans nouvelle vérification (désactivation), l'ancien
        // résultat n'est plus vrai : le panneau se ferme.
        if (!visitor || !visitor.status) { $('#mg-health-panel').hide(); return; }
        var $panel = $('#mg-health-panel');
        if (!$panel.length) {
            $panel = $('<div id="mg-health-panel" class="mg-health-panel" role="status" aria-live="polite"></div>');
            $('body').append($panel);
        }
        // Présentation refaite : bandeau de couleur selon le
        // résultat, lignes contrastées, bouton de fermeture explicite.
        var state = visitor.status === 'ok' ? 'is-ok' : (visitor.status === 'fail' ? 'is-fail' : 'is-warn');
        $panel.html(
            '<div class="mg-vc ' + state + '">'
          + '  <div class="mg-vc-head">'
          + '    <span class="mg-vc-icon" aria-hidden="true"></span>'
          + '    <div class="mg-vc-heading"><strong class="mg-vc-title"></strong><span class="mg-vc-sub"></span></div>'
          + '    <button type="button" class="mg-vc-x" id="mg-visitor-x"><span aria-hidden="true">&times;</span></button>'
          + '  </div>'
          + '  <ul class="mg-vc-list"></ul>'
          + '  <div class="mg-vc-foot"><button type="button" class="mg-vc-ok" id="mg-visitor-close"></button></div>'
          + '</div>'
        ).removeClass('is-ok is-warn is-fail').addClass('mg-health-panel-vc');

        $panel.find('.mg-vc-icon').text(visitor.status === 'ok' ? '\u2713' : '!');
        $panel.find('.mg-vc-title').text(mgeniusAdmin.i18n.visitor_title || 'What visitors receive');
        $panel.find('.mg-vc-sub').text(visitor.message);
        $panel.find('.mg-vc-x').attr('aria-label', mgeniusAdmin.i18n.visitor_close || 'Close');
        var $list = $panel.find('.mg-vc-list');
        $.each(visitor.checks || [], function(i, c) {
            var $li = $('<li class="mg-vc-row"></li>').addClass(c.ok ? 'is-ok' : 'is-fail');
            $li.append($('<span class="mg-vc-mark" aria-hidden="true"></span>').text(c.ok ? '\u2713' : '\u2717'));
            $li.append($('<span class="mg-vc-label"></span>').text(c.label));
            $li.append($('<span class="screen-reader-text"></span>').text(' ' + (c.ok ? (mgeniusAdmin.i18n.check_ok || '(OK)') : (mgeniusAdmin.i18n.check_problem || '(problem)'))));
            $list.append($li);
        });
        $panel.find('#mg-visitor-close').text(mgeniusAdmin.i18n.visitor_close || 'Close');
        $panel.show();
    }

    $(document).on('click', '#mg-visitor-x', function() {
        $('#mg-health-panel').hide();
    });
    $(document).on('click', '#mg-visitor-close', function() {
        $('#mg-health-panel').hide();
    });

    // Applique un état (ON/OFF) à tous les interrupteurs de
    // l'écran sans relancer d'appel serveur : en-tête, badge, bouton flottant
    // et barre d'administration.
    function mgApplyState(on) {
        var isCS = $('input[name="page_mode"]:checked').val() === 'coming_soon';
        $('#mg-toggle').prop('checked', on);
        $('#mg-status-badge')
            .text(on ? (isCS ? (mgeniusAdmin.i18n.coming_soon_label || 'COMING SOON') : (mgeniusAdmin.i18n.status_on || 'ON')) : (mgeniusAdmin.i18n.status_off || 'OFF'))
            .removeClass('active inactive coming-soon')
            .addClass(on ? 'active' : 'inactive');
        if (on && isCS) { $('#mg-status-badge').addClass('coming-soon'); }
        $('#mg-float-toggle').toggleClass('is-on', on).toggleClass('is-off', !on).toggleClass('active', on);
        $('#mg-float-status').text(on ? (mgeniusAdmin.i18n.status_on || 'ON') : (mgeniusAdmin.i18n.status_off || 'OFF'));
        $('#mg-float-toggle .mg-float-label').text(on ? (mgeniusAdmin.i18n.status_on || 'ON') : (mgeniusAdmin.i18n.status_off || 'OFF'));
        if (typeof window.mgAdminBarSet === 'function') { window.mgAdminBarSet(on); }
        if (typeof window.mgUpdateCountdownNote === 'function') { window.mgUpdateCountdownNote(); }
    }

    // Resynchronisation à la fin du compte à rebours. Le serveur
    // termine le compte à rebours lui-même lors de cette requête d'état.
    var mgCountdownTimer = null;
    function mgScheduleCountdownSync(endMs) {
        if (mgCountdownTimer) { clearTimeout(mgCountdownTimer); mgCountdownTimer = null; }
        endMs = parseInt(endMs, 10) || 0;
        if (!endMs) { return; }
        var delay = endMs - Date.now() + 3000;
        if (delay < 1000) { delay = 1000; }
        if (delay > 2147000000) { return; }
        mgCountdownTimer = setTimeout(function() { mgSyncState(); }, delay);
    }
    mgScheduleCountdownSync(mgeniusAdmin.countdown_end);

    // Après chaque enregistrement des réglages : avis éventuel du
    // serveur (compte à rebours refusé), resynchronisation de l'état et
    // nouvelle échéance du compte à rebours.
    $(document).ajaxSuccess(function(evt, xhr, opts, data) {
        if (!opts || typeof opts.data !== 'string' || !/(^|&)action=mgenius_save(&|$)/.test(opts.data)) { return; }
        if (!data || !data.success || !data.data) { return; }
        if (data.data.notice) {
            showNotice(data.data.notice, 'warning');
            // La case reste cochée et les champs ouverts pour
            // corriger la date ; le message permanent explique pourquoi.
            mgUpdateCountdownNote();
        }
        // v2.9.174 — planification incomplète : message dans la section, pas
        // un toast (il arrivait pendant la saisie des dates).
        var $sn = $('#mg-schedule-inline-note');
        if ($sn.length) {
            if (data.data.schedule_notice && $('#mg-schedule-enabled').is(':checked')) {
                $sn.text(data.data.schedule_notice).prop('hidden', false);
            } else {
                $sn.text('').prop('hidden', true);
            }
        }
        // Planification valide + compte à rebours : les champs du compte à
        // rebours affichent la fin planifiée (une seule heure de fin).
        if (data.data.schedule_enabled && data.data.countdown_enabled && data.data.countdown_date) {
            if ($('#mg-countdown-date').val() !== data.data.countdown_date) { $('#mg-countdown-date').val(data.data.countdown_date); }
            if ($('#mg-countdown-time').val() !== data.data.countdown_time) { $('#mg-countdown-time').val(data.data.countdown_time); }
        }
        mgSyncCountdownToSchedule();
        mgScheduleCountdownSync(data.data.countdown_end);
        mgSyncState();
    });

    // v2.9.174 — quand la planification fixe la fin, le compte à rebours la
    // suit : ses champs de date sont verrouillés et la case « désactiver
    // automatiquement » est cachée (la fin est déjà décidée).
    function mgSyncCountdownToSchedule() {
        var sd = $('#mg-schedule-start-date').val(), ed = $('#mg-schedule-end-date').val();
        var st = $('#mg-schedule-start-time').val() || '00:00', et = $('#mg-schedule-end-time').val() || '23:59';
        // Plage valide seulement (fin après début), comme côté serveur.
        var scheduled = $('#mg-schedule-enabled').is(':checked') && sd && ed && (ed + ' ' + et) > (sd + ' ' + st);
        var $wrap = $('#mg-countdown-follows-schedule');
        $('#mg-countdown-date, #mg-countdown-time').prop('readonly', !!scheduled);
        if ($wrap.length) { $wrap.prop('hidden', !scheduled); }
    }
    window.mgSyncCountdownToSchedule = mgSyncCountdownToSchedule;

    // v2.9.174 — l'aperçu du compte à rebours dans l'admin compte vraiment
    // (il affichait toujours « 07 days 14 hours »).
    function mgTickCountdownPreview() {
        var $p = $('[data-mg-cd]');
        if (!$p.length || typeof mgCountdownTargetMs !== 'function') { return; }
        var left = Math.max(0, mgCountdownTargetMs() - Date.now());
        var sec = Math.floor(left / 1000);
        var parts = { d: Math.floor(sec / 86400), h: Math.floor(sec % 86400 / 3600), m: Math.floor(sec % 3600 / 60), s: sec % 60 };
        $p.each(function() {
            var v = parts[$(this).attr('data-mg-cd')] || 0;
            $(this).text(v < 10 ? '0' + v : String(v));
        });
    }
    mgTickCountdownPreview();
    setInterval(mgTickCountdownPreview, 1000);
    $(document).on('change input', '#mg-schedule-enabled, #mg-schedule-start-date, #mg-schedule-end-date, #mg-schedule-start-time, #mg-schedule-end-time', mgSyncCountdownToSchedule);
    mgSyncCountdownToSchedule();

    window.mgShowVisitorCheck = mgShowVisitorCheck;

    // Vérification lancée par l'assistant : affichée après le
    // rechargement de la page.
    try {
        var mgPendingVisitor = window.sessionStorage.getItem('mgenius_visitor_check');
        if (mgPendingVisitor) {
            window.sessionStorage.removeItem('mgenius_visitor_check');
            mgShowVisitorCheck(JSON.parse(mgPendingVisitor));
        }
    } catch (e) {}
    window.mgShowHealthReport = mgShowHealthReport;
    window.mgApplyState = mgApplyState;

    // Refus du serveur (verrou occupe, acces aux fichiers) : la
    // raison est affichée et la page n'est pas rechargée ; un avis renvoyé
    // avec la réussite est affiché après le rechargement.
    $(document).on('click', '#mg-health-reenable', function() {
        var $b = $(this).prop('disabled', true);
        $.post(mgeniusAdmin.ajaxurl, {
            action: 'mgenius_toggle',
            nonce: mgeniusAdmin.nonce,
            enabled: true,
            // La référence prise quand le site était sain est gardée.
            keep_baseline: 1
        }, function(response) {
            if (!response || !response.success) {
                showNotice((response && response.data && response.data.message) ? response.data.message : mgeniusAdmin.i18n.connection_error, 'error');
                $b.prop('disabled', false);
                return;
            }
            if (response.data && response.data.notice) {
                try { window.sessionStorage.setItem('mgenius_toggle_notice', response.data.notice); } catch (e) {}
            }
            window.location.reload();
        })
         .fail(function() {
            showNotice(mgeniusAdmin.i18n.connection_error, 'error');
            $b.prop('disabled', false);
         });
    });
    try {
        var mgPendingNotice = window.sessionStorage.getItem('mgenius_toggle_notice');
        if (mgPendingNotice) {
            window.sessionStorage.removeItem('mgenius_toggle_notice');
            showNotice(mgPendingNotice, 'warning');
        }
    } catch (e) {}

    $('#mg-toggle').on('change', function() {
        var enabled = $(this).is(':checked');
        var $badge = $('#mg-status-badge');

        // v2.9.180 — mettre le site en maintenance le coupe au public : une
        // confirmation est demandee avant d'activer (la desactivation reste
        // immediate). Annuler remet l'interrupteur a l'etat eteint.
        if (enabled && !mgConfirmGate(this, mgeniusAdmin.i18n.confirm_enable, 'change', function() {
            $('#mg-toggle').prop('checked', false);
            $('#mg-float-toggle').toggleClass('is-on', false).toggleClass('is-off', true);
            $('#mg-float-status').text(mgeniusAdmin.i18n.status_off || 'OFF');
        })) {
            return;
        }

        $.ajax({
            url: mgeniusAdmin.ajaxurl,
            type: 'POST',
            data: {
                action: 'mgenius_toggle',
                nonce: mgeniusAdmin.nonce,
                enabled: enabled
            },
            beforeSend: function() {
                window.mgToggleBusy = true;
                $badge.text('...');
            },
            success: function(response) {
                if (response.success) {
                    var isCS = $('input[name="page_mode"]:checked').val() === 'coming_soon';
                    var badgeText = enabled ? (isCS ? mgeniusAdmin.i18n.coming_soon_label || 'COMING SOON' : (mgeniusAdmin.i18n.status_on || 'ON')) : (mgeniusAdmin.i18n.status_off || 'OFF');
                    $badge.text(badgeText)
                          .removeClass('active inactive coming-soon')
                          .addClass(enabled ? 'active' : 'inactive');
                    if (enabled && isCS) { $badge.addClass('coming-soon'); }
                    $('#mg-mode-label').text(isCS ? (mgeniusAdmin.i18n.coming_soon_mode || 'COMING SOON MODE') : (mgeniusAdmin.i18n.maintenance_mode || 'MAINTENANCE MODE'));
                    // v2.9.183 — one confirmation holding both sentences: a
                    // second « success » notice would replace the first.
                    showNotice(response.data.info ? (response.data.message + ' ' + response.data.info) : response.data.message, 'success');
                    if (typeof window.mgAdminBarSet === 'function') { window.mgAdminBarSet(!!response.data.enabled); }
                    if (response.data.notice) { showNotice(response.data.notice, 'warning'); }
                    mgShowVisitorCheck(response.data.visitor);
                    mgShowHealthReport(response.data.health);
                    mgRefreshHealthCardPending(response.data.baseline);
                } else {
                    // Refus du serveur : l'interrupteur revient à l'état réel.
                    // Et la raison est affichée.
                    if (response.data && response.data.message) { showNotice(response.data.message, 'error'); }
                    window.mgToggleBusy = false;
                    mgSyncState();
                }
            },
            error: function() {
                showNotice(mgeniusAdmin.i18n.connection_error, 'error');
                window.mgToggleBusy = false;
                mgSyncState();
            },
            complete: function() {
                window.mgToggleBusy = false;
            }
        });
    });

    $('#mg-visitor-access').on('change', function() {
        var $section = $('#mg-visitor-password-section');
        if ($(this).is(':checked')) {
            $section.slideDown(300);
        } else {
            $section.slideUp(300);
        }
    });

    $('#mg-sidebar-enabled').on('change', function() {
        var $options = $('#mg-sidebar-options');
        if ($(this).is(':checked')) {
            $options.slideDown(300);
        } else {
            $options.slideUp(300);
        }
    });

    try {
        var $passwordInput = $('#mg-visitor-password');

        $(document).on('click', '.mg-toggle-password', function(e) {
            e.preventDefault();
            e.stopPropagation();
            var $input = $('#mg-visitor-password');
            var isPassword = $input.attr('type') === 'password';
            $input.attr('type', isPassword ? 'text' : 'password');
            $(this).toggleClass('active', isPassword);
            $input.trigger('focus');
        });
        
        $(document).on('click', '.mg-generate-password', function(e) {
            e.preventDefault();
            e.stopPropagation();
            var chars = 'abcdefghijkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789!@#$%&*?';
            var password = '';
            for (var i = 0; i < 12; i++) {
                password += chars.charAt(Math.floor(Math.random() * chars.length));
            }
            var $input = $('#mg-visitor-password');
            $input.val(password).attr('type', 'text');
            $('.mg-toggle-password').addClass('active');
            $('.mg-copy-password').prop('disabled', false);
            $input.trigger('focus').trigger('select');
            showNotice(mgeniusAdmin.i18n.password_generated || 'Password generated!', 'success');
        });

        $(document).on('click', '.mg-copy-password', function(e) {
            e.preventDefault();
            e.stopPropagation();
            var password = $('#mg-visitor-password').val();
            if (!password) return;
            var $btn = $(this);
            
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(password).then(function() {
                    $btn.addClass('copied');
                    showNotice(mgeniusAdmin.i18n.password_copied || 'Password copied!', 'success');
                    setTimeout(function() { $btn.removeClass('copied'); }, 2000);
                });
            } else {
                var $input = $('#mg-visitor-password');
                var originalType = $input.attr('type');
                $input.attr('type', 'text').trigger('select');
                document.execCommand('copy');
                $input.attr('type', originalType);
                showNotice(mgeniusAdmin.i18n.password_copied || 'Password copied!', 'success');
            }
        });
        
        $(document).on('input', '#mg-visitor-password', function() {
            $('.mg-copy-password').prop('disabled', !$(this).val());
        });

    } catch(err) {
    }

    $('#mg-bg-image-enabled').on('change', function() {
        if ($(this).is(':checked')) {
            $('#mg-bg-image-group').slideDown(300);
        } else {
            $('#mg-bg-image-group').slideUp(300);
        }
    });

    $('#mg-container-shadow').on('change', function() {
        if ($(this).is(':checked')) {
            $('#mg-container-shadow-group').slideDown(300);
        } else {
            $('#mg-container-shadow-group').slideUp(300);
        }
    });

    $('#mg-animation-enabled').on('change', function() {
        if ($(this).is(':checked')) {
            $('#mg-animation-controls').slideDown(300);
        } else {
            $('#mg-animation-controls').slideUp(300);
        }
    });

    $(document).on('click', '#mg-revoke-visitor-access', function(e) {
        e.preventDefault();

        if (!window.mgConfirmGate(this, mgeniusAdmin.i18n.confirm_disconnect_all)) {
            return;
        }

        var $btn = $(this);
        var originalText = $btn.html();

        $.ajax({
            url: mgeniusAdmin.ajaxurl,
            type: 'POST',
            data: {
                action: 'mgenius_clear_visitor_cache',
                nonce: mgeniusAdmin.nonce
            },
            beforeSend: function() {
                $btn.prop('disabled', true).html(mgeniusAdmin.i18n.resetting || 'Revoking...');
            },
            success: function(response) {
                if (response.success) {
                    showNotice(response.data.message, 'success');
                } else {
                    showNotice(mgeniusAdmin.i18n.error_prefix + ' ' + (response.data ? response.data.message : mgeniusAdmin.i18n.unknown), 'error');
                }
            },
            error: function(xhr, status, error) {
                showNotice(mgeniusAdmin.i18n.connection_error, 'error');
            },
            complete: function() {
                $btn.prop('disabled', false).html(originalText);
            }
        });
    });

    $(document).on('click', '#mg-save-visitor-access', function(e) {
        e.preventDefault();
        var $btn = $(this);
        var originalText = $btn.html();

        var vaEnabled = $('#mg-visitor-access').is(':checked');
        var vaPwd = $('#mg-visitor-password').val();
        var vaClear = $('#mg-clear-visitor-password').is(':checked');
        var vaHasExisting = $('.mg-password-status .mg-status-ok').length > 0 && !vaClear;
        if (vaEnabled && !vaPwd && !vaHasExisting) {
            showNotice(mgeniusAdmin.i18n.visitor_password_required || 'A password is required to enable visitor access.', 'error');
            return;
        }

        $.ajax({
            url: mgeniusAdmin.ajaxurl,
            type: 'POST',
            data: mgCollectData({
                visitor_password: $('#mg-visitor-password').val(),
                clear_password: vaClear
            }),
            beforeSend: function() {
                $btn.prop('disabled', true).html(mgeniusAdmin.i18n.saving || 'Saving...');
            },
            success: function(response) {
                if (response.success) {
                    showNotice(response.data.message, 'success');
                } else {
                    showNotice(mgeniusAdmin.i18n.error_prefix + ' ' + (response.data ? response.data.message : mgeniusAdmin.i18n.unknown), 'error');
                }
            },
            error: function(xhr, status, error) {
                showNotice(mgeniusAdmin.i18n.connection_error, 'error');
            },
            complete: function() {
                $btn.prop('disabled', false).html(originalText);
            }
        });
    });

    // Compat CSP stricte : plus aucun handler inline dans le template.
    // Wizard (fonctions globales existantes conservées telles quelles)
    $(document).on('click', '[data-mg-wizard-next]', function() {
        if (window.mgWizardNext) { window.mgWizardNext(parseInt($(this).attr('data-mg-wizard-next'), 10)); }
    });
    $(document).on('click', '[data-mg-wizard-finish]', function() {
        // Le credit (case de l'etape 4, decochee par defaut) part
        // dans la meme requete que le reste de l'assistant : la requete
        // parallele d'avant reecrivait les reglages et perdait ce choix.
        if (window.mgWizardFinish) { window.mgWizardFinish($(this).attr('data-mg-wizard-finish') === 'true'); }
    });
    $(document).on('click', '[data-mg-wizard-complete]', function() {
        if (window.mgWizardComplete) { window.mgWizardComplete(); }
    });
    $(document).on('click', '[data-mg-wizard-preset]', function() {
        if (window.mgWizardSelectPreset) { window.mgWizardSelectPreset(this, $(this).attr('data-mg-wizard-preset')); }
    });

    $('#mg-reset-design').on('click', function(e) {
        e.preventDefault();

        if (!window.mgConfirmGate(this, mgeniusAdmin.i18n.confirm_reset_design)) {
            return;
        }

        var $btn = $(this);
        var originalText = $btn.text();

        $.ajax({
            url: mgeniusAdmin.ajaxurl,
            type: 'POST',
            data: {
                action: 'mgenius_reset_design',
                nonce: mgeniusAdmin.nonce
            },
            beforeSend: function() {
                $btn.prop('disabled', true).text(mgeniusAdmin.i18n.resetting);
            },
            success: function(response) {
                if (response.success) {
                    showNotice(response.data.message, 'success');
                    setTimeout(function() { location.reload(); }, 1000);
                }
            },
            complete: function() {
                $btn.prop('disabled', false).text(originalText);
            }
        });
    });

    $('#mg-settings-form').on('submit', function(e) {
        e.preventDefault();

        var $btn = $(this).find('.mg-btn-primary');
        var originalText = $btn.text();

        $.ajax({
            url: mgeniusAdmin.ajaxurl,
            type: 'POST',
            data: mgCollectData({
                visitor_password: $('#mg-visitor-password').val()
            }),
            beforeSend: function() {
                // Bouton texte normal (isFab n'existe pas dans ce scope).
                $btn.prop('disabled', true).text(mgeniusAdmin.i18n.saving);
            },
            success: function(response) {
                if (response.success) {
                    showNotice(response.data.message, 'success');
                }
            },
            complete: function() {
                $btn.prop('disabled', false).text(originalText);
            }
        });
    });

    var sectionButtons = [
        { id: '#mg-save-background', msg: mgeniusAdmin.i18n.background_saved },
        { id: '#mg-save-text-colors', msg: mgeniusAdmin.i18n.text_colors_saved },
        { id: '#mg-save-button-colors', msg: mgeniusAdmin.i18n.button_colors_saved },
        { id: '#mg-save-container', msg: mgeniusAdmin.i18n.container_saved },
        { id: '#mg-save-typography', msg: mgeniusAdmin.i18n.typography_saved },
        { id: '#mg-save-dimensions', msg: mgeniusAdmin.i18n.dimensions_saved },
        { id: '#mg-save-animations', msg: mgeniusAdmin.i18n.animations_saved },
        { id: '#mg-save-design', msg: mgeniusAdmin.i18n.design_saved }
    ];

    sectionButtons.forEach(function(btn) {
        $(btn.id).on('click', function(e) {
            e.preventDefault();
            saveAllSettings($(this), btn.msg);
        });
    });

    function saveAllSettings($btn, successMsg) {
        // $btn.text() sur le FAB détruisait son SVG interne et le remplaçait par du
        // texte nu (« Enregistrer »), puis par du vide. Le FAB ne doit
        // JAMAIS subir de swap de texte — ses états sont 100 % CSS (classes + ::before).
        var isFab = $btn.hasClass('mg-float-btn');
        var originalText = $btn.text();

        // Données collectées par mgCollectData() (l'ancienne liste en dur incluait un
        // champ absent du template, #mg-container-border-radius).
        var data = mgCollectData({
            visitor_password: $('#mg-visitor-password').val()
        });

        $.ajax({
            url: mgeniusAdmin.ajaxurl,
            type: 'POST',
            data: data,
            beforeSend: function() {
                $btn.prop('disabled', true);
                if (!isFab) { $btn.text(mgeniusAdmin.i18n.saving); }
            },
            success: function(response) {
                if (!response.success) {
                    showNotice(mgeniusAdmin.i18n.error_prefix + ' ' + response.data.message, 'error');
                    return;
                }
                // Le bouton global enregistre aussi l'onglet Accès.
                // Avant, mgenius_save ignorait la liste blanche et la liste noire :
                // un changement enregistré par ce bouton affichait « Enregistré »
                // puis était perdu. Le succès n'est annoncé qu'une fois les deux
                // enregistrements confirmés.
                var access = mgCollectAccessData();
                if (!access) {
                    showNotice(successMsg, 'success');
                    return;
                }
                $.post(mgeniusAdmin.ajaxurl, access)
                    .done(function(r) {
                        if (r && r.success) {
                            mgAccessDirty = false;
                            showNotice(successMsg, 'success');
                        } else {
                            showNotice(mgeniusAdmin.i18n.error_prefix + ' ' + ((r && r.data && r.data.message) || ''), 'error');
                        }
                    })
                    .fail(function() {
                        showNotice(mgeniusAdmin.i18n.connection_error, 'error');
                    });
            },
            error: function() {
                showNotice(mgeniusAdmin.i18n.connection_error, 'error');
            },
            complete: function() {
                $btn.prop('disabled', false);
                if (!isFab) { $btn.text(originalText); }
            }
        });
    }

    // Données de l'onglet Accès, pour le bouton global.
    // Un tableau vide n'est pas transmis par jQuery : on envoie alors une chaîne
    // vide, que le serveur convertit en liste vide. Sans cela, décocher tous les
    // rôles ou tous les pays ne s'enregistrait jamais.
    function mgCollectAccessData() {
        var hasWhite = $('#mg-whitelist-enabled').length > 0;
        var hasBlack = $('#mg-blacklist-enabled').length > 0;
        if (!hasWhite && !hasBlack) { return null; }

        var data = { action: 'mgenius_save_access', nonce: mgeniusAdmin.nonce };

        if (hasWhite) {
            var roles = [];
            $('input[name="whitelist_roles[]"]:checked').each(function() { roles.push($(this).val()); });
            if (roles.indexOf('administrator') === -1) { roles.push('administrator'); }
            data.whitelist_enabled     = $('#mg-whitelist-enabled').is(':checked');
            data.whitelist_urls        = $('#mg-whitelist-urls').val();
            data.whitelist_ips         = $('#mg-whitelist-ips').val();
            data.whitelist_roles       = roles;
            data.whitelist_user_agents = $('#mg-whitelist-user-agents').val();
        }
        if (hasBlack) {
            data.blacklist_enabled     = $('#mg-blacklist-enabled').is(':checked');
            data.blacklist_ips         = $('#mg-blacklist-ips').val();
            data.blacklist_user_agents = $('#mg-blacklist-user-agents').val();
            data.blacklist_message     = $('#mg-blacklist-message').val();
            data.blacklist_logging     = $('#mg-blacklist-logging').is(':checked');
        }
        return data;
    }

    // Vrai dès qu'un champ de l'onglet Accès change, remis à faux
    // une fois l'enregistrement de l'onglet confirmé.
    var mgAccessDirty = false;
    $(document).on('input change',
        '[id^="mg-whitelist-"], [id^="mg-blacklist-"], input[name="whitelist_roles[]"]',
        function() { mgAccessDirty = true; }
    );

    var mgAutoSaveTimer = null;
    var mgLastAutoSaveToast = 0;
    var mgAutoSaveDelay = 1500; // 1.5s debounce
    var mgAutoSavePending = false;

    // Champs ignorés par l'auto-save (sécurité ou logique propre)
    var mgAutoSaveExcluded = [
        'mg-visitor-password',           // Mot de passe = action explicite
        'mg-toggle'                      // Toggle maintenance = handler propre
    ];

    function mgIsExcluded($el) {
        var id = $el.attr('id') || '';
        return mgAutoSaveExcluded.indexOf(id) !== -1 ||
               $el.closest('[data-mg-no-autosave]').length > 0;
    }

    function mgSetSaveButtonState(state) {
        // FAB (#mg-float-save) : on ne modifie PAS le texte interne (icône SVG + label séparé),
        //   on change uniquement les classes CSS pour l'apparence.
        // Boutons texte (.mg-section-save, etc.) : on swap le texte normalement.
        $('.mg-section-save, #mg-save-design, #mg-save-animations').each(function() {
            var $btn = $(this);
            if (!$btn.data('mg-original-text')) {
                $btn.data('mg-original-text', $btn.text());
            }
            var orig = $btn.data('mg-original-text');
            $btn.removeClass('is-pending is-saving is-saved is-error');
            switch (state) {
                case 'pending':
                    $btn.addClass('is-pending').text('● ' + (mgeniusAdmin.i18n.unsaved || 'Unsaved'));
                    break;
                case 'saving':
                    $btn.addClass('is-saving').text('⏳ ' + (mgeniusAdmin.i18n.saving || 'Saving...'));
                    break;
                case 'saved':
                    $btn.addClass('is-saved').text('✓ ' + (mgeniusAdmin.i18n.saved || 'Saved'));
                    setTimeout(function() {
                        $btn.removeClass('is-saved').text(orig);
                    }, 2000);
                    break;
                case 'error':
                    $btn.addClass('is-error').text('⚠ ' + (mgeniusAdmin.i18n.retry || 'Retry'));
                    break;
                default:
                    $btn.text(orig);
            }
        });

        // v2.9.174 — note « Changes are saved automatically. » sous chaque onglet.
        $('.mg-autosave-note').each(function() {
            var $n = $(this), $t = $n.find('.mg-autosave-text');
            if (!$n.data('mg-original-text')) { $n.data('mg-original-text', $t.text()); }
            $n.removeClass('is-pending is-saving is-saved is-error');
            var i = mgeniusAdmin.i18n || {};
            if (state === 'pending') { $n.addClass('is-pending'); $t.text(i.unsaved_short || 'Unsaved changes…'); }
            else if (state === 'saving') { $n.addClass('is-saving'); $t.text(i.saving || 'Saving...'); }
            else if (state === 'saved') {
                $n.addClass('is-saved'); $t.text('✓ ' + (i.saved || 'Saved'));
                setTimeout(function() { $n.removeClass('is-saved'); $t.text($n.data('mg-original-text')); }, 2500);
            }
            else if (state === 'error') { $n.addClass('is-error'); $t.text('⚠ ' + (i.save_failed || 'Not saved — click the save button to retry')); }
            else { $t.text($n.data('mg-original-text')); }
        });

        // FAB Save : seulement les classes CSS (pas de texte écrit dessus)
        var $fab = $('#mg-float-save');
        if ($fab.length) {
            $fab.removeClass('is-pending is-saving is-saved is-error');
            if (state && state !== 'idle') {
                $fab.addClass('is-' + state);
            }
            // Auto-clear is-saved après 2s
            if (state === 'saved') {
                setTimeout(function() { $fab.removeClass('is-saved'); }, 2000);
            }
        }
    }

    // Extraite de mgAutoSave. Les 4 chemins de save (3 manuels + autosave)
    // passent tous ici. Un nouveau champ = UNE entrée fieldMap, point.
    // `extra` = champs hors-fieldMap (credentials : visitor_password, clear_password).
    function mgCollectData(extra) {
        var collectData = function() {
            var data = {
                action: 'mgenius_save',
                nonce: mgeniusAdmin.nonce
            };
            var fieldMap = [
                // Général
                ['page_mode', null, 'radio'],
                ['title', 'mg-title', 'val'],
                ['subtitle', 'mg-subtitle', 'val'],
                ['message', 'mg-message', 'val'],
                ['logo_url', 'mg-logo-url', 'val'],
                ['logo_size', 'mg-logo-size', 'val'],
                ['show_admin_button', 'mg-show-admin-button', 'check'],

                // Couleurs background
                ['bg_color_1', 'mg-bg-color-1', 'val'],
                ['bg_color_1_opacity', 'mg-bg1-opacity', 'val'],
                ['bg_color_2', 'mg-bg-color-2', 'val'],
                ['bg_color_2_opacity', 'mg-bg2-opacity', 'val'],

                // Couleurs texte
                ['title_color', 'mg-title-color', 'val'],
                ['title_opacity', 'mg-title-opacity', 'val'],
                ['message_color', 'mg-message-color', 'val'],
                ['message_opacity', 'mg-message-opacity', 'val'],
                ['button_color', 'mg-button-color', 'val'],
                ['button_opacity', 'mg-button-opacity', 'val'],

                // Image background standard + custom
                ['bg_image_enabled', 'mg-bg-image-enabled', 'check'],
                ['bg_image_url', 'mg-bg-image-url', 'val'],
                ['bg_overlay_opacity', 'mg-bg-overlay-opacity', 'val'],

                // Container
                ['container_bg_color', 'mg-container-bg-color', 'val'],
                ['container_bg_opacity', 'mg-container-opacity', 'val'],
                ['container_shadow_enabled', 'mg-container-shadow', 'check'],
                ['container_shadow_intensity', 'mg-shadow-intensity', 'val'],
                ['container_max_width', 'mg-container-max-width', 'val'],
                ['container_padding', 'mg-container-padding', 'val'],
                ['container_border_radius', 'mg-container-radius', 'val'],

                // Typographie
                ['title_font', 'mg-title-font', 'val'],
                ['message_font', 'mg-message-font', 'val'],
                ['title_size', 'mg-title-size', 'val'],
                ['message_size', 'mg-message-size', 'val'],

                // Animations
                ['animation_enabled', 'mg-animation-enabled', 'check'],
                ['logo_animation', 'mg-logo-animation', 'val'],
                ['text_animation', 'mg-text-animation', 'val'],
                ['button_animation', 'mg-button-animation', 'val'],
                ['animation_duration', 'mg-animation-duration', 'val'],
                ['parallax_enabled', 'mg-parallax-enabled', 'check'],
                ['parallax_intensity', 'mg-parallax-intensity', 'val'],

                // Lottie
                ['lottie_enabled', 'mg-lottie-enabled', 'check'],
                ['lottie_url', 'mg-lottie-url', 'val'],
                ['lottie_size', 'mg-lottie-size', 'val'],
                ['lottie_offset_x', 'mg-lottie-offset-x', 'val'],
                ['lottie_offset_y', 'mg-lottie-offset-y', 'val'],
                ['lottie_speed', 'mg-lottie-speed', 'val'],
                ['lottie_loop', 'mg-lottie-loop', 'check'],
                ['lottie_autoplay', 'mg-lottie-autoplay', 'check'],
                ['lottie_position', 'mg-lottie-position', 'val'],

                // Vidéo background
                ['video_bg_enabled', 'mg-video-bg-enabled', 'check'],
                ['video_bg_url', 'mg-video-bg-url', 'val'],
                ['video_bg_opacity', 'mg-video-bg-opacity', 'val'],
                ['video_bg_muted', 'mg-video-bg-muted', 'check'],

                // SEO & Tech
                ['rgpd_mode', 'mg-rgpd-mode', 'check'],
                ['seo_503_enabled', 'mg-seo-503', 'check'],
                ['retry_after_hours', 'mg-retry-after', 'val'],
                ['noindex_enabled', 'mg-noindex', 'check'],
                ['rest_content_block', 'mg-rest-content-block', 'check'],
                ['show_powered_by', 'mg-show-powered-by', 'check'],
                ['purge_data_on_uninstall', 'mg-purge-data-on-uninstall', 'check'],

                // Sidebar
                ['sidebar_enabled', 'mg-sidebar-enabled', 'check'],
                ['sidebar_position', 'mg-sidebar-position', 'val'],
                ['sidebar_tab_color', 'mg-sidebar-tab-color', 'val'],

                // Social
                ['social_facebook', 'mg-social-facebook', 'val'],
                ['social_twitter', 'mg-social-twitter', 'val'],
                ['social_instagram', 'mg-social-instagram', 'val'],
                ['social_linkedin', 'mg-social-linkedin', 'val'],
                ['social_youtube', 'mg-social-youtube', 'val'],
                ['social_tiktok', 'mg-social-tiktok', 'val'],

                // Contact
                ['contact_email', 'mg-contact-email', 'val'],
                ['contact_phone', 'mg-contact-phone', 'val'],
                ['contact_whatsapp', 'mg-contact-whatsapp', 'val'],

                // Visitor access
                ['visitor_access_enabled', 'mg-visitor-access', 'check'],
                ['visitor_access_duration', 'mg-visitor-duration', 'val'],

                // Notification (collecte emails)
                ['notification_enabled', 'mg-notification-enabled', 'check'],
                ['notification_button_text', 'mg-notification-button-text', 'val'],
                ['notification_success_msg', 'mg-notification-success-msg', 'val'],

                // Turnstile (the five fields were never sent: Turnstile could
                // neither be switched on nor off from this screen)
                ['turnstile_enabled', 'mg-turnstile-enabled', 'check'],
                ['turnstile_site_key', 'mg-turnstile-site-key', 'val'],
                ['turnstile_secret_key', 'mg-turnstile-secret-key', 'val'],
                ['turnstile_on_notification', 'mg-turnstile-on-notification', 'check'],
                ['turnstile_on_visitor', 'mg-turnstile-on-visitor', 'check'],

                // Stats
                ['stats_enabled', 'mg-stats-enabled', 'check'],

                // Countdown
                ['countdown_enabled', 'mg-countdown-enabled', 'check'],
                ['countdown_title', 'mg-countdown-title', 'val'],
                ['countdown_date', 'mg-countdown-date', 'val'],
                ['countdown_time', 'mg-countdown-time', 'val'],
                ['countdown_end_text', 'mg-countdown-end-text', 'val'],
                ['countdown_style', 'mg-countdown-style', 'val'],
                ['countdown_auto_disable', 'mg-countdown-auto-disable', 'check'],
                ['countdown_show_days', 'mg-countdown-show-days', 'check'],
                ['countdown_show_hours', 'mg-countdown-show-hours', 'check'],
                ['countdown_show_minutes', 'mg-countdown-show-minutes', 'check'],
                ['countdown_show_seconds', 'mg-countdown-show-seconds', 'check'],

                // Schedule
                ['schedule_enabled', 'mg-schedule-enabled', 'check'],
                ['schedule_start_date', 'mg-schedule-start-date', 'val'],
                ['schedule_start_time', 'mg-schedule-start-time', 'val'],
                ['schedule_end_date', 'mg-schedule-end-date', 'val'],
                ['schedule_end_time', 'mg-schedule-end-time', 'val'],
                ['schedule_timezone', 'mg-schedule-timezone', 'val']
            ];

            fieldMap.forEach(function(f) {
                var key = f[0], id = f[1], type = f[2];
                if (type === 'radio') {
                    data[key] = $('input[name="' + key + '"]:checked').val() || 'maintenance';
                    return;
                }
                var $el = $('#' + id);
                if (!$el.length) return; // Champ pas dans cette page → skip
                if (type === 'check') {
                    data[key] = $el.is(':checked') ? 'true' : 'false';
                } else {
                    data[key] = $el.val();
                }
            });

            return data;
        };

        var result = collectData();
        if (extra) {
            for (var k in extra) {
                if (Object.prototype.hasOwnProperty.call(extra, k)) {
                    result[k] = extra[k];
                }
            }
        }
        return result;
    }

    // Un changement fait pendant une sauvegarde en cours n'est plus perdu : il
    // est noté ici, et une nouvelle sauvegarde part dès la fin de la première
    // (elle relit alors tous les champs).
    var mgAutoSaveQueued = false;

    // Fin d'une sauvegarde (réussie ou non). Retourne true si une sauvegarde
    // attendait : elle est lancée, et l'état affiché sera le sien.
    function mgAutoSaveFinished() {
        mgAutoSavePending = false;
        if (mgAutoSaveQueued) {
            mgAutoSaveQueued = false;
            mgAutoSave();
            return true;
        }
        return false;
    }

    // État « Enregistré », sauf si un changement attend encore son délai.
    function mgAutoSaveShowSaved() {
        if (mgAutoSaveTimer) {
            mgSetSaveButtonState('pending');
            return;
        }
        mgSetSaveButtonState('saved');
        // Toast « Saved » au plus toutes les 4 s, pour ne pas spammer pendant l'ajustement d'un slider.
        var now = Date.now();
        if (now - mgLastAutoSaveToast > 4000) {
            showNotice('✓ ' + (mgeniusAdmin.i18n.saved || 'Saved'), 'success');
            mgLastAutoSaveToast = now;
        }
    }

    function mgAutoSave() {
        if (mgAutoSavePending) {
            mgAutoSaveQueued = true;
            return;
        }
        mgAutoSavePending = true;
        mgSetSaveButtonState('saving');

        $.ajax({
            url: mgeniusAdmin.ajaxurl,
            type: 'POST',
            data: mgCollectData(),
            success: function(response) {
                // mgenius_save n'enregistre pas l'onglet Accès. Si un
                // champ de cet onglet a changé, on l'enregistre à la suite, et
                // l'état « Enregistré » n'est affiché qu'une fois confirmé.
                if (response.success && mgAccessDirty) {
                    var access = mgCollectAccessData();
                    if (access) {
                        $.post(mgeniusAdmin.ajaxurl, access)
                            .done(function(r) {
                                if (r && r.success) {
                                    mgAccessDirty = false;
                                    if (!mgAutoSaveFinished()) { mgSetSaveButtonState('saved'); }
                                } else {
                                    mgSetSaveButtonState('error');
                                    showNotice(mgeniusAdmin.i18n.error_prefix + ' ' + ((r && r.data && r.data.message) || ''), 'error');
                                    mgAutoSaveFinished();
                                }
                            })
                            .fail(function() {
                                mgSetSaveButtonState('error');
                                showNotice(mgeniusAdmin.i18n.connection_error || 'Connection error', 'error');
                                mgAutoSaveFinished();
                            });
                        return;
                    }
                }
                if (response.success) {
                    if (!mgAutoSaveFinished()) { mgAutoSaveShowSaved(); }
                } else {
                    mgSetSaveButtonState('error');
                    // Erreur = toujours un toast (jamais silencieux)
                    showNotice((response.data && response.data.message) ? response.data.message : (mgeniusAdmin.i18n.unknown || 'Save error'), 'error');
                    mgAutoSaveFinished();
                }
            },
            error: function() {
                mgSetSaveButtonState('error');
                showNotice(mgeniusAdmin.i18n.connection_error || 'Connection error', 'error');
                mgAutoSaveFinished();
            }
        });
    }

    function mgScheduleAutoSave() {
        clearTimeout(mgAutoSaveTimer);
        mgSetSaveButtonState('pending');
        mgAutoSaveTimer = setTimeout(function() {
            mgAutoSaveTimer = null;
            mgAutoSave();
        }, mgAutoSaveDelay);
    }

    // Hook sur les changements de tous les inputs/sliders/selects de la page settings
    // checkbox d'activation incluses (bg-image, vidéo, lottie, parallaxe, etc.).
    $(document).on('input change', '.mg-settings-area input, .mg-settings-area select, .mg-settings-area textarea, '
        + '.mg-color-picker, .mg-opacity-slider, .mg-range-slider, '
        + 'input[name="page_mode"], '
        // v2.9.174 — l'onglet Accès s'enregistre aussi tout seul (les boutons
        // « Save whitelist » / « Save blacklist » ont été retirés).
        + '[id^="mg-whitelist-"], [id^="mg-blacklist-"], input[name="whitelist_roles[]"], '
        + '#mg-animation-duration, #mg-animation-enabled, #mg-bg-color-1, #mg-bg-color-2, #mg-bg-image-enabled, #mg-bg-image-url, #mg-bg-overlay-opacity, #mg-bg1-opacity, #mg-bg2-opacity, #mg-button-animation, #mg-button-color, #mg-button-opacity, #mg-contact-email, #mg-contact-phone, #mg-contact-whatsapp, #mg-container-bg-color, #mg-container-max-width, #mg-container-opacity, #mg-container-padding, #mg-container-radius, #mg-container-shadow, #mg-countdown-auto-disable, #mg-countdown-date, #mg-countdown-enabled, #mg-countdown-end-text, #mg-countdown-show-days, #mg-countdown-show-hours, #mg-countdown-show-minutes, #mg-countdown-show-seconds, #mg-countdown-style, #mg-countdown-time, #mg-countdown-title, #mg-show-powered-by, #mg-purge-data-on-uninstall, #mg-logo-animation, #mg-logo-size, #mg-logo-url, #mg-lottie-autoplay, #mg-lottie-enabled, #mg-lottie-loop, #mg-lottie-position, #mg-lottie-size, #mg-lottie-speed, #mg-lottie-url, #mg-message, #mg-message-color, #mg-message-font, #mg-message-opacity, #mg-message-size, #mg-noindex, #mg-rest-content-block, #mg-notification-button-text, #mg-notification-enabled, #mg-notification-success-msg, #mg-parallax-enabled, #mg-parallax-intensity, #mg-retry-after, #mg-rgpd-mode, #mg-schedule-enabled, #mg-schedule-end-date, #mg-schedule-end-time, #mg-schedule-start-date, #mg-schedule-start-time, #mg-schedule-timezone, #mg-seo-503, #mg-shadow-intensity, #mg-show-admin-button, #mg-sidebar-enabled, #mg-sidebar-position, #mg-sidebar-tab-color, #mg-social-facebook, #mg-social-instagram, #mg-social-linkedin, #mg-social-tiktok, #mg-social-twitter, #mg-social-youtube, #mg-stats-enabled, #mg-text-animation, #mg-subtitle, #mg-title, #mg-title-color, #mg-title-font, #mg-title-opacity, #mg-title-size, #mg-video-bg-enabled, #mg-video-bg-muted, #mg-video-bg-opacity, #mg-video-bg-url, #mg-visitor-access, #mg-visitor-duration, #mg-turnstile-enabled, #mg-turnstile-site-key, #mg-turnstile-secret-key, #mg-turnstile-on-notification, #mg-turnstile-on-visitor', function(e) {
        var $el = $(this);
        if (mgIsExcluded($el)) return;
        // v2.9.174 — listes d'accès : enregistrées en sortie de champ
        // (change), jamais pendant la frappe. Une saisie partielle (« A »)
        // enregistrée bloquait ou ouvrait le site à tout le monde.
        if (e.type === 'input' && $el.is('[id^="mg-whitelist-"], [id^="mg-blacklist-"]') && $el.is('textarea, input[type="text"]')) { return; }
        // Évite les doubles déclenchements wp-color-picker (input + change)
        mgScheduleAutoSave();
    });

    // Avertir si quitte la page pendant un debounce (sauvegarde non terminée)
    $(window).on('beforeunload', function() {
        if (mgAutoSaveTimer || mgAutoSaveQueued || mgAutoSavePending) {
            return (window.mgeniusAdmin && mgeniusAdmin.i18n && mgeniusAdmin.i18n.unsaved_warning)
                || 'You have unsaved changes. Leave anyway?';
        }
    });

    var mediaUploader;

    $('#mg-upload-logo').on('click', function(e) {
        e.preventDefault();

        if (mediaUploader) {
            mediaUploader.open();
            return;
        }

        mediaUploader = wp.media({
            title: mgeniusAdmin.i18n.choose_logo,
            button: { text: mgeniusAdmin.i18n.use },
            multiple: false,
            library: { type: 'image' }
        });

        mediaUploader.on('select', function() {
            var attachment = mediaUploader.state().get('selection').first().toJSON();
            $('#mg-logo-url').val(attachment.url).trigger('change');

            var $preview = $('#mg-logo-preview');
            $preview.find('img').attr('src', attachment.url);
            $preview.show();
            $('#mg-logo-placeholder').hide();
            $('#mg-remove-logo').show();
            $('#mg-logo-size-container').show(); // Afficher slider taille
        });

        mediaUploader.open();
    });

    $('#mg-remove-logo').on('click', function(e) {
        e.preventDefault();
        $('#mg-logo-url').val('').trigger('change');
        $('#mg-logo-preview').hide();
        $('#mg-logo-placeholder').show();
        $(this).hide();
        $('#mg-logo-size-container').hide(); // Masquer slider taille
    });

    var bgImageUploader;

    $('#mg-upload-bg-image').on('click', function(e) {
        e.preventDefault();

        if (bgImageUploader) {
            bgImageUploader.open();
            return;
        }

        bgImageUploader = wp.media({
            title: mgeniusAdmin.i18n.choose_bg_image,
            button: { text: mgeniusAdmin.i18n.use },
            multiple: false,
            library: { type: 'image' }
        });

        bgImageUploader.on('select', function() {
            var attachment = bgImageUploader.state().get('selection').first().toJSON();
            $('#mg-bg-image-url').val(attachment.url).trigger('change');

            var $preview = $('#mg-bg-image-preview');
            if ($preview.length === 0) {
                $preview = $('<div class="mg-bg-image-preview" id="mg-bg-image-preview"><img src="" alt="BG"></div>');
                $('#mg-bg-image-group').prepend($preview);
            }

            $preview.find('img').attr('src', attachment.url);
            $preview.show();
            $('#mg-remove-bg-image').show();
        });

        bgImageUploader.open();
    });

    $('#mg-remove-bg-image').on('click', function(e) {
        e.preventDefault();
        $('#mg-bg-image-url').val('').trigger('change');
        $('#mg-bg-image-preview').hide();
        $(this).hide();
    });

    $('#mg-preview-btn, #mg-preview-btn-design').on('click', function(e) {
        e.preventDefault();
        if (mgeniusAdmin.preview_url) {
            window.open(mgeniusAdmin.preview_url, '_blank');
        } else {
            showNotice(mgeniusAdmin.i18n.preview_url_error, 'error');
        }
    });

    // v2.9.174 — message gardé pour l'écran suivant (remplace alert() avant
    // un rechargement de la page).
    function mgFlash(message) {
        try { window.sessionStorage.setItem('mgenius_flash', String(message || '')); } catch (e) {}
    }
    setTimeout(function() {
        var f = null;
        try { f = window.sessionStorage.getItem('mgenius_flash'); window.sessionStorage.removeItem('mgenius_flash'); } catch (e) {}
        if (f) { showNotice(f, 'success'); }
    }, 300);

    // v2.9.183 — text (translations, field values) inserted into HTML.
    function mgEsc(text) {
        return $('<span>').text(text == null ? '' : String(text)).html();
    }

    function showNotice(message, type) {
        var $container = $('#mg-notice-container');

        if ($container.length === 0) {
            $container = $('<div id="mg-notice-container"></div>').css({
                position: 'fixed',
                top: '32px',
                right: '20px',
                zIndex: 999999
            });
            $('body').append($container);
        }

        var bgColor = type === 'success' ? '#4CAF50' : (type === 'warning' ? '#D97706' : '#f44336');

        // v2.9.174 — un seul message de confirmation à la fois : un nouveau
        // succès remplace le précédent au lieu de s'empiler (« Settings saved
        // successfully! » + « ✓ Saved » affichés ensemble).
        if (type === 'success') {
            $container.children('[data-mg-type="success"]').remove();
        }

        var $notice = $('<div></div>').attr('data-mg-type', type || 'error').attr('role', type === 'success' ? 'status' : 'alert').text(message).css({
            background: bgColor,
            color: '#fff',
            padding: '15px 25px',
            borderRadius: '8px',
            marginBottom: '10px',
            boxShadow: '0 4px 12px rgba(0,0,0,0.15)',
            fontSize: '14px',
            fontWeight: '600',
            minWidth: '300px',
            opacity: '0',
            transform: 'translateX(400px)',
            transition: 'all 0.3s'
        });

        $container.append($notice);

        setTimeout(function() {
            $notice.css({ opacity: '1', transform: 'translateX(0)' });
        }, 10);

        setTimeout(function() {
            $notice.css({ opacity: '0', transform: 'translateX(400px)' });
            setTimeout(function() { $notice.remove(); }, 300);
        }, 4000);
    }

    // THÈMES COMPLETS

    // Appliquer un thème
    $(document).on('click', '.mg-theme-card', function() {
        var $card    = $(this);
        var themeId  = $card.data('theme-id');
        var label    = $card.find('.mg-theme-label').text().trim();
        var confirmMsg = mgeniusAdmin.i18n.theme_confirm
            ? mgeniusAdmin.i18n.theme_confirm.replace('%s', label)
            : 'Apply theme "' + label + '"? Your current visual settings will be saved for undo.';

        if (!window.mgConfirmGate(this, confirmMsg)) { return; }

        $card.prop('disabled', true);
        $.ajax({
            url:  mgeniusAdmin.ajaxurl,
            type: 'POST',
            data: {
                action:   'mgenius_apply_theme',
                nonce:    mgeniusAdmin.nonce,
                theme_id: themeId
            },
            success: function(response) {
                $card.prop('disabled', false);
                if (response && response.success) {
                    // Badge actif sur la carte choisie
                    $('.mg-theme-card').removeClass('is-active')
                        .find('.mg-theme-active-badge').remove();
                    $card.addClass('is-active');
                    if (!$card.find('.mg-theme-active-badge').length) {
                        $card.find('.mg-theme-info').prepend(
                            $('<span class="mg-theme-active-badge"></span>')
                                .text(mgeniusAdmin.i18n.theme_applied_badge || 'applied')
                        );
                    }
                    // Afficher le bouton Annuler si absent
                    if (!$('#mg-revert-theme').length) {
                        var $revertBtn = $('<button type="button" class="mg-btn mg-btn-sm mg-btn-secondary" id="mg-revert-theme"></button>')
                            .text('\u21A9 ' + (mgeniusAdmin.i18n.revert_theme || 'Revert Theme'));
                        $('#mg-themes-section .mg-themes-header').append($revertBtn);
                    }
                    showNotice(response.data.message, 'success');
                } else {
                    var errMsg = (response && response.data && response.data.message) ? response.data.message : (mgeniusAdmin.i18n.error_generic || 'Error');
                    showNotice(errMsg, 'error');
                }
            },
            error: function() {
                $card.prop('disabled', false);
                showNotice(mgeniusAdmin.i18n.connection_error || 'Connection error', 'error');
            }
        });
    });

    // Annuler le thème
    $(document).on('click', '#mg-revert-theme', function() {
        var $btn = $(this);
        $btn.prop('disabled', true);
        $.ajax({
            url:  mgeniusAdmin.ajaxurl,
            type: 'POST',
            data: { action: 'mgenius_revert_theme', nonce: mgeniusAdmin.nonce },
            success: function(response) {
                $btn.prop('disabled', false);
                if (response && response.success) {
                    // Retirer badge + bouton Annuler
                    $('.mg-theme-card').removeClass('is-active')
                        .find('.mg-theme-active-badge').remove();
                    $btn.remove();
                    showNotice(response.data.message, 'success');
                } else {
                    var errMsg = (response && response.data && response.data.message) ? response.data.message : (mgeniusAdmin.i18n.error_generic || 'Error');
                    showNotice(errMsg, 'error');
                }
            },
            error: function() {
                $btn.prop('disabled', false);
                showNotice(mgeniusAdmin.i18n.connection_error || 'Connection error', 'error');
            }
        });
    });


    $('.mg-preset-btn').on('click', function() {
        var preset = $(this).data('preset');
        var $btn = $(this);

        $.ajax({
            url: mgeniusAdmin.ajaxurl,
            type: 'POST',
            data: {
                action: 'mgenius_apply_preset',
                nonce: mgeniusAdmin.nonce,
                preset: preset
            },
            beforeSend: function() {
                $btn.css('opacity', '0.5');
            },
            success: function(response) {
                if (response.success) {
                    var p = response.data.preset;
                    $('#mg-bg-color-1').val(p.bg_color_1).trigger('change');
                    $('#mg-bg-color-2').val(p.bg_color_2).trigger('change');
                    $('#mg-title-color').val(p.title_color).trigger('change');
                    $('#mg-message-color').val(p.message_color).trigger('change');
                    $('#mg-button-color').val(p.button_color).trigger('change');
                    $('#mg-container-bg-color').val(p.container_bg_color).trigger('change');
                    // Curseurs mis a jour aussi : sinon la sauvegarde automatique
                    // declenchee ci-dessus renverrait les anciennes valeurs.
                    if (typeof p.container_bg_opacity !== 'undefined') { $('#mg-container-opacity').val(p.container_bg_opacity).trigger('input'); }
                    $('#mg-bg-overlay-opacity').val(typeof p.bg_overlay_opacity !== 'undefined' ? p.bg_overlay_opacity : 50).trigger('input');
                    
                    // v2.9.174 — l'état réellement enregistré par le serveur
                    // (une image perso est gardée par un style sans photo).
                    var m = response.data.media || null;
                    if (m) {
                        p = $.extend({}, p, {
                            bg_image_enabled: m.bg_image_enabled, bg_image_url: m.bg_image_url,
                            video_bg_enabled: m.video_bg_enabled, video_bg_url: m.video_bg_url
                        });
                    }
                    if (p.bg_image_enabled && p.bg_image_url) {
                        $('#mg-bg-image-enabled').prop('checked', true).trigger('change');
                        $('#mg-bg-image-url').val(p.bg_image_url).trigger('change');
                        $('#mg-bg-image-group').slideDown(300);
                        var $preview = $('#mg-bg-image-preview');
                        if ($preview.length) {
                            $preview.find('img').attr('src', p.bg_image_url);
                            $preview.show();
                        }
                    } else {
                        $('#mg-bg-image-enabled').prop('checked', false).trigger('change');
                        $('#mg-bg-image-url').val('').trigger('change');
                        $('#mg-bg-image-group').slideUp(300);
                    }

                    if (p.video_bg_enabled && p.video_bg_url) {
                        $('#mg-video-bg-enabled').prop('checked', true).trigger('change');
                        $('#mg-video-bg-url').val(p.video_bg_url).trigger('input');
                        if (p.video_bg_opacity) { $('#mg-video-bg-opacity').val(p.video_bg_opacity).trigger('change'); }
                        if (typeof p.video_bg_muted !== 'undefined') { $('#mg-video-bg-muted').prop('checked', !!p.video_bg_muted).trigger('change'); }
                    } else {
                        $('#mg-video-bg-enabled').prop('checked', false).trigger('change');
                        $('#mg-video-bg-url').val('').trigger('input');
                    }

                    if (m && m.lottie_enabled && m.lottie_url) {
                        // Animation perso gardée : rien à vider.
                        $('.mg-preset-btn').removeClass('active');
                        $btn.addClass('active');
                        showNotice(response.data.message, 'success');
                        return;
                    }
                    $('#mg-lottie-enabled').prop('checked', false).trigger('change');
                    $('#mg-lottie-url').val('').trigger('change');
                    $('#mg-lottie-options').slideUp();
                    $('#mg-lottie-dropzone-content').html(
                        '<div style="font-size: 40px; margin-bottom: 10px;">📁</div>' +
                        '<p style="color: #666; margin: 0; font-size: 14px;">' +
                        '<strong>'+mgEsc(mgeniusAdmin.i18n.drag_drop)+'</strong> '+mgEsc(mgeniusAdmin.i18n.your_file_here) +
                        '</p>' +
                        '<p style="color: #999; margin: 5px 0 0 0; font-size: 12px;">'+mgEsc(mgeniusAdmin.i18n.or_click_select)+'</p>'
                    );
                    $('#mg-lottie-actions').hide();
                    $('#mg-lottie-preview').empty();
                    $('#mg-lottie-preview-placeholder').show();

                    $('.mg-preset-btn').removeClass('active');
                    $btn.addClass('active');

                    showNotice(response.data.message, 'success');
                }
            },
            complete: function() {
                $btn.css('opacity', '1');
            }
        });
    });

    
    $('#mg-float-toggle').on('click', function() {
        var $btn = $(this);
        var $mainToggle = $('#mg-toggle');
        // Source de verite : l'interrupteur principal. Lire $btn.hasClass('active')
        // etait faux — l'initialisation pose 'is-on'/'is-off', jamais 'active',
        // donc le premier clic partait toujours de l'etat « eteint ».
        var isCurrentlyActive = $mainToggle.length
            ? $mainToggle.is(':checked')
            : $btn.hasClass('is-on');
        var newState = !isCurrentlyActive;
        // v2.9.180 — meme confirmation que l'interrupteur principal avant
        // d'activer la maintenance.
        if (newState && !mgConfirmGate(this, mgeniusAdmin.i18n.confirm_enable, 'click')) {
            return;
        }
        window.mgToggleBusy = true;
        
        $.ajax({
            url: mgeniusAdmin.ajaxurl,
            type: 'POST',
            data: {
                action: 'mgenius_toggle',
                nonce: mgeniusAdmin.nonce,
                enabled: newState
            },
            beforeSend: function() {
                $btn.css('opacity', '0.5');
            },
            success: function(response) {
                if (response.success) {
                    $btn.toggleClass('active', newState);
                    $btn.find('.mg-float-label').text(newState ? (mgeniusAdmin.i18n.status_on || 'ON') : (mgeniusAdmin.i18n.status_off || 'OFF'));
                    $btn.attr('title', newState ? mgeniusAdmin.i18n.disable_maintenance : mgeniusAdmin.i18n.enable_maintenance);
                    
                    $mainToggle.prop('checked', newState);
                    $btn.toggleClass('is-on', newState).toggleClass('is-off', !newState);
                    $('#mg-float-status').text(newState ? (mgeniusAdmin.i18n.status_on || 'ON') : (mgeniusAdmin.i18n.status_off || 'OFF'));
                    $('#mg-status-badge').text(newState ? (mgeniusAdmin.i18n.status_on || 'ON') : (mgeniusAdmin.i18n.status_off || 'OFF'))
                        .removeClass('active inactive')
                        .addClass(newState ? 'active' : 'inactive');
                    
                    showNotice(response.data.message, 'success');
                    if (typeof window.mgAdminBarSet === 'function') { window.mgAdminBarSet(newState); }
                    if (response.data.notice) { showNotice(response.data.notice, 'warning'); }
                    mgShowVisitorCheck(response.data.visitor);
                    mgShowHealthReport(response.data.health);
                    mgRefreshHealthCardPending(response.data.baseline);
                } else if (response.data && response.data.message) {
                    // Refus du serveur : la raison est affichée.
                    showNotice(response.data.message, 'error');
                }
            },
            complete: function() {
                $btn.css('opacity', '1');
                window.mgToggleBusy = false;
            }
        });
    });
    
    // v2.9.174 — bouton d'aide flottant : ouvre l'onglet Support et la recherche.
    $('#mg-float-help').on('click', function() {
        var $help = $('.mg-tab[data-tab="help"]');
        if ($help.length && window.mgShowTab) {
            window.mgShowTab($help);
            window.mgTabSet('help');
        }
        setTimeout(function() {
            var $k = $('#mg-kb-search');
            if ($k.length) {
                $('html, body').animate({ scrollTop: Math.max(0, $k.offset().top - 120) }, 250);
                $k.trigger('focus');
            }
        }, 150);
    });

    $('#mg-float-preview').on('click', function() {
        window.open(mgeniusAdmin.preview_url, '_blank');
    });
    
    $('#mg-float-save').on('click', function() {
        var $btn = $(this);
        $btn.addClass('saving');
        
        saveAllSettings($btn, mgeniusAdmin.i18n.all_saved);
        
        setTimeout(function() {
            $btn.removeClass('saving').addClass('saved');
            setTimeout(function() {
                $btn.removeClass('saved');
            }, 2000);
        }, 500);
    });

    $('#mg-whitelist-enabled').on('change', function() {
        if ($(this).is(':checked')) {
            $('#mg-whitelist-options').slideDown(300);
        } else {
            $('#mg-whitelist-options').slideUp(300);
        }
    });

    $('#mg-blacklist-enabled').on('change', function() {
        if ($(this).is(':checked')) {
            $('#mg-blacklist-options').slideDown(300);
        } else {
            $('#mg-blacklist-options').slideUp(300);
        }
    });

    $('#mg-save-whitelist').on('click', function() {
        var $btn = $(this);
        var originalText = $btn.text();

        var roles = [];
        $('input[name="whitelist_roles[]"]:checked').each(function() {
            roles.push($(this).val());
        });
        if (roles.indexOf('administrator') === -1) {
            roles.push('administrator');
        }

        $.ajax({
            url: mgeniusAdmin.ajaxurl,
            type: 'POST',
            data: {
                action: 'mgenius_save_access',
                nonce: mgeniusAdmin.nonce,
                whitelist_enabled: $('#mg-whitelist-enabled').is(':checked'),
                whitelist_urls: $('#mg-whitelist-urls').val(),
                whitelist_ips: $('#mg-whitelist-ips').val(),
                whitelist_roles: roles,
                whitelist_user_agents: $('#mg-whitelist-user-agents').val()
            },
            beforeSend: function() {
                $btn.prop('disabled', true).text(mgeniusAdmin.i18n.saving);
            },
            success: function(response) {
                if (response.success) {
                    showNotice(mgeniusAdmin.i18n.whitelist_saved, 'success');
                }
            },
            complete: function() {
                $btn.prop('disabled', false).text(originalText);
            }
        });
    });

    $('#mg-save-blacklist').on('click', function() {
        var $btn = $(this);
        var originalText = $btn.text();

        var mgBlackData = {
            action: 'mgenius_save_access',
            nonce: mgeniusAdmin.nonce,
            blacklist_enabled: $('#mg-blacklist-enabled').is(':checked'),
            blacklist_ips: $('#mg-blacklist-ips').val(),
            blacklist_user_agents: $('#mg-blacklist-user-agents').val(),
            blacklist_message: $('#mg-blacklist-message').val(),
            blacklist_logging: $('#mg-blacklist-logging').is(':checked')
        };

        $.ajax({
            url: mgeniusAdmin.ajaxurl,
            type: 'POST',
            data: mgBlackData,
            beforeSend: function() {
                $btn.prop('disabled', true).text(mgeniusAdmin.i18n.saving);
            },
            success: function(response) {
                if (response.success) {
                    showNotice(mgeniusAdmin.i18n.blacklist_saved, 'success');
                }
            },
            complete: function() {
                $btn.prop('disabled', false).text(originalText);
            }
        });
    });

    // Anciens chargeurs de journaux retires : ils visaient des
    // elements absents et inseraient des donnees de visiteurs en HTML.
    // v2.9.183 — the Refresh button of the blocked-attempts log had no
    // handler: it reloads the screen, which rebuilds the log.
    $('#mg-refresh-logs').on('click', function() {
        window.location.reload();
    });

    $('#mg-clear-logs').on('click', function() {
        if (!window.mgConfirmGate(this, mgeniusAdmin.i18n.confirm_clear_logs)) {
            return;
        }

        var $btn = $(this);
        var originalText = $btn.text();

        $.ajax({
            url: mgeniusAdmin.ajaxurl,
            type: 'POST',
            data: {
                action: 'mgenius_clear_blacklist_logs',
                nonce: mgeniusAdmin.nonce
            },
            beforeSend: function() {
                $btn.prop('disabled', true).text(mgeniusAdmin.i18n.deleting);
            },
            success: function(response) {
                if (response.success) {
                    $('#mg-blacklist-logs').empty().append(
                        $('<p class="mg-no-logs" style="color:#666;font-style:italic;"></p>').text(mgeniusAdmin.i18n.logs_cleared)
                    );
                    showNotice(mgeniusAdmin.i18n.logs_cleared, 'success');
                }
            },
            complete: function() {
                $btn.prop('disabled', false).text(originalText);
            }
        });
    });

    
    function loadTokens() {
        $.ajax({
            url: mgeniusAdmin.ajaxurl,
            type: 'POST',
            data: { action: 'mgenius_get_tokens', nonce: mgeniusAdmin.nonce },
            success: function(response) {
                if (response.success) {
                    renderTokens(response.data.tokens);
                }
            }
        });
    }
    
    // Liste des jetons dans #mg-tokens-list (l'ancien code visait une table #mg-tokens-body absente du template).
    function renderTokens(tokens) {
        var $list = $('#mg-tokens-list');
        if (!$list.length) { return; }
        $list.empty();

        if (!tokens || tokens.length === 0) {
            $list.append($('<p/>', {
                'class': 'mg-no-tokens',
                'style': 'color: #666; font-style: italic;',
                text: mgeniusAdmin.i18n.no_tokens || 'No token created'
            }));
            return;
        }

        tokens.forEach(function(t) {
            var $item = $('<div/>', { 'class': 'mg-token-item' + (t.is_expired ? ' mg-token-expired' : ''), 'data-token': t.token });
            var $info = $('<div/>', { 'class': 'mg-token-info' });
            $info.append($('<strong/>', { text: t.name }));
            $info.append(' ').append($('<span/>', { 'class': 'mg-token-meta', text: t.meta || ('— ' + t.expires + ' | ' + t.visits + ' ' + (mgeniusAdmin.i18n.visits || 'visits')) }));
            // v2.9.174 — le lien est aussi affiché en clair (copie impossible sans presse-papier).
            $info.append($('<input/>', { type: 'text', readonly: 'readonly', 'class': 'mg-token-url', value: t.url, 'aria-label': mgeniusAdmin.i18n.access_link || 'Access link' }));
            var $actions = $('<div/>', { 'class': 'mg-token-actions' });
            $actions.append($('<button/>', { type: 'button', 'class': 'mg-btn mg-btn-secondary mg-copy-token', 'data-url': t.url, text: mgeniusAdmin.i18n.copy_link || 'Copy link' }));
            $actions.append($('<button/>', { type: 'button', 'class': 'mg-btn mg-btn-danger mg-delete-token', 'data-token': t.token, 'data-name': t.name, 'aria-label': mgeniusAdmin.i18n.delete_link || 'Delete this access link', html: '&times;' }));
            $item.append($info).append($actions);
            $list.append($item);
        });
    }

    if ($('#tab-access').is(':visible') || $('.mg-tab[data-tab="access"]').hasClass('active')) {
        loadTokens();
    }
    
    $('.mg-tab[data-tab="access"]').on('click', function() {
        setTimeout(loadTokens, 100);
    });
    
    $(document).on('click', '.mg-copy-token', function() {
        var $btn = $(this);
        var url = $btn.data('url');
        var $field = $btn.closest('.mg-token-item').find('.mg-token-url');
        function mgCopied() {
            $btn.text(mgeniusAdmin.i18n.copied).addClass('copied');
            setTimeout(function() { $btn.text(mgeniusAdmin.i18n.copy_link || 'Copy link').removeClass('copied'); }, 2000);
        }
        function mgSelectOnly() {
            // Sans presse-papier (site en HTTP) : le lien est sélectionné.
            if ($field.length) { $field.trigger('focus').trigger('select'); }
            showNotice(mgeniusAdmin.i18n.copy_manual || 'The link is selected: press Ctrl+C (Cmd+C on a Mac) to copy it.', 'warning');
        }
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(url).then(mgCopied, mgSelectOnly);
        } else {
            mgSelectOnly();
        }
    });
    
    $(document).on('focus click', '.mg-token-url', function() { $(this).trigger('select'); });

    $(document).on('click', '.mg-delete-token', function() {
        var token = $(this).data('token');
        var name = $(this).data('name');
        if (!window.mgConfirmGate(this, mgeniusAdmin.i18n.confirm_delete_access.replace('%s', name))) return;
        
        $.ajax({
            url: mgeniusAdmin.ajaxurl,
            type: 'POST',
            data: { action: 'mgenius_delete_token', nonce: mgeniusAdmin.nonce, token: token },
            success: function(response) {
                if (response.success) {
                    showNotice(response.data.message, 'success');
                    loadTokens();
                } else {
                    showNotice(response.data.message, 'error');
                }
            }
        });
    });
    
    // Création de jeton : câblage sur le formulaire inline (l'ancien JS visait une
    // modale-formulaire jamais présente dans le template).
    $('#mg-create-token').on('click', function() {
        var $btn = $(this);
        var name = mgeniusTrim($('#mg-new-token-name').val() || '');
        if (!name) {
            showNotice(mgeniusAdmin.i18n.token_name_required || 'Name is required', 'error');
            $('#mg-new-token-name').trigger('focus');
            return;
        }

        var durationMap = { '3600': '1h', '86400': '24h', '604800': '7d', '2592000': '30d' };
        var seconds = String($('#mg-new-token-duration').val());
        var expiration = durationMap[seconds] || '7d';
        var customDate = '';
        if (seconds === '0') {
            expiration = 'custom';
            customDate = '2099-12-31';
        }

        var originalText = $btn.text();

        $.ajax({
            url: mgeniusAdmin.ajaxurl,
            type: 'POST',
            data: {
                action: 'mgenius_create_token',
                nonce: mgeniusAdmin.nonce,
                name: name,
                expiration: expiration,
                custom_date: customDate
            },
            beforeSend: function() { $btn.prop('disabled', true).text('...'); },
            success: function(response) {
                if (response.success) {
                    $('#mg-new-token-name').val('');
                    // Le lien s'affiche (avant : fenetre inexistante).
                    showNotice((mgeniusAdmin.i18n.token_created || 'Access link created:') + ' ' + response.data.url, 'success');
                    loadTokens();
                } else {
                    showNotice(response.data.message, 'error');
                }
            },
            complete: function() { $btn.prop('disabled', false).text(originalText); }
        });
    });
    
    var $floatToggle = $('#mg-float-toggle');
    var isMaintenanceOn = $('#mg-toggle').is(':checked');
    $floatToggle.toggleClass('is-on', isMaintenanceOn).toggleClass('is-off', !isMaintenanceOn);
    
    // Le clic sur #mg-float-toggle est traité plus haut (appel AJAX complet).
    // Un second gestionnaire ici inversait l'etat une deuxieme fois et
    // declenchait 'change', lancant un appel concurrent : le bouton principal
    // restait alors sur l'ancien etat. Seule la synchronisation est conservee.

    $('#mg-toggle').on('change', function() {
        var isOn = $(this).is(':checked');
        $('#mg-float-toggle').toggleClass('is-on', isOn).toggleClass('is-off', !isOn);
        $('#mg-float-status').text(isOn ? (mgeniusAdmin.i18n.status_on || 'ON') : (mgeniusAdmin.i18n.status_off || 'OFF'));
    });

    // Resynchronisation de l'etat depuis le serveur.
    // Le compte a rebours peut desactiver la maintenance cote serveur : sans
    // cela, l'ecran d'administration reste sur un etat perime jusqu'a ce que
    // l'utilisateur rafraichisse la page a la main.
    // Verrou : une bascule en cours ne doit pas etre ecrasee par une
    // resynchronisation. Sans lui, un focus ou un clic pendant l'appel lisait
    // l'ancien etat serveur et remettait le bouton en arriere — l'utilisateur
    // devait cliquer deux fois.
    window.mgToggleBusy = false;

    function mgSyncState() {
        if (!window.mgeniusAdmin || !mgeniusAdmin.ajaxurl) { return; }
        if (window.mgToggleBusy) { return; }
        $.post(mgeniusAdmin.ajaxurl, {
            action: 'mgenius_get_state',
            nonce: mgeniusAdmin.nonce
        }, function(response) {
            if (!response || !response.success || !response.data) { return; }
            if (window.mgToggleBusy) { return; } // une bascule a démarré entre-temps
            var isOn = !!response.data.enabled;
            // Compte à rebours terminé côté serveur : la case du
            // formulaire est décochée, pour qu'un enregistrement ne le
            // renvoie pas tel quel.
            if (response.data.countdown_enabled === false && $('#mg-countdown-enabled').is(':checked')) {
                var mgT = mgCountdownTargetMs();
                if (mgT && mgT <= Date.now()) {
                    $('#mg-countdown-enabled').prop('checked', false);
                    $('#mg-countdown-options').slideUp();
                }
            }
            var $main = $('#mg-toggle');

            // La barre d'administration est toujours alignée sur le
            // serveur, même quand l'interrupteur de la page l'est déjà.
            if ($main.length && $main.is(':checked') !== isOn) {
                mgApplyState(isOn);
            } else if (typeof window.mgAdminBarSet === 'function') {
                window.mgAdminBarSet(isOn);
            }

            var st = response.data.stats || {};
            if (st.enabled) {
                if ($('#mg-stats-visits-count').length) { $('#mg-stats-visits-count').text(st.visits); }
                if ($('#mg-stats-unique-count').length) { $('#mg-stats-unique-count').text(st.unique); }
            }
        });
    }

    // Au retour de focus sur l'onglet : pas de sondage periodique, donc aucun
    // cout quand la page n'est pas regardee.
    $(window).on('focus', mgSyncState);

    // A l'ouverture d'un accordeon : les compteurs affiches sont a jour au
    // moment ou l'utilisateur les regarde.
    $(document).on('click', '.mg-accordion-header, .mg-bg-toggle', function() {
        setTimeout(mgSyncState, 300);
    });

    (function() {
        var $tooltip = $('<div class="mg-tooltip-box"></div>').appendTo('body');
        
        $(document).on('mouseenter', '[data-tooltip], .mg-info-tooltip', function(e) {
            var $el = $(this);
            var text = $el.attr('data-tooltip');
            
            if (!text || text.length === 0) return;
            
            $tooltip.text(text);
            
            var rect = this.getBoundingClientRect();
            var tooltipWidth = $tooltip.outerWidth();
            var tooltipHeight = $tooltip.outerHeight();
            
            var left = rect.left + (rect.width / 2) - (tooltipWidth / 2);
            var top = rect.top - tooltipHeight - 12;
            
            if (top < 10) {
                top = rect.bottom + 12;
                $tooltip.removeClass('arrow-bottom').addClass('arrow-top');
            } else {
                $tooltip.removeClass('arrow-top').addClass('arrow-bottom');
            }
            
            if (left < 10) {
                left = 10;
            }
            
            if (left + tooltipWidth > window.innerWidth - 10) {
                left = window.innerWidth - tooltipWidth - 10;
            }
            
            $tooltip.css({
                left: left + 'px',
                top: top + 'px'
            }).addClass('visible');
        });
        
        $(document).on('mouseleave', '[data-tooltip], .mg-info-tooltip', function() {
            $tooltip.removeClass('visible');
        });

        // v2.9.174 — infobulles accessibles au clavier et au toucher : focus
        // ou toucher l'affiche, Échap ou un autre toucher la cache. Un « ? »
        // placé dans un libellé ne coche plus la case en passant.
        $(document).on('focus', '.mg-info-tooltip', function() { $(this).trigger('mouseenter'); });
        $(document).on('blur', '.mg-info-tooltip', function() { $tooltip.removeClass('visible'); });
        $(document).on('click', '.mg-info-tooltip', function(e) {
            e.preventDefault();
            e.stopPropagation();
            $(this).trigger('mouseenter');
        });
        $(document).on('click touchstart', function(e) {
            if (!$(e.target).closest('.mg-info-tooltip').length) { $tooltip.removeClass('visible'); }
        });
        $(document).on('keydown', function(e) { if (e.key === 'Escape') { $tooltip.removeClass('visible'); } });

        // v2.9.174 — une infobulle sur chaque réglage : texte fourni par
        // mgeniusAdmin.tips, ajouté au libellé s'il n'en a pas déjà une.
        var mgTips = (window.mgeniusAdmin && mgeniusAdmin.tips) || {};
        Object.keys(mgTips).forEach(function(id) {
            var el = document.getElementById(id);
            if (!el || !mgTips[id]) { return; }
            var $el = $(el);
            var $label = $('label[for="' + id + '"]').first();
            if (!$label.length) { $label = $el.closest('label'); }
            if (!$label.length) { $label = $el.closest('.mg-form-group').find('label').first(); }
            if (!$label.length || $label.find('.mg-info-tooltip').length) { return; }
            $label.append(' ').append($('<span/>', {
                'class': 'mg-info-tooltip',
                'data-tooltip': mgTips[id],
                'tabindex': '0',
                'role': 'button',
                'aria-label': mgTips[id],
                text: '?'
            }));
        });
        // v2.9.175 — infobulle sur chaque titre de section (sélecteur → texte).
        var mgSectionTips = (window.mgeniusAdmin && mgeniusAdmin.section_tips) || {};
        Object.keys(mgSectionTips).forEach(function(sel) {
            var $h = $(sel).first();
            if (!$h.length || !mgSectionTips[sel] || $h.find('.mg-info-tooltip').length) { return; }
            $h.append(' ').append($('<span/>', {
                'class': 'mg-info-tooltip mg-section-tip',
                'data-tooltip': mgSectionTips[sel],
                'tabindex': '0',
                'role': 'button',
                'aria-label': mgSectionTips[sel],
                text: '?'
            }));
        });
        $('.mg-info-tooltip:not([tabindex])').attr({ tabindex: '0', role: 'button' }).each(function() {
            if (!this.getAttribute('aria-label') && this.getAttribute('data-tooltip')) {
                this.setAttribute('aria-label', this.getAttribute('data-tooltip'));
            }
        });
        
        $('.mg-wrapper [title]').each(function() {
            var $el = $(this);
            var title = $el.attr('title');
            if (title && title.length > 0) {
                $el.attr('data-tooltip', title);
                $el.removeAttr('title');
            }
        });
    })();

    



    


    $(document).on('change', '#mg-lottie-enabled', function() {
        if ($(this).is(':checked')) {
            $('#mg-lottie-options').slideDown();
        } else {
            $('#mg-lottie-options').slideUp();
        }
    });

    $(document).on('change', 'input[name="lottie_source"]', function() {
        var source = $(this).val();
        if (source === 'upload') {
            $('#mg-lottie-upload-section').show();
            $('#mg-lottie-url-section').hide();
        } else {
            $('#mg-lottie-upload-section').hide();
            $('#mg-lottie-url-section').show();
        }
    });

    (function() {
        var source = $('input[name="lottie_source"]:checked').val();
        if (source === 'url') {
            $('#mg-lottie-upload-section').hide();
            $('#mg-lottie-url-section').show();
        }
    })();

    $(document).on('input', '#mg-lottie-url-input', function() {
        var url = $(this).val();
        $('#mg-lottie-url').val(url).trigger('change');
        loadLottiePreview(url);
    });

    var $dropzone = $('#mg-lottie-dropzone');
    var $fileInput = $('#mg-lottie-file-input');

    $dropzone.on('click', function(e) {
        if (!$(e.target).is('button')) {
            $fileInput.trigger('click');
        }
    });

    $dropzone.on('dragover dragenter', function(e) {
        e.preventDefault();
        e.stopPropagation();
        $(this).css({
            'border-color': '#667eea',
            'background': '#f0f4ff'
        });
    });

    $dropzone.on('dragleave dragend drop', function(e) {
        e.preventDefault();
        e.stopPropagation();
        $(this).css({
            'border-color': '#ccc',
            'background': '#fafafa'
        });
    });

    $dropzone.on('drop', function(e) {
        e.preventDefault();
        var files = e.originalEvent.dataTransfer.files;
        if (files.length > 0) {
            handleLottieFile(files[0]);
        }
    });

    $fileInput.on('change', function() {
        if (this.files.length > 0) {
            handleLottieFile(this.files[0]);
        }
    });

    function handleLottieFile(file) {
        
        var ext = file.name.split('.').pop().toLowerCase();
        if (ext !== 'json' && ext !== 'lottie') {
            showNotice(mgeniusAdmin.i18n.format_not_supported, 'error');
            return;
        }

        if (file.size > 5 * 1024 * 1024) {
            showNotice(mgeniusAdmin.i18n.file_too_large, 'error');
            return;
        }

        uploadLottieFile(file);
    }

    function uploadLottieFile(file) {
        var formData = new FormData();
        formData.append('action', 'mgenius_upload_lottie');
        formData.append('nonce', mgeniusAdmin.nonce);
        formData.append('lottie_file', file);

        $('#mg-lottie-dropzone-content').hide();
        $('#mg-lottie-upload-progress').show();
        $('#mg-lottie-progress-bar').css('width', '30%');

        $.ajax({
            url: mgeniusAdmin.ajaxurl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            xhr: function() {
                var xhr = new XMLHttpRequest();
                xhr.upload.addEventListener('progress', function(e) {
                    if (e.lengthComputable) {
                        var percent = Math.round((e.loaded / e.total) * 100);
                        $('#mg-lottie-progress-bar').css('width', percent + '%');
                    }
                });
                return xhr;
            },
            success: function(response) {
                if (response.success) {
                    
                    $('#mg-lottie-url').val(response.data.url).trigger('change');
                    $('#mg-lottie-dropzone-content').empty().append(
                        $('<div style="color: #27ae60; font-size: 14px;"></div>').append('✅ ', $('<strong></strong>').text(response.data.filename || '')),
                        $('<p style="color: #666; margin: 10px 0 0 0; font-size: 12px;"></p>').text(mgeniusAdmin.i18n.lottie_replace_hint || 'Drop a new file to replace it')
                    ).show();
                    $('#mg-lottie-upload-progress').hide();
                    $('#mg-lottie-actions').show();
                    
                    loadLottiePreview(response.data.url);
                } else {
                    showNotice(mgeniusAdmin.i18n.error_prefix + ' ' + (response.data.message || mgeniusAdmin.i18n.upload_failed), 'error');
                    resetDropzone();
                }
            },
            error: function(xhr, status, error) {
                showNotice(mgeniusAdmin.i18n.connection_error_retry, 'error');
                resetDropzone();
            }
        });
    }

    function resetDropzone() {
        $('#mg-lottie-dropzone-content').html(
            '<div style="font-size: 40px; margin-bottom: 10px;">📁</div>' +
            '<p style="color: #666; margin: 0; font-size: 14px;">' +
            '<strong>'+mgEsc(mgeniusAdmin.i18n.drag_drop)+'</strong> '+mgEsc(mgeniusAdmin.i18n.your_file_here) +
            '</p>' +
            '<p style="color: #999; margin: 5px 0 0 0; font-size: 12px;">'+mgEsc(mgeniusAdmin.i18n.or_click_select)+'</p>'
        ).show();
        $('#mg-lottie-upload-progress').hide();
        $('#mg-lottie-progress-bar').css('width', '0%');
    }

    $(document).on('click', '#mg-remove-lottie', function() {
        if (!window.mgConfirmGate(this, mgeniusAdmin.i18n.confirm_delete_animation)) return;
        
        $('#mg-lottie-url').val('').trigger('change');
        $('#mg-lottie-actions').hide();
        resetDropzone();
        
        $('#mg-lottie-preview').empty();
        $('#mg-lottie-preview-placeholder').show();
    });

    $(document).on('input', '#mg-lottie-size', function() {
        var val = $(this).val();
        $('#mg-lottie-size-val').text(val + 'px');
        mgLottieApplyTransform();
    });

    // Decalage de l'animation : applique en direct sur l'apercu.
    function mgLottieApplyTransform() {
        var ox = parseInt($('#mg-lottie-offset-x').val(), 10) || 0;
        var oy = parseInt($('#mg-lottie-offset-y').val(), 10) || 0;
        var sz = parseInt($('#mg-lottie-size').val(), 10) || 200;
        var $p = $('#mg-lottie-preview dotlottie-player');
        if ($p.length) {
            $p.css({
                width: sz + 'px',
                height: sz + 'px',
                transform: (ox || oy) ? 'translate(' + ox + 'px,' + oy + 'px)' : ''
            });
        }
    }

    $(document).on('input', '#mg-lottie-offset-x', function() {
        $('#mg-lottie-ox-value').text($(this).val());
        mgLottieApplyTransform();
    });

    $(document).on('input', '#mg-lottie-offset-y', function() {
        $('#mg-lottie-oy-value').text($(this).val());
        mgLottieApplyTransform();
    });

    $(document).on('click', '#mg-lottie-offset-reset', function(e) {
        e.preventDefault();
        $('#mg-lottie-offset-x, #mg-lottie-offset-y').val(0);
        $('#mg-lottie-ox-value, #mg-lottie-oy-value').text('0');
        mgLottieApplyTransform();
        if (typeof mgAutoSave === 'function') { mgAutoSave(); }
    });

    // En arriere-plan l'animation couvre l'ecran : le decalage n'a pas de sens.
    $(document).on('change', '#mg-lottie-position', function() {
        var isBg = $(this).val() === 'background';
        $('#mg-lottie-offset-row, #mg-lottie-offset-note').toggle(!isBg);
    });

    $(document).on('input', '#mg-lottie-speed', function() {
        var val = $(this).val();
        $('#mg-lottie-speed-val').text(val + 'x');
        var player = document.querySelector('#mg-lottie-preview dotlottie-player');
        if (player && player.setSpeed) {
            player.setSpeed(parseFloat(val));
        }
    });

    function loadLottiePreview(url) {
        var $preview = $('#mg-lottie-preview');
        var $placeholder = $('#mg-lottie-preview-placeholder');
        
        
        if (!url || url.trim() === '') {
            $preview.empty();
            $placeholder.show();
            return;
        }
        
        $placeholder.hide();
        
        var previewSize = 150;
        var speed = parseFloat($('#mg-lottie-speed').val()) || 1;
        var loop = $('#mg-lottie-loop').is(':checked');
        var autoplay = $('#mg-lottie-autoplay').is(':checked');
        
        // Element built through the DOM (the address is never parsed as HTML).
        // « light » loads the lottie-web build without expressions: the
        // JavaScript an animation file may contain is never run.
        var player = document.createElement('dotlottie-player');
        player.setAttribute('src', url);
        player.setAttribute('style', 'width: ' + previewSize + 'px; height: ' + previewSize + 'px;');
        player.setAttribute('background', 'transparent');
        player.setAttribute('light', '');
        player.setAttribute('speed', String(speed));
        if (loop) { player.setAttribute('loop', ''); }
        if (autoplay) { player.setAttribute('autoplay', ''); }
        $preview.empty().append(player);
    }

    function renderLottiePreview(url) {
        loadLottiePreview(url);
    }

    (function() {
        if (!document.querySelector('script[src*="dotlottie-player"]')) {
            var playerUrl = (typeof mgeniusAdmin !== 'undefined' && mgeniusAdmin.lottie_player_url) ? mgeniusAdmin.lottie_player_url : '';
            if (playerUrl) {
                var script = document.createElement('script');
                script.src = playerUrl;
                script.type = 'module';
                document.head.appendChild(script);
            }
        }
    })();

    setTimeout(function() {
        var initialLottieUrl = $('#mg-lottie-url').val();
        if (initialLottieUrl && initialLottieUrl.trim() !== '') {
            loadLottiePreview(initialLottieUrl);
        }
    }, 1000);

    $('#mg-lottie-loop, #mg-lottie-autoplay').on('change', function() {
        var url = $('#mg-lottie-url').val();
        if (url) {
            loadLottiePreview(url);
        }
    });

    $('#mg-save-preset').on('click', function() {
        var presetName = $('#mg-preset-name').val().trim();
        if (!presetName) {
            showNotice(mgeniusAdmin.i18n.preset_name_required || 'Please enter a name for the preset.', 'error');
            $('#mg-preset-name').trigger('focus');
            return;
        }

        var $btn = $(this);
        $btn.prop('disabled', true).text(mgeniusAdmin.i18n.saving_preset);

        $.ajax({
            url: mgeniusAdmin.ajaxurl,
            type: 'POST',
            data: {
                action: 'mgenius_save_custom_preset',
                nonce: mgeniusAdmin.nonce,
                preset_name: presetName
            },
            success: function(response) {
                if (response.success) {
                    mgFlash(response.data.message);
                    location.reload();
                } else {
                    showNotice(response.data.message || mgeniusAdmin.i18n.save_error, 'error');
                }
            },
            error: function() {
                showNotice(mgeniusAdmin.i18n.connection_error, 'error');
            },
            complete: function() {
                $btn.prop('disabled', false).text(mgeniusAdmin.i18n.save_preset_btn);
            }
        });
    });

    $(document).on('click', '.mg-preset-apply', function() {
        var $card = $(this).closest('.mg-custom-preset-card');
        var presetId = $card.data('preset-id');
        var presetName = $card.find('div:first').text().trim();

        if (!window.mgConfirmGate(this, mgeniusAdmin.i18n.confirm_apply_preset.replace('%s', presetName))) {
            return;
        }

        var $btn = $(this);
        $btn.prop('disabled', true).text('...');

        $.ajax({
            url: mgeniusAdmin.ajaxurl,
            type: 'POST',
            data: {
                action: 'mgenius_apply_custom_preset',
                nonce: mgeniusAdmin.nonce,
                preset_id: presetId
            },
            success: function(response) {
                if (response.success) {
                    mgFlash(response.data.message);
                    location.reload();
                } else {
                    showNotice(response.data.message || mgeniusAdmin.i18n.error_generic, 'error');
                }
            },
            error: function() {
                showNotice(mgeniusAdmin.i18n.connection_error, 'error');
            },
            complete: function() {
                $btn.prop('disabled', false).text('✓ ' + mgeniusAdmin.i18n.apply);
            }
        });
    });

    $(document).on('click', '.mg-preset-delete', function() {
        var $card = $(this).closest('.mg-custom-preset-card');
        var presetId = $card.data('preset-id');
        var presetName = $card.find('div:first').text().trim();

        if (!window.mgConfirmGate(this, mgeniusAdmin.i18n.confirm_delete_preset.replace('%s', presetName))) {
            return;
        }

        var $btn = $(this);
        $btn.prop('disabled', true);

        $.ajax({
            url: mgeniusAdmin.ajaxurl,
            type: 'POST',
            data: {
                action: 'mgenius_delete_custom_preset',
                nonce: mgeniusAdmin.nonce,
                preset_id: presetId
            },
            success: function(response) {
                if (response.success) {
                    $card.fadeOut(300, function() {
                        $(this).remove();
                        if ($('.mg-custom-preset-card').length === 0) {
                            $('#mg-custom-presets-list').html(
                                '<p class="mg-no-presets" style="color: #666; font-style: italic; padding: 15px; background: #f5f5f5; border-radius: 8px; text-align: center;">' +
                                ''+mgEsc(mgeniusAdmin.i18n.no_custom_presets)+'<br>' +
                                ''+mgEsc(mgeniusAdmin.i18n.configure_design_hint)+'</p>'
                            );
                        }
                    });
                } else {
                    showNotice(response.data.message || mgeniusAdmin.i18n.error_generic, 'error');
                    $btn.prop('disabled', false);
                }
            },
            error: function() {
                showNotice(mgeniusAdmin.i18n.connection_error, 'error');
                $btn.prop('disabled', false);
            }
        });
    });

    $(document).on('click', '.mg-preset-export', function() {
        var $card = $(this).closest('.mg-custom-preset-card');
        var presetId = $card.data('preset-id');
        
        var exportUrl = mgeniusAdmin.ajaxurl + '?action=mgenius_export_custom_preset&nonce=' + mgeniusAdmin.nonce + '&preset_id=' + presetId;
        window.location.href = exportUrl;
    });

    $('#mg-export-all-presets').on('click', function() {
        var exportUrl = mgeniusAdmin.ajaxurl + '?action=mgenius_export_all_presets&nonce=' + mgeniusAdmin.nonce;
        window.location.href = exportUrl;
    });

    $('#mg-import-preset-btn').on('click', function() {
        $('#mg-import-preset-file').trigger('click');
    });

    $('#mg-import-preset-file').on('change', function() {
        var file = this.files[0];
        if (!file) return;

        if (!file.name.endsWith('.json')) {
            showNotice(mgeniusAdmin.i18n.select_json_file_alert, 'error');
            return;
        }

        var formData = new FormData();
        formData.append('action', 'mgenius_import_custom_preset');
        formData.append('nonce', mgeniusAdmin.nonce);
        formData.append('preset_file', file);

        var $btn = $('#mg-import-preset-btn');
        $btn.prop('disabled', true).text(mgeniusAdmin.i18n.importing);

        $.ajax({
            url: mgeniusAdmin.ajaxurl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    mgFlash(response.data.message);
                    location.reload();
                } else {
                    showNotice(response.data.message || mgeniusAdmin.i18n.import_error, 'error');
                }
            },
            error: function() {
                showNotice(mgeniusAdmin.i18n.connection_error, 'error');
            },
            complete: function() {
                $btn.prop('disabled', false).text(mgeniusAdmin.i18n.import_preset_btn);
                $('#mg-import-preset-file').val('');
            }
        });
    });

    
    $(document).on('change', '#mg-video-bg-enabled', function() {
        if ($(this).is(':checked')) {
            $('#mg-video-bg-options').slideDown();
        } else {
            $('#mg-video-bg-options').slideUp();
        }
    });

    $(document).on('input', '#mg-video-bg-opacity', function() {
        $('#mg-video-opacity-val').text($(this).val() + '%');
    });

    $(document).on('input', '#mg-video-bg-url', function() {
        var url = $(this).val().trim();
        var videoInfo = parseVideoUrl(url);
        
        if (videoInfo) {
            $('#mg-video-detected').show();
            if (videoInfo.type === 'youtube') {
                $('#mg-video-type-badge').text('YouTube').css('background', '#ff0000').css('color', '#fff');
            } else {
                $('#mg-video-type-badge').text('Vimeo').css('background', '#1ab7ea').css('color', '#fff');
            }
            $('#mg-video-id').text('ID: ' + videoInfo.id);
            
            loadVideoPreview(videoInfo);
        } else {
            $('#mg-video-detected').hide();
            $('#mg-video-preview-container').hide();
        }
    });

    function parseVideoUrl(url) {
        if (!url) return null;
        
        var ytRegex = /(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/;
        var ytMatch = url.match(ytRegex);
        if (ytMatch) {
            return { type: 'youtube', id: ytMatch[1] };
        }
        
        var vimeoRegex = /(?:vimeo\.com\/)(\d+)/;
        var vimeoMatch = url.match(vimeoRegex);
        if (vimeoMatch) {
            return { type: 'vimeo', id: vimeoMatch[1] };
        }
        
        return null;
    }

    function loadVideoPreview(videoInfo) {
        var $container = $('#mg-video-preview-container');
        var $preview = $('#mg-video-preview');
        
        $container.show();
        
        if (videoInfo.type === 'youtube') {
            $preview.html('<iframe src="https://www.youtube.com/embed/' + videoInfo.id + '?autoplay=0&mute=1" style="width:100%;height:100%;border:none;" allowfullscreen></iframe>');
        } else if (videoInfo.type === 'vimeo') {
            $preview.html('<iframe src="https://player.vimeo.com/video/' + videoInfo.id + '?autoplay=0&muted=1" style="width:100%;height:100%;border:none;" allowfullscreen></iframe>');
        }
    }

    var initialVideoUrl = $('#mg-video-bg-url').val();
    if (initialVideoUrl) {
        var videoInfo = parseVideoUrl(initialVideoUrl);
        if (videoInfo) {
            $('#mg-video-detected').show();
            if (videoInfo.type === 'youtube') {
                $('#mg-video-type-badge').text('YouTube').css('background', '#ff0000').css('color', '#fff');
            } else {
                $('#mg-video-type-badge').text('Vimeo').css('background', '#1ab7ea').css('color', '#fff');
            }
            $('#mg-video-id').text('ID: ' + videoInfo.id);
            loadVideoPreview(videoInfo);
        }
    }

    
    $(document).on('change', '#mg-parallax-enabled', function() {
        if ($(this).is(':checked')) {
            $('#mg-parallax-options').slideDown();
        } else {
            $('#mg-parallax-options').slideUp();
        }
    });

    $(document).on('input', '#mg-parallax-intensity', function() {
        $('#mg-parallax-intensity-val').text($(this).val() + '%');
    });

    
    $(document).on('change', '#mg-stats-enabled', function() {
    });

    // v2.9.181 — rouvrir l'assistant de configuration (rien n'est modifié avant sa dernière étape).
    $(document).on('click', '#mg-wizard-relaunch', function() {
        if (!window.mgConfirmGate(this, mgeniusAdmin.i18n.wizard_relaunch_confirm)) {
            return;
        }
        var $btn = $(this).prop('disabled', true);
        $.post(mgeniusAdmin.ajaxurl, { action: 'mgenius_wizard_reset', nonce: mgeniusAdmin.nonce })
            .done(function(response) {
                if (response && response.success) {
                    window.location.reload();
                } else {
                    showNotice((response && response.data && response.data.message) || mgeniusAdmin.i18n.error_generic, 'error');
                    $btn.prop('disabled', false);
                }
            })
            .fail(function() {
                showNotice(mgeniusAdmin.i18n.connection_error, 'error');
                $btn.prop('disabled', false);
            });
    });

    $(document).on('click', '#mg-reset-stats', function() {
        if (!window.mgConfirmGate(this, mgeniusAdmin.i18n.confirm_reset_stats)) {
            return;
        }
        
        var $btn = $(this);
        $btn.prop('disabled', true).text(mgeniusAdmin.i18n.resetting_stats);
        
        $.ajax({
            url: mgeniusAdmin.ajaxurl,
            type: 'POST',
            data: {
                action: 'mgenius_reset_stats',
                nonce: mgeniusAdmin.nonce
            },
            success: function(response) {
                if (response.success) {
                    $('#mg-stats-visits-count').text('0');
                    $('#mg-stats-unique-count').text('0');
                    showNotice(response.data.message, 'success');
                } else {
                    showNotice(response.data.message || mgeniusAdmin.i18n.error_generic, 'error');
                }
            },
            error: function() {
                showNotice(mgeniusAdmin.i18n.connection_error, 'error');
            },
            complete: function() {
                $btn.prop('disabled', false).text(mgeniusAdmin.i18n.reset_stats_btn);
            }
        });
    });

    
    $(document).on('change', '#mg-schedule-enabled', function() {
        if ($(this).is(':checked')) {
            $('#mg-schedule-options').slideDown();
        } else {
            $('#mg-schedule-options').slideUp();
        }
    });

    $(document).on('change', '#mg-schedule-start-date, #mg-schedule-start-time, #mg-schedule-end-date, #mg-schedule-end-time', function() {
        updateScheduleStatus();
    });

    function updateScheduleStatus() {
        var startDate = $('#mg-schedule-start-date').val();
        var startTime = $('#mg-schedule-start-time').val();
        var endDate = $('#mg-schedule-end-date').val();
        var endTime = $('#mg-schedule-end-time').val();
        
        if (startDate && endDate) {
            var $status = $('#mg-schedule-status');
            $status.html(
                '<p style="margin: 0; font-size: 13px; color: #2e7d32;">' +
                '<strong>📊 '+mgEsc(mgeniusAdmin.i18n.schedule_configured)+'</strong><br>' +
                '🟢 '+mgEsc(mgeniusAdmin.i18n.start_label)+' ' + mgEsc(formatDate(startDate)) + ' '+mgEsc(mgeniusAdmin.i18n.at)+' ' + mgEsc(startTime || '00:00') + '<br>' +
                '🔴 '+mgEsc(mgeniusAdmin.i18n.end_label)+' ' + mgEsc(formatDate(endDate)) + ' '+mgEsc(mgeniusAdmin.i18n.at)+' ' + mgEsc(endTime || '00:00') + '<br>' +
                '<em>💾 ' + $('<span>').text(mgeniusAdmin.i18n.save_to_activate || 'Changes are saved automatically').html() + '</em></p>'
            );
        }
    }

    function formatDate(dateStr) {
        if (!dateStr) return '';
        var parts = dateStr.split('-');
        return parts[2] + '/' + parts[1] + '/' + parts[0];
    }

    
    $(document).on('click', '#mg-export-all-settings', function() {
        var $btn = $(this);
        $btn.prop('disabled', true).html(mgeniusAdmin.i18n.exporting);
        
        $.ajax({
            url: mgeniusAdmin.ajaxurl,
            type: 'POST',
            data: {
                action: 'mgenius_export_all_settings',
                nonce: mgeniusAdmin.nonce
            },
            success: function(response) {
                if (response.success) {
                    var dataStr = JSON.stringify(response.data.data, null, 2);
                    var blob = new Blob([dataStr], {type: 'application/json'});
                    var url = URL.createObjectURL(blob);
                    var a = document.createElement('a');
                    a.href = url;
                    a.download = response.data.filename;
                    document.body.appendChild(a);
                    a.click();
                    document.body.removeChild(a);
                    URL.revokeObjectURL(url);
                    
                    showNotice(mgeniusAdmin.i18n.config_exported, 'success');
                } else {
                    showNotice(response.data.message || mgeniusAdmin.i18n.export_error, 'error');
                }
            },
            error: function() {
                showNotice(mgeniusAdmin.i18n.connection_error, 'error');
            },
            complete: function() {
                $btn.prop('disabled', false).html(mgeniusAdmin.i18n.download_backup_btn);
            }
        });
    });
    
    $(document).on('click', '#mg-import-all-settings', function() {
        $('#mg-import-settings-file').trigger('click');
    });
    
    $(document).on('change', '#mg-import-settings-file', function() {
        var file = this.files[0];
        if (!file) return;
        
        if (!file.name.endsWith('.json')) {
            showNotice(mgeniusAdmin.i18n.select_json_file, 'error');
            return;
        }
        
        var mgImportInput = this;
        if (!window.mgConfirmGate(this, mgeniusAdmin.i18n.confirm_import_settings, 'change', function() { $(mgImportInput).val(''); })) {
            return;
        }
        
        var $btn = $('#mg-import-all-settings');
        $btn.prop('disabled', true).text('⏳ ' + (mgeniusAdmin.i18n.importing || 'Importing...'));
        
        var formData = new FormData();
        formData.append('action', 'mgenius_import_all_settings');
        formData.append('nonce', mgeniusAdmin.nonce);
        formData.append('config_file', file);
        
        $.ajax({
            url: mgeniusAdmin.ajaxurl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    showNotice(response.data.message, 'success');
                    setTimeout(function() {
                        location.reload();
                    }, 2000);
                } else {
                    showNotice(response.data.message || mgeniusAdmin.i18n.import_error, 'error');
                }
            },
            error: function() {
                showNotice(mgeniusAdmin.i18n.connection_error, 'error');
            },
            complete: function() {
                $btn.prop('disabled', false).html(mgeniusAdmin.i18n.upload_backup_btn);
                $('#mg-import-settings-file').val('');
            }
        });
    });

});

jQuery(document).ready(function($) {
    'use strict';
    
    $(document).ready(function() {
        function mgScrollToSection($el) {
            if (!$el || !$el.length) { return; }
            // Attendre la fin de l'animation slideDown avant de mesurer la position
            setTimeout(function() {
                var adminBar = $('#wpadminbar').length ? $('#wpadminbar').outerHeight() : 0;
                var offset   = adminBar + 16;
                var top      = $el.offset().top - offset;
                $('html, body').animate({ scrollTop: top }, 300);
            }, 260);
        }
        window.mgScrollToSection = mgScrollToSection;

        $(document).on('click', '.mg-bg-toggle', function(e) {
            e.preventDefault();
            e.stopPropagation();
            var $u    = $('#mg-bg-unified');
            var $host = $('#mg-bg-host');
            var $btn  = $(this);

            if ($host.is(':animated')) { return; }

            var willOpen = !$u.hasClass('is-open');

            if (willOpen) {
                // accordéon exclusif : fermer les autres sections du même card
                var $card = $u.closest('.mg-card');
                $u.addClass('is-open');
                $host.stop(true, true).slideDown(250);
                $btn.attr('aria-expanded', 'true');
                mgScrollToSection($u);
            } else {
                $u.removeClass('is-open');
                $host.stop(true, true).slideUp(250);
                $btn.attr('aria-expanded', 'false');
            }
        });

        $(document).on('click', '.mg-accordion-header', function(e) {
            e.preventDefault();
            var $accordion = $(this).closest('.mg-accordion');
            var $body = $accordion.find('.mg-accordion-body');
            var $card = $accordion.closest('.mg-card');

            if ($body.is(':animated')) { return; }

            if ($accordion.hasClass('is-open')) {
                $accordion.removeClass('is-open');
                $body.stop(true, true).slideUp(250);
            } else {
                // v2.9.174 — ouvrir une section ne referme plus les autres.
                $accordion.addClass('is-open');
                $body.stop(true, true).slideDown(250);
                mgScrollToSection($accordion);
            }
        });

        $(document).on('change', '.mg-mode-option input[type="radio"]', function() {
            $('.mg-mode-option').removeClass('is-active');
            $(this).closest('.mg-mode-option').addClass('is-active');
            var isCS   = $(this).val() === 'coming_soon';
            $('#mg-health-panel').hide(); // v2.9.175 — résultat de l'autre mode
            // v2.9.175 — le titre par défaut suit le mode ; un titre écrit à la
            // main n'est jamais touché, une note invite à le relire.
            var $mgTitle = $('#mg-title');
            if ($mgTitle.length && mgeniusAdmin.i18n.title_default_mt) {
                var mgT = mgeniusTrim($mgTitle.val());
                var mgDefs = [mgeniusAdmin.i18n.title_default_mt, mgeniusAdmin.i18n.title_default_cs];
                if (mgT === '' || mgDefs.indexOf(mgT) !== -1) {
                    var mgNew = isCS ? mgeniusAdmin.i18n.title_default_cs : mgeniusAdmin.i18n.title_default_mt;
                    if (mgNew !== mgT) { $mgTitle.val(mgNew).trigger('input').trigger('change'); }
                    $('.mg-title-mode-note').prop('hidden', true);
                } else {
                    $('.mg-title-mode-note').prop('hidden', false);
                }
            }
            var isOn   = $('#mg-toggle').is(':checked');
            var $badge = $('#mg-status-badge');
            if (isOn) {
                $badge.text(isCS ? (mgeniusAdmin.i18n.coming_soon_label || 'COMING SOON') : (mgeniusAdmin.i18n.status_on || 'ON'))
                      .removeClass('coming-soon');
                if (isCS) { $badge.addClass('coming-soon'); }
            }
            $('#mg-mode-label').text(isCS ? (mgeniusAdmin.i18n.coming_soon_mode || 'COMING SOON MODE') : (mgeniusAdmin.i18n.maintenance_mode || 'MAINTENANCE MODE'));
            // Enregistrement : déjà programmé par la sauvegarde automatique
            // (input[name="page_mode"]). mgAutoSave() n'existe pas dans ce bloc :
            // l'appel direct levait « ReferenceError: mgAutoSave is not defined ».
        });

        $(document).on('click', '.mg-btn-expand-all', function(e) {
            e.preventDefault();
            var $card = $(this).closest('.mg-card');
            $card.find('.mg-accordion').each(function() {
                if (!$(this).hasClass('is-open')) {
                    $(this).addClass('is-open');
                    $(this).find('.mg-accordion-body').slideDown(250);
                }
            });
            var $bgU = $card.find('#mg-bg-unified');
            if ($bgU.length && !$bgU.hasClass('is-open')) { $bgU.addClass('is-open'); $bgU.find('#mg-bg-host').slideDown(250); }
        });
        
        $(document).on('click', '.mg-btn-collapse-all', function(e) {
            e.preventDefault();
            var $card = $(this).closest('.mg-card');
            $card.find('.mg-accordion').each(function() {
                if ($(this).hasClass('is-open')) {
                    $(this).removeClass('is-open');
                    $(this).find('.mg-accordion-body').slideUp(250);
                }
            });
            var $bgU = $card.find('#mg-bg-unified');
            if ($bgU.length && $bgU.hasClass('is-open')) { $bgU.removeClass('is-open'); $bgU.find('#mg-bg-host').slideUp(250); }
        });
        

        var badgeMapping = {
            'mg-notification-enabled': 'notification_enabled',
            'mg-turnstile-enabled': 'turnstile_enabled',
            'mg-countdown-enabled': 'countdown_enabled',
            'mg-rgpd-mode': 'rgpd_mode',
            'mg-animation-enabled': 'animation_enabled',
            'mg-lottie-enabled': 'lottie_enabled',
            'mg-video-bg-enabled': 'video_bg_enabled',
            'mg-parallax-enabled': 'parallax_enabled',
            'mg-stats-enabled': 'stats_enabled',
            'mg-sidebar-enabled': 'sidebar_enabled',
            'mg-schedule-enabled': 'schedule_enabled',
            'mg-seo-503': 'seo_503_enabled',
            'mg-show-powered-by': 'show_powered_by'
        };

        function updateAccordionBadge($checkbox) {
            var $accordion = $checkbox.closest('.mg-accordion');
            var $badge = $accordion.find('.mg-accordion-badge');
            var isChecked = $checkbox.is(':checked');

            if (isChecked) {
                $badge.removeClass('mg-badge-default').addClass('mg-badge-ok').html('✓');
            } else {
                $badge.removeClass('mg-badge-ok').addClass('mg-badge-default').html('○');
            }
        }

        $(document).on('change', '.mg-accordion input[type="checkbox"]', function() {
            updateAccordionBadge($(this));
        });

        $(document).on('click', '#mg-upload-logo, #mg-remove-logo', function() {
            setTimeout(function() {
                var $logoAccordion = $('#mg-logo-url').closest('.mg-accordion');
                var $badge = $logoAccordion.find('.mg-accordion-badge');
                var hasLogo = $('#mg-logo-url').val() !== '';
                
                if (hasLogo) {
                    $badge.removeClass('mg-badge-default').addClass('mg-badge-ok').html('✓');
                } else {
                    $badge.removeClass('mg-badge-ok').addClass('mg-badge-default').html('○');
                }
            }, 500);
        });


    });
    
});

jQuery(document).ready(function($) {
    var $dur = $('#mg-visitor-duration');
    if (!$dur.length) { return; }
    function mgToggleVadCustom() {
        $('.mg-vad-custom').toggle($dur.val() === 'custom');
    }
    $dur.on('change', mgToggleVadCustom);
    mgToggleVadCustom();
});

/* =========================================================
 * Arrière-plan unifié + Recherche réglages
 * ========================================================= */
jQuery(document).ready(function($) {
    'use strict';

    /* ---- Arrière-plan unifié (sélecteur de type) ---- */
    var $host = $('#mg-bg-host');
    if ($host.length) {
        var bgOrder = ['preset', 'gradient', 'image', 'video', 'animation'];
        // Regrouper les panneaux background sous le sélecteur, dans l'ordre.
        $.each(bgOrder, function(i, type) {
            $('.mg-bg-panel[data-bg-type="' + type + '"]').appendTo($host);
        });

        function mgBgShow(type) {
            var $mgSeg = $('.mg-bg-seg[data-bg-type="' + type + '"]');
            // v2.9.176 — « My presets » est en mode Expert : en Simple, retour au dégradé.
            if (!$mgSeg.length || ($mgSeg.is('[data-mg-level="advanced"]') && $('.mg-wrapper').hasClass('mg-mode-simple'))) { type = 'gradient'; }
            $('.mg-bg-seg').removeClass('is-active');
            $('.mg-bg-seg[data-bg-type="' + type + '"]').addClass('is-active');
            $host.find('.mg-bg-panel').hide();
            var $sel = $host.find('.mg-bg-panel[data-bg-type="' + type + '"]').show();
            $sel.addClass('is-open').find('.mg-accordion-body').show();
            try { localStorage.setItem('mgenius_bg_type', type); } catch (e) {}
        }
        window.mgBgRestore = function() {
            var mgSavedBg = 'gradient';
            try { mgSavedBg = localStorage.getItem('mgenius_bg_type') || 'gradient'; } catch (e) {}
            mgBgShow(mgSavedBg);
        };

        $(document).on('click', '.mg-bg-seg', function() {
            mgBgShow($(this).attr('data-bg-type'));
            // Choisir un type d'arriere-plan doit ouvrir la section : cliquer un
            // onglet sans rien voir s'ouvrir donnait l'impression d'un bouton mort.
            var $u = $('#mg-bg-unified');
            if ($u.length && !$u.hasClass('is-open')) {
                $u.find('.mg-bg-toggle').trigger('click');
            }
        });

        window.mgBgRestore();
    }

    /* ---- Recherche réglages (filtre transversal) ---- */
    var $search = $('#mg-settings-search');
    if ($search.length) {
        var $clear = $('#mg-settings-search-clear');
        var $count = $('#mg-search-count');
        var $items = $('.mg-content .mg-form-group, .mg-content .mg-accordion');

        function mgNorm(s) {
            return (s || '').toString().toLowerCase()
                .normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        }

        function mgSearchReset() {
            $('.mg-expert-badge').remove();
            $items.removeClass('mg-search-hit').css('display', '');
            $('.mg-tab-content').css('display', '');
            $clear.prop('hidden', true);
            $count.text('');
            $('body').removeClass('mg-searching');
            // resync de l'état déplié/replié des accordéons
            $('.mg-accordion').each(function() {
                var $a = $(this);
                $a.children('.mg-accordion-body').toggle($a.hasClass('is-open'));
            });
            var saved = window.mgTabGet ? window.mgTabGet() : '';
            var $btn = saved ? $('.mg-tab[data-tab="' + saved + '"]') : $();
            if (!$btn.length) { $btn = $('.mg-tab').first(); }
            if (window.mgShowTab) { window.mgShowTab($btn); }
            if (window.mgBgRestore) { window.mgBgRestore(); }
        }

        function mgSearch(raw) {
            var q = mgNorm(raw.trim());
            if (!q) { mgSearchReset(); return; }
            $('body').addClass('mg-searching');
            $('.mg-tab').removeClass('active');
            $('.mg-tab-content').show();
            $items.each(function() {
                var $it = $(this);
                var match = mgNorm($it.text()).indexOf(q) !== -1;
                $it.toggleClass('mg-search-hit', match);
                $it.toggle(match);
                if (match) {
                    $it.closest('.mg-accordion').addClass('is-open')
                       .find('.mg-accordion-body').show();
                }
            });
            $('.mg-tab-content').each(function() {
                $(this).toggle($(this).find('.mg-search-hit').length > 0);
            });
            // Résultats comptés parmi les éléments visibles (évite de compter un accordéon + ses champs internes en double,
            // et les panneaux d'arrière-plan masqués).
            var hits = $items.filter('.mg-search-hit:visible').filter(function() {
                return $(this).parents('.mg-search-hit').length === 0;
            }).length;
            // v2.9.174 — en mode Simple, un résultat Expert est montré avec un
            // badge, au lieu d'être caché (« No setting found » trompeur).
            $('.mg-expert-badge').remove();
            if ($('.mg-wrapper').hasClass('mg-mode-simple')) {
                var expertLabel = (mgeniusAdmin.i18n && mgeniusAdmin.i18n.expert_badge) || 'Expert';
                $('.mg-accordion[data-mg-level="advanced"].mg-search-hit, #tab-seo .mg-accordion.mg-search-hit').each(function() {
                    $(this).children('.mg-accordion-header').find('.mg-accordion-title').first()
                        .append($('<span class="mg-expert-badge"></span>').text(expertLabel));
                });
            }
            $clear.prop('hidden', false);
            $count.text(hits ? String(hits) : ($count.attr('data-empty') || '0'));
        }

        var mgT;
        $search.on('input', function() {
            var v = this.value;
            clearTimeout(mgT);
            mgT = setTimeout(function() { mgSearch(v); }, 120);
        });
        $clear.on('click', function() {
            $search.val(''); mgSearchReset(); $search.trigger('focus');
        });
        $search.on('keydown', function(e) {
            if (e.key === 'Escape') { $search.val(''); mgSearchReset(); }
        });
    }
});

/* ============================================================
   DIAGNOSTIC — scan, rendu, test courriel, bandeau
   ============================================================ */
jQuery(document).ready(function($) {
    'use strict';

    var $runBtn = $('#mg-diag-run');
    if (!$runBtn.length) { return; } // Pas sur la page MG

    var mgDiagI18n = {
        running: $runBtn.attr('data-running-label') || '⏳ ...',
        runLabel: $runBtn.html()
    };

    // ---- Rendu d'un item (mêmes classes que le rendu serveur) ----
    function mgDiagRenderItem(id, check) {
        var $item = $('<div/>', { 'class': 'mg-diag-item mg-diag-' + check.status, 'data-check': id });
        $item.append($('<span/>', { 'class': 'mg-diag-status', 'aria-hidden': 'true' }));
        var $body = $('<div/>', { 'class': 'mg-diag-body' });
        var $label = $('<strong/>', { 'class': 'mg-diag-label', text: check.label });
        if (check.tooltip) {
            $label.append(' ').append($('<span/>', { 'class': 'mg-info-tooltip', 'data-tooltip': check.tooltip, text: '?' }));
        }
        $body.append($label);
        $body.append($('<p/>', { 'class': 'mg-diag-detail', text: check.detail }));
        if (check.fix) {
            $body.append($('<p/>', { 'class': 'mg-diag-fix', text: '💡 ' + check.fix }));
        }
        $item.append($body);
        return $item;
    }

    // ---- Lancer l'analyse ----
    $runBtn.on('click', function() {
        $runBtn.prop('disabled', true).text(mgDiagI18n.running);

        $.post(mgeniusAdmin.ajaxurl, {
            action: 'mgenius_run_diagnostic',
            nonce: mgeniusAdmin.nonce
        }, function(response) {
            $runBtn.prop('disabled', false).html(mgDiagI18n.runLabel);
            if (!response || !response.success) {
                var msg = (response && response.data && response.data.message) ? response.data.message : (mgeniusAdmin.i18n.error_generic || 'Error');
                $('#mg-diag-last').text(msg);
                return;
            }
            var results = response.data.results;
            $('#mg-diag-lang-note').remove(); // v2.9.181 — résultat neuf, dans la langue de l'utilisateur
            var $container = $('#mg-diag-results').empty();
            $.each(results.checks, function(id, check) {
                $container.append(mgDiagRenderItem(id, check));
            });
            $('#mg-diag-last').text(response.data.date_human ? response.data.date_human : '');
            // Recharge pour rafraîchir pastille onglet + badges sections + bandeau (rendu PHP).
            setTimeout(function() { location.reload(); }, 1500);
        }).fail(function() {
            $runBtn.prop('disabled', false).html(mgDiagI18n.runLabel);
        });
    });

    // ---- Test courriel ----
    $('#mg-diag-email-send').on('click', function() {
        var $btn = $(this);
        var $result = $('#mg-diag-email-result');
        $btn.prop('disabled', true);
        $result.removeClass('mg-diag-email-ok mg-diag-email-err').text('...');

        $.post(mgeniusAdmin.ajaxurl, {
            action: 'mgenius_diag_send_test_email',
            nonce: mgeniusAdmin.nonce,
            email: $('#mg-diag-email-to').val()
        }, function(response) {
            $btn.prop('disabled', false);
            if (response && response.success) {
                $result.addClass('mg-diag-email-ok').text(response.data.message);
            } else {
                var msg = (response && response.data && response.data.message) ? response.data.message : (mgeniusAdmin.i18n.error_generic || 'Error');
                $result.addClass('mg-diag-email-err').text(msg);
            }
        }).fail(function() {
            $btn.prop('disabled', false);
            $result.addClass('mg-diag-email-err').text(mgeniusAdmin.i18n.error_generic || 'Error');
        });
    });

    // ---- Badge section / bandeau → naviguer vers l'onglet Diagnostic ----
    function mgDiagGoto(checkId) {
        $('.mg-tab[data-tab="diagnostic"]').trigger('click');
        if (checkId) {
            var $target = $('.mg-diag-item[data-check="' + checkId + '"]');
            if ($target.length) {
                $target[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
                $target.addClass('mg-diag-highlight');
                setTimeout(function() { $target.removeClass('mg-diag-highlight'); }, 2500);
            }
        }
    }

    $(document).on('keydown', '.mg-diag-badge[role="button"]', function(e) {
        if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); $(this).trigger('click'); }
    });

    $(document).on('click', '.mg-diag-badge', function(e) {
        e.preventDefault();
        e.stopPropagation(); // Ne pas ouvrir/fermer l'accordéon parent.
        mgDiagGoto($(this).attr('data-diag-goto'));
    });

    $('#mg-diag-banner-view').on('click', function() {
        mgDiagGoto($('#mg-diag-banner').attr('data-check'));
    });

    // ---- Fermer le bandeau (persisté 24 h côté serveur) ----
    $('#mg-diag-banner-close').on('click', function() {
        var checkId = $('#mg-diag-banner').attr('data-check');
        $('#mg-diag-banner').slideUp(200);
        $.post(mgeniusAdmin.ajaxurl, {
            action: 'mgenius_diag_dismiss_banner',
            nonce: mgeniusAdmin.nonce,
            check_id: checkId
        });
    });
});

/* ═══ Assistance guidée : wizard 4 étapes ═══ */
jQuery(function($) {
    var $overlay = $('#mg-support-overlay');
    if (!$overlay.length) { return; }
    // La fenêtre est rendue dans l'onglet Diagnostic, masqué quand on vient de
    // l'onglet Support : rattachée à <body>, elle est visible depuis tout onglet.
    $overlay.appendTo(document.body);
    var data = { problem_type: '', label: '' };

    function show(step) {
        $overlay.find('.mg-support-step').hide();
        $overlay.find('.mg-support-step[data-step="' + step + '"]').show();
        var pct = (step === 'done') ? 100 : (parseInt(step, 10) * 25);
        $('#mg-support-progress').css('width', pct + '%');
        $overlay.find('.mg-support-step[data-step="' + step + '"]').find('textarea, input, button').first().trigger('focus');
    }
    function refreshDiagnostic() {
        // Le rapport ne vaut que si le diagnostic est frais : on relance en arriere-plan
        // des l'ouverture. L'utilisateur choisit son type de probleme pendant ce temps,
        // donc l'attente est invisible.
        var $note = $('.mg-support-report-note');
        $note.attr('data-refreshing', '1');
        // skip_email : aucun courriel de test n'est envoyé par ce rafraîchissement.
        $.post(ajaxurl, { action: 'mgenius_run_diagnostic', nonce: mgeniusAdmin.nonce, skip_email: 1 })
            .always(function() { $note.removeAttr('data-refreshing'); });
    }
    function openModal() { $overlay.css('display', 'flex'); show(1); refreshDiagnostic(); }
    function closeModal() { $overlay.hide(); }

    $('#mg-support-open').on('click', openModal);
    $('#mg-support-close').on('click', closeModal);
    $(document).on('keydown', function(e) { if (e.key === 'Escape' && $overlay.is(':visible')) { closeModal(); } });
    $overlay.on('click', function(e) { if (e.target === this) { closeModal(); } });

    $('.mg-support-choice').on('click', function() {
        $('.mg-support-choice').removeClass('is-selected');
        $(this).addClass('is-selected');
        data.problem_type = $(this).data('value');
        data.label = mgeniusTrim($(this).text());
        show(2);
    });

    $overlay.on('click', '.mg-support-next', function() {
        var step = parseInt($(this).closest('.mg-support-step').data('step'), 10);
        if (step === 2 && mgeniusTrim($('#mg-support-desc').val()).length < 10) {
            $('#mg-support-desc').css('border-color', '#dc2626').trigger('focus');
            return;
        }
        if (step === 3) {
            var mail = mgeniusTrim($('#mg-support-email').val());
            if (!mail || mail.indexOf('@') === -1) {
                $('#mg-support-email').css('border-color', '#dc2626').trigger('focus');
                return;
            }
            // Saisies inserees comme texte, jamais comme HTML.
            $('#mg-support-summary').empty().append(
                $('<strong></strong>').text(data.label), '<br>',
                document.createTextNode($('#mg-support-email').val()), '<br>',
                document.createTextNode($('#mg-support-url').val()), '<br>',
                document.createTextNode('📋 ' + ($('#mg-support-report-preview').data('label') || 'Technical report attached'))
            );
        }
        show(step + 1);
    });

    $overlay.on('click', '.mg-support-back', function() {
        show(parseInt($(this).closest('.mg-support-step').data('step'), 10) - 1);
    });

    $('#mg-support-preview').on('click', function() {
        var $pre = $('#mg-support-report-preview');
        if ($pre.is(':visible')) { $pre.hide(); return; }
        $pre.text('…').show();
        $.post(ajaxurl, { action: 'mgenius_get_support_report', nonce: mgeniusAdmin.nonce }, function(r) {
            $pre.text(r.success ? r.data.report : (mgeniusAdmin.i18n.error_generic || 'Error'));
        });
    });

    $('#mg-support-send').on('click', function() {
        if (!$('#mg-support-consent').is(':checked')) {
            $('.mg-support-consent').css('color', '#dc2626');
            return;
        }
        var $btn = $(this).prop('disabled', true);
        $.post(ajaxurl, {
            action: 'mgenius_send_support',
            nonce: mgeniusAdmin.nonce,
            problem_type: data.problem_type,
            description: $('#mg-support-desc').val(),
            since: $('#mg-support-since').val(),
            steps: $('#mg-support-steps').val(),
            email: $('#mg-support-email').val(),
            url: $('#mg-support-url').val(),
            consent: $('#mg-support-consent').is(':checked') ? 1 : 0
        }, function(r) {
            $btn.prop('disabled', false);
            // Reponse du serveur inseree comme texte ; lien de
            // ticket accepte seulement en https.
            var $result = $('#mg-support-result').empty();
            var rd = (r && r.data) ? r.data : {};
            if (r && r.success) {
                $result.append($('<div class="mg-support-result-ok"></div>').text('✅ ' + (rd.message || '')));
            } else {
                $result.append($('<div class="mg-support-result-fail"></div>').text('⚠️ ' + (rd.message || mgeniusAdmin.i18n.error_generic || 'Error')));
                if (rd.report) {
                    $result.append($('<textarea readonly rows="8" id="mg-support-fallback"></textarea>').val(rd.report));
                    var $nav = $('<div class="mg-support-nav"></div>');
                    $nav.append($('<button type="button" class="mg-btn mg-btn-secondary" id="mg-support-copy"></button>').text(mgeniusAdmin.i18n.copy_report || 'Copy report'));
                    if (rd.ticket_url && /^https:\/\//i.test(rd.ticket_url)) {
                        $nav.append($('<a class="mg-btn mg-btn-primary" target="_blank" rel="noopener"></a>').attr('href', rd.ticket_url).text(mgeniusAdmin.i18n.open_ticket || 'Open a ticket'));
                    }
                    $result.append($nav);
                }
            }
            show('done');
        });
    });

    $overlay.on('click', '#mg-support-copy', function() {
        var el = document.getElementById('mg-support-fallback');
        el.select();
        document.execCommand('copy');
        $(this).text('✓');
    });
});

/* « Add my IP » : ajoute l'IP courante à la liste blanche, sans doublon. */
jQuery(function ($) {
    $(document).on('click', '#mg-add-current-ip', function (e) {
        e.preventDefault();
        var ip = mgeniusTrim($('#mg-current-ip').text());
        if (!ip) { return; }
        var $field = $('#mg-whitelist-ips');
        var lines = $.map(($field.val() || '').split(/\r?\n/), function (l) {
            l = mgeniusTrim(l);
            return l ? l : null;
        });
        if ($.inArray(ip, lines) === -1) {
            lines.push(ip);
            $field.val(lines.join('\n')).trigger('input').trigger('change');
        }
        $field.trigger('focus');
    });
});

/* Onglet Support : bouton « Open the Diagnostic ». */
jQuery(function ($) {
    $(document).on('click', '.mg-goto-diagnostic', function (e) {
        e.preventDefault();
        $('.mg-tab[data-tab="diagnostic"]').trigger('click');
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });
});

/* Assistant de configuration : bordure des champs au focus et effet de survol
   du bouton de lancement (anciens attributs onfocus, onblur, onmouseover et
   onmouseout du gabarit). */
(function() {
    ['mg-wiz-title', 'mg-wiz-message', 'mg-wiz-password'].forEach(function(id) {
        var field = document.getElementById(id);
        if (!field) { return; }
        field.addEventListener('focus', function() { this.style.borderColor = '#667eea'; });
        field.addEventListener('blur', function() { this.style.borderColor = '#e0e0e0'; });
    });
    var launch = document.getElementById('mg-wiz-activate');
    if (launch) {
        launch.addEventListener('mouseover', function() { this.style.transform = 'translateY(-2px)'; });
        launch.addEventListener('mouseout', function() { this.style.transform = 'none'; });
    }
})();

/* ═══ Base de connaissances : recherche instantanée dans la page ═══ */
(function() {
    var input = document.getElementById('mg-kb-search');
    var kb = document.getElementById('mg-kb');
    if (!input || !kb) { return; }
    var items = Array.prototype.slice.call(kb.querySelectorAll('.mg-kb-item'));
    var cats = Array.prototype.slice.call(kb.querySelectorAll('.mg-kb-cat'));
    var empty = document.getElementById('mg-kb-empty');
    var count = document.getElementById('mg-kb-count');

    function norm(s) {
        s = String(s || '').toLowerCase();
        if (s.normalize) { s = s.normalize('NFD').replace(/[̀-ͯ]/g, ''); }
        return s;
    }
    // Texte indexé une seule fois : titre + contenu + mots-clés.
    items.forEach(function(el) {
        var q = el.querySelector('.mg-kb-q');
        el._mgTitle = q ? q.textContent : '';
        el._mgIndex = norm(el._mgTitle + ' ' + el.textContent + ' ' + (el.getAttribute('data-kb-keywords') || ''));
    });

    // Surlignage du titre uniquement, construit en noeuds texte (jamais d'HTML).
    function highlight(el, terms) {
        var q = el.querySelector('.mg-kb-q');
        if (!q) { return; }
        var title = el._mgTitle;
        q.textContent = '';
        if (!terms.length) { q.textContent = title; return; }
        var nt = norm(title), pos = 0, marks = [];
        terms.forEach(function(t) {
            var from = 0, at;
            while (t && (at = nt.indexOf(t, from)) !== -1) { marks.push([at, at + t.length]); from = at + t.length; }
        });
        marks.sort(function(a, b) { return a[0] - b[0]; });
        marks.forEach(function(m) {
            if (m[0] < pos) { return; }
            q.appendChild(document.createTextNode(title.slice(pos, m[0])));
            var mk = document.createElement('mark');
            mk.textContent = title.slice(m[0], m[1]);
            q.appendChild(mk);
            pos = m[1];
        });
        q.appendChild(document.createTextNode(title.slice(pos)));
    }

    function run() {
        var terms = norm(input.value).split(/\s+/).filter(function(t) { return t.length > 1; });
        var shown = 0;
        items.forEach(function(el) {
            var ok = terms.every(function(t) { return el._mgIndex.indexOf(t) !== -1; });
            el.hidden = !ok;
            if (ok) { shown++; }
            el.open = !!(ok && terms.length && shown <= 3);
            highlight(el, ok ? terms : []);
        });
        cats.forEach(function(c) {
            c.hidden = !c.querySelector('.mg-kb-item:not([hidden])');
        });
        if (empty) { empty.hidden = shown !== 0; }
        if (count) {
            /* translators: %d: number of matching articles */
            count.textContent = terms.length ? wp.i18n.sprintf(wp.i18n._n('%d result', '%d results', shown, '1001web-maintenance-launch-pages'), shown) : '';
        }
    }
    var timer = null;
    input.addEventListener('input', function() { clearTimeout(timer); timer = setTimeout(run, 120); });
    input.addEventListener('keydown', function(e) { if (e.key === 'Escape') { input.value = ''; run(); } });

    var ask = document.getElementById('mg-kb-ask');
    if (ask) {
        ask.addEventListener('click', function() {
            var open = document.getElementById('mg-support-open');
            if (open) { open.click(); }
        });
    }
})();

/* ═══ Fond : une image ou une vidéo active couvre le dégradé ═══ */
jQuery(function($) {
    var $notice = $('#mg-bg-cover-notice');
    if (!$notice.length) { return; }
    var $img = $('#mg-bg-image-enabled');
    var $vid = $('#mg-video-bg-enabled');
    var $txt = $('#mg-bg-cover-text');
    function refresh() {
        var video = $vid.length && $vid.is(':checked');
        var image = $img.length && $img.is(':checked');
        if (video || image) {
            $txt.text(video ? $txt.attr('data-video') : $txt.attr('data-image'));
            $notice.prop('hidden', false);
        } else {
            $notice.prop('hidden', true);
        }
    }
    $img.add($vid).on('change', refresh);
    // Rien n'est désactivé sans le clic de l'utilisateur.
    $('#mg-bg-use-gradient').on('click', function() {
        if ($img.is(':checked')) { $img.prop('checked', false).trigger('change'); }
        if ($vid.is(':checked')) { $vid.prop('checked', false).trigger('change'); }
        refresh();
    });
    refresh();
});
