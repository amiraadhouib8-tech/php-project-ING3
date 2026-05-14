<?php
session_start();
require_once 'config/connexion-pdo.php';

// Vérifier si l'utilisateur est connecté et a le rôle 'artisan'
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'artisan') {
    header("Location: login.php?error=Veuillez vous connecter en tant qu'artisan.");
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

    if (!empty($nom) && !empty($prenom)) {
        $sql = "UPDATE utilisateur SET nom = ?, prenom = ?, telephone = ?, adresse = ?, ville = ? WHERE id_utilisateur = ?";
        $stmt = $pdo->prepare($sql);
        if ($stmt->execute([$nom, $prenom, $telephone, $adresse, $ville, $user_id])) {
            $message = "Profil mis à jour avec succès.";
        }
    }
}

// ajout d'une œuvre
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_oeuvre'])) {
    $titre = trim($_POST['titre'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $prix = floatval($_POST['prix'] ?? 0);
    $id_categorie = intval($_POST['categorie'] ?? 0);
    $image_url = trim($_POST['image_url'] ?? '');

    if (!empty($titre) && $prix > 0 && $id_categorie > 0) {
        $sql = "INSERT INTO oeuvre (titre, description, prix, image_url, statut, id_artisan, id_categorie) 
                VALUES (?, ?, ?, ?, 'pending', ?, ?)";
        $stmt = $pdo->prepare($sql);
        if ($stmt->execute([$titre, $description, $prix, $image_url, $user_id, $id_categorie])) {
            $message = "Œuvre ajoutée. Elle sera en attente de validation par l'administrateur.";
        }
    } else {
        $message = "Veuillez remplir tous les champs correctement.";
    }
}

// suppression d'œuvre
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_oeuvre'])) {
    $id_oeuvre = intval($_POST['id_oeuvre'] ?? 0);
    $stmt = $pdo->prepare("DELETE FROM oeuvre WHERE id_oeuvre = ? AND id_artisan = ?");
    if ($stmt->execute([$id_oeuvre, $user_id])) {
        $message = "Œuvre supprimée.";
    }
}

// ajout d'atelier
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_atelier'])) {
    $titre = trim($_POST['titre'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $date_debut = $_POST['date_debut'] ?? '';
    $date_fin = $_POST['date_fin'] ?? '';
    $duree = intval($_POST['duree'] ?? 0);
    $lieu = trim($_POST['lieu'] ?? '');
    $capacite_max = intval($_POST['capacite_max'] ?? 0);
    $prix = floatval($_POST['prix'] ?? 0);

    if (!empty($titre) && !empty($date_debut) && $capacite_max > 0) {
        $sql = "INSERT INTO atelier (titre, description, date_debut, date_fin, duree, lieu, capacite_max, prix, statut, id_artisan) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'programme', ?)";
        $stmt = $pdo->prepare($sql);
        if ($stmt->execute([$titre, $description, $date_debut, $date_fin, $duree, $lieu, $capacite_max, $prix, $user_id])) {
            $message = "Atelier créé avec succès.";
        }
    }
}

// mise à jour du statut des commandes 
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_order_status'])) {
    $id_commande = intval($_POST['id_commande'] ?? 0);
    $new_statut = trim($_POST['statut'] ?? '');
    
    if (in_array($new_statut, ['pending', 'processing', 'shipped', 'delivered', 'cancelled'])) {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM commande c 
                               JOIN detail_commande dc ON c.id_commande = dc.id_commande 
                               JOIN oeuvre o ON dc.id_oeuvre = o.id_oeuvre 
                               WHERE c.id_commande = ? AND o.id_artisan = ?");
        $stmt->execute([$id_commande, $user_id]);
        $result = $stmt->fetch();
        
        if ($result['count'] > 0) {
            $update_stmt = $pdo->prepare("UPDATE commande SET statut = ? WHERE id_commande = ?");
            if ($update_stmt->execute([$new_statut, $id_commande])) {
                $message = "Statut de la commande mis à jour avec succès.";
            } else {
                $message = "Erreur lors de la mise à jour du statut.";
            }
        } else {
            $message = "Erreur: vous ne pouvez pas mettre à jour cette commande.";
        }
    }
}

$stmt = $pdo->prepare("SELECT * FROM utilisateur WHERE id_utilisateur = ?");
$stmt->execute([$user_id]);
$artisan = $stmt->fetch();

