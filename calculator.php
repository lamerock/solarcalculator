<?php
// calculator.php
session_start();

$APP_CONFIG = [
    'log_file' => __DIR__ . DIRECTORY_SEPARATOR . 'solar_app.log',
    'share' => [
        'schema_version' => 1,
        'token_ttl_seconds' => 60 * 60 * 24 * 30,
        'max_share_token_chars' => 7000,
        'secret_file' => (
            trim((string)($_SERVER['HOME'] ?? getenv('HOME') ?? '')) !== ''
                ? rtrim((string)($_SERVER['HOME'] ?? getenv('HOME')), '/\\') . '/.solar_share_secret'
                : __DIR__ . DIRECTORY_SEPARATOR . '.solar_share_secret'
        ),
        'index_file' => __DIR__ . DIRECTORY_SEPARATOR . 'shared_setups.json',
        'id_length' => 10,
        'max_entries' => 500,
    ],
    'validation' => [
        'system_loss' => ['min' => 0.05, 'max' => 0.50],
        'days_of_autonomy' => ['min' => 0.5, 'max' => 7.0],
        'sun_hours' => ['min' => 0.5, 'max' => 12.0],
        'unit_price' => ['min' => 0, 'max' => 1000000],
        'inverter_power_w' => ['min' => 0, 'max' => 50000],
        'panel_wattage' => ['min' => 50, 'max' => 1000],
        'battery_capacity_ah' => ['min' => 20, 'max' => 1000],
        'electricity_rate' => ['min' => 0, 'max' => 100],
        'appliance_name_len' => 80,
        'appliance_watts' => ['min' => 0, 'max' => 20000],
        'appliance_hours' => ['min' => 0, 'max' => 24],
        'appliance_qty' => ['min' => 1, 'max' => 100],
    ],
    'assumptions' => [
        'battery_dod' => [
            'Lead Acid' => 0.5,
            'LiFePO4' => 0.8,
        ],
        'controller_efficiency' => [
            'PWM' => 0.75,
            'MPPT' => 0.98,
        ],
        'inverter_safety_margin' => 1.25,
        'controller_safety_margin' => 1.25,
    ],
    'allowed_battery_voltages' => [12, 24, 48],
    'default_settings' => [
        'system_loss' => 0.30,
        'days_of_autonomy' => 1,
        'battery_type' => 'Lead Acid',
        'battery_voltage' => 12,
        'sun_hours' => 4.5,
        'panel_cost' => 3100,
        'battery_cost' => 10000,
        'controller_type' => 'PWM',
        'panel_wattage' => 200,
        'battery_capacity' => 100,
        'electricity_rate' => 12,
        'battery_unit_voltage' => 12,
        'panel_price_mode' => 'estimated',
        'panel_unit_price' => 3100,
        'battery_price_mode' => 'estimated',
        'battery_unit_price' => 10000,
        'inverter_price_mode' => 'estimated',
        'inverter_unit_price' => 8000,
        'inverter_power_w' => 0,
        'mppt_max_current' => 25,
        'controller_price_mode' => 'estimated',
        'controller_unit_price' => 0,
    ],
];

function app_log($level, $message, $context = []) {
    global $APP_CONFIG;

    $line = [
        'ts' => date('c'),
        'level' => strtoupper((string)$level),
        'message' => (string)$message,
        'context' => is_array($context) ? $context : ['value' => (string)$context],
    ];

    $payload = json_encode($line, JSON_UNESCAPED_SLASHES);
    if ($payload === false) {
        return;
    }

    @file_put_contents($APP_CONFIG['log_file'], $payload . PHP_EOL, FILE_APPEND | LOCK_EX);
}

