<?php
if(session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../controllers/AlbumController.php';

$albumController = new AlbumController();
$albumId = $_GET['id'] ?? null;

if (!$albumId) {
    header("Location: profile.php");
    exit();
}

// Obtener datos del álbum y sus imágenes
// Necesitamos un método en AlbumController para esto, o usar el modelo directamente
$albumsResult = $albumController->listMyAlbums(); // Esto solo lista los del usuario actual
// Como no hay un "getAlbumDetail" público en el controller todavía, voy a improvisar o añadirlo.
// Para propósitos de este ejercicio, asumiré que podemos obtener imágenes del modelo.

require_once __DIR__ . '/../models/AlbumModel.php';
require_once __DIR__ . '/../config/Database.php';
$db = (new Database())->getConnection();
$albumModel = new AlbumModel($db);

$album = $albumModel->getById($albumId);
if (!$album) {
    die("Álbum no encontrado.");
}
$viewerId = $_SESSION['user_id'] ?? 0;
$images = $albumModel->getAlbumImages($albumId, $viewerId);

$isOwner = (isset($_SESSION['user_id']) && $album['usuario_id'] == $_SESSION['user_id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'delete_album') {
        $deleteRes = $albumController->deleteAlbum($albumId);
        if ($deleteRes['success']) {
            header("Location: profile.php");
            exit();
        } else {
            $error = $deleteRes['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($album['titulo']); ?> - Artesanos.com</title>
    <link rel="stylesheet" href="../assets/css/main.css?v=<?php echo time(); ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

    <?php include 'navbar.php'; ?>

    <main class="container py-5">
        <div class="d-flex justify-content-end mb-4">
            <?php if ($isOwner): ?>
                <form action="album_detail.php?id=<?php echo $albumId; ?>" method="POST" onsubmit="return confirm('¿Borrar este álbum?');">
                    <input type="hidden" name="action" value="delete_album">
                    <button type="submit" class="btn btn-outline-danger px-4 rounded-pill">Borrar Colección</button>
                </form>
            <?php endif; ?>
        </div>

        <div class="row g-4">
            <?php if (empty($images)): ?>
                <p class="text-center py-5 text-muted">Aún no hay obras en este álbum.</p>
            <?php else: 
                // DETERMINAR PORTADA
                $isLikesAlbum = (strpos($album['titulo'], 'Likes de ') === 0);
                
                if ($isLikesAlbum) {
                    $coverPath = 'assets/img/album-likes.png';
                    $coverTitle = "Colección de Favoritos";
                } else {
                    // La primera imagen es la PORTADA para álbumes normales
                    $coverObj = array_shift($images);
                    $coverPath = $coverObj['url_almacen'];
                    $coverTitle = $coverObj['titulo'] ?: 'Sin título';
                }
            ?>
                <!-- Portada destacados (Hero Section) -->
                <div class="col-12 mb-5">
                    <div class="detail-main p-0 overflow-hidden" style="border-radius: 30px;">
                        <div class="row g-0">
                            <div class="col-md-7">
                                <img src="../<?php echo htmlspecialchars($coverPath); ?>" class="img-display w-100" style="height: 550px; object-fit: cover; border-radius: 0;" alt="Portada">
                            </div>
                            <div class="col-md-5 d-flex align-items-center p-5">
                                <div>
                                    <span class="text-uppercase tracking-widest small fw-bold text-accent d-block mb-2">
                                        <?php echo $isLikesAlbum ? 'Sincronizado vía Seguimiento' : 'Colección de Arte'; ?>
                                    </span>
                                    <h1 class="display-5 fw-bold mb-2"><?php echo htmlspecialchars($album['titulo']); ?></h1>
                                    
                                    <p class="mb-4">
                                        <?php if ($isLikesAlbum && $album['origin_username']): ?>
                                            <span class="text-muted small">Coleccionado por: <a href="profile.php?id=<?php echo $album['usuario_id']; ?>" class="text-decoration-none text-dark fw-bold">@<?php echo htmlspecialchars($album['owner_username']); ?></a></span>
                                            <div class="mt-2">
                                                <span class="small text-muted d-block">Likes originales de:</span>
                                                <a href="profile.php?id=<?php echo $album['likes_from_user_id']; ?>" class="text-decoration-none text-accent fw-bold h5">
                                                    @<?php echo htmlspecialchars($album['origin_username']); ?>
                                                </a>
                                            </div>
                                        <?php else: ?>
                                            <a href="profile.php?id=<?php echo $album['usuario_id']; ?>" class="text-decoration-none text-accent fw-bold h5">
                                                @<?php echo htmlspecialchars($album['username']); ?>
                                            </a>
                                        <?php endif; ?>
                                    </p>

                                    <p class="text-muted lead mb-0">
                                        <?php echo htmlspecialchars($album['descripcion'] ?: 'Explora esta colección exclusiva.'); ?>
                                    </p>

                                    <div class="mt-4 pt-4 border-top">
                                        <span class="small text-muted">
                                            <?php echo $isLikesAlbum ? 'Nota:' : 'Obra representativa:'; ?>
                                        </span>
                                        <div class="fw-bold text-dark mt-1">
                                            <?php echo $isLikesAlbum ? 'Este álbum se actualiza automáticamente con los likes del artesano.' : htmlspecialchars($coverTitle); ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12">
                    <h5 class="fw-bold mb-3">Obras en este álbum</h5>
                </div>

                <?php if (empty($images)): ?>
                    <div class="col-12">
                        <p class="text-muted small">No hay más obras adicionales.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($images as $img): ?>
                        <div class="col-6 col-md-3">
                            <a href="image_detail.php?id=<?php echo $img['id']; ?>" class="text-decoration-none">
                                <article class="art-card">
                                    <img src="../<?php echo htmlspecialchars($img['url_almacen']); ?>" class="art-card-img" alt="Obra">
                                    <div class="art-card-body">
                                        <h6 class="fw-bold mb-1 text-dark text-center"><?php echo htmlspecialchars($img['titulo'] ?: 'Sin título'); ?></h6>
                                        <?php if (!empty($img['original_username'])): ?>
                                            <div class="text-center">
                                                <small class="text-accent fw-bold" style="font-size: 0.75rem;">
                                                    @<?php echo htmlspecialchars($img['original_username']); ?>
                                                </small>
                                            </div>
                                        <?php else: ?>
                                            <div class="text-center">
                                                <small class="text-muted" style="font-size: 0.75rem;">
                                                    @<?php echo htmlspecialchars($album['username']); ?>
                                                </small>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </article>
                            </a>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </main>

</body>
</html>
