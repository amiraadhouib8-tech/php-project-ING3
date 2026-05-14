<?php
session_start();
require_once 'config/connexion-pdo.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'client') {
    header("Location: login.php?error=Non autorisé");
    exit();
}

$inscription_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$inscription_id) {
    header("Location: mes-inscriptions.php?error=Inscription invalide");
    exit();
}

// Vérifier que l'inscription appartient au client et que l'atelier n'est pas passé
$sql = "SELECT i.*, a.date_debut FROM inscription_atelier i 
        JOIN atelier a ON i.id_atelier = a.id_atelier 
        WHERE i.id_inscription = ? AND i.id_client = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$inscription_id, $_SESSION['user_id']]);
$inscription = $stmt->fetch();

if (!$inscription) {
    header("Location: mes-inscriptions.php?error=Inscription non trouvée");
    exit();
}

if (strtotime($inscription['date_debut']) <= time()) {
    header("Location: mes-inscriptions.php?error=Impossible d'annuler un atelier passé");
    exit();
}

// Procéder à l'annulation (changement de statut ou suppression)
$update = $pdo->prepare("UPDATE inscription_atelier SET statut = 'annulee' WHERE id_inscription = ?");
$update->execute([$inscription_id]);

header("Location: mes-inscriptions.php?success=Inscription annulée avec succès");
exit();
?>