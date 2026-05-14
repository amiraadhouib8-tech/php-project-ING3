<?php
session_start();
require_once 'config/connexion-pdo.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'client') {
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
    header("Location: login.php?error=Veuillez vous connecter pour vous inscrire à un atelier.");
    exit();
}

$user_id = $_SESSION['user_id'];
$atelier_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($atelier_id <= 0) {
    header("Location: workshops.php?error=Atelier non spécifié");
    exit();
}

$stmt = $pdo->prepare("SELECT * FROM atelier WHERE id_atelier = ? AND statut = 'programme' AND date_debut > NOW()");
$stmt->execute([$atelier_id]);
$atelier = $stmt->fetch();
if (!$atelier) {
    header("Location: workshops.php?error=Atelier introuvable ou déjà passé");
    exit();
}

// Vérifier si déjà inscrit
$stmt = $pdo->prepare("SELECT * FROM inscription_atelier WHERE id_client = ? AND id_atelier = ?");
$stmt->execute([$user_id, $atelier_id]);
if ($stmt->fetch()) {
    header("Location: workshops.php?error=Vous êtes déjà inscrit à cet atelier");
    exit();
}

$stmt = $pdo->prepare("SELECT COUNT(*) FROM inscription_atelier WHERE id_atelier = ? AND statut = 'confirmee'");
$stmt->execute([$atelier_id]);
$inscrits = $stmt->fetchColumn();
$places_restantes = $atelier['capacite_max'] - $inscrits;
if ($places_restantes <= 0) {
    header("Location: workshops.php?error=Désolé, cet atelier est complet");
    exit();
}

// Traitement du formulaire d'inscription
$success = false;
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sql = "INSERT INTO inscription_atelier (id_client, id_atelier, date_inscription, statut, montant_paye) VALUES (?, ?, NOW(), 'confirmee', ?)";
    $stmt = $pdo->prepare($sql);
    if ($stmt->execute([$user_id, $atelier_id, $atelier['prix']])) {
        $success = true;
    } else {
        $error = "Une erreur est survenue. Veuillez réessayer.";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Inscription à l'atelier</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background: #F8F5F0; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; }
        .card { background: white; border-radius: 20px; padding: 40px; max-width: 550px; text-align: center; box-shadow: 0 10px 30px rgba(0,0,0,0.1); border-top: 5px solid #C1272D; }
        h1 { color: #C1272D; margin-bottom: 20px; }
        .btn { display: inline-block; padding: 12px 30px; background: linear-gradient(135deg, #C1272D, #E6B87E); color: white; border-radius: 50px; text-decoration: none; font-weight: 600; margin-top: 20px; border: none; cursor: pointer; transition: 0.3s; }
        .btn:hover { transform: translateY(-3px); }
        .message { padding: 12px; border-radius: 10px; margin-bottom: 20px; }
        .error { background: #f8d7da; color: #721c24; }
        .success { background: #d4edda; color: #155724; }
        .info { background: #d1ecf1; color: #0c5460; }
    </style>
</head>
<body>
<div class="card">
    <?php if ($success): ?>
        <i class="fas fa-check-circle" style="font-size: 4rem; color: #28a745;"></i>
        <h1>Inscription confirmée !</h1>
        <p>Vous êtes inscrit à l'atelier « <?php echo htmlspecialchars($atelier['titre']); ?> ».</p>
        <p>Un email de confirmation vous sera envoyé prochainement.</p>
        <a href="workshops.php" class="btn">Voir tous les ateliers</a>
        <a href="mes-inscriptions.php" class="btn" style="background: #005F8A;">Mes inscriptions</a>
    <?php elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && $error): ?>
        <i class="fas fa-exclamation-triangle" style="font-size: 4rem; color: #dc3545;"></i>
        <h1>Erreur</h1>
        <div class="message error"><?php echo htmlspecialchars($error); ?></div>
        <a href="workshops.php" class="btn">Retour</a>
    <?php else: ?>
        <i class="fas fa-calendar-check" style="font-size: 4rem; color: #C1272D;"></i>
        <h1>Confirmez votre inscription</h1>
        <p><strong><?php echo htmlspecialchars($atelier['titre']); ?></strong></p>
        <p>📅 <?php echo date('d/m/Y à H:i', strtotime($atelier['date_debut'])); ?></p>
        <p>📍 <?php echo htmlspecialchars($atelier['lieu']); ?></p>
        <p>💰 <?php echo $atelier['prix'] > 0 ? $atelier['prix'] . ' DT' : 'Gratuit'; ?></p>
        <p>🧑‍🏫 Animé par l'artisan</p>
        <p>🎟️ Places restantes : <?php echo $places_restantes; ?></p>
        <form method="POST">
            <button type="submit" class="btn">Confirmer mon inscription</button>
        </form>
        <a href="workshops.php" style="display: inline-block; margin-top: 15px; color: #C1272D;">Annuler</a>
    <?php endif; ?>
</div>
</body>
</html>