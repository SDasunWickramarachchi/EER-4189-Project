<?php

namespace App\Services;

/**
 * All the chatbot rules in one plain PHP class (no database, no Laravel), so they can be
 * tested on their own. Controllers only load/save data and call these functions.
 */
final class ChatbotLogic
{
    public const TONES = ['luxury_warm', 'formal_editorial', 'playful_creative', 'concise_direct'];

    /** Order matters: a conversation only ever moves UP this list. */
    public const STATUS_RANK = [
        'ai_responded'   => 1,
        'calendar_sent'  => 2,
        'lead_qualified' => 3,
        'needs_human'    => 4,
        'booked'         => 5,
    ];

    /** Statuses that count as "the bot is still handling it". */
    public const AI_ACTIVE = ['ai_responded', 'calendar_sent', 'lead_qualified'];

    /** Statuses that count as a real lead. */
    public const LEADS = ['lead_qualified', 'calendar_sent', 'booked'];

    /** Same working sessions as the booking code (BookingController::SLOTS). */
    public const SLOTS = [
        ['label' => 'Morning (09:00 AM - 01:00 PM)',               'start' => 540, 'end' => 780,  'start_time' => '09:00 AM', 'end_time' => '01:00 PM'],
        ['label' => 'Golden Hour / Evening (02:30 PM - 06:30 PM)', 'start' => 870, 'end' => 1110, 'start_time' => '02:30 PM', 'end_time' => '06:30 PM'],
    ];

    /** Bookings in these statuses keep a date busy. */
    public const BLOCKING = ['confirmed', 'pending', 'awaiting_retainer', 'rescheduled'];

    // ------------------------------------------------------------------ settings

    public static function defaultSettings(): array
    {
        return [
            'bot_name'         => 'Ashan Studio Concierge',
            'tone'             => 'luxury_warm',
            'handoff_channel'  => 'Studio Producer WhatsApp + Ashan Mobile',
            'calendar_check'   => true,
            'high_value_alert' => true,
            'human_approval'   => true,
            'greeting'         => 'Hello! What would you like to know about our photography?',
        ];
    }

    /** @return array{0: array, 1: array} [clean values, errors] */
    public static function cleanSettings(array $in): array
    {
        $out = [];
        $err = [];

        if (array_key_exists('bot_name', $in)) {
            $v = trim((string) $in['bot_name']);
            if ($v === '') {
                $err['bot_name'] = ['Please enter a display name for the bot.'];
            } elseif (mb_strlen($v) > 60) {
                $err['bot_name'] = ['Use 60 characters or fewer.'];
            } else {
                $out['bot_name'] = $v;
            }
        }
        if (array_key_exists('tone', $in)) {
            if (! in_array($in['tone'], self::TONES, true)) {
                $err['tone'] = ['Choose one of the listed tones.'];
            } else {
                $out['tone'] = $in['tone'];
            }
        }
        foreach (['handoff_channel' => 120, 'greeting' => 300] as $key => $max) {
            if (array_key_exists($key, $in)) {
                $v = trim((string) ($in[$key] ?? ''));
                if (mb_strlen($v) > $max) {
                    $err[$key] = ["Use $max characters or fewer."];
                } else {
                    $out[$key] = $v;
                }
            }
        }
        foreach (['calendar_check', 'high_value_alert', 'human_approval'] as $key) {
            if (array_key_exists($key, $in)) {
                $out[$key] = filter_var($in[$key], FILTER_VALIDATE_BOOLEAN);
            }
        }

        return [$out, $err];
    }

    // ------------------------------------------------------------------ answers

