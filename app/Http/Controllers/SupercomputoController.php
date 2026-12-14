<?php

namespace App\Http\Controllers;

use App\Models\Supercomputo;
use App\Models\SupercomputoMetric;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;

class SupercomputoController extends Controller
{
    public function show(string $slug): View
    {
        $machine = Supercomputo::where('slug', $slug)->firstOrFail();
        $latestMetric = $machine->latestMetric;
        $history = $machine->metrics()
            ->latest()
            ->take(20)
            ->get()
            ->reverse()
            ->values();

        return view('supercomputos.show', compact('machine', 'latestMetric', 'history'));
    }

    public function poll(string $slug): JsonResponse
    {
        $machine = Supercomputo::where('slug', $slug)->firstOrFail();

        $pingStats = $this->pingHost($machine->ip_address);
        $agentData = null;
        $agentReachable = false;

        try {
            $response = Http::timeout(2)->get("http://{$machine->ip_address}:{$machine->agent_port}/metrics");
            if ($response->successful()) {
                $agentData = $response->json();
                $agentReachable = is_array($agentData);
            }
        } catch (\Throwable $e) {
            $agentReachable = false;
        }

        if ($agentReachable) {
            $networkStatus = $this->determineNetworkStatus(
                $pingStats['latency_ms'],
                $pingStats['jitter_ms'],
                $pingStats['packet_loss']
            );

            $disks = $agentData['disks'] ?? [];
            $ramTotal = (float) ($agentData['ram_total_gb'] ?? 0);
            $ramUsed = (float) ($agentData['ram_used_gb'] ?? 0);
            $ramPercent = $ramTotal > 0 ? round(($ramUsed / $ramTotal) * 100, 2) : 0;

            $metric = SupercomputoMetric::create([
                'supercomputo_id' => $machine->id,
                'disks_count' => count($disks),
                'disks' => $disks,
                'ram_total_gb' => $ramTotal,
                'ram_used_gb' => $ramUsed,
                'ram_percent' => $ramPercent,
                'network_latency_ms' => $pingStats['latency_ms'] ?? ($agentData['network_latency_ms'] ?? 0),
                'network_jitter_ms' => $pingStats['jitter_ms'] ?? ($agentData['network_jitter_ms'] ?? 0),
                'network_packet_loss' => $pingStats['packet_loss'] ?? 0,
                'network_rx_mbps' => (float) ($agentData['network_rx_mbps'] ?? 0),
                'network_tx_mbps' => (float) ($agentData['network_tx_mbps'] ?? 0),
                'network_status' => $networkStatus,
                'processes' => $agentData['processes'] ?? [],
                'active_users' => $agentData['active_users'] ?? [],
                'is_simulated' => false,
            ]);

            $machine->update([
                'status' => $networkStatus === 'fluctuating' ? 'warning' : 'online',
                'last_seen_at' => now(),
            ]);

            return response()->json([
                'ok' => true,
                'reachable' => true,
                'machine' => $machine->fresh(),
                'metric' => $metric,
                'ping' => $pingStats,
            ]);
        }

        // Si el agente HTTP no responde, al menos reportamos el resultado del ping
        $machine->update([
            'status' => $pingStats['reachable'] ? 'warning' : 'offline',
            'last_seen_at' => $pingStats['reachable'] ? now() : $machine->last_seen_at,
        ]);

        return response()->json([
            'ok' => false,
            'reachable' => false,
            'ping' => $pingStats,
            'machine' => $machine->fresh(),
            'message' => "No se pudo conectar con el agente en {$machine->ip_address}:{$machine->agent_port}. " .
                ($pingStats['reachable']
                    ? "El equipo responde al ping ({$pingStats['latency_ms']} ms), pero el agente de métricas no está activo."
                    : "El equipo no responde al ping en la red."),
        ]);
    }

