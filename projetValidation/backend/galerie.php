<?php
session_start();
require_once 'config/connexion-pdo.php';

$categorie_slug = isset($_GET['categorie']) ? trim($_GET['categorie']) : '';

$sql = "SELECT o.*, u.nom AS artisan_nom, u.prenom AS artisan_prenom, c.nom AS categorie_nom, c.slug AS categorie_slug
        FROM oeuvre o
        JOIN utilisateur u ON o.id_artisan = u.id_utilisateur
        JOIN categorie c ON o.id_categorie = c.id_categorie
        WHERE o.statut = 'published'";

$params = [];
if (!empty($categorie_slug)) {
    $sql .= " AND c.slug = ?";
    $params[] = $categorie_slug;
}
$sql .= " ORDER BY o.date_creation DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$oeuvres = $stmt->fetchAll();

$catStmt = $pdo->query("SELECT id_categorie, nom, slug FROM categorie ORDER BY nom");
$categories = $catStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Art Tunisien - Galerie</title>
    <link rel="stylesheet" href="../frontend/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&family=Playfair+Display:wght@400;700&display=swap" rel="stylesheet">
    <style>
        .gallery-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1.5rem;
        }
        .artwork-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        .artwork-card:hover {
            transform: translateY(-5px);
        }
        .artwork-image {
            position: relative;
            height: 220px;
            overflow: hidden;
        }
        .artwork-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s;
        }
        .artwork-card:hover .artwork-image img {
            transform: scale(1.05);
        }
        .artwork-overlay {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: linear-gradient(transparent, rgba(0,0,0,0.7));
            padding: 1rem;
            color: white;
            transform: translateY(100%);
            transition: transform 0.3s;
        }
        .artwork-card:hover .artwork-overlay {
            transform: translateY(0);
        }
        .artwork-overlay h3 {
            font-size: 1.1rem;
            margin-bottom: 0.2rem;
        }
        .artwork-overlay p {
            font-size: 0.8rem;
            margin-bottom: 0.5rem;
            color: #eee;
        }
        .view-btn {
            background: #C1272D;
            color: white;
            border: none;
            padding: 5px 12px;
            border-radius: 20px;
            cursor: pointer;
            font-size: 0.8rem;
        }
        .no-results {
            text-align: center;
            grid-column: 1 / -1;
            padding: 2rem;
            color: #666;
        }
        .active-filter {
            background: #C1272D;
            color: white;
            border-color: #C1272D;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="container">
            <a href="../frontend/index.html" class="logo">Art<span>Tunisien</span></a>
            <div class="nav-links">
                <a href="../frontend/index.html">Accueil</a>
                <a href="galerie.php" class="active">Galerie</a>
                <a href="contact.php">Contact</a>
                <a href="workshops.php">Ateliers</a>
                <a href="../backend/login.php">Se connecter</a>
                <a href="../backend/register.php">S'inscrire</a>
            </div>
            <button class="menu-toggle">
                <i class="fas fa-bars"></i>
            </button>
        </div>
    </nav>

    <!-- Gallery Header -->
    <section class="page-header">
        <div class="container">
            <h1>Notre Galerie d'Art</h1>
            <p>Explorez la richesse de l'artisanat tunisien à travers nos collections.</p>
            
            <!-- Gallery Filter -->
            <div class="gallery-filter">
                <a href="galerie.php" class="filter-btn <?php echo empty($categorie_slug) ? 'active-filter' : ''; ?>">Toutes</a>
                <?php foreach ($categories as $cat): ?>
                    <a href="galerie.php?categorie=<?php echo urlencode($cat['slug']); ?>" 
                       class="filter-btn <?php echo ($categorie_slug === $cat['slug']) ? 'active-filter' : ''; ?>">
                        <?php echo htmlspecialchars($cat['nom']); ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Gallery Grid -->
    <section class="gallery">
        <div class="container">
            <div class="gallery-grid">
                <?php if (empty($oeuvres)): ?>
                    <div class="no-results">
                        <i class="fas fa-palette" style="font-size: 3rem; color: #C1272D; margin-bottom: 1rem; display: inline-block;"></i>
                        <p>Aucune œuvre trouvée dans cette catégorie.</p>
                        <a href="galerie.php" class="btn-primary" style="display: inline-block; margin-top: 1rem;">Voir toutes les œuvres</a>
                    </div>
                <?php else: ?>
                    <?php foreach ($oeuvres as $oeuvre): ?>
                        <div class="artwork-card" data-category="<?php echo htmlspecialchars($oeuvre['categorie_slug']); ?>">
                            <div class="artwork-image">
                                <?php if (!empty($oeuvre['image_url'])): ?>
                                    <img src="<?php echo htmlspecialchars($oeuvre['image_url']); ?>" alt="<?php echo htmlspecialchars($oeuvre['titre']); ?>">
                                <?php else: ?>
                                    <img src="https://via.placeholder.com/400x300?text=Art+Tunisien" alt="Image non disponible">
                                <?php endif; ?>
                                <div class="artwork-overlay">
                                    <h3><?php echo htmlspecialchars($oeuvre['titre']); ?></h3>
                                    <p><?php echo htmlspecialchars($oeuvre['artisan_prenom'] . ' ' . $oeuvre['artisan_nom']); ?> • <?php echo htmlspecialchars($oeuvre['categorie_nom']); ?></p>
                                    <button class="view-btn" onclick="alert('Détails de l\'œuvre : <?php echo addslashes($oeuvre['titre']); ?>\nPrix : <?php echo $oeuvre['prix']; ?> DT\nDescription : <?php echo addslashes(substr($oeuvre['description'], 0, 100)); ?>...')">Voir détails</button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Regions Section -->
    <section class="regions">
        <div class="container">
            <h2 class="section-title">Régions Artistiques de Tunisie</h2>
            <p class="section-subtitle">Chaque région de Tunisie possède ses spécialités artisanales uniques.</p>
            
            <div class="regions-grid">
                <div class="region-card">
                    <div class="region-image">
                        <img src="../frontend/media/nabeul.jpg" alt="Nabeul">
                        <div class="region-overlay">
                            <h3>Nabeul</h3>
                            <p>Capitale de la poterie et de la céramique</p>
                        </div>
                    </div>
                </div>
                
                <div class="region-card">
                    <div class="region-image">
                        <img src="../frontend/media/kairouan.jpg" alt="Kairouan">
                        <div class="region-overlay">
                            <h3>Kairouan</h3>
                            <p>Renommée pour ses tapis et tapisseries</p>
                        </div>
                    </div>
                </div>
                
                <div class="region-card">
                    <div class="region-image">
                        <img src="../frontend/media/djerba.png" alt="Djerba">
                        <div class="region-overlay">
                            <h3>Djerba</h3>
                            <p>Île des potiers et des tisserands</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Newsletter -->
    <section class="newsletter">
        <div class="container">
            <div class="newsletter-content">
                <h2>Restez informés</h2>
                <p>Inscrivez-vous à notre newsletter pour découvrir les nouvelles œuvres et les événements autour de l'art tunisien.</p>
                <form class="newsletter-form" method="POST" action="newsletter.php">
                    <input type="email" name="email" placeholder="Votre adresse email" required>
                    <button type="submit" class="btn-primary">S'abonner</button>
                </form>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-logo">
                    <a href="../frontend/index.html" class="logo">Art<span>Tunisien</span></a>
                    <p>Préservation et promotion du patrimoine artistique tunisien.</p>
                </div>
                <div class="footer-links">
                    <h4>Navigation</h4>
                    <a href="../frontend/index.html">Accueil</a>
                    <a href="galerie.php">Galerie</a>
                    <a href="contact.php">Contact</a>
                    <a href="workshops.php">Ateliers</a>
                </div>
                <div class="footer-social">
                    <h4>Nous suivre</h4>
                    <div class="social-icons">
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-facebook-f"></i></a>
                        <a href="#"><i class="fab fa-youtube"></i></a>
                        <a href="#"><i class="fab fa-tiktok"></i></a>
                    </div>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2025 Art Tunisien. Tous droits réservés.</p>
                <p class="tunisian-flag">🇹🇳 Fièrement tunisien</p>
            </div>
        </div>
    </footer>

    <script>
        const menuBtn = document.querySelector('.menu-toggle');
        const navLinks = document.querySelector('.nav-links');
        if (menuBtn) {
            menuBtn.addEventListener('click', () => {
                navLinks.classList.toggle('active');
            });
        }
        document.querySelectorAll('.nav-links a').forEach(link => {
            link.addEventListener('click', () => navLinks.classList.remove('active'));
        });
    </script>
</body>
</html>