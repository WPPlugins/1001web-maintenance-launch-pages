/* 1001Web Maintenance & Launch Pages - v2.9.185 : menu des sections sous chaque onglet.
 * Survol (ou flèche bas au clavier) d'un onglet : liste de ses sections, rendu repris
 * du menu de Rapports GENIUS 3.3.3 (aux couleurs MG) ;
 * un choix ouvre l'onglet, déplie la section et la fait défiler à l'écran.
 * Le clic sur l'onglet lui-même ne change pas (admin.js).
 */
jQuery(function($) {
    'use strict';

    // v2.9.186 — remplace jQuery.trim(), déprécié (WordPress 7.2) et retiré dans jQuery 4.
    function trim(v) {
        return (v === null || v === undefined ? '' : String(v)).trim();
    }

    var $wrap = $('.mg-tabs-wrapper').first();
    if (!$wrap.length || typeof window.mgShowTab !== 'function') {
        return;
    }

    var $menu = $('<ul class="mg-tab-menu" role="menu" hidden></ul>').appendTo($wrap);
    var openTimer = null;
    var closeTimer = null;
    var $current = $();

    function panelsOf($tab) {
        var panels = $tab.attr('data-panels');
        var ids = panels ? panels.split(/[\s,]+/) : ['tab-' + $tab.attr('data-tab')];
        var $p = $();
        ids.forEach(function(id) {
            if (id) { $p = $p.add(document.getElementById(id)); }
        });
        return $p;
    }

    function isSimple() {
        return $('.mg-wrapper').hasClass('mg-mode-simple');
    }

    // Sections de premier niveau, sans les panneaux de fond (gérés par leur
    // propre sélecteur) ni, en mode Simple, les réglages Expert.
    function sectionsOf($tab) {
        var out = [];
        panelsOf($tab).find('.mg-accordion').each(function() {
            var $a = $(this);
            if ($a.parents('.mg-accordion').length || $a.hasClass('mg-bg-panel')) { return; }
            if (isSimple() && ($a.is('[data-mg-level="advanced"]') || $a.closest('[data-mg-level="advanced"]').length)) { return; }
            var title = trim($a.children('.mg-accordion-header').find('.mg-accordion-title').first().text());
            if (title) { out.push({ el: $a, title: title }); }
        });
        return out;
    }

    function hide() {
        clearTimeout(openTimer);
        $menu.prop('hidden', true).empty();
        if ($current.length) { $current.removeAttr('aria-expanded'); }
        $current = $();
    }

    function show($tab, focusFirst) {
        var items = sectionsOf($tab);
        if (!items.length) { hide(); return; }
        $menu.empty().attr('aria-label', trim($tab.text()));
        items.forEach(function(it) {
            var $b = $('<button type="button" class="mg-tab-menu-item" role="menuitem"></button>').text(it.title);
            $b.data('mgSection', it.el);
            $('<li role="none"></li>').append($b).appendTo($menu);
        });
        var t = $tab.position();
        $menu.css({ top: t.top + $tab.outerHeight(), left: t.left }).prop('hidden', false);
        if ($current.length) { $current.removeAttr('aria-expanded'); }
        $current = $tab.attr('aria-expanded', 'true');
        if (focusFirst) { $menu.find('.mg-tab-menu-item').first().trigger('focus'); }
    }

    function go($tab, $section) {
        hide();
        window.mgShowTab($tab);
        if (typeof window.mgTabSet === 'function') { window.mgTabSet($tab.attr('data-tab')); }
        $section.addClass('is-open').children('.mg-accordion-body').show();
        var $head = $section.children('.mg-accordion-header');
        if (!$head.attr('tabindex')) { $head.attr('tabindex', '-1'); }
        var el = $section.get(0);
        if (el && el.scrollIntoView) { el.scrollIntoView({ block: 'start', behavior: 'smooth' }); }
        $section.removeClass('mg-section-flash');
        void el.offsetWidth;
        $section.addClass('mg-section-flash');
        try { $head.get(0).focus({ preventScroll: true }); } catch (e) { $head.trigger('focus'); }
    }

    // Petite flèche ▾ sur les onglets qui ont des sections (recalculée au
    // changement de mode Simple / Expert).
    function carets() {
        $wrap.find('.mg-tab').each(function() {
            var $t = $(this);
            var has = sectionsOf($t).length > 0;
            var $c = $t.children('.mg-tab-caret');
            if (has && !$c.length) {
                $('<span class="mg-tab-caret" aria-hidden="true">▾</span>').appendTo($t);
                $t.attr('aria-haspopup', 'true');
            } else if (!has && $c.length) {
                $c.remove();
                $t.removeAttr('aria-haspopup');
            }
        });
    }
    setTimeout(carets, 150);
    $(document).on('click', '.mg-mode-seg, .mg-mode-hint-link', function() { setTimeout(carets, 0); });

    $wrap.on('mouseenter', '.mg-tab', function() {
        var $tab = $(this);
        clearTimeout(closeTimer);
        clearTimeout(openTimer);
        openTimer = setTimeout(function() { show($tab, false); }, 60);
    });
    $wrap.on('mouseleave', '.mg-tab, .mg-tab-menu', function() {
        clearTimeout(openTimer);
        closeTimer = setTimeout(hide, 250);
    });
    $menu.on('mouseenter', function() { clearTimeout(closeTimer); });

    // Le clic sur un onglet garde son comportement et ferme le menu.
    $wrap.on('click', '.mg-tab', function() { hide(); });

    $wrap.on('keydown', '.mg-tab', function(e) {
        if (e.key === 'ArrowDown' && window.matchMedia('(min-width: 783px)').matches) {
            e.preventDefault();
            show($(this), true);
        }
    });

    $menu.on('click', '.mg-tab-menu-item', function() {
        var $section = $(this).data('mgSection');
        if ($current.length && $section) { go($current, $section); }
    });

    $menu.on('keydown', '.mg-tab-menu-item', function(e) {
        var $items = $menu.find('.mg-tab-menu-item');
        var i = $items.index(this);
        if (e.key === 'ArrowDown') { e.preventDefault(); $items.eq((i + 1) % $items.length).trigger('focus'); }
        else if (e.key === 'ArrowUp') { e.preventDefault(); $items.eq((i - 1 + $items.length) % $items.length).trigger('focus'); }
        else if (e.key === 'Escape' || e.key === 'Tab') {
            var $tab = $current;
            hide();
            if (e.key === 'Escape') { e.preventDefault(); $tab.trigger('focus'); }
        }
    });

    $(document).on('keydown', function(e) {
        if (e.key === 'Escape' && !$menu.is('[hidden]')) { hide(); }
    });
    $(document).on('click', function(e) {
        if (!$(e.target).closest('.mg-tab-menu, .mg-tab').length) { hide(); }
    });
});