    public function simulate(string $slug): JsonResponse
    {
        $machine = Supercomputo::where('slug', $slug)->firstOrFail();

        $disks = [
            [
                'drive' => 'C:',
                'label' => 'Sistema NVMe',
                'total_gb' => 1000,
                'used_gb' => rand(320, 680),
                'free_gb' => 0,
                'health' => 'Saludable',
                'temp_c' => rand(36, 48),
            ],
            [
                'drive' => 'D:',
                'label' => 'Juegos / Datos SSD',
                'total_gb' => 2000,
                'used_gb' => rand(800, 1650),
                'free_gb' => 0,
                'health' => 'Saludable',
                'temp_c' => rand(34, 45),
            ],
            [
                'drive' => 'E:',
                'label' => 'Respaldo HDD',
                'total_gb' => 4000,
                'used_gb' => rand(1200, 3100),
                'free_gb' => 0,
                'health' => rand(1, 10) > 8 ? 'Advertencia' : 'Saludable',
                'temp_c' => rand(32, 42),
            ],
        ];

        foreach ($disks as &$disk) {
            $disk['free_gb'] = $disk['total_gb'] - $disk['used_gb'];
            $disk['percent'] = round(($disk['used_gb'] / $disk['total_gb']) * 100, 1);
        }

        $ramTotal = 64.0;
        $ramUsed = round(rand(140, 520) / 10, 2);
        $ramPercent = round(($ramUsed / $ramTotal) * 100, 2);

        $isFluctuating = rand(1, 10) > 7;
        $latency = $isFluctuating ? rand(45, 140) : rand(1, 8);
        $jitter = $isFluctuating ? rand(15, 45) : rand(0, 3);
        $packetLoss = $isFluctuating ? rand(2, 12) : 0;

        $metric = SupercomputoMetric::create([
            'supercomputo_id' => $machine->id,
            'disks_count' => count($disks),
            'disks' => $disks,
            'ram_total_gb' => $ramTotal,
            'ram_used_gb' => $ramUsed,
            'ram_percent' => $ramPercent,
            'network_latency_ms' => $latency,
            'network_jitter_ms' => $jitter,
            'network_packet_loss' => $packetLoss,
            'network_rx_mbps' => round(rand(10, 450) / 10, 2),
            'network_tx_mbps' => round(rand(5, 180) / 10, 2),
            'network_status' => $isFluctuating ? 'fluctuating' : 'stable',
            'processes' => [
                ['pid' => 4120, 'name' => 'blender.exe', 'cpu' => rand(15, 65), 'ram_mb' => rand(2400, 8200), 'user' => 'operador'],
                ['pid' => 8812, 'name' => 'python.exe', 'cpu' => rand(5, 35), 'ram_mb' => rand(850, 3400), 'user' => 'operador'],
                ['pid' => 2310, 'name' => 'chrome.exe', 'cpu' => rand(2, 12), 'ram_mb' => rand(900, 2200), 'user' => 'operador'],
                ['pid' => 1104, 'name' => 'svchost.exe', 'cpu' => rand(0, 3), 'ram_mb' => rand(120, 350), 'user' => 'SYSTEM'],
                ['pid' => 5590, 'name' => 'nvcontainer.exe', 'cpu' => rand(1, 6), 'ram_mb' => rand(180, 420), 'user' => 'SYSTEM'],
            ],
            'active_users' => [
                ['username' => 'operador', 'session' => 'Console', 'state' => 'Active', 'idle_time' => '0m'],
                ['username' => 'admin_remoto', 'session' => 'RDP-Tcp#0', 'state' => 'Active', 'idle_time' => '3m'],
            ],
            'is_simulated' => true,
        ]);

        $machine->update([
            'status' => $isFluctuating ? 'warning' : 'online',
            'last_seen_at' => now(),
        ]);

        return response()->json([
            'ok' => true,
            'machine' => $machine->fresh(),
            'metric' => $metric,
        ]);
    }

    private function pingHost(string $ip): array
    {
        if (!filter_var($ip, FILTER_VALIDATE_IP)) {
            return ['reachable' => false, 'latency_ms' => null, 'jitter_ms' => null, 'packet_loss' => 100];
        }

        $cmd = sprintf('ping -n 3 -w 800 %s', escapeshellarg($ip));
        $output = [];
        $exitCode = 1;
        @exec($cmd, $output, $exitCode);
        $text = implode("\n", $output);

        $loss = 100.0;
        if (preg_match('/\((\d+)%\s*(?:loss|perdidos)\)/i', $text, $m)) {
            $loss = (float) $m[1];
        } elseif ($exitCode === 0) {
            $loss = 0.0;
        }

        preg_match_all('/(?:time|tiempo)[=<]\s*(\d+)\s*ms/i', $text, $times);
        $latencies = array_map('floatval', $times[1] ?? []);

        if (empty($latencies)) {
            return [
                'reachable' => $loss < 100,
                'latency_ms' => null,
                'jitter_ms' => null,
                'packet_loss' => $loss,
            ];
        }

        $avg = round(array_sum($latencies) / count($latencies), 2);
        $jitter = count($latencies) > 1
            ? round(max($latencies) - min($latencies), 2)
            : 0.0;

        return [
            'reachable' => true,
            'latency_ms' => $avg,
            'jitter_ms' => $jitter,
            'packet_loss' => $loss,
        ];
    }

    private function determineNetworkStatus(?float $latency, ?float $jitter, float $loss): string
    {
        if ($loss >= 100 || $latency === null) {
            return 'offline';
        }
        if ($loss > 0 || $latency > 35 || ($jitter !== null && $jitter > 15)) {
            return 'fluctuating';
        }

        return 'stable';
    }
}
