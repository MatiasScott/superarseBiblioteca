<?php
$esEstudiante = !empty($puedeReservar);

if ($esEstudiante) {
    include __DIR__ . '/../layouts/student_header.php';
} else {
    ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reserva de Biblioteca</title>
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>/assets/img/logoSuperarse.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        'superarse-morado-oscuro': '#1b4785ff',
                        'superarse-morado-medio': '#479990ff',
                        'superarse-rosa': '#164c7eff'
                    }
                }
            }
        }
    </script>
</head>
<body class="flex min-h-screen flex-col bg-gray-50">
    <?php include __DIR__ . '/../heatherGeneral.php'; ?>
    <?php
}
?>

<main class="w-full max-w-5xl flex-1 mx-auto px-4 py-8">
    <section class="bg-white rounded-2xl shadow-lg p-5 sm:p-8">
        <div class="mb-7">
            <p class="text-sm font-semibold uppercase tracking-wide text-[#479990]">Biblioteca Dra. Mery Navas</p>
            <h2 class="mt-1 text-2xl sm:text-3xl font-bold text-[#1b4785]">Reserva tu visita</h2>
            <p class="mt-2 text-gray-600"><?= $esEstudiante
                ? 'Elige una sede, una fecha y un horario. Cada reserva dura una hora, de 09:00 a 14:00. Los horarios se bloquean al llegar su hora de inicio.'
                : 'Conoce nuestras sedes. Para consultar disponibilidad y agendar una cita, inicia sesión.' ?></p>
        </div>

        <?php if ($esEstudiante): ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4" role="group" aria-label="Selecciona una sede">
            <button type="button" class="sede-option rounded-xl border-2 border-[#1b4785] bg-blue-50 p-4 text-left transition"
                    data-sede="MATRIZ" aria-pressed="true">
                <span class="block text-lg font-bold text-[#1b4785]">Biblioteca Matriz</span>
                <span class="mt-1 block text-sm text-gray-600">Sede Matriz</span>
            </button>
            <button type="button" class="sede-option rounded-xl border-2 border-gray-200 p-4 text-left transition hover:border-[#479990]"
                    data-sede="ALPALLANA" aria-pressed="false">
                <span class="block text-lg font-bold text-[#1b4785]">Biblioteca Alpallana</span>
                <span class="mt-1 block text-sm text-gray-600">Sede Alpallana</span>
            </button>
        </div>

        <div class="mt-7 rounded-xl border border-gray-200 p-4 sm:p-6">
            <div class="mb-5 flex items-center justify-between gap-3">
                <button id="mesAnterior" type="button" class="rounded-lg border px-3 py-2 text-[#1b4785] hover:bg-gray-50"
                        aria-label="Mes anterior">‹</button>
                <h3 id="mesActual" class="text-center text-lg font-bold capitalize text-gray-800" aria-live="polite"></h3>
                <button id="mesSiguiente" type="button" class="rounded-lg border px-3 py-2 text-[#1b4785] hover:bg-gray-50"
                        aria-label="Mes siguiente">›</button>
            </div>

            <div class="mb-2 grid grid-cols-7 gap-1 text-center text-xs font-semibold text-gray-500 sm:gap-2">
                <span>Lun</span><span>Mar</span><span>Mié</span><span>Jue</span><span>Vie</span><span>Sáb</span><span>Dom</span>
            </div>
            <div id="calendarioFechas" class="grid grid-cols-7 gap-1 sm:gap-2" aria-label="Fechas disponibles"></div>
            <p id="estadoCalendario" class="mt-4 min-h-6 text-center text-sm text-gray-600" role="status" aria-live="polite"></p>

            <div class="mt-4 flex flex-wrap justify-center gap-x-5 gap-y-2 text-xs text-gray-600">
                <span><span class="mr-1 inline-block h-3 w-3 rounded-full bg-[#1b4785]"></span>Disponible</span>
                <span><span class="mr-1 inline-block h-3 w-3 rounded-full bg-gray-300"></span>Horario vencido</span>
                <span><span class="mr-1 inline-block h-3 w-3 rounded-full bg-emerald-500"></span>Aprobado</span>
                <span><span class="mr-1 inline-block h-3 w-3 rounded-full bg-amber-300"></span>Pendiente</span>
                <span><span class="mr-1 inline-block h-3 w-3 rounded-full border-2 border-[#479990]"></span>Seleccionada</span>
            </div>

            <div id="horariosContainer" class="mt-6 hidden border-t border-gray-200 pt-5">
                <h4 id="horariosTitulo" class="mb-3 text-center font-semibold text-gray-800"></h4>
                <div id="botonesHorarios" class="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-5"></div>
                <p id="estadoHorarios" class="mt-3 text-center text-sm text-gray-600" aria-live="polite"></p>
            </div>
        </div>

        <div class="mt-5 flex flex-col items-center gap-3">
            <button id="confirmarReserva" type="button" disabled
                    class="rounded-lg bg-[#1b4785] px-6 py-3 font-semibold text-white transition hover:bg-[#163b70] disabled:cursor-not-allowed disabled:bg-gray-300">
                Confirmar reserva
            </button>
            <p id="mensajeReserva" class="text-center text-sm text-gray-600" role="status" aria-live="polite"></p>
        </div>
        <?php else: ?>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2" aria-label="Sedes de la biblioteca">
                <div class="rounded-xl border-2 border-[#1b4785] bg-blue-50 p-4">
                    <h3 class="text-lg font-bold text-[#1b4785]">Biblioteca Matriz</h3>
                    <p class="mt-1 text-sm text-gray-600">Sede Matriz</p>
                </div>
                <div class="rounded-xl border-2 border-gray-200 bg-white p-4">
                    <h3 class="text-lg font-bold text-[#1b4785]">Biblioteca Alpallana</h3>
                    <p class="mt-1 text-sm text-gray-600">Sede Alpallana</p>
                </div>
            </div>
            <div class="mt-6 text-center">
                <a href="<?= BASE_URL ?>/login" class="inline-block rounded-lg bg-[#1b4785] px-6 py-3 font-semibold text-white transition hover:bg-[#163b70]">
                    Inicia sesión para agendar una cita
                </a>
            </div>
        <?php endif; ?>
    </section>
</main>

<?php if ($esEstudiante): ?>
<script>
    window.RESERVA_BIBLIOTECA = {
        baseUrl: <?= json_encode(rtrim(BASE_URL, '/')) ?>,
        puedeReservar: <?= $esEstudiante ? 'true' : 'false' ?>
    };
</script>
<script src="<?= BASE_URL ?>/js/estudiantes/reservaB.js?v=20261208a" defer></script>
<?php endif; ?>

<?php
if ($esEstudiante) {
    include __DIR__ . '/../layouts/student_footer.php';
} else {
    include __DIR__ . '/../footer.php';
    ?>
</body>
</html>
<?php
}
?>