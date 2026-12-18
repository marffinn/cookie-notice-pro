<?php
/**
 * Plugin Name: Cookie Notice Pro
 * Description: Professional, responsive cookie consent manager with category preferences and consent-aware script activation.
 * Version: 2.1.1
 * Author: Custom
 * Text Domain: cookie-notice-pro
 * Requires at least: 6.0
 * Requires PHP: 7.4
 */

if (!defined('ABSPATH')) { exit; }

final class CNP_Cookie_Notice {
    const VERSION = '2.1.1';
    const OPTION = 'cnp_options';
    const COOKIE = 'cnp_consent';

    public function __construct() {
        add_action('admin_menu', [$this, 'admin_menu']);
        add_action('admin_init', [$this, 'register_settings']);
        add_action('admin_enqueue_scripts', [$this, 'admin_assets']);
        add_action('wp_enqueue_scripts', [$this, 'enqueue_assets']);
        add_action('wp_footer', [$this, 'render_banner'], 99);
        add_shortcode('cookie_settings', [$this, 'settings_shortcode']);
        add_filter('plugin_action_links_' . plugin_basename(__FILE__), [$this, 'action_links']);
    }

    public static function defaults() {
        return [
            'enabled' => 1,
            'title' => 'Dbamy o Twoją prywatność',
            'message' => 'Używamy plików cookies, aby zapewnić prawidłowe działanie strony. Za Twoją zgodą korzystamy również z plików analitycznych i marketingowych. Możesz zaakceptować wszystkie pliki, odrzucić opcjonalne lub wybrać własne ustawienia.',
            'accept_text' => 'Akceptuj wszystkie',
            'reject_text' => 'Odrzuć opcjonalne',
            'settings_text' => 'Dostosuj ustawienia',
            'save_text' => 'Zapisz moje wybory',
            'privacy_text' => 'Polityka prywatności',
            'privacy_url' => '',
            'necessary_title' => 'Niezbędne',
            'necessary_desc' => 'Te pliki są konieczne do prawidłowego działania strony i nie można ich wyłączyć.',
            'preferences_title' => 'Preferencyjne',
            'preferences_desc' => 'Pozwalają zapamiętać Twoje ustawienia, wybory i preferencje.',
            'analytics_title' => 'Analityczne',
            'analytics_desc' => 'Pomagają nam zrozumieć, jak odwiedzający korzystają ze strony.',
            'marketing_title' => 'Marketingowe',
            'marketing_desc' => 'Pomagają mierzyć skuteczność reklam i dopasowywać komunikację.',
            'duration' => 180,
            'theme' => 'starfix',
            'position' => 'bottom-right',
            'accent' => '#d83b2d',
            'background' => '#ffffff',
            'text_color' => '#202733',
            'show_reopen' => 1,
            'reopen_text' => 'Ustawienia cookies',
        ];
    }

    public function options() {
        return wp_parse_args(get_option(self::OPTION, []), self::defaults());
    }

    public function admin_menu() {
        add_options_page('Cookie Notice Pro', 'Cookie Notice Pro', 'manage_options', 'cookie-notice-pro', [$this, 'settings_page']);
    }

    public function register_settings() {
        register_setting('cnp_settings_group', self::OPTION, [$this, 'sanitize_options']);
    }

    public function sanitize_options($input) {
        $d = self::defaults();
        $input = is_array($input) ? $input : [];
        $out = [];
        $fields = ['title','message','accept_text','reject_text','settings_text','save_text','privacy_text','necessary_title','necessary_desc','preferences_title','preferences_desc','analytics_title','analytics_desc','marketing_title','marketing_desc','reopen_text'];
        foreach ($fields as $key) {
            $out[$key] = isset($input[$key]) ? sanitize_textarea_field($input[$key]) : $d[$key];
        }
        $out['privacy_url'] = isset($input['privacy_url']) ? esc_url_raw($input['privacy_url']) : '';
        $out['enabled'] = !empty($input['enabled']) ? 1 : 0;
        $out['show_reopen'] = !empty($input['show_reopen']) ? 1 : 0;
        $out['duration'] = isset($input['duration']) ? max(1, min(3650, absint($input['duration']))) : $d['duration'];
        $out['theme'] = isset($input['theme']) && in_array($input['theme'], ['starfix','light','dark','minimal'], true) ? $input['theme'] : $d['theme'];
        $out['position'] = isset($input['position']) && in_array($input['position'], ['bottom-right','bottom-left','center'], true) ? $input['position'] : $d['position'];
        foreach (['accent','background','text_color'] as $key) {
            $color = isset($input[$key]) ? sanitize_hex_color($input[$key]) : $d[$key];
            $out[$key] = $color ?: $d[$key];
        }
        return $out;
    }

