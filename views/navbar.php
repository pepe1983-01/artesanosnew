<?php
if(session_status() === PHP_SESSION_NONE) {
    session_start();
}
?><nav class="navbar px-4">
    <a href="feed.php" class="navbar-brand" style="color: #c17c5b !important; font-weight: 800;">Artesanos.com</a>
    
    <?php if(isset($_SESSION['user_id'])): ?>
    <div class="navbar-search d-none d-lg-block mx-auto">
        <form action="search.php" method="GET" class="d-flex align-items-center">
            <div class="search-group">
                <input type="text" name="q" class="search-input" placeholder="Buscar artesanos o colecciones..." value="<?php echo isset($query) ? htmlspecialchars($query) : ''; ?>">
                <button type="submit" class="search-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                </button>
            </div>
        </form>
    </div>
    <ul class="navbar-nav ms-auto" style="flex-direction: row !important; gap: 2rem; list-style: none; margin: 0; padding: 0;">
        <li><a href="feed.php" class="nav-link" style="text-decoration: none; color: #2d3436; font-weight: 600;">Inicio</a></li>
        <li><a href="profile.php" class="nav-link" style="text-decoration: none; color: #2d3436; font-weight: 600;">Mi Perfil</a></li>
        <li><a href="../controllers/AuthController.php?action=logout" class="nav-link" style="text-decoration: none; color: #e74c3c; font-weight: 600;">Cerrar Sesión</a></li>
    </ul>
    <?php endif; ?>
</nav>
