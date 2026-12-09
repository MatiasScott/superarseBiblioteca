<?php

require_once __DIR__ . '/Database.php';

class ReservaBModel
{
    private $conn;

    public function __construct()
    {
        $this->conn = Database::getConnection();
    }

    public function getHorariosReservados(string $sede, string $desde, string $hasta): array
    {
        $sql = "SELECT DATE_FORMAT(fecha, '%Y-%m-%d') AS fecha,
                       DATE_FORMAT(hora, '%H:%i') AS hora,
                       estado
                FROM reservas_biblioteca
                WHERE sede = :sede
                  AND fecha >= :desde
                  AND fecha < :hasta
                  AND estado IN ('PENDIENTE', 'APROBADA')
                ORDER BY fecha, hora";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':sede' => $sede,
            ':desde' => $desde,
            ':hasta' => $hasta
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getReservasAdmin(string $estado = ''): array
    {
        $sql = "SELECT rb.id,
                       rb.usuario_id,
                       CONCAT(u.nombre, ' ', u.apellido) AS estudiante,
                       u.cedula,
                       u.email,
                       u.carrera,
                       u.curso,
                       rb.sede,
                       DATE_FORMAT(rb.fecha, '%Y-%m-%d') AS fecha,
                       DATE_FORMAT(rb.hora, '%H:%i') AS hora,
                       rb.estado,
                       DATE_FORMAT(rb.created_at, '%d/%m/%Y %H:%i') AS fecha_solicitud,
                       DATE_FORMAT(rb.fecha_respuesta, '%d/%m/%Y %H:%i') AS fecha_respuesta
                FROM reservas_biblioteca rb
                INNER JOIN usuarios u ON u.id = rb.usuario_id";
        $params = [];

        if ($estado !== '') {
            $sql .= ' WHERE rb.estado = :estado';
            $params[':estado'] = $estado;
        }

        $sql .= " ORDER BY CASE rb.estado
                    WHEN 'PENDIENTE' THEN 0
                    WHEN 'APROBADA' THEN 1
                    ELSE 2
                  END, rb.fecha ASC, rb.hora ASC";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getReservasUsuario(int $usuarioId): array
    {
        $sql = "SELECT rb.id,
                       rb.sede,
                       DATE_FORMAT(rb.fecha, '%Y-%m-%d') AS fecha,
                       DATE_FORMAT(rb.hora, '%H:%i') AS hora,
                       rb.estado,
                       DATE_FORMAT(rb.created_at, '%d/%m/%Y %H:%i') AS fecha_solicitud,
                       DATE_FORMAT(rb.fecha_respuesta, '%d/%m/%Y %H:%i') AS fecha_respuesta
                FROM reservas_biblioteca rb
                WHERE rb.usuario_id = :usuario_id
                ORDER BY CASE rb.estado
                    WHEN 'PENDIENTE' THEN 0
                    WHEN 'APROBADA' THEN 1
                    ELSE 2
                  END,
                  rb.fecha DESC,
                  rb.hora DESC
                LIMIT 20";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':usuario_id' => $usuarioId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getReserva(int $reservaId): ?array
    {
        $sql = "SELECT rb.id,
                       rb.usuario_id,
                       rb.sede,
                       DATE_FORMAT(rb.fecha, '%Y-%m-%d') AS fecha,
                       DATE_FORMAT(rb.hora, '%H:%i') AS hora,
                       rb.estado
                FROM reservas_biblioteca rb
                WHERE rb.id = :id
                LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':id' => $reservaId]);
        $reserva = $stmt->fetch(PDO::FETCH_ASSOC);

        return $reserva ?: null;
    }

    public function crearReserva(int $usuarioId, string $sede, string $fecha, string $hora): bool
    {
        $ocupadoSql = "SELECT 1
                       FROM reservas_biblioteca
                       WHERE sede = :sede
                         AND fecha = :fecha
                         AND hora = :hora
                         AND estado IN ('PENDIENTE', 'APROBADA')
                       LIMIT 1";
        $ocupadoStmt = $this->conn->prepare($ocupadoSql);
        $ocupadoStmt->execute([
            ':sede' => $sede,
            ':fecha' => $fecha,
            ':hora' => $hora
        ]);

        if ($ocupadoStmt->fetchColumn() !== false) {
            return false;
        }

        $sql = "INSERT INTO reservas_biblioteca (usuario_id, sede, fecha, hora)
                VALUES (:usuario_id, :sede, :fecha, :hora)";

        try {
            $stmt = $this->conn->prepare($sql);
            return $stmt->execute([
                ':usuario_id' => $usuarioId,
                ':sede' => $sede,
                ':fecha' => $fecha,
                ':hora' => $hora
            ]);
        } catch (PDOException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
                return false;
            }

            throw $exception;
        }
    }

    public function cambiarEstado(int $reservaId, string $estado): bool
    {
        $sql = "UPDATE reservas_biblioteca
                SET estado = :estado, fecha_respuesta = NOW()
                WHERE id = :id AND estado = 'PENDIENTE'";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':estado' => $estado,
            ':id' => $reservaId
        ]);

        return $stmt->rowCount() > 0;
    }
}