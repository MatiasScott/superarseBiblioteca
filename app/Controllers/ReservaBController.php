<?php

require_once __DIR__ . '/../Models/ReservaBModel.php';
require_once __DIR__ . '/../Helpers/AuthHelper.php';
require_once __DIR__ . '/../Helpers/RequestSecurityHelper.php';

class ReservaBController
{
    private $model;
    private $basePath;

    public function __construct()
    {
        AuthHelper::startSession();
        $this->basePath = defined('BASE_URL') ? BASE_URL : '';
        $this->model = new ReservaBModel();
    }

    public function catalogo(): void
    {
        $usuarioLogueado = !empty($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
        $puedeReservar = $usuarioLogueado && (int) ($_SESSION['rol_id'] ?? 0) === 2;
        $pageTitle = 'Reserva de Biblioteca';
        $activeStudentModule = 'reservas';

        include __DIR__ . '/../Views/Estudiantes/reservaB_catalogo.php';
    }

    public function disponibilidad(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        AuthHelper::requireLoginJson();

        if ((int) ($_SESSION['rol_id'] ?? 0) !== 2) {
            $this->respond(403, [
                'success' => false,
                'message' => 'Solo los estudiantes pueden consultar la disponibilidad.'
            ]);
        }

        $sedeParam = $_GET['sede'] ?? '';
        $mesParam = $_GET['mes'] ?? '';
        $sede = is_string($sedeParam) ? strtoupper(trim($sedeParam)) : '';
        $mes = is_string($mesParam) ? trim($mesParam) : '';

        if (!$this->esSedeValida($sede) || !$this->esMesValido($mes)) {
            $this->respond(422, [
                'success' => false,
                'message' => 'Sede o mes inválido.'
            ]);
        }

        $inicio = DateTimeImmutable::createFromFormat('!Y-m-d', $mes . '-01');
        $fin = $inicio->modify('+1 month');

        try {
            $horariosReservados = $this->model->getHorariosReservados(
                $sede,
                $inicio->format('Y-m-d'),
                $fin->format('Y-m-d')
            );
        } catch (PDOException $exception) {
            error_log('Error al consultar disponibilidad de biblioteca: ' . $exception->getMessage());
            $this->respond(500, [
                'success' => false,
                'message' => 'No se pudo consultar la disponibilidad. Inténtalo de nuevo.'
            ]);
        }

        $this->respond(200, [
            'success' => true,
            'data' => [
                'sede' => $sede,
                'mes' => $mes,
                'reservas' => $horariosReservados
            ]
        ]);
    }

    public function crear(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            $this->respond(405, [
                'success' => false,
                'message' => 'Método no permitido.'
            ]);
        }

        AuthHelper::requireLoginJson();

        if ((int) ($_SESSION['rol_id'] ?? 0) !== 2) {
            $this->respond(403, [
                'success' => false,
                'message' => 'Solo los estudiantes pueden reservar.'
            ]);
        }

        RequestSecurityHelper::enforceSameOriginJson();

        $data = json_decode(file_get_contents('php://input'), true);
        $sedeParam = is_array($data) ? ($data['sede'] ?? '') : '';
        $fechaParam = is_array($data) ? ($data['fecha'] ?? '') : '';
        $horaParam = is_array($data) ? ($data['hora'] ?? '') : '';
        $sede = is_string($sedeParam) ? strtoupper(trim($sedeParam)) : '';
        $fecha = is_string($fechaParam) ? trim($fechaParam) : '';
        $hora = is_string($horaParam) ? trim($horaParam) : '';

        if (!$this->esSedeValida($sede) || !$this->esFechaValida($fecha) || !$this->esHoraValida($hora)) {
            $this->respond(422, [
                'success' => false,
                'message' => 'Selecciona una sede, fecha y horario válidos.'
            ]);
        }

        $zonaBiblioteca = new DateTimeZone('America/Guayaquil');
        $hoy = new DateTimeImmutable('today', $zonaBiblioteca);

        if ($fecha < $hoy->format('Y-m-d')) {
            $this->respond(422, [
                'success' => false,
                'message' => 'No se pueden reservar fechas pasadas.'
            ]);
        }

        if (!$this->esHorarioVigente($fecha, $hora)) {
            $this->respond(422, [
                'success' => false,
                'message' => 'Ese horario ya comenzó o ya pasó.'
            ]);
        }

        try {
            $creada = $this->model->crearReserva(
                (int) $_SESSION['usuario_id'],
                $sede,
                $fecha,
                $hora
            );
        } catch (PDOException $exception) {
            error_log('Error al crear reserva de biblioteca: ' . $exception->getMessage());
            $this->respond(500, [
                'success' => false,
                'message' => 'No se pudo registrar la reserva. Inténtalo de nuevo.'
            ]);
        }

        if (!$creada) {
            $this->respond(409, [
                'success' => false,
                'message' => 'Ese horario ya tiene una solicitud pendiente o aprobada.'
            ]);
        }

        $this->respond(201, [
            'success' => true,
            'message' => 'Solicitud enviada; queda pendiente de aprobación.',
            'data' => [
                'sede' => $sede,
                'fecha' => $fecha,
                'hora' => $hora,
                'estado' => 'PENDIENTE'
            ]
        ]);
    }

