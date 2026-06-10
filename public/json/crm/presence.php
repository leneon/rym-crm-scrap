<?php

/**
 * API Présence
 * ✅ getPresenceByDay  : utilise le planning BDD de chaque agent (jourTravail, horaireTravail, hdPause, hfPause)
 * ✅ getPresenceDay    : utilise le planning BDD de l'agent (plus de fallback sur les GET params)
 * ✅ getRealTimeStatus : utilise le planning BDD de l'agent
 * ✅ Retenues          : calcul basé sur le planning BDD de l'agent
 */

$presenceRawInput = file_get_contents('php://input');
$GLOBALS['_presence_raw_input'] = $presenceRawInput;

$action = $_GET['action'] ?? $_POST['action'] ?? null;

// Lire l'action depuis le body JSON si absente de GET/POST
if (!$action && $presenceRawInput) {
    $jsonBody = json_decode($presenceRawInput, true);
    if (!empty($jsonBody['action'])) {
        $action = $jsonBody['action'];
    }
}

$presenceBinaryActions = ['exportRapportExcel', 'exportAnomaliesExcel', 'exportRetenueExcel'];

if (!in_array($action, $presenceBinaryActions, true)) {
    header('Content-Type: application/json; charset=utf-8');
}

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if (!in_array($action, $presenceBinaryActions, true)) {
    @ini_set('display_errors', '0');
    @ini_set('html_errors', '0');
    if (ob_get_level() === 0) {
        ob_start();
    }
}

require_once "../../../app/config/config.php";
require_once "../../../app/libraries/Database.php";
require_once "../../../app/libraries/Model.php";
require_once "../../../app/models/Utilisateur.php";
require_once "../../../app/models/Presence.php";
require_once "../../../vendor/autoload.php";
require_once "../../../app/libraries/SMTP.php";
require_once "../../../app/libraries/PHPMailer.php";
require_once "../../../app/libraries/Role.php";
$whatsAppHelper = "../../../app/helpers/send_whatsapp.php";
if (file_exists($whatsAppHelper)) {
    require_once $whatsAppHelper;
}

function presence_is_binary_action(?string $action): bool
{
    global $presenceBinaryActions;
    return in_array($action, $presenceBinaryActions, true);
}

function presence_clear_output_buffers(): void
{
    while (ob_get_level() > 0) {
        @ob_end_clean();
    }
}

