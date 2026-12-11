<?php

namespace App\Http\Controllers;

use App\Models\Institution;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Host network choices for the institution setup wizard (PLAN 8.9.2/8.9.4).
 *
 * The actual detection lives in the bundled PowerShell logic
 * (installer/poc/host-network.ps1): this controller only runs it, validates
 * the inputs, and returns its JSON. It never changes Windows network
 * settings. The final bind/port is applied by the installer when services
 * (re)start; this endpoint only lists and assesses choices for the
 * signed-in administrator.
 *
 * The helper is spawned with raw proc_open rather than Symfony Process:
 * under the PHP built-in server launched from Git Bash, Symfony Process
 * builds the child environment from $_SERVER (Unix-style paths), which
 * makes powershell.exe fail to load managed PowerShell (error 8009001d).
 * proc_open inherits the real OS environment block and works in every SAPI.
 */
class HostNetworkController extends Controller
{
    private function powershellPath(): string
    {
        $configured = env('DCMS_POWERSHELL_EXE');
        if (is_string($configured) && $configured !== '') {
            return $configured;
        }

        $root = (string) (getenv('SystemRoot') ?: 'C:\\Windows');
        $candidate = rtrim($root, '\\') . '\\System32\\WindowsPowerShell\\v1.0\\powershell.exe';

        return file_exists($candidate) ? $candidate : 'powershell';
    }

    private function networkScriptPath(): string
    {
        return (string) (env('DCMS_HOST_NETWORK_SCRIPT')
            ?: base_path('../installer/poc/host-network.ps1'));
    }

    private function runNetworkScript(array $arguments): ?array
    {
        $command = array_merge([
            $this->powershellPath(),
            '-NoProfile',
            '-ExecutionPolicy', 'Bypass',
            '-File', $this->networkScriptPath(),
        ], $arguments);

        $descriptors = [
            ['pipe', 'r'],
            ['pipe', 'w'],
            ['pipe', 'w'],
        ];

        $process = @proc_open($command, $descriptors, $pipes);
        if (! is_resource($process)) {
            return null;
        }

        fclose($pipes[0]);
        stream_set_timeout($pipes[1], 30);
        $output = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        proc_close($process);

        $decoded = json_decode(is_string($output) ? $output : '', true);

        return is_array($decoded) ? $decoded : null;
    }

    public function choices(): JsonResponse
    {
        $choices = $this->runNetworkScript(['-ListOnly', '-Json']);
        if ($choices === null) {
            return response()->json([
                'message' => 'Network choices could not be read on this Host. Check that the Host network helper is installed.',
            ], 502);
        }

        return response()->json(['data' => ['choices' => $choices]]);
    }

    public function check(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'address' => ['required', 'string'],
            'port' => ['nullable', 'integer', 'min:1', 'max:65535'],
        ]);

        $address = trim($validated['address']);
        if (filter_var($address, FILTER_VALIDATE_IP) === false) {
            return response()->json([
                'message' => 'Enter a valid IP address from the list.',
                'errors' => ['address' => ['Enter a valid IP address from the list.']],
            ], 422);
        }

        $port = (int) ($validated['port'] ?? 8800);
        $assessment = $this->runNetworkScript([
            '-ChosenAddress', $address,
            '-Port', (string) $port,
            '-Json',
        ]);
        if ($assessment === null) {
            return response()->json([
                'message' => 'The network check could not run on this Host. Check that the Host network helper is installed.',
            ], 502);
        }

        // A successful assessment is the record that this Host's network was
        // configured; it feeds the setup checklist item in SetupStatus.
        if (($assessment['BelongsToHost'] ?? false) && ($assessment['PortAvailable'] ?? false)) {
            Institution::query()->whereKey(1)->update([
                'host_network_address' => $address,
                'host_network_port' => $port,
                'host_network_configured_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // The helper exits 1 (address not on this PC) or 2 (port busy) with
        // the assessment still in its JSON output; surface the assessment
        // itself with a 200 so the wizard can show the plain-word warnings.
        return response()->json(['data' => $assessment]);
    }
}
