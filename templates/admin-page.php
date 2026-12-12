<?php
/**
 * Maintenance GENIUS - Admin Page Template
 * Template de la page d'administration
 * 
 * Variables disponibles:
 * - $settings : array des paramètres
 * - $fonts : array des polices disponibles
 * - $animations : array des animations disponibles
 */

if (!defined('ABSPATH')) {
    exit;
}

// Gabarit inclus depuis MGENIUS_Admin::render_page() : ses variables sont
// locales a cette methode, pas globales.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

// Echappement tardif des pastilles de diagnostic.
$mgenius_badge_kses = array(
    'span' => array(
        'class'          => true,
        'data-diag-goto' => true,
        'title'          => true,
    ),
);

$page_mode    = $settings['page_mode'] ?? 'maintenance';
$status_text  = $settings['maintenance_enabled'] ? ( $page_mode === 'coming_soon' ? __('COMING SOON', '1001web-maintenance-launch-pages') : _x('ON', 'maintenance status', '1001web-maintenance-launch-pages') ) : _x('OFF', 'maintenance status', '1001web-maintenance-launch-pages');
$status_class = $settings['maintenance_enabled'] ? 'active' : 'inactive';
$access_duration = $settings['visitor_access_duration'] ?? 86400;

$bg1_opacity = $settings['bg_color_1_opacity'] ?? 100;
$bg2_opacity = $settings['bg_color_2_opacity'] ?? 100;
$title_opacity = $settings['title_opacity'] ?? 100;
$message_opacity = $settings['message_opacity'] ?? 100;
$button_opacity = $settings['button_opacity'] ?? 100;
$bg_overlay = $settings['bg_overlay_opacity'] ?? 50;

$container_bg = $settings['container_bg_color'] ?? '#ffffff';
$container_opacity = $settings['container_bg_opacity'] ?? 95;
$container_shadow = $settings['container_shadow_enabled'] ?? true;
$container_shadow_intensity = $settings['container_shadow_intensity'] ?? 30;

$title_font = $settings['title_font'] ?? 'Poppins';
$message_font = $settings['message_font'] ?? 'Open Sans';

$container_max_width = $settings['container_max_width'] ?? 600;
$container_padding = $settings['container_padding'] ?? 60;
$container_border_radius = $settings['container_border_radius'] ?? 20;

$animation_enabled = $settings['animation_enabled'] ?? true;
$logo_animation = $settings['logo_animation'] ?? 'pulse';
$text_animation = $settings['text_animation'] ?? 'fadeIn';
$button_animation = $settings['button_animation'] ?? 'slideUp';
$animation_duration = $settings['animation_duration'] ?? 1000;

$presets = MGENIUS_Settings::get_presets();
// v2.9.176 — même liste et même ordre pour l'assistant et l'onglet Apparence.
$mgenius_style_keys = array( 'default', 'genius', 'dark', 'light', 'corporate', 'zen', 'nature', 'tech', 'christmas' );

$mgenius_themes      = MGENIUS_Settings::get_themes();
if ( ( $settings['page_mode'] ?? 'maintenance' ) === 'coming_soon' && isset( $mgenius_themes['horizon'] ) ) {
    $mgenius_themes = [ 'horizon' => $mgenius_themes['horizon'] ] + array_diff_key( $mgenius_themes, [ 'horizon' => null ] );
}
$mgenius_active_theme = MGENIUS_Settings::get_active_theme();
$mgenius_has_snapshot = MGENIUS_Settings::has_theme_snapshot();

$roles = MGENIUS_Settings::get_roles();

$has_visitor_password = !empty($settings['visitor_password']);


