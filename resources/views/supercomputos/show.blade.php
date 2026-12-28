@extends('layouts.app')

@section('title', 'Monitoreo: ' . $machine->name)

@section('content')
<div class="page-header d-print-none mb-3">
    <div class="row align-items-center">
        <div class="col">
            <h2 class="page-title d-flex align-items-center gap-2">
                <i class="ti ti-device-desktop-analytics text-primary"></i>
                Monitoreo de Supercómputo
            </h2>
        </div>
        <div class="col-auto ms-auto d-print-none">
            <div class="btn-list">
                <button type="button" class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#modal-alerts">
                    <i class="ti ti-alert-triangle me-1"></i> Alertas
                    @if($alerts->count() > 0)
                        <span class="badge bg-white text-warning ms-1">{{ $alerts->count() }}</span>
                    @endif
                </button>
                @can('consultar-supercomputo')
                <button type="button" class="btn btn-success" id="btn-poll-machine">
                    <i class="ti ti-refresh me-1"></i> Consultar Ahora
                </button>
                @endcan
                @can('simular-supercomputo')
                <button type="button" class="btn btn-success" id="btn-simulate-machine">
                    <i class="ti ti-flask me-1"></i> Simular Datos
                </button>
                @endcan
            </div>
        </div>
    </div>
</div>

@php
    $machineColors = [
        'lovelace' => 'linear-gradient(135deg, #206bc4 0%, #4299e1 100%)', // Azul
        'hayford'  => 'linear-gradient(135deg, #2fb344 0%, #51cf66 100%)', // Verde
        'turing'   => 'linear-gradient(135deg, #f59f00 0%, #fcc419 100%)', // Amarillo
        'humboldt' => 'linear-gradient(135deg, #d63939 0%, #ff6b6b 100%)', // Rojo
    ];
    $machineGradient = $machineColors[$machine->slug] ?? 'linear-gradient(135deg, #206bc4 0%, #4299e1 100%)';
@endphp

