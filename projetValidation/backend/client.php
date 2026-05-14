<?php
session_start();
require_once 'config/connexion-pdo.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'client') {
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
    header("Location: login.php?error=Veuillez vous connecter.");
    exit();
}

$user_id = $_SESSION['user_id'];

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profil'])) {
    $nom = trim($_POST['nom']);
    $prenom = trim($_POST['prenom']);
    $telephone = trim($_POST['telephone']);
    $adresse = trim($_POST['adresse']);
    $ville = trim($_POST['ville']);
    $code_postal = trim($_POST['code_postal']);

    if (!empty($nom) && !empty($prenom)) {
        $sql = "UPDATE utilisateur SET nom = ?, prenom = ?, telephone = ?, adresse = ?, ville = ?, code_postal = ? WHERE id_utilisateur = ?";
        $stmt = $pdo->prepare($sql);
        if ($stmt->execute([$nom, $prenom, $telephone, $adresse, $ville, $code_postal, $user_id])) {
            $message = "Profil mis à jour avec succès.";
        } else {
            $message = "Erreur lors de la mise à jour.";
        }
    } else {
        $message = "Nom et prénom requis.";
    }
}

// Traitement d'une nouvelle commande
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['valider_commande'])) {
    $panier_json = $_POST['panier_data'] ?? '';
    $panier = json_decode($panier_json, true);
    if (empty($panier)) {
        $message = "Votre panier est vide.";
    } else {
        $total = 0;
        foreach ($panier as $item) {
            $total += $item['prix'] * $item['quantite'];
        }

        $stmt = $pdo->prepare("SELECT adresse FROM utilisateur WHERE id_utilisateur = ?");
        $stmt->execute([$user_id]);
        $adresse_livraison = $stmt->fetchColumn() ?: "Adresse non renseignée";

        $pdo->beginTransaction();
        try {
            $sql = "INSERT INTO commande (date_commande, statut, total, adresse_livraison, id_client) VALUES (NOW(), 'pending', ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$total, $adresse_livraison, $user_id]);
            $commande_id = $pdo->query("SELECT LAST_INSERT_ID() AS id")->fetchColumn();

            $sql_detail = "INSERT INTO detail_commande (quantite, prix_unitaire, id_commande, id_oeuvre) VALUES (?, ?, ?, ?)";
            $stmt_detail = $pdo->prepare($sql_detail);
            foreach ($panier as $item) {
                $stmt_detail->execute([$item['quantite'], $item['prix'], $commande_id, $item['id_oeuvre']]);
            }
            $pdo->commit();
            $message = "Commande #$commande_id enregistrée avec succès !";
        } catch (Exception $e) {
            $pdo->rollBack();
            $message = "Erreur lors de l'enregistrement de la commande.";
        }
    }
}

$stmt = $pdo->prepare("SELECT * FROM utilisateur WHERE id_utilisateur = ?");
$stmt->execute([$user_id]);
$client = $stmt->fetch();

$stmt = $pdo->prepare("SELECT * FROM commande WHERE id_client = ? ORDER BY date_commande DESC");
$stmt->execute([$user_id]);
$commandes = $stmt->fetchAll();

foreach ($commandes as &$cmd) {
    $stmt = $pdo->prepare("SELECT d.*, o.titre FROM detail_commande d JOIN oeuvre o ON d.id_oeuvre = o.id_oeuvre WHERE d.id_commande = ?");
    $stmt->execute([$cmd['id_commande']]);
    $cmd['details'] = $stmt->fetchAll();
}

$catalogue = $pdo->query("SELECT id_oeuvre, titre, prix, image_url FROM oeuvre WHERE statut = 'published' ORDER BY date_creation DESC LIMIT 12")->fetchAll();