function presence_json_encode_safe($payload): string
{
    $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    if ($json === false) {
        $json = json_encode([
            'success' => false,
            'error' => 'Erreur de sérialisation JSON'
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    return $json === false ? '{"success":false,"error":"Erreur JSON"}' : $json;
}

function presence_json_respond($payload, int $statusCode = 200): void
{
    if (ob_get_length() !== false) {
        presence_clear_output_buffers();
    }

    if (!headers_sent()) {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
    }

    echo presence_json_encode_safe($payload);
    exit;
}

set_error_handler(function ($severity, $message, $file, $line) use (&$action) {
    if (presence_is_binary_action($action)) {
        return false;
    }

    error_log(sprintf('[presence.php] PHP %s: %s in %s:%s', (string) $severity, $message, $file, (string) $line));
    return true;
});

register_shutdown_function(function () use (&$action) {
    if (presence_is_binary_action($action)) {
        return;
    }

    $error = error_get_last();
    if (!$error) {
        return;
    }

    $fatalTypes = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR, E_RECOVERABLE_ERROR];
    if (!in_array($error['type'] ?? 0, $fatalTypes, true)) {
        return;
    }

    presence_clear_output_buffers();

    if (!headers_sent()) {
        header('Content-Type: application/json; charset=utf-8');
    }

    if ($action === 'getPresenceByDayTable') {
        echo presence_json_encode_safe([
            'draw' => intval($_GET['draw'] ?? 1),
            'recordsTotal' => 0,
            'recordsFiltered' => 0,
            'data' => [],
            'error' => 'Erreur serveur'
        ]);
        return;
    }

    echo presence_json_encode_safe([
        'success' => false,
        'error' => 'Erreur serveur'
    ]);
});

function presence_read_json_body(): array
{
    static $payload = null;
    if ($payload !== null) {
        return $payload;
    }

    $raw = $GLOBALS['_presence_raw_input'] ?? '';
    $payload = [];
    if ($raw) {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            $payload = $decoded;
        }
    }
    return $payload;
}

function presence_get_campagne_model()
{
    static $instance = null;
    static $resolved = false;

    if ($resolved) {
        return $instance;
    }

    $resolved = true;
    $campagneModelPath = "../../../app/models/Campagne.php";

    if (!file_exists($campagneModelPath)) {
        return null;
    }

    require_once $campagneModelPath;

    if (!class_exists('Campagne')) {
        return null;
    }

    try {
        $instance = new Campagne();
    } catch (\Throwable $e) {
        $instance = null;
    }

    return $instance;
}

function presence_new_campagne_model()
{
    $campagneModelPath = "../../../app/models/Campagne.php";

    if (!file_exists($campagneModelPath)) {
        return null;
    }

    require_once $campagneModelPath;

    if (!class_exists('Campagne')) {
        return null;
    }

    try {
        return new Campagne();
    } catch (\Throwable $e) {
        return null;
    }
}

$presence = new Presence();

if (!$action) {
    presence_json_respond(['success' => false, 'error' => "Action non spécifiée"]);
}

/* ================================
 * UTILITAIRE — NOM DU JOUR
 * ================================ */
function getDayName($date)
{
    $days = ['Dimanche', 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'];
    return $days[(int)(new DateTime($date))->format('w')];
}


function presence_month_label(string $mois): string
{
    $mois = preg_match('/^\d{4}-\d{2}$/', $mois) ? $mois : date('Y-m');
    $map = [
        '01' => 'Janvier',
        '02' => 'Février',
        '03' => 'Mars',
        '04' => 'Avril',
        '05' => 'Mai',
        '06' => 'Juin',
        '07' => 'Juillet',
        '08' => 'Août',
        '09' => 'Septembre',
        '10' => 'Octobre',
        '11' => 'Novembre',
        '12' => 'Décembre',
    ];
    [$year, $month] = explode('-', $mois);
    return ($map[$month] ?? $month) . ' ' . $year;
}

function presence_normalize_month(string $mois): string
{
    return preg_match('/^\d{4}-\d{2}$/', $mois) ? $mois : date('Y-m');
}

function presence_build_objectif_defaults(string $login, string $nom, string $mois, int $idUtilisateur = 0): array
{
    return [
        'idUtilisateur'         => $idUtilisateur,
        'login'                 => $login,
        'nom'                   => $nom,
        'mois'                  => $mois,
        'appels_aboutis_obj'    => 150,
        'appels_argumentes_obj' => 35,
        'docs_envoyees_obj'     => 15,
        'ric_semaine_obj'       => 3,
        'mandats_mois_obj'      => 2,
        'noteObjectif'          => '',
    ];
}

function presence_is_list_array(array $value): bool
{
    if (function_exists('array_is_list')) {
        return array_is_list($value);
    }

    return array_values($value) === $value;
}

function presence_numeric_value($value): ?float
{
    if ($value === null || $value === '') {
        return null;
    }

    if (is_int($value) || is_float($value)) {
        return (float)$value;
    }

    if (is_string($value)) {
        $clean = trim(str_replace([' ', "\xc2\xa0"], '', $value));
        $clean = str_replace(',', '.', $clean);
        return is_numeric($clean) ? (float)$clean : null;
    }

    return null;
}

function presence_extract_first_numeric($sources, array $keys, $default = null): ?float
{
    if (!is_array($sources) || !presence_is_list_array($sources)) {
        $sources = [$sources];
    }

    foreach ($sources as $source) {
        if (is_object($source)) {
            $source = (array)$source;
        }
        if (!is_array($source)) {
            continue;
        }

        foreach ($keys as $key) {
            if (array_key_exists($key, $source)) {
                $numeric = presence_numeric_value($source[$key]);
                if ($numeric !== null) {
                    return $numeric;
                }
            }
        }

        $lowerMap = [];
        foreach ($source as $k => $v) {
            $lowerMap[mb_strtolower((string)$k, 'UTF-8')] = $v;
        }

        foreach ($keys as $key) {
            $lower = mb_strtolower((string)$key, 'UTF-8');
            if (array_key_exists($lower, $lowerMap)) {
                $numeric = presence_numeric_value($lowerMap[$lower]);
                if ($numeric !== null) {
                    return $numeric;
                }
            }
        }
    }

    $fallback = presence_numeric_value($default);
    return $fallback !== null ? $fallback : null;
}

function presence_get_agent_ident_value(?object $agent): string
{
    if (!$agent) {
        return '';
    }

    foreach (['Ident', 'idAgent', 'codeAgent', 'AgentId'] as $property) {
        if (!property_exists($agent, $property)) {
            continue;
        }

        $value = trim((string)($agent->{$property} ?? ''));
        if ($value !== '') {
            return $value;
        }
    }

    return '';
}

function presence_format_metric_number($value): string
{
    if ($value === null) {
        return '—';
    }

    $number = (float)$value;
    if (abs($number - round($number)) < 0.00001) {
        return number_format((float)round($number), 0, ',', ' ');
    }

    return number_format($number, 2, ',', ' ');
}

function presence_format_metric_signed($value): string
{
    if ($value === null) {
        return '—';
    }

    $number = (float)$value;
    $sign = $number > 0 ? '+' : '';
    return $sign . presence_format_metric_number($number);
}

function presence_get_objectif_period(string $mois): array
{
    $mois = presence_normalize_month($mois);
    $start = $mois . '-01';
    $monthEnd = date('Y-m-t', strtotime($start));
    $today = date('Y-m-d');

    $startTs = strtotime($start);
    $endTs   = strtotime($monthEnd);
    $todayTs = strtotime($today);

    if ($startTs > $todayTs) {
        $effectiveEndTs = $startTs - 86400;
    } else {
        $effectiveEndTs = min($endTs, $todayTs);
    }

    $effectiveEnd = date('Y-m-d', $effectiveEndTs);
    $hasElapsed = ($effectiveEndTs >= $startTs);

    return [
        'mois'               => $mois,
        'label'              => presence_month_label($mois),
        'start'              => $start,
        'month_end'          => $monthEnd,
        'effective_end'      => $effectiveEnd,
        'today'              => $today,
        'is_current_month'   => (date('Y-m') === $mois),
        'has_elapsed_period' => $hasElapsed,
    ];
}

function presence_count_objectif_windows(Presence $presence, ?object $agentInfo, string $dateDebut, string $dateFin): array
{
    if (!$agentInfo || !$dateDebut || !$dateFin || strtotime($dateFin) < strtotime($dateDebut)) {
        return [
            'scheduled_days'      => 0,
            'scheduled_weeks'     => 0,
            'schedule_available'  => false,
        ];
    }

    $schedule = $presence->parseAgentSchedule($agentInfo);
    if (empty($schedule)) {
        return [
            'scheduled_days'      => 0,
            'scheduled_weeks'     => 0,
            'schedule_available'  => false,
        ];
    }

    $scheduledDays = 0;
    $scheduledWeeks = [];

    $cursor = new DateTimeImmutable($dateDebut);
    $end = new DateTimeImmutable($dateFin);

    while ($cursor <= $end) {
        $date = $cursor->format('Y-m-d');
        $config = $presence->getConfigForDate($schedule, $date);
        if ($config) {
            $scheduledDays++;
            $scheduledWeeks[$cursor->format('o-\WW')] = true;
        }
        $cursor = $cursor->modify('+1 day');
    }

    return [
        'scheduled_days'      => $scheduledDays,
        'scheduled_weeks'     => count($scheduledWeeks),
        'schedule_available'  => true,
    ];
}


function presence_build_objectif_target_window(Presence $presence, ?object $agentInfo, string $refMois): array
{
    $refMois = presence_normalize_month($refMois);
    return presence_count_objectif_windows(
        $presence,
        $agentInfo,
        $refMois . '-01',
        date('Y-m-t', strtotime($refMois . '-01'))
    );
}

function presence_build_objectif_period_label(string $frequency, int $divisor, bool $fullMonthTarget = false): string
{
    $divisor = max(0, $divisor);

    if ($fullMonthTarget) {
        return match ($frequency) {
            'day'   => $divisor . ' jour' . ($divisor > 1 ? 's' : '') . ' ouvrable' . ($divisor > 1 ? 's' : '') . ' / planifié' . ($divisor > 1 ? 's' : '') . ' du mois',
            'week'  => $divisor . ' semaine' . ($divisor > 1 ? 's' : '') . ' du mois',
            default => 'Objectif mensuel complet',
        };
    }

    return match ($frequency) {
        'day'   => $divisor . ' jour' . ($divisor > 1 ? 's' : '') . ' planifié' . ($divisor > 1 ? 's' : ''),
        'week'  => $divisor . ' semaine' . ($divisor > 1 ? 's' : '') . ' suivie' . ($divisor > 1 ? 's' : ''),
        default => 'Période mensuelle',
    };
}


function presence_build_objectif_metric(
    array $definition,
    float $targetValue,
    float $actualTotal,
    int $periodDivisor,
    bool $periodHasElapsed,
    bool $actualsAvailable,
    string $sourceMode = 'direct',
    ?string $sourceLabel = null,
    ?int $expectedDivisor = null,
    ?string $periodLabelOverride = null
): array {
    $targetValue = max(0, $targetValue);
    $actualTotal = max(0, $actualTotal);
    $frequency = $definition['frequency'];
    $unitDisplay = $definition['unit_display'];
    $unitShort = $definition['unit_short'];
    $actualDivisor = max(0, $periodDivisor);
    $expectedDivisor = ($expectedDivisor === null) ? $actualDivisor : max(0, $expectedDivisor);

    $comparisonMode = in_array($frequency, ['day', 'week'], true) ? 'normalized' : 'total';
    $status = 'neutral';
    $statusLabel = 'Neutre';
    $metTarget = false;
    $actualNormalized = null;
    $expectedTotal = null;
    $gapValue = null;
    $gapTotal = null;
    $actualDisplay = '—';
    $actualOverTarget = '—';
    $actualTotalDisplay = '—';
    $expectedTotalDisplay = '—';
    $gapDisplay = '—';

    if (!$periodHasElapsed) {
        $status = 'future';
        $statusLabel = 'Période future';
        $sourceMode = 'future';
        $sourceLabel = $sourceLabel ?: 'La période sélectionnée n’a pas encore commencé.';
    } elseif (!$actualsAvailable) {
        $status = 'unavailable';
        $statusLabel = 'Donnée indisponible';
        $sourceMode = 'unavailable';
        $sourceLabel = $sourceLabel ?: 'La source de production est indisponible.';
    } elseif ($comparisonMode === 'normalized' && $expectedDivisor <= 0) {
        $status = 'no_schedule';
        $statusLabel = 'Aucun jour planifié';
        $sourceLabel = $sourceLabel ?: 'Aucun jour planifié sur le mois cible.';
    } else {
        if ($comparisonMode === 'normalized') {
            $actualNormalized = $actualDivisor > 0 ? ($actualTotal / $actualDivisor) : null;
            $expectedTotal = $targetValue * $expectedDivisor;
            $gapValue = ($actualNormalized !== null) ? ($actualNormalized - $targetValue) : null;
            $gapTotal = $actualTotal - $expectedTotal;
            $metTarget = ($gapTotal >= 0);
        } else {
            $actualNormalized = $actualTotal;
            $expectedTotal = $targetValue;
            $gapValue = $actualTotal - $targetValue;
            $gapTotal = $gapValue;
            $metTarget = ($gapValue >= 0);
        }

        $status = $metTarget ? 'ok' : 'below';
        $statusLabel = $metTarget ? 'Objectif atteint' : 'Sous objectif';
        $actualDisplay = presence_format_metric_number($actualNormalized) . ' ' . $unitDisplay;
        $actualOverTarget = presence_format_metric_number($actualNormalized) . ' / ' . presence_format_metric_number($targetValue);
        $actualTotalDisplay = presence_format_metric_number($actualTotal);
        $expectedTotalDisplay = presence_format_metric_number($expectedTotal);
        $gapDisplay = presence_format_metric_signed($gapValue) . ' ' . $unitDisplay;
    }

    $targetDisplay = presence_format_metric_number($targetValue) . ' ' . $unitDisplay;
    $targetShort = presence_format_metric_number($targetValue) . $unitShort;
    $periodLabel = $periodLabelOverride ?: presence_build_objectif_period_label($frequency, $expectedDivisor, false);

    return [
        'key'                    => $definition['key'],
        'label'                  => $definition['label'],
        'description'            => $definition['description'],
        'icon'                   => $definition['icon'],
        'frequency'              => $frequency,
        'frequency_label'        => $definition['frequency_label'],
        'unit_display'           => $unitDisplay,
        'unit_short'             => $unitShort,
        'comparison_mode'        => $comparisonMode,
        'target_value'           => round($targetValue, 2),
        'target_display'         => $targetDisplay,
        'target_short'           => $targetShort,
        'actual_total'           => round($actualTotal, 2),
        'actual_total_display'   => $actualTotalDisplay,
        'actual_value'           => $actualNormalized !== null ? round($actualNormalized, 2) : null,
        'actual_display'         => $actualDisplay,
        'actual_over_target'     => $actualOverTarget,
        'expected_total'         => $expectedTotal !== null ? round($expectedTotal, 2) : null,
        'expected_total_display' => $expectedTotalDisplay,
        'gap_value'              => $gapValue !== null ? round($gapValue, 2) : null,
        'gap_display'            => $gapDisplay,
        'gap_total'              => $gapTotal !== null ? round($gapTotal, 2) : null,
        'gap_total_display'      => ($gapTotal !== null) ? presence_format_metric_signed($gapTotal) : '—',
        'period_divisor'         => $expectedDivisor,
        'period_label'           => $periodLabel,
        'status'                 => $status,
        'status_label'           => $statusLabel,
        'met_target'             => $metTarget,
        'source_mode'            => $sourceMode,
        'source_label'           => $sourceLabel,
    ];
}

function presence_collect_objectif_actuals($campagneModel, string $login, string $dateDebut, string $dateFin, ?object $agent = null): array
{
    $empty = [
        'available'         => false,
        'appels_available'  => false,
        'compta_available'  => false,
        'totals' => [
            'appels_aboutis'    => 0,
            'appels_argumentes' => 0,
            'docs_envoyees'     => 0,
            'ric_semaine'       => 0,
            'mandats_mois'      => 0,
        ],
        'source_modes' => [
            'appels_aboutis'    => 'unavailable',
            'appels_argumentes' => 'unavailable',
            'docs_envoyees'     => 'unavailable',
            'ric_semaine'       => 'unavailable',
            'mandats_mois'      => 'unavailable',
        ],
        'source_labels' => [
            'appels_aboutis'    => 'Source appels indisponible.',
            'appels_argumentes' => 'Source appels indisponible.',
            'docs_envoyees'     => 'Source appels indisponible.',
            'ric_semaine'       => 'Source compta indisponible.',
            'mandats_mois'      => 'Source compta indisponible.',
        ],
    ];

    $campagne = presence_new_campagne_model() ?: $campagneModel;
    $agentIdent = presence_get_agent_ident_value($agent);

    if (!$campagne || !$dateDebut || !$dateFin || strtotime($dateFin) < strtotime($dateDebut)) {
        return $empty;
    }

    $appelsStats = [];
    $comptaStats = [];
    $comptaCouts = [];
    $appelsAvailable = false;
    $comptaAvailable = false;

    if (method_exists($campagne, 'getAllAppelsFiltre')) {
        try {
            $appels = $campagne->getAllAppelsFiltre([
                'dateDebut'   => $dateDebut,
                'dateFin'     => $dateFin,
                'exactDate'   => ($dateDebut === $dateFin ? 1 : 0),
                'campaigns'   => '',
                'idAgents'    => $agentIdent,
                'LoginName'   => $login,
                'kpiFilter'   => '',
                'onlyNonZero' => 0,
            ]);
            $appelsStats = is_array($appels['stats'] ?? null) ? $appels['stats'] : [];
            $appelsAvailable = true;
        } catch (\Throwable $e) {
            $appelsStats = [];
        }
    }

    if (method_exists($campagne, 'getAllComptaFiltre')) {
        try {
            $compta = $campagne->getAllComptaFiltre([
                'dateDebut'      => $dateDebut,
                'dateFin'        => $dateFin,
                'exactDate'      => ($dateDebut === $dateFin ? 1 : 0),
                'campaign'       => '',
                'idAgent'        => $agentIdent,
                'LoginName'      => $login,
                'filterStatusIA' => '',
                'filterCampaign' => '',
                'onlyNonZero'    => 0,
            ]);
            $comptaStats = is_array($compta['stats'] ?? null) ? $compta['stats'] : [];
            $comptaCouts = is_array($compta['couts'] ?? null) ? $compta['couts'] : [];
            $comptaAvailable = true;
        } catch (\Throwable $e) {
            $comptaStats = [];
            $comptaCouts = [];
        }
    }

    $rdvPris = 0.0;
    $rdvQualifies = 0.0;
    $ricDirectFromLines = 0.0;
    $mandatDirectFromLines = 0.0;

    foreach ($comptaCouts as $line) {
        $lineRdvQualifies = presence_extract_first_numeric($line, ['nbRdvQualifies', 'rdvQualifies', 'totalRdvQualifies'], 0) ?? 0;
        $lineRdvPris = presence_extract_first_numeric($line, ['nbRdvPris', 'rdvPris', 'totalRdvPris'], 0) ?? 0;
        $lineRic = presence_extract_first_numeric($line, ['nbRic', 'nbRIC', 'ric', 'totalRic', 'totalRIC'], null);
        $lineMandat = presence_extract_first_numeric($line, ['nbMandats', 'mandats', 'mandatsSignes', 'nbMandatsSignes', 'totalMandats'], null);

        $rdvQualifies += $lineRdvQualifies;
        $rdvPris += $lineRdvPris;
        if ($lineRic !== null) {
            $ricDirectFromLines += $lineRic;
        }
        if ($lineMandat !== null) {
            $mandatDirectFromLines += $lineMandat;
        }
    }

    if ($rdvPris <= 0) {
        $rdvPris = presence_extract_first_numeric($comptaStats, ['totalRdv', 'rdvPris', 'nbRdvPris'], 0) ?? 0;
    }

    if ($rdvQualifies <= 0) {
        $rdvQualifies = presence_extract_first_numeric($comptaStats, ['rdvQualifies', 'totalRdvQualifies', 'nbRdvQualifies'], 0) ?? 0;
    }

    $totals = [
        'appels_aboutis'    => $appelsAvailable ? (presence_extract_first_numeric($appelsStats, ['appelAbouti', 'appelsAboutis', 'totalAboutis', 'nbAppelsAboutis'], 0) ?? 0) : 0,
        'appels_argumentes' => $appelsAvailable ? (presence_extract_first_numeric($appelsStats, ['argumente', 'argued', 'appelsArgumentes', 'nbAppelsArgumentes', 'totalArgumentes'], 0) ?? 0) : 0,
        'docs_envoyees'     => $appelsAvailable ? (presence_extract_first_numeric($appelsStats, ['documentationEnvoyee', 'docsEnvoyees', 'nbDocsEnvoyees', 'totalDocs'], 0) ?? 0) : 0,
        'ric_semaine'       => 0,
        'mandats_mois'      => 0,
    ];

    $sourceModes = [
        'appels_aboutis'    => $appelsAvailable ? 'direct' : 'unavailable',
        'appels_argumentes' => $appelsAvailable ? 'direct' : 'unavailable',
        'docs_envoyees'     => $appelsAvailable ? 'direct' : 'unavailable',
        'ric_semaine'       => $comptaAvailable ? 'direct' : 'unavailable',
        'mandats_mois'      => $comptaAvailable ? 'direct' : 'unavailable',
    ];

    $sourceLabels = [
        'appels_aboutis'    => $appelsAvailable ? 'Source appels : production téléphonique.' : 'Source appels indisponible.',
        'appels_argumentes' => $appelsAvailable ? 'Source appels : production téléphonique.' : 'Source appels indisponible.',
        'docs_envoyees'     => $appelsAvailable ? 'Source appels : production téléphonique.' : 'Source appels indisponible.',
        'ric_semaine'       => $comptaAvailable ? 'Source compta / RIC.' : 'Source compta indisponible.',
        'mandats_mois'      => $comptaAvailable ? 'Source compta / mandats.' : 'Source compta indisponible.',
    ];

    $ricDirect = $comptaAvailable
        ? presence_extract_first_numeric([$comptaStats, $comptaCouts], ['ric_realisees', 'ric', 'RIC', 'totalRic', 'totalRIC', 'nbRic', 'nbRIC'], null)
        : null;
    if ($ricDirect === null && $ricDirectFromLines > 0) {
        $ricDirect = $ricDirectFromLines;
    }
    if ($ricDirect === null && $comptaAvailable) {
        $ricDirect = $rdvPris;
        $sourceModes['ric_semaine'] = 'fallback';
        $sourceLabels['ric_semaine'] = 'Source de secours : RDV pris.';
    }
    $totals['ric_semaine'] = $comptaAvailable ? (float)($ricDirect ?? 0) : 0;

    $mandatDirect = $comptaAvailable
        ? presence_extract_first_numeric([$comptaStats, $comptaCouts], ['mandats_signes', 'mandats', 'mandatsSignes', 'nbMandats', 'nbMandatsSignes', 'totalMandats'], null)
        : null;
    if ($mandatDirect === null && $mandatDirectFromLines > 0) {
        $mandatDirect = $mandatDirectFromLines;
    }
    if ($mandatDirect === null && $comptaAvailable) {
        $mandatDirect = $rdvQualifies;
        $sourceModes['mandats_mois'] = 'fallback';
        $sourceLabels['mandats_mois'] = 'Source de secours : RDV qualifiés.';
    }
    $totals['mandats_mois'] = $comptaAvailable ? (float)($mandatDirect ?? 0) : 0;

    return [
        'available'         => ($appelsAvailable || $comptaAvailable),
        'appels_available'  => $appelsAvailable,
        'compta_available'  => $comptaAvailable,
        'totals'            => $totals,
        'source_modes'      => $sourceModes,
        'source_labels'     => $sourceLabels,
    ];
}

function presence_build_objectif_suivi_item(Presence $presence, Utilisateur $utilisateurModel, $campagneModel, string $login, string $mois): array
{
    $period = presence_get_objectif_period($mois);
    $agent = $presence->getAgentByLogin($login);
    $user = $utilisateurModel->findUserByEmail($login);

    $nom = trim(
        ($user->prenomContact ?? $agent->FirstName ?? '') . ' ' .
            ($user->nomContact ?? $agent->LastName ?? '')
    );
    if ($nom === '') {
        $nom = $login;
    }

    $objectif = presence_build_objectif_defaults(
        $login,
        $nom,
        $period['mois'],
        (int)($user->idUtilisateur ?? 0)
    );

    $objectifRow = ($user && !empty($user->idUtilisateur))
        ? $utilisateurModel->getObjectif($user->idUtilisateur, $period['mois'])
        : null;

    $objectifSource = 'default_sla';
    $objectifSourceLabel = 'SLA par défaut — note de service ' . $period['label'];

    if ($objectifRow) {
        $objectifSource = 'configured';
        $objectifSourceLabel = 'Objectifs paramétrés dans la configuration collaborateur';
        $objectif = [
            'idUtilisateur'         => (int)($user->idUtilisateur ?? 0),
            'login'                 => $login,
            'nom'                   => $nom,
            'mois'                  => $objectifRow->mois,
            'appels_aboutis_obj'    => (int)$objectifRow->appels_aboutis_obj,
            'appels_argumentes_obj' => (int)$objectifRow->appels_argumentes_obj,
            'docs_envoyees_obj'     => (int)$objectifRow->docs_envoyees_obj,
            'ric_semaine_obj'       => (int)$objectifRow->ric_semaine_obj,
            'mandats_mois_obj'      => (int)$objectifRow->mandats_mois_obj,
            'noteObjectif'          => $objectifRow->noteObjectif ?? '',
        ];
    }

    $window = presence_count_objectif_windows(
        $presence,
        $agent,
        $period['start'],
        $period['effective_end']
    );

    $targetWindow = presence_build_objectif_target_window(
        $presence,
        $agent,
        $period['mois']
    );

    $actuals = presence_collect_objectif_actuals(
        $campagneModel,
        $login,
        $period['start'],
        $period['effective_end'],
        $agent
    );

    $metrics = presence_build_objectif_metrics_for_period(
        $objectif,
        $actuals,
        $window,
        ['has_elapsed_period' => (bool)$period['has_elapsed_period']],
        $targetWindow,
        false
    );

    $summary = [
        'configured_count'   => 0,
        'achieved_count'     => 0,
        'below_count'        => 0,
        'pending_count'      => 0,
        'unavailable_count'  => 0,
    ];

    foreach ($metrics as $metric) {
        if (($metric['target_value'] ?? 0) > 0) {
            $summary['configured_count']++;
        }

        if (($metric['status'] ?? '') === 'ok') {
            $summary['achieved_count']++;
        } elseif (($metric['status'] ?? '') === 'below') {
            $summary['below_count']++;
        } elseif (in_array(($metric['status'] ?? ''), ['future', 'no_schedule'], true)) {
            $summary['pending_count']++;
        } elseif (($metric['status'] ?? '') === 'unavailable') {
            $summary['unavailable_count']++;
        }
    }

    return [
        'login'                 => $login,
        'nom'                   => $nom,
        'mois'                  => $period['mois'],
        'mois_label'            => $period['label'],
        'objectif_source'       => $objectifSource,
        'objectif_source_label' => $objectifSourceLabel,
        'objectif'              => $objectif,
        'period' => [
            'start'               => $period['start'],
            'month_end'           => $period['month_end'],
            'effective_end'       => $period['effective_end'],
            'today'               => $period['today'],
            'is_current_month'    => $period['is_current_month'],
            'has_elapsed_period'  => $period['has_elapsed_period'],
            'scheduled_days'      => (int)($window['scheduled_days'] ?? 0),
            'scheduled_weeks'     => (int)($window['scheduled_weeks'] ?? 0),
            'target_scheduled_days'  => (int)($targetWindow['scheduled_days'] ?? 0),
            'target_scheduled_weeks' => (int)($targetWindow['scheduled_weeks'] ?? 0),
            'schedule_available'  => (bool)($window['schedule_available'] ?? false),
        ],
        'actuals'               => $actuals,
        'metrics'               => $metrics,
        'summary'               => $summary,
    ];
}


function presence_truthy($value): bool
{
    if (is_bool($value)) {
        return $value;
    }

    $value = mb_strtolower(trim((string)$value), 'UTF-8');
    return in_array($value, ['1', 'true', 'oui', 'yes', 'on'], true);
}

function presence_normalize_date_value(?string $value, ?string $fallback = null): ?string
{
    $value = trim((string)$value);
    if ($value === '') {
        return $fallback;
    }

    $dateTime = \DateTime::createFromFormat('Y-m-d', $value);
    if ($dateTime && $dateTime->format('Y-m-d') === $value) {
        return $value;
    }

    return $fallback;
}

function presence_days_map(): array
{
    return [
        1 => 'Lundi',
        2 => 'Mardi',
        3 => 'Mercredi',
        4 => 'Jeudi',
        5 => 'Vendredi',
        6 => 'Samedi',
        7 => 'Dimanche',
    ];
}

function presence_format_date_short(string $date): string
{
    return (new \DateTimeImmutable($date))->format('d/m/Y');
}

function presence_format_date_long(string $date): string
{
    $dt = new \DateTimeImmutable($date);
    $days = presence_days_map();
    $months = [
        '01' => 'Janvier',
        '02' => 'Février',
        '03' => 'Mars',
        '04' => 'Avril',
        '05' => 'Mai',
        '06' => 'Juin',
        '07' => 'Juillet',
        '08' => 'Août',
        '09' => 'Septembre',
        '10' => 'Octobre',
        '11' => 'Novembre',
        '12' => 'Décembre',
    ];

    return ($days[(int)$dt->format('N')] ?? $dt->format('l'))
        . ' ' . $dt->format('d')
        . ' ' . ($months[$dt->format('m')] ?? $dt->format('m'))
        . ' ' . $dt->format('Y');
}

function presence_empty_objectif_actuals(): array
{
    return [
        'available'         => false,
        'appels_available'  => false,
        'compta_available'  => false,
        'totals' => [
            'appels_aboutis'    => 0,
            'appels_argumentes' => 0,
            'docs_envoyees'     => 0,
            'ric_semaine'       => 0,
            'mandats_mois'      => 0,
        ],
        'source_modes' => [
            'appels_aboutis'    => 'unavailable',
            'appels_argumentes' => 'unavailable',
            'docs_envoyees'     => 'unavailable',
            'ric_semaine'       => 'unavailable',
            'mandats_mois'      => 'unavailable',
        ],
        'source_labels' => [
            'appels_aboutis'    => 'Source appels indisponible.',
            'appels_argumentes' => 'Source appels indisponible.',
            'docs_envoyees'     => 'Source appels indisponible.',
            'ric_semaine'       => 'Source compta indisponible.',
            'mandats_mois'      => 'Source compta indisponible.',
        ],
    ];
}

function presence_build_objectif_view_period(string $mode, string $mois = '', string $date = '', string $dateDebut = '', string $dateFin = ''): array
{
    $allowedModes = ['month', 'day', 'week', 'date', 'range'];
    $mode = in_array($mode, $allowedModes, true) ? $mode : 'month';
    $today = date('Y-m-d');
    $refMois = presence_normalize_month($mois !== '' ? $mois : date('Y-m'));

    switch ($mode) {
        case 'date':
            $selectedDate = presence_normalize_date_value($date, $today);
            $refMois = substr($selectedDate, 0, 7);
            $start = $refMois . '-01';
            $requestedEnd = $selectedDate;
            $label = '';
            break;

        case 'range':
            $defaultStart = date('Y-m-01');
            $start = presence_normalize_date_value($dateDebut, $defaultStart);
            $requestedEnd = presence_normalize_date_value($dateFin, $today);
            if (strtotime($requestedEnd) < strtotime($start)) {
                [$start, $requestedEnd] = [$requestedEnd, $start];
            }
            $label = 'Plage du ' . presence_format_date_short($start) . ' au ' . presence_format_date_short($requestedEnd);
            $refMois = substr($start, 0, 7);
            break;

        case 'day':
            if ($mois === '' && $date !== '') {
                $refMois = substr((string)presence_normalize_date_value($date, $today), 0, 7);
            }
            $start = $refMois . '-01';
            $requestedEnd = date('Y-m-t', strtotime($start));
            $label = presence_month_label($refMois) . ' — détail par jour';
            break;

        case 'week':
            if ($mois === '' && $date !== '') {
                $refMois = substr((string)presence_normalize_date_value($date, $today), 0, 7);
            }
            $start = $refMois . '-01';
            $requestedEnd = date('Y-m-t', strtotime($start));
            $label = presence_month_label($refMois) . ' — détail par semaine';
            break;

        case 'month':
        default:
            if ($mois === '' && $date !== '') {
                $refMois = substr((string)presence_normalize_date_value($date, $today), 0, 7);
            }
            $start = $refMois . '-01';
            $requestedEnd = date('Y-m-t', strtotime($start));
            $label = presence_month_label($refMois);
            break;
    }

    $startTs = strtotime($start);
    $requestedEndTs = strtotime($requestedEnd);
    $todayTs = strtotime($today);

    if ($startTs > $todayTs) {
        $effectiveEndTs = $startTs - 86400;
    } else {
        $effectiveEndTs = min($requestedEndTs, $todayTs);
    }

    $effectiveEnd = date('Y-m-d', $effectiveEndTs);
    $hasElapsed = ($effectiveEndTs >= $startTs);

    if ($mode === 'date') {
        $label = 'Cumul à date du ' . presence_format_date_long($hasElapsed ? $effectiveEnd : $requestedEnd);
    }

    return [
        'mode'               => $mode,
        'mode_label'         => match ($mode) {
            'day'   => 'Par jour',
            'week'  => 'Par semaine',
            'date'  => 'À date',
            'range' => 'À une plage',
            default => 'Mensuel',
        },
        'label'              => $label,
        'start'              => $start,
        'requested_end'      => $requestedEnd,
        'effective_end'      => $effectiveEnd,
        'today'              => $today,
        'ref_mois'           => $refMois,
        'base_month_label'   => presence_month_label($refMois),
        'is_current_month'   => (date('Y-m') === $refMois),
        'has_elapsed_period' => $hasElapsed,
    ];
}

function presence_objectif_metric_definitions(): array
{
    return [
        'appels_aboutis' => [
            'key'             => 'appels_aboutis',
            'label'           => 'Appels aboutis',
            'description'     => 'Appels effectivement décrochés et comptabilisés dans l’outil.',
            'icon'            => 'fa-phone',
            'frequency'       => 'day',
            'frequency_label' => 'Quotidien',
            'unit_display'    => '/ jour',
            'unit_short'      => '/j',
        ],
        'appels_argumentes' => [
            'key'             => 'appels_argumentes',
            'label'           => 'Appels argumentés',
            'description'     => 'Appels sur lesquels l’argumentaire a été réellement déroulé.',
            'icon'            => 'fa-comments',
            'frequency'       => 'day',
            'frequency_label' => 'Quotidien',
            'unit_display'    => '/ jour',
            'unit_short'      => '/j',
        ],
        'docs_envoyees' => [
            'key'             => 'docs_envoyees',
            'label'           => 'Documentations envoyées',
            'description'     => 'Envois traçables et conformes dans le CRM.',
            'icon'            => 'fa-file-alt',
            'frequency'       => 'day',
            'frequency_label' => 'Quotidien',
            'unit_display'    => '/ jour',
            'unit_short'      => '/j',
        ],
        'ric_semaine' => [
            'key'             => 'ric_semaine',
            'label'           => 'RIC réalisées',
            'description'     => 'Réunions d’information collective effectivement tenues.',
            'icon'            => 'fa-users',
            'frequency'       => 'week',
            'frequency_label' => 'Hebdomadaire',
            'unit_display'    => '/ semaine',
            'unit_short'      => '/sem',
        ],
        'mandats_mois' => [
            'key'             => 'mandats_mois',
            'label'           => 'Mandats signés',
            'description'     => 'Mandats valides, exploitables et effectivement signés.',
            'icon'            => 'fa-pen',
            'frequency'       => 'month',
            'frequency_label' => 'Mensuel',
            'unit_display'    => '/ mois',
            'unit_short'      => '/mois',
        ],
    ];
}

function presence_summarize_objectif_metrics(array $metrics): array
{
    $summary = [
        'configured_count'   => 0,
        'achieved_count'     => 0,
        'below_count'        => 0,
        'pending_count'      => 0,
        'unavailable_count'  => 0,
    ];

    foreach ($metrics as $metric) {
        if (($metric['target_value'] ?? 0) > 0) {
            $summary['configured_count']++;
        }

        if (($metric['status'] ?? '') === 'ok') {
            $summary['achieved_count']++;
        } elseif (($metric['status'] ?? '') === 'below') {
            $summary['below_count']++;
        } elseif (in_array(($metric['status'] ?? ''), ['future', 'no_schedule'], true)) {
            $summary['pending_count']++;
        } elseif (($metric['status'] ?? '') === 'unavailable') {
            $summary['unavailable_count']++;
        }
    }

    return $summary;
}


function presence_build_objectif_metrics_for_period(
    array $objectif,
    array $actuals,
    array $window,
    array $period,
    ?array $targetWindow = null,
    bool $useFullMonthTarget = false
): array {
    $definitions = presence_objectif_metric_definitions();
    $targetWindow = is_array($targetWindow) ? $targetWindow : $window;
    $expectedWindow = $useFullMonthTarget ? $targetWindow : $window;

    $targetDays = (int)($expectedWindow['scheduled_days'] ?? 0);
    $targetWeeks = (int)($expectedWindow['scheduled_weeks'] ?? 0);

    return [
        'appels_aboutis' => presence_build_objectif_metric(
            $definitions['appels_aboutis'],
            (float)$objectif['appels_aboutis_obj'],
            (float)($actuals['totals']['appels_aboutis'] ?? 0),
            (int)($window['scheduled_days'] ?? 0),
            (bool)$period['has_elapsed_period'],
            (bool)$actuals['appels_available'],
            (string)($actuals['source_modes']['appels_aboutis'] ?? 'unavailable'),
            $actuals['source_labels']['appels_aboutis'] ?? null,
            $targetDays,
            $useFullMonthTarget ? presence_build_objectif_period_label('day', $targetDays, true) : null
        ),
        'appels_argumentes' => presence_build_objectif_metric(
            $definitions['appels_argumentes'],
            (float)$objectif['appels_argumentes_obj'],
            (float)($actuals['totals']['appels_argumentes'] ?? 0),
            (int)($window['scheduled_days'] ?? 0),
            (bool)$period['has_elapsed_period'],
            (bool)$actuals['appels_available'],
            (string)($actuals['source_modes']['appels_argumentes'] ?? 'unavailable'),
            $actuals['source_labels']['appels_argumentes'] ?? null,
            $targetDays,
            $useFullMonthTarget ? presence_build_objectif_period_label('day', $targetDays, true) : null
        ),
        'docs_envoyees' => presence_build_objectif_metric(
            $definitions['docs_envoyees'],
            (float)$objectif['docs_envoyees_obj'],
            (float)($actuals['totals']['docs_envoyees'] ?? 0),
            (int)($window['scheduled_days'] ?? 0),
            (bool)$period['has_elapsed_period'],
            (bool)$actuals['appels_available'],
            (string)($actuals['source_modes']['docs_envoyees'] ?? 'unavailable'),
            $actuals['source_labels']['docs_envoyees'] ?? null,
            $targetDays,
            $useFullMonthTarget ? presence_build_objectif_period_label('day', $targetDays, true) : null
        ),
        'ric_semaine' => presence_build_objectif_metric(
            $definitions['ric_semaine'],
            (float)$objectif['ric_semaine_obj'],
            (float)($actuals['totals']['ric_semaine'] ?? 0),
            (int)($window['scheduled_weeks'] ?? 0),
            (bool)$period['has_elapsed_period'],
            (bool)$actuals['compta_available'],
            (string)($actuals['source_modes']['ric_semaine'] ?? 'unavailable'),
            $actuals['source_labels']['ric_semaine'] ?? null,
            $targetWeeks,
            $useFullMonthTarget ? presence_build_objectif_period_label('week', $targetWeeks, true) : null
        ),
        'mandats_mois' => presence_build_objectif_metric(
            $definitions['mandats_mois'],
            (float)$objectif['mandats_mois_obj'],
            (float)($actuals['totals']['mandats_mois'] ?? 0),
            1,
            (bool)$period['has_elapsed_period'],
            (bool)$actuals['compta_available'],
            (string)($actuals['source_modes']['mandats_mois'] ?? 'unavailable'),
            $actuals['source_labels']['mandats_mois'] ?? null,
            1,
            $useFullMonthTarget ? presence_build_objectif_period_label('month', 1, true) : null
        ),
    ];
}

function presence_load_objectif_context(Presence $presence, Utilisateur $utilisateurModel, string $login, string $refMois): array
{
    $agent = $presence->getAgentByLogin($login);
    $user = $utilisateurModel->findUserByEmail($login);

    $nom = trim(
        ($user->prenomContact ?? $agent->FirstName ?? '') . ' ' .
            ($user->nomContact ?? $agent->LastName ?? '')
    );
    if ($nom === '') {
        $nom = $login;
    }

    $objectif = presence_build_objectif_defaults(
        $login,
        $nom,
        $refMois,
        (int)($user->idUtilisateur ?? 0)
    );

    $objectifRow = ($user && !empty($user->idUtilisateur))
        ? $utilisateurModel->getObjectif($user->idUtilisateur, $refMois)
        : null;

    $objectifSource = 'default_sla';
    $objectifSourceLabel = 'Objectifs par défaut selon la note de service ' . presence_month_label($refMois);

    if ($objectifRow) {
        $objectifSource = 'configured';
        $objectifSourceLabel = 'Objectifs paramétrés dans la configuration collaborateur';
        $objectif = [
            'idUtilisateur'         => (int)($user->idUtilisateur ?? 0),
            'login'                 => $login,
            'nom'                   => $nom,
            'mois'                  => $objectifRow->mois,
            'appels_aboutis_obj'    => (int)$objectifRow->appels_aboutis_obj,
            'appels_argumentes_obj' => (int)$objectifRow->appels_argumentes_obj,
            'docs_envoyees_obj'     => (int)$objectifRow->docs_envoyees_obj,
            'ric_semaine_obj'       => (int)$objectifRow->ric_semaine_obj,
            'mandats_mois_obj'      => (int)$objectifRow->mandats_mois_obj,
            'noteObjectif'          => $objectifRow->noteObjectif ?? '',
        ];
    }

    return [
        'agent'                 => $agent,
        'user'                  => $user,
        'nom'                   => $nom,
        'objectif'              => $objectif,
        'objectif_source'       => $objectifSource,
        'objectif_source_label' => $objectifSourceLabel,
    ];
}

function presence_build_breakdown_segments(Presence $presence, ?object $agent, array $period): array
{
    if (!(bool)($period['has_elapsed_period'] ?? false)) {
        return [];
    }

    $mode = (string)($period['mode'] ?? 'month');
    if (!in_array($mode, ['day', 'week'], true)) {
        return [];
    }

    $start = new \DateTimeImmutable((string)$period['start']);
    $end = new \DateTimeImmutable((string)$period['effective_end']);
    if ($end < $start) {
        return [];
    }

    $schedule = $agent ? $presence->parseAgentSchedule($agent) : [];
    $scheduleAvailable = !empty($schedule);

    if ($mode === 'day') {
        $segments = [];
        $cursor = $start;
        while ($cursor <= $end) {
            $date = $cursor->format('Y-m-d');
            $include = true;
            if ($scheduleAvailable) {
                $include = (bool)$presence->getConfigForDate($schedule, $date);
            } else {
                $include = ((int)$cursor->format('N') <= 5);
            }

            if ($include) {
                $segments[] = [
                    'key'                => $date,
                    'bucket'             => 'day',
                    'label'              => presence_format_date_long($date),
                    'short_label'        => $cursor->format('d/m'),
                    'start'              => $date,
                    'requested_end'      => $date,
                    'effective_end'      => $date,
                    'has_elapsed_period' => true,
                    'mode'               => 'date',
                    'mode_label'         => 'Jour',
                    'ref_mois'           => substr($date, 0, 7),
                    'base_month_label'   => presence_month_label(substr($date, 0, 7)),
                    'label_selection'    => 'Date du ' . presence_format_date_long($date),
                ];
            }

            $cursor = $cursor->modify('+1 day');
        }

        return $segments;
    }

    $weeks = [];
    $cursor = $start;
    while ($cursor <= $end) {
        $date = $cursor->format('Y-m-d');
        $include = true;
        if ($scheduleAvailable) {
            $include = (bool)$presence->getConfigForDate($schedule, $date);
        } else {
            $include = ((int)$cursor->format('N') <= 5);
        }

        if ($include) {
            $weekKey = $cursor->format('o-\\WW');
            if (!isset($weeks[$weekKey])) {
                $weekStart = $cursor->modify('monday this week');
                $weekEnd = $cursor->modify('sunday this week');
                if ($weekStart < $start) {
                    $weekStart = $start;
                }
                if ($weekEnd > $end) {
                    $weekEnd = $end;
                }

                $weekStartStr = $weekStart->format('Y-m-d');
                $weekEndStr = $weekEnd->format('Y-m-d');
                $weeks[$weekKey] = [
                    'key'                => $weekKey,
                    'bucket'             => 'week',
                    'label'              => 'Semaine ' . $cursor->format('W') . ' · ' . presence_format_date_short($weekStartStr) . ' → ' . presence_format_date_short($weekEndStr),
                    'short_label'        => 'S' . $cursor->format('W'),
                    'start'              => $weekStartStr,
                    'requested_end'      => $weekEndStr,
                    'effective_end'      => $weekEndStr,
                    'has_elapsed_period' => true,
                    'mode'               => 'range',
                    'mode_label'         => 'Semaine',
                    'ref_mois'           => substr($weekStartStr, 0, 7),
                    'base_month_label'   => presence_month_label(substr($weekStartStr, 0, 7)),
                    'label_selection'    => 'Semaine ' . $cursor->format('W') . ' du ' . presence_format_date_short($weekStartStr) . ' au ' . presence_format_date_short($weekEndStr),
                ];
            }
        }

        $cursor = $cursor->modify('+1 day');
    }

    return array_values($weeks);
}

function presence_build_objectif_breakdowns(Presence $presence, $campagneModel, ?object $agent, string $login, array $objectif, array $period): array
{
    $segments = presence_build_breakdown_segments($presence, $agent, $period);
    if (empty($segments)) {
        return [];
    }

    $breakdowns = [];
    foreach ($segments as $segment) {
        $window = presence_count_objectif_windows(
            $presence,
            $agent,
            $segment['start'],
            $segment['effective_end']
        );

        $actuals = presence_collect_objectif_actuals(
            $campagneModel,
            $login,
            $segment['start'],
            $segment['effective_end'],
            $agent
        );

        $metrics = presence_build_objectif_metrics_for_period($objectif, $actuals, $window, $segment);
        $breakdowns[] = [
            'key'        => $segment['key'],
            'bucket'     => $segment['bucket'],
            'label'      => $segment['label'],
            'short_label' => $segment['short_label'] ?? $segment['label'],
            'start'      => $segment['start'],
            'end'        => $segment['requested_end'],
            'period'     => [
                'scheduled_days'     => (int)($window['scheduled_days'] ?? 0),
                'scheduled_weeks'    => (int)($window['scheduled_weeks'] ?? 0),
                'schedule_available' => (bool)($window['schedule_available'] ?? false),
            ],
            'metrics'    => $metrics,
            'summary'    => presence_summarize_objectif_metrics($metrics),
        ];
    }

    return $breakdowns;
}

function presence_build_objectif_item_for_period(Presence $presence, Utilisateur $utilisateurModel, $campagneModel, string $login, array $period, bool $withBreakdown = false): array
{
    $refMois = (string)($period['ref_mois'] ?? substr((string)$period['start'], 0, 7));
    $context = presence_load_objectif_context($presence, $utilisateurModel, $login, $refMois);
    $agent = $context['agent'];

    $window = [
        'scheduled_days'     => 0,
        'scheduled_weeks'    => 0,
        'schedule_available' => false,
    ];
    $actuals = presence_empty_objectif_actuals();
    $targetWindow = presence_build_objectif_target_window(
        $presence,
        $agent,
        $refMois
    );

    if ((bool)($period['has_elapsed_period'] ?? false)) {
        $window = presence_count_objectif_windows(
            $presence,
            $agent,
            (string)$period['start'],
            (string)$period['effective_end']
        );

        $actuals = presence_collect_objectif_actuals(
            $campagneModel,
            $login,
            (string)$period['start'],
            (string)$period['effective_end'],
            $agent
        );
    }

    $metrics = presence_build_objectif_metrics_for_period(
        $context['objectif'],
        $actuals,
        $window,
        $period,
        $targetWindow,
        false
    );

    $item = [
        'login'                 => $login,
        'nom'                   => $context['nom'],
        'mois'                  => $refMois,
        'mois_label'            => presence_month_label($refMois),
        'objectif_source'       => $context['objectif_source'],
        'objectif_source_label' => $context['objectif_source_label'],
        'objectif'              => $context['objectif'],
        'period' => [
            'mode'               => $period['mode'],
            'mode_label'         => $period['mode_label'],
            'label'              => $period['label'],
            'start'              => $period['start'],
            'requested_end'      => $period['requested_end'],
            'effective_end'      => $period['effective_end'],
            'today'              => $period['today'],
            'is_current_month'   => $period['is_current_month'],
            'has_elapsed_period' => $period['has_elapsed_period'],
            'scheduled_days'     => (int)($window['scheduled_days'] ?? 0),
            'scheduled_weeks'    => (int)($window['scheduled_weeks'] ?? 0),
            'target_scheduled_days'  => (int)($targetWindow['scheduled_days'] ?? 0),
            'target_scheduled_weeks' => (int)($targetWindow['scheduled_weeks'] ?? 0),
            'schedule_available' => (bool)($window['schedule_available'] ?? false),
        ],
        'actuals'               => $actuals,
        'metrics'               => $metrics,
        'summary'               => presence_summarize_objectif_metrics($metrics),
        'breakdowns'            => [],
    ];

    if ($withBreakdown) {
        $item['breakdowns'] = presence_build_objectif_breakdowns(
            $presence,
            $campagneModel,
            $agent,
            $login,
            $context['objectif'],
            $period
        );
    }

    return $item;
}

function presence_build_objectif_items_summary(array $items): array
{
    $summary = [
        'agents_count'           => count($items),
        'configured_agents'      => 0,
        'default_agents'         => 0,
        'achieved_indicators'    => 0,
        'configured_indicators'  => 0,
        'below_indicators'       => 0,
        'pending_indicators'     => 0,
        'unavailable_indicators' => 0,
    ];

    foreach ($items as $item) {
        if (($item['objectif_source'] ?? '') === 'configured') {
            $summary['configured_agents']++;
        } else {
            $summary['default_agents']++;
        }

        $summary['achieved_indicators']    += (int)($item['summary']['achieved_count'] ?? 0);
        $summary['configured_indicators']  += (int)($item['summary']['configured_count'] ?? 0);
        $summary['below_indicators']       += (int)($item['summary']['below_count'] ?? 0);
        $summary['pending_indicators']     += (int)($item['summary']['pending_count'] ?? 0);
        $summary['unavailable_indicators'] += (int)($item['summary']['unavailable_count'] ?? 0);
    }

    return $summary;
}


// ──────────────────────────────────────────────────────────────────
// ACTION : getCampagnes
// ──────────────────────────────────────────────────────────────────

if ($action === 'getCampagnes') {
    $etat = isset($_GET['etatCampagne']) ? (int)$_GET['etatCampagne'] : null;

    echo json_encode([
        'success'   => true,
        'campagnes' => $presence->getCampagnes($etat),
    ]);
    exit;
}

if ($action === 'getObjectifs') {

    $mois        = trim($_GET['mois']   ?? date('Y-m'));
    $loginSingle = trim($_GET['login']  ?? '');
    $loginsMulti = trim($_GET['logins'] ?? '');
    $utilisateurModel = new Utilisateur();
    // Construire la liste des logins à interroger
    $logins = [];
    if ($loginSingle !== '') {
        $logins = [$loginSingle];
    } elseif ($loginsMulti !== '') {
        $logins = array_values(array_filter(array_map('trim', explode(',', $loginsMulti))));
    }

    if (empty($logins)) {
        echo json_encode(['success' => false, 'error' => 'login ou logins requis']);
        exit;
    }

    $objectifs = [];

    foreach ($logins as $login) {
        // Trouver l'utilisateur wbcc par son login (= email)
        $user = $utilisateurModel->findUserByEmail($login);

        if (!$user) {
            // login inconnu dans wbcc_utilisateur
            $objectifs[$login] = null;
            continue;
        }

        $obj = $utilisateurModel->getObjectif($user->idUtilisateur, $mois);

        if ($obj) {
            $objectifs[$login] = [
                'idUtilisateur'         => (int) $user->idUtilisateur,
                'login'                 => $login,
                'nom'                   => trim(($user->prenomContact ?? '') . ' ' . ($user->nomContact ?? '')),
                'mois'                  => $obj->mois,
                'appels_aboutis_obj'    => (int) $obj->appels_aboutis_obj,
                'appels_argumentes_obj' => (int) $obj->appels_argumentes_obj,
                'docs_envoyees_obj'     => (int) $obj->docs_envoyees_obj,
                'ric_semaine_obj'       => (int) $obj->ric_semaine_obj,
                'mandats_mois_obj'      => (int) $obj->mandats_mois_obj,
                'noteObjectif'          => $obj->noteObjectif ?? '',
            ];
        } else {
            $objectifs[$login] = null;
        }
    }

    // Si un seul login demandé → réponse simplifiée
    if (count($logins) === 1) {
        echo json_encode([
            'success'  => true,
            'mois'     => $mois,
            'login'    => $logins[0],
            'objectif' => $objectifs[$logins[0]],
        ]);
    } else {
        echo json_encode([
            'success'   => true,
            'mois'      => $mois,
            'objectifs' => $objectifs,
        ]);
    }
    exit;
}


if ($action === 'getObjectifsSuivi') {

    $mois = presence_normalize_month(trim($_GET['mois'] ?? date('Y-m')));
    $loginSingle = trim($_GET['login'] ?? '');
    $loginsMulti = trim($_GET['logins'] ?? '');

    $utilisateurModel = new Utilisateur();
    $campagneModel = presence_get_campagne_model();

    $logins = [];
    if ($loginSingle !== '') {
        $logins[] = $loginSingle;
    } elseif ($loginsMulti !== '') {
        $logins = array_values(array_filter(array_map('trim', explode(',', $loginsMulti))));
    } else {
        foreach ($presence->getAgents() as $agentItem) {
            $login = trim((string)($agentItem->LoginName ?? ''));
            if ($login !== '') {
                $logins[] = $login;
            }
        }
    }

    $logins = array_values(array_unique($logins));

    if (empty($logins)) {
        echo json_encode(['success' => false, 'error' => 'Aucun agent disponible pour le suivi des objectifs.']);
        exit;
    }

    $items = [];
    foreach ($logins as $login) {
        try {
            $items[] = presence_build_objectif_suivi_item($presence, $utilisateurModel, $campagneModel, $login, $mois);
        } catch (\Throwable $e) {
            $items[] = [
                'login'                 => $login,
                'nom'                   => $login,
                'mois'                  => $mois,
                'mois_label'            => presence_month_label($mois),
                'objectif_source'       => 'default_sla',
                'objectif_source_label' => 'Erreur de lecture, SLA par défaut conservé',
                'objectif'              => presence_build_objectif_defaults($login, $login, $mois),
                'period'                => presence_get_objectif_period($mois),
                'actuals'               => [
                    'available'         => false,
                    'appels_available'  => false,
                    'compta_available'  => false,
                    'totals'            => [],
                    'source_modes'      => [],
                    'source_labels'     => [],
                ],
                'metrics'               => [],
                'summary'               => [
                    'configured_count'   => 0,
                    'achieved_count'     => 0,
                    'below_count'        => 0,
                    'pending_count'      => 0,
                    'unavailable_count'  => 5,
                ],
                'error'                 => $e->getMessage(),
            ];
        }
    }

    usort($items, static function ($a, $b) {
        return strcasecmp((string)($a['nom'] ?? $a['login'] ?? ''), (string)($b['nom'] ?? $b['login'] ?? ''));
    });

    $summary = [
        'agents_count'         => count($items),
        'configured_agents'    => 0,
        'default_agents'       => 0,
        'achieved_indicators'  => 0,
        'configured_indicators' => 0,
        'below_indicators'     => 0,
        'pending_indicators'   => 0,
        'unavailable_indicators' => 0,
    ];

    foreach ($items as $item) {
        if (($item['objectif_source'] ?? '') === 'configured') {
            $summary['configured_agents']++;
        } else {
            $summary['default_agents']++;
        }

        $summary['achieved_indicators']   += (int)($item['summary']['achieved_count'] ?? 0);
        $summary['configured_indicators'] += (int)($item['summary']['configured_count'] ?? 0);
        $summary['below_indicators']      += (int)($item['summary']['below_count'] ?? 0);
        $summary['pending_indicators']    += (int)($item['summary']['pending_count'] ?? 0);
        $summary['unavailable_indicators'] += (int)($item['summary']['unavailable_count'] ?? 0);
    }

    if (count($items) === 1) {
        echo json_encode([
            'success' => true,
            'mois'    => $mois,
            'item'    => $items[0],
            'summary' => $summary,
        ]);
    } else {
        echo json_encode([
            'success' => true,
            'mois'    => $mois,
            'items'   => $items,
            'summary' => $summary,
        ]);
    }
    exit;
}


if ($action === 'getObjectifsVision') {
    $mode = trim((string)($_GET['mode'] ?? $_POST['mode'] ?? 'month'));
    $mois = trim((string)($_GET['mois'] ?? $_POST['mois'] ?? date('Y-m')));
    $date = trim((string)($_GET['date'] ?? $_POST['date'] ?? ''));
    $dateDebut = trim((string)($_GET['dateDebut'] ?? $_POST['dateDebut'] ?? ''));
    $dateFin = trim((string)($_GET['dateFin'] ?? $_POST['dateFin'] ?? ''));
    $loginSingle = trim((string)($_GET['login'] ?? $_POST['login'] ?? ''));
    $loginsMulti = trim((string)($_GET['logins'] ?? $_POST['logins'] ?? ''));
    $withBreakdownRequested = presence_truthy($_GET['with_breakdown'] ?? $_POST['with_breakdown'] ?? '0');

    $utilisateurModel = new Utilisateur();
    $campagneModel = presence_get_campagne_model();
    $period = presence_build_objectif_view_period($mode, $mois, $date, $dateDebut, $dateFin);

    $logins = [];
    if ($loginSingle !== '') {
        $logins[] = $loginSingle;
    } elseif ($loginsMulti !== '') {
        $logins = array_values(array_filter(array_map('trim', explode(',', $loginsMulti))));
    } else {
        foreach ($presence->getAgents() as $agentItem) {
            $login = trim((string)($agentItem->LoginName ?? ''));
            if ($login !== '') {
                $logins[] = $login;
            }
        }
    }

    $logins = array_values(array_unique($logins));
    if (empty($logins)) {
        echo json_encode(['success' => false, 'error' => 'Aucun agent disponible pour le suivi des objectifs.']);
        exit;
    }

    $includeBreakdown = $withBreakdownRequested && count($logins) === 1;
    $items = [];

    foreach ($logins as $login) {
        try {
            $items[] = presence_build_objectif_item_for_period(
                $presence,
                $utilisateurModel,
                $campagneModel,
                $login,
                $period,
                $includeBreakdown
            );
        } catch (\Throwable $e) {
            $items[] = [
                'login'                 => $login,
                'nom'                   => $login,
                'mois'                  => $period['ref_mois'],
                'mois_label'            => $period['base_month_label'],
                'objectif_source'       => 'default_sla',
                'objectif_source_label' => 'Erreur de lecture, objectifs par défaut conservés',
                'objectif'              => presence_build_objectif_defaults($login, $login, $period['ref_mois']),
                'period' => [
                    'mode'               => $period['mode'],
                    'mode_label'         => $period['mode_label'],
                    'label'              => $period['label'],
                    'start'              => $period['start'],
                    'requested_end'      => $period['requested_end'],
                    'effective_end'      => $period['effective_end'],
                    'today'              => $period['today'],
                    'is_current_month'   => $period['is_current_month'],
                    'has_elapsed_period' => $period['has_elapsed_period'],
                    'scheduled_days'     => 0,
                    'scheduled_weeks'    => 0,
                    'schedule_available' => false,
                ],
                'actuals'               => presence_empty_objectif_actuals(),
                'metrics'               => [],
                'summary'               => [
                    'configured_count'   => 0,
                    'achieved_count'     => 0,
                    'below_count'        => 0,
                    'pending_count'      => 0,
                    'unavailable_count'  => 5,
                ],
                'breakdowns'            => [],
                'error'                 => $e->getMessage(),
            ];
        }
    }

    usort($items, static function ($a, $b) {
        return strcasecmp((string)($a['nom'] ?? $a['login'] ?? ''), (string)($b['nom'] ?? $b['login'] ?? ''));
    });

    $summary = presence_build_objectif_items_summary($items);

    $payload = [
        'success' => true,
        'query' => [
            'mode'               => $period['mode'],
            'mode_label'         => $period['mode_label'],
            'label'              => $period['label'],
            'mois'               => $period['ref_mois'],
            'mois_label'         => $period['base_month_label'],
            'start'              => $period['start'],
            'requested_end'      => $period['requested_end'],
            'effective_end'      => $period['effective_end'],
            'has_elapsed_period' => $period['has_elapsed_period'],
            'with_breakdown'     => $includeBreakdown,
        ],
        'summary' => $summary,
    ];

    if (count($items) === 1) {
        $payload['item'] = $items[0];
    } else {
        $payload['items'] = $items;
    }

    echo json_encode($payload);
    exit;
}


// ──────────────────────────────────────────────────────────────────
// ACTION : getAgentIdent
// Retourne l'Ident (code agent Vocalcom) pour un login donné.
// Appelé par le front pour pré-remplir le champ "Code Agent".
// ──────────────────────────────────────────────────────────────────

if ($action === 'getAgentIdent') {
    $login = trim($_GET['login'] ?? '');
    if ($login === '') {
        echo json_encode(['success' => false, 'error' => 'login requis']);
        exit;
    }

    $ident = $presence->getAgentIdentByLogin($login);
    echo json_encode([
        'success' => true,
        'ident'   => $ident,
    ]);
    exit;
}
/* ================================
 * AGENTS
 * ================================ */

if ($action == "getAgents") {
    $agents = $presence->getAgents();
    echo json_encode(['success' => true, 'data' => $agents]);
    exit;
}

if ($action == "getAgent") {
    if (empty($_GET['login'])) {
        echo json_encode(['success' => false, 'error' => 'login requis']);
        exit;
    }
    $agent = $presence->getAgentByLogin($_GET['login']);
    echo json_encode(['success' => true, 'data' => $agent]);
    exit;
}

if ($action === "getPrimeReelleRdv") {
    $body = presence_read_json_body();
    $login = trim((string)($_GET['login'] ?? $_POST['login'] ?? ($body['login'] ?? '')));
    $dateDebut = trim((string)($_GET['dateDebut'] ?? $_POST['dateDebut'] ?? ($body['dateDebut'] ?? '')));
    $dateFin = trim((string)($_GET['dateFin'] ?? $_POST['dateFin'] ?? ($body['dateFin'] ?? '')));

    if ($login === '' || $dateDebut === '' || $dateFin === '') {
        echo json_encode(['success' => false, 'error' => 'login, dateDebut et dateFin requis']);
        exit;
    }

    $campagne = presence_get_campagne_model();

    if (!$campagne || !method_exists($campagne, 'getAllComptaFiltre')) {
        echo json_encode([
            'success' => true,
            'data' => [
                'login' => $login,
                'dateDebut' => $dateDebut,
                'dateFin' => $dateFin,
                'primeReelle' => 0,
                'rdvQualifies' => 0,
                'rdvPris' => 0,
                'montantLatent' => 0,
                'available' => false
            ]
        ]);
        exit;
    }

    try {
        $compta = $campagne->getAllComptaFiltre([
            'LoginName' => $login,
            'dateDebut' => $dateDebut,
            'dateFin' => $dateFin,
            'exactDate' => ($dateDebut === $dateFin ? 1 : 0),
        ]);

        $grouped = is_array($compta['couts'] ?? null) ? $compta['couts'] : [];
        $rdvQualifies = 0;
        $rdvPris = 0;

        foreach ($grouped as $line) {
            $rdvQualifies += (int)($line['nbRdvQualifies'] ?? 0);
            $rdvPris += (int)($line['nbRdvPris'] ?? 0);
        }

        if ($rdvPris <= 0) {
            $rdvPris = (int)($compta['stats']['totalRdv'] ?? 0);
        }

        echo json_encode([
            'success' => true,
            'data' => [
                'login' => $login,
                'dateDebut' => $dateDebut,
                'dateFin' => $dateFin,
                'primeReelle' => round((float)($compta['montantReel'] ?? 0), 2),
                'montantLatent' => round((float)($compta['montantLatent'] ?? 0), 2),
                'rdvQualifies' => $rdvQualifies,
                'rdvPris' => $rdvPris,
                'available' => true
            ]
        ]);
    } catch (\Throwable $e) {
        echo json_encode([
            'success' => true,
            'data' => [
                'login' => $login,
                'dateDebut' => $dateDebut,
                'dateFin' => $dateFin,
                'primeReelle' => 0,
                'rdvQualifies' => 0,
                'rdvPris' => 0,
                'montantLatent' => 0,
                'available' => false
            ]
        ]);
    }
    exit;
}

/* ================================
 * PRÉSENCE JOUR
 * ✅ Horaires lus depuis la BDD de l'agent
 * ================================ */

if ($action == "getPresenceDay") {
    if (empty($_GET['login']) || empty($_GET['date'])) {
        echo json_encode(['success' => false, 'error' => 'login et date requis']);
        exit;
    }

    $login = $_GET['login'];
    $date  = $_GET['date'];

    // ✅ Charger le planning de l'agent depuis la BDD
    $agentInfo = $presence->getAgentByLogin($login);
    $schedule  = $agentInfo ? $presence->parseAgentSchedule($agentInfo) : [];
    $config    = $presence->getConfigForDate($schedule, $date);

    // Jour non travaillé selon le planning de l'agent
    if ($config === null) {
        echo json_encode([
            'success'    => true,
            'login'      => $login,
            'date'       => $date,
            'notWorking' => true,
            'message'    => "L'agent ne travaille pas ce jour selon son planning",
        ]);
        exit;
    }

    $activities = $presence->getUserActivity($login, $date, $date);
    $sessions   = $presence->buildSessions($activities);
    $metrics    = $presence->calculateDay($sessions, $date, $config);

    echo json_encode([
        'success'  => true,
        'login'    => $login,
        'date'     => $date,
        'config'   => $config,
        'sessions' => $sessions,
        'metrics'  => $metrics,
    ]);
    exit;
}

/* ================================
 * PRÉSENCE PAR JOUR
 * ✅ Planning BDD propre à chaque agent
 *    - jours travaillés selon jourTravail
 *    - horaires selon horaireTravail
 *    - pauses selon hdPause / hfPause
 * ================================ */

if ($action == "getPresenceByDay") {
    $dateDebut = $_GET['dateDebut'] ?? date('Y-m-d');
    $dateFin   = $_GET['dateFin']   ?? date('Y-m-d');
    $agents    = $_GET['agents']    ?? '';

    $agentLogins = [];
    if (!empty($agents)) {
        $agentLogins = array_map('trim', explode(',', $agents));
        $agentLogins = array_filter($agentLogins);
    }

    if (empty($agentLogins)) {
        $allAgents   = $presence->getAgents();
        $agentLogins = array_map(fn($a) => $a->LoginName, $allAgents);
    }

    $activities = $presence->getUsersActivityRange(
        array_values($agentLogins),
        $dateDebut,
        $dateFin
    );

    // ✅ une seule requête pour tous les justificatifs et tickets de la période
    $justifIndex = $presence->getJustificationsIndex(
        array_values($agentLogins),
        $dateDebut,
        $dateFin
    );
    $ticketIndex = $presence->getTechnicalTicketCoverageIndex(
        array_values($agentLogins),
        $dateDebut,
        $dateFin
    );

    $grouped = [];
    foreach ($activities as $act) {
        $grouped[$act->UserLogin][] = $act;
    }

    $results = [];

    foreach ($agentLogins as $login) {
        $agentInfo = $presence->getAgentByLogin($login);
        $schedule  = $agentInfo ? $presence->parseAgentSchedule($agentInfo) : [];

        $sessions = $presence->buildSessions($grouped[$login] ?? []);

        $d   = new DateTime($dateDebut);
        $end = new DateTime($dateFin);

        while ($d <= $end) {
            $date = $d->format('Y-m-d');

            $config = $presence->getConfigForDate($schedule, $date);

            if ($config !== null) {
                $dayStart = new DateTime("$date 00:00:00");
                $dayEnd   = new DateTime("$date 23:59:59");

                $daySessions = array_values(array_filter(
                    $sessions,
                    fn($s) => isset($s['start'], $s['end'])
                        && $s['start'] <= $dayEnd
                        && $s['end'] >= $dayStart
                ));

                $metrics = $presence->calculateDay($daySessions, $date, $config);

                // ✅ injecter le statut du justificatif sur chaque anomalie
                $metrics['anomalies'] = $presence->applyJustificationsToAnomalies(
                    $metrics['anomalies'] ?? [],
                    $login,
                    $date,
                    $justifIndex,
                    $ticketIndex,
                    $config
                );

                // ✅ agrégats utiles pour le front
                $metrics['minutesRetenue'] = array_reduce(
                    $metrics['anomalies'],
                    fn($carry, $a) => $carry + (float)($a['dureeRetenueMinutes'] ?? 0),
                    0
                );

                $metrics['hasAbsenceRetenue'] = !empty(array_filter(
                    $metrics['anomalies'],
                    fn($a) => ($a['type'] ?? null) === 'absence'
                        && !empty($a['retenueApplicable'])
                ));

                $results[] = [
                    'login'      => $login,
                    'date'       => $date,
                    'dayName'    => getDayName($date),
                    'isEmptyDay' => empty($daySessions),
                    'config'     => $config,
                    'metrics'    => $metrics,
                ];
            }

            $d->modify('+1 day');
        }
    }

    echo json_encode([
        'success' => true,
        'period'  => [$dateDebut, $dateFin],
        'agents'  => array_values($agentLogins),
        'results' => $results,
    ]);
    exit;
}

if ($action == "getPresenceByDay2") {
    $dateDebut = $_GET['dateDebut'] ?? date('Y-m-d');
    $dateFin   = $_GET['dateFin']   ?? date('Y-m-d');
    $agents    = $_GET['agents']    ?? '';

    // Parse agents demandés
    $agentLogins = [];
    if (!empty($agents)) {
        $agentLogins = array_map('trim', explode(',', $agents));
        $agentLogins = array_filter($agentLogins);
    }

    // Si aucun agent spécifié, prendre tous les agents actifs
    if (empty($agentLogins)) {
        $allAgents   = $presence->getAgents();
        $agentLogins = array_map(fn($a) => $a->LoginName, $allAgents);
    }

    // ✅ Charger les logs en 1 seule requête pour tous les agents
    $activities = $presence->getUsersActivityRange(
        array_values($agentLogins),
        $dateDebut,
        $dateFin
    );

    $grouped = [];
    foreach ($activities as $act) {
        $grouped[$act->UserLogin][] = $act;
    }

    $results = [];

    foreach ($agentLogins as $login) {
        // ✅ Planning de l'agent depuis la BDD
        $agentInfo = $presence->getAgentByLogin($login);
        $schedule  = $agentInfo ? $presence->parseAgentSchedule($agentInfo) : [];

        // Sessions de l'agent sur toute la période
        $sessions = $presence->buildSessions($grouped[$login] ?? []);

        $d   = new DateTime($dateDebut);
        $end = new DateTime($dateFin);

        while ($d <= $end) {
            $date = $d->format('Y-m-d');

            // ✅ Vérifier si l'agent travaille ce jour selon son planning
            $config = $presence->getConfigForDate($schedule, $date);

            if ($config !== null) {
                // Filtrer les sessions du jour
                $dayStart = new DateTime("$date 00:00:00");
                $dayEnd   = new DateTime("$date 23:59:59");

                $daySessions = array_values(array_filter(
                    $sessions,
                    fn($s) => isset($s['start'], $s['end'])
                        && $s['start'] <= $dayEnd
                        && $s['end'] >= $dayStart
                ));

                // ✅ Calcul avec les horaires/pauses de l'agent pour ce jour précis
                $metrics = $presence->calculateDay($daySessions, $date, $config);

                $results[] = [
                    'login'      => $login,
                    'date'       => $date,
                    'dayName'    => getDayName($date),
                    'isEmptyDay' => empty($daySessions),
                    'config'     => $config,   // horaires réels de l'agent pour ce jour
                    'metrics'    => $metrics,
                ];
            }
            // Si $config === null : jour non travaillé → on ne l'inclut pas dans les résultats

            $d->modify('+1 day');
        }
    }

    echo json_encode([
        'success' => true,
        'period'  => [$dateDebut, $dateFin],
        'agents'  => array_values($agentLogins),
        'results' => $results,
    ]);
    exit;
}

/* ================================
 * ANOMALIES RANGE
 * ✅ Planning BDD de chaque agent (géré dans le modèle)
 * ================================ */

if ($action == "getAnomaliesRange") {
    $dateDebut = $_GET['dateDebut'] ?? date('Y-m-d');
    $dateFin   = $_GET['dateFin']   ?? date('Y-m-d');
    $agent     = $_GET['agent']     ?? null;
    $type      = $_GET['type']      ?? null;

    $result = $presence->getAnomaliesRange($dateDebut, $dateFin, $agent, $type);

    echo json_encode(['success' => true, 'anomalies' => $result]);
    exit;
}

/* ================================
 * PRÉSENCE SEMAINE
 * ✅ Planning BDD de l'agent
 * ================================ */

if ($action == "getPresenceWeek") {
    if (empty($_GET['login']) || empty($_GET['date'])) {
        echo json_encode(['success' => false, 'error' => 'login et date requis']);
        exit;
    }

    $login = $_GET['login'];
    $date  = $_GET['date'];

    $start = date('Y-m-d', strtotime('monday this week', strtotime($date)));
    $end   = date('Y-m-d', strtotime('friday this week', strtotime($date)));

    // ✅ Planning de l'agent depuis la BDD
    $agentInfo = $presence->getAgentByLogin($login);
    $schedule  = $agentInfo ? $presence->parseAgentSchedule($agentInfo) : [];

    $activities = $presence->getUserActivity($login, $start, $end);
    $sessions   = $presence->buildSessions($activities);

    $days   = [];
    $period = new DatePeriod(
        new DateTime($start),
        new DateInterval('P1D'),
        (new DateTime($end))->modify('+1 day')
    );

    foreach ($period as $d) {
        $ds = $d->format('Y-m-d');

        // ✅ Config depuis le planning BDD de l'agent
        $config = !empty($schedule)
            ? $presence->getConfigForDate($schedule, $ds)
            : null;

        if ($config === null) continue;

        $dayStart = new DateTime("$ds 00:00:00");
        $dayEnd   = new DateTime("$ds 23:59:59");

        $daySessions = array_values(array_filter(
            $sessions,
            fn($s) => isset($s['start'], $s['end'])
                && $s['start'] <= $dayEnd
                && $s['end'] >= $dayStart
        ));

        $days[$ds] = $presence->calculateDay($daySessions, $ds, $config);
    }

    echo json_encode([
        'success' => true,
        'period'  => [$start, $end],
        'days'    => $days,
        'total'   => $presence->aggregate($days),
    ]);
    exit;
}

/* ================================
 * PRÉSENCE MOIS
 * ✅ Planning BDD de l'agent
 * ================================ */

if ($action == "getPresenceMonth") {
    if (empty($_GET['login']) || empty($_GET['date'])) {
        echo json_encode(['success' => false, 'error' => 'login et date requis']);
        exit;
    }

    $login = $_GET['login'];
    $date  = $_GET['date'];

    $start = date('Y-m-01', strtotime($date));
    $end   = date('Y-m-t',  strtotime($date));

    // ✅ Planning de l'agent depuis la BDD
    $agentInfo = $presence->getAgentByLogin($login);
    $schedule  = $agentInfo ? $presence->parseAgentSchedule($agentInfo) : [];

    $activities = $presence->getUserActivity($login, $start, $end);
    $sessions   = $presence->buildSessions($activities);

    $days   = [];
    $period = new DatePeriod(
        new DateTime($start),
        new DateInterval('P1D'),
        (new DateTime($end))->modify('+1 day')
    );

    foreach ($period as $d) {
        $ds = $d->format('Y-m-d');

        // ✅ Config depuis le planning BDD de l'agent
        $config = !empty($schedule)
            ? $presence->getConfigForDate($schedule, $ds)
            : null;

        if ($config === null) continue;

        $dayStart = new DateTime("$ds 00:00:00");
        $dayEnd   = new DateTime("$ds 23:59:59");

        $daySessions = array_values(array_filter(
            $sessions,
            fn($s) => isset($s['start'], $s['end'])
                && $s['start'] <= $dayEnd
                && $s['end'] >= $dayStart
        ));

        $days[$ds] = $presence->calculateDay($daySessions, $ds, $config);
    }

    echo json_encode([
        'success' => true,
        'period'  => [$start, $end],
        'days'    => $days,
        'total'   => $presence->aggregate($days),
    ]);
    exit;
}

/* ================================
 * RETENUE
 * ✅ Planning BDD de l'agent (géré dans le modèle)
 * ================================ */

if ($action == "calculateRetenue") {
    if (empty($_GET['login'])) {
        echo json_encode(['success' => false, 'error' => 'login requis']);
        exit;
    }

    $retenue = $presence->calculateRetenue(
        $_GET['login'],
        $_GET['dateDebut'] ?? date('Y-m-01'),
        $_GET['dateFin']   ?? date('Y-m-d'),
        isset($_GET['honoraires_mensuels']) ? floatval($_GET['honoraires_mensuels']) : 0,
        isset($_GET['temps_planifie_mensuel']) ? intval($_GET['temps_planifie_mensuel']) : 0
    );

    echo json_encode(['success' => true, 'data' => $retenue]);
    exit;
}

/* ================================
 * CLASSEMENT RANGE
 * ✅ Planning BDD de chaque agent (géré dans le modèle)
 * ================================ */

if ($action === "getClassementRange") {
    $dateDebut = $_GET['dateDebut'] ?? date('Y-m-01');
    $dateFin   = $_GET['dateFin']   ?? date('Y-m-t');

    $data = $presence->getClassementRange($dateDebut, $dateFin);

    echo json_encode(['success' => true, 'data' => $data]);
    exit;
}

/* ================================
 * TEMPS RÉEL
 * ✅ Planning BDD de l'agent (géré dans le modèle)
 * ================================ */

if ($action == "getRealTimeStatus") {
    if (empty($_GET['login'])) {
        echo json_encode(['success' => false, 'error' => 'login requis']);
        exit;
    }

    // ✅ Ne plus passer de config en paramètre : le modèle lit directement la BDD
    echo json_encode([
        'success' => true,
        'data'    => $presence->getRealTimeStatus($_GET['login'])
    ]);
    exit;
}

/* ================================
 * PRÉSENCE PAR JOUR - DATATABLES (OPTIMISÉ)
 * ✅ Planning BDD propre à chaque agent
 * ================================ */

if ($action === "getPresenceByDayTable") {

    $draw   = intval($_GET['draw']   ?? 1);
    $start  = intval($_GET['start']  ?? 0);
    $length = intval($_GET['length'] ?? 25);

    $searchValue = trim($_GET['search']['value'] ?? '');
    $orderCol    = intval($_GET['order'][0]['column'] ?? 2);
    $orderDir    = ($_GET['order'][0]['dir'] ?? 'asc') === 'desc' ? 'desc' : 'asc';

    $dateDebut = substr($_GET['dateDebut'] ?? date('Y-m-d'), 0, 10);
    $dateFin   = substr($_GET['dateFin']   ?? date('Y-m-d'), 0, 10);
    if ($dateDebut > $dateFin) {
        [$dateDebut, $dateFin] = [$dateFin, $dateDebut];
    }

    $agentsParam     = trim($_GET['agents']    ?? '');
    $adherenceFilter = trim($_GET['adherence'] ?? '');

    $agentLogins = [];
    if ($agentsParam !== '') {
        $agentLogins = array_values(array_filter(array_map('trim', explode(',', $agentsParam))));
    }

    $allAgents = $presence->getAgents();

    $filteredAgents = empty($agentLogins)
        ? $allAgents
        : array_filter($allAgents, fn($a) => in_array($a->LoginName, $agentLogins));

    // ✅ Générer les combinaisons agent × jour selon le planning BDD de chaque agent
    $combos = [];
    foreach ($filteredAgents as $agent) {
        $schedule = $presence->parseAgentSchedule($agent); // ✅ depuis BDD

        $d   = new DateTime($dateDebut);
        $end = new DateTime($dateFin);

        while ($d <= $end) {
            $date   = $d->format('Y-m-d');
            $isoDay = (int)$d->format('N');

            if (isset($schedule[$isoDay])) {
                $combos[] = [
                    'date'      => $date,
                    'dayName'   => getDayName($date),
                    'login'     => $agent->LoginName,
                    'firstName' => $agent->FirstName ?? '',
                    'lastName'  => $agent->LastName  ?? '',
                    'config'    => $schedule[$isoDay], // ✅ horaires BDD de l'agent pour ce jour
                ];
            }

            $d->modify('+1 day');
        }
    }

    $recordsTotal = count($combos);

    // Recherche texte
    if ($searchValue !== '') {
        $sv     = mb_strtolower($searchValue);
        $combos = array_values(array_filter($combos, function ($c) use ($sv) {
            $hay = mb_strtolower(
                $c['date']    . ' ' . $c['dayName'] . ' ' .
                    $c['login']   . ' ' . $c['firstName'] . ' ' . $c['lastName']
            );
            return strpos($hay, $sv) !== false;
        }));
    }

    // Tri
    usort($combos, function ($a, $b) use ($orderCol, $orderDir) {
        $dir = $orderDir === 'desc' ? -1 : 1;
        switch ($orderCol) {
            case 3:
                $va = $a['dayName'];
                $vb = $b['dayName'];
                break;
            case 4:
                $va = $a['lastName'] . $a['firstName'];
                $vb = $b['lastName'] . $b['firstName'];
                break;
            case 5:
                $va = $a['login'];
                $vb = $b['login'];
                break;
            default:
                $va = $a['date'];
                $vb = $b['date'];
                break;
        }
        return $dir * strcmp($va, $vb);
    });

    // Filtre adhérence
    if ($adherenceFilter !== '') {
        $allLogins  = array_values(array_unique(array_column($combos, 'login')));
        $activities = $presence->getUsersActivityRange($allLogins, $dateDebut, $dateFin);

        $grouped = [];
        foreach ($activities as $act) {
            $grouped[$act->UserLogin][] = $act;
        }

        $sessionsByLogin = [];
        foreach ($allLogins as $login) {
            $sessionsByLogin[$login] = $presence->buildSessions($grouped[$login] ?? []);
        }

        $filtered = [];
        foreach ($combos as $c) {
            $allSessions = $sessionsByLogin[$c['login']] ?? [];
            $dayStart    = new DateTime($c['date'] . ' 00:00:00');
            $dayEnd      = new DateTime($c['date'] . ' 23:59:59');

            $daySessions = array_values(array_filter($allSessions, function ($s) use ($dayStart, $dayEnd) {
                if (!isset($s['start'], $s['end'])) return false;
                return $s['start'] <= $dayEnd && $s['end'] >= $dayStart;
            }));

            // ✅ Config BDD de l'agent pour ce jour
            $metrics = $presence->calculateDay($daySessions, $c['date'], $c['config']);
            $rate    = $metrics['adherenceRate'] ?? 0;

            if ($adherenceFilter === 'excellent' && $rate < 95) continue;
            if ($adherenceFilter === 'bon'       && $rate < 80) continue;
            if ($adherenceFilter === 'faible'    && $rate >= 80) continue;

            $filtered[] = $c;
        }

        $combos = $filtered;
    }

    $recordsFiltered = count($combos);

    // Pagination
    $pageCombos = array_slice($combos, $start, $length);

    $pageLogins = array_values(array_unique(array_column($pageCombos, 'login')));
    $pageDates  = array_column($pageCombos, 'date');
    $minDate    = empty($pageDates) ? $dateDebut : min($pageDates);
    $maxDate    = empty($pageDates) ? $dateFin   : max($pageDates);

    $activities = $presence->getUsersActivityRange($pageLogins, $minDate, $maxDate);

    $grouped = [];
    foreach ($activities as $act) {
        $grouped[$act->UserLogin][] = $act;
    }

    $sessionsByLogin = [];
    foreach ($pageLogins as $login) {
        $sessionsByLogin[$login] = $presence->buildSessions($grouped[$login] ?? []);
    }

    $todayStr = date('Y-m-d');
    $dataRows = [];

    foreach ($pageCombos as $c) {
        $isFuture = ($c['date'] > $todayStr);

        if ($isFuture) {
            // ✅ Temps planifié basé sur les horaires BDD de l'agent
            $dataRows[] = [
                'date'           => $c['date'],
                'dayName'        => $c['dayName'],
                'login'          => $c['login'],
                'firstName'      => $c['firstName'],
                'lastName'       => $c['lastName'],
                'isFuture'       => true,
                'plannedTime'    => $presence->getPlannedTimeForDay($c['config']),
                'adherenceRate'  => null,
                'workedTime'     => null,
                'anomaliesCount' => 0,
            ];
            continue;
        }

        $allSessions = $sessionsByLogin[$c['login']] ?? [];
        $dayStart    = new DateTime($c['date'] . ' 00:00:00');
        $dayEnd      = new DateTime($c['date'] . ' 23:59:59');

        $daySessions = array_values(array_filter($allSessions, function ($s) use ($dayStart, $dayEnd) {
            if (!isset($s['start'], $s['end'])) return false;
            return $s['start'] <= $dayEnd && $s['end'] >= $dayStart;
        }));

        // ✅ Config BDD de l'agent pour ce jour précis
        $metrics = $presence->calculateDay($daySessions, $c['date'], $c['config']);

        $dataRows[] = [
            'date'           => $c['date'],
            'dayName'        => $c['dayName'],
            'login'          => $c['login'],
            'firstName'      => $c['firstName'],
            'lastName'       => $c['lastName'],
            'isFuture'       => false,
            'isEmptyDay'     => empty($daySessions),
            'adherenceRate'  => $metrics['adherenceRate'] ?? 0,
            'plannedTime'    => $metrics['plannedTime']   ?? '00h00',
            'workedTime'     => $metrics['workedTime']    ?? '00h00',
            'anomaliesCount' => count($metrics['anomalies'] ?? []),
        ];
    }

    presence_json_respond([
        'draw'            => $draw,
        'recordsTotal'    => $recordsTotal,
        'recordsFiltered' => $recordsFiltered,
        'data'            => $dataRows,
    ]);
}

/* ================================
 * EXPORT EXCEL ANOMALIES
 * ================================ */
if ($action === "exportAnomaliesExcel") {
    if (ob_get_length()) ob_end_clean();

    require_once "../../../vendor/autoload.php";

    $dateDebut   = $_GET['dateDebut'] ?? date('Y-m-d');
    $dateFin     = $_GET['dateFin']   ?? date('Y-m-d');
    $agentsParam = $_GET['agents']    ?? '';
    $typeParam   = $_GET['type']      ?? '';

    $result = $presence->getAnomaliesRange($dateDebut, $dateFin, $agentsParam, $typeParam);

    $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();

    $headerStyle = [
        'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 12],
        'fill'      => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'dc3545']],
        'alignment' => [
            'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
            'vertical'   => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
        ],
    ];
    $titleStyle = [
        'font'      => ['bold' => true, 'size' => 18, 'color' => ['rgb' => 'FFFFFF']],
        'fill'      => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'c82333']],
        'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER],
    ];

    $sheet->setCellValue('A1', 'RAPPORT DES ANOMALIES');
    $sheet->mergeCells('A1:J1');
    $sheet->getRowDimension(1)->setRowHeight(30);
    $sheet->getStyle('A1')->applyFromArray($titleStyle);

    $sheet->setCellValue('A2', "Période: $dateDebut au $dateFin");
    $sheet->mergeCells('A2:J2');
    $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(11);

    $sheet->setCellValue('A4', '#');
    $sheet->setCellValue('B4', 'Date');
    $sheet->setCellValue('C4', 'Jour');
    $sheet->setCellValue('D4', 'Agent');
    $sheet->setCellValue('E4', 'Login');
    $sheet->setCellValue('F4', 'Type');
    $sheet->setCellValue('G4', 'Sévérité');
    $sheet->setCellValue('H4', 'Durée');
    $sheet->setCellValue('I4', 'Retenue appliquée');
    $sheet->setCellValue('J4', 'Détails');
    $sheet->getStyle('A4:J4')->applyFromArray($headerStyle);
    $sheet->getRowDimension(4)->setRowHeight(25);

    $row = 5;
    foreach ($result as $index => $a) {
        $agentName  = '';
        $agentLogin = '';

        if (isset($a['agent']) && is_array($a['agent'])) {
            $agentName  = trim(($a['agent']['FirstName'] ?? '') . ' ' . ($a['agent']['LastName'] ?? ''));
            $agentLogin = $a['agent']['LoginName'] ?? '';
        }

        $sheet->setCellValue('A' . $row, $index + 1);
        $sheet->setCellValue('B' . $row, $a['date']);
        $sheet->setCellValue('C' . $row, getDayName($a['date']));
        $sheet->setCellValue('D' . $row, $agentName  ?: 'N/A');
        $sheet->setCellValue('E' . $row, $agentLogin ?: 'N/A');

        $typeLabel = match ($a['type'] ?? '') {
            'absence'                 => 'Absence',
            'retard'                  => 'Retard',
            'deconnexion_anticipe'    => 'Déconnexion anticipée',
            'deconnexion_plein_shift' => 'Déconnexion plein shift',
            default                   => $a['type'] ?? '',
        };
        $sheet->setCellValue('F' . $row, $typeLabel);

        $severity = $a['severity'] ?? '';
        $sheet->setCellValue('G' . $row, ucfirst($severity));
        $sevColor = match (strtolower($severity)) {
            'critique' => 'dc3545',
            'elevee'   => 'f59e0b',
            default    => '0ea5e9',
        };
        $sheet->getStyle('G' . $row)->getFont()
            ->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color($sevColor))
            ->setBold(true);

        $minutes = ceil($a['dureeMinutes'] ?? 0);
        $h       = floor($minutes / 60);
        $m       = $minutes % 60;
        $sheet->setCellValue('H' . $row, $h . 'h' . str_pad($m, 2, '0', STR_PAD_LEFT));

        $retenueApplicable = array_key_exists('retenueApplicable', $a) ? !empty($a['retenueApplicable']) : !empty($a['penalisable']);
        $penalisable = $retenueApplicable ? 'Oui' : 'Non';
        $sheet->setCellValue('I' . $row, $penalisable);
        if ($penalisable === 'Oui') {
            $sheet->getStyle('I' . $row)->getFont()
                ->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('dc3545'))
                ->setBold(true);
        }

        $sheet->setCellValue('J' . $row, $a['details'] ?? '');
        $row++;
    }

    foreach (range('A', 'J') as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }
    $sheet->getStyle('A4:J' . ($row - 1))->getBorders()->getAllBorders()
        ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

    $filename = "anomalies_{$dateDebut}_{$dateFin}.xlsx";
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header("Content-Disposition: attachment; filename=\"$filename\"");
    header('Cache-Control: max-age=0');

    $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
    $writer->save('php://output');
    exit;
}