function base64url_encode_str($data) {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function base64url_decode_str($data) {
    $padded = strtr($data, '-_', '+/');
    $remainder = strlen($padded) % 4;
    if ($remainder > 0) {
        $padded .= str_repeat('=', 4 - $remainder);
    }
    return base64_decode($padded, true);
}

function get_share_secret() {
    global $APP_CONFIG;

    $envSecret = getenv('SOLAR_SHARE_SECRET');
    if (is_string($envSecret) && trim($envSecret) !== '') {
        return trim($envSecret);
    }

    $path = trim((string)($APP_CONFIG['share']['secret_file'] ?? ''));
    if ($path === '' || $path === '/.solar_share_secret' || $path === '\\.solar_share_secret') {
        $path = __DIR__ . DIRECTORY_SEPARATOR . '.solar_share_secret';
        app_log('warning', 'Share secret path fallback applied', ['path' => $path]);
    }
    if (file_exists($path)) {
        $secret = trim((string)@file_get_contents($path));
        if ($secret !== '') {
            return $secret;
        }
    }

    try {
        $newSecret = bin2hex(random_bytes(32));
    } catch (Throwable $e) {
        app_log('error', 'Failed to generate share secret', ['error' => $e->getMessage()]);
        return '';
    }

    $ok = @file_put_contents($path, $newSecret, LOCK_EX);
    if ($ok === false) {
        app_log('error', 'Failed to persist share secret', ['path' => $path]);
        return '';
    }

    return $newSecret;
}

function create_signed_share_token($payloadData, $secret, $ttlSeconds) {
    $wrapper = [
        'v' => 1,
        'iat' => time(),
        'exp' => time() + max(300, (int)$ttlSeconds),
        'data' => $payloadData,
    ];

    $json = json_encode($wrapper, JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        return '';
    }

    $payload = function_exists('gzdeflate') ? gzdeflate($json, 6) : $json;
    if (!is_string($payload) || $payload === '') {
        return '';
    }

    $payloadPart = base64url_encode_str($payload);
    $sig = hash_hmac('sha256', $payloadPart, $secret, true);
    $sigPart = base64url_encode_str($sig);

    return $payloadPart . '.' . $sigPart;
}

function parse_signed_share_token($token, $secret) {
    $parts = explode('.', (string)$token, 2);
    if (count($parts) !== 2 || $parts[0] === '' || $parts[1] === '') {
        return [false, 'Malformed token'];
    }

    [$payloadPart, $sigPart] = $parts;
    $expectedSig = base64url_encode_str(hash_hmac('sha256', $payloadPart, $secret, true));
    if (!hash_equals($expectedSig, $sigPart)) {
        return [false, 'Invalid token signature'];
    }

    $payloadRaw = base64url_decode_str($payloadPart);
    if (!is_string($payloadRaw) || $payloadRaw === '') {
        return [false, 'Invalid token payload'];
    }

    $json = function_exists('gzinflate') ? @gzinflate($payloadRaw) : false;
    if (!is_string($json) || $json === '') {
        $json = $payloadRaw;
    }

    $decoded = json_decode($json, true);
    if (!is_array($decoded) || !isset($decoded['data']) || !is_array($decoded['data'])) {
        return [false, 'Invalid token JSON'];
    }

    $now = time();
    $exp = (int)($decoded['exp'] ?? 0);
    if ($exp <= 0 || $exp < $now) {
        return [false, 'Token expired'];
    }

    return [true, $decoded['data']];
}

function generate_share_id($length = 10) {
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
    $alphabetLen = strlen($alphabet);
    $length = max(6, (int)$length);
    $bytes = random_bytes($length);
    $out = '';

    for ($i = 0; $i < $length; $i++) {
        $out .= $alphabet[ord($bytes[$i]) % $alphabetLen];
    }

    return $out;
}

function load_share_index($path) {
    $raw = read_json_file($path, ['items' => []]);
    if (!isset($raw['items']) || !is_array($raw['items'])) {
        $raw['items'] = [];
    }
    return $raw;
}

function prune_share_index_items($items, $nowTs) {
    $clean = [];
    foreach ($items as $id => $entry) {
        if (!is_array($entry)) {
            continue;
        }
        $exp = (int)($entry['exp'] ?? 0);
        if ($exp <= $nowTs) {
            continue;
        }
        if (!isset($entry['payload']) || !is_array($entry['payload'])) {
            continue;
        }
        $clean[(string)$id] = $entry;
    }
    return $clean;
}

function put_share_payload($payload, $config) {
    $path = $config['share']['index_file'];
    $now = time();
    $index = load_share_index($path);
    $index['items'] = prune_share_index_items($index['items'], $now);

    $maxEntries = max(50, (int)($config['share']['max_entries'] ?? 500));
    if (count($index['items']) >= $maxEntries) {
        uasort($index['items'], function ($a, $b) {
            return (int)($a['created_at'] ?? 0) <=> (int)($b['created_at'] ?? 0);
        });
        $toRemove = count($index['items']) - $maxEntries + 1;
        foreach (array_keys($index['items']) as $id) {
            unset($index['items'][$id]);
            $toRemove--;
            if ($toRemove <= 0) {
                break;
            }
        }
    }

    $idLength = (int)($config['share']['id_length'] ?? 10);
    for ($i = 0; $i < 6; $i++) {
        $id = generate_share_id($idLength);
        if (!isset($index['items'][$id])) {
            $index['items'][$id] = [
                'created_at' => $now,
                'exp' => $now + (int)$config['share']['token_ttl_seconds'],
                'payload' => $payload,
            ];

            if (!write_json_file($path, $index)) {
                app_log('error', 'Failed to persist short share index', ['path' => $path]);
                return '';
            }

            return $id;
        }
    }

    app_log('error', 'Failed to allocate unique short share ID');
    return '';
}

function get_share_payload_by_id($id, $config) {
    $path = $config['share']['index_file'];
    $now = time();
    $index = load_share_index($path);
    $index['items'] = prune_share_index_items($index['items'], $now);

    $entry = $index['items'][$id] ?? null;
    if (!is_array($entry) || !isset($entry['payload']) || !is_array($entry['payload'])) {
        write_json_file($path, $index);
        return [false, 'Missing share entry'];
    }

    if (!write_json_file($path, $index)) {
        app_log('warning', 'Failed to persist pruned share index', ['path' => $path]);
    }

    return [true, $entry['payload']];
}

function cleanup_share_index($config) {
    $path = $config['share']['index_file'];
    $now = time();
    $index = load_share_index($path);
    $before = count($index['items']);

    $index['items'] = prune_share_index_items($index['items'], $now);
    $after = count($index['items']);
    $removed = max(0, $before - $after);

    $saved = write_json_file($path, $index);
    if (!$saved) {
        app_log('error', 'Failed to persist share index cleanup', ['path' => $path]);
        return [false, $removed, $after];
    }

    return [true, $removed, $after];
}

function set_flash_message($message, $type = 'info') {
    $_SESSION['flash_message'] = (string)$message;
    $_SESSION['flash_type'] = (string)$type;
}

function normalize_settings_for_import($incomingSettings, $defaultSettings, $config) {
    $settings = array_merge($defaultSettings, is_array($incomingSettings) ? $incomingSettings : []);
    $allowedBatteryVoltages = $config['allowed_battery_voltages'];

    $settings['battery_type'] = in_array((string)$settings['battery_type'], ['Lead Acid', 'LiFePO4'], true)
        ? (string)$settings['battery_type']
        : $defaultSettings['battery_type'];

    $settings['battery_voltage'] = (int)$settings['battery_voltage'];
    if (!in_array($settings['battery_voltage'], $allowedBatteryVoltages, true)) {
        $settings['battery_voltage'] = (int)$defaultSettings['battery_voltage'];
    }

    $settings['battery_unit_voltage'] = (int)$settings['battery_unit_voltage'];
    if (!in_array($settings['battery_unit_voltage'], $allowedBatteryVoltages, true)) {
        $settings['battery_unit_voltage'] = (int)$defaultSettings['battery_unit_voltage'];
    }
    if ($settings['battery_unit_voltage'] > $settings['battery_voltage']) {
        $settings['battery_unit_voltage'] = $settings['battery_voltage'];
    }

    $settings['system_loss'] = clamp((float)$settings['system_loss'], $config['validation']['system_loss']['min'], $config['validation']['system_loss']['max']);
    $settings['days_of_autonomy'] = clamp((float)$settings['days_of_autonomy'], $config['validation']['days_of_autonomy']['min'], $config['validation']['days_of_autonomy']['max']);
    $settings['sun_hours'] = clamp((float)$settings['sun_hours'], $config['validation']['sun_hours']['min'], $config['validation']['sun_hours']['max']);

    $settings['panel_price_mode'] = in_array((string)$settings['panel_price_mode'], ['estimated', 'manual'], true)
        ? (string)$settings['panel_price_mode']
        : $defaultSettings['panel_price_mode'];
    $settings['battery_price_mode'] = in_array((string)$settings['battery_price_mode'], ['estimated', 'manual'], true)
        ? (string)$settings['battery_price_mode']
        : $defaultSettings['battery_price_mode'];
    $settings['inverter_price_mode'] = in_array((string)$settings['inverter_price_mode'], ['estimated', 'manual'], true)
        ? (string)$settings['inverter_price_mode']
        : $defaultSettings['inverter_price_mode'];
    $settings['controller_price_mode'] = in_array((string)$settings['controller_price_mode'], ['estimated', 'manual'], true)
        ? (string)$settings['controller_price_mode']
        : $defaultSettings['controller_price_mode'];

    $settings['panel_unit_price'] = clamp((float)$settings['panel_unit_price'], $config['validation']['unit_price']['min'], $config['validation']['unit_price']['max']);
    $settings['battery_unit_price'] = clamp((float)$settings['battery_unit_price'], $config['validation']['unit_price']['min'], $config['validation']['unit_price']['max']);
    $settings['inverter_unit_price'] = clamp((float)$settings['inverter_unit_price'], $config['validation']['unit_price']['min'], $config['validation']['unit_price']['max']);
    $settings['controller_unit_price'] = clamp((float)$settings['controller_unit_price'], $config['validation']['unit_price']['min'], $config['validation']['unit_price']['max']);

    $settings['panel_cost'] = $settings['panel_unit_price'];
    $settings['battery_cost'] = $settings['battery_unit_price'];

    $settings['controller_type'] = in_array((string)$settings['controller_type'], ['MPPT', 'PWM'], true)
        ? (string)$settings['controller_type']
        : $defaultSettings['controller_type'];

    $settings['panel_wattage'] = (int)clamp((int)$settings['panel_wattage'], $config['validation']['panel_wattage']['min'], $config['validation']['panel_wattage']['max']);
    $settings['battery_capacity'] = (int)clamp((int)$settings['battery_capacity'], $config['validation']['battery_capacity_ah']['min'], $config['validation']['battery_capacity_ah']['max']);
    $settings['electricity_rate'] = clamp((float)$settings['electricity_rate'], $config['validation']['electricity_rate']['min'], $config['validation']['electricity_rate']['max']);
    $settings['inverter_power_w'] = (int)clamp((int)$settings['inverter_power_w'], $config['validation']['inverter_power_w']['min'], $config['validation']['inverter_power_w']['max']);
    $settings['mppt_max_current'] = (int)clamp((int)$settings['mppt_max_current'], 10, 150);

    return $settings;
}

function normalize_appliances_for_import($incomingAppliances, $config) {
    if (!is_array($incomingAppliances)) {
        return [];
    }

    $normalized = [];
    foreach ($incomingAppliances as $item) {
        if (!is_array($item)) {
            continue;
        }

        $name = substr(strip_tags((string)($item['name'] ?? '')), 0, $config['validation']['appliance_name_len']);
        if ($name === '') {
            continue;
        }

        $normalized[] = [
            'id' => !empty($item['id']) ? (string)$item['id'] : uniqid(),
            'name' => $name,
            'watts' => clamp((float)($item['watts'] ?? 0), $config['validation']['appliance_watts']['min'], $config['validation']['appliance_watts']['max']),
            'hours' => clamp((float)($item['hours'] ?? 0), $config['validation']['appliance_hours']['min'], $config['validation']['appliance_hours']['max']),
            'quantity' => (int)clamp((int)($item['quantity'] ?? 1), $config['validation']['appliance_qty']['min'], $config['validation']['appliance_qty']['max']),
            'is_inductive' => !empty($item['is_inductive']),
        ];
    }

    return $normalized;
}

function get_log_monitor_summary($path, $maxLines = 400, $recentLimit = 5) {
    $summary = [
        'exists' => file_exists($path),
        'total_lines' => 0,
        'levels' => ['ERROR' => 0, 'WARNING' => 0, 'INFO' => 0, 'OTHER' => 0],
        'recent' => [],
    ];

    if (!$summary['exists']) {
        return $summary;
    }

    $lines = @file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (!is_array($lines) || empty($lines)) {
        return $summary;
    }

    $summary['total_lines'] = count($lines);
    $slice = array_slice($lines, -1 * max(1, $maxLines));

    foreach ($slice as $line) {
        $row = json_decode($line, true);
        if (!is_array($row)) {
            $summary['levels']['OTHER']++;
            continue;
        }

        $level = strtoupper((string)($row['level'] ?? 'OTHER'));
        if (!isset($summary['levels'][$level])) {
            $summary['levels']['OTHER']++;
        } else {
            $summary['levels'][$level]++;
        }

        if (($level === 'ERROR' || $level === 'WARNING') && count($summary['recent']) < $recentLimit) {
            $summary['recent'][] = [
                'ts' => (string)($row['ts'] ?? ''),
                'level' => $level,
                'message' => (string)($row['message'] ?? 'Unknown log message'),
            ];
        }
    }

    $summary['recent'] = array_reverse($summary['recent']);
    return $summary;
}

function clamp($value, $min, $max) {
    return max($min, min($max, $value));
}

function read_json_file($path, $default = []) {
    if (!file_exists($path)) {
        app_log('warning', 'JSON file missing, using default', ['path' => $path]);
        return $default;
    }

    $raw = file_get_contents($path);
    if ($raw === false) {
        app_log('error', 'Unable to read JSON file, using default', ['path' => $path]);
        return $default;
    }

    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        app_log('error', 'Invalid JSON structure, using default', ['path' => $path]);
        return $default;
    }

    return $decoded;
}