    public static function defaultAnswers(): array
    {
        $a = fn ($q, $k, $t, $l = null, $u = null) => [
            'question' => $q, 'keywords' => $k, 'answer' => $t, 'link_label' => $l, 'link_url' => $u, 'is_active' => true,
        ];

        return [
            $a('What services do you offer?', ['service', 'offer', 'what do you do', 'shoot'],
                'We photograph weddings and couples, maternity and newborn sessions, portraits and lifestyle, and events and invitations.',
                'See our services', '/services'),
            $a('How do I book?', ['book', 'deposit', 'payment', 'pay', 'reserve', 'date'],
                'A 50% non-refundable deposit is required to secure your date. The remaining balance is due before the final photos are delivered.',
                'Book now', '/booking'),
            $a('How can I contact you?', ['contact', 'phone', 'call', 'email', 'number', 'reach'],
                'You can reach us by phone or email, or send an inquiry from the contact page.',
                'Contact page', '/contact'),
            $a('What do your packages cost?', ['price', 'cost', 'package', 'rate', 'how much', 'charge'],
                'Pricing depends on the type of session. Please send an inquiry to get the full details of the package that suits you.',
                'View packages', '/packages'),
            $a('Do you photograph weddings?', ['wedding', 'couple'],
                'We cover weddings and couples with natural, timeless photos, from the preparation to the last dance.',
                'View the portfolio', '/portfolio'),
            $a('Where are you based?', ['where', 'location', 'address', 'sri lanka', 'colombo', 'travel'],
                'We are based in Negombo, Sri Lanka.'),
        ];
    }

    /** @return array{0: array, 1: array} */
    public static function cleanAnswer(array $in): array
    {
        $err = [];

        $question = trim((string) ($in['question'] ?? ''));
        if ($question === '') {
            $err['question'] = ['Please write the question.'];
        } elseif (mb_strlen($question) > 150) {
            $err['question'] = ['Use 150 characters or fewer.'];
        }

        $keywords = self::cleanKeywords($in['keywords'] ?? []);
        if (! $keywords) {
            $err['keywords'] = ['Add at least one keyword, separated by commas.'];
        }

        $answer = trim((string) ($in['answer'] ?? ''));
        if ($answer === '') {
            $err['answer'] = ['Please write the answer.'];
        } elseif (mb_strlen($answer) > 1000) {
            $err['answer'] = ['Use 1000 characters or fewer.'];
        }

        $label = trim((string) ($in['link_label'] ?? ''));
        if (mb_strlen($label) > 60) {
            $err['link_label'] = ['Use 60 characters or fewer.'];
        }

        $url = trim((string) ($in['link_url'] ?? ''));
        if ($url !== '' && ! self::safeLink($url)) {
            $err['link_url'] = ['Start with / (a page on this site) or https://.'];
        }

        return [[
            'question'   => $question,
            'keywords'   => $keywords,
            'answer'     => $answer,
            'link_label' => $label === '' ? null : $label,
            'link_url'   => $url === '' ? null : $url,
        ], $err];
    }

    /** Only a page on this site ("/x", not "//evil.com") or an https:// address. Blocks javascript: links. */
    public static function safeLink(string $url): bool
    {
        if (mb_strlen($url) > 255 || preg_match('/[\x00-\x20<>"\']/', $url)) {
            return false;
        }
        if (str_starts_with($url, '/')) {
            return ! str_starts_with($url, '//') && ! str_contains($url, '\\');
        }

        return (bool) preg_match('#^https://[^/\s]+#i', $url);
    }

    /** Accepts "a, b" or ["a","b"]; lower-cased, trimmed, unique, max 20. */
    public static function cleanKeywords($raw): array
    {
        if (is_string($raw)) {
            $raw = explode(',', $raw);
        }
        if (! is_array($raw)) {
            return [];
        }
        $out = [];
        foreach ($raw as $word) {
            $w = mb_strtolower(trim((string) $word));
            if ($w !== '' && mb_strlen($w) <= 40 && ! in_array($w, $out, true)) {
                $out[] = $w;
            }
        }

        return array_slice($out, 0, 20);
    }

