<?php
session_start();
require_once 'config/connexion-pdo.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: login.php?error=Accès non autorisé");
    exit();
}

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = $_POST['id'] ?? 0;

    if ($action === 'accept_partnership' && $id) {
        $stmt = $pdo->prepare("SELECT * FROM demande_partenariat WHERE id_demande = ? AND statut = 'pending'");
        $stmt->execute([$id]);
        $demande = $stmt->fetch();
        if ($demande) {
            $pdo->prepare("UPDATE demande_partenariat SET statut = 'accepted' WHERE id_demande = ?")->execute([$id]);

            // Vérifier si l'utilisateur existe déjà (par email)
            $check = $pdo->prepare("SELECT id_utilisateur, role FROM utilisateur WHERE email = ?");
            $check->execute([$demande['email']]);
            $existant = $check->fetch();
            if ($existant) {
                // Si l'utilisateur existe, changer son rôle en artisan
                if ($existant['role'] !== 'artisan') {
                    $pdo->prepare("UPDATE utilisateur SET role = 'artisan', artisan_statut = 'active', statut = 'actif' WHERE id_utilisateur = ?")->execute([$existant['id_utilisateur']]);
                    $message = "✓ Partenariat accepté! Le rôle de {$demande['nom_complet']} a été automatiquement changé en artisan.";
                } else {
                    $message = "Le compte de {$demande['nom_complet']} est déjà un artisan.";
                }
            } else {
                // Créer un nouveau compte artisan
                $nom_parts = explode(' ', trim($demande['nom_complet']), 2);
                $prenom = $nom_parts[0];
                $nom = $nom_parts[1] ?? '';
                $password = bin2hex(random_bytes(4)); 
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $sql = "INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, telephone, role, statut, artisan_statut, date_inscription)
                        VALUES (?, ?, ?, ?, ?, 'artisan', 'actif', 'active', NOW())";
                $stmt = $pdo->prepare($sql);
                if ($stmt->execute([$nom, $prenom, $demande['email'], $hashed, $demande['telephone']])) {
                    $message = "✓ Partenariat accepté! Nouveau compte artisan créé pour {$demande['nom_complet']}. Email: {$demande['email']} | Mot de passe: $password";
                } else {
                    $message = "Erreur lors de la création du compte artisan.";
                }
            }
        } else {
            $message = "Demande introuvable ou déjà traitée.";
        }
    }
    elseif ($action === 'reject_partnership' && $id) {
        $stmt = $pdo->prepare("SELECT nom_complet FROM demande_partenariat WHERE id_demande = ?");
        $stmt->execute([$id]);
        $demande = $stmt->fetch();
        $pdo->prepare("UPDATE demande_partenariat SET statut = 'rejected' WHERE id_demande = ?")->execute([$id]);
        $message = "✗ Partenariat refusé pour " . ($demande ? $demande['nom_complet'] : 'la demande');
    }
    elseif ($action === 'toggle_artisan' && $id) {
        $stmt = $pdo->prepare("SELECT statut FROM utilisateur WHERE id_utilisateur = ? AND role = 'artisan'");
        $stmt->execute([$id]);
        $art = $stmt->fetch();
        if ($art) {
            $new_status = ($art['statut'] === 'actif') ? 'inactif' : 'actif';
            $pdo->prepare("UPDATE utilisateur SET statut = ? WHERE id_utilisateur = ?")->execute([$new_status, $id]);
            $message = "Statut de l'artisan modifié.";
        }
    }
    elseif ($action === 'toggle_oeuvre' && $id) {
        $stmt = $pdo->prepare("SELECT statut FROM oeuvre WHERE id_oeuvre = ?");
        $stmt->execute([$id]);
        $oeu = $stmt->fetch();
        if ($oeu) {
            $new_status = ($oeu['statut'] === 'published') ? 'pending' : 'published';
            $pdo->prepare("UPDATE oeuvre SET statut = ? WHERE id_oeuvre = ?")->execute([$new_status, $id]);
            $message = "Statut de l'œuvre modifié.";
        }
    }
    elseif ($action === 'delete_oeuvre' && $id) {
        $pdo->prepare("DELETE FROM oeuvre WHERE id_oeuvre = ?")->execute([$id]);
        $message = "Œuvre supprimée.";
    }
    elseif ($action === 'update_commande_statut' && $id) {
        $new_statut = $_POST['statut'] ?? '';
        if (in_array($new_statut, ['pending', 'processing', 'shipped', 'delivered', 'cancelled'])) {
            $pdo->prepare("UPDATE commande SET statut = ? WHERE id_commande = ?")->execute([$new_statut, $id]);
            $message = "Statut de commande mis à jour.";
        }
    }
    elseif ($action === 'add_categorie' && !empty($_POST['nom'])) {
        $nom = trim($_POST['nom']);
        $slug = strtolower(trim(str_replace(' ', '-', $nom)));
        $desc = trim($_POST['description'] ?? '');
        $pdo->prepare("INSERT INTO categorie (nom, slug, description) VALUES (?, ?, ?)")->execute([$nom, $slug, $desc]);
        $message = "Catégorie ajoutée.";
    }
    elseif ($action === 'delete_categorie' && $id) {
        $pdo->prepare("DELETE FROM categorie WHERE id_categorie = ?")->execute([$id]);
        $message = "Catégorie supprimée.";
    }
}

