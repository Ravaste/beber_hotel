<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

include 'db.php';

if (isset($_GET['set_lvl'])) {
    $_SESSION['security_level'] = (int)$_GET['set_lvl'];
    header("Location: index.php");
    exit;
}
if (!isset($_SESSION['security_level'])) { $_SESSION['security_level'] = 0; }
$security_lvl = $_SESSION['security_level'];

$success = $error = "";
if (isset($_SESSION['flash_success'])) {
    $success = $_SESSION['flash_success'];
    unset($_SESSION['flash_success']); 
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['login'])) { include 'login.php'; }
    if (isset($_POST['register'])) { include 'register.php'; }
    
    if (isset($_POST['reserve']) && isset($_SESSION['user_id'])) {
        $chambre_num = rand(101, 199);
        $stmt = $conn->prepare("INSERT INTO reservations (user_id, nom, prenom, tel, type_chambre, date_debut, date_fin, chambre) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("issssssi", $_SESSION['user_id'], $_POST['nom'], $_POST['prenom'], $_POST['tel'], $_POST['type_chambre'], $_POST['date_debut'], $_POST['date_fin'], $chambre_num);
        if ($stmt->execute()) { $success = "Réservation confirmée (N°$chambre_num)"; }
        $stmt->close();
    }
}

$reservation = null;
if (isset($_SESSION['user_id'])) {
    $stmt = $conn->prepare("SELECT * FROM reservations WHERE user_id = ? ORDER BY id DESC LIMIT 1");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $reservation = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>BeberHotel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
    <style>
        .security-bubble {
            position: fixed; top: 20px; left: 50%; transform: translateX(-50%); z-index: 9999;
            background: rgba(20, 20, 20, 0.85); backdrop-filter: blur(10px);
            padding: 8px 20px; border-radius: 50px; border: 2px solid <?= $security_lvl == 1 ? '#3fb950' : '#f85149' ?>;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5); display: flex; align-items: center; gap: 15px; color: white;
        }
        .security-bubble .btn { font-size: 0.75rem; padding: 2px 12px; border-radius: 20px !important; }
    </style>
</head>
<body>

    <div class="security-bubble">
        <span style="font-size: 0.8rem; font-weight: bold;"><?= $security_lvl == 1 ? '🔒 SÉCURISÉ' : '🔓 VULNÉRABLE' ?></span>
        <div class="btn-group">
            <a href="?set_lvl=0" class="btn btn-outline-danger <?= $security_lvl == 0 ? 'active' : '' ?>">LVL 0</a>
            <a href="?set_lvl=1" class="btn btn-outline-success <?= $security_lvl == 1 ? 'active' : '' ?>">LVL 1</a>
        </div>
    </div>

    <?php if(isset($_SESSION['user_id'])): ?>
    <div class="profile">
        👤 <?= htmlspecialchars($_SESSION['user_name']); ?>
        | <a href="profile.php" style="color: #58a6ff;">Mon Profil</a>
        | <a href="logout.php">Déconnexion</a>
        <?php if ($_SESSION['user_name'] == "Fondateur Fondateur"): ?>
            | <a href="admin.php" style="color: #ffc107; font-weight: bold;">ADMIN</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <section class="hero">
        <div class="hero-overlay">
            <h1 class="display-3 fw-bold">BeberHotel</h1>
            <p class="lead">Le luxe au service de votre sécurité</p>
        </div>
    </section>

    <section class="container py-5 text-center">
        <h2 class="section-title mb-5">Nos Services</h2>
        <div class="row g-4">
            <div class="col-md-4"><div class="card card-dark h-100 p-3"><h5>Spa & Bien-être</h5><p>Détente absolue.</p></div></div>
            <div class="col-md-4"><div class="card card-dark h-100 p-3"><h5>Gourmet</h5><p>Cuisine raffinée.</p></div></div>
            <div class="col-md-4"><div class="card card-dark h-100 p-3"><h5>Service 24/7</h5><p>Disponibilité totale.</p></div></div>
        </div>
    </section>

    <section id="rooms" class="container py-5">
        <h2 class="section-title text-center mb-4">Nos Chambres</h2>
        <div id="roomsCarousel" class="carousel slide" data-bs-ride="carousel">
            <div class="carousel-inner">
                <div class="carousel-item active"><img src="assets/chambre1.png" class="d-block w-100 rounded" alt="1"></div>
                <div class="carousel-item"><img src="assets/chambre2.png" class="d-block w-100 rounded" alt="2"></div>
            </div>
        </div>
    </section>

    <section id="contact" class="py-5">
        <div class="container" style="max-width:900px;">
            <?php if($success) echo "<div class='alert alert-success text-center'>$success</div>"; ?>
            <?php if($error) echo "<div class='alert alert-danger text-center'>$error</div>"; ?>

            <?php if(!isset($_SESSION['user_id'])): ?>
                <div class="row g-4">
                    <div class="col-md-6">
                        <form method="post" class="contact-form">
                            <h3>Connexion</h3>
                            <input type="text" name="login_pseudo" placeholder="Surnom" required>
                            <input type="password" name="login_password" placeholder="Mot de passe" required>
                            <button type="submit" name="login">Se connecter</button>
                        </form>
                    </div>
                    <div class="col-md-6">
                        <form method="post" class="contact-form">
                            <h3>Inscription</h3>
                            <input type="text" name="nom" placeholder="Nom" required>
                            <input type="text" name="prenom" placeholder="Prénom" required>
                            <input type="text" name="pseudo" placeholder="Surnom" required>
                            <input type="password" name="password" placeholder="Mot de passe" required>
                            <button type="submit" name="register">S'inscrire</button>
                        </form>
                    </div>
                </div>
            <?php else: ?>
                <div class="contact-form mx-auto" style="max-width:700px;">
                    <h3>Réserver votre séjour</h3>
                    <form method="post">
                        <div class="row g-3">
                            <div class="col-md-6"><label>Nom</label><input type="text" name="nom" required></div>
                            <div class="col-md-6"><label>Prénom</label><input type="text" name="prenom" required></div>
                            <div class="col-12"><label>Chambre</label>
                                <select name="type_chambre" class="form-select bg-dark text-white border-secondary">
                                    <option>Chambre Standard</option><option>Suite Luxe</option>
                                </select>
                            </div>
                            <div class="col-md-6"><label>Arrivée</label><input type="date" name="date_debut" required></div>
                            <div class="col-md-6"><label>Départ</label><input type="date" name="date_fin" required></div>
                        </div>
                        <button type="submit" name="reserve" class="mt-3 w-100">Réserver maintenant</button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <footer><a href="info.html"> &copy; 2026 BeberHotel</a></footer>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>