/* ================================
 * EXPORT EXCEL RETENUE
 * ✅ Les données sont déjà calculées côté JS avec les horaires BDD
 *    → l'export affiche exactement les mêmes chiffres que l'interface
 * ================================ */

if ($action === "exportRetenueExcel") {
    if (ob_get_length()) ob_end_clean();

    require_once "../../../vendor/autoload.php";

    $rawInput = file_get_contents('php://input');
    $payload  = json_decode($rawInput, true) ?? [];

    $agentNom               = $payload['agentNom']               ?? 'Inconnu';
    $dateDebut              = $payload['dateDebut']              ?? date('Y-m-01');
    $dateFin                = $payload['dateFin']                ?? date('Y-m-d');
    $joursTravailles        = (int)   ($payload['joursTravailles']        ?? 0);
    $joursPlannifies        = (int)   ($payload['joursPlannifies']        ?? 0);
    $totalJoursMoisComplet  = (int)   ($payload['totalJoursMoisComplet']  ?? ($payload['joursOuvrablesMoisComplet'] ?? 0));
    $remunerationBrute      = (float) ($payload['remunerationBrute']      ?? ($payload['remunerationPrevue'] ?? 0));
    $totalMinutesRetenues   = (float) ($payload['totalMinutesRetenues']   ?? ($payload['totalMinutesAnomalies'] ?? 0));
    $montantRetenu          = (float) ($payload['montantRetenu']          ?? 0);
    $remunerationNette      = (float) ($payload['remunerationNette']      ?? 0);
    $primeReelleRdv         = (float) ($payload['primeReelleRdv']         ?? ($payload['primeReelle'] ?? 0));
    $rdvQualifiesCount      = (int)   ($payload['rdvQualifiesCount']      ?? ($payload['rdvQualifies'] ?? 0));
    $rdvPrisCount           = (int)   ($payload['rdvPrisCount']           ?? ($payload['rdvPris'] ?? 0));
    $remunerationTotaleAvecPrime = (float) ($payload['remunerationTotaleAvecPrime'] ?? ($payload['totalAPayerAvecPrime'] ?? ($remunerationNette + $primeReelleRdv)));
    $adherenceMoyenne       = (float) ($payload['adherenceMoyenne']       ?? 0);
    $totalAnomalies         = (int)   ($payload['totalAnomalies']         ?? 0);
    $tauxRetenue            = (float) ($payload['tauxRetenue']            ?? 0);
    $tauxPresence           = (float) ($payload['tauxPresence']           ?? 0);
    $detailsJours           =         ($payload['detailsJours']           ?? []);
    $toutesLesAnomalies     =         ($payload['toutesLesAnomalies']     ?? []);
    $login                  = $payload['login'] ?? '';

    $specialRemuneration         = is_array($payload['specialRemuneration'] ?? null) ? $payload['specialRemuneration'] : [];
    $hasSpecialRemuneration      = !empty($specialRemuneration['enabled']);
    $remunerationPrevueBase      = (float) ($payload['remunerationPrevueBase']       ?? 0);
    $remunerationNetteBase       = (float) ($payload['remunerationNetteBase']        ?? 0);
    $remunerationVariableAboutis = (float) ($payload['remunerationVariableAboutis']  ?? 0);
    $remunerationVariableArgumentes = (float) ($payload['remunerationVariableArgumentes'] ?? 0);
    $specialBaseFixedMonthly     = (float) ($specialRemuneration['baseFixedMonthly'] ?? 0);
    $specialAboutisMonthly       = (float) ($specialRemuneration['aboutisMonthly'] ?? 0);
    $specialArgumentesMonthly    = (float) ($specialRemuneration['argumentesMonthly'] ?? 0);
    $specialAboutisObjectivePerDay = (float) ($specialRemuneration['aboutisObjectivePerDay'] ?? 0);
    $specialArgumentesObjectivePerDay = (float) ($specialRemuneration['argumentesObjectivePerDay'] ?? 0);
    $specialTotals               = is_array($specialRemuneration['totals'] ?? null) ? $specialRemuneration['totals'] : [];
    $specialAppelsAboutis        = (int) ($specialTotals['appelsAboutis'] ?? 0);
    $specialAppelsArgumentes     = (int) ($specialTotals['appelsArgumentes'] ?? 0);

    $salaireMensuel         = (float) ($payload['salaireMensuel']         ?? 0);
    $minutesPlanifiees      = (float) ($payload['minutesPlanifiees']      ?? ($payload['minutesAttenduesPassees'] ?? 0));
    $heuresPlanifiees       = (float) ($payload['heuresPlanifiees']       ?? ($minutesPlanifiees / 60));
    $TAUX_HORAIRE = (float)($payload['tauxHoraire'] ?? 0);

    $anomalyBreakdown = is_array($payload['anomalyBreakdown'] ?? null) ? $payload['anomalyBreakdown'] : [];

    $formatMinutesCount = static function ($minutes, $count): string {
        $totalMinutes = (int) ceil(max(0, (float)$minutes));
        $hours        = (int) floor($totalMinutes / 60);
        $mins         = $totalMinutes % 60;
        $duration     = $hours . 'h' . str_pad((string)$mins, 2, '0', STR_PAD_LEFT);
        $count        = (int) max(0, round((float)$count));

        return $duration . ' (' . $count . ' anomal' . ($count > 1 ? 'ies' : 'ie') . ')';
    };

    $acceptedUnpaidMinutes      = (float) ($anomalyBreakdown['acceptedUnpaidMinutes']      ?? 0);
    $acceptedUnpaidCount        = (int)   ($anomalyBreakdown['acceptedUnpaidCount']        ?? 0);
    $refusedUnpaidMinutes       = (float) ($anomalyBreakdown['refusedUnpaidMinutes']       ?? 0);
    $refusedUnpaidCount         = (int)   ($anomalyBreakdown['refusedUnpaidCount']         ?? 0);
    $pendingJustificatifMinutes = (float) ($anomalyBreakdown['pendingJustificatifMinutes'] ?? 0);
    $pendingJustificatifCount   = (int)   ($anomalyBreakdown['pendingJustificatifCount']   ?? 0);
    $pendingTreatmentMinutes    = (float) ($anomalyBreakdown['pendingTreatmentMinutes']    ?? 0);
    $pendingTreatmentCount      = (int)   ($anomalyBreakdown['pendingTreatmentCount']      ?? 0);

    $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Fiche de retenue');

    $headerStyle = [
        'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 12],
        'fill'      => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'DC3545']],
        'alignment' => [
            'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
            'vertical'   => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
        ],
    ];
    $titleStyle = [
        'font'      => ['bold' => true, 'size' => 16, 'color' => ['rgb' => 'FFFFFF']],
        'fill'      => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'C82333']],
        'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER],
    ];
    $labelStyle = ['font' => ['bold' => true]];
    $futureStyle = [
        'font' => ['italic' => true, 'color' => ['rgb' => '9CA3AF']],
        'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F9FAFB']],
    ];

    $sheet->setCellValue('A1', 'FICHE DE RETENUE');
    $sheet->mergeCells('A1:G1');
    $sheet->getRowDimension(1)->setRowHeight(35);
    $sheet->getStyle('A1')->applyFromArray($titleStyle);

    $sheet->setCellValue('A3', 'Agent :');
    $sheet->setCellValue('B3', $agentNom);
    $sheet->setCellValue('E3', 'Période :');
    $sheet->setCellValue('F3', "$dateDebut au $dateFin");
    $sheet->setCellValue('A4', 'Taux horaire :');
    $sheet->setCellValue('B4', number_format($TAUX_HORAIRE, 2) . ' FCFA/h');
    $sheet->setCellValue('E4', 'Jours ouvrables du mois :');
    $sheet->setCellValue('F4', "$totalJoursMoisComplet jours");
    $sheet->getStyle('A3:A4')->applyFromArray($labelStyle);
    $sheet->getStyle('E3:E4')->applyFromArray($labelStyle);

    $sheet->setCellValue('A6', 'RÉSUMÉ');
    $sheet->mergeCells('A6:G6');
    $sheet->getStyle('A6')->applyFromArray($headerStyle);
    $sheet->getRowDimension(6)->setRowHeight(25);

    $row = 7;
    $summaryData = [
        ['Jours ouvrables du mois',   $totalJoursMoisComplet],
        ['Temps total prévu (période)', ceil($minutesPlanifiees) . ' min / ' . number_format($heuresPlanifiees, 2, ',', ' ') . ' h'],
        ['Salaire mensuel paramétré', number_format($salaireMensuel, 0) . ' FCFA'],
        ['Jours planifiés (pris en compte)',  $joursPlannifies],
        ['Jours travaillés',          $joursTravailles],
        ['Taux de présence',          number_format($tauxPresence, 2)    . ' %'],
        ['Taux d\'adhérence',       number_format($adherenceMoyenne, 2) . ' %'],
        ['Total anomalies',           $totalAnomalies],
        ['Temps non travaillé constaté', $formatMinutesCount($anomalyBreakdown['total'] ?? $anomalyBreakdown['observedMinutes'] ?? 0, $anomalyBreakdown['totalCount'] ?? $totalAnomalies)],
        ['Temps régularisé (accepté et payé)', $formatMinutesCount($anomalyBreakdown['regularizedMinutes'] ?? 0, $anomalyBreakdown['regularizedCount'] ?? 0)],
        ['Temps retenu (non payé)', $formatMinutesCount($anomalyBreakdown['retainedMinutes'] ?? $totalMinutesRetenues, $anomalyBreakdown['retainedCount'] ?? 0)],
        ['Accepté non payé', $formatMinutesCount($acceptedUnpaidMinutes, $acceptedUnpaidCount)],
        ['Refusé non payé', $formatMinutesCount($refusedUnpaidMinutes, $refusedUnpaidCount)],
        ['En attente de justificatif', $formatMinutesCount($pendingJustificatifMinutes, $pendingJustificatifCount)],
        ['En attente de traitement', $formatMinutesCount($pendingTreatmentMinutes, $pendingTreatmentCount)],
        ['Rémunération prévue (période)', number_format($remunerationBrute, 0)  . ' FCFA'],
        ['Minutes retenues',          ceil($totalMinutesRetenues) . ' min'],
        ['Montant retenu',            number_format($montantRetenu, 0)    . ' FCFA'],
        ['Taux de retenue',           number_format($tauxRetenue, 2)      . ' %'],
        ['Rémunération nette hors prime', number_format($remunerationNette, 0) . ' FCFA'],
        ['Primes commerciales (RDV qualifiés)', number_format($primeReelleRdv, 0) . ' FCFA'],
        ['RDV qualifiés / pris',      $rdvQualifiesCount . ' / ' . $rdvPrisCount],
        ['Net à payer',              number_format($remunerationTotaleAvecPrime, 0) . ' FCFA'],
    ];


    if ($hasSpecialRemuneration) {
        $specialRows = [
            ['Base fixe mensuelle', number_format($specialBaseFixedMonthly, 0) . ' FCFA'],
            ['Part appels aboutis (max mensuel)', number_format($specialAboutisMonthly, 0) . ' FCFA'],
            ['Part appels argumentés (max mensuel)', number_format($specialArgumentesMonthly, 0) . ' FCFA'],
            ['Base fixe prévue (période)', number_format($remunerationPrevueBase, 0) . ' FCFA'],
            ['Base fixe nette (présence)', number_format($remunerationNetteBase, 0) . ' FCFA'],
            ['Appels aboutis réalisés', $specialAppelsAboutis . ' → ' . number_format($remunerationVariableAboutis, 0) . ' FCFA'],
            ['Appels argumentés réalisés', $specialAppelsArgumentes . ' → ' . number_format($remunerationVariableArgumentes, 0) . ' FCFA'],
            ['Objectifs de référence', number_format($specialAboutisObjectivePerDay, 0) . ' aboutis/jour • ' . number_format($specialArgumentesObjectivePerDay, 0) . ' argumentés/jour'],
        ];

        array_splice($summaryData, 16, 0, $specialRows);
    }

    foreach ($summaryData as $item) {
        $sheet->setCellValue('A' . $row, $item[0]);
        $sheet->setCellValue('B' . $row, $item[1]);
        $sheet->getStyle('A' . $row)->applyFromArray($labelStyle);

        if ($item[0] === 'Montant retenu') {
            $sheet->getStyle('B' . $row)->getFont()
                ->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('DC3545'))
                ->setBold(true)->setSize(12);
        }
        if ($item[0] === 'Rémunération nette hors prime') {
            $sheet->getStyle('B' . $row)->getFont()
                ->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('10B981'))
                ->setBold(true)->setSize(12);
        }
        if ($item[0] === 'Primes commerciales (RDV qualifiés)') {
            $sheet->getStyle('B' . $row)->getFont()
                ->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('B45309'))
                ->setBold(true)->setSize(12);
        }
        if ($item[0] === 'Net à payer') {
            $sheet->getStyle('B' . $row)->getFont()
                ->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('0F766E'))
                ->setBold(true)->setSize(13);
        }
        $row++;
    }

    $row += 2;

    // Anomalies détectées
    if (!empty($toutesLesAnomalies)) {
        $sheet->setCellValue('A' . $row, 'ANOMALIES DÉTECTÉES (' . count($toutesLesAnomalies) . ')');
        $sheet->mergeCells('A' . $row . ':G' . $row);
        $sheet->getStyle('A' . $row)->applyFromArray($headerStyle);
        $sheet->getRowDimension($row)->setRowHeight(25);
        $row++;

        foreach (['Date', 'Jour', 'Type', 'Sévérité', 'Durée', 'Retenue appliquée', 'Détails'] as $i => $h) {
            $sheet->setCellValue(chr(65 + $i) . $row, $h);
        }
        $sheet->getStyle('A' . $row . ':G' . $row)->applyFromArray($headerStyle);
        $row++;

        foreach ($toutesLesAnomalies as $a) {
            $typeLabel = match ($a['type'] ?? '') {
                'absence'                 => 'Absence',
                'retard'                  => 'Retard',
                'deconnexion_anticipe'    => 'Déconnexion anticipée',
                'deconnexion_plein_shift' => 'Déconnexion plein shift',
                default                   => $a['type'] ?? '',
            };
            $mins      = (int) ceil($a['dureeMinutes'] ?? 0);
            $h         = floor($mins / 60);
            $m         = $mins % 60;
            $dureeText = $h . 'h' . str_pad($m, 2, '0', STR_PAD_LEFT);
            $retenueApplicable = array_key_exists('retenueApplicable', $a) ? !empty($a['retenueApplicable']) : !empty($a['penalisable']);
            $penalisable = $retenueApplicable ? 'Oui' : 'Non';
            $severity    = $a['severity'] ?? '';

            $sheet->setCellValue('A' . $row, $a['date']    ?? '');
            $sheet->setCellValue('B' . $row, $a['dayName'] ?? '');
            $sheet->setCellValue('C' . $row, $typeLabel);
            $sheet->setCellValue('D' . $row, ucfirst($severity));
            $sheet->setCellValue('E' . $row, $dureeText);
            $sheet->setCellValue('F' . $row, $penalisable);
            $sheet->setCellValue('G' . $row, $a['details'] ?? '');

            $sevColor = match (strtolower($severity)) {
                'critique' => 'DC3545',
                'elevee'   => 'F59E0B',
                default    => '0EA5E9',
            };
            $sheet->getStyle('D' . $row)->getFont()
                ->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color($sevColor))
                ->setBold(true);
            if ($penalisable === 'Oui') {
                $sheet->getStyle('F' . $row)->getFont()
                    ->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('DC3545'))
                    ->setBold(true);
            }
            $row++;
        }
        $row += 2;
    }

    // Détail par jour
    $sheet->setCellValue('A' . $row, 'DÉTAIL PAR JOUR');
    $sheet->mergeCells('A' . $row . ':G' . $row);
    $sheet->getStyle('A' . $row)->applyFromArray($headerStyle);
    $sheet->getRowDimension($row)->setRowHeight(25);
    $row++;

    foreach (['Date', 'Jour', 'Statut', 'Adhérence', 'Min. retenues', 'Montant retenu', 'Anomalies'] as $i => $h) {
        $sheet->setCellValue(chr(65 + $i) . $row, $h);
    }
    $sheet->getStyle('A' . $row . ':G' . $row)->applyFromArray($headerStyle);
    $row++;

    foreach ($detailsJours as $date => $detail) {
        $isFuture    = !empty($detail['isFuture']);
        $isEmptyDay  = !empty($detail['isEmptyDay']);
        $adherence   = (float) ($detail['adherence']      ?? 0);
        $minutesRet  = (int)   ceil($detail['minutesRetenues'] ?? 0);
        $dayName     = $detail['dayName'] ?? '';
        $nbAnomalies = count($detail['anomalies'] ?? []);
        $montantJour = isset($detail['montantRetenu']) ? (float)$detail['montantRetenu'] : (($minutesRet / 60) * $TAUX_HORAIRE);

        $sheet->setCellValue('A' . $row, $date);
        $sheet->setCellValue('B' . $row, $dayName);

        if ($isFuture) {
            $sheet->setCellValue('C' . $row, 'À venir');
            $sheet->setCellValue('D' . $row, '-');
            $sheet->setCellValue('E' . $row, '-');
            $sheet->setCellValue('F' . $row, '-');
            $sheet->setCellValue('G' . $row, '-');
            $sheet->getStyle('A' . $row . ':G' . $row)->applyFromArray($futureStyle);
            $row++;
            continue;
        }

        $statut = $isEmptyDay ? 'Absence'
            : ($adherence >= 95 ? 'Excellent'
                : ($adherence >= 80 ? 'Bon' : 'Faible'));

        $hRet = floor($minutesRet / 60);
        $mRet = $minutesRet % 60;

        $sheet->setCellValue('C' . $row, $statut);
        $sheet->setCellValue('D' . $row, $adherence . ' %');
        $sheet->setCellValue('E' . $row, $hRet . 'h' . str_pad($mRet, 2, '0', STR_PAD_LEFT));
        $sheet->setCellValue('F' . $row, number_format($montantJour, 0) . ' FCFA');
        $sheet->setCellValue('G' . $row, $nbAnomalies);

        if ($isEmptyDay) {
            $sheet->getStyle('C' . $row)->getFont()
                ->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('DC3545'))->setBold(true);
        }
        if ($minutesRet > 0) {
            $sheet->getStyle('E' . $row . ':F' . $row)->getFont()
                ->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('DC3545'))->setBold(true);
        }
        $row++;
    }

    foreach (range('A', 'G') as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }
    $sheet->getStyle('A6:G' . ($row - 1))->getBorders()->getAllBorders()
        ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

    $login_safe = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $login);
    $filename   = "retenue_{$login_safe}_{$dateDebut}_{$dateFin}.xlsx";

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');

    $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
    $writer->save('php://output');
    exit;
}

