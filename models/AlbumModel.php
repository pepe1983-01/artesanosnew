<?php
class AlbumModel {
    private $conn;
    private $table_name = "albumes";

    public function __construct($db) {
        $this->conn = $db;
    }

    /**
     * Crea un nuevo álbum para el usuario.
     */
    public function create($userId, $titulo, $descripcion = null) {
        $query = "INSERT INTO " . $this->table_name . " (usuario_id, titulo, descripcion) VALUES (:usuario_id, :titulo, :descripcion)";
        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":usuario_id", $userId);
        $stmt->bindParam(":titulo", $titulo);
        $stmt->bindParam(":descripcion", $descripcion);

        if($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        return false;
    }

    /**
     * Obtiene los álbumes de un usuario, excluyendo el de perfil.
     */
    public function getUserAlbums($userId) {
        // Obtenemos los álbumes del usuario. Si están marcados como privados, solo el dueño los verá.
        $currentUserId = $_SESSION['user_id'] ?? 0;
        
        $query = "SELECT * FROM " . $this->table_name . " 
                  WHERE usuario_id = :usuario_id 
                  AND tipo = 'normal' ";
        
        if ($userId != $currentUserId) {
            $query .= " AND privacidad = 'publico' ";
        }
        
        $query .= " ORDER BY created_at DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":usuario_id", $userId);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Obtiene todas las imágenes de un álbum, incluyendo el autor original si existe.
     */
    public function getAlbumImages($albumId, $viewerId = 0) {
        $query = "SELECT i.*, u.username as original_username, u.nombre as original_nombre, u.apellido as original_apellido
                  FROM imagenes i
                  LEFT JOIN usuarios u ON i.original_autor_id = u.id
                  JOIN albumes a ON i.album_id = a.id
                  WHERE i.album_id = :album_id 
                  AND (
                      i.privacidad = 'publico' 
                      OR a.usuario_id = :viewer 
                      OR EXISTS (
                          SELECT 1 FROM seguidores s 
                          WHERE s.seguidor_id = :viewer2 
                          AND s.seguido_id = a.usuario_id 
                          AND s.estado = 'aceptada'
                      )
                  )
                  ORDER BY i.created_at ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":album_id", $albumId);
        $stmt->bindParam(":viewer", $viewerId);
        $stmt->bindParam(":viewer2", $viewerId);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Obtiene una imagen para usar como portada del álbum.
     */
    public function getAlbumCover($albumId) {
        $query = "SELECT url_almacen FROM imagenes WHERE album_id = :album_id ORDER BY created_at ASC LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":album_id", $albumId);
        $stmt->execute();
        $res = $stmt->fetch(PDO::FETCH_ASSOC);
        return $res ? $res['url_almacen'] : null;
    }

    /**
     * Obtiene un álbum por ID para detalles. 
     * Incluye información del usuario dueño Y del usuario de origen de los likes si aplica.
     */
    public function getById($id) {
        $query = "SELECT a.*, 
                         u_owner.username as owner_username, u_owner.nombre as owner_nombre, u_owner.apellido as owner_apellido,
                         u_origin.username as origin_username, u_origin.nombre as origin_nombre, u_origin.apellido as origin_apellido
                  FROM " . $this->table_name . " a 
                  JOIN usuarios u_owner ON a.usuario_id = u_owner.id 
                  LEFT JOIN usuarios u_origin ON a.likes_from_user_id = u_origin.id
                  WHERE a.id = :id LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Mapeo retrocompatible simplificado para el controller
        if ($row) {
            $row['username'] = $row['owner_username'];
            $row['nombre'] = $row['owner_nombre'];
            $row['apellido'] = $row['owner_apellido'];
        }
        return $row;
    }

    /**
     * Elimina un álbum por completo.
     */
    public function delete($id) {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Obtiene todos los álbumes de usuarios con cuenta pública.
     */
    public function getAllPublicAlbums() {
        $query = "SELECT a.*, u.nombre, u.apellido, u.username                   FROM " . $this->table_name . " a 
                   JOIN usuarios u ON a.usuario_id = u.id 
                   WHERE u.es_cuenta_privada = 0 AND a.tipo = 'normal' AND a.privacidad = 'publico' 
                   ORDER BY a.created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    /**
     * Busca álbumes públicos por keyword.
     */
    public function searchAlbums($keyword) {
        $query = "SELECT a.*, u.username, u.nombre, u.apellido 
                  FROM " . $this->table_name . " a 
                  JOIN usuarios u ON a.usuario_id = u.id                   WHERE (a.titulo LIKE :k1 OR a.descripcion LIKE :k2)
                   AND u.es_cuenta_privada = 0 AND a.tipo = 'normal' AND a.privacidad = 'publico'
                   ORDER BY a.created_at DESC 
                  LIMIT 12";
        $stmt = $this->conn->prepare($query);
        $keywordParam = "%$keyword%";
        $stmt->bindParam(":k1", $keywordParam);
        $stmt->bindParam(":k2", $keywordParam);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
