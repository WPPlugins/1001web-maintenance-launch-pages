<?php
/**
 * Class MGENIUS_Frontend
 * Genere la page de maintenance visible aux visiteurs avec design personnalisable
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * MGENIUS_Frontend — Génère la page de maintenance complète (HTML/CSS/JS inline)
 * 
 * Structure du render():
 *   CSS dynamique (couleurs, polices, animations, responsive)
 *   HTML <head> (meta, OG, polices locales)
 *   Contenu principal (logo, titre, message, Lottie, vidéo, parallax)
 *   Panneau latéral repliable + compte à rebours
 *   Modales (notification email + accès visiteur)
 *   JavaScript (compte à rebours, panneau, AJAX abonnement/connexion)
 *   Helpers PHP (darken_color, hex_to_rgb, hex_to_rgba)
 */
class MGENIUS_Frontend {

    private $settings;

    /**
     * L'animation Lottie peut-elle etre servie dans le contexte courant ?
     *
     * Le lecteur lui-meme est heberge dans le plugin : il ne pose aucun probleme
     * de confidentialite. Seule l'ORIGINE de l'animation en pose un. En mode
     * RGPD, on refuse donc les URL pointant vers un domaine tiers, mais on
     * accepte les fichiers televerses sur le site.
     *
     * @return bool
     */
    private function lottie_src_allowed() {
        $url = $this->settings['lottie_url'] ?? '';
        if ('' === $url) {
            return false;
        }
        if (empty($this->settings['rgpd_mode'])) {
            return true;
        }

        $host = wp_parse_url($url, PHP_URL_HOST);
        if (empty($host)) {
            return true; // chemin relatif : forcement local
        }

        $site_host = wp_parse_url(home_url(), PHP_URL_HOST);
        return strtolower($host) === strtolower((string) $site_host);
    }

    /**
     * v2.9.183 — A URL placed inside a CSS url('…'): the characters that
     * would close the string or the function are percent-encoded (an HTML
     * entity is not decoded inside a style sheet).
     *
     * @param string $url URL.
     * @return string
     */
    private static function css_url($url) {
        $url = esc_url_raw((string) $url);
        return str_replace(
            array('\\', "'", '"', '(', ')', ' ', "\n", "\r"),
            array('%5C', '%27', '%22', '%28', '%29', '%20', '', ''),
            $url
        );
    }

    public function __construct($settings) {
        $this->settings = $settings;
        // v2.9.175 — un titre jamais modifié suit le mode affiché.
        $mgenius_mode = isset( $this->settings['page_mode'] ) ? $this->settings['page_mode'] : 'maintenance';
        $mgenius_title = isset( $this->settings['title'] ) ? (string) $this->settings['title'] : '';
        $mgenius_en = MGENIUS_Settings::untouched_english_defaults();
        if ( '' === $mgenius_title || in_array( $mgenius_title, array( MGENIUS_Settings::default_title_for( 'maintenance' ), MGENIUS_Settings::default_title_for( 'coming_soon' ) ), true ) || in_array( trim( $mgenius_title ), $mgenius_en['title'], true ) ) {
            $this->settings['title'] = MGENIUS_Settings::default_title_for( $mgenius_mode );
        }
        // v2.9.181 — message par défaut anglais jamais modifié : texte traduit.
        $mgenius_msg = isset( $this->settings['message'] ) ? trim( wp_strip_all_tags( (string) $this->settings['message'] ) ) : '';
        if ( in_array( $mgenius_msg, $mgenius_en['message'], true ) ) {
            $this->settings['message'] = __( 'We are updating our website. We will be back very soon.', '1001web-maintenance-launch-pages' );
        }
    }

