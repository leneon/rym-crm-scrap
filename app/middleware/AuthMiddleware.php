<?php
require_once __DIR__ . '/../../vendor/autoload.php';
// require_once "../config/config.php";

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class AuthMiddleware
{
    private static function extractAuthHeader(): ?string
    {
        // Récupère les en-têtes dans tous les cas possibles, insensible à la casse
        $h = array_change_key_case(getallheaders(), CASE_LOWER);

        $raw = $h['authorization']
            ?? ($_SERVER['HTTP_AUTHORIZATION'] ?? null)
            ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? null);

        if (!$raw) return null;

        // Supprime "Bearer", guillemets, espaces, tabulations
        $raw = preg_replace('/^Bearer\s+/i', '', $raw);
        return trim($raw, " \t\n\r\0\x0B\"'");
    }

    public static function checkToken(): void
    {
        $token = self::extractAuthHeader();
        if (!$token) {
            http_response_code(401);
            echo json_encode(['error' => 'Token manquant']);
            exit;
        }

        try {
            JWT::decode($token, new Key(JWT_SECRET, 'HS256'));
        } catch (Throwable $e) {
            http_response_code(401);
            echo json_encode(['error' => 'Token invalide']);
            exit;
        }
    }

    public static function getUserFromToken(): ?object
    {
        $token = self::extractAuthHeader();
        if (!$token) return null;

        try {
            return JWT::decode($token, new Key(JWT_SECRET, 'HS256'));
        } catch (Throwable $e) {
            // Token corrompu ou expiré ➜ on retourne null, le contrôleur décidera
            return null;
        }
    }
}
