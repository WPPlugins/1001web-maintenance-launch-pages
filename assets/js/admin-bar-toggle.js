/* 1001Web Maintenance & Launch Pages - bascule de la barre d'administration. Donnees : window.mgeniusBar (wp_add_inline_script). */
(function(){
    var D = window.mgeniusBar;
    if (!D) return;
    if (typeof jQuery === 'undefined') return;
    jQuery(function($){
        var $toggle = $('#mg-adminbar-toggle');
        if (!$toggle.length) return;

        $toggle.on('click', function(e){
            e.preventDefault();
            e.stopPropagation();
            e.stopImmediatePropagation();
            doToggle();
            return false;
        });

        $(document).on('click', '#wp-admin-bar-mgenius-toggle a', function(e){
            e.preventDefault();
            doToggle();
            return false;
        });

        var ajaxUrl = D.ajaxUrl;
        var nonce   = D.nonce;

        // Mise a jour unique de la barre d'administration,
        // exposee pour que la page du plugin la synchronise aussi
        // (bascule depuis l'en-tete, bouton flottant, compte a rebours).
        function setBar(on){
            $toggle.attr('data-enabled', on ? '1' : '0');
            $toggle.toggleClass('mg-active', on);
            $toggle.find('.mg-toggle-label').text(on ? D.i18n.on : D.i18n.off);

            var $sub = $('#wp-admin-bar-mgenius-toggle a');
            if (on) {
                $sub.html('<span style="font-family:dashicons;font-size:16px;vertical-align:middle;margin-right:5px;color:#dc3545;" class="dashicons-no"></span>').append(document.createTextNode(D.i18n.disable));
            } else {
                $sub.html('<span style="font-family:dashicons;font-size:16px;vertical-align:middle;margin-right:5px;color:#4CAF50;" class="dashicons-yes"></span>').append(document.createTextNode(D.i18n.enable));
            }

            var $widgetDot = $('#mgenius_dashboard_widget .mg-dwc-dot');
            if ($widgetDot.length) {
                $widgetDot.toggleClass('maintenance', on).toggleClass('live', !on);
                $('#mgenius_dashboard_widget .mg-dwc-status-text').text(on ? D.i18n.maintActive : D.i18n.siteLive);
                $('#mgenius_dashboard_widget .mg-dwc-status-sub').text(on ? D.i18n.visitorsSee : D.i18n.maintOff);
            }
        }
        window.mgAdminBarSet = setBar;

        // Hors de la page du plugin : resultat court de la
        // verification visiteur, sous la barre d'administration.
        function abToast(visitor){
            var colors = { ok: '#15803D', warn: '#B45309', fail: '#B91C1C', unknown: '#B45309' };
            // Plusieurs messages (verification visiteur, avis)
            // s'empilent au lieu de se recouvrir.
            var $box = $('#mgenius-ab-toasts');
            if (!$box.length) {
                $box = $('<div id="mgenius-ab-toasts"></div>').css({
                    position: 'fixed', top: '40px', right: '20px', zIndex: 100000, maxWidth: '360px'
                });
                $('body').append($box);
            }
            var $t = $('<div role="status" aria-live="polite"></div>').css({
                marginBottom: '8px',
                background: colors[visitor.status] || '#334155', color: '#fff', padding: '12px 16px',
                borderRadius: '8px', boxShadow: '0 8px 24px rgba(15,23,42,.25)', cursor: 'pointer',
                font: '600 13px/1.45 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif'
            });
            $t.text((visitor.status === 'ok' ? '\u2713 ' : '! ') + visitor.message);
            $t.on('click', function(){ $t.remove(); });
            $box.append($t);
            setTimeout(function(){ $t.fadeOut(300, function(){ $t.remove(); }); }, 10000);
        }

        // Etat reel du serveur : la page peut etre ouverte depuis
        // longtemps (fin de compte a rebours, autre onglet).
        function fetchState(done){
            $.post(ajaxUrl, { action: 'mgenius_get_state', nonce: nonce }, function(resp){
                if (resp && resp.success && resp.data) {
                    done(!!resp.data.enabled);
                } else {
                    done(null);
                }
            }).fail(function(){ done(null); });
        }

        $(window).on('focus', function(){
            if (window.mgToggleBusy || $toggle.hasClass('mg-loading')) return;
            fetchState(function(on){ if (on !== null) setBar(on); });
        });

        // v2.9.180 — confirmation avant d'ACTIVER la maintenance : la barre
        // d'administration est visible partout, un clic distrait couperait le
        // site au public. Sur la page du plugin on reutilise sa fenetre ;
        // ailleurs une fenetre minimale autonome (aucun CSS externe requis).
        function askEnable(onOk, onCancel){
            var msg = D.i18n.confirmEnable;
            if (typeof window.mgConfirmDialog === 'function') {
                window.mgConfirmDialog(msg, onOk, onCancel);
                return;
            }
            var $ov = $('<div role="dialog" aria-modal="true" aria-labelledby="mgenius-ab-confirm-msg"></div>').css({
                position: 'fixed', top: 0, left: 0, right: 0, bottom: 0, zIndex: 1000000,
                display: 'flex', alignItems: 'center', justifyContent: 'center', padding: '16px',
                background: 'rgba(15,23,42,.55)'
            });
            var $box = $('<div></div>').css({
                width: '100%', maxWidth: '440px', padding: '24px', borderRadius: '12px',
                background: '#fff', color: '#1f2937', boxShadow: '0 20px 50px rgba(0,0,0,.25)',
                font: '15px/1.5 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif'
            });
            var $msg = $('<p id="mgenius-ab-confirm-msg"></p>').css({ margin: '0 0 20px' }).text(msg);
            var $row = $('<div></div>').css({ display: 'flex', justifyContent: 'flex-end', gap: '10px', flexWrap: 'wrap' });
            var btn = 'padding:8px 16px;border-radius:6px;font:600 14px/1.2 inherit;cursor:pointer;';
            var $no = $('<button type="button" style="' + btn + 'border:1px solid #cbd5e1;background:#fff;color:#1f2937;"></button>').text(D.i18n.cancel);
            var $yes = $('<button type="button" style="' + btn + 'border:1px solid #1d4ed8;background:#2563eb;color:#fff;"></button>').text(D.i18n.confirmOk);
            var $prev = $(document.activeElement);
            function close(ok){
                $(document).off('keydown.mgabc');
                $ov.remove();
                if ($prev.length) { $prev.trigger('focus'); }
                if (ok) { onOk(); } else if (onCancel) { onCancel(); }
            }
            $no.on('click', function(){ close(false); });
            $yes.on('click', function(){ close(true); });
            $ov.on('click', function(e){ if (e.target === $ov[0]) { close(false); } });
            $(document).on('keydown.mgabc', function(e){ if (e.key === 'Escape') { close(false); } });
            $row.append($no, $yes);
            $box.append($msg, $row);
            $ov.append($box);
            $('body').append($ov);
            $yes.trigger('focus');
        }

        window.mgAskEnable = askEnable;

        function doToggle(){
            if ($toggle.hasClass('mg-loading')) return;
            // Desactiver reste immediat ; activer demande confirmation.
            if ($toggle.attr('data-enabled') !== '1') {
                askEnable(doToggleNow);
                return;
            }
            doToggleNow();
        }

        function doToggleNow(){
            if ($toggle.hasClass('mg-loading')) return;

            $toggle.addClass('mg-loading');
            // Verrou de resynchronisation (voir mgSyncState).
            window.mgToggleBusy = true;

            // La bascule part de l'etat du serveur, pas de
            // l'affichage : un bouton perime envoyait l'etat deja en
            // place et le clic semblait ne rien faire.
            fetchState(function(current){
                if (current === null) {
                    current = $toggle.attr('data-enabled') === '1';
                }
                var newState = !current;

                $.post(
                    ajaxUrl,
                    {
                        action: 'mgenius_toggle',
                        nonce: nonce,
                        enabled: newState ? 'true' : 'false'
                    },
                    function(resp){
                        $toggle.removeClass('mg-loading');
                        window.mgToggleBusy = false;
                        if (resp && resp.success) {
                            var on = resp.data.enabled;
                            setBar(on);

                            var $pageToggle = $('#mg-toggle');
                            if ($pageToggle.length && $pageToggle.is(':checkbox')) {
                                $pageToggle.prop('checked', on);
                                if (typeof window.mgApplyState === 'function') {
                                    window.mgApplyState(on);
                                }
                            }
                            if (typeof window.mgShowVisitorCheck === 'function') {
                                window.mgShowVisitorCheck(resp.data.visitor);
                            } else if (resp.data.visitor && resp.data.visitor.message) {
                                abToast(resp.data.visitor);
                            }
                            if (typeof window.mgShowHealthReport === 'function') {
                                window.mgShowHealthReport(resp.data.health);
                                if (typeof window.mgRefreshHealthCardPending === 'function') { window.mgRefreshHealthCardPending(resp.data.baseline); }
                            } else if (resp.data.health && resp.data.health.message) {
                                // Hors de la page du plugin : resultat de la comparaison en bref.
                                abToast({ status: resp.data.health.status === 'ok' ? 'ok' : (resp.data.health.status === 'fail' ? 'fail' : 'warn'), message: resp.data.health.message });
                            }
                            // Avis renvoye avec la reussite (Cache
                            // Guard ou .htaccess non ecrit, compte a rebours
                            // termine), en public comme dans l'administration.
                            if (resp.data.notice) {
                                abToast({ status: 'warn', message: resp.data.notice });
                            }
                            if (resp.data.info) {
                                abToast({ status: 'ok', message: resp.data.info });
                            }
                        } else if (resp && resp.data && resp.data.message) {
                            // Refus du serveur : la raison est affichée.
                            abToast({ status: 'fail', message: resp.data.message });
                        }
                    }
                ).fail(function(){
                    window.mgToggleBusy = false;
                    $toggle.removeClass('mg-loading');
                });
            });
        }
    });
})();
