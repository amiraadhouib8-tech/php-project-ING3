<?php
session_start();
require_once 'config/connexion-pdo.php';

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom_complet = trim($_POST['fullname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telephone = trim($_POST['phone'] ?? '');
    $specialite = trim($_POST['specialite'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $portfolio_url = trim($_POST['portfolio'] ?? '');
    $portfolio_file_path = null;

    // Validation
    if (empty($nom_complet) || empty($email)) {
        $error = "Veuillez remplir tous les champs obligatoires (*).";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Veuillez entrer une adresse email valide.";
    } else {
        if (!empty($_FILES['portfolio_file']['name'])) {
            $uploadDir = __DIR__ . '/uploads/partenariat/';
            if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
                $error = "Impossible de créer le dossier de téléchargement.";
            }

            if (empty($error)) {
                $file = $_FILES['portfolio_file'];
                if ($file['error'] !== UPLOAD_ERR_OK) {
                    $error = "Erreur lors de l'upload du fichier. Veuillez réessayer.";
                } else {
                    $allowed = ['pdf', 'jpg', 'jpeg', 'png', 'zip'];
                    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                    if (!in_array($ext, $allowed, true)) {
                        $error = "Format de fichier non autorisé. Autorisé : PDF, JPG, PNG, ZIP.";
                    } elseif ($file['size'] > 5 * 1024 * 1024) {
                        $error = "Le fichier est trop volumineux (max 5 Mo).";
                    } else {
                        $safeName = uniqid('partenariat_', true) . '.' . $ext;
                        $destination = $uploadDir . $safeName;
                        if (!move_uploaded_file($file['tmp_name'], $destination)) {
                            $error = "Impossible d'enregistrer le fichier uploadé.";
                        } else {
                            $portfolio_file_path = 'uploads/partenariat/' . $safeName;
                        }
                    }
                }
            }
        }

        if (empty($error)) {
            // Vérifier si une demande existe déjà 
            $stmt = $pdo->prepare("SELECT id_demande FROM demande_partenariat WHERE email = ? AND statut IN ('pending', 'accepted')");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = "Une demande pour cet email est déjà en cours de traitement.";
            } else {
                $sql = "INSERT INTO demande_partenariat (nom_complet, email, telephone, specialite, description, portfolio_url, portfolio_file, statut, date_demande)
                        VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', NOW())";
                $stmt = $pdo->prepare($sql);
                $result = $stmt->execute([$nom_complet, $email, $telephone, $specialite, $description, $portfolio_url, $portfolio_file_path]);

                if ($result) {
                    $success = "Votre demande a bien été envoyée. Un administrateur vous contactera sous 48h. Redirection en cours...";
                    echo "<script>setTimeout(function(){ window.location.href = '../frontend/index.html'; }, 3000);</script>";
                } else {
                    $error = "Une erreur s'est produite. Veuillez réessayer plus tard.";
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Art Tunisien - Devenir artisan partenaire</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&family=Playfair+Display:wght@400;700&display=swap" rel="stylesheet">
    <style>
        /* Styles identiques au template fourni */
        * { margin:0; padding:0; box-sizing:border-box; }
        :root { --primary-color:#C1272D; --secondary-color:#E6B87E; --accent-color:#005F8A; --dark-color:#1A1A1A; --light-color:#F8F5F0; --gradient:linear-gradient(135deg,#C1272D,#E6B87E); --shadow:0 10px 30px rgba(193,39,45,0.1); --transition:all 0.3s ease; }
        body { font-family:'Poppins',sans-serif; background:var(--light-color); min-height:100vh; display:flex; align-items:center; justify-content:center; background-image:url("data:image/svg+xml,%3Csvg width='100' height='100' viewBox='0 0 100 100' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M11 18c3.866 0 7-3.134 7-7s-3.134-7-7-7-7 3.134-7 7 3.134 7 7 7zm48 25c3.866 0 7-3.134 7-7s-3.134-7-7-7-7 3.134-7 7 3.134 7 7 7zm-43-7c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zm63 31c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zM34 90c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zm56-76c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zM12 86c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm28-65c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm23-11c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm-6 60c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm29 22c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zM32 63c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm57-13c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm-9-21c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2zM60 91c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2zM35 41c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2zM12 60c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2z' fill='%23e6b87e' fill-opacity='0.05' fill-rule='evenodd'/%3E%3C/svg%3E"); }
        .container { width:100%; max-width:600px; padding:20px; }
        .auth-card { background:white; border-radius:20px; padding:40px 35px; box-shadow:var(--shadow); border-top:5px solid var(--primary-color); }
        .logo { text-align:center; font-family:'Playfair Display',serif; font-size:2rem; font-weight:700; color:var(--dark-color); text-decoration:none; display:block; margin-bottom:5px; }
        .logo span { color:var(--primary-color); }
        h1 { font-family:'Playfair Display',serif; font-size:1.8rem; color:var(--primary-color); text-align:center; margin-bottom:25px; }
        .form-group { margin-bottom:20px; }
        .form-group label { display:block; margin-bottom:8px; font-weight:500; color:#555; }
        .form-group input, .form-group select, .form-group textarea { width:100%; padding:12px 15px; border:2px solid #e0e0e0; border-radius:10px; font-family:'Poppins',sans-serif; font-size:1rem; transition:var(--transition); }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus { border-color:var(--primary-color); outline:none; }
        .btn-submit { width:100%; padding:14px; background:var(--gradient); color:white; border:none; border-radius:50px; font-weight:600; font-size:1rem; cursor:pointer; transition:var(--transition); margin-top:10px; }
        .btn-submit:hover { transform:translateY(-3px); }
        .message { padding:12px; border-radius:10px; margin-bottom:20px; text-align:center; font-size:0.9rem; }
        .message.error { background:#f8d7da; color:#721c24; border-left:4px solid #dc3545; }
        .message.success { background:#d4edda; color:#155724; border-left:4px solid #28a745; }
        .auth-links { text-align:center; margin-top:25px; padding-top:20px; border-top:1px solid #eee; }
        .auth-links a { color:var(--primary-color); text-decoration:none; font-weight:500; }
        @media (max-width:550px) { .auth-card { padding:30px 20px; } h1 { font-size:1.5rem; } }
    </style>
</head>
<body>
<div class="container">
    <div class="auth-card">
        <a href="../frontend/index.html" class="logo">Art<span>Tunisien</span></a>
        <h1>Devenir artisan partenaire</h1>

        <?php if (!empty($error)): ?>
            <div class="message error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="message success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <form method="POST" action="demande-partenaire.php" enctype="multipart/form-data">
            <div class="form-group">
                <label>Nom complet *</label>
                <input type="text" name="fullname" required value="<?php echo htmlspecialchars($_POST['fullname'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label>Email *</label>
                <input type="email" name="email" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label>Téléphone</label>
                <input type="tel" name="phone" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label>Spécialité</label>
                <select name="specialite">
                    <option <?php echo (isset($_POST['specialite']) && $_POST['specialite'] == 'Poterie') ? 'selected' : ''; ?>>Poterie</option>
                    <option <?php echo (isset($_POST['specialite']) && $_POST['specialite'] == 'Tissage/Tapis') ? 'selected' : ''; ?>>Tissage/Tapis</option>
                    <option <?php echo (isset($_POST['specialite']) && $_POST['specialite'] == 'Mosaïque') ? 'selected' : ''; ?>>Mosaïque</option>
                    <option <?php echo (isset($_POST['specialite']) && $_POST['specialite'] == 'Broderie') ? 'selected' : ''; ?>>Broderie</option>
                    <option <?php echo (isset($_POST['specialite']) && $_POST['specialite'] == 'Céramique') ? 'selected' : ''; ?>>Céramique</option>
                    <option <?php echo (isset($_POST['specialite']) && $_POST['specialite'] == 'Bijouterie') ? 'selected' : ''; ?>>Bijouterie</option>
                </select>
            </div>
            <div class="form-group">
                <label>Description de votre savoir-faire</label>
                <textarea name="description" rows="4" placeholder="Présentez votre expérience, vos techniques..."><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
            </div>
            <div class="form-group">
                <label>Portfolio (lien vers vos œuvres)</label>
                <input type="url" name="portfolio" placeholder="https://..." value="<?php echo htmlspecialchars($_POST['portfolio'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label>Fichier de portfolio (PDF, JPG, PNG, ZIP, max 5 Mo)</label>
                <input type="file" name="portfolio_file" accept=".pdf,.jpg,.jpeg,.png,.zip">
            </div>
            <button type="submit" class="btn-submit">Envoyer ma demande</button>
        </form>
        <div class="auth-links">
            <a href="login.php">Retour à la connexion</a>
            <p style="margin-top: 15px;"><a href="../frontend/index.html" style="display: inline-block; padding: 10px 20px; background: var(--primary-color); color: white; border-radius: 50px; font-size: 0.95rem;"><i class="fas fa-home"></i> Retour à l'accueil</a></p>
        </div>
    </div>
</div>
</body>
</html>