/* ================================
 * EXPORT EXCEL RAPPORT
 * ================================ */
if ($action === "exportRapportExcel") {
    if (ob_get_length()) ob_end_clean();

    require_once "../../../vendor/autoload.php";

    $type    = $_GET['type']    ?? 'individuel';
    $periode = $_GET['periode'] ?? 'jour';

    $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();

    $headerStyle = [
        'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
        'fill'      => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '3365d1']],
        'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER],
    ];

    if ($type === 'individuel') {
        $login = $_GET['login'] ?? '';
        $date  = $_GET['date']  ?? date('Y-m-d');

        // ✅ Récupérer l'agent et son planning
        $agentInfo = $presence->getAgentByLogin($login);
        $agentName = $agentInfo ? "{$agentInfo->FirstName} {$agentInfo->LastName}" : $login;
        $schedule  = $agentInfo ? $presence->parseAgentSchedule($agentInfo) : [];

        if ($periode === 'jour') {
            $config     = $presence->getConfigForDate($schedule, $date);
            $config     = $config ?? [
                'horaire_debut' => '09:00:00',
                'horaire_fin' => '18:00:00',
                'pause_debut'   => '12:00:00',
                'pause_fin'   => '13:00:00',
                'tolerance_retard' => 1,
            ];
            $activities = $presence->getUserActivity($login, $date, $date);
            $sessions   = $presence->buildSessions($activities);
            $metrics    = $presence->calculateDay($sessions, $date, $config);

            $sheet->setCellValue('A1', 'RAPPORT INDIVIDUEL JOURNALIER');
            $sheet->mergeCells('A1:D1');
            $sheet->getStyle('A1')->applyFromArray($headerStyle);
            $sheet->setCellValue('A2', "Agent: $agentName");
            $sheet->setCellValue('A3', "Date: $date");
            $sheet->setCellValue('A5', 'Métrique');
            $sheet->setCellValue('B5', 'Valeur');
            $sheet->getStyle('A5:B5')->applyFromArray($headerStyle);
            $sheet->setCellValue('A6', 'Temps planifié');
            $sheet->setCellValue('B6', $metrics['plannedTime']);
            $sheet->setCellValue('A7', 'Temps travaillé');
            $sheet->setCellValue('B7', $metrics['workedTime']);
            $sheet->setCellValue('A8', 'Temps pause');
            $sheet->setCellValue('B8', $metrics['pauseTime']);
            $sheet->setCellValue('A9', 'Adhérence');
            $sheet->setCellValue('B9', $metrics['adherenceRate'] . '%');

            $row = 11;
            $sheet->setCellValue('A' . $row, 'Sessions de travail');
            $sheet->mergeCells('A' . $row . ':C' . $row);
            $sheet->getStyle('A' . $row)->applyFromArray($headerStyle);
            $row++;
            $sheet->setCellValue('A' . $row, 'Début');
            $sheet->setCellValue('B' . $row, 'Fin');
            $sheet->setCellValue('C' . $row, 'Durée');
            $sheet->getStyle('A' . $row . ':C' . $row)->applyFromArray($headerStyle);

            foreach ($sessions as $s) {
                $row++;
                $tStart = $s['start'] ? $s['start']->format('H:i:s') : 'N/A';
                $tEnd   = $s['end']   ? $s['end']->format('H:i:s')   : 'En cours';
                $duree  = ($s['start'] && $s['end'])
                    ? round(($s['end']->getTimestamp() - $s['start']->getTimestamp()) / 60)
                    : 0;
                $sheet->setCellValue('A' . $row, $tStart);
                $sheet->setCellValue('B' . $row, $tEnd);
                $sheet->setCellValue('C' . $row, $duree . ' min');
            }

            $row += 2;
            $sheet->setCellValue('A' . $row, 'Anomalies');
            $sheet->mergeCells('A' . $row . ':D' . $row);
            $sheet->getStyle('A' . $row)->applyFromArray($headerStyle);
            $row++;
            $sheet->setCellValue('A' . $row, 'Type');
            $sheet->setCellValue('B' . $row, 'Détails');
            $sheet->setCellValue('C' . $row, 'Durée');
            $sheet->setCellValue('D' . $row, 'Sévérité');
            $sheet->getStyle('A' . $row . ':D' . $row)->applyFromArray($headerStyle);

            foreach (($metrics['anomalies'] ?? []) as $a) {
                $row++;
                $sheet->setCellValue('A' . $row, $a['type']);
                $sheet->setCellValue('B' . $row, $a['details']);
                $sheet->setCellValue('C' . $row, round($a['dureeMinutes']) . ' min');
                $sheet->setCellValue('D' . $row, $a['severity']);
            }
        } else {
            $dates      = calculatePeriodDates($periode, $date);
            $activities = $presence->getUserActivity($login, $dates['dateDebut'], $dates['dateFin']);
            $sessions   = $presence->buildSessions($activities);

            $period = new DatePeriod(
                new DateTime($dates['dateDebut']),
                new DateInterval('P1D'),
                (new DateTime($dates['dateFin']))->modify('+1 day')
            );

            $days = [];
            foreach ($period as $d) {
                $ds     = $d->format('Y-m-d');
                // ✅ Config depuis le planning BDD de l'agent
                $config = $presence->getConfigForDate($schedule, $ds);
                if ($config === null) continue;

                $dayStart    = new DateTime("$ds 00:00:00");
                $dayEnd      = new DateTime("$ds 23:59:59");
                $daySessions = array_values(array_filter(
                    $sessions,
                    fn($s) => isset($s['start'], $s['end'])
                        && $s['start'] <= $dayEnd
                        && $s['end'] >= $dayStart
                ));
                $days[$ds] = $presence->calculateDay($daySessions, $ds, $config);
            }

            $total = $presence->aggregate($days);

            $sheet->setCellValue('A1', 'RAPPORT INDIVIDUEL ' . strtoupper($periode === 'semaine' ? 'HEBDOMADAIRE' : 'MENSUEL'));
            $sheet->mergeCells('A1:E1');
            $sheet->getStyle('A1')->applyFromArray($headerStyle);
            $sheet->setCellValue('A2', "Agent: $agentName");
            $sheet->setCellValue('A3', "Période: {$dates['dateDebut']} au {$dates['dateFin']}");
            $sheet->setCellValue('A5', 'Date');
            $sheet->setCellValue('B5', 'Temps travaillé');
            $sheet->setCellValue('C5', 'Temps planifié');
            $sheet->setCellValue('D5', 'Adhérence');
            $sheet->setCellValue('E5', 'Anomalies');
            $sheet->getStyle('A5:E5')->applyFromArray($headerStyle);

            $row = 6;
            foreach ($days as $dateKey => $day) {
                $sheet->setCellValue('A' . $row, $dateKey);
                $sheet->setCellValue('B' . $row, $day['workedTime']);
                $sheet->setCellValue('C' . $row, $day['plannedTime']);
                $sheet->setCellValue('D' . $row, $day['adherenceRate'] . '%');
                $sheet->setCellValue('E' . $row, count($day['anomalies']));
                $row++;
            }

            $row++;
            $sheet->setCellValue('A' . $row, 'TOTAL');
            $sheet->setCellValue('B' . $row, $total['workedTime']);
            $sheet->setCellValue('C' . $row, $total['plannedTime']);
            $sheet->setCellValue('D' . $row, $total['adherenceRate'] . '%');
            $sheet->setCellValue('E' . $row, $total['totalAnomalies']);
            $sheet->getStyle('A' . $row . ':E' . $row)->applyFromArray([
                'font' => ['bold' => true],
                'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E5E7EB']],
            ]);
        }

        $filename = "rapport_individuel_{$login}_{$date}.xlsx";
    } else {

        // Rapport Plateau
        $dateDebut = $_GET['dateDebut'] ?? date('Y-m-d');
        $dateFin   = $_GET['dateFin']   ?? date('Y-m-d');

        $sheet->setCellValue('A1', 'RAPPORT PLATEAU');
        $sheet->mergeCells('A1:F1');
        $sheet->getStyle('A1')->applyFromArray($headerStyle);
        $sheet->setCellValue('A2', "Période: $dateDebut au $dateFin");
        $sheet->setCellValue('A4', 'Agent');
        $sheet->setCellValue('B4', 'Jours travaillés');
        $sheet->setCellValue('C4', 'Temps planifié');
        $sheet->setCellValue('D4', 'Temps travaillé');
        $sheet->setCellValue('E4', 'Adhérence moy.');
        $sheet->setCellValue('F4', 'Total anomalies');
        $sheet->getStyle('A4:F4')->applyFromArray($headerStyle);

        $agents     = $presence->getAgents();
        $allLogins  = array_map(fn($a) => $a->LoginName, $agents);
        $activities = $presence->getUsersActivityRange($allLogins, $dateDebut, $dateFin);

        $grouped = [];
        foreach ($activities as $act) {
            $grouped[$act->UserLogin][] = $act;
        }

        $row = 5;
        foreach ($agents as $agent) {
            $login    = $agent->LoginName;
            // ✅ Planning BDD de l'agent
            $schedule = $presence->parseAgentSchedule($agent);
            $sessions = $presence->buildSessions($grouped[$login] ?? []);

            $period = new DatePeriod(
                new DateTime($dateDebut),
                new DateInterval('P1D'),
                (new DateTime($dateFin))->modify('+1 day')
            );

            $days = [];
            foreach ($period as $d) {
                $ds     = $d->format('Y-m-d');
                $config = $presence->getConfigForDate($schedule, $ds);
                if ($config === null) continue;

                $dayStart    = new DateTime("$ds 00:00:00");
                $dayEnd      = new DateTime("$ds 23:59:59");
                $daySessions = array_values(array_filter(
                    $sessions,
                    fn($s) => isset($s['start'], $s['end'])
                        && $s['start'] <= $dayEnd
                        && $s['end'] >= $dayStart
                ));
                $days[$ds] = $presence->calculateDay($daySessions, $ds, $config);
            }

            $total = $presence->aggregate($days);

            $sheet->setCellValue('A' . $row, "{$agent->FirstName} {$agent->LastName}");
            $sheet->setCellValue('B' . $row, count($days));
            $sheet->setCellValue('C' . $row, $total['plannedTime']);
            $sheet->setCellValue('D' . $row, $total['workedTime']);
            $sheet->setCellValue('E' . $row, $total['adherenceRate'] . '%');
            $sheet->setCellValue('F' . $row, $total['totalAnomalies']);
            $row++;
        }

        $filename = "rapport_plateau_{$dateDebut}_{$dateFin}.xlsx";
    }

    foreach (range('A', $sheet->getHighestColumn()) as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header("Content-Disposition: attachment; filename=\"$filename\"");
    header('Cache-Control: max-age=0');

    $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
    $writer->save('php://output');
    exit;
}

