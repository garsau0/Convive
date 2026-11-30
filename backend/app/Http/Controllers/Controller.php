<?php

namespace App\Http\Controllers;

abstract class Controller
{
    protected function abortIfMissing(mixed $found): void
    {
        abort_if($found === null, 404, 'Not Found.');
    }
}
