let studentInactivityTimer = null;

function toggleStudentSidebar() {
    document.getElementById('studentSidebar')?.classList.toggle('open');
    document.getElementById('studentSidebarOverlay')?.classList.toggle('hidden');
}

function closeStudentSidebar() {
    document.getElementById('studentSidebar')?.classList.remove('open');
    document.getElementById('studentSidebarOverlay')?.classList.add('hidden');
}

function resetStudentInactivityTimer() {
    if (studentInactivityTimer) clearTimeout(studentInactivityTimer);

    studentInactivityTimer = setTimeout(() => {
        Swal.fire({
            icon: 'warning',
            title: 'Sesion expirada',
            text: 'Tu sesion finalizo por inactividad.',
            confirmButtonText: 'Iniciar sesion',
            allowOutsideClick: false
        }).then(() => {
            window.location.replace(`${BASE_URL}/logout`);
        });
    }, 5 * 60 * 1000);
}

['click', 'mousemove', 'keydown', 'scroll', 'touchstart'].forEach(evt => {
    document.addEventListener(evt, resetStudentInactivityTimer, true);
});

document.addEventListener('DOMContentLoaded', () => {
    resetStudentInactivityTimer();

    const bell = document.getElementById('btnNotificacionesReserva');
    const panel = document.getElementById('panelNotificacionesReserva');
    const list = document.getElementById('listaNotificacionesReserva');
    const badge = document.getElementById('badgeNotificacionesReserva');
    let latestReservationNotifications = [];
    const studentStoragePrefix = `reservasBiblioteca:${STUDENT_USER_ID}:`;

    const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, character => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
    })[character]);

    const readJson = (key, fallback) => {
        try {
            const value = localStorage.getItem(studentStoragePrefix + key);
            return value ? JSON.parse(value) : fallback;
        } catch (error) {
            return fallback;
        }
    };

    const writeJson = (key, value) => {
        localStorage.setItem(studentStoragePrefix + key, JSON.stringify(value));
    };

    const updateBadge = () => {
        const unreadIds = readJson('reservasBibliotecaNoLeidas', []);
        if (!badge) return;
        badge.textContent = String(unreadIds.length);
        badge.classList.toggle('hidden', unreadIds.length === 0);
    };

    const renderReservationNotifications = () => {
        if (!list) return;

        if (!latestReservationNotifications.length) {
            list.innerHTML = '<li class="px-4 py-4 text-center text-sm text-gray-500">No tienes notificaciones de reservas.</li>';
            return;
        }

        list.innerHTML = latestReservationNotifications.map(reservation => {
            const approved = reservation.estado === 'APROBADA';
            const icon = approved ? '✅' : '❌';
            const title = approved ? 'Reserva aprobada' : 'Reserva rechazada';

            return `
                <li class="px-4 py-3 ${approved ? 'hover:bg-emerald-50' : 'hover:bg-red-50'}">
                    <div class="font-semibold text-gray-800">${icon} ${title}</div>
                    <div class="mt-1 text-sm text-gray-600">
                        ${escapeHtml(reservation.sede === 'MATRIZ' ? 'Biblioteca Matriz' : 'Biblioteca Alpallana')} ·
                        ${escapeHtml(reservation.fecha)} · ${escapeHtml(reservation.hora)}
                    </div>
                    ${approved ? `
                        <a href="${BASE_URL}/reservasBiblioteca/documento/descargar/${encodeURIComponent(reservation.id)}"
                           class="mt-2 inline-block rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700"
                           target="_blank" rel="noopener">
                            Descargar PDF
                        </a>
                    ` : ''}
                </li>
            `;
        }).join('');
    };

    const loadReservationNotifications = async () => {
        try {
            const response = await fetch(`${BASE_URL}/reservasBiblioteca/mis`, {
                credentials: 'same-origin'
            });
            if (!response.ok) {
                return;
            }

            const payload = await response.json();
            if (!payload.success) {
                return;
            }

            latestReservationNotifications = payload.data.filter(reservation =>
                reservation.estado === 'APROBADA' || reservation.estado === 'RECHAZADA'
            ).slice(0, 10);

            let unreadIds = readJson('reservasBibliotecaNoLeidas', []);
            let notifiedSignatures = readJson('reservasBibliotecaNotificadas', []);
            const newDecisions = payload.data.filter(reservation =>
                (reservation.estado === 'APROBADA' || reservation.estado === 'RECHAZADA')
                && reservation.fecha_respuesta
            ).filter(reservation => {
                const signature = `${reservation.id}:${reservation.estado}:${reservation.fecha_respuesta}`;
                if (notifiedSignatures.includes(signature)) {
                    return false;
                }
                notifiedSignatures.push(signature);
                if (!unreadIds.includes(reservation.id)) {
                    unreadIds.push(reservation.id);
                }
                return true;
            });

            writeJson('reservasBibliotecaNotificadas', notifiedSignatures);
            writeJson('reservasBibliotecaNoLeidas', unreadIds);

            if (newDecisions.length) {
                const changed = newDecisions[0];
                const approved = changed.estado === 'APROBADA';
                Swal.fire({
                    icon: approved ? 'success' : 'warning',
                    title: approved ? 'Reserva aprobada' : 'Reserva rechazada',
                    html: approved
                        ? `<p>Tu reserva para el ${escapeHtml(changed.fecha)} a las ${escapeHtml(changed.hora)} fue aprobada.</p>
                           <a href="${BASE_URL}/reservasBiblioteca/documento/descargar/${encodeURIComponent(changed.id)}"
                              class="mt-4 inline-block rounded-lg bg-emerald-600 px-4 py-2 font-semibold text-white hover:bg-emerald-700"
                              target="_blank" rel="noopener">
                              Descargar PDF
                           </a>`
                        : `<p>Tu reserva para el ${escapeHtml(changed.fecha)} a las ${escapeHtml(changed.hora)} fue rechazada.</p>`,
                    confirmButtonText: 'Aceptar',
                    timer: 8000,
                    timerProgressBar: true
                });
            }

            renderReservationNotifications();
            updateBadge();
        } catch (error) {
            console.warn('No se pudieron consultar las reservas:', error);
        }
    };

    if (bell && panel) {
        bell.addEventListener('click', event => {
            event.stopPropagation();
            panel.classList.toggle('hidden');
            bell.setAttribute('aria-expanded', String(!panel.classList.contains('hidden')));
            writeJson('reservasBibliotecaNoLeidas', []);
            updateBadge();
            renderReservationNotifications();
        });

        document.addEventListener('click', event => {
            if (!bell.contains(event.target) && !panel.contains(event.target)) {
                panel.classList.add('hidden');
                bell.setAttribute('aria-expanded', 'false');
            }
        });
    }

    loadReservationNotifications();
    setInterval(loadReservationNotifications, 30_000);
});