/* ================================
 * JUSTIFICATIONS 
 * ================================ */

if ($action === 'soumettreJustification') {
    $payload = !empty($_POST) ? $_POST : presence_read_json_body();

    $agentLogin   = trim($payload['agent_login']   ?? '');
    $dateAnomalie = trim($payload['date_anomalie'] ?? '');
    $typeAnomalie = trim($payload['type_anomalie'] ?? '');
    $motif        = trim($payload['motif']         ?? '');
    $description  = trim($payload['description']   ?? '');
    $dureeMinutes = (float)($payload['duree_minutes'] ?? 0);
    $anomalieKey  = trim($payload['anomalie_key']  ?? '');

    if (!$agentLogin || !$dateAnomalie || !$typeAnomalie || !$motif || !$description) {
        echo json_encode(['success' => false, 'error' => 'Champs obligatoires manquants.']);
        exit;
    }
    if (mb_strlen($description) < 20) {
        echo json_encode(['success' => false, 'error' => 'La description doit contenir au moins 20 caractères.']);
        exit;
    }
    if (!in_array($typeAnomalie, ['absence', 'retard', 'deconnexion_anticipe', 'deconnexion_plein_shift'], true)) {
        echo json_encode(['success' => false, 'error' => "Type d'anomalie invalide."]);
        exit;
    }

    $motifs_valides = ['urgence_personnelle', 'absence_autorisee', 'autre'];
    if (!in_array($motif, $motifs_valides, true)) {
        echo json_encode(['success' => false, 'error' => 'Motif invalide. Les motifs techniques doivent être déclarés via Assistance technique.']);
        exit;
    }

    $pieceJointePath = $pieceJointeNomOriginal = $pieceJointeTaille = $pieceJointeType = null;

    if (!empty($_FILES['piece_jointe']) && $_FILES['piece_jointe']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['piece_jointe'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $phpErrors = [
                UPLOAD_ERR_INI_SIZE => 'Fichier trop volumineux (limite serveur).',
                UPLOAD_ERR_FORM_SIZE => 'Fichier trop volumineux (limite formulaire).',
                UPLOAD_ERR_PARTIAL => 'Upload partiel.',
                UPLOAD_ERR_NO_TMP_DIR => 'Dossier temporaire manquant.',
                UPLOAD_ERR_CANT_WRITE => "Impossible d'écrire le fichier.",
                UPLOAD_ERR_EXTENSION => 'Extension PHP bloquée.'
            ];
            echo json_encode(['success' => false, 'error' => $phpErrors[$file['error']] ?? 'Erreur upload inconnue.']);
            exit;
        }

        if ($file['size'] > 5 * 1024 * 1024) {
            echo json_encode(['success' => false, 'error' => 'Fichier trop volumineux (max 5 Mo).']);
            exit;
        }

        $allowedMimes = [
            'image/jpeg',
            'image/jpg',
            'image/png',
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
        ];
        $allowedExts  = ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx'];
        $finfo        = new finfo(FILEINFO_MIME_TYPE);
        $mimeReal     = $finfo->file($file['tmp_name']);
        $ext          = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (!in_array($mimeReal, $allowedMimes, true) || !in_array($ext, $allowedExts, true)) {
            echo json_encode(['success' => false, 'error' => 'Type de fichier non autorisé. Formats acceptés : JPG, PNG, PDF, DOC, DOCX.']);
            exit;
        }

        $uploadRoot = rtrim((string)URLDOCUMENT, '/\\') . DIRECTORY_SEPARATOR . 'presence' . DIRECTORY_SEPARATOR . 'justificatif' . DIRECTORY_SEPARATOR;
        $agentDir   = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $agentLogin);
        $subDir     = rtrim($uploadRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $agentDir . DIRECTORY_SEPARATOR;

        if (!is_dir($subDir) && !mkdir($subDir, 0755, true)) {
            echo json_encode(['success' => false, 'error' => "Impossible de créer le dossier de stockage."]);
            exit;
        }

        $nomUnique   = date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        $destination = $subDir . $nomUnique;

        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            echo json_encode(['success' => false, 'error' => 'Échec du déplacement du fichier.']);
            exit;
        }

        $pieceJointePath        = 'presence/justificatif/' . $agentDir . '/' . $nomUnique;
        $pieceJointeNomOriginal = $file['name'];
        $pieceJointeTaille      = (int)$file['size'];
        $pieceJointeType        = $mimeReal;
    }

    $result = $presence->soumettreJustification(
        $agentLogin,
        $dateAnomalie,
        $typeAnomalie,
        $motif,
        $description,
        $dureeMinutes,
        $pieceJointePath,
        $pieceJointeNomOriginal,
        $pieceJointeTaille,
        $pieceJointeType,
        $anomalieKey ?: null
    );

    if (!$result['success'] && $pieceJointePath) {
        $dest = rtrim((string)URLDOCUMENT, '/\\') . DIRECTORY_SEPARATOR . ltrim(str_replace(['\\', '/'], DIRECTORY_SEPARATOR, (string)$pieceJointePath), DIRECTORY_SEPARATOR);
        if (file_exists($dest)) {
            @unlink($dest);
        }
    }

    echo json_encode($result);
    exit;
}

