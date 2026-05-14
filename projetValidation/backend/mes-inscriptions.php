<?php
session_start();
require_once 'config/connexion-pdo.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'client') {
    header("Location: login.php?error=Accès réservé aux clients.");
    exit();
}

$user_id = $_SESSION['user_id'];
$sql = "SELECT i.*, a.titre, a.date_debut, a.lieu, a.prix 
        FROM inscription_atelier i 
        JOIN atelier a ON i.id_atelier = a.id_atelier 
        WHERE i.id_client = ? 
        ORDER BY a.date_debut DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$inscriptions = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Mes inscriptions - Art Tunisien</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background: #F8F5F0; margin: 0; padding: 20px; }
        .container { max-width: 1000px; margin: 0 auto; background: white; border-radius: 15px; padding: 30px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
        h1 { color: #C1272D; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #f5f5f5; color: #C1272D; }
        .status { padding: 4px 12px; border-radius: 20px; font-size: 0.8rem; }
        .status-confirmee { background: #d4edda; color: #155724; }
        .btn { padding: 6px 12px; background: #dc3545; color: white; text-decoration: none; border-radius: 5px; font-size: 0.8rem; }
        .btn:hover { opacity: 0.8; }
        .back { margin-bottom: 20px; display: inline-block; color: #C1272D; }
    </style>
</head>
<body>
<div class="container">
    <a href="workshops.php" class="back">&larr; Retour aux ateliers</a>
    <h1>Mes inscriptions aux ateliers</h1>
    <?php if (empty($inscriptions)): ?>
        <p>Vous n'êtes inscrit à aucun atelier pour le moment.</p>
    <?php else: ?>
        <table>
            <thead><tr><th>Atelier</th><th>Date</th><th>Lieu</th><th>Prix</th><th>Statut</th><th>Action</th></tr></thead>
            <tbody>
                <?php foreach ($inscriptions as $insc): ?>
                <tr>
                    <td><?php echo htmlspecialchars($insc['titre']); ?></td>
                    <td><?php echo date('d/m/Y H:i', strtotime($insc['date_debut'])); ?></td>
                    <td><?php echo htmlspecialchars($insc['lieu']); ?></td>
                    <td><?php echo $insc['prix'] > 0 ? $insc['prix'] . ' DT' : 'Gratuit'; ?></td>
                    <td><span class="status status-<?php echo $insc['statut']; ?>"><?php echo $insc['statut'] === 'confirmee' ? 'Confirmée' : 'Annulée'; ?></span></td>
                    <td><?php if ($insc['statut'] === 'confirmee' && strtotime($insc['date_debut']) > time()): ?>
                        <a href="annuler_inscription.php?id=<?php echo $insc['id_inscription']; ?>" class="btn" onclick="return confirm('Annuler cette inscription ?')">Annuler</a>
                    <?php else: ?>-<?php endif; ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
</body>
</html>