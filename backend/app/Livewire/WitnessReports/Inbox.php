<?php

namespace App\Livewire\WitnessReports;

use App\Enums\WitnessReportStatus;
use App\Models\WitnessReport\WitnessReport;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class Inbox extends Component
{
    public string $statusFilter = 'new';

    public string $feedback = '';

    public function setStatus(int $reportId, string $status): void
    {
        $report = WitnessReport::query()->findOrFail($reportId);
        $this->authorize('review', $report);

        $nextStatus = WitnessReportStatus::tryFrom($status);

        if ($report->status !== WitnessReportStatus::New
            || ! in_array($nextStatus, [WitnessReportStatus::Reviewed, WitnessReportStatus::Dismissed], true)) {
            $this->feedback = 'El aviso ya no está disponible para revisar.';

            return;
        }

        $report->update([
            'status' => $nextStatus,
            'reviewed_by' => auth()->id(),
        ]);

        $this->feedback = $nextStatus === WitnessReportStatus::Reviewed
            ? 'Aviso marcado como revisado.'
            : 'Aviso descartado.';
    }

    public function startConversion(int $reportId, bool $analyzeWithAi = false): mixed
    {
        $report = WitnessReport::query()->findOrFail($reportId);
        $this->authorize('review', $report);

        if ($report->status === WitnessReportStatus::Dismissed || $report->converted_incident_id !== null) {
            $this->feedback = 'Esta comunicación no se puede convertir.';

            return null;
        }

        return redirect()->route('incidents.create', [
            'witness_report' => $report->id,
            'analyze_with_ai' => $analyzeWithAi ? 1 : null,
        ]);
    }

    public function render(): View
    {
        Gate::authorize('viewAny', WitnessReport::class);

        $status = WitnessReportStatus::tryFrom($this->statusFilter);
        if ($status === null && $this->statusFilter !== 'converted') {
            $this->statusFilter = WitnessReportStatus::New->value;
            $status = WitnessReportStatus::New;
        }

        $query = WitnessReport::query()
            ->with(['zone:id,name', 'reviewer:id,name']);
        if ($this->statusFilter === 'converted') {
            $query->whereNotNull('converted_incident_id');
        } else {
            $query->whereNull('converted_incident_id')->where('status', $status);
        }
        $reports = $query
            ->latest()
            ->get();

        return view('livewire.witness-reports.inbox', [
            'reports' => $reports,
            'statuses' => ['new' => 'Pendientes', 'reviewed' => 'Revisadas', 'dismissed' => 'Descartadas', 'converted' => 'Incidencia registrada'],
            'statusCounts' => $this->statusCounts(),
            'canAnalyzeWithAi' => (bool) config('services.convive.demo_mode')
                && (bool) config('services.openrouter.enabled')
                && filled(config('services.openrouter.api_key'))
                && ((string) config('services.openrouter.model') === 'openrouter/free'
                    || str_ends_with((string) config('services.openrouter.model'), ':free')),
        ])->layout('layouts.app.sidebar', ['title' => 'Testigos']);
    }

    /**
     * @return array<string, int>
     */
    private function statusCounts(): array
    {
        $counts = WitnessReport::query()
            ->whereNull('converted_incident_id')
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $counts['converted'] = WitnessReport::query()->whereNotNull('converted_incident_id')->count();

        return $counts;
    }
}
