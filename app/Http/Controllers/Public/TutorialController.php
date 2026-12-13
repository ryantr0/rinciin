<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class TutorialController extends Controller
{
    public function showPublic(): View
    {
        return view('public.tutorial');
    }

    public function showInApp(): View
    {
        return view('app.tutorial');
    }
}
