<?php
declare(strict_types=1);

// Pattern send. Docs: https://www.melipayamak.com/api/sendbybasenumber2/
final class Melipayamak
{
    private const ERRORS = [
        '-111' => 'IP سرور شما مجاز نیست', '-110' => 'به جای رمز باید ApiKey وارد شود', '-109' => 'IP سرور باید در پنل مجاز شود', '-108' => 'IP سرور به خاطر تلاش ناموفق مسدود شده',
        '-10' => 'در متغیرها لینک وجود دارد', '-7' => 'خطا در شماره فرستنده', '-6' => 'خطای داخلی ملی پیامک', '-5' => 'متغیرها با متن الگو همخوانی ندارند',
        '-4' => 'کد متن اشتباه است یا تأیید نشده', '-3' => 'خط ارسالی تعریف نشده', '-2' => 'فقط یک شماره در هر ارسال', '-1' => 'دسترسی وب‌سرویس غیرفعال است',
        '0' => 'نام کاربری یا رمز اشتباه است', '2' => 'اعتبار پنل کافی نیست', '6' => 'سامانه در حال به‌روزرسانی است', '7' => 'متن کلمه فیلترشده دارد',
        '10' => 'کاربر فعال نیست', '11' => 'ارسال نشد', '12' => 'مدارک کاربر کامل نیست', '16' => 'گیرنده‌ای پیدا نشد', '17' => 'متن خالی است',
        '18' => 'شماره گیرنده نامعتبر است', '19' => 'از سقف ارسال ساعتی عبور شده', '35' => 'گیرنده در لیست سیاه مخابرات است',
    ];

    public function __construct(private array $config)
    {
    }

    /** What is missing before SMS can be sent, or null when ready. */
    public function problem(): ?string
    {
        foreach (['username' => 'نام کاربری', 'password' => 'رمز یا ApiKey', 'body_id' => 'کد متن الگو'] as $key => $label) {
            if ((string) $this->config[$key] === '') {
                return "ملی پیامک تنظیم نشده: $label خالی است";
            }
        }
        return function_exists('curl_init') ? null : 'افزونه curl در PHP فعال نیست';
    }

    /** Throws with a readable reason. Messages never contain the phone, the code or the password. */
    public function send(string $phone, string $code): void
    {
        if ($problem = $this->problem()) {
            throw new RuntimeException($problem);
        }
        $curl = curl_init($this->config['url']);
        curl_setopt_array($curl, [
            CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 12,
            // Several variables would be joined with ";". This pattern has one.
            CURLOPT_POSTFIELDS => http_build_query([
                'username' => $this->config['username'], 'password' => $this->config['password'],
                'text' => $code, 'to' => $phone, 'bodyId' => (string) $this->config['body_id'],
            ], '', '&'),
        ]);
        $raw = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        if ($raw === false) {
            throw new RuntimeException('ارتباط با ملی پیامک برقرار نشد (curl ' . curl_errno($curl) . ')');
        }
        $result = self::result((string) $raw);
        // Their docs: only a tracking number of more than 15 digits means the SMS was accepted.
        if ($status !== 200 || !preg_match('/^\d{16,}$/', $result)) {
            // 108-110 are printed in the docs with the minus sign after the number.
            $key = in_array($result, ['108', '109', '110', '111'], true) ? "-$result" : $result;
            $reason = self::ERRORS[$key] ?? 'پاسخ ناشناخته';
            throw new RuntimeException("ملی پیامک: $reason (کد " . (preg_match('/^-?\d{1,6}$/', $result) ? $result : "HTTP $status") . ')');
        }
    }

    /** The answer is a bare value or an object with it in "Value". Big ids must not become floats. */
    private static function result(string $raw): string
    {
        $data = json_decode($raw, true, 8, JSON_BIGINT_AS_STRING);
        $value = is_array($data) ? ($data['Value'] ?? $data['value'] ?? '') : ($data ?? strip_tags($raw));
        $value = is_scalar($value) ? trim((string) $value) : '';
        // An error may leave Value empty and put the code in RetStatus.
        return $value === '' && is_array($data) && is_scalar($data['RetStatus'] ?? null) ? (string) $data['RetStatus'] : $value;
    }
}
