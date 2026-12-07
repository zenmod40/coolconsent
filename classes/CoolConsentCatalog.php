<?php
/**
 * CoolConsent - Bannière cookies et consentement pour PrestaShop
 *
 * @author    ZM40 — Nicolas Michaud (Magic Garden)
 * @copyright 2026 Nicolas Michaud — ZM40 / Magic Garden
 * @license   https://opensource.org/licenses/OSL-3.0 Open Software License version 3.0
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Services reconnus d'office. Chaque motif est une expression régulière (sans délimiteur)
 * cherchée dans l'adresse d'un script ou d'une iframe, ou dans le contenu d'un script en ligne.
 *
 * Catégories :
 *   necessary   : jamais bloqué (paiement, sécurité, bibliothèques techniques)
 *   consentmode : jamais bloqué, obéit à Google Consent Mode (Google Tag Manager)
 *   analytics, ads, social, media, support : bloqué jusqu'à l'accord du visiteur
 *   cmp         : un autre bandeau de consentement, signalé dans le back-office
 *
 * gcm  : signaux Google Consent Mode accordés quand le visiteur autorise le service.
 * adds : services ajoutés à la bannière quand celui-ci est présent (GTM porte GA4 et Google Ads).
 * modules : modules PrestaShop qui posent souvent ce script, pour la colonne « Ajouté par ».
 * cookies : cookies que le service pose sur le domaine de la boutique, effacés quand le visiteur
 *           le refuse ; « _ga_* » = tout nom qui commence par « _ga_ ». Ceux posés sur le domaine
 *           du service (facebook.com, youtube.com…) sont hors d'atteinte d'une boutique.
 */
class CoolConsentCatalog
{
    const BLOCKING = ['analytics', 'ads', 'social', 'media', 'support'];