    /** What a visitor may see of an answer. Nothing else leaves the server. */
    public static function publicAnswer(array $a): array
    {
        return [
            'id'         => (string) ($a['id'] ?? ''),
            'question'   => (string) ($a['question'] ?? ''),
            'keywords'   => array_values($a['keywords'] ?? []),
            'answer'     => (string) ($a['answer'] ?? ''),
            'link_label' => $a['link_label'] ?? null,
            'link_url'   => $a['link_url'] ?? null,
            'is_active'  => true,
        ];
    }

    /** Only active answers, only public fields. */
    public static function publicAnswers(array $rows): array
    {
        $out = [];
        foreach ($rows as $a) {
            if (($a['is_active'] ?? false) === true) {
                $out[] = self::publicAnswer($a);
            }
        }

        return $out;
    }

    // ------------------------------------------------------------------ guided flows

    public const STEP_TYPES = ['text', 'choice', 'date', 'email', 'phone'];

    public static function defaultFlows(): array
    {
        return [[
            'name'      => 'Check a date and start a booking',
            'trigger_keywords' => ['available', 'availability', 'free date', 'check date'],
            'is_active' => true,
            'steps'     => [
                ['key' => 'session_type', 'type' => 'choice', 'prompt' => 'What kind of session are you planning?',
                    'options' => ['Wedding / Couple', 'Maternity / Newborn', 'Portrait / Lifestyle', 'Event']],
                ['key' => 'date',  'type' => 'date',  'prompt' => 'Which date do you have in mind?', 'options' => []],
                ['key' => 'name',  'type' => 'text',  'prompt' => 'May I have your name?', 'options' => []],
                ['key' => 'email', 'type' => 'email', 'prompt' => 'What email can the studio reply to?', 'options' => []],
            ],
        ]];
    }