$wizard_completed = get_option('mgenius_wizard_completed', false);
$wizard_needed = !$wizard_completed;
?>
        <div class="mg-wrapper">

            <!-- Header avec gradient -->
            <div class="mg-header">
                <div class="mg-header-content">
                    <div class="mg-header-left">
                        <h1><?php esc_html_e('1001Web Maintenance & Launch Pages', '1001web-maintenance-launch-pages'); ?></h1>
                        <span class="mg-version">v<?php echo esc_html( MGENIUS_VERSION ); ?></span>
                    </div>
                    <div class="mg-header-right">
                        <span class="mg-toggle-label" id="mg-mode-label"><?php echo $page_mode === 'coming_soon' ? esc_html__('COMING SOON MODE', '1001web-maintenance-launch-pages') : esc_html__('MAINTENANCE MODE', '1001web-maintenance-launch-pages'); ?></span>
                        <label class="mg-switch-modern">
                            <input type="checkbox" id="mg-toggle" data-tooltip="<?php esc_attr_e('Enable/disable maintenance mode', '1001web-maintenance-launch-pages'); ?>" data-tooltip-pos="bottom" <?php checked($settings['maintenance_enabled'], true); ?>>
                            <span class="mg-slider-modern"></span>
                        </label>
                        <span class="mg-status-badge <?php echo esc_attr( $status_class ); ?><?php echo ( $settings['maintenance_enabled'] && $page_mode === 'coming_soon' ) ? ' coming-soon' : ''; ?>" id="mg-status-badge">
                            <?php echo esc_html( $status_text ); ?>
                        </span>
                        <?php
                        if (class_exists('MGENIUS_Diagnostic') && !empty($settings['maintenance_enabled'])) {
                            $mgenius_503_badge = MGENIUS_Diagnostic::section_badge('http503');
                            if ('' === $mgenius_503_badge) {
                                $mgenius_503_badge = MGENIUS_Diagnostic::section_badge('cache_guard');
                            }
                            echo wp_kses($mgenius_503_badge, $mgenius_badge_kses);
                        }
                        ?>
                    </div>
                </div>
            </div>

            <?php
            // Affiché seulement pour les échecs qui trahissent la promesse produit.
            $mgenius_diag_banner = class_exists('MGENIUS_Diagnostic') ? MGENIUS_Diagnostic::get_critical_banner() : null;
            if ($mgenius_diag_banner && !get_transient('mgenius_diag_banner_dismissed_' . $mgenius_diag_banner['check_id'])) :
            ?>
            <div class="mg-diag-banner" id="mg-diag-banner" data-check="<?php echo esc_attr($mgenius_diag_banner['check_id']); ?>" role="alert">
                <span class="mg-diag-banner-icon" aria-hidden="true">⚠️</span>
                <span class="mg-diag-banner-text"><?php echo esc_html($mgenius_diag_banner['message']); ?></span>
                <button type="button" class="mg-btn mg-btn-sm" id="mg-diag-banner-view"><?php esc_html_e('View diagnostic', '1001web-maintenance-launch-pages'); ?></button>
                <button type="button" class="mg-diag-banner-close" id="mg-diag-banner-close" aria-label="<?php esc_attr_e('Dismiss', '1001web-maintenance-launch-pages'); ?>">&times;</button>
            </div>
            <?php endif; ?>

            <?php
            // v2.9.174 — une fin automatique est annoncée une fois.
            $mgenius_auto_ended = get_option('mgenius_auto_ended');
            if (is_array($mgenius_auto_ended) && !empty($mgenius_auto_ended['time']) && empty($settings['maintenance_enabled'])) :
                delete_option('mgenius_auto_ended');
                $mgenius_when = wp_date(get_option('date_format') . ' ' . get_option('time_format'), (int) $mgenius_auto_ended['time']);
            ?>
            <div class="mg-auto-ended" role="status">
                ✅ <?php
                if ('countdown' === ($mgenius_auto_ended['by'] ?? '')) {
                    /* translators: %s: date and time */
                    echo esc_html(sprintf(__('Maintenance ended automatically when the countdown reached zero (%s). Your site is back online.', '1001web-maintenance-launch-pages'), $mgenius_when));
                } else {
                    /* translators: %s: date and time */
                    echo esc_html(sprintf(__('Scheduled maintenance ended automatically (%s). Your site is back online.', '1001web-maintenance-launch-pages'), $mgenius_when));
                }
                ?>
            </div>
            <?php endif; ?>

            <?php
            // v2.9.182 — result of the subscriber emails sent after an
            // automatic end of maintenance, shown once.
            $mgenius_notify_text = class_exists('MGENIUS_Notifier') ? MGENIUS_Notifier::take_result_message() : '';
            if ('' !== $mgenius_notify_text) :
            ?>
            <div class="mg-auto-ended" role="status"><?php echo esc_html($mgenius_notify_text); ?></div>
            <?php endif; ?>

            <?php
            // v2.9.183 — the visitor password form is locked for everyone
            // after too many wrong passwords: the administrator is told.
            $mgenius_lock_all = (int) get_transient('mgenius_lockout_all');
            if ($mgenius_lock_all > 0) :
                $mgenius_lock_text = $mgenius_lock_all > time()
                    ? sprintf(
                        /* translators: 1: number of failed attempts, 2: time of day */
                        __('The visitor password form is locked for all visitors until %2$s: %1$d wrong passwords were entered within 15 minutes. It unlocks by itself. Access links, the IP whitelist and logged-in users are not affected.', '1001web-maintenance-launch-pages'),
                        (int) MGENIUS_Ajax::VISITOR_LOGIN_MAX_ALL,
                        wp_date(get_option('time_format'), $mgenius_lock_all)
                    )
                    : sprintf(
                        /* translators: %d: number of failed attempts */
                        __('The visitor password form is locked for all visitors for up to 15 minutes: %d wrong passwords were entered within 15 minutes. It unlocks by itself. Access links, the IP whitelist and logged-in users are not affected.', '1001web-maintenance-launch-pages'),
                        (int) MGENIUS_Ajax::VISITOR_LOGIN_MAX_ALL
                    );
            ?>
            <div class="mg-auto-ended" role="alert"><?php echo esc_html($mgenius_lock_text); ?></div>
            <?php endif; ?>

            <!-- Navigation par onglets -->
            <div class="mg-tabs-wrapper">
                <!-- Barre de recherche réglages -->
                <div class="mg-settings-search">
                    <svg class="mg-search-icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    <input type="search" id="mg-settings-search" class="mg-settings-search-input" placeholder="<?php esc_attr_e('Search a setting…', '1001web-maintenance-launch-pages'); ?>" autocomplete="off">
                    <button type="button" id="mg-settings-search-clear" class="mg-settings-search-clear" aria-label="<?php esc_attr_e('Clear', '1001web-maintenance-launch-pages'); ?>" hidden>&times;</button>
                    <span class="mg-search-count" id="mg-search-count" aria-live="polite" data-empty="<?php esc_attr_e('No setting found', '1001web-maintenance-launch-pages'); ?>"></span>
                </div>
                <div class="mg-tabs">
                    <button type="button" class="mg-tab active" data-tab="general"><?php esc_html_e('General', '1001web-maintenance-launch-pages'); ?></button>
                    <button type="button" class="mg-tab" data-tab="design"><?php esc_html_e('Appearance', '1001web-maintenance-launch-pages'); ?></button>
                    <button type="button" class="mg-tab" data-tab="access"><?php esc_html_e('Access', '1001web-maintenance-launch-pages'); ?></button>
                    <?php
                    $mgenius_diag_counts = class_exists('MGENIUS_Diagnostic') ? MGENIUS_Diagnostic::get_badge_counts() : ['fails' => 0, 'warns' => 0, 'never' => true];
                    ?>
                    <button type="button" class="mg-tab" data-tab="diagnostic">
                        🩺 <?php esc_html_e('Diagnostic', '1001web-maintenance-launch-pages'); ?>
                        <?php if ($mgenius_diag_counts['fails'] > 0) : ?>
                        <span class="mg-diag-pill mg-diag-pill-fail" title="<?php esc_attr_e('Issues detected — open the Diagnostic tab', '1001web-maintenance-launch-pages'); ?>"><?php echo intval($mgenius_diag_counts['fails']); ?></span>
                        <?php elseif ($mgenius_diag_counts['warns'] > 0) : ?>
                        <span class="mg-diag-pill mg-diag-pill-warn" title="<?php esc_attr_e('Warnings detected — open the Diagnostic tab', '1001web-maintenance-launch-pages'); ?>"><?php echo intval($mgenius_diag_counts['warns']); ?></span>
                        <?php endif; ?>
                    </button>
                    <button type="button" class="mg-tab" data-tab="help">
                        <span style="margin-right:3px;">🛟</span><?php esc_html_e('Support', '1001web-maintenance-launch-pages'); ?>
                    </button>
                    <button type="button" class="mg-tab" data-mg-level="advanced" data-tab="advanced" data-panels="tab-seo">
                        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align: -2px; margin-right: 3px;">
                            <circle cx="12" cy="12" r="3"/>
                            <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 8 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H2a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4 8a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H8a1.65 1.65 0 0 0 1-1.51V2a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H22a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>
                        </svg>
                        <?php esc_html_e('Advanced', '1001web-maintenance-launch-pages'); ?>
                    </button>
                    <?php
                    // v2.9.186 — tabs added by an extension, after the plugin's own tabs.
                    $mgenius_ext_tabs = MGENIUS_Admin::extension_tabs();
                    foreach ($mgenius_ext_tabs as $mgenius_ext) :
                        ?>
                    <button type="button" class="mg-tab mg-tab-ext" data-tab="ext-<?php echo esc_attr($mgenius_ext['id']); ?>"><?php echo esc_html($mgenius_ext['label']); ?><?php if ('' !== $mgenius_ext['badge']) : ?> <span class="mg-tab-ext-badge"><?php echo esc_html($mgenius_ext['badge']); ?></span><?php endif; ?></button>
                    <?php endforeach; ?>
                    <div class="mg-mode-switch" role="group" aria-label="<?php esc_attr_e('Display mode', '1001web-maintenance-launch-pages'); ?>">
                        <button type="button" class="mg-mode-seg is-active" data-mode="simple"><?php esc_html_e('Simple', '1001web-maintenance-launch-pages'); ?></button>
                        <button type="button" class="mg-mode-seg" data-mode="expert"><?php esc_html_e('Expert', '1001web-maintenance-launch-pages'); ?></button>
                    </div>
                </div>
            </div>

            <!-- Bandeau mode simple -->
            <div class="mg-mode-hint">
                <?php esc_html_e('Simple mode shows only the essentials.', '1001web-maintenance-launch-pages'); ?>
                <button type="button" class="mg-mode-hint-link" data-mode="expert"><?php esc_html_e('Switch to Expert for all settings', '1001web-maintenance-launch-pages'); ?></button>
                <?php
                // v2.9.174 — un réglage Expert actif ne doit jamais être invisible :
                // le mode Simple dit ce qui tourne encore en arrière-plan.
                $mgenius_expert_active = [];
                $mgenius_expert_flags  = [
                    'notification_enabled'    => __('Email notifications', '1001web-maintenance-launch-pages'),
                    'turnstile_enabled'       => __('Turnstile CAPTCHA', '1001web-maintenance-launch-pages'),
                    'stats_enabled'           => __('Visitor statistics', '1001web-maintenance-launch-pages'),
                    'whitelist_enabled'       => __('Whitelist', '1001web-maintenance-launch-pages'),
                    'blacklist_enabled'       => __('Blacklist', '1001web-maintenance-launch-pages'),
                    'sidebar_enabled'         => __('Side panel', '1001web-maintenance-launch-pages'),
                    'parallax_enabled'        => __('Parallax effect', '1001web-maintenance-launch-pages'),
                    'show_powered_by'         => __('Credit on the page', '1001web-maintenance-launch-pages'),
                    'purge_data_on_uninstall' => __('Delete data on uninstall', '1001web-maintenance-launch-pages'),
                ];
                foreach ($mgenius_expert_flags as $mgenius_flag => $mgenius_flag_label) {
                    if (!empty($settings[$mgenius_flag])) {
                        $mgenius_expert_active[] = $mgenius_flag_label;
                    }
                }
                if (empty($settings['seo_503_enabled'])) {
                    $mgenius_expert_active[] = __('HTTP 503 turned off', '1001web-maintenance-launch-pages');
                }
                if (empty($settings['noindex_enabled'])) {
                    $mgenius_expert_active[] = __('Noindex turned off', '1001web-maintenance-launch-pages');
                }
                if (!empty($mgenius_expert_active)) :
                ?>
                <span class="mg-mode-hint-active">
                    <strong><?php esc_html_e('Also active (Expert settings):', '1001web-maintenance-launch-pages'); ?></strong>
                    <?php echo esc_html(implode(', ', $mgenius_expert_active)); ?>
                </span>
                <?php endif; ?>
            </div>

            <!-- Contenu principal -->
            <div class="mg-content">

                <!-- Onglet General -->
                <div class="mg-tab-content active" id="tab-general">
                    <div class="mg-card">
                        <div class="mg-card-header">
                            <h2><?php esc_html_e('General Configuration', '1001web-maintenance-launch-pages'); ?></h2>
                            <div class="mg-accordion-controls">
                                <button type="button" class="mg-btn mg-btn-sm mg-btn-expand-all"><?php esc_html_e('Expand All', '1001web-maintenance-launch-pages'); ?></button>
                                <button type="button" class="mg-btn mg-btn-sm mg-btn-collapse-all"><?php esc_html_e('Collapse All', '1001web-maintenance-launch-pages'); ?></button>
                            </div>
                        </div>
                        <div class="mg-card-body">

                            <?php // Derniere verification avant/apres, toujours visible. ?>
                            <?php include MGENIUS_PLUGIN_DIR . 'templates/health-card.php'; ?>

                            <form id="mg-settings-form">

                                <!-- MODE SELECTOR : Maintenance vs Coming Soon -->
                                <div class="mg-mode-selector">
                                    <label class="mg-mode-selector-label"><?php esc_html_e('Page Mode', '1001web-maintenance-launch-pages'); ?></label>
                                    <div class="mg-mode-selector-options">
                                        <label class="mg-mode-option <?php echo esc_attr( $page_mode === 'maintenance' ? 'is-active' : '' ); ?>">
                                            <input type="radio" name="page_mode" value="maintenance" <?php checked($page_mode, 'maintenance'); ?>>
                                            <span class="mg-mode-option-icon">🔧</span>
                                            <span class="mg-mode-option-title"><?php esc_html_e('Maintenance', '1001web-maintenance-launch-pages'); ?></span>
                                            <span class="mg-mode-option-desc"><?php esc_html_e('HTTP 503 — site temporarily unavailable. Search engines will not index.', '1001web-maintenance-launch-pages'); ?></span>
                                        </label>
                                        <label class="mg-mode-option <?php echo esc_attr( $page_mode === 'coming_soon' ? 'is-active' : '' ); ?>">
                                            <input type="radio" name="page_mode" value="coming_soon" <?php checked($page_mode, 'coming_soon'); ?>>
                                            <span class="mg-mode-option-icon">🚀</span>
                                            <span class="mg-mode-option-title"><?php esc_html_e('Coming Soon', '1001web-maintenance-launch-pages'); ?></span>
                                            <span class="mg-mode-option-desc"><?php esc_html_e('HTTP 200 — site accessible to search engines. Noindex meta only.', '1001web-maintenance-launch-pages'); ?></span>
                                        </label>
                                    </div>
                                    <p class="mg-title-mode-note" role="status" hidden><?php esc_html_e('You wrote your own page title. Check that it still fits this mode.', '1001web-maintenance-launch-pages'); ?></p>
                                </div>

                                <!-- ACCORDION: Titre & Message -->
                                <div class="mg-accordion is-open">
                                    <div class="mg-accordion-header">
                                        <span class="mg-accordion-arrow">▶</span>
                                        <h3 class="mg-accordion-title">📝 <?php esc_html_e('Title & Message', '1001web-maintenance-launch-pages'); ?></h3>
                                        <span class="mg-accordion-tooltip" title="<?php esc_attr_e('Configure the main title and message displayed to your visitors during maintenance.', '1001web-maintenance-launch-pages'); ?>">?</span>
                                        <span class="mg-accordion-badge mg-badge-ok">✓</span>
                                    </div>
                                    <div class="mg-accordion-body" style="display:block;">

                                <!-- Titre -->
                                <div class="mg-form-group">
                                    <label for="mg-title">
                                        <?php esc_html_e('Page Title', '1001web-maintenance-launch-pages'); ?>
                                        <span class="mg-field-tag">H1</span>
                                        <span class="mg-info-tooltip" data-tooltip="<?php esc_attr_e('Displayed as the H1 heading on the maintenance page. Keep it short and informative.', '1001web-maintenance-launch-pages'); ?>">?</span>
                                    </label>
                                    <input
                                        type="text"
                                        id="mg-title" title="<?php esc_attr_e('Main H1 heading displayed on the maintenance page', '1001web-maintenance-launch-pages'); ?>"
                                        name="title"
                                        value="<?php echo esc_attr($settings['title']); ?>"
                                        placeholder="<?php esc_attr_e('Site Under Maintenance', '1001web-maintenance-launch-pages'); ?>"
                                    >
                                </div>

                                <!-- Sous-titre (H2) -->
                                <div class="mg-form-group">
                                    <label for="mg-subtitle">
                                        <?php esc_html_e('Subtitle', '1001web-maintenance-launch-pages'); ?>
                                        <span class="mg-field-tag">H2</span>
                                        <span class="mg-info-tooltip" data-tooltip="<?php esc_attr_e('Optional. Rendered as the H2 heading, between the title and the message. Leave empty to output no H2. Useful for SEO in coming-soon mode.', '1001web-maintenance-launch-pages'); ?>">?</span>
                                    </label>
                                    <input
                                        type="text"
                                        id="mg-subtitle" title="<?php esc_attr_e('Optional H2 heading shown under the title', '1001web-maintenance-launch-pages'); ?>"
                                        name="subtitle"
                                        value="<?php echo esc_attr($settings['subtitle']); ?>"
                                        placeholder="<?php esc_attr_e('e.g. Back online shortly', '1001web-maintenance-launch-pages'); ?>"
                                    >
                                </div>

                                <!-- Message -->
                                <div class="mg-form-group">
                                    <label for="mg-message">
                                        <?php esc_html_e('Message to visitors', '1001web-maintenance-launch-pages'); ?>
                                        <span class="mg-field-tag mg-field-tag--soft"><?php esc_html_e('paragraph', '1001web-maintenance-launch-pages'); ?></span>
                                        <span class="mg-info-tooltip" data-tooltip="<?php esc_attr_e('Rendered as a paragraph (not a heading). Briefly explain why the site is under maintenance and when it will be back.', '1001web-maintenance-launch-pages'); ?>">?</span>
                                    </label>
                                    <textarea
                                        id="mg-message" title="<?php esc_attr_e('Explanatory message for your visitors', '1001web-maintenance-launch-pages'); ?>"
                                        name="message"
                                        rows="4"
                                        placeholder="<?php esc_attr_e('We are updating our website. We will be back very soon.', '1001web-maintenance-launch-pages'); ?>"
                                    ><?php echo esc_textarea($settings['message']); ?></textarea>
                                </div>

                                    </div>
                                </div><!-- Fin ACCORDION Titre & Message -->


                                <!-- ACCORDION: Maintenance Programmée -->
                                <div class="mg-accordion">
                                    <div class="mg-accordion-header">
                                        <span class="mg-accordion-arrow">▶</span>
                                        <h3 class="mg-accordion-title">🗓️ <?php esc_html_e('Scheduled Maintenance', '1001web-maintenance-launch-pages'); ?></h3>
                                        <span class="mg-accordion-tooltip" title="<?php esc_attr_e('Schedule automatic activation and deactivation of maintenance mode at specific dates and times.', '1001web-maintenance-launch-pages'); ?>">?</span>
                                        <?php if (!empty($settings['schedule_enabled'])): ?>
                                        <span class="mg-accordion-badge mg-badge-ok">✓</span>
                                        <?php else: ?>
                                        <?php endif; ?>
                                    </div>
                                    <div class="mg-accordion-body">

                                <!-- Section Maintenance Programmée -->
                                <div style="position: relative;">
                                
                                <h3 class="mg-section-title">
                                    🗓️ <?php esc_html_e('Scheduled Maintenance', '1001web-maintenance-launch-pages'); ?>
                                    <span class="mg-info-tooltip" data-tooltip="<?php esc_attr_e('Schedule automatic activation and deactivation of maintenance at specific dates and times.', '1001web-maintenance-launch-pages'); ?>" data-tooltip-pos="right">?</span>
                                </h3>

                                <div class="mg-form-group">
                                    <label class="mg-checkbox-label">
                                        <input type="checkbox" id="mg-schedule-enabled" 
                                               <?php checked($settings['schedule_enabled'] ?? false, true); ?>>
                                        <?php esc_html_e('Enable automatic scheduling', '1001web-maintenance-launch-pages'); ?>
                                    </label>
                                    <p id="mg-schedule-inline-note" class="mg-inline-warning" role="status" hidden></p>
                                </div>

                                <div id="mg-schedule-options" style="<?php echo empty($settings['schedule_enabled']) ? 'display:none;' : ''; ?>">
                                    
                                    <!-- Fuseau horaire -->
                                    <div class="mg-form-group">
                                        <label for="mg-schedule-timezone">
                                            <?php esc_html_e('Timezone', '1001web-maintenance-launch-pages'); ?>
                                            <span class="mg-info-tooltip" data-tooltip="<?php esc_attr_e('Select your timezone so the times are correct.', '1001web-maintenance-launch-pages'); ?>" data-tooltip-pos="right">?</span>
                                        </label>
                                        <select id="mg-schedule-timezone">
                                            <?php
                                            $current_tz = $settings['schedule_timezone'] ?? '';
                                            $timezones = [
                                                /* translators: %s: the site timezone, e.g. America/Toronto */
                                                '' => sprintf(__('Site timezone (%s)', '1001web-maintenance-launch-pages'), wp_timezone_string()),
                                                'America/Montreal' => '🇨🇦 Montréal',
                                                'America/Toronto' => '🇨🇦 Toronto',
                                                'America/Vancouver' => '🇨🇦 Vancouver',
                                                'America/New_York' => '🇺🇸 New York',
                                                'America/Los_Angeles' => '🇺🇸 Los Angeles',
                                                'America/Chicago' => '🇺🇸 Chicago',
                                                'Europe/Paris' => '🇫🇷 Paris',
                                                'Europe/London' => '🇬🇧 London',
                                                'Europe/Brussels' => '🇧🇪 Brussels',
                                                'Europe/Zurich' => '🇨🇭 Zurich',
                                                'UTC' => '🌍 UTC'
                                            ];
                                            foreach ($timezones as $tz => $label): ?>
                                                <option value="<?php echo esc_attr($tz); ?>" <?php selected($current_tz, $tz); ?>><?php echo esc_html($label); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <!-- Début de maintenance -->
                                    <div class="mg-form-row">
                                        <div class="mg-form-group mg-half">
                                            <label for="mg-schedule-start-date">
                                                📅 <?php esc_html_e('Start date', '1001web-maintenance-launch-pages'); ?>
                                            </label>
                                            <input type="date" id="mg-schedule-start-date" 
                                                   value="<?php echo esc_attr($settings['schedule_start_date'] ?? ''); ?>">
                                        </div>
                                        <div class="mg-form-group mg-half">
                                            <label for="mg-schedule-start-time">
                                                🕐 <?php esc_html_e('Start time', '1001web-maintenance-launch-pages'); ?>
                                            </label>
                                            <input type="time" id="mg-schedule-start-time" 
                                                   value="<?php echo esc_attr($settings['schedule_start_time'] ?? ''); ?>">
                                        </div>
                                    </div>

                                    <!-- Fin de maintenance -->
                                    <div class="mg-form-row">
                                        <div class="mg-form-group mg-half">
                                            <label for="mg-schedule-end-date">
                                                📅 <?php esc_html_e('End date', '1001web-maintenance-launch-pages'); ?>
                                            </label>
                                            <input type="date" id="mg-schedule-end-date" 
                                                   value="<?php echo esc_attr($settings['schedule_end_date'] ?? ''); ?>">
                                        </div>
                                        <div class="mg-form-group mg-half">
                                            <label for="mg-schedule-end-time">
                                                🕐 <?php esc_html_e('End time', '1001web-maintenance-launch-pages'); ?>
                                            </label>
                                            <input type="time" id="mg-schedule-end-time" 
                                                   value="<?php echo esc_attr($settings['schedule_end_time'] ?? ''); ?>">
                                        </div>
                                    </div>

                                    <!-- Status actuel -->
                                    <div id="mg-schedule-status" class="mg-info-box" style="background: #e8f5e9; border-left: 4px solid #4caf50; padding: 12px; border-radius: 4px; margin-top: 10px;">
                                        <?php
                                        $schedule_start = ($settings['schedule_start_date'] ?? '') . ' ' . ($settings['schedule_start_time'] ?? '');
                                        $schedule_end = ($settings['schedule_end_date'] ?? '') . ' ' . ($settings['schedule_end_time'] ?? '');
                                        $tz = MGENIUS_Settings::schedule_timezone($settings);
                                        $now = new DateTime('now', $tz);
                                        
                                        if (!empty($settings['schedule_start_date']) && !empty($settings['schedule_end_date'])):
                                            $start_dt = DateTime::createFromFormat('Y-m-d H:i', trim($schedule_start), $tz);
                                            $end_dt = DateTime::createFromFormat('Y-m-d H:i', trim($schedule_end), $tz);
                                        ?>
                                        <p style="margin: 0; font-size: 13px; color: #2e7d32;">
                                            <strong>📊 <?php esc_html_e('Active schedule:', '1001web-maintenance-launch-pages'); ?></strong><br>
                                            🟢 <?php esc_html_e('Start:', '1001web-maintenance-launch-pages'); ?> <?php echo esc_html( $start_dt ? wp_date('Y-m-d H:i', $start_dt->getTimestamp()) : __('Not set', '1001web-maintenance-launch-pages') ); ?><br>
                                            🔴 <?php esc_html_e('End:', '1001web-maintenance-launch-pages'); ?> <?php echo esc_html( $end_dt ? wp_date('Y-m-d H:i', $end_dt->getTimestamp()) : __('Not set', '1001web-maintenance-launch-pages') ); ?><br>
                                            🕐 <?php esc_html_e('Current time:', '1001web-maintenance-launch-pages'); ?> <?php echo esc_html( wp_date('Y-m-d H:i') ); ?>
                                        </p>
                                        <?php else: ?>
                                        <p style="margin: 0; font-size: 13px; color: #666;">
                                            💡 <?php esc_html_e('Configure the dates and times above to schedule your maintenance.', '1001web-maintenance-launch-pages'); ?>
                                        </p>
                                        <?php endif; ?>
                                    </div>

                                    <div class="mg-info-box" style="background: #fff3cd; border-left: 4px solid #ffc107; padding: 12px; border-radius: 4px; margin-top: 10px;">
                                        <p style="margin: 0; font-size: 13px; color: #856404;">
                                            ⚠️ <strong><?php esc_html_e('Important:', '1001web-maintenance-launch-pages'); ?></strong> <?php esc_html_e('Verification is done on each visit. For maximum precision, make sure your server has good time synchronization.', '1001web-maintenance-launch-pages'); ?>
                                        </p>
                                    </div>
                                </div>
                                </div><!-- Fin Maintenance Programmée -->

                                    </div>
                                </div><!-- Fin ACCORDION Maintenance Programmée -->

                                <!-- ACCORDION: Notification Email -->
                                <div data-mg-level="advanced" class="mg-accordion">
                                    <div class="mg-accordion-header">
                                        <span class="mg-accordion-arrow">▶</span>
                                        <h3 class="mg-accordion-title">📧 <?php esc_html_e('Email Notifications', '1001web-maintenance-launch-pages'); ?></h3>
                                        <?php if (class_exists('MGENIUS_Diagnostic')) { echo wp_kses(MGENIUS_Diagnostic::section_badge('email'), $mgenius_badge_kses); } ?>
                                        <span class="mg-accordion-tooltip" title="<?php esc_attr_e('Allow visitors to subscribe and be notified when the site is back online. Emails are sent automatically.', '1001web-maintenance-launch-pages'); ?>">?</span>
                                        <?php if (!empty($settings['notification_enabled'])): ?>
                                        <span class="mg-accordion-badge mg-badge-ok">✓</span>
                                        <?php else: ?>
                                        <span class="mg-accordion-badge mg-badge-default">○</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="mg-accordion-body">

                                <div class="mg-form-group">
                                    <label class="mg-checkbox-label">
                                        <input
                                            type="checkbox"
                                            id="mg-notification-enabled"
                                            name="notification_enabled"
                                            <?php checked(!empty($settings['notification_enabled']), true); ?>
                                        >
                                        <?php esc_html_e('Enable "Notify me" form', '1001web-maintenance-launch-pages'); ?>
                                    </label>
                                    <p class="mg-field-description">
                                        <?php esc_html_e('Displays a button allowing visitors to leave their email to be notified.', '1001web-maintenance-launch-pages'); ?>
                                    </p>
                                </div>

                                <div id="mg-notification-options" style="<?php echo empty($settings['notification_enabled']) ? 'display:none;' : ''; ?>">
                                    <div class="mg-form-group">
                                        <label for="mg-notification-button-text"><?php esc_html_e('Button text', '1001web-maintenance-launch-pages'); ?></label>
                                        <input type="text" id="mg-notification-button-text" 
                                               value="<?php echo esc_attr($settings['notification_button_text'] ?? __('Notify me', '1001web-maintenance-launch-pages')); ?>"
                                               placeholder="<?php esc_attr_e('Notify me', '1001web-maintenance-launch-pages'); ?>">
                                    </div>
                                    
                                    <div class="mg-form-group">
                                        <label for="mg-notification-success-msg"><?php esc_html_e('Confirmation message', '1001web-maintenance-launch-pages'); ?></label>
                                        <input type="text" id="mg-notification-success-msg" 
                                               value="<?php echo esc_attr($settings['notification_success_msg'] ?? __('Thank you! You will be notified as soon as the site is back online.', '1001web-maintenance-launch-pages')); ?>"
                                               placeholder="<?php esc_attr_e('Thank you! You will be notified...', '1001web-maintenance-launch-pages'); ?>">
                                    </div>

                                    <?php 
                                    $notification_emails = MGENIUS_Settings::get_notification_emails();
                                    $email_count = count($notification_emails);
                                    ?>
                                    <div class="mg-notification-stats" style="background: #f0f7ff; padding: 15px; border-radius: 8px; margin-top: 15px;">
                                        <p style="margin: 0;">
                                            <strong>📊 <?php esc_html_e('Emails collected:', '1001web-maintenance-launch-pages'); ?></strong> 
                                            <span id="mg-email-count"><?php echo intval( $email_count ); ?></span>
                                            <?php if ($email_count > 0): ?>
                                            <button type="button" class="mg-btn mg-btn-sm mg-btn-secondary" id="mg-export-emails" style="margin-left: 10px;">
                                                📥 <?php esc_html_e('Export CSV', '1001web-maintenance-launch-pages'); ?>
                                            </button>
                                            <button type="button" class="mg-btn mg-btn-sm mg-btn-danger" id="mg-clear-emails" style="margin-left: 5px;">
                                                🗑️ <?php esc_html_e('Clear', '1001web-maintenance-launch-pages'); ?>
                                            </button>
                                            <?php endif; ?>
                                        </p>
                                    </div>
                                </div>

                                    </div>
                                </div><!-- Fin ACCORDION Notification -->

                                <!-- ACCORDION: Countdown -->
                                <div class="mg-accordion">
                                    <div class="mg-accordion-header">
                                        <span class="mg-accordion-arrow">▶</span>
                                        <h3 class="mg-accordion-title">⏰ <?php esc_html_e('Countdown Timer', '1001web-maintenance-launch-pages'); ?></h3>
                                        <?php if (class_exists('MGENIUS_Diagnostic')) { echo wp_kses(MGENIUS_Diagnostic::section_badge('cron'), $mgenius_badge_kses); } ?>
                                        <span class="mg-accordion-tooltip" title="<?php esc_attr_e('Display a countdown timer to show visitors when the site will be back online. Creates anticipation!', '1001web-maintenance-launch-pages'); ?>">?</span>
                                        <?php if (!empty($settings['countdown_enabled'])): ?>
                                        <span class="mg-accordion-badge mg-badge-ok">✓</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="mg-accordion-body">

                                <div style="position: relative;">

                                <div class="mg-form-group">
                                    <label class="mg-checkbox-label">
                                        <input
                                            type="checkbox"
                                            id="mg-countdown-enabled"
                                            name="countdown_enabled"
                                            <?php checked(!empty($settings['countdown_enabled']), true); ?>
                                        >
                                        <?php esc_html_e('Enable countdown timer', '1001web-maintenance-launch-pages'); ?>
                                    </label>
                                    <?php // Message permanent : date passee, maintenance coupee. ?>
                                    <div id="mg-countdown-note" class="mg-countdown-note" role="status" aria-live="polite" style="display:none;"></div>
                                </div>

                                <div id="mg-countdown-options" style="<?php echo empty($settings['countdown_enabled']) ? 'display:none;' : ''; ?>">

                                    <?php
                                    $wp_tz_string = get_option( 'timezone_string' );
                                    $wp_tz_offset = get_option( 'gmt_offset' );
                                    if ( ! empty( $wp_tz_string ) ) {
                                        try {
                                            $tz_obj = new DateTimeZone( $wp_tz_string );
                                            $now = new DateTime( 'now', $tz_obj );
                                            $offset_hours = $tz_obj->getOffset( $now ) / 3600;
                                            $tz_label = $wp_tz_string . ' (UTC' . ( $offset_hours >= 0 ? '+' : '' ) . $offset_hours . ')';
                                        } catch ( Exception $e ) {
                                            $tz_label = $wp_tz_string;
                                        }
                                        $is_suspect = false;
                                    } else {
                                        $tz_label = 'UTC' . ( $wp_tz_offset >= 0 ? '+' : '' ) . $wp_tz_offset;
                                        // Détection suspecte : UTC sans offset = défaut WordPress jamais changé
                                        $is_suspect = ( $wp_tz_offset == 0 );
                                    }
                                    ?>
                                    <div class="mg-tz-note" style="display:flex;gap:12px;align-items:flex-start;padding:12px 16px;margin-bottom:20px;background:<?php echo esc_attr( $is_suspect ? '#fef2f2' : '#fff7ed' ); ?>;border-left:4px solid <?php echo esc_attr( $is_suspect ? '#dc2626' : '#F97316' ); ?>;border-radius:4px;font-size:13px;line-height:1.5;">
                                        <span style="font-size:18px;flex-shrink:0;"><?php echo esc_html( $is_suspect ? '⚠️' : 'ℹ️' ); ?></span>
                                        <div style="flex:1;">
                                            <strong style="color:<?php echo esc_attr( $is_suspect ? '#991b1b' : '#9a3412' ); ?>;">
                                                <?php
                                                echo esc_html(
                                                    $is_suspect
                                                        ? __( 'Timezone alert', '1001web-maintenance-launch-pages' )
                                                        : __( 'Important — Verify your WordPress timezone', '1001web-maintenance-launch-pages' )
                                                );
                                                ?>
                                            </strong>
                                            <div style="margin-top:4px;color:#374151;">
                                                <?php
                                                if ( $is_suspect ) :
                                                    esc_html_e( 'Your timezone is set to UTC, the WordPress default: countdown times may be off. Current setting:', '1001web-maintenance-launch-pages' );
                                                else :
                                                    esc_html_e( 'The countdown uses your WordPress timezone. Current setting:', '1001web-maintenance-launch-pages' );
                                                endif;
                                                ?>
                                                <strong style="color:<?php echo $is_suspect ? '#991b1b' : '#C2410C'; ?>;"><?php echo esc_html( $tz_label ); ?></strong>
                                                <a href="<?php echo esc_url( admin_url( 'options-general.php#timezone_string' ) ); ?>" target="_blank" style="color:#C2410C;font-weight:600;text-decoration:none;margin-left:8px;">
                                                    <?php esc_html_e( 'Modify timezone', '1001web-maintenance-launch-pages' ); ?> →
                                                </a>
                                            </div>
                                        </div>
                                    </div>

                                    <p id="mg-countdown-follows-schedule" class="mg-inline-info" hidden>
                                        <?php esc_html_e('The countdown follows the end of your scheduled maintenance. Change the end in "Scheduled Maintenance" above.', '1001web-maintenance-launch-pages'); ?>
                                    </p>
                                    <div class="mg-form-row">
                                        <div class="mg-form-group mg-half">
                                            <label for="mg-countdown-date">
                                                <?php esc_html_e('End date', '1001web-maintenance-launch-pages'); ?>
                                                <span class="mg-info-tooltip" data-tooltip="<?php
                                                    /* translators: %s: WordPress timezone label */
                                                    echo esc_attr( sprintf( __( 'Date when the site will go live. Uses WordPress timezone: %s. Adjust accordingly.', '1001web-maintenance-launch-pages' ), $tz_label ) );
                                                ?>" data-tooltip-pos="bottom">?</span>
                                            </label>
                                            <input type="date" id="mg-countdown-date" 
                                                   value="<?php echo esc_attr($settings['countdown_date'] ?? ''); ?>"
                                                   min="<?php echo esc_attr( gmdate('Y-m-d') ); ?>">
                                        </div>
                                        <div class="mg-form-group mg-half">
                                            <label for="mg-countdown-time">
                                                <?php esc_html_e('End time', '1001web-maintenance-launch-pages'); ?>
                                                <span class="mg-info-tooltip" data-tooltip="<?php
                                                    /* translators: %s: WordPress timezone label */
                                                    echo esc_attr( sprintf( __( 'Time when the site will go live. Uses WordPress timezone: %s. Adjust accordingly.', '1001web-maintenance-launch-pages' ), $tz_label ) );
                                                ?>" data-tooltip-pos="bottom">?</span>
                                            </label>
                                            <input type="time" id="mg-countdown-time" 
                                                   value="<?php echo esc_attr($settings['countdown_time'] ?? '00:00'); ?>">
                                        </div>
                                    </div>

                                    <div class="mg-form-group">
                                        <label for="mg-countdown-title"><?php esc_html_e('Title above countdown', '1001web-maintenance-launch-pages'); ?></label>
                                        <input type="text" id="mg-countdown-title" 
                                               value="<?php
                                                    // v2.9.174 — le champ montre le titre que verra le visiteur
                                                    // (« Back in » en mode Maintenance, « Launching in » en Coming Soon).
                                                    $mgenius_cd_title = $settings['countdown_title'] ?? __('Launching in', '1001web-maintenance-launch-pages');
                                                    if ('coming_soon' !== ($settings['page_mode'] ?? 'maintenance') && __('Launching in', '1001web-maintenance-launch-pages') === $mgenius_cd_title) {
                                                        $mgenius_cd_title = __('Back in', '1001web-maintenance-launch-pages');
                                                    }
                                                    echo esc_attr($mgenius_cd_title);
                                               ?>"
                                               placeholder="<?php esc_attr_e('Back in', '1001web-maintenance-launch-pages'); ?>">
                                    </div>

                                    <div class="mg-form-group">
                                        <label for="mg-countdown-end-text"><?php esc_html_e('Message when countdown ends', '1001web-maintenance-launch-pages'); ?></label>
                                        <input type="text" id="mg-countdown-end-text" 
                                               value="<?php echo esc_attr($settings['countdown_end_text'] ?? __('The site is now online!', '1001web-maintenance-launch-pages')); ?>"
                                               placeholder="<?php esc_attr_e('The site is now online!', '1001web-maintenance-launch-pages'); ?>">
                                    </div>

                                    <div class="mg-form-group">
                                        <label for="mg-countdown-style"><?php esc_html_e('Display style', '1001web-maintenance-launch-pages'); ?></label>
                                        <select id="mg-countdown-style">
                                            <option value="boxes" <?php selected($settings['countdown_style'] ?? 'boxes', 'boxes'); ?>>📦 <?php esc_html_e('Boxes (modern)', '1001web-maintenance-launch-pages'); ?></option>
                                            <option value="minimal" <?php selected($settings['countdown_style'] ?? 'boxes', 'minimal'); ?>>✨ <?php esc_html_e('Minimal', '1001web-maintenance-launch-pages'); ?></option>
                                            <option value="circles" <?php selected($settings['countdown_style'] ?? 'boxes', 'circles'); ?>>⭕ <?php esc_html_e('Circles', '1001web-maintenance-launch-pages'); ?></option>
                                        </select>
                                    </div>

                                    <div class="mg-separator" style="margin: 15px 0;"></div>
                                    <p class="mg-field-description" style="margin-bottom: 10px;"><strong><?php esc_html_e('Display:', '1001web-maintenance-launch-pages'); ?></strong></p>
                                    
                                    <div class="mg-form-row" style="flex-wrap: wrap; gap: 15px;">
                                        <label class="mg-checkbox-label" style="flex: none;">
                                            <input type="checkbox" id="mg-countdown-show-days" 
                                                   <?php checked($settings['countdown_show_days'] ?? true, true); ?>>
                                            <?php esc_html_e('Days', '1001web-maintenance-launch-pages'); ?>
                                        </label>
                                        <label class="mg-checkbox-label" style="flex: none;">
                                            <input type="checkbox" id="mg-countdown-show-hours" 
                                                   <?php checked($settings['countdown_show_hours'] ?? true, true); ?>>
                                            <?php esc_html_e('Hours', '1001web-maintenance-launch-pages'); ?>
                                        </label>
                                        <label class="mg-checkbox-label" style="flex: none;">
                                            <input type="checkbox" id="mg-countdown-show-minutes" 
                                                   <?php checked($settings['countdown_show_minutes'] ?? true, true); ?>>
                                            <?php esc_html_e('Minutes', '1001web-maintenance-launch-pages'); ?>
                                        </label>
                                        <label class="mg-checkbox-label" style="flex: none;">
                                            <input type="checkbox" id="mg-countdown-show-seconds" 
                                                   <?php checked($settings['countdown_show_seconds'] ?? true, true); ?>>
                                            <?php esc_html_e('Seconds', '1001web-maintenance-launch-pages'); ?>
                                        </label>
                                    </div>

                                    <div class="mg-countdown-preview" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 20px; border-radius: 12px; margin-top: 20px; text-align: center;">
                                        <p style="color: rgba(255,255,255,0.8); margin: 0 0 10px; font-size: 14px;"><?php esc_html_e('Preview — time left until the end you chose', '1001web-maintenance-launch-pages'); ?></p>
                                        <div style="display: flex; justify-content: center; gap: 10px;">
                                            <div style="background: rgba(255,255,255,0.2); padding: 15px 20px; border-radius: 8px; min-width: 60px;">
                                                <div style="font-size: 28px; font-weight: bold; color: #fff;" data-mg-cd="d">00</div>
                                                <div style="font-size: 11px; color: rgba(255,255,255,0.7); text-transform: uppercase;"><?php esc_html_e('Days', '1001web-maintenance-launch-pages'); ?></div>
                                            </div>
                                            <div style="background: rgba(255,255,255,0.2); padding: 15px 20px; border-radius: 8px; min-width: 60px;">
                                                <div style="font-size: 28px; font-weight: bold; color: #fff;" data-mg-cd="h">00</div>
                                                <div style="font-size: 11px; color: rgba(255,255,255,0.7); text-transform: uppercase;"><?php esc_html_e('Hours', '1001web-maintenance-launch-pages'); ?></div>
                                            </div>
                                            <div style="background: rgba(255,255,255,0.2); padding: 15px 20px; border-radius: 8px; min-width: 60px;">
                                                <div style="font-size: 28px; font-weight: bold; color: #fff;" data-mg-cd="m">00</div>
                                                <div style="font-size: 11px; color: rgba(255,255,255,0.7); text-transform: uppercase;"><?php esc_html_e('Min', '1001web-maintenance-launch-pages'); ?></div>
                                            </div>
                                            <div style="background: rgba(255,255,255,0.2); padding: 15px 20px; border-radius: 8px; min-width: 60px;">
                                                <div style="font-size: 28px; font-weight: bold; color: #fff;" data-mg-cd="s">00</div>
                                                <div style="font-size: 11px; color: rgba(255,255,255,0.7); text-transform: uppercase;"><?php esc_html_e('Sec', '1001web-maintenance-launch-pages'); ?></div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="mg-separator" style="margin: 20px 0;"></div>
                                    
                                    <!-- Option désactivation automatique -->
                                    <div class="mg-form-group">
                                        <label class="mg-checkbox-label">
                                            <input type="checkbox" id="mg-countdown-auto-disable" 
                                                   <?php checked($settings['countdown_auto_disable'] ?? true, true); ?>>
                                            🚀 <strong><?php esc_html_e('Automatically disable maintenance when countdown ends', '1001web-maintenance-launch-pages'); ?></strong>
                                        </label>
                                        <p class="mg-field-description" style="margin-left: 25px;">
                                            ✅ <?php esc_html_e('The site will be automatically accessible', '1001web-maintenance-launch-pages'); ?><br>
                                            <span id="mg-cd-emails-line"<?php echo empty($settings['notification_enabled']) ? ' hidden' : ''; ?>>✅ <?php esc_html_e('Notification emails will be sent to subscribers', '1001web-maintenance-launch-pages'); ?><br></span>
                                            ✅ <?php esc_html_e('Visitors will be redirected to the live site', '1001web-maintenance-launch-pages'); ?>
                                        </p>
                                    </div>
                                    
                                    <div class="mg-info-box" style="background: #fff3cd; border-left: 4px solid #ffc107; padding: 12px; border-radius: 4px; margin-top: 10px;">
                                        <p style="margin: 0; font-size: 13px; color: #856404;">
                                            <strong>💡 <?php esc_html_e('Tip:', '1001web-maintenance-launch-pages'); ?></strong> <?php esc_html_e('If you are not sure the site will be ready on time, disable this option. You can manually disable maintenance when everything is ready.', '1001web-maintenance-launch-pages'); ?>
                                        </p>
                                    </div>
                                </div>
                                </div><!-- Fin wrapper countdown -->

                                    </div>
                                </div><!-- Fin ACCORDION Countdown -->

                                <!-- Boutons d'action -->
                                <div class="mg-form-actions">
                                    <button type="button" class="mg-btn mg-btn-secondary" id="mg-preview-btn" title="<?php esc_attr_e('Preview the page in a new tab', '1001web-maintenance-launch-pages'); ?>">
                                        <?php esc_html_e('Preview', '1001web-maintenance-launch-pages'); ?>
                                    </button>
                                    <p class="mg-autosave-note" aria-live="polite"><span class="mg-autosave-dot" aria-hidden="true"></span><span class="mg-autosave-text"><?php esc_html_e('Changes are saved automatically.', '1001web-maintenance-launch-pages'); ?></span></p>
                                </div>

                            </form>

                        </div>
                    </div>
                </div>

                <!-- Onglet Personnalisation -->
                <div class="mg-tab-content" id="tab-design" style="display:none;">
                    <div class="mg-card">
                        <div class="mg-card-header">
                            <h2><?php esc_html_e('Page Customization', '1001web-maintenance-launch-pages'); ?></h2>
                            <div class="mg-accordion-controls">
                                <button type="button" class="mg-btn mg-btn-sm mg-btn-expand-all"><?php esc_html_e('Expand All', '1001web-maintenance-launch-pages'); ?></button>
                                <button type="button" class="mg-btn mg-btn-sm mg-btn-collapse-all"><?php esc_html_e('Collapse All', '1001web-maintenance-launch-pages'); ?></button>
                            </div>
                        </div>
                        <div class="mg-card-body">


                            <!-- v2.9.176 — STYLES : les mêmes 9 que l'assistant, en premier (mode Simple) -->
                            <div class="mg-styles-section" id="mg-styles-section">
                                <div class="mg-themes-header">
                                    <h3 class="mg-themes-title mg-styles-title">🎨 <?php esc_html_e('Styles', '1001web-maintenance-launch-pages'); ?></h3>
                                    <span class="mg-themes-sub"><?php esc_html_e('Colors and background photo in one click. Your fonts and logo stay as they are.', '1001web-maintenance-launch-pages'); ?></span>
                                </div>
                                <div class="mg-presets-grid mg-styles-grid">
                                    <?php foreach ( $mgenius_style_keys as $mgenius_sk ) :
                                        if ( ! isset( $presets[ $mgenius_sk ] ) ) { continue; }
                                        $mgenius_sp = $presets[ $mgenius_sk ];
                                        $mgenius_sbg = 'background: linear-gradient(135deg, ' . $mgenius_sp['bg_color_1'] . ' 0%, ' . $mgenius_sp['bg_color_2'] . ' 100%);';
                                        if ( ! empty( $mgenius_sp['bg_image_url'] ) ) {
                                            $mgenius_sbg .= ' background-image: url(' . esc_url( $mgenius_sp['bg_image_url'] ) . '); background-size: cover; background-position: center;';
                                        }
                                    ?>
                                    <button type="button" class="mg-preset-btn" data-preset="<?php echo esc_attr( $mgenius_sk ); ?>">
                                        <div class="mg-preset-preview mg-style-preview" style="<?php echo esc_attr( $mgenius_sbg ); ?>"></div>
                                        <span class="mg-preset-name"><?php echo esc_html( $mgenius_sp['name'] ); ?></span>
                                    </button>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <!-- THÈMES COMPLETS : mode Expert depuis v2.9.176 (police, mise en page et animations en plus) -->
                            <div class="mg-themes-section" id="mg-themes-section" data-mg-level="advanced">
                                <div class="mg-themes-header">
                                    <span class="mg-themes-title">🧩 <?php esc_html_e('Complete layouts', '1001web-maintenance-launch-pages'); ?></span>
                                    <span class="mg-themes-sub"><?php esc_html_e('Colors, fonts, layout and animations in one click.', '1001web-maintenance-launch-pages'); ?></span>
                                    <span class="mg-info-tooltip" data-tooltip="<?php esc_attr_e('Applies a complete configuration — colors, fonts, layout and animations. Your texts, logo and advanced settings are never modified. Reversible with one click.', '1001web-maintenance-launch-pages'); ?>" data-tooltip-pos="bottom">?</span>
                                    <?php if ($mgenius_has_snapshot): ?>
                                    <button type="button" class="mg-btn mg-btn-sm mg-btn-secondary" id="mg-revert-theme" title="<?php esc_attr_e('Restore the design you had before applying themes. Your own background image stays.', '1001web-maintenance-launch-pages'); ?>">
                                        ↩ <?php esc_html_e('Restore my design', '1001web-maintenance-launch-pages'); ?>
                                    </button>
                                    <?php endif; ?>
                                </div>
                                <div class="mg-themes-grid" role="list">
                                <?php foreach ($mgenius_themes as $t_id => $theme):
                                    $is_active = ($mgenius_active_theme === $t_id);
                                    $from      = esc_attr($theme['css_preview']['from']);
                                    $to        = esc_attr($theme['css_preview']['to']);
                                    $accent    = esc_attr($theme['css_preview']['accent']);
                                ?>
                                    <button
                                        type="button"
                                        class="mg-theme-card<?php echo esc_attr( $is_active ? ' is-active' : '' ); ?>"
                                        data-theme-id="<?php echo esc_attr($t_id); ?>"
                                        aria-label="<?php
                                            /* translators: %s: theme label */
                                            echo esc_attr(sprintf(__('Apply theme %s', '1001web-maintenance-launch-pages'), $theme['label']));
                                        ?>"
                                        role="listitem"
                                    >
                                        <div class="mg-theme-preview" style="background: linear-gradient(135deg, <?php echo esc_attr($from); ?> 0%, <?php echo esc_attr($to); ?> 100%);" aria-hidden="true">
                                            <span class="mg-theme-aa" style="color: <?php echo esc_attr($accent); ?>; font-family: '<?php echo esc_attr($theme['font_preview']); ?>', sans-serif;">Aa</span>
                                            <span class="mg-theme-dot" style="background: <?php echo esc_attr($accent); ?>;"></span>
                                        </div>
                                        <div class="mg-theme-info">
                                            <strong class="mg-theme-label"><?php echo esc_html($theme['label']); ?></strong>
                                            <?php if ($is_active): ?>
                                            <span class="mg-theme-active-badge"><?php esc_html_e('applied', '1001web-maintenance-launch-pages'); ?></span>
                                            <?php endif; ?>
                                            <span class="mg-theme-desc"><?php echo esc_html($theme['description']); ?></span>
                                        </div>
                                    </button>
                                <?php endforeach; ?>
                                </div>
                            </div>
                            <!-- /Thèmes complets -->

                            <div class="mg-group-heading"><span><?php esc_html_e('Identity', '1001web-maintenance-launch-pages'); ?></span></div>
                            <!-- ACCORDION: Logo -->
                            <div class="mg-accordion is-open">
                                <div class="mg-accordion-header">
                                    <span class="mg-accordion-arrow">▶</span>
                                    <h3 class="mg-accordion-title">🖼️ <?php esc_html_e('Logo', '1001web-maintenance-launch-pages'); ?></h3>
                                    <span class="mg-accordion-tooltip" title="<?php esc_attr_e('Add your logo to personalize the maintenance page with your brand identity.', '1001web-maintenance-launch-pages'); ?>">?</span>
                                    <?php if (!empty($settings['logo_url'])): ?>
                                    <span class="mg-accordion-badge mg-badge-ok">✓</span>
                                    <?php else: ?>
                                    <span class="mg-accordion-badge mg-badge-default">○</span>
                                    <?php endif; ?>
                                </div>
                                <div class="mg-accordion-body" style="display:block;">

                            <!-- Logo (déplacé ici) -->
                            <div class="mg-form-group">
                                <label><?php esc_html_e('Your site logo', '1001web-maintenance-launch-pages'); ?></label>
                                <p class="mg-field-description"><?php esc_html_e('Add your logo to personalize the maintenance page', '1001web-maintenance-launch-pages'); ?></p>
                                <div class="mg-logo-upload">
                                    <input type="hidden" id="mg-logo-url" name="logo_url" value="<?php echo esc_url($settings['logo_url']); ?>">

                                    <div class="mg-logo-preview" id="mg-logo-preview" style="<?php echo empty($settings['logo_url']) ? 'display:none;' : ''; ?>">
                                        <img src="<?php echo esc_url($settings['logo_url']); ?>" alt="<?php esc_attr_e('Logo preview', '1001web-maintenance-launch-pages'); ?>">
                                    </div>
                                    
                                    <div class="mg-logo-placeholder" id="mg-logo-placeholder" style="<?php echo !empty($settings['logo_url']) ? 'display:none;' : ''; ?>">
                                        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#ccc" stroke-width="1.5">
                                            <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
                                            <circle cx="8.5" cy="8.5" r="1.5"/>
                                            <polyline points="21 15 16 10 5 21"/>
                                        </svg>
                                        <p><?php esc_html_e('No logo selected', '1001web-maintenance-launch-pages'); ?></p>
                                    </div>

                                    <div class="mg-logo-buttons">
                                        <button type="button" class="mg-btn mg-btn-secondary" id="mg-upload-logo" title="<?php esc_attr_e('Upload a logo from your library', '1001web-maintenance-launch-pages'); ?>">
                                            <?php esc_html_e('Choose a logo', '1001web-maintenance-launch-pages'); ?>
                                        </button>
                                        <button type="button" class="mg-btn mg-btn-danger" id="mg-remove-logo" title="<?php esc_attr_e('Remove current logo', '1001web-maintenance-launch-pages'); ?>" style="<?php echo empty($settings['logo_url']) ? 'display:none;' : ''; ?>">
                                            <?php esc_html_e('Remove', '1001web-maintenance-launch-pages'); ?>
                                        </button>
                                    </div>
                                    
                                    <!-- Taille du logo -->
                                    <div class="mg-form-group" id="mg-logo-size-container" style="margin-top: 15px;<?php echo empty($settings['logo_url']) ? ' display:none;' : ''; ?>">
                                        <label for="mg-logo-size"><?php esc_html_e('Logo size', '1001web-maintenance-launch-pages'); ?></label>
                                        <div class="mg-range-container">
                                            <input type="range" id="mg-logo-size" min="50" max="300" value="<?php echo esc_attr($settings['logo_size'] ?? 150); ?>">
                                            <span class="mg-range-value"><?php echo esc_html($settings['logo_size'] ?? 150); ?>px</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                                </div>
                            </div><!-- Fin ACCORDION Logo -->

                            <!-- ARRIÈRE-PLAN UNIFIÉ (sélecteur de type) -->
                            <div class="mg-bg-unified" id="mg-bg-unified">
                                <div class="mg-bg-unified-head">
                                    <button type="button" class="mg-bg-toggle" aria-expanded="false">
                                        <span class="mg-accordion-arrow">▶</span>
                                        <h3 class="mg-bg-unified-title">🌅 <?php esc_html_e('Background', '1001web-maintenance-launch-pages'); ?></h3>
                                    </button>
                                    <div class="mg-bg-switch" role="tablist" aria-label="<?php esc_attr_e('Background type', '1001web-maintenance-launch-pages'); ?>">
                                        <button type="button" class="mg-bg-seg" data-mg-level="advanced" data-bg-type="preset" title="<?php esc_attr_e('Designs you saved, to reuse or export', '1001web-maintenance-launch-pages'); ?>">💾 <?php esc_html_e('My presets', '1001web-maintenance-launch-pages'); ?></button>
                                        <button type="button" class="mg-bg-seg is-active" data-bg-type="gradient" title="<?php esc_attr_e('Custom two-color gradient background', '1001web-maintenance-launch-pages'); ?>">🌈 <?php esc_html_e('Gradient', '1001web-maintenance-launch-pages'); ?></button>
                                        <button type="button" class="mg-bg-seg" data-bg-type="image" title="<?php esc_attr_e('Custom background image', '1001web-maintenance-launch-pages'); ?>">🖼️ <?php esc_html_e('Image', '1001web-maintenance-launch-pages'); ?></button>
                                        <button type="button" class="mg-bg-seg" data-bg-type="video" title="<?php esc_attr_e('Background video (YouTube or Vimeo)', '1001web-maintenance-launch-pages'); ?>">🎥 <?php esc_html_e('Video', '1001web-maintenance-launch-pages'); ?></button>
                                        <button type="button" class="mg-bg-seg" data-bg-type="animation" title="<?php esc_attr_e('Lottie animation', '1001web-maintenance-launch-pages'); ?>">✨ <?php esc_html_e('Animation', '1001web-maintenance-launch-pages'); ?></button>
                                    </div>
                                </div>
                                <div class="mg-bg-host" id="mg-bg-host"><!-- .mg-bg-panel déplacés ici par admin.js --></div>
                            </div>
                            <!-- /Arrière-plan unifié -->

                            <!-- v2.9.176 : la grille des styles est en tête d'Apparence (une seule) -->

                            <!-- ACCORDION: Couleurs -->
                            <div class="mg-accordion is-open mg-bg-panel" data-bg-type="gradient">
                                <div class="mg-accordion-header">
                                    <span class="mg-accordion-arrow">▶</span>
                                    <h3 class="mg-accordion-title">🎨 <?php esc_html_e('Custom Colors', '1001web-maintenance-launch-pages'); ?></h3>
                                    <span class="mg-accordion-tooltip" title="<?php esc_attr_e('Customize background, title, message and button colors with adjustable opacity.', '1001web-maintenance-launch-pages'); ?>">?</span>
                                    <span class="mg-accordion-badge mg-badge-ok">✓</span>
                                </div>
                                <div class="mg-accordion-body" style="display:block;">
                                    <?php // Une image ou une video de fond couvre le degrade : on le dit. ?>
                                    <div class="mg-bg-cover-notice" id="mg-bg-cover-notice" hidden>
                                        <span id="mg-bg-cover-text" data-image="<?php esc_attr_e('A background image is active and covers this gradient.', '1001web-maintenance-launch-pages'); ?>" data-video="<?php esc_attr_e('A background video is active and covers this gradient.', '1001web-maintenance-launch-pages'); ?>"></span>
                                        <button type="button" class="mg-btn mg-btn-sm mg-btn-primary" id="mg-bg-use-gradient"><?php esc_html_e('Use the gradient', '1001web-maintenance-launch-pages'); ?></button>
                                    </div>


                            <div class="mg-form-row">
                                <div class="mg-form-group mg-half">
                                    <label for="mg-bg-color-1"><?php esc_html_e('Background color 1', '1001web-maintenance-launch-pages'); ?></label>
                                    <input type="text" id="mg-bg-color-1" class="mg-color-picker" value="<?php echo esc_attr($settings['bg_color_1']); ?>">
                                    <div class="mg-opacity-control">
                                        <label><?php esc_html_e('Background color 1 opacity:', '1001web-maintenance-launch-pages'); ?> <span id="mg-bg1-opacity-val"><?php echo esc_html( $bg1_opacity ); ?>%</span></label>
                                        <input type="range" class="mg-opacity-slider mg-range-slider" min="0" max="100" value="<?php echo esc_attr( $bg1_opacity ); ?>" data-target="mg-bg1-opacity-val" id="mg-bg1-opacity">
                                    </div>
                                </div>
                                <div class="mg-form-group mg-half">
                                    <label for="mg-bg-color-2"><?php esc_html_e('Background color 2', '1001web-maintenance-launch-pages'); ?></label>
                                    <input type="text" id="mg-bg-color-2" class="mg-color-picker" value="<?php echo esc_attr($settings['bg_color_2']); ?>">
                                    <div class="mg-opacity-control">
                                        <label><?php esc_html_e('Background color 2 opacity:', '1001web-maintenance-launch-pages'); ?> <span id="mg-bg2-opacity-val"><?php echo esc_html( $bg2_opacity ); ?>%</span></label>
                                        <input type="range" class="mg-opacity-slider mg-range-slider" min="0" max="100" value="<?php echo esc_attr( $bg2_opacity ); ?>" data-target="mg-bg2-opacity-val" id="mg-bg2-opacity">
                                    </div>
                                </div>
                            </div>

                            <div class="mg-form-row">
                                <div class="mg-form-group mg-half">
                                    <label for="mg-title-color"><?php esc_html_e('Title color', '1001web-maintenance-launch-pages'); ?></label>
                                    <input type="text" id="mg-title-color" class="mg-color-picker" value="<?php echo esc_attr($settings['title_color']); ?>">
                                    <div class="mg-opacity-control">
                                        <label><?php esc_html_e('Title opacity:', '1001web-maintenance-launch-pages'); ?> <span id="mg-title-opacity-val"><?php echo esc_html( $title_opacity ); ?>%</span></label>
                                        <input type="range" class="mg-opacity-slider mg-range-slider" min="0" max="100" value="<?php echo esc_attr( $title_opacity ); ?>" data-target="mg-title-opacity-val" id="mg-title-opacity">
                                    </div>
                                </div>
                                <div class="mg-form-group mg-half">
                                    <label for="mg-message-color"><?php esc_html_e('Message color', '1001web-maintenance-launch-pages'); ?></label>
                                    <input type="text" id="mg-message-color" class="mg-color-picker" value="<?php echo esc_attr($settings['message_color']); ?>">
                                    <div class="mg-opacity-control">
                                        <label><?php esc_html_e('Message opacity:', '1001web-maintenance-launch-pages'); ?> <span id="mg-message-opacity-val"><?php echo esc_html( $message_opacity ); ?>%</span></label>
                                        <input type="range" class="mg-opacity-slider mg-range-slider" min="0" max="100" value="<?php echo esc_attr( $message_opacity ); ?>" data-target="mg-message-opacity-val" id="mg-message-opacity">
                                    </div>
                                </div>
                            </div>

                            <div class="mg-form-group" style="max-width: 300px;">
                                <label for="mg-button-color"><?php esc_html_e('Button color', '1001web-maintenance-launch-pages'); ?></label>
                                <input type="text" id="mg-button-color" class="mg-color-picker" value="<?php echo esc_attr($settings['button_color']); ?>">
                                <div class="mg-opacity-control">
                                    <label><?php esc_html_e('Button opacity:', '1001web-maintenance-launch-pages'); ?> <span id="mg-button-opacity-val"><?php echo esc_html( $button_opacity ); ?>%</span></label>
                                    <input type="range" class="mg-opacity-slider mg-range-slider" min="0" max="100" value="<?php echo esc_attr( $button_opacity ); ?>" data-target="mg-button-opacity-val" id="mg-button-opacity">
                                </div>
                            </div>

                                </div>
                            </div><!-- Fin ACCORDION Couleurs -->

                            <!-- ACCORDION: Image de fond -->
                            <div class="mg-accordion mg-bg-panel" data-bg-type="image">
                                <div class="mg-accordion-header">
                                    <span class="mg-accordion-arrow">▶</span>
                                    <h3 class="mg-accordion-title">🖼️ <?php esc_html_e('Background Image', '1001web-maintenance-launch-pages'); ?></h3>
                                    <span class="mg-accordion-tooltip" title="<?php esc_attr_e('Add a custom background image with gradient overlay opacity control.', '1001web-maintenance-launch-pages'); ?>">?</span>
                                    <?php if (!empty($settings['bg_image_url'])): ?>
                                    <span class="mg-accordion-badge mg-badge-ok">✓</span>
                                    <?php else: ?>
                                                                        <?php endif; ?>
                                </div>
                                <div class="mg-accordion-body">

                            <!-- Image de fond -->
                            <div style="position: relative;">

                            <div class="mg-form-group">
                                <label class="mg-checkbox-label">
                                    <input type="checkbox" id="mg-bg-image-enabled" <?php checked(!empty($settings['bg_image_enabled']), true); ?>>
                                    <?php esc_html_e('Use a background image', '1001web-maintenance-launch-pages'); ?>
                                </label>
                            </div>

                            <div id="mg-bg-image-group" style="<?php echo (empty($settings['bg_image_url']) && empty($settings['bg_image_enabled'])) ? 'display:none;' : ''; ?>">
                                <div class="mg-logo-upload">
                                    <input type="hidden" id="mg-bg-image-url" name="bg_image_url" value="<?php echo esc_url($settings['bg_image_url'] ?? ''); ?>">

                                    <?php if (!empty($settings['bg_image_url'])): ?>
                                    <div class="mg-bg-image-preview" id="mg-bg-image-preview">
                                        <img src="<?php echo esc_url($settings['bg_image_url']); ?>" alt="<?php esc_attr_e('Background', '1001web-maintenance-launch-pages'); ?>">
                                    </div>
                                    <?php endif; ?>

                                    <div class="mg-logo-buttons">
                                        <button type="button" class="mg-btn mg-btn-secondary" id="mg-upload-bg-image">
                                            <?php esc_html_e('Choose an image', '1001web-maintenance-launch-pages'); ?>
                                        </button>
                                        <button type="button" class="mg-btn mg-btn-danger" id="mg-remove-bg-image" style="<?php echo empty($settings['bg_image_url']) ? 'display:none;' : ''; ?>">
                                            <?php esc_html_e('Remove', '1001web-maintenance-launch-pages'); ?>
                                        </button>
                                    </div>
                                </div>

                                <div class="mg-opacity-control" style="margin-top: 15px;">
                                    <label><?php esc_html_e('Overlay opacity:', '1001web-maintenance-launch-pages'); ?> <span id="mg-bg-overlay-val"><?php echo esc_html( $bg_overlay ); ?>%</span></label>
                                    <input type="range" class="mg-opacity-slider mg-range-slider" min="0" max="100" value="<?php echo esc_attr( $bg_overlay ); ?>" data-target="mg-bg-overlay-val" id="mg-bg-overlay-opacity">
                                </div>
                            </div>
                            </div><!-- Fin image fond -->

                                </div>
                            </div><!-- Fin ACCORDION Image de fond -->

                            <div class="mg-group-heading"><span><?php esc_html_e('Layout &amp; text', '1001web-maintenance-launch-pages'); ?></span></div>
                            <!-- ACCORDION: Conteneur -->
                            <div data-mg-level="advanced" class="mg-accordion">
                                <div class="mg-accordion-header">
                                    <span class="mg-accordion-arrow">▶</span>
                                    <h3 class="mg-accordion-title">📦 <?php esc_html_e('Container style', '1001web-maintenance-launch-pages'); ?></h3>
                                    <span class="mg-accordion-tooltip" title="<?php esc_attr_e('Customize the central block appearance: background color, shadow and dimensions.', '1001web-maintenance-launch-pages'); ?>">?</span>
                                    <span class="mg-accordion-badge mg-badge-ok">✓</span>
                                </div>
                                <div class="mg-accordion-body">

                            <div class="mg-form-row">
                                <div class="mg-form-group mg-half">
                                    <label for="mg-container-bg-color"><?php esc_html_e('Background color', '1001web-maintenance-launch-pages'); ?></label>
                                    <input type="text" id="mg-container-bg-color" class="mg-color-picker" value="<?php echo esc_attr($container_bg); ?>">
                                    <div class="mg-opacity-control">
                                        <label><?php esc_html_e('Card opacity:', '1001web-maintenance-launch-pages'); ?> <span id="mg-container-opacity-val"><?php echo esc_html( $container_opacity ); ?>%</span></label>
                                        <input type="range" class="mg-opacity-slider mg-range-slider" min="0" max="100" value="<?php echo esc_attr( $container_opacity ); ?>" data-target="mg-container-opacity-val" id="mg-container-opacity">
                                    </div>
                                </div>
                            </div>

                            <div class="mg-form-group">
                                <label class="mg-checkbox-label">
                                    <input type="checkbox" id="mg-container-shadow" <?php checked($container_shadow, true); ?>>
                                    <?php esc_html_e('Enable drop shadow', '1001web-maintenance-launch-pages'); ?>
                                </label>
                            </div>

                            <div id="mg-container-shadow-group" style="<?php echo !$container_shadow ? 'display:none;' : ''; ?>">
                                <div class="mg-opacity-control">
                                    <label><?php esc_html_e('Shadow intensity:', '1001web-maintenance-launch-pages'); ?> <span id="mg-shadow-intensity-val"><?php echo esc_html( $container_shadow_intensity ); ?>%</span></label>
                                    <input type="range" class="mg-opacity-slider mg-range-slider" min="0" max="100" value="<?php echo esc_attr( $container_shadow_intensity ); ?>" data-target="mg-shadow-intensity-val" id="mg-shadow-intensity">
                                </div>
                            </div>

                            <div class="mg-separator"></div>

                            <!-- Dimensions -->
                            <h3 class="mg-section-title">
                                <?php esc_html_e('Container dimensions', '1001web-maintenance-launch-pages'); ?>
                                <span class="mg-info-tooltip" data-tooltip="<?php esc_attr_e('Adjust the maximum width, inner padding and corner radius of the container.', '1001web-maintenance-launch-pages'); ?>" data-tooltip-pos="right">?</span>
                            </h3>

                            <div class="mg-form-group">
                                <label><?php esc_html_e('Maximum width:', '1001web-maintenance-launch-pages'); ?> <span id="mg-max-width-val"><?php echo esc_html( $container_max_width ); ?>px</span></label>
                                <input type="range" class="mg-range-slider mg-opacity-slider" min="400" max="1000" value="<?php echo esc_attr( $container_max_width ); ?>" data-target="mg-max-width-val" id="mg-container-max-width">
                            </div>

                            <div class="mg-form-group">
                                <label><?php esc_html_e('Inner padding:', '1001web-maintenance-launch-pages'); ?> <span id="mg-padding-val"><?php echo esc_html( $container_padding ); ?>px</span></label>
                                <input type="range" class="mg-range-slider mg-opacity-slider" min="20" max="100" value="<?php echo esc_attr( $container_padding ); ?>" data-target="mg-padding-val" id="mg-container-padding">
                            </div>

                            <div class="mg-form-group">
                                <label><?php esc_html_e('Corner radius:', '1001web-maintenance-launch-pages'); ?> <span id="mg-radius-val"><?php echo esc_html( $container_border_radius ); ?>px</span></label>
                                <input type="range" class="mg-range-slider mg-opacity-slider" min="0" max="50" value="<?php echo esc_attr( $container_border_radius ); ?>" data-target="mg-radius-val" id="mg-container-radius">
                            </div>

                                </div>
                            </div><!-- Fin ACCORDION Conteneur -->

                            <!-- ACCORDION: Typographie -->
                            <div class="mg-accordion">
                                <div class="mg-accordion-header">
                                    <span class="mg-accordion-arrow">▶</span>
                                    <h3 class="mg-accordion-title">🔤 <?php esc_html_e('Typography', '1001web-maintenance-launch-pages'); ?></h3>
                                    <span class="mg-accordion-tooltip" title="<?php esc_attr_e('Choose the fonts for the title and the message. All fonts are included in the plugin, nothing is loaded from Google. Font sizes are adjustable below.', '1001web-maintenance-launch-pages'); ?>">?</span>
                                    <span class="mg-accordion-badge mg-badge-ok">✓</span>
                                </div>
                                <div class="mg-accordion-body">

                            <div class="mg-form-row">
                                <div class="mg-form-group mg-half">
                                    <label for="mg-title-font"><?php esc_html_e('Title font', '1001web-maintenance-launch-pages'); ?></label>
                                    <select id="mg-title-font">
                                        <?php foreach ($fonts as $font): ?>
                                        <option value="<?php echo esc_attr($font); ?>" <?php selected($title_font, $font); ?>><?php echo esc_html($font); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="mg-form-group mg-half">
                                    <label for="mg-message-font"><?php esc_html_e('Message font', '1001web-maintenance-launch-pages'); ?></label>
                                    <select id="mg-message-font">
                                        <?php foreach ($fonts as $font): ?>
                                        <option value="<?php echo esc_attr($font); ?>" <?php selected($message_font, $font); ?>><?php echo esc_html($font); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <!-- Tailles de police -->
                            <div class="mg-form-row" style="margin-top: 15px;">
                                <div class="mg-form-group mg-half">
                                    <label for="mg-title-size">
                                        <?php esc_html_e('Title size (H1)', '1001web-maintenance-launch-pages'); ?>
                                    </label>
                                    <div class="mg-range-container">
                                        <input type="range" id="mg-title-size" min="24" max="72" value="<?php echo esc_attr($settings['title_size'] ?? 42); ?>">
                                        <span class="mg-range-value"><?php echo esc_html($settings['title_size'] ?? 42); ?>px</span>
                                    </div>
                                </div>
                                <div class="mg-form-group mg-half">
                                    <label for="mg-message-size">
                                        <?php esc_html_e('Message size', '1001web-maintenance-launch-pages'); ?>
                                    </label>
                                    <div class="mg-range-container">
                                        <input type="range" id="mg-message-size" min="12" max="36" value="<?php echo esc_attr($settings['message_size'] ?? 18); ?>">
                                        <span class="mg-range-value"><?php echo esc_html($settings['message_size'] ?? 18); ?>px</span>
                                    </div>
                                </div>
                            </div>
                            <div style="text-align: right; margin-top: 10px;">
                                <button type="button" class="mg-btn mg-btn-secondary mg-btn-sm" id="mg-reset-font-sizes" title="<?php esc_attr_e('Reset to default values', '1001web-maintenance-launch-pages'); ?>">
                                    ↩ <?php esc_html_e('Reset H1/H2', '1001web-maintenance-launch-pages'); ?>
                                </button>
                            </div>
                            
                                </div>
                            </div><!-- Fin ACCORDION Typographie -->

                            <div class="mg-group-heading" data-mg-level="advanced"><span><?php esc_html_e('Effects', '1001web-maintenance-launch-pages'); ?></span></div>
                            <!-- ACCORDION: Animations -->
                            <div data-mg-level="advanced" class="mg-accordion">
                                <div class="mg-accordion-header">
                                    <span class="mg-accordion-arrow">▶</span>
                                    <h3 class="mg-accordion-title">✨ <?php esc_html_e('Animations', '1001web-maintenance-launch-pages'); ?></h3>
                                    <span class="mg-accordion-tooltip" title="<?php esc_attr_e('Add dynamic visual effects: fade, slide, bounce, zoom...', '1001web-maintenance-launch-pages'); ?>">?</span>
                                    <?php if (!empty($animation_enabled)): ?>
                                    <span class="mg-accordion-badge mg-badge-ok">✓</span>
                                    <?php else: ?>
                                    <span class="mg-accordion-badge mg-badge-default">○</span>
                                    <?php endif; ?>
                                </div>
                                <div class="mg-accordion-body">

                            <div class="mg-form-group">
                                <label class="mg-checkbox-label">
                                    <input type="checkbox" id="mg-animation-enabled" <?php checked($animation_enabled, true); ?>>
                                    <?php esc_html_e('Enable animations', '1001web-maintenance-launch-pages'); ?>
                                </label>
                            </div>

                            <div id="mg-animation-controls" style="<?php echo !$animation_enabled ? 'display:none;' : ''; ?>">
                                <div class="mg-form-row">
                                    <div class="mg-form-group mg-half">
                                        <label for="mg-logo-animation"><?php esc_html_e('Logo animation', '1001web-maintenance-launch-pages'); ?></label>
                                        <select id="mg-logo-animation">
                                            <?php foreach ($animations as $key => $name): ?>
                                            <option value="<?php echo esc_attr($key); ?>" <?php selected($logo_animation, $key); ?>><?php echo esc_html($name); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="mg-form-group mg-half">
                                        <label for="mg-text-animation"><?php esc_html_e('Text animation', '1001web-maintenance-launch-pages'); ?></label>
                                        <select id="mg-text-animation">
                                            <?php foreach ($animations as $key => $name): ?>
                                            <option value="<?php echo esc_attr($key); ?>" <?php selected($text_animation, $key); ?>><?php echo esc_html($name); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>

                                <div class="mg-form-row">
                                    <div class="mg-form-group mg-half">
                                        <label for="mg-button-animation"><?php esc_html_e('Button animation', '1001web-maintenance-launch-pages'); ?></label>
                                        <select id="mg-button-animation">
                                            <?php foreach ($animations as $key => $name): ?>
                                            <option value="<?php echo esc_attr($key); ?>" <?php selected($button_animation, $key); ?>><?php echo esc_html($name); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="mg-form-group mg-half">
                                        <label><?php esc_html_e('Duration:', '1001web-maintenance-launch-pages'); ?> <span id="mg-animation-duration-val"><?php echo esc_html( $animation_duration ); ?>ms</span></label>
                                        <input type="range" class="mg-range-slider mg-opacity-slider" min="200" max="2000" step="100" value="<?php echo esc_attr( $animation_duration ); ?>" data-target="mg-animation-duration-val" id="mg-animation-duration">
                                    </div>
                                </div>
                            </div>

                                </div>
                            </div><!-- Fin ACCORDION Animations -->

                            <!-- ACCORDION: Lottie -->
                            <div class="mg-accordion mg-bg-panel" data-bg-type="animation">
                                <div class="mg-accordion-header">
                                    <span class="mg-accordion-arrow">▶</span>
                                    <h3 class="mg-accordion-title">🎬 <?php esc_html_e('Lottie Animations', '1001web-maintenance-launch-pages'); ?></h3>
                                    <span class="mg-accordion-tooltip" title="<?php esc_attr_e('Add lightweight vector animations from LottieFiles.com', '1001web-maintenance-launch-pages'); ?>">?</span>
                                    <?php if (!empty($settings['lottie_enabled'])): ?>
                                    <span class="mg-accordion-badge mg-badge-ok">✓</span>
                                    <?php else: ?>
                                                                        <?php endif; ?>
                                </div>
                                <div class="mg-accordion-body">

                            <div style="position: relative;">

                            <div class="mg-form-group">
                                <label class="mg-checkbox-label">
                                    <input type="checkbox" id="mg-lottie-enabled" 
                                           <?php checked(!empty($settings['lottie_enabled']), true); ?>>
                                    <?php esc_html_e('Enable Lottie animation', '1001web-maintenance-launch-pages'); ?>
                                </label>
                            </div>

                            <div id="mg-lottie-options" style="<?php echo empty($settings['lottie_enabled']) ? 'display:none;' : ''; ?>">
                                
                                <div class="mg-form-group">
                                    <label>
                                        <?php esc_html_e('Animation source', '1001web-maintenance-launch-pages'); ?>
                                        <span class="mg-info-tooltip" data-tooltip="<?php esc_attr_e('Choose between uploading a JSON file or using an external URL', '1001web-maintenance-launch-pages'); ?>" data-tooltip-pos="right">?</span>
                                    </label>
                                    <div style="display: flex; gap: 15px; margin-top: 8px;">
                                        <label class="mg-checkbox-label" style="margin: 0;">
                                            <input type="radio" name="lottie_source" id="mg-lottie-source-upload" value="upload" 
                                                   <?php checked(empty($settings['lottie_url']) || strpos($settings['lottie_url'] ?? '', home_url()) !== false, true); ?>>
                                            📁 <?php esc_html_e('Upload a file', '1001web-maintenance-launch-pages'); ?>
                                        </label>
                                        <label class="mg-checkbox-label" style="margin: 0;">
                                            <input type="radio" name="lottie_source" id="mg-lottie-source-url" value="url"
                                                   <?php checked(!empty($settings['lottie_url']) && strpos($settings['lottie_url'] ?? '', home_url()) === false, true); ?>>
                                            🔗 <?php esc_html_e('External URL', '1001web-maintenance-launch-pages'); ?>
                                        </label>
                                    </div>
                                </div>

                                <!-- Option Upload avec Drag & Drop -->
                                <div id="mg-lottie-upload-section" class="mg-form-group">
                                    <label><?php esc_html_e('Lottie animation file (.json or .lottie)', '1001web-maintenance-launch-pages'); ?></label>
                                    
                                    <!-- Zone Drag & Drop -->
                                    <div id="mg-lottie-dropzone" class="mg-dropzone" style="
                                        border: 2px dashed #ccc;
                                        border-radius: 12px;
                                        padding: 30px;
                                        text-align: center;
                                        cursor: pointer;
                                        transition: all 0.3s ease;
                                        background: #fafafa;
                                        margin-top: 10px;
                                    ">
                                        <div id="mg-lottie-dropzone-content">
                                            <?php if (!empty($settings['lottie_url'])): ?>
                                            <div style="color: #27ae60; font-size: 14px;">
                                                ✅ <strong><?php echo esc_html(basename($settings['lottie_url'])); ?></strong>
                                            </div>
                                            <p style="color: #666; margin: 10px 0 0 0; font-size: 12px;"><?php esc_html_e('Drag a new file to replace', '1001web-maintenance-launch-pages'); ?></p>
                                            <?php else: ?>
                                            <div style="font-size: 40px; margin-bottom: 10px;">📁</div>
                                            <p style="color: #666; margin: 0; font-size: 14px;">
                                                <strong><?php esc_html_e('Drag and drop', '1001web-maintenance-launch-pages'); ?></strong> <?php esc_html_e('your .json or .lottie file here', '1001web-maintenance-launch-pages'); ?>
                                            </p>
                                            <p style="color: #999; margin: 5px 0 0 0; font-size: 12px;"><?php esc_html_e('or click to select', '1001web-maintenance-launch-pages'); ?></p>
                                            <?php endif; ?>
                                        </div>
                                        <div id="mg-lottie-upload-progress" style="display: none; margin-top: 15px;">
                                            <div style="background: #e0e0e0; border-radius: 10px; height: 8px; overflow: hidden;">
                                                <div id="mg-lottie-progress-bar" style="background: linear-gradient(90deg, #667eea, #764ba2); height: 100%; width: 0%; transition: width 0.3s;"></div>
                                            </div>
                                            <p style="color: #667eea; margin: 8px 0 0 0; font-size: 12px;">⏳ <?php esc_html_e('Uploading...', '1001web-maintenance-launch-pages'); ?></p>
                                        </div>
                                    </div>
                                    
                                    <!-- Input file caché -->
                                    <input type="file" id="mg-lottie-file-input" accept=".json,.lottie" style="display: none;">
                                    <input type="hidden" id="mg-lottie-url" name="lottie_url" value="<?php echo esc_attr($settings['lottie_url'] ?? ''); ?>">
                                    
                                    <!-- Bouton supprimer -->
                                    <div style="margin-top: 10px; <?php echo empty($settings['lottie_url']) ? 'display:none;' : ''; ?>" id="mg-lottie-actions">
                                        <button type="button" class="mg-btn mg-btn-danger" id="mg-remove-lottie">
                                            🗑️ <?php esc_html_e('Remove animation', '1001web-maintenance-launch-pages'); ?>
                                        </button>
                                    </div>
                                    
                                    <p class="mg-field-description" style="margin-top: 10px;">
                                        📥 <?php esc_html_e('Download free animations from', '1001web-maintenance-launch-pages'); ?> <?php // phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- Documentation hyperlink, no resource is loaded from this domain ?><a href="https://lottiefiles.com/free-animations" target="_blank" style="color: #667eea;">LottieFiles.com</a>
                                    </p>
                                </div>

                                <!-- Option URL externe -->
                                <div id="mg-lottie-url-section" class="mg-form-group" style="display: none;">
                                    <label for="mg-lottie-url-input">
                                        <?php esc_html_e('Animation URL (.json)', '1001web-maintenance-launch-pages'); ?>
                                    </label>
                                    <input type="url" id="mg-lottie-url-input" 
                                           placeholder="https://assets.lottiefiles.com/packages/xxx.json"
                                           value="<?php echo esc_attr($settings['lottie_url'] ?? ''); ?>">
                                    <p class="mg-field-description" style="margin-top: 5px; padding: 8px; background: #fff3cd; border-radius: 4px; color: #856404;">
                                        ⚠️ <?php esc_html_e('The URL must point directly to a .json file', '1001web-maintenance-launch-pages'); ?>
                                    </p>
                                    <?php
                                    // Mode RGPD : les animations hebergees ailleurs ne sont pas
                                    // chargees (l'IP du visiteur partirait chez un tiers). Le
                                    // message est affiche DES que le mode est actif, avant meme
                                    // qu'une URL soit saisie : la contrainte doit etre connue
                                    // avant d'etre subie. Il se renforce si l'URL est externe.
                                    $mgenius_rgpd = !empty($settings['rgpd_mode']);
                                    if ($mgenius_rgpd):
                                        $mgenius_lurl  = $settings['lottie_url'] ?? '';
                                        $mgenius_lhost = $mgenius_lurl ? wp_parse_url($mgenius_lurl, PHP_URL_HOST) : '';
                                        $mgenius_shost = wp_parse_url(home_url(), PHP_URL_HOST);
                                        $mgenius_ext   = $mgenius_lhost && strtolower($mgenius_lhost) !== strtolower((string) $mgenius_shost);
                                    ?>
                                    <p class="mg-field-description" style="margin-top: 5px; padding: 10px; background: <?php echo $mgenius_ext ? '#fee2e2' : '#e0f2fe'; ?>; border-left: 3px solid <?php echo $mgenius_ext ? '#dc2626' : '#0284c7'; ?>; border-radius: 4px;">
                                        <?php if ($mgenius_ext): ?>
                                            🔒 <strong><?php esc_html_e('This animation is not loaded.', '1001web-maintenance-launch-pages'); ?></strong>
                                            <?php esc_html_e('GDPR mode is on, and this URL points to another website — loading it would send your visitors\' IP address to a third party. Upload the file to your Media Library and use its URL instead, or turn GDPR mode off in the GDPR mode section.', '1001web-maintenance-launch-pages'); ?>
                                        <?php else: ?>
                                            🔒 <?php esc_html_e('GDPR mode is on: only animations hosted on your own site are loaded. An external URL would be ignored on the maintenance page.', '1001web-maintenance-launch-pages'); ?>
                                        <?php endif; ?>
                                    </p>
                                    <?php endif; ?>
                                </div>

                                <!-- Contrôles Lottie AVANT l'aperçu -->
                                <div class="mg-form-row">
                                    <div class="mg-form-group mg-half">
                                        <label for="mg-lottie-position"><?php esc_html_e('Position', '1001web-maintenance-launch-pages'); ?></label>
                                        <select id="mg-lottie-position">
                                            <option value="above-title" <?php selected(($settings['lottie_position'] ?? 'above-title'), 'above-title'); ?>><?php esc_html_e('Above title', '1001web-maintenance-launch-pages'); ?></option>
                                            <option value="below-title" <?php selected(($settings['lottie_position'] ?? ''), 'below-title'); ?>><?php esc_html_e('Below title', '1001web-maintenance-launch-pages'); ?></option>
                                            <option value="above-message" <?php selected(($settings['lottie_position'] ?? ''), 'above-message'); ?>><?php esc_html_e('Above message', '1001web-maintenance-launch-pages'); ?></option>
                                            <option value="below-buttons" <?php selected(($settings['lottie_position'] ?? ''), 'below-buttons'); ?>><?php esc_html_e('Below buttons', '1001web-maintenance-launch-pages'); ?></option>
                                            <option value="background" <?php selected(($settings['lottie_position'] ?? ''), 'background'); ?>><?php esc_html_e('Background (fullscreen)', '1001web-maintenance-launch-pages'); ?></option>
                                        </select>
                                    </div>
                                    <div class="mg-form-group mg-half">
                                        <label><?php esc_html_e('Size on page:', '1001web-maintenance-launch-pages'); ?> <span id="mg-lottie-size-val"><?php echo esc_html( $settings['lottie_size'] ?? 200 ); ?>px</span></label>
                                        <input type="range" class="mg-range-slider" id="mg-lottie-size" 
                                               min="50" max="800" step="10" 
                                               value="<?php echo esc_attr( $settings['lottie_size'] ?? 200 ); ?>">
                                    </div>
                                </div>

                                <?php
                                // Decalage : sans effet en arriere-plan, l'animation
                                // couvrant deja tout l'ecran.
                                $mgenius_lpos = $settings['lottie_position'] ?? 'above-title';
                                $mgenius_hide = ($mgenius_lpos === 'background') ? ' style="display:none;"' : '';
                                ?>
                                <div class="mg-form-row" id="mg-lottie-offset-row"<?php echo $mgenius_hide; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static string ?>>
                                    <div class="mg-form-group mg-half">
                                        <label><?php esc_html_e('Horizontal offset:', '1001web-maintenance-launch-pages'); ?> <span id="mg-lottie-ox-value"><?php echo esc_html( $settings['lottie_offset_x'] ?? 0 ); ?></span>px</label>
                                        <input type="range" class="mg-range-slider" id="mg-lottie-offset-x"
                                               min="-300" max="300" step="5"
                                               value="<?php echo esc_attr( $settings['lottie_offset_x'] ?? 0 ); ?>">
                                    </div>
                                    <div class="mg-form-group mg-half">
                                        <label><?php esc_html_e('Vertical offset:', '1001web-maintenance-launch-pages'); ?> <span id="mg-lottie-oy-value"><?php echo esc_html( $settings['lottie_offset_y'] ?? 0 ); ?></span>px</label>
                                        <input type="range" class="mg-range-slider" id="mg-lottie-offset-y"
                                               min="-300" max="300" step="5"
                                               value="<?php echo esc_attr( $settings['lottie_offset_y'] ?? 0 ); ?>">
                                    </div>
                                </div>
                                <p class="mg-field-description" id="mg-lottie-offset-note"<?php echo $mgenius_hide; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static string ?>>
                                    <?php esc_html_e('Offsets are halved on small screens so the animation stays within the viewport.', '1001web-maintenance-launch-pages'); ?>
                                    <button type="button" class="mg-support-link" id="mg-lottie-offset-reset"><?php esc_html_e('Reset position', '1001web-maintenance-launch-pages'); ?></button>
                                </p>

                                <div class="mg-form-row">
                                    <div class="mg-form-group mg-half">
                                        <label><?php esc_html_e('Speed:', '1001web-maintenance-launch-pages'); ?> <span id="mg-lottie-speed-val"><?php echo esc_html( $settings['lottie_speed'] ?? 1 ); ?>x</span></label>
                                        <input type="range" class="mg-range-slider" id="mg-lottie-speed" 
                                               min="0.25" max="3" step="0.25" 
                                               value="<?php echo esc_attr( $settings['lottie_speed'] ?? 1 ); ?>">
                                    </div>
                                    <div class="mg-form-group mg-half" style="display: flex; gap: 20px; align-items: center; padding-top: 25px;">
                                        <label class="mg-checkbox-label" style="margin: 0;">
                                            <input type="checkbox" id="mg-lottie-loop" 
                                                   <?php checked($settings['lottie_loop'] ?? true, true); ?>>
                                            <?php esc_html_e('Loop', '1001web-maintenance-launch-pages'); ?>
                                        </label>
                                        <label class="mg-checkbox-label" style="margin: 0;">
                                            <input type="checkbox" id="mg-lottie-autoplay" 
                                                   <?php checked($settings['lottie_autoplay'] ?? true, true); ?>>
                                            <?php esc_html_e('Autoplay', '1001web-maintenance-launch-pages'); ?>
                                        </label>
                                    </div>
                                </div>

                                <!-- Aperçu Lottie - TAILLE FIXE -->
                                <div id="mg-lottie-preview-container" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 20px; border-radius: 12px; margin: 15px 0; text-align: center; height: 200px; display: flex; align-items: center; justify-content: center; overflow: hidden;">
                                    <div id="mg-lottie-preview" style="width: 150px; height: 150px; max-width: 100%; max-height: 100%;"></div>
                                    <p id="mg-lottie-preview-placeholder" style="color: rgba(255,255,255,0.7); margin: 0;">
                                        <?php esc_html_e('Enter a URL to see the preview', '1001web-maintenance-launch-pages'); ?>
                                    </p>
                                </div>

                                <div class="mg-info-box" style="background: #e3f2fd; border-left: 4px solid #2196f3; padding: 12px; border-radius: 4px; margin-top: 10px;">
                                    <p style="margin: 0; font-size: 13px; color: #1565c0;">
                                        <strong>💡 <?php esc_html_e('Animation suggestions:', '1001web-maintenance-launch-pages'); ?></strong><br>
                                        • <?php esc_html_e('Maintenance: gears, tools, construction', '1001web-maintenance-launch-pages'); ?><br>
                                        • <?php esc_html_e('Coming Soon: rocket, countdown, loading', '1001web-maintenance-launch-pages'); ?><br>
                                        • <?php esc_html_e('Professional: animated logo, business icons', '1001web-maintenance-launch-pages'); ?>
                                    </p>
                                </div>
                            </div>
                            </div><!-- Fin Lottie -->

                                </div>
                            </div><!-- Fin ACCORDION Lottie -->

                            <!-- ACCORDION: Vidéo -->
                            <div class="mg-accordion mg-bg-panel" data-bg-type="video">
                                <div class="mg-accordion-header">
                                    <span class="mg-accordion-arrow">▶</span>
                                    <h3 class="mg-accordion-title">🎥 <?php esc_html_e('Video Background', '1001web-maintenance-launch-pages'); ?></h3>
                                    <span class="mg-accordion-tooltip" title="<?php esc_attr_e('Add a YouTube or Vimeo video as background for your maintenance page.', '1001web-maintenance-launch-pages'); ?>">?</span>
                                    <?php if (!empty($settings['video_bg_enabled'])): ?>
                                    <span class="mg-accordion-badge mg-badge-ok">✓</span>
                                    <?php else: ?>
                                                                        <?php endif; ?>
                                </div>
                                <div class="mg-accordion-body">

                            <div style="position: relative;">

                            <div class="mg-form-group">
                                <label class="mg-checkbox-label">
                                    <input type="checkbox" id="mg-video-bg-enabled" 
                                           <?php checked($settings['video_bg_enabled'] ?? false, true); ?>>
                                    <?php esc_html_e('Enable background video', '1001web-maintenance-launch-pages'); ?>
                                </label>
                            </div>

                            <div id="mg-video-bg-options" style="<?php echo empty($settings['video_bg_enabled']) ? 'display:none;' : ''; ?>">
                                <div class="mg-form-group">
                                    <label for="mg-video-bg-url">
                                        <?php esc_html_e('Video URL (YouTube or Vimeo)', '1001web-maintenance-launch-pages'); ?>
                                        <span class="mg-info-tooltip" data-tooltip="<?php esc_attr_e('Paste the full video URL. E.g.: https://www.youtube.com/watch?v=xxxxx or https://vimeo.com/xxxxx', '1001web-maintenance-launch-pages'); ?>" data-tooltip-pos="right">?</span>
                                    </label>
                                    <input type="url" id="mg-video-bg-url" 
                                           placeholder="https://www.youtube.com/watch?v=VIDEO_ID"
                                           value="<?php echo esc_attr($settings['video_bg_url'] ?? ''); ?>">
                                    <p id="mg-video-detected" class="mg-field-description" style="margin-top: 5px; display: none;">
                                        <span id="mg-video-type-badge" style="display: inline-block; padding: 2px 8px; border-radius: 4px; font-size: 11px; font-weight: bold;"></span>
                                        <span id="mg-video-id" style="color: #666; margin-left: 5px;"></span>
                                    </p>
                                </div>

                                <div class="mg-form-row">
                                    <div class="mg-form-group mg-half">
                                        <label><?php esc_html_e('Video opacity:', '1001web-maintenance-launch-pages'); ?> <span id="mg-video-opacity-val"><?php echo esc_html( $settings['video_bg_opacity'] ?? 30 ); ?>%</span></label>
                                        <input type="range" class="mg-range-slider" id="mg-video-bg-opacity" 
                                               min="10" max="100" step="5" 
                                               value="<?php echo esc_attr( $settings['video_bg_opacity'] ?? 30 ); ?>">
                                        <p class="mg-field-description"><?php esc_html_e('Lower = more subtle video', '1001web-maintenance-launch-pages'); ?></p>
                                    </div>
                                    <div class="mg-form-group mg-half" style="padding-top: 25px;">
                                        <label class="mg-checkbox-label">
                                            <input type="checkbox" id="mg-video-bg-muted" 
                                                   <?php checked($settings['video_bg_muted'] ?? true, true); ?>>
                                            🔇 <?php esc_html_e('Muted video (recommended)', '1001web-maintenance-launch-pages'); ?>
                                        </label>
                                    </div>
                                </div>

                                <!-- Aperçu vidéo -->
                                <div id="mg-video-preview-container" style="background: #1a1a2e; border-radius: 12px; margin: 15px 0; overflow: hidden; height: 200px; display: none;">
                                    <div id="mg-video-preview" style="width: 100%; height: 100%;"></div>
                                </div>

                                <div class="mg-info-box" style="background: #fff3cd; border-left: 4px solid #ffc107; padding: 12px; border-radius: 4px;">
                                    <p style="margin: 0; font-size: 13px; color: #856404;">
                                        ⚠️ <strong><?php esc_html_e('Note:', '1001web-maintenance-launch-pages'); ?></strong> <?php esc_html_e('The video will not display if Lottie background animation is enabled.', '1001web-maintenance-launch-pages'); ?>
                                    </p>
                                </div>
                            </div>
                            </div><!-- Fin Video Background -->

                                </div>
                            </div><!-- Fin ACCORDION Video -->

                            <!-- ACCORDION: Parallax -->
                            <div data-mg-level="advanced" class="mg-accordion">
                                <div class="mg-accordion-header">
                                    <span class="mg-accordion-arrow">▶</span>
                                    <h3 class="mg-accordion-title">🌀 <?php esc_html_e('Parallax Effect', '1001web-maintenance-launch-pages'); ?></h3>
                                    <span class="mg-accordion-tooltip" title="<?php esc_attr_e('Add a depth effect on mouse movement.', '1001web-maintenance-launch-pages'); ?>">?</span>
                                    <?php if (!empty($settings['parallax_enabled'])): ?>
                                    <span class="mg-accordion-badge mg-badge-ok">✓</span>
                                    <?php else: ?>
                                                                        <?php endif; ?>
                                </div>
                                <div class="mg-accordion-body">

                            <div style="position: relative;">

                            <div class="mg-form-group">
                                <label class="mg-checkbox-label">
                                    <input type="checkbox" id="mg-parallax-enabled" 
                                           <?php checked($settings['parallax_enabled'] ?? false, true); ?>>
                                    <?php esc_html_e('Enable parallax effect', '1001web-maintenance-launch-pages'); ?>
                                </label>
                            </div>

                            <div id="mg-parallax-options" style="<?php echo empty($settings['parallax_enabled']) ? 'display:none;' : ''; ?>">
                                <div class="mg-form-group">
                                    <label><?php esc_html_e('Intensity:', '1001web-maintenance-launch-pages'); ?> <span id="mg-parallax-intensity-val"><?php echo esc_html( $settings['parallax_intensity'] ?? 50 ); ?>%</span></label>
                                    <input type="range" class="mg-range-slider" id="mg-parallax-intensity" 
                                           min="10" max="100" step="10" 
                                           value="<?php echo esc_attr( $settings['parallax_intensity'] ?? 50 ); ?>">
                                    <p class="mg-field-description"><?php esc_html_e('Higher = more pronounced movement', '1001web-maintenance-launch-pages'); ?></p>
                                </div>

                                <div class="mg-info-box" style="background: #e3f2fd; border-left: 4px solid #2196f3; padding: 12px; border-radius: 4px;">
                                    <p style="margin: 0; font-size: 13px; color: #1565c0;">
                                        💡 <?php esc_html_e('The parallax effect slightly shifts the central container with mouse movement, creating a subtle 3D depth impression.', '1001web-maintenance-launch-pages'); ?>
                                    </p>
                                </div>
                            </div>
                            </div><!-- Fin Parallax -->

                                </div>
                            </div><!-- Fin ACCORDION Parallax -->

                            <!-- ACCORDION: Panneau latéral -->
                            <div data-mg-level="advanced" class="mg-accordion">
                                <div class="mg-accordion-header">
                                    <span class="mg-accordion-arrow">▶</span>
                                    <h3 class="mg-accordion-title">📱 <?php esc_html_e('Side Panel (Social & Contact)', '1001web-maintenance-launch-pages'); ?></h3>
                                    <span class="mg-accordion-tooltip" title="<?php esc_attr_e('Add a discreet side panel with social media links and contact info.', '1001web-maintenance-launch-pages'); ?>">?</span>
                                    <?php if (!empty($settings['sidebar_enabled'])): ?>
                                    <span class="mg-accordion-badge mg-badge-ok">✓</span>
                                    <?php else: ?>
                                    <?php endif; ?>
                                </div>
                                <div class="mg-accordion-body">

                            <div style="position: relative;">

                            <div class="mg-form-group">
                                <label class="mg-checkbox-label">
                                    <input
                                        type="checkbox"
                                        id="mg-sidebar-enabled"
                                        name="sidebar_enabled"
                                        <?php checked(!empty($settings['sidebar_enabled']), true); ?>
                                    >
                                    <?php esc_html_e('Enable side panel', '1001web-maintenance-launch-pages'); ?>
                                </label>
                            </div>

                            <div id="mg-sidebar-options" style="<?php echo empty($settings['sidebar_enabled']) ? 'display:none;' : ''; ?>">
                                
                                <div class="mg-form-row">
                                    <div class="mg-form-group mg-half">
                                        <label for="mg-sidebar-position"><?php esc_html_e('Panel position', '1001web-maintenance-launch-pages'); ?></label>
                                        <select id="mg-sidebar-position" name="sidebar_position">
                                            <option value="left" <?php selected($settings['sidebar_position'] ?? 'right', 'left'); ?>><?php esc_html_e('Left', '1001web-maintenance-launch-pages'); ?></option>
                                            <option value="right" <?php selected($settings['sidebar_position'] ?? 'right', 'right'); ?>><?php esc_html_e('Right', '1001web-maintenance-launch-pages'); ?></option>
                                        </select>
                                    </div>
                                    <div class="mg-form-group mg-half">
                                        <label for="mg-sidebar-tab-color"><?php esc_html_e('Tab color', '1001web-maintenance-launch-pages'); ?></label>
                                        <input type="text" id="mg-sidebar-tab-color" class="mg-color-picker" value="<?php echo esc_attr($settings['sidebar_tab_color'] ?? '#667eea'); ?>">
                                    </div>
                                </div>

                                <div class="mg-separator"></div>
                                <p class="mg-field-description" style="margin-bottom: 15px;">
                                    <strong><?php esc_html_e('Social Networks', '1001web-maintenance-launch-pages'); ?></strong> - <?php esc_html_e('Leave empty to hide', '1001web-maintenance-launch-pages'); ?>
                                </p>

                                <div class="mg-form-row">
                                    <div class="mg-form-group mg-half">
                                        <label for="mg-social-facebook">
                                            <span style="color:#1877f2;">●</span> Facebook
                                        </label>
                                        <input type="url" id="mg-social-facebook" name="social_facebook" 
                                               value="<?php echo esc_attr($settings['social_facebook'] ?? ''); ?>"
                                               placeholder="https://facebook.com/yourpage">
                                    </div>
                                    <div class="mg-form-group mg-half">
                                        <label for="mg-social-twitter">
                                            <span style="color:#1da1f2;">●</span> X (Twitter)
                                        </label>
                                        <input type="url" id="mg-social-twitter" name="social_twitter" 
                                               value="<?php echo esc_attr($settings['social_twitter'] ?? ''); ?>"
                                               placeholder="https://x.com/youraccount">
                                    </div>
                                </div>

                                <div class="mg-form-row">
                                    <div class="mg-form-group mg-half">
                                        <label for="mg-social-instagram">
                                            <span style="color:#e4405f;">●</span> Instagram
                                        </label>
                                        <input type="url" id="mg-social-instagram" name="social_instagram" 
                                               value="<?php echo esc_attr($settings['social_instagram'] ?? ''); ?>"
                                               placeholder="https://instagram.com/youraccount">
                                    </div>
                                    <div class="mg-form-group mg-half">
                                        <label for="mg-social-linkedin">
                                            <span style="color:#0077b5;">●</span> LinkedIn
                                        </label>
                                        <input type="url" id="mg-social-linkedin" name="social_linkedin" 
                                               value="<?php echo esc_attr($settings['social_linkedin'] ?? ''); ?>"
                                               placeholder="https://linkedin.com/company/...">
                                    </div>
                                </div>

                                <div class="mg-form-row">
                                    <div class="mg-form-group mg-half">
                                        <label for="mg-social-youtube">
                                            <span style="color:#ff0000;">●</span> YouTube
                                        </label>
                                        <input type="url" id="mg-social-youtube" name="social_youtube" 
                                               value="<?php echo esc_attr($settings['social_youtube'] ?? ''); ?>"
                                               placeholder="https://youtube.com/@yourchannel">
                                    </div>
                                    <div class="mg-form-group mg-half">
                                        <label for="mg-social-tiktok">
                                            <span style="color:#000000;">●</span> TikTok
                                        </label>
                                        <input type="url" id="mg-social-tiktok" name="social_tiktok" 
                                               value="<?php echo esc_attr($settings['social_tiktok'] ?? ''); ?>"
                                               placeholder="https://tiktok.com/@youraccount">
                                    </div>
                                </div>

                                <div class="mg-separator"></div>
                                <p class="mg-field-description" style="margin-bottom: 15px;">
                                    <strong><?php esc_html_e('Contact', '1001web-maintenance-launch-pages'); ?></strong> - <?php esc_html_e('Contact information', '1001web-maintenance-launch-pages'); ?>
                                </p>

                                <div class="mg-form-row">
                                    <div class="mg-form-group mg-half">
                                        <label for="mg-contact-email">
                                            📧 <?php esc_html_e('Contact Email', '1001web-maintenance-launch-pages'); ?>
                                        </label>
                                        <input type="email" id="mg-contact-email" name="contact_email" 
                                               value="<?php echo esc_attr($settings['contact_email'] ?? ''); ?>"
                                               placeholder="contact@example.com">
                                    </div>
                                    <div class="mg-form-group mg-half">
                                        <label for="mg-contact-phone">
                                            📞 <?php esc_html_e('Phone', '1001web-maintenance-launch-pages'); ?>
                                        </label>
                                        <input type="tel" id="mg-contact-phone" name="contact_phone" 
                                               value="<?php echo esc_attr($settings['contact_phone'] ?? ''); ?>"
                                               placeholder="+1 514 555-1234">
                                    </div>
                                </div>

                                <div class="mg-form-group">
                                    <label for="mg-contact-whatsapp">
                                        💬 <?php esc_html_e('WhatsApp (number with country code)', '1001web-maintenance-launch-pages'); ?>
                                    </label>
                                    <input type="tel" id="mg-contact-whatsapp" name="contact_whatsapp" 
                                           value="<?php echo esc_attr($settings['contact_whatsapp'] ?? ''); ?>"
                                           placeholder="+15145551234">
                                    <p class="mg-field-description"><?php esc_html_e('International format without spaces or dashes', '1001web-maintenance-launch-pages'); ?></p>
                                </div>

                            </div>
                            </div>

                            <!-- Separateur -->
                            <div class="mg-separator"></div>

                            <!-- Image de fond personnalisée (custom_bg) supprimée : doublon migré vers Arrière-plan > Image -->

                                </div>
                            </div><!-- Fin ACCORDION Sidebar -->

                            <!-- ACCORDION: Presets personnalisés -->
                            <div data-mg-level="advanced" class="mg-accordion mg-bg-panel" data-bg-type="preset">
                                <div class="mg-accordion-header">
                                    <span class="mg-accordion-arrow">▶</span>
                                    <h3 class="mg-accordion-title">💾 <?php esc_html_e('My Custom Presets', '1001web-maintenance-launch-pages'); ?></h3>
                                    <span class="mg-accordion-tooltip" title="<?php esc_attr_e('Save your current design as a reusable preset. Export and import presets between sites.', '1001web-maintenance-launch-pages'); ?>">?</span>
                                </div>
                                <div class="mg-accordion-body">

                            <div style="position: relative;">

                            <!-- Sauvegarder le design actuel -->
                            <div class="mg-form-group">
                                <label><?php esc_html_e('Save current design as new preset', '1001web-maintenance-launch-pages'); ?></label>
                                <div style="display: flex; gap: 10px; margin-top: 8px;">
                                    <input type="text" id="mg-preset-name" placeholder="<?php esc_attr_e('Preset name (e.g. My Corporate Design)', '1001web-maintenance-launch-pages'); ?>" 
                                           style="flex: 1;">
                                    <button type="button" class="mg-btn mg-btn-primary" id="mg-save-preset">
                                        💾 <?php esc_html_e('Save as preset', '1001web-maintenance-launch-pages'); ?>
                                    </button>
                                </div>
                            </div>

                            <!-- Liste des presets sauvegardés -->
                            <?php 
                            $custom_presets = $settings['custom_presets'] ?? [];
                            ?>
                            <div class="mg-custom-presets-list" id="mg-custom-presets-list">
                                <?php if (empty($custom_presets)): ?>
                                <p class="mg-no-presets" style="color: #666; font-style: italic; padding: 15px; background: #f5f5f5; border-radius: 8px; text-align: center;">
                                    <?php esc_html_e('No custom preset saved yet.', '1001web-maintenance-launch-pages'); ?><br>
                                    <?php esc_html_e('Configure your perfect design, then save it here!', '1001web-maintenance-launch-pages'); ?>
                                </p>
                                <?php else: ?>
                                <div class="mg-presets-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 15px; margin-top: 15px;">
                                    <?php foreach ($custom_presets as $preset_id => $preset): ?>
                                    <div class="mg-custom-preset-card" data-preset-id="<?php echo esc_attr($preset_id); ?>" 
                                         style="background: linear-gradient(135deg, <?php echo esc_attr($preset['data']['bg_color_1'] ?? '#667eea'); ?> 0%, <?php echo esc_attr($preset['data']['bg_color_2'] ?? '#764ba2'); ?> 100%); 
                                                padding: 15px; border-radius: 10px; position: relative; min-height: 120px;">
                                        <div style="color: #fff; font-weight: 600; margin-bottom: 5px; text-shadow: 0 1px 2px rgba(0,0,0,0.3);">
                                            <?php echo esc_html($preset['name']); ?>
                                        </div>
                                        <div style="color: rgba(255,255,255,0.7); font-size: 11px; margin-bottom: 10px;">
                                            <?php esc_html_e('Created on', '1001web-maintenance-launch-pages'); ?> <?php echo esc_html(gmdate('d/m/Y', strtotime($preset['created']))); ?>
                                        </div>
                                        <div class="mg-preset-actions" style="position: absolute; bottom: 10px; left: 10px; right: 10px; display: flex; gap: 5px;">
                                            <button type="button" class="mg-btn mg-btn-sm mg-preset-apply" title="<?php esc_attr_e('Apply this preset', '1001web-maintenance-launch-pages'); ?>" 
                                                    style="flex: 1; background: rgba(255,255,255,0.9); color: #333; border: none; padding: 5px 8px; border-radius: 4px; font-size: 11px; cursor: pointer;">
                                                ✓ <?php esc_html_e('Apply', '1001web-maintenance-launch-pages'); ?>
                                            </button>
                                            <button type="button" class="mg-btn mg-btn-sm mg-preset-export" title="<?php esc_attr_e('Export', '1001web-maintenance-launch-pages'); ?>" 
                                                    style="background: rgba(255,255,255,0.9); color: #333; border: none; padding: 5px 8px; border-radius: 4px; font-size: 11px; cursor: pointer;">
                                                📤
                                            </button>
                                            <button type="button" class="mg-btn mg-btn-sm mg-preset-delete" title="<?php esc_attr_e('Delete', '1001web-maintenance-launch-pages'); ?>" 
                                                    style="background: rgba(220,53,69,0.9); color: #fff; border: none; padding: 5px 8px; border-radius: 4px; font-size: 11px; cursor: pointer;">
                                                🗑️
                                            </button>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                <?php endif; ?>
                            </div>

                            <!-- Import/Export -->
                            <div class="mg-separator" style="margin: 20px 0;"></div>
                            <div class="mg-form-row">
                                <div class="mg-form-group mg-half">
                                    <label><?php esc_html_e('Import preset (.json)', '1001web-maintenance-launch-pages'); ?></label>
                                    <div style="display: flex; gap: 10px; margin-top: 8px;">
                                        <input type="file" id="mg-import-preset-file" accept=".json" style="display: none;">
                                        <button type="button" class="mg-btn mg-btn-secondary" id="mg-import-preset-btn">
                                            📥 <?php esc_html_e('Import a preset', '1001web-maintenance-launch-pages'); ?>
                                        </button>
                                    </div>
                                </div>
                                <div class="mg-form-group mg-half">
                                    <label><?php esc_html_e('Export all my presets', '1001web-maintenance-launch-pages'); ?></label>
                                    <div style="margin-top: 8px;">
                                        <button type="button" class="mg-btn mg-btn-secondary" id="mg-export-all-presets" 
                                                <?php echo empty($custom_presets) ? 'disabled' : ''; ?>>
                                            <?php
                                            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Safe integer in translation
                                            /* translators: %d: number of presets */
                                            printf( '📤 ' . esc_html( _n( 'Export all (%d preset)', 'Export all (%d presets)', count($custom_presets), '1001web-maintenance-launch-pages' ) ), count($custom_presets) );
                                            ?>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="mg-info-box" style="background: #e8f5e9; border-left: 4px solid #27ae60; padding: 12px; border-radius: 4px; margin-top: 15px;">
                                <p style="margin: 0; font-size: 13px; color: #1b5e20;">
                                    <strong>💡 <?php esc_html_e('Tip:', '1001web-maintenance-launch-pages'); ?></strong> <?php esc_html_e('Export your presets to reuse them on other WordPress sites, or share them with your clients!', '1001web-maintenance-launch-pages'); ?>
                                </p>
                            </div>
                            </div><!-- Fin presets -->

                                </div>
                            </div><!-- Fin ACCORDION Presets personnalisés -->

                            <!-- Actions -->
                            <div class="mg-form-actions">
                                <button type="button" class="mg-btn mg-btn-secondary" id="mg-reset-design">
                                    <?php esc_html_e('Reset', '1001web-maintenance-launch-pages'); ?>
                                </button>
                                <button type="button" class="mg-btn mg-btn-secondary" id="mg-preview-btn-design">
                                    <?php esc_html_e('Preview', '1001web-maintenance-launch-pages'); ?>
                                </button>
                                <p class="mg-autosave-note" aria-live="polite"><span class="mg-autosave-dot" aria-hidden="true"></span><span class="mg-autosave-text"><?php esc_html_e('Changes are saved automatically.', '1001web-maintenance-launch-pages'); ?></span></p>
                            </div>

                        </div>
                    </div>
                </div>

                <!-- Onglet Access -->
                <div class="mg-tab-content" id="tab-access" style="display:none;">
                    <div class="mg-card">
                        <div class="mg-card-header">
                            <h2><?php esc_html_e('Access Control', '1001web-maintenance-launch-pages'); ?></h2>
                            <div class="mg-accordion-controls">
                                <button type="button" class="mg-btn mg-btn-sm mg-btn-expand-all"><?php esc_html_e('Expand All', '1001web-maintenance-launch-pages'); ?></button>
                                <button type="button" class="mg-btn mg-btn-sm mg-btn-collapse-all"><?php esc_html_e('Collapse All', '1001web-maintenance-launch-pages'); ?></button>
                            </div>
                        </div>
                        <div class="mg-card-body">

                            <!-- ACCORDION: Accès Visiteur par Mot de Passe -->
                            <div class="mg-accordion is-open">
                                <div class="mg-accordion-header">
                                    <span class="mg-accordion-arrow">▶</span>
                                    <h3 class="mg-accordion-title">🔐 <?php esc_html_e('Visitor Access by Password', '1001web-maintenance-launch-pages'); ?></h3>
                                    <span class="mg-accordion-tooltip" title="<?php esc_attr_e('Share a password with your clients to let them preview the site during maintenance.', '1001web-maintenance-launch-pages'); ?>">?</span>
                                    <?php if ($settings['visitor_access_enabled']): ?>
                                    <span class="mg-accordion-badge mg-badge-ok">✓</span>
                                    <?php else: ?>
                                    <span class="mg-accordion-badge mg-badge-default">—</span>
                                    <?php endif; ?>
                                </div>
                                <div class="mg-accordion-body" style="display:block;">
                                    <p class="mg-field-description" style="margin-bottom: 20px;">
                                        <?php esc_html_e('Allow visitors to temporarily access the site with a shared password.', '1001web-maintenance-launch-pages'); ?>
                                    </p>

                                    <div class="mg-form-group">
                                        <label class="mg-checkbox-label">
                                            <input
                                                type="checkbox"
                                                id="mg-visitor-access" title="<?php esc_attr_e('Allow temporary access with password', '1001web-maintenance-launch-pages'); ?>"
                                                name="visitor_access_enabled"
                                                <?php checked($settings['visitor_access_enabled'], true); ?>
                                            >
                                            <span><?php esc_html_e('Enable visitor access with password', '1001web-maintenance-launch-pages'); ?></span>
                                        </label>
                                    </div>

                                    <div id="mg-visitor-password-section" style="<?php echo !$settings['visitor_access_enabled'] ? 'display:none;' : ''; ?>">
                                        
                                        <div class="mg-separator"></div>

                                        <!-- Mot de passe visiteur -->
                                        <div class="mg-form-group" id="mg-visitor-password-group">
                                            <label for="mg-visitor-password"><?php esc_html_e('Visitor password', '1001web-maintenance-launch-pages'); ?></label>
                                            
                                            <div class="mg-password-field-wrapper">
                                                <div class="mg-password-input-group">
                                                    <input 
                                                        type="password" 
                                                        id="mg-visitor-password" 
                                                        name="visitor_password" 
                                                        value=""
                                                        placeholder="<?php echo $has_visitor_password ? '••••••••' : esc_attr__('Enter a password', '1001web-maintenance-launch-pages'); ?>"
                                                        class="mg-password-input"
                                                        autocomplete="new-password"
                                                    >
                                                    
                                                    <div class="mg-password-actions">
                                                        <!-- Toggle visibility -->
                                                        <button type="button" 
                                                                class="mg-password-btn mg-toggle-password" 
                                                                title="<?php esc_attr_e('Show/Hide', '1001web-maintenance-launch-pages'); ?>"
                                                                data-target="mg-visitor-password">
                                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                                                <circle cx="12" cy="12" r="3"></circle>
                                                            </svg>
                                                        </button>
                                                        
                                                        <!-- Copy -->
                                                        <button type="button" 
                                                                class="mg-password-btn mg-copy-password" 
                                                                title="<?php esc_attr_e('Copy', '1001web-maintenance-launch-pages'); ?>"
                                                                data-target="mg-visitor-password">
                                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                                <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                                                                <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                                                            </svg>
                                                        </button>
                                                        
                                                        <!-- Generate -->
                                                        <button type="button" 
                                                                class="mg-password-btn mg-generate-password" 
                                                                title="<?php esc_attr_e('Generate a password', '1001web-maintenance-launch-pages'); ?>"
                                                                data-target="mg-visitor-password">
                                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                                <path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"></path>
                                                            </svg>
                                                        </button>
                                                    </div>
                                                </div>
                                                
                                                <div class="mg-password-status">
                                                    <?php if ($has_visitor_password): ?>
                                                    <span class="mg-status-ok">✓ <?php esc_html_e('Password set', '1001web-maintenance-launch-pages'); ?></span>
                                                    <?php endif; ?>
                                                    <span class="mg-password-hint"><?php
                                                        // v2.9.174 — « keep current » seulement s'il existe un mot de passe.
                                                        if ($has_visitor_password) {
                                                            esc_html_e('Leave empty to keep the current password, or enter a new one.', '1001web-maintenance-launch-pages');
                                                        } else {
                                                            esc_html_e('Choose a password, then click "Save password". Share it with the people who may see the site.', '1001web-maintenance-launch-pages');
                                                        }
                                                    ?></span>
                                                </div>
                                                <?php if ($has_visitor_password): ?>
                                                <label class="mg-clear-password-row" style="display:flex;align-items:center;gap:8px;margin-top:8px;font-size:13px;color:#b91c1c;cursor:pointer;">
                                                    <input type="checkbox" id="mg-clear-visitor-password" style="margin:0;">
                                                    <?php esc_html_e('Remove the stored password (visitor access will require a new one)', '1001web-maintenance-launch-pages'); ?>
                                                </label>
                                                <?php endif; ?>
                                            </div>
                                        </div>

                                        <!-- Durée d'accès (clé unifiée visitor_access_duration en SECONDES) -->
                                        <?php
                                        $vad = intval($settings['visitor_access_duration'] ?? 86400);
                                        $vad_presets = [3600, 21600, 43200, 86400, 172800, 604800, 1209600, 2592000];
                                        $vad_is_custom = !in_array($vad, $vad_presets, true);
                                        $vad_custom_days = $vad_is_custom ? max(1, (int) round($vad / DAY_IN_SECONDS)) : '';
                                        ?>
                                        <div class="mg-form-group">
                                            <label for="mg-visitor-duration"><?php esc_html_e('Visitor access duration', '1001web-maintenance-launch-pages'); ?></label>
                                            <select id="mg-visitor-duration" name="visitor_access_duration">
                                                <option value="3600" <?php selected($vad, 3600); ?>><?php esc_html_e('1 hour', '1001web-maintenance-launch-pages'); ?></option>
                                                <option value="21600" <?php selected($vad, 21600); ?>><?php esc_html_e('6 hours', '1001web-maintenance-launch-pages'); ?></option>
                                                <option value="43200" <?php selected($vad, 43200); ?>><?php esc_html_e('12 hours', '1001web-maintenance-launch-pages'); ?></option>
                                                <option value="86400" <?php selected($vad, 86400); ?>><?php esc_html_e('24 hours (default)', '1001web-maintenance-launch-pages'); ?></option>
                                                <option value="172800" <?php selected($vad, 172800); ?>><?php esc_html_e('48 hours', '1001web-maintenance-launch-pages'); ?></option>
                                                <option value="604800" <?php selected($vad, 604800); ?>><?php esc_html_e('1 week', '1001web-maintenance-launch-pages'); ?></option>
                                                <option value="1209600" <?php selected($vad, 1209600); ?>><?php esc_html_e('2 weeks', '1001web-maintenance-launch-pages'); ?></option>
                                                <option value="2592000" <?php selected($vad, 2592000); ?>><?php esc_html_e('1 month', '1001web-maintenance-launch-pages'); ?></option>
                                                <option value="custom" <?php selected($vad_is_custom, true); ?>><?php esc_html_e('Custom (days)', '1001web-maintenance-launch-pages'); ?></option>
                                            </select>
                                            <div class="mg-vad-custom" style="margin-top:8px;<?php echo esc_attr( $vad_is_custom ? '' : 'display:none;' ); ?>">
                                                <input type="number" min="1" max="365" step="1" id="mg-visitor-custom-days" name="visitor_access_custom_days" value="<?php echo esc_attr($vad_custom_days); ?>" placeholder="<?php esc_attr_e('Number of days', '1001web-maintenance-launch-pages'); ?>" style="max-width:120px;">
                                                <span><?php esc_html_e('days (1–365)', '1001web-maintenance-launch-pages'); ?></span>
                                            </div>
                                            <p class="mg-field-description"><?php esc_html_e('Visitors will be able to access the site for this duration after login', '1001web-maintenance-launch-pages'); ?></p>
                                        </div>

                                        <!-- Bouton révoquer -->
                                        <div class="mg-form-group">
                                            <button type="button" class="mg-btn mg-btn-danger" id="mg-revoke-visitor-access" style="margin-top: 10px;">
                                                <?php esc_html_e('Revoke all active visitor access', '1001web-maintenance-launch-pages'); ?>
                                            </button>
                                            <p class="mg-field-description"><?php esc_html_e('Immediately disconnects all visitors who used the password', '1001web-maintenance-launch-pages'); ?></p>
                                        </div>
                                    </div>

                                    <div class="mg-form-actions">
                                        <button type="button" class="mg-btn mg-btn-primary" id="mg-save-visitor-access">
                                            <?php esc_html_e('Save password', '1001web-maintenance-launch-pages'); ?>
                                        </button>
                                    </div>
                                </div>
                            </div>


                            <!-- ACCORDION: Custom Tokens -->
                            <div class="mg-accordion">
                                <div class="mg-accordion-header">
                                    <span class="mg-accordion-arrow">▶</span>
                                    <h3 class="mg-accordion-title">🎟️ <?php esc_html_e('Custom Access Tokens', '1001web-maintenance-launch-pages'); ?></h3>
                                    <span class="mg-accordion-tooltip" title="<?php esc_attr_e('Create unique access links for clients or testers.', '1001web-maintenance-launch-pages'); ?>">?</span>
                                </div>
                                <div class="mg-accordion-body">
                                    <div style="position: relative;">
                                        
                                        <p class="mg-field-description" style="margin-bottom: 20px;">
                                            <?php esc_html_e('Create unique access links for your clients or testers. Each token can be limited in time, and every opening of the link is counted.', '1001web-maintenance-launch-pages'); ?>
                                        </p>

                                        <!-- Créer un nouveau token -->
                                        <div class="mg-form-group">
                                            <label><?php esc_html_e('Create new access token', '1001web-maintenance-launch-pages'); ?></label>
                                            <div class="mg-token-create" style="display: flex; gap: 10px; flex-wrap: wrap; align-items: flex-end;">
                                                <div style="flex: 1; min-width: 200px;">
                                                    <input type="text" id="mg-new-token-name" placeholder="<?php esc_attr_e('Token name (e.g. Client ABC)', '1001web-maintenance-launch-pages'); ?>">
                                                </div>
                                                <div style="width: 150px;">
                                                    <select id="mg-new-token-duration">
                                                        <option value="3600"><?php esc_html_e('1 hour', '1001web-maintenance-launch-pages'); ?></option>
                                                        <option value="86400" selected><?php esc_html_e('24 hours', '1001web-maintenance-launch-pages'); ?></option>
                                                        <option value="604800"><?php esc_html_e('1 week', '1001web-maintenance-launch-pages'); ?></option>
                                                        <option value="2592000"><?php esc_html_e('30 days', '1001web-maintenance-launch-pages'); ?></option>
                                                        <option value="0"><?php esc_html_e('Unlimited', '1001web-maintenance-launch-pages'); ?></option>
                                                    </select>
                                                </div>
                                                <button type="button" class="mg-btn mg-btn-primary" id="mg-create-token">
                                                    + <?php esc_html_e('Create token', '1001web-maintenance-launch-pages'); ?>
                                                </button>
                                            </div>
                                        </div>

                                        <!-- Liste des tokens -->
                                        <div class="mg-form-group">
                                            <label><?php esc_html_e('Active tokens', '1001web-maintenance-launch-pages'); ?></label>
                                            <div id="mg-tokens-list" class="mg-tokens-list">
                                                <?php 
                                                $mgenius_access_tokens = MGENIUS_Settings::get_access_tokens();
                                                if (empty($mgenius_access_tokens)): ?>
                                                <p class="mg-no-tokens" style="color: #666; font-style: italic;"><?php esc_html_e('No token created', '1001web-maintenance-launch-pages'); ?></p>
                                                <?php else: ?>
                                                <?php foreach ($mgenius_access_tokens as $mgenius_token_id => $mgenius_token): 
                                                    $mgenius_token_expired = !empty($mgenius_token['expires']) && MGENIUS_Settings::local_to_timestamp($mgenius_token['expires']) <= time();
                                                ?>
                                                <div class="mg-token-item<?php echo $mgenius_token_expired ? ' mg-token-expired' : ''; ?>" data-token="<?php echo esc_attr($mgenius_token_id); ?>">
                                                    <div class="mg-token-info">
                                                        <strong><?php echo esc_html($mgenius_token['name']); ?></strong>
                                                        <span class="mg-token-meta"><?php echo esc_html( MGENIUS_Settings::token_meta_text( $mgenius_token ) ); ?></span>
                                                        <input type="text" readonly class="mg-token-url" aria-label="<?php esc_attr_e('Access link', '1001web-maintenance-launch-pages'); ?>" value="<?php echo esc_attr( home_url('?mgenius_access=' . $mgenius_token_id) ); ?>">
                                                    </div>
                                                    <div class="mg-token-actions">
                                                        <button type="button" class="mg-btn mg-btn-secondary mg-copy-token" data-url="<?php echo esc_attr( home_url('?mgenius_access=' . $mgenius_token_id) ); ?>">
                                                            <?php esc_html_e('Copy link', '1001web-maintenance-launch-pages'); ?>
                                                        </button>
                                                        <button type="button" class="mg-btn mg-btn-danger mg-delete-token" data-token="<?php echo esc_attr($mgenius_token_id); ?>" data-name="<?php echo esc_attr($mgenius_token['name']); ?>" aria-label="<?php esc_attr_e('Delete token', '1001web-maintenance-launch-pages'); ?>">
                                                            &times;
                                                        </button>
                                                    </div>
                                                </div>
                                                <?php endforeach; ?>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- v2.9.176 : dans Accès (une porte d'entrée, comme le mot de passe et les jetons) -->
                            <!-- ACCORDION: Admin Login Button -->
                            <div class="mg-accordion">
                                <div class="mg-accordion-header">
                                    <span class="mg-accordion-arrow">▶</span>
                                    <h3 class="mg-accordion-title">🔑 <?php esc_html_e('Admin Login Button', '1001web-maintenance-launch-pages'); ?></h3>
                                    <span class="mg-accordion-tooltip" title="<?php esc_attr_e('Show or hide the Admin Login button on the maintenance page. Recommended to hide if you use a plugin like WPS Hide Login to secure your login URL.', '1001web-maintenance-launch-pages'); ?>">?</span>
                                    <?php if (!empty($settings['show_admin_button'])): ?>
                                    <span class="mg-accordion-badge mg-badge-ok">✓</span>
                                    <?php else: ?>
                                    <span class="mg-accordion-badge mg-badge-default">○</span>
                                    <?php endif; ?>
                                </div>
                                <div class="mg-accordion-body">
                                    <div class="mg-form-group">
                                        <label class="mg-checkbox-label">
                                            <input
                                                type="checkbox"
                                                id="mg-show-admin-button"
                                                name="show_admin_button"
                                                <?php checked(!empty($settings['show_admin_button']), true); ?>
                                            >
                                            <?php esc_html_e('Show "Admin Login" button on maintenance page', '1001web-maintenance-launch-pages'); ?>
                                        </label>
                                        <p class="mg-field-description">
                                            <?php esc_html_e('When enabled, an "Admin Login" button linking to wp-login.php is displayed on the maintenance page. Disable this option if you use a plugin like WPS Hide Login to keep your login URL secret.', '1001web-maintenance-launch-pages'); ?>
                                        </p>
                                    </div>
                                </div>
                            </div><!-- Fin ACCORDION Admin Login Button -->

                            <!-- ACCORDION: Turnstile -->
                            <div data-mg-level="advanced" class="mg-accordion">
                                <div class="mg-accordion-header">
                                    <span class="mg-accordion-arrow">▶</span>
                                    <h3 class="mg-accordion-title">🛡️ <?php esc_html_e('Turnstile CAPTCHA', '1001web-maintenance-launch-pages'); ?></h3>
                                        <?php if (class_exists('MGENIUS_Diagnostic')) { echo wp_kses(MGENIUS_Diagnostic::section_badge('turnstile'), $mgenius_badge_kses); } ?>
                                    <span class="mg-accordion-tooltip" title="<?php esc_attr_e('Protect your forms against bots and spam with Cloudflare Turnstile, a free Cloudflare service.', '1001web-maintenance-launch-pages'); ?>">?</span>
                                    <?php if (!empty($settings['turnstile_enabled'])): ?>
                                    <span class="mg-accordion-badge mg-badge-ok">✓</span>
                                    <?php else: ?>
                                    <?php endif; ?>
                                </div>
                                <div class="mg-accordion-body">

                            <div style="position: relative;">

                            <div class="mg-form-group">
                                <label class="mg-checkbox-label">
                                    <input
                                        type="checkbox"
                                        id="mg-turnstile-enabled"
                                        name="turnstile_enabled"
                                        <?php checked(!empty($settings['turnstile_enabled']), true); ?>
                                    >
                                    <?php esc_html_e('Enable Cloudflare Turnstile', '1001web-maintenance-launch-pages'); ?>
                                </label>
                                <p class="mg-field-description">
                                    <?php esc_html_e('Protects forms against bots.', '1001web-maintenance-launch-pages'); ?> 
                                    <?php // phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- Documentation hyperlink, no resource is loaded from this domain ?><a href="https://dash.cloudflare.com/?to=/:account/turnstile" target="_blank"><?php esc_html_e('Get your keys for free →', '1001web-maintenance-launch-pages'); ?></a>
                                </p>
                            </div>

                            <div id="mg-turnstile-options" style="<?php echo empty($settings['turnstile_enabled']) ? 'display:none;' : ''; ?>">
                                <div class="mg-form-row">
                                    <div class="mg-form-group mg-half">
                                        <label for="mg-turnstile-site-key">
                                            <?php esc_html_e('Site Key (Public key)', '1001web-maintenance-launch-pages'); ?>
                                            <span class="mg-info-tooltip" data-tooltip="<?php esc_attr_e('Public key provided by Cloudflare, used on the frontend.', '1001web-maintenance-launch-pages'); ?>" data-tooltip-pos="bottom">?</span>
                                        </label>
                                        <input type="text" id="mg-turnstile-site-key" 
                                               value="<?php echo esc_attr($settings['turnstile_site_key'] ?? ''); ?>"
                                               placeholder="0x4AAAAAAA...">
                                    </div>
                                    <div class="mg-form-group mg-half">
                                        <label for="mg-turnstile-secret-key">
                                            <?php esc_html_e('Secret Key (Private key)', '1001web-maintenance-launch-pages'); ?>
                                            <span class="mg-info-tooltip" data-tooltip="<?php esc_attr_e('Secret key provided by Cloudflare, used server-side for verification.', '1001web-maintenance-launch-pages'); ?>" data-tooltip-pos="bottom">?</span>
                                        </label>
                                        <input type="password" id="mg-turnstile-secret-key" 
                                               value="<?php echo esc_attr($settings['turnstile_secret_key'] ?? ''); ?>"
                                               placeholder="0x4AAAAAAA...">
                                    </div>
                                </div>

                                <div class="mg-separator" style="margin: 15px 0;"></div>
                                <p class="mg-field-description" style="margin-bottom: 10px;"><strong><?php esc_html_e('Protect forms:', '1001web-maintenance-launch-pages'); ?></strong></p>
                                
                                <div class="mg-form-group">
                                    <label class="mg-checkbox-label">
                                        <input type="checkbox" id="mg-turnstile-on-notification" 
                                               <?php checked(!empty($settings['turnstile_on_notification']), true); ?>>
                                        📧 <?php esc_html_e('"Notify me" form (email notification)', '1001web-maintenance-launch-pages'); ?>
                                    </label>
                                </div>
                                <div class="mg-form-group">
                                    <label class="mg-checkbox-label">
                                        <input type="checkbox" id="mg-turnstile-on-visitor"
                                               <?php checked(!empty($settings['turnstile_on_visitor']), true); ?>>
                                        🔐 <?php esc_html_e('"Visitor Access" form (password)', '1001web-maintenance-launch-pages'); ?>
                                    </label>
                                </div>

                                <div class="mg-turnstile-help" style="background: #e3f2fd; padding: 12px; border-radius: 8px; margin-top: 15px;">
                                    <p style="margin: 0; font-size: 13px;">
                                        <strong>📘 <?php esc_html_e('How to get your keys:', '1001web-maintenance-launch-pages'); ?></strong><br>
                                        1. <?php
                                        printf(
                                            /* translators: %s: "Cloudflare", linked to the Cloudflare sign-up page */
                                            esc_html__('Create a free %s account', '1001web-maintenance-launch-pages'),
                                            // phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- Documentation hyperlink, no resource is loaded from this domain
                                            '<a href="https://dash.cloudflare.com/sign-up" target="_blank">Cloudflare</a>'
                                        );
                                        ?><br>
                                        2. <?php
                                        printf(
                                            /* translators: %s: "Turnstile", linked to the Turnstile page of the Cloudflare dashboard */
                                            esc_html__('Go to %s', '1001web-maintenance-launch-pages'),
                                            // phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- Documentation hyperlink, no resource is loaded from this domain
                                            '<a href="https://dash.cloudflare.com/?to=/:account/turnstile" target="_blank">Turnstile</a>'
                                        );
                                        ?><br>
                                        3. <?php esc_html_e('Click "Add site" and enter your domain', '1001web-maintenance-launch-pages'); ?><br>
                                        4. <?php esc_html_e('Copy Site Key and Secret Key here', '1001web-maintenance-launch-pages'); ?>
                                    </p>
                                </div>
                            </div>
                            </div><!-- Fin Turnstile -->

                                </div>
                            </div><!-- Fin ACCORDION Turnstile -->

                            <!-- ACCORDION: Statistiques -->
                            <div data-mg-level="advanced" class="mg-accordion">
                                <div class="mg-accordion-header">
                                    <span class="mg-accordion-arrow">▶</span>
                                    <h3 class="mg-accordion-title">📊 <?php esc_html_e('Visitor Statistics', '1001web-maintenance-launch-pages'); ?></h3>
                                        <?php if (class_exists('MGENIUS_Diagnostic')) { echo wp_kses(MGENIUS_Diagnostic::section_badge('db_write'), $mgenius_badge_kses); } ?>
                                    <span class="mg-accordion-tooltip" title="<?php esc_attr_e('Track visits while your site is under maintenance.', '1001web-maintenance-launch-pages'); ?>">?</span>
                                    <?php if (!empty($settings['stats_enabled'])): ?>
                                    <span class="mg-accordion-badge mg-badge-ok">✓</span>
                                    <?php else: ?>
                                    <?php endif; ?>
                                </div>
                                <div class="mg-accordion-body">

                            <div style="position: relative;">

                            <div class="mg-form-group">
                                <label class="mg-checkbox-label">
                                    <input type="checkbox" id="mg-stats-enabled" 
                                           <?php checked($settings['stats_enabled'] ?? false, true); ?>>
                                    <?php esc_html_e('Enable statistics tracking', '1001web-maintenance-launch-pages'); ?>
                                </label>
                            </div>

                            <div id="mg-stats-display" style="margin-top: 15px;">
                                <?php 
                                $mgenius_stats_disp = MGENIUS_Settings::get_stats();
                                $stats_visits = intval($mgenius_stats_disp['visits']);
                                $stats_unique = intval($mgenius_stats_disp['unique']);
                                $stats_start = $settings['stats_start_date'] ?? '';
                                ?>
                                
                                <?php if (empty($settings['stats_enabled']) && ($stats_visits > 0 || $stats_unique > 0)): ?>
                                <p class="mg-field-description" style="margin: 0 0 12px; padding: 8px 12px; background: #fff8e5; border-radius: 6px; color: #6b4e00;">
                                    ⏸ <?php esc_html_e('Tracking is disabled — the numbers below are historical data. New visits are no longer counted.', '1001web-maintenance-launch-pages'); ?>
                                </p>
                                <?php endif; ?>
                                
                                <div style="display: flex; gap: 20px; flex-wrap: wrap;">
                                    <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 12px; padding: 20px 30px; text-align: center; flex: 1; min-width: 150px;">
                                        <div style="font-size: 36px; line-height: 1.2; margin-bottom: 4px; font-weight: bold; color: #fff;" id="mg-stats-visits-count"><?php echo esc_html(number_format_i18n($stats_visits)); ?></div>
                                        <div style="font-size: 14px; color: rgba(255,255,255,0.8);"><?php esc_html_e('Total visits', '1001web-maintenance-launch-pages'); ?></div>
                                    </div>
                                    <div style="background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); border-radius: 12px; padding: 20px 30px; text-align: center; flex: 1; min-width: 150px;">
                                        <div style="font-size: 36px; line-height: 1.2; margin-bottom: 4px; font-weight: bold; color: #fff;" id="mg-stats-unique-count"><?php echo esc_html(number_format_i18n($stats_unique)); ?></div>
                                        <div style="font-size: 14px; color: rgba(255,255,255,0.8);"><?php esc_html_e('Unique visitors', '1001web-maintenance-launch-pages'); ?></div>
                                    </div>
                                </div>

                                <?php if ($stats_start): ?>
                                <p style="margin-top: 15px; color: #666; font-size: 13px; text-align: center;">
                                    📅 <?php esc_html_e('Since', '1001web-maintenance-launch-pages'); ?> <?php
                                    // v2.9.181 — format de date du site ; date locale lue dans le fuseau du site.
                                    $mgenius_stats_ts = MGENIUS_Settings::local_to_timestamp($stats_start);
                                    echo esc_html( $mgenius_stats_ts ? wp_date( get_option('date_format') . ' ' . get_option('time_format'), $mgenius_stats_ts ) : $stats_start );
                                    ?>
                                </p>
                                <?php endif; ?>

                                <div style="margin-top: 15px; text-align: center;">
                                    <button type="button" id="mg-reset-stats" class="button" style="color: #dc3545; border-color: #dc3545;">
                                        🗑️ <?php esc_html_e('Reset statistics', '1001web-maintenance-launch-pages'); ?>
                                    </button>
                                </div>
                            </div>
                            </div><!-- Fin Stats -->
                                </div>
                            </div><!-- Fin ACCORDION Stats -->

                            <!-- ACCORDION: Whitelist -->
                            <div data-mg-level="advanced" class="mg-accordion">
                                <div class="mg-accordion-header">
                                    <span class="mg-accordion-arrow">▶</span>
                                    <h3 class="mg-accordion-title">✅ <?php esc_html_e('Whitelist (Allow Access)', '1001web-maintenance-launch-pages'); ?></h3>
                                    <span class="mg-accordion-tooltip" title="<?php esc_attr_e('Define who can access the site during maintenance: roles, IPs, specific URLs.', '1001web-maintenance-launch-pages'); ?>">?</span>
                                </div>
                                <div class="mg-accordion-body">
                                    <div style="position: relative;">
                                        
                                        <p class="mg-field-description" style="margin-bottom: 20px;">
                                            <?php esc_html_e('Items in the whitelist can access the site EVEN if maintenance is enabled.', '1001web-maintenance-launch-pages'); ?>
                                        </p>

                                        <div class="mg-form-group">
                                            <label class="mg-checkbox-label">
                                                <input type="checkbox" id="mg-whitelist-enabled" <?php checked(!empty($settings['whitelist_enabled']), true); ?>>
                                                <?php esc_html_e('Enable custom whitelist', '1001web-maintenance-launch-pages'); ?>
                                            </label>
                                            <p class="mg-field-description"><?php esc_html_e('Note: WordPress administrators always have access, unless their IP address or user agent is on the blacklist.', '1001web-maintenance-launch-pages'); ?></p>
                                        </div>

                                        <div id="mg-whitelist-options" style="<?php echo empty($settings['whitelist_enabled']) ? 'display:none;' : ''; ?>">
                                            
                                            <div class="mg-separator"></div>

                                            <!-- Whitelist Roles -->
                                            <div class="mg-form-group">
                                                <label><?php esc_html_e('Allowed roles', '1001web-maintenance-launch-pages'); ?></label>
                                                <div class="mg-checkbox-grid">
                                                    <?php foreach ($roles as $mgenius_role => $mgenius_role_name): ?>
                                                    <label class="mg-checkbox-label">
                                                        <input type="checkbox" 
                                                               name="whitelist_roles[]" 
                                                               value="<?php echo esc_attr($mgenius_role); ?>"
                                                               <?php checked(in_array($mgenius_role, $settings['whitelist_roles'] ?? ['administrator'], true), true); ?>
                                                               <?php disabled($mgenius_role, 'administrator'); ?>>
                                                        <?php echo esc_html($mgenius_role_name); ?>
                                                        <?php if ($mgenius_role === 'administrator'): ?><small><?php esc_html_e('(always active)', '1001web-maintenance-launch-pages'); ?></small><?php endif; ?>
                                                    </label>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>

                                            <!-- Whitelist URLs -->
                                            <div class="mg-form-group">
                                                <label for="mg-whitelist-urls"><?php esc_html_e('Accessible URLs (one per line)', '1001web-maintenance-launch-pages'); ?></label>
                                                <textarea id="mg-whitelist-urls" rows="4" placeholder="/contact&#10;/legal-notice&#10;/api/*"><?php echo esc_textarea(implode("\n", $settings['whitelist_urls'] ?? [])); ?></textarea>
                                            </div>

                                            <!-- Whitelist IPs -->
                                            <div class="mg-form-group">
                                                <label for="mg-whitelist-ips"><?php esc_html_e('Allowed IPs (one per line)', '1001web-maintenance-launch-pages'); ?></label>
                                                <textarea id="mg-whitelist-ips" rows="4" placeholder="192.168.1.*&#10;10.0.0.0/24&#10;203.0.113.50"><?php echo esc_textarea(implode("\n", $settings['whitelist_ips'] ?? [])); ?></textarea>
                                                <?php $mgenius_current_ip = class_exists( 'MGENIUS_Main' ) ? MGENIUS_Main::client_ip() : ''; ?>
                                                <?php if ( $mgenius_current_ip && '0.0.0.0' !== $mgenius_current_ip ) : ?>
                                                <p class="mg-help-text" style="margin-top:8px;display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                                                    <span><?php esc_html_e( 'Your current IP address:', '1001web-maintenance-launch-pages' ); ?> <code id="mg-current-ip"><?php echo esc_html( $mgenius_current_ip ); ?></code></span>
                                                    <button type="button" class="button button-small" id="mg-add-current-ip"><?php esc_html_e( 'Add my IP', '1001web-maintenance-launch-pages' ); ?></button>
                                                </p>
                                                <?php endif; ?>
                                            </div>

                                            <!-- Whitelist User-Agents -->
                                            <div class="mg-form-group">
                                                <label for="mg-whitelist-user-agents"><?php esc_html_e('Allowed User-Agents', '1001web-maintenance-launch-pages'); ?></label>
                                                <textarea id="mg-whitelist-user-agents" rows="3" aria-describedby="mg-whitelist-user-agents-warning"><?php echo esc_textarea(implode("\n", $settings['whitelist_user_agents'] ?? [])); ?></textarea>
                                                <p class="mg-field-description" id="mg-whitelist-user-agents-warning">⚠️ <?php esc_html_e('A user agent is easy to fake: anyone can send the name of a robot and see the site. Serving the site to search engine robots but not to visitors can also be treated as cloaking by search engines.', '1001web-maintenance-launch-pages'); ?></p>
                                            </div>

                                        </div>

                                        <div class="mg-form-actions">
                                            <p class="mg-autosave-note" aria-live="polite"><span class="mg-autosave-dot" aria-hidden="true"></span><span class="mg-autosave-text"><?php esc_html_e('Changes are saved automatically.', '1001web-maintenance-launch-pages'); ?></span></p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- ACCORDION: Blacklist -->
                            <div data-mg-level="advanced" class="mg-accordion">
                                <div class="mg-accordion-header">
                                    <span class="mg-accordion-arrow">▶</span>
                                    <h3 class="mg-accordion-title">🚫 <?php esc_html_e('Blacklist (Block Access)', '1001web-maintenance-launch-pages'); ?></h3>
                                    <span class="mg-accordion-tooltip" title="<?php esc_attr_e('Block specific IPs or user agents from accessing your site.', '1001web-maintenance-launch-pages'); ?>">?</span>
                                </div>
                                <div class="mg-accordion-body">
                                    <div style="position: relative;">
                                        
                                        <p class="mg-field-description" style="margin-bottom: 20px;">
                                            <?php esc_html_e('Items in the blacklist are blocked even when maintenance is off, on pages generated by WordPress. Outside maintenance, a page served directly by a page cache does not reach the blacklist: for a hard block, use your firewall or Cloudflare.', '1001web-maintenance-launch-pages'); ?>
                                        </p>

                                        <div class="mg-form-group">
                                            <label class="mg-checkbox-label">
                                                <input type="checkbox" id="mg-blacklist-enabled" <?php checked(!empty($settings['blacklist_enabled']), true); ?>>
                                                <?php esc_html_e('Enable blacklist', '1001web-maintenance-launch-pages'); ?>
                                            </label>
                                        </div>

                                        <div id="mg-blacklist-options" style="<?php echo empty($settings['blacklist_enabled']) ? 'display:none;' : ''; ?>">
                                            
                                            <div class="mg-separator"></div>

                                            <!-- Blacklist IPs -->
                                            <div class="mg-form-group">
                                                <label for="mg-blacklist-ips"><?php esc_html_e('Blocked IPs (one per line)', '1001web-maintenance-launch-pages'); ?></label>
                                                <textarea id="mg-blacklist-ips" rows="4" placeholder="192.168.1.100&#10;10.0.0.50"><?php echo esc_textarea(implode("\n", $settings['blacklist_ips'] ?? [])); ?></textarea>
                                            </div>

                                            <!-- Blacklist User-Agents -->
                                            <div class="mg-form-group">
                                                <label for="mg-blacklist-user-agents"><?php esc_html_e('Blocked User-Agents', '1001web-maintenance-launch-pages'); ?></label>
                                                <textarea id="mg-blacklist-user-agents" rows="3" placeholder="BadBot&#10;MaliciousCrawler"><?php echo esc_textarea(implode("\n", $settings['blacklist_user_agents'] ?? [])); ?></textarea>
                                            </div>

                                            <!-- Message personnalisé -->
                                            <div class="mg-form-group">
                                                <label for="mg-blacklist-message"><?php esc_html_e('Message shown to blocked visitors', '1001web-maintenance-launch-pages'); ?></label>
                                                <textarea id="mg-blacklist-message" rows="2" placeholder="<?php esc_attr_e('Access denied', '1001web-maintenance-launch-pages'); ?>"><?php echo esc_textarea($settings['blacklist_message'] ?? __('Access denied.', '1001web-maintenance-launch-pages')); ?></textarea>
                                            </div>

                                            <?php // Case manquante : le journal des blocages ne pouvait pas etre active. ?>
                                            <div class="mg-form-group">
                                                <label class="mg-checkbox-label">
                                                    <input type="checkbox" id="mg-blacklist-logging" <?php checked(!empty($settings['blacklist_logging'])); ?>>
                                                    <?php esc_html_e('Log blocked attempts (date, IP address, user agent, reason) in the Blacklist Logs below', '1001web-maintenance-launch-pages'); ?>
                                                </label>
                                            </div>

                                        </div>

                                        <div class="mg-form-actions">
                                            <p class="mg-autosave-note" aria-live="polite"><span class="mg-autosave-dot" aria-hidden="true"></span><span class="mg-autosave-text"><?php esc_html_e('Changes are saved automatically.', '1001web-maintenance-launch-pages'); ?></span></p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- ACCORDION: Blacklist Logs -->
                            <div data-mg-level="advanced" class="mg-accordion">
                                <div class="mg-accordion-header">
                                    <span class="mg-accordion-arrow">▶</span>
                                    <h3 class="mg-accordion-title">📋 <?php esc_html_e('Blacklist Logs', '1001web-maintenance-launch-pages'); ?></h3>
                                    <span class="mg-accordion-tooltip" title="<?php esc_attr_e('View blocked access attempts.', '1001web-maintenance-launch-pages'); ?>">?</span>
                                </div>
                                <div class="mg-accordion-body">
                                    <div style="position: relative;">
                                        
                                        <p class="mg-field-description" style="margin-bottom: 20px;">
                                            <?php esc_html_e('History of blocked access attempts by the blacklist.', '1001web-maintenance-launch-pages'); ?>
                                        </p>

                                        <div id="mg-blacklist-logs" class="mg-logs-container">
                                            <?php 
                                            $logs = get_option('mgenius_blacklist_logs', []);
                                            // Entries of the expected shape only (a corrupted value
                                            // used to make this screen end with a fatal error).
                                            $logs = is_array($logs) ? array_filter($logs, 'is_array') : [];
                                            if (empty($logs)): ?>
                                            <p class="mg-no-logs" style="color: #666; font-style: italic;"><?php esc_html_e('No blocks recorded', '1001web-maintenance-launch-pages'); ?></p>
                                            <?php else: ?>
                                            <table class="mg-logs-table">
                                                <thead>
                                                    <tr>
                                                        <th><?php esc_html_e('Date', '1001web-maintenance-launch-pages'); ?></th>
                                                        <th><?php esc_html_e('IP', '1001web-maintenance-launch-pages'); ?></th>
                                                        <th><?php esc_html_e('User-Agent', '1001web-maintenance-launch-pages'); ?></th>
                                                        <th><?php esc_html_e('Reason', '1001web-maintenance-launch-pages'); ?></th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach (array_slice(array_reverse($logs), 0, 50) as $log): ?>
                                                    <tr>
                                                        <td><?php echo esc_html(date_i18n('d/m/Y H:i:s', strtotime((string) ($log['time'] ?? '')))); ?></td>
                                                        <td><?php echo esc_html((string) ($log['ip'] ?? '')); ?></td>
                                                        <td class="mg-log-ua"><?php echo esc_html(substr((string) ($log['user_agent'] ?? '-'), 0, 50)); ?></td>
                                                        <td><?php echo esc_html((string) ($log['reason'] ?? '')); ?></td>
                                                    </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                            <?php endif; ?>
                                        </div>

                                        <div class="mg-form-actions">
                                            <button type="button" class="mg-btn mg-btn-secondary" id="mg-refresh-logs">
                                                🔄 <?php esc_html_e('Refresh', '1001web-maintenance-launch-pages'); ?>
                                            </button>
                                            <button type="button" class="mg-btn mg-btn-danger" id="mg-clear-logs">
                                                🗑️ <?php esc_html_e('Clear logs', '1001web-maintenance-launch-pages'); ?>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                    </div>
                </div>


                </div><!-- /tab-access -->

                <!-- ========================================
                     ONGLET
                     ======================================== -->
                <!-- ========================================
                     ONGLET
                     ======================================== -->

                <div class="mg-tab-content" id="tab-seo" style="display:none;">
                    <div class="mg-card">
                        <div class="mg-card-header">
                            <h2><?php esc_html_e('SEO & Technical', '1001web-maintenance-launch-pages'); ?></h2>
                            <div class="mg-accordion-controls">
                                <button type="button" class="mg-btn mg-btn-sm mg-btn-expand-all"><?php esc_html_e('Expand All', '1001web-maintenance-launch-pages'); ?></button>
                                <button type="button" class="mg-btn mg-btn-sm mg-btn-collapse-all"><?php esc_html_e('Collapse All', '1001web-maintenance-launch-pages'); ?></button>
                            </div>
                        </div>
                        <div class="mg-card-body">

                            <!-- Données & désinstallation -->
                            <div class="mg-accordion">
                                <div class="mg-accordion-header">
                                    <span class="mg-accordion-arrow">▶</span>
                                    <h3 class="mg-accordion-title">🗑️ <?php esc_html_e('Data &amp; Uninstall', '1001web-maintenance-launch-pages'); ?></h3>
                                    <span class="mg-accordion-tooltip" title="<?php esc_attr_e('Controls what happens to your settings when the plugin is deleted.', '1001web-maintenance-launch-pages'); ?>">?</span>
                                </div>
                                <div class="mg-accordion-body">
                                    <div class="mg-form-group">
                                        <label class="mg-checkbox-label">
                                            <input type="checkbox" id="mg-purge-data-on-uninstall" name="purge_data_on_uninstall" <?php checked(!empty($settings['purge_data_on_uninstall']), true); ?>>
                                            <?php esc_html_e('Delete all my settings if I uninstall the plugin', '1001web-maintenance-launch-pages'); ?>
                                            <span class="mg-info-tooltip" data-tooltip="<?php esc_attr_e('OFF by default: your settings, presets and stats are kept even if the plugin is deleted, so you can reinstall without losing anything. Enable only if you want a full wipe on uninstall.', '1001web-maintenance-launch-pages'); ?>" data-tooltip-pos="bottom">?</span>
                                        </label>
                                        <p class="mg-field-description" style="color:#b45309;">
                                            ⚠️ <?php esc_html_e('When enabled, deleting the plugin erases everything permanently. Leave OFF to keep your configuration safe across reinstalls and updates.', '1001web-maintenance-launch-pages'); ?>
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <!-- Moved from General tab -->
                            <!-- ACCORDION: SEO -->
                            <div class="mg-accordion">
                                <div class="mg-accordion-header">
                                    <span class="mg-accordion-arrow">▶</span>
                                    <h3 class="mg-accordion-title">🔍 <?php esc_html_e('SEO & Search Engines', '1001web-maintenance-launch-pages'); ?></h3>
                                    <span class="mg-accordion-tooltip" title="<?php esc_attr_e('Configure how search engines handle your site during maintenance. HTTP 503 tells them to come back later.', '1001web-maintenance-launch-pages'); ?>">?</span>
                                    <?php if (!empty($settings['seo_503_enabled'])): ?>
                                    <span class="mg-accordion-badge mg-badge-ok">✓</span>
                                    <?php else: ?>
                                    <?php endif; ?>
                                </div>
                                <div class="mg-accordion-body">

                            <!-- Section SEO 503 -->
                            <div style="position: relative;">

                            <div class="mg-form-group">
                                <label class="mg-checkbox-label">
                                    <input
                                        type="checkbox"
                                        id="mg-seo-503"
                                        name="seo_503_enabled"
                                        <?php checked(!empty($settings['seo_503_enabled']), true); ?>
                                    >
                                    <?php esc_html_e('Enable HTTP 503 response (Service Unavailable)', '1001web-maintenance-launch-pages'); ?>
                                </label>
                                <p class="mg-field-description">
                                    <?php esc_html_e('Tells search engines that the site is temporarily unavailable.', '1001web-maintenance-launch-pages'); ?> 
                                </p>
                            </div>

                            <div class="mg-form-group">
                                <label for="mg-retry-after">
                                    <?php esc_html_e('Retry-After (hours)', '1001web-maintenance-launch-pages'); ?>
                                    <span class="mg-info-tooltip" data-tooltip="<?php esc_attr_e('Tells bots how long to wait before coming back.', '1001web-maintenance-launch-pages'); ?>" data-tooltip-pos="bottom">?</span>
                                </label>
                                <input 
                                    type="number" 
                                    id="mg-retry-after" 
                                    name="retry_after_hours"
                                    value="<?php echo esc_attr($settings['retry_after_hours'] ?? ''); ?>"
                                    placeholder="<?php esc_attr_e('e.g. 24', '1001web-maintenance-launch-pages'); ?>"
                                    min="1"
                                    max="168"
                                    style="width: 100px;"
                                >
                            </div>

                            <div class="mg-form-group">
                                <label class="mg-checkbox-label">
                                    <input
                                        type="checkbox"
                                        id="mg-noindex"
                                        name="noindex_enabled"
                                        <?php checked(!empty($settings['noindex_enabled']), true); ?>
                                    >
                                    <?php esc_html_e('Add meta noindex, nofollow', '1001web-maintenance-launch-pages'); ?>
                                </label>
                            </div>

                            <div class="mg-form-group">
                                <label class="mg-checkbox-label">
                                    <input
                                        type="checkbox"
                                        id="mg-rest-content-block"
                                        name="rest_content_block"
                                        <?php checked(!empty($settings['rest_content_block']), true); ?>
                                    >
                                    <?php esc_html_e('Hide the site content from the REST API during maintenance', '1001web-maintenance-launch-pages'); ?>
                                </label>
                                <p class="mg-field-description"><?php esc_html_e('Without this, your pages and posts can still be read at /wp-json/wp/v2/ while the site is closed. Editors, administrators (in the block editor and apps) and the visitors you let in keep access. Untick it only if an app or a service reads your content through the REST API.', '1001web-maintenance-launch-pages'); ?></p>
                            </div>
                            </div><!-- Fin SEO -->

                                </div>
                            </div><!-- Fin ACCORDION SEO -->

                            <!-- ACCORDION: Crédits — opt-in (WP.org guideline 10) -->
                            <div class="mg-accordion">
                                <div class="mg-accordion-header">
                                    <span class="mg-accordion-arrow">▶</span>
                                    <h3 class="mg-accordion-title">©️ <?php esc_html_e('Credits', '1001web-maintenance-launch-pages'); ?></h3>
                                    <span class="mg-accordion-tooltip" title="<?php esc_attr_e('No credit is shown on the maintenance page by default. You can optionally display a small credit to support development.', '1001web-maintenance-launch-pages'); ?>">?</span>
                                    <?php if (!empty($settings['show_powered_by'])): ?>
                                    <span class="mg-accordion-badge mg-badge-ok">✓</span>
                                    <?php else: ?>
                                    <span class="mg-accordion-badge mg-badge-default">○</span>
                                    <?php endif; ?>
                                </div>
                                <div class="mg-accordion-body">

                            <div class="mg-form-group">
                                <label class="mg-checkbox-label">
                                    <input
                                        type="checkbox"
                                        id="mg-show-powered-by"
                                        name="show_powered_by"
                                        <?php checked(!empty($settings['show_powered_by']), true); ?>
                                    >
                                    <?php esc_html_e('Display a "Powered by 1001Web&trade;" credit on the maintenance page', '1001web-maintenance-launch-pages'); ?>
                                    <span class="mg-info-tooltip" data-tooltip="<?php esc_attr_e('Disabled by default. Checking this box shows a small, discreet credit at the bottom of your maintenance page and helps support development. Thank you!', '1001web-maintenance-launch-pages'); ?>" data-tooltip-pos="bottom">?</span>
                                </label>
                            </div>

                                </div>
                            </div><!-- Fin ACCORDION Crédits -->


                            <!-- Moved from General tab -->
                            <!-- ACCORDION: RGPD -->
                            <div class="mg-accordion">
                                <div class="mg-accordion-header">
                                    <span class="mg-accordion-arrow">▶</span>
                                    <h3 class="mg-accordion-title">🔒 <?php esc_html_e('GDPR mode', '1001web-maintenance-launch-pages'); ?></h3>
                                    <span class="mg-accordion-tooltip" title="<?php esc_attr_e('GDPR mode blocks animations hosted on other websites. Fonts are always included in the plugin.', '1001web-maintenance-launch-pages'); ?>">?</span>
                                    <?php if (!empty($settings['rgpd_mode'])): ?>
                                    <span class="mg-accordion-badge mg-badge-ok">✓</span>
                                    <?php else: ?>
                                    <span class="mg-accordion-badge mg-badge-default">○</span>
                                    <?php endif; ?>
                                </div>
                                <div class="mg-accordion-body">

                            <div class="mg-form-group">
                                <label class="mg-checkbox-label">
                                    <input
                                        type="checkbox"
                                        id="mg-rgpd-mode"
                                        name="rgpd_mode"
                                        <?php checked(!empty($settings['rgpd_mode']), true); ?>
                                    >
                                    <?php esc_html_e('GDPR mode — block animations hosted on other websites', '1001web-maintenance-launch-pages'); ?>
                                </label>
                                <p class="mg-field-description">
                                    <?php esc_html_e('When enabled, your maintenance page loads no animations from other websites, so your visitors\' IP address is not sent to those services. Fonts are always included in the plugin.', '1001web-maintenance-launch-pages'); ?>
                                </p>
                                <div class="mg-field-description" style="margin-top:8px;padding:10px 12px;background:#f0f9ff;border-left:3px solid #0284c7;border-radius:4px;">
                                    <strong><?php esc_html_e('What this turns off:', '1001web-maintenance-launch-pages'); ?></strong>
                                    <ul style="margin:6px 0 0;padding-left:18px;">
                                        <li><?php esc_html_e('Lottie animations hosted on another website — an external animation URL is ignored. Upload the file to your Media Library to keep using it.', '1001web-maintenance-launch-pages'); ?></li>
                                        <li><?php esc_html_e('Services you add yourself still load from their own servers: Cloudflare Turnstile, YouTube or Vimeo video backgrounds, and images hosted on another website.', '1001web-maintenance-launch-pages'); ?></li>
                                    </ul>
                                    <p style="margin:8px 0 0;">
                                        <?php esc_html_e('This option is enabled by default. Turning it off allows animations hosted on another website, and your visitors\' IP address will then be sent to that website.', '1001web-maintenance-launch-pages'); ?>
                                    </p>
                                </div>
                            </div>

                                </div>
                            </div><!-- Fin ACCORDION RGPD -->

                        </div><!-- /mg-card-body -->
                    </div><!-- /mg-card -->
                </div><!-- /tab-seo -->

                <div class="mg-tab-content" id="tab-diagnostic" style="display:none;">
                    <div class="mg-card">
                        <div class="mg-card-header">
                            <h2>🩺 <?php esc_html_e('Diagnostic — Verify everything works', '1001web-maintenance-launch-pages'); ?></h2>
                        </div>
                        <div class="mg-card-body">
                            <p class="mg-diag-intro">
                                <?php esc_html_e('Run this analysis before collecting subscribers or enabling maintenance on a client site. Each check verifies that your server can actually deliver what the plugin promises — and tells you exactly how to fix any issue found.', '1001web-maintenance-launch-pages'); ?>
                                <span class="mg-info-tooltip" data-tooltip="<?php esc_attr_e('All checks are read-only except the email test (one real message to the admin address) and a temporary database probe that is deleted immediately. Nothing runs in the background — the analysis only executes when you click the button.', '1001web-maintenance-launch-pages'); ?>">?</span>
                            </p>

                            <div class="mg-diag-actions">
                                <button type="button" class="mg-btn mg-btn-primary" id="mg-diag-run">
                                    🔍 <?php esc_html_e('Run analysis', '1001web-maintenance-launch-pages'); ?>
                                </button>
                                <span class="mg-diag-last" id="mg-diag-last">
                                    <?php
                                    $mgenius_diag_results = class_exists('MGENIUS_Diagnostic') ? MGENIUS_Diagnostic::get_results() : null;
                                    if ($mgenius_diag_results) {
                                        /* translators: %s: formatted date */
                                        echo esc_html( sprintf( __('Last analysis: %s', '1001web-maintenance-launch-pages'), wp_date( get_option('date_format') . ' ' . get_option('time_format'), $mgenius_diag_results['timestamp'] ) ) );
                                    } else {
                                        esc_html_e('Never analyzed — run your first check.', '1001web-maintenance-launch-pages');
                                    }
                                    ?>
                                </span>
                            </div>

                            <?php if (class_exists('MGENIUS_Diagnostic') && MGENIUS_Diagnostic::results_in_other_language($mgenius_diag_results)) : ?>
                            <p class="mg-diag-lang-note" id="mg-diag-lang-note">ℹ️ <?php esc_html_e('These results come from an analysis run in another language. Click Run analysis to see them in your language.', '1001web-maintenance-launch-pages'); ?></p>
                            <?php endif; ?>
                            <div class="mg-diag-results" id="mg-diag-results">
                                <?php
                                if ($mgenius_diag_results && !empty($mgenius_diag_results['checks'])) :
                                    foreach ($mgenius_diag_results['checks'] as $mgenius_diag_id => $mgenius_diag_check) :
                                ?>
                                <div class="mg-diag-item mg-diag-<?php echo esc_attr($mgenius_diag_check['status']); ?>" data-check="<?php echo esc_attr($mgenius_diag_id); ?>">
                                    <span class="mg-diag-status" aria-hidden="true"></span>
                                    <div class="mg-diag-body">
                                        <strong class="mg-diag-label">
                                            <?php echo esc_html($mgenius_diag_check['label']); ?>
                                            <?php if (!empty($mgenius_diag_check['tooltip'])) : ?>
                                            <span class="mg-info-tooltip" data-tooltip="<?php echo esc_attr($mgenius_diag_check['tooltip']); ?>">?</span>
                                            <?php endif; ?>
                                        </strong>
                                        <p class="mg-diag-detail"><?php echo esc_html($mgenius_diag_check['detail']); ?></p>
                                        <?php if (!empty($mgenius_diag_check['fix'])) : ?>
                                        <p class="mg-diag-fix">💡 <?php echo esc_html($mgenius_diag_check['fix']); ?></p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php
                                    endforeach;
                                endif;
                                ?>
                            </div>

                            <!-- Assistance guidée en 4 étapes (rapport système joint d'office) -->
                            <div class="mg-support-block">
                                <h3 class="mg-needhelp-title">🆘 <?php esc_html_e('Need help?', '1001web-maintenance-launch-pages'); ?></h3>
                                <p class="mg-support-intro"><?php esc_html_e('Answer a few simple questions. We automatically attach a technical report (versions, theme, plugins, diagnostic) so we can solve your problem without asking you for details.', '1001web-maintenance-launch-pages'); ?></p>
                                <button type="button" class="mg-btn mg-btn-primary" id="mg-support-open"><?php esc_html_e('Request assistance', '1001web-maintenance-launch-pages'); ?></button>
                            </div>

                            <div id="mg-support-overlay" class="mg-support-overlay" style="display:none;" role="dialog" aria-modal="true" aria-labelledby="mg-support-title">
                              <div class="mg-support-modal">
                                <button type="button" class="mg-support-close" id="mg-support-close" aria-label="<?php esc_attr_e('Close', '1001web-maintenance-launch-pages'); ?>">&times;</button>
                                <div class="mg-support-progress"><div class="mg-support-progress-bar" id="mg-support-progress" style="width:25%;"></div></div>
                                <h2 id="mg-support-title" class="screen-reader-text"><?php esc_html_e('Request assistance', '1001web-maintenance-launch-pages'); ?></h2>

                                <div class="mg-support-step" data-step="1">
                                    <p class="mg-support-count"><?php esc_html_e('Step 1 of 4', '1001web-maintenance-launch-pages'); ?></p>
                                    <h3><?php esc_html_e('What is the problem?', '1001web-maintenance-launch-pages'); ?></h3>
                                    <div class="mg-support-choices">
                                        <button type="button" class="mg-support-choice" data-value="page_not_showing"><?php esc_html_e('The maintenance page does not show', '1001web-maintenance-launch-pages'); ?></button>
                                        <button type="button" class="mg-support-choice" data-value="page_stuck"><?php esc_html_e('The page stays after I turn maintenance off', '1001web-maintenance-launch-pages'); ?></button>
                                        <button type="button" class="mg-support-choice" data-value="design"><?php esc_html_e('Appearance or design', '1001web-maintenance-launch-pages'); ?></button>
                                        <button type="button" class="mg-support-choice" data-value="countdown_emails"><?php esc_html_e('Countdown or email notifications', '1001web-maintenance-launch-pages'); ?></button>
                                        <button type="button" class="mg-support-choice" data-value="access"><?php esc_html_e('Access, passwords or tokens', '1001web-maintenance-launch-pages'); ?></button>
                                        <button type="button" class="mg-support-choice" data-value="other"><?php esc_html_e('Something else', '1001web-maintenance-launch-pages'); ?></button>
                                    </div>
                                </div>

                                <div class="mg-support-step" data-step="2" style="display:none;">
                                    <p class="mg-support-count"><?php esc_html_e('Step 2 of 4', '1001web-maintenance-launch-pages'); ?></p>
                                    <h3><?php esc_html_e('Tell us what happened', '1001web-maintenance-launch-pages'); ?></h3>
                                    <label for="mg-support-desc"><?php esc_html_e('Description', '1001web-maintenance-launch-pages'); ?></label>
                                    <textarea id="mg-support-desc" rows="4" placeholder="<?php esc_attr_e('What did you do? What happened? What did you expect instead?', '1001web-maintenance-launch-pages'); ?>"></textarea>
                                    <label for="mg-support-since"><?php esc_html_e('When did it start?', '1001web-maintenance-launch-pages'); ?></label>
                                    <select id="mg-support-since">
                                        <option value=""><?php esc_html_e('Select…', '1001web-maintenance-launch-pages'); ?></option>
                                        <option value="after_plugin_update"><?php esc_html_e('After a plugin update', '1001web-maintenance-launch-pages'); ?></option>
                                        <option value="after_other_plugin"><?php esc_html_e('After installing another plugin', '1001web-maintenance-launch-pages'); ?></option>
                                        <option value="after_hosting_change"><?php esc_html_e('After a hosting or server change', '1001web-maintenance-launch-pages'); ?></option>
                                        <option value="always"><?php esc_html_e('It never worked', '1001web-maintenance-launch-pages'); ?></option>
                                        <option value="unknown"><?php esc_html_e('I am not sure', '1001web-maintenance-launch-pages'); ?></option>
                                    </select>
                                    <label for="mg-support-steps"><?php esc_html_e('Steps to reproduce (optional)', '1001web-maintenance-launch-pages'); ?></label>
                                    <textarea id="mg-support-steps" rows="3" placeholder="<?php esc_attr_e('1. I turn maintenance on…&#10;2. I open the site…&#10;3. I see…', '1001web-maintenance-launch-pages'); ?>"></textarea>
                                    <div class="mg-support-nav">
                                        <button type="button" class="mg-btn mg-btn-secondary mg-support-back">&larr; <?php esc_html_e('Back', '1001web-maintenance-launch-pages'); ?></button>
                                        <button type="button" class="mg-btn mg-btn-primary mg-support-next"><?php esc_html_e('Continue', '1001web-maintenance-launch-pages'); ?> &rarr;</button>
                                    </div>
                                </div>

                                <div class="mg-support-step" data-step="3" style="display:none;">
                                    <p class="mg-support-count"><?php esc_html_e('Step 3 of 4', '1001web-maintenance-launch-pages'); ?></p>
                                    <h3><?php esc_html_e('How can we reach you?', '1001web-maintenance-launch-pages'); ?></h3>
                                    <label for="mg-support-email"><?php esc_html_e('Your email', '1001web-maintenance-launch-pages'); ?></label>
                                    <input type="email" id="mg-support-email" value="<?php echo esc_attr(get_option('admin_email')); ?>" autocomplete="email">
                                    <label for="mg-support-url"><?php esc_html_e('Page concerned', '1001web-maintenance-launch-pages'); ?></label>
                                    <input type="url" id="mg-support-url" value="<?php echo esc_url(home_url('/')); ?>">
                                    <div class="mg-support-report-note">
                                        📋 <?php esc_html_e('A technical report is attached automatically: plugin version, WordPress, theme, active plugins, cache and diagnostic results. No API key, password or subscriber data is ever included.', '1001web-maintenance-launch-pages'); ?>
                                        <button type="button" class="mg-support-link" id="mg-support-preview"><?php esc_html_e('View the report', '1001web-maintenance-launch-pages'); ?></button>
                                        <span class="mg-support-refreshing"><?php esc_html_e('Refreshing the diagnostic…', '1001web-maintenance-launch-pages'); ?></span>
                                    </div>
                                    <pre id="mg-support-report-preview" data-label="<?php esc_attr_e('Technical report attached', '1001web-maintenance-launch-pages'); ?>" style="display:none;"></pre>
                                    <div class="mg-support-nav">
                                        <button type="button" class="mg-btn mg-btn-secondary mg-support-back">&larr; <?php esc_html_e('Back', '1001web-maintenance-launch-pages'); ?></button>
                                        <button type="button" class="mg-btn mg-btn-primary mg-support-next"><?php esc_html_e('Continue', '1001web-maintenance-launch-pages'); ?> &rarr;</button>
                                    </div>
                                </div>

                                <div class="mg-support-step" data-step="4" style="display:none;">
                                    <p class="mg-support-count"><?php esc_html_e('Step 4 of 4', '1001web-maintenance-launch-pages'); ?></p>
                                    <h3><?php esc_html_e('Review and send', '1001web-maintenance-launch-pages'); ?></h3>
                                    <div id="mg-support-summary" class="mg-support-summary"></div>
                                    <label class="mg-support-consent">
                                        <input type="checkbox" id="mg-support-consent">
                                        <span><?php
                                        printf(
                                            /* translators: %s is the privacy policy link */
                                            esc_html__('I agree that the information above may be used by 1001Web to handle my request. It is kept for the time needed to resolve the ticket and is not used for any other purpose. %s', '1001web-maintenance-launch-pages'),
                                            '<a href="' . esc_url( 0 === strpos( determine_locale(), 'fr' ) ? 'https://maintenancegenius.ca/politique-de-confidentialite/' : 'https://maintenancegenius.ca/en/privacy-policy/' ) . '" target="_blank" rel="noopener">' . esc_html__('Privacy policy', '1001web-maintenance-launch-pages') . '</a>'
                                        );
                                        ?></span>
                                    </label>
                                    <div class="mg-support-nav">
                                        <button type="button" class="mg-btn mg-btn-secondary mg-support-back">&larr; <?php esc_html_e('Back', '1001web-maintenance-launch-pages'); ?></button>
                                        <button type="button" class="mg-btn mg-btn-primary" id="mg-support-send"><?php esc_html_e('Send to support', '1001web-maintenance-launch-pages'); ?></button>
                                    </div>
                                    <p class="mg-support-delay"><?php esc_html_e('We reply within 24–48 business hours, by email.', '1001web-maintenance-launch-pages'); ?></p>
                                </div>

                                <div class="mg-support-step" data-step="done" style="display:none;">
                                    <div id="mg-support-result" role="status" aria-live="polite"></div>
                                </div>
                              </div>
                            </div>

                            <!-- Test courriel à la demande (throttlé 1/min côté serveur) -->
                            <div class="mg-diag-email-test">
                                <h3><?php esc_html_e('Send a test email', '1001web-maintenance-launch-pages'); ?>
                                    <span class="mg-info-tooltip" data-tooltip="<?php esc_attr_e('Sends one real email through your server, exactly like a subscriber notification. Limited to one test per minute. Leave the field empty to use the admin address.', '1001web-maintenance-launch-pages'); ?>">?</span>
                                </h3>
                                <div class="mg-diag-email-row">
                                    <label for="mg-diag-email-to" class="screen-reader-text"><?php esc_html_e('Recipient email address', '1001web-maintenance-launch-pages'); ?></label>
                                    <input type="email" id="mg-diag-email-to" placeholder="<?php echo esc_attr( get_option('admin_email') ); ?>" autocomplete="email">
                                    <button type="button" class="mg-btn mg-btn-secondary" id="mg-diag-email-send">
                                        📧 <?php esc_html_e('Send test', '1001web-maintenance-launch-pages'); ?>
                                    </button>
                                </div>
                                <p class="mg-diag-email-result" id="mg-diag-email-result" role="status"></p>
                            </div>

                        </div>
                    </div>
                </div>

                <!-- ========================================
                     ONGLET AIDE & SYSTÈME
                     ======================================== -->
                <div class="mg-tab-content" id="tab-help" style="display:none;">
                    <div class="mg-card">
                        <div class="mg-card-header">
                            <h2><?php esc_html_e('Help & System Information', '1001web-maintenance-launch-pages'); ?></h2>
                            <div class="mg-accordion-controls">
                                <button type="button" class="mg-btn mg-btn-sm mg-btn-expand-all"><?php esc_html_e('Expand All', '1001web-maintenance-launch-pages'); ?></button>
                                <button type="button" class="mg-btn mg-btn-sm mg-btn-collapse-all"><?php esc_html_e('Collapse All', '1001web-maintenance-launch-pages'); ?></button>
                            </div>
                        </div>
                        <div class="mg-card-body">

                            <div class="mg-support-first" style="display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;margin:0 0 20px;padding:14px 18px;background:#eef6ff;border:1px solid #cfe3ff;border-radius:10px;">
                                <span style="font-size:14px;line-height:1.5;color:#1e3a5f;">
                                    <strong><?php esc_html_e( 'Before contacting us, run the Diagnostic.', '1001web-maintenance-launch-pages' ); ?></strong>
                                    <?php esc_html_e( 'Most issues are identified there, with the fix to apply.', '1001web-maintenance-launch-pages' ); ?>
                                </span>
                                <button type="button" class="mg-btn mg-btn-primary mg-btn-sm mg-goto-diagnostic"><?php esc_html_e( 'Open the Diagnostic', '1001web-maintenance-launch-pages' ); ?></button>
                            </div>

                            <?php // Base de connaissances avec recherche instantanee. ?>
                            <?php include MGENIUS_PLUGIN_DIR . 'templates/help-kb.php'; ?>


                            <!-- ACCORDION: Informations Plugin -->
                            <div class="mg-accordion is-open">
                                <div class="mg-accordion-header">
                                    <span class="mg-accordion-arrow">▶</span>
                                    <h3 class="mg-accordion-title">📦 <?php esc_html_e('Plugin Information', '1001web-maintenance-launch-pages'); ?></h3>
                                    <span class="mg-accordion-tooltip" title="<?php esc_attr_e('Plugin version and build information.', '1001web-maintenance-launch-pages'); ?>">?</span>
                                    <span class="mg-accordion-badge mg-badge-ok">✓</span>
                                </div>
                                <div class="mg-accordion-body" style="display:block;">
                                    <div class="mg-system-info">
                                        <div class="mg-info-row">
                                            <span class="mg-info-label"><?php esc_html_e('Plugin version', '1001web-maintenance-launch-pages'); ?></span>
                                            <span class="mg-info-value"><strong><?php echo esc_html(MGENIUS_VERSION); ?></strong></span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- ACCORDION: Environnement Système -->
                            <div class="mg-accordion">
                                <div class="mg-accordion-header">
                                    <span class="mg-accordion-arrow">▶</span>
                                    <h3 class="mg-accordion-title">🖥️ <?php esc_html_e('System Environment', '1001web-maintenance-launch-pages'); ?></h3>
                                    <span class="mg-accordion-tooltip" title="<?php esc_attr_e('Server and WordPress information.', '1001web-maintenance-launch-pages'); ?>">?</span>
                                    <span class="mg-accordion-badge mg-badge-default">ℹ</span>
                                </div>
                                <div class="mg-accordion-body">
                                    <div class="mg-system-info">
                                        <div class="mg-info-row">
                                            <span class="mg-info-label"><?php esc_html_e('WordPress version', '1001web-maintenance-launch-pages'); ?></span>
                                            <span class="mg-info-value"><?php echo esc_html(get_bloginfo('version')); ?></span>
                                        </div>
                                        <div class="mg-info-row">
                                            <span class="mg-info-label"><?php esc_html_e('PHP version', '1001web-maintenance-launch-pages'); ?></span>
                                            <span class="mg-info-value">
                                                <?php 
                                                $php_version = phpversion();
                                                $php_ok = version_compare($php_version, '7.4', '>=');
                                                echo '<span style="color: ' . ($php_ok ? '#27ae60' : '#e74c3c') . ';">' . esc_html($php_version) . '</span>';
                                                if (!$php_ok) echo ' <small>(' . esc_html__('7.4+ recommended', '1001web-maintenance-launch-pages') . ')</small>';
                                                ?>
                                            </span>
                                        </div>
                                        <div class="mg-info-row">
                                            <span class="mg-info-label"><?php esc_html_e('Web server', '1001web-maintenance-launch-pages'); ?></span>
                                            <span class="mg-info-value"><?php echo esc_html( isset( $_SERVER['SERVER_SOFTWARE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SERVER_SOFTWARE'] ) ) : __( 'Not available', '1001web-maintenance-launch-pages' ) ); ?></span>
                                        </div>
                                        <div class="mg-info-row">
                                            <span class="mg-info-label"><?php esc_html_e('PHP memory limit', '1001web-maintenance-launch-pages'); ?></span>
                                            <span class="mg-info-value"><?php echo esc_html(ini_get('memory_limit')); ?></span>
                                        </div>
                                        <div class="mg-info-row">
                                            <span class="mg-info-label"><?php esc_html_e('Max upload', '1001web-maintenance-launch-pages'); ?></span>
                                            <span class="mg-info-value"><?php echo esc_html(ini_get('upload_max_filesize')); ?></span>
                                        </div>
                                        <div class="mg-info-row">
                                            <span class="mg-info-label"><?php esc_html_e('Active theme', '1001web-maintenance-launch-pages'); ?></span>
                                            <span class="mg-info-value"><?php echo esc_html(wp_get_theme()->get('Name')); ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- ACCORDION: Sécurité -->
                            <div class="mg-accordion">
                                <div class="mg-accordion-header">
                                    <span class="mg-accordion-arrow">▶</span>
                                    <h3 class="mg-accordion-title">🔒 <?php esc_html_e('Plugin Security', '1001web-maintenance-launch-pages'); ?></h3>
                                    <span class="mg-accordion-tooltip" title="<?php esc_attr_e('Security features implemented in this plugin.', '1001web-maintenance-launch-pages'); ?>">?</span>
                                    <span class="mg-accordion-badge mg-badge-ok">✓</span>
                                </div>
                                <div class="mg-accordion-body">
                                    <div class="mg-security-info" style="background: #e8f5e9; padding: 15px; border-radius: 8px; border-left: 4px solid #27ae60;">
                                        <p style="margin: 0 0 15px; font-weight: 600; color: #27ae60;">
                                            ✅ <?php esc_html_e('This plugin follows WordPress security best practices', '1001web-maintenance-launch-pages'); ?>
                                        </p>
                                        <div class="mg-security-checks" style="display: grid; gap: 8px;">
                                            <div style="display: flex; align-items: center; gap: 8px;">
                                                <span style="color: #27ae60;">✓</span>
                                                <span><strong><?php esc_html_e('CSRF Protection', '1001web-maintenance-launch-pages'); ?></strong> - <?php esc_html_e('WordPress nonces on every request that changes settings or data', '1001web-maintenance-launch-pages'); ?></span>
                                            </div>
                                            <div style="display: flex; align-items: center; gap: 8px;">
                                                <span style="color: #27ae60;">✓</span>
                                                <span><strong><?php esc_html_e('Sanitization', '1001web-maintenance-launch-pages'); ?></strong> - <?php esc_html_e('All user inputs are sanitized', '1001web-maintenance-launch-pages'); ?></span>
                                            </div>
                                            <div style="display: flex; align-items: center; gap: 8px;">
                                                <span style="color: #27ae60;">✓</span>
                                                <span><strong><?php esc_html_e('Escaping', '1001web-maintenance-launch-pages'); ?></strong> - <?php esc_html_e('All outputs are escaped (esc_html, esc_attr)', '1001web-maintenance-launch-pages'); ?></span>
                                            </div>
                                            <div style="display: flex; align-items: center; gap: 8px;">
                                                <span style="color: #27ae60;">✓</span>
                                                <span><strong><?php esc_html_e('Permissions', '1001web-maintenance-launch-pages'); ?></strong> - <?php esc_html_e('User capability verification (manage_options)', '1001web-maintenance-launch-pages'); ?></span>
                                            </div>
                                            <div style="display: flex; align-items: center; gap: 8px;">
                                                <span style="color: #27ae60;">✓</span>
                                                <span><strong><?php esc_html_e('Prepared queries', '1001web-maintenance-launch-pages'); ?></strong> - <?php esc_html_e('Every database query is prepared ($wpdb->prepare) or fixed, with no user input', '1001web-maintenance-launch-pages'); ?></span>
                                            </div>
                                            <div style="display: flex; align-items: center; gap: 8px;">
                                                <span style="color: #27ae60;">✓</span>
                                                <span><strong><?php esc_html_e('Passwords', '1001web-maintenance-launch-pages'); ?></strong> - <?php esc_html_e('Hashed with the WordPress password functions (bcrypt since WordPress 6.8)', '1001web-maintenance-launch-pages'); ?></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- ACCORDION: Backup & Migration -->
                            <div class="mg-accordion">
                                <div class="mg-accordion-header">
                                    <span class="mg-accordion-arrow">▶</span>
                                    <h3 class="mg-accordion-title">💾 <?php esc_html_e('Backup & Migration', '1001web-maintenance-launch-pages'); ?></h3>
                                    <span class="mg-accordion-tooltip" title="<?php esc_attr_e('Export or import all your settings.', '1001web-maintenance-launch-pages'); ?>">?</span>
                                    <span class="mg-accordion-badge mg-badge-default">ℹ</span>
                                </div>
                                <div class="mg-accordion-body">
                                    <div class="mg-backup-section" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                                        <!-- Export -->
                                        <div style="background: #f0f9ff; border: 2px dashed #3498db; border-radius: 12px; padding: 20px; text-align: center;">
                                            <div style="font-size: 40px; margin-bottom: 10px;">📤</div>
                                            <h4 style="margin: 0 0 10px; color: #2980b9;"><?php esc_html_e('Export All Settings', '1001web-maintenance-launch-pages'); ?></h4>
                                            <p style="color: #666; font-size: 13px; margin-bottom: 15px;">
                                                <?php esc_html_e('Download a complete backup of all your settings.', '1001web-maintenance-launch-pages'); ?>
                                            </p>
                                            <button type="button" id="mg-export-all-settings" class="mg-btn mg-btn-primary">
                                                📥 <?php esc_html_e('Download Backup', '1001web-maintenance-launch-pages'); ?>
                                            </button>
                                        </div>
                                        
                                        <!-- Import -->
                                        <div style="background: #f0fff4; border: 2px dashed #27ae60; border-radius: 12px; padding: 20px; text-align: center;">
                                            <div style="font-size: 40px; margin-bottom: 10px;">📥</div>
                                            <h4 style="margin: 0 0 10px; color: #27ae60;"><?php esc_html_e('Import Settings', '1001web-maintenance-launch-pages'); ?></h4>
                                            <p style="color: #666; font-size: 13px; margin-bottom: 15px;">
                                                <?php esc_html_e('Restore settings from a backup file.', '1001web-maintenance-launch-pages'); ?>
                                            </p>
                                            <input type="file" id="mg-import-settings-file" accept=".json" style="display: none;">
                                            <button type="button" id="mg-import-all-settings" class="mg-btn" style="background: #27ae60; color: #fff;">
                                                📤 <?php esc_html_e('Upload Backup', '1001web-maintenance-launch-pages'); ?>
                                            </button>
                                        </div>
                                    </div>
                                    
                                    <div class="mg-info-box" style="background: #fff3cd; border-left: 4px solid #ffc107; padding: 12px; border-radius: 4px; margin-top: 15px;">
                                        <p style="margin: 0; font-size: 13px; color: #856404;">
                                            ⚠️ <strong><?php esc_html_e('Note:', '1001web-maintenance-launch-pages'); ?></strong> 
                                            <?php esc_html_e('Import will overwrite current settings. Statistics are preserved.', '1001web-maintenance-launch-pages'); ?>
                                        </p>
                                    </div>
                                </div>
                            </div>


                            <!-- ACCORDION: Liens Utiles -->
                            <div class="mg-accordion">
                                <div class="mg-accordion-header">
                                    <span class="mg-accordion-arrow">▶</span>
                                    <h3 class="mg-accordion-title">🔗 <?php esc_html_e('Useful Links', '1001web-maintenance-launch-pages'); ?></h3>
                                    <span class="mg-accordion-tooltip" title="<?php esc_attr_e('Support and resources.', '1001web-maintenance-launch-pages'); ?>">?</span>
                                    <span class="mg-accordion-badge mg-badge-default">ℹ</span>
                                </div>
                                <div class="mg-accordion-body">
                                    <div class="mg-help-links">
                                        <?php // phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- Documentation hyperlink, no resource is loaded from this domain ?><a href="<?php echo esc_url( class_exists('MGENIUS_Support') ? MGENIUS_Support::ticket_url() : 'https://client.1001web.ca/submitticket.php' ); ?>" target="_blank" class="mg-help-link">
                                            <span class="mg-help-icon">🎫</span>
                                            <span><?php esc_html_e('Technical Support', '1001web-maintenance-launch-pages'); ?></span>
                                        </a>
                                        <a href="https://1001web.ca" target="_blank" class="mg-help-link">
                                            <span class="mg-help-icon">🌐</span>
                                            <span><?php esc_html_e('1001Web&trade; Website', '1001web-maintenance-launch-pages'); ?></span>
                                        </a>
                                        <button type="button" class="mg-help-link" id="mg-wizard-relaunch">
                                            <span class="mg-help-icon">🧭</span>
                                            <span><?php esc_html_e('Open the setup wizard again', '1001web-maintenance-launch-pages'); ?></span>
                                        </button>
                                    </div>
                                </div>
                            </div>


                        </div>
                    </div>
                </div>

                <?php
                // v2.9.186 — panels of the tabs added by an extension (mgenius_admin_tabs).
                foreach ($mgenius_ext_tabs as $mgenius_ext) :
                    ?>
                <div class="mg-tab-content mg-tab-ext-panel" id="tab-ext-<?php echo esc_attr($mgenius_ext['id']); ?>" style="display:none;">
                    <div class="mg-card mg-ext-card">
                        <?php call_user_func($mgenius_ext['callback']); ?>
                    </div>
                </div>
                <?php endforeach; ?>

        </div>

        <!-- Footer du plugin -->
        <div class="mg-footer">
            <p>
                <?php esc_html_e('Developed with passion by', '1001web-maintenance-launch-pages'); ?> <a href="https://www.1001web.ca" target="_blank">1001Web&trade;</a>
                | Anjou, Montréal, Québec
            </p>
        </div>


        <!-- ========================================
             BOUTONS FLOTTANTS
             ======================================== -->
        <div class="mg-floating-buttons" id="mg-floating-buttons">
            <button type="button" class="mg-float-btn mg-float-toggle <?php echo $settings['maintenance_enabled'] ? 'is-on' : 'is-off'; ?>" id="mg-float-toggle" aria-label="<?php esc_attr_e('Enable/Disable maintenance', '1001web-maintenance-launch-pages'); ?>" title="<?php esc_attr_e('Enable/Disable maintenance', '1001web-maintenance-launch-pages'); ?>">
                <span class="mg-float-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M18.36 6.64a9 9 0 1 1-12.73 0"/>
                        <line x1="12" y1="2" x2="12" y2="12"/>
                    </svg>
                </span>
                <span class="mg-float-label" id="mg-float-status"><?php echo esc_html( $settings['maintenance_enabled'] ? _x('ON', 'maintenance status', '1001web-maintenance-launch-pages') : _x('OFF', 'maintenance status', '1001web-maintenance-launch-pages') ); ?></span>
            </button>
            
            <button type="button" class="mg-float-btn mg-float-preview" id="mg-float-preview" aria-label="<?php esc_attr_e('Maintenance page preview', '1001web-maintenance-launch-pages'); ?>" title="<?php esc_attr_e('Maintenance page preview', '1001web-maintenance-launch-pages'); ?>">
                <span class="mg-float-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                        <circle cx="12" cy="12" r="3"/>
                    </svg>
                </span>
            </button>
            
            <button type="button" class="mg-float-btn mg-float-save" id="mg-float-save" aria-label="<?php esc_attr_e('Save now', '1001web-maintenance-launch-pages'); ?>" title="<?php esc_attr_e('Changes are saved automatically. Click to save now.', '1001web-maintenance-launch-pages'); ?>" data-label-pending="<?php esc_attr_e('Unsaved changes', '1001web-maintenance-launch-pages'); ?>" data-label-saving="<?php esc_attr_e('Saving…', '1001web-maintenance-launch-pages'); ?>" data-label-saved="<?php esc_attr_e('Saved ✓', '1001web-maintenance-launch-pages'); ?>" data-label-error="<?php esc_attr_e('Error', '1001web-maintenance-launch-pages'); ?>">
                <span class="mg-float-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/>
                        <polyline points="17 21 17 13 7 13 7 21"/>
                        <polyline points="7 3 7 8 15 8"/>
                    </svg>
                </span>
            </button>

            <?php // v2.9.174 — aide toujours à portée de main (pages du plugin seulement). ?>
            <button type="button" class="mg-float-btn mg-float-help" id="mg-float-help" aria-label="<?php esc_attr_e('Help', '1001web-maintenance-launch-pages'); ?>" title="<?php esc_attr_e('Help: search the guide or run the diagnostic', '1001web-maintenance-launch-pages'); ?>">
                <span class="mg-float-icon" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"/>
                        <path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/>
                        <line x1="12" y1="17" x2="12.01" y2="17"/>
                    </svg>
                </span>
            </button>

        </div>

<?php if ($wizard_needed): ?>
<!-- ============================================ -->
<!-- ONBOARDING WIZARD                            -->
<!-- ============================================ -->
<div id="mg-wizard-overlay" style="position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(0,0,0,0.7);z-index:999999;display:flex;align-items:center;justify-content:center;backdrop-filter:blur(4px);">
<div id="mg-wizard" style="background:#fff;border-radius:16px;max-width:640px;width:95%;max-height:90vh;overflow-y:auto;box-shadow:0 25px 80px rgba(0,0,0,0.3);position:relative;">

    <!-- Progress bar with rocket -->
    <div style="position:relative;height:8px;background:#e9ecef;border-radius:8px;margin:30px 40px 0;overflow:visible;">
        <div id="mg-wizard-progress" style="height:100%;background:linear-gradient(90deg,#667eea,#764ba2);width:20%;transition:width 0.5s cubic-bezier(0.34,1.56,0.64,1);border-radius:8px;"></div>
        <div id="mg-wiz-rocket" style="left:calc(20% - 14px);"><svg viewBox="0 0 64 64" width="28" height="28" style="display:block;filter:drop-shadow(0 2px 4px rgba(0,0,0,0.2))"><path d="M32 2c-4 8-6 16-6 24 0 4 .5 8 2 12h8c1.5-4 2-8 2-12 0-8-2-16-6-24z" fill="#e74c3c"/><path d="M28 38c-1 2-2 5-2 8l6-4 6 4c0-3-1-6-2-8h-8z" fill="#e74c3c"/><path d="M32 6c-3 7-4.5 14-4.5 20 0 4 .5 7.5 1.5 11h6c1-3.5 1.5-7 1.5-11 0-6-1.5-13-4.5-20z" fill="#ecf0f1"/><ellipse cx="32" cy="28" rx="3" ry="3.5" fill="#3498db"/><path d="M22 30c-4-2-6 0-7 4 2 2 5 3 8 4l-1-8z" fill="#e74c3c"/><path d="M42 30c4-2 6 0 7 4-2 2-5 3-8 4l1-8z" fill="#e74c3c"/><g class="mg-rocket-flame"><path d="M29 46c-1 4-2 10 3 16 5-6 4-12 3-16h-6z" fill="#f39c12"/><path d="M30 46c-.5 3-1 7 2 12 3-5 2.5-9 2-12h-4z" fill="#e74c3c"/><path d="M31 46c0 2-.5 5 1 8 1.5-3 1-6 1-8h-2z" fill="#f1c40f"/></g></svg></div>
    </div>

    <!-- Step 1: Bienvenue + Titre/Message -->
    <div class="mg-wizard-step" data-step="1" style="padding:20px 40px 30px;">
        <div style="text-align:center;margin-bottom:25px;">
            <h2 style="margin:0 0 8px;font-size:24px;color:#1B3A5C;"><?php esc_html_e('Welcome!', '1001web-maintenance-launch-pages'); ?></h2>
            <p style="margin:0;color:#666;font-size:15px;"><?php esc_html_e('Set up your maintenance page in less than 60 seconds.', '1001web-maintenance-launch-pages'); ?></p>
        </div>
        <div class="mg-wiz-tip"><span class="mg-wiz-tip-icon">💡</span><span><?php esc_html_e('Your title and message will be visible to all your visitors during maintenance.', '1001web-maintenance-launch-pages'); ?></span></div>
        <?php // v2.9.174 — deux questions et un ton : l'assistant écrit un message utile (quand revenir, comment joindre). ?>
        <div class="mg-wiz-compose">
            <div class="mg-wiz-compose-row">
                <label for="mg-wiz-return"><?php esc_html_e('When will you be back? (optional)', '1001web-maintenance-launch-pages'); ?></label>
                <input type="text" id="mg-wiz-return" maxlength="80" placeholder="<?php esc_attr_e('e.g. Monday at 9 a.m.', '1001web-maintenance-launch-pages'); ?>">
            </div>
            <div class="mg-wiz-compose-row">
                <label for="mg-wiz-contact"><?php esc_html_e('How can visitors reach you meanwhile? (optional)', '1001web-maintenance-launch-pages'); ?></label>
                <input type="text" id="mg-wiz-contact" maxlength="80" placeholder="<?php esc_attr_e('e.g. 555-0100 or hello@example.com', '1001web-maintenance-launch-pages'); ?>">
            </div>
            <div class="mg-wiz-tones" role="group" aria-label="<?php esc_attr_e('Tone of the message', '1001web-maintenance-launch-pages'); ?>">
                <span class="mg-wiz-tones-label"><?php esc_html_e('Write it for me:', '1001web-maintenance-launch-pages'); ?></span>
                <button type="button" class="mg-wiz-tone" data-tone="pro"><?php esc_html_e('Professional', '1001web-maintenance-launch-pages'); ?></button>
                <button type="button" class="mg-wiz-tone" data-tone="warm"><?php esc_html_e('Friendly', '1001web-maintenance-launch-pages'); ?></button>
                <button type="button" class="mg-wiz-tone" data-tone="fun"><?php esc_html_e('With humor', '1001web-maintenance-launch-pages'); ?></button>
            </div>
            <p class="mg-wiz-tone-note"><?php esc_html_e('The title and message below are filled in for you. You can edit them.', '1001web-maintenance-launch-pages'); ?></p>
        </div>
        <div style="margin-bottom:20px;">
            <label style="display:block;font-weight:600;margin-bottom:6px;color:#333;"><?php esc_html_e('Page title', '1001web-maintenance-launch-pages'); ?></label>
            <input type="text" id="mg-wiz-title" value="<?php echo esc_attr($settings['title']); ?>" style="width:100%;padding:10px 14px;border:2px solid #e0e0e0;border-radius:8px;font-size:15px;transition:border-color 0.2s;">
        </div>
        <div style="margin-bottom:20px;">
            <label style="display:block;font-weight:600;margin-bottom:6px;color:#333;"><?php esc_html_e('Message for visitors', '1001web-maintenance-launch-pages'); ?></label>
            <textarea id="mg-wiz-message" rows="3" style="width:100%;padding:10px 14px;border:2px solid #e0e0e0;border-radius:8px;font-size:15px;resize:vertical;transition:border-color 0.2s;"><?php echo esc_textarea($settings['message']); ?></textarea>
        </div>
        <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:25px;">
            <button type="button" class="mg-wiz-skip" style="padding:10px 20px;background:none;border:1px solid #ccc;border-radius:8px;color:#666;cursor:pointer;font-size:14px;" data-mg-wizard-complete="1"><?php esc_html_e('Skip wizard', '1001web-maintenance-launch-pages'); ?></button>
            <button type="button" class="mg-wiz-next" data-mg-wizard-next="2" style="padding:10px 24px;background:linear-gradient(135deg,#667eea,#764ba2);color:#fff;border:none;border-radius:8px;cursor:pointer;font-size:14px;font-weight:600;"><?php esc_html_e('Next', '1001web-maintenance-launch-pages'); ?> →</button>
        </div>
    </div>

    <!-- Step 2: Design Preset -->
    <div class="mg-wizard-step" data-step="2" style="padding:20px 40px 30px;display:none;">
        <div style="text-align:center;margin-bottom:20px;">
            <div style="font-size:40px;margin-bottom:8px;">🎨</div>
            <h2 style="margin:0 0 8px;font-size:24px;color:#1B3A5C;"><?php esc_html_e('Choose a style', '1001web-maintenance-launch-pages'); ?></h2>
        </div>
        <div class="mg-wiz-tip"><span class="mg-wiz-tip-icon">💡</span><span><?php esc_html_e('You can customize every detail (colors, fonts, animations) after the wizard.', '1001web-maintenance-launch-pages'); ?></span></div>
        <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-bottom:25px;">
            <?php 
            $wizard_presets = $mgenius_style_keys;
            foreach ($wizard_presets as $key): 
                if (!isset($presets[$key])) continue;
                $p = $presets[$key];
                $bg_style = "background:linear-gradient(135deg,{$p['bg_color_1']} 0%,{$p['bg_color_2']} 100%);";
                if (!empty($p['bg_image_url'])) {
                    $bg_style .= "background-image:url({$p['bg_image_url']});background-size:cover;background-position:center;";
                }
                $is_default = ($key === 'default');
            ?>
            <button type="button" class="mg-wiz-preset" data-preset="<?php echo esc_attr($key); ?>" 
                style="border:3px solid <?php echo esc_attr( $is_default ? '#667eea' : 'transparent' ); ?>;border-radius:12px;overflow:hidden;cursor:pointer;padding:0;transition:all 0.2s;background:none;<?php echo esc_attr( $is_default ? 'transform:scale(1.05);' : '' ); ?>"
                data-mg-wizard-preset="<?php echo esc_attr($key); ?>">
                <div style="<?php echo esc_attr( $bg_style ); ?>height:100px;border-radius:9px 9px 0 0;display:flex;align-items:center;justify-content:center;">
                    <div style="background:<?php echo esc_attr($p['container_bg_color']); ?>;opacity:0.95;border-radius:8px;padding:8px 14px;text-align:center;max-width:85%;box-shadow:0 2px 10px rgba(0,0,0,0.15);">
                        <div style="font-family:Poppins,sans-serif;font-size:10px;font-weight:700;color:<?php echo esc_attr($p['title_color']); ?>;line-height:1.2;"><?php esc_html_e('Maintenance', '1001web-maintenance-launch-pages'); ?></div>
                        <div style="font-size:7px;color:<?php echo esc_attr($p['message_color']); ?>;margin-top:2px;"><?php esc_html_e('We\'ll be back soon', '1001web-maintenance-launch-pages'); ?></div>
                    </div>
                </div>
                <div style="padding:6px 8px;font-size:11px;text-align:center;background:#f8f9fa;border-radius:0 0 9px 9px;font-weight:500;">
                    <?php echo esc_html($p['name']); ?>
                </div>
            </button>
            <?php endforeach; ?>
        </div>
        <div style="display:flex;justify-content:space-between;margin-top:25px;">
            <button type="button" class="mg-wiz-back" data-mg-wizard-next="1" style="padding:10px 20px;background:none;border:1px solid #ccc;border-radius:8px;color:#666;cursor:pointer;font-size:14px;">← <?php esc_html_e('Back', '1001web-maintenance-launch-pages'); ?></button>
            <button type="button" class="mg-wiz-next" data-mg-wizard-next="3" style="padding:10px 24px;background:linear-gradient(135deg,#667eea,#764ba2);color:#fff;border:none;border-radius:8px;cursor:pointer;font-size:14px;font-weight:600;"><?php esc_html_e('Next', '1001web-maintenance-launch-pages'); ?> →</button>
        </div>
    </div>

    <!-- Step 3: Mot de passe visiteur -->
    <div class="mg-wizard-step" data-step="3" style="padding:20px 40px 30px;display:none;">
        <div style="text-align:center;margin-bottom:20px;">
            <div style="font-size:40px;margin-bottom:8px;">🔐</div>
            <h2 style="margin:0 0 8px;font-size:24px;color:#1B3A5C;"><?php esc_html_e('Visitor access', '1001web-maintenance-launch-pages'); ?></h2>
        </div>
        <div class="mg-wiz-tip"><span class="mg-wiz-tip-icon">💡</span><span><?php esc_html_e('Share this password with your clients or collaborators so they can access the site.', '1001web-maintenance-launch-pages'); ?></span></div>
        <div style="background:#f8f9fa;border-radius:12px;padding:20px;margin-bottom:20px;">
            <label style="display:flex;align-items:center;gap:10px;cursor:pointer;margin-bottom:15px;">
                <input type="checkbox" id="mg-wiz-visitor-enabled" style="width:18px;height:18px;cursor:pointer;" <?php checked(!empty($settings['visitor_access_enabled'])); ?>>
                <span style="font-weight:600;color:#333;"><?php esc_html_e('Enable visitor password', '1001web-maintenance-launch-pages'); ?></span>
            </label>
            <div id="mg-wiz-password-field" style="<?php echo empty($settings['visitor_access_enabled']) ? 'display:none;' : ''; ?>">
                <?php if (!empty($settings['visitor_password'])): ?>
                <p style="margin:0 0 8px;font-size:13px;color:#15803D;">✅ <?php esc_html_e('A password is already set.', '1001web-maintenance-launch-pages'); ?></p>
                <input type="text" id="mg-wiz-password" value="" placeholder="<?php esc_attr_e('Leave empty to keep current password, or enter a new one...', '1001web-maintenance-launch-pages'); ?>" style="width:100%;padding:10px 14px;border:2px solid #e0e0e0;border-radius:8px;font-size:15px;transition:border-color 0.2s;">
                <?php else: ?>
                <input type="text" id="mg-wiz-password" value="" placeholder="<?php esc_attr_e('Enter a password...', '1001web-maintenance-launch-pages'); ?>" style="width:100%;padding:10px 14px;border:2px solid #e0e0e0;border-radius:8px;font-size:15px;transition:border-color 0.2s;">
                <?php endif; ?>
                <p id="mg-wiz-password-error" role="alert" style="display:none;margin:8px 0 0;font-size:13px;color:#B91C1C;"><?php esc_html_e('Enter a password, or untick "Enable visitor password".', '1001web-maintenance-launch-pages'); ?></p>
            </div>
        </div>
        <div style="display:flex;justify-content:space-between;margin-top:25px;">
            <button type="button" class="mg-wiz-back" data-mg-wizard-next="2" style="padding:10px 20px;background:none;border:1px solid #ccc;border-radius:8px;color:#666;cursor:pointer;font-size:14px;">← <?php esc_html_e('Back', '1001web-maintenance-launch-pages'); ?></button>
            <button type="button" class="mg-wiz-next" data-mg-wizard-next="4" style="padding:10px 24px;background:linear-gradient(135deg,#667eea,#764ba2);color:#fff;border:none;border-radius:8px;cursor:pointer;font-size:14px;font-weight:600;"><?php esc_html_e('Next', '1001web-maintenance-launch-pages'); ?> →</button>
        </div>
    </div>

    <!-- Étape 4 : crédit facultatif (Guideline 10 — consentement explicite) -->
    <div class="mg-wizard-step" data-step="4" style="padding:20px 40px 30px;display:none;">
        <div style="text-align:center;margin-bottom:20px;">
            <div style="font-size:40px;margin-bottom:8px;">💛</div>
            <h2 style="margin:0 0 8px;font-size:24px;color:#1B3A5C;"><?php esc_html_e('One last thing', '1001web-maintenance-launch-pages'); ?></h2>
            <p style="margin:0;color:#666;font-size:15px;"><?php esc_html_e('Would you like to display a small credit on your maintenance page?', '1001web-maintenance-launch-pages'); ?></p>
        </div>
        <div style="background:#f8f9fa;border-radius:12px;padding:20px;margin-bottom:20px;">
            <label style="display:flex;align-items:flex-start;gap:10px;cursor:pointer;">
                <input type="checkbox" id="mg-wiz-credit" style="width:18px;height:18px;cursor:pointer;margin-top:2px;">
                <span>
                    <span style="font-weight:600;color:#333;display:block;"><?php esc_html_e('Display a discreet "Powered by 1001Web" credit', '1001web-maintenance-launch-pages'); ?></span>
                    <span style="color:#666;font-size:13px;display:block;margin-top:4px;"><?php esc_html_e('Entirely optional, and you can change it at any time in the settings.', '1001web-maintenance-launch-pages'); ?></span>
                </span>
            </label>
        </div>
        <p style="text-align:center;color:#4B5563;font-size:13px;margin:0 0 20px;">
            <?php esc_html_e('Thank you for helping people discover the plugin.', '1001web-maintenance-launch-pages'); ?>
        </p>
        <div style="display:flex;justify-content:space-between;margin-top:25px;">
            <button type="button" class="mg-wiz-back" data-mg-wizard-next="3" style="padding:10px 20px;background:none;border:1px solid #ccc;border-radius:8px;color:#666;cursor:pointer;font-size:14px;">← <?php esc_html_e('Back', '1001web-maintenance-launch-pages'); ?></button>
            <?php // Mene a l'etape 5 : l'activation n'y est faite que sur choix explicite. ?>
            <button type="button" class="mg-wiz-next" data-mg-wizard-next="5" style="padding:10px 24px;background:linear-gradient(135deg,#667eea,#764ba2);color:#fff;border:none;border-radius:8px;cursor:pointer;font-size:14px;font-weight:600;"><?php esc_html_e('Next', '1001web-maintenance-launch-pages'); ?> →</button>
        </div>
    </div>


    <!-- Step 5: Activer -->
    <div class="mg-wizard-step" data-step="5" style="padding:20px 40px 30px;display:none;">
        <div style="text-align:center;margin-bottom:25px;">
            <div style="font-size:40px;margin-bottom:8px;">✨</div>
            <h2 style="margin:0 0 8px;font-size:24px;color:#1B3A5C;"><?php esc_html_e('Ready to go!', '1001web-maintenance-launch-pages'); ?></h2>
            <p style="margin:0;color:#666;font-size:15px;"><?php esc_html_e('Your maintenance page is configured. Activate it now?', '1001web-maintenance-launch-pages'); ?></p>
        </div>
        <div class="mg-wiz-tip"><span class="mg-wiz-tip-icon">💡</span><span><?php esc_html_e('You can disable maintenance at any time from the admin bar.', '1001web-maintenance-launch-pages'); ?></span></div>

        <!-- Mini preview -->
        <div id="mg-wiz-preview" style="border-radius:12px;overflow:hidden;height:180px;display:flex;align-items:center;justify-content:center;margin-bottom:25px;background:linear-gradient(135deg,#D4BADD 0%,#E4EFC5 100%);position:relative;">
            <div id="mg-wiz-preview-card" style="background:rgba(255,255,255,0.95);border-radius:12px;padding:20px 30px;text-align:center;max-width:80%;box-shadow:0 8px 30px rgba(0,0,0,0.15);">
                <div id="mg-wiz-preview-title" style="font-family:Poppins,sans-serif;font-size:18px;font-weight:700;color:#C2410C;margin-bottom:6px;"><?php echo esc_html($settings['title']); ?></div>
                <div id="mg-wiz-preview-message" style="font-family:'Open Sans',sans-serif;font-size:12px;color:#555;line-height:1.4;"><?php echo esc_html(wp_trim_words($settings['message'], 12)); ?></div>
            </div>
        </div>

        <div style="display:flex;gap:12px;justify-content:center;margin-bottom:20px;">
            <button type="button" id="mg-wiz-activate" data-mg-wizard-finish="true" style="padding:14px 30px;background:linear-gradient(135deg,#15803D,#166534);color:#fff;border:none;border-radius:10px;cursor:pointer;font-size:16px;font-weight:700;box-shadow:0 4px 15px rgba(40,167,69,0.3);transition:transform 0.2s;">
                🚀 <?php esc_html_e('Launch maintenance!', '1001web-maintenance-launch-pages'); ?>
            </button>
            <button type="button" data-mg-wizard-finish="false" style="padding:14px 24px;background:#f8f9fa;color:#666;border:1px solid #ddd;border-radius:10px;cursor:pointer;font-size:14px;">
                <?php esc_html_e('Save without activating', '1001web-maintenance-launch-pages'); ?>
            </button>
        </div>

        <p id="mg-wiz-error" role="alert" hidden style="margin:0 0 16px;padding:10px 14px;border-radius:8px;background:#FEF2F2;color:#B91C1C;font-size:14px;text-align:center;"></p>

        <div style="display:flex;justify-content:flex-start;">
            <button type="button" class="mg-wiz-back" data-mg-wizard-next="4" style="padding:10px 20px;background:none;border:1px solid #ccc;border-radius:8px;color:#666;cursor:pointer;font-size:14px;">← <?php esc_html_e('Back', '1001web-maintenance-launch-pages'); ?></button>
        </div>
    </div>

</div>
</div>

<?php
// JS du wizard : fichier statique (pied de page, apres admin.js), donnees
// et textes passes en JSON.
$mgenius_site_name = trim( wp_specialchars_decode( get_bloginfo('name'), ENT_QUOTES ) );
$mgenius_wizard_data = array(
    'site'           => '' !== $mgenius_site_name ? $mgenius_site_name : __('Our website', '1001web-maintenance-launch-pages'),
    'tones'          => array(
        'pro'  => array( array(
            /* translators: %s: site name */
            'title'   => __('%s will be back shortly', '1001web-maintenance-launch-pages'),
            'base'    => __('We are updating our website.', '1001web-maintenance-launch-pages'),
            /* translators: %s: when the site is back, as typed by the user (e.g. "Monday at 9 a.m.") */
            'ret'     => __('We will be back %s.', '1001web-maintenance-launch-pages'),
            'noret'   => __('We will be back very soon.', '1001web-maintenance-launch-pages'),
            /* translators: %s: phone number or email typed by the user */
            'contact' => __('In the meantime, you can reach us at %s.', '1001web-maintenance-launch-pages'),
        ) ),
        'warm' => array( array(
            /* translators: %s: site name */
            'title'   => __('%s is getting a makeover', '1001web-maintenance-launch-pages'),
            'base'    => __('We are polishing a few details to serve you better.', '1001web-maintenance-launch-pages'),
            /* translators: %s: when the site is back, as typed by the user */
            'ret'     => __('See you %s!', '1001web-maintenance-launch-pages'),
            'noret'   => __('See you very soon!', '1001web-maintenance-launch-pages'),
            /* translators: %s: phone number or email typed by the user */
            'contact' => __('Need us right now? Reach us at %s.', '1001web-maintenance-launch-pages'),
        ) ),
        'fun'  => array(
            array(
                'title'   => __('Something good is in the oven', '1001web-maintenance-launch-pages'),
                /* translators: %s: site name */
                'base'    => __('%s is baking.', '1001web-maintenance-launch-pages'),
                /* translators: %s: when the site is back, as typed by the user */
                'ret'     => __('It will smell great %s!', '1001web-maintenance-launch-pages'),
                'noret'   => __('It will be ready very soon!', '1001web-maintenance-launch-pages'),
                /* translators: %s: phone number or email typed by the user */
                'contact' => __('Hungry already? Reach us at %s.', '1001web-maintenance-launch-pages'),
            ),
            array(
                /* translators: %s: site name */
                'title'   => __('Coffee break for %s', '1001web-maintenance-launch-pages'),
                'base'    => __('We are recharging and coming back stronger.', '1001web-maintenance-launch-pages'),
                /* translators: %s: when the site is back, as typed by the user */
                'ret'     => __('Back %s, fully caffeinated.', '1001web-maintenance-launch-pages'),
                'noret'   => __('Back in two sips.', '1001web-maintenance-launch-pages'),
                /* translators: %s: phone number or email typed by the user */
                'contact' => __('Can\'t wait? Reach us at %s.', '1001web-maintenance-launch-pages'),
            ),
            array(
                /* translators: %s: site name */
                'title'   => __('%s is at the hairdresser', '1001web-maintenance-launch-pages'),
                'base'    => __('Cut, blow-dry and update.', '1001web-maintenance-launch-pages'),
                /* translators: %s: when the site is back, as typed by the user */
                'ret'     => __('Back %s, looking sharp.', '1001web-maintenance-launch-pages'),
                'noret'   => __('Back very soon, looking sharp.', '1001web-maintenance-launch-pages'),
                /* translators: %s: phone number or email typed by the user */
                'contact' => __('Need us meanwhile? Reach us at %s.', '1001web-maintenance-launch-pages'),
            ),
        ),
    ),
    /* translators: %s: a time typed by the user (e.g. "9 am"); gives "We will be back at 9 am." */
    'at'             => __('at %s', '1001web-maintenance-launch-pages'),
    'hasPassword'    => ! empty( $settings['visitor_password'] ),
    'defaultTitle'   => $settings['title'],
    'defaultMessage' => $settings['message'],
    'presets'        => array_intersect_key( $presets, array_flip( $wizard_presets ) ),
    'i18n'           => array(
        'launchingHtml' => esc_html__( 'Launching...', '1001web-maintenance-launch-pages' ),
        'launchHtml'    => esc_html__( 'Launch maintenance!', '1001web-maintenance-launch-pages' ),
        'saveError'     => __( 'The settings could not be saved. Please try again.', '1001web-maintenance-launch-pages' ),
        'connError'     => __( 'Connection error. Check your connection and try again.', '1001web-maintenance-launch-pages' ),
    ),
);
wp_enqueue_script( 'mgenius-admin-wizard', MGENIUS_PLUGIN_URL . 'assets/js/admin-wizard.js', array( 'mgenius-admin-js' ), MGENIUS_VERSION, true );
wp_add_inline_script( 'mgenius-admin-wizard', 'var mgeniusWizard = ' . wp_json_encode( $mgenius_wizard_data ) . ';', 'before' );
?>
<?php endif; ?>