function write_json_file($path, $data) {
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        app_log('error', 'Failed to encode JSON for write', ['path' => $path]);
        return false;
    }

    $ok = file_put_contents($path, $json, LOCK_EX) !== false;
    if (!$ok) {
        app_log('error', 'Failed to write JSON file', ['path' => $path]);
    }

    return $ok;
}

function sanitize_external_url($url) {
    $candidate = trim((string)$url);
    if ($candidate === '') {
        return '';
    }

    $parts = parse_url($candidate);
    if ($parts === false || !isset($parts['scheme'])) {
        app_log('warning', 'Rejected affiliate URL with invalid format', ['url' => substr($candidate, 0, 200)]);
        return '';
    }

    $scheme = strtolower($parts['scheme']);
    if (!in_array($scheme, ['http', 'https'], true)) {
        app_log('warning', 'Rejected affiliate URL with unsafe scheme', ['scheme' => $scheme, 'url' => substr($candidate, 0, 200)]);
        return '';
    }

    return $candidate;
}

function sanitize_affiliate_links($affiliateProducts) {
    if (!is_array($affiliateProducts)) {
        return [];
    }

    foreach ($affiliateProducts as &$category) {
        if (!is_array($category)) {
            continue;
        }

        if (isset($category['shopee']) && is_string($category['shopee'])) {
            $category['shopee'] = sanitize_external_url($category['shopee']);
        }
        if (isset($category['lazada']) && is_string($category['lazada'])) {
            $category['lazada'] = sanitize_external_url($category['lazada']);
        }

        if (!isset($category['products']) || !is_array($category['products'])) {
            continue;
        }

        foreach ($category['products'] as &$product) {
            if (!is_array($product)) {
                continue;
            }

            foreach (['shopee', 'lazada'] as $platformKey) {
                if (!isset($product[$platformKey])) {
                    continue;
                }

                if (is_string($product[$platformKey])) {
                    $product[$platformKey] = sanitize_external_url($product[$platformKey]);
                    continue;
                }

                if (is_array($product[$platformKey])) {
                    $cleanEntries = [];
                    foreach ($product[$platformKey] as &$entry) {
                        if (is_string($entry)) {
                            $cleanUrl = sanitize_external_url($entry);
                            if ($cleanUrl !== '') {
                                $cleanEntries[] = $cleanUrl;
                            }
                        } elseif (is_array($entry)) {
                            $entry['url'] = sanitize_external_url($entry['url'] ?? '');
                            if ($entry['url'] !== '') {
                                $cleanEntries[] = $entry;
                            }
                        }
                    }
                    unset($entry);
                    $product[$platformKey] = $cleanEntries;
                }
            }
        }
        unset($product);
    }
    unset($category);

    return $affiliateProducts;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];
$flash_message = $_SESSION['flash_message'] ?? '';
$flash_type = $_SESSION['flash_type'] ?? 'info';
$generated_share_url = $_SESSION['generated_share_url'] ?? '';
$shared_preview_setup = $_SESSION['shared_preview_setup'] ?? null;
$has_shared_preview_setup = is_array($shared_preview_setup)
    && isset($shared_preview_setup['settings'])
    && isset($shared_preview_setup['appliances']);
$is_shared_preview = $has_shared_preview_setup && (($_GET['view_shared'] ?? '') === '1');
unset($_SESSION['flash_message'], $_SESSION['flash_type']);
unset($_SESSION['generated_share_url']);

$data_file = 'appliances.json';
$settings_file = 'settings.json';
$is_local_request = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
$show_admin_monitor = $is_local_request && (($_GET['admin'] ?? '') === '1');
$log_monitor_summary = $show_admin_monitor ? get_log_monitor_summary($APP_CONFIG['log_file']) : null;

$default_settings = $APP_CONFIG['default_settings'];

// Initialize default data if missing
if (!file_exists($data_file)) {
    $default_data = [
        ["id" => uniqid(), "name" => "Laptop", "watts" => 65, "hours" => 4, "quantity" => 1, "is_inductive" => false],
        ["id" => uniqid(), "name" => "LED Lights", "watts" => 6, "hours" => 4, "quantity" => 2, "is_inductive" => false],
        ["id" => uniqid(), "name" => "LED Lights", "watts" => 3, "hours" => 8, "quantity" => 1, "is_inductive" => false],
        ["id" => uniqid(), "name" => "Stand Fans", "watts" => 25, "hours" => 4, "quantity" => 1, "is_inductive" => true]
    ];
    write_json_file($data_file, $default_data);
}

if (!file_exists($settings_file)) {
    write_json_file($settings_file, $default_settings);
}

if (!empty($_GET['share_id']) && is_string($_GET['share_id'])) {
    $shareId = trim($_GET['share_id']);
    if (!preg_match('/^[A-Za-z0-9]{6,24}$/', $shareId)) {
        set_flash_message('Shared link is invalid.', 'error');
        app_log('warning', 'Rejected malformed short share ID', ['share_id' => substr($shareId, 0, 60)]);
        header('Location: index.php');
        exit;
    }

    [$ok, $parsed] = get_share_payload_by_id($shareId, $APP_CONFIG);
    if (!$ok) {
        set_flash_message('Shared link is invalid or expired.', 'error');
        app_log('warning', 'Short share lookup failed', ['share_id' => $shareId, 'reason' => $parsed]);
        header('Location: index.php');
        exit;
    }

    if (!isset($parsed['settings']) || !isset($parsed['appliances'])) {
        set_flash_message('Shared link format is not supported.', 'error');
        app_log('warning', 'Short share payload missing required keys', ['share_id' => $shareId]);
        header('Location: index.php');
        exit;
    }

    $_SESSION['shared_preview_setup'] = [
        'source' => 'share_id',
        'source_id' => $shareId,
        'received_at' => date('c'),
        'settings' => normalize_settings_for_import($parsed['settings'], $default_settings, $APP_CONFIG),
        'appliances' => normalize_appliances_for_import($parsed['appliances'], $APP_CONFIG),
    ];

    set_flash_message('Viewing shared setup preview. Your current setup was not changed.', 'success');
    header('Location: index.php?view_shared=1');
    exit;
}