if ($action === 'traiterJustification') {
    $payload = array_merge($_POST ?: [], presence_read_json_body());

    $id                    = (int)($payload['id'] ?? 0);
    $statut                = trim($payload['statut'] ?? '');
    $adminLogin            = trim($payload['admin_login'] ?? '');
    $commentaire           = trim($payload['admin_commentaire'] ?? '');
    $dureeReconnuMinutes   = isset($payload['duree_reconnue_minutes']) && $payload['duree_reconnue_minutes'] !== ''
        ? (float)$payload['duree_reconnue_minutes']
        : null;
    $decisionSource        = trim($payload['decision_source'] ?? '');

    if (!$id || !$statut || !$adminLogin) {
        echo json_encode(['success' => false, 'error' => 'Champs requis manquants.']);
        exit;
    }

    if (in_array($statut, ['refusee', 'acceptee_retenue', 'acceptee_partiellement', 'delai_depasse'], true) && mb_strlen($commentaire) < 5) {
        echo json_encode(['success' => false, 'error' => 'Un commentaire est obligatoire pour ce type de décision.']);
        exit;
    }

    if ($statut === 'acceptee_partiellement' && $dureeReconnuMinutes === null) {
        echo json_encode(['success' => false, 'error' => 'La durée reconnue est obligatoire pour une acceptation partielle.']);
        exit;
    }

    echo json_encode($presence->traiterJustification(
        $id,
        $statut,
        $adminLogin,
        $commentaire ?: null,
        $dureeReconnuMinutes,
        $decisionSource ?: null
    ));
    exit;
}

