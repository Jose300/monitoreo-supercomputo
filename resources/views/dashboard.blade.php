@extends('layouts.app')

@section('title', 'Resumen general')

@section('content')
<div class="row row-deck row-cards">
    <!-- Welcome Card -->
    <div class="col-12">
        <div class="card card-md border-0 shadow-sm overflow-hidden">
            <div class="row g-0">
                <div class="col-8">
                    <div class="card-body">
                        <h2 class="h1 mb-3">¡Bienvenido de nuevo, {{ auth()->user()->name }}!</h2>
                        <p class="text-secondary">Sistema de monitoreo de supercómputos. Supervisa el estado, red, discos, memoria y usuarios activos de cada equipo en tiempo real.</p>
                    </div>
                </div>
                <div class="col-4 d-none d-md-flex align-items-center justify-content-center bg-primary-lt">
                    <div class="p-4" style="transform: scale(2.4);">
                        <x-logo />
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Mapa DinÃ¡mico de Conexiones de SupercÃ³mputos -->
    @php
        $topoMachines = \App\Models\Supercomputo::orderBy('id')->get();
        $totalMachines = max($topoMachines->count(), 1);
    @endphp
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center" style="background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);">
                <h3 class="card-title text-dark"><i class="ti ti-topology-star-3 me-2 text-primary"></i>Topología Dinámica de Conexiones</h3>
                <div class="d-flex gap-3 small">
                    <span><span class="badge bg-success me-1">&nbsp;</span> En línea</span>
                    <span><span class="badge bg-warning me-1">&nbsp;</span> Alerta / Sin agente</span>
                    <span><span class="badge bg-danger me-1">&nbsp;</span> Desconectado</span>
                </div>
            </div>
            <div class="card-body p-3">
                <style>
                    @keyframes flowDash {
                        to { stroke-dashoffset: -24; }
                    }
                    .conn-online {
                        stroke: #2fb344;
                        stroke-width: 3;
                        stroke-dasharray: 8 4;
                        animation: flowDash 0.9s linear infinite;
                    }
                    .conn-warning {
                        stroke: #f59f00;
                        stroke-width: 2.5;
                        stroke-dasharray: 6 6;
                        animation: flowDash 1.8s linear infinite;
                    }
                    .conn-offline {
                        stroke: #d63939;
                        stroke-width: 2;
                        stroke-dasharray: 4 6;
                        opacity: 0.65;
                    }
                </style>
                <div class="w-100 overflow-auto">
                    <svg viewBox="0 0 900 340" class="w-100" style="min-width: 650px; max-height: 400px;">
                        <!-- LÃ­neas de conexiÃ³n desde el Servidor Central (450, 55) hacia cada equipo -->
                        @foreach($topoMachines as $i => $tm)
                            @php
                                $step = 900 / ($totalMachines + 1);
                                $x = $step * ($i + 1);
                                $y = 205;
                                $lineClass = $tm->status === 'online' ? 'conn-online' : ($tm->status === 'warning' ? 'conn-warning' : 'conn-offline');
                            @endphp
                            <line x1="450" y1="68" x2="{{ $x }}" y2="{{ $y - 32 }}" class="{{ $lineClass }}" />
                        @endforeach

                        <!-- Nodo Central: Servidor de Monitoreo -->
                        <g transform="translate(450, 45)">
                            <rect x="-95" y="-26" width="190" height="52" rx="10" fill="#206bc4" />
                            <text x="0" y="-3" text-anchor="middle" fill="#ffffff" font-size="13" font-weight="bold">SERVIDOR CENTRAL</text>
                            <text x="0" y="14" text-anchor="middle" fill="#dbeafe" font-size="11">Monitoreo en Red</text>
                        </g>

                        <!-- Nodos de cada SupercÃ³mputo -->
                        @foreach($topoMachines as $i => $tm)
                            @php
                                $step = 900 / ($totalMachines + 1);
                                $x = $step * ($i + 1);
                                $y = 205;
                                $bg = $tm->status === 'online' ? '#2fb344' : ($tm->status === 'warning' ? '#f59f00' : '#d63939');
                                $statusLabel = $tm->status === 'online' ? 'En línea' : ($tm->status === 'warning' ? 'Alerta' : 'Desconectado');
                            @endphp
                            <a href="{{ route('supercomputos.show', $tm->slug) }}">
                                <g transform="translate({{ $x }}, {{ $y }})" style="cursor: pointer;">
                                    <rect x="-78" y="-32" width="156" height="68" rx="10" fill="#ffffff" stroke="{{ $bg }}" stroke-width="2.5" />
                                    <circle cx="-58" cy="-12" r="6" fill="{{ $bg }}" />
                                    <text x="5" y="-8" text-anchor="middle" fill="#1e293b" font-size="13" font-weight="bold">{{ $tm->name }}</text>
                                    <text x="0" y="10" text-anchor="middle" fill="#64748b" font-size="11">{{ $tm->ip_address }}</text>
                                    <text x="0" y="27" text-anchor="middle" fill="{{ $bg }}" font-size="11" font-weight="bold">{{ $statusLabel }}</text>
                                    <image href="{{ asset('images/supercomputo-ref.png') }}" x="-32" y="42" width="64" height="64" preserveAspectRatio="xMidYMid meet" />
                                </g>
                            </a>
                        @endforeach
                    </svg>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection
