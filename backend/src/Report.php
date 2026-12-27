<?php
declare(strict_types=1);

// Reads leads for the panel's table and the export files.
final class Report
{
    public const STATUS = ['phone_submitted' => 'فقط شماره', 'otp_verified' => 'شماره تأیید شده', 'completed' => 'کامل', 'number_changed' => 'شماره عوض شده'];
    public const RANGES = ['' => 'همه زمان‌ها', 'today' => 'امروز', '7' => '۷ روز اخیر', '30' => '۳۰ روز اخیر'];
    public const EVENTS = [
        'phone_submitted' => 'شماره ثبت شد', 'phone_resubmitted' => 'شماره دوباره ثبت شد', 'otp_sent' => 'کد پیامک شد', 'otp_send_failed' => 'ارسال کد ناموفق بود',
        'otp_limited' => 'کد فرستاده نشد: سقف ارسال', 'otp_wrong' => 'کد اشتباه وارد شد', 'otp_verified' => 'شماره تأیید شد', 'completed' => 'فرم کامل شد', 'number_changed' => 'شماره را عوض کرد',
    ];
    private const TEHRAN = 12600; // UTC+3:30, no daylight saving since 2022

    /** Steps, and the columns filled in by each. [key, heading, type, only in export] */
    public const GROUPS = [
        'وضعیت' => [['status', 'وضعیت', 'status']],
        'مرحله ۱: شماره' => [['phone', 'موبایل', 'text'], ['service', 'درمان', 'name'], ['created_at', 'زمان ثبت شماره', 'time']],
        'مرحله ۲: کد پیامکی' => [['otp_sent_at', 'زمان ارسال کد', 'time'], ['otp_sends', 'تعداد ارسال', 'number'], ['otp_wrong', 'کد اشتباه', 'number'], ['verified_at', 'زمان تأیید', 'time']],
        'مرحله ۳: مشخصات' => [['name', 'نام و نام خانوادگی', 'text'], ['province', 'استان', 'text'], ['age', 'سن', 'text'], ['completed_at', 'زمان تکمیل', 'time']],
        'تبلیغ' => [
            ['utm_source', 'منبع', 'text'], ['utm_campaign', 'کمپین', 'text'], ['topic', 'درمان تبلیغ', 'name'],
            ['utm_medium', 'رسانه', 'text', true], ['utm_content', 'محتوا', 'text', true], ['utm_term', 'کلمه کلیدی', 'text', true], ['form', 'کدام فرم', 'text', true],
            ['landing_page', 'لینک ورود', 'text', true], ['referrer', 'صفحه قبلی', 'text', true], ['gclid', 'gclid', 'text', true], ['gbraid', 'gbraid', 'text', true], ['wbraid', 'wbraid', 'text', true],
            ['fbclid', 'fbclid', 'text', true], ['ab', 'تست A/B', 'text', true], ['updated_at', 'آخرین تغییر', 'time', true], ['id', 'شناسه', 'text', true],
        ],
    ];

    private string $where = '1 = 1';
    private array $args = [];

    public function __construct(private PDO $db, private array $landing, array $filters = [], ?int $now = null)
    {
        $now ??= time();
        $f = array_map(static fn ($v) => is_string($v) ? trim($v) : '', $filters);
        if (isset(self::STATUS[$f['status'] ?? ''])) {
            $this->and('status = ?', $f['status']);
        }
        if (($f['service'] ?? '') !== '') {
            $this->and('service = ?', $f['service']);
        }
        if (($f['province'] ?? '') !== '') {
            $this->and('province = ?', $f['province']);
        }
        if (($f['range'] ?? '') === 'today') {
            $this->and('created_at >= ?', intdiv($now + self::TEHRAN, 86400) * 86400 - self::TEHRAN);
        } elseif (in_array($f['range'] ?? '', ['7', '30'], true)) {
            $this->and('created_at >= ?', $now - (int) $f['range'] * 86400);
        }
        if (($f['q'] ?? '') !== '') {
            $like = '%' . addcslashes(Leads::phone($f['q']) ?? Leads::latinDigits($f['q']), '%_\\') . '%';
            $this->and("(phone LIKE ? ESCAPE '\\' OR name LIKE ? ESCAPE '\\')", $like, $like);
        }
    }