if ($action === 'getMesJustifications') {
    $login     = trim($_GET['login'] ?? $_GET['agent_login'] ?? '');
    $dateDebut = $_GET['dateDebut'] ?? null;
    $dateFin   = $_GET['dateFin']   ?? null;

    if (!$login) {
        echo json_encode(['success' => false, 'error' => 'login requis.']);
        exit;
    }

    echo json_encode([
        'success'        => true,
        'justifications' => $presence->getJustificationsByAgent($login, $dateDebut, $dateFin),
    ]);
    exit;
}

if ($action === 'getAllJustifications') {
    $statut     = $_GET['statut']                           ?? null;
    $agentLogin = $_GET['agent_login'] ?? $_GET['agent']   ?? null;
    $dateDebut  = $_GET['dateDebut']                        ?? null;
    $dateFin    = $_GET['dateFin']                          ?? null;

    if ($statut === '') {
        $statut = null;
    }
    if ($agentLogin === '') {
        $agentLogin = null;
    }

    echo json_encode([
        'success'        => true,
        'justifications' => $presence->getAllJustifications($statut, $agentLogin, $dateDebut, $dateFin),
        'pending_count'  => $presence->countPendingJustifications(),
    ]);
    exit;
}

if ($action === 'getJustificationDetail') {
    $id = (int)($_GET['id'] ?? $_GET['justification_id'] ?? 0);
    if (!$id) {
        echo json_encode(['success' => false, 'error' => 'id requis.']);
        exit;
    }

    echo json_encode([
        'success'       => true,
        'justification' => $presence->getJustificationById($id),
    ]);
    exit;
}