    public static function services()
    {
        return [
            // Google
            'gtm' => ['name' => 'Google Tag Manager', 'category' => 'consentmode', 'policy' => 'https://policies.google.com/privacy',
                'patterns' => ['googletagmanager\.com/gtm\.js'], 'adds' => ['ga4', 'googleads']],
            'ga4' => ['name' => 'Google Analytics', 'category' => 'analytics', 'policy' => 'https://policies.google.com/privacy',
                'patterns' => ['googletagmanager\.com/gtag/js\?id=G(T)?-', 'gtag\(\s*[\'"]config[\'"]\s*,\s*[\'"]G-', 'google-analytics\.com/(analytics|ga)\.js'],
                'gcm' => ['analytics_storage'], 'modules' => ['ps_googleanalytics'], 'cookies' => ['_ga', '_ga_*', '_gid', '_gat*', '__utm*']],
            'googleads' => ['name' => 'Google Ads', 'category' => 'ads', 'policy' => 'https://policies.google.com/privacy',
                'patterns' => ['googletagmanager\.com/gtag/js\?id=(AW|GT)-', 'gtag\(\s*[\'"]config[\'"]\s*,\s*[\'"]AW-', 'googleadservices\.com'],
                'gcm' => ['ad_storage', 'ad_user_data', 'ad_personalization'], 'cookies' => ['_gcl_*']],
            // Publicité
            'metapixel' => ['name' => 'Pixel Meta', 'category' => 'ads', 'policy' => 'https://www.facebook.com/privacy/policy/',
                'patterns' => ['connect\.facebook\.net/[^"\'\s]*fbevents\.js', 'fbq\(\s*[\'"]init'], 'modules' => ['ps_facebook', 'pspixel'], 'cookies' => ['_fbp', '_fbc']],
            'tiktok' => ['name' => 'TikTok', 'category' => 'ads', 'policy' => 'https://www.tiktok.com/legal/privacy-policy',
                'patterns' => ['analytics\.tiktok\.com', 'ttq\.load\('], 'cookies' => ['_ttp', 'ttcsid*']],
            'pinterest' => ['name' => 'Pinterest', 'category' => 'ads', 'policy' => 'https://policy.pinterest.com/privacy-policy',
                'patterns' => ['s\.pinimg\.com/ct/', 'pintrk\('], 'cookies' => ['_pin_unauth', '_epik', '_derived_epik', '_pinterest_*']],
            'snapchat' => ['name' => 'Snapchat', 'category' => 'ads', 'policy' => 'https://values.snap.com/privacy/privacy-policy',
                'patterns' => ['sc-static\.net/scevent', 'snaptr\('], 'cookies' => ['_scid*', '_sctr']],
            'linkedin' => ['name' => 'LinkedIn', 'category' => 'ads', 'policy' => 'https://www.linkedin.com/legal/privacy-policy',
                'patterns' => ['snap\.licdn\.com', '_linkedin_partner_id'], 'cookies' => ['li_fat_id']],
            'bing' => ['name' => 'Microsoft Advertising', 'category' => 'ads', 'policy' => 'https://privacy.microsoft.com/privacystatement',
                'patterns' => ['bat\.bing\.com'], 'cookies' => ['_uet*']],
            'criteo' => ['name' => 'Criteo', 'category' => 'ads', 'policy' => 'https://www.criteo.com/privacy/',
                'patterns' => ['static\.criteo\.net', 'dynamic\.criteo\.com', 'criteo_q'], 'cookies' => ['cto_*']],
            // Mesure d'audience
            'hotjar' => ['name' => 'Hotjar', 'category' => 'analytics', 'policy' => 'https://www.hotjar.com/legal/policies/privacy/',
                'patterns' => ['static\.hotjar\.com', '_hjSettings'], 'cookies' => ['_hj*']],
            'clarity' => ['name' => 'Microsoft Clarity', 'category' => 'analytics', 'policy' => 'https://privacy.microsoft.com/privacystatement',
                'patterns' => ['clarity\.ms/tag'], 'cookies' => ['_clck', '_clsk']],
            'matomo' => ['name' => 'Matomo', 'category' => 'analytics', 'policy' => '',
                'patterns' => ['/matomo\.js', '/piwik\.js', '_paq\.push\('], 'modules' => ['cooltrack'], 'cookies' => ['_pk_*', 'mtm_*']],
            // Réseaux sociaux
            'facebook' => ['name' => 'Facebook', 'category' => 'social', 'policy' => 'https://www.facebook.com/privacy/policy/',
                'patterns' => ['connect\.facebook\.net/[^"\'\s]*sdk\.js']],
            // Vidéos et cartes
            'youtube' => ['name' => 'YouTube', 'category' => 'media', 'policy' => 'https://policies.google.com/privacy',
                'patterns' => ['youtube(-nocookie)?\.com/embed', 'youtube\.com/iframe_api']],
            'vimeo' => ['name' => 'Vimeo', 'category' => 'media', 'policy' => 'https://vimeo.com/privacy',
                'patterns' => ['player\.vimeo\.com']],
            'googlemaps' => ['name' => 'Google Maps', 'category' => 'media', 'policy' => 'https://policies.google.com/privacy',
                'patterns' => ['google\.[a-z.]+/maps/embed', 'maps\.googleapis\.com/maps/api/js']],
            // Assistance et chat
            'crisp' => ['name' => 'Crisp', 'category' => 'support', 'policy' => 'https://crisp.chat/en/privacy/',
                'patterns' => ['client\.crisp\.chat'], 'cookies' => ['crisp-client*']],
            'tawk' => ['name' => 'Tawk.to', 'category' => 'support', 'policy' => 'https://www.tawk.to/privacy-policy/',
                'patterns' => ['embed\.tawk\.to'], 'cookies' => ['twk_*', 'TawkConnectionTime']],
            'zendesk' => ['name' => 'Zendesk', 'category' => 'support', 'policy' => 'https://www.zendesk.com/company/agreements-and-terms/privacy-notice/',
                'patterns' => ['static\.zdassets\.com'], 'cookies' => ['__zlc*']],
            'intercom' => ['name' => 'Intercom', 'category' => 'support', 'policy' => 'https://www.intercom.com/legal/privacy',
                'patterns' => ['widget\.intercom\.io'], 'cookies' => ['intercom-*']],
            // Nécessaires : reconnus pour ne pas les signaler comme inconnus
            'stripe' => ['name' => 'Paiement Stripe', 'category' => 'necessary', 'patterns' => ['js\.stripe\.com']],
            'paypal' => ['name' => 'Paiement PayPal', 'category' => 'necessary', 'patterns' => ['paypal\.com/sdk/js', 'paypalobjects\.com'], 'modules' => ['ps_checkout', 'paypal']],
            'mollie' => ['name' => 'Paiement Mollie', 'category' => 'necessary', 'patterns' => ['js\.mollie\.com']],
            'recaptcha' => ['name' => 'Google reCAPTCHA', 'category' => 'necessary', 'patterns' => ['google\.com/recaptcha', 'gstatic\.com/recaptcha']],
            'turnstile' => ['name' => 'Cloudflare Turnstile', 'category' => 'necessary', 'patterns' => ['challenges\.cloudflare\.com/turnstile'], 'modules' => ['cfturnstile']],
            'cdnlib' => ['name' => 'Bibliothèque technique', 'category' => 'necessary',
                'patterns' => ['cdnjs\.cloudflare\.com', 'cdn\.jsdelivr\.net', 'unpkg\.com', 'code\.jquery\.com', 'ajax\.googleapis\.com']],
            // Autres bandeaux de consentement
            'axeptio' => ['name' => 'Axeptio', 'category' => 'cmp', 'patterns' => ['axept\.io']],
            'didomi' => ['name' => 'Didomi', 'category' => 'cmp', 'patterns' => ['privacy-center\.org']],
            'cookiebot' => ['name' => 'Cookiebot', 'category' => 'cmp', 'patterns' => ['consent\.cookiebot\.com']],
            'onetrust' => ['name' => 'OneTrust', 'category' => 'cmp', 'patterns' => ['cdn\.cookielaw\.org']],
        ];
    }

    /** Catégorie de bannière tarteaucitron pour une catégorie CoolConsent. */
    public static function tacType($category)
    {
        $map = ['analytics' => 'analytic', 'ads' => 'ads', 'social' => 'social', 'media' => 'video', 'support' => 'support'];

        return isset($map[$category]) ? $map[$category] : 'other';
    }

    public static function isBlocking($category)
    {
        return in_array($category, self::BLOCKING, true);
    }

    /** Clé d'un service créé pour un domaine inconnu : custom_widget_chat_exemple_com */
    public static function customKey($host)
    {
        return substr('custom_' . preg_replace('/[^a-z0-9]+/', '_', strtolower($host)), 0, 64);
    }
}
