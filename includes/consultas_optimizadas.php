<?php
// consultas_optimizadas.php - Consultas SQL optimizadas para el sistema
// Fecha: 2025-10-25

class ConsultasOptimizadas {
    private $dbh;
    
    public function __construct($dbh) {
        $this->dbh = $dbh;
    }
    
    // =====================================================
    // CONSULTAS DE USUARIOS
    // =====================================================
    
    public function obtenerUsuarioPorId($user_id) {
        $stmt = $this->dbh->prepare("
            SELECT 
                id_usuario,
                username,
                email,
                nombres,
                apellidos,
                rol,
                estado,
                activo,
                ultimo_acceso,
                created_at,
                updated_at
            FROM usuarios 
            WHERE id_usuario = :user_id 
            AND estado = 1 
            AND activo = 1
        ");
        $stmt->execute([':user_id' => $user_id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function verificarCredenciales($username, $password) {
        $stmt = $this->dbh->prepare("
            SELECT 
                id_usuario,
                username,
                email,
                password_hash,
                nombres,
                apellidos,
                rol,
                estado,
                activo
            FROM usuarios 
            WHERE username = :username 
            AND estado = 1 
            AND activo = 1
        ");
        $stmt->execute([':username' => $username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && password_verify($password, $user['password_hash'])) {
            return $user;
        }
        
        return false;
    }
    
    // =====================================================
    // CONSULTAS DE POSTULANTES
    // =====================================================
    
    public function obtenerPostulantes($filtros = []) {
        $sql = "
            SELECT 
                p.id,
                p.dni,
                p.apellido_paterno,
                p.apellido_materno,
                p.nombres,
                p.fecha_nacimiento,
                p.telefono,
                p.email,
                p.direccion,
                p.ano_egreso,
                p.estado_inscripcion_id,
                p.activo,
                p.created_at,
                p.updated_at,
                g.nombre as genero,
                u.departamento,
                u.provincia,
                u.distrito,
                ei.nombre as estado_inscripcion,
                ei.color as estado_color
            FROM postulante p
            LEFT JOIN genero g ON p.genero_id = g.id
            LEFT JOIN ubigeo u ON p.ubigeo_id = u.id
            LEFT JOIN estado_inscripcion ei ON p.estado_inscripcion_id = ei.id
            WHERE p.activo = 1
        ";
        
        $params = [];
        
        if (!empty($filtros['estado_inscripcion_id'])) {
            $sql .= " AND p.estado_inscripcion_id = :estado_inscripcion_id";
            $params[':estado_inscripcion_id'] = $filtros['estado_inscripcion_id'];
        }
        
        if (!empty($filtros['dni'])) {
            $sql .= " AND p.dni LIKE :dni";
            $params[':dni'] = '%' . $filtros['dni'] . '%';
        }
        
        if (!empty($filtros['nombres'])) {
            $sql .= " AND (p.nombres LIKE :nombres OR p.apellido_paterno LIKE :nombres OR p.apellido_materno LIKE :nombres)";
            $params[':nombres'] = '%' . $filtros['nombres'] . '%';
        }
        
        $sql .= " ORDER BY p.created_at DESC";
        
        if (!empty($filtros['limit'])) {
            $sql .= " LIMIT :limit";
            $params[':limit'] = (int)$filtros['limit'];
        }
        
        $stmt = $this->dbh->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function obtenerPostulantePorId($id) {
        $stmt = $this->dbh->prepare("
            SELECT 
                p.*,
                g.nombre as genero,
                u.departamento,
                u.provincia,
                u.distrito,
                ei.nombre as estado_inscripcion,
                ei.color as estado_color
            FROM postulante p
            LEFT JOIN genero g ON p.genero_id = g.id
            LEFT JOIN ubigeo u ON p.ubigeo_id = u.id
            LEFT JOIN estado_inscripcion ei ON p.estado_inscripcion_id = ei.id
            WHERE p.id = :id
        ");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    // =====================================================
    // CONSULTAS DE INSCRIPCIONES
    // =====================================================
    
    public function obtenerInscripciones($filtros = []) {
        $sql = "
            SELECT 
                i.id,
                i.codigo_inscripcion,
                i.fecha_inscripcion,
                i.activo,
                i.created_at,
                i.updated_at,
                p.dni,
                p.apellido_paterno,
                p.apellido_materno,
                p.nombres,
                m.nombre as modalidad,
                pa.nombre as proceso_admision,
                ei.nombre as estado_inscripcion,
                ei.color as estado_color
            FROM inscripcion i
            LEFT JOIN postulante p ON i.postulante_id = p.id
            LEFT JOIN modalidad m ON i.modalidad_id = m.id
            LEFT JOIN proceso_admision pa ON i.proceso_admision_id = pa.id
            LEFT JOIN estado_inscripcion ei ON i.estado_inscripcion_id = ei.id
            WHERE i.activo = 1
        ";
        
        $params = [];
        
        if (!empty($filtros['postulante_id'])) {
            $sql .= " AND i.postulante_id = :postulante_id";
            $params[':postulante_id'] = $filtros['postulante_id'];
        }
        
        if (!empty($filtros['modalidad_id'])) {
            $sql .= " AND i.modalidad_id = :modalidad_id";
            $params[':modalidad_id'] = $filtros['modalidad_id'];
        }
        
        $sql .= " ORDER BY i.created_at DESC";
        
        $stmt = $this->dbh->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // =====================================================
    // CONSULTAS DE ESTADÍSTICAS
    // =====================================================
    
    public function obtenerEstadisticasGenerales() {
        $stats = [];
        
        // Total de postulantes
        $stmt = $this->dbh->query("SELECT COUNT(*) as total FROM postulante WHERE activo = 1");
        $stats['total_postulantes'] = $stmt->fetch()['total'];
        
        // Total de inscripciones
        $stmt = $this->dbh->query("SELECT COUNT(*) as total FROM inscripcion WHERE activo = 1");
        $stats['total_inscripciones'] = $stmt->fetch()['total'];
        
        // Postulantes por estado
        $stmt = $this->dbh->query("
            SELECT 
                ei.nombre as estado,
                ei.color as color,
                COUNT(*) as total
            FROM postulante p
            LEFT JOIN estado_inscripcion ei ON p.estado_inscripcion_id = ei.id
            WHERE p.activo = 1
            GROUP BY ei.id, ei.nombre, ei.color
            ORDER BY total DESC
        ");
        $stats['postulantes_por_estado'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Inscripciones por modalidad
        $stmt = $this->dbh->query("
            SELECT 
                m.nombre as modalidad,
                COUNT(*) as total
            FROM inscripcion i
            LEFT JOIN modalidad m ON i.modalidad_id = m.id
            WHERE i.activo = 1
            GROUP BY m.id, m.nombre
            ORDER BY total DESC
        ");
        $stats['inscripciones_por_modalidad'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        return $stats;
    }
    
    // =====================================================
    // CONSULTAS DE UBIGEO
    // =====================================================
    
    public function obtenerDepartamentos() {
        $stmt = $this->dbh->query("
            SELECT DISTINCT departamento 
            FROM ubigeo 
            WHERE activo = 1 
            ORDER BY departamento
        ");
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
    
    public function obtenerProvincias($departamento) {
        $stmt = $this->dbh->prepare("
            SELECT DISTINCT provincia 
            FROM ubigeo 
            WHERE departamento = :departamento 
            AND activo = 1 
            ORDER BY provincia
        ");
        $stmt->execute([':departamento' => $departamento]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
    
    public function obtenerDistritos($departamento, $provincia) {
        $stmt = $this->dbh->prepare("
            SELECT id, distrito 
            FROM ubigeo 
            WHERE departamento = :departamento 
            AND provincia = :provincia 
            AND activo = 1 
            ORDER BY distrito
        ");
        $stmt->execute([
            ':departamento' => $departamento,
            ':provincia' => $provincia
        ]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>