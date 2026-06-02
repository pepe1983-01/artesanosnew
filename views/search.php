<?php
if(session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../controllers/ImageController.php';
require_once __DIR__ . '/../controllers/InteractionController.php';
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../controllers/AlbumController.php';

$albumController = new AlbumController();
$userModel = new UserModel((new Database())->getConnection()); // Corrected the malformed line
$interactionController = new InteractionController();

$query = isset($_GET['q']) ? $_GET['q'] : '';
$searchType = isset($_GET['t']) ? $_GET['t'] : 'todo';
$albumResults = [];
$userResults = [];
$message = "";
$messageType = "info";

// Procesar solicitud de seguimiento
if (isset($_POST['action']) && $_POST['action'] === 'follow') {
    $res = $interactionController->followUser($_POST['user_id']);
    $message = $res['message'];
    $messageType = $res['success'] ? "success" : "danger";
}

if (!empty($query)) {
    // Buscar Álbumes (Colecciones)
    if ($searchType === 'todo' || $searchType === 'obras' || $searchType === 'colecciones') {
        $resAlb = $albumController->search($query);
        if ($resAlb['success']) {
            $albumResults = $resAlb['data'];
        }
    }

    // Buscar Usuarios
    if ($searchType === 'todo' || $searchType === 'artesanos') {
        $currentUserId = $_SESSION['user_id'] ?? 0;
        $userResults = $userModel->searchUsers($query, $currentUserId);
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buscador - Artesanos.com</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/main.css?v=<?php echo time(); ?>">
    <style>
        .search-filters {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
            background: var(--bg-cream);
            padding: 0.5rem;
            border-radius: 50px;
            width: fit-content;
        }
        .filter-link {
            text-decoration: none;
            color: var(--deep-text);
            padding: 0.6rem 1.5rem;
            border-radius: 50px;
            font-weight: 600;
            transition: all 0.3s var(--tr-smooth);
            font-size: 0.9rem;
        }
        .filter-link:hover {
            background: rgba(0,0,0,0.05);
        }
        .filter-link.active {
            background: var(--accent-primary);
            color: white;
            box-shadow: 0 4px 10px rgba(193, 124, 91, 0.2);
        }
        /* Estandarización de tamaños */
        .search-card-img {
            height: 220px;
            object-fit: cover;
            width: 100%;
        }
        .user-card-img {
            height: 220px;
            object-fit: cover;
            width: 100%;
        }
    </style>
</head>
<body>

    <?php include 'navbar.php'; ?>

    <main class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="mb-0">Resultados para: <span class="text-muted">"<?php echo htmlspecialchars($query); ?>"</span></h2>
            
            <div class="search-filters">
                <a href="search.php?q=<?php echo urlencode($query); ?>&t=todo" class="filter-link <?php echo $searchType === 'todo' ? 'active' : ''; ?>">Todo</a>
                <a href="search.php?q=<?php echo urlencode($query); ?>&t=colecciones" class="filter-link <?php echo ($searchType === 'colecciones' || $searchType === 'obras') ? 'active' : ''; ?>">Colecciones</a>
                <a href="search.php?q=<?php echo urlencode($query); ?>&t=artesanos" class="filter-link <?php echo $searchType === 'artesanos' ? 'active' : ''; ?>">Artesanos</a>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
                <?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if (empty($albumResults) && empty($userResults)): ?>
            <div class="text-center py-5">
                <p class="text-muted lead">No se encontraron coincidencias para tu búsqueda.</p>
                <a href="feed.php" class="btn btn-primary rounded-pill px-4">Volver al inicio</a>
            </div>
        <?php else: ?>

            <?php if (!empty($albumResults)): ?>
                <div class="mb-5">
                    <h4 class="fw-bold mb-4">Colecciones</h4>
                    <div class="row g-4">
                        <?php foreach ($albumResults as $alb): 
                            $coverPath = $alb['portada'] ? '../' . $alb['portada'] : 'https://via.placeholder.com/600x400';
                        ?>
                            <div class="col-6 col-md-3">
                                <a href="album_detail.php?id=<?php echo $alb['id']; ?>" class="text-decoration-none">
                                    <article class="art-card">
                                        <img src="<?php echo htmlspecialchars($coverPath); ?>" class="search-card-img" alt="Portada">
                                        <div class="art-card-body text-center p-3">
                                            <h6 class="fw-bold mb-1 text-dark text-truncate"><?php echo htmlspecialchars($alb['titulo']); ?></h6>
                                            <p class="small text-muted mb-0">@<?php echo htmlspecialchars($alb['username']); ?></p>
                                        </div>
                                    </article>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!empty($userResults)): ?>
                <div>
                    <h4 class="fw-bold mb-4">Artesanos</h4>
                    <div class="row g-4">
                        <?php foreach ($userResults as $u): 
                            $profilePic = $u['foto_perfil'] ? '../' . $u['foto_perfil'] : '../assets/img/default-avatar.png';
                        ?>
                            <div class="col-6 col-md-3">
                                <article class="art-card">
                                    <a href="profile.php?id=<?php echo $u['id']; ?>">
                                        <img src="<?php echo htmlspecialchars($profilePic); ?>" class="user-card-img" alt="Perfil">
                                    </a>
                                    <div class="art-card-body text-center p-3">
                                        <h6 class="fw-bold mb-2 text-dark text-truncate">
                                            <?php echo htmlspecialchars($u['nombre'] . ' ' . $u['apellido']); ?>
                                        </h6>
                                        <div class="d-grid">
                                            <form action="search.php?q=<?php echo urlencode($query); ?>&t=<?php echo $searchType; ?>" method="POST">
                                                <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                                <input type="hidden" name="action" value="follow">
                                                <button type="submit" class="btn btn-outline-primary btn-sm rounded-pill w-100">Seguir</button>
                                            </form>
                                        </div>
                                    </div>
                                </article>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

        <?php endif; ?>
    </main>

</body>
</html>
