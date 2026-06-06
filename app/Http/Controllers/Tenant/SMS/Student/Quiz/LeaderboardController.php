<?php

namespace App\Http\Controllers\Tenant\SMS\Student\Quiz;

use App\Http\Controllers\Controller;
use App\Models\Quiz\QuizLeaderboard;
use Illuminate\Http\Request;

class LeaderboardController extends Controller
{
    public function index(Request $request)
    {
        $scope = $request->query('scope', 'school');
        abort_unless(in_array($scope, ['school', 'global'], true), 404);

        $scopeId = $scope === 'global' ? 'all' : (string) tenant('id');
        $periodKey = $request->query('period_key', now()->format('o-\WW'));
        $query = $scope === 'global' ? QuizLeaderboard::withoutGlobalScope('tenant') : QuizLeaderboard::query();

        $rows = $query->where('scope', $scope)
            ->where('scope_id', $scopeId)
            ->where('period_key', $periodKey)
            ->orderBy('rank')
            ->limit(100)
            ->get();

        $myRank = $rows->firstWhere('student_id', $request->user()->id);

        return view('tenant.sms.student.quiz.leaderboards.index', compact('rows', 'myRank', 'scope', 'periodKey'));
    }
}
