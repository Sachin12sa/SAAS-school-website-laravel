<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Quiz;

use App\Http\Controllers\Controller;
use App\Models\Quiz\QuizAttempt;
use App\Models\Quiz\QuizLeaderboard;
use App\Models\Quiz\QuizMasterSet;
use App\Services\Quiz\QuizRuleService;
use Illuminate\Http\Request;

class LeaderboardController extends Controller
{
    public function index(Request $request)
    {
        $competitions = QuizMasterSet::where('mode', QuizRuleService::MODE_SCHOOL)
            ->latest('id')
            ->get();

        $competitionId = $request->integer('competition_id') ?: $competitions->first()?->id;
        $periodKey = $competitionId ? 'event:' . $competitionId : $request->query('period_key', now()->format('o-\WW'));

        $rows = QuizLeaderboard::where('scope', 'school')
            ->where('scope_id', (string) tenant('id'))
            ->where('period_key', $periodKey)
            ->orderBy('rank')
            ->paginate(100)
            ->withQueryString();

        $competition = $competitionId ? $competitions->firstWhere('id', $competitionId) : null;

        return view('tenant.sms.admin.quiz.leaderboards.index', compact('rows', 'competitions', 'competition', 'competitionId', 'periodKey'));
    }

    public function attempts(Request $request)
    {
        $attempts = QuizAttempt::with('answers')
            ->whereIn('quiz_mode', [QuizRuleService::MODE_SCHOOL, QuizRuleService::MODE_GLOBAL])
            ->when($request->integer('master_set_id'), fn ($q, $id) => $q->where('master_set_id', $id))
            ->latest('id')
            ->paginate(50)
            ->withQueryString();

        return view('tenant.sms.admin.quiz.leaderboards.attempts', compact('attempts'));
    }
}