    private function and(string $sql, mixed ...$args): void
    {
        $this->where .= " AND $sql";
        array_push($this->args, ...$args);
    }

    /** How many reached each step. */
    public function totals(): array
    {
        $q = $this->db->prepare("SELECT COUNT(*) AS phone, COUNT(verified_at) AS verified, COUNT(completed_at) AS completed FROM leads WHERE $this->where");
        $q->execute($this->args);
        return $q->fetch();
    }

    public function rows(int $limit = -1, int $offset = 0): iterable
    {
        $q = $this->db->prepare("SELECT * FROM leads WHERE $this->where ORDER BY created_at DESC, rowid DESC LIMIT $limit OFFSET $offset");
        $q->execute($this->args);
        return $q;
    }

    public function lead(string $id): ?array
    {
        $q = $this->db->prepare('SELECT * FROM leads WHERE id = ?');
        $q->execute([$id]);
        return $q->fetch() ?: null;
    }

    public function events(string $id): array
    {
        $q = $this->db->prepare('SELECT event, at FROM events WHERE lead_id = ? ORDER BY id');
        $q->execute([$id]);
        return $q->fetchAll();
    }

    public static function columns(bool $export): array
    {
        return array_values(array_filter(array_merge(...array_values(self::GROUPS)), static fn ($c) => $export || empty($c[3])));
    }

    public function value(array $lead, array $column): string
    {
        [$key, , $type] = $column;
        $v = $lead[$key];
        if ($v === null || $v === '') {
            return '';
        }
        return match ($type) {
            'time' => self::time((int) $v),
            'status' => self::STATUS[$v] ?? $v,
            'name' => $this->landing['names'][$v] ?? $v,
            default => (string) $v,
        };
    }

    /** Jalali date and Tehran time, for example 1405/10/06 22:15 */
    public static function time(int $at): string
    {
        $at += self::TEHRAN;
        [$gy, $gm, $gd] = array_map('intval', explode('-', gmdate('Y-n-j', $at)));
        $gy2 = $gm > 2 ? $gy + 1 : $gy;
        $days = 355666 + 365 * $gy + intdiv($gy2 + 3, 4) - intdiv($gy2 + 99, 100) + intdiv($gy2 + 399, 400) + $gd + [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334][$gm - 1];
        $jy = -1595 + 33 * intdiv($days, 12053);
        $days %= 12053;
        $jy += 4 * intdiv($days, 1461);
        $days %= 1461;
        if ($days > 365) {
            $jy += intdiv($days - 1, 365);
            $days = ($days - 1) % 365;
        }
        [$jm, $jd] = $days < 186 ? [1 + intdiv($days, 31), 1 + $days % 31] : [7 + intdiv($days - 186, 30), 1 + ($days - 186) % 30];
        return sprintf('%04d/%02d/%02d %s', $jy, $jm, $jd, gmdate('H:i', $at));
    }

    /** @param resource $out */
    public function csv($out): void
    {
        $columns = self::columns(true);
        fwrite($out, "\u{FEFF}"); // lets Excel read Persian text
        $line = static function (array $cells) use ($out): void {
            // A leading = + - @ would run as a formula in Excel.
            fwrite($out, implode(',', array_map(static fn ($c) => '"' . str_replace('"', '""', preg_replace('/^[=+\-@\t\r]/', "'$0", $c)) . '"', $cells)) . "\r\n");
        };
        $line(array_column($columns, 1));
        foreach ($this->rows() as $lead) {
            $line(array_map(fn ($c) => $this->value($lead, $c), $columns));
        }
    }

