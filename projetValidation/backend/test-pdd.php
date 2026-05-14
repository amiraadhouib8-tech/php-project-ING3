<?php
require_once 'config/connexion-pdo.php';

$resultat = $pdo->query("SELECT 1 AS test")->fetch();
echo "Test réussi : " . $resultat['test'];

$tables = $pdo->query("SELECT table_name FROM information_schema.tables WHERE table_schema = DATABASE()")->fetchAll();
echo "<pre>Tables : "; print_r($tables); echo "</pre>";
?>