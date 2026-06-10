<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Methods: POST, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit;
}

$rootPath = dirname(dirname(dirname(__DIR__)));
require_once $rootPath . '/app/config/config.php';

$crmBootstrapFiles = [
    '/app/libraries/Database.php',
    '/app/libraries/Utils.php',
    '/app/libraries/Role.php',
    '/app/libraries/Model.php',
    '/app/models/CompanyGroup.php',
];

foreach ($crmBootstrapFiles as $relativePath) {
    $absolutePath = $rootPath . $relativePath;
    if (file_exists($absolutePath)) {
        require_once $absolutePath;
    }
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    @session_start();
}

function crmSocialLookupJson(bool $success, array $data = [], string $message = '', int $httpCode = 200): void
{
    http_response_code($httpCode);
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function crmSocialLookupText($value): string
{
    return trim((string)($value ?? ''));
}

function crmSocialLookupBool($value): bool
{
    if (is_bool($value)) {
        return $value;
    }
    $value = strtolower(trim((string)($value ?? '')));
    return in_array($value, ['1', 'true', 'yes', 'oui', 'on'], true);
}

function crmSocialLookupConnectedUserMeta(): array
{
    $roleUser = class_exists('Role') && method_exists('Role', 'connectedUser') ? Role::connectedUser() : null;
    $sessionUser = (isset($_SESSION) && isset($_SESSION['connectedUser'])) ? $_SESSION['connectedUser'] : null;
    $user = $roleUser ?: $sessionUser;

    return [
        'id' => (int)($user->idUtilisateur ?? 0),
        'name' => crmSocialLookupText($user->fullName ?? 'Système') ?: 'Système'
    ];
}

function crmSocialLookupInsertHistory(string $action, int $companyId = 0, int $contactId = 0): bool
{
    $action = crmSocialLookupText($action);
    if ($action === '' || !class_exists('Database')) {
        return false;
    }

    $user = crmSocialLookupConnectedUserMeta();

    if (function_exists('createHistoriqueGroup')) {
        try {
            return (bool) createHistoriqueGroup(
                $action,
                $user['name'],
                $user['id'],
                $contactId > 0 ? $contactId : '',
                $companyId > 0 ? $companyId : ''
            );
        } catch (Throwable $e) {
        }
    }

    try {
        $db = new Database();
        $db->query('SHOW COLUMNS FROM wbccgroup_history');
        $rawColumns = $db->resultSet();
        $available = [];
        foreach ($rawColumns as $columnRow) {
            $field = '';
            if (is_object($columnRow) && isset($columnRow->Field)) {
                $field = (string)$columnRow->Field;
            } elseif (is_array($columnRow) && isset($columnRow['Field'])) {
                $field = (string)$columnRow['Field'];
            }
            if ($field !== '') {
                $available[] = $field;
            }
        }

        if (empty($available)) {
            return false;
        }

        $columns = [];
        $values = [];
        $bindings = [];

        if (in_array('action', $available, true)) {
            $columns[] = 'action';
            $values[] = ':action';
            $bindings[':action'] = $action;
        }
        if (in_array('nomComplet', $available, true)) {
            $columns[] = 'nomComplet';
            $values[] = ':nomComplet';
            $bindings[':nomComplet'] = $user['name'];
        }
        if (in_array('dateAction', $available, true)) {
            $columns[] = 'dateAction';
            $values[] = 'CURRENT_TIMESTAMP()';
        }
        if (in_array('heureAction', $available, true)) {
            $columns[] = 'heureAction';
            $values[] = 'NOW()';
        }
        if (in_array('idUtilisateurF', $available, true)) {
            $columns[] = 'idUtilisateurF';
            $values[] = ':idUtilisateurF';
            $bindings[':idUtilisateurF'] = $user['id'];
        }
        if ($companyId > 0 && in_array('idCompanyF', $available, true)) {
            $columns[] = 'idCompanyF';
            $values[] = ':idCompanyF';
            $bindings[':idCompanyF'] = $companyId;
        }
        if ($contactId > 0 && in_array('idContactF', $available, true)) {
            $columns[] = 'idContactF';
            $values[] = ':idContactF';
            $bindings[':idContactF'] = $contactId;
        }

        if (empty($columns)) {
            return false;
        }

        $db->query('INSERT INTO wbccgroup_history (' . implode(', ', $columns) . ') VALUES (' . implode(', ', $values) . ')');
        foreach ($bindings as $bindKey => $bindValue) {
            $db->bind($bindKey, $bindValue, null);
        }
        return (bool)$db->execute();
    } catch (Throwable $e) {
        return false;
    }
}

function crmSocialLookupCacheIdentity(array $context): string
{
    $identity = [
        'companyId' => (int)($context['companyId'] ?? 0),
        'name' => crmSocialLookupNormalizeName($context['name'] ?? ''),
        'city' => crmSocialLookupNormalizeName($context['city'] ?? ''),
        'siret' => crmSocialLookupDigits($context['siret'] ?? ''),
        'siren' => crmSocialLookupDigits($context['siren'] ?? ''),
        'naf' => strtoupper(crmSocialLookupText($context['naf'] ?? '')),
    ];

    return sha1(json_encode($identity, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

function crmSocialLookupSessionCacheGet(string $identity): ?array
{
    $bucket = (isset($_SESSION['crm_company_social_lookup_cache']) && is_array($_SESSION['crm_company_social_lookup_cache']))
        ? $_SESSION['crm_company_social_lookup_cache']
        : [];
    $item = isset($bucket[$identity]) && is_array($bucket[$identity]) ? $bucket[$identity] : null;
    if (!$item) {
        return null;
    }

    $savedAt = strtotime((string)($item['stored_at'] ?? ''));
    if ($savedAt <= 0 || (time() - $savedAt) > 1209600) {
        unset($_SESSION['crm_company_social_lookup_cache'][$identity]);
        return null;
    }

    if (empty($item['data']) || !is_array($item['data'])) {
        return null;
    }

    return $item;
}

function crmSocialLookupSessionCachePut(string $identity, array $data): void
{
    if (!isset($_SESSION['crm_company_social_lookup_cache']) || !is_array($_SESSION['crm_company_social_lookup_cache'])) {
        $_SESSION['crm_company_social_lookup_cache'] = [];
    }

    $_SESSION['crm_company_social_lookup_cache'][$identity] = [
        'stored_at' => date('c'),
        'data' => $data,
    ];

    if (count($_SESSION['crm_company_social_lookup_cache']) > 40) {
        $_SESSION['crm_company_social_lookup_cache'] = array_slice($_SESSION['crm_company_social_lookup_cache'], -40, null, true);
    }
}

function crmSocialLookupFirstText(...$values): string
{
    foreach ($values as $value) {
        $text = crmSocialLookupText($value);
        if ($text !== '') {
            return $text;
        }
    }
    return '';
}

function crmSocialLookupDigits($value): string
{
    return preg_replace('/\D+/', '', crmSocialLookupText($value));
}

function crmSocialLookupUrl($value): string
{
    $value = crmSocialLookupText($value);
    if ($value === '') {
        return '';
    }
    if (preg_match('#^https?://#i', $value)) {
        return $value;
    }
    return 'https://' . ltrim($value, '/');
}

function crmSocialLookupNormalizeEmail($value): string
{
    $value = strtolower(crmSocialLookupText($value));
    if ($value === '' || !filter_var($value, FILTER_VALIDATE_EMAIL)) {
        return '';
    }
    if (preg_match('/^(noreply|no-reply|donotreply|do-not-reply)@/i', $value)) {
        return '';
    }
    return $value;
}

function crmSocialLookupNormalizePhone($value): string
{
    $raw = crmSocialLookupText($value);
    if ($raw === '') {
        return '';
    }

    $digits = preg_replace('/[^\d+]/', '', $raw);
    if ($digits === '') {
        return '';
    }

    if (preg_match('/^\+33\d{9}$/', $digits)) {
        return '0' . substr($digits, -9);
    }
    if (preg_match('/^33\d{9}$/', $digits)) {
        return '0' . substr($digits, -9);
    }
    if (preg_match('/^\d{9}$/', $digits)) {
        return '0' . $digits;
    }
    if (preg_match('/^0\d{9}$/', $digits)) {
        return $digits;
    }

    return $digits;
}

function crmSocialLookupWhatsAppPhoneFromUrl(string $value): string
{
    $value = crmSocialLookupText($value);
    if ($value === '') {
        return '';
    }

    if (preg_match('~(?:wa\.me/|phone=)(\+?\d{6,15})~i', $value, $matches)) {
        return crmSocialLookupNormalizePhone($matches[1]);
    }

    if (preg_match('~(\+?\d{6,15})~', $value, $matches)) {
        return crmSocialLookupNormalizePhone($matches[1]);
    }

    return '';
}

function crmSocialLookupSkypeHandleFromUrl(string $value): string
{
    $value = crmSocialLookupText($value);
    if ($value === '') {
        return '';
    }

    if (preg_match('~skype:([^?&#"\'>\s]+)~i', $value, $matches)) {
        return crmSocialLookupText($matches[1]);
    }

    return '';
}

function crmSocialLookupUniqueValues(array $values): array
{
    $items = [];
    foreach ($values as $value) {
        $text = crmSocialLookupText($value);
        if ($text === '') {
            continue;
        }
        $items[$text] = $text;
    }
    return array_values($items);
}

function crmSocialLookupCleanStreetAddress(string $address, string $postalCode = '', string $city = ''): string
{
    $address = preg_replace('/\s+/', ' ', crmSocialLookupText($address));
    if ($address === '') {
        return '';
    }

    $postalCode = crmSocialLookupText($postalCode);
    $city = crmSocialLookupText($city);

    if ($postalCode !== '' && $city !== '') {
        $pattern = '/(?:,?\s*' . preg_quote($postalCode, '/') . '\s+' . preg_quote($city, '/') . ')$/iu';
        $address = preg_replace($pattern, '', $address);
    }

    if ($postalCode !== '') {
        $address = preg_replace('/(?:,?\s*' . preg_quote($postalCode, '/') . ')$/iu', '', $address);
    }

    return trim(preg_replace('/\s+/', ' ', rtrim($address, ',;')));
}

function crmSocialLookupNormalizeName($value): string
{
    $value = crmSocialLookupText($value);
    if ($value === '') {
        return '';
    }
    $value = mb_strtolower($value, 'UTF-8');
    $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
    if ($converted !== false) {
        $value = $converted;
    }
    $value = preg_replace('/[^a-z0-9]+/', ' ', $value);
    return trim(preg_replace('/\s+/', ' ', $value));
}

function crmSocialLookupIsMairieContext(array $context, array $registry): bool
{
    $nafCandidates = [
        crmSocialLookupText($context['naf'] ?? ''),
        crmSocialLookupText($registry['activite_principale'] ?? ''),
    ];

    $nafMatch = false;
    foreach ($nafCandidates as $nafCandidate) {
        $normalizedNaf = strtoupper(str_replace(' ', '', $nafCandidate));
        if (in_array($normalizedNaf, ['84.11Z', '8411Z', '84.11', '8411'], true)) {
            $nafMatch = true;
            break;
        }
    }

    if (!$nafMatch) {
        return false;
    }

    $nameCandidates = [
        crmSocialLookupText($context['name'] ?? ''),
        crmSocialLookupText($context['enseigne'] ?? ''),
        crmSocialLookupText($registry['nom'] ?? ''),
        crmSocialLookupText($registry['enseigne'] ?? ''),
    ];

    foreach ($nameCandidates as $candidate) {
        $normalized = ' ' . crmSocialLookupNormalizeName($candidate) . ' ';
        if (strpos($normalized, ' mairie ') !== false
            || strpos($normalized, ' commune de ') !== false
            || strpos($normalized, ' ville de ') !== false
            || strpos($normalized, ' hotel de ville ') !== false) {
            return true;
        }
    }

    return false;
}

function crmSocialLookupHttpJson(string $url, array $headers = [], $body = null, string $method = 'GET', int $timeout = 25): array
{
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, strtoupper($method));
    curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 CRM Social Lookup/1.0');

    if (!empty($headers)) {
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    }
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, is_string($body) ? $body : json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    $raw = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $contentType = (string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
    $error = curl_error($ch);
    curl_close($ch);

    return [
        'ok' => $error === '' && $httpCode >= 200 && $httpCode < 300,
        'http_code' => $httpCode,
        'error' => $error,
        'raw' => $raw,
        'content_type' => $contentType,
        'json' => is_string($raw) ? json_decode($raw, true) : null,
    ];
}

function crmSocialLookupHttpText(string $url, array $headers = [], int $timeout = 7): array
{
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 CRM Social Lookup/1.0');
    curl_setopt($ch, CURLOPT_HTTPHEADER, array_merge([
        'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8'
    ], $headers));

    $raw = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $contentType = (string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
    $error = curl_error($ch);
    curl_close($ch);

    return [
        'ok' => $error === '' && $httpCode >= 200 && $httpCode < 400,
        'http_code' => $httpCode,
        'error' => $error,
        'raw' => is_string($raw) ? substr($raw, 0, 250000) : '',
        'content_type' => $contentType,
    ];
}

function crmSocialLookupDepartmentFromPostalCode(string $postalCode): string
{
    $digits = crmSocialLookupDigits($postalCode);
    if (strlen($digits) < 2) {
        return '';
    }
    $dom = ['971', '972', '973', '974', '976'];
    $first3 = substr($digits, 0, 3);
    if (in_array($first3, $dom, true)) {
        return $first3;
    }
    return substr($digits, 0, 2);
}

function crmSocialLookupNormalizeApe($value): string
{
    $value = strtoupper(str_replace(' ', '', crmSocialLookupText($value)));
    if ($value === '') {
        return '';
    }
    if (preg_match('/^(\d{2})\.(\d{2})([A-Z])$/', $value, $matches) === 1) {
        return $matches[1] . '.' . $matches[2] . $matches[3];
    }
    if (preg_match('/^(\d{2})(\d{2})([A-Z])$/', $value, $matches) === 1) {
        return $matches[1] . '.' . $matches[2] . $matches[3];
    }
    return '';
}

function crmSocialLookupRegistryActivityTrusted(array $context, string $resolvedName, string $resolvedCity, string $resolvedPostalCode, string $resolvedSiret, string $resolvedSiren, string $ape, int $score): bool
{
    if (crmSocialLookupNormalizeApe($ape) === '') {
        return false;
    }

    $targetSiret = crmSocialLookupDigits($context['siret'] ?? '');
    $targetSiren = crmSocialLookupDigits($context['siren'] ?? '');
    $targetPostalCode = crmSocialLookupDigits($context['postal_code'] ?? '');
    $targetName = crmSocialLookupNormalizeName($context['name'] ?? '');
    $targetCity = crmSocialLookupNormalizeName($context['city'] ?? '');

    if ($targetSiret !== '' && $targetSiret === crmSocialLookupDigits($resolvedSiret)) {
        return true;
    }
    if ($targetSiren !== '' && $targetSiren === crmSocialLookupDigits($resolvedSiren)) {
        return true;
    }

    $resolvedNameNormalized = crmSocialLookupNormalizeName($resolvedName);
    $resolvedCityNormalized = crmSocialLookupNormalizeName($resolvedCity);
    $resolvedPostalDigits = crmSocialLookupDigits($resolvedPostalCode);

    $nameStrong = false;
    if ($targetName !== '' && $resolvedNameNormalized !== '') {
        similar_text($targetName, $resolvedNameNormalized, $namePercent);
        $nameStrong = ($targetName === $resolvedNameNormalized) || ($namePercent >= 92);
    }

    $cityStrong = $targetCity !== '' && $resolvedCityNormalized !== '' && $targetCity === $resolvedCityNormalized;
    $postalStrong = $targetPostalCode !== '' && $resolvedPostalDigits !== '' && $targetPostalCode === $resolvedPostalDigits;

    if ($nameStrong && $postalStrong && $score >= 45) {
        return true;
    }
    if ($nameStrong && $cityStrong && $score >= 55) {
        return true;
    }

    return false;
}

function crmSocialLookupBestRegistryMatch(array $results, array $context): ?array
{
    if (empty($results)) {
        return null;
    }

    $targetName = crmSocialLookupNormalizeName($context['name'] ?? '');
    $targetCity = crmSocialLookupNormalizeName($context['city'] ?? '');
    $targetSiret = crmSocialLookupDigits($context['siret'] ?? '');
    $targetSiren = crmSocialLookupDigits($context['siren'] ?? '');

    $best = null;
    $bestScore = -1;

    foreach ($results as $row) {
        if (!is_array($row)) {
            continue;
        }

        $candidateSiren = crmSocialLookupDigits($row['siren'] ?? '');
        $siege = is_array($row['siege'] ?? null) ? $row['siege'] : [];
        $matching = is_array($row['matching_etablissements'][0] ?? null) ? $row['matching_etablissements'][0] : [];
        $candidateSiret = crmSocialLookupDigits(($siege['siret'] ?? '') ?: ($matching['siret'] ?? ''));
        $candidateName = crmSocialLookupNormalizeName(($row['nom_complet'] ?? '') ?: ($row['nom_raison_sociale'] ?? '') ?: ($row['nom'] ?? ''));
        $candidateCity = crmSocialLookupNormalizeName(($siege['libelle_commune'] ?? '') ?: ($matching['libelle_commune'] ?? ''));

        $score = 0;
        if ($targetSiret !== '' && $candidateSiret === $targetSiret) {
            $score += 100;
        }
        if ($targetSiren !== '' && $candidateSiren === $targetSiren) {
            $score += 90;
        }
        if ($targetName !== '' && $candidateName !== '') {
            similar_text($targetName, $candidateName, $percent);
            $score += (int) round($percent / 4);
            if ($targetName === $candidateName) {
                $score += 20;
            }
        }
        if ($targetCity !== '' && $candidateCity !== '' && $targetCity === $candidateCity) {
            $score += 12;
        }
        if (($row['etat_administratif'] ?? '') === 'A') {
            $score += 5;
        }

        if ($score > $bestScore) {
            $bestScore = $score;
            $best = $row;
            $best['__score'] = $score;
        }
    }

    return $best;
}

function crmSocialLookupRegistry(array $context): array
{
    $queries = [];
    $siret = crmSocialLookupDigits($context['siret'] ?? '');
    $siren = crmSocialLookupDigits($context['siren'] ?? '');
    $name = crmSocialLookupText($context['name'] ?? '');
    $city = crmSocialLookupText($context['city'] ?? '');

    if ($siret !== '') {
        $queries[] = $siret;
    }
    if ($siren !== '') {
        $queries[] = $siren;
    }
    if ($name !== '') {
        $queries[] = trim($name . ' ' . $city);
        $queries[] = $name;
    }

    $results = [];
    foreach (array_values(array_unique(array_filter($queries))) as $query) {
        $url = 'https://recherche-entreprises.api.gouv.fr/search?q=' . rawurlencode($query) . '&per_page=6&page=1';
        $response = crmSocialLookupHttpJson($url, ['Accept: application/json']);
        if (!empty($response['json']['results']) && is_array($response['json']['results'])) {
            foreach ($response['json']['results'] as $row) {
                if (is_array($row)) {
                    $results[] = $row;
                }
            }
        }
    }

    $best = crmSocialLookupBestRegistryMatch($results, $context);
    if (!$best) {
        return [
            'found' => false,
            'source' => 'recherche-entreprises',
            'apply' => []
        ];
    }

    $siege = is_array($best['siege'] ?? null) ? $best['siege'] : [];
    $matching = is_array($best['matching_etablissements'][0] ?? null) ? $best['matching_etablissements'][0] : [];
    $address = crmSocialLookupCleanStreetAddress(crmSocialLookupText($siege['adresse'] ?? ''), crmSocialLookupText($siege['code_postal'] ?? ''), crmSocialLookupText($siege['libelle_commune'] ?? ''));
    $postalCode = crmSocialLookupText($siege['code_postal'] ?? '');
    $city = crmSocialLookupText($siege['libelle_commune'] ?? '');
    $website = crmSocialLookupText($best['site_web'] ?? '');
    $name = crmSocialLookupText(($best['nom_complet'] ?? '') ?: ($best['nom_raison_sociale'] ?? '') ?: ($best['nom'] ?? ''));
    $commercialName = crmSocialLookupFirstText(
        $best['nom_commercial'] ?? '',
        $best['enseigne'] ?? '',
        $best['sigle'] ?? '',
        $siege['nom_commercial'] ?? '',
        $siege['enseigne_1'] ?? '',
        $siege['enseigne_2'] ?? '',
        $siege['enseigne_3'] ?? '',
        $siege['sigle'] ?? ''
    );
    if (mb_strtolower($commercialName, 'UTF-8') === mb_strtolower($name, 'UTF-8')) {
        $commercialName = '';
    }
    $address2 = crmSocialLookupFirstText(
        $siege['complement_adresse'] ?? '',
        $siege['complementAdresse'] ?? '',
        $siege['complement'] ?? '',
        $best['complement_adresse'] ?? '',
        $best['complementAdresse'] ?? ''
    );
    $country = crmSocialLookupFirstText(
        $siege['libelle_pays_etranger'] ?? '',
        $siege['pays'] ?? '',
        $best['libelle_pays_etranger'] ?? '',
        $best['pays'] ?? ''
    );
    if ($country === '' && ($postalCode !== '' || $city !== '' || $address !== '')) {
        $country = 'France';
    }
$siren = crmSocialLookupDigits($best['siren'] ?? '');
$siret = crmSocialLookupDigits(($siege['siret'] ?? '') ?: ($matching['siret'] ?? ''));
$ape = crmSocialLookupNormalizeApe(crmSocialLookupFirstText(
    $best['activite_principale'] ?? '',
    $best['code_ape'] ?? '',
    $siege['activite_principale'] ?? '',
    $siege['code_ape'] ?? '',
    $matching['activite_principale'] ?? '',
    $matching['code_ape'] ?? ''
));
$activite = crmSocialLookupFirstText(
    $best['libelle_activite_principale'] ?? '',
    $best['libelle_ape'] ?? '',
    $siege['libelle_activite_principale'] ?? '',
    $siege['libelle_ape'] ?? '',
    $matching['libelle_activite_principale'] ?? '',
    $matching['libelle_ape'] ?? '',
    $best['section_activite_principale'] ?? ''
);
    $dateCreation = crmSocialLookupText($best['date_creation'] ?? '');
if ($dateCreation !== '' && strlen($dateCreation) >= 10) {
    $dateCreation = substr($dateCreation, 0, 10);
}

$activityTrusted = crmSocialLookupRegistryActivityTrusted(
    $context,
    $name,
    $city,
    $postalCode,
    $siret,
    $siren,
    $ape,
    (int)($best['__score'] ?? 0)
);

if (!$activityTrusted) {
    $ape = '';
    $activite = '';
}

return [
        'found' => true,
        'source' => 'recherche-entreprises',
        'score' => (int) ($best['__score'] ?? 0),
        'nom' => $name,
        'enseigne' => $commercialName,
        'siren' => $siren,
        'siret' => $siret,
        'etat_administratif' => crmSocialLookupText($best['etat_administratif'] ?? ''),
        'etat_administratif_label' => (($best['etat_administratif'] ?? '') === 'A') ? 'Active' : (((string) ($best['etat_administratif'] ?? '') === 'C') ? 'Cessée' : crmSocialLookupText($best['etat_administratif'] ?? '')),
        'activite_principale' => $ape,
        'libelle_activite_principale' => $activite,
        'activity_trusted' => $activityTrusted,
        'activity_message' => $activityTrusted ? '' : 'Code APE / secteur non confirmés avec une fiabilité suffisante.',
        'forme_juridique' => crmSocialLookupText(($best['nature_juridique'] ?? '') ?: ($best['forme_juridique'] ?? '')),
        'date_creation' => $dateCreation,
        'tranche_effectif_salarie' => crmSocialLookupText($best['tranche_effectif_salarie'] ?? ''),
        'adresse_complete' => trim($address . ($postalCode !== '' ? ' ' . $postalCode : '') . ($city !== '' ? ' ' . $city : '')),
        'address' => $address,
        'address_2' => $address2,
        'postal_code' => $postalCode,
        'city' => $city,
        'ville_rcs' => $city,
        'department' => crmSocialLookupDepartmentFromPostalCode($postalCode),
        'region' => crmSocialLookupText($siege['libelle_region'] ?? ''),
        'country' => $country,
        'website' => $website,
        'apply' => array_filter([
            'name' => $name,
            'enseigne' => $commercialName,
            'numeroRCS' => $siren,
            'numeroSiret' => $siret,
            'villeRCS' => $city,
            'siccode' => $ape,
            'dateCreationJuridique' => $dateCreation,
            'businessLine1' => $address,
            'businessLine2' => $address2,
            'businessPostalCode' => $postalCode,
            'businessCity' => $city,
            'businessState' => crmSocialLookupDepartmentFromPostalCode($postalCode),
            'region' => crmSocialLookupText($siege['libelle_region'] ?? ''),
            'pays' => $country,
            'industry' => $activite,
            'metier' => $activite,
            'webaddress' => $website,
        ], static function ($value) {
            return crmSocialLookupText($value) !== '';
        })
    ];
}

function crmSocialLookupOpenAiKey(): string
{
    if (defined('OPENAI_API_KEY') && crmSocialLookupText(OPENAI_API_KEY) !== '') {
        return crmSocialLookupText(OPENAI_API_KEY);
    }
    if (defined('openaiKey') && crmSocialLookupText(openaiKey) !== '') {
        return crmSocialLookupText(openaiKey);
    }
    return crmSocialLookupText(getenv('OPENAI_API_KEY'));
}

function crmSocialLookupExtractResponseText(array $response): string
{
    if (!empty($response['output_text']) && is_string($response['output_text'])) {
        return $response['output_text'];
    }
    if (!empty($response['output']) && is_array($response['output'])) {
        foreach ($response['output'] as $item) {
            if (!empty($item['content']) && is_array($item['content'])) {
                foreach ($item['content'] as $content) {
                    if (isset($content['text']) && is_string($content['text'])) {
                        return $content['text'];
                    }
                }
            }
        }
    }
    return '';
}

function crmSocialLookupExtractSources(array $response): array
{
    $items = [];
    if (empty($response['output']) || !is_array($response['output'])) {
        return $items;
    }

    foreach ($response['output'] as $outputItem) {
        if (($outputItem['type'] ?? '') !== 'web_search_call') {
            continue;
        }
        $sources = $outputItem['action']['sources'] ?? [];
        if (!is_array($sources)) {
            continue;
        }
        foreach ($sources as $source) {
            $url = crmSocialLookupText($source['url'] ?? '');
            if ($url === '') {
                continue;
            }
            $domain = parse_url($url, PHP_URL_HOST);
            $items[$url] = [
                'title' => crmSocialLookupText($source['title'] ?? $url),
                'url' => $url,
                'domain' => $domain ? preg_replace('/^www\./', '', (string) $domain) : '',
            ];
        }
    }

    return array_values($items);
}

function crmSocialLookupFixedNetworks(): array
{
    return [
        'whatsapp' => 'WhatsApp',
        'skype' => 'Skype',
        'linkedin' => 'LinkedIn',
        'facebook' => 'Facebook',
        'instagram' => 'Instagram',
        'tiktok' => 'TikTok',
        'google_business' => 'Google Business',
        'youtube' => 'YouTube',
    ];
}

function crmSocialLookupSearchUrl(string $network, array $context): string
{
    $name = crmSocialLookupText($context['name'] ?? '');
    $city = crmSocialLookupText($context['city'] ?? '');
    $base = trim($name . ' ' . $city);

    switch ($network) {
        case 'whatsapp':
            $query = '"' . $base . '" (whatsapp OR wa.me OR "WhatsApp Business")';
            return 'https://www.google.com/search?q=' . rawurlencode($query);
        case 'skype':
            $query = '"' . $base . '" skype';
            return 'https://www.google.com/search?q=' . rawurlencode($query);
        case 'linkedin':
            $query = 'site:linkedin.com/company "' . $base . '"';
            return 'https://www.google.com/search?q=' . rawurlencode($query);
        case 'facebook':
            $query = 'site:facebook.com "' . $base . '"';
            return 'https://www.google.com/search?q=' . rawurlencode($query);
        case 'instagram':
            $query = 'site:instagram.com "' . $base . '"';
            return 'https://www.google.com/search?q=' . rawurlencode($query);
        case 'tiktok':
            $query = 'site:tiktok.com "' . $base . '"';
            return 'https://www.google.com/search?q=' . rawurlencode($query);
        case 'youtube':
            $query = 'site:youtube.com "' . $base . '"';
            return 'https://www.google.com/search?q=' . rawurlencode($query);
        case 'google_business':
            return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($base);
        case 'municipal_portal':
            $query = '"' . $base . '" ("arretes municipaux" OR "actes administratifs" OR "recueil des actes administratifs" OR "publication des actes")';
            return 'https://www.google.com/search?q=' . rawurlencode($query);
        case 'website':
            $query = '"' . $base . '" site officiel';
            return 'https://www.google.com/search?q=' . rawurlencode($query);
        default:
            return '';
    }
}

function crmSocialLookupFallbackProfiles(array $context): array
{
    $profiles = [];
    $website = crmSocialLookupUrl($context['website'] ?? '');
    if ($website !== '') {
        $profiles[] = [
            'network' => 'website',
            'label' => 'Site officiel',
            'url' => $website,
            'status' => 'found',
            'confidence' => 'Moyenne',
            'rationale' => 'URL déjà présente sur la fiche CRM.',
            'source_url' => $website,
            'search_url' => crmSocialLookupSearchUrl('website', $context),
        ];
    }

    foreach (crmSocialLookupFixedNetworks() as $network => $label) {
        $profiles[] = [
            'network' => $network,
            'label' => $label,
            'url' => '',
            'status' => 'not_found',
            'confidence' => '',
            'rationale' => 'Non trouvé',
            'source_url' => '',
            'search_url' => crmSocialLookupSearchUrl($network, $context),
        ];
    }

    return $profiles;
}

function crmSocialLookupOpenAi(array $context, array $registry): array
{
    $apiKey = crmSocialLookupOpenAiKey();
    if ($apiKey === '') {
        return ['success' => false, 'message' => 'Clé OpenAI absente'];
    }

    $companyName = crmSocialLookupText($context['name'] ?? '');
    $city = crmSocialLookupText($context['city'] ?? '');
    $address = trim(crmSocialLookupText($context['address'] ?? '') . ' ' . crmSocialLookupText($context['postal_code'] ?? ''));
    $website = crmSocialLookupText($context['website'] ?? '');
    $siret = crmSocialLookupDigits($context['siret'] ?? '');
    $siren = crmSocialLookupDigits($context['siren'] ?? '');
    $industry = crmSocialLookupText($context['industry'] ?? '');

    $registryContext = !empty($registry['found'])
        ? "Registre public trouvé :\n- Nom officiel : {$registry['nom']}\n- Enseigne : {$registry['enseigne']}\n- SIREN : {$registry['siren']}\n- SIRET : {$registry['siret']}\n- Adresse : {$registry['adresse_complete']}\n- NAF : {$registry['activite_principale']}\n- Activité : {$registry['libelle_activite_principale']}\n- Site déjà connu : {$registry['website']}"
        : 'Aucun match certain dans le registre public.';

    $isMairieContext = crmSocialLookupIsMairieContext($context, $registry);
    $mairieInstructions = $isMairieContext
        ? "Cas spécial mairie / commune détecté : cherche aussi l'URL précise du portail ou de la rubrique officielle où sont publiés les arrêtés municipaux / actes administratifs / recueil des actes. Pour les contacts, privilégie et retourne en priorité : le maire, les adjoints, le directeur général des services (DGS), le directeur de cabinet / cabinet du maire, le secrétariat général, l'urbanisme, les services techniques / travaux / patrimoine, la commande publique / marchés publics et la police municipale. Utilise en priorité le site officiel de la mairie, l'organigramme, les pages élus, les annuaires et les pages de services. Si rien n'est fiable, laisse vide."
        : "Si la société n'est pas une mairie / commune, laisse le portail municipal vide.";

    $prompt = <<<PROMPT
Tu enrichis une fiche CRM B2B en France.

Objectif : retrouver des informations cohérentes, vérifiables et réutilisables dans le CRM.
Règles :
- privilégie les pages officielles ou très crédibles ;
- ne jamais inventer de lien, de téléphone, d'email ou de contact ;
- site officiel et profils sociaux : privilégie les pages société officielles, pas les profils personnels ;
- cherche aussi le téléphone standard de la société, l'email général de contact, WhatsApp Business et Skype s'ils sont clairement visibles et officiels ;
- pour les contacts nominatifs, ne renvoie que des personnes clairement attribuables à la société (dirigeant, président, gérant, collaborateur, responsable, etc.) ;
- pour chaque contact nominatif retenu, élargis la recherche à ses profils sociaux publics quand le match personne + société est clair ;
- si le contexte correspond à une mairie / commune, ne te limite pas aux contacts commerciaux : privilégie d'abord le maire, les élus et les responsables de services municipaux nommés ;
- privilégie d'abord LinkedIn, puis X/Twitter, Facebook public, Instagram public, TikTok public ou site professionnel personnel si la correspondance est solide ;
- ne renvoie jamais un profil social ambigu, privé ou sans lien clair avec la société ;
- si l'information n'est pas assez fiable, renvoie une chaîne vide ;
- retourne au maximum 8 contacts ;
- retourne au maximum 4 profils sociaux par contact ;
- si la fiche ressemble à une mairie / commune, cherche aussi le portail officiel de publication des arrêtés / actes administratifs ;
- réponds en français ;
- ne renvoie jamais de texte hors JSON.

Contexte fiche :
- Société : {$companyName}
- Ville : {$city}
- Adresse : {$address}
- Site connu sur la fiche : {$website}
- Téléphone déjà connu : {$context['businessPhone']}
- Email déjà connu : {$context['email']}
- Email 2 déjà connu : {$context['email2']}
- Portail mairie déjà connu : {$context['municipal_portal']}
- SIRET : {$siret}
- SIREN : {$siren}
- Activité : {$industry}

{$registryContext}

{$mairieInstructions}
PROMPT;

    $schema = [
        'type' => 'object',
        'properties' => [
            'official_website' => [
                'type' => 'object',
                'properties' => [
                    'url' => ['type' => 'string'],
                    'status' => ['type' => 'string'],
                    'confidence' => ['type' => 'string'],
                    'rationale' => ['type' => 'string'],
                    'source_url' => ['type' => 'string'],
                ],
                'required' => ['url', 'status', 'confidence', 'rationale', 'source_url'],
                'additionalProperties' => false,
            ],
            'social_profiles' => [
                'type' => 'array',
                'items' => [
                    'type' => 'object',
                    'properties' => [
                        'network' => ['type' => 'string'],
                        'label' => ['type' => 'string'],
                        'url' => ['type' => 'string'],
                        'status' => ['type' => 'string'],
                        'confidence' => ['type' => 'string'],
                        'rationale' => ['type' => 'string'],
                        'source_url' => ['type' => 'string'],
                    ],
                    'required' => ['network', 'label', 'url', 'status', 'confidence', 'rationale', 'source_url'],
                    'additionalProperties' => false,
                ]
            ],
            'official_phone' => ['type' => 'string'],
            'official_email' => ['type' => 'string'],
            'secondary_email' => ['type' => 'string'],
            'municipal_portal' => [
                'type' => 'object',
                'properties' => [
                    'url' => ['type' => 'string'],
                    'status' => ['type' => 'string'],
                    'confidence' => ['type' => 'string'],
                    'rationale' => ['type' => 'string'],
                    'source_url' => ['type' => 'string'],
                ],
                'required' => ['url', 'status', 'confidence', 'rationale', 'source_url'],
                'additionalProperties' => false,
            ],
            'contacts' => [
                'type' => 'array',
                'items' => [
                    'type' => 'object',
                    'properties' => [
                        'full_name' => ['type' => 'string'],
                        'first_name' => ['type' => 'string'],
                        'last_name' => ['type' => 'string'],
                        'role' => ['type' => 'string'],
                        'email' => ['type' => 'string'],
                        'phone' => ['type' => 'string'],
                        'source_url' => ['type' => 'string'],
                        'confidence' => ['type' => 'string'],
                        'rationale' => ['type' => 'string'],
                        'social_profiles' => [
                            'type' => 'array',
                            'items' => [
                                'type' => 'object',
                                'properties' => [
                                    'network' => ['type' => 'string'],
                                    'label' => ['type' => 'string'],
                                    'url' => ['type' => 'string'],
                                    'confidence' => ['type' => 'string'],
                                    'rationale' => ['type' => 'string'],
                                    'source_url' => ['type' => 'string'],
                                ],
                                'required' => ['network', 'label', 'url', 'confidence', 'rationale', 'source_url'],
                                'additionalProperties' => false,
                            ],
                        ],
                    ],
                    'required' => ['full_name', 'first_name', 'last_name', 'role', 'email', 'phone', 'source_url', 'confidence', 'rationale', 'social_profiles'],
                    'additionalProperties' => false,
                ],
            ],
            'comment' => ['type' => 'string'],
            'notes' => [
                'type' => 'array',
                'items' => ['type' => 'string']
            ]
        ],
        'required' => ['official_website', 'social_profiles', 'official_phone', 'official_email', 'secondary_email', 'municipal_portal', 'contacts', 'comment', 'notes'],
        'additionalProperties' => false,
    ];

    $models = array_values(array_unique(array_filter([
        defined('CRM_SOCIAL_LOOKUP_OPENAI_MODEL') ? crmSocialLookupText(CRM_SOCIAL_LOOKUP_OPENAI_MODEL) : '',
        'gpt-5.4-mini',
        'gpt-4.1-mini',
        'gpt-4o-mini'
    ])));

    foreach ($models as $model) {
        $payload = [
            'model' => $model,
            'store' => false,
            'tools' => [
                ['type' => 'web_search']
            ],
            'include' => ['web_search_call.action.sources'],
            'input' => [
                ['role' => 'system', 'content' => 'Tu es un agent CRM qui enrichit des fiches entreprises à partir du web.'],
                ['role' => 'user', 'content' => $prompt],
            ],
            'text' => [
                'format' => [
                    'type' => 'json_schema',
                    'name' => 'crm_company_social_lookup',
                    'schema' => $schema,
                    'strict' => true,
                ]
            ]
        ];

        $response = crmSocialLookupHttpJson(
            'https://api.openai.com/v1/responses',
            [
                'Authorization: Bearer ' . $apiKey,
                'Content-Type: application/json',
            ],
            $payload,
            'POST',
            45
        );

        if (!$response['ok'] || !is_array($response['json'])) {
            $message = is_array($response['json']) && !empty($response['json']['error']['message'])
                ? (string) $response['json']['error']['message']
                : ('Erreur OpenAI HTTP ' . ($response['http_code'] ?: 0));

            if (
                stripos($message, 'model') !== false ||
                stripos($message, 'tool') !== false ||
                stripos($message, 'web_search') !== false
            ) {
                continue;
            }

            return [
                'success' => false,
                'message' => $message
            ];
        }

        $text = crmSocialLookupExtractResponseText($response['json']);
        $parsed = json_decode($text, true);
        if (!is_array($parsed)) {
            continue;
        }

        return [
            'success' => true,
            'data' => $parsed,
            'sources' => crmSocialLookupExtractSources($response['json']),
            'model' => $model,
        ];
    }

    return [
        'success' => false,
        'message' => 'Aucun modèle OpenAI compatible n\'a répondu.'
    ];
}

function crmSocialLookupHtmlTitle(string $html): string
{
    if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $match)) {
        return trim(html_entity_decode(strip_tags($match[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }
    return '';
}

function crmSocialLookupMetaContent(string $html, array $selectors): string
{
    foreach ($selectors as $selector) {
        $selector = preg_quote($selector, '/');
        if (preg_match('/<meta[^>]+(?:name|property)=["\']' . $selector . '["\'][^>]+content=["\']([^"\']+)["\']/i', $html, $match)) {
            return trim(html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }
        if (preg_match('/<meta[^>]+content=["\']([^"\']+)["\'][^>]+(?:name|property)=["\']' . $selector . '["\']/i', $html, $match)) {
            return trim(html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }
    }
    return '';
}

function crmSocialLookupLinkHref(string $html, array $rels): string
{
    foreach ($rels as $rel) {
        $rel = preg_quote($rel, '/');
        if (preg_match('/<link[^>]+rel=["\'][^"\']*' . $rel . '[^"\']*["\'][^>]+href=["\']([^"\']+)["\']/i', $html, $match)) {
            return trim(html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }
        if (preg_match('/<link[^>]+href=["\']([^"\']+)["\'][^>]+rel=["\'][^"\']*' . $rel . '[^"\']*["\']/i', $html, $match)) {
            return trim(html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }
    }
    return '';
}

function crmSocialLookupAbsoluteUrl(string $baseUrl, string $value): string
{
    $value = crmSocialLookupText($value);
    if ($value === '') {
        return '';
    }
    if (preg_match('#^https?://#i', $value)) {
        return $value;
    }
    if (strpos($value, '//') === 0) {
        $scheme = parse_url($baseUrl, PHP_URL_SCHEME) ?: 'https';
        return $scheme . ':' . $value;
    }
    $parts = parse_url($baseUrl);
    if (!$parts || empty($parts['host'])) {
        return '';
    }
    $scheme = $parts['scheme'] ?? 'https';
    $host = $parts['host'];
    $port = isset($parts['port']) ? ':' . $parts['port'] : '';
    if ($value[0] === '/') {
        return $scheme . '://' . $host . $port . $value;
    }
    $path = $parts['path'] ?? '/';
    $path = preg_replace('#/[^/]*$#', '/', $path);
    return $scheme . '://' . $host . $port . $path . $value;
}

function crmSocialLookupPreviewFromUrl(string $url): array
{
    $url = crmSocialLookupUrl($url);
    if ($url === '') {
        return [
            'available' => false,
            'title' => '',
            'description' => '',
            'image' => '',
            'site_name' => '',
            'favicon' => '',
        ];
    }

    $response = crmSocialLookupHttpText($url, [], 6);
    if (!$response['ok'] || stripos((string) $response['content_type'], 'html') === false) {
        return [
            'available' => false,
            'title' => '',
            'description' => '',
            'image' => '',
            'site_name' => '',
            'favicon' => '',
        ];
    }

    $html = (string) ($response['raw'] ?? '');
    $title = crmSocialLookupMetaContent($html, ['og:title', 'twitter:title']);
    if ($title === '') {
        $title = crmSocialLookupHtmlTitle($html);
    }

    $description = crmSocialLookupMetaContent($html, ['og:description', 'description', 'twitter:description']);
    $image = crmSocialLookupMetaContent($html, ['og:image', 'twitter:image']);
    $siteName = crmSocialLookupMetaContent($html, ['og:site_name']);
    $favicon = crmSocialLookupLinkHref($html, ['icon', 'shortcut icon', 'apple-touch-icon']);

    $image = crmSocialLookupAbsoluteUrl($url, $image);
    $favicon = crmSocialLookupAbsoluteUrl($url, $favicon);

    if ($siteName === '') {
        $host = parse_url($url, PHP_URL_HOST);
        $siteName = $host ? preg_replace('/^www\./', '', (string) $host) : '';
    }

    return [
        'available' => ($title !== '' || $description !== '' || $image !== ''),
        'title' => $title,
        'description' => $description,
        'image' => $image,
        'site_name' => $siteName,
        'favicon' => $favicon,
    ];
}

function crmSocialLookupNormalizeProfiles(array $context, array $registry, array $aiData): array
{
    $fixed = crmSocialLookupFixedNetworks();
    $existingSocials = is_array($context['socials'] ?? null) ? $context['socials'] : [];

    $profiles = [];
    $websiteUrl = crmSocialLookupUrl($aiData['official_website']['url'] ?? '');
    if ($websiteUrl === '') {
        $websiteUrl = crmSocialLookupUrl($registry['website'] ?? '');
    }
    if ($websiteUrl === '') {
        $websiteUrl = crmSocialLookupUrl($context['website'] ?? '');
    }

    $profiles['website'] = [
        'network' => 'website',
        'label' => 'Site officiel',
        'url' => $websiteUrl,
        'status' => $websiteUrl !== '' ? crmSocialLookupText($aiData['official_website']['status'] ?? 'found') : 'not_found',
        'confidence' => crmSocialLookupText($aiData['official_website']['confidence'] ?? ($websiteUrl !== '' ? 'Moyenne' : '')),
        'rationale' => crmSocialLookupText($aiData['official_website']['rationale'] ?? ($websiteUrl !== '' ? 'URL cohérente avec la fiche.' : 'Non trouvé')),
        'source_url' => crmSocialLookupUrl($aiData['official_website']['source_url'] ?? $websiteUrl),
        'search_url' => crmSocialLookupSearchUrl('website', $context),
        'preview' => [],
    ];

    $fromAi = [];
    if (!empty($aiData['social_profiles']) && is_array($aiData['social_profiles'])) {
        foreach ($aiData['social_profiles'] as $profile) {
            if (!is_array($profile)) {
                continue;
            }
            $network = strtolower(crmSocialLookupText($profile['network'] ?? ''));
            if ($network === '') {
                continue;
            }
            $fromAi[$network] = $profile;
        }
    }

    foreach ($fixed as $network => $label) {
        $existingUrl = crmSocialLookupUrl($existingSocials[$network] ?? '');
        $profile = is_array($fromAi[$network] ?? null) ? $fromAi[$network] : [];
        $url = crmSocialLookupUrl($profile['url'] ?? '');
        if ($url === '') {
            $url = $existingUrl;
        }

        $profiles[$network] = [
            'network' => $network,
            'label' => crmSocialLookupText($profile['label'] ?? $label) ?: $label,
            'url' => $url,
            'status' => $url !== '' ? crmSocialLookupText($profile['status'] ?? ($existingUrl !== '' ? 'found' : 'found')) : 'not_found',
            'confidence' => crmSocialLookupText($profile['confidence'] ?? ($existingUrl !== '' ? 'Moyenne' : '')),
            'rationale' => crmSocialLookupText($profile['rationale'] ?? ($existingUrl !== '' ? 'URL déjà présente dans la fiche CRM.' : 'Non trouvé')),
            'source_url' => crmSocialLookupUrl($profile['source_url'] ?? $url),
            'search_url' => crmSocialLookupSearchUrl($network, $context),
            'preview' => [],
        ];
    }

    if (crmSocialLookupIsMairieContext($context, $registry)) {
        $portalProfile = is_array($aiData['municipal_portal'] ?? null) ? $aiData['municipal_portal'] : [];
        $existingPortalUrl = crmSocialLookupUrl($context['municipal_portal'] ?? '');
        $portalUrl = crmSocialLookupUrl($portalProfile['url'] ?? '');
        if ($portalUrl === '') {
            $portalUrl = $existingPortalUrl;
        }

        $profiles['municipal_portal'] = [
            'network' => 'municipal_portal',
            'label' => 'Portail arrêtés / actes',
            'url' => $portalUrl,
            'status' => $portalUrl !== '' ? crmSocialLookupText($portalProfile['status'] ?? ($existingPortalUrl !== '' ? 'found' : 'found')) : crmSocialLookupText($portalProfile['status'] ?? 'not_found'),
            'confidence' => crmSocialLookupText($portalProfile['confidence'] ?? ($existingPortalUrl !== '' ? 'Moyenne' : '')),
            'rationale' => crmSocialLookupText($portalProfile['rationale'] ?? ($existingPortalUrl !== '' ? 'URL déjà présente dans la fiche CRM.' : 'Portail d\'arrêtés non trouvé automatiquement.')),
            'source_url' => crmSocialLookupUrl($portalProfile['source_url'] ?? $portalUrl),
            'search_url' => crmSocialLookupSearchUrl('municipal_portal', $context),
            'preview' => [],
        ];
    }

    foreach ($profiles as $network => $profile) {
        $url = crmSocialLookupUrl($profile['url'] ?? '');
        $profiles[$network]['preview'] = $url !== '' ? crmSocialLookupPreviewFromUrl($url) : [
            'available' => false,
            'title' => '',
            'description' => '',
            'image' => '',
            'site_name' => '',
            'favicon' => '',
        ];
    }

    return $profiles;
}

function crmSocialLookupExtractEmailsFromHtml(string $html): array
{
    $matches = [];
    preg_match_all('/mailto:([^"\'\?#>\s]+)/i', $html, $mailtoMatches);
    preg_match_all('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/iu', html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8'), $textMatches);
    $matches = array_merge($matches, $mailtoMatches[1] ?? [], $textMatches[0] ?? []);

    $normalized = [];
    foreach ($matches as $item) {
        $email = crmSocialLookupNormalizeEmail($item);
        if ($email !== '') {
            $normalized[$email] = $email;
        }
    }
    return array_values($normalized);
}

function crmSocialLookupExtractPhonesFromHtml(string $html): array
{
    $matches = [];
    preg_match_all('/tel:([^"\'\?#>\s]+)/i', $html, $telMatches);
    preg_match_all('/(?:(?:\+33|0)\s*[1-9](?:[\.\-\s]*\d{2}){4})/u', html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8'), $textMatches);
    $matches = array_merge($matches, $telMatches[1] ?? [], $textMatches[0] ?? []);

    $normalized = [];
    foreach ($matches as $item) {
        $phone = crmSocialLookupNormalizePhone($item);
        if ($phone !== '') {
            $normalized[$phone] = $phone;
        }
    }
    return array_values($normalized);
}

function crmSocialLookupExtractWhatsAppFromHtml(string $html): string
{
    $decoded = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    if (preg_match('~https?://(?:api\.whatsapp\.com/send\?phone=|wa\.me/)(\+?\d{6,15})~i', $decoded, $matches)) {
        return crmSocialLookupNormalizePhone($matches[1]);
    }
    if (preg_match('~whatsapp://send\?phone=(\+?\d{6,15})~i', $decoded, $matches)) {
        return crmSocialLookupNormalizePhone($matches[1]);
    }
    return '';
}

function crmSocialLookupExtractSkypeFromHtml(string $html): string
{
    $decoded = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    if (preg_match('/skype:([^"\'\?#>\s]+)/i', $decoded, $matches)) {
        return crmSocialLookupText($matches[1]);
    }
    return '';
}

function crmSocialLookupWebsiteSignals(string $url): array
{
    $url = crmSocialLookupUrl($url);
    if ($url === '') {
        return [
            'email' => '',
            'email2' => '',
            'emails' => [],
            'phone' => '',
            'phones' => [],
            'whatsapp' => '',
            'skype' => '',
            'source_url' => '',
        ];
    }

    $response = crmSocialLookupHttpText($url, [], 7);
    if (!$response['ok'] || stripos((string)($response['content_type'] ?? ''), 'html') === false) {
        return [
            'email' => '',
            'email2' => '',
            'emails' => [],
            'phone' => '',
            'phones' => [],
            'whatsapp' => '',
            'skype' => '',
            'source_url' => $url,
        ];
    }

    $html = (string)($response['raw'] ?? '');
    $emails = crmSocialLookupExtractEmailsFromHtml($html);
    $phones = crmSocialLookupExtractPhonesFromHtml($html);

    return [
        'email' => $emails[0] ?? '',
        'email2' => $emails[1] ?? '',
        'emails' => $emails,
        'phone' => $phones[0] ?? '',
        'phones' => $phones,
        'whatsapp' => crmSocialLookupExtractWhatsAppFromHtml($html),
        'skype' => crmSocialLookupExtractSkypeFromHtml($html),
        'source_url' => $url,
    ];
}

function crmSocialLookupNormalizeContactSocialProfiles($profiles): array
{
    $items = [];
    $allowedNetworks = ['linkedin', 'facebook', 'instagram', 'x', 'twitter', 'tiktok', 'youtube', 'website', 'whatsapp', 'skype'];

    if (!is_array($profiles)) {
        return [];
    }

    foreach ($profiles as $profile) {
        if (!is_array($profile)) {
            continue;
        }

        $network = strtolower(crmSocialLookupText($profile['network'] ?? $profile['label'] ?? ''));
        $url = crmSocialLookupUrl($profile['url'] ?? '');
        $label = crmSocialLookupText($profile['label'] ?? '');
        $confidence = crmSocialLookupText($profile['confidence'] ?? '');
        $rationale = crmSocialLookupText($profile['rationale'] ?? '');
        $sourceUrl = crmSocialLookupUrl($profile['source_url'] ?? '');

        if ($network === '' || $url === '') {
            continue;
        }
        if (!in_array($network, $allowedNetworks, true)) {
            continue;
        }

        $dedupeKey = $network . '|' . strtolower($url);
        if (isset($items[$dedupeKey])) {
            continue;
        }

        $items[$dedupeKey] = [
            'network' => $network,
            'label' => $label !== '' ? $label : ucfirst($network),
            'url' => $url,
            'confidence' => $confidence,
            'rationale' => $rationale,
            'source_url' => $sourceUrl,
        ];
    }

    return array_values(array_slice($items, 0, 6, true));
}

function crmSocialLookupMergeNormalizedContactProfiles(array $left, array $right): array
{
    $merged = [];
    foreach (array_merge($left, $right) as $profile) {
        if (!is_array($profile)) {
            continue;
        }
        $network = strtolower(crmSocialLookupText($profile['network'] ?? ''));
        $url = crmSocialLookupUrl($profile['url'] ?? '');
        if ($network === '' || $url === '') {
            continue;
        }
        $key = $network . '|' . strtolower($url);
        if (isset($merged[$key])) {
            continue;
        }
        $merged[$key] = [
            'network' => $network,
            'label' => crmSocialLookupText($profile['label'] ?? ucfirst($network)),
            'url' => $url,
            'confidence' => crmSocialLookupText($profile['confidence'] ?? ''),
            'rationale' => crmSocialLookupText($profile['rationale'] ?? ''),
            'source_url' => crmSocialLookupUrl($profile['source_url'] ?? ''),
        ];
    }
    return array_values(array_slice($merged, 0, 6, true));
}

function crmSocialLookupResolveContactChannels(array $aiData, array $websiteSignals): array
{
    $email = crmSocialLookupNormalizeEmail($aiData['official_email'] ?? '');
    if ($email === '') {
        $email = crmSocialLookupNormalizeEmail($websiteSignals['email'] ?? '');
    }

    $email2 = crmSocialLookupNormalizeEmail($aiData['secondary_email'] ?? '');
    if ($email2 === '' || $email2 === $email) {
        $candidateEmails = crmSocialLookupUniqueValues(array_merge(
            [crmSocialLookupNormalizeEmail($websiteSignals['email2'] ?? '')],
            array_map('crmSocialLookupNormalizeEmail', is_array($websiteSignals['emails'] ?? null) ? $websiteSignals['emails'] : [])
        ));
        foreach ($candidateEmails as $candidateEmail) {
            if ($candidateEmail !== '' && $candidateEmail !== $email) {
                $email2 = $candidateEmail;
                break;
            }
        }
    }

    $phone = crmSocialLookupNormalizePhone($aiData['official_phone'] ?? '');
    if ($phone === '') {
        $phone = crmSocialLookupNormalizePhone($websiteSignals['phone'] ?? '');
    }

    $whatsapp = crmSocialLookupNormalizePhone($websiteSignals['whatsapp'] ?? '');
    $skype = crmSocialLookupText($websiteSignals['skype'] ?? '');

    return array_filter([
        'businessPhone' => $phone,
        'email' => $email,
        'email2' => $email2,
        'whatsapp' => $whatsapp,
        'skype' => $skype,
        'source_url' => crmSocialLookupUrl($websiteSignals['source_url'] ?? ''),
    ], static function ($value) {
        return crmSocialLookupText($value) !== '';
    });
}

function crmSocialLookupMairieRolePriority(string $role): int
{
    $normalized = ' ' . crmSocialLookupNormalizeName($role) . ' ';
    if (trim($normalized) === '') {
        return 90;
    }
    if (strpos($normalized, ' maire ') !== false && strpos($normalized, ' adjoint ') === false) {
        return 1;
    }
    if (strpos($normalized, ' directeur de cabinet ') !== false || strpos($normalized, ' cabinet du maire ') !== false || strpos($normalized, ' chef de cabinet ') !== false) {
        return 2;
    }
    if (strpos($normalized, ' directeur general des services ') !== false || strpos($normalized, ' dgs ') !== false) {
        return 3;
    }
    if (strpos($normalized, ' directeur general adjoint ') !== false || strpos($normalized, ' dga ') !== false) {
        return 4;
    }
    if (strpos($normalized, ' secretaire general ') !== false || strpos($normalized, ' direction generale ') !== false) {
        return 5;
    }
    if (
        strpos($normalized, ' urbanisme ') !== false ||
        strpos($normalized, ' amenagement ') !== false ||
        strpos($normalized, ' services techniques ') !== false ||
        strpos($normalized, ' travaux ') !== false ||
        strpos($normalized, ' batiments ') !== false ||
        strpos($normalized, ' patrimoine ') !== false
    ) {
        return 6;
    }
    if (strpos($normalized, ' marches publics ') !== false || strpos($normalized, ' commande publique ') !== false) {
        return 7;
    }
    if (strpos($normalized, ' police municipale ') !== false) {
        return 8;
    }
    if (strpos($normalized, ' adjoint ') !== false || strpos($normalized, ' elu ') !== false || strpos($normalized, ' conseiller municipal ') !== false) {
        return 9;
    }
    return 50;
}

function crmSocialLookupContactCompletenessScore(array $contact): int
{
    $score = 0;
    if (crmSocialLookupText($contact['full_name'] ?? '') !== '') {
        $score += 2;
    }
    if (crmSocialLookupText($contact['email'] ?? '') !== '') {
        $score += 3;
    }
    if (crmSocialLookupText($contact['phone'] ?? '') !== '') {
        $score += 3;
    }
    if (crmSocialLookupText($contact['source_url'] ?? '') !== '') {
        $score += 1;
    }
    if (crmSocialLookupText($contact['rationale'] ?? '') !== '') {
        $score += 1;
    }
    if (!empty($contact['social_profiles']) && is_array($contact['social_profiles'])) {
        $score += min(3, count($contact['social_profiles']));
    }
    return $score;
}

function crmSocialLookupNormalizeContacts(array $aiData, bool $isMairieContext = false): array
{
    $items = [];
    $contacts = is_array($aiData['contacts'] ?? null) ? $aiData['contacts'] : [];
    foreach ($contacts as $contact) {
        if (!is_array($contact)) {
            continue;
        }
        $fullName = crmSocialLookupText($contact['full_name'] ?? '');
        $firstName = crmSocialLookupText($contact['first_name'] ?? '');
        $lastName = crmSocialLookupText($contact['last_name'] ?? '');
        $role = crmSocialLookupText($contact['role'] ?? '');
        $email = crmSocialLookupNormalizeEmail($contact['email'] ?? '');
        $phone = crmSocialLookupNormalizePhone($contact['phone'] ?? '');
        $sourceUrl = crmSocialLookupUrl($contact['source_url'] ?? '');
        $confidence = crmSocialLookupText($contact['confidence'] ?? '');
        $rationale = crmSocialLookupText($contact['rationale'] ?? '');

        if ($fullName === '' && ($firstName !== '' || $lastName !== '')) {
            $fullName = trim($firstName . ' ' . $lastName);
        }
        if ($fullName === '' && $email === '' && $phone === '') {
            continue;
        }

        $socialProfiles = crmSocialLookupNormalizeContactSocialProfiles($contact['social_profiles'] ?? []);
        $dedupeKey = strtolower($fullName) . '|' . $email . '|' . $phone . '|' . strtolower($role);
        if (isset($items[$dedupeKey])) {
            $items[$dedupeKey]['social_profiles'] = crmSocialLookupMergeNormalizedContactProfiles(
                $items[$dedupeKey]['social_profiles'] ?? [],
                $socialProfiles
            );
            if ($items[$dedupeKey]['source_url'] === '' && $sourceUrl !== '') {
                $items[$dedupeKey]['source_url'] = $sourceUrl;
            }
            if ($items[$dedupeKey]['confidence'] === '' && $confidence !== '') {
                $items[$dedupeKey]['confidence'] = $confidence;
            }
            if ($items[$dedupeKey]['rationale'] === '' && $rationale !== '') {
                $items[$dedupeKey]['rationale'] = $rationale;
            }
            continue;
        }

        $items[$dedupeKey] = [
            'full_name' => $fullName,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'role' => $role,
            'email' => $email,
            'phone' => $phone,
            'source_url' => $sourceUrl,
            'confidence' => $confidence,
            'rationale' => $rationale,
            'social_profiles' => $socialProfiles,
        ];
    }

    $result = array_values($items);
    if ($isMairieContext) {
        usort($result, static function (array $a, array $b): int {
            $priorityA = crmSocialLookupMairieRolePriority((string)($a['role'] ?? ''));
            $priorityB = crmSocialLookupMairieRolePriority((string)($b['role'] ?? ''));
            if ($priorityA !== $priorityB) {
                return $priorityA <=> $priorityB;
            }
            $scoreA = crmSocialLookupContactCompletenessScore($a);
            $scoreB = crmSocialLookupContactCompletenessScore($b);
            if ($scoreA !== $scoreB) {
                return $scoreB <=> $scoreA;
            }
            return strcmp(
                mb_strtolower((string)($a['full_name'] ?? ''), 'UTF-8'),
                mb_strtolower((string)($b['full_name'] ?? ''), 'UTF-8')
            );
        });
    }

    return array_slice($result, 0, $isMairieContext ? 8 : 6);
}

function crmSocialLookupBuildApply(array $registry, array $profiles, string $comment, array $contactChannels = []): array
{
    $apply = is_array($registry['apply'] ?? null) ? $registry['apply'] : [];

    if (!empty($apply['businessLine1'])) {
        $apply['businessLine1'] = crmSocialLookupCleanStreetAddress(
            crmSocialLookupText($apply['businessLine1']),
            crmSocialLookupText($apply['businessPostalCode'] ?? ''),
            crmSocialLookupText($apply['businessCity'] ?? '')
        );
    }

    if (crmSocialLookupText($apply['metier'] ?? '') === '' && crmSocialLookupText($apply['industry'] ?? '') !== '') {
        $apply['metier'] = crmSocialLookupText($apply['industry']);
    }
    if (crmSocialLookupText($apply['villeRCS'] ?? '') === '' && crmSocialLookupText($apply['businessCity'] ?? '') !== '') {
        $apply['villeRCS'] = crmSocialLookupText($apply['businessCity']);
    }
    if (crmSocialLookupText($apply['pays'] ?? '') === '' && crmSocialLookupText($registry['country'] ?? '') !== '') {
        $apply['pays'] = crmSocialLookupText($registry['country']);
    }

    if (!empty($profiles['website']['url']) && ($profiles['website']['status'] ?? '') !== 'not_found') {
        $apply['webaddress'] = crmSocialLookupUrl($profiles['website']['url']);
    }

    $networkFieldMap = [
        'linkedin' => 'linkedin',
        'facebook' => 'facebook',
        'instagram' => 'instagram',
        'tiktok' => 'tiktok',
        'google_business' => 'google_business',
        'youtube' => 'youtube',
    ];

    foreach ($networkFieldMap as $network => $field) {
        $profile = $profiles[$network] ?? [];
        $url = crmSocialLookupUrl($profile['url'] ?? '');
        $status = strtolower(crmSocialLookupText($profile['status'] ?? ''));
        if ($url !== '' && $status !== 'not_found' && $status !== 'manual_search') {
            $apply[$field] = $url;
        }
    }

    if (crmSocialLookupText($contactChannels['businessPhone'] ?? '') !== '') {
        $apply['businessPhone'] = crmSocialLookupText($contactChannels['businessPhone']);
    }
    if (crmSocialLookupText($contactChannels['email'] ?? '') !== '') {
        $apply['email'] = crmSocialLookupText($contactChannels['email']);
    }
    if (crmSocialLookupText($contactChannels['email2'] ?? '') !== '') {
        $apply['email2'] = crmSocialLookupText($contactChannels['email2']);
    }

    $whatsapp = crmSocialLookupText($contactChannels['whatsapp'] ?? '');
    if ($whatsapp === '') {
        $whatsapp = crmSocialLookupWhatsAppPhoneFromUrl($profiles['whatsapp']['url'] ?? '');
    }
    if ($whatsapp !== '') {
        $apply['whatsapp'] = $whatsapp;
    }

    $skype = crmSocialLookupText($contactChannels['skype'] ?? '');
    if ($skype === '') {
        $skype = crmSocialLookupSkypeHandleFromUrl($profiles['skype']['url'] ?? '');
    }
    if ($skype !== '') {
        $apply['skype'] = $skype;
    }

    $municipalPortalUrl = crmSocialLookupUrl($profiles['municipal_portal']['url'] ?? '');
    $municipalPortalStatus = strtolower(crmSocialLookupText($profiles['municipal_portal']['status'] ?? ''));
    if ($municipalPortalUrl !== '' && $municipalPortalStatus !== 'not_found' && $municipalPortalStatus !== 'manual_search') {
        $apply['lien_portail'] = $municipalPortalUrl;
    }

    if (crmSocialLookupText($comment) !== '') {
        $apply['commentaire'] = crmSocialLookupText($comment);
    }

    return $apply;
}

function crmSocialLookupResolveNar(array $context, array $registry): array
{
    if (!class_exists('CompanyGroup')) {
        return [];
    }

    $nafInput = crmSocialLookupText($context['naf'] ?? '');
    $nafRegistry = !empty($registry['activity_trusted']) ? crmSocialLookupText($registry['activite_principale'] ?? '') : '';
    $naf = $nafInput !== '' ? $nafInput : $nafRegistry;

    $companyName = crmSocialLookupText($registry['nom'] ?? '');
    if ($companyName === '') {
        $companyName = crmSocialLookupText($context['name'] ?? '');
    }

    $activity = trim(
        crmSocialLookupText($context['industry'] ?? '') . ' ' .
        crmSocialLookupText($context['metier'] ?? '') . ' ' .
        (!empty($registry['activity_trusted']) ? crmSocialLookupText($registry['libelle_activite_principale'] ?? '') : '')
    );

    try {
        $companyGroup = new CompanyGroup();
        $decision = $companyGroup->resolveNarDecision($naf, $companyName, $activity, '');
        if (!is_array($decision)) {
            return [];
        }
        $decision['naf_source'] = $nafInput !== '' ? 'fiche' : ($nafRegistry !== '' ? 'registre' : 'indetermine');
        return $decision;
    } catch (Throwable $e) {
        return [];
    }
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    crmSocialLookupJson(false, [], 'Payload JSON invalide', 400);
}

$requestAction = crmSocialLookupText($input['action'] ?? 'lookup');
if ($requestAction === 'log_history') {
    $companyId = (int)($input['companyId'] ?? 0);
    $contactId = (int)($input['contactId'] ?? 0);
    $historyAction = crmSocialLookupText($input['history_action'] ?? '');

    if ($historyAction === '') {
        crmSocialLookupJson(false, [], 'Action historique vide.', 422);
    }

    $saved = crmSocialLookupInsertHistory($historyAction, $companyId, $contactId);
    crmSocialLookupJson($saved, ['saved' => $saved], $saved ? 'Historique enregistré.' : 'Historique non enregistré.', $saved ? 200 : 500);
}

$context = [
    'companyId' => (int)($input['companyId'] ?? 0),
    'force_refresh' => crmSocialLookupBool($input['force_refresh'] ?? false),
    'name' => crmSocialLookupText($input['name'] ?? ''),
    'enseigne' => crmSocialLookupText($input['enseigne'] ?? ''),
    'city' => crmSocialLookupText($input['city'] ?? ''),
    'address' => crmSocialLookupText($input['address'] ?? ''),
    'address_2' => crmSocialLookupText($input['address_2'] ?? ''),
    'postal_code' => crmSocialLookupText($input['postal_code'] ?? ''),
    'country' => crmSocialLookupText($input['country'] ?? ''),
    'website' => crmSocialLookupText($input['website'] ?? ''),
    'municipal_portal' => crmSocialLookupText($input['municipal_portal'] ?? ''),
    'businessPhone' => crmSocialLookupNormalizePhone($input['businessPhone'] ?? ''),
    'email' => crmSocialLookupNormalizeEmail($input['email'] ?? ''),
    'email2' => crmSocialLookupNormalizeEmail($input['email2'] ?? ''),
    'villeRCS' => crmSocialLookupText($input['villeRCS'] ?? ''),
    'siret' => crmSocialLookupDigits($input['siret'] ?? ''),
    'siren' => crmSocialLookupDigits($input['siren'] ?? ''),
    'naf' => crmSocialLookupText($input['naf'] ?? ''),
    'industry' => crmSocialLookupText($input['industry'] ?? ''),
    'metier' => crmSocialLookupText($input['metier'] ?? ''),
    'nar_override_value' => crmSocialLookupText($input['nar_override_value'] ?? ''),
    'socials' => is_array($input['socials'] ?? null) ? $input['socials'] : [],
];

if ($context['name'] === '' && $context['siret'] === '' && $context['siren'] === '') {
    crmSocialLookupJson(false, [], 'Renseigne au moins un nom de société, un SIREN ou un SIRET.', 422);
}

$cacheIdentity = crmSocialLookupCacheIdentity($context);
if (empty($context['force_refresh'])) {
    $cached = crmSocialLookupSessionCacheGet($cacheIdentity);
    if ($cached && !empty($cached['data']) && is_array($cached['data'])) {
        $cachedData = $cached['data'];
        $cachedData['meta'] = array_merge(is_array($cachedData['meta'] ?? null) ? $cachedData['meta'] : [], [
            'cache' => [
                'used' => true,
                'stored_at' => (string)($cached['stored_at'] ?? ''),
                'scope' => 'session'
            ]
        ]);
        crmSocialLookupJson(true, $cachedData, 'OK');
    }
}

$registry = crmSocialLookupRegistry($context);
$ai = crmSocialLookupOpenAi($context, $registry);

$aiData = [
    'official_website' => [
        'url' => crmSocialLookupUrl($context['website'] ?? ''),
        'status' => crmSocialLookupText($context['website'] ?? '') !== '' ? 'found' : 'not_found',
        'confidence' => crmSocialLookupText($context['website'] ?? '') !== '' ? 'Moyenne' : '',
        'rationale' => crmSocialLookupText($context['website'] ?? '') !== '' ? 'URL déjà présente sur la fiche CRM.' : 'Non trouvé',
        'source_url' => crmSocialLookupUrl($context['website'] ?? ''),
    ],
    'social_profiles' => crmSocialLookupFallbackProfiles($context),
    'official_phone' => '',
    'official_email' => '',
    'secondary_email' => '',
    'municipal_portal' => [
        'url' => crmSocialLookupUrl($context['municipal_portal'] ?? ''),
        'status' => crmSocialLookupText($context['municipal_portal'] ?? '') !== '' ? 'found' : 'not_found',
        'confidence' => crmSocialLookupText($context['municipal_portal'] ?? '') !== '' ? 'Moyenne' : '',
        'rationale' => crmSocialLookupText($context['municipal_portal'] ?? '') !== '' ? 'URL déjà présente sur la fiche CRM.' : 'Non trouvé',
        'source_url' => crmSocialLookupUrl($context['municipal_portal'] ?? ''),
    ],
    'contacts' => [],
    'comment' => !empty($registry['found'])
        ? 'Le registre public confirme l’existence de la société. Les réseaux proposés doivent être relus avant validation finale.'
        : 'Le registre public ne donne pas encore de match certain. Vérifie la raison sociale, le SIREN/SIRET et le site officiel.',
    'notes' => [],
];

$sources = [];
if (!empty($ai['success'])) {
    $aiData = array_merge($aiData, $ai['data']);
    $sources = $ai['sources'] ?? [];
}

$profiles = crmSocialLookupNormalizeProfiles($context, $registry, $aiData);
$websiteSignals = crmSocialLookupWebsiteSignals($profiles['website']['url'] ?? '');
$comment = crmSocialLookupText($aiData['comment'] ?? '');
$contactChannels = crmSocialLookupResolveContactChannels($aiData, $websiteSignals);
$isMairieContext = crmSocialLookupIsMairieContext($context, $registry);
$contacts = crmSocialLookupNormalizeContacts($aiData, $isMairieContext);
$apply = crmSocialLookupBuildApply($registry, $profiles, $comment, $contactChannels);
$nar = crmSocialLookupResolveNar($context, $registry);

$responsePayload = [
    'registry' => $registry,
    'ai' => [
        'official_website' => $profiles['website'],
        'social_profiles' => array_values(array_filter($profiles, static function ($profile) {
            return is_array($profile) && ($profile['network'] ?? '') !== 'website';
        })),
        'comment' => $comment,
        'notes' => is_array($aiData['notes'] ?? null) ? $aiData['notes'] : [],
    ],
    'nar' => $nar,
    'contact_channels' => $contactChannels,
    'contacts' => $contacts,
    'apply' => $apply,
    'sources' => $sources,
    'meta' => [
        'flags' => [
            'is_mairie' => $isMairieContext,
        ],
        'cache' => [
            'used' => false,
            'stored_at' => date('c'),
            'scope' => 'fresh'
        ]
    ]
];

crmSocialLookupSessionCachePut($cacheIdentity, $responsePayload);
crmSocialLookupJson(true, $responsePayload, 'OK');
