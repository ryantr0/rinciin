<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\ActionCenterService;
use Illuminate\View\View;

class ActionCenterController extends Controller
{
    public function index(): View
    {
        ActionCenterService::invalidate();
        $cards = collect(ActionCenterService::cards())
            ->sortByDesc(fn (array $card): int => $card['count'] > 0 ? 100000 + $card['count'] : 0)
            ->values();

        return view('admin.action-center', [
            'cards' => $cards,
            'totalPending' => (int) $cards->sum('count'),
        ]);
    }
}