    public function admin_assets($hook) {
        if ($hook !== 'settings_page_cookie-notice-pro') return;
        wp_enqueue_style('cnp-admin', plugin_dir_url(__FILE__) . 'assets/admin.css', [], self::VERSION);
        wp_enqueue_script('cnp-admin', plugin_dir_url(__FILE__) . 'assets/admin.js', [], self::VERSION, true);
    }

    public function settings_page() {
        if (!current_user_can('manage_options')) return;
        $o = $this->options();
        $name = self::OPTION;
        ?>
        <div class="wrap cnp-admin">
            <header class="cnp-admin-header">
                <div><span class="cnp-admin-kicker">PRIVACY MANAGEMENT</span><h1>Cookie Notice <b>Pro</b></h1><p>Zarządzaj zgodami, wyglądem komunikatu i preferencjami odwiedzających.</p></div>
                <span class="cnp-version">Version <?php echo esc_html(self::VERSION); ?></span>
            </header>
            <form method="post" action="options.php" class="cnp-admin-form">
                <?php settings_fields('cnp_settings_group'); ?>
                <div class="cnp-admin-grid">
                    <main class="cnp-admin-main">
                        <section class="cnp-admin-card">
                            <div class="cnp-card-heading"><div><span class="cnp-step">01</span><h2>Ustawienia ogólne</h2><p>Podstawowe informacje i zachowanie komunikatu.</p></div></div>
                            <label class="cnp-switch-line"><span><strong>Aktywuj cookie consent</strong><small>Wyświetlaj komunikat użytkownikom, którzy nie zapisali jeszcze swoich preferencji.</small></span><input type="checkbox" name="<?php echo esc_attr($name); ?>[enabled]" value="1" <?php checked($o['enabled']); ?>><i></i></label>
                            <div class="cnp-field"><label for="cnp-title">Nagłówek</label><input id="cnp-title" class="regular-text" name="<?php echo esc_attr($name); ?>[title]" value="<?php echo esc_attr($o['title']); ?>"></div>
                            <div class="cnp-field"><label for="cnp-message">Treść komunikatu</label><textarea id="cnp-message" rows="4" name="<?php echo esc_attr($name); ?>[message]"><?php echo esc_textarea($o['message']); ?></textarea></div>
                            <div class="cnp-two-cols">
                                <div class="cnp-field"><label>Tekst przycisku akceptacji</label><input name="<?php echo esc_attr($name); ?>[accept_text]" value="<?php echo esc_attr($o['accept_text']); ?>"></div>
                                <div class="cnp-field"><label>Tekst przycisku odrzucenia</label><input name="<?php echo esc_attr($name); ?>[reject_text]" value="<?php echo esc_attr($o['reject_text']); ?>"></div>
                                <div class="cnp-field"><label>Tekst ustawień</label><input name="<?php echo esc_attr($name); ?>[settings_text]" value="<?php echo esc_attr($o['settings_text']); ?>"></div>
                                <div class="cnp-field"><label>Tekst zapisu wyboru</label><input name="<?php echo esc_attr($name); ?>[save_text]" value="<?php echo esc_attr($o['save_text']); ?>"></div>
                            </div>
                            <div class="cnp-two-cols">
                                <div class="cnp-field"><label>Adres polityki prywatności</label><input type="url" placeholder="https://..." name="<?php echo esc_attr($name); ?>[privacy_url]" value="<?php echo esc_attr($o['privacy_url']); ?>"></div>
                                <div class="cnp-field"><label>Tekst linku</label><input name="<?php echo esc_attr($name); ?>[privacy_text]" value="<?php echo esc_attr($o['privacy_text']); ?>"></div>
                            </div>
                        </section>

                        <section class="cnp-admin-card">
                            <div class="cnp-card-heading"><div><span class="cnp-step">02</span><h2>Kategorie plików cookies</h2><p>Opisz cele, dla których Twoja strona wykorzystuje poszczególne kategorie.</p></div></div>
                            <?php foreach (['necessary'=>'Niezbędne','preferences'=>'Preferencyjne','analytics'=>'Analityczne','marketing'=>'Marketingowe'] as $key=>$label): ?>
                                <div class="cnp-category-editor"><div class="cnp-category-icon cnp-icon-<?php echo esc_attr($key); ?>"><?php echo $key === 'necessary' ? '✓' : ($key === 'preferences' ? '⚙' : ($key === 'analytics' ? '↗' : '◎')); ?></div><div class="cnp-category-fields"><strong><?php echo esc_html($label); ?><?php if ($key === 'necessary'): ?><em> Zawsze aktywne</em><?php endif; ?></strong><input aria-label="Nazwa kategorii" name="<?php echo esc_attr($name); ?>[<?php echo esc_attr($key); ?>_title]" value="<?php echo esc_attr($o[$key.'_title']); ?>"><input aria-label="Opis kategorii" name="<?php echo esc_attr($name); ?>[<?php echo esc_attr($key); ?>_desc]" value="<?php echo esc_attr($o[$key.'_desc']); ?>"></div></div>
                            <?php endforeach; ?>
                        </section>

                        <section class="cnp-admin-card">
                            <div class="cnp-card-heading"><div><span class="cnp-step">03</span><h2>Wygląd i pozycja</h2><p>Dopasuj interfejs do identyfikacji wizualnej strony.</p></div></div>
                            <div class="cnp-theme-options">
                                <?php foreach (['starfix'=>'Starfix','light'=>'Jasny','dark'=>'Ciemny','minimal'=>'Minimal'] as $key=>$label): ?>
                                    <label class="cnp-theme-option"><input type="radio" name="<?php echo esc_attr($name); ?>[theme]" value="<?php echo esc_attr($key); ?>" <?php checked($o['theme'], $key); ?>><span class="cnp-theme-preview cnp-preview-<?php echo esc_attr($key); ?>"><i></i><i></i><i></i></span><strong><?php echo esc_html($label); ?></strong><small><?php echo $key === 'starfix' ? 'Czerwień, granat i biel' : ($key === 'light' ? 'Neutralny, jasny panel' : ($key === 'dark' ? 'Ciemny, elegancki panel' : 'Lekki, bez cieni')); ?></small></label>
                                <?php endforeach; ?>
                            </div>
                            <div class="cnp-two-cols cnp-appearance-fields">
                                <div class="cnp-field"><label>Pozycja komunikatu</label><select name="<?php echo esc_attr($name); ?>[position]"><option value="bottom-right" <?php selected($o['position'],'bottom-right'); ?>>Prawy dolny róg</option><option value="bottom-left" <?php selected($o['position'],'bottom-left'); ?>>Lewy dolny róg</option><option value="center" <?php selected($o['position'],'center'); ?>>Środek ekranu</option></select></div>
                                <div class="cnp-field"><label>Kolor akcentu</label><input type="color" name="<?php echo esc_attr($name); ?>[accent]" value="<?php echo esc_attr($o['accent']); ?>"></div>
                                <div class="cnp-field"><label>Kolor tła</label><input type="color" name="<?php echo esc_attr($name); ?>[background]" value="<?php echo esc_attr($o['background']); ?>"></div>
                                <div class="cnp-field"><label>Kolor tekstu</label><input type="color" name="<?php echo esc_attr($name); ?>[text_color]" value="<?php echo esc_attr($o['text_color']); ?>"></div>
                            </div>
                        </section>
                        <section class="cnp-admin-card">
                            <div class="cnp-card-heading"><div><span class="cnp-step">04</span><h2>Zapamiętywanie zgody</h2><p>Określ, jak długo zapisany wybór ma pozostać ważny.</p></div></div>
                            <div class="cnp-two-cols"><div class="cnp-field"><label>Liczba dni</label><input type="number" min="1" max="3650" name="<?php echo esc_attr($name); ?>[duration]" value="<?php echo esc_attr($o['duration']); ?>"><small>Po upływie tego okresu odwiedzający ponownie zobaczy prośbę o wybór.</small></div><div class="cnp-field"><label>Przycisk ponownego otwierania</label><label class="cnp-inline-check"><input type="checkbox" name="<?php echo esc_attr($name); ?>[show_reopen]" value="1" <?php checked($o['show_reopen']); ?>> Pokaż przycisk ustawień cookies</label><input name="<?php echo esc_attr($name); ?>[reopen_text]" value="<?php echo esc_attr($o['reopen_text']); ?>"></div></div>
                        </section>
                    </main>
                    <aside class="cnp-admin-aside"><div class="cnp-admin-card cnp-preview-card"><span class="cnp-aside-kicker">LIVE PREVIEW</span><h2>Podgląd komunikatu</h2><p>Przykładowy wygląd okna zgód na stronie.</p><div class="cnp-live-preview"><span class="cnp-preview-mark">S</span><strong><?php echo esc_html($o['title']); ?></strong><p><?php echo esc_html(wp_trim_words($o['message'], 25)); ?></p><div><i><?php echo esc_html($o['accept_text']); ?></i><i><?php echo esc_html($o['reject_text']); ?></i></div></div></div><div class="cnp-admin-card cnp-help-card"><h3>Integracja skryptów</h3><p>Skrypty analityczne i marketingowe oznacz jako <code>type="text/plain"</code> oraz dodaj kategorię.</p><pre>&lt;script type="text/plain" data-cookie-category="analytics"&gt;
// kod analityczny
&lt;/script&gt;</pre><p>Obsługiwane kategorie: <code>preferences</code>, <code>analytics</code>, <code>marketing</code>.</p></div><div class="cnp-admin-card cnp-help-card"><h3>Przywracanie ustawień</h3><p>Shortcode do umieszczenia w stopce lub polityce prywatności:</p><code>[cookie_settings]</code><p class="cnp-note">Wtyczka nie wykrywa automatycznie wszystkich cookies. Zewnętrzne integracje wymagają właściwego oznaczenia.</p></div></aside>
                </div>
                <div class="cnp-save-bar"><span>Nie zapomnij zapisać zmian.</span><?php submit_button('Zapisz ustawienia', 'primary', 'submit', false); ?></div>
            </form>
        </div>
        <?php
    }

