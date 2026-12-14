<?php

namespace App\Http\Controllers;

use App\Services\SetupStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Read-only first-time setup checklist for the system administrator.
 *
 * The database location is shown as text only (A4). It is chosen in the Host
 * installer and is never edited from the web setup screen.
 */
class SetupStatusController extends Controller
{
    public function show(Request $request, SetupStatus $status): JsonResponse
    {
        abort_unless($request->user()?->is_system_admin, 403, 'System administrator access is required.');

        return response()->json(['data' => $status->report() + [
            'database' => $this->databaseLocation(),
        ]]);
    }

    /** @return array{engine: string, location: ?string} */
    private function databaseLocation(): array
    {
        $engine = (string) config('database.default');
        $location = null;

        try {
            if (in_array($engine, ['mysql', 'mariadb'], true)) {
                $row = DB::selectOne('select @@datadir as path');
                $dataDirectory = str_replace('\\', '/', rtrim((string) ($row->path ?? ''), '/\\'));
                $location = $dataDirectory !== '' ? rtrim(dirname($dataDirectory), '/') : null;
            } elseif ($engine === 'sqlite') {
                $location = (string) config('database.connections.sqlite.database');
            }
        } catch (\Throwable) {
            // The checklist must still load when the location cannot be read.
        }

        return ['engine' => $engine, 'location' => $location];
    }
}
