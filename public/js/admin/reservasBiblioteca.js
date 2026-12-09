document.addEventListener('DOMContentLoaded', () => {
    const tableBody = document.querySelector('#tablaReservasBiblioteca tbody');
    const statusFilter = document.getElementById('filtroEstadoReserva');
    const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, character => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
    })[character]);

    const statusBadge = estado => {
        const styles = {
            PENDIENTE: 'bg-amber-100 text-amber-800',
            APROBADA: 'bg-emerald-100 text-emerald-800',
            RECHAZADA: 'bg-red-100 text-red-800'
        };
        const labels = {
            PENDIENTE: 'Pendiente',
            APROBADA: 'Aprobada',
            RECHAZADA: 'Rechazada'
        };
        return `<span class="rounded-full px-3 py-1 text-xs font-bold ${styles[estado] || 'bg-gray-100 text-gray-700'}">${labels[estado] || escapeHtml(estado)}</span>`;
    };

    const actionButtons = reserva => reserva.estado === 'PENDIENTE'
        ? `<button type="button" data-id="${Number(reserva.id)}" data-estado="APROBADA" class="rounded bg-emerald-600 px-3 py-1.5 font-semibold text-white hover:bg-emerald-700">Aprobar</button>
           <button type="button" data-id="${Number(reserva.id)}" data-estado="RECHAZADA" class="ml-1 rounded bg-red-600 px-3 py-1.5 font-semibold text-white hover:bg-red-700">Rechazar</button>`
        : '<span class="text-gray-400">Sin acciones</span>';

    const renderRows = reservas => {
        if (!reservas.length) {
            tableBody.innerHTML = '<tr><td colspan="8" class="px-4 py-8 text-center text-gray-500">No hay reservas para este filtro.</td></tr>';
            return;
        }

        tableBody.innerHTML = reservas.map(reserva => `
            <tr class="border-t">
                <td class="px-4 py-3">
                    <div class="font-semibold">${escapeHtml(reserva.estudiante)}</div>
                    <div class="text-xs text-gray-500">${escapeHtml(reserva.email)}</div>
                </td>
                <td class="px-4 py-3">
                    <div>${escapeHtml(reserva.cedula)}</div>
                    <div class="text-xs text-gray-500">${escapeHtml(reserva.carrera)}${reserva.curso ? ` · ${escapeHtml(reserva.curso)}` : ''}</div>
                </td>
                <td class="px-4 py-3">${reserva.sede === 'MATRIZ' ? 'Matriz' : 'Alpallana'}</td>
                <td class="px-4 py-3">${escapeHtml(reserva.fecha)}</td>
                <td class="px-4 py-3 font-semibold">${escapeHtml(reserva.hora)}–${escapeHtml(String(Number(reserva.hora.slice(0, 2)) + 1).padStart(2, '0'))}:00</td>
                <td class="px-4 py-3">${statusBadge(reserva.estado)}</td>
                <td class="px-4 py-3">${escapeHtml(reserva.fecha_solicitud)}</td>
                <td class="px-4 py-3 whitespace-nowrap">${actionButtons(reserva)}</td>
            </tr>
        `).join('');
    };

    const cargarReservas = async () => {
        tableBody.innerHTML = '<tr><td colspan="8" class="px-4 py-8 text-center text-gray-500">Cargando reservas...</td></tr>';
        const query = new URLSearchParams();
        if (statusFilter.value) {
            query.set('estado', statusFilter.value);
        }

        try {
            const response = await fetch(`${BASE_URL}/reservasBiblioteca/listar?${query}`, {
                credentials: 'same-origin'
            });
            const payload = await response.json();
            if (!response.ok || !payload.success) {
                throw new Error(payload.message || 'No se pudieron cargar las reservas.');
            }
            renderRows(payload.data);
        } catch (error) {
            tableBody.innerHTML = `<tr><td colspan="8" class="px-4 py-8 text-center text-red-600">${escapeHtml(error.message || 'Error al cargar reservas.')}</td></tr>`;
        }
    };

    const updateStatus = async (id, estado) => {
        const decision = estado === 'APROBADA' ? 'aprobar' : 'rechazar';
        const confirmation = await Swal.fire({
            title: `¿Deseas ${decision} esta reserva?`,
            text: estado === 'RECHAZADA' ? 'Al rechazarla, el horario quedará disponible.' : 'El horario quedará confirmado.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: `Sí, ${decision}`,
            cancelButtonText: 'Cancelar'
        });
        if (!confirmation.isConfirmed) {
            return;
        }

        try {
            const response = await fetch(`${BASE_URL}/reservasBiblioteca/cambiarEstado`, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id, estado })
            });
            const payload = await response.json();
            if (!response.ok || !payload.success) {
                throw new Error(payload.message || 'No se pudo actualizar la reserva.');
            }

            await Swal.fire('Actualizada', payload.message, 'success');
            await cargarReservas();
        } catch (error) {
            await Swal.fire('Error', error.message || 'No se pudo actualizar la reserva.', 'error');
        }
    };

    statusFilter.addEventListener('change', cargarReservas);
    tableBody.addEventListener('click', event => {
        const button = event.target.closest('button[data-id][data-estado]');
        if (button) {
            updateStatus(Number(button.dataset.id), button.dataset.estado);
        }
    });

    cargarReservas();
});