    public function listarAdmin(): void
    {
        AuthHelper::requireAdminJson();
        header('Content-Type: application/json; charset=utf-8');

        $estadoParam = $_GET['estado'] ?? '';
        $estado = is_string($estadoParam) ? strtoupper(trim($estadoParam)) : '';
        if ($estado !== '' && !$this->esEstadoValido($estado)) {
            $this->respond(422, [
                'success' => false,
                'message' => 'Estado de reserva inválido.'
            ]);
        }

        try {
            $reservas = $this->model->getReservasAdmin($estado);
        } catch (PDOException $exception) {
            error_log('Error al listar reservas de biblioteca: ' . $exception->getMessage());
            $this->respond(500, [
                'success' => false,
                'message' => 'No se pudieron cargar las reservas.'
            ]);
        }

        $this->respond(200, [
            'success' => true,
            'data' => $reservas
        ]);
    }

    public function misReservas(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        AuthHelper::requireLoginJson();

        if ((int) ($_SESSION['rol_id'] ?? 0) !== 2) {
            $this->respond(403, [
                'success' => false,
                'message' => 'Solo los estudiantes pueden consultar sus reservas.'
            ]);
        }

        try {
            $reservas = $this->model->getReservasUsuario((int) $_SESSION['usuario_id']);
        } catch (PDOException $exception) {
            error_log('Error al listar reservas del estudiante: ' . $exception->getMessage());
            $this->respond(500, [
                'success' => false,
                'message' => 'No se pudieron cargar tus reservas.'
            ]);
        }

        $this->respond(200, [
            'success' => true,
            'data' => $reservas
        ]);
    }

    public function descargarDocumentoAprobacion(int $reservaId): void
    {
        AuthHelper::requireLoginJson();

        if ((int) ($_SESSION['rol_id'] ?? 0) !== 2) {
            $this->respond(403, [
                'success' => false,
                'message' => 'Solo los estudiantes pueden descargar el documento.'
            ]);
        }

        try {
            $reserva = $this->model->getReserva($reservaId);
        } catch (PDOException $exception) {
            error_log('Error al consultar reserva para descargar PDF: ' . $exception->getMessage());
            $this->respond(500, [
                'success' => false,
                'message' => 'No se pudo validar la reserva.'
            ]);
        }

        if (!$reserva
            || (int) $reserva['usuario_id'] !== (int) $_SESSION['usuario_id']
            || $reserva['estado'] !== 'APROBADA') {
            $this->respond(403, [
                'success' => false,
                'message' => 'El documento solo está disponible para reservas aprobadas.'
            ]);
        }

        $pdf = dirname(__DIR__, 2) . '/public/uploads/Registro/Registro_visitas_biblioteca.pdf';
        if (!is_file($pdf)) {
            $this->respond(404, [
                'success' => false,
                'message' => 'No se encontró el documento de registro de visitas.'
            ]);
        }

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="documento_reserva_aprobada.pdf"');
        header('Content-Length: ' . filesize($pdf));
        readfile($pdf);
        exit;
    }

    public function cambiarEstado(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            $this->respond(405, [
                'success' => false,
                'message' => 'Método no permitido.'
            ]);
        }

        AuthHelper::requireAdminJson();
        RequestSecurityHelper::enforceSameOriginJson();

        $data = json_decode(file_get_contents('php://input'), true);
        $idParam = is_array($data) ? ($data['id'] ?? null) : null;
        $estadoParam = is_array($data) ? ($data['estado'] ?? '') : '';
        $id = filter_var($idParam, FILTER_VALIDATE_INT);
        $estado = is_string($estadoParam) ? strtoupper(trim($estadoParam)) : '';

        if ($id === false || $id < 1 || !in_array($estado, ['APROBADA', 'RECHAZADA'], true)) {
            $this->respond(422, [
                'success' => false,
                'message' => 'Indica una reserva y una decisión válidas.'
            ]);
        }

        try {
            $actualizada = $this->model->cambiarEstado($id, $estado);
        } catch (PDOException $exception) {
            error_log('Error al actualizar estado de reserva: ' . $exception->getMessage());
            $this->respond(500, [
                'success' => false,
                'message' => 'No se pudo actualizar la reserva.'
            ]);
        }

        if (!$actualizada) {
            $this->respond(409, [
                'success' => false,
                'message' => 'La reserva ya fue revisada o no existe.'
            ]);
        }

        $this->respond(200, [
            'success' => true,
            'message' => $estado === 'APROBADA'
                ? 'Reserva aprobada.'
                : 'Reserva rechazada; el horario quedó disponible.'
        ]);
    }

    private function esSedeValida(string $sede): bool
    {
        return in_array($sede, ['MATRIZ', 'ALPALLANA'], true);
    }

    private function esMesValido(string $mes): bool
    {
        if (!preg_match('/^\d{4}-\d{2}$/', $mes)) {
            return false;
        }

        $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $mes . '-01');
        return $fecha !== false && $fecha->format('Y-m') === $mes;
    }

    private function esFechaValida(string $fecha): bool
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
            return false;
        }

        $fechaValida = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
        $errores = DateTimeImmutable::getLastErrors();

        return $fechaValida !== false
            && $fechaValida->format('Y-m-d') === $fecha
            && ($errores === false || ($errores['warning_count'] === 0 && $errores['error_count'] === 0));
    }

    private function esHoraValida(string $hora): bool
    {
        return in_array($hora, ['09:00', '10:00', '11:00', '12:00', '13:00'], true);
    }

    private function esEstadoValido(string $estado): bool
    {
        return in_array($estado, ['PENDIENTE', 'APROBADA', 'RECHAZADA'], true);
    }

    private function esHorarioVigente(string $fecha, string $hora): bool
    {
        $zonaBiblioteca = new DateTimeZone('America/Guayaquil');
        $inicio = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $fecha . ' ' . $hora, $zonaBiblioteca);

        return $inicio !== false && $inicio > new DateTimeImmutable('now', $zonaBiblioteca);
    }

    private function respond(int $status, array $payload): void
    {
        http_response_code($status);
        echo json_encode($payload);
        exit;
    }
}