    public function enqueue_assets() {
        $o = $this->options();
        if (!$o['enabled'] || is_admin()) return;
        wp_enqueue_style('cnp-style', plugin_dir_url(__FILE__) . 'assets/cookie-notice.css', [], self::VERSION);
        wp_enqueue_script('cnp-script', plugin_dir_url(__FILE__) . 'assets/cookie-notice.js', [], self::VERSION, true);
        wp_localize_script('cnp-script', 'CNPSettings', [
            'cookieName' => self::COOKIE,
            'days' => (int) $o['duration'],
            'showReopen' => (bool) $o['show_reopen'],
            'reopenText' => $o['reopen_text'],
            'labels' => ['accept'=>$o['accept_text'],'reject'=>$o['reject_text'],'settings'=>$o['settings_text'],'save'=>$o['save_text']],
        ]);
        $vars = ':root{--cnp-accent:' . $o['accent'] . ';--cnp-panel-bg:' . $o['background'] . ';--cnp-panel-text:' . $o['text_color'] . ';}';
        wp_add_inline_style('cnp-style', $vars);
    }

    public function render_banner() {
        $o = $this->options();
        if (!$o['enabled'] || is_admin()) return;
        ?>
        <div id="cnp-root" class="cnp-root cnp-theme-<?php echo esc_attr($o['theme']); ?> cnp-position-<?php echo esc_attr($o['position']); ?>" data-cnp-root hidden>
            <div class="cnp-backdrop" data-cnp-action="backdrop"></div>
            <section id="cnp-banner" class="cnp-dialog" role="dialog" aria-modal="true" aria-labelledby="cnp-title" aria-describedby="cnp-message" tabindex="-1">
                <div class="cnp-dialog-header"><span class="cnp-brand-mark" aria-hidden="true">✓</span><button type="button" class="cnp-close" data-cnp-action="close" aria-label="Zamknij ustawienia" title="Zamknij" hidden><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 6L18 18M18 6L6 18"/></svg></button></div>
                <div class="cnp-main-view" data-cnp-view="main">
                    <span class="cnp-eyebrow">PRYWATNOŚĆ I PLIKI COOKIES</span>
                    <h2 id="cnp-title"><?php echo esc_html($o['title']); ?></h2>
                    <p id="cnp-message" class="cnp-intro"><?php echo esc_html($o['message']); ?></p>
                    <?php if ($o['privacy_url']): ?><a class="cnp-privacy-link" href="<?php echo esc_url($o['privacy_url']); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($o['privacy_text']); ?> <span aria-hidden="true">↗</span></a><?php endif; ?>
                    <div class="cnp-main-actions">
                        <button type="button" class="cnp-button cnp-button-primary" data-cnp-action="accept"><?php echo esc_html($o['accept_text']); ?></button>
                        <button type="button" class="cnp-button cnp-button-outline" data-cnp-action="reject"><?php echo esc_html($o['reject_text']); ?></button>
                        <button type="button" class="cnp-button cnp-button-quiet" data-cnp-action="open-settings"><?php echo esc_html($o['settings_text']); ?></button>
                    </div>
                    <p class="cnp-footnote">Możesz zmienić swoje preferencje w dowolnym momencie.</p>
                </div>
                <div class="cnp-preferences-view" data-cnp-view="preferences" hidden>
                    <span class="cnp-eyebrow">TWOJE PREFERENCJE</span><h2 id="cnp-preferences-title">Ustawienia prywatności</h2><p class="cnp-intro">Wybierz, na jakie rodzaje plików cookies wyrażasz zgodę. Niezbędne pliki cookies są zawsze aktywne.</p>
                    <div class="cnp-category-list">
                        <?php foreach (['necessary','preferences','analytics','marketing'] as $key): ?>
                            <label class="cnp-category-row"><span class="cnp-category-copy"><strong><?php echo esc_html($o[$key.'_title']); ?></strong><small><?php echo esc_html($o[$key.'_desc']); ?></small></span><span class="cnp-toggle"><input type="checkbox" data-cnp-category="<?php echo esc_attr($key); ?>" <?php checked($key === 'necessary'); ?> <?php disabled($key === 'necessary'); ?>><i></i></span></label>
                        <?php endforeach; ?>
                    </div>
                    <div class="cnp-preference-actions"><button type="button" class="cnp-button cnp-button-primary" data-cnp-action="save"><?php echo esc_html($o['save_text']); ?></button><button type="button" class="cnp-button cnp-button-quiet" data-cnp-action="accept"><?php echo esc_html($o['accept_text']); ?></button></div>
                </div>
                <div class="cnp-dialog-footer"><span>COOKIE NOTICE <b>PRO</b></span><?php if ($o['privacy_url']): ?><a href="<?php echo esc_url($o['privacy_url']); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($o['privacy_text']); ?></a><?php endif; ?></div>
            </section>
        </div>
        <?php if ($o['show_reopen']): ?>
            <button type="button" id="cnp-reopen" class="cnp-reopen" aria-label="<?php echo esc_attr($o['reopen_text']); ?>" hidden>
                <img class="cnp-reopen-icon" src="<?php echo esc_url(plugin_dir_url(__FILE__) . 'assets/biscuit-svgrepo-com.svg'); ?>" alt="" width="26" height="26" aria-hidden="true" focusable="false">
                <span class="cnp-reopen-label" aria-hidden="true"><?php echo esc_html($o['reopen_text']); ?></span>
            </button>
        <?php endif; ?>
        <?php
    }

    public function settings_shortcode() {
        return '<button type="button" class="cnp-shortcode-trigger" data-cnp-open-settings>' . esc_html($this->options()['reopen_text']) . '</button>';
    }

    public function action_links($links) {
        array_unshift($links, '<a href="' . esc_url(admin_url('options-general.php?page=cookie-notice-pro')) . '">Ustawienia</a>');
        return $links;
    }
}

new CNP_Cookie_Notice();
