/* 1001Web Maintenance & Launch Pages - sous-menus Apercu et bascule. Donnees : window.mgeniusSidebar (wp_add_inline_script). */
(function(){
    var D = window.mgeniusSidebar;
    if (!D) return;
    document.addEventListener('DOMContentLoaded', function(){
        // Aperçu → nouvel onglet
        var previewLinks = document.querySelectorAll('a[href*="mgenius-preview-redirect"]');
        previewLinks.forEach(function(link){
            link.addEventListener('click', function(e){
                e.preventDefault();
                window.open(D.previewUrl, '_blank');
            });
        });

        // Toggle → AJAX
        var toggleLinks = document.querySelectorAll('a[href*="mgenius-toggle-redirect"]');
        var mgSidebarEnabled = !!D.enabled;
        toggleLinks.forEach(function(link){
            link.addEventListener('click', function(e){
                e.preventDefault();
                if (link.classList.contains('mg-loading')) return;
                link.classList.add('mg-loading');
                // Etat courant lu dans l'ecran (tenu a jour par
                // la resynchronisation), pas celui du chargement de la page.
                var pageToggle = document.getElementById('mg-toggle');
                var abToggle = document.getElementById('mg-adminbar-toggle');
                if (pageToggle && pageToggle.type === 'checkbox') {
                    mgSidebarEnabled = pageToggle.checked;
                } else if (abToggle) {
                    mgSidebarEnabled = abToggle.getAttribute('data-enabled') === '1';
                }
                var newState = !mgSidebarEnabled;
                // v2.9.180 — activer la maintenance demande confirmation ;
                // desactiver reste immediat.
                function mgSend(){
                var xhr = new XMLHttpRequest();
                xhr.open('POST', D.ajaxUrl);
                xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
                xhr.onload = function(){
                    link.classList.remove('mg-loading');
                    try {
                        var resp = JSON.parse(xhr.responseText);
                        if (resp && resp.success) {
                            mgSidebarEnabled = resp.data.enabled;
                            var label = document.getElementById('mg-sidebar-toggle-label');
                            if (label) {
                                label.textContent = mgSidebarEnabled
                                    ? '❌ ' + D.i18n.disable
                                    : '✅ ' + D.i18n.enable;
                            }
                            // Synchronisation sans nouvel appel serveur.
                            // Declencher 'change' sur l'interrupteur de la page
                            // relancait une seconde bascule.
                            if (typeof window.mgApplyState === 'function') {
                                window.mgApplyState(mgSidebarEnabled);
                            } else if (typeof window.mgAdminBarSet === 'function') {
                                window.mgAdminBarSet(mgSidebarEnabled);
                            }
                            if (typeof window.mgShowVisitorCheck === 'function') {
                                window.mgShowVisitorCheck(resp.data.visitor);
                            }
                            // Avis renvoye avec la reussite (Cache
                            // Guard ou .htaccess non ecrit, compte a rebours
                            // termine) : affiche aussi depuis ce menu.
                            if (resp.data.notice) {
                                window.alert(resp.data.notice);
                            }
                            // Sync floating button if present
                            var floatToggle = document.getElementById('mg-float-toggle');
                            if (floatToggle) {
                                floatToggle.classList.toggle('is-on', mgSidebarEnabled);
                                floatToggle.classList.toggle('is-off', !mgSidebarEnabled);
                                var floatLabel = document.getElementById('mg-float-status');
                                if (floatLabel) floatLabel.textContent = mgSidebarEnabled ? D.i18n.on : D.i18n.off;
                            }
                            var widgetDot = document.querySelector('#mgenius_dashboard_widget .mg-dwc-dot');
                            if (widgetDot) {
                                widgetDot.classList.toggle('maintenance', mgSidebarEnabled);
                                widgetDot.classList.toggle('live', !mgSidebarEnabled);
                                var widgetText = document.querySelector('#mgenius_dashboard_widget .mg-dwc-status-text');
                                var widgetSub  = document.querySelector('#mgenius_dashboard_widget .mg-dwc-status-sub');
                                if (widgetText) widgetText.textContent = mgSidebarEnabled ? D.i18n.maintActive : D.i18n.siteLive;
                                if (widgetSub)  widgetSub.textContent  = mgSidebarEnabled ? D.i18n.visitorsSee : D.i18n.maintOff;
                            }
                        } else if (resp && resp.data && resp.data.message) {
                            // Refus du serveur : la raison est affichée.
                            window.alert(resp.data.message);
                        }
                    } catch(ex){}
                };
                xhr.onerror = function(){ link.classList.remove('mg-loading'); };
                xhr.send('action=mgenius_toggle&nonce=' + D.nonce + '&enabled=' + (newState ? 'true' : 'false'));
                }
                if (newState) {
                    if (typeof window.mgAskEnable === 'function') {
                        window.mgAskEnable(mgSend, function(){ link.classList.remove('mg-loading'); });
                    } else if (window.confirm(D.i18n.confirmEnable)) {
                        mgSend();
                    } else {
                        link.classList.remove('mg-loading');
                    }
                } else {
                    mgSend();
                }
            });
        });
    });
})();
