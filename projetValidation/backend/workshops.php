<?php
session_start();
require_once 'config/connexion-pdo.php';

$sql = "SELECT a.*, u.nom, u.prenom 
        FROM atelier a 
        JOIN utilisateur u ON a.id_artisan = u.id_utilisateur 
        WHERE a.statut = 'programme' AND a.date_debut > NOW() 
        ORDER BY a.date_debut ASC";
$stmt = $pdo->query($sql);
$ateliers = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Art Tunisien - Ateliers & Formations</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&family=Playfair+Display:wght@400;700&display=swap" rel="stylesheet">
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        :root { --primary-color:#C1272D; --secondary-color:#E6B87E; --accent-color:#005F8A; --dark-color:#1A1A1A; --light-color:#F8F5F0; --gradient:linear-gradient(135deg,#C1272D,#E6B87E); --shadow:0 10px 30px rgba(193,39,45,0.1); --transition:all 0.3s ease; }
        body { font-family:'Poppins',sans-serif; background:var(--light-color); }
        .container { max-width:1200px; margin:0 auto; padding:0 20px; }
        /* Navigation */
        .navbar { position:fixed; top:0; left:0; width:100%; background:rgba(255,255,255,0.95); backdrop-filter:blur(10px); z-index:1000; padding:20px 0; border-bottom:2px solid var(--secondary-color); }
        .navbar .container { display:flex; justify-content:space-between; align-items:center; }
        .logo { font-family:'Playfair Display',serif; font-size:1.8rem; font-weight:700; color:var(--dark-color); text-decoration:none; }
        .logo span { color:var(--primary-color); }
        .nav-links { display:flex; gap:2rem; }
        .nav-links a { font-weight:500; text-decoration:none; color:var(--dark-color); padding:5px 0; }
        .nav-links a.active { color:var(--primary-color); border-bottom:2px solid var(--primary-color); }
        .menu-toggle { display:none; background:none; border:none; font-size:1.5rem; cursor:pointer; }
        /* Page header */
        .page-header { padding-top:140px; padding-bottom:60px; text-align:center; background:linear-gradient(rgba(248,245,240,0.9),rgba(248,245,240,0.9)), url('https://images.unsplash.com/photo-1582555172866-f73bb12a2ab3?w=1200'); background-size:cover; }
        .page-header h1 { font-size:3rem; color:var(--primary-color); }
        /* Grille ateliers */
        .workshops { padding:60px 0; }
        .section-title { font-size:2.2rem; text-align:center; color:var(--primary-color); margin-bottom:1rem; position:relative; }
        .section-title::after { content:''; position:absolute; bottom:-10px; left:50%; transform:translateX(-50%); width:80px; height:3px; background:var(--gradient); }
        .section-subtitle { text-align:center; max-width:700px; margin:1.5rem auto 3rem; color:#666; }
        .workshops-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(320px,1fr)); gap:2rem; }
        .workshop-card { background:white; border-radius:15px; overflow:hidden; box-shadow:var(--shadow); transition:var(--transition); border-top:4px solid var(--accent-color); }
        .workshop-card:hover { transform:translateY(-5px); }
        .workshop-image { height:160px; background:linear-gradient(135deg, #005F8A, #C1272D); display:flex; align-items:center; justify-content:center; color:white; font-size:3rem; }
        .workshop-card h3 { font-size:1.4rem; margin:1rem 1rem 0.5rem; color:var(--accent-color); }
        .workshop-card p { margin:0 1rem 1rem; color:#555; }
        .workshop-details { margin:0 1rem 1rem; font-size:0.85rem; color:#555; }
        .workshop-btn { display:inline-block; margin:0 1rem 1.5rem; padding:10px 20px; background:var(--primary-color); color:white; border-radius:50px; text-decoration:none; font-weight:600; transition:var(--transition); }
        .workshop-btn:hover { background:var(--accent-color); }
        /* Footer */
        .footer { background:var(--dark-color); color:white; padding:40px 0 20px; margin-top:40px; }
        .footer-content { display:grid; grid-template-columns:repeat(3,1fr); gap:2rem; }
        .footer a { color:rgba(255,255,255,0.7); text-decoration:none; }
        .footer-bottom { text-align:center; padding-top:20px; border-top:1px solid rgba(255,255,255,0.1); margin-top:20px; }
        .tunisian-flag { margin-top:0.5rem; color:var(--secondary-color); }
        @media (max-width:768px) { .nav-links { display:none; } .menu-toggle { display:block; } .workshops-grid { grid-template-columns:1fr; } }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <a href="../frontend/index.html" class="logo">Art<span>Tunisien</span></a>
            <div class="nav-links">
                <a href="../frontend/index.html">Accueil</a>
                <a href="galerie.php">Galerie</a>
                <a href="contact.php">Contact</a>
                <a href="workshops.php" class="active">Ateliers</a>
                <a href="../backend/login.php">Se connecter</a>
                <a href="../backend/register.php">S'inscrire</a>
            </div>
            <button class="menu-toggle"><i class="fas fa-bars"></i></button>
        </div>
    </nav>

    <section class="page-header">
        <div class="container">
            <h1>Ateliers & Formations</h1>
            <p>Initiez-vous aux arts traditionnels tunisiens avec nos artisans passionnés.</p>
        </div>
    </section>

    <section class="workshops">
        <div class="container">
            <h2 class="section-title">Nos prochains ateliers</h2>
            <p class="section-subtitle">Inscrivez-vous et découvrez des savoir-faire uniques.</p>
            <div class="workshops-grid">
                <?php if (empty($ateliers)): ?>
                    <p style="text-align:center; grid-column:1/-1;">Aucun atelier programmé pour le moment. Revenez bientôt !</p>
                <?php else: ?>
                    <?php foreach ($ateliers as $a): 
                        // Compter le nombre d'inscriptions pour afficher les places restantes
                        $stmt = $pdo->prepare("SELECT COUNT(*) FROM inscription_atelier WHERE id_atelier = ? AND statut = 'confirmee'");
                        $stmt->execute([$a['id_atelier']]);
                        $inscrits = $stmt->fetchColumn();
                        $placesRestantes = $a['capacite_max'] - $inscrits;
                        $icone = 'fa-calendar-alt';
                        if (stripos($a['titre'], 'Mosaïque') !== false) $icone = 'fa-chess-board';
                        elseif (stripos($a['titre'], 'Tissage') !== false) $icone = 'fa-rug';
                        elseif (stripos($a['titre'], 'Poterie') !== false) $icone = 'fa-jug';
                    ?>
                        <div class="workshop-card">
                            <div class="workshop-image"><i class="fas <?php echo $icone; ?>"></i></div>
                            <h3><?php echo htmlspecialchars($a['titre']); ?></h3>
                            <p><?php echo nl2br(htmlspecialchars(substr($a['description'], 0, 100))); ?>...</p>
                            <div class="workshop-details">
                                <p><i class="fas fa-calendar-alt"></i> <?php echo date('d/m/Y H:i', strtotime($a['date_debut'])); ?></p>
                                <p><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($a['lieu']); ?></p>
                                <p><i class="fas fa-users"></i> <?php echo $placesRestantes; ?> / <?php echo $a['capacite_max']; ?> places</p>
                                <p><i class="fas fa-taka"></i> <?php echo $a['prix'] > 0 ? $a['prix'] . ' DT' : 'Gratuit'; ?></p>
                            </div>
                            <a href="inscription_atelier.php?id=<?php echo $a['id_atelier']; ?>" class="workshop-btn">S'inscrire</a>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div><a href="../frontend/index.html" class="logo">Art<span>Tunisien</span></a><p>Préservation du patrimoine artistique tunisien.</p></div>
                <div><h4>Navigation</h4><a href="../frontend/index.html">Accueil</a><br><a href="../frontend/galerie.html">Galerie</a><br><a href="contact.php">Contact</a><br><a href="workshops.php">Ateliers</a></div>
                <div><h4>Suivez-nous</h4><div><a href="#"><i class="fab fa-instagram"></i></a> <a href="#"><i class="fab fa-facebook"></i></a></div></div>
            </div>
            <div class="footer-bottom"><p>&copy; 2025 Art Tunisien</p><p class="tunisian-flag">🇹🇳 Fièrement tunisien</p></div>
        </div>
    </footer>
    <script>document.querySelector('.menu-toggle')?.addEventListener('click',()=>{document.querySelector('.nav-links').style.display='flex';});</script>
</body>
</html>