$stmt = $pdo->prepare("SELECT o.*, c.nom as categorie_nom FROM oeuvre o 
                       JOIN categorie c ON o.id_categorie = c.id_categorie 
                       WHERE o.id_artisan = ? ORDER BY o.date_creation DESC");
$stmt->execute([$user_id]);
$oeuvres = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT * FROM atelier WHERE id_artisan = ? ORDER BY date_debut DESC");
$stmt->execute([$user_id]);
$ateliers = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT i.*, a.titre as atelier_titre, a.date_debut, u.nom, u.prenom 
                       FROM inscription_atelier i 
                       JOIN atelier a ON i.id_atelier = a.id_atelier 
                       JOIN utilisateur u ON i.id_client = u.id_utilisateur 
                       WHERE a.id_artisan = ? 
                       ORDER BY a.date_debut DESC");
$stmt->execute([$user_id]);
$inscriptions = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT c.*, u.nom, u.prenom, SUM(dc.quantite * dc.prix_unitaire) as total_oeuvres 
                       FROM commande c 
                       JOIN utilisateur u ON c.id_client = u.id_utilisateur 
                       JOIN detail_commande dc ON c.id_commande = dc.id_commande 
                       JOIN oeuvre o ON dc.id_oeuvre = o.id_oeuvre 
                       WHERE o.id_artisan = ? 
                       GROUP BY c.id_commande 
                       ORDER BY c.date_commande DESC");
$stmt->execute([$user_id]);
$ventes = $stmt->fetchAll();

// Statistiques
$total_oeuvres = count($oeuvres);
$total_ateliers = count($ateliers);
$total_inscriptions = count($inscriptions);
$total_ventes = $pdo->query("SELECT COUNT(*) FROM commande c 
                             JOIN detail_commande dc ON c.id_commande = dc.id_commande 
                             JOIN oeuvre o ON dc.id_oeuvre = o.id_oeuvre 
                             WHERE o.id_artisan = " . intval($user_id))->fetchColumn();

$categories = $pdo->query("SELECT id_categorie, nom FROM categorie ORDER BY nom")->fetchAll();

$tab = isset($_GET['tab']) ? $_GET['tab'] : 'dashboard';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Art Tunisien - Espace Artisan</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&family=Playfair+Display:wght@400;700&display=swap" rel="stylesheet">
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        :root { --primary-color:#C1272D; --secondary-color:#E6B87E; --accent-color:#005F8A; --dark-color:#1A1A1A; --light-color:#F8F5F0; --gradient:linear-gradient(135deg,#C1272D,#E6B87E); --shadow:0 10px 30px rgba(193,39,45,0.1); --transition:all 0.3s ease; }
        body { font-family:'Poppins',sans-serif; background:#F8F5F0; overflow-x:hidden; }
        .artisan-wrapper { display:flex; min-height:100vh; }
        .artisan-sidebar { width:280px; background:linear-gradient(135deg,#1a1a1a 0%,#2d2d2d 100%); color:white; position:fixed; height:100vh; overflow-y:auto; transition:0.3s; z-index:100; }
        .sidebar-header { padding:25px 20px; border-bottom:1px solid rgba(255,255,255,0.1); text-align:center; }
        .sidebar-header .logo { font-size:1.8rem; color:white; text-decoration:none; }
        .sidebar-header .logo span { color:var(--primary-color); }
        .sidebar-nav { padding:20px 0; }
        .nav-item { list-style:none; }
        .nav-link { display:flex; align-items:center; padding:12px 25px; color:rgba(255,255,255,0.7); text-decoration:none; gap:12px; font-weight:500; transition:0.3s; }
        .nav-link i { width:24px; font-size:1.2rem; }
        .nav-link:hover, .nav-link.active { background:var(--primary-color); color:white; }
        .artisan-main { flex:1; margin-left:280px; transition:0.3s; }
        .artisan-topbar { background:white; padding:15px 30px; display:flex; justify-content:space-between; align-items:center; box-shadow:0 2px 10px rgba(0,0,0,0.05); position:sticky; top:0; z-index:99; }
        .menu-toggle { display:none; background:none; border:none; font-size:1.5rem; cursor:pointer; }
        .artisan-title { font-family:'Playfair Display',serif; font-size:1.5rem; color:var(--primary-color); }
        .artisan-user { display:flex; align-items:center; gap:15px; }
        .artisan-user img { width:40px; height:40px; border-radius:50%; }
        .stats-grid { display:grid; grid-template-columns:repeat(4,1fr); gap:20px; padding:30px; }
        .stat-card { background:white; border-radius:15px; padding:20px; display:flex; align-items:center; justify-content:space-between; box-shadow:0 5px 15px rgba(0,0,0,0.05); border-left:4px solid var(--primary-color); transition:0.3s; }
        .stat-card:hover { transform:translateY(-5px); }
        .stat-info h3 { font-size:1.8rem; margin-bottom:5px; }
        .stat-info p { color:#666; font-size:0.9rem; }
        .stat-icon { width:50px; height:50px; background:rgba(193,39,45,0.1); border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:1.5rem; color:var(--primary-color); }
        .artisan-section { padding:0 30px 30px 30px; }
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
        .status-published { background:#d4edda; color:#155724; }
        .status-rejected { background:#f8d7da; color:#721c24; }
        .status-processing { background:#cce5ff; color:#004085; }
        .status-shipped { background:#d1ecf1; color:#0c5460; }
        .status-delivered { background:#d4edda; color:#155724; }
        .status-cancelled { background:#f8d7da; color:#721c24; }
        .status-select { padding:8px 12px; border:2px solid #e0e0e0; border-radius:8px; font-family:'Poppins',sans-serif; font-size:0.9rem; cursor:pointer; background-color:white; transition:0.3s; }
        .status-select:hover { border-color:var(--primary-color); }
        .status-select:focus { border-color:var(--primary-color); outline:none; box-shadow:0 0 0 3px rgba(193,39,45,0.1); }
        .form-group { margin-bottom:20px; }
        .form-group label { display:block; margin-bottom:8px; font-weight:500; color:#555; }
        .form-group input, .form-group select, .form-group textarea { width:100%; padding:12px 15px; border:2px solid #e0e0e0; border-radius:10px; font-family:'Poppins',sans-serif; font-size:1rem; transition:var(--transition); }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus { border-color:var(--primary-color); outline:none; }
        .btn-submit { padding:12px 24px; background:var(--gradient); color:white; border:none; border-radius:50px; font-weight:600; cursor:pointer; transition:0.3s; }
        .btn-submit:hover { transform:translateY(-3px); }
        .message { padding:12px; border-radius:10px; margin:0 30px 20px 30px; text-align:center; }
        .message.success { background:#d4edda; color:#155724; border-left:4px solid #28a745; }
        .message.error { background:#f8d7da; color:#721c24; border-left:4px solid #dc3545; }
        .action-btn { background:none; border:none; cursor:pointer; font-size:1.1rem; padding:5px; border-radius:5px; transition:0.3s; }
        .action-btn.delete { color:#dc3545; }
        .action-btn.delete:hover { transform:scale(1.1); }
        @media (max-width:992px) { .artisan-sidebar { transform:translateX(-100%); } .artisan-sidebar.active { transform:translateX(0); } .artisan-main { margin-left:0; } .menu-toggle { display:block; } .stats-grid { grid-template-columns:repeat(2,1fr); } }
        @media (max-width:576px) { .stats-grid { grid-template-columns:1fr; } .artisan-section { padding:0 15px 15px 15px; } }
    </style>
</head>
<body>
<div class="artisan-wrapper">
    <aside class="artisan-sidebar" id="sidebar">
        <div class="sidebar-header">
            <a href="artisan.php" class="logo">Art<span>Tunisien</span></a>
            <p>Espace Artisan</p>
        </div>
        <ul class="sidebar-nav">
            <li><a href="?tab=dashboard" class="nav-link <?php echo $tab=='dashboard'?'active':''; ?>"><i class="fas fa-tachometer-alt"></i> Tableau de bord</a></li>
            <li><a href="?tab=profil" class="nav-link <?php echo $tab=='profil'?'active':''; ?>"><i class="fas fa-user"></i> Mon profil</a></li>
            <li><a href="?tab=oeuvres" class="nav-link <?php echo $tab=='oeuvres'?'active':''; ?>"><i class="fas fa-palette"></i> Mes œuvres</a></li>
            <li><a href="?tab=ateliers" class="nav-link <?php echo $tab=='ateliers'?'active':''; ?>"><i class="fas fa-chalkboard"></i> Mes ateliers</a></li>
            <li><a href="?tab=inscriptions" class="nav-link <?php echo $tab=='inscriptions'?'active':''; ?>"><i class="fas fa-list"></i> Inscriptions</a></li>
            <li><a href="?tab=ventes" class="nav-link <?php echo $tab=='ventes'?'active':''; ?>"><i class="fas fa-shopping-cart"></i> Ventes</a></li>
            <li><a href="../frontend/index.html" class="nav-link"><i class="fas fa-globe"></i> Voir le site</a></li>
            <li><a href="logout.php" class="nav-link"><i class="fas fa-sign-out-alt"></i> Déconnexion</a></li>
        </ul>
    </aside>

    <main class="artisan-main">
        <div class="artisan-topbar">
            <button class="menu-toggle" id="menuToggle"><i class="fas fa-bars"></i></button>
            <div class="artisan-title">
                <?php $titles=['dashboard'=>'Tableau de bord','profil'=>'Mon profil','oeuvres'=>'Mes œuvres','ateliers'=>'Mes ateliers','inscriptions'=>'Inscriptions','ventes'=>'Ventes']; echo $titles[$tab]??'Artisan'; ?>
            </div>
            <div class="artisan-user">
                <span><?php echo htmlspecialchars($artisan['prenom'].' '.$artisan['nom']); ?></span>
                <img src="https://randomuser.me/api/portraits/women/32.jpg" alt="Artisan">
            </div>
        </div>

        <?php if(!empty($message)): ?>
            <div class="message success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <!-- DASHBOARD -->
        <?php if($tab == 'dashboard'): ?>
        <div class="stats-grid">
            <div class="stat-card"><div class="stat-info"><h3><?php echo $total_oeuvres; ?></h3><p>Œuvres</p></div><div class="stat-icon"><i class="fas fa-palette"></i></div></div>
            <div class="stat-card"><div class="stat-info"><h3><?php echo $total_ateliers; ?></h3><p>Ateliers</p></div><div class="stat-icon"><i class="fas fa-chalkboard"></i></div></div>
            <div class="stat-card"><div class="stat-info"><h3><?php echo $total_inscriptions; ?></h3><p>Inscriptions</p></div><div class="stat-icon"><i class="fas fa-users"></i></div></div>
            <div class="stat-card"><div class="stat-info"><h3><?php echo $total_ventes; ?></h3><p>Ventes</p></div><div class="stat-icon"><i class="fas fa-euro-sign"></i></div></div>
        </div>

        <div class="artisan-section">
            <div class="section-header"><h2>Mes dernières œuvres</h2><a href="?tab=oeuvres" class="btn-secondary">Voir tout</a></div>
            <div class="data-table">
                <table><thead><tr><th>Titre</th><th>Catégorie</th><th>Prix (DT)</th><th>Statut</th></tr></thead><tbody>
                <?php if(empty($oeuvres)) echo '<tr><td colspan="4">Aucune œuvre</td></tr>';
                foreach(array_slice($oeuvres, 0, 5) as $o): ?>
                <tr>
                    <td><?=htmlspecialchars($o['titre'])?></td>
                    <td><?=htmlspecialchars($o['categorie_nom'])?></td>
                    <td><?=$o['prix']?></td>
                    <td><span class="status-badge status-<?=$o['statut']?>"><?=ucfirst($o['statut'])?></span></td>
                </tr>
                <?php endforeach; ?>
                </tbody></table>
            </div>
        </div>
        <?php endif; ?>

        <!-- PROFIL -->
        <?php if($tab == 'profil'): ?>
        <div class="artisan-section" style="max-width:600px;">
            <h2>Modifier mon profil</h2>
            <form method="POST" style="background:white; padding:30px; border-radius:15px; margin-top:20px;">
                <input type="hidden" name="update_profil" value="1">
                <div class="form-group">
                    <label>Nom</label>
                    <input type="text" name="nom" value="<?php echo htmlspecialchars($artisan['nom']); ?>" required>
                </div>
                <div class="form-group">
                    <label>Prénom</label>
                    <input type="text" name="prenom" value="<?php echo htmlspecialchars($artisan['prenom']); ?>" required>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" value="<?php echo htmlspecialchars($artisan['email']); ?>" disabled>
                </div>
                <div class="form-group">
                    <label>Téléphone</label>
                    <input type="tel" name="telephone" value="<?php echo htmlspecialchars($artisan['telephone']); ?>">
                </div>
                <div class="form-group">
                    <label>Adresse</label>
                    <input type="text" name="adresse" value="<?php echo htmlspecialchars($artisan['adresse']); ?>">
                </div>
                <div class="form-group">
                    <label>Ville</label>
                    <input type="text" name="ville" value="<?php echo htmlspecialchars($artisan['ville']); ?>">
                </div>
                <button type="submit" class="btn-submit">Enregistrer</button>
            </form>
        </div>
        <?php endif; ?>

        <!-- ŒUVRES -->
        <?php if($tab == 'oeuvres'): ?>
        <div class="artisan-section">
            <div class="section-header"><h2>Mes œuvres</h2></div>
            <form method="POST" style="background:white; padding:30px; border-radius:15px; margin-bottom:30px;">
                <h3 style="margin-bottom:20px; color:var(--primary-color);">Ajouter une œuvre</h3>
                <input type="hidden" name="add_oeuvre" value="1">
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:15px;">
                    <div class="form-group">
                        <label>Titre *</label>
                        <input type="text" name="titre" required>
                    </div>
                    <div class="form-group">
                        <label>Catégorie *</label>
                        <select name="categorie" required>
                            <option value="">-- Choisir --</option>
                            <?php foreach($categories as $cat): ?>
                            <option value="<?=$cat['id_categorie']?>"><?=$cat['nom']?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" rows="4"></textarea>
                </div>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:15px;">
                    <div class="form-group">
                        <label>Prix (DT) *</label>
                        <input type="number" name="prix" step="0.01" min="0" required>
                    </div>
                    <div class="form-group">
                        <label>URL image</label>
                        <input type="url" name="image_url" placeholder="https://...">
                    </div>
                </div>
                <button type="submit" class="btn-submit">Ajouter l'œuvre</button>
            </form>

            <div class="data-table">
                <table><thead><tr><th>Titre</th><th>Catégorie</th><th>Prix</th><th>Statut</th><th>Date</th><th>Action</th></tr></thead><tbody>
                <?php if(empty($oeuvres)) echo '<tr><td colspan="6">Aucune œuvre</td></tr>';
                foreach($oeuvres as $o): ?>
                <tr>
                    <td><?=htmlspecialchars($o['titre'])?></td>
                    <td><?=htmlspecialchars($o['categorie_nom'])?></td>
                    <td><?=$o['prix']?> DT</td>
                    <td><span class="status-badge status-<?=$o['statut']?>"><?=ucfirst($o['statut'])?></span></td>
                    <td><?=date('d/m/Y', strtotime($o['date_creation']))?></td>
                    <td>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="delete_oeuvre" value="1">
                            <input type="hidden" name="id_oeuvre" value="<?=$o['id_oeuvre']?>">
                            <button type="submit" class="action-btn delete" onclick="return confirm('Supprimer cette œuvre ?')"><i class="fas fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody></table>
            </div>
        </div>
        <?php endif; ?>

        <!-- ATELIERS -->
        <?php if($tab == 'ateliers'): ?>
        <div class="artisan-section">
            <div class="section-header"><h2>Mes ateliers</h2></div>
            <form method="POST" style="background:white; padding:30px; border-radius:15px; margin-bottom:30px;">
                <h3 style="margin-bottom:20px; color:var(--primary-color);">Créer un atelier</h3>
                <input type="hidden" name="add_atelier" value="1">
                <div class="form-group">
                    <label>Titre *</label>
                    <input type="text" name="titre" required>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" rows="4"></textarea>
                </div>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:15px;">
                    <div class="form-group">
                        <label>Date de début *</label>
                        <input type="datetime-local" name="date_debut" required>
                    </div>
                    <div class="form-group">
                        <label>Date de fin</label>
                        <input type="datetime-local" name="date_fin">
                    </div>
                </div>
                <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:15px;">
                    <div class="form-group">
                        <label>Durée (h)</label>
                        <input type="number" name="duree" min="0">
                    </div>
                    <div class="form-group">
                        <label>Capacité max *</label>
                        <input type="number" name="capacite_max" min="1" required>
                    </div>
                    <div class="form-group">
                        <label>Prix (DT)</label>
                        <input type="number" name="prix" step="0.01" min="0">
                    </div>
                </div>
                <div class="form-group">
                    <label>Lieu</label>
                    <input type="text" name="lieu">
                </div>
                <button type="submit" class="btn-submit">Créer l'atelier</button>
            </form>

            <div class="data-table">
                <table><thead><tr><th>Titre</th><th>Date</th><th>Lieu</th><th>Capacité</th><th>Prix</th><th>Statut</th></tr></thead><tbody>
                <?php if(empty($ateliers)) echo '<tr><td colspan="6">Aucun atelier</td></tr>';
                foreach($ateliers as $a): ?>
                <tr>
                    <td><?=htmlspecialchars($a['titre'])?></td>
                    <td><?=date('d/m/Y H:i', strtotime($a['date_debut']))?></td>
                    <td><?=htmlspecialchars($a['lieu'])?></td>
                    <td><?=$a['capacite_max']?></td>
                    <td><?=$a['prix']?> DT</td>
                    <td><span class="status-badge status-published"><?=ucfirst($a['statut'])?></span></td>
                </tr>
                <?php endforeach; ?>
                </tbody></table>
            </div>
        </div>
        <?php endif; ?>

        <!-- INSCRIPTIONS -->
        <?php if($tab == 'inscriptions'): ?>
        <div class="artisan-section">
            <div class="section-header"><h2>Inscriptions à mes ateliers</h2></div>
            <div class="data-table">
                <table><thead><tr><th>Client</th><th>Atelier</th><th>Date atelier</th><th>Montant</th><th>Statut</th></tr></thead><tbody>
                <?php if(empty($inscriptions)) echo '<tr><td colspan="5">Aucune inscription</td></tr>';
                foreach($inscriptions as $i): ?>
                <tr>
                    <td><?=htmlspecialchars($i['prenom'].' '.$i['nom'])?></td>
                    <td><?=htmlspecialchars($i['atelier_titre'])?></td>
                    <td><?=date('d/m/Y H:i', strtotime($i['date_debut']))?></td>
                    <td><?=$i['montant_paye']?> DT</td>
                    <td><span class="status-badge status-published"><?=ucfirst($i['statut'])?></span></td>
                </tr>
                <?php endforeach; ?>
                </tbody></table>
            </div>
        </div>
        <?php endif; ?>

        <!-- VENTES -->
        <?php if($tab == 'ventes'): ?>
        <div class="artisan-section">
            <div class="section-header"><h2>Mes ventes d'œuvres et suivi de statut</h2></div>
            <div class="data-table">
                <table><thead><tr><th>Commande</th><th>Client</th><th>Date</th><th>Montant</th><th>Statut Actuel</th><th>Mettre à jour le statut</th></tr></thead><tbody>
                <?php if(empty($ventes)) echo '<tr><td colspan="6">Aucune vente</td></tr>';
                foreach($ventes as $v): ?>
                <tr>
                    <td>#<?=$v['id_commande']?></td>
                    <td><?=htmlspecialchars($v['prenom'].' '.$v['nom'])?></td>
                    <td><?=date('d/m/Y', strtotime($v['date_commande']))?></td>
                    <td><?=$v['total_oeuvres']?> DT</td>
                    <td><span class="status-badge status-<?=$v['statut']?>"><?=ucfirst($v['statut'])?></span></td>
                    <td>
                        <form method="POST" style="display:inline; margin:0;">
                            <input type="hidden" name="update_order_status" value="1">
                            <input type="hidden" name="id_commande" value="<?=$v['id_commande']?>">
                            <select name="statut" class="status-select" onchange="this.closest('form').submit();">
                                <option value="">-- Changer le statut --</option>
                                <option value="pending" <?=$v['statut']=='pending'?'selected':''?>>En attente</option>
                                <option value="processing" <?=$v['statut']=='processing'?'selected':''?>>En traitement</option>
                                <option value="shipped" <?=$v['statut']=='shipped'?'selected':''?>>Expédiée</option>
                                <option value="delivered" <?=$v['statut']=='delivered'?'selected':''?>>Livrée</option>
                                <option value="cancelled" <?=$v['statut']=='cancelled'?'selected':''?>>Annulée</option>
                            </select>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody></table>
            </div>
        </div>
        <?php endif; ?>
    </main>
</div>

<script>
    const menuToggle = document.getElementById('menuToggle');
    const sidebar = document.getElementById('sidebar');
    menuToggle.addEventListener('click', () => sidebar.classList.toggle('active'));
</script>
</body>
</html>