if (!empty($_GET['share']) && is_string($_GET['share'])) {
    $shareToken = trim($_GET['share']);
    if (strlen($shareToken) > $APP_CONFIG['share']['max_share_token_chars']) {
        set_flash_message('Shared link is too long or invalid.', 'error');
        app_log('warning', 'Rejected share token due to excessive length', ['length' => strlen($shareToken)]);
        header('Location: index.php');
        exit;
    }

    $secret = get_share_secret();
    if ($secret === '') {
        set_flash_message('Unable to process shared link on this server.', 'error');
        header('Location: index.php');
        exit;
    }

    [$ok, $parsed] = parse_signed_share_token($shareToken, $secret);
    if (!$ok) {
        set_flash_message('Shared link is invalid or expired.', 'error');
        app_log('warning', 'Share token parse failed', ['reason' => $parsed]);
        header('Location: index.php');
        exit;
    }

    if (!isset($parsed['settings']) || !isset($parsed['appliances'])) {
        set_flash_message('Shared link format is not supported.', 'error');
        app_log('warning', 'Share payload missing required keys', ['keys' => array_keys($parsed)]);
        header('Location: index.php');
        exit;
    }

    $_SESSION['shared_preview_setup'] = [
        'source' => 'legacy_token',
        'received_at' => date('c'),
        'settings' => normalize_settings_for_import($parsed['settings'], $default_settings, $APP_CONFIG),
        'appliances' => normalize_appliances_for_import($parsed['appliances'], $APP_CONFIG),
    ];

    set_flash_message('Viewing shared setup preview. Your current setup was not changed.', 'success');
    header('Location: index.php?view_shared=1');
    exit;
}

// Load affiliate products
$affiliate_file = 'affiliate_products.json';
$affiliate_products = [];
if (file_exists($affiliate_file)) {
    $affiliate_products = sanitize_affiliate_links(read_json_file($affiliate_file, []));
}

$appliances = read_json_file($data_file, []);
$settings = read_json_file($settings_file, []);
if (!is_array($settings)) {
    $settings = [];
}
$raw_settings = $settings;

// Backfill missing keys from latest defaults so older settings.json stays compatible.
$settings_with_defaults = array_merge($default_settings, $settings);

$migration_panel_wattage = max(1, (int)($settings_with_defaults['panel_wattage'] ?? $default_settings['panel_wattage']));
$migration_inverter_w = max(1, (int)($settings_with_defaults['inverter_power_w'] ?? 1000));

// Migration path: preserve previous manual panel/battery values from legacy keys.
if (!isset($raw_settings['panel_price_mode']) && isset($raw_settings['panel_cost'])) {
    $settings_with_defaults['panel_price_mode'] = 'manual';
    $settings_with_defaults['panel_unit_price'] = max(0, (float)$raw_settings['panel_cost']);
}
if (!isset($raw_settings['battery_price_mode']) && isset($raw_settings['battery_cost'])) {
    $settings_with_defaults['battery_price_mode'] = 'manual';
    $settings_with_defaults['battery_unit_price'] = max(0, (float)$raw_settings['battery_cost']);
}

// Migration path: old panel/inverter manual prices were stored as per-watt.
if (($settings_with_defaults['panel_price_mode'] ?? 'estimated') === 'manual' && (float)($settings_with_defaults['panel_unit_price'] ?? 0) > 0 && (float)$settings_with_defaults['panel_unit_price'] < 200) {
    $settings_with_defaults['panel_unit_price'] = (float)$settings_with_defaults['panel_unit_price'] * $migration_panel_wattage;
}
if (($settings_with_defaults['inverter_price_mode'] ?? 'estimated') === 'manual' && (float)($settings_with_defaults['inverter_unit_price'] ?? 0) > 0 && (float)$settings_with_defaults['inverter_unit_price'] < 200) {
    $settings_with_defaults['inverter_unit_price'] = (float)$settings_with_defaults['inverter_unit_price'] * $migration_inverter_w;
}

if ($settings_with_defaults !== $settings) {
    $settings = $settings_with_defaults;
    write_json_file($settings_file, $settings);
}

