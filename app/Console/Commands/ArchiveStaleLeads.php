<?php

namespace App\Console\Commands;

use App\Models\Lead;
use Illuminate\Console\Command;

class ArchiveStaleLeads extends Command
{
    protected $signature = 'bot:archive-stale-leads';

    protected $description = 'Archives leads with no recent activity based on stage-specific rules';

    public function handle(): void
    {
        $this->archiveStaleNewLeads();
        $this->archiveStaleDemoLeads();
    }

    private function archiveStaleNewLeads(): void
    {
        Lead::whereHas('stage', fn ($q) => $q->where('name', 'Nueva'))
            ->whereNull('archived_at')
            ->with('conversation.messages')
            ->get()
            ->filter(fn (Lead $lead) => $lead->conversation?->lastUserMessageAt()?->lt(now()->subWeek()))
            ->each(fn (Lead $lead) => $lead->archive('Sin actividad del prospecto por más de 1 semana en etapa Nueva.'));
    }

    private function archiveStaleDemoLeads(): void
    {
        Lead::whereHas('stage', fn ($q) => $q->where('name', 'Demo'))
            ->whereNull('archived_at')
            ->with('conversation.messages')
            ->get()
            ->filter(fn (Lead $lead) => $lead->conversation?->lastUserMessageAt()?->lt(now()->subWeeks(2)))
            ->each(fn (Lead $lead) => $lead->archive('Sin actividad del prospecto por más de 2 semanas en etapa Demo.'));
    }
}
