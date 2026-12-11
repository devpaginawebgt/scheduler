<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Models\Stage;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LeadController extends Controller
{
    public function index(Request $request): View
    {
        $showArchived = $request->boolean('archived');

        $leads = Lead::with(['stage', 'appointment', 'conversation.latestMessage'])
            ->when($showArchived,
                fn ($q) => $q->whereNotNull('archived_at'),
                fn ($q) => $q->whereNull('archived_at'),
            )
            ->orderByDesc('created_at')
            ->get();

        $stageColors = Stage::pluck('header_badge_class', 'name');

        return view('leads.index', compact('leads', 'stageColors', 'showArchived'));
    }
}