    /**
     * Afficher la page de maintenance
     */
    public function render() {
        $page_mode = $this->settings['page_mode'] ?? 'maintenance';

        if ( $page_mode === 'coming_soon' || empty( $this->settings['seo_503_enabled'] ) ) {
            // Page affichee = 200, meme sur une URL inexistante.
            status_header( 200 );
        } else {
            status_header(503);
            MGENIUS_Cache_Guard::send_maintenance_header();
            if (!empty($this->settings['retry_after_hours'])) {
                $retry_seconds = intval($this->settings['retry_after_hours']) * 3600;
                // v2.9.174 — when the end is known (countdown that ends the
                // maintenance, or scheduled end), Retry-After says when to
                // come back instead of a fixed 24 h.
                $known_end = 0;
                if (!empty($this->settings['countdown_enabled']) && !empty($this->settings['countdown_auto_disable'])) {
                    $known_end = MGENIUS_Main::countdown_target_timestamp($this->settings);
                }
                if (!$known_end && !empty($this->settings['schedule_enabled']) && !empty($this->settings['schedule_auto_on'])) {
                    $window = MGENIUS_Main::schedule_window($this->settings);
                    $known_end = $window ? (int) $window['end'] : 0;
                }
                if ($known_end > time()) {
                    $retry_seconds = max(60, min($retry_seconds, $known_end - time()));
                }
                header('Retry-After: ' . $retry_seconds);
            }
        }

        // No « Visitor Access » button without a password: the form would
        // always answer « Visitor access is disabled ».
        $show_visitor_button = !empty($this->settings['visitor_access_enabled']) && !empty($this->settings['visitor_password']);
        $show_admin_button = !empty($this->settings['show_admin_button']);

        $bg_color_1 = $this->settings['bg_color_1'] ?? '#D4BADD';
        $bg_color_1_opacity = intval($this->settings['bg_color_1_opacity'] ?? 100);
        $bg_color_2 = $this->settings['bg_color_2'] ?? '#E4EFC5';
        $bg_color_2_opacity = intval($this->settings['bg_color_2_opacity'] ?? 100);
        $title_color = $this->settings['title_color'] ?? '#F97316';
        $title_opacity = intval($this->settings['title_opacity'] ?? 100);
        $message_color = $this->settings['message_color'] ?? '#555555';
        $message_opacity = intval($this->settings['message_opacity'] ?? 100);
        $button_color = $this->settings['button_color'] ?? '#F97316';
        $button_opacity = intval($this->settings['button_opacity'] ?? 100);
        $bg_image_enabled = $this->settings['bg_image_enabled'] ?? false;
        $bg_image_url = $this->settings['bg_image_url'] ?? '';
        $bg_overlay = intval($this->settings['bg_overlay_opacity'] ?? 50);


        $container_bg = $this->settings['container_bg_color'] ?? '#ffffff';
        $container_opacity = intval($this->settings['container_bg_opacity'] ?? 95);
        $container_shadow = $this->settings['container_shadow_enabled'] ?? true;
        $container_shadow_intensity = intval($this->settings['container_shadow_intensity'] ?? 30);

        $title_font = $this->settings['title_font'] ?? 'Poppins';
        $message_font = $this->settings['message_font'] ?? 'Open Sans';
        $mgenius_font_whitelist = MGENIUS_Settings::get_fonts();
        if ( ! isset( $mgenius_font_whitelist[ $title_font ] ) )   { $title_font = 'Poppins'; }
        if ( ! isset( $mgenius_font_whitelist[ $message_font ] ) ) { $message_font = 'Open Sans'; }
        // Polices par defaut hebergees dans le plugin (licence OFL) :
        // aucune requete externe, donc affichees aussi en mode RGPD.
        // Les 10 polices proposees sont fournies avec le plugin
        // (paquets Fontsource 5.3.0, licence OFL) : plus aucun appel a Google.
        $mgenius_local_fonts = array(
            'Poppins'          => 'poppins',
            'Open Sans'        => 'open-sans',
            'Roboto'           => 'roboto',
            'Lato'             => 'lato',
            'Montserrat'       => 'montserrat',
            'Playfair Display' => 'playfair-display',
            'Raleway'          => 'raleway',
            'Inter'            => 'inter',
            'Nunito'           => 'nunito',
            'Merriweather'     => 'merriweather',
        );
        $title_size = intval($this->settings['title_size'] ?? 42);
        $message_size = intval($this->settings['message_size'] ?? 18);

        $logo_size = intval($this->settings['logo_size'] ?? 150);

        $sidebar_tab_color = $this->settings['sidebar_tab_color'] ?? '#F97316';

        $container_max_width = intval($this->settings['container_max_width'] ?? 600);
        $container_padding = intval($this->settings['container_padding'] ?? 60);
        $container_border_radius = intval($this->settings['container_border_radius'] ?? 20);

        $animation_enabled = $this->settings['animation_enabled'] ?? true;
        $logo_animation = $this->settings['logo_animation'] ?? 'pulse';
        $text_animation = $this->settings['text_animation'] ?? 'fadeIn';
        $button_animation = $this->settings['button_animation'] ?? 'slideUp';
        $animation_duration = intval($this->settings['animation_duration'] ?? 1000);

        $rgpd_mode = !empty($this->settings['rgpd_mode']);
        
        $system_fonts = '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif';

        $sidebar_enabled = !empty($this->settings['sidebar_enabled']);
        // v2.9.174 — pas de volet vide : sans aucun lien ni contact, il n'est pas affiché.
        if ($sidebar_enabled) {
            $sidebar_has_content = false;
            foreach (['social_facebook', 'social_twitter', 'social_instagram', 'social_linkedin', 'social_youtube', 'social_tiktok', 'contact_email', 'contact_phone', 'contact_whatsapp'] as $sidebar_key) {
                if (!empty($this->settings[$sidebar_key])) { $sidebar_has_content = true; break; }
            }
            $sidebar_enabled = $sidebar_has_content;
        }
        $sidebar_position = $this->settings['sidebar_position'] ?? 'right';
        $sidebar_tab_color = $this->settings['sidebar_tab_color'] ?? '#F97316';
        
        $logo_size = intval($this->settings['logo_size'] ?? 150);

        $bg1_rgba = $this->hex_to_rgba($bg_color_1, $bg_color_1_opacity);
        $container_bg_rgba = $this->hex_to_rgba($container_bg, $container_opacity);
        $bg2_rgba = $this->hex_to_rgba($bg_color_2, $bg_color_2_opacity);
        $title_rgba = $this->hex_to_rgba($title_color, $title_opacity);
        $message_rgba = $this->hex_to_rgba($message_color, $message_opacity);
        $button_rgba = $this->hex_to_rgba($button_color, $button_opacity);

        $button_border = $this->darken_color($button_color, 10);
        $button_rgb = $this->hex_to_rgb($button_color);

        // Lisibilite automatique des boutons. Le texte du bouton
        // plein prend blanc ou noir selon sa couleur ; le bouton « Visitor
        // Access » (contour) prend la couleur du bouton seulement si elle se
        // lit sur la carte, sinon celle du titre, sinon blanc ou noir.
        $mgenius_box_hex      = MGENIUS_Settings::color_mix($container_bg, $bg_color_1, $container_opacity / 100);
        $mgenius_button_text  = MGENIUS_Settings::readable_text_on($button_color);
        if (MGENIUS_Settings::color_contrast($button_color, $mgenius_box_hex) >= 4.5) {
            $mgenius_visitor_color = $button_rgba;
        } elseif (MGENIUS_Settings::color_contrast($title_color, $mgenius_box_hex) >= 4.5) {
            $mgenius_visitor_color = $title_rgba;
        } else {
            $mgenius_visitor_color = MGENIUS_Settings::readable_text_on($mgenius_box_hex);
        }

        if ($bg_image_enabled && !empty($bg_image_url)) {
            $bg_overlay_value = floatval($bg_overlay) / 100.0;
            $bg_overlay_rgba = 'rgba(0, 0, 0, ' . $bg_overlay_value . ')';
            $background_css = "
                background-image:
                    linear-gradient({$bg_overlay_rgba}, {$bg_overlay_rgba}),
                    url('" . self::css_url($bg_image_url) . "');
                background-size: cover;
                background-position: center;
                background-attachment: fixed;
            ";
        } else {
            $background_css = "background: linear-gradient(135deg, {$bg1_rgba} 0%, {$bg2_rgba} 100%);";
        }

        // CRITIQUE : on utilise $bg1_rgba et $bg2_rgba (avec opacités utilisateur) au lieu de
        // valeurs hardcoded, sinon les sliders d'opacité sont ignorés.
        $is_genius_preset = (
            strtolower($bg_color_1) === '#1f2937' &&
            strtolower($bg_color_2) === '#0f172a'
        );
        if ( $is_genius_preset && !($bg_image_enabled && !empty($bg_image_url)) ) {
            // Background Geometric Grid Tech respectant les opacités custom.
            // Les grilles orange (alpha 0.08) restent fixes — elles font partie de l'identité
            // visuelle du preset, pas un paramètre user.
            $background_css = "
                background-color: {$bg2_rgba};
                background-image:
                    repeating-linear-gradient(0deg, transparent 0, transparent 39px, rgba(249,115,22,0.18) 40px),
                    repeating-linear-gradient(90deg, transparent 0, transparent 39px, rgba(249,115,22,0.18) 40px),
                    radial-gradient(ellipse at center, {$bg1_rgba} 0%, {$bg2_rgba} 100%);
            ";
        }

        ?>
<!DOCTYPE html>
<html lang="<?php echo esc_attr( get_bloginfo( 'language' ) ); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php if ( ( $page_mode ?? 'maintenance' ) === 'coming_soon' ): ?>
    <meta name="robots" content="noindex">
    <link rel="canonical" href="<?php echo esc_url( home_url( '/' ) ); ?>">
    <?php elseif (!empty($this->settings['noindex_enabled'])): ?>
    <meta name="robots" content="noindex, nofollow">
    <?php endif; ?>
    <title><?php echo esc_html($this->settings['title']); ?></title>

    <?php
    // Métadonnées de partage (Open Graph, Twitter) et données structurées (JSON-LD).
    $site_name      = get_bloginfo( 'name' );
    $site_url       = home_url( '/' );
    $mm_title       = $this->settings['title'] ?? MGENIUS_Settings::default_title();
    $mm_description = wp_trim_words( wp_strip_all_tags( $this->settings['message'] ?? '' ), 30, '…' );
    if ( empty( $mm_description ) ) {
        /* translators: %s: site name */
        $mm_description = sprintf( __( '%s is currently performing scheduled maintenance. We will be back shortly.', '1001web-maintenance-launch-pages' ), $site_name );
    }
    $mm_image = ! empty( $this->settings['logo_url'] ) ? $this->settings['logo_url'] : ( ! empty( $bg_image_url ) ? $bg_image_url : '' );
    $mm_image = esc_url( $mm_image );
    ?>
    <meta name="description" content="<?php echo esc_attr( $mm_description ); ?>">

    <!-- Open Graph (Facebook, LinkedIn, etc.) -->
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?php echo esc_attr( $mm_title ); ?>">
    <meta property="og:description" content="<?php echo esc_attr( $mm_description ); ?>">
    <meta property="og:url" content="<?php echo esc_url( $site_url ); ?>">
    <meta property="og:site_name" content="<?php echo esc_attr( $site_name ); ?>">
    <meta property="og:locale" content="<?php echo esc_attr( str_replace( '-', '_', get_bloginfo( 'language' ) ) ); ?>">
    <?php if ( ! empty( $mm_image ) ) : ?>
    <meta property="og:image" content="<?php echo esc_url( $mm_image ); ?>">
    <meta property="og:image:alt" content="<?php echo esc_attr( $mm_title ); ?>">
    <?php endif; ?>

    <!-- Twitter Card -->
    <meta name="twitter:card" content="<?php echo ! empty( $mm_image ) ? 'summary_large_image' : 'summary'; ?>">
    <meta name="twitter:title" content="<?php echo esc_attr( $mm_title ); ?>">
    <meta name="twitter:description" content="<?php echo esc_attr( $mm_description ); ?>">
    <?php if ( ! empty( $mm_image ) ) : ?>
    <meta name="twitter:image" content="<?php echo esc_url( $mm_image ); ?>">
    <?php endif; ?>

    <!-- PWA / Mobile (iOS Safari + Android Chrome) -->
    <meta name="theme-color" content="<?php echo esc_attr( $title_color ); ?>">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="<?php echo esc_attr( $site_name ); ?>">
    <meta name="format-detection" content="telephone=no">

    <?php
    // JSON-LD : SpecialAnnouncement (Schema.org, Google-supported) puis
    // WebSite (compagnon, contexte global). Balises produites par WordPress.
    $mgenius_jsonld_flags = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
    wp_print_inline_script_tag( wp_json_encode( [
        '@context'        => 'https://schema.org',
        '@type'           => 'SpecialAnnouncement',
        'name'            => $mm_title,
        'text'            => $mm_description,
        'datePosted'      => gmdate( 'c' ),
        'expires'         => gmdate( 'c', time() + DAY_IN_SECONDS ),
        'category'        => 'Scheduled maintenance', // Texte libre valide (l'URL schema.org/MaintenanceAnnouncement n'existe pas)
        'spatialCoverage' => [
            '@type' => 'WebSite',
            'name'  => $site_name,
            'url'   => $site_url,
        ],
        'publisher'       => [
            '@type' => 'Organization',
            'name'  => $site_name,
            'url'   => $site_url,
        ],
    ], $mgenius_jsonld_flags ), array( 'type' => 'application/ld+json' ) );
    wp_print_inline_script_tag( wp_json_encode( [
        '@context' => 'https://schema.org',
        '@type'    => 'WebSite',
        'name'     => $site_name,
        'url'      => $site_url,
    ], $mgenius_jsonld_flags ), array( 'type' => 'application/ld+json' ) );
    ?>


    <?php 
    $turnstile_enabled = !empty($this->settings['turnstile_enabled']);
    $turnstile_site_key = $this->settings['turnstile_site_key'] ?? '';
    $turnstile_secret_key = $this->settings['turnstile_secret_key'] ?? '';
    $turnstile_on_notification = !empty($this->settings['turnstile_on_notification']);
    $turnstile_on_visitor = !empty($this->settings['turnstile_on_visitor']);
    
    if ($turnstile_enabled && !empty($turnstile_site_key)) {
        // Turnstile enfilé puis imprimé explicitement : la page de maintenance
        // est un document autonome et n'appelle pas wp_head().
        //
        // Le script est servi par Cloudflare et ne peut pas etre heberge
        // localement : le widget verifie l'origine de son propre code. Ce
        // service tiers est declare dans la section External Services du
        // readme.txt, avec ses conditions et sa politique de confidentialite.
        // phpcs:disable PluginCheck.CodeAnalysis.EnqueuedResourceOffloading.OffloadedContent -- Service tiers documente au readme.txt, non hebergeable localement.
        wp_register_script(
            'mgenius-turnstile',
            'https://challenges.cloudflare.com/turnstile/v0/api.js',
            array(),
            MGENIUS_VERSION,
            array( 'strategy' => 'defer', 'in_footer' => false )
        );
        // phpcs:enable PluginCheck.CodeAnalysis.EnqueuedResourceOffloading.OffloadedContent
        wp_script_add_data( 'mgenius-turnstile', 'async', true );
        wp_enqueue_script( 'mgenius-turnstile' );
        wp_print_scripts( 'mgenius-turnstile' );
    }
    $mgenius_dyn_css = '';
    $mgenius_ranges = array(
        'latin'     => 'U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD',
        'latin-ext' => 'U+0100-02BA,U+02BD-02C5,U+02C7-02CC,U+02CE-02D7,U+02DD-02FF,U+0304,U+0308,U+0329,U+1D00-1DBF,U+1E00-1E9F,U+1EF2-1EFF,U+2020,U+20A0-20AB,U+20AD-20C0,U+2113,U+2C60-2C7F,U+A720-A7FF',
    );
    foreach ( array_unique( array( $title_font, $message_font ) ) as $mgenius_family ) {
        if ( ! isset( $mgenius_local_fonts[ $mgenius_family ] ) ) {
            continue;
        }
        foreach ( array( 400, 700 ) as $mgenius_weight ) {
            foreach ( $mgenius_ranges as $mgenius_subset => $mgenius_range ) {
                $mgenius_font_url = MGENIUS_PLUGIN_URL . 'assets/fonts/' . $mgenius_local_fonts[ $mgenius_family ] . '-' . $mgenius_subset . '-' . $mgenius_weight . '-normal.woff2';
                $mgenius_dyn_css .= "@font-face{font-family:'" . $mgenius_family . "';font-style:normal;font-weight:" . (int) $mgenius_weight . ";font-display:swap;src:url(" . esc_url( $mgenius_font_url ) . ") format('woff2');unicode-range:" . esc_html( $mgenius_range ) . ";}\n";
            }
        }
    }
    // Couleurs, tailles et polices des reglages : proprietes CSS lues par
    // assets/css/page.css. Polices : liste blanche get_fonts() / pile systeme
    // codee en dur (esc_attr() encoderait les guillemets).
    if ( $container_shadow ) {
        // Ombre proportionnelle a l'intensite, visible meme sur fond sombre.
        $shadow_alpha  = floatval( $container_shadow_intensity ) / 100;
        $shadow_blur   = 20 + intval( $container_shadow_intensity ) / 2; // 20px -> 70px
        $shadow_spread = intval( $container_shadow_intensity ) / 10;     // 0 -> 10px
        $mgenius_shadow = '0 ' . esc_attr( $shadow_spread + 10 ) . 'px ' . esc_attr( $shadow_blur ) . 'px ' . esc_attr( $shadow_spread ) . 'px rgba(0, 0, 0, ' . esc_attr( $shadow_alpha * 0.85 ) . ')';
    } else {
        $mgenius_shadow = 'none';
    }
    $mgenius_vars = array(
        '--mg-container-shadow' => $mgenius_shadow,
        '--mg-container-radius' => esc_attr( $container_border_radius ) . 'px',
        '--mg-container-max-width' => esc_attr( $container_max_width ) . 'px',
        '--mg-container-padding' => esc_attr( $container_padding ) . 'px',
        '--mg-subtitle-size' => esc_attr( max( 18, intval( $title_size ) - 16 ) ) . 'px',
        '--mg-container-radius-sm' => esc_attr( max( 12, intval( $container_border_radius * 0.6 ) ) ) . 'px',
        '--mg-message-size-sm' => esc_attr( max( 14, intval( $message_size * 0.85 ) ) ) . 'px',
        '--mg-title-size-xs' => esc_attr( max( 20, intval( $title_size * 0.6 ) ) ) . 'px',
        '--mg-title-size-sm' => esc_attr( max( 22, intval( $title_size * 0.7 ) ) ) . 'px',
        '--mg-logo-size-sm' => esc_attr( min( 150, intval( $logo_size * 0.7 ) ) ) . 'px',
        '--mg-logo-size' => esc_attr( $logo_size ) . 'px',
        '--mg-message-size' => esc_attr( $message_size ) . 'px',
        '--mg-title-size' => esc_attr( $title_size ) . 'px',
        '--mg-button-rgb' => esc_attr( $button_rgb ),
        '--mg-button-border' => esc_attr( $button_border ),
        '--mg-button-bg' => esc_attr( $button_rgba ),
        '--mg-container-bg' => esc_attr( $container_bg_rgba ),
        '--mg-message-color' => esc_attr( $message_rgba ),
        '--mg-button-text' => esc_attr( $mgenius_button_text ),
        '--mg-visitor-color' => esc_attr( $mgenius_visitor_color ),
        '--mg-sidebar-tab' => esc_attr( $sidebar_tab_color ),
        '--mg-sidebar-tab-dark' => esc_attr( $this->darken_color( $sidebar_tab_color, 15 ) ),
        '--mg-title-color' => esc_attr( $title_rgba ),
        '--mg-message-font' => isset( $mgenius_local_fonts[ $message_font ] ) ? "'" . $message_font . "', " . $system_fonts : ( $rgpd_mode ? $system_fonts : "'" . $message_font . "', sans-serif" ),
        '--mg-title-font' => isset( $mgenius_local_fonts[ $title_font ] ) ? "'" . $title_font . "', " . $system_fonts : ( $rgpd_mode ? $system_fonts : "'" . $title_font . "', sans-serif" ),
    );
    $mgenius_dyn_css .= ':root{';
    foreach ( $mgenius_vars as $mgenius_var => $mgenius_val ) {
        $mgenius_dyn_css .= $mgenius_var . ':' . $mgenius_val . ';';
    }
    $mgenius_dyn_css .= "}\n";
    // Fond (image, degrade ou motif GENIUS), deja assaini plus haut.
    $mgenius_dyn_css .= 'body{' . $background_css . "}\n";
    if ( $animation_enabled ) {
        $mgenius_dyn_css .= '/* Appliquer les animations */ .maintenance-logo { animation: ' . esc_attr( $logo_animation ) . ' ' . esc_attr( $animation_duration ) . 'ms ease-out; } .maintenance-title, .maintenance-message { animation: ' . esc_attr( $text_animation ) . ' ' . esc_attr( $animation_duration ) . 'ms ease-out; } .maintenance-title { animation-delay: 0.2s; animation-fill-mode: both; } .maintenance-message { animation-delay: 0.4s; animation-fill-mode: both; } .maintenance-buttons { animation: ' . esc_attr( $button_animation ) . ' ' . esc_attr( $animation_duration ) . 'ms ease-out; animation-delay: 0.6s; animation-fill-mode: both; }' . "\n";
    }
    // Feuille statique + CSS genere : imprimes explicitement, la page de
    // maintenance n'appelant pas wp_head().
    wp_register_style( 'mgenius-mm-styles', MGENIUS_PLUGIN_URL . 'assets/css/page.css', array(), MGENIUS_VERSION );
    wp_add_inline_style( 'mgenius-mm-styles', $mgenius_dyn_css );
    wp_print_styles( 'mgenius-mm-styles' );
    ?>
    <?php 
    // Le lecteur dotLottie est heberge dans le plugin : le charger n'envoie
    // rien a un tiers, il n'a donc pas a dependre du mode RGPD. La condition
    // « && !$rgpd_mode » empechait son chargement depuis que le mode RGPD est
    // actif par defaut : l'element <dotlottie-player> etait rendu,
    // mais le composant jamais defini — d'ou un emplacement vide.
    // Ce qui releve du RGPD, c'est l'URL de l'animation lorsqu'elle est externe :
    // filtree par MGENIUS_Frontend::lottie_src_allowed().
    $lottie_enabled = !empty($this->settings['lottie_enabled']) && !empty($this->settings['lottie_url']) && $this->lottie_src_allowed();
    if ($lottie_enabled): 
    ?>
    <?php
    // Enfile par la file WordPress plutot qu'ecrit en dur. La page
    // de maintenance n'appelant pas wp_head(), le script est imprime
    // explicitement juste apres. L'attribut type="module" est pose via le
    // filtre script_loader_tag, seule facon d'obtenir un module ES enfile.
    // Every <dotlottie-player> below carries « light »: the player then loads
    // the lottie-web build without expressions, so JavaScript contained in an
    // animation file is never run.
    wp_enqueue_script(
        'mgenius-dotlottie',
        MGENIUS_PLUGIN_URL . 'assets/js/vendor/dotlottie/dotlottie-player.mjs',
        array(),
        MGENIUS_VERSION,
        false
    );
    add_filter( 'script_loader_tag', array( __CLASS__, 'dotlottie_module_tag' ), 10, 2 );
    wp_print_scripts( 'mgenius-dotlottie' );
    remove_filter( 'script_loader_tag', array( __CLASS__, 'dotlottie_module_tag' ), 10 );
    ?>
    <?php endif; ?>
</head>
<body>
    <a class="mg-skip-link" href="#mg-main-content"><?php esc_html_e( 'Skip to main content', '1001web-maintenance-launch-pages' ); ?></a>
    <?php if ($sidebar_enabled): ?>
    <!-- Onglet déclencheur du panneau latéral -->
    <button type="button"
            class="mg-sidebar-trigger mg-sidebar-trigger-<?php echo esc_attr($sidebar_position); ?>"
            id="mg-sidebar-trigger"
            aria-expanded="false"
            aria-controls="mg-sidebar"
            aria-label="<?php esc_attr_e( 'Open contact panel', '1001web-maintenance-launch-pages' ); ?>">
        <?php if ($sidebar_position === 'left'): ?>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><polyline points="9 18 15 12 9 6"/></svg>
        <?php else: ?>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><polyline points="15 18 9 12 15 6"/></svg>
        <?php endif; ?>
    </button>
    
    <!-- Panneau latéral -->
    <nav id="mg-sidebar"
         class="mg-sidebar mg-sidebar-<?php echo esc_attr($sidebar_position); ?>"
         aria-label="<?php esc_attr_e( 'Contact and social media', '1001web-maintenance-launch-pages' ); ?>"
         aria-hidden="true">
        <!-- Bouton fermer -->
        <button type="button"
                class="mg-sidebar-close"
                aria-label="<?php esc_attr_e( 'Close panel', '1001web-maintenance-launch-pages' ); ?>">&times;</button>
        <?php 
        $has_social = !empty($this->settings['social_facebook']) || !empty($this->settings['social_twitter']) || 
                      !empty($this->settings['social_instagram']) || !empty($this->settings['social_linkedin']) ||
                      !empty($this->settings['social_youtube']) || !empty($this->settings['social_tiktok']);
        $has_contact = !empty($this->settings['contact_email']) || !empty($this->settings['contact_phone']) || !empty($this->settings['contact_whatsapp']);
        
        if ($has_social): ?>
        <div class="mg-sidebar-section">
            <?php if (!empty($this->settings['social_facebook'])): ?>
            <a href="<?php echo esc_url($this->settings['social_facebook']); ?>" target="_blank" rel="noopener noreferrer" class="mg-sidebar-icon mg-icon-facebook" aria-label="Facebook">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
            </a>
            <?php endif; ?>
            <?php if (!empty($this->settings['social_twitter'])): ?>
            <a href="<?php echo esc_url($this->settings['social_twitter']); ?>" target="_blank" rel="noopener noreferrer" class="mg-sidebar-icon mg-icon-twitter" aria-label="X (Twitter)">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
            </a>
            <?php endif; ?>
            <?php if (!empty($this->settings['social_instagram'])): ?>
            <a href="<?php echo esc_url($this->settings['social_instagram']); ?>" target="_blank" rel="noopener noreferrer" class="mg-sidebar-icon mg-icon-instagram" aria-label="Instagram">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg>
            </a>
            <?php endif; ?>
            <?php if (!empty($this->settings['social_linkedin'])): ?>
            <a href="<?php echo esc_url($this->settings['social_linkedin']); ?>" target="_blank" rel="noopener noreferrer" class="mg-sidebar-icon mg-icon-linkedin" aria-label="LinkedIn">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433c-1.144 0-2.063-.926-2.063-2.065 0-1.138.92-2.063 2.063-2.063 1.14 0 2.064.925 2.064 2.063 0 1.139-.925 2.065-2.064 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z"/></svg>
            </a>
            <?php endif; ?>
            <?php if (!empty($this->settings['social_youtube'])): ?>
            <a href="<?php echo esc_url($this->settings['social_youtube']); ?>" target="_blank" rel="noopener noreferrer" class="mg-sidebar-icon mg-icon-youtube" aria-label="YouTube">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/></svg>
            </a>
            <?php endif; ?>
            <?php if (!empty($this->settings['social_tiktok'])): ?>
            <a href="<?php echo esc_url($this->settings['social_tiktok']); ?>" target="_blank" rel="noopener noreferrer" class="mg-sidebar-icon mg-icon-tiktok" aria-label="TikTok">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.63.41-1.11 1.04-1.36 1.75-.21.51-.15 1.07-.14 1.61.24 1.64 1.82 3.02 3.5 2.87 1.12-.01 2.19-.66 2.77-1.61.19-.33.4-.67.41-1.06.1-1.79.06-3.57.07-5.36.01-4.03-.01-8.05.02-12.07z"/></svg>
            </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <?php if ($has_contact): ?>
        <div class="mg-sidebar-section mg-sidebar-contact">
            <?php if (!empty($this->settings['contact_email'])): ?>
            <a href="mailto:<?php echo esc_attr($this->settings['contact_email']); ?>" class="mg-sidebar-icon mg-icon-email" aria-label="<?php esc_attr_e( 'Send an email', '1001web-maintenance-launch-pages' ); ?>">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
            </a>
            <?php endif; ?>
            <?php if (!empty($this->settings['contact_phone'])): ?>
            <a href="tel:<?php echo esc_attr(preg_replace('/[^0-9+]/', '', $this->settings['contact_phone'])); ?>" class="mg-sidebar-icon mg-icon-phone" aria-label="<?php esc_attr_e( 'Call by phone', '1001web-maintenance-launch-pages' ); ?>">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
            </a>
            <?php endif; ?>
            <?php if (!empty($this->settings['contact_whatsapp'])): ?>
            <a href="https://wa.me/<?php echo esc_attr(preg_replace('/[^0-9]/', '', $this->settings['contact_whatsapp'])); ?>" target="_blank" rel="noopener noreferrer" class="mg-sidebar-icon mg-icon-whatsapp" aria-label="WhatsApp">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
            </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </nav>
    <?php endif; ?>

    <?php 
    $lottie_enabled = !empty($this->settings['lottie_enabled']) && !empty($this->settings['lottie_url']) && $this->lottie_src_allowed();
    $lottie_position = $this->settings['lottie_position'] ?? 'above-title';
    $lottie_size = $this->settings['lottie_size'] ?? 200;
    // Décalage : transform translate() plutôt que position absolue — n'affecte
    // pas le flux des autres éléments, accéléré par le GPU, et remettre à zéro
    // rétablit exactement la position d'origine.
    $lottie_ox = (int) ( $this->settings['lottie_offset_x'] ?? 0 );
    $lottie_oy = (int) ( $this->settings['lottie_offset_y'] ?? 0 );
    // En arrière-plan l'animation couvre déjà l'écran : le décalage n'a pas de sens.
    if ( ( $this->settings['lottie_position'] ?? '' ) === 'background' ) {
        $lottie_ox = 0;
        $lottie_oy = 0;
    }
    // Variables CSS plutot qu'un transform inline : un style inline ne peut pas
    // etre module par une media query, alors qu'une variable si. C'est ce qui
    // permet de reduire le decalage de moitie sur petit ecran.
    $lottie_shift = ( $lottie_ox || $lottie_oy )
        ? sprintf( '--mgenius-ox:%dpx; --mgenius-oy:%dpx;', $lottie_ox, $lottie_oy )
        : '';
    $lottie_url = $this->settings['lottie_url'] ?? '';
    $lottie_loop = $this->settings['lottie_loop'] ?? true;
    $lottie_autoplay = $this->settings['lottie_autoplay'] ?? true;
    $lottie_speed = $this->settings['lottie_speed'] ?? 1;
    
    if ($lottie_enabled && $lottie_position === 'background'): 
    ?>
    <div class="mg-lottie-background" aria-hidden="true">
        <dotlottie-player 
            src="<?php echo esc_url($lottie_url); ?>" 
            style="width: 100%; height: 100%;"
            background="transparent"
            light
            speed="<?php echo esc_attr($lottie_speed); ?>"
            <?php echo $lottie_loop ? 'loop' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static string ?>
            <?php echo $lottie_autoplay ? 'autoplay' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static string ?>
        ></dotlottie-player>
    </div>
    <?php endif; ?>

    <?php 
    $video_bg_enabled = !empty($this->settings['video_bg_enabled']) && !empty($this->settings['video_bg_url']);
    $lottie_bg_active = $lottie_enabled && $lottie_position === 'background';
    
    if ($video_bg_enabled && !$lottie_bg_active): 
        $video_url = $this->settings['video_bg_url'];
        $video_opacity = intval($this->settings['video_bg_opacity'] ?? 30);
        $video_muted = $this->settings['video_bg_muted'] ?? true;
        
        $video_id = '';
        $video_type = '';
        
        if (preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/', $video_url, $matches)) {
            $video_id = $matches[1];
            $video_type = 'youtube';
        }
        elseif (preg_match('/(?:vimeo\.com\/)(\d+)/', $video_url, $matches)) {
            $video_id = $matches[1];
            $video_type = 'vimeo';
        }
        
        if ($video_id):
    ?>
    <div class="mg-video-background" style="opacity: 0; transition: opacity 0.6s ease-in;" data-mg-target-opacity="<?php echo esc_attr( $video_opacity / 100 ); ?>">
        <?php if ($video_type === 'youtube'): ?>
        <iframe 
            src="https://www.youtube.com/embed/<?php echo esc_attr($video_id); ?>?autoplay=1&<?php echo $video_muted ? 'mute=1' : ''; ?>&loop=1&playlist=<?php echo esc_attr($video_id); ?>&controls=0&showinfo=0&rel=0&modestbranding=1&playsinline=1&disablekb=1&iv_load_policy=3"
            allow="autoplay; encrypted-media"
            allowfullscreen
            title="<?php esc_attr_e( 'Background video', '1001web-maintenance-launch-pages' ); ?>"
            aria-hidden="true"
            tabindex="-1"
        ></iframe>
        <?php elseif ($video_type === 'vimeo'): ?>
        <iframe 
            src="https://player.vimeo.com/video/<?php echo esc_attr($video_id); ?>?autoplay=1&<?php echo $video_muted ? 'muted=1' : ''; ?>&loop=1&background=1&byline=0&title=0"
            allow="autoplay; encrypted-media"
            allowfullscreen
            title="<?php esc_attr_e( 'Background video', '1001web-maintenance-launch-pages' ); ?>"
            aria-hidden="true"
            tabindex="-1"
        ></iframe>
        <?php endif; ?>
    </div>
    <?php
    wp_register_script( 'mgenius-mm-lottie', MGENIUS_PLUGIN_URL . 'assets/js/page-video.js', array(), MGENIUS_VERSION, true );
    wp_print_scripts( 'mgenius-mm-lottie' );
    ?>
    <?php 
        endif;
    endif; 
    ?>

    <main id="mg-main-content" class="maintenance-container">

        <?php 
        if ($lottie_enabled && $lottie_position === 'above-title'): 
        ?>
        <div class="mg-lottie-container mg-lottie-above-title">
            <dotlottie-player 
                src="<?php echo esc_url($lottie_url); ?>" 
                style="width: <?php echo esc_attr($lottie_size); ?>px; height: <?php echo esc_attr($lottie_size); ?>px; <?php echo esc_attr($lottie_shift); ?>"
                background="transparent"
                light
                speed="<?php echo esc_attr($lottie_speed); ?>"
                <?php echo $lottie_loop ? 'loop' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static string ?>
                <?php echo $lottie_autoplay ? 'autoplay' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static string ?>
            ></dotlottie-player>
        </div>
        <?php endif; ?>

        <?php if (!empty($this->settings['logo_url'])): ?>
        <div class="maintenance-logo">
            <img src="<?php echo esc_url($this->settings['logo_url']); ?>" alt="<?php echo esc_attr( get_bloginfo('name') ); ?>">
        </div>
        <?php endif; ?>

        <h1 class="maintenance-title">
            <?php echo esc_html($this->settings['title']); ?>
        </h1>

        <?php if ( ! empty( $this->settings['subtitle'] ) ) : ?>
        <h2 class="maintenance-subtitle">
            <?php echo esc_html($this->settings['subtitle']); ?>
        </h2>
        <?php endif; ?>

        <?php 
        if ($lottie_enabled && $lottie_position === 'below-title'): 
        ?>
        <div class="mg-lottie-container mg-lottie-below-title">
            <dotlottie-player 
                src="<?php echo esc_url($lottie_url); ?>" 
                style="width: <?php echo esc_attr($lottie_size); ?>px; height: <?php echo esc_attr($lottie_size); ?>px; <?php echo esc_attr($lottie_shift); ?>"
                background="transparent"
                light
                speed="<?php echo esc_attr($lottie_speed); ?>"
                <?php echo $lottie_loop ? 'loop' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static string ?>
                <?php echo $lottie_autoplay ? 'autoplay' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static string ?>
            ></dotlottie-player>
        </div>
        <?php endif; ?>

        <?php 
        if ($lottie_enabled && $lottie_position === 'above-message'): 
        ?>
        <div class="mg-lottie-container mg-lottie-above-message">
            <dotlottie-player 
                src="<?php echo esc_url($lottie_url); ?>" 
                style="width: <?php echo esc_attr($lottie_size); ?>px; height: <?php echo esc_attr($lottie_size); ?>px; <?php echo esc_attr($lottie_shift); ?>"
                background="transparent"
                light
                speed="<?php echo esc_attr($lottie_speed); ?>"
                <?php echo $lottie_loop ? 'loop' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static string ?>
                <?php echo $lottie_autoplay ? 'autoplay' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static string ?>
            ></dotlottie-player>
        </div>
        <?php endif; ?>

        <div class="maintenance-message">
            <?php echo wp_kses_post(nl2br($this->settings['message'])); ?>
        </div>

        <?php 
        $countdown_enabled = !empty($this->settings['countdown_enabled']);
        $countdown_date = $this->settings['countdown_date'] ?? '';
        // End of the countdown in the site's time zone; 0 when the stored date
        // or time cannot be read (malformed import, edited database): no
        // countdown is shown instead of a fatal error halfway through the page.
        $target_timestamp = MGENIUS_Main::countdown_target_timestamp($this->settings);

        if ($countdown_enabled && !empty($countdown_date) && $target_timestamp > 0):
            $countdown_title = $this->settings['countdown_title'] ?? __('Launching in', '1001web-maintenance-launch-pages');
            // v2.9.174 — the default « Launching in » suits a launch, not a
            // maintenance: in Maintenance mode it reads « Back in ».
            if ('coming_soon' !== ($this->settings['page_mode'] ?? 'maintenance') && __('Launching in', '1001web-maintenance-launch-pages') === $countdown_title) {
                $countdown_title = __('Back in', '1001web-maintenance-launch-pages');
            }
            $countdown_end_text = $this->settings['countdown_end_text'] ?? __('The site is now online!', '1001web-maintenance-launch-pages');
            $countdown_style = $this->settings['countdown_style'] ?? 'boxes';
            $show_days = $this->settings['countdown_show_days'] ?? true;
            $show_hours = $this->settings['countdown_show_hours'] ?? true;
            $show_minutes = $this->settings['countdown_show_minutes'] ?? true;
            $show_seconds = $this->settings['countdown_show_seconds'] ?? true;
            
            $now_timestamp = time();
            $diff = $target_timestamp - $now_timestamp;
            $auto_disable = !empty($this->settings['countdown_auto_disable']);
        ?>
        <div class="mg-countdown-wrapper">
            <div class="mg-countdown-title"><?php echo esc_html($countdown_title); ?></div>
            <div class="mg-countdown mg-countdown-<?php echo esc_attr($countdown_style); ?>" 
                 id="mg-countdown"
                 role="timer"
                 aria-live="polite"
                 aria-atomic="false"
                 aria-label="<?php esc_attr_e( 'Countdown timer', '1001web-maintenance-launch-pages' ); ?>"
                 data-target="<?php echo esc_attr($target_timestamp); ?>"
                 data-end-text="<?php echo esc_attr($countdown_end_text); ?>"
                 data-show-days="<?php echo $show_days ? '1' : '0'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static string ?>"
                 data-show-hours="<?php echo $show_hours ? '1' : '0'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static string ?>"
                 data-show-minutes="<?php echo $show_minutes ? '1' : '0'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static string ?>"
                 data-show-seconds="<?php echo $show_seconds ? '1' : '0'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static string ?>"
                 data-style="<?php echo esc_attr($countdown_style); ?>"
                 data-auto-disable="<?php echo $auto_disable ? '1' : '0'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static string ?>"
                 data-home-url="<?php echo esc_url(home_url()); ?>">
                <?php if ($show_days): ?>
                <div class="mg-countdown-item mg-countdown-days" aria-label="<?php esc_attr_e( 'Days', '1001web-maintenance-launch-pages' ); ?>">
                    <div class="mg-countdown-value" id="mg-countdown-days" aria-hidden="true">--</div>
                    <div class="mg-countdown-label" aria-hidden="true"><?php esc_html_e('Days', '1001web-maintenance-launch-pages'); ?></div>
                </div>
                <?php endif; ?>
                <?php if ($countdown_style === 'minimal' && $show_days && $show_hours): ?>
                <div class="mg-countdown-separator" aria-hidden="true">:</div>
                <?php endif; ?>
                <?php if ($show_hours): ?>
                <div class="mg-countdown-item mg-countdown-hours" aria-label="<?php esc_attr_e( 'Hours', '1001web-maintenance-launch-pages' ); ?>">
                    <div class="mg-countdown-value" id="mg-countdown-hours" aria-hidden="true">--</div>
                    <div class="mg-countdown-label" aria-hidden="true"><?php esc_html_e('Hours', '1001web-maintenance-launch-pages'); ?></div>
                </div>
                <?php endif; ?>
                <?php if ($countdown_style === 'minimal' && $show_hours && $show_minutes): ?>
                <div class="mg-countdown-separator" aria-hidden="true">:</div>
                <?php endif; ?>
                <?php if ($show_minutes): ?>
                <div class="mg-countdown-item mg-countdown-minutes" aria-label="<?php esc_attr_e( 'Minutes', '1001web-maintenance-launch-pages' ); ?>">
                    <div class="mg-countdown-value" id="mg-countdown-minutes" aria-hidden="true">--</div>
                    <div class="mg-countdown-label" aria-hidden="true"><?php esc_html_e('Min', '1001web-maintenance-launch-pages'); ?></div>
                </div>
                <?php endif; ?>
                <?php if ($countdown_style === 'minimal' && $show_minutes && $show_seconds): ?>
                <div class="mg-countdown-separator" aria-hidden="true">:</div>
                <?php endif; ?>
                <?php if ($show_seconds): ?>
                <div class="mg-countdown-item mg-countdown-seconds" aria-label="<?php esc_attr_e( 'Seconds', '1001web-maintenance-launch-pages' ); ?>">
                    <div class="mg-countdown-value" id="mg-countdown-seconds" aria-hidden="true">--</div>
                    <div class="mg-countdown-label" aria-hidden="true"><?php esc_html_e('Sec', '1001web-maintenance-launch-pages'); ?></div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php
        // v2.9.174 — pas de bloc de boutons vide (il laissait une bande vide
        // de 80 px sous le message quand aucun bouton n'est affiché).
        $mgenius_any_button = $show_admin_button || $show_visitor_button || !empty($this->settings['notification_enabled']);
        if ($mgenius_any_button) :
        ?>
        <div class="maintenance-buttons">
            <?php if ($show_admin_button): ?>
            <a href="<?php echo esc_url(wp_login_url()); ?>" class="maintenance-btn maintenance-btn-admin">
                <?php esc_html_e('Admin Login', '1001web-maintenance-launch-pages'); ?>
            </a>
            <?php endif; ?>

            <?php if ($show_visitor_button): ?>
            <button type="button" class="maintenance-btn maintenance-btn-visitor" id="mg-visitor-btn">
                <?php esc_html_e('Visitor Access', '1001web-maintenance-launch-pages'); ?>
            </button>
            <?php endif; ?>

            <?php 
            $notification_enabled = !empty($this->settings['notification_enabled']);
            if ($notification_enabled): 
            ?>
            <button type="button" class="maintenance-btn maintenance-btn-notify" id="mg-notify-btn">
                📧 <?php echo esc_html($this->settings['notification_button_text'] ?? __('Notify me', '1001web-maintenance-launch-pages')); ?>
            </button>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php 
        if ($lottie_enabled && $lottie_position === 'below-buttons'): 
        ?>
        <div class="mg-lottie-container mg-lottie-below-buttons">
            <dotlottie-player 
                src="<?php echo esc_url($lottie_url); ?>" 
                style="width: <?php echo esc_attr($lottie_size); ?>px; height: <?php echo esc_attr($lottie_size); ?>px; <?php echo esc_attr($lottie_shift); ?>"
                background="transparent"
                light
                speed="<?php echo esc_attr($lottie_speed); ?>"
                <?php echo $lottie_loop ? 'loop' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static string ?>
                <?php echo $lottie_autoplay ? 'autoplay' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static string ?>
            ></dotlottie-player>
        </div>
        <?php endif; ?>

        <?php
        // La barre position:fixed en fin de document est l'unique point d'attribution.
        ?>

    </main>

    <?php if (!empty($this->settings['notification_enabled'])): ?>
    <!-- Modal Notification Email -->
    <div id="mg-notify-modal"
         class="mg-notify-modal"
         role="dialog"
         aria-modal="true"
         aria-labelledby="mg-notify-modal-title"
         aria-hidden="true">
        <div class="mg-notify-content" style="position: relative;">
            <button type="button" class="mg-notify-close" id="mg-notify-close" aria-label="<?php esc_attr_e( 'Close', '1001web-maintenance-launch-pages' ); ?>">&times;</button>
            <h3 id="mg-notify-modal-title">📧 <?php esc_html_e('Stay informed', '1001web-maintenance-launch-pages'); ?></h3>
            <p><?php esc_html_e('Enter your email to be notified as soon as the site is back online.', '1001web-maintenance-launch-pages'); ?></p>
            <div id="mg-notify-form-container">
                <form class="mg-notify-form" id="mg-notify-form" style="flex-direction: column;">
                    <div style="display: flex; gap: 10px; width: 100%;">
                        <label for="mg-notify-email" class="screen-reader-text"><?php esc_html_e( 'Your email address', '1001web-maintenance-launch-pages' ); ?></label>
                        <input type="email" name="email" id="mg-notify-email" placeholder="<?php esc_attr_e('your@email.com', '1001web-maintenance-launch-pages'); ?>" required style="flex: 1;" autocomplete="email">
                        <button type="submit"><?php esc_html_e('Send', '1001web-maintenance-launch-pages'); ?></button>
                    </div>
                    <?php if ($turnstile_enabled && !empty($turnstile_site_key) && $turnstile_on_notification): ?>
                    <!-- Turnstile Widget -->
                    <div class="cf-turnstile" data-sitekey="<?php echo esc_attr($turnstile_site_key); ?>" data-callback="mgeniusOnNotifyTurnstileSuccess" data-theme="light" style="margin-top: 15px;"></div>
                    <input type="hidden" id="mg-notify-turnstile-token" name="turnstile_token" value="">
                    <?php endif; ?>
                </form>
                <div class="mg-notify-error" id="mg-notify-error" role="alert" style="display:none;"></div>
            </div>
            <div id="mg-notify-success" class="mg-notify-success" role="status" style="display:none;"></div>
        </div>
    </div>
    <?php endif; ?>

    <?php
    // Le nonce visiteur doit exister meme si le bouton d'acces est masque :
    // le suivi de visite et l'inscription courriel s'en servent aussi. Il etait
    // declare a l'interieur du bloc ci-dessous, donc absent quand l'acces
    // visiteur etait desactive — le suivi envoyait alors nonce=undefined.
    wp_register_script( 'mgenius-mm-nonce', false, array(), MGENIUS_VERSION, false );
    wp_enqueue_script( 'mgenius-mm-nonce' );
    wp_add_inline_script( 'mgenius-mm-nonce', 'var mgeniusVisitorNonce = ' . wp_json_encode( wp_create_nonce( 'mgenius_visitor_nonce' ) ) . ';' );
    wp_print_scripts( 'mgenius-mm-nonce' );
    ?>

    <?php if ($show_visitor_button): ?>
    <!-- Modal Acces Visiteur -->
    <div id="mg-visitor-modal"
         class="mg-modal"
         role="dialog"
         aria-modal="true"
         aria-labelledby="mg-visitor-modal-title"
         aria-hidden="true">
        <div class="mg-modal-content">
            <button type="button" class="mg-modal-close" id="mg-modal-close" aria-label="<?php esc_attr_e( 'Close', '1001web-maintenance-launch-pages' ); ?>">&times;</button>
            <div class="mg-modal-header">
                <h3 id="mg-visitor-modal-title"><?php esc_html_e('Visitor Access', '1001web-maintenance-launch-pages'); ?></h3>
                <p><?php esc_html_e('Enter the password to access the site', '1001web-maintenance-launch-pages'); ?></p>
            </div>
            <div class="mg-modal-body">
                <div class="mg-error-message" id="mg-error-message"></div>
                <form id="mg-visitor-form">
                    <div class="mg-form-group">
                        <label for="mg-visitor-password-input"><?php esc_html_e('Password', '1001web-maintenance-launch-pages'); ?></label>
                        <div class="mg-password-wrapper">
                            <input
                                type="password"
                                id="mg-visitor-password-input"
                                name="password"
                                placeholder="<?php esc_attr_e('Enter the password', '1001web-maintenance-launch-pages'); ?>"
                                required
                                autocomplete="off"
                            >
                            <button type="button" class="mg-toggle-password" id="mg-toggle-password"
                                    aria-label="<?php esc_attr_e('Show password', '1001web-maintenance-launch-pages'); ?>"
                                    aria-pressed="false">
                                <svg id="mg-eye-icon" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
                                    <path d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z"/>
                                </svg>
                                <svg id="mg-eye-off-icon" style="display:none;" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
                                    <path d="M12 7c2.76 0 5 2.24 5 5 0 .65-.13 1.26-.36 1.83l2.92 2.92c1.51-1.26 2.7-2.89 3.43-4.75-1.73-4.39-6-7.5-11-7.5-1.4 0-2.74.25-3.98.7l2.16 2.16C10.74 7.13 11.35 7 12 7zM2 4.27l2.28 2.28.46.46C3.08 8.3 1.78 10.02 1 12c1.73 4.39 6 7.5 11 7.5 1.55 0 3.03-.3 4.38-.84l.42.42L19.73 22 21 20.73 3.27 3 2 4.27zM7.53 9.8l1.55 1.55c-.05.21-.08.43-.08.65 0 1.66 1.34 3 3 3 .22 0 .44-.03.65-.08l1.55 1.55c-.67.33-1.41.53-2.2.53-2.76 0-5-2.24-5-5 0-.79.2-1.53.53-2.2zm4.31-.78l3.15 3.15.02-.16c0-1.66-1.34-3-3-3l-.17.01z"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                    <?php if ($turnstile_enabled && !empty($turnstile_site_key) && $turnstile_on_visitor): ?>
                    <!-- Turnstile Widget -->
                    <div class="mg-form-group" style="margin-top: 15px;">
                        <div class="cf-turnstile" data-sitekey="<?php echo esc_attr($turnstile_site_key); ?>" data-callback="mgeniusOnVisitorTurnstileSuccess" data-theme="light"></div>
                        <input type="hidden" id="mg-visitor-turnstile-token" name="turnstile_token" value="">
                    </div>
                    <?php endif; ?>
                    <div class="mg-modal-footer">
                        <button type="submit" class="mg-modal-submit" id="mg-visitor-submit">
                            <?php esc_html_e('Enter', '1001web-maintenance-launch-pages'); ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php
    // Le JS de la page de maintenance (compte a rebours, panneau lateral,
    // modales, Turnstile, suivi de visite) etait enferme dans le bloc
    // if (\$show_visitor_button) : desactiver le bouton d'acces visiteur cassait
    // TOUTE l'interactivite de la page. Chaque fonction teste deja la presence
    // de son element, le script est donc inoffensif quand un bloc est absent.
    ?>

    <?php
// Script statique ; textes et adresse passes en JSON (document autonome,
    // pas de wp_head : impression explicite).
    wp_register_script( 'mgenius-mm-core', MGENIUS_PLUGIN_URL . 'assets/js/page.js', array(), MGENIUS_VERSION, true );
    wp_add_inline_script(
        'mgenius-mm-core',
        'var mgeniusPage = ' . wp_json_encode( array(
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'homeUrl' => home_url( '/' ),
            'i18n'    => array(
                'send'              => __( 'Send', '1001web-maintenance-launch-pages' ),
                'enter'             => __( 'Enter', '1001web-maintenance-launch-pages' ),
                'verifying'         => __( 'Verifying...', '1001web-maintenance-launch-pages' ),
                'error'             => __( 'Server error. Please try again.', '1001web-maintenance-launch-pages' ),
                'connectionError'   => __( 'Connection error', '1001web-maintenance-launch-pages' ),
                'turnstileRequired' => __( 'Please complete the security verification', '1001web-maintenance-launch-pages' ),
                'closePanel'        => __( 'Close contact panel', '1001web-maintenance-launch-pages' ),
                'openPanel'         => __( 'Open contact panel', '1001web-maintenance-launch-pages' ),
                'redirectingHtml'   => esc_html__( 'Redirecting...', '1001web-maintenance-launch-pages' ),
                'showPassword'      => __( 'Show password', '1001web-maintenance-launch-pages' ),
                'hidePassword'      => __( 'Hide password', '1001web-maintenance-launch-pages' ),
            ),
        ) ) . ';',
        'before'
    );
    wp_print_scripts( 'mgenius-mm-core' );
    ?>

    <?php 
    $parallax_enabled = !empty($this->settings['parallax_enabled']);
    if ($parallax_enabled): 
        $parallax_intensity = intval($this->settings['parallax_intensity'] ?? 50);
    ?>
    <?php
    wp_register_script( 'mgenius-mm-extra', MGENIUS_PLUGIN_URL . 'assets/js/page-parallax.js', array(), MGENIUS_VERSION, true );
    wp_add_inline_script( 'mgenius-mm-extra', 'var mgeniusParallax = ' . wp_json_encode( array( 'intensity' => $parallax_intensity ) ) . ';', 'before' );
    wp_print_scripts( 'mgenius-mm-extra' );
    ?>
    <?php endif; ?>

    <?php 
    $stats_enabled = !empty($this->settings['stats_enabled']);
    if ($stats_enabled): 
    ?>
    <?php
    wp_register_script( 'mgenius-mm-final', MGENIUS_PLUGIN_URL . 'assets/js/page-stats.js', array(), MGENIUS_VERSION, true );
    wp_print_scripts( 'mgenius-mm-final' );
    ?>
    <?php endif; ?>

    <?php
    // Affiché UNIQUEMENT si l'utilisateur a coché « Afficher le crédit » (show_powered_by).
    // Les anciens réglages hide_credits/hide_powered_by n'ont plus d'effet : le défaut est déjà masqué.
    if ( ! empty( $this->settings['show_powered_by'] ) ) :
    ?>
    <div class="mg-powered-by" style="position:fixed;bottom:12px;left:0;right:0;text-align:center;z-index:9999;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;font-size:12px;color:#fed7aa !important;letter-spacing:0.3px;pointer-events:none;text-shadow:0 1px 2px rgba(0,0,0,0.4);">
        <?php
        printf(
            /* translators: %s is replaced by the 1001Web link (brand attribution footer). */
            esc_html__( 'Powered by %s', '1001web-maintenance-launch-pages' ),
            '<a href="https://1001web.ca" target="_blank" rel="noopener nofollow" style="color:#F97316;text-decoration:none;font-weight:700;pointer-events:auto;">1001Web&trade;</a>'
        );
        ?>
    </div>
    <?php endif; ?>

</body>
</html>
        <?php
    }

