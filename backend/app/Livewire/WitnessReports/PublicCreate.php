<?php

namespace App\Livewire\WitnessReports;

use App\Models\WitnessReport\WitnessReport;
use App\Models\Zone\Zone;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class PublicCreate extends Component
{
    public string $narrative = '';

    public string $zoneId = '';

    public string $moment = '';

    public bool $sent = false;

    public string $feedback = '';

    public function submit(): void
    {
        $this->validate([
            'narrative' => ['required', 'string', 'min:3', 'max:2000'],
            'zoneId' => ['nullable', 'integer', 'exists:zones,id'],
            'moment' => ['nullable', 'in:,now,recess,today,yesterday,unknown'],
        ], [
            'narrative.required' => 'Cuéntanos brevemente qué has visto.',
            'narrative.min' => 'Escribe un poco más para poder guardar el aviso.',
            'narrative.max' => 'El texto es demasiado largo. Puedes resumirlo.',
        ]);

        WitnessReport::query()->create([
            'what' => 'unclassified',
            'zone_id' => $this->zoneId !== '' ? (int) $this->zoneId : null,
            'when_label' => $this->momentLabel($this->moment),
            'description' => trim($this->narrative),
            'status' => 'new',
        ]);

        $this->sent = true;
        $this->feedback = 'Gracias por contárnoslo. Una persona adulta lo va a revisar.';
    }

    public function render(): View
    {
        return view('livewire.witness-reports.public-create', [
            'zones' => Zone::query()->orderBy('name')->get(['id', 'name']),
        ])->layout('layouts.auth.simple', ['title' => 'Aviso anónimo']);
    }

    private function momentLabel(string $moment): ?string
    {
        return match ($moment) {
            'now' => 'Ahora',
            'recess' => 'Recreo',
            'today' => 'Hoy',
            'yesterday' => 'Ayer',
            'unknown' => 'No recuerdo',
            default => null,
        };
    }
}
