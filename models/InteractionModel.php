<?php
class InteractionModel {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    /**
     * Helper para obtener el ID real de la imagen. 
     * Si es una copia (tiene original_image_id), devuelve el original para sincronizar likes/comentarios.
     */
    private function getEffectiveImageId($imageId) {
        $query = "SELECT original_image_id FROM imagenes WHERE id = :id LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([':id' => $imageId]);
        $originalId = $stmt->fetchColumn();
        return $originalId ?: $imageId;
    }

    /**
     * Alterna el estado de "me gusta" para una imagen (toggle).
     */
    public function toggleLike($imageId, $userId) {
        $effectiveId = $this->getEffectiveImageId($imageId);
        // Verificar existencia previa por clave compuesta
        $queryCheck = "SELECT 1 FROM interacciones_likes WHERE imagen_id = :img AND usuario_id = :user";
        $stmtCheck = $this->conn->prepare($queryCheck);
        $stmtCheck->execute([':img' => $effectiveId, ':user' => $userId]);
        
        if ($stmtCheck->fetch()) {
            $query = "DELETE FROM interacciones_likes WHERE imagen_id = :img AND usuario_id = :user";
        } else {
            $query = "INSERT INTO interacciones_likes (imagen_id, usuario_id) VALUES (:img, :user)";
        }
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([':img' => $effectiveId, ':user' => $userId]);
    }