    /** @return array{0: array, 1: array} */
    public static function cleanFlow(array $in): array
    {
        $err = [];
        $name = trim((string) ($in['name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 100) {
            $err['name'] = ['Enter a flow name (up to 100 characters).'];
        }

        $trigger = self::cleanKeywords($in['trigger_keywords'] ?? []);
        if (! $trigger) {
            $err['trigger_keywords'] = ['Add at least one trigger keyword.'];
        }

        $steps = [];
        $keys  = [];
        $raw   = is_array($in['steps'] ?? null) ? $in['steps'] : [];
        if (! $raw || count($raw) > 10) {
            $err['steps'] = ['A flow needs 1 to 10 steps.'];
        }
        foreach ($raw as $i => $s) {
            $s      = is_array($s) ? $s : [];
            $key    = preg_replace('/[^a-z0-9_]/', '', strtolower((string) ($s['key'] ?? '')));
            $type   = (string) ($s['type'] ?? '');
            $prompt = trim((string) ($s['prompt'] ?? ''));
            $opts   = array_values(array_filter(array_map(fn ($o) => trim((string) $o),
                is_array($s['options'] ?? null) ? $s['options'] : []), fn ($o) => $o !== ''));

            if ($key === '' || in_array($key, $keys, true)) {
                $err["steps.$i.key"] = ['Each step needs a unique key (letters, numbers, underscore).'];
            }
            if (! in_array($type, self::STEP_TYPES, true)) {
                $err["steps.$i.type"] = ['Step type must be one of: ' . implode(', ', self::STEP_TYPES) . '.'];
            }
            if ($prompt === '' || mb_strlen($prompt) > 300) {
                $err["steps.$i.prompt"] = ['Each step needs a question (up to 300 characters).'];
            }
            if ($type === 'choice' && ! $opts) {
                $err["steps.$i.options"] = ['A choice step needs at least one option.'];
            }
            $keys[]  = $key;
            $steps[] = ['key' => $key, 'type' => $type, 'prompt' => $prompt, 'options' => $type === 'choice' ? array_slice($opts, 0, 8) : []];
        }

        return [['name' => $name, 'trigger_keywords' => $trigger, 'steps' => $steps], $err];
    }

    // ------------------------------------------------------------------ availability

    /**
     * @param  array $bookings  booking rows already filtered to ONE date
     * @return array  [['slot','available','start_time','end_time'], ...]
     */
    public static function slotsFor(array $bookings): array
    {
        $out = [];
        foreach (self::SLOTS as $slot) {
            $taken = false;
            foreach ($bookings as $b) {
                $start = self::minutes($b['start_time'] ?? null, 0);
                $end   = self::minutes($b['end_time'] ?? null, 1440);
                if ($end <= $start) {          // missing or bad times: treat as the whole day
                    $start = 0;
                    $end   = 1440;
                }
                if ($start < $slot['end'] && $end > $slot['start']) {
                    $taken = true;
                    break;
                }
            }
            $out[] = ['slot' => $slot['label'], 'available' => ! $taken,
                'start_time' => $slot['start_time'], 'end_time' => $slot['end_time']];
        }

        return $out;
    }

    /** "09:00 AM", "14:30", "2:30 PM" -> minutes since midnight. */
    public static function minutes($time, int $fallback): int
    {
        $time = trim((string) $time);
        if ($time === '' || ! preg_match('/^(\d{1,2}):(\d{2})(?::\d{2})?\s*([ap]m)?$/i', $time, $m)) {
            return $fallback;
        }
        $h = (int) $m[1];
        $min = (int) $m[2];
        $ap = strtolower($m[3] ?? '');
        if ($ap === 'pm' && $h < 12) {
            $h += 12;
        } elseif ($ap === 'am' && $h === 12) {
            $h = 0;
        }

        return ($h > 23 || $min > 59) ? $fallback : $h * 60 + $min;
    }

    /** Answer for GET /api/chatbot/availability. */
    public static function availability(string $date, array $slots, int $bookingCount): array
    {
        $free = count(array_filter($slots, fn ($s) => $s['available']));
        if ($free === 0) {
            $message = 'Sorry, that date is fully booked. You are welcome to pick another date.';
        } elseif ($free < count($slots)) {
            $message = 'That date is partly booked. These sessions are still free: '
                . implode(' and ', array_map(fn ($s) => $s['slot'], array_filter($slots, fn ($s) => $s['available']))) . '.';
        } else {
            $message = 'Good news, that date is free for both sessions.';
        }

        return ['status' => 'success', 'date' => $date, 'available' => $free > 0,
            'booking_count' => $bookingCount, 'slots' => $slots, 'message' => $message];
    }

    // ------------------------------------------------------------------ conversations

    /** A status never goes down (needs_human stays until booked or the admin changes it). */
    public static function nextStatus(?string $current, string $event): string
    {
        $new = match ($event) {
            'availability' => 'calendar_sent',
            'lead'         => 'lead_qualified',
            'handoff'      => 'needs_human',
            'booked'       => 'booked',
            default        => 'ai_responded',
        };
        $cur = $current ?? 'ai_responded';

        return (self::STATUS_RANK[$new] ?? 0) >= (self::STATUS_RANK[$cur] ?? 0) ? $new : $cur;
    }

    /** Cleans one chat line (visitor text is untrusted; it is stored as text only). */
    public static function cleanMessage($text, int $max = 500): string
    {
        $text = (string) $text;
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $text) ?? '';

        return mb_substr(trim($text), 0, $max);
    }

    public static function cleanSessionId($id): string
    {
        $id = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $id) ?? '';

        return substr($id, 0, 64);
    }

