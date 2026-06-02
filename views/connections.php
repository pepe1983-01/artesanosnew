<?php
if(session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../controllers/InteractionController.php';
require_once __DIR__ . '/../controllers/ProfileController.php';

$interactionController = new InteractionController();
$profileController = new ProfileController();

$currentUserId = $_SESSION['user_id'] ?? null;
if (!$currentUserId) {
    header("Location: login.html");
    exit();
}

$targetUserId = $_GET['id'] ?? $currentUserId;
$isMyProfile = ($targetUserId == $currentUserId);

// Obtener datos del usuario objetivo
$userRes = $profileController->getUserById($targetUserId);
if (!$userRes['success']) {
    die("Usuario no encontrado.");
}
$user = $userRes['data'];

$tab = $_GET['tab'] ?? 'seguidores';

// Procesar acciones de eliminación si es mi perfil
$message = "";
$messageType = "";

if ($isMyProfile && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'unfollow') {
            $res = $interactionController->unfollow($_POST['target_id']);
        } elseif ($_POST['action'] === 'remove_follower') {
            $res = $interactionController->removeFollower($_POST['target_id']);
        }
        $message = $res['message'];
        $messageType = $res['success'] ? "success" : "danger";
    }
}

$followers = $interactionController->getFollowersList($targetUserId);
$following = $interactionController->getFollowingList($targetUserId);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Conexiones - Artesanos.com</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/main.css?v=<?php echo time(); ?>">
    <style>
        .connection-card {
            background: white;
            border-radius: 20px;
            padding: 1.2rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: var(--shadow-small);
            transition: transform 0.3s var(--tr-smooth);
            margin-bottom: 1rem;
        }
        .connection-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-premium);
        }
        .connection-img {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
            background: #eee;
        }
        .nav-pills .nav-link {
            border-radius: 50px;
            padding: 0.8rem 2rem;
            color: var(--deep-text);
            font-weight: 600;
        }
        .nav-pills .nav-link.active {
            background: var(--accent-primary);
            color: white;
        }
    </style>
</head>
<body>

    <?php include 'navbar.php'; ?>

    <main class="container py-5">
        <div class="mb-4">
            <h2 class="fw-bold mb-1">
                <?php echo $isMyProfile ? "Mis Conexiones" : "Conexiones de " . htmlspecialchars($user['nombre']); ?>
            </h2>
            <p class="text-muted">Gestiona tus seguidores y los artesanos que sigues.</p>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show mb-4 rounded-pill px-4" role="alert">
                <?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <ul class="nav nav-pills mb-5 justify-content-center gap-2" id="connectionTabs" role="tablist">
            <li class="nav-item">
                <button class="nav-link <?php echo $tab === 'seguidores' ? 'active' : ''; ?>" id="followers-tab" data-bs-toggle="pill" data-bs-target="#followers" type="button">
                    Seguidores (<?php echo count($followers); ?>)
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link <?php echo $tab === 'seguidos' ? 'active' : ''; ?>" id="following-tab" data-bs-toggle="pill" data-bs-target="#following" type="button">
                    Seguidos (<?php echo count($following); ?>)
                </button>
            </li>
        </ul>

        <div class="tab-content">
            <!-- PESTAÑA SEGUIDORES -->
            <div class="tab-pane fade <?php echo $tab === 'seguidores' ? 'show active' : ''; ?>" id="followers">
                <div class="row">
                    <?php if (empty($followers)): ?>
                        <div class="col-12 text-center py-5">
                            <p class="text-muted lead italic">No hay seguidores que mostrar.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($followers as $f): 
                            $foto = $f['foto_perfil'] ? '../' . $f['foto_perfil'] : '../assets/img/default-avatar.png';
                        ?>
                            <div class="col-md-6">
                                <div class="connection-card">
                                    <div class="d-flex align-items-center gap-3">
                                        <img src="<?php echo htmlspecialchars($foto); ?>" class="connection-img" alt="Perfil">
                                        <div>
                                            <h6 class="mb-0 fw-bold"><?php echo htmlspecialchars($f['nombre'] . ' ' . $f['apellido']); ?></h6>
                                            <a href="profile.php?id=<?php echo $f['id']; ?>" class="text-muted small text-decoration-none">@<?php echo htmlspecialchars($f['username']); ?></a>
                                        </div>
                                    </div>
                                    <?php if ($isMyProfile): ?>
                                        <form action="connections.php?tab=seguidores" method="POST">
                                            <input type="hidden" name="action" value="remove_follower">
                                            <input type="hidden" name="target_id" value="<?php echo $f['id']; ?>">
                                            <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-3">Eliminar</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- PESTAÑA SEGUIDOS -->
            <div class="tab-pane fade <?php echo $tab === 'seguidos' ? 'show active' : ''; ?>" id="following">
                <div class="row">
                    <?php if (empty($following)): ?>
                        <div class="col-12 text-center py-5">
                            <p class="text-muted lead italic">Aún no sigues a ningún artesano.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($following as $f): 
                            $foto = $f['foto_perfil'] ? '../' . $f['foto_perfil'] : '../assets/img/default-avatar.png';
                        ?>
                            <div class="col-md-6">
                                <div class="connection-card">
                                    <div class="d-flex align-items-center gap-3">
                                        <img src="<?php echo htmlspecialchars($foto); ?>" class="connection-img" alt="Perfil">
                                        <div>
                                            <h6 class="mb-0 fw-bold"><?php echo htmlspecialchars($f['nombre'] . ' ' . $f['apellido']); ?></h6>
                                            <a href="profile.php?id=<?php echo $f['id']; ?>" class="text-muted small text-decoration-none">@<?php echo htmlspecialchars($f['username']); ?></a>
                                        </div>
                                    </div>
                                    <?php if ($isMyProfile): ?>
                                        <form action="connections.php?tab=seguidos" method="POST">
                                            <input type="hidden" name="action" value="unfollow">
                                            <input type="hidden" name="target_id" value="<?php echo $f['id']; ?>">
                                            <button type="submit" class="btn btn-outline-primary btn-sm rounded-pill px-3">Dejar de seguir</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