// CRUD operations and Settings update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $posted_token = $_POST['csrf_token'] ?? '';
    if (!is_string($posted_token) || !hash_equals($csrf_token, $posted_token)) {
        app_log('warning', 'CSRF token mismatch', [
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'ua' => substr((string)($_SERVER['HTTP_USER_AGENT'] ?? 'unknown'), 0, 200),
        ]);
        http_response_code(403);
        exit('Invalid CSRF token. Please refresh and try again.');
    }

    if (isset($_POST['apply_shared_preview'])) {
        $pending = $_SESSION['shared_preview_setup'] ?? null;
        if (!is_array($pending) || !isset($pending['settings']) || !isset($pending['appliances'])) {
            set_flash_message('No shared preview setup to apply.', 'error');
            header('Location: index.php');
            exit;
        }

        $okSettings = write_json_file($settings_file, $pending['settings']);
        $okAppliances = write_json_file($data_file, $pending['appliances']);
        if (!$okSettings || !$okAppliances) {
            set_flash_message('Failed to apply shared preview setup.', 'error');
            app_log('error', 'Failed to write pending shared setup', ['settings_saved' => $okSettings, 'appliances_saved' => $okAppliances]);
            header('Location: index.php');
            exit;
        }

        unset($_SESSION['shared_preview_setup']);
        set_flash_message('Shared setup applied successfully.', 'success');
        header('Location: index.php');
        exit;
    } elseif (isset($_POST['exit_shared_preview'])) {
        unset($_SESSION['shared_preview_setup']);
        set_flash_message('Returned to your own setup.', 'success');
        header('Location: index.php');
        exit;
    } elseif (isset($_POST['cleanup_share_links'])) {
        if (!$show_admin_monitor) {
            set_flash_message('Share-link cleanup is restricted to local admin mode.', 'error');
            app_log('warning', 'Unauthorized share cleanup attempt', [
                'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                'ua' => substr((string)($_SERVER['HTTP_USER_AGENT'] ?? 'unknown'), 0, 200),
            ]);
            header('Location: index.php');
            exit;
        }

        [$okCleanup, $removedCount, $remainingCount] = cleanup_share_index($APP_CONFIG);
        if (!$okCleanup) {
            set_flash_message('Cleanup failed: unable to write share index.', 'error');
            header('Location: index.php?admin=1');
            exit;
        }

        set_flash_message('Expired share links cleaned: ' . $removedCount . ' removed, ' . $remainingCount . ' active.', 'success');
        header('Location: index.php?admin=1');
        exit;
    } elseif (isset($_POST['generate_share_link'])) {
        $secret = get_share_secret();
        if ($secret === '') {
            set_flash_message('Unable to generate share link on this server.', 'error');
            header('Location: index.php');
            exit;
        }

        $payload = [
            'schema_version' => $APP_CONFIG['share']['schema_version'],
            'created_at' => date('c'),
            'settings' => $settings,
            'appliances' => $appliances,
        ];
        $shareId = put_share_payload($payload, $APP_CONFIG);
        if ($shareId === '') {
            app_log('error', 'Failed to create short share entry');
            set_flash_message('Unable to generate share link right now.', 'error');
            header('Location: index.php');
            exit;
        }

        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $path = strtok($_SERVER['REQUEST_URI'] ?? '/index.php', '?');
        $shareUrl = $scheme . '://' . $host . $path . '?share_id=' . rawurlencode($shareId);

        $_SESSION['generated_share_url'] = $shareUrl;
        set_flash_message('Secure share link generated. It expires in 30 days.', 'success');
        header('Location: index.php');
        exit;
    } elseif (isset($_POST['reset_defaults'])) {
        if (file_exists($data_file)) unlink($data_file);
        if (file_exists($settings_file)) unlink($settings_file);
        header("Location: index.php");
        exit;
    } elseif (isset($_POST['update_settings'])) {
        $settings['battery_type'] = strip_tags($_POST['battery_type'] ?? $default_settings['battery_type']);
        $allowed_battery_voltages = $APP_CONFIG['allowed_battery_voltages'];
        $battery_voltage_post = (int)($_POST['battery_voltage'] ?? $default_settings['battery_voltage']);
        if (!in_array($battery_voltage_post, $allowed_battery_voltages, true)) {
            $battery_voltage_post = (int)$default_settings['battery_voltage'];
        }
        $settings['battery_voltage'] = $battery_voltage_post;
        $settings['system_loss'] = clamp((float)($_POST['system_loss'] ?? $default_settings['system_loss']), $APP_CONFIG['validation']['system_loss']['min'], $APP_CONFIG['validation']['system_loss']['max']);
        $settings['days_of_autonomy'] = clamp((float)($_POST['days_of_autonomy'] ?? $default_settings['days_of_autonomy']), $APP_CONFIG['validation']['days_of_autonomy']['min'], $APP_CONFIG['validation']['days_of_autonomy']['max']);
        $sun_hours_raw = $_POST['sun_hours'] ?? (string)$default_settings['sun_hours'];
        if ($sun_hours_raw === 'custom') {
            $settings['sun_hours'] = (float)($_POST['sun_hours_custom'] ?? $default_settings['sun_hours']);
        } else {
            $settings['sun_hours'] = (float)$sun_hours_raw;
        }
        $settings['sun_hours'] = clamp($settings['sun_hours'], $APP_CONFIG['validation']['sun_hours']['min'], $APP_CONFIG['validation']['sun_hours']['max']);

        $panel_price_mode = strip_tags($_POST['panel_price_mode'] ?? $default_settings['panel_price_mode']);
        if (!in_array($panel_price_mode, ['estimated', 'manual'], true)) {
            $panel_price_mode = $default_settings['panel_price_mode'];
        }
        $settings['panel_price_mode'] = $panel_price_mode;
        $settings['panel_unit_price'] = clamp((float)($_POST['panel_unit_price'] ?? ($settings['panel_unit_price'] ?? $default_settings['panel_unit_price'])), $APP_CONFIG['validation']['unit_price']['min'], $APP_CONFIG['validation']['unit_price']['max']);
        $settings['panel_cost'] = $settings['panel_unit_price']; // legacy mirror

        $battery_price_mode = strip_tags($_POST['battery_price_mode'] ?? $default_settings['battery_price_mode']);
        if (!in_array($battery_price_mode, ['estimated', 'manual'], true)) {
            $battery_price_mode = $default_settings['battery_price_mode'];
        }
        $settings['battery_price_mode'] = $battery_price_mode;
        $settings['battery_unit_price'] = clamp((float)($_POST['battery_unit_price'] ?? ($settings['battery_unit_price'] ?? $default_settings['battery_unit_price'])), $APP_CONFIG['validation']['unit_price']['min'], $APP_CONFIG['validation']['unit_price']['max']);
        $settings['battery_cost'] = $settings['battery_unit_price']; // legacy mirror

        $inverter_price_mode = strip_tags($_POST['inverter_price_mode'] ?? $default_settings['inverter_price_mode']);
        if (!in_array($inverter_price_mode, ['estimated', 'manual'], true)) {
            $inverter_price_mode = $default_settings['inverter_price_mode'];
        }
        $settings['inverter_price_mode'] = $inverter_price_mode;
        $settings['inverter_unit_price'] = clamp((float)($_POST['inverter_unit_price'] ?? ($settings['inverter_unit_price'] ?? $default_settings['inverter_unit_price'])), $APP_CONFIG['validation']['unit_price']['min'], $APP_CONFIG['validation']['unit_price']['max']);

        $inverter_power_preset = strip_tags($_POST['inverter_power_preset'] ?? 'custom');
        $inverter_power_custom = (int)($_POST['inverter_power_custom'] ?? 0);
        $inverter_power_selected = ($inverter_power_preset === 'custom') ? $inverter_power_custom : (int)$inverter_power_preset;
        $inverter_power_selected = (int)clamp($inverter_power_selected, $APP_CONFIG['validation']['inverter_power_w']['min'], $APP_CONFIG['validation']['inverter_power_w']['max']);
        $settings['inverter_power_w'] = $inverter_power_selected;

        $settings['controller_type'] = strip_tags($_POST['controller_type'] ?? $default_settings['controller_type']);
        $settings['panel_wattage'] = (int)clamp((int)($_POST['panel_wattage'] ?? $default_settings['panel_wattage']), $APP_CONFIG['validation']['panel_wattage']['min'], $APP_CONFIG['validation']['panel_wattage']['max']);
        $settings['battery_capacity'] = (int)clamp((int)($_POST['battery_capacity'] ?? $default_settings['battery_capacity']), $APP_CONFIG['validation']['battery_capacity_ah']['min'], $APP_CONFIG['validation']['battery_capacity_ah']['max']);
        $settings['electricity_rate'] = clamp((float)($_POST['electricity_rate'] ?? $default_settings['electricity_rate']), $APP_CONFIG['validation']['electricity_rate']['min'], $APP_CONFIG['validation']['electricity_rate']['max']);
        $battery_unit_voltage_post = (int)($_POST['battery_unit_voltage'] ?? $default_settings['battery_unit_voltage']);
        if (!in_array($battery_unit_voltage_post, $allowed_battery_voltages, true)) {
            $battery_unit_voltage_post = (int)$default_settings['battery_unit_voltage'];
        }
        if ($battery_unit_voltage_post > $settings['battery_voltage']) {
            $battery_unit_voltage_post = $settings['battery_voltage'];
        }
        $settings['battery_unit_voltage'] = $battery_unit_voltage_post;
        $controller_price_mode = strip_tags($_POST['controller_price_mode'] ?? $default_settings['controller_price_mode']);
        if (!in_array($controller_price_mode, ['estimated', 'manual'], true)) {
            $controller_price_mode = $default_settings['controller_price_mode'];
        }
        $settings['controller_price_mode'] = $controller_price_mode;
        $settings['controller_unit_price'] = clamp((float)($_POST['controller_unit_price'] ?? ($settings['controller_unit_price'] ?? $default_settings['controller_unit_price'])), $APP_CONFIG['validation']['unit_price']['min'], $APP_CONFIG['validation']['unit_price']['max']);

        $mppt_preset = strip_tags($_POST['mppt_current_preset'] ?? (string)$default_settings['mppt_max_current']);
        $mppt_custom = (int)($_POST['mppt_current_custom'] ?? $default_settings['mppt_max_current']);
        $mppt_selected = ($mppt_preset === 'custom') ? $mppt_custom : (int)$mppt_preset;
        if ($mppt_selected <= 0) {
            $mppt_selected = $default_settings['mppt_max_current'];
        }
        $settings['mppt_max_current'] = max(10, min(150, $mppt_selected));

        write_json_file($settings_file, $settings);
    } else {
        if (isset($_POST['add'])) {
            $appliances[] = [
                "id" => uniqid(),
                "name" => substr(strip_tags($_POST['name'] ?? ''), 0, $APP_CONFIG['validation']['appliance_name_len']),
                "watts" => clamp((float)($_POST['watts'] ?? 0), $APP_CONFIG['validation']['appliance_watts']['min'], $APP_CONFIG['validation']['appliance_watts']['max']),
                "hours" => clamp((float)($_POST['hours'] ?? 0), $APP_CONFIG['validation']['appliance_hours']['min'], $APP_CONFIG['validation']['appliance_hours']['max']),
                "quantity" => (int)clamp((int)($_POST['quantity'] ?? 1), $APP_CONFIG['validation']['appliance_qty']['min'], $APP_CONFIG['validation']['appliance_qty']['max']),
                "is_inductive" => isset($_POST['is_inductive'])
            ];
        } elseif (isset($_POST['update'])) {
            foreach ($appliances as &$app) {
                if ($app['id'] === $_POST['id']) {
                    $app['name'] = substr(strip_tags($_POST['name'] ?? ''), 0, $APP_CONFIG['validation']['appliance_name_len']);
                    $app['watts'] = clamp((float)($_POST['watts'] ?? 0), $APP_CONFIG['validation']['appliance_watts']['min'], $APP_CONFIG['validation']['appliance_watts']['max']);
                    $app['hours'] = clamp((float)($_POST['hours'] ?? 0), $APP_CONFIG['validation']['appliance_hours']['min'], $APP_CONFIG['validation']['appliance_hours']['max']);
                    $app['quantity'] = (int)clamp((int)($_POST['quantity'] ?? 1), $APP_CONFIG['validation']['appliance_qty']['min'], $APP_CONFIG['validation']['appliance_qty']['max']);
                    $app['is_inductive'] = isset($_POST['is_inductive']);
                    break;
                }
            }
        } elseif (isset($_POST['delete'])) {
            $idToDelete = $_POST['id'] ?? '';
            $appliances = array_filter($appliances, function ($app) use ($idToDelete) {
                return $app['id'] !== $idToDelete;
            });
            $appliances = array_values($appliances); // Re-index array
        }
        write_json_file($data_file, $appliances);
    }
    header("Location: index.php");
    exit;
}