    /** Writes an Excel file. Text cells stay text, so phone numbers keep their leading zero. */
    public function xlsx(string $file): void
    {
        $columns = self::columns(true);
        $sheet = tempnam(sys_get_temp_dir(), 'lp');
        $out = fopen($sheet, 'w');
        $cell = static function (string $v, bool $number = false, int $style = 0): string {
            if ($number && $v !== '') {
                return "<c><v>$v</v></c>";
            }
            $v = htmlspecialchars(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $v), ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE);
            return "<c t=\"inlineStr\" s=\"$style\"><is><t xml:space=\"preserve\">$v</t></is></c>";
        };
        fwrite($out, '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetViews><sheetView rightToLeft="1" workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><cols><col min="1" max="' . count($columns) . '" width="18" customWidth="1"/></cols><sheetData>');
        fwrite($out, '<row>' . implode('', array_map(static fn ($c) => $cell($c[1], false, 1), $columns)) . '</row>');
        foreach ($this->rows() as $lead) {
            fwrite($out, '<row>' . implode('', array_map(fn ($c) => $cell($this->value($lead, $c), $c[2] === 'number'), $columns)) . '</row>');
        }
        fwrite($out, '</sheetData></worksheet>');
        fclose($out);

        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $types = 'application/vnd.openxmlformats-officedocument.spreadsheetml';
        $rel = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $main = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
        $zip = new ZipArchive();
        if ($zip->open($file, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Could not create the Excel file');
        }
        $zip->addFromString('[Content_Types].xml', "$xml<Types xmlns=\"http://schemas.openxmlformats.org/package/2006/content-types\"><Default Extension=\"rels\" ContentType=\"application/vnd.openxmlformats-package.relationships+xml\"/><Default Extension=\"xml\" ContentType=\"application/xml\"/><Override PartName=\"/xl/workbook.xml\" ContentType=\"$types.sheet.main+xml\"/><Override PartName=\"/xl/worksheets/sheet1.xml\" ContentType=\"$types.worksheet+xml\"/><Override PartName=\"/xl/styles.xml\" ContentType=\"$types.styles+xml\"/></Types>");
        $zip->addFromString('_rels/.rels', "$xml<Relationships xmlns=\"http://schemas.openxmlformats.org/package/2006/relationships\"><Relationship Id=\"rId1\" Type=\"$rel/officeDocument\" Target=\"xl/workbook.xml\"/></Relationships>");
        $zip->addFromString('xl/workbook.xml', "$xml<workbook xmlns=\"$main\" xmlns:r=\"$rel\"><sheets><sheet name=\"leads\" sheetId=\"1\" r:id=\"rId1\"/></sheets></workbook>");
        $zip->addFromString('xl/_rels/workbook.xml.rels', "$xml<Relationships xmlns=\"http://schemas.openxmlformats.org/package/2006/relationships\"><Relationship Id=\"rId1\" Type=\"$rel/worksheet\" Target=\"worksheets/sheet1.xml\"/><Relationship Id=\"rId2\" Type=\"$rel/styles\" Target=\"styles.xml\"/></Relationships>");
        $zip->addFromString('xl/styles.xml', "$xml<styleSheet xmlns=\"$main\"><fonts count=\"2\"><font><sz val=\"11\"/><name val=\"Tahoma\"/></font><font><b/><sz val=\"11\"/><name val=\"Tahoma\"/></font></fonts><fills count=\"2\"><fill><patternFill patternType=\"none\"/></fill><fill><patternFill patternType=\"gray125\"/></fill></fills><borders count=\"1\"><border/></borders><cellStyleXfs count=\"1\"><xf/></cellStyleXfs><cellXfs count=\"2\"><xf fontId=\"0\"/><xf fontId=\"1\" applyFont=\"1\"/></cellXfs><cellStyles count=\"1\"><cellStyle name=\"Normal\" xfId=\"0\" builtinId=\"0\"/></cellStyles></styleSheet>");
        $zip->addFile($sheet, 'xl/worksheets/sheet1.xml');
        $ok = $zip->close();
        unlink($sheet);
        if (!$ok) {
            throw new RuntimeException('Could not write the Excel file');
        }
    }
}
