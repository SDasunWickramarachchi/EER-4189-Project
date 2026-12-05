<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Ashan\BookingRecord;
use App\Models\ChatbotAnswer;
use App\Models\ChatbotConversation;
use App\Models\ChatbotFlow;
use App\Models\ChatbotSetting;
use App\Services\ChatbotLogic as L;
use App\Services\DashboardData as D;
use Illuminate\Http\Request;

/**
 * PUBLIC chatbot routes (no login). They only ever return what a visitor may see:
 * the bot name, the greeting, ACTIVE answers and ACTIVE flows. Hidden answers,
 * the handoff channel and the other admin settings never leave the server.
 */
class ChatbotPublicController extends Controller
{
    /** GET /api/chatbot/config */
    public function config()
    {
        $settings = ChatbotAdminController::loadSettings();

        // Only active rows are read from the database at all.
        $answers = ChatbotAnswer::where('is_active', true)->orderBy('sort')->get()->toArray();
        $flows   = ChatbotFlow::where('is_active', true)->get()->toArray();

        $answers = L::publicAnswers($answers);

        return response()->json(['data' => [
            'bot_name'        => $settings['bot_name'],
            'tone'            => $settings['tone'],
            'greeting'        => $settings['greeting'],
            'calendar_check'  => (bool) $settings['calendar_check'],
            'answers'         => $answers,
            'quick_questions' => array_slice(array_column($answers, 'question'), 0, 3),
            'flows'           => array_map(fn ($f) => [
                'id'               => (string) $f['id'],
                'name'             => $f['name'],
                'trigger_keywords' => $f['trigger_keywords'] ?? [],
                'steps'            => $f['steps'] ?? [],
            ], $flows),
        ]])->header('Cache-Control', 'public, max-age=60');
    }

    /** GET /api/chatbot/availability?date=YYYY-MM-DD  (same answer shape as /api/bookings/availability) */
    public function availability(Request $request)
    {
        $request->validate(['date' => ['required', 'date_format:Y-m-d']]);

        $date = (string) $request->query('date');
        if ($date < D::today()) {
            return response()->json(['status' => 'error',
                'errors' => ['date' => ['Please choose today or a future date.']]], 422);
        }
        if (! ChatbotAdminController::loadSettings()['calendar_check']) {
            return response()->json(['status' => 'error', 'message' => 'Calendar checks are switched off.'], 404);
        }

        // Read all blocking bookings and compare the date in PHP, so it works whether
        // session_date was saved as text or as a date (same approach as the dashboard).
        $rows = [];
        foreach (BookingRecord::whereIn('status', D::variants(L::BLOCKING))->get()->toArray() as $b) {
            if (D::bookingDate($b) === $date) {
                $rows[] = $b;
            }
        }

        return response()->json(L::availability($date, L::slotsFor($rows), count($rows)));
    }

    /**
     * POST /api/chatbot/log  { session_id, event?, user_text?, bot_text?, reply_ms?, name?, lead? }
     * Saves one turn of a visitor's conversation. Never fails the chat: errors give 202.
     */
    public function log(Request $request)
    {
        $data = $request->validate([
            'session_id' => ['required', 'string', 'max:64'],
            'event'      => ['nullable', 'in:message,availability,lead,handoff,booked'],
            'user_text'  => ['nullable', 'string', 'max:2000'],
            'bot_text'   => ['nullable', 'string', 'max:2000'],
            'reply_ms'   => ['nullable', 'integer', 'min:0', 'max:600000'],
            'name'       => ['nullable', 'string', 'max:100'],
            'lead'       => ['nullable', 'array'],
        ]);

        $sid = L::cleanSessionId($data['session_id']);
        if ($sid === '') {
            return response()->json(['message' => 'Bad session_id.'], 422);
        }

        try {
            $c = ChatbotConversation::where('session_id', $sid)->first();
            if (! $c) {
                $c = new ChatbotConversation(['session_id' => $sid, 'status' => 'ai_responded',
                    'message_count' => 0, 'messages' => [], 'reply_count' => 0, 'avg_reply_ms' => 0]);
            }
            if ($c->message_count >= 200) {            // one visitor cannot fill the database
                return response()->json(['data' => ['saved' => false]], 202);
            }

            $messages = $c->messages ?? [];
            $now = now()->toIso8601String();
            foreach ([['user', $data['user_text'] ?? null], ['bot', $data['bot_text'] ?? null]] as [$from, $text]) {
                $text = L::cleanMessage($text);
                if ($text !== '') {
                    $messages[] = ['from' => $from, 'text' => $text, 'at' => $now];
                    if ($from === 'user') {
                        $c->first_message = $c->first_message ?: $text;
                    }
                    $c->last_message = $text;
                }
            }
            $c->messages      = array_slice($messages, -100);
            $c->message_count = $c->message_count + (int) (($data['user_text'] ?? '') !== '') + (int) (($data['bot_text'] ?? '') !== '');
            $c->status        = L::nextStatus($c->status, $data['event'] ?? 'message');

            if (! empty($data['name'])) {
                $c->client_name = L::cleanMessage($data['name'], 100);
            }
            if (! empty($data['lead'])) {
                $lead = [];
                foreach (['session_type', 'event_date', 'contact_email'] as $k) {
                    if (isset($data['lead'][$k]) && is_scalar($data['lead'][$k])) {
                        $lead[$k] = L::cleanMessage($data['lead'][$k], 120);
                    }
                }
                $c->lead = array_merge($c->lead ?? [], $lead);
            }
            if (isset($data['reply_ms'])) {
                $n = (int) $c->reply_count;
                $c->avg_reply_ms = round((($c->avg_reply_ms ?? 0) * $n + $data['reply_ms']) / ($n + 1));
                $c->reply_count  = $n + 1;
            }
            $c->save();
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Chatbot log failed: ' . $e->getMessage());

            return response()->json(['data' => ['saved' => false]], 202);
        }

        return response()->json(['data' => ['saved' => true]], 201);
    }
}