    /**
     * Agrega un comentario, soportando hilos si se provee un ID padre.
     */
    public function addComment($imageId, $userId, $content, $parentId = null) {
        $effectiveId = $this->getEffectiveImageId($imageId);
        $query = "INSERT INTO interacciones_comentarios (imagen_id, usuario_id, comentario_id_padre, contenido) 
                  VALUES (:img, :user, :parent, :content)";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([
            ':img' => $effectiveId,
            ':user' => $userId,
            ':parent' => $parentId,
            ':content' => $content
        ]);
    }

    /**
     * Obtiene el total de likes de una imagen.
     */
    public function getLikesCount($imageId) {
        $effectiveId = $this->getEffectiveImageId($imageId);
        $query = "SELECT COUNT(*) FROM interacciones_likes WHERE imagen_id = :img";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([':img' => $effectiveId]);
        return $stmt->fetchColumn();
    }

    /**
     * Verifica si un usuario específico le dio like a una imagen.
     */
    public function userLiked($imageId, $userId) {
        $effectiveId = $this->getEffectiveImageId($imageId);
        $query = "SELECT 1 FROM interacciones_likes WHERE imagen_id = :img AND usuario_id = :user";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([':img' => $effectiveId, ':user' => $userId]);
        return (bool)$stmt->fetch();
    }

    /**
     * Obtiene la lista de comentarios de una imagen con los nombres de usuario.
     */
    public function getComments($imageId) {
        $effectiveId = $this->getEffectiveImageId($imageId);
        $query = "SELECT c.*, u.username 
                  FROM interacciones_comentarios c
                  JOIN usuarios u ON c.usuario_id = u.id
                  WHERE c.imagen_id = :img
                  ORDER BY c.created_at ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([':img' => $effectiveId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Envía una solicitud de seguimiento.
     */
    public function sendFollowRequest($followerId, $followedId) {
        $query = "INSERT INTO seguidores (seguidor_id, seguido_id, estado) 
                  VALUES (:follower, :followed, 'pendiente')
                  ON DUPLICATE KEY UPDATE estado = 'pendiente'";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([':follower' => $followerId, ':followed' => $followedId]);
    }

    /**
     * Rechaza una solicitud de seguimiento.
     */
    public function rejectFollowRequest($followerId, $followedId) {
        $query = "UPDATE seguidores SET estado = 'rechazada' WHERE seguidor_id = :follower AND seguido_id = :followed";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([':follower' => $followerId, ':followed' => $followedId]);
    }

    /**
     * Lógica Crítica: Acepta solicitud y dispara clonación de imágenes "likeadas".
     */
    public function acceptFollowRequest($followerId, $followedId) {
        $this->conn->beginTransaction();
        try {
            // 1. Actualizar estado a 'aceptada'
            $query = "UPDATE seguidores SET estado = 'aceptada' WHERE seguidor_id = :follower AND seguido_id = :followed";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([':follower' => $followerId, ':followed' => $followedId]);

            // 2. Obtener datos del seguido para el título del nuevo álbum del seguidor
            $queryUser = "SELECT nombre, apellido FROM usuarios WHERE id = :id";
            $stmtUser = $this->conn->prepare($queryUser);
            $stmtUser->execute([':id' => $followedId]);
            $user = $stmtUser->fetch(PDO::FETCH_ASSOC);

            if (!$user) {
                throw new Exception("Usuario seguido no encontrado.");
            }

            $albumTitle = "Likes de " . $user['nombre'] . ' ' . $user['apellido'];

            // 3. Buscar si ya existe un álbum con ese título para este seguidor (REUTILIZACIÓN)
            $queryFindAlbum = "SELECT id FROM albumes WHERE usuario_id = :follower AND titulo = :title LIMIT 1";
            $stmtFind = $this->conn->prepare($queryFindAlbum);
            $stmtFind->execute([':follower' => $followerId, ':title' => $albumTitle]);
            $existingAlbumId = $stmtFind->fetchColumn();

            if ($existingAlbumId) {
                $newAlbumId = $existingAlbumId;
                // Limpiar imágenes previas para sincronización limpia y actualizar attribution
                $this->conn->prepare("DELETE FROM imagenes WHERE album_id = :aid")->execute([':aid' => $newAlbumId]);
                $this->conn->prepare("UPDATE albumes SET likes_from_user_id = :followed WHERE id = :aid")
                           ->execute([':followed' => $followedId, ':aid' => $newAlbumId]);
            } else {
                // Crear nuevo álbum con attribution
                $queryAlbum = "INSERT INTO albumes (usuario_id, likes_from_user_id, titulo, descripcion, tipo, privacidad) 
                               VALUES (:usuario_id, :likes_from, :titulo, 'Álbum automático de likes', 'normal', 'privado')";
                $stmtAlbum = $this->conn->prepare($queryAlbum);
                $stmtAlbum->execute([
                    ':usuario_id' => $followerId, 
                    ':likes_from' => $followedId,
                    ':titulo' => $albumTitle
                ]);
                $newAlbumId = $this->conn->lastInsertId();
            }

            // 4. Clonación de registros: Insertar en el álbum como PRIVADOS con autoría original e ID de origen
            // Usamos INSERT INTO ... SELECT para mayor eficiencia y evitar problemas de memoria/timeout
            // UNKNOWN COLUMN FIX: Join albumes to get i.usuario_id (which is actually a.usuario_id)
            $queryClone = "INSERT INTO imagenes (album_id, original_autor_id, original_image_id, titulo, url_almacen, mime_type, tamano_bytes, privacidad)
                           SELECT :album_id, a.usuario_id, i.id, i.titulo, i.url_almacen, i.mime_type, i.tamano_bytes, 'privado'
                           FROM interacciones_likes l
                           JOIN imagenes i ON l.imagen_id = i.id
                           JOIN albumes a ON i.album_id = a.id
                           WHERE l.usuario_id = :followed";
            
            $stmtClone = $this->conn->prepare($queryClone);
            $stmtClone->execute([
                ':album_id' => $newAlbumId,
                ':followed' => $followedId
            ]);

            $this->conn->commit();
            return true;
        } catch (Exception $e) {
            $this->conn->rollBack();
            error_log("Error transaccional en acceptFollowRequest: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Obtiene el estado de seguimiento entre dos usuarios.
     */
    public function getFollowStatus($followerId, $followedId) {
        $query = "SELECT estado FROM seguidores WHERE seguidor_id = :follower AND seguido_id = :followed LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([':follower' => $followerId, ':followed' => $followedId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $row['estado'] : null;
    }

    /**
     * Lista las solicitudes de seguimiento pendientes para un usuario.
     */
    public function getPendingRequests($followedId) {
        $query = "SELECT s.*, u.username, u.nombre, u.apellido 
                  FROM seguidores s
                  JOIN usuarios u ON s.seguidor_id = u.id
                  WHERE s.seguido_id = :followed AND s.estado = 'pendiente'";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([':followed' => $followedId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Obtiene la lista de seguidores aceptados de un usuario.
     */
    public function getFollowers($userId) {
        $query = "SELECT u.id, u.username, u.nombre, u.apellido, i.url_almacen as foto_perfil
                  FROM seguidores s
                  JOIN usuarios u ON s.seguidor_id = u.id
                  LEFT JOIN historial_fotos_perfil h ON u.foto_perfil_actual_id = h.id
                  LEFT JOIN imagenes i ON h.imagen_id = i.id
                  WHERE s.seguido_id = :user AND s.estado = 'aceptada'";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([':user' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Obtiene la lista de artesanos seguidos por un usuario.
     */
    public function getFollowing($userId) {
        $query = "SELECT u.id, u.username, u.nombre, u.apellido, i.url_almacen as foto_perfil
                  FROM seguidores s
                  JOIN usuarios u ON s.seguido_id = u.id
                  LEFT JOIN historial_fotos_perfil h ON u.foto_perfil_actual_id = h.id
                  LEFT JOIN imagenes i ON h.imagen_id = i.id
                  WHERE s.seguidor_id = :user AND s.estado = 'aceptada'";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([':user' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Elimina una relación de seguimiento (unfollow / eliminar) y su álbum asociado.
     */
    public function removeFollow($followerId, $followedId) {
        $this->conn->beginTransaction();
        try {
            // 1. Obtener datos del seguido para reconstruir el título del álbum
            $queryUser = "SELECT nombre, apellido FROM usuarios WHERE id = :id";
            $stmtUser = $this->conn->prepare($queryUser);
            $stmtUser->execute([':id' => $followedId]);
            $user = $stmtUser->fetch(PDO::FETCH_ASSOC);

            if ($user) {
                $albumTitle = "Likes de " . $user['nombre'] . ' ' . $user['apellido'];
                
                // 2. Buscar y eliminar el álbum de likes del seguidor
                // Primero obtenemos el ID para limpiar imágenes (en caso de que no haya ON DELETE CASCADE)
                $queryAlbum = "SELECT id FROM albumes WHERE usuario_id = :follower AND titulo = :title LIMIT 1";
                $stmtAlbum = $this->conn->prepare($queryAlbum);
                $stmtAlbum->execute([':follower' => $followerId, ':title' => $albumTitle]);
                $albumId = $stmtAlbum->fetchColumn();

                if ($albumId) {
                    $this->conn->prepare("DELETE FROM imagenes WHERE album_id = :aid")->execute([':aid' => $albumId]);
                    $this->conn->prepare("DELETE FROM albumes WHERE id = :aid")->execute([':aid' => $albumId]);
                }
            }

            // 3. Eliminar la relación de seguimiento
            $query = "DELETE FROM seguidores WHERE seguidor_id = :follower AND seguido_id = :followed";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([':follower' => $followerId, ':followed' => $followedId]);

            $this->conn->commit();
            return true;
        } catch (Exception $e) {
            $this->conn->rollBack();
            error_log("Error en removeFollow cleanup: " . $e->getMessage());
            return false;
        }
    }
}
?>
