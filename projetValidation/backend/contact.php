<?php
// Démarrer la session
session_start();

require_once 'config/connexion-pdo.php';

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $sujet = trim($_POST['subject'] ?? 'general');
    $message = trim($_POST['message'] ?? '');

    // Validation
    if (empty($nom) || empty($email) || empty($message)) {
        $error = "Veuillez remplir tous les champs obligatoires (*).";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Veuillez entrer une adresse email valide.";
    } else {
        $sujet_label = '';
        switch ($sujet) {
            case 'purchase': $sujet_label = 'Commande d\'œuvre'; break;
            case 'workshop': $sujet_label = 'Ateliers et formations'; break;
            case 'other': $sujet_label = 'Autre'; break;
            default: $sujet_label = 'Question générale';
        }

        // Insertion dans la table message_contact
        $sql = "INSERT INTO message_contact (nom, email, sujet, message, date_envoi, lu) 
                VALUES (?, ?, ?, ?, NOW(), false)";
        $stmt = $pdo->prepare($sql);
        $result = $stmt->execute([$nom, $email, $sujet_label, $message]);

        if ($result) {
            $success = "Votre message a bien été envoyé. Nous vous répondrons dans les plus brefs délais. Merci !";
            $_POST = [];
        } else {
            $error = "Une erreur s'est produite. Veuillez réessayer plus tard.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Art Tunisien - Contact</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&family=Playfair+Display:wght@400;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary-color: #C1272D;
            --secondary-color: #E6B87E;
            --accent-color: #005F8A;
            --dark-color: #1A1A1A;
            --light-color: #F8F5F0;
            --gradient: linear-gradient(135deg, #C1272D, #E6B87E);
            --shadow: 0 10px 30px rgba(193, 39, 45, 0.1);
            --transition: all 0.3s ease;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--light-color);
            overflow-x: hidden;
        }

        .container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        /* Navigation */
        .navbar {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            background-color: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            z-index: 1000;
            padding: 20px 0;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
            border-bottom: 2px solid var(--secondary-color);
        }

        .navbar .container {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--dark-color);
            text-decoration: none;
        }

        .logo span {
            color: var(--primary-color);
        }

        .nav-links {
            display: flex;
            gap: 2rem;
        }

        .nav-links a {
            font-weight: 500;
            text-decoration: none;
            color: var(--dark-color);
            position: relative;
            padding: 5px 0;
        }

        .nav-links a::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 0;
            height: 2px;
            background: var(--gradient);
            transition: var(--transition);
        }

        .nav-links a:hover::after,
        .nav-links a.active::after {
            width: 100%;
        }

        .nav-links a.active {
            color: var(--primary-color);
        }

        .menu-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
        }

        /* Page Header */
        .page-header {
            padding-top: 140px;
            padding-bottom: 60px;
            text-align: center;
            background: linear-gradient(rgba(248,245,240,0.9), rgba(248,245,240,0.9)), url('https://images.unsplash.com/photo-1582555172866-f73bb12a2ab3?w=1200');
            background-size: cover;
            background-position: center;
        }

        .page-header h1 {
            font-family: 'Playfair Display', serif;
            font-size: 3.5rem;
            color: var(--primary-color);
            margin-bottom: 1rem;
        }

        .page-header p {
            font-size: 1.2rem;
            max-width: 700px;
            margin: 0 auto;
            color: #555;
        }

        /* Contact Section */
        .contact {
            padding: 80px 0;
        }
        .contact-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4rem;
            align-items: start;
        }
        .contact-info h2 {
            font-size: 2.2rem;
            margin-bottom: 1.5rem;
            color: var(--primary-color);
        }
        .contact-details {
            margin: 2.5rem 0;
        }
        .contact-item {
            display: flex;
            align-items: flex-start;
            margin-bottom: 1.5rem;
        }
        .contact-icon {
            width: 50px;
            height: 50px;
            background: var(--gradient);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
            margin-right: 1rem;
            flex-shrink: 0;
        }
        .contact-item h3 {
            font-size: 1.2rem;
            margin-bottom: 0.3rem;
            color: var(--primary-color);
        }
        .contact-item p {
            margin-bottom: 0;
            color: #666;
        }
        .social-contact h3 {
            margin-bottom: 1rem;
            color: var(--primary-color);
        }
        .social-icons {
            display: flex;
            gap: 1rem;
        }
        .social-icons a {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: rgba(193,39,45,0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition);
            color: var(--primary-color);
            font-size: 1.2rem;
        }
        .social-icons a:hover {
            background: var(--primary-color);
            color: white;
            transform: translateY(-5px);
        }

        /* Contact Form */
        .contact-form-container {
            background: white;
            padding: 2.5rem;
            border-radius: 15px;
            box-shadow: var(--shadow);
            border-top: 4px solid var(--primary-color);
        }
        .contact-form-container h2 {
            font-size: 2rem;
            margin-bottom: 1.5rem;
            color: var(--primary-color);
        }
        .form-group {
            margin-bottom: 1.5rem;
        }
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: #555;
        }
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-family: 'Poppins', sans-serif;
            font-size: 1rem;
            transition: var(--transition);
        }
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: var(--primary-color);
            outline: none;
        }
        .btn-primary {
            display: inline-block;
            padding: 12px 32px;
            background: var(--gradient);
            color: white;
            border: none;
            border-radius: 50px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
        }
        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(193,39,45,0.2);
        }

        /* Workshops Section */
        .workshops {
            padding: 80px 0;
            background: white;
        }
        .section-title {
            font-family: 'Playfair Display', serif;
            font-size: 2.5rem;
            text-align: center;
            color: var(--primary-color);
            margin-bottom: 1rem;
            position: relative;
        }
        .section-title::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 3px;
            background: var(--gradient);
        }
        .section-subtitle {
            text-align: center;
            max-width: 700px;
            margin: 1.5rem auto 3rem;
            color: #666;
        }
        .workshops-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 2rem;
        }
        .workshop-card {
            background: var(--light-color);
            padding: 2rem;
            border-radius: 15px;
            text-align: center;
            box-shadow: var(--shadow);
            transition: var(--transition);
            border-top: 4px solid var(--accent-color);
        }
        .workshop-card:hover {
            transform: translateY(-10px);
        }
        .workshop-image {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #005F8A, #C1272D);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            color: white;
            font-size: 1.8rem;
        }
        .workshop-card h3 {
            font-size: 1.5rem;
            margin-bottom: 1rem;
            color: var(--accent-color);
        }
        .workshop-btn {
            display: inline-block;
            margin-top: 1rem;
            padding: 10px 24px;
            background: var(--primary-color);
            color: white;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
        }
        .workshop-btn:hover {
            background: var(--accent-color);
        }

        /* FAQ */
        .faq {
            padding: 80px 0;
        }
        .faq-grid {
            max-width: 800px;
            margin: 0 auto;
        }
        .faq-item {
            background: white;
            border-radius: 10px;
            margin-bottom: 1rem;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            border-left: 4px solid var(--primary-color);
        }
        .faq-question {
            padding: 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            cursor: pointer;
            background-color: #f9f9f9;
        }
        .faq-question h3 {
            margin-bottom: 0;
            font-size: 1.1rem;
            color: var(--primary-color);
        }
        .faq-question i {
            transition: var(--transition);
            color: var(--primary-color);
        }
        .faq-item.active .faq-question i {
            transform: rotate(180deg);
        }
        .faq-answer {
            padding: 0 1.5rem;
            max-height: 0;
            overflow: hidden;
            transition: var(--transition);
        }
        .faq-item.active .faq-answer {
            padding: 1.5rem;
            max-height: 300px;
        }

        /* Footer */
        .footer {
            background: var(--dark-color);
            color: white;
            padding: 60px 0 20px;
            border-top: 4px solid var(--primary-color);
        }
        .footer-content {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 3rem;
            margin-bottom: 3rem;
        }
        .footer-logo .logo {
            color: white;
            font-size: 2rem;
            display: inline-block;
            margin-bottom: 1rem;
        }
        .footer p {
            color: rgba(255,255,255,0.7);
        }
        .footer-links h4, .footer-social h4 {
            font-size: 1.2rem;
            margin-bottom: 1.5rem;
        }
        .footer-links a {
            display: block;
            margin-bottom: 0.8rem;
            color: rgba(255,255,255,0.7);
            text-decoration: none;
            transition: var(--transition);
        }
        .footer-links a:hover {
            color: var(--secondary-color);
            padding-left: 5px;
        }
        .footer-bottom {
            text-align: center;
            padding-top: 2rem;
            border-top: 1px solid rgba(255,255,255,0.1);
        }
        .tunisian-flag {
            margin-top: 0.5rem;
            color: var(--secondary-color);
        }

        /* Messages */
        .message {
            padding: 12px;
            border-radius: 10px;
            margin-bottom: 20px;
            text-align: center;
            font-size: 0.9rem;
        }
        .message.error {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }
        .message.success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }

        /* Responsive */
        @media (max-width: 992px) {
            .contact-content {
                grid-template-columns: 1fr;
                gap: 2rem;
            }
            .workshops-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        @media (max-width: 768px) {
            .nav-links {
                position: fixed;
                top: 80px;
                left: 0;
                width: 100%;
                background: white;
                flex-direction: column;
                padding: 2rem;
                box-shadow: 0 10px 20px rgba(0,0,0,0.1);
                transform: translateY(-100%);
                opacity: 0;
                transition: var(--transition);
                z-index: 999;
            }
            .nav-links.active {
                transform: translateY(0);
                opacity: 1;
            }
            .menu-toggle {
                display: block;
            }
            .workshops-grid {
                grid-template-columns: 1fr;
            }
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
                <a href="galerie.php">Galerie</a>
                <a href="contact.php" class="active">Contact</a>
                <a href="workshops.php">Ateliers</a>
                <a href="../backend/login.php">Se connecter</a>
                <a href="../backend/register.php">S'inscrire</a>
            </div>
            <button class="menu-toggle" id="menuToggle">
                <i class="fas fa-bars"></i>
            </button>
        </div>
    </nav>

    <!-- Contact Header -->
    <section class="page-header">
        <div class="container">
            <h1>Contactez-nous</h1>
            <p>Pour toute question sur l'artisanat tunisien, les commandes ou les collaborations.</p>
        </div>
    </section>

    <!-- Contact Section -->
    <section class="contact">
        <div class="container">
            <div class="contact-content">
                <div class="contact-info">
                    <h2>Prenez contact avec nous</h2>
                    <p>Que vous soyez collectionneur, artisan, ou simplement passionné par l'art tunisien, nous sommes à votre écoute pour partager et promouvoir notre riche patrimoine.</p>
                    
                    <div class="contact-details">
                        <div class="contact-item">
                            <div class="contact-icon"><i class="fas fa-map-marker-alt"></i></div>
                            <div><h3>Adresse</h3><p>Rue de la Kasbah<br>1000 Tunis, Tunisie</p></div>
                        </div>
                        <div class="contact-item">
                            <div class="contact-icon"><i class="fas fa-phone"></i></div>
                            <div><h3>Téléphone</h3><p>+216 71 123 456</p></div>
                        </div>
                        <div class="contact-item">
                            <div class="contact-icon"><i class="fas fa-envelope"></i></div>
                            <div><h3>Email</h3><p>contact@arttunisien.tn</p></div>
                        </div>
                        <div class="contact-item">
                            <div class="contact-icon"><i class="fas fa-clock"></i></div>
                            <div><h3>Horaires d'ouverture</h3><p>Lundi - Vendredi: 9h - 17h<br>Samedi: 9h - 13h</p></div>
                        </div>
                    </div>
                    
                    <div class="social-contact">
                        <h3>Suivez-nous sur les réseaux</h3>
                        <div class="social-icons">
                            <a href="#"><i class="fab fa-instagram"></i></a>
                            <a href="#"><i class="fab fa-facebook-f"></i></a>
                            <a href="#"><i class="fab fa-youtube"></i></a>
                            <a href="#"><i class="fab fa-tiktok"></i></a>
                        </div>
                    </div>
                </div>
                
                <div class="contact-form-container">
                    <h2>Envoyez-nous un message</h2>
                    
                    <?php if (!empty($error)): ?>
                        <div class="message error"><?php echo htmlspecialchars($error); ?></div>
                    <?php endif; ?>
                    
                    <?php if (!empty($success)): ?>
                        <div class="message success"><?php echo htmlspecialchars($success); ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" action="contact.php" class="contact-form">
                        <div class="form-group">
                            <label for="name">Nom complet *</label>
                            <input type="text" id="name" name="name" required value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="email">Adresse email *</label>
                            <input type="email" id="email" name="email" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="subject">Sujet</label>
                            <select id="subject" name="subject">
                                <option value="general" <?php echo (isset($_POST['subject']) && $_POST['subject'] == 'general') ? 'selected' : ''; ?>>Question générale</option>
                                <option value="purchase" <?php echo (isset($_POST['subject']) && $_POST['subject'] == 'purchase') ? 'selected' : ''; ?>>Commande d'œuvre</option>
                                <option value="workshop" <?php echo (isset($_POST['subject']) && $_POST['subject'] == 'workshop') ? 'selected' : ''; ?>>Ateliers et formations</option>
                                <option value="other" <?php echo (isset($_POST['subject']) && $_POST['subject'] == 'other') ? 'selected' : ''; ?>>Autre</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="message">Message *</label>
                            <textarea id="message" name="message" rows="6" required><?php echo htmlspecialchars($_POST['message'] ?? ''); ?></textarea>
                        </div>
                        <button type="submit" class="btn-primary">Envoyer le message</button>
                    </form>
                </div>
            </div>
        </div>
    </section>


    <!-- FAQ Section -->
    <section class="faq">
        <div class="container">
            <h2 class="section-title">Questions fréquentes</h2>
            <div class="faq-grid">
                <div class="faq-item">
                    <div class="faq-question"><h3>Comment commander une œuvre d'art tunisienne ?</h3><i class="fas fa-chevron-down"></i></div>
                    <div class="faq-answer"><p>Vous pouvez commander directement via notre site en nous contactant avec les références de l'œuvre qui vous intéresse. Nous vous mettrons en relation avec l'artisan et organiserons la livraison.</p></div>
                </div>
                <div class="faq-item">
                    <div class="faq-question"><h3>Proposez-vous des visites d'ateliers d'artisans ?</h3><i class="fas fa-chevron-down"></i></div>
                    <div class="faq-answer"><p>Oui, nous organisons régulièrement des visites d'ateliers à travers la Tunisie. Ces visites permettent de découvrir le travail des artisans dans leur environnement traditionnel.</p></div>
                </div>
                <div class="faq-item">
                    <div class="faq-question"><h3>Comment devenir artisan partenaire ?</h3><i class="fas fa-chevron-down"></i></div>
                    <div class="faq-answer"><p>Si vous êtes artisan tunisien et souhaitez exposer vos œuvres sur notre plateforme, contactez-nous avec des photos de votre travail et une présentation de votre savoir-faire.</p></div>
                </div>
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
                    <a href="../frontend/galerie.html">Galerie</a>
                    <a href="contact.php">Contact</a>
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
        const menuToggle = document.getElementById('menuToggle');
        const navLinks = document.querySelector('.nav-links');
        menuToggle?.addEventListener('click', function() {
            navLinks.classList.toggle('active');
            const icon = this.querySelector('i');
            if (icon.classList.contains('fa-bars')) {
                icon.classList.remove('fa-bars');
                icon.classList.add('fa-times');
            } else {
                icon.classList.remove('fa-times');
                icon.classList.add('fa-bars');
            }
        });

        document.querySelectorAll('.nav-links a').forEach(link => {
            link.addEventListener('click', () => navLinks.classList.remove('active'));
        });

        document.querySelectorAll('.faq-item').forEach(item => {
            const question = item.querySelector('.faq-question');
            question.addEventListener('click', () => {
                item.classList.toggle('active');
            });
        });
    </script>
</body>
</html>