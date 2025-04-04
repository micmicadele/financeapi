<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

class Controller extends BaseController
{
    use AuthorizesRequests, DispatchesJobs, ValidatesRequests;

    protected function setDatabase($connectionName, $databaseName)
    {
        Config::set('database.connections.' . $connectionName . '.database', $databaseName);
        DB::purge($connectionName); // Clears any existing connection cache
        DB::reconnect($connectionName); // Reconnect with the new database
    }
}
