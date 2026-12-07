<?php
/**
 * CoolConsent - Bannière cookies et consentement pour PrestaShop
 *
 * @author    ZM40 — Nicolas Michaud (Magic Garden)
 * @copyright 2026 Nicolas Michaud — ZM40 / Magic Garden
 * @license   https://opensource.org/licenses/OSL-3.0 Open Software License version 3.0
 *
 * This source file is subject to the Open Software License (OSL 3.0)
 * that is bundled with this package in the file LICENSE.
 * It is also available through the world-wide-web at this URL:
 * https://opensource.org/licenses/OSL-3.0
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/lib/zm40/Zm40Common.php';
require_once __DIR__ . '/classes/CoolConsentCatalog.php';
require_once __DIR__ . '/classes/CoolConsentRewriter.php';

class CoolConsent extends Module
{
    const TAC_VERSION = '1.38.0';
    const CATEGORIES = ['necessary', 'consentmode', 'analytics', 'ads', 'social', 'media', 'support'];

    /** Réglages simples : clé => valeur par défaut. */
    const SETTINGS = [
        'COOLCONSENT_ENABLED' => 1,
        'COOLCONSENT_PLACEMENT' => 'popup',
        'COOLCONSENT_COLOR' => '#111827',
        'COOLCONSENT_CMS' => 0,
        'COOLCONSENT_MONTHS' => 6,
        'COOLCONSENT_ICON' => 1,
        'COOLCONSENT_GCM' => 1,
        'COOLCONSENT_KEEP' => 6,
    ];

    /** Plafond de choix enregistrés par jour et par boutique (garde-fou contre un envoi en masse). */
    const DAILY_CAP = 200000;

    public function __construct()
    {
        $this->name = 'coolconsent';
        $this->tab = 'front_office_features';
        $this->version = '1.0.3';
        $this->author = 'ZM40';
        $this->need_instance = 0;
        $this->bootstrap = true;
        $this->ps_versions_compliancy = ['min' => '1.7.6.0', 'max' => _PS_VERSION_];

        parent::__construct();

        $this->displayName = 'CoolConsent';
        $this->description = $this->l('Bannière cookies conforme aux règles de la CNIL : les scripts des autres modules attendent l\'accord du visiteur, Google Consent Mode v2 inclus, preuves du consentement conservées.');
    }

    // -- Installation -----------------------------------------------------------------------

    public function install()
    {
        if (!parent::install() || !$this->registerHook('actionOutputHTMLBefore') || !$this->installDb()) {
            return false;
        }
        foreach (self::SETTINGS as $key => $value) {
            Configuration::updateValue($key, $value);
        }
        $titles = $messages = [];
        foreach (Language::getLanguages(false) as $lang) {
            $texts = self::defaultTexts($lang['iso_code']);
            $titles[$lang['id_lang']] = $texts[0];
            $messages[$lang['id_lang']] = $texts[1];
        }
        Configuration::updateValue('COOLCONSENT_TITLE', $titles);
        Configuration::updateValue('COOLCONSENT_MESSAGE', $messages);
        Configuration::updateValue('COOLCONSENT_SERVICES', json_encode(['override' => [], 'custom' => []]));
        Configuration::updateValue('COOLCONSENT_SEEN', json_encode(['hosts' => [], 'inline' => []]));
        Configuration::updateValue('ZM40_NET_ENABLED', 1);
        $this->refreshDeclared();
        // Les clés multilingues toutes neuves ne sont pas relues par Configuration::get() dans la même requête
        Configuration::loadConfiguration();
        $this->ensureVersion();

        return true;
    }

    public function uninstall()
    {
        $keys = array_merge(array_keys(self::SETTINGS), [
            'COOLCONSENT_TITLE', 'COOLCONSENT_MESSAGE', 'COOLCONSENT_SERVICES', 'COOLCONSENT_SEEN', 'COOLCONSENT_DECLARED',
            'COOLCONSENT_VERSION', 'COOLCONSENT_PURGED', 'ZM40_LASTCHECK_COOLCONSENT', 'ZM40_LATEST_COOLCONSENT',
        ]);
        foreach ($keys as $key) {
            Configuration::deleteByName($key);
        }
        foreach (['choice', 'stat', 'version'] as $table) {
            Db::getInstance()->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . 'coolconsent_' . $table . '`');
        }

        return parent::uninstall();
    }

    private function installDb()
    {
        $engine = _MYSQL_ENGINE_;
        $p = _DB_PREFIX_;
        $queries = [
            "CREATE TABLE IF NOT EXISTS `{$p}coolconsent_choice` (
                `id_shop` INT UNSIGNED NOT NULL,
                `uid` CHAR(32) NOT NULL,
                `id_version` INT UNSIGNED NOT NULL,
                `allowed` VARCHAR(1000) NOT NULL DEFAULT '',
                `date_add` DATETIME NOT NULL,
                `date_upd` DATETIME NOT NULL,
                PRIMARY KEY (`id_shop`, `uid`),
                KEY `date_upd` (`date_upd`)
            ) ENGINE={$engine} DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS `{$p}coolconsent_stat` (
                `id_shop` INT UNSIGNED NOT NULL,
                `day` DATE NOT NULL,
                `accept_all` INT UNSIGNED NOT NULL DEFAULT 0,
                `deny_all` INT UNSIGNED NOT NULL DEFAULT 0,
                `partial` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id_shop`, `day`)
            ) ENGINE={$engine} DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS `{$p}coolconsent_version` (
                `id_version` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_shop` INT UNSIGNED NOT NULL,
                `date_add` DATETIME NOT NULL,
                `author` VARCHAR(128) NOT NULL DEFAULT '',
                `hash` CHAR(64) NOT NULL,
                `changes` TEXT NOT NULL,
                `config` MEDIUMTEXT NOT NULL,
                PRIMARY KEY (`id_version`),
                KEY `id_shop` (`id_shop`)
            ) ENGINE={$engine} DEFAULT CHARSET=utf8mb4",
        ];
        foreach ($queries as $sql) {
            if (!Db::getInstance()->execute($sql)) {
                return false;
            }
        }

        return true;
    }

    /** Titre et message proposés à l'installation ; vides hors FR/EN (la bannière prend alors le texte traduit de tarteaucitron). */
    public static function defaultTexts($iso)
    {
        if (in_array($iso, ['fr', 'qc'], true)) {
            return ['Vos choix sur les cookies', 'Nous utilisons des cookies pour mesurer l\'audience et, si vous l\'acceptez, pour vous montrer des publicités adaptées. Vous pouvez changer d\'avis à tout moment depuis l\'icône en bas de page.'];
        }
        if (in_array($iso, ['en', 'gb'], true)) {
            return ['Your cookie choices', 'We use cookies to measure our audience and, if you agree, to show you relevant ads. You can change your mind at any time from the icon at the bottom of the page.'];
        }

        return ['', ''];
    }

    // -- Vitrine ----------------------------------------------------------------------------

    public function hookActionOutputHTMLBefore($params)
    {
        if (!isset($params['html']) || !is_string($params['html'])) {
            return;
        }
        $rules = $this->rules();
        $seen = $this->seen();
        list($html, $found) = CoolConsentRewriter::rewrite($params['html'], $rules, $this->shopHosts());
        $this->noteSeen($found, $rules, $seen);
        $services = $this->bannerServices($rules, $seen, $found);
        // Aucun service soumis au consentement sur la boutique : pas de bannière qui demanderait un choix
        // inexistant, ni icône, ni fichiers. Elle apparaît d'elle-même dès qu'un service est relevé.
        $params['html'] = $services ? CoolConsentRewriter::insertHead($html, $this->headBlock($services)) : $html;
    }

    /**
     * Règles de reconnaissance : catalogue (avec les catégories choisies par le marchand),
     * domaines classés à la main, services déclarés par les modules.
     */
    public function rules()
    {
        $conf = $this->servicesConf();
        $rules = [];
        foreach (CoolConsentCatalog::services() as $key => $s) {
            if (isset($conf['override'][$key])) {
                $s['category'] = $conf['override'][$key];
            }
            $rules[$key] = $s;
        }
        foreach ($conf['custom'] as $key => $c) {
            $rules[$key] = ['name' => $c['name'], 'category' => $c['category'], 'policy' => '', 'patterns' => [preg_quote($c['host'], '#')], 'custom' => true];
        }
        foreach ($this->declared() as $key => $d) {
            if (isset($conf['override'][$key])) {
                $d['category'] = $conf['override'][$key];
            }
            $rules[$key] = $d;
        }

        return $rules;
    }

    /** Services affichés dans la bannière : ceux déjà vus sur la boutique, ceux de la page, ceux des modules. */
    public function bannerServices(array $rules, array $seen, array $found = ['hosts' => [], 'inline' => []])
    {
        $keys = array_keys($seen['inline']);
        foreach ($seen['hosts'] as $h) {
            $keys = array_merge($keys, $h['services']);
        }
        foreach ($found['hosts'] as $h) {
            $keys = array_merge($keys, $h['services']);
        }
        $keys = array_merge($keys, $found['inline'], array_keys($this->declared()));
        foreach ($rules as $key => $rule) {
            if (!empty($rule['custom'])) {
                $keys[] = $key;
            }
        }
        foreach ($keys as $key) {
            if (isset($rules[$key]['adds'])) {
                $keys = array_merge($keys, $rules[$key]['adds']);
            }
        }
        $out = [];
        foreach (array_unique($keys) as $key) {
            if (isset($rules[$key]) && CoolConsentCatalog::isBlocking($rules[$key]['category'])) {
                $out[$key] = $rules[$key];
            }
        }
        ksort($out);

        return $out;
    }

    /** Bloc inséré en tête de page : Consent Mode par défaut, réglages, bannière. */
    private function headBlock(array $services)
    {
        $lang = $this->context->language;
        $iso = self::tacLanguage($lang->iso_code);
        $flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
        $gcm = (bool) Configuration::get('COOLCONSENT_GCM');
        $months = max(1, min(12, (int) Configuration::get('COOLCONSENT_MONTHS')));

        $list = $signals = [];
        foreach ($services as $key => $s) {
            $list[] = ['k' => $key, 'n' => $s['name'], 't' => CoolConsentCatalog::tacType($s['category']),
                'u' => isset($s['policy']) ? (string) $s['policy'] : '', 'g' => isset($s['gcm']) ? $s['gcm'] : []];
            if (!empty($s['cookies'])) {
                $list[count($list) - 1]['c'] = array_values($s['cookies']);
            }
            if (!empty($s['gcm'])) {
                $signals[$key] = $s['gcm'];
            }
        }

        $idCms = (int) Configuration::get('COOLCONSENT_CMS');
        $privacy = '';
        if ($idCms) {
            $cms = new CMS($idCms, (int) $lang->id);
            if (Validate::isLoadedObject($cms)) {
                $privacy = $this->context->link->getCMSLink($cms, null, null, (int) $lang->id);
            }
        }

        $custom = self::frontCategoryTexts($lang->iso_code);
        $title = (string) Configuration::get('COOLCONSENT_TITLE', (int) $lang->id);
        $message = (string) Configuration::get('COOLCONSENT_MESSAGE', (int) $lang->id);
        $custom['middleBarHead'] = $title;
        if ($message !== '') {
            $custom['alertBigPrivacy'] = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
        }
        $strings = self::frontStrings($lang->iso_code);

        $config = [
            'services' => $list,
            'orientation' => in_array(Configuration::get('COOLCONSENT_PLACEMENT'), ['popup', 'bottom', 'middle'], true) ? Configuration::get('COOLCONSENT_PLACEMENT') : 'popup',
            'icon' => (bool) Configuration::get('COOLCONSENT_ICON'),
            'privacyUrl' => $privacy,
            'gcm' => $gcm,
            'banner' => (bool) Configuration::get('COOLCONSENT_ENABLED'),
            'endpoint' => $this->context->link->getModuleLink($this->name, 'consent', [], true),
            'version' => (int) Configuration::get('COOLCONSENT_VERSION'),
            'days' => $months * 30,
            'text' => $strings,
        ];

        $js = 'window.dataLayer=window.dataLayer||[];';
        if ($gcm) {
            // Consent Mode avant tout autre script : refus par défaut, puis le choix déjà enregistré
            $js .= 'window.gtag=window.gtag||function(){dataLayer.push(arguments);};'
                . "gtag('consent','default',{ad_storage:'denied',ad_user_data:'denied',ad_personalization:'denied',analytics_storage:'denied',wait_for_update:500});"
                . "gtag('set','ads_data_redaction',true);"
                . '(function(g){var c=(document.cookie.match(/(?:^|;\s*)coolconsent=([^;]*)/)||[])[1]||"",u={},n=0,k,i;'
                . 'for(k in g){if(c.indexOf("!"+k+"=true")>-1){for(i=0;i<g[k].length;i++){u[g[k][i]]="granted";n++;}}}'
                . "if(n){gtag('consent','update',u);}})(" . json_encode((object) $signals, $flags) . ');';
        }
        $js .= 'var tarteaucitronForceLanguage=' . json_encode($iso) . ',tarteaucitronForceExpire=' . ($months * 30)
            . ',tarteaucitronExpireInDay=true,tarteaucitronCustomText=' . json_encode($custom, $flags) . ';'
            . 'window.CoolConsentConfig=' . json_encode($config, $flags) . ';';

        $base = $this->_path . 'views/';
        $v = '?v=' . $this->version;
        $color = preg_match('/^#[0-9a-fA-F]{6}$/', (string) Configuration::get('COOLCONSENT_COLOR')) ? Configuration::get('COOLCONSENT_COLOR') : '#111827';

        return '<script data-cc-skip>' . $js . "</script>\n"
            . '<link rel="stylesheet" href="' . $base . 'lib/tarteaucitron/css/tarteaucitron.min.css?v=' . self::TAC_VERSION . "\">\n"
            . '<link rel="stylesheet" href="' . $base . 'css/coolconsent.css' . $v . "\">\n"
            . '<style>:root{--cc-btn:' . $color . "}</style>\n"
            . '<script defer data-cc-skip src="' . $base . 'lib/tarteaucitron/tarteaucitron.min.js?v=' . self::TAC_VERSION . "\"></script>\n"
            . '<script defer data-cc-skip src="' . $base . 'lib/tarteaucitron/lang/tarteaucitron.' . $iso . '.min.js?v=' . self::TAC_VERSION . "\"></script>\n"
            . '<script defer data-cc-skip src="' . $base . 'js/coolconsent.js' . $v . "\"></script>\n";
    }

    /** Code de langue tarteaucitron pour un code PrestaShop (anglais à défaut). */
    public static function tacLanguage($iso)
    {
        $iso = strtolower((string) $iso);
        $map = ['gb' => 'en', 'qc' => 'fr', 'br' => 'pt', 'mx' => 'es', 'ag' => 'es', 'cb' => 'es', 'pe' => 'es', 've' => 'es', 'cl' => 'es', 'vn' => 'vi', 'tw' => 'zh', 'gr' => 'el'];
        if (isset($map[$iso])) {
            $iso = $map[$iso];
        }

        return is_file(__DIR__ . '/views/lib/tarteaucitron/lang/tarteaucitron.' . $iso . '.min.js') ? $iso : 'en';
    }

    /** Titres des catégories adaptés à une boutique (ceux de tarteaucitron visent les sites éditoriaux). */
    private static function frontCategoryTexts($iso)
    {
        $iso = self::tacLanguage($iso);
        if ($iso === 'fr') {
            return [
                'analytic' => ['title' => 'Mesure d\'audience', 'details' => 'Savoir quelles pages sont consultées, pour améliorer la boutique.'],
                'ads' => ['title' => 'Publicité', 'details' => 'Vous montrer nos produits sur d\'autres sites et mesurer nos campagnes.'],
                'social' => ['title' => 'Réseaux sociaux', 'details' => 'Partager une page et afficher les contenus des réseaux sociaux.'],
                'video' => ['title' => 'Vidéos et cartes', 'details' => 'Lire les vidéos intégrées et afficher les cartes.'],
                'support' => ['title' => 'Assistance et chat', 'details' => 'Discuter avec nous depuis la boutique.'],
            ];
        }
        if ($iso === 'en') {
            return [
                'analytic' => ['title' => 'Audience measurement', 'details' => 'Know which pages are viewed, to improve the shop.'],
                'ads' => ['title' => 'Advertising', 'details' => 'Show you our products on other sites and measure our campaigns.'],
                'social' => ['title' => 'Social networks', 'details' => 'Share a page and display social network content.'],
                'video' => ['title' => 'Videos and maps', 'details' => 'Play embedded videos and display maps.'],
                'support' => ['title' => 'Help and chat', 'details' => 'Chat with us from the shop.'],
            ];
        }

        return [];
    }

    /** Textes propres à CoolConsent sur la vitrine (refus discret, aperçu des contenus bloqués). */
    private static function frontStrings($iso)
    {
        $all = [
            'fr' => ['Continuer sans accepter', '%s dépose des cookies : ce contenu ne s\'affiche qu\'avec votre accord.', 'Autoriser et afficher'],
            'en' => ['Continue without accepting', '%s sets cookies: this content is only shown with your consent.', 'Allow and show'],
            'de' => ['Weiter ohne Zustimmung', '%s setzt Cookies: Dieser Inhalt wird nur mit Ihrer Zustimmung angezeigt.', 'Erlauben und anzeigen'],
            'es' => ['Continuar sin aceptar', '%s instala cookies: este contenido solo se muestra con su consentimiento.', 'Permitir y mostrar'],
            'it' => ['Continua senza accettare', '%s installa cookie: questo contenuto viene mostrato solo con il tuo consenso.', 'Consenti e mostra'],
            'nl' => ['Doorgaan zonder te accepteren', '%s plaatst cookies: deze inhoud wordt alleen met uw toestemming getoond.', 'Toestaan en tonen'],
            'pt' => ['Continuar sem aceitar', '%s instala cookies: este conteúdo só é mostrado com o seu consentimento.', 'Permitir e mostrar'],
        ];
        $iso = self::tacLanguage($iso);
        $t = isset($all[$iso]) ? $all[$iso] : $all['en'];

        return ['close' => $t[0], 'frame' => $t[1], 'allow' => $t[2]];
    }

    /** Domaines de la boutique : leurs scripts ne sont jamais relevés comme tiers. */
    private function shopHosts()
    {
        $hosts = [Tools::getShopDomain(false), Tools::getShopDomainSsl(false)];
        foreach (['PS_MEDIA_SERVER_1', 'PS_MEDIA_SERVER_2', 'PS_MEDIA_SERVER_3'] as $key) {
            $hosts[] = (string) Configuration::get($key);
        }
        $out = [];
        foreach ($hosts as $h) {
            $h = strtolower(preg_replace('/:\d+$/', '', trim($h)));
            if ($h !== '') {
                $out[] = $h;
            }
        }

        return array_values(array_unique($out));
    }

    /**
     * Garde la trace des domaines tiers vus sur la vitrine. Écrit seulement quand quelque chose
     * change ou une fois par jour et par domaine : pas d'écriture à chaque page vue.
     */
    private function noteSeen(array $found, array $rules, array $seen)
    {
        $before = $seen;
        $now = time();
        $dirty = false;
        foreach ($found['hosts'] as $host => $f) {
            $old = isset($seen['hosts'][$host]) ? $seen['hosts'][$host] : null;
            $services = $f['services'];
            if ($old && !$services && !empty($old['services'])) {
                $services = $old['services']; // classé à la main : on garde le classement
            }
            if (!$old || $old['last'] < $now - 86400 || $old['services'] !== $services) {
                $seen['hosts'][$host] = ['kind' => $f['kind'], 'services' => $services, 'last' => $now];
                $dirty = true;
            }
        }
        foreach ($found['inline'] as $key) {
            if (!isset($seen['inline'][$key]) || $seen['inline'][$key] < $now - 86400) {
                $seen['inline'][$key] = $now;
                $dirty = true;
            }
            // Branché ou non : la dernière page vue fait foi (le module peut changer de mode)
            $linked = in_array($key, $found['linked'], true);
            if ($linked !== isset($seen['linked'][$key])) {
                if ($linked) {
                    $seen['linked'][$key] = $now;
                } else {
                    unset($seen['linked'][$key]);
                }
                $dirty = true;
            }
        }
        if (!$dirty) {
            return;
        }
        // ponytail: 200 domaines au plus, les plus anciens sortent ; largement assez pour une boutique
        if (count($seen['hosts']) > 200) {
            uasort($seen['hosts'], function ($a, $b) {
                return $b['last'] - $a['last'];
            });
            $seen['hosts'] = array_slice($seen['hosts'], 0, 200, true);
        }
        Configuration::updateValue('COOLCONSENT_SEEN', json_encode($seen));
        if (array_keys($this->bannerServices($rules, $seen)) !== array_keys($this->bannerServices($rules, $before))) {
            $this->ensureVersion($this->l('Détection automatique'));
        }
    }

    public function seen()
    {
        $seen = json_decode((string) Configuration::get('COOLCONSENT_SEEN'), true);
        if (!is_array($seen) || !isset($seen['hosts'], $seen['inline'])) {
            $seen = ['hosts' => [], 'inline' => []];
        }
        if (!isset($seen['linked']) || !is_array($seen['linked'])) {
            $seen['linked'] = [];
        }

        return $seen;
    }

    private function servicesConf()
    {
        $conf = json_decode((string) Configuration::get('COOLCONSENT_SERVICES'), true);
        if (!is_array($conf)) {
            $conf = [];
        }

        return ['override' => isset($conf['override']) ? (array) $conf['override'] : [], 'custom' => isset($conf['custom']) ? (array) $conf['custom'] : []];
    }

    private function declared()
    {
        $declared = json_decode((string) Configuration::get('COOLCONSENT_DECLARED'), true);

        return is_array($declared) ? $declared : [];
    }

    /**
     * Services déclarés par les autres modules via le hook actionCoolConsentRegisterServices.
     * Lu à l'installation et à chaque ouverture de la configuration, jamais sur la vitrine.
     */
    private function refreshDeclared()
    {
        $declared = [];
        $answers = Hook::exec('actionCoolConsentRegisterServices', [], null, true);
        foreach (is_array($answers) ? $answers : [] as $module => $list) {
            foreach (is_array($list) ? $list : [] as $s) {
                if (!is_array($s) || !isset($s['key'], $s['name'], $s['category'])
                    || !preg_match('/^[a-z0-9_]{1,64}$/', (string) $s['key']) || isset(CoolConsentCatalog::services()[$s['key']])
                    || !in_array($s['category'], self::CATEGORIES, true) || trim((string) $s['name']) === '') {
                    continue;
                }
                $policy = isset($s['policy_url']) && preg_match('#^https?://#', (string) $s['policy_url']) ? substr((string) $s['policy_url'], 0, 255) : '';
                $patterns = [];
                foreach (isset($s['patterns']) && is_array($s['patterns']) ? $s['patterns'] : [] as $p) {
                    if (is_string($p) && $p !== '' && strlen($p) <= 200 && @preg_match('#' . str_replace('#', '\#', $p) . '#i', '') !== false) {
                        $patterns[] = $p;
                    }
                }
                $cookies = [];
                foreach (isset($s['cookies']) && is_array($s['cookies']) ? $s['cookies'] : [] as $c) {
                    if (is_string($c) && preg_match('/^[A-Za-z0-9_.\-]{2,64}\*?$/', $c)) {
                        $cookies[] = $c;
                    }
                }
                $declared[$s['key']] = ['name' => substr(trim((string) $s['name']), 0, 128), 'category' => $s['category'], 'policy' => $policy,
                    'patterns' => $patterns, 'cookies' => array_slice(array_unique($cookies), 0, 20), 'module' => (string) $module];
            }
        }
        Configuration::updateValue('COOLCONSENT_DECLARED', json_encode($declared));
    }

    // -- Preuves ----------------------------------------------------------------------------

    /** État complet de la bannière : ce qu'un visiteur voit et ce qui le fait fonctionner. */
    private function snapshot()
    {
        $texts = [];
        foreach (Language::getLanguages(false) as $lang) {
            $texts[$lang['iso_code']] = [
                (string) Configuration::get('COOLCONSENT_TITLE', (int) $lang['id_lang']),
                (string) Configuration::get('COOLCONSENT_MESSAGE', (int) $lang['id_lang']),
            ];
        }
        $services = [];
        foreach ($this->bannerServices($this->rules(), $this->seen()) as $key => $s) {
            $services[$key] = ['name' => $s['name'], 'category' => $s['category']];
        }
        $files = '';
        foreach (['lib/tarteaucitron/tarteaucitron.min.js', 'lib/tarteaucitron/css/tarteaucitron.min.css', 'js/coolconsent.js', 'css/coolconsent.css'] as $f) {
            $files .= (string) @sha1_file(__DIR__ . '/views/' . $f);
        }
        $snap = ['module' => $this->version, 'files' => sha1($files), 'texts' => $texts, 'services' => $services];
        foreach (self::SETTINGS as $key => $default) {
            if ($key !== 'COOLCONSENT_KEEP') {
                $snap[$key] = Configuration::get($key);
            }
        }

        return $snap;
    }

    /** Enregistre une nouvelle version datée si la bannière a changé ; renvoie le numéro en vigueur. */
    public function ensureVersion($author = null)
    {
        $idShop = (int) $this->context->shop->id;
        $snap = $this->snapshot();
        $hash = hash('sha256', json_encode($snap));
        $last = Db::getInstance()->getRow('SELECT `id_version`, `hash`, `config` FROM `' . _DB_PREFIX_ . 'coolconsent_version`
            WHERE `id_shop` = ' . $idShop . ' ORDER BY `id_version` DESC');
        if ($last && $last['hash'] === $hash) {
            if ((int) Configuration::get('COOLCONSENT_VERSION') !== (int) $last['id_version']) {
                Configuration::updateValue('COOLCONSENT_VERSION', (int) $last['id_version']);
            }

            return (int) $last['id_version'];
        }
        if ($author === null) {
            $author = isset($this->context->employee) && $this->context->employee && $this->context->employee->id
                ? trim($this->context->employee->firstname . ' ' . $this->context->employee->lastname) : $this->l('Installation');
        }
        $changes = $last ? $this->describeChanges((array) json_decode($last['config'], true), $snap) : [$this->l('Première mise en ligne')];
        Db::getInstance()->insert('coolconsent_version', [
            'id_shop' => $idShop,
            'date_add' => date('Y-m-d H:i:s'),
            'author' => pSQL(substr($author, 0, 128), true),
            'hash' => pSQL($hash),
            'changes' => pSQL(implode("\n", $changes), true),
            'config' => pSQL(json_encode($snap), true),
        ]);
        $id = (int) Db::getInstance()->Insert_ID();
        Configuration::updateValue('COOLCONSENT_VERSION', $id);

        return $id;
    }

    private function describeChanges(array $old, array $new)
    {
        $labels = [
            'COOLCONSENT_ENABLED' => $this->l('Affichage de la bannière'),
            'COOLCONSENT_PLACEMENT' => $this->l('Placement'),
            'COOLCONSENT_COLOR' => $this->l('Couleur des boutons'),
            'COOLCONSENT_CMS' => $this->l('Page de confidentialité'),
            'COOLCONSENT_MONTHS' => $this->l('Durée du choix du visiteur'),
            'COOLCONSENT_ICON' => $this->l('Bouton pour revenir sur son choix'),
            'COOLCONSENT_GCM' => $this->l('Transmission du choix à Google'),
            'texts' => $this->l('Titre ou message'),
            'files' => $this->l('Mise à jour de CoolConsent'),
        ];
        $out = [];
        foreach ($labels as $key => $label) {
            $a = isset($old[$key]) ? $old[$key] : null;
            $b = isset($new[$key]) ? $new[$key] : null;
            if ($a != $b) {
                $out[] = $label;
            }
        }
        $oldServices = isset($old['services']) ? (array) $old['services'] : [];
        $categories = $this->categoryLabels();
        foreach ($new['services'] as $key => $s) {
            $cat = isset($categories[$s['category']]) ? $categories[$s['category']] : $s['category'];
            if (!isset($oldServices[$key])) {
                $out[] = sprintf($this->l('Service ajouté : %s (%s)'), $s['name'], $cat);
            } elseif ($oldServices[$key]['category'] !== $s['category']) {
                $out[] = sprintf($this->l('Catégorie de %s : %s'), $s['name'], $cat);
            }
        }
        foreach ($oldServices as $key => $s) {
            if (!isset($new['services'][$key])) {
                $out[] = sprintf($this->l('Service retiré : %s'), $s['name']);
            }
        }

        return $out ?: [$this->l('Réglage technique')];
    }

    // -- Page du module ---------------------------------------------------------------------

    public function getContent()
    {
        $this->refreshDeclared();
        $tab = (string) Tools::getValue('cc_tab', '');
        $message = '';

        if (Tools::isSubmit('ccDownloadProof')) {
            $this->downloadProof();
        } elseif (Tools::isSubmit('ccDownloadChoices')) {
            $this->downloadChoices();
        } elseif (Tools::isSubmit('submitCcBanner')) {
            $message = $this->saveBanner();
        } elseif (Tools::isSubmit('submitCcScripts')) {
            $message = $this->saveScripts();
        } elseif (Tools::isSubmit('submitCcServices')) {
            $message = $this->saveServices();
        } elseif (Tools::isSubmit('submitCcClearSeen')) {
            Configuration::updateValue('COOLCONSENT_SEEN', json_encode(['hosts' => [], 'inline' => []]));
            $message = $this->displayConfirmation($this->l('Relevé vidé. Il se remplit de nouveau au fil des visites.'));
        } elseif (Tools::isSubmit('submitCcProof')) {
            Configuration::updateValue('COOLCONSENT_KEEP', max(1, min(36, (int) Tools::getValue('COOLCONSENT_KEEP'))));
            $message = $this->displayConfirmation($this->l('Réglages enregistrés.'));
        } elseif (Tools::isSubmit('submitCcNet')) {
            Configuration::updateValue('ZM40_NET_ENABLED', (int) Tools::getValue('ZM40_NET_ENABLED'));
            Zm40CommonCcs::clearFeedCache();
            $message = $this->displayConfirmation($this->l('Réglages enregistrés.'));
        }
        $this->ensureVersion();

        $rules = $this->rules();
        $this->context->smarty->assign([
            'module_dir' => $this->_path,
            'module_version' => $this->version,
            'cc_action' => AdminController::$currentIndex . '&configure=' . $this->name . '&token=' . Tools::getAdminTokenLite('AdminModules'),
            'cc_tab' => $tab,
            'cc_message' => $message,
            'cc_s' => $this->settingsForForm(),
            'cc_langs' => Language::getLanguages(false),
            'cc_default_lang' => (int) Configuration::get('PS_LANG_DEFAULT'),
            'cc_cms_pages' => CMS::getCMSPages((int) $this->context->language->id, null, false),
            'cc_categories' => $this->categoryLabels(),
            'cc_rows' => $this->detectedRows($rules),
            'cc_others' => $this->otherBanners($rules),
            'cc_services' => $this->servicesRows($rules),
            'cc_no_services' => !$this->bannerServices($rules, $this->seen()),
            'cc_stats' => $this->stats(),
            'cc_versions' => $this->versions(),
            'zm40_ah_name' => 'CoolConsent',
            'zm40_ah_sub' => $this->l('Bannière cookies et consentement'),
            'zm40_ah_version' => $this->version,
            'zm40_ah_shop' => Configuration::get('PS_SHOP_NAME'),
            'zm40_net_enabled' => Zm40CommonCcs::isNetEnabled() ? 1 : 0,
            'zm40_footer_html' => Zm40CommonCcs::footer('CoolConsent', $this->version, 'coolconsent'),
            'zm40_update' => Zm40CommonCcs::checkUpdate('coolconsent', $this->version),
            'zm40_modules' => Zm40CommonCcs::modulesFeed('coolconsent'),
            'zm40_about_name' => 'CoolConsent',
            'zm40_about_license' => 'OSL 3.0',
            'zm40_about_github' => Zm40CommonCcs::githubUrl('coolconsent'),
            'zm40_about_site' => Zm40CommonCcs::siteUrl('coolconsent', 'panel', '/contact'),
            'zm40_about_modules' => Zm40CommonCcs::siteUrl('coolconsent', 'panel', '/'),
        ]);

        return $this->display(__FILE__, 'views/templates/admin/configure.tpl');
    }

    private function settingsForForm()
    {
        $s = [];
        foreach (self::SETTINGS as $key => $default) {
            $s[$key] = Configuration::get($key);
        }
        foreach (Language::getLanguages(false) as $lang) {
            $s['title'][$lang['id_lang']] = (string) Configuration::get('COOLCONSENT_TITLE', (int) $lang['id_lang']);
            $s['message'][$lang['id_lang']] = (string) Configuration::get('COOLCONSENT_MESSAGE', (int) $lang['id_lang']);
        }

        return $s;
    }

    public function categoryLabels()
    {
        return [
            'analytics' => $this->l('Mesure d\'audience'),
            'ads' => $this->l('Publicité'),
            'social' => $this->l('Réseaux sociaux'),
            'media' => $this->l('Vidéos et cartes'),
            'support' => $this->l('Assistance et chat'),
            'consentmode' => $this->l('Chargé tout de suite, suit Consent Mode'),
            'necessary' => $this->l('Nécessaire, toujours chargé'),
        ];
    }

    private function saveBanner()
    {
        $color = (string) Tools::getValue('COOLCONSENT_COLOR');
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
            return $this->displayError($this->l('La couleur des boutons doit être un code de la forme #111827.'));
        }
        $placement = (string) Tools::getValue('COOLCONSENT_PLACEMENT');
        Configuration::updateValue('COOLCONSENT_ENABLED', (int) (bool) Tools::getValue('COOLCONSENT_ENABLED'));
        Configuration::updateValue('COOLCONSENT_PLACEMENT', in_array($placement, ['popup', 'bottom', 'middle'], true) ? $placement : 'popup');
        Configuration::updateValue('COOLCONSENT_COLOR', strtolower($color));
        Configuration::updateValue('COOLCONSENT_CMS', (int) Tools::getValue('COOLCONSENT_CMS'));
        Configuration::updateValue('COOLCONSENT_MONTHS', max(1, min(12, (int) Tools::getValue('COOLCONSENT_MONTHS'))));
        Configuration::updateValue('COOLCONSENT_ICON', (int) (bool) Tools::getValue('COOLCONSENT_ICON'));
        Configuration::updateValue('COOLCONSENT_GCM', (int) (bool) Tools::getValue('COOLCONSENT_GCM'));
        $titles = $messages = [];
        foreach (Language::getLanguages(false) as $lang) {
            $id = (int) $lang['id_lang'];
            $titles[$id] = substr(trim(strip_tags((string) Tools::getValue('COOLCONSENT_TITLE_' . $id))), 0, 120);
            $messages[$id] = substr(trim(strip_tags((string) Tools::getValue('COOLCONSENT_MESSAGE_' . $id))), 0, 1000);
        }
        Configuration::updateValue('COOLCONSENT_TITLE', $titles);
        Configuration::updateValue('COOLCONSENT_MESSAGE', $messages);

        return $this->displayConfirmation($this->l('Réglages enregistrés. Une nouvelle version de la bannière est enregistrée dans l\'onglet Preuves.'));
    }

    /** Catégorie choisie pour chaque domaine relevé. */
    private function saveScripts()
    {
        $posted = Tools::getValue('cc_cat');
        $conf = $this->servicesConf();
        $seen = $this->seen();
        $catalog = CoolConsentCatalog::services();
        $declared = $this->declared();
        foreach (is_array($posted) ? $posted : [] as $host => $category) {
            $host = (string) $host;
            $category = (string) $category;
            if (!isset($seen['hosts'][$host]) || ($category !== '' && !in_array($category, self::CATEGORIES, true))) {
                continue;
            }
            $custom = CoolConsentCatalog::customKey($host);
            $keys = array_diff($seen['hosts'][$host]['services'], [$custom]);
            $known = array_values(array_filter($keys, function ($k) use ($catalog, $declared) {
                return isset($catalog[$k]) || isset($declared[$k]);
            }));
            if ($known) {
                // Service reconnu : la catégorie choisie remplace celle du catalogue (sauf retour à l'origine)
                foreach ($known as $k) {
                    $origin = isset($catalog[$k]) ? $catalog[$k]['category'] : $declared[$k]['category'];
                    if ($category === '' || $category === $origin) {
                        unset($conf['override'][$k]);
                    } else {
                        $conf['override'][$k] = $category;
                    }
                }
            } elseif ($category === '') {
                unset($conf['custom'][$custom]);
                $seen['hosts'][$host]['services'] = [];
            } else {
                $conf['custom'][$custom] = ['name' => $host, 'host' => $host, 'category' => $category];
                $seen['hosts'][$host]['services'] = [$custom];
            }
        }
        Configuration::updateValue('COOLCONSENT_SERVICES', json_encode($conf));
        Configuration::updateValue('COOLCONSENT_SEEN', json_encode($seen));

        return $this->displayConfirmation($this->l('Classement enregistré. Il s\'applique dès la prochaine page affichée.'));
    }

    /** Nom affiché des services ajoutés à la main. */
    private function saveServices()
    {
        $names = Tools::getValue('cc_name');
        $conf = $this->servicesConf();
        foreach (is_array($names) ? $names : [] as $key => $name) {
            $name = substr(trim(strip_tags((string) $name)), 0, 128);
            if (isset($conf['custom'][$key]) && $name !== '') {
                $conf['custom'][$key]['name'] = $name;
            }
        }
        Configuration::updateValue('COOLCONSENT_SERVICES', json_encode($conf));

        return $this->displayConfirmation($this->l('Réglages enregistrés.'));
    }

    /** Lignes de l'onglet Scripts détectés. */
    private function detectedRows(array $rules)
    {
        $rows = [];
        foreach ($this->seen()['hosts'] as $host => $h) {
            $keys = array_values(array_filter($h['services'], function ($k) use ($rules) {
                return isset($rules[$k]);
            }));
            $first = $keys ? $rules[$keys[0]] : null;
            if ($first && $first['category'] === 'cmp') {
                continue;
            }
            $names = [];
            foreach ($keys as $k) {
                $names[] = $rules[$k]['name'];
            }
            $category = $first ? $first['category'] : '';
            if (!$category) {
                $effect = ['warn', $this->l('Se charge sans attendre')];
            } elseif ($category === 'necessary') {
                $effect = ['always', $this->l('Toujours chargé')];
            } elseif ($category === 'consentmode') {
                $effect = ['always', $this->l('Chargé, suit Consent Mode')];
            } elseif (isset($first['module'])) {
                $effect = ['linked', $this->l('Branché sur CoolConsent')];
            } else {
                $effect = ['blocked', $h['kind'] === 'iframe' ? $this->l('Remplacé par un aperçu') : $this->l('Attend l\'accord du visiteur')];
            }
            $rows[] = [
                'host' => $host,
                'name' => $names ? implode(', ', $names) : $this->l('Script inconnu'),
                'by' => $this->addedBy($keys, $rules),
                'category' => $category,
                'effect' => $effect,
                'last' => (int) $h['last'],
            ];
        }
        usort($rows, function ($a, $b) {
            return strcmp($a['category'] === '' ? '0' : '1' . $a['name'], $b['category'] === '' ? '0' : '1' . $b['name']);
        });

        return $rows;
    }

    /** « Ajouté par » : un module installé connu pour poser ce script, sinon le thème ou un module. */
    private function addedBy(array $keys, array $rules)
    {
        foreach ($keys as $k) {
            if (isset($rules[$k]['module'])) {
                $module = Module::getInstanceByName($rules[$k]['module']);

                return $module ? $module->displayName : $rules[$k]['module'];
            }
            foreach (isset($rules[$k]['modules']) ? $rules[$k]['modules'] : [] as $name) {
                if (Module::isEnabled($name)) {
                    $module = Module::getInstanceByName($name);
                    if ($module) {
                        return sprintf($this->l('Module %s'), $module->displayName);
                    }
                }
            }
        }

        return $this->l('Thème ou module');
    }

    /** Autres bandeaux de consentement trouvés : deux bannières à la fois perdent le visiteur. */
    private function otherBanners(array $rules)
    {
        $names = [];
        $seen = $this->seen();
        $keys = array_keys($seen['inline']);
        foreach ($seen['hosts'] as $h) {
            $keys = array_merge($keys, $h['services']);
        }
        foreach (array_unique($keys) as $k) {
            if (isset($rules[$k]) && $rules[$k]['category'] === 'cmp') {
                $names[] = $rules[$k]['name'];
            }
        }

        return $names;
    }

    private function servicesRows(array $rules)
    {
        $labels = $this->categoryLabels();
        $rows = [];
        $seen = $this->seen();
        foreach ($this->bannerServices($rules, $seen) as $key => $s) {
            if (!empty($s['custom'])) {
                $source = $this->l('Classé par vous');
            } elseif (isset($seen['linked'][$key])) {
                $source = $this->l('Branché par un module');
                foreach (isset($s['modules']) ? $s['modules'] : [] as $name) {
                    $module = Module::isEnabled($name) ? Module::getInstanceByName($name) : null;
                    if ($module) {
                        $source = sprintf($this->l('Branché par %s'), $module->displayName);
                        break;
                    }
                }
            } elseif (isset($s['module'])) {
                $module = Module::getInstanceByName($s['module']);
                $source = sprintf($this->l('Déclaré par %s'), $module ? $module->displayName : $s['module']);
            } else {
                $source = $this->l('Reconnu par CoolConsent');
            }
            $rows[] = ['key' => $key, 'name' => $s['name'], 'category' => $labels[$s['category']], 'source' => $source,
                'policy' => isset($s['policy']) ? $s['policy'] : '', 'custom' => !empty($s['custom'])];
        }

        return $rows;
    }

    private function stats()
    {
        $row = Db::getInstance()->getRow('SELECT SUM(`accept_all`) a, SUM(`deny_all`) d, SUM(`partial`) p FROM `' . _DB_PREFIX_ . 'coolconsent_stat`
            WHERE `id_shop` = ' . (int) $this->context->shop->id . ' AND `day` >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)');
        $a = (int) $row['a'];
        $d = (int) $row['d'];
        $p = (int) $row['p'];
        $total = $a + $d + $p;
        $pct = function ($n) use ($total) {
            return $total ? (int) round($n * 100 / $total) : 0;
        };

        return ['total' => $total, 'accept' => $pct($a), 'deny' => $pct($d), 'partial' => $pct($p)];
    }

    private function versions()
    {
        $rows = Db::getInstance()->executeS('SELECT `id_version`, `date_add`, `author`, `changes` FROM `' . _DB_PREFIX_ . 'coolconsent_version`
            WHERE `id_shop` = ' . (int) $this->context->shop->id . ' ORDER BY `id_version` DESC LIMIT 50');
        foreach ($rows ?: [] as &$r) {
            $r['changes'] = explode("\n", $r['changes']);
        }

        return $rows ?: [];
    }

    /** Dossier de preuve : toutes les versions datées de la bannière, avec leur empreinte et leur réglage complet. */
    private function downloadProof()
    {
        $idShop = (int) $this->context->shop->id;
        $versions = Db::getInstance()->executeS('SELECT * FROM `' . _DB_PREFIX_ . 'coolconsent_version` WHERE `id_shop` = ' . $idShop . ' ORDER BY `id_version`');
        foreach ($versions ?: [] as &$v) {
            $v['changes'] = explode("\n", $v['changes']);
            $v['config'] = json_decode($v['config'], true);
        }
        $data = [
            'shop' => Configuration::get('PS_SHOP_NAME'),
            'url' => $this->context->shop->getBaseURL(true),
            'generated_at' => date('c'),
            'module' => 'CoolConsent ' . $this->version . ' (tarteaucitron.js ' . self::TAC_VERSION . ')',
            'choice_duration_days' => max(1, min(12, (int) Configuration::get('COOLCONSENT_MONTHS'))) * 30,
            'choices_kept_months' => (int) Configuration::get('COOLCONSENT_KEEP'),
            'versions' => $versions ?: [],
        ];
        $this->sendFile('coolconsent-preuve-' . date('Ymd') . '.json', 'application/json', json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    /** Choix des visiteurs encore conservés, en CSV. */
    private function downloadChoices()
    {
        $rows = Db::getInstance()->executeS('SELECT `uid`, `id_version`, `allowed`, `date_add`, `date_upd` FROM `' . _DB_PREFIX_ . 'coolconsent_choice`
            WHERE `id_shop` = ' . (int) $this->context->shop->id . ' ORDER BY `date_upd` DESC');
        $out = fopen('php://temp', 'r+');
        fputcsv($out, ['visiteur', 'version', 'services_acceptes', 'premier_choix', 'dernier_choix'], ';');
        foreach ($rows ?: [] as $r) {
            fputcsv($out, [$r['uid'], $r['id_version'], $r['allowed'], $r['date_add'], $r['date_upd']], ';');
        }
        rewind($out);
        $this->sendFile('coolconsent-choix-' . date('Ymd') . '.csv', 'text/csv; charset=utf-8', "\xEF\xBB\xBF" . stream_get_contents($out));
    }

    private function sendFile($name, $type, $content)
    {
        while (ob_get_level()) {
            ob_end_clean();
        }
        header('Content-Type: ' . $type);
        header('Content-Disposition: attachment; filename="' . $name . '"');
        header('Content-Length: ' . strlen($content));
        echo $content;
        exit;
    }

    // -- Enregistrement d'un choix (appelé par le contrôleur front) --------------------------

    /**
     * @param string $uid      identifiant aléatoire du visiteur (32 caractères hexadécimaux)
     * @param int    $version  version de la bannière vue
     * @param array  $allowed  services acceptés
     * @param array  $denied   services refusés
     */
    public function recordChoice($uid, $version, array $allowed, array $denied)
    {
        $db = Db::getInstance();
        $idShop = (int) $this->context->shop->id;
        $p = _DB_PREFIX_;
        $today = $db->getRow("SELECT `accept_all` + `deny_all` + `partial` AS n FROM `{$p}coolconsent_stat` WHERE `id_shop` = {$idShop} AND `day` = CURDATE()");
        if ($today && (int) $today['n'] >= self::DAILY_CAP) {
            return false;
        }
        $kind = !$denied ? 'accept_all' : (!$allowed ? 'deny_all' : 'partial');
        $list = pSQL(substr(implode(' ', $allowed), 0, 1000));
        $db->execute("INSERT INTO `{$p}coolconsent_choice` (`id_shop`, `uid`, `id_version`, `allowed`, `date_add`, `date_upd`)
            VALUES ({$idShop}, '" . pSQL($uid) . "', " . (int) $version . ", '{$list}', NOW(), NOW())
            ON DUPLICATE KEY UPDATE `id_version` = VALUES(`id_version`), `allowed` = VALUES(`allowed`), `date_upd` = NOW()");
        $db->execute("INSERT INTO `{$p}coolconsent_stat` (`id_shop`, `day`, `{$kind}`) VALUES ({$idShop}, CURDATE(), 1)
            ON DUPLICATE KEY UPDATE `{$kind}` = `{$kind}` + 1");

        if (Configuration::get('COOLCONSENT_PURGED') !== date('Y-m-d')) {
            $months = max(1, (int) Configuration::get('COOLCONSENT_KEEP'));
            $db->execute("DELETE FROM `{$p}coolconsent_choice` WHERE `id_shop` = {$idShop} AND `date_upd` < DATE_SUB(NOW(), INTERVAL {$months} MONTH)");
            Configuration::updateValue('COOLCONSENT_PURGED', date('Y-m-d'));
        }

        return true;
    }
}
