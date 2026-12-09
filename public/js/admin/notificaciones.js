/* =============================
   ELEMENTOS
============================= */
const btnCampana = document.getElementById("btnCampana");
const panel = document.getElementById("panelSolicitudes");
const lista = document.getElementById("listaSolicitudes");
const badge = document.getElementById("badgePendientes");

let pendientesPrevios = 0;
let intervaloActualizacion = null;
let sesionExpirada = false;

function escapeHtml(value) {
    return String(value ?? "").replace(/[&<>"']/g, character => ({
        "&": "&amp;",
        "<": "&lt;",
        ">": "&gt;",
        '"': "&quot;",
        "'": "&#39;"
    })[character]);
}

/* =============================
   MANEJO DE SESIÓN EXPIRADA
============================= */
function manejarSesionExpirada() {
    if (sesionExpirada) return;
    sesionExpirada = true;

    if (intervaloActualizacion) clearInterval(intervaloActualizacion);
    if (inactivityTimer) clearTimeout(inactivityTimer);

    Swal.fire({
        icon: "warning",
        title: "Sesión expirada",
        text: "Tu sesión ha finalizado por inactividad.",
        confirmButtonText: "Iniciar sesión",
        allowOutsideClick: false,
        allowEscapeKey: false
    }).then(() => {
        window.location.replace(`${BASE_URL}/logout`);
    });
}

/* =============================
   FETCH SEGURO
============================= */
function fetchSeguro(url) {
    return fetch(url, { credentials: "include" })
        .then(r => {
            if (r.status === 401 || r.status === 403) {
                manejarSesionExpirada();
                throw new Error("Sesión expirada");
            }
            return r.json();
        });
}

/* =============================
   CARGAR SOLICITUDES
============================= */
function cargarPanelSolicitudes() {
    if (sesionExpirada || !lista) return;
    Promise.all([
        fetchSeguro(`${BASE_URL}/solicitudes/pendientes`),
        fetchSeguro(`${BASE_URL}/reservasBiblioteca/listar?estado=PENDIENTE`)
    ]).then(([prestamos, reservas]) => {
        if (!prestamos.success || !reservas.success) return;

        const solicitudesPrestamo = prestamos.data ?? [];
        const solicitudesReserva = reservas.data ?? [];
        const total = solicitudesPrestamo.length + solicitudesReserva.length;

        if (badge) {
            badge.textContent = total;
            badge.classList.toggle("hidden", total === 0);
        }

        lista.innerHTML = "";
        if (!total) {
            lista.innerHTML = `
                <li class="px-4 py-4 text-sm text-center text-gray-500">
                    No hay solicitudes pendientes
                </li>`;
            return;
        }

        const itemsPrestamo = solicitudesPrestamo.map(s => `
            <li class="px-4 py-3 hover:bg-gray-50 text-sm cursor-pointer border-b"
                onclick="irASolicitudes()">
                <div class="font-semibold text-gray-800">
                    📘 Préstamo · ${escapeHtml(s.usuario_nombre)} ${escapeHtml(s.usuario_apellido)}
                </div>
                <div class="text-xs text-gray-600 mt-1">${escapeHtml(s.libro_titulo)}</div>
                <div class="text-xs text-gray-500 mt-1">🕒 ${escapeHtml(s.fecha_solicitud ?? "Hace poco")}</div>
            </li>`);

        const itemsReserva = solicitudesReserva.map(r => `
            <li class="px-4 py-3 hover:bg-gray-50 text-sm cursor-pointer border-b"
                onclick="irAReservas()">
                <div class="font-semibold text-gray-800">
                    📅 Reserva · ${escapeHtml(r.estudiante)}
                </div>
                <div class="text-xs text-gray-600 mt-1">
                    ${r.sede === "MATRIZ" ? "Biblioteca Matriz" : "Biblioteca Alpallana"} ·
                    ${escapeHtml(r.fecha)} · ${escapeHtml(r.hora)}
                </div>
                <div class="text-xs text-gray-500 mt-1">🕒 ${escapeHtml(r.fecha_solicitud ?? "Hace poco")}</div>
            </li>`);

        lista.innerHTML = [...itemsReserva, ...itemsPrestamo].join("");
    }).catch(() => {});
}

/* =============================
   ACTUALIZAR NOTIFICACIONES
============================= */
function actualizarNotificacionesEnTiempoReal() {
    if (sesionExpirada) return;
    Promise.all([
        fetchSeguro(`${BASE_URL}/solicitudes/pendientes`),
        fetchSeguro(`${BASE_URL}/reservasBiblioteca/listar?estado=PENDIENTE`)
    ]).then(([prestamos, reservas]) => {
        if (!prestamos.success || !reservas.success) return;

        const solicitudesPrestamo = prestamos.data ?? [];
        const solicitudesReserva = reservas.data ?? [];
        const total = solicitudesPrestamo.length + solicitudesReserva.length;

        if (total > pendientesPrevios && pendientesPrevios !== 0) {
            Swal.fire({
                icon: "info",
                title: "🔔 Nueva solicitud",
                text: "Revisa la campana para ver las solicitudes pendientes",
                confirmButtonText: "Entendido"
            });
        }

        pendientesPrevios = total;

        if (badge) {
            badge.textContent = total;
            badge.classList.toggle("hidden", total === 0);
        }

        if (panel && !panel.classList.contains("hidden")) {
            cargarPanelSolicitudes();
        }
    }).catch(() => {});
}

/* =============================
   EVENTOS CAMPANA
============================= */
if (btnCampana && panel) {
    btnCampana.addEventListener("click", e => {
        e.stopPropagation();
        panel.classList.toggle("hidden");
        cargarPanelSolicitudes();
    });

    document.addEventListener("click", e => {
        if (!btnCampana.contains(e.target) && !panel.contains(e.target)) {
            panel.classList.add("hidden");
        }
    });
}

/* =============================
   REDIRECCIÓN
============================= */
function irASolicitudes() {
    if (window.location.pathname.includes('/admin/prestamos')) {
        panel?.classList.add("hidden");
        return;
    }

    window.location.href = `${BASE_URL}/admin/prestamos`;
    if (panel) panel.classList.add("hidden");
}

function irAReservas() {
    window.location.href = `${BASE_URL}/admin/reservas`;
    if (panel) panel.classList.add("hidden");
}

/* =============================
   AUTO LOGOUT
============================= */
const INACTIVITY_LIMIT_MS = 5 * 60 * 1000;
let inactivityTimer = null;

function resetInactivityTimer() {
    if (sesionExpirada) return;

    if (inactivityTimer) clearTimeout(inactivityTimer);

    inactivityTimer = setTimeout(() => {
        manejarSesionExpirada();
    }, INACTIVITY_LIMIT_MS);
}

["click", "mousemove", "keydown", "scroll", "touchstart"].forEach(evt => {
    document.addEventListener(evt, resetInactivityTimer, true);
});

/* =============================
   INIT
============================= */
document.addEventListener("DOMContentLoaded", () => {
    resetInactivityTimer();
    actualizarNotificacionesEnTiempoReal();
    intervaloActualizacion = setInterval(actualizarNotificacionesEnTiempoReal, 15000);
});