$total_artisans = $pdo->query("SELECT COUNT(*) FROM utilisateur WHERE role = 'artisan' AND statut = 'actif'")->fetchColumn();
$total_clients = $pdo->query("SELECT COUNT(*) FROM utilisateur WHERE role = 'client' AND statut = 'actif'")->fetchColumn();
$total_oeuvres = $pdo->query("SELECT COUNT(*) FROM oeuvre")->fetchColumn();
$total_commandes = $pdo->query("SELECT COUNT(*) FROM commande")->fetchColumn();
$ca_total = $pdo->query("SELECT COALESCE(SUM(total),0) FROM commande WHERE statut != 'cancelled'")->fetchColumn();

$demandes = $pdo->query("SELECT * FROM demande_partenariat ORDER BY date_demande DESC")->fetchAll();
$artisans = $pdo->query("SELECT id_utilisateur, nom, prenom, email, telephone, statut FROM utilisateur WHERE role = 'artisan' ORDER BY nom")->fetchAll();
$clients = $pdo->query("SELECT id_utilisateur, nom, prenom, email, telephone, adresse FROM utilisateur WHERE role = 'client' ORDER BY nom")->fetchAll();
$oeuvres = $pdo->query("SELECT o.*, u.nom as artisan_nom, u.prenom as artisan_prenom, c.nom as categorie_nom 
                        FROM oeuvre o 
                        JOIN utilisateur u ON o.id_artisan = u.id_utilisateur 
                        JOIN categorie c ON o.id_categorie = c.id_categorie 
                        ORDER BY o.date_creation DESC")->fetchAll();
$commandes = $pdo->query("SELECT c.*, u.nom, u.prenom FROM commande c JOIN utilisateur u ON c.id_client = u.id_utilisateur ORDER BY c.date_commande DESC")->fetchAll();
$categories = $pdo->query("SELECT c.*, COUNT(o.id_oeuvre) as nb_oeuvres FROM categorie c LEFT JOIN oeuvre o ON c.id_categorie = o.id_categorie GROUP BY c.id_categorie ORDER BY c.nom")->fetchAll();

// Statistiques par catégorie pour le graphique
$cat_stats = $pdo->query("SELECT c.nom, COUNT(o.id_oeuvre) as nb FROM categorie c LEFT JOIN oeuvre o ON c.id_categorie = o.id_categorie GROUP BY c.nom")->fetchAll();

// Chiffre d'affaires mensuel (simplifié, sur les 6 derniers mois)
$ca_mensuel = $pdo->query("SELECT DATE_FORMAT(date_commande, '%Y-%m') as mois, COALESCE(SUM(total),0) as total 
                           FROM commande WHERE statut != 'cancelled' AND date_commande > DATE_SUB(NOW(), INTERVAL 6 MONTH)
                           GROUP BY mois ORDER BY mois")->fetchAll();

$tab = isset($_GET['tab']) ? $_GET['tab'] : 'dashboard';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Art Tunisien - Administration</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&family=Playfair+Display:wght@400;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        :root { --primary-color:#C1272D; --secondary-color:#E6B87E; --accent-color:#005F8A; --dark-color:#1A1A1A; --light-color:#F8F5F0; --gradient:linear-gradient(135deg,#C1272D,#E6B87E); --shadow:0 10px 30px rgba(193,39,45,0.1); --transition:all 0.3s ease; }
        body { font-family:'Poppins',sans-serif; background:#F8F5F0; overflow-x:hidden; }
        .admin-wrapper { display:flex; min-height:100vh; }
        .admin-sidebar { width:280px; background:linear-gradient(135deg,#1a1a1a 0%,#2d2d2d 100%); color:white; position:fixed; height:100vh; overflow-y:auto; transition:0.3s; z-index:100; }
        .sidebar-header { padding:25px 20px; border-bottom:1px solid rgba(255,255,255,0.1); text-align:center; }
        .sidebar-header .logo { font-size:1.8rem; color:white; text-decoration:none; }
        .sidebar-header .logo span { color:var(--primary-color); }
        .sidebar-nav { padding:20px 0; }
        .nav-item { list-style:none; }
        .nav-link { display:flex; align-items:center; padding:12px 25px; color:rgba(255,255,255,0.7); text-decoration:none; gap:12px; font-weight:500; transition:0.3s; }
        .nav-link i { width:24px; font-size:1.2rem; }
        .nav-link:hover, .nav-link.active { background:var(--primary-color); color:white; }
        .admin-main { flex:1; margin-left:280px; transition:0.3s; }
        .admin-topbar { background:white; padding:15px 30px; display:flex; justify-content:space-between; align-items:center; box-shadow:0 2px 10px rgba(0,0,0,0.05); position:sticky; top:0; z-index:99; }
        .menu-toggle { display:none; background:none; border:none; font-size:1.5rem; cursor:pointer; color:var(--dark-color); }
        .admin-title { font-family:'Playfair Display',serif; font-size:1.5rem; color:var(--primary-color); }
        .admin-user { display:flex; align-items:center; gap:15px; }
        .admin-user img { width:40px; height:40px; border-radius:50%; object-fit:cover; }
        .stats-grid { display:grid; grid-template-columns:repeat(4,1fr); gap:20px; padding:30px; }
        .stat-card { background:white; border-radius:15px; padding:20px; display:flex; align-items:center; justify-content:space-between; box-shadow:0 5px 15px rgba(0,0,0,0.05); border-left:4px solid var(--primary-color); transition:0.3s; }
        .stat-card:hover { transform:translateY(-5px); }
        .stat-info h3 { font-size:1.8rem; margin-bottom:5px; }
        .stat-info p { color:#666; font-size:0.9rem; }
        .stat-icon { width:50px; height:50px; background:rgba(193,39,45,0.1); border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:1.5rem; color:var(--primary-color); }
        .admin-section { padding:0 30px 30px 30px; }
        .section-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; flex-wrap:wrap; gap:15px; }
        .section-header h2 { font-size:1.5rem; color:var(--primary-color); }
        .btn-primary, .btn-secondary { padding:8px 16px; border-radius:50px; font-weight:600; transition:0.3s; cursor:pointer; border:none; font-size:0.9rem; text-decoration:none; display:inline-block; }
        .btn-primary { background:var(--gradient); color:white; }
        .btn-secondary { background:transparent; color:var(--primary-color); border:2px solid var(--primary-color); }
        .data-table { background:white; border-radius:15px; overflow-x:auto; box-shadow:0 5px 15px rgba(0,0,0,0.05); }
        .data-table table { width:100%; border-collapse:collapse; }
        .data-table th, .data-table td { padding:15px; text-align:left; border-bottom:1px solid #eee; }
        .data-table th { background:#f9f9f9; font-weight:600; color:var(--primary-color); }
        .data-table tr:hover { background:#fef5f5; }
        .status-badge { padding:5px 12px; border-radius:50px; font-size:0.8rem; font-weight:600; display:inline-block; }
        .status-pending { background:#fff3cd; color:#856404; }
        .status-accepted { background:#d4edda; color:#155724; }
        .status-rejected { background:#f8d7da; color:#721c24; }
        .action-buttons { display:flex; gap:10px; }
        .action-btn { background:none; border:none; cursor:pointer; font-size:1.1rem; padding:5px; border-radius:5px; transition:0.3s; }
        .action-btn.accept { color:#28a745; }
        .action-btn.reject { color:#dc3545; }
        .action-btn.view { color:var(--primary-color); }
        .action-btn:hover { transform:scale(1.1); }
        .charts-row { display:grid; grid-template-columns:repeat(2,1fr); gap:20px; margin-bottom:30px; }
        .chart-card { background:white; border-radius:15px; padding:20px; box-shadow:0 5px 15px rgba(0,0,0,0.05); }
        .chart-card h3 { margin-bottom:15px; color:var(--primary-color); }
        canvas { max-height:300px; }
        .message { padding:12px; border-radius:10px; margin:0 30px 20px 30px; text-align:center; }
        .message.success { background:#d4edda; color:#155724; border-left:4px solid #28a745; }
        .message.error { background:#f8d7da; color:#721c24; border-left:4px solid #dc3545; }
        @media (max-width:992px) { .admin-sidebar { transform:translateX(-100%); } .admin-sidebar.active { transform:translateX(0); } .admin-main { margin-left:0; } .menu-toggle { display:block; } .stats-grid { grid-template-columns:repeat(2,1fr); } .charts-row { grid-template-columns:1fr; } }
        @media (max-width:576px) { .stats-grid { grid-template-columns:1fr; } .admin-section { padding:0 15px 15px 15px; } }
    </style>
</head>
<body>
<div class="admin-wrapper">
    <aside class="admin-sidebar" id="sidebar">
        <div class="sidebar-header">
            <a href="admin.php" class="logo">Art<span>Tunisien</span></a>
            <p>Espace Administration</p>
        </div>
        <ul class="sidebar-nav">
            <li><a href="?tab=dashboard" class="nav-link <?php echo $tab=='dashboard'?'active':''; ?>"><i class="fas fa-tachometer-alt"></i> Tableau de bord</a></li>
            <li><a href="?tab=partnerships" class="nav-link <?php echo $tab=='partnerships'?'active':''; ?>"><i class="fas fa-handshake"></i> Demandes partenariat</a></li>
            <li><a href="?tab=artisans" class="nav-link <?php echo $tab=='artisans'?'active':''; ?>"><i class="fas fa-users"></i> Artisans</a></li>
            <li><a href="?tab=clients" class="nav-link <?php echo $tab=='clients'?'active':''; ?>"><i class="fas fa-user-friends"></i> Clients</a></li>
            <li><a href="?tab=oeuvres" class="nav-link <?php echo $tab=='oeuvres'?'active':''; ?>"><i class="fas fa-palette"></i> Œuvres</a></li>
            <li><a href="?tab=commandes" class="nav-link <?php echo $tab=='commandes'?'active':''; ?>"><i class="fas fa-shopping-cart"></i> Commandes</a></li>
            <li><a href="?tab=categories" class="nav-link <?php echo $tab=='categories'?'active':''; ?>"><i class="fas fa-tags"></i> Catégories</a></li>
            <li><a href="../frontend/index.html" class="nav-link"><i class="fas fa-globe"></i> Voir le site</a></li>
            <li><a href="logout.php" class="nav-link"><i class="fas fa-sign-out-alt"></i> Déconnexion</a></li>
        </ul>
    </aside>

    <main class="admin-main">
        <div class="admin-topbar">
            <button class="menu-toggle" id="menuToggle"><i class="fas fa-bars"></i></button>
            <div class="admin-title">
                <?php $titles=['dashboard'=>'Tableau de bord','partnerships'=>'Demandes partenariat','artisans'=>'Artisans','clients'=>'Clients','oeuvres'=>'Œuvres','commandes'=>'Commandes','categories'=>'Catégories']; echo $titles[$tab]??'Admin'; ?>
            </div>
            <div class="admin-user">
                <span>Admin <?php echo htmlspecialchars($_SESSION['user_prenom']??''); ?></span>
                <img src="https://randomuser.me/api/portraits/men/32.jpg" alt="Admin">
            </div>
        </div>

        <?php if(!empty($message)): ?>
            <div class="message success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <!-- DASHBOARD -->
        <?php if($tab == 'dashboard'): ?>
        <div class="stats-grid">
            <div class="stat-card"><div class="stat-info"><h3><?php echo $total_artisans; ?></h3><p>Artisans actifs</p></div><div class="stat-icon"><i class="fas fa-users"></i></div></div>
            <div class="stat-card"><div class="stat-info"><h3><?php echo $total_clients; ?></h3><p>Clients</p></div><div class="stat-icon"><i class="fas fa-user-friends"></i></div></div>
            <div class="stat-card"><div class="stat-info"><h3><?php echo $total_oeuvres; ?></h3><p>Œuvres</p></div><div class="stat-icon"><i class="fas fa-palette"></i></div></div>
            <div class="stat-card"><div class="stat-info"><h3><?php echo $total_commandes; ?></h3><p>Commandes</p></div><div class="stat-icon"><i class="fas fa-shopping-cart"></i></div></div>
        </div>

        <div class="charts-row">
            <div class="chart-card"><h3>Répartition des œuvres par catégorie</h3><canvas id="catChart"></canvas></div>
            <div class="chart-card"><h3>Chiffre d'affaires (6 derniers mois)</h3><canvas id="caChart"></canvas></div>
        </div>

        <div class="admin-section">
            <div class="section-header"><h2>Demandes en attente</h2><a href="?tab=partnerships" class="btn-secondary">Toutes</a></div>
            <div class="data-table">
                <table><thead><tr><th>Nom</th><th>Email</th><th>Spécialité</th><th>Date</th><th>Action</th></tr></thead><tbody>
                <?php
                $pending = array_filter($demandes, fn($d)=>$d['statut']=='pending');
                if(empty($pending)) echo '<tr><td colspan="5">Aucune demande en attente</td></tr>';
                foreach(array_slice($pending,0,5) as $d): ?>
                <tr>
                    <td><?=htmlspecialchars($d['nom_complet'])?></td>
                    <td><?=htmlspecialchars($d['email'])?></td>
                    <td><?=htmlspecialchars($d['specialite'])?></td>
                    <td><?=date('d/m/Y',strtotime($d['date_demande']))?></td>
                    <td class="action-buttons">
                        <form method="POST" style="display:inline"><input type="hidden" name="action" value="accept_partnership"><input type="hidden" name="id" value="<?=$d['id_demande']?>"><button type="submit" class="action-btn accept"><i class="fas fa-check-circle"></i></button></form>
                        <form method="POST" style="display:inline"><input type="hidden" name="action" value="reject_partnership"><input type="hidden" name="id" value="<?=$d['id_demande']?>"><button type="submit" class="action-btn reject"><i class="fas fa-times-circle"></i></button></form>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody></table>
            </div>
        </div>
        <?php endif; ?>

        <!-- DEMANDES PARTENARIAT -->
        <?php if($tab == 'partnerships'): ?>
        <div class="admin-section">
            <div class="section-header"><h2>Toutes les demandes</h2></div>
            <div class="data-table">
                <table><thead><tr><th>Nom</th><th>Email</th><th>Spécialité</th><th>Date</th><th>Statut</th><th>Actions</th></tr></thead><tbody>
                <?php foreach($demandes as $d): ?>
                <tr>
                    <td><?=htmlspecialchars($d['nom_complet'])?></td>
                    <td><?=htmlspecialchars($d['email'])?></td>
                    <td><?=htmlspecialchars($d['specialite'])?></td>
                    <td><?=date('d/m/Y',strtotime($d['date_demande']))?></td>
                    <td><span class="status-badge status-<?=$d['statut']?>"><?=($d['statut']=='pending'?'En attente':($d['statut']=='accepted'?'Acceptée':'Refusée'))?></span></td>
                    <td class="action-buttons">
                        <?php if($d['statut']=='pending'): ?>
                        <form method="POST" style="display:inline"><input type="hidden" name="action" value="accept_partnership"><input type="hidden" name="id" value="<?=$d['id_demande']?>"><button class="action-btn accept"><i class="fas fa-check"></i></button></form>
                        <form method="POST" style="display:inline"><input type="hidden" name="action" value="reject_partnership"><input type="hidden" name="id" value="<?=$d['id_demande']?>"><button class="action-btn reject"><i class="fas fa-times"></i></button></form>
                        <?php else: ?>-<?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody></table>
            </div>
        </div>
        <?php endif; ?>

        <!-- ARTISANS -->
        <?php if($tab == 'artisans'): ?>
        <div class="admin-section">
            <div class="section-header"><h2>Artisans</h2></div>
            <div class="data-table">
                <table><thead><tr><th>Nom</th><th>Prénom</th><th>Email</th><th>Téléphone</th><th>Statut</th><th>Action</th></tr></thead><tbody>
                <?php foreach($artisans as $a): ?>
                <tr>
                    <td><?=htmlspecialchars($a['nom'])?></td>
                    <td><?=htmlspecialchars($a['prenom'])?></td>
                    <td><?=htmlspecialchars($a['email'])?></td>
                    <td><?=htmlspecialchars($a['telephone'])?></td>
                    <td><span class="status-badge <?=$a['statut']=='actif'?'status-accepted':'status-pending'?>"><?=$a['statut']?></span></td>
                    <td class="action-buttons">
                        <form method="POST"><input type="hidden" name="action" value="toggle_artisan"><input type="hidden" name="id" value="<?=$a['id_utilisateur']?>"><button class="action-btn" style="color:#dc3545"><i class="fas <?=$a['statut']=='actif'?'fa-ban':'fa-check-circle'?>"></i></button></form>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody></table>
            </div>
        </div>
        <?php endif; ?>

        <!-- CLIENTS -->
        <?php if($tab == 'clients'): ?>
        <div class="admin-section">
            <div class="section-header"><h2>Clients</h2></div>
            <div class="data-table"><table><thead><tr><th>Nom</th><th>Prénom</th><th>Email</th><th>Téléphone</th><th>Adresse</th></tr></thead><tbody>
            <?php foreach($clients as $c): ?>
            <tr><td><?=htmlspecialchars($c['nom'])?></td><td><?=htmlspecialchars($c['prenom'])?></td><td><?=htmlspecialchars($c['email'])?></td><td><?=htmlspecialchars($c['telephone'])?></td><td><?=htmlspecialchars($c['adresse'])?></td></tr>
            <?php endforeach; ?>
            </tbody></table></div>
        </div>
        <?php endif; ?>

        <!-- ŒUVRES -->
        <?php if($tab == 'oeuvres'): ?>
        <div class="admin-section">
            <div class="section-header"><h2>Œuvres</h2></div>
            <div class="data-table"><table><thead><tr><th>Titre</th><th>Artisan</th><th>Catégorie</th><th>Prix (DT)</th><th>Statut</th><th>Actions</th></tr></thead><tbody>
            <?php foreach($oeuvres as $o): ?>
            <tr>
                <td><?=htmlspecialchars($o['titre'])?></td>
                <td><?=htmlspecialchars($o['artisan_prenom'].' '.$o['artisan_nom'])?></td>
                <td><?=htmlspecialchars($o['categorie_nom'])?></td>
                <td><?=$o['prix']?></td>
                <td><span class="status-badge <?=$o['statut']=='published'?'status-accepted':'status-pending'?>"><?=$o['statut']?></span></td>
                <td class="action-buttons">
                    <form method="POST" style="display:inline"><input type="hidden" name="action" value="toggle_oeuvre"><input type="hidden" name="id" value="<?=$o['id_oeuvre']?>"><button class="action-btn accept"><i class="fas <?=$o['statut']=='published'?'fa-eye-slash':'fa-check'?>"></i></button></form>
                    <form method="POST" style="display:inline"><input type="hidden" name="action" value="delete_oeuvre"><input type="hidden" name="id" value="<?=$o['id_oeuvre']?>"><button class="action-btn reject" onclick="return confirm('Supprimer cette œuvre ?')"><i class="fas fa-trash"></i></button></form>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody></table></div>
        </div>
        <?php endif; ?>

        <!-- COMMANDES -->
        <?php if($tab == 'commandes'): ?>
        <div class="admin-section">
            <div class="section-header"><h2>Commandes</h2></div>
            <div class="data-table"><table><thead><tr><th>ID</th><th>Client</th><th>Date</th><th>Total (DT)</th><th>Statut</th><th>Action</th></tr></thead><tbody>
            <?php foreach($commandes as $co): ?>
            <tr>
                <td>#<?=$co['id_commande']?></td>
                <td><?=htmlspecialchars($co['prenom'].' '.$co['nom'])?></td>
                <td><?=date('d/m/Y',strtotime($co['date_commande']))?></td>
                <td><?=$co['total']?></td>
                <td>
                    <form method="POST" style="display:inline-flex; gap:5px;">
                        <input type="hidden" name="action" value="update_commande_statut">
                        <input type="hidden" name="id" value="<?=$co['id_commande']?>">
                        <select name="statut" onchange="this.form.submit()">
                            <option value="pending" <?=$co['statut']=='pending'?'selected':''?>>En attente</option>
                            <option value="processing" <?=$co['statut']=='processing'?'selected':''?>>En préparation</option>
                            <option value="shipped" <?=$co['statut']=='shipped'?'selected':''?>>Expédiée</option>
                            <option value="delivered" <?=$co['statut']=='delivered'?'selected':''?>>Livrée</option>
                            <option value="cancelled" <?=$co['statut']=='cancelled'?'selected':''?>>Annulée</option>
                        </select>
                    </form>
                </td>
                <td><button class="action-btn view" onclick="alert('Détails commande #<?=$co['id_commande']?>')"><i class="fas fa-eye"></i></button></td>
            </tr>
            <?php endforeach; ?>
            </tbody></table></div>
        </div>
        <?php endif; ?>

        <!-- CATÉGORIES -->
        <?php if($tab == 'categories'): ?>
        <div class="admin-section">
            <div class="section-header">
                <h2>Catégories</h2>
                <form method="POST" style="display:inline-flex; gap:10px;">
                    <input type="hidden" name="action" value="add_categorie">
                    <input type="text" name="nom" placeholder="Nom de la catégorie" required>
                    <input type="text" name="description" placeholder="Description (option)">
                    <button type="submit" class="btn-primary">Ajouter</button>
                </form>
            </div>
            <div class="data-table"><table><thead><tr><th>Nom</th><th>Slug</th><th>Œuvres</th><th>Actions</th></tr></thead><tbody>
            <?php foreach($categories as $cat): ?>
            <tr>
                <td><?=htmlspecialchars($cat['nom'])?></td>
                <td><?=htmlspecialchars($cat['slug'])?></td>
                <td><?=$cat['nb_oeuvres']?></td>
                <td class="action-buttons">
                    <button class="action-btn view" onclick="alert('Modifier catégorie (à venir)')"><i class="fas fa-edit"></i></button>
                    <form method="POST" style="display:inline"><input type="hidden" name="action" value="delete_categorie"><input type="hidden" name="id" value="<?=$cat['id_categorie']?>"><button class="action-btn reject" onclick="return confirm('Supprimer cette catégorie ?')"><i class="fas fa-trash"></i></button></form>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody></table></div>
        </div>
        <?php endif; ?>
    </main>
</div>

<script>
    const menuToggle = document.getElementById('menuToggle');
    const sidebar = document.getElementById('sidebar');
    menuToggle.addEventListener('click', () => sidebar.classList.toggle('active'));

    <?php if($tab == 'dashboard'): ?>
    const catCtx = document.getElementById('catChart')?.getContext('2d');
    if(catCtx){
        const catNames = <?= json_encode(array_column($cat_stats, 'nom')) ?>;
        const catCounts = <?= json_encode(array_column($cat_stats, 'nb')) ?>;
        new Chart(catCtx, { type:'bar', data:{ labels:catNames, datasets:[{ label:'Nombre d\'œuvres', data:catCounts, backgroundColor:'#C1272D' }] } });
    }
    const caCtx = document.getElementById('caChart')?.getContext('2d');
    if(caCtx){
        const mois = <?= json_encode(array_column($ca_mensuel, 'mois')) ?>;
        const montants = <?= json_encode(array_column($ca_mensuel, 'total')) ?>;
        new Chart(caCtx, { type:'line', data:{ labels:mois, datasets:[{ label:'CA (DT)', data:montants, borderColor:'#005F8A', fill:false }] } });
    }
    <?php endif; ?>
</script>
</body>
</html>