    /**
     * Assombrir une couleur hexadecimale
     */
    private function darken_color($hex, $percent) {
        $hex = str_replace('#', '', $hex);

        if (strlen($hex) == 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }

        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));

        $r = (int)max(0, min(255, $r - ($r * $percent / 100)));
        $g = (int)max(0, min(255, $g - ($g * $percent / 100)));
        $b = (int)max(0, min(255, $b - ($b * $percent / 100)));

        return '#' . str_pad(dechex($r), 2, '0', STR_PAD_LEFT)
                   . str_pad(dechex($g), 2, '0', STR_PAD_LEFT)
                   . str_pad(dechex($b), 2, '0', STR_PAD_LEFT);
    }

    /**
     * Convertir hex en RGB pour box-shadow
     */
    private function hex_to_rgb($hex) {
        $hex = str_replace('#', '', $hex);

        if (strlen($hex) == 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }

        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));

        return "$r, $g, $b";
    }

    /**
     * Convertir hex + opacité en rgba
     */
    /**
     * Ajoute type="module" a la balise du lecteur dotLottie.
     *
     * @param string $tag    Balise <script> generee par WordPress.
     * @param string $handle Handle du script.
     * @return string
     */
    public static function dotlottie_module_tag( $tag, $handle ) {
        if ( 'mgenius-dotlottie' !== $handle ) {
            return $tag;
        }
        return str_replace( '<script ', '<script type="module" ', $tag );
    }

    private function hex_to_rgba($hex, $opacity) {
        $hex = str_replace('#', '', $hex);
        $hex = preg_replace('/[^0-9A-Fa-f]/', '', $hex);
        
        if (empty($hex) || (strlen($hex) !== 3 && strlen($hex) !== 6)) {
            return "rgba(0, 0, 0, " . (floatval($opacity) / 100) . ")";
        }

        if (strlen($hex) == 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }

        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));

        if (intval($opacity) >= 100) {
            return "#" . $hex;
        }

        $alpha = floatval($opacity) / 100;

        return "rgba($r, $g, $b, $alpha)";
    }
}