if ($is_shared_preview) {
    $settings = normalize_settings_for_import($shared_preview_setup['settings'], $default_settings, $APP_CONFIG);
    $appliances = normalize_appliances_for_import($shared_preview_setup['appliances'], $APP_CONFIG);
}

// System and battery parameters
$system_loss = $settings['system_loss'] ?? 0.35;
$days_of_autonomy = $settings['days_of_autonomy'] ?? 1;
$battery_type = $settings['battery_type'] ?? 'Lead Acid';
$battery_voltage = $settings['battery_voltage'] ?? 12;
$sun_hours = $settings['sun_hours'] ?? 3.5;
$panel_price_mode = $settings['panel_price_mode'] ?? 'estimated';
if (!in_array($panel_price_mode, ['estimated', 'manual'], true)) {
    $panel_price_mode = 'estimated';
}
$panel_unit_price = max(0, (float)($settings['panel_unit_price'] ?? ($settings['panel_cost'] ?? 15)));

$battery_price_mode = $settings['battery_price_mode'] ?? 'estimated';
if (!in_array($battery_price_mode, ['estimated', 'manual'], true)) {
    $battery_price_mode = 'estimated';
}
$battery_unit_price = max(0, (float)($settings['battery_unit_price'] ?? ($settings['battery_cost'] ?? 10000)));

$inverter_price_mode = $settings['inverter_price_mode'] ?? 'estimated';
if (!in_array($inverter_price_mode, ['estimated', 'manual'], true)) {
    $inverter_price_mode = 'estimated';
}
$inverter_unit_price = max(0, (float)($settings['inverter_unit_price'] ?? 6));

$controller_type = $settings['controller_type'] ?? 'MPPT';
$panel_wattage = $settings['panel_wattage'] ?? 400;
$battery_capacity = $settings['battery_capacity'] ?? 100;
$electricity_rate = $settings['electricity_rate'] ?? 12; // PHP per kWh default
$battery_unit_voltage = $settings['battery_unit_voltage'] ?? 12;
if ($battery_unit_voltage > $battery_voltage) {
    $battery_unit_voltage = $battery_voltage;
}
$controller_price_mode = $settings['controller_price_mode'] ?? 'estimated';
if (!in_array($controller_price_mode, ['estimated', 'manual'], true)) {
    $controller_price_mode = 'estimated';
}
$controller_unit_price = max(0, (float)($settings['controller_unit_price'] ?? 0));
$mppt_max_current = (int)($settings['mppt_max_current'] ?? 100);
if ($mppt_max_current < 10 || $mppt_max_current > 150) {
    $mppt_max_current = 100;
}
$mppt_preset_values = [10, 20, 25, 30, 40, 60, 80, 100, 120];
$mppt_current_preset = in_array($mppt_max_current, $mppt_preset_values, true) ? (string)$mppt_max_current : 'custom';
$mppt_current_custom = $mppt_max_current;
$mppt_unit_current_note = "Using {$mppt_max_current}A per {$controller_type} unit";
$inverter_power_preset_values = [500, 1000, 1500, 2000, 3000, 5000, 8000, 10000];
$sun_hours_preset_values = ['4.5', '3.5', '2.5', '5.5'];
$sun_hours_preset = in_array((string)$sun_hours, $sun_hours_preset_values, true) ? (string)$sun_hours : 'custom';
$sun_hours_custom = $sun_hours;

$DOD = $APP_CONFIG['assumptions']['battery_dod'][$battery_type] ?? $APP_CONFIG['assumptions']['battery_dod']['Lead Acid'];

// Calculations
$total_wh_day = 0;
$total_running_watts = 0;
$total_surge_watts = 0;
$inductive_keywords = ['aircon', 'ref', 'refrigerator', 'fridge', 'freezer', 'motor', 'pump', 'compressor', 'ac ', 'a/c'];

foreach ($appliances as $key => $app) {
    if (isset($app["watts"], $app["hours"], $app["quantity"])) {
        $total_wh_day += $app["watts"] * $app["hours"] * $app["quantity"];
        
        $item_watts = $app["watts"] * $app["quantity"];
        $total_running_watts += $item_watts;
        
        // Use manual checkbox if set, otherwise fallback to auto-detect
        if (isset($app['is_inductive'])) {
            $is_inductive = $app['is_inductive'];
        } else {
            $name_lower = strtolower($app["name"] ?? '');
            $is_inductive = false;
            foreach ($inductive_keywords as $kw) {
                if (strpos($name_lower, $kw) !== false) {
                    $is_inductive = true;
                    break;
                }
            }
        }
        
        $appliances[$key]['is_inductive'] = $is_inductive;

        if ($is_inductive) {
            // Inductive appliances surge up to 3x their standard running watts at startup.
            // We add the extra 2x wattage so that the Peak formula handles them smoothly.
            $total_surge_watts += ($item_watts * 2);
        }
    }
}

$total_peak_watts = $total_running_watts + $total_surge_watts;

// Account for system loss
$total_wh_day_with_loss = $total_wh_day * (1 + $system_loss);

// Battery requirements
$battery_needed_wh = $total_wh_day_with_loss * $days_of_autonomy;
$battery_usable_capacity = $battery_voltage * $DOD * 1000; // assume 1000Ah generic battery capacity max baseline mapping
$battery_needed_ah = $battery_needed_wh > 0 ? $battery_needed_wh / ($battery_voltage * $DOD) : 0;

// Solar panel sizing (Charge Controller Efficiency)
$cc_efficiency = $APP_CONFIG['assumptions']['controller_efficiency'][$controller_type] ?? $APP_CONFIG['assumptions']['controller_efficiency']['MPPT'];
$solar_min_capacity = $sun_hours > 0 ? ($total_wh_day_with_loss / ($sun_hours * $cc_efficiency)) : 0;
$solar_panel_w = ceil($solar_min_capacity);

// Inverter sizing
$inverter_needed_w = ceil($total_peak_watts * $APP_CONFIG['assumptions']['inverter_safety_margin']);
$configured_inverter_w = max(0, (int)($settings['inverter_power_w'] ?? 0));
$inverter_selected_w = $configured_inverter_w > 0 ? max($configured_inverter_w, $inverter_needed_w) : $inverter_needed_w;
$inverter_power_preset = in_array($inverter_selected_w, $inverter_power_preset_values, true) ? (string)$inverter_selected_w : 'custom';
$inverter_power_custom = $inverter_selected_w;
$inverter_selection_note = $inverter_selected_w > $inverter_needed_w
    ? "User-selected inverter size above minimum requirement."
    : "Using minimum required inverter size.";
if ($configured_inverter_w > 0 && $configured_inverter_w < $inverter_needed_w) {
    $inverter_selection_note = "Selected inverter was below minimum; adjusted to {$inverter_needed_w}W minimum.";
}

// Edit logic details extraction
$edit_appliance = null;
if (isset($_GET['edit'])) {
    foreach ($appliances as $app) {
        if (isset($app['id']) && $app['id'] === $_GET['edit']) {
            $edit_appliance = $app;
            break;
        }
    }
}

// Advanced Component Sizing & Topologies
$standard_battery_v = $battery_unit_voltage; // use configured unit voltage (12, 24, or 48V)
$standard_battery_ah = $battery_capacity > 0 ? $battery_capacity : 100;

if ($panel_wattage <= 0) {
    $panel_wattage = 400;
}

$panels_needed = ceil($solar_panel_w / $panel_wattage);
if ($panels_needed < 1) $panels_needed = 1;
$total_panels_w = $panels_needed * $panel_wattage;

$batteries_in_series = ceil($battery_voltage / $standard_battery_v);
if ($batteries_in_series < 1) $batteries_in_series = 1;
$strings_in_parallel = ceil($battery_needed_ah / $standard_battery_ah);
if ($strings_in_parallel < 1) $strings_in_parallel = 1;
$total_batteries = $batteries_in_series * $strings_in_parallel;

