<?php
declare(strict_types=1);

// The form's steps. Each one is saved before the form moves on, so a visitor who stops halfway is still a lead.
// Every public method returns [HTTP status, response body].
final class Leads
{
    private const TAGS = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'gclid', 'gbraid', 'wbraid', 'fbclid'];
    private const DAY = 86400;
    private const CODE_LIFE = 300;
    private const RESEND_WAIT = 60;
    private const SESSION_LIFE = 7200;
    private const MAX_TRIES = 5;
    private const MAX_SENDS_PER_DAY = 6;

    /** @var callable(string, string): void */
    private $send;
    /** @var callable(): int */
    private $clock;

    public function __construct(private PDO $db, private array $landing, callable $send, private bool $showCode = false, private int $maxSmsPerHour = 500, ?callable $clock = null)
    {
        $this->send = $send;
        $this->clock = $clock ?? 'time';
    }

    /** Step 1: save the phone number, then send the code. */
    public function start(array $b): array
    {
        if (!empty($b['website'])) { // honeypot
            return self::fail(400, 'rejected');
        }
        $phone = self::phone($b['phone'] ?? null);
        $service = self::cut($b['service'] ?? null, 20);
        if ($phone === null) {
            return self::fail(422, 'phone');
        }
        if ($service !== 'consult' && !in_array($service, $this->landing['services'], true)) {
            return self::fail(422, 'service');
        }

        [$lead, $issue] = $this->tx(function () use ($b, $phone, $service) {
            $now = $this->now();
            $this->cleanUp($now);
            $lead = $this->row('SELECT * FROM leads WHERE phone = ? AND created_at > ? AND replaced_by IS NULL ORDER BY created_at DESC, rowid DESC', [$phone, $now - self::DAY]);
            if ($lead) {
                $this->update($lead['id'], 'phone_resubmitted', $service === 'consult' ? [] : ['service' => $service]);
            } else {
                $lead = ['id' => bin2hex(random_bytes(8)), 'status' => 'phone_submitted', 'created_at' => $now, 'updated_at' => $now, 'phone' => $phone, 'service' => $service];
                $extra = ['form' => self::cut($b['form'] ?? null, 30), 'topic' => self::cut($b['topic'] ?? null, 20), 'channel' => self::cut($b['channel'] ?? null, 20),
                    'landing_page' => self::cut($b['landing_page'] ?? null, 1000), 'referrer' => self::cut($b['referrer'] ?? null, 500)];
                foreach (self::TAGS as $tag) {
                    $extra[$tag] = self::cut(is_array($b['tags'] ?? null) ? $b['tags'][$tag] ?? null : null, 200);
                }
                $ab = [];
                foreach (['headline', 'cta', 'form', 'messaging'] as $test) {
                    $ab[$test] = self::cut(is_array($b['ab'] ?? null) ? $b['ab'][$test] ?? null : null, 30);
                }
                $extra['ab'] = array_filter($ab) ? json_encode(array_filter($ab), JSON_UNESCAPED_UNICODE) : '';
                $all = $lead + array_map(fn ($v) => $v === '' ? null : $v, $extra);
                $this->run('INSERT INTO leads (' . implode(', ', array_keys($all)) . ') VALUES (' . implode(', ', array_fill(0, count($all), '?')) . ')', array_values($all));
                $this->event($lead['id'], 'phone_submitted');
            }
            // The visitor went back and fixed a wrong number: mark the old one so nobody calls it.
            $previous = $this->session($b['previous'] ?? null);
            if ($previous && $previous['lead_id'] !== $lead['id']) {
                $old = $this->row('SELECT * FROM leads WHERE id = ?', [$previous['lead_id']]);
                if ($old && !$old['verified_at']) {
                    $this->update($old['id'], 'number_changed', ['status' => 'number_changed', 'replaced_by' => $lead['id']]);
                }
            }
            return [$lead, $this->reserveCode($lead)];
        });

        $result = $this->deliver($lead, $issue);
        if (isset($result['error'])) {
            return $result['error'];
        }
        $token = bin2hex(random_bytes(24));
        $this->run('INSERT INTO sessions (token, lead_id, at) VALUES (?, ?, ?)', [hash('sha256', $token), $lead['id'], $this->now()]);
        return [200, ['ok' => true, 'step' => 'otp', 'token' => $token, 'leadId' => $lead['id']] + $result];
    }

    public function resend(array $b): array
    {
        $lead = $this->leadOf($this->session($b['token'] ?? null));
        if (!$lead) {
            return self::fail(410, 'session');
        }
        $issue = $this->tx(fn () => $this->reserveCode($lead));
        if (isset($issue['wait'])) {
            return self::fail(429, 'wait', ['resendIn' => $issue['wait']]);
        }
        $result = $this->deliver($lead, $issue);
        return $result['error'] ?? [200, ['ok' => true] + $result];
    }

    /** Step 2 */
    public function verify(array $b): array
    {
        return $this->tx(function () use ($b) {
            $session = $this->session($b['token'] ?? null);
            $lead = $this->leadOf($session);
            if (!$lead) {
                return self::fail(410, 'session');
            }
            if (!$session['verified']) {
                $c = $this->row('SELECT * FROM codes WHERE phone = ?', [$lead['phone']]);
                if (!$c || $c['code'] === null || $this->now() > $c['expires']) {
                    return self::fail(422, 'expired');
                }
                if ($c['tries'] >= self::MAX_TRIES) {
                    return self::fail(422, 'tries');
                }
                $this->run('UPDATE codes SET tries = tries + 1 WHERE phone = ?', [$lead['phone']]);
                $code = preg_replace('/\D/', '', self::latinDigits(self::cut($b['code'] ?? null, 20)));
                if (!hash_equals($c['code'], $code)) {
                    $this->update($lead['id'], 'otp_wrong', ['otp_wrong' => $lead['otp_wrong'] + 1]);
                    return self::fail(422, $c['tries'] + 1 >= self::MAX_TRIES ? 'tries' : 'code');
                }
                $this->update($lead['id'], 'otp_verified', ['verified_at' => $lead['verified_at'] ?? $this->now(), 'status' => $lead['completed_at'] ? 'completed' : 'otp_verified']);
                $this->run('UPDATE codes SET code = NULL WHERE phone = ?', [$lead['phone']]);
                $this->run('UPDATE sessions SET verified = 1 WHERE token = ?', [$session['token']]);
            }
            return [200, ['ok' => true, 'step' => $lead['completed_at'] ? 'done' : 'details', 'leadId' => $lead['id']]];
        });
    }

    /** Step 3 */
    public function complete(array $b): array
    {
        return $this->tx(function () use ($b) {
            $session = $this->session($b['token'] ?? null);
            $lead = $this->leadOf($session);
            if (!$lead) {
                return self::fail(410, 'session');
            }
            if (!$session['verified']) {
                return self::fail(403, 'unverified');
            }
            $name = trim(preg_replace('/\s+/u', ' ', self::cut($b['name'] ?? null, 60)));
            if (!preg_match('/^[\p{L}\p{M}\x{200c} .\'-]+$/u', $name) || preg_match_all('/\p{L}/u', $name) < 2) {
                return self::fail(422, 'name');
            }
            foreach (['province' => 'provinces', 'age' => 'ages'] as $field => $list) {
                if (!in_array($b[$field] ?? null, $this->landing[$list], true)) {
                    return self::fail(422, $field);
                }
            }
            // A double click or a retry after a lost reply gets the same answer, and one record.
            if (!$lead['completed_at']) {
                $this->update($lead['id'], 'completed', ['name' => $name, 'province' => $b['province'], 'age' => $b['age'], 'completed_at' => $this->now(), 'status' => 'completed']);
                $this->run('UPDATE sessions SET finished = 1 WHERE token = ?', [$session['token']]);
                $session['finished'] = 1;
            }
            return [200, ['ok' => true, 'step' => 'done', 'leadId' => $lead['id'], 'duplicate' => !$session['finished']]];
        });
    }

    // One live code per phone. Runs inside a transaction, so two clicks can't send two SMS.
    private function reserveCode(array $lead): array
    {
        $now = $this->now();
        $c = $this->row('SELECT * FROM codes WHERE phone = ?', [$lead['phone']]);
        if ($c && $c['code'] !== null && $c['sent_at'] + self::RESEND_WAIT > $now) {
            return ['wait' => $c['sent_at'] + self::RESEND_WAIT - $now, 'code' => $c['code']];
        }
        $today = $this->row('SELECT COUNT(*) AS n FROM sms WHERE phone = ? AND at > ?', [$lead['phone'], $now - self::DAY])['n'];
        $hour = $this->row('SELECT COUNT(*) AS n FROM sms WHERE at > ?', [$now - 3600])['n'];
        if ($hour >= $this->maxSmsPerHour) {
            error_log('Lead form: hourly SMS limit reached (max_sms_per_hour); no codes are being sent');
        }
        if ($today >= self::MAX_SENDS_PER_DAY || $hour >= $this->maxSmsPerHour) {
            $this->update($lead['id'], 'otp_limited');
            return ['limited' => true];
        }
        $code = (string) random_int(10000, 99999);
        $this->run('INSERT OR REPLACE INTO codes (phone, code, sent_at, expires, tries) VALUES (?, ?, ?, ?, 0)', [$lead['phone'], $code, $now, $now + self::CODE_LIFE]);
        $this->run('INSERT INTO sms (phone, at) VALUES (?, ?)', [$lead['phone'], $now]);
        return ['new' => $code, 'code' => $code, 'sms' => (int) $this->db->lastInsertId()];
    }

    // The slow network call happens outside the transaction, so other visitors are not held up.
    private function deliver(array $lead, array $issue): array
    {
        if (isset($issue['limited'])) {
            return ['error' => self::fail(429, 'sms_limit')];
        }
        if (isset($issue['new'])) {
            try {
                ($this->send)($lead['phone'], $issue['new']);
            } catch (Throwable $e) {
                error_log('Lead form: ' . $e->getMessage());
                $this->tx(function () use ($lead, $issue, $e) {
                    $this->run('UPDATE codes SET code = NULL, sent_at = 0 WHERE phone = ? AND code = ?', [$lead['phone'], $issue['new']]);
                    $this->run('UPDATE sms SET error = ? WHERE id = ?', [self::cut($e->getMessage(), 200), $issue['sms']]);
                    $this->update($lead['id'], 'otp_send_failed');
                });
                return ['error' => self::fail(502, 'sms')];
            }
            $this->tx(function () use ($lead) {
                $this->update($lead['id'], 'otp_sent', ['otp_sent_at' => $this->now()]);
                $this->run('UPDATE leads SET otp_sends = otp_sends + 1 WHERE id = ?', [$lead['id']]);
            });
        }
        return ['resendIn' => $issue['wait'] ?? self::RESEND_WAIT] + ($this->showCode ? ['devCode' => $issue['code']] : []);
    }

    private function session(mixed $token): ?array
    {
        return is_string($token) && $token !== '' ? $this->row('SELECT * FROM sessions WHERE token = ? AND at > ?', [hash('sha256', $token), $this->now() - self::SESSION_LIFE]) : null;
    }

    private function leadOf(?array $session): ?array
    {
        return $session ? $this->row('SELECT * FROM leads WHERE id = ?', [$session['lead_id']]) : null;
    }

    /** Column names here are always literals from this file, never visitor input. */
    private function update(string $id, string $event, array $set = []): void
    {
        $set['updated_at'] = $this->now();
        $this->run('UPDATE leads SET ' . implode(', ', array_map(fn ($k) => "$k = ?", array_keys($set))) . ' WHERE id = ?', [...array_values($set), $id]);
        $this->event($id, $event);
    }

    private function event(string $id, string $event): void
    {
        $this->run('INSERT INTO events (lead_id, event, at) VALUES (?, ?, ?)', [$id, $event, $this->now()]);
    }

    // Leads and their events are kept; only short-lived helper rows are removed.
    private function cleanUp(int $now): void
    {
        $this->run('DELETE FROM sessions WHERE at < ?', [$now - self::DAY]);
        $this->run('DELETE FROM codes WHERE expires < ?', [$now - self::DAY]);
        $this->run('DELETE FROM hits WHERE slot < ? AND key NOT LIKE ?', [intdiv($now, 600) - 144, 'login %']);
        $this->run('DELETE FROM hits WHERE slot < ? AND key LIKE ?', [intdiv($now, 900) - 96, 'login %']);
        $this->run('DELETE FROM sms WHERE at < ?', [$now - 30 * self::DAY]);
    }

    private function tx(callable $work): mixed
    {
        $this->db->exec('BEGIN IMMEDIATE');
        try {
            $result = $work();
            $this->db->exec('COMMIT');
            return $result;
        } catch (Throwable $e) {
            try {
                $this->db->exec('ROLLBACK');
            } catch (Throwable) { // already rolled back
            }
            throw $e;
        }
    }

    private function run(string $sql, array $args): PDOStatement
    {
        $q = $this->db->prepare($sql);
        $q->execute($args);
        return $q;
    }

    private function row(string $sql, array $args): ?array
    {
        $q = $this->run($sql, $args);
        $row = $q->fetch() ?: null;
        $q->closeCursor();
        return $row;
    }

    private function now(): int
    {
        return ($this->clock)();
    }

    private static function fail(int $status, string $error, array $extra = []): array
    {
        return [$status, ['ok' => false, 'error' => $error] + $extra];
    }

    private static function cut(mixed $v, int $n): string
    {
        return is_string($v) && preg_match("/^.{0,$n}/us", $v, $m) ? $m[0] : '';
    }

    public static function latinDigits(string $v): string
    {
        return strtr($v, array_combine(preg_split('//u', '۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩', -1, PREG_SPLIT_NO_EMPTY), str_split('01234567890123456789')));
    }

    /** Same rules as src/lib/phone.mjs. Returns 09xxxxxxxxx or null. */
    public static function phone(mixed $v): ?string
    {
        $digits = preg_replace('/\D/', '', self::latinDigits(self::cut($v, 40)));
        return preg_match('/^(?:0098|98)?0?(9\d{9})$/', $digits, $m) ? '0' . $m[1] : null;
    }
}
