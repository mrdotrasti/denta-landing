<?php
declare(strict_types=1);

// Shared setup for api.php and panel.php.
ini_set('display_errors', '0');
ini_set('log_errors', '1');

define('BACKEND', dirname(__DIR__));
require __DIR__ . '/Leads.php';
require __DIR__ . '/Melipayamak.php';
require __DIR__ . '/Report.php';

// Demo mode exists only in PHP's local development server: no SMS, separate database, code shown in the form.
function is_demo(): bool
{
    return PHP_SAPI === 'cli-server' && getenv('LP_DEMO') === '1';
}

function config(): array
{
    static $config;
    if ($config === null) {
        $file = BACKEND . '/config.php';
        $config = array_replace_recursive(require BACKEND . '/config.example.php', is_file($file) ? require $file : []);
        if (is_demo()) {
            $config['database'] = BACKEND . '/data/preview.sqlite';
        }
    }
    return $config;
}

function landing(): array
{
    static $landing;
    return $landing ??= json_decode((string) file_get_contents(BACKEND . '/landing.json'), true, 16, JSON_THROW_ON_ERROR);
}

function open_db(string $file): PDO
{
    if (!is_dir(dirname($file))) {
        mkdir(dirname($file), 0700, true);
    }
    $db = new PDO('sqlite:' . $file, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 10,
    ]);
    if ((int) $db->query('PRAGMA user_version')->fetchColumn() < 1) {
        $db->exec(<<<'SQL'
            BEGIN IMMEDIATE;
            CREATE TABLE IF NOT EXISTS leads (
                id TEXT PRIMARY KEY, status TEXT NOT NULL, created_at INTEGER NOT NULL, updated_at INTEGER NOT NULL,
                -- step 1: phone
                phone TEXT NOT NULL, service TEXT NOT NULL, form TEXT,
                -- step 2: SMS code
                otp_sent_at INTEGER, otp_sends INTEGER NOT NULL DEFAULT 0, otp_wrong INTEGER NOT NULL DEFAULT 0, verified_at INTEGER,
                -- step 3: details
                name TEXT, province TEXT, age TEXT, completed_at INTEGER,
                replaced_by TEXT,
                -- where the visitor came from
                topic TEXT, channel TEXT, utm_source TEXT, utm_medium TEXT, utm_campaign TEXT, utm_content TEXT, utm_term TEXT,
                gclid TEXT, gbraid TEXT, wbraid TEXT, fbclid TEXT, landing_page TEXT, referrer TEXT, ab TEXT
            );
            CREATE INDEX IF NOT EXISTS leads_phone ON leads (phone, created_at);
            CREATE INDEX IF NOT EXISTS leads_created ON leads (created_at);
            CREATE TABLE IF NOT EXISTS events (id INTEGER PRIMARY KEY, lead_id TEXT NOT NULL, event TEXT NOT NULL, at INTEGER NOT NULL);
            CREATE INDEX IF NOT EXISTS events_lead ON events (lead_id);
            CREATE TABLE IF NOT EXISTS sessions (token TEXT PRIMARY KEY, lead_id TEXT NOT NULL, at INTEGER NOT NULL, verified INTEGER NOT NULL DEFAULT 0, finished INTEGER NOT NULL DEFAULT 0);
            CREATE TABLE IF NOT EXISTS codes (phone TEXT PRIMARY KEY, code TEXT, sent_at INTEGER NOT NULL, expires INTEGER NOT NULL, tries INTEGER NOT NULL DEFAULT 0);
            CREATE TABLE IF NOT EXISTS sms (id INTEGER PRIMARY KEY, phone TEXT NOT NULL, at INTEGER NOT NULL, error TEXT);
            CREATE INDEX IF NOT EXISTS sms_at ON sms (at);
            CREATE TABLE IF NOT EXISTS hits (key TEXT NOT NULL, slot INTEGER NOT NULL, n INTEGER NOT NULL, PRIMARY KEY (key, slot));
            PRAGMA user_version = 1;
            COMMIT;
            SQL);
    }
    return $db;
}

function db(): PDO
{
    static $db;
    return $db ??= open_db(config()['database']);
}

// Counts one hit and says whether the visitor is still within the limit.
function within_limit(PDO $db, string $what, int $limit, int $seconds): bool
{
    $header = config()['ip_header'];
    $ip = ($header !== '' ? trim((string) ($_SERVER[$header] ?? '')) : '') ?: (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    $key = $what . ' ' . substr($ip, 0, 64);
    $slot = intdiv(time(), $seconds);
    $db->prepare('INSERT INTO hits (key, slot, n) VALUES (?, ?, 1) ON CONFLICT (key, slot) DO UPDATE SET n = n + 1')->execute([$key, $slot]);
    $q = $db->prepare('SELECT n FROM hits WHERE key = ? AND slot = ?');
    $q->execute([$key, $slot]);
    return (int) $q->fetchColumn() <= $limit;
}
