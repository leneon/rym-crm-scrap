<?php
/**
 * ScraperApiAuth.php — Authentification Bearer pour les API appelées par le scraper (V1 / V2)
 * ============================================================================================
 * Même pratique que public/json/scraper/push_document.php :
 *   - en-tête Authorization: Bearer <SCRAPER_API_KEY> (préfixe Bearer insensible à la casse)
 *   - comparaison timing-safe via hash_equals()
 *   - fallbacks Apache (REDIRECT_HTTP_AUTHORIZATION, apache_request_headers)
 *
 * Ne pas inclure ce fichier avant app/config/config.php si vous utilisez le define SCRAPER_API_KEY.
 */

/**
 * Valeur attendue : constante CRM ou variable d'environnement (même logique que saveArrete historique).
 */
function scraper_api_expected_key(): string
{
    if (defined('SCRAPER_API_KEY') && SCRAPER_API_KEY !== '') {
        return (string) SCRAPER_API_KEY;
    }
    $env = $_ENV['SCRAPER_API_KEY'] ?? '';
    return is_string($env) ? $env : '';
}

/**
 * Lit l'en-tête Authorization brut (telle qu'envoyée par le client).
 */
function scraper_api_collect_authorization_header(): string
{
    if (!empty($_SERVER['HTTP_AUTHORIZATION'])) {
        return trim((string) $_SERVER['HTTP_AUTHORIZATION']);
    }
    if (!empty($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
        return trim((string) $_SERVER['REDIRECT_HTTP_AUTHORIZATION']);
    }
    if (function_exists('apache_request_headers')) {
        $headers = apache_request_headers();
        if (is_array($headers)) {
            foreach ($headers as $name => $value) {
                if (strcasecmp((string) $name, 'Authorization') === 0) {
                    return trim((string) $value);
                }
            }
        }
    }
    return '';
}

/**
 * Extrait le jeton après "Bearer " (insensible à la casse sur "Bearer").
 */
function scraper_api_parse_bearer_token(string $authHeader): string
{
    if (preg_match('/^Bearer\s+(.+)$/i', trim($authHeader), $m)) {
        return trim($m[1]);
    }
    return '';
}

/**
 * Vérifie le Bearer scraper. En cas d'échec : réponse JSON + exit (comme push_document.php).
 *
 * @param bool $discardOutputBuffers Si true, vide les buffers sortie (ex. saveArretesBatch + ob_start).
 */
function scraper_api_require_bearer(bool $discardOutputBuffers = false): void
{
    if ($discardOutputBuffers) {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
    }

    $expected = scraper_api_expected_key();
    if ($expected === '') {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => 'SCRAPER_API_KEY non configuré dans config.php']);
        exit;
    }

    $token = scraper_api_parse_bearer_token(scraper_api_collect_authorization_header());

    if ($token === '' || !hash_equals($expected, $token)) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => 'Token invalide ou manquant.']);
        exit;
    }
}
