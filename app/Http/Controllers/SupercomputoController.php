<?php

namespace App\Http\Controllers;

use App\Models\Supercomputo;
use App\Models\SupercomputoAlert;
use App\Models\SupercomputoMetric;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class SupercomputoController extends Controller
{
    public function index(): View
    {
        $machines = Supercomputo::orderBy('id')->get();
        return view('config.supercomputos.index', compact('machines'));
    }

    public function show(string $slug): View
    {
        $machine = Supercomputo::where('slug', $slug)->firstOrFail();
        abort_unless(auth()->user()->can('ver-supercomputo-' . $machine->slug), 403);
        $latestMetric = $machine->latestMetric;
        $history = $machine->metrics()
            ->latest()
            ->take(20)
            ->get()
            ->reverse()
            ->values();

        $alerts = $machine->alerts()->take(100)->get();

        return view('supercomputos.show', compact('machine', 'latestMetric', 'history', 'alerts'));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:50|unique:supercomputos,name',
            'ip_address' => 'required|ip',
            'agent_port' => 'nullable|integer|min:1|max:65535',
            'description' => 'nullable|string|max:255',
        ]);

        $slug = Str::slug($data['name']);
        $machine = Supercomputo::create([
            'name' => strtoupper($data['name']),
            'slug' => $slug,
            'ip_address' => $data['ip_address'],
            'agent_port' => $data['agent_port'] ?? 9100,
            'description' => $data['description'] ?? null,
            'status' => 'offline',
        ]);

        $perm = Permission::firstOrCreate(
            ['name' => 'ver-supercomputo-' . $slug, 'guard_name' => 'web'],
            ['module' => 'Supercómputos', 'description' => 'Ver menú y monitoreo de ' . $machine->name]
        );
        foreach (Role::all() as $role) {
            $role->givePermissionTo($perm);
        }

        return response()->json([
            'ok' => true,
            'redirect' => route('supercomputos.show', $slug),
            'machine' => $machine,
        ]);
    }

    public function update(Request $request, string $slug): JsonResponse
    {
        $machine = Supercomputo::where('slug', $slug)->firstOrFail();
        $data = $request->validate([
            'name' => 'required|string|max:50|unique:supercomputos,name,' . $machine->id,
            'ip_address' => 'required|ip',
            'agent_port' => 'nullable|integer|min:1|max:65535',
            'description' => 'nullable|string|max:255',
        ]);

        $machine->update([
            'name' => strtoupper($data['name']),
            'ip_address' => $data['ip_address'],
            'agent_port' => $data['agent_port'] ?? 9100,
            'description' => $data['description'] ?? null,
        ]);

        return response()->json(['ok' => true, 'machine' => $machine]);
    }

    public function destroy(string $slug): JsonResponse
    {
        $machine = Supercomputo::where('slug', $slug)->firstOrFail();
        Permission::where('name', 'ver-supercomputo-' . $machine->slug)->delete();
        $machine->delete();

        return response()->json(['ok' => true, 'redirect' => route('dashboard')]);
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
                'disks_count' => (int) ($agentData['physical_disks_count'] ?? count($disks)),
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
                'cpu_info' => $agentData['cpu_info'] ?? $machine->cpu_info,
                'gpu_info' => $agentData['gpu_info'] ?? $machine->gpu_info,
                'ram_type' => $agentData['ram_type'] ?? $machine->ram_type,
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

    public function ping(string $slug): JsonResponse
    {
        $machine = Supercomputo::where('slug', $slug)->firstOrFail();
        $pingStats = $this->pingHost($machine->ip_address);

        $rdpOpen = false;
        if (!$pingStats['reachable']) {
            $fp = @fsockopen($machine->ip_address, 3389, $errno, $errstr, 2);
            if ($fp) {
                $rdpOpen = true;
                fclose($fp);
            }
        }

        $reachable = $pingStats['reachable'] || $rdpOpen;

        $agentOnline = false;
        if ($reachable) {
            try {
                $res = Http::timeout(2)->get("http://{$machine->ip_address}:{$machine->agent_port}/metrics");
                $agentOnline = $res->successful();
            } catch (\Throwable $e) {
                $agentOnline = false;
            }
        }

        $status = $agentOnline
            ? ($this->determineNetworkStatus($pingStats['latency_ms'], $pingStats['jitter_ms'], $pingStats['packet_loss']) === 'fluctuating' ? 'warning' : 'online')
            : ($reachable ? 'warning' : 'offline');

        $machine->update([
            'status' => $status,
            'last_seen_at' => $reachable ? now() : $machine->last_seen_at,
        ]);

        return response()->json([
            'ok' => $reachable,
            'rdp_open' => $rdpOpen,
            'validated_port' => $rdpOpen ? 3389 : null,
            'agent_online' => $agentOnline,
            'ping' => $pingStats,
            'machine' => $machine->fresh(),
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