<div class="row row-cards mb-3">
    <!-- Columna Izquierda: Equipo + Imagen Grande -->
    <div class="col-lg-3 d-flex">
        <div class="card w-100">
            <div class="card-header text-white" style="background: {{ $machineGradient }};">
                <h3 class="card-title text-white"><i class="ti ti-photo me-2"></i>Equipo {{ $machine->name }}</h3>
            </div>
            <div class="card-body p-2 d-flex flex-column align-items-center justify-content-between">
                <div class="flex-grow-1 d-flex align-items-center justify-content-center w-100">
                    <img src="{{ asset('images/supercomputo-ref.png') }}"
                         alt="Imagen referencial {{ $machine->name }}"
                         class="img-fluid"
                         style="max-height: 360px; width: 100%; object-fit: contain; transform: scale(1.15);">
                </div>
                <div class="w-100 text-center border-top pt-2 mt-2">
                    <div class="text-muted small fw-bold">SUPERCOMPUTO · IP {{ $machine->ip_address }}</div>
                    <div class="h3 mb-1 mt-1 d-flex align-items-center justify-content-center gap-2">
                        @php
                            $pingBtnClass = match($machine->status) {
                                'online' => 'btn-success',
                                'warning' => 'btn-warning',
                                default => 'btn-danger',
                            };
                            $pingBtnIcon = match($machine->status) {
                                'online' => 'ti-wifi',
                                'warning' => 'ti-plug-connected',
                                default => 'ti-wifi-off',
                            };
                        @endphp
                        @can('validar-conexion-supercomputo')
                        <button type="button" class="btn {{ $pingBtnClass }} btn-sm px-2 py-1" id="btn-ping-machine" title="Validar conexión con {{ $machine->name }}">
                            <i class="ti {{ $pingBtnIcon }}"></i>
                        </button>
                        @endcan
                        {{ $machine->name }}
                        @if($machine->status === 'online')
                            <span class="badge bg-success-lt">En línea</span>
                        @elseif($machine->status === 'warning')
                            <span class="badge bg-warning-lt">Fluctuación / Alerta</span>
                        @else
                            <span class="badge bg-danger-lt">Desconectado</span>
                        @endif
                    </div>
                    @if($latestMetric && $latestMetric->is_simulated)
                        <div class="mb-1"><span class="badge bg-azure-lt">Datos Simulados</span></div>
                    @endif
                    <div class="text-muted small">
                        Última actualización: {{ $machine->last_seen_at ? $machine->last_seen_at->diffForHumans() : 'Sin registros aún' }}
                    </div>
                    <div class="text-start border-top pt-2 mt-2 small">
                        <div class="mb-2">
                            <i class="ti ti-cpu text-azure me-1"></i>
                            <strong class="text-dark">Procesador:</strong>
                            <span class="badge bg-azure-lt text-wrap text-start mt-1">{{ $machine->cpu_info ?? 'Sin detectar' }}</span>
                        </div>
                        <div class="mb-2">
                            <i class="ti ti-device-gamepad-2 text-green me-1"></i>
                            <strong class="text-dark">Gráfica:</strong>
                            <span class="badge bg-green-lt text-wrap text-start mt-1">{{ $machine->gpu_info ?? 'Sin detectar' }}</span>
                        </div>
                        <div>
                            <i class="ti ti-server-2 text-purple me-1"></i>
                            <strong class="text-dark">Tipo RAM:</strong>
                            <span class="badge bg-purple-lt">{{ $machine->ram_type ?? 'Sin detectar' }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Columna Derecha: 4 KPIs arriba + Discos y Red abajo -->
    <div class="col-lg-9">
        <!-- KPIs Principales -->
        <div class="row row-deck row-cards mb-3">
            <div class="col-sm-6 col-xl-3">
                <div class="card text-white border-0 shadow-sm" style="background: linear-gradient(135deg, #206bc4 0%, #4299e1 100%);">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="subheader text-white-50">Discos Conectados</div>
                            <i class="ti ti-disc ms-auto text-white fs-2"></i>
                        </div>
                        <div class="h1 mb-2 text-white">{{ $latestMetric->disks_count ?? 0 }}</div>
                        <div class="text-white-50 small">
                            @php
                                $disks = $latestMetric->disks ?? [];
                                $healthy = collect($disks)->where('health', 'Saludable')->count();
                            @endphp
                            {{ $healthy }} particiones saludables / {{ count($disks) }} detectadas
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3">
                <div class="card text-white border-0 shadow-sm" style="background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="subheader text-white-50">Memoria RAM</div>
                            <i class="ti ti-cpu ms-auto text-white fs-2"></i>
                        </div>
                        <div class="h1 mb-2 text-white">
                            {{ number_format($latestMetric->ram_used_gb ?? 0, 1) }}
                            <span class="fs-4 text-white-50">/ {{ number_format($latestMetric->ram_total_gb ?? 0, 0) }} GB</span>
                        </div>
                        <div class="progress progress-sm bg-white-10">
                            @php $ramPct = $latestMetric->ram_percent ?? 0; @endphp
                            <div class="progress-bar {{ $ramPct > 85 ? 'bg-danger' : ($ramPct > 65 ? 'bg-warning' : 'bg-white') }}"
                                 style="width: {{ $ramPct }}%" role="progressbar"></div>
                        </div>
                        <div class="text-white-50 small mt-1">{{ number_format($ramPct, 1) }}% en uso</div>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3">
                <div class="card text-white border-0 shadow-sm" style="background: linear-gradient(135deg, #0ea5e9 0%, #06b6d4 100%);">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="subheader text-white-50">Estado de Red</div>
                            <i class="ti ti-wifi ms-auto text-white fs-2"></i>
                        </div>
                        @php $netStatus = $latestMetric->network_status ?? 'offline'; @endphp
                        <div class="h2 mb-2 text-white">
                            @if($netStatus === 'stable')
                                <span>Estable</span>
                            @elseif($netStatus === 'fluctuating')
                                <span class="text-warning">Fluctuando</span>
                            @else
                                <span>Sin conexión</span>
                            @endif
                        </div>
                        <div class="text-white-50 small">
                            Latencia: <strong class="text-white">{{ $latestMetric->network_latency_ms ?? '--' }} ms</strong> ·
                            Jitter: <strong class="text-white">{{ $latestMetric->network_jitter_ms ?? '--' }} ms</strong> ·
                            Pérdida: <strong class="text-white">{{ $latestMetric->network_packet_loss ?? 0 }}%</strong>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3">
                <div class="card text-white border-0 shadow-sm" style="background: linear-gradient(135deg, #ae3ec9 0%, #d6336c 100%);">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="subheader text-white-50">Usuarios Activos</div>
                            <i class="ti ti-users ms-auto text-white fs-2"></i>
                        </div>
                        @php $activeUsers = $latestMetric->active_users ?? []; @endphp
                        <div class="h1 mb-2 text-white">{{ count($activeUsers) }}</div>
                        <div class="text-white-50 small">
                            {{ count($latestMetric->processes ?? []) }} procesos monitoreados
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Discos y Gráfica de Red -->
        <div class="row row-deck row-cards">
            <div class="col-lg-6">
        <div class="card">
            <div class="card-header" style="background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);">
                <h3 class="card-title text-dark"><i class="ti ti-hard-drive me-2 text-primary"></i>Estado de los Discos</h3>
            </div>
            <div class="table-responsive">
                <table class="table table-vcenter card-table">
                    <thead>
                        <tr>
                            <th>Unidad</th>
                            <th>Etiqueta</th>
                            <th>Uso</th>
                            <th>Temp</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($disks as $disk)
                        <tr>
                            <td><strong>{{ $disk['drive'] ?? '-' }}</strong></td>
                            <td class="text-muted">{{ $disk['label'] ?? 'Disco' }}</td>
                            <td style="min-width: 150px;">
                                <div class="small mb-1">
                                    {{ $disk['used_gb'] ?? 0 }} / {{ $disk['total_gb'] ?? 0 }} GB ({{ $disk['percent'] ?? 0 }}%)
                                </div>
                                <div class="progress progress-sm">
                                    <div class="progress-bar {{ ($disk['percent'] ?? 0) > 85 ? 'bg-danger' : 'bg-primary' }}"
                                         style="width: {{ $disk['percent'] ?? 0 }}%"></div>
                                </div>
                            </td>
                            <td>{{ $disk['temp_c'] ?? '--' }} °C</td>
                            <td>
                                @if(($disk['health'] ?? '') === 'Saludable')
                                    <span class="badge bg-success-lt">Saludable</span>
                                @else
                                    <span class="badge bg-warning-lt">{{ $disk['health'] ?? 'Revisar' }}</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">
                                No hay datos de discos aún. Presiona <strong>Consultar Ahora</strong> o <strong>Simular Datos</strong>.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card">
            <div class="card-header" style="background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);">
                <h3 class="card-title text-dark"><i class="ti ti-activity-heartbeat me-2 text-azure"></i>Fluctuaciones de Red (Latencia y Jitter)</h3>
                <div class="card-actions text-muted small">
                    RX: {{ $latestMetric->network_rx_mbps ?? 0 }} Mbps · TX: {{ $latestMetric->network_tx_mbps ?? 0 }} Mbps
                </div>
            </div>
            <div class="card-body">
                <canvas id="networkChart" height="190"></canvas>
            </div>
        </div>
    </div>
        </div>
    </div>
</div>

<!-- Procesos y Usuarios Activos -->
<div class="row row-deck row-cards">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header" style="background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);">
                <h3 class="card-title text-dark"><i class="ti ti-list-details me-2 text-warning"></i>Procesos Ejecutados</h3>
            </div>
            <div class="table-responsive">
                <table class="table table-vcenter card-table table-striped">
                    <thead>
                        <tr>
                            <th>PID</th>
                            <th>Proceso</th>
                            <th>Usuario</th>
                            <th>CPU</th>
                            <th>RAM</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($latestMetric->processes ?? [] as $proc)
                        <tr>
                            <td class="text-muted">{{ $proc['pid'] ?? '-' }}</td>
                            <td><strong>{{ $proc['name'] ?? '-' }}</strong></td>
                            <td>{{ $proc['user'] ?? '-' }}</td>
                            <td>{{ $proc['cpu'] ?? 0 }}%</td>
                            <td>{{ number_format($proc['ram_mb'] ?? 0, 0) }} MB</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">Sin procesos registrados.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center" style="background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);">
                <h3 class="card-title text-dark"><i class="ti ti-user-check me-2 text-purple"></i>Usuarios Activos</h3>
                @php
                    $hasRdp = collect($activeUsers)->contains(fn($u) => stripos($u['session'] ?? '', 'rdp') !== false);
                @endphp
                @if(!$hasRdp)
                    <span class="badge bg-secondary-lt">Sin conexión RDP</span>
                @endif
            </div>
            <div class="table-responsive">
                <table class="table table-vcenter card-table">
                    <thead>
                        <tr>
                            <th>Usuario</th>
                            <th>Sesión</th>
                            <th>Estado</th>
                            <th>Inactivo</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($activeUsers as $u)
                        <tr>
                            <td><strong>{{ $u['username'] ?? '-' }}</strong></td>
                            <td class="text-muted">
                                {{ $u['session'] ?? '-' }}
                                @if(stripos($u['session'] ?? '', 'rdp') !== false)
                                    <span class="badge bg-azure-lt ms-1">Escritorio Remoto</span>
                                @elseif(stripos($u['session'] ?? '', 'console') !== false)
                                    <span class="badge bg-secondary-lt ms-1">Local</span>
                                @else
                                    <span class="badge bg-secondary-lt ms-1">Sin RDP</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-success-lt">{{ $u['state'] ?? 'Active' }}</span>
                            </td>
                            <td class="text-muted">{{ $u['idle_time'] ?? '0m' }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="text-center text-muted py-4">Sin usuarios activos registrados.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<!-- Modal de Alertas y Errores -->
<div class="modal modal-blur fade" id="modal-alerts" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="ti ti-alert-triangle me-2 text-warning"></i>Historial de Alertas y Errores — {{ $machine->name }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table table-vcenter table-striped w-100" id="alertsTable">
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Nivel</th>
                                <th>Título</th>
                                <th class="text-end">Detalle</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($alerts as $alert)
                            <tr>
                                <td>{{ $alert->created_at->format('d/m/Y H:i:s') }}</td>
                                <td>
                                    @if($alert->level === 'danger')
                                        <span class="badge bg-danger-lt">Error / Desconectado</span>
                                    @else
                                        <span class="badge bg-warning-lt">Alerta</span>
                                    @endif
                                </td>
                                <td><strong>{{ $alert->title }}</strong></td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-success btn-sm btn-view-alert-detail"
                                            data-title="{{ $alert->title }}"
                                            data-date="{{ $alert->created_at->format('d/m/Y H:i:s') }}"
                                            data-level="{{ $alert->level }}"
                                            data-message="{{ $alert->message }}">
                                        <i class="ti ti-eye me-1"></i> Ver detalle
                                    </button>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-danger" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('js')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css">
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof $ !== 'undefined' && $.fn.DataTable) {
        $('#alertsTable').DataTable({
            order: [[0, 'desc']],
            language: {
                url: '//cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json'
            }
        });
    }

    document.querySelectorAll('.btn-view-alert-detail').forEach(btn => {
        btn.addEventListener('click', function () {
            Swal.fire({
                icon: this.dataset.level === 'danger' ? 'error' : 'warning',
                title: this.dataset.title,
                html: `<div class="text-start">
                        <p class="text-muted small mb-2"><strong>Fecha:</strong> ${this.dataset.date}</p>
                        <div class="p-3 bg-light rounded border">${this.dataset.message}</div>
                       </div>`,
                confirmButtonText: 'Aceptar',
                confirmButtonColor: '#2fb344'
            });
        });
    });
    const historyData = @json($history);
    const ctx = document.getElementById('networkChart');
    if (ctx && typeof Chart !== 'undefined') {
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: historyData.map(m => new Date(m.created_at).toLocaleTimeString()),
                datasets: [
                    {
                        label: 'Latencia (ms)',
                        data: historyData.map(m => m.network_latency_ms ?? 0),
                        borderColor: '#206bc4',
                        backgroundColor: 'rgba(32, 107, 196, 0.1)',
                        tension: 0.3,
                        fill: true
                    },
                    {
                        label: 'Jitter (ms)',
                        data: historyData.map(m => m.network_jitter_ms ?? 0),
                        borderColor: '#f59f00',
                        backgroundColor: 'rgba(245, 159, 0, 0.1)',
                        tension: 0.3,
                        fill: false
                    }
                ]
            },
            options: {
                responsive: true,
                plugins: { legend: { position: 'top' } },
                scales: { y: { beginAtZero: true } }
            }
        });
    }

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

    document.getElementById('btn-poll-machine')?.addEventListener('click', async function () {
        Swal.fire({
            title: 'Consultando {{ $machine->name }}...',
            text: 'Verificando conexión en {{ $machine->ip_address }}',
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading()
        });

        try {
            const res = await fetch("{{ route('supercomputos.poll', $machine->slug) }}", {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
            });
            const data = await res.json();

            if (data.ok) {
                Swal.fire({
                    icon: 'success',
                    title: 'Métricas actualizadas',
                    text: 'Datos obtenidos en tiempo real desde {{ $machine->name }}.',
                    confirmButtonText: 'Aceptar'
                }).then(() => window.location.reload());
            } else {
                Swal.fire({
                    icon: 'warning',
                    title: 'Agente no disponible',
                    text: data.message || 'No se pudo obtener respuesta del agente.',
                    confirmButtonText: 'Entendido'
                });
            }
        } catch (err) {
            Swal.fire({ icon: 'error', title: 'Error', text: 'Error de comunicación con el servidor.' });
        }
    });

    document.getElementById('btn-ping-machine')?.addEventListener('click', async function () {
        Swal.fire({
            title: 'Validando conexión con {{ $machine->name }}...',
            text: 'Haciendo ping a {{ $machine->ip_address }}',
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading()
        });

        try {
            const res = await fetch("{{ route('supercomputos.ping', $machine->slug) }}", {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
            });
            const data = await res.json();
            const p = data.ping || {};

            if (data.ok) {
                const portInfo = data.validated_port
                    ? `<strong>Validación alternativa (Ping bloqueado):</strong> Puerto ${data.validated_port} (RDP) Abierto<br>`
                    : `<strong>Latencia:</strong> ${p.latency_ms ?? '--'} ms · <strong>Jitter:</strong> ${p.jitter_ms ?? '--'} ms · <strong>Pérdida:</strong> ${p.packet_loss ?? 0}%<br>`;

                Swal.fire({
                    icon: data.agent_online ? 'success' : 'warning',
                    title: data.agent_online ? 'Conexión exitosa' : 'Equipo alcanzable (sin agente)',
                    html: `<strong>IP:</strong> {{ $machine->ip_address }}<br>` +
                          portInfo +
                          `<strong>Agente (puerto {{ $machine->agent_port }}):</strong> ${data.agent_online ? 'Activo' : 'Inactivo'}`,
                    confirmButtonText: 'Aceptar'
                }).then(() => window.location.reload());
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Sin conexión',
                    text: 'El equipo {{ $machine->name }} ({{ $machine->ip_address }}) no responde al ping.',
                    confirmButtonText: 'Entendido'
                }).then(() => window.location.reload());
            }
        } catch (err) {
            Swal.fire({ icon: 'error', title: 'Error', text: 'Error al validar la conexión.' });
        }
    });

    document.getElementById('btn-create-machine')?.addEventListener('click', async function () {
        const { value: formValues } = await Swal.fire({
            title: 'Agregar Nuevo Equipo',
            html: `
                <div class="text-start">
                    <label class="form-label">Nombre del Equipo</label>
                    <input id="swal-new-name" class="form-control mb-2" placeholder="Ej: EINSTEIN">
                    <label class="form-label">Dirección IP</label>
                    <input id="swal-new-ip" class="form-control mb-2" placeholder="Ej: 192.168.88.11">
                    <label class="form-label">Puerto del Agente</label>
                    <input id="swal-new-port" type="number" class="form-control" value="9100">
                </div>
            `,
            showCancelButton: true,
            confirmButtonText: 'Crear Equipo',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#2fb344',
            cancelButtonColor: '#d63939',
            preConfirm: () => {
                const name = document.getElementById('swal-new-name').value.trim();
                const ip = document.getElementById('swal-new-ip').value.trim();
                const port = document.getElementById('swal-new-port').value || 9100;
                if (!name || !ip) {
                    Swal.showValidationMessage('Nombre e IP son obligatorios');
                    return false;
                }
                return { name, ip_address: ip, agent_port: port };
            }
        });

        if (formValues) {
            const res = await fetch("{{ route('supercomputos.store') }}", {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken, 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify(formValues)
            });
            const data = await res.json();
            if (data.ok) {
                Swal.fire({ icon: 'success', title: 'Equipo creado', text: 'Se generó el menú y su permiso automáticamente.', confirmButtonColor: '#2fb344' })
                    .then(() => window.location.href = data.redirect);
            } else {
                Swal.fire({ icon: 'error', title: 'Error', text: data.message || 'No se pudo crear el equipo.', confirmButtonColor: '#2fb344' });
            }
        }
    });

    document.getElementById('btn-edit-machine')?.addEventListener('click', async function () {
        const { value: formValues } = await Swal.fire({
            title: 'Editar {{ $machine->name }}',
            html: `
                <div class="text-start">
                    <label class="form-label">Nombre del Equipo</label>
                    <input id="swal-edit-name" class="form-control mb-2" value="{{ $machine->name }}">
                    <label class="form-label">Dirección IP</label>
                    <input id="swal-edit-ip" class="form-control mb-2" value="{{ $machine->ip_address }}">
                    <label class="form-label">Puerto del Agente</label>
                    <input id="swal-edit-port" type="number" class="form-control" value="{{ $machine->agent_port }}">
                </div>
            `,
            showCancelButton: true,
            confirmButtonText: 'Guardar Cambios',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#2fb344',
            cancelButtonColor: '#d63939',
            preConfirm: () => {
                const name = document.getElementById('swal-edit-name').value.trim();
                const ip = document.getElementById('swal-edit-ip').value.trim();
                const port = document.getElementById('swal-edit-port').value || 9100;
                if (!name || !ip) {
                    Swal.showValidationMessage('Nombre e IP son obligatorios');
                    return false;
                }
                return { name, ip_address: ip, agent_port: port };
            }
        });

        if (formValues) {
            const res = await fetch("{{ route('supercomputos.update', $machine->slug) }}", {
                method: 'PUT',
                headers: { 'X-CSRF-TOKEN': csrfToken, 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify(formValues)
            });
            const data = await res.json();
            if (data.ok) {
                Swal.fire({ icon: 'success', title: 'Equipo actualizado', confirmButtonColor: '#2fb344' })
                    .then(() => window.location.reload());
            } else {
                Swal.fire({ icon: 'error', title: 'Error', text: data.message || 'No se pudo actualizar.', confirmButtonColor: '#2fb344' });
            }
        }
    });

    document.getElementById('btn-simulate-machine')?.addEventListener('click', async function () {
        Swal.fire({
            title: 'Simulando datos para {{ $machine->name }}...',
            text: 'Generando métricas de discos, RAM, red, procesos y usuarios',
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading()
        });

        try {
            const res = await fetch("{{ route('supercomputos.simulate', $machine->slug) }}", {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
            });
            const data = await res.json();
            if (data.ok) {
                Swal.fire({
                    icon: 'success',
                    title: 'Simulación generada',
                    text: 'Se registraron métricas de prueba para {{ $machine->name }}.',
                    confirmButtonText: 'Aceptar'
                }).then(() => window.location.reload());
            } else {
                Swal.fire({ icon: 'error', title: 'Error', text: 'No se pudo generar la simulación.' });
            }
        } catch (err) {
            Swal.fire({ icon: 'error', title: 'Error', text: 'Error de comunicación con el servidor.' });
        }
    });
});
</script>
@endpush