// Circuit Breakers Sizing
$main_breaker_amps = ceil(($inverter_selected_w / $battery_voltage) * $APP_CONFIG['assumptions']['controller_safety_margin']);
$cc_breaker_amps = ceil(($total_panels_w / $battery_voltage) * $APP_CONFIG['assumptions']['controller_safety_margin']); 
// Minimum charge controller current: Isc = P / Vbat, with 25% safety margin
$cc_min_amps = ceil(($total_panels_w / $battery_voltage) * $APP_CONFIG['assumptions']['controller_safety_margin']);
$cc_max_single = $mppt_max_current;
$controller_price_info = get_controller_unit_price($controller_type, $cc_max_single);
$estimated_controller_unit_price = $controller_price_info['price'];
$is_manual_controller_price = $controller_price_mode === 'manual' && $controller_unit_price > 0;
$applied_controller_unit_price = $is_manual_controller_price ? $controller_unit_price : $estimated_controller_unit_price;
$controller_pricing_note = $is_manual_controller_price
    ? "Manual unit price applied: ₱" . number_format($controller_unit_price, 2) . " per {$controller_type} controller."
    : "Estimated from average Philippine-market pricing for a {$controller_price_info['tier_current']}A {$controller_type} controller.";
if ($cc_min_amps > $cc_max_single) {
    $cc_units_needed = ceil($cc_min_amps / $cc_max_single);
    $cc_split_note = "⚠️ {$cc_min_amps}A exceeds a single controller's capacity. Use {$cc_units_needed}× {$cc_max_single}A {$controller_type} controllers in parallel — each fed by its own panel string, all sharing the same battery bank.";
    $cc_controller_label = "{$cc_units_needed} × {$cc_max_single}A {$controller_type}";
    $cc_controller_detail = "Total required charge current: {$cc_min_amps}A";
    $cc_action_note = "To bring controller current back into range, either increase system voltage or split the array across {$cc_units_needed} controller-fed strings.";
    $est_cc_cost = $applied_controller_unit_price * $cc_units_needed;
} else {
    $cc_units_needed = 1;
    $cc_split_note = null;
    $cc_controller_label = "1 × {$cc_max_single}A {$controller_type}";
    $cc_controller_detail = "Single controller is sufficient for the calculated charge current.";
    $cc_action_note = null;
    $est_cc_cost = $applied_controller_unit_price;
}
$vmp = ($panel_wattage >= 300) ? 36 : 18;
$pv_breaker_amps = ceil(($total_panels_w / $vmp) * $APP_CONFIG['assumptions']['controller_safety_margin']); 

function get_awg_size($amps) {
    if ($amps <= 15) return "14 AWG";
    if ($amps <= 20) return "12 AWG";
    if ($amps <= 30) return "10 AWG";
    if ($amps <= 40) return "8 AWG";
    if ($amps <= 55) return "6 AWG";
    if ($amps <= 70) return "4 AWG";
    if ($amps <= 95) return "2 AWG";
    if ($amps <= 130) return "1/0 AWG";
    if ($amps <= 150) return "2/0 AWG";
    if ($amps <= 200) return "3/0 AWG";
    if ($amps <= 230) return "4/0 AWG";
    return "250+ kcmil";
}

function get_controller_unit_price($controller_type, $unit_current) {
    $price_table = $controller_type === 'MPPT'
        ? [20 => 6500, 30 => 9000, 40 => 12500, 60 => 18500, 80 => 28000, 100 => 39000, 120 => 52000, 150 => 70000]
        : [10 => 900, 20 => 1600, 30 => 2300, 40 => 3200, 60 => 4600, 80 => 6200, 100 => 8200, 120 => 9800, 150 => 12500];

    foreach ($price_table as $tier_current => $tier_price) {
        if ($unit_current <= $tier_current) {
            return [
                'price' => $tier_price,
                'tier_current' => $tier_current,
            ];
        }
    }

    $max_current = array_key_last($price_table);
    $max_price = $price_table[$max_current];
    $extra_amps = $unit_current - $max_current;
    $per_amp_fallback = $controller_type === 'MPPT' ? 650 : 100;

    return [
        'price' => $max_price + ($extra_amps * $per_amp_fallback),
        'tier_current' => $unit_current,
    ];
}

function get_panel_price_per_w($panel_wattage) {
    if ($panel_wattage >= 550) return 12.5;
    if ($panel_wattage >= 450) return 13.5;
    if ($panel_wattage >= 350) return 14.5;
    if ($panel_wattage >= 200) return 15.5;
    return 17.0;
}

function get_panel_unit_price($panel_wattage) {
    return get_panel_price_per_w($panel_wattage) * max(1, $panel_wattage);
}

function get_battery_unit_price($battery_type, $unit_voltage, $battery_capacity_ah) {
    $cost_per_wh = ($battery_type === 'LiFePO4') ? 10.5 : 6.5;
    $unit_wh = max(1, $unit_voltage * $battery_capacity_ah);
    return $unit_wh * $cost_per_wh;
}

function get_inverter_price_per_w($inverter_watts) {
    if ($inverter_watts <= 1000) return 8;
    if ($inverter_watts <= 3000) return 6;
    return 5;
}

function get_inverter_unit_price($inverter_watts) {
    return get_inverter_price_per_w($inverter_watts) * max(1, $inverter_watts);
}

$pv_wire_size = get_awg_size($pv_breaker_amps);
$cc_wire_size = get_awg_size($cc_breaker_amps);
$main_wire_size = get_awg_size($main_breaker_amps);

$recommended_pv_distance = ($controller_type === 'MPPT') ? "Up to 100ft (30m) (run panels in series for high voltage)" : "Under 30ft (9m) (to prevent voltage drop)";

// Panel Wiring Topology Recommendation
// Estimate Voc and Vmp per panel based on wattage tiers
if ($panel_wattage >= 300) {
    $panel_vmp = 36; // ~36Vmp for standard 60-cell panels
    $panel_voc = 44;
} else {
    $panel_vmp = 18; // ~18Vmp for small 36-cell panels
    $panel_voc = 22;
}

if ($controller_type === 'MPPT') {
    // MPPT accepts high voltage input – prefer series to reduce wire losses
    // Determine how many series panels fit within a safe MPPT input range (typically up to ~150V)
    $max_series = floor(150 / $panel_voc); // stay safely under 150V open circuit
    if ($max_series < 1) $max_series = 1;

    $panels_per_string = min($max_series, $panels_needed);
    if ($panels_per_string < 1) $panels_per_string = 1;

    $pv_strings_needed = (int)ceil($panels_needed / $panels_per_string);
    $panels_last_string = $panels_needed - (($pv_strings_needed - 1) * $panels_per_string);
    if ($panels_last_string < 1) $panels_last_string = $panels_per_string;

    if ($panels_needed <= $max_series) {
        $panel_topology_rec = "All Series — Connect all {$panels_needed} panels in series. Total Vmp ≈ " . ($panel_vmp * $panels_needed) . "V. Minimizes current for long wire runs with MPPT.";
    } else {
        $strings = ceil($panels_needed / $max_series);
        $per_string = $max_series;
        $panel_topology_rec = "Mixed (Series-Parallel) — Arrange {$panels_needed} panels as {$strings} strings × {$per_string} panels in series. Total Vmp ≈ " . ($panel_vmp * $per_string) . "V per string. Best balance for MPPT with many panels.";
    }

    $panel_wiring_plan = "{$pv_strings_needed} PV string(s): {$panels_per_string} panel(s) in series per string";
    if ($panels_last_string !== $panels_per_string) {
        $panel_wiring_plan .= " (last string has {$panels_last_string})";
    }
    $panel_wiring_plan .= ". String Vmp ≈ " . ($panel_vmp * $panels_per_string) . "V.";

    if ($cc_units_needed > 1) {
        $strings_per_controller = (int)ceil($pv_strings_needed / $cc_units_needed);
        $panel_controller_plan = "Assign up to {$strings_per_controller} PV string(s) per controller across {$cc_units_needed} {$controller_type} unit(s).";
    } else {
        $panel_controller_plan = "All PV strings can be landed on one {$controller_type} controller.";
    }
} else {
    // PWM requires panels at battery voltage level – must be parallel
    $panel_topology_rec = "All Parallel — With PWM, panels must match battery voltage ({$battery_voltage}V). Connect all {$panels_needed} panels in parallel. Keep wire runs short (under 30ft).";
    if ($panel_vmp > $battery_voltage * 1.5) {
        $panel_topology_rec .= " ⚠️ Warning: Panel Vmp ({$panel_vmp}V) is much higher than battery voltage ({$battery_voltage}V) — consider upgrading to an MPPT controller to avoid wasted power.";
    }

    $panel_wiring_plan = "Parallel panel wiring only for PWM at {$battery_voltage}V battery system.";
    $panel_controller_plan = "Single PWM controller input bus with proper combiner/fusing.";
}

