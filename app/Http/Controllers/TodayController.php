<?php

namespace App\Http\Controllers;

use App\Services\BriefingService;
use Illuminate\Http\Request;

class TodayController extends Controller
{
    public function __invoke(Request $request, BriefingService $briefing)
    {
        $days = (int) $request->integer('days', 1) ?: 1;
        $until = now();
        $since = $until->copy()->subDays(min($days, 31));
        $scope = $request->query('scope', 'watchlist');

        $brief = $briefing->build($since, $until, $request->user(), $scope === 'watchlist');

        return view('today.index', compact('brief', 'days', 'scope'));
    }
}
