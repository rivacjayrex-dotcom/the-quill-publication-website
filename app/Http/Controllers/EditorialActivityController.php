<?php

namespace App\Http\Controllers;

use App\Models\EditorialActivity;
use Illuminate\View\View;

class EditorialActivityController extends Controller
{
    public function index(): View
    {
        $activities = EditorialActivity::query()
            ->with('actor')
            ->latest()
            ->paginate(25);

        return view('staff.activity.index', compact('activities'));
    }
}
