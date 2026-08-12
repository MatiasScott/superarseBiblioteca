<?php
require_once 'Database.php';

class TesisModel {
    private $conn;
    private $lastError = null;

    public function __construct() {
        $this->conn = (new Database())->getConnection();
    }

    /* ===============================
       OBTENER TODOS LOS REGISTROS DE TESIS
    =============================== */
    public function getAll() {
        $sql = "SELECT i.*, c.nombre AS categoria_nombre
                FROM items_biblioteca i
                JOIN categorias c ON i.categoria_id = c.id
                WHERE i.tipo_id = 2 AND i.deleted_at IS NULL AND i.estado = 'ACTIVO'
                ORDER BY i.id DESC";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /* ===============================
       OBTENER TODAS LAS TESIS (ADMIN)
    =============================== */
    public function getAllAdmin() {
        $sql = "SELECT i.*, c.nombre AS categoria_nombre
                FROM items_biblioteca i
                JOIN categorias c ON i.categoria_id = c.id
                WHERE i.tipo_id = 2 AND i.deleted_at IS NULL
                ORDER BY i.id DESC";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /* ===============================
       OBTENER TESIS POR ID
    =============================== */
    public function getById($id) {
        $sql = "SELECT * FROM items_biblioteca WHERE id = ? LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /* ===============================
       INSERTAR NUEVA TESIS
    =============================== */
    public function insert($data) {
        $this->lastError = null;

        try {
            $sql = "INSERT INTO items_biblioteca 
                    (tipo_id, categoria_id, codigo, titulo, autor, tutor, universidad, anio, descripcion, portada, link_archivo) 
                    VALUES (2, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmt = $this->conn->prepare($sql);

            return $stmt->execute([
                $data['categoria_id'],
                $data['codigo'],
                $data['titulo'],
                $data['autor'],
                $data['tutor'],
                $data['universidad'],
                $data['anio'],
                $data['descripcion'],
                $data['portada'],
                $data['link_archivo']
            ]);
        } catch (PDOException $e) {
            error_log("Error al insertar tesis: " . $e->getMessage());
            $this->lastError = $this->buildUserInsertError($e, $data['codigo'] ?? null);
            return false;
        }
    }

    /* ===============================
       ACTUALIZAR TESIS
    =============================== */
    public function updateItem($data) {
        $sql = "UPDATE items_biblioteca SET
                categoria_id = ?,
                
                titulo = ?,
                autor = ?,
                tutor = ?,
                universidad = ?,
                anio = ?,
                descripcion = ?,
                portada = ?,
                link_archivo = ?,
                estado = ?
                WHERE id = ?";

        $stmt = $this->conn->prepare($sql);

        return $stmt->execute([
            $data['categoria_id'],
            
            $data['titulo'],
            $data['autor'],
            $data['tutor'],
            $data['universidad'],
            $data['anio'],
            $data['descripcion'],
            $data['portada'],
            $data['link_archivo'],
            $data['estado'] ?? 'ACTIVO',
            $data['id']
        ]);
    }

    /* ===============================
       ELIMINACIÓN SUAVE (SOFT DELETE)
    =============================== */
    public function delete($id) {
        $sql = "UPDATE items_biblioteca SET deleted_at = NOW() WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([$id]);
    }

    /* ===============================
       CONTADOR DE VISITAS
    =============================== */
public function incrementarVisitas($id)
{
    try {
        $this->conn->beginTransaction();

        // 1️⃣ Incrementar contador en items_biblioteca
        $sql = "UPDATE items_biblioteca 
                SET visitas = visitas + 1 
                WHERE id = ? AND tipo_id = 2";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$id]);

        // 2️⃣ Registrar fecha real de la visita
        $sql = "INSERT INTO visitas_items (item_id, fecha_visita)
                VALUES (?, NOW())";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$id]);

        // 3️⃣ Obtener visitas actualizadas
        $stmt = $this->conn->prepare(
            "SELECT visitas 
             FROM items_biblioteca 
             WHERE id = ? AND tipo_id = 2"
        );
        $stmt->execute([$id]);
        $visitas = (int)$stmt->fetchColumn();

        $this->conn->commit();
        return $visitas;

    } catch (PDOException $e) {
        $this->conn->rollBack();
        error_log("Error al incrementar visitas Tesis: " . $e->getMessage());
        return false;
    }
}
    /* ===============================
       TOP 10 MÁS VISTOS
    =============================== */
public function getMasVistosPorRango($tipoId, $fechaInicio, $fechaFin, $limit = 10)
    {
        try {
            $limit = max(1, (int) $limit);

            $sql = "
                SELECT 
                    i.id,
                    i.titulo,
                    COUNT(v.id) AS visitas
                FROM items_biblioteca i
                LEFT JOIN visitas_items v 
                    ON v.item_id = i.id
                    AND v.fecha_visita BETWEEN ? AND ?
                WHERE i.tipo_id = ?
                  AND i.deleted_at IS NULL
                GROUP BY i.id, i.titulo
                ORDER BY visitas DESC
                LIMIT $limit
            ";

            $stmt = $this->conn->prepare($sql);
            $stmt->execute([
                $fechaInicio . ' 00:00:00',
                $fechaFin    . ' 23:59:59',
                $tipoId
            ]);

            return $stmt->fetchAll(PDO::FETCH_ASSOC);

        } catch (PDOException $e) {
            error_log("Error getMasVistosPorRango (Tesis): " . $e->getMessage());
            return [];
        }
    }
    /* ===============================
   GENERAR CÓDIGO AUTOMÁTICO TESIS
================================ */
public function generarCodigo($anio, $autor, $categoria_id)
{
    // 1️⃣ Obtener nombre de la carrera
    $sql = "SELECT nombre FROM categorias WHERE id = ? LIMIT 1";
    $stmt = $this->conn->prepare($sql);
    $stmt->execute([$categoria_id]);
    $categoria = $stmt->fetchColumn();

    // Seguridad
    if (!$categoria) {
        throw new Exception("Categoría no encontrada");
    }

    // 2️⃣ Iniciales del autor (Juan Perez → JP)
    $inicialesAutor = '';
    $palabras = preg_split('/\s+/', trim($autor));
    foreach ($palabras as $p) {
        $inicialesAutor .= strtoupper(substr($p, 0, 1));
    }

    // 3️⃣ Abreviatura de la carrera (Sistemas → SIS)
    $abreviaturaCarrera = strtoupper(substr(preg_replace('/\s+/', '', $categoria), 0, 3));

    $prefix = "{$anio}-{$abreviaturaCarrera}-{$inicialesAutor}-";

    // 4️⃣ Buscar el siguiente consecutivo libre para este prefijo.
    // Incluye registros eliminados logicamente para no reutilizar codigos con clave unica.
    $sql = "
        SELECT codigo
        FROM items_biblioteca
        WHERE tipo_id = 2
          AND codigo LIKE ?
    ";
    $stmt = $this->conn->prepare($sql);
    $stmt->execute([$prefix . '%']);

    $maxConsecutivo = 0;
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $codigoExistente) {
        if (strpos($codigoExistente, $prefix) !== 0) {
            continue;
        }

        $sufijo = substr($codigoExistente, strlen($prefix));
        if (ctype_digit($sufijo)) {
            $maxConsecutivo = max($maxConsecutivo, (int) $sufijo);
        }
    }

    $consecutivo = str_pad((string) ($maxConsecutivo + 1), 3, '0', STR_PAD_LEFT);

    // 5️⃣ Código final
    return $prefix . $consecutivo;
}

    public function getLastError(): ?string
    {
        return $this->lastError;
    }

    private function buildUserInsertError(PDOException $e, ?string $codigo): string
    {
        $sqlState = (string) $e->getCode();
        $message = trim($e->getMessage());

        if ($sqlState === '23000' && stripos($message, 'items_biblioteca.codigo') !== false) {
            return $codigo
                ? "No se pudo guardar la tesis porque el codigo generado ya existe: {$codigo}."
                : 'No se pudo guardar la tesis porque el codigo generado ya existe.';
        }

        if ($sqlState === '23000' && preg_match('/Duplicate entry\s+\'([^\']+)\'/i', $message, $matches)) {
            return 'No se pudo guardar la tesis porque ya existe un valor duplicado en la base de datos: ' . $matches[1] . '.';
        }

        if (stripos($message, 'categoria_id') !== false) {
            return 'La categoria seleccionada no es valida.';
        }

        if (stripos($message, 'anio') !== false) {
            return 'El anio de la tesis no es valido.';
        }

        if (stripos($message, 'link_archivo') !== false) {
            return 'El archivo PDF no pudo registrarse correctamente en la base de datos.';
        }

        if (stripos($message, 'portada') !== false) {
            return 'La portada no pudo registrarse correctamente en la base de datos.';
        }

        if (stripos($message, 'Data too long for column') !== false && preg_match('/Data too long for column\s+\'([^\']+)\'/i', $message, $matches)) {
            return 'Uno de los campos excede el tamano permitido en base de datos: ' . $matches[1] . '.';
        }

        if (stripos($message, 'Incorrect integer value') !== false && preg_match('/for column\s+\'([^\']+)\'/i', $message, $matches)) {
            return 'El valor enviado para ' . $matches[1] . ' no es valido.';
        }

        if (stripos($message, 'cannot be null') !== false && preg_match('/Column\s+\'([^\']+)\'/i', $message, $matches)) {
            return 'Falta un valor obligatorio en base de datos: ' . $matches[1] . '.';
        }

        $safeMessage = preg_replace('/SQLSTATE\[[^\]]+\]:\s*/i', '', $message);
        $safeMessage = preg_replace('/\s+/', ' ', (string) $safeMessage);
        $safeMessage = trim($safeMessage);

        if ($safeMessage !== '') {
            return 'Ocurrio un error al guardar la tesis: ' . $safeMessage;
        }

        return 'Ocurrio un error al guardar la tesis.';
    }

    /* ===============================
       OBTENER ÚLTIMO ID INSERTADO
    =============================== */
    public function getUltimoID() {
        return $this->conn->lastInsertId();
    }
}