// Inscriptions aux ateliers
$stmt = $pdo->prepare("SELECT i.*, a.titre, a.date_debut, a.lieu, a.prix 
                       FROM inscription_atelier i 
                       JOIN atelier a ON i.id_atelier = a.id_atelier 
                       WHERE i.id_client = ? 
                       ORDER BY a.date_debut DESC");
$stmt->execute([$user_id]);
$inscriptions = $stmt->fetchAll();

$tab = isset($_GET['tab']) ? $_GET['tab'] : 'dashboard';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Art Tunisien - Mon compte client</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&family=Playfair+Display:wght@400;700&display=swap" rel="stylesheet">
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        :root { --primary-color:#C1272D; --secondary-color:#E6B87E; --accent-color:#005F8A; --dark-color:#1A1A1A; --light-color:#F8F5F0; --gradient:linear-gradient(135deg,#C1272D,#E6B87E); --shadow:0 10px 30px rgba(193,39,45,0.1); --transition:all 0.3s ease; }
        body { font-family:'Poppins',sans-serif; background:var(--light-color); overflow-x:hidden; }
        .client-wrapper { display:flex; min-height:100vh; }
        .client-sidebar { width:280px; background:linear-gradient(135deg,#1a1a1a 0%,#2d2d2d 100%); color:white; position:fixed; height:100vh; overflow-y:auto; transition:all 0.3s; z-index:100; }
        .sidebar-header { padding:25px 20px; border-bottom:1px solid rgba(255,255,255,0.1); text-align:center; }
        .sidebar-header .logo { font-family:'Playfair Display',serif; font-size:1.8rem; font-weight:700; color:white; text-decoration:none; }
        .sidebar-header .logo span { color:var(--primary-color); }
        .client-info { padding:20px; text-align:center; border-bottom:1px solid rgba(255,255,255,0.1); }
        .client-avatar { width:80px; height:80px; border-radius:50%; object-fit:cover; border:3px solid var(--primary-color); margin-bottom:10px; }
        .client-info h3 { font-size:1.2rem; margin-bottom:5px; }
        .client-info p { font-size:0.8rem; color:var(--secondary-color); }
        .sidebar-nav { padding:20px 0; }
        .nav-item { list-style:none; }
        .nav-link { display:flex; align-items:center; padding:12px 25px; color:rgba(255,255,255,0.7); text-decoration:none; gap:12px; font-weight:500; transition:0.3s; }
        .nav-link i { width:24px; font-size:1.2rem; }
        .nav-link:hover, .nav-link.active { background:var(--primary-color); color:white; }
        .client-main { flex:1; margin-left:280px; transition:0.3s; }
        .client-topbar { background:white; padding:15px 30px; display:flex; justify-content:space-between; align-items:center; box-shadow:0 2px 10px rgba(0,0,0,0.05); position:sticky; top:0; z-index:99; }
        .menu-toggle { display:none; background:none; border:none; font-size:1.5rem; cursor:pointer; }
        .page-title { font-family:'Playfair Display',serif; font-size:1.5rem; color:var(--primary-color); }
        .stats-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:20px; padding:30px; }
        .stat-card { background:white; border-radius:15px; padding:20px; display:flex; align-items:center; justify-content:space-between; box-shadow:0 5px 15px rgba(0,0,0,0.05); border-left:4px solid var(--primary-color); transition:0.3s; }
        .stat-card:hover { transform:translateY(-5px); }
        .stat-info h3 { font-size:1.8rem; margin-bottom:5px; }
        .stat-info p { color:#666; font-size:0.9rem; }
        .stat-icon { width:50px; height:50px; background:rgba(193,39,45,0.1); border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:1.5rem; color:var(--primary-color); }
        .client-section { padding:0 30px 30px 30px; }
        .section-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; flex-wrap:wrap; gap:15px; }
        .section-header h2 { font-size:1.5rem; color:var(--primary-color); }
        .btn-primary, .btn-secondary { display:inline-block; padding:10px 24px; border-radius:50px; font-weight:600; transition:0.3s; cursor:pointer; border:none; font-size:0.9rem; text-decoration:none; text-align:center; }
        .btn-primary { background:var(--gradient); color:white; }
        .btn-secondary { background:transparent; color:var(--primary-color); border:2px solid var(--primary-color); }
        .btn-primary:hover, .btn-secondary:hover { transform:translateY(-3px); }
        .data-table { background:white; border-radius:15px; overflow-x:auto; box-shadow:0 5px 15px rgba(0,0,0,0.05); }
        .data-table table { width:100%; border-collapse:collapse; }
        .data-table th, .data-table td { padding:15px; text-align:left; border-bottom:1px solid #eee; }
        .data-table th { background:#f9f9f9; font-weight:600; color:var(--primary-color); }
        .data-table tr:hover { background:#fef5f5; }
        .status-badge { padding:5px 12px; border-radius:50px; font-size:0.8rem; font-weight:600; }
        .status-pending { background:#fff3cd; color:#856404; }
        .status-processing { background:#d1ecf1; color:#0c5460; }
        .status-shipped { background:#cce5ff; color:#004085; }
        .status-delivered { background:#d4edda; color:#155724; }
        .form-card { background:white; border-radius:15px; padding:25px; box-shadow:0 5px 15px rgba(0,0,0,0.05); margin-bottom:30px; }
        .form-group { margin-bottom:20px; }
        .form-group label { display:block; margin-bottom:8px; font-weight:500; }
        .form-group input, .form-group select, .form-group textarea { width:100%; padding:12px; border:2px solid #e0e0e0; border-radius:10px; font-family:inherit; transition:0.3s; }
        .form-group input:focus { border-color:var(--primary-color); outline:none; }
        .product-list { display:grid; grid-template-columns:repeat(auto-fill,minmax(250px,1fr)); gap:15px; margin-bottom:20px; }
        .product-item { border:1px solid #eee; border-radius:10px; padding:15px; transition:0.3s; }
        .product-item img { width:100%; height:150px; object-fit:cover; border-radius:10px; margin-bottom:10px; }
        .product-item h4 { margin-bottom:5px; }
        .product-item .price { color:var(--primary-color); font-weight:600; }
        .cart-summary { background:#f9f9f9; padding:15px; border-radius:10px; margin-top:20px; }
        .remove-item { background:none; border:none; color:red; cursor:pointer; margin-left:10px; }
        .message { padding:12px; border-radius:10px; margin-bottom:20px; text-align:center; }
        .message.success { background:#d4edda; color:#155724; border-left:4px solid #28a745; }
        .message.error { background:#f8d7da; color:#721c24; border-left:4px solid #dc3545; }
        @media (max-width:992px) { .client-sidebar { transform:translateX(-100%); } .client-sidebar.active { transform:translateX(0); } .client-main { margin-left:0; } .menu-toggle { display:block; } .stats-grid { grid-template-columns:repeat(2,1fr); } }
        @media (max-width:576px) { .stats-grid { grid-template-columns:1fr; } .client-section { padding:0 15px 15px 15px; } }
    </style>
</head>
<body>
<div class="client-wrapper">
    <!-- Sidebar -->
    <aside class="client-sidebar" id="sidebar">
        <div class="sidebar-header">
            <a href="client.php" class="logo">Art<span>Tunisien</span></a>
            <p>Espace Client</p>
        </div>
        <div class="client-info">
            <img src="https://randomuser.me/api/portraits/women/68.jpg" alt="Avatar" class="client-avatar">
            <h3><?php echo htmlspecialchars($client['prenom'] . ' ' . $client['nom']); ?></h3>
            <p><?php echo htmlspecialchars($client['email']); ?></p>
            <p><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($client['ville'] ?? 'Tunis'); ?></p>
        </div>
        <ul class="sidebar-nav">
            <li class="nav-item"><a href="?tab=dashboard" class="nav-link <?php echo $tab == 'dashboard' ? 'active' : ''; ?>"><i class="fas fa-tachometer-alt"></i> Tableau de bord</a></li>
            <li class="nav-item"><a href="?tab=commandes" class="nav-link <?php echo $tab == 'commandes' ? 'active' : ''; ?>"><i class="fas fa-shopping-cart"></i> Mes commandes</a></li>
            <li class="nav-item"><a href="?tab=nouvelleCommande" class="nav-link <?php echo $tab == 'nouvelleCommande' ? 'active' : ''; ?>"><i class="fas fa-plus-circle"></i> Nouvelle commande</a></li>
            <li class="nav-item"><a href="?tab=mesInscriptions" class="nav-link <?php echo $tab == 'mesInscriptions' ? 'active' : ''; ?>"><i class="fas fa-calendar-alt"></i> Mes inscriptions</a></li>
            <li class="nav-item"><a href="?tab=profil" class="nav-link <?php echo $tab == 'profil' ? 'active' : ''; ?>"><i class="fas fa-user-edit"></i> Mon profil</a></li>
            <li class="nav-item"><a href="demande-partenaire.php" class="nav-link"><i class="fas fa-handshake"></i> Devenir artisan partenaire</a></li>
            <li class="nav-item"><a href="../frontend/index.html" class="nav-link"><i class="fas fa-globe"></i> Voir le site</a></li>
            <li class="nav-item"><a href="logout.php" class="nav-link"><i class="fas fa-sign-out-alt"></i> Déconnexion</a></li>
        </ul>
    </aside>

    <!-- Main content -->
    <main class="client-main">
        <div class="client-topbar">
            <button class="menu-toggle" id="menuToggle"><i class="fas fa-bars"></i></button>
            <div class="page-title">
                <?php
                    $titles = ['dashboard' => 'Tableau de bord', 'commandes' => 'Mes commandes', 'nouvelleCommande' => 'Nouvelle commande', 'mesInscriptions' => 'Mes inscriptions', 'profil' => 'Mon profil'];
                    echo $titles[$tab] ?? 'Client';
                ?>
            </div>
            <div><i class="fas fa-bell" style="font-size:1.2rem; color:var(--primary-color);"></i></div>
        </div>

        <?php if ($message): ?>
            <div style="padding: 0 30px;"><div class="message <?php echo strpos($message, 'succès') !== false ? 'success' : 'error'; ?>"><?php echo htmlspecialchars($message); ?></div></div>
        <?php endif; ?>

        <div id="mainContent">
            <?php if ($tab == 'dashboard'): ?>
                <!-- Dashboard -->
                <?php
                    $nbCommandes = count($commandes);
                    $totalDepense = array_sum(array_column($commandes, 'total'));
                    $enCours = count(array_filter($commandes, fn($c) => $c['statut'] !== 'delivered'));
                ?>
                <div class="stats-grid">
                    <div class="stat-card"><div class="stat-info"><h3><?php echo $nbCommandes; ?></h3><p>Commandes passées</p></div><div class="stat-icon"><i class="fas fa-shopping-cart"></i></div></div>
                    <div class="stat-card"><div class="stat-info"><h3><?php echo $totalDepense; ?></h3><p>Total dépensé (DT)</p></div><div class="stat-icon"><i class="fas fa-taka"></i></div></div>
                    <div class="stat-card"><div class="stat-info"><h3><?php echo $enCours; ?></h3><p>Commandes en cours</p></div><div class="stat-icon"><i class="fas fa-truck"></i></div></div>
                </div>
                <div class="client-section">
                    <div class="section-header"><h2>Mes dernières commandes</h2><a href="?tab=commandes" class="btn-secondary">Voir tout</a></div>
                    <div class="data-table">
                        <table><thead><tr><th>N°</th><th>Date</th><th>Total (DT)</th><th>Statut</th></tr></thead><tbody>
                        <?php foreach (array_slice($commandes, 0, 3) as $cmd): ?>
                            <tr><td>#<?php echo $cmd['id_commande']; ?></td><td><?php echo date('d/m/Y', strtotime($cmd['date_commande'])); ?></td><td><?php echo $cmd['total']; ?></td>
                            <td><span class="status-badge status-<?php echo $cmd['statut']; ?>"><?php echo $cmd['statut']; ?></span></td></tr>
                        <?php endforeach; ?>
                        </tbody></table>
                    </div>
                </div>
                <div class="client-section">
                    <div class="section-header"><h2>Nouveautés</h2><a href="?tab=nouvelleCommande" class="btn-primary">+ Passer commande</a></div>
                    <div class="product-list"><?php foreach (array_slice($catalogue, 0, 3) as $prod): ?>
                        <div class="product-item"><img src="<?php echo htmlspecialchars($prod['image_url'] ?? 'https://via.placeholder.com/200'); ?>"><h4><?php echo htmlspecialchars($prod['titre']); ?></h4><p class="price"><?php echo $prod['prix']; ?> DT</p></div>
                    <?php endforeach; ?></div>
                </div>
            <?php elseif ($tab == 'commandes'): ?>
                <div class="client-section">
                    <div class="section-header"><h2>Historique des commandes</h2></div>
                    <div class="data-table">
                        <table><thead><tr><th>N°</th><th>Date</th><th>Total (DT)</th><th>Statut</th><th>Détails</th></tr></thead><tbody>
                        <?php foreach ($commandes as $cmd): ?>
                            <tr><td>#<?php echo $cmd['id_commande']; ?></td><td><?php echo date('d/m/Y', strtotime($cmd['date_commande'])); ?></td><td><?php echo $cmd['total']; ?></td>
                            <td><span class="status-badge status-<?php echo $cmd['statut']; ?>"><?php echo $cmd['statut']; ?></span></td>
                            <td><button class="btn-secondary" style="padding:5px 12px;" onclick="alert('Articles :\n<?php echo implode("\n", array_map(fn($d) => $d['titre'] . ' x ' . $d['quantite'] . ' = ' . ($d['prix_unitaire']*$d['quantite']) . ' DT', $cmd['details'])); ?>')">Voir détail</button></td></tr>
                        <?php endforeach; ?>
                        </tbody></table>
                    </div>
                </div>
            <?php elseif ($tab == 'nouvelleCommande'): ?>
                <div class="client-section">
                    <div class="section-header"><h2>Passer une commande</h2></div>
                    <div class="form-card">
                        <h3>Sélectionnez des œuvres</h3>
                        <div class="product-list" id="productList">
                            <?php foreach ($catalogue as $prod): ?>
                                <div class="product-item" data-id="<?php echo $prod['id_oeuvre']; ?>" data-prix="<?php echo $prod['prix']; ?>" data-titre="<?php echo htmlspecialchars($prod['titre']); ?>">
                                    <img src="<?php echo htmlspecialchars($prod['image_url'] ?? 'https://via.placeholder.com/200'); ?>">
                                    <h4><?php echo htmlspecialchars($prod['titre']); ?></h4>
                                    <p class="price"><?php echo $prod['prix']; ?> DT</p>
                                    <button class="btn-secondary add-to-cart" style="margin-top:10px;">Ajouter au panier</button>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="cart-summary">
                            <h3>Panier</h3>
                            <div id="cartItems"></div>
                            <p><strong>Total: <span id="cartTotal">0</span> DT</strong></p>
                            <form method="POST" id="commandeForm">
                                <input type="hidden" name="panier_data" id="panier_data" value="">
                                <button type="submit" name="valider_commande" class="btn-primary">Valider la commande</button>
                            </form>
                        </div>
                    </div>
                </div>
                <script>
                    let cart = [];
                    function updateCartDisplay() {
                        const container = document.getElementById('cartItems');
                        const totalSpan = document.getElementById('cartTotal');
                        if (cart.length === 0) { container.innerHTML = '<p>Votre panier est vide.</p>'; totalSpan.innerText = '0'; document.getElementById('panier_data').value = ''; return; }
                        let html = '<ul style="list-style:none;">';
                        let total = 0;
                        cart.forEach((item, idx) => {
                            const itemTotal = item.prix * item.quantite;
                            total += itemTotal;
                            html += `<li>${item.titre} x ${item.quantite} = ${itemTotal} DT <button class="remove-item" data-idx="${idx}">❌</button></li>`;
                        });
                        html += '</ul>';
                        container.innerHTML = html;
                        totalSpan.innerText = total;
                        document.getElementById('panier_data').value = JSON.stringify(cart);
                        document.querySelectorAll('.remove-item').forEach(btn => {
                            btn.addEventListener('click', (e) => {
                                const idx = parseInt(btn.dataset.idx);
                                cart.splice(idx, 1);
                                updateCartDisplay();
                            });
                        });
                    }
                    document.querySelectorAll('.add-to-cart').forEach(btn => {
                        btn.addEventListener('click', (e) => {
                            const productDiv = btn.closest('.product-item');
                            const id = parseInt(productDiv.dataset.id);
                            const titre = productDiv.dataset.titre;
                            const prix = parseFloat(productDiv.dataset.prix);
                            const existing = cart.find(item => item.id_oeuvre === id);
                            if (existing) existing.quantite++;
                            else cart.push({ id_oeuvre: id, titre, prix, quantite: 1 });
                            updateCartDisplay();
                        });
                    });
                    updateCartDisplay();
                </script>
            <?php elseif ($tab == 'mesInscriptions'): ?>
                <div class="client-section">
                    <div class="section-header"><h2>Mes inscriptions aux ateliers</h2></div>
                    <?php if (empty($inscriptions)): ?>
                        <p>Vous n'êtes inscrit à aucun atelier pour le moment.</p>
                    <?php else: ?>
                        <div class="data-table">
                            <table><thead><tr><th>Atelier</th><th>Date</th><th>Lieu</th><th>Prix</th><th>Statut</th><th>Action</th></tr></thead><tbody>
                            <?php foreach ($inscriptions as $insc): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($insc['titre']); ?></td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($insc['date_debut'])); ?></td>
                                    <td><?php echo htmlspecialchars($insc['lieu']); ?></td>
                                    <td><?php echo $insc['prix'] > 0 ? $insc['prix'] . ' DT' : 'Gratuit'; ?></td>
                                    <td><span class="status-badge status-<?php echo $insc['statut']; ?>"><?php echo $insc['statut'] === 'confirmee' ? 'Confirmée' : 'Annulée'; ?></span></td>
                                    <td><?php if ($insc['statut'] === 'confirmee' && strtotime($insc['date_debut']) > time()): ?>
                                        <a href="annuler_inscription.php?id=<?php echo $insc['id_inscription']; ?>" class="btn-secondary" style="padding:5px 12px;" onclick="return confirm('Annuler cette inscription ?')">Annuler</a>
                                    <?php else: ?>-<?php endif; ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody></table>
                        </div>
                    <?php endif; ?>
                </div>
            <?php elseif ($tab == 'profil'): ?>
                <div class="client-section">
                    <div class="section-header"><h2>Mon profil</h2></div>
                    <div class="form-card">
                        <form method="POST">
                            <div class="form-group"><label>Prénom</label><input type="text" name="prenom" value="<?php echo htmlspecialchars($client['prenom']); ?>" required></div>
                            <div class="form-group"><label>Nom</label><input type="text" name="nom" value="<?php echo htmlspecialchars($client['nom']); ?>" required></div>
                            <div class="form-group"><label>Email</label><input type="email" value="<?php echo htmlspecialchars($client['email']); ?>" disabled></div>
                            <div class="form-group"><label>Téléphone</label><input type="tel" name="telephone" value="<?php echo htmlspecialchars($client['telephone'] ?? ''); ?>"></div>
                            <div class="form-group"><label>Adresse</label><input type="text" name="adresse" value="<?php echo htmlspecialchars($client['adresse'] ?? ''); ?>"></div>
                            <div class="form-group"><label>Ville</label><input type="text" name="ville" value="<?php echo htmlspecialchars($client['ville'] ?? ''); ?>"></div>
                            <div class="form-group"><label>Code postal</label><input type="text" name="code_postal" value="<?php echo htmlspecialchars($client['code_postal'] ?? ''); ?>"></div>
                            <button type="submit" name="update_profil" class="btn-primary">Mettre à jour</button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>
<script>
    const menuToggle = document.getElementById('menuToggle');
    const sidebar = document.getElementById('sidebar');
    menuToggle.addEventListener('click', () => sidebar.classList.toggle('active'));
    // Fermer la sidebar après clic sur lien (optionnel)
    document.querySelectorAll('.sidebar-nav a').forEach(link => {
        link.addEventListener('click', () => sidebar.classList.remove('active'));
    });
</script>
</body>
</html>