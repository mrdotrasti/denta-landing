<?php
declare(strict_types=1);

// Results panel: one login, set in backend/config.php.
require is_file(__DIR__ . '/../backend/src/app.php') ? __DIR__ . '/../backend/src/app.php' : __DIR__ . '/../src/app.php';

const PER_PAGE = 50;
const LOGIN_LIFE = 28800; // 8 hours

function e(mixed $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE);
}
function fa(mixed $v): string
{
    return strtr((string) $v, ['0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹']);
}
function link_to(array $query): string
{
    return 'panel.php' . ($query ? '?' . http_build_query($query) : '');
}
function redirect(): never
{
    header('Location: panel.php', true, 303);
    exit;
}
function page(string $title, string $body, string $nonce): never
{
    $css = file_get_contents(BACKEND . '/src/panel.css');
    echo "<!doctype html><html lang=\"fa\" dir=\"rtl\"><head><meta charset=\"utf-8\"><meta name=\"viewport\" content=\"width=device-width,initial-scale=1\"><meta name=\"robots\" content=\"noindex\"><title>" . e($title) . "</title><style nonce=\"$nonce\">$css</style></head><body>$body</body></html>";
    exit;
}

$nonce = base64_encode(random_bytes(12));
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'none'; style-src 'nonce-$nonce'; font-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");

