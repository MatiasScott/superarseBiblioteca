<?php
$pageTitle = 'Reservas de Biblioteca';
$activeModule = 'reservas';
include __DIR__ . '/../layouts/admin_header.php';
?>

<section class="mb-8 rounded-2xl bg-white p-4 shadow-lg sm:p-6 lg:p-8">
    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-xl font-bold text-[#1b4785] sm:text-2xl">Solicitudes de reserva</h2>
            <p class="mt-1 text-sm text-gray-600">Aprueba o rechaza las solicitudes. Las pendientes mantienen apartado el horario.</p>
        </div>
        <label class="flex items-center gap-2 text-sm font-semibold text-gray-700">
            Estado
            <select id="filtroEstadoReserva" class="rounded-lg border px-3 py-2">
                <option value="PENDIENTE">Pendientes</option>
                <option value="">Todas</option>
                <option value="APROBADA">Aprobadas</option>
                <option value="RECHAZADA">Rechazadas</option>
            </select>
        </label>
    </div>

    <div class="overflow-x-auto rounded-xl border">
        <table id="tablaReservasBiblioteca" class="min-w-[900px] w-full text-sm">
            <thead class="bg-gray-100 text-left text-gray-700">
                <tr>
                    <th class="px-4 py-3">Estudiante</th>
                    <th class="px-4 py-3">Cédula / Carrera</th>
                    <th class="px-4 py-3">Sede</th>
                    <th class="px-4 py-3">Fecha</th>
                    <th class="px-4 py-3">Horario</th>
                    <th class="px-4 py-3">Estado</th>
                    <th class="px-4 py-3">Solicitada</th>
                    <th class="px-4 py-3">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <tr><td colspan="8" class="px-4 py-8 text-center text-gray-500">Cargando reservas...</td></tr>
            </tbody>
        </table>
    </div>
</section>

<script src="<?= BASE_URL ?>/js/admin/reservasBiblioteca.js?v=20261208e"></script>

<?php include __DIR__ . '/../layouts/admin_footer.php'; ?>