if ($action === 'checkJustification') {
    $login       = trim($_GET['login'] ?? '');
    $date        = trim($_GET['date']  ?? '');
    $type        = trim($_GET['type']  ?? '');
    $duree       = isset($_GET['duree_minutes']) && $_GET['duree_minutes'] !== '' ? (float)$_GET['duree_minutes'] : null;
    $anomalieKey = trim($_GET['anomalie_key'] ?? '');

    if (!$login || !$date || !$type) {
        echo json_encode(['success' => false, 'error' => 'Paramètres manquants.']);
        exit;
    }

    $justif = $presence->getJustificationByKey($login, $date, $type, $duree, $anomalieKey ?: null);

    echo json_encode([
        'success'       => true,
        'justification' => $justif,
        'estJustifiee'  => ($justif && in_array($justif->statut, ['acceptee', 'acceptee_partiellement'], true)),
    ]);
    exit;
}

if ($action === 'getJustificationAudit') {
    $id = (int)($_GET['id'] ?? $_GET['justification_id'] ?? 0);
    if (!$id) {
        echo json_encode(['success' => false, 'error' => 'id requis.']);
        exit;
    }

    echo json_encode([
        'success' => true,
        'audit'   => $presence->getJustificationAudit($id),
    ]);
    exit;
}

if ($action === 'getJustificationAiRecommendation') {
    $payload = array_merge($_GET ?: [], $_POST ?: [], presence_read_json_body());
    $id = (int)($payload['id'] ?? $payload['justification_id'] ?? 0);
    $targetStatus = trim((string)($payload['target_status'] ?? ''));

    if (!$id) {
        echo json_encode(['success' => false, 'error' => 'id requis.']);
        exit;
    }

    echo json_encode($presence->getJustificationAiRecommendation(
        $id,
        $targetStatus ?: null
    ));
    exit;
}

if ($action === 'getTechnicalTicketCatalog') {
    echo json_encode([
        'success' => true,
        'catalog' => $presence->getTechnicalTicketCatalog(),
    ]);
    exit;
}

if ($action === 'openTechnicalTicket') {
    $payload = array_merge($_POST ?: [], presence_read_json_body());

    foreach (['technical_logs', 'app_errors', 'screen', 'network', 'navigator'] as $jsonKey) {
        if (isset($payload[$jsonKey]) && is_string($payload[$jsonKey])) {
            $decoded = json_decode($payload[$jsonKey], true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $payload[$jsonKey] = $decoded;
            }
        }
    }

    if (empty($payload['module_url']) && !empty($_SERVER['HTTP_REFERER'])) {
        $payload['module_url'] = $_SERVER['HTTP_REFERER'];
    }
    if (empty($payload['page_url']) && !empty($_SERVER['HTTP_REFERER'])) {
        $payload['page_url'] = $_SERVER['HTTP_REFERER'];
    }

    echo json_encode($presence->openTechnicalTicket($payload));
    exit;
}

if ($action === 'getMyTechnicalTickets') {
    $agentLogin = trim($_GET['login'] ?? $_GET['agent_login'] ?? '');
    $statut     = trim($_GET['statut'] ?? '');
    $dateDebut  = $_GET['dateDebut'] ?? null;
    $dateFin    = $_GET['dateFin'] ?? null;
    $category   = trim($_GET['category'] ?? '');
    $qualificationCode = trim($_GET['qualification_code'] ?? '');

    if (!$agentLogin) {
        echo json_encode(['success' => false, 'error' => 'login requis.']);
        exit;
    }

    echo json_encode([
        'success' => true,
        'tickets' => $presence->getTechnicalTickets(
            $statut ?: null,
            $agentLogin,
            $dateDebut,
            $dateFin,
            $category ?: null,
            $qualificationCode ?: null
        ),
    ]);
    exit;
}

if ($action === 'getTechnicalTickets') {
    $statut            = trim($_GET['statut'] ?? '');
    $agentLogin        = trim($_GET['agent_login'] ?? $_GET['login'] ?? '');
    $dateDebut         = $_GET['dateDebut'] ?? null;
    $dateFin           = $_GET['dateFin'] ?? null;
    $category          = trim($_GET['category'] ?? '');
    $qualificationCode = trim($_GET['qualification_code'] ?? '');

    echo json_encode([
        'success' => true,
        'tickets' => $presence->getTechnicalTickets(
            $statut ?: null,
            $agentLogin ?: null,
            $dateDebut,
            $dateFin,
            $category ?: null,
            $qualificationCode ?: null
        ),
    ]);
    exit;
}

if ($action === 'getTechnicalTicket') {
    $id = (int)($_GET['id'] ?? $_GET['ticket_id'] ?? 0);
    if (!$id) {
        echo json_encode(['success' => false, 'error' => 'id requis.']);
        exit;
    }

    $ticket = $presence->getTechnicalTicketById($id);
    echo json_encode([
        'success' => (bool)$ticket,
        'ticket'  => $ticket,
        'error'   => $ticket ? null : 'Ticket introuvable.',
    ]);
    exit;
}


if ($action === 'getTechnicalTicketByNumber') {
    $ticketNumber = trim((string)($_GET['ticket_number'] ?? $_POST['ticket_number'] ?? ''));

    if ($ticketNumber === '') {
        echo json_encode(['success' => false, 'error' => 'Numéro de ticket requis.']);
        exit;
    }

    $ticket = $presence->getTechnicalTicketByNumber($ticketNumber);
    echo json_encode([
        'success' => (bool)$ticket,
        'ticket'  => $ticket,
        'error'   => $ticket ? null : 'Ticket introuvable.',
    ]);
    exit;
}

if ($action === 'getTechnicalTicketDashboard') {
    $dateDebut  = $_GET['dateDebut'] ?? null;
    $dateFin    = $_GET['dateFin'] ?? null;
    $agentLogin = trim($_GET['agent_login'] ?? $_GET['login'] ?? '');

    echo json_encode([
        'success'   => true,
        'dashboard' => $presence->getTechnicalTicketDashboard($dateDebut, $dateFin, $agentLogin ?: null),
    ]);
    exit;
}

if ($action === 'updateTechnicalTicketStatus') {
    $payload = array_merge($_POST ?: [], presence_read_json_body());

    $ticketId = (int)($payload['id'] ?? $payload['ticket_id'] ?? 0);
    $transition = trim($payload['transition'] ?? '');
    $actorLogin = trim($payload['actor_login'] ?? '');

    if (!$ticketId || !$transition || !$actorLogin) {
        echo json_encode(['success' => false, 'error' => 'ticket_id, transition et actor_login sont requis.']);
        exit;
    }

    echo json_encode($presence->updateTechnicalTicketStatus($ticketId, $transition, $actorLogin, $payload));
    exit;
}

if ($action === 'confirmTechnicalTicketResolution') {
    $payload = array_merge($_POST ?: [], presence_read_json_body());

    $ticketId   = (int)($payload['id'] ?? $payload['ticket_id'] ?? 0);
    $agentLogin = trim($payload['agent_login'] ?? '');
    $confirmedRaw = $payload['confirmed'] ?? $payload['is_confirmed'] ?? null;
    $comment    = trim($payload['comment'] ?? $payload['agent_comment'] ?? '');

    if (!$ticketId || !$agentLogin || $confirmedRaw === null || $confirmedRaw === '') {
        echo json_encode(['success' => false, 'error' => 'ticket_id, agent_login et confirmed sont requis.']);
        exit;
    }

    $confirmed = filter_var($confirmedRaw, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
    if ($confirmed === null) {
        $confirmed = in_array($confirmedRaw, [1, '1', 'oui', 'true', true], true);
    }

    echo json_encode($presence->confirmTechnicalTicketResolution($ticketId, $agentLogin, (bool)$confirmed, $comment ?: null));
    exit;
}

if ($action === 'getCollectiveIncidents') {
    $dateDebut = $_GET['dateDebut'] ?? null;
    $dateFin   = $_GET['dateFin'] ?? null;
    $status    = trim($_GET['status'] ?? '');

    echo json_encode([
        'success'   => true,
        'incidents' => $presence->getCollectiveIncidents($dateDebut, $dateFin, $status ?: null),
    ]);
    exit;
}

if ($action === 'qualifyCollectiveIncident') {
    $payload = array_merge($_POST ?: [], presence_read_json_body());

    $incidentId        = (int)($payload['incident_id'] ?? $payload['id'] ?? 0);
    $actorLogin        = trim($payload['actor_login'] ?? '');
    $qualificationCode = trim($payload['qualification_code'] ?? '');
    $resolutionComment = trim($payload['resolution_comment'] ?? $payload['comment'] ?? '');
    $rootCause         = trim($payload['root_cause'] ?? '');

    if (!$incidentId || !$actorLogin || !$qualificationCode || !$resolutionComment) {
        echo json_encode(['success' => false, 'error' => 'incident_id, actor_login, qualification_code et commentaire sont requis.']);
        exit;
    }

    echo json_encode($presence->qualifyCollectiveIncident(
        $incidentId,
        $actorLogin,
        $qualificationCode,
        $resolutionComment,
        $rootCause ?: null
    ));
    exit;
}

if ($action === 'getPendingCount') {
    echo json_encode(['success' => true, 'count' => $presence->countPendingJustifications()]);
    exit;
}

if ($action === 'deleteJustification') {
    $id = intval($_POST['id'] ?? 0);
    if (!$id) {
        echo json_encode(['success' => false, 'error' => 'ID requis.']);
        exit;
    }
    $ok = $presence->deleteJustification($id);
    echo json_encode(['success' => $ok, 'message' => $ok ? 'Justification supprimée.' : 'Erreur lors de la suppression.']);
    exit;
}

// Helper
function calculatePeriodDates($periode, $referenceDate)
{
    $date = new DateTime($referenceDate);
    if ($periode === 'semaine') {
        $dayOfWeek = (int)$date->format('N');
        $monday    = (clone $date)->modify('-' . ($dayOfWeek - 1) . ' days');
        $saturday  = (clone $monday)->modify('+5 days');
        return ['dateDebut' => $monday->format('Y-m-d'), 'dateFin' => $saturday->format('Y-m-d')];
    }
    if ($periode === 'mois') {
        return ['dateDebut' => $date->format('Y-m-01'), 'dateFin' => $date->format('Y-m-t')];
    }
    return ['dateDebut' => $referenceDate, 'dateFin' => $referenceDate];
}

echo json_encode(['success' => false, 'error' => "Action '$action' non reconnue"]);
