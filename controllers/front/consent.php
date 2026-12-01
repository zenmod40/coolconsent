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
 * Reçoit le choix d'un visiteur envoyé par la bannière (POST JSON, même origine) :
 * {"uid": "32 hex", "version": 3, "allowed": ["ga4"], "denied": ["metapixel"]}
 * Aucune adresse IP ni navigateur n'est conservé.
 */
class CoolConsentConsentModuleFrontController extends ModuleFrontController
{
    public function postProcess()
    {
        $this->reply($this->handle());
    }

    private function handle()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->sameOrigin()) {
            return 403;
        }
        $body = json_decode((string) file_get_contents('php://input', false, null, 0, 8192), true);
        if (!is_array($body) || !isset($body['uid'], $body['version']) || !preg_match('/^[a-f0-9]{32}$/', (string) $body['uid'])) {
            return 400;
        }
        $lists = [];
        foreach (['allowed', 'denied'] as $name) {
            $lists[$name] = [];
            foreach (isset($body[$name]) && is_array($body[$name]) ? array_slice($body[$name], 0, 100) : [] as $key) {
                if (is_string($key) && preg_match('/^[a-z0-9_]{1,64}$/', $key)) {
                    $lists[$name][] = $key;
                }
            }
        }
        if (!$lists['allowed'] && !$lists['denied']) {
            return 400;
        }

        return $this->module->recordChoice((string) $body['uid'], (int) $body['version'], $lists['allowed'], $lists['denied']) ? 204 : 429;
    }

    /** La requête vient d'une page de la boutique (en-tête Origin, ou Referer à défaut). */
    private function sameOrigin()
    {
        $from = isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : (isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '');
        $host = strtolower((string) parse_url($from, PHP_URL_HOST));
        $port = parse_url($from, PHP_URL_PORT);
        if ($port) {
            $host .= ':' . $port;
        }

        return $host !== '' && in_array($host, [strtolower(Tools::getShopDomain(false)), strtolower(Tools::getShopDomainSsl(false))], true);
    }

    private function reply($code)
    {
        http_response_code($code);
        header('Cache-Control: no-store');
        header('Content-Type: text/plain; charset=utf-8');
        exit;
    }
}
