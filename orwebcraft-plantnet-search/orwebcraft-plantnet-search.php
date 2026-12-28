<?php
/**
 * Plugin Name: Orwebcraft Plant Search
 * Description: Plant catalogs from iNaturalist, Pl@ntNet and Trefle, with optional Pl@ntNet photo identification.
 * Version: 1.6.0-beta.1
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: Orwebcraft Ecologist Association
 * License: GPL-2.0-or-later
 */
defined('ABSPATH') || exit;

class OW_Plant_Search {
    const OPT = 'owpn_settings';
    const API = 'https://my-api.plantnet.org/v2/';
    const TREFLE_API = 'https://trefle.io/api/v1/';
    const TREFLE_CAP = 50000;
    const PAGE_SIZE = 20;
    // First-party locale choices; each code is a valid Wikipedia language edition.
    const LANGUAGES = [
        'en'=>'English',
        'he'=>'Hebrew / עברית',
        'ar'=>'Arabic / العربية',
        'fr'=>'French / Français',
        'es'=>'Spanish / Español',
        'pt'=>'Portuguese / Português',
        'de'=>'German / Deutsch',
        'it'=>'Italian / Italiano',
        'ru'=>'Russian / Русский',
        'uk'=>'Ukrainian / Українська',
        'nl'=>'Dutch / Nederlands',
        'pl'=>'Polish / Polski',
        'tr'=>'Turkish / Türkçe',
        'el'=>'Greek / Ελληνικά',
        'cs'=>'Czech / Čeština',
        'sk'=>'Slovak / Slovenčina',
        'hu'=>'Hungarian / Magyar',
        'ro'=>'Romanian / Română',
        'bg'=>'Bulgarian / Български',
        'sr'=>'Serbian / Српски',
        'hr'=>'Croatian / Hrvatski',
        'sl'=>'Slovenian / Slovenščina',
        'mk'=>'Macedonian / Македонски',
        'sq'=>'Albanian / Shqip',
        'be'=>'Belarusian / Беларуская',
        'et'=>'Estonian / Eesti',
        'lv'=>'Latvian / Latviešu',
        'lt'=>'Lithuanian / Lietuvių',
        'fi'=>'Finnish / Suomi',
        'sv'=>'Swedish / Svenska',
        'da'=>'Danish / Dansk',
        'no'=>'Norwegian / Norsk',
        'is'=>'Icelandic / Íslenska',
        'ca'=>'Catalan / Català',
        'eu'=>'Basque / Euskara',
        'gl'=>'Galician / Galego',
        'br'=>'Breton / Brezhoneg',
        'lb'=>'Luxembourgish / Lëtzebuergesch',
        'oc'=>'Occitan / Occitan',
        'cy'=>'Welsh / Cymraeg',
        'ga'=>'Irish / Gaeilge',
        'fa'=>'Persian / فارسی',
        'zh'=>'Chinese / 中文',
        'ja'=>'Japanese / 日本語',
        'ko'=>'Korean / 한국어',
        'vi'=>'Vietnamese / Tiếng Việt',
        'th'=>'Thai / ไทย',
        'id'=>'Indonesian / Bahasa Indonesia',
        'ms'=>'Malay / Bahasa Melayu',
        'tl'=>'Tagalog / Filipino',
        'hi'=>'Hindi / हिन्दी',
        'bn'=>'Bengali / বাংলা',
        'ta'=>'Tamil / தமிழ்',
        'te'=>'Telugu / తెలుగు',
        'mr'=>'Marathi / मराठी',
        'ur'=>'Urdu / اردو',
        'ne'=>'Nepali / नेपाली',
        'ml'=>'Malayalam / മലയാളം',
        'kn'=>'Kannada / ಕನ್ನಡ',
        'gu'=>'Gujarati / ગુજરાતી',
        'si'=>'Sinhala / සිංහල',
        'hy'=>'Armenian / Հայերեն',
        'ka'=>'Georgian / ქართული',
        'kk'=>'Kazakh / Қазақша',
        'sw'=>'Swahili / Kiswahili',
        'af'=>'Afrikaans',
        'eo'=>'Esperanto',
        'mi'=>'Māori / Te reo Māori'
    ];

