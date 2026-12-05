<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ChatbotAnswer;
use App\Models\ChatbotConversation;
use App\Models\ChatbotFlow;
use App\Models\ChatbotSetting;
use App\Services\ChatbotLogic as L;
use Illuminate\Http\Request;

/**
 * ADMIN chatbot API (behind EnsureAdmin). Matches Walisignhe's admin-chatbot.js:
 *   GET/PUT    /api/admin/chatbot/settings
 *   GET        /api/admin/chatbot/stats
 *   GET        /api/admin/chatbot/conversations?filter=&search=
 *   GET        /api/admin/chatbot/conversations/{id}
 *   GET/POST   /api/admin/chatbot/answers        PUT/DELETE /answers/{id}   PATCH /answers/{id}/active
 *   GET/POST   /api/admin/chatbot/flows          PUT/DELETE /flows/{id}     PATCH /flows/{id}/active
 * Every response is {"data": ...}; validation problems are 422 {"errors": {field: [msg]}}.
 */
class ChatbotAdminController extends Controller
{
    // ---------------------------------------------------------------- settings

    /** Saved settings merged over the defaults (so a new setting never shows up empty). */
    public static function loadSettings(): array
    {
        $row = ChatbotSetting::where('key', 'main')->first();

        return array_merge(L::defaultSettings(), $row?->values ?? []);
    }

    public function settings()
    {
        return response()->json(['data' => self::loadSettings()]);
    }

    public function saveSettings(Request $request)
    {
        [$clean, $errors] = L::cleanSettings($request->all());
        if ($errors) {
            return $this->invalid($errors);
        }

        $merged = array_merge(self::loadSettings(), $clean);
        $row = ChatbotSetting::firstOrNew(['key' => 'main']);
        $row->values = $merged;
        $row->save();

        return response()->json(['data' => $merged]);
    }

    // ---------------------------------------------------------------- stats + conversations

    public function stats()
    {
        $rows = ChatbotConversation::where('created_at', '>=', now()->subDays(60))
            ->get(['status', 'created_at', 'avg_reply_ms', 'reply_count'])->toArray();

        return response()->json(['data' => L::stats($rows, new \DateTimeImmutable('now'))]);
    }

    public function conversations(Request $request)
    {
        $filter = in_array($request->query('filter'), ['all', 'ai_active', 'booked'], true) ? $request->query('filter') : 'all';
        $search = mb_substr((string) $request->query('search', ''), 0, 100);

        $rows = ChatbotConversation::orderBy('updated_at', 'desc')->limit(500)
            ->get(['client_name', 'status', 'first_message', 'last_message', 'lead', 'updated_at', 'groups'])->toArray();

        $now   = new \DateTimeImmutable('now');
        $items = array_map(fn ($c) => L::streamItem($c, $now), $rows);

        return response()->json(['data' => [
            'counts' => L::streamCounts($items),
            'items'  => array_slice(L::filterStreams($items, $filter, $search), 0, 50),
        ]]);
    }

    public function conversation(string $id)
    {
        $c = ChatbotConversation::find($id);
        if (! $c) {
            return $this->notFound();
        }

        return response()->json(['data' => $c->toArray()]);
    }

    /** PATCH /conversations/{id}  { "status": "needs_human" | "booked" | ... }  admin takes over / marks booked */
    public function updateConversation(Request $request, string $id)
    {
        $request->validate(['status' => ['required', 'in:' . implode(',', array_keys(L::STATUS_RANK))]]);
        $c = ChatbotConversation::find($id);
        if (! $c) {
            return $this->notFound();
        }
        $c->status = $request->input('status');       // the admin may set any status, including going back down
        $c->save();

        return response()->json(['data' => $c->toArray()]);
    }

    public function destroyConversation(string $id)
    {
        $c = ChatbotConversation::find($id);
        if (! $c) {
            return $this->notFound();
        }
        $c->delete();

        return response()->json(['data' => null]);
    }

    // ---------------------------------------------------------------- answers

    public function answers()
    {
        return response()->json(['data' => ChatbotAnswer::orderBy('sort')->get()->toArray()]);
    }

    public function storeAnswer(Request $request)
    {
        [$clean, $errors] = L::cleanAnswer($request->all());
        if ($errors) {
            return $this->invalid($errors);
        }
        $clean['is_active'] = true;
        $clean['sort']      = (int) (ChatbotAnswer::max('sort') ?? 0) + 1;

        return response()->json(['data' => ChatbotAnswer::create($clean)->toArray()], 201);
    }

    public function updateAnswer(Request $request, string $id)
    {
        $row = ChatbotAnswer::find($id);
        if (! $row) {
            return $this->notFound();
        }
        [$clean, $errors] = L::cleanAnswer($request->all());
        if ($errors) {
            return $this->invalid($errors);
        }
        $row->fill($clean)->save();                    // is_active is NOT changed by an edit

        return response()->json(['data' => $row->toArray()]);
    }

    public function setAnswerActive(Request $request, string $id)
    {
        return $this->setActive(ChatbotAnswer::find($id), $request);
    }

    public function destroyAnswer(string $id)
    {
        return $this->remove(ChatbotAnswer::find($id));
    }

    // ---------------------------------------------------------------- flows

    public function flows()
    {
        return response()->json(['data' => ChatbotFlow::orderBy('created_at')->get()->toArray()]);
    }

    public function storeFlow(Request $request)
    {
        [$clean, $errors] = L::cleanFlow($request->all());
        if ($errors) {
            return $this->invalid($errors);
        }
        $clean['is_active'] = true;

        return response()->json(['data' => ChatbotFlow::create($clean)->toArray()], 201);
    }

    public function updateFlow(Request $request, string $id)
    {
        $row = ChatbotFlow::find($id);
        if (! $row) {
            return $this->notFound();
        }
        [$clean, $errors] = L::cleanFlow($request->all());
        if ($errors) {
            return $this->invalid($errors);
        }
        $row->fill($clean)->save();

        return response()->json(['data' => $row->toArray()]);
    }

    public function setFlowActive(Request $request, string $id)
    {
        return $this->setActive(ChatbotFlow::find($id), $request);
    }

    public function destroyFlow(string $id)
    {
        return $this->remove(ChatbotFlow::find($id));
    }

    // ---------------------------------------------------------------- helpers

    private function setActive($row, Request $request)
    {
        if (! $row) {
            return $this->notFound();
        }
        $request->validate(['is_active' => ['required', 'boolean']]);
        $row->is_active = $request->boolean('is_active');
        $row->save();

        return response()->json(['data' => $row->toArray()]);
    }

    private function remove($row)
    {
        if (! $row) {
            return $this->notFound();
        }
        $row->delete();

        return response()->json(['data' => null]);
    }

    private function invalid(array $errors)
    {
        return response()->json(['message' => 'Please fix the highlighted fields.', 'errors' => $errors], 422);
    }

    private function notFound()
    {
        return response()->json(['message' => 'Not found.'], 404);
    }
}