try {
    $https = ($_SERVER['HTTPS'] ?? 'off') !== 'off' && ($_SERVER['HTTPS'] ?? '') !== '' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    session_name('lp_panel');
    session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Strict', 'cookie_secure' => $https, 'use_strict_mode' => true, 'cache_limiter' => '']);
    $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
    $csrf = '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
    $admin = config()['admin'];
    // Changing the username or password in config.php signs everyone out.
    $stamp = hash('sha256', $admin['username'] . "\0" . $admin['password']);
    $signedIn = $admin['password'] !== '' && hash_equals($stamp, $_SESSION['login'] ?? '') && time() - ($_SESSION['at'] ?? 0) < LOGIN_LIFE;
    $validPost = $_SERVER['REQUEST_METHOD'] === 'POST' && is_string($_POST['csrf'] ?? null) && hash_equals($_SESSION['csrf'], $_POST['csrf']);

    if ($validPost && isset($_POST['logout'])) {
        $_SESSION = [];
        session_regenerate_id(true);
        redirect();
    }

    /* ---------- login ---------- */
    if (!$signedIn) {
        $error = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $user = is_string($_POST['username'] ?? null) ? $_POST['username'] : '';
            $pass = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
            if ($admin['password'] === '') {
                $error = 'هنوز رمزی در backend/config.php تنظیم نشده.';
            } elseif (!$validPost) {
                $error = 'صفحه قدیمی شده بود. دوباره وارد کن.';
            } elseif (!within_limit(db(), 'login', 10, 900)) {
                http_response_code(429);
                $error = 'تلاش زیاد. ۱۵ دقیقه دیگه دوباره امتحان کن.';
            } else {
                $hashed = password_get_info($admin['password'])['algo'] !== null;
                $passOk = $hashed ? password_verify($pass, $admin['password']) : hash_equals($admin['password'], $pass);
                if (hash_equals($admin['username'], $user) && $passOk) {
                    session_regenerate_id(true);
                    $_SESSION['login'] = $stamp;
                    $_SESSION['at'] = time();
                    redirect();
                }
                http_response_code(401);
                $error = 'نام کاربری یا رمز درست نیست.';
            }
        }
        page('ورود', '<main class="login"><h1>ورود به نتایج کمپین</h1><form method="post" action="panel.php">' . $csrf
            . '<label>نام کاربری<input name="username" autocomplete="username" dir="ltr" required autofocus></label>'
            . '<label>رمز<input name="password" type="password" autocomplete="current-password" dir="ltr" required></label>'
            . ($error ? '<p class="bad" role="alert">' . e($error) . '</p>' : '') . '<button>ورود</button></form></main>', $nonce);
    }

    /* ---------- results ---------- */
    $landing = landing();
    $filters = [];
    foreach (['range', 'status', 'service', 'province', 'q'] as $key) {
        if (is_string($_GET[$key] ?? null) && $_GET[$key] !== '') {
            $filters[$key] = $_GET[$key];
        }
    }
    $report = new Report(db(), $landing, $filters);

    $export = $_GET['export'] ?? '';
    if ($export === 'csv' || ($export === 'xlsx' && class_exists('ZipArchive'))) {
        $name = 'leads-' . str_replace(['/', ' ', ':'], ['-', '-', ''], Report::time(time())) . ".$export";
        if ($export === 'xlsx') {
            $file = tempnam(sys_get_temp_dir(), 'lp');
            $report->xlsx($file);
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Length: ' . filesize($file));
            header("Content-Disposition: attachment; filename=\"$name\"");
            readfile($file);
            unlink($file);
        } else {
            header('Content-Type: text/csv; charset=utf-8');
            header("Content-Disposition: attachment; filename=\"$name\"");
            $report->csv(fopen('php://output', 'w'));
        }
        exit;
    }

    $top = '<header><h1><a href="panel.php">نتایج کمپین</a></h1><form method="post" action="panel.php">' . $csrf . '<button name="logout" value="1" class="plain">خروج</button></form></header>';

    if (is_string($_GET['lead'] ?? null)) {
        $lead = $report->lead($_GET['lead']);
        if (!$lead) {
            http_response_code(404);
            page('پیدا نشد', $top . '<main><p>این مورد پیدا نشد.</p></main>', $nonce);
        }
        $html = '<main class="detail"><p><a href="' . e(link_to($filters)) . '">بازگشت به لیست</a></p><h2>' . e($lead['name'] ?: fa($lead['phone'])) . '</h2><div class="cards">';
        foreach (Report::GROUPS as $group => $columns) {
            $html .= '<section><h3>' . e($group) . '</h3><dl>';
            foreach ($columns as $c) {
                $v = $report->value($lead, $c);
                $html .= '<div><dt>' . e($c[1]) . '</dt><dd><bdi>' . e($v === '' ? '—' : (in_array($c[2], ['time', 'number'], true) || in_array($c[0], ['phone', 'age'], true) ? fa($v) : $v)) . '</bdi></dd></div>';
            }
            $html .= '</dl></section>';
        }
        $html .= '<section><h3>همه اتفاق‌ها</h3><ol>';
        foreach ($report->events($lead['id']) as $event) {
            $html .= '<li>' . e(Report::EVENTS[$event['event']] ?? $event['event']) . ' <bdi>' . fa(Report::time((int) $event['at'])) . '</bdi></li>';
        }
        page('جزئیات', $top . $html . '</ol></section></div></main>', $nonce);
    }

    $totals = $report->totals();
    $pages = max(1, (int) ceil($totals['phone'] / PER_PAGE));
    $at = min($pages, max(1, (int) (is_string($_GET['page'] ?? null) ? $_GET['page'] : 1)));

    $warn = '';
    $sms = new Melipayamak(config()['melipayamak']);
    if (is_demo()) {
        $warn = 'حالت پیش‌نمایش: این‌ها داده آزمایشی‌اند و پیامکی فرستاده نمی‌شود.';
    } elseif ($problem = $sms->problem()) {
        $warn = $problem . '. تا آن موقع کدی برای کسی فرستاده نمی‌شود.';
    } elseif (($last = db()->query('SELECT error, at FROM sms ORDER BY id DESC LIMIT 1')->fetch()) && $last['error']) {
        $warn = 'آخرین پیامک فرستاده نشد: ' . $last['error'] . ' (' . fa(Report::time((int) $last['at'])) . ')';
    }

    $select = static function (string $name, string $label, array $options) use ($filters): string {
        $html = "<label>$label<select name=\"$name\">";
        foreach ($options as $value => $text) {
            $html .= '<option value="' . e($value) . '"' . ((string) $value === ($filters[$name] ?? '') ? ' selected' : '') . '>' . e($text) . '</option>';
        }
        return $html . '</select></label>';
    };
    $services = ['consult' => 'انتخاب نکرده'] + array_intersect_key($landing['names'], array_flip($landing['services']));
    $percent = static fn (int $n): string => $totals['phone'] ? fa(round($n / $totals['phone'] * 100)) . '٪' : '';

    $html = $top . '<main>' . ($warn ? '<p class="warn">' . e($warn) . '</p>' : '')
        . '<ul class="totals"><li><b>' . fa($totals['phone']) . '</b>شماره ثبت شده</li><li><b>' . fa($totals['verified']) . '</b>تأیید شده با کد <i>' . $percent((int) $totals['verified']) . '</i></li><li><b>' . fa($totals['completed']) . '</b>فرم کامل <i>' . $percent((int) $totals['completed']) . '</i></li></ul>'
        . '<form class="filters" action="panel.php">' . $select('range', 'زمان', Report::RANGES) . $select('status', 'وضعیت', ['' => 'همه'] + Report::STATUS)
        . $select('service', 'درمان', ['' => 'همه'] + $services) . $select('province', 'استان', ['' => 'همه'] + array_combine($landing['provinces'], $landing['provinces']))
        . '<label>شماره یا نام<input name="q" type="search" value="' . e($filters['q'] ?? '') . '"></label><button>نمایش</button>' . ($filters ? '<a href="panel.php">پاک کردن فیلترها</a>' : '') . '</form>'
        . '<p class="export">خروجی همین لیست: ' . (class_exists('ZipArchive') ? '<a href="' . e(link_to($filters + ['export' => 'xlsx'])) . '">اکسل</a> ' : '') . '<a href="' . e(link_to($filters + ['export' => 'csv'])) . '">CSV</a></p>';

    if (!$totals['phone']) {
        page('نتایج کمپین', $html . '<p class="empty">' . ($filters ? 'با این فیلترها موردی نیست.' : 'هنوز کسی فرم رو پر نکرده.') . '</p></main>', $nonce);
    }

    $columns = Report::columns(false);
    $html .= '<div class="scroll" tabindex="0" role="region" aria-label="جدول نتایج"><table><thead><tr>';
    foreach (Report::GROUPS as $group => $list) {
        $html .= '<th scope="colgroup" colspan="' . count(array_filter($list, static fn ($c) => empty($c[3]))) . '">' . e($group) . '</th>';
    }
    $html .= '</tr><tr>' . implode('', array_map(static fn ($c) => '<th scope="col">' . e($c[1]) . '</th>', $columns)) . '</tr></thead><tbody>';
    foreach ($report->rows(PER_PAGE, ($at - 1) * PER_PAGE) as $lead) {
        $html .= '<tr>';
        foreach ($columns as $c) {
            $v = $report->value($lead, $c);
            $html .= '<td>' . match (true) {
                $c[0] === 'status' => '<a class="tag ' . e($lead['status']) . '" href="' . e(link_to($filters + ['lead' => $lead['id']])) . '">' . e($v) . '</a>',
                $v === '' => '<span class="none">—</span>',
                $c[0] === 'phone' => '<a href="tel:' . e($v) . '"><bdi dir="ltr">' . fa($v) . '</bdi></a>',
                in_array($c[2], ['time', 'number'], true) || $c[0] === 'age' => '<bdi>' . fa($v) . '</bdi>',
                default => '<bdi>' . e($v) . '</bdi>',
            } . '</td>';
        }
        $html .= '</tr>';
    }
    $html .= '</tbody></table></div>';
    if ($pages > 1) {
        $html .= '<nav class="pages">' . ($at > 1 ? '<a href="' . e(link_to($filters + ['page' => $at - 1])) . '">جدیدتر</a>' : '') . '<span>صفحه ' . fa($at) . ' از ' . fa($pages) . '</span>'
            . ($at < $pages ? '<a href="' . e(link_to($filters + ['page' => $at + 1])) . '">قدیمی‌تر</a>' : '') . '</nav>';
    }
    page('نتایج کمپین', $html . '</main>', $nonce);
} catch (Throwable $e) {
    error_log('Panel: ' . $e->getMessage() . ' at ' . basename($e->getFile()) . ':' . $e->getLine());
    http_response_code(500);
    echo 'خطایی پیش آمد. جزئیات در error log سرور ثبت شد.';
}
