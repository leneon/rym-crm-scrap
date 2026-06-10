<?php
header('Content-Type: application/json; charset=utf-8');

/**
 * GET HTTPS vers geo.api.gouv.fr (même stratégie SSL que public/json/arrete/arrete.php — WAMP / CA souvent bloquants).
 */
function wbcc_geo_api_http_get(string $url, int $timeout = 15): ?string
{
    if (!function_exists('curl_init')) {
        return null;
    }
    $ch = curl_init($url);
    if ($ch === false) {
        return null;
    }
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 8);
    curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
    $raw = curl_exec($ch);
    curl_close($ch);
    if ($raw === false || $raw === '') {
        return null;
    }
    return $raw;
}

$action = isset($_GET['action']) ? $_GET['action'] : '';
switch ($action) {
    case 'getRegionsFrance':
        $regionsJson = wbcc_geo_api_http_get('https://geo.api.gouv.fr/regions', 12);
        echo $regionsJson !== null ? $regionsJson : '[]';
        break;

    case 'getAllDepartements':
        $depsJson = wbcc_geo_api_http_get('https://geo.api.gouv.fr/departements', 12);
        echo $depsJson !== null ? $depsJson : '[]';
        break;

    case 'getCommunesIDF':
        $idfCodes = ['75', '77', '78', '91', '92', '93', '94', '95'];
        $allCommunes = [];
        foreach ($idfCodes as $code) {
            $json = wbcc_geo_api_http_get("https://geo.api.gouv.fr/departements/$code/communes", 20);
            $communes = $json !== null ? json_decode($json, true) : null;
            if (is_array($communes)) {
                foreach ($communes as $c) {
                    $allCommunes[] = [
                        'nom' => $c['nom'] ?? '',
                        'code' => $c['code'] ?? '',
                        'departement_code' => $code,
                    ];
                }
            }
        }
        usort($allCommunes, fn($a, $b) => strcmp($a['nom'], $b['nom']));
        echo json_encode($allCommunes);
        break;

    // Alias UI liste arrêtés (code = code région INSEE)
    case 'getDepartementsByRegion':
        // fall through
    case 'getDepartementsByCoderegion':
        $code = preg_replace('/[^0-9A-Za-z]/', '', $_GET['code'] ?? '');
        if ($code === '') {
            echo '[]';
            break;
        }
        $depsJson = wbcc_geo_api_http_get("https://geo.api.gouv.fr/regions/$code/departements", 15);
        echo $depsJson !== null ? $depsJson : '[]';
        break;

    // Alias UI liste arrêtés (code = code département)
    case 'getCommunesByDept':
        // fall through
    case 'getCommunesByCodeDepartement':
        $code = preg_replace('/[^0-9A-Za-z]/', '', $_GET['code'] ?? '');
        if ($code === '') {
            echo '[]';
            break;
        }
        $communesJson = wbcc_geo_api_http_get("https://geo.api.gouv.fr/departements/$code/communes", 20);
        echo $communesJson !== null ? $communesJson : '[]';
        break;

    case 'getCommunesByRegion':
        $code = preg_replace('/[^0-9A-Za-z]/', '', $_GET['code'] ?? '');
        if ($code === '') {
            echo '[]';
            break;
        }
        $deptsJson = wbcc_geo_api_http_get("https://geo.api.gouv.fr/regions/$code/departements", 15);
        $depts = ($deptsJson !== null) ? (json_decode($deptsJson, true) ?: []) : [];
        if (!is_array($depts)) {
            echo '[]';
            break;
        }

        $all = [];
        foreach ($depts as $dept) {
            $deptCode = $dept['code'] ?? '';
            if ($deptCode === '') {
                continue;
            }
            $json = wbcc_geo_api_http_get("https://geo.api.gouv.fr/departements/$deptCode/communes", 20);
            $communes = $json !== null ? json_decode($json, true) : null;
            if (is_array($communes)) {
                foreach ($communes as $c) {
                    $all[] = ['nom' => $c['nom'] ?? '', 'code' => $c['code'] ?? '', 'departement_code' => $deptCode];
                }
            }
        }
        usort($all, fn($a, $b) => strcmp($a['nom'], $b['nom']));
        echo json_encode($all);
        break;

    default:
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'unknown_action', 'action' => $action]);
        break;
}
