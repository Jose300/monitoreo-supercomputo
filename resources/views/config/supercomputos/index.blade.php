@extends('layouts.app')

@section('title', 'Gestión de Supercómputos')

@section('content')
<div class="page-header d-print-none mb-3">
    <div class="row align-items-center">
        <div class="col">
            <div class="page-pretitle">Configuración</div>
            <h2 class="page-title"><i class="ti ti-server me-2 text-primary"></i>Gestión de Supercómputos</h2>
        </div>
        <div class="col-auto ms-auto d-print-none">
            @can('crear-supercomputo')
            <button type="button" class="btn btn-success" id="btn-create-machine">
                <i class="ti ti-plus me-1"></i> Nuevo Equipo
            </button>
            @endcan
        </div>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-vcenter card-table table-striped">
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Dirección IP</th>
                    <th>Puerto Agente</th>
                    <th>Descripción</th>
                    <th>Estado</th>
                    <th>Última Conexión</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse($machines as $m)
                <tr>
                    <td><strong>{{ $m->name }}</strong></td>
                    <td><code>{{ $m->ip_address }}</code></td>
                    <td>{{ $m->agent_port }}</td>
                    <td class="text-muted">{{ $m->description ?? '-' }}</td>
                    <td>
                        @if($m->status === 'online')
                            <span class="badge bg-success-lt">En línea</span>
                        @elseif($m->status === 'warning')
                            <span class="badge bg-warning-lt">Fluctuación / Alerta</span>
                        @else
                            <span class="badge bg-danger-lt">Desconectado</span>
                        @endif
                    </td>
                    <td class="text-muted">{{ $m->last_seen_at ? $m->last_seen_at->diffForHumans() : 'Nunca' }}</td>
                    <td class="text-end">
                        <div class="btn-list justify-content-end">
                            @can('editar-supercomputo')
                            <button type="button" class="btn btn-success btn-sm btn-edit-machine"
                                    data-slug="{{ $m->slug }}"
                                    data-name="{{ $m->name }}"
                                    data-ip="{{ $m->ip_address }}"
                                    data-port="{{ $m->agent_port }}"
                                    data-description="{{ $m->description }}">
                                <i class="ti ti-edit me-1"></i> Editar
                            </button>
                            @endcan
                            @can('eliminar-supercomputo')
                            <button type="button" class="btn btn-danger btn-sm btn-delete-machine"
                                    data-slug="{{ $m->slug }}"
                                    data-name="{{ $m->name }}">
                                <i class="ti ti-trash me-1"></i> Eliminar
                            </button>
                            @endcan
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="text-center text-muted py-4">No hay equipos registrados.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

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
                    <input id="swal-new-port" type="number" class="form-control mb-2" value="9100">
                    <label class="form-label">Descripción</label>
                    <input id="swal-new-desc" class="form-control" placeholder="Ej: PC de renderizado / Linux">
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
                const description = document.getElementById('swal-new-desc').value.trim();
                if (!name || !ip) {
                    Swal.showValidationMessage('Nombre e IP son obligatorios');
                    return false;
                }
                return { name, ip_address: ip, agent_port: port, description };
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
                    .then(() => window.location.reload());
            } else {
                Swal.fire({ icon: 'error', title: 'Error', text: data.message || 'No se pudo crear el equipo.', confirmButtonColor: '#2fb344' });
            }
        }
    });

    document.querySelectorAll('.btn-edit-machine').forEach(btn => {
        btn.addEventListener('click', async function () {
            const slug = this.dataset.slug;
            const { value: formValues } = await Swal.fire({
                title: 'Editar ' + this.dataset.name,
                html: `
                    <div class="text-start">
                        <label class="form-label">Nombre del Equipo</label>
                        <input id="swal-edit-name" class="form-control mb-2" value="${this.dataset.name}">
                        <label class="form-label">Dirección IP</label>
                        <input id="swal-edit-ip" class="form-control mb-2" value="${this.dataset.ip}">
                        <label class="form-label">Puerto del Agente</label>
                        <input id="swal-edit-port" type="number" class="form-control mb-2" value="${this.dataset.port}">
                        <label class="form-label">Descripción</label>
                        <input id="swal-edit-desc" class="form-control" value="${this.dataset.description || ''}">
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
                    const description = document.getElementById('swal-edit-desc').value.trim();
                    if (!name || !ip) {
                        Swal.showValidationMessage('Nombre e IP son obligatorios');
                        return false;
                    }
                    return { name, ip_address: ip, agent_port: port, description };
                }
            });

            if (formValues) {
                const res = await fetch(`/supercomputos/${slug}`, {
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
    });

    document.querySelectorAll('.btn-delete-machine').forEach(btn => {
        btn.addEventListener('click', async function () {
            const slug = this.dataset.slug;
            const name = this.dataset.name;
            const confirm = await Swal.fire({
                icon: 'warning',
                title: `¿Eliminar ${name}?`,
                text: 'Se eliminará el equipo, su menú y su historial de métricas.',
                showCancelButton: true,
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar',
                confirmButtonColor: '#2fb344',
                cancelButtonColor: '#d63939',
            });

            if (confirm.isConfirmed) {
                const res = await fetch(`/supercomputos/${slug}`, {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
                });
                const data = await res.json();
                if (data.ok) {
                    Swal.fire({ icon: 'success', title: 'Equipo eliminado', confirmButtonColor: '#2fb344' })
                        .then(() => window.location.reload());
                }
            }
        });
    });
});
</script>
@endpush
