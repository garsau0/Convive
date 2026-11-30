<?php

namespace App\Providers;

use App\Models\HelpRequest\HelpRequest;
use App\Models\Student\Student;
use App\Models\User\User;
use App\Models\WitnessReport\WitnessReport;
use App\Models\ZoneAlert\ZoneAlert;
use App\Policies\HelpRequestPolicy;
use App\Policies\StudentPolicy;
use App\Policies\WitnessReportPolicy;
use App\Policies\ZoneAlertPolicy;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Cache\RateLimiting\Unlimited;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureMorphMap();
        $this->configureRateLimits();
        $this->configurePolicies();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }

    // Guarda 'student' o 'user' en las columnas polimórficas (external_ids, tokens de Sanctum)
    // en vez del nombre de la clase, que cambia si se mueve el modelo.
    protected function configureMorphMap(): void
    {
        Relation::enforceMorphMap([
            'student' => Student::class,
            'user' => User::class,
        ]);
    }

    protected function configureRateLimits(): void
    {
        RateLimiter::for('pairing', $this->pairingLimit(...));
        RateLimiter::for('bracelet', $this->braceletLimit(...));
        RateLimiter::for('zone-alert', $this->zoneAlertLimit(...));
        RateLimiter::for('demo-zone-alert', $this->demoZoneAlertLimit(...));
    }

    public function pairingLimit(Request $request): Limit
    {
        return Limit::perMinute(config('pairing.max_attempts_per_minute'))->by($request->ip());
    }

    // Por token: cada pulsera tiene su cupo y una no gasta el de las demás
    public function braceletLimit(Request $request): Limit
    {
        $key = $request->user()?->currentAccessToken()?->getKey() ?? $request->ip();

        return Limit::perMinute(config('bracelet.requests_per_minute'))->by('bracelet:'.$key);
    }

    public function zoneAlertLimit(Request $request): Limit
    {
        return Limit::perMinute(config('witness.zone_alerts_per_minute'))->by('zone-alert:'.$request->input('zone_code'));
    }

    public function demoZoneAlertLimit(): Limit|Unlimited
    {
        return config('demo.zone_alerts_enabled') === true ? Limit::perMinute(10) : Limit::none();
    }

    // Registro a mano: los modelos van en una carpeta por entidad y Laravel no adivinaría la política
    protected function configurePolicies(): void
    {
        Gate::policy(Student::class, StudentPolicy::class);
        Gate::policy(HelpRequest::class, HelpRequestPolicy::class);
        Gate::policy(WitnessReport::class, WitnessReportPolicy::class);
        Gate::policy(ZoneAlert::class, ZoneAlertPolicy::class);
    }
}
