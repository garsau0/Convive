<?php

use App\Livewire\Aules\Overview as AulesOverview;
use App\Livewire\HelpRequests\Board;
use App\Livewire\Incidents\Create as IncidentCreate;
use App\Livewire\Students\Index as StudentsIndex;
use App\Livewire\Students\Show as StudentShow;
use App\Livewire\WitnessReports\Inbox as WitnessInbox;
use App\Livewire\WitnessReports\PublicCreate as PublicWitnessCreate;
use App\Livewire\ZoneAlerts\Simulator as ZoneAlertSimulator;
use App\Livewire\Zones\Overview as ZonesOverview;
use App\Models\Zone\Zone;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }

    return redirect()->route('login');
})->name('home');

Route::get('testigo', PublicWitnessCreate::class)->name('witness.create');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', Board::class)->name('dashboard');
    Route::get('alumnado', StudentsIndex::class)->name('students.index');
    Route::get('alumnado/{studentId}', StudentShow::class)
        ->whereNumber('studentId')
        ->name('students.show');
    Route::get('incidencias/nueva', IncidentCreate::class)->name('incidents.create');
    Route::get('zonas', ZonesOverview::class)->name('zones.index');
    Route::get('panel/avisos-zona/simulador', ZoneAlertSimulator::class)->name('zone-alerts.simulator');
    Route::get('testigos', WitnessInbox::class)->name('witness-reports.index');
    Route::get('panel/aules', AulesOverview::class)->name('aules.overview');
    Route::get('z/{code}', function (string $code) {
        $zone = Zone::query()->where('code', $code)->firstOrFail();

        return view('navilens.prototype', ['zone' => $zone]);
    })->where('code', '[a-z0-9-]+')->name('navilens.prototype');
});

require __DIR__.'/settings.php';
