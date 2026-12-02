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
 * Réécrit la page avant son envoi : les scripts et iframes des services soumis au
 * consentement deviennent inertes (type="text/plain", src mis de côté) et la vitrine les
 * relance quand le visiteur les autorise. La réécriture est identique pour tous les
 * visiteurs : la page reste compatible avec un cache pleine page.
 *
 * Aucune dépendance à PrestaShop (seulement CoolConsentCatalog) : testé par tests/check.php.
 */
class CoolConsentRewriter
{
    /** Types de script exécutables par le navigateur (absence de type comprise). */
    const JS_TYPES = ['', 'text/javascript', 'application/javascript', 'application/ecmascript', 'text/ecmascript', 'module'];

    /**
     * @param string $html   page complète
     * @param array  $rules  [key => ['category' => ..., 'patterns' => [regex, ...]]]
     * @param array  $hosts  domaines de la boutique (jamais relevés comme tiers)
     *
     * @return array [html, found] ; found['hosts'] = [host => ['kind' => script|iframe, 'services' => [keys]]],
     *               found['inline'] = [keys] des services reconnus dans des scripts en ligne,
     *               found['linked'] = [keys] des services dont un module a branché le script sur l'API
     */
    public static function rewrite($html, array $rules, array $hosts)
    {
        $found = ['hosts' => [], 'inline' => [], 'linked' => []];

        // Pas de <head> : ce n'est pas une page complète (fragment, AJAX), on ne touche à rien.
        if (!preg_match('#<head\b[^>]*>#i', $html, $m, PREG_OFFSET_CAPTURE)) {
            return [$html, $found];
        }

        $out = preg_replace_callback('#<script\b([^>]*)>(.*?)</script\s*>#is', function ($s) use ($rules, $hosts, &$found) {
            return self::script($s, $rules, $hosts, $found);
        }, $html);
        if ($out !== null) {
            $out = preg_replace_callback('#<iframe\b([^>]*)>#i', function ($s) use ($rules, $hosts, &$found) {
                return self::iframe($s, $rules, $hosts, $found);
            }, $out);
        }
        // ponytail: échec PCRE (page géante) = page rendue telle quelle, sans blocage ; le relevé du BO montrera ce qui passe
        if ($out === null) {
            return [$html, $found];
        }

        return [$out, $found];
    }

    /**
     * Insère un bloc en tête de <head>, après <meta charset> quand elle ouvre l'en-tête
     * (pour ne pas repousser la déclaration d'encodage). Sans <head>, la page est rendue telle quelle.
     */
    public static function insertHead($html, $block)
    {
        if (!preg_match('#<head\b[^>]*>\s*<meta\s+charset=[^>]*>#i', $html, $m, PREG_OFFSET_CAPTURE)
            && !preg_match('#<head\b[^>]*>#i', $html, $m, PREG_OFFSET_CAPTURE)) {
            return $html;
        }
        $at = $m[0][1] + strlen($m[0][0]);

        return substr($html, 0, $at) . "\n" . $block . substr($html, $at);
    }

    private static function script(array $s, array $rules, array $hosts, array &$found)
    {
        $attrs = $s[1];
        // Script qu'un module a branché sur l'API (data-cc-linked="cle") : il gère lui-même le choix du
        // visiteur, on le laisse tel quel mais le service reste dans la bannière.
        $linked = self::attr($attrs, 'data-cc-linked');
        if ($linked !== null && isset($rules[$linked])) {
            $found['inline'] = array_values(array_unique(array_merge($found['inline'], [$linked])));
            $found['linked'] = array_values(array_unique(array_merge($found['linked'], [$linked])));

            return $s[0];
        }
        // Nos propres scripts, et ceux qu'un module a déjà confiés à CoolConsent
        if (stripos($attrs, 'data-cc-') !== false) {
            return $s[0];
        }
        $type = strtolower(trim((string) self::attr($attrs, 'type')));
        if (!in_array($type, self::JS_TYPES, true)) {
            return $s[0];
        }

        $src = self::attr($attrs, 'src');
        $keys = self::match($src !== null ? $src : $s[2], $rules);
        if ($src !== null) {
            self::note($found, $src, 'script', $keys, $hosts);
        } else {
            $found['inline'] = array_values(array_unique(array_merge($found['inline'], $keys)));
        }

        $blocking = self::blocking($keys, $rules);
        if (!$blocking) {
            return $s[0];
        }

        $attrs = self::dropAttr($attrs, 'type');
        $extra = ' type="text/plain" data-cc-service="' . implode(' ', $blocking) . '"' . ($type === 'module' ? ' data-cc-type="module"' : '');

        return '<script' . $extra . $attrs . '>' . $s[2] . '</script>';
    }

    private static function iframe(array $s, array $rules, array $hosts, array &$found)
    {
        $attrs = $s[1];
        $src = self::attr($attrs, 'src');
        if ($src === null || stripos($attrs, 'data-cc-') !== false) {
            return $s[0];
        }
        $keys = self::match($src, $rules);
        self::note($found, $src, 'iframe', $keys, $hosts);

        $blocking = self::blocking($keys, $rules);
        if (!$blocking) {
            return $s[0];
        }

        $attrs = preg_replace('#\ssrc\s*=#i', ' data-cc-src=', $attrs, 1);

        return '<iframe data-cc-service="' . implode(' ', $blocking) . '"' . $attrs . '>';
    }

    /** Clés des services dont un motif correspond. */
    public static function match($subject, array $rules)
    {
        $keys = [];
        if ($subject === '' || $subject === null) {
            return $keys;
        }
        foreach ($rules as $key => $rule) {
            foreach ($rule['patterns'] as $pattern) {
                if (@preg_match('#' . str_replace('#', '\#', $pattern) . '#i', $subject)) {
                    $keys[] = $key;
                    break;
                }
            }
        }

        return $keys;
    }

    private static function blocking(array $keys, array $rules)
    {
        $out = [];
        foreach ($keys as $key) {
            if (CoolConsentCatalog::isBlocking($rules[$key]['category'])) {
                $out[] = $key;
            }
        }

        return $out;
    }

    /** Relève le domaine d'une ressource tierce. */
    private static function note(array &$found, $src, $kind, array $keys, array $hosts)
    {
        $url = strpos($src, '//') === 0 ? 'https:' . $src : $src;
        $host = strtolower((string) parse_url(html_entity_decode($url), PHP_URL_HOST));
        if ($host === '' || in_array($host, $hosts, true)) {
            return;
        }
        if (!isset($found['hosts'][$host])) {
            $found['hosts'][$host] = ['kind' => $kind, 'services' => []];
        }
        $found['hosts'][$host]['services'] = array_values(array_unique(array_merge($found['hosts'][$host]['services'], $keys)));
    }

    /** Valeur d'un attribut (null si absent). */
    public static function attr($attrs, $name)
    {
        if (!preg_match('#(?:^|\s)' . $name . '\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))#i', $attrs, $m)) {
            return preg_match('#(?:^|\s)' . $name . '(?=\s|$)#i', $attrs) ? '' : null;
        }

        return isset($m[3]) ? $m[3] : (isset($m[2]) ? $m[2] : $m[1]);
    }

    private static function dropAttr($attrs, $name)
    {
        return preg_replace('#\s' . $name . '\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)#i', '', $attrs);
    }
}
