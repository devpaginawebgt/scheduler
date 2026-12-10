<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use Illuminate\View\View;

class LeadController extends Controller
{
    public function index(): View
    {
        $leads = Lead::with('stage')
            ->whereNull('archived_at')
            ->orderByDesc('created_at')
            ->get();

        return view('leads.index', compact('leads'));
    }
}
