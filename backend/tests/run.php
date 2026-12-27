<?php
declare(strict_types=1);

// php backend/tests/run.php
require __DIR__ . '/../src/app.php';
ini_set('log_errors', '0');

$failed = 0;
function test(string $name, callable $f): void
{
    global $failed;
    try {
        $f();
        echo "ok   $name\n";
    } catch (Throwable $e) {
        $failed++;
        echo "FAIL $name: {$e->getMessage()} (line {$e->getLine()})\n";
    }
}
function same(mixed $want, mixed $got, string $what = ''): void
{
    if ($want !== $got) {
        throw new Exception("$what expected " . json_encode($want, JSON_UNESCAPED_UNICODE) . ' got ' . json_encode($got, JSON_UNESCAPED_UNICODE));
    }
}

final class Box
{
    public int $t = 1798000000;
    public array $sms = [];
    public bool $down = false;
    public PDO $db;
    public Leads $leads;

    public function __construct(int $perHour = 500)
    {
        $this->db = open_db(':memory:');
        $this->leads = new Leads($this->db, landing(), function (string $phone, string $code): void {
            if ($this->down) {
                throw new RuntimeException('ملی پیامک: اعتبار پنل کافی نیست (کد 2)');
            }
            $this->sms[] = $code;
        }, false, $perHour, fn () => $this->t);
    }
    public function first(array $o = []): array
    {
        return $this->leads->start($o + ['phone' => '09121234567', 'service' => 'implant', 'topic' => 'laminate', 'form' => 'hero-form', 'tags' => ['utm_source' => 'instagram', 'evil' => 'x'], 'ab' => ['headline' => 'problem']]);
    }
    public function details(string $token, array $o = []): array
    {
        return $this->leads->complete($o + ['token' => $token, 'name' => 'سارا احمدی', 'province' => 'قم', 'age' => '25 تا 35 سال']);
    }
    public function all(): array
    {
        return $this->db->query('SELECT * FROM leads ORDER BY rowid')->fetchAll();
    }
    public function events(): array
    {
        return $this->db->query('SELECT event FROM events ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
    }
}

test('phone formats match the page', function () {
    foreach (['09121234567', '۰۹۱۲۱۲۳۴۵۶۷', '٠٩١٢١٢٣٤٥٦٧', '+98 912 123 4567', '00989121234567', '9121234567', '+98 0912 123 4567'] as $v) {
        same('09121234567', Leads::phone($v), $v);
    }
    foreach (['', null, [], '0912123456', '091212345678', '02112345678', 'abc'] as $v) {
        same(null, Leads::phone($v));
    }
});

test('every step is saved', function () {
    $x = new Box();
    [$status, $a] = $x->first();
    same(200, $status);
    same(false, isset($a['devCode']), 'code must stay on the server');
    same(['phone_submitted', 'otp_sent'], $x->events());
    same('phone_submitted', $x->all()[0]['status']);
    same(403, $x->details($a['token'])[0]);
    same('details', $x->leads->verify(['token' => $a['token'], 'code' => fa_digits($x->sms[0])])[1]['step']);
    same('otp_verified', $x->all()[0]['status']);
    same([200, ['ok' => true, 'step' => 'done', 'leadId' => $a['leadId'], 'duplicate' => false]], $x->details($a['token']));
    same(false, $x->details($a['token'])[1]['duplicate'], 'retry after a lost reply');
    $l = $x->all();
    same(1, count($l));
    same(['completed', 'سارا احمدی', 'قم', '25 تا 35 سال', 'instagram', 'laminate', 1], [$l[0]['status'], $l[0]['name'], $l[0]['province'], $l[0]['age'], $l[0]['utm_source'], $l[0]['topic'], $l[0]['otp_sends']]);
    same(1, count(array_keys($x->events(), 'completed')));
});
function fa_digits(string $v): string
{
    return strtr($v, ['0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹']);
}

test('wrong, too many and expired codes', function () {
    $x = new Box();
    $token = $x->first()[1]['token'];
    $wrong = $x->sms[0] === '11111' ? '22222' : '11111';
    for ($i = 0; $i < 4; $i++) {
        same('code', $x->leads->verify(['token' => $token, 'code' => $wrong])[1]['error']);
    }
    same('tries', $x->leads->verify(['token' => $token, 'code' => $wrong])[1]['error']);
    same('tries', $x->leads->verify(['token' => $token, 'code' => $x->sms[0]])[1]['error']);
    same(5, $x->all()[0]['otp_wrong']);
    same('wait', $x->leads->resend(['token' => $token])[1]['error']);
    $x->t += 61;
    same(200, $x->leads->resend(['token' => $token])[0]);
    $x->t += 301;
    same('expired', $x->leads->verify(['token' => $token, 'code' => $x->sms[1]])[1]['error']);
    $x->leads->resend(['token' => $token]);
    same(200, $x->leads->verify(['token' => $token, 'code' => $x->sms[2]])[0]);
    same(410, $x->leads->verify(['token' => 'nope', 'code' => '1'])[0]);
});

test('same number again: one lead, one SMS, no second conversion', function () {
    $x = new Box();
    $a = $x->first()[1];
    $b = $x->first(['service' => 'consult'])[1];
    same($a['leadId'], $b['leadId']);
    same(1, count($x->sms));
    same('implant', $x->all()[0]['service'], 'a choice is not lost');
    $x->leads->verify(['token' => $a['token'], 'code' => $x->sms[0]]);
    $x->details($a['token']);
    $x->t += 120;
    $c = $x->first()[1];
    same('done', $x->leads->verify(['token' => $c['token'], 'code' => $x->sms[1]])[1]['step']);
    same(true, $x->details($c['token'])[1]['duplicate']);
    same('completed', $x->all()[0]['status']);
    $x->t += 90000;
    $x->first();
    same(2, count($x->all()), 'a new request on another day');
});

test('a corrected number marks the old one', function () {
    $x = new Box();
    $a = $x->first()[1];
    $b = $x->first(['phone' => '09350000000', 'previous' => $a['token']])[1];
    same(['number_changed', $b['leadId']], [$x->all()[0]['status'], $x->all()[0]['replaced_by']]);
    same('phone_submitted', $x->all()[1]['status']);
});

test('a failed SMS keeps the lead and can be retried at once', function () {
    $x = new Box();
    $x->down = true;
    same([502, ['ok' => false, 'error' => 'sms']], $x->first());
    same(['phone_submitted', 'otp_send_failed'], $x->events());
    $x->down = false;
    same(200, $x->first()[0]);
    same(1, count($x->all()));
});

test('SMS limits per phone and per hour', function () {
    $x = new Box();
    for ($i = 0; $i < 6; $i++) {
        same(200, $x->first()[0]);
        $x->t += 61;
    }
    same('sms_limit', $x->first()[1]['error']);
    $y = new Box(1);
    $y->first();
    same('sms_limit', $y->first(['phone' => '09350000000'])[1]['error']);
    same(2, count($y->all()));
});

test('bad input is refused', function () {
    $x = new Box();
    foreach ([[['phone' => '123'], 422], [['service' => 'x'], 422], [['service' => ['x']], 422], [['website' => 'spam'], 400]] as [$o, $status]) {
        same($status, $x->first($o)[0]);
    }
    same([], $x->all());
    $token = $x->first(['tags' => 'x', 'ab' => 'x', 'topic' => ['x']])[1]['token'];
    $x->leads->verify(['token' => $token, 'code' => $x->sms[0]]);
    foreach ([['name', ' '], ['name', 'a1'], ['name', '<b>x</b>'], ['name', ['x']], ['province', 'x'], ['province', null], ['age', '200']] as [$k, $v]) {
        same($k, $x->details($token, [$k => $v])[1]['error']);
    }
});

test('Jalali dates in Tehran time', function () {
    foreach (['2026-12-27 18:45' => '1405/10/06 22:15', '2025-03-20 12:00' => '1403/12/30 15:30', '2025-03-21 12:00' => '1404/01/01 15:30', '2024-03-19 20:29' => '1402/12/29 23:59', '2024-03-19 20:30' => '1403/01/01 00:00', '2026-07-23 06:00' => '1405/05/01 09:30'] as $utc => $want) {
        same($want, Report::time(strtotime("$utc UTC")), $utc);
    }
});

test('filters and exports', function () {
    $x = new Box();
    $x->first(['tags' => ['utm_campaign' => '=1+1']]);
    $a = $x->first(['phone' => '09350000000', 'service' => 'veneer'])[1];
    $x->leads->verify(['token' => $a['token'], 'code' => $x->sms[1]]);
    $x->details($a['token'], ['name' => "O'Neil <x"]) and $x->details($a['token'], ['name' => 'علی رضایی']);
    $n = fn (array $f, int $later = 0) => (int) (new Report($x->db, landing(), $f, $x->t + $later))->totals()['phone'];
    same([2, 1, 1, 1, 1, 0, 1, 1, 0, 2, 0], [$n([]), $n(['status' => 'completed']), $n(['service' => 'veneer']), $n(['province' => 'قم']), $n(['q' => '۰۹۳۵']), $n(['q' => '%']), $n(['q' => 'رضایی']), $n(['q' => '+989121234567']), $n(['range' => 'today'], 86400), $n(['range' => '7'], 86400), $n(['range' => '7'], 8 * 86400)]);

    $r = new Report($x->db, landing());
    $out = fopen('php://memory', 'w+');
    $r->csv($out);
    rewind($out);
    $csv = stream_get_contents($out);
    same(true, str_contains($csv, "\"'=1+1\""), 'formula is defused');
    same(3, substr_count($csv, "\r\n"));
    $file = tempnam(sys_get_temp_dir(), 'lp');
    $r->xlsx($file);
    $zip = new ZipArchive();
    $zip->open($file);
    $sheet = new SimpleXMLElement($zip->getFromName('xl/worksheets/sheet1.xml'));
    foreach (['[Content_Types].xml', '_rels/.rels', 'xl/workbook.xml', 'xl/_rels/workbook.xml.rels', 'xl/styles.xml'] as $part) {
        new SimpleXMLElement($zip->getFromName($part));
    }
    $zip->close();
    unlink($file);
    same([3, 'وضعیت', 'علی رضایی', '09350000000'], [count($sheet->sheetData->row), (string) $sheet->sheetData->row[0]->c[0]->is->t, (string) $sheet->sheetData->row[1]->c[8]->is->t, (string) $sheet->sheetData->row[1]->c[1]->is->t]);
});

test('Melipayamak: missing settings are named', function () {
    same(true, str_contains((string) (new Melipayamak(['username' => 'u', 'password' => 'p', 'body_id' => '']))->problem(), 'کد متن'));
    same(null, (new Melipayamak(['username' => 'u', 'password' => 'p', 'body_id' => '1']))->problem());
});

exit($failed ? 1 : 0);
