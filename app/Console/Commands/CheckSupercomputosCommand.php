<?php

namespace App\Console\Commands;

use App\Models\Supercomputo;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class CheckSupercomputosCommand extends Command
{
    protected $signature = 'supercomputos:check';
    protected $description = 'Verifica cada 5 minutos la conexión de todos los supercómputos';

    public function handle(): int
    {
        $machines = Supercomputo::all();

        foreach ($machines as $machine) {
            $reachable = $this->pingHost($machine->ip_address);

            if (!$reachable) {
                $fp = @fsockopen($machine->ip_address, 3389, $errno, $errstr, 2);
                if ($fp) {
                    $reachable = true;
                    fclose($fp);
                }
            }

            $agentOnline = false;
            if ($reachable) {
                try {
                    $res = Http::timeout(2)->get("http://{$machine->ip_address}:{$machine->agent_port}/metrics");
                    $agentOnline = $res->successful();
                } catch (\Throwable $e) {
                    $agentOnline = false;
                }
            }

            $status = $agentOnline ? 'online' : ($reachable ? 'warning' : 'offline');

            $machine->update([
                'status' => $status,
                'last_seen_at' => $reachable ? now() : $machine->last_seen_at,
            ]);

            $this->info("{$machine->name} ({$machine->ip_address}): {$status}");
        }

        return self::SUCCESS;
    }

    private function pingHost(string $ip): bool
    {
        if (!filter_var($ip, FILTER_VALIDATE_IP)) {
            return false;
        }
        $cmd = sprintf('ping -n 2 -w 800 %s', escapeshellarg($ip));
        $output = [];
        $exitCode = 1;
        @exec($cmd, $output, $exitCode);
        return $exitCode === 0;
    }
}
