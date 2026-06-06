<?php

namespace App\Http\Controllers\Central\SuperAdmin\Quiz;

use App\Http\Controllers\Controller;
use App\Models\Quiz\QuizLeaderboard;
use App\Models\Quiz\QuizMasterSet;
use App\Services\Quiz\QuizRuleService;
use Illuminate\Http\Request;

class LeaderboardController extends Controller
{
    public function index(Request $request)
    {
        $events = QuizMasterSet::withoutGlobalScope('tenant')
            ->whereNull('tenant_id')
            ->where('mode', QuizRuleService::MODE_GLOBAL)
            ->latest('id')
            ->get();

        $eventId = $request->integer('event_id') ?: $events->first()?->id;
        $periodKey = $eventId ? 'event:' . $eventId : $request->query('period_key', now()->format('o-\WW'));

        $rows = QuizLeaderboard::withoutGlobalScope('tenant')
            ->where('scope', 'global')
            ->where('scope_id', 'all')
            ->where('period_key', $periodKey)
            ->orderBy('rank')
            ->paginate(100)
            ->withQueryString();

        $event = $eventId ? $events->firstWhere('id', $eventId) : null;

        return view('central.superadmin.quiz.leaderboards.index', compact('rows', 'events', 'event', 'eventId', 'periodKey'));
    }
}