    /** Row shown in the admin "conversation streams" list. */
    public static function streamItem(array $c, \DateTimeImmutable $now): array
    {
        $updated = isset($c['updated_at']) ? strtotime((string) $c['updated_at']) : false;
        $minutes = $updated ? max(0, (int) round(($now->getTimestamp() - $updated) / 60)) : null;
        $status  = $c['status'] ?? 'ai_responded';

        $groups = [];
        if (in_array($status, self::AI_ACTIVE, true)) {
            $groups[] = 'ai_active';
        }
        if ($status === 'booked' || in_array('booked', $c['groups'] ?? [], true)) {
            $groups[] = 'booked';
        }

        $meta = [];
        foreach (['session_type', 'event_date', 'contact_email'] as $k) {
            if (! empty($c['lead'][$k])) {
                $meta[] = (string) $c['lead'][$k];
            }
        }

        return [
            'id'          => (string) ($c['id'] ?? ''),
            'client_name' => ($c['client_name'] ?? '') !== '' ? $c['client_name'] : 'Website visitor',
            'status'      => $status,
            'minutes_ago' => $minutes,
            'groups'      => $groups,
            'snippet'     => mb_substr((string) ($c['last_message'] ?? $c['first_message'] ?? ''), 0, 90),
            'meta'        => $meta,
        ];
    }

    /** Applies the tab filter and the search box. */
    public static function filterStreams(array $items, string $filter, string $search): array
    {
        $term = mb_strtolower(trim($search));

        return array_values(array_filter($items, function ($i) use ($filter, $term) {
            if ($filter !== 'all' && ! in_array($filter, $i['groups'], true)) {
                return false;
            }
            if ($term === '') {
                return true;
            }

            return str_contains(mb_strtolower($i['client_name'] . ' ' . $i['snippet'] . ' ' . implode(' ', $i['meta'])), $term);
        }));
    }

    /** Tab counters (always counted over everything, not the filtered list). */
    public static function streamCounts(array $items): array
    {
        $c = ['all' => count($items), 'ai_active' => 0, 'booked' => 0];
        foreach ($items as $i) {
            foreach (['ai_active', 'booked'] as $g) {
                if (in_array($g, $i['groups'], true)) {
                    $c[$g]++;
                }
            }
        }

        return $c;
    }

    // ------------------------------------------------------------------ stats

    /**
     * Basic numbers for the four cards. "Month" = the last 30 days; the change is compared
     * with the 30 days before. No data = zeros (never a division by zero).
     *
     * @param  array $conversations  each: created_at, status, avg_reply_ms (optional)
     */
    public static function stats(array $conversations, \DateTimeImmutable $now): array
    {
        $cut1 = $now->modify('-30 days')->getTimestamp();
        $cut2 = $now->modify('-60 days')->getTimestamp();

        $cur = [];
        $prev = 0;
        foreach ($conversations as $c) {
            $t = strtotime((string) ($c['created_at'] ?? ''));
            if (! $t) {
                continue;
            }
            if ($t >= $cut1) {
                $cur[] = $c;
            } elseif ($t >= $cut2) {
                $prev++;
            }
        }

        $total = count($cur);
        $human = count(array_filter($cur, fn ($c) => ($c['status'] ?? '') === 'needs_human'));
        $leads = count(array_filter($cur, fn ($c) => in_array($c['status'] ?? '', self::LEADS, true)));

        // Only conversations that really have timed replies count towards the average.
        $times = array_filter(array_map(function ($c) {
            if (! isset($c['avg_reply_ms']) || (isset($c['reply_count']) && (int) $c['reply_count'] < 1)) {
                return null;
            }

            return (float) $c['avg_reply_ms'];
        }, $cur), fn ($v) => $v !== null && $v >= 0);
        $avg = $times ? round(array_sum($times) / count($times) / 1000, 1) : 0.0;

        // The trend compares this month's lead rate with last month's total, so only the
        // conversation count has a "change"; the qualification card shows no trend.
        return [
            'total_conversations'  => $total,
            'total_change'         => $prev > 0 ? round(($total - $prev) / $prev * 100, 1) : null,
            'automated_percent'    => $total ? (int) round(($total - $human) / $total * 100) : 0,
            'qualification_rate'   => $total ? round($leads / $total * 100, 1) : 0.0,
            'qualification_change' => null,
            'forwarded_leads'      => $leads,
            'avg_response_seconds' => $avg,
            'handoff_requests'     => $human,
        ];
    }
}
