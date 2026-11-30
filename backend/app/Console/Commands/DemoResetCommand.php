<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

// Deja la base de datos como al empezar la demo. Con APP_ENV=production Laravel prohíbe
// migrate:fresh, así que el servidor de la demo tiene que ir con otro entorno (p. ej. "demo").
class DemoResetCommand extends Command
{
    protected $signature = 'demo:reset {--force : No preguntar antes de borrar}';

    protected $description = 'Borra todos los datos y vuelve a cargar los de la demo';

    public function handle(): int
    {
        if (! $this->option('force') && ! $this->confirm('Se borran todos los datos y se carga la demo. ¿Seguro?')) {
            $this->info('No se ha tocado nada.');

            return self::FAILURE;
        }

        return $this->call('migrate:fresh', ['--seed' => true, '--force' => true]);
    }
}