// Cost Estimator
$estimated_panel_unit_price = get_panel_unit_price($panel_wattage);
$is_manual_panel_price = $panel_price_mode === 'manual' && $panel_unit_price > 0;
$applied_panel_unit_price = $is_manual_panel_price ? $panel_unit_price : $estimated_panel_unit_price;
$panel_pricing_note = $is_manual_panel_price
    ? "Manual unit price applied: ₱" . number_format($panel_unit_price, 2) . " per panel unit."
    : "Estimated average market panel unit price based on {$panel_wattage}W module class.";
$est_panel_cost = $panels_needed * $applied_panel_unit_price;

$estimated_battery_unit_price = get_battery_unit_price($battery_type, $standard_battery_v, $standard_battery_ah);
$is_manual_battery_price = $battery_price_mode === 'manual' && $battery_unit_price > 0;
$applied_battery_unit_price = $is_manual_battery_price ? $battery_unit_price : $estimated_battery_unit_price;
$battery_pricing_note = $is_manual_battery_price
    ? "Manual unit price applied: ₱" . number_format($battery_unit_price, 2) . " per battery unit."
    : "Estimated from {$battery_type} chemistry and {$standard_battery_v}V {$standard_battery_ah}Ah battery size.";
$est_battery_cost = $total_batteries * $applied_battery_unit_price;

$estimated_inverter_unit_price = get_inverter_unit_price($inverter_selected_w);
$is_manual_inverter_price = $inverter_price_mode === 'manual' && $inverter_unit_price > 0;
$applied_inverter_unit_price = $is_manual_inverter_price ? $inverter_unit_price : $estimated_inverter_unit_price;
$inverter_pricing_note = $is_manual_inverter_price
    ? "Manual unit price applied: ₱" . number_format($inverter_unit_price, 2) . " per inverter unit."
    : "Estimated inverter unit price based on required size bracket.";
$est_inverter_cost = $applied_inverter_unit_price;

// Wiring & Misc: scales with system complexity
// Base: ₱2,500 (foundational breakers, fuses, connectors)
// + ₱150 per panel (mounting, connectors, PV-side wiring)
// + ₱300 per battery unit (terminal blocks, isolation switches, fuses)
// + ₱500 per charge controller (DC disconnects, inline fuses)
// + ₱400 per inverter kW (AC breaker, main DC fuses, cable gauges)
$est_wiring_misc = round(
    2500 +
    ($panels_needed * 150) +
    ($total_batteries * 300) +
    ($cc_units_needed * 500) +
    (($inverter_selected_w / 1000) * 400)
);

$est_total_cost = $est_panel_cost + $est_battery_cost + $est_inverter_cost + $est_cc_cost + $est_wiring_misc;

// Return on Investment
$daily_kwh = $total_wh_day / 1000;
$daily_savings = $daily_kwh * $electricity_rate;
$monthly_savings = $daily_savings * 30.44;
$annual_savings = $daily_savings * 365;
$payback_months = ($annual_savings > 0) ? ($est_total_cost / $annual_savings) * 12 : null;
$payback_years  = ($annual_savings > 0) ? $est_total_cost / $annual_savings : null;
$lifetime_savings_25yr = ($annual_savings * 25) - $est_total_cost;

// --- Visual Analytics Data ---

// 1. Cost Breakdown
$cost_labels_json = json_encode(['Solar Panels', 'Batteries', 'Inverter', 'Charge Controller', 'Wiring & Misc']);
$cost_data_json = json_encode([
    round($est_panel_cost),
    round($est_battery_cost),
    round($est_inverter_cost),
    round($est_cc_cost),
    round($est_wiring_misc)
]);

// 2. Running vs Surge Peak Loads (per-appliance stacked)
$surge_labels = [];
$surge_running_data = [];
$surge_extra_data = [];
foreach ($appliances as $app) {
    if (isset($app["watts"], $app["hours"], $app["quantity"])) {
        $qty = (int)$app["quantity"];
        $label = ($qty > 1 ? $qty . '× ' : '') . ($app["name"] ?? 'Unknown');
        $item_watts = $app["watts"] * $qty;
        $surge_labels[] = $label;
        $surge_running_data[] = $item_watts;
        $surge_extra_data[] = ($app['is_inductive'] ?? false) ? $item_watts * 2 : 0;
    }
}
$surge_labels_json = json_encode($surge_labels);
$surge_running_json = json_encode($surge_running_data);
$surge_extra_json   = json_encode($surge_extra_data);

// 3. 24-Hour Energy Profile
$hourly_labels = [];
$hourly_generation = [];
$hourly_consumption = [];
$average_hourly_consumption = $total_wh_day / 24;
$hourly_generation_factors = [];
$daily_generation_wh_target = $total_panels_w * $cc_efficiency * max($sun_hours, 0);
$sunlight_window_hours = max(1.0, min(12.0, (float)$sun_hours));
$half_window = $sunlight_window_hours / 2;
$sun_start = 12 - $half_window;
$sun_end = 12 + $half_window;

for ($h = 0; $h < 24; $h++) {
    $hour_center = $h + 0.5;
    if ($sun_hours > 0 && $hour_center >= $sun_start && $hour_center <= $sun_end) {
        $distance_from_noon = abs(12 - $hour_center);
        $factor = max(0, 1 - ($distance_from_noon / $half_window));
        $hourly_generation_factors[] = $factor;
    } else {
        $hourly_generation_factors[] = 0;
    }
}

$generation_factor_sum = array_sum($hourly_generation_factors);

for ($h = 0; $h < 24; $h++) {
    $time_label = str_pad($h, 2, '0', STR_PAD_LEFT) . ":00";
    $hourly_labels[] = $time_label;
    $hourly_consumption[] = round($average_hourly_consumption, 1);

    if ($generation_factor_sum > 0 && $daily_generation_wh_target > 0) {
        $hour_share = $hourly_generation_factors[$h] / $generation_factor_sum;
        $hourly_generation[] = round($daily_generation_wh_target * $hour_share, 1);
    } else {
        $hourly_generation[] = 0;
    }
}
$hourly_labels_json = json_encode($hourly_labels);
$hourly_gen_json = json_encode($hourly_generation);
$hourly_cons_json = json_encode($hourly_consumption);

// 4. ROI Trend (Cumulative Net Savings)
$roi_year_labels = [];
$roi_net_savings = [];
$roi_break_even = [];
for ($year = 0; $year <= 25; $year++) {
    $roi_year_labels[] = "Year {$year}";
    $roi_net_savings[] = round((-1 * $est_total_cost) + ($annual_savings * $year), 2);
    $roi_break_even[] = 0;
}
$roi_year_labels_json = json_encode($roi_year_labels);
$roi_net_savings_json = json_encode($roi_net_savings);
$roi_break_even_json = json_encode($roi_break_even);

// Original Appliances Doughnut Chart Data
$chart_labels = [];
$chart_data = [];
$chart_colors = [];
$colors = ['#3b82f6', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#06b6d4', '#ec4899'];
$color_idx = 0;

foreach ($appliances as $app) {
    if (isset($app["watts"], $app["hours"], $app["quantity"])) {
        $wh = $app["watts"] * $app["hours"] * $app["quantity"];
        if ($wh > 0) {
            $chart_labels[] = $app["name"];
            $chart_data[] = $wh;
            $chart_colors[] = $colors[$color_idx % count($colors)];
            $color_idx++;
        }
    }
}
$chart_labels_json = json_encode($chart_labels);
$chart_data_json = json_encode($chart_data);
$chart_colors_json = json_encode($chart_colors);

?>