    public static function boot() {
        add_action('admin_menu', [__CLASS__, 'menu']);
        add_action('admin_init', [__CLASS__, 'register_settings']);
        add_action('rest_api_init', [__CLASS__, 'routes']);
        add_shortcode('orwebcraft_plantnet_search', [__CLASS__, 'shortcode']);
    }
    public static function settings() {
        $stored = get_option(self::OPT, []);
        return wp_parse_args(is_array($stored) ? $stored : [], ['key'=>'', 'trefle_token'=>'', 'photos'=>0, 'public'=>0, 'limit'=>400]);
    }
    public static function key() {
        return defined('OW_PLANTNET_API_KEY') ? trim((string) OW_PLANTNET_API_KEY) : (string) self::settings()['key'];
    }
    public static function trefle_token() {
        return defined('OW_TREFLE_API_TOKEN') ? trim((string) OW_TREFLE_API_TOKEN) : trim((string) self::settings()['trefle_token']);
    }
    public static function menu() {
        add_options_page('Orwebcraft Plant Search', 'Plant Search', 'manage_options', 'owpn', [__CLASS__, 'admin']);
    }
    public static function register_settings() {
        register_setting('owpn', self::OPT, ['type'=>'array','sanitize_callback'=>[__CLASS__, 'sanitize']]);
    }
    public static function sanitize($input) {
        $input = is_array($input) ? $input : [];
        $old = self::settings();
        $key = trim(sanitize_text_field($input['key'] ?? ''));
        if (!empty($input['clear'])) $old['key'] = '';
        elseif ($key !== '') $old['key'] = $key;
        $trefle = trim(sanitize_text_field($input['trefle_token'] ?? ''));
        if (!empty($input['clear_trefle'])) $old['trefle_token'] = '';
        elseif ($trefle !== '') $old['trefle_token'] = $trefle;
        return ['key'=>$old['key'], 'trefle_token'=>$old['trefle_token'], 'photos'=>empty($input['photos']) ? 0 : 1, 'public'=>empty($input['public']) ? 0 : 1, 'limit'=>max(1,min(10000,absint($input['limit'] ?? 400)))];
    }
    public static function admin() {
        if (!current_user_can('manage_options')) return;
        $s = self::settings();
        ?>
        <div class="wrap"><h1>Orwebcraft Plant Search</h1>
        <p>Get an API key from <a href="https://my.plantnet.org/" target="_blank" rel="noopener noreferrer">my.plantnet.org</a>. Add the shortcode <code>[orwebcraft_plantnet_search]</code> to your page.</p>
        <p>Configuration: <?php echo self::key() ? 'API key configured' : 'API key not configured'; ?>. <?php echo defined('OW_PLANTNET_API_KEY') ? 'Using wp-config.php constant.' : ''; ?></p>
        <p>Trefle connection: <?php echo self::trefle_token() ? 'Token configured.' : 'Token not configured.'; ?> <?php echo defined('OW_TREFLE_API_TOKEN') ? 'Using wp-config.php constant.' : ''; ?> <a href="https://trefle.io/" target="_blank" rel="noopener noreferrer">Create a free Trefle account and obtain a token</a>.</p>
        <form method="post" action="options.php">
          <?php settings_fields('owpn'); ?>
          <table class="form-table">
            <tr><th scope="row"><label for="owpn-key">Pl@ntNet API key</label></th><td><input id="owpn-key" type="password" name="owpn_settings[key]" autocomplete="new-password" class="regular-text" placeholder="Leave blank to preserve the current key"><br><label><input type="checkbox" name="owpn_settings[clear]" value="1"> Remove stored key</label><p class="description">Stored server-side. For stronger separation, define OW_PLANTNET_API_KEY in wp-config.php instead.</p></td></tr>
            <tr><th scope="row"><label for="owpn-trefle-token">Trefle API token</label></th><td><input id="owpn-trefle-token" type="password" name="owpn_settings[trefle_token]" autocomplete="new-password" class="regular-text" placeholder="Leave blank to preserve the current token"><br><label><input type="checkbox" name="owpn_settings[clear_trefle]" value="1"> Remove stored Trefle token</label><p class="description">Separate from Pl@ntNet credentials. Kept on the server; optionally define OW_TREFLE_API_TOKEN in wp-config.php. Trefle has its own rate limit.</p></td></tr>
            <tr><th scope="row">Public access</th><td><label><input type="checkbox" name="owpn_settings[public]" value="1" <?php checked($s['public'],1); ?>> Allow visitors without an account</label><p class="description">Enable after testing. Public users share the site's API allowance.</p></td></tr>
            <tr><th scope="row">Photo identification</th><td><label><input type="checkbox" name="owpn_settings[photos]" value="1" <?php checked($s['photos'],1); ?>> Allow photo uploads for identification</label></td></tr>
            <tr><th scope="row"><label for="owpn-limit">Daily site limit</label></th><td><input type="number" id="owpn-limit" name="owpn_settings[limit]" min="1" max="10000" value="<?php echo esc_attr($s['limit']); ?>"><p class="description">Combined uncached API search and identification requests, resets at midnight UTC. Increase only within your approved allowance.</p></td></tr>
          </table><?php submit_button(); ?>
        </form>
        <hr><h2>Connection diagnostics</h2>
        <p>Test the saved API key from this WordPress server. These tests never display the key or raw provider responses.</p>
        <form method="post" action="<?php echo esc_url(admin_url('options-general.php?page=owpn')); ?>">
            <?php wp_nonce_field('owpn_diagnostic','owpn_diag_nonce'); ?>
            <button class="button button-secondary" type="submit" name="owpn_diag" value="api">Test Pl@ntNet connection</button>
            <button class="button button-secondary" type="submit" name="owpn_diag" value="trefle">Test Trefle connection</button>
            <button class="button button-secondary" type="submit" name="owpn_diag" value="ip">Check outgoing IPv4</button>
        </form>
        <p class="description">The optional outgoing IPv4 check contacts api.ipify.org from your host and sends no API key. If you use exposed keys for other apps, check the IP with your host before adding it to Pl@ntNet's Authorized IPs. Keep existing authorized domains intact.</p>
        <?php self::render_diagnostic(); ?>
        <p>Update your privacy notice: search terms and voluntarily submitted images are transmitted to Pl@ntNet. This plugin does not add uploaded images to the WordPress Media Library. Reference photo lookup sends scientific plant names (not the API key or uploaded image) to iNaturalist; photo thumbnails load from their credited source. The iNaturalist plant catalog also sends plant-name searches and language preferences to iNaturalist. The Trefle plant catalog sends search terms and its separate server-side token only to Trefle; reference photos use licensed iNaturalist images. Wikipedia article lookup sends only the scientific names of returned plants to the Wikimedia API; it does not send the API key, uploaded photo, or visitor account information.</p></div>
        <?php
    }
    private static function render_diagnostic() {
        if (!isset($_POST['owpn_diag']) || !current_user_can('manage_options')) return;
        check_admin_referer('owpn_diagnostic','owpn_diag_nonce');
        $mode = sanitize_key(wp_unslash($_POST['owpn_diag']));
        $args = ['timeout'=>15,'redirection'=>0,'sslverify'=>true,'limit_response_size'=>65536,'headers'=>['Accept'=>'application/json']];
        echo '<div class="notice notice-info inline"><p><strong>Diagnostic results</strong></p>';
        if ($mode === 'ip') {
            $r = wp_safe_remote_get('https://api.ipify.org/?format=json',$args);
            $ip = '';
            if (!is_wp_error($r) && wp_remote_retrieve_response_code($r) === 200) {
                $d = json_decode(wp_remote_retrieve_body($r),true);
                if (is_array($d) && isset($d['ip']) && is_string($d['ip']) && filter_var($d['ip'], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) $ip = $d['ip'];
            }
            if ($ip) {
                echo '<p>Observed outgoing IPv4: <code>'.esc_html($ip).'</code></p><p>Confirm with your hosting provider that this IP also applies to requests to Pl@ntNet and is stable before authorizing it. A hosting provider may use multiple outbound addresses.</p>';
            } else {
                echo '<p>Outgoing IPv4 could not be determined. Ask the hosting provider for the outbound IPv4 used by PHP HTTP requests to my-api.plantnet.org.</p>';
            }
        } elseif ($mode === 'trefle') {
            $result = self::trefle_request('plants',['page'=>1,'per_page'=>1]);
            echo '<p>'.esc_html(is_wp_error($result) ? $result->get_error_message() : 'Trefle connection successful: plant catalog JSON received.').'</p>';
        } elseif ($mode === 'api') {
            if (!self::key()) {
                echo '<p>No Pl@ntNet API key is configured.</p>';
            } else {
                $first = self::probe('projects',['lang'=>'en']);
                echo '<p>Flora list (/v2/projects): '.esc_html($first['label']).'</p>';
                if ($first['ok']) {
                    $second = self::probe('projects/k-world-flora/species',['lang'=>'en','prefix'=>'Olea','page'=>1,'pageSize'=>1]);
                    echo '<p>Species search (/v2/projects/k-world-flora/species): '.esc_html($second['label']).'</p>';
                } else {
                    echo '<p>Species probe skipped because the initial request failed.</p>';
                }
            }
        }
        echo '</div>';
    }
    private static function probe($path,$params) {
        $permit = self::throttle();
        if (is_wp_error($permit)) return ['ok'=>false,'label'=>'Site daily limit reached.'];
        $params['api-key'] = self::key();
        $url = self::API.$path.'?'.http_build_query($params,'','&',PHP_QUERY_RFC3986);
        $r = wp_safe_remote_get($url,['timeout'=>20,'redirection'=>0,'sslverify'=>true,'limit_response_size'=>1048576,'headers'=>['Accept'=>'application/json']]);
        if (is_wp_error($r)) return ['ok'=>false,'label'=>'WordPress could not reach the provider. Check hosting connectivity and TLS.'];
        $code = (int) wp_remote_retrieve_response_code($r);
        $body = wp_remote_retrieve_body($r);
        $json = json_decode($body,true);
        if ($code >= 200 && $code < 300 && is_array($json)) return ['ok'=>true,'label'=>'HTTP '.$code.' - JSON response received.'];
        // Use only fixed diagnostic labels; do not print upstream messages, URLs, keys or raw responses.
        $reason = 'Unexpected response. Check the provider account and hosting connection.';
        $plain = strtolower(is_string($body) ? $body : '');
        if ($code === 401 || $code === 403) {
            if (preg_match('/\b(ip address|authorized ips?|whitelist|allowlist|not allowed ip|forbidden ip)\b/',$plain)) $reason = 'Provider response mentions an IP restriction. Verify the hosting server outbound IPv4 and add only the correct IP in Authorized IPs.';
            elseif (preg_match('/\b(cors|origin|authorized domains?)\b/',$plain)) $reason = 'Provider response mentions a CORS or origin restriction. The plugin uses server-side requests; verify Authorized IPs when key exposure is enabled.';
            elseif (preg_match('/\b(invalid key|invalid api.key|unknown api.key|incorrect api.key|expired api.key)\b/',$plain)) $reason = 'Provider response suggests an invalid or expired API key. Recheck the saved credential.';
            elseif (!is_array($json)) $reason = 'Non-JSON access rejection. The API or an intermediary security service may be rejecting requests from this hosting server.';
            else $reason = 'Credential or access rejection. Verify the saved key and the Authorized IPs setting if exposure is enabled.';
        } elseif ($code === 429) $reason = 'Provider quota or rate limit reached.';
        elseif ($code >= 500) $reason = 'Provider or upstream server error.';
        return ['ok'=>false,'label'=>'HTTP '.$code.' - '.$reason];
    }
    private static function error($message, $status) {
        return new WP_Error('owpn_error', $message, ['status'=>$status]);
    }
    public static function permission($request = null) {
        $s = self::settings();
        if (!$s['public'] && !is_user_logged_in()) return self::error('Plant search is currently limited to signed-in users.', 403);
        return true;
    }
    public static function routes() {
        foreach (['projects','search','identify','photo','wiki','inaturalist','trefle'] as $path) {
            register_rest_route('owpn/v1', '/'.$path, [
                'methods'=>'POST', 'callback'=>[__CLASS__, $path], 'permission_callback'=>[__CLASS__, 'permission']
            ]);
        }
    }
    private static function throttle() {
        // Atomic database counter avoids races across simultaneous PHP workers.
        global $wpdb;
        $limit = (int) self::settings()['limit'];
        $day = gmdate('Ymd');
        $option = 'owpn_requests_'.$day;
        add_option($option, '0', '', false);
        $updated = $wpdb->query($wpdb->prepare("UPDATE {$wpdb->options} SET option_value = CAST(option_value AS UNSIGNED) + 1 WHERE option_name = %s AND CAST(option_value AS UNSIGNED) < %d", $option, $limit));
        wp_cache_delete($option, 'options');
        delete_option('owpn_requests_'.gmdate('Ymd', time()-3*DAY_IN_SECONDS));
        if ($updated !== 1) return self::error('The site daily API allowance has been reached. Please try again tomorrow.', 429);
        return true;
    }
    private static function rate() {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        $id = 'owpn_rate_'.substr(hash_hmac('sha256',$ip,wp_salt('auth')),0,32).'_'.floor(time()/60);
        $n = (int) get_transient($id);
        if ($n >= 12) return self::error('Too many requests. Please wait a minute.',429);
        set_transient($id,$n+1,120);
        return true;
    }
    private static function ready() {
        if (!self::key()) return self::error('Plant search is not yet connected. The website administrator needs to configure a Pl@ntNet API key.',503);
        return self::rate();
    }
    private static function request($path, $params, $body = null, $content_type = '') {
        $permit = self::throttle();
        if (is_wp_error($permit)) return $permit;
        $params['api-key'] = self::key();
        $url = self::API.$path.'?'.http_build_query($params,'','&',PHP_QUERY_RFC3986);
        $args = ['timeout'=>35,'redirection'=>0,'sslverify'=>true,'limit_response_size'=>2*1024*1024,'headers'=>['Accept'=>'application/json']];
        if ($body !== null) {
            $args['body'] = $body;
            $args['headers']['Content-Type'] = $content_type;
            $response = wp_safe_remote_post($url,$args);
        } else {
            $response = wp_safe_remote_get($url,$args);
        }
        if (is_wp_error($response)) return self::error('Pl@ntNet is temporarily unavailable. Please try again.',502);
        $code = wp_remote_retrieve_response_code($response);
        if ($code === 429) return self::error('The Pl@ntNet API quota is currently exhausted.',429);
        if ($code === 401 || $code === 403) return self::error('Pl@ntNet rejected the API credentials or this request is not included in the current plan.',503);
        if ($code === 404 && strpos($path,'identify/') === 0) return self::error('No plant match found. Try a clearer photograph.',404);
        if ($code < 200 || $code >= 300) return self::error('Pl@ntNet could not process this request. Check your input or retry later.',502);
        $data = json_decode(wp_remote_retrieve_body($response),true);
        return is_array($data) ? $data : self::error('The service returned an unexpected response.',502);
    }
    private static function language($r) {
        $lang = sanitize_key((string)$r->get_param('lang'));
        return array_key_exists($lang,self::LANGUAGES) ? $lang : 'en';
    }
    private static function inat_locale($lang) {
        // Wikipedia uses no/tl; iNaturalist's locale keys use nb/fil.
        return ['no'=>'nb','tl'=>'fil'][$lang] ?? $lang;
    }
    private static function plantnet_language($lang) {
        if ($lang==='en') return 'en';
        $supported=get_transient('owpn_languages_v150');
        if (!is_array($supported)) {
            $rows=self::request('languages',[]);
            $supported=[];
            if (!is_wp_error($rows)) {
                foreach ($rows as $code) {
                    if (is_string($code) && preg_match('/^[a-zA-Z]{2,3}(?:-[a-zA-Z0-9]{2,8}){0,2}$/D',$code)) $supported[strtolower($code)]=$code;
                }
            }
            if ($supported) set_transient('owpn_languages_v150',$supported,DAY_IN_SECONDS);
            else {
                // Known previously working languages and documented examples; retry discovery later.
                foreach (['en','he','ar','fr','es','pt','de','it','cs'] as $code) $supported[$code]=$code;
                set_transient('owpn_languages_v150',$supported,15*MINUTE_IN_SECONDS);
            }
        }
        $aliases=['no'=>['no','nb'],'tl'=>['tl','fil'],'zh'=>['zh','zh-cn','zh-hans','zh-tw','zh-hant']];
        foreach ($aliases[$lang] ?? [$lang] as $code) if (isset($supported[$code])) return $supported[$code];
        return 'en';
    }
    private static function flora_list($lang) {
        $cache = 'owpn_projects_'.$lang;
        $saved = get_transient($cache);
        if (is_array($saved)) return $saved;
        $rows = self::request('projects',['lang'=>$lang]);
        if (is_wp_error($rows)) return $rows;
        $items = [];
        foreach ($rows as $row) {
            if (!is_array($row) || empty($row['id']) || !is_string($row['id']) || !preg_match('/^[a-z0-9-]{1,80}$/D',$row['id'])) continue;
            $items[] = ['id'=>$row['id'],'title'=>sanitize_text_field($row['title'] ?? $row['id'])];
        }
        if (!$items) return self::error('No flora list is currently available.',502);
        set_transient($cache,$items,12*HOUR_IN_SECONDS);
        return $items;
    }
    public static function projects($r) {
        $ok = self::ready();
        if (is_wp_error($ok)) return $ok;
        return self::flora_list(self::plantnet_language(self::language($r)));
    }
    private static function project($r,$lang) {
        $id = sanitize_key((string)$r->get_param('project'));
        if ($id === '' || $id === 'all' || $id === 'k-world-flora') return 'k-world-flora';
        $rows = self::flora_list($lang);
        if (is_wp_error($rows)) return $rows;
        foreach ($rows as $row) if ($row['id'] === $id) return $id;
        return self::error('Please select a supported flora.',400);
    }
    private static function name_value($v) {
        if (is_array($v)) $v = $v['scientificNameWithoutAuthor'] ?? $v['scientificName'] ?? '';
        return is_string($v) ? sanitize_text_field($v) : '';
    }
    private static function photo_token($name) {
        return hash_hmac('sha256','owpn-photo:'.$name,wp_salt('auth'));
    }
    private static function image_url($url,$hosts) {
        if (!is_string($url)) return '';
        $parts = wp_parse_url($url);
        if (!is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || !in_array(strtolower($parts['host'] ?? ''),$hosts,true) || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) return '';
        return esc_url_raw($url,['https']);
    }
    private static function license_label($license) {
        if (!is_string($license)) return '';
        $known = ['cc-by'=>'CC BY','cc-by-sa'=>'CC BY-SA','cc0'=>'CC0','public-domain'=>'Public domain'];
        return $known[strtolower($license)] ?? '';
    }
    private static function plantnet_images($rows,$name) {
        $photos = [];
        foreach ((array)$rows as $row) {
            if (!is_array($row)) continue;
            $license = self::license_label($row['license'] ?? '');
            $author = self::name_value($row['author'] ?? '');
            $url = self::image_url($row['url']['m'] ?? $row['url']['s'] ?? '',['bs.plantnet.org']);
            if (!$license || !$url || (!$author && !in_array($license,['CC0','Public domain'],true))) continue;
            $original = self::image_url($row['url']['o'] ?? '',['bs.plantnet.org']) ?: $url;
            $photos[] = ['url'=>$url,'source'=>'Pl@ntNet','credit'=>$author ?: 'Public-domain contributor','license'=>$license,'link'=>$original,'organ'=>self::name_value($row['organ'] ?? ''),'name'=>$name];
            if (count($photos)>=3) break;
        }
        return $photos;
    }
    private static function inat_rate($kind) {
        // Best-effort limits shared by all iNaturalist requests; cache hits do not count.
        $bucket=floor(time()/60); $day=gmdate('Ymd');
        $ip=(string)($_SERVER['REMOTE_ADDR'] ?? '');
        $visitor='owpn_ir_'.$kind.'_'.substr(hash_hmac('sha256',$ip,wp_salt('auth')),0,24).'_'.$bucket;
        $global='owpn_ir_global_'.$bucket; $daily='owpn_ir_daily_'.$day;
        $vn=(int)get_transient($visitor); $gn=(int)get_transient($global); $dn=(int)get_transient($daily);
        if ($vn>=($kind==='catalog' ? 15 : 24) || $gn>=45 || $dn>=8000) return false;
        set_transient($visitor,$vn+1,120); set_transient($global,$gn+1,120);
        set_transient($daily,$dn+1,2*DAY_IN_SECONDS);
        return true;
    }
    private static function photo_rate() { return self::inat_rate('photo'); }
    public static function photo($r) {
        $name = trim(sanitize_text_field((string)$r->get_param('name')));
        $token = (string)$r->get_param('token');
        if (!$name || strlen($name)>200 || strlen($token)!==64 || !hash_equals(self::photo_token($name),$token)) return self::error('This reference photo request is not valid.',400);
        // When a name preference is requested, use the same exact-species
        // photo query to retrieve iNaturalist's preferred common name as well.
        $lang = self::language($r);
        $cache = $lang==='en' ? 'owpn_photo_v1_'.md5($name) : 'owpn_photo_v151_'.md5($lang.':'.$name);
        $saved = get_transient($cache);
        if (is_array($saved)) return $lang==='en' ? ['images'=>$saved] : $saved;
        if (!self::photo_rate()) return self::error('Photo lookup limit reached. Try again later.',429);
        // Use exact scientific name and research-grade observations. Never send the Pl@ntNet key to iNaturalist.
        $query = ['taxon_name'=>$name,'quality_grade'=>'research','photo_license'=>'cc-by,cc-by-sa,cc0','per_page'=>8,'photos'=>'true'];
        if ($lang!=='en') $query['locale']=self::inat_locale($lang);
        $url = 'https://api.inaturalist.org/v1/observations?'.http_build_query($query,'','&',PHP_QUERY_RFC3986);
        $response = wp_safe_remote_get($url,['timeout'=>12,'redirection'=>0,'sslverify'=>true,'limit_response_size'=>1048576,'headers'=>['Accept'=>'application/json']]);
        if (is_wp_error($response) || wp_remote_retrieve_response_code($response)!==200) return self::error('Reference photo service is temporarily unavailable.',502);
        $data = json_decode(wp_remote_retrieve_body($response),true);
        if (!is_array($data) || !isset($data['results']) || !is_array($data['results'])) return self::error('Reference photo service returned an unexpected response.',502);
        $images=[]; $seen=[]; $preferred='';
        foreach ($data['results'] as $obs) {
            if (!is_array($obs) || !isset($obs['taxon']['name']) || strcasecmp((string)$obs['taxon']['name'],$name)!==0 || ($obs['taxon']['iconic_taxon_name'] ?? '')!=='Plantae') continue;
            if ($lang!=='en' && !$preferred) $preferred=self::name_value($obs['taxon']['preferred_common_name'] ?? '');
            foreach ((array)($obs['photos'] ?? []) as $photo) {
                if (!is_array($photo)) continue;
                $id=absint($photo['id'] ?? 0);
                $license=self::license_label($photo['license_code'] ?? '');
                $credit=self::name_value($photo['attribution'] ?? '');
                $image=self::image_url($photo['url'] ?? '',['inaturalist-open-data.s3.amazonaws.com','inaturalist-open-data.s3.us-west-2.amazonaws.com','static.inaturalist.org']);
                if (!$id || !$license || !$credit || !$image || isset($seen[$id])) continue;
                // Known iNaturalist photo size variant; retain the original returned URL if not a square thumbnail.
                $medium=preg_replace('~/square\.(jpg|jpeg|png|webp)(\?|$)~i','/medium.$1$2',$image);
                $image=self::image_url($medium,['inaturalist-open-data.s3.amazonaws.com','inaturalist-open-data.s3.us-west-2.amazonaws.com','static.inaturalist.org']) ?: $image;
                $seen[$id]=true;
                $images[]=['url'=>$image,'source'=>'iNaturalist','credit'=>$credit,'license'=>$license,'link'=>'https://www.inaturalist.org/photos/'.$id,'organ'=>'','name'=>$name];
                if (count($images)>=3) break 2;
            }
        }
        // Cache licenses briefly so attribution and changed photo rights are refreshed.
        $out=['images'=>$images];
        if ($lang!=='en') {$out['preferredName']=$preferred; $out['namePreference']=$lang;}
        set_transient($cache,$lang==='en' ? $images : $out,$images ? 12*HOUR_IN_SECONDS : HOUR_IN_SECONDS);
        return $out;
    }
    public static function wiki($r) {
        $entries = json_decode((string)$r->get_param('entries'),true);
        if (!is_array($entries) || count($entries)>self::PAGE_SIZE) return self::error('Invalid Wikipedia lookup request.',400);
        $lang = self::language($r);
        $pending=[]; $out=[];
        foreach ($entries as $entry) {
            if (!is_array($entry)) continue;
            $name=trim(sanitize_text_field((string)($entry['name'] ?? '')));
            $token=(string)($entry['token'] ?? '');
            if (!$name || strlen($name)>200 || strpos($name,'|')!==false || strlen($token)!==64 || !hash_equals(self::photo_token($name),$token)) continue;
            if (isset($pending[$name]) || isset($out[$name])) continue;
            $cache='owpn_wiki_v151_'.md5($lang.':'.$name);
            $cached=get_transient($cache);
            if (is_array($cached)) $out[$name]=$cached;
            else $pending[$name]=$cache;
        }
        if ($pending) {
            // Independent, best-effort limits on uncached batches; no Pl@ntNet quota used.
            $bucket=floor(time()/60);
            $visitor='owpn_wr_'.substr(hash_hmac('sha256',(string)($_SERVER['REMOTE_ADDR'] ?? ''),wp_salt('auth')),0,24).'_'.$bucket;
            $global='owpn_wr_global_'.$bucket;
            $vn=(int)get_transient($visitor); $gn=(int)get_transient($global);
            if ($vn<12 && $gn<40) {
                set_transient($visitor,$vn+1,120); set_transient($global,$gn+1,120);
                $query=['action'=>'query','format'=>'json','formatversion'=>2,'redirects'=>1,'titles'=>implode('|',array_keys($pending)),'prop'=>'info|pageprops','inprop'=>'url','ppprop'=>'disambiguation'];
                if ($lang!=='en') {
                    $query['prop'].='|langlinks'; $query['lllang']=$lang; $query['llprop']='url'; $query['lllimit']=50;
                }
                // A single batch of public taxon names; no API key, photo, account or visitor ID.
                $response=wp_safe_remote_get('https://en.wikipedia.org/w/api.php?'.http_build_query($query,'','&',PHP_QUERY_RFC3986),[
                    'timeout'=>10,'redirection'=>0,'sslverify'=>true,'limit_response_size'=>524288,
                    'headers'=>['Accept'=>'application/json','User-Agent'=>'OrwebcraftPlantSearch/1.6.0-beta.1 ('.home_url('/').')']
                ]);
                if (!is_wp_error($response) && (int)wp_remote_retrieve_response_code($response)===200) {
                    $data=json_decode(wp_remote_retrieve_body($response),true);
                    if (is_array($data['query']['pages'] ?? null)) {
                        $map=[]; $pages=[];
                        foreach (['normalized','redirects'] as $type) {
                            foreach ((array)($data['query'][$type] ?? []) as $row) {
                                if (isset($row['from'],$row['to'])) $map[$row['from']]=$row['to'];
                            }
                        }
                        foreach ($data['query']['pages'] as $page) {
                            if (is_array($page) && isset($page['title'])) $pages[$page['title']]=$page;
                        }
                        foreach ($pending as $name=>$cache) {
                            $title=$name;
                            for ($i=0;$i<8 && isset($map[$title]) && $map[$title]!==$title;$i++) $title=$map[$title];
                            $page=$pages[$title] ?? [];
                            $item=['name'=>$name,'url'=>'','language'=>'','title'=>''];
                            if (isset($page['pageid']) && ($page['ns'] ?? -1)===0 && !isset($page['pageprops']['disambiguation'])) {
                                $url=self::image_url($page['fullurl'] ?? '',['en.wikipedia.org']);
                                if ($url) {
                                    $item['url']=$url; $item['language']='en'; $item['title']=self::name_value($page['title'] ?? '');
                                    if ($lang!=='en') {
                                        foreach ((array)($page['langlinks'] ?? []) as $translated) {
                                            if (($translated['lang'] ?? '')!==$lang) continue;
                                            $translated_url=self::image_url($translated['url'] ?? '',[$lang.'.wikipedia.org']);
                                            if ($translated_url) {
                                                $item['url']=$translated_url; $item['language']=$lang;
                                                $item['title']=self::name_value($translated['title'] ?? '');
                                                // Some API response formats omit the title but include the article URL.
                                                if (!$item['title']) {
                                                    $path=wp_parse_url($translated_url,PHP_URL_PATH);
                                                    if (is_string($path) && strpos($path,'/wiki/')===0) $item['title']=self::name_value(str_replace('_',' ',rawurldecode(substr($path,6))));
                                                }
                                                break;
                                            }
                                        }
                                    }
                                }
                            }
                            $out[$name]=$item;
                            set_transient($cache,$item,$item['url'] ? DAY_IN_SECONDS : HOUR_IN_SECONDS);
                        }
                    }
                }
            }
        }
        return ['items'=>array_values($out)];
    }
    private static function species($row, $project) {
        $s = isset($row['species']) && is_array($row['species']) ? $row['species'] : $row;
        $name = self::name_value($s['scientificNameWithoutAuthor'] ?? $s['scientificName'] ?? '');
        if ($name === '') return null;
        $full = self::name_value($s['scientificName'] ?? trim($name.' '.self::name_value($s['scientificNameAuthorship'] ?? '')));
        $names = [];
        foreach ((array)($s['commonNames'] ?? []) as $n) if (is_string($n)) $names[] = sanitize_text_field($n);
        $gbif = absint($row['gbif']['id'] ?? $s['gbifId'] ?? 0);
        $result = ['name'=>$name,'full'=>$full ?: $name,'names'=>array_slice($names,0,8),'genus'=>self::name_value($s['genus'] ?? ''),'family'=>self::name_value($s['family'] ?? ''),'plantnet'=>'https://identify.plantnet.org/'.rawurlencode($project).'/species/'.rawurlencode($full ?: $name).'/data','gbif'=>$gbif ? 'https://www.gbif.org/species/'.$gbif : ''];
        $result['images'] = self::plantnet_images($row['images'] ?? [],$name);
        $result['photoToken'] = self::photo_token($name);
        if (isset($row['score']) && is_numeric($row['score'])) $result['score'] = max(0,min(1,(float)$row['score']));
        return $result;
    }
    private static function page_size($r) {
        $size=absint($r->get_param('size'));
        return in_array($size,[20,50,100],true) ? $size : self::PAGE_SIZE;
    }
    public static function inaturalist($r) {
        $q=trim(sanitize_text_field((string)$r->get_param('q')));
        if (strlen($q)>160 || ($q!=='' && strlen($q)<2)) return self::error('Enter at least two characters, or leave blank to browse all plants.',400);
        $lang=self::language($r);
        $after=absint($r->get_param('after')); $size=self::page_size($r);
        $cache='owpn_inat_v150_'.md5(wp_json_encode([$q,$lang,$after,$size]));
        $saved=get_transient($cache); if (is_array($saved)) return $saved;
        if (!self::inat_rate('catalog')) return self::error('The iNaturalist lookup limit has been reached. Please try again later.',429);
        $query=['taxon_id'=>47126,'rank'=>'species','is_active'=>'true','order_by'=>'id','order'=>'asc','per_page'=>$size,'locale'=>self::inat_locale($lang)];
        if ($q!=='') $query['q']=$q;
        if ($after) $query['id_above']=$after;
        $response=wp_safe_remote_get('https://api.inaturalist.org/v1/taxa?'.http_build_query($query,'','&',PHP_QUERY_RFC3986),[
            'timeout'=>20,'redirection'=>0,'sslverify'=>true,'limit_response_size'=>2097152,
            'headers'=>['Accept'=>'application/json','User-Agent'=>'OrwebcraftPlantSearch/1.6.0-beta.1 ('.home_url('/').')']
        ]);
        if (is_wp_error($response)) return self::error('iNaturalist is temporarily unavailable.',502);
        $code=(int)wp_remote_retrieve_response_code($response);
        if ($code===429) return self::error('iNaturalist is currently rate-limiting requests. Try again later.',429);
        if ($code!==200) return self::error('iNaturalist could not load the plant catalog.',502);
        $data=json_decode(wp_remote_retrieve_body($response),true);
        if (!is_array($data['results'] ?? null)) return self::error('iNaturalist returned an unexpected response.',502);
        $items=[]; $last=$after;
        foreach ($data['results'] as $taxon) {
            if (!is_array($taxon)) continue;
            $id=absint($taxon['id'] ?? 0);
            if (!$id || $id<=$last) return self::error('iNaturalist returned an inconsistent catalog page. Please reset your search.',502);
            $last=$id;
            $name=self::name_value($taxon['name'] ?? '');
            if (($taxon['iconic_taxon_name'] ?? '')!=='Plantae' || ($taxon['rank'] ?? '')!=='species') {
                return self::error('iNaturalist did not apply the plant-only species filter. No unrelated taxa were shown.',502);
            }
            if (!$name || (isset($taxon['is_active']) && !$taxon['is_active'])) continue;
            $common=self::name_value($taxon['preferred_common_name'] ?? '');
            $photo=$taxon['default_photo'] ?? [];
            $images=[];
            if (is_array($photo)) {
                $pid=absint($photo['id'] ?? 0);
                $license=self::license_label($photo['license_code'] ?? '');
                $credit=self::name_value($photo['attribution'] ?? '');
                $hosts=['inaturalist-open-data.s3.amazonaws.com','inaturalist-open-data.s3.us-west-2.amazonaws.com','static.inaturalist.org'];
                $url=self::image_url($photo['medium_url'] ?? $photo['url'] ?? '',$hosts);
                if ($pid && $license && $credit && $url) {
                    $images[]=['url'=>$url,'source'=>'iNaturalist','credit'=>$credit,'license'=>$license,'link'=>'https://www.inaturalist.org/photos/'.$pid,'organ'=>'','name'=>$name];
                }
            }
            $item=['name'=>$name,'full'=>$name,'names'=>$common ? [$common] : [],'genus'=>explode(' ',$name)[0],'family'=>'','images'=>$images,'photoToken'=>self::photo_token($name),'inaturalist'=>'https://www.inaturalist.org/taxa/'.$id,'source'=>'iNaturalist','observations'=>absint($taxon['observations_count'] ?? 0)];
            $items[]=$item;
        }
        $total=isset($data['total_results']) && is_numeric($data['total_results']) ? absint($data['total_results']) : null;
        $out=['items'=>$items,'more'=>count($data['results'])>=$size && $last>$after && ($total===null || $total>count($data['results'])),'nextCursor'=>$last,'total'=>$total];
        set_transient($cache,$out,6*HOUR_IN_SECONDS);
        return $out;
    }
    // Independent quota: one atomic, fixed-window site counter and a best-effort visitor limit.
    private static function trefle_rate() {
        global $wpdb;
        $base = (int)floor(time()/60)*100;
        $visitor='owpn_tr_'.substr(hash_hmac('sha256',(string)($_SERVER['REMOTE_ADDR'] ?? ''),wp_salt('auth')),0,24).'_'.floor(time()/60);
        $n=(int)get_transient($visitor);
        if ($n >= 12) return false;
        $option='owpn_trefle_window';
        add_option($option,'0','',false);
        $updated=$wpdb->query($wpdb->prepare("UPDATE {$wpdb->options} SET option_value = CASE WHEN CAST(option_value AS UNSIGNED) < %d THEN %d ELSE CAST(option_value AS UNSIGNED)+1 END WHERE option_name = %s AND CAST(option_value AS UNSIGNED) < %d",$base,$base+1,$option,$base+45));
        wp_cache_delete($option,'options');
        if ($updated !== 1) return false;
        set_transient($visitor,$n+1,120);
        return true;
    }
    private static function trefle_request($path,$params) {
        $token=self::trefle_token();
        if ($token==='') return self::error('Trefle is not connected yet. The website administrator needs to save a Trefle API token in Settings > Plant Search.',503);
        if (!in_array($path,['plants','plants/search'],true)) return self::error('Invalid Trefle request.',400);
        if (!self::trefle_rate()) return self::error('The Trefle request limit has been reached. Please wait a minute.',429);
        $params['token']=$token;
        // Fixed HTTPS host, no redirects, no raw upstream errors or URLs in REST responses.
        $url=self::TREFLE_API.$path.'?'.http_build_query($params,'','&',PHP_QUERY_RFC3986);
        $response=wp_safe_remote_get($url,[
            'timeout'=>25,'redirection'=>0,'sslverify'=>true,'limit_response_size'=>2097152,
            'headers'=>['Accept'=>'application/json','User-Agent'=>'OrwebcraftPlantSearch/1.6.0-beta.1 ('.home_url('/').')']
        ]);
        if (is_wp_error($response)) return self::error('Trefle is temporarily unavailable. Please try again later.',502);
        $code=(int)wp_remote_retrieve_response_code($response);
        if ($code===401 || $code===403) return self::error('Trefle rejected the token. The website administrator should check the saved Trefle credential.',503);
        if ($code===429) return self::error('Trefle is rate-limiting requests. Please wait and retry.',429);
        if ($code!==200) return self::error('Trefle could not load this request. Please try a narrower plant-name search or try again later.',502);
        $data=json_decode(wp_remote_retrieve_body($response),true);
        if (!is_array($data['data'] ?? null)) return self::error('Trefle returned an unexpected catalog response.',502);
        return $data;
    }
    public static function trefle($r) {
        if (self::trefle_token()==='') return self::error('Trefle is not connected yet. The website administrator needs to save a Trefle API token in Settings > Plant Search.',503);
        $q=trim(sanitize_text_field((string)$r->get_param('q')));
        if (strlen($q)>160 || ($q!=='' && strlen($q)<2)) return self::error('Enter at least two characters, or leave blank to browse Trefle plants.',400);
        $size=self::page_size($r); $page=max(1,absint($r->get_param('page'))); $max_page=(int)floor(self::TREFLE_CAP/$size);
        if ($page>$max_page) return self::error('Trefle limits deep pagination to 50,000 records per query. Search for a scientific or common name to explore further.',400);
        $cache='owpn_trefle_v140_'.md5(wp_json_encode([$q,$page,$size]));
        $saved=get_transient($cache); if (is_array($saved)) return $saved;
        $params=['page'=>$page,'per_page'=>$size];
        if ($q!=='') $params['q']=$q;
        $data=self::trefle_request($q===''?'plants':'plants/search',$params);
        if (is_wp_error($data)) return $data;
        $rows=$data['data']; $meta=is_array($data['meta'] ?? null) ? $data['meta'] : [];
        if ((isset($meta['per_page']) && absint($meta['per_page'])!==$size) || count($rows)>$size) return self::error('Trefle returned an inconsistent page size; no results were skipped.',502);
        $total=isset($meta['total']) && is_numeric($meta['total']) ? absint($meta['total']) : null;
        $links=is_array($data['links'] ?? null) ? $data['links'] : [];
        $next=is_string($links['next'] ?? null) && $links['next']!=='';
        if ($next && count($rows)!==$size) return self::error('Trefle returned an incomplete page. Please retry with a smaller batch.',502);
        $items=[];
        foreach ($rows as $row) {
            if (!is_array($row)) continue;
            $id=absint($row['id'] ?? 0); $name=self::name_value($row['scientific_name'] ?? '');
            $slug=self::name_value($row['slug'] ?? '');
            if (!$id || !$name || !$slug || !preg_match('/^[a-zA-Z0-9-]{1,220}$/D',$slug)) continue;
            $author=self::name_value($row['author'] ?? ''); $common=self::name_value($row['common_name'] ?? '');
            // Collection image URLs do not establish reuse rights; retain licensed iNaturalist photo lookup.
            $items[]=['name'=>$name,'full'=>trim($name.' '.$author),'names'=>$common?[$common]:[],
                'genus'=>self::name_value($row['genus'] ?? ''),'family'=>self::name_value($row['family'] ?? ''),
                'trefle'=>'https://trefle.io/explore/species/'.rawurlencode($slug),'trefleId'=>$id,
                'source'=>'Trefle','images'=>[],'photoToken'=>self::photo_token($name)];
        }
        if ($rows && !$items) return self::error('Trefle returned no valid species records. Please retry.',502);
        $more=$next && $page<$max_page;
        $limited=!$more && $page >= $max_page && ($total===null || $total>self::TREFLE_CAP);
        $out=['items'=>$items,'total'=>$total,'more'=>$more,'limited'=>$limited];
        set_transient($cache,$out,6*HOUR_IN_SECONDS);
        return $out;
    }
    public static function search($r) {
        $ok=self::ready(); if (is_wp_error($ok)) return $ok;
        $q=trim(sanitize_text_field((string)$r->get_param('q')));
        if (strlen($q)>160 || ($q!=='' && strlen($q)<2)) return self::error('Enter at least two characters, or leave blank to browse all plants.',400);
        $requested=self::language($r); $lang=self::plantnet_language($requested);
        $language_info=['nameLanguage'=>$lang,'languageFallback'=>$requested!=='en' && $lang==='en'];
        $all=$r->get_param('project')==='all';
        $project=$all ? 'k-world-flora' : self::project($r,$lang);
        if (is_wp_error($project)) return $project;
        $page=max(1,min(100000,absint($r->get_param('page')))); $size=self::page_size($r);
        $cache='owpn_species_v131_'.md5(wp_json_encode([$q,$lang,$all ? 'all' : $project,$page,$size]));
        $saved=get_transient($cache); if (is_array($saved)) return array_merge($saved,$language_info);
        $params=['lang'=>$lang,'page'=>$page,'pageSize'=>$size];
        if ($q!=='') $params['prefix']=$q;
        $rows=self::request($all ? 'species' : 'projects/'.rawurlencode($project).'/species',$params);
        if (is_wp_error($rows)) return $rows;
        $items=[];
        foreach ($rows as $row) if (is_array($row)) {
            $item=self::species($row,$project);
            if ($item) {$item['source']='Pl@ntNet'; $items[]=$item;}
        }
        $out=['items'=>$items,'more'=>count($rows)>=$size && $page<100000];
        set_transient($cache,$out,6*HOUR_IN_SECONDS);
        return array_merge($out,$language_info);
    }
    public static function identify($r) {
        $s = self::settings();
        if (!$s['photos']) return self::error('Photo identification is disabled.',403);
        $ok = self::ready(); if (is_wp_error($ok)) return $ok;
        if ($r->get_param('consent') !== 'yes') return self::error('Please consent to sending the photo to Pl@ntNet.',400);
        $files = $r->get_file_params();
        $file = $files['photo'] ?? null;
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK || empty($file['tmp_name']) || !is_string($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) return self::error('Upload one valid JPG or PNG image.',400);
        $size = filesize($file['tmp_name']);
        if (!$size || $size>5*1024*1024) return self::error('Photos must be smaller than 5 MB.',400);
        $info = @getimagesize($file['tmp_name']);
        if (!$info || !in_array($info[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG],true) || $info[0]*$info[1]>25000000) return self::error('Use a JPG or PNG photo of up to 25 megapixels.',400);
        $requested=self::language($r); $lang=self::plantnet_language($requested);
        $project = self::project($r,$lang); if (is_wp_error($project)) return $project;
        $organ = sanitize_key((string)$r->get_param('organ'));
        if (!in_array($organ,['auto','leaf','flower','fruit','bark'],true)) $organ='auto';
        $mime = $info[2]===IMAGETYPE_JPEG ? 'image/jpeg' : 'image/png';
        $ext = $info[2]===IMAGETYPE_JPEG ? 'jpg' : 'png';
        $bytes = file_get_contents($file['tmp_name']);
        if ($bytes===false) return self::error('Could not read the upload.',400);
        $boundary = 'owpn'.wp_generate_password(40,false,false);
        $body = "--$boundary\r\nContent-Disposition: form-data; name=\"organs\"\r\n\r\n$organ\r\n--$boundary\r\nContent-Disposition: form-data; name=\"images\"; filename=\"plant.$ext\"\r\nContent-Type: $mime\r\n\r\n".$bytes."\r\n--$boundary--\r\n";
        $data = self::request('identify/'.rawurlencode($project),['lang'=>$lang,'nb-results'=>8,'include-related-images'=>'true'],$body,'multipart/form-data; boundary='.$boundary);
        if (is_wp_error($data)) return $data;
        $items = [];
        foreach ((array)($data['results'] ?? []) as $row) if (is_array($row)) {
            $item = self::species($row,$project);
            if ($item) $items[] = $item;
        }
        return ['items'=>$items,'more'=>false,'nameLanguage'=>$lang,'languageFallback'=>$requested!=='en' && $lang==='en'];
    }
    public static function shortcode() {
        $s = self::settings();
        $id = wp_unique_id('owpn-');
        wp_enqueue_style('owpn-ui',plugins_url('plant-search-1.6.0-beta.1.css',__FILE__),[],'1.6.0-beta.1');
        wp_enqueue_script('owpn-language-core',plugins_url('language-core/language-core-1.6.0-beta.1.js',__FILE__),[],'1.6.0-beta.1',true);
        wp_enqueue_script('owpn-ui',plugins_url('plant-search-1.6.0-beta.1.js',__FILE__),['owpn-language-core'],'1.6.0-beta.1',true);
        ob_start(); ?>
        <section class="owpn" data-endpoint="<?php echo esc_url(rest_url('owpn/v1/')); ?>" data-nonce="<?php echo esc_attr(is_user_logged_in() ? wp_create_nonce('wp_rest') : ''); ?>">
          <header class="owpn-head"><div class="owpn-brand">ORWEBCRAFT · ECOLOGY</div><h2>Explore the plant kingdom</h2><p>Browse iNaturalist, Pl@ntNet and Trefle plant databases, or identify a plant from a photograph.</p></header>
          <div class="owpn-body">
          <?php if (!$s['public'] && !is_user_logged_in()): ?>
            <p class="owpn-note"><?php echo !self::key() ? 'The embedded search is awaiting API configuration.' : 'Sign in to use the embedded search.'; ?> You can still <a href="https://identify.plantnet.org/" target="_blank" rel="noopener noreferrer">open Pl@ntNet directly</a>.</p>
          <?php else: ?>
            <div class="owpn-options"><label>Plant database<select data-role="source"><option value="inaturalist">iNaturalist — all plants</option><option value="plantnet">Pl@ntNet</option><option value="trefle">Trefle<?php echo self::trefle_token() ? '' : ' (setup required)'; ?></option></select></label><label>Pl@ntNet flora<select data-role="project"><option value="all">All Pl@ntNet projects</option><option value="k-world-flora">World flora</option></select></label><label>Plant names and Wikipedia<select data-role="lang"><option value="auto" selected>Browser language (automatic)</option><?php foreach (self::LANGUAGES as $code=>$label): ?><option value="<?php echo esc_attr($code); ?>"><?php echo esc_html($label); ?></option><?php endforeach; ?></select></label></div>
            <div class="owpn-browse-options"><label>Plants per batch<select data-role="size"><option value="20">20 plants</option><option value="50" selected>50 plants</option><option value="100">100 plants</option></select></label><label class="owpn-auto-label"><input type="checkbox" data-role="auto" checked> Automatically load more as you scroll</label></div>
            <form data-role="search"><label for="<?php echo esc_attr($id); ?>">Plant name or genus</label><div class="owpn-searchline"><input id="<?php echo esc_attr($id); ?>" name="q" placeholder="e.g. olive or Olea europaea (blank = all plants)" maxlength="80"><button type="submit">Search plants</button><button type="button" data-role="browse" class="owpn-secondary">Browse all plants</button></div><small data-role="search-help">Browse all active iNaturalist plant species or search by common or scientific name.</small></form>
            <?php if ($s['photos'] && self::key()): ?><details class="owpn-photo"><summary>Identify a plant from a photo</summary><form data-role="identify"><label>Plant photo (JPG / PNG, max 5 MB)<input type="file" name="photo" accept="image/jpeg,image/png" required></label><label>Plant part<select name="organ"><option value="auto">Detect automatically</option><option value="flower">Flower</option><option value="leaf">Leaf</option><option value="fruit">Fruit</option><option value="bark">Bark</option></select></label><label class="owpn-consent"><input type="checkbox" name="consent" value="yes" required> I agree to send this photo to Pl@ntNet for identification. Avoid personal photos and location metadata.</label><button type="submit">Identify plant</button></form><small>Predictions are not confirmation of species or edibility.</small></details><?php endif; ?>
            <div data-role="status" role="status" aria-live="polite"></div><div data-role="results" class="owpn-results"></div><div class="owpn-pagination" data-role="pagination" hidden><div data-role="progress" class="owpn-progress" aria-live="polite"></div><button type="button" data-role="more" hidden>Load more plants</button></div>
          <?php endif; ?>
          <footer>Powered by <a href="https://my.plantnet.org/" target="_blank" rel="noopener noreferrer">Pl@ntNet</a> · <a href="https://identify.plantnet.org/" target="_blank" rel="noopener noreferrer">Explore Pl@ntNet</a> · <a href="https://www.inaturalist.org/taxa/47126-Plantae" target="_blank" rel="noopener noreferrer">Explore iNaturalist plants</a> · <a href="https://trefle.io/" target="_blank" rel="noopener noreferrer">Explore Trefle</a></footer>
          </div>
        </section>
        <?php return ob_get_clean();
    }
}
OW_Plant_Search::boot();








