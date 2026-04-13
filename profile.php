<?php
session_start();
include 'db.php';

// Redirection si non connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$security_lvl = $_SESSION['security_level'] ?? 0;
$msg = "";

// --- LOGIQUE DE L'UPLOAD D'AVATAR ---
if (isset($_POST['upload_avatar'])) {
    $target_dir = "uploads/";
    if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);

    $file_name = $_FILES["avatar"]["name"];
    $file_tmp = $_FILES["avatar"]["tmp_name"];

    if ($security_lvl == 0) {
        // 🔓 NIVEAU 0 : VULNÉRABLE
        // Aucune vérification, on garde le nom d'origine (permet .php.png ou .php)
        $target_file = $target_dir . $file_name;
        if (move_uploaded_file($file_tmp, $target_file)) {
            $msg = "<span class='text-success'>Avatar chargé : <code>$target_file</code></span>";
            // Mise à jour en base (on stocke le chemin)
            $conn->query("UPDATE users SET avatar = '$target_file' WHERE id = $user_id");
        }
    } else {
        // 🔒 NIVEAU 1 : SÉCURISÉ
        $allowed_ext = ['jpg', 'jpeg', 'png', 'gif'];
        $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        if (in_array($ext, $allowed_ext)) {
            // On renomme le fichier avec un ID unique pour éviter l'exécution de script
            $new_name = "avatar_" . $user_id . "_" . uniqid() . "." . $ext;
            $target_file = $target_dir . $new_name;

            if (move_uploaded_file($file_tmp, $target_file)) {
                $msg = "<span class='text-success'>Avatar sécurisé chargé !</span>";
                $stmt = $conn->prepare("UPDATE users SET avatar = ? WHERE id = ?");
                $stmt->bind_param("si", $target_file, $user_id);
                $stmt->execute();
            }
        } else {
            $msg = "<span class='text-danger'>Erreur : Seules les images sont autorisées.</span>";
        }
    }
}

// --- RÉCUPÉRATION DES DONNÉES UTILISATEUR & RÉSERVATIONS ---
$user_data = $conn->query("SELECT * FROM users WHERE id = $user_id")->fetch_assoc();
$res_reservs = $conn->query("SELECT * FROM reservations WHERE user_id = $user_id ORDER BY date_debut DESC");
$reservations = $res_reservs->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Profil - BeberHotel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
    <style>
        .profile-container { max-width: 800px; margin: 100px auto; background: rgba(20,20,20,0.9); padding: 30px; border-radius: 15px; border: 1px solid #333; }
        .avatar-img { width: 150px; height: 150px; border-radius: 50%; object-fit: cover; border: 3px solid #58a6ff; margin-bottom: 20px; }
        .security-bubble { position: fixed; top: 20px; left: 50%; transform: translateX(-50%); z-index: 2000; background: rgba(15,15,15,0.9); padding: 8px 20px; border-radius: 50px; border: 2px solid <?= $security_lvl == 1 ? '#3fb950' : '#f85149' ?>; color: white; display: flex; align-items: center; gap: 15px; }
    </style>
</head>
<body>

    <div class="security-bubble">
        <strong><?= $security_lvl == 1 ? '🔒 SÉCURISÉ' : '🔓 VULNÉRABLE' ?></strong>
        <small>Mode Upload</small>
    </div>

    <div class="container">
        <div class="profile-container text-center">
            <a href="index.php" class="btn btn-sm btn-outline-secondary mb-3">← Retour Accueil</a>
            
            <div>
                <?php if ($user_data['avatar']): ?>
                    <img src="<?= $user_data['avatar'] ?>" class="avatar-img" alt="Avatar">
                <?php else: ?>
                    <div class="avatar-img d-inline-block bg-secondary pt-4">Pas d'image</div>
                <?php endif; ?>
            </div>

            <h2><?= htmlspecialchars($user_data['prenom'] . " " . $user_data['nom']) ?></h2>
            <p class="text-secondary">@<?= htmlspecialchars($user_data['pseudo']) ?></p>

            <div class="my-4 p-3 border border-secondary rounded">
                <h5>Changer d'avatar</h5>
                <form action="" method="post" enctype="multipart/form-data" class="d-flex flex-column align-items-center">
                    <input type="file" name="avatar" class="form-control bg-dark text-white w-75 mb-2" required>
                    <button type="submit" name="upload_avatar" class="btn btn-primary btn-sm">Mettre à jour</button>
                </form>
                <div class="mt-2"><?= $msg ?></div>
            </div>

            <hr class="border-secondary">

            <h3 class="mt-4 mb-3">Mes Réservations</h3>
            <?php if (count($reservations) > 0): ?>
                <table class="table table-dark table-striped text-start">
                    <thead>
                        <tr>
                            <th>Type</th>
                            <th>Début</th>
                            <th>Fin</th>
                            <th>Chambre</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reservations as $r): ?>
                            <tr>
                                <td><?= htmlspecialchars($r['type_chambre']) ?></td>
                                <td><?= $r['date_debut'] ?></td>
                                <td><?= $r['date_fin'] ?></td>
                                <td>N°<?= $r['chambre'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p class="text-muted">Aucune réservation trouvée.</p>
            <?php endif; ?>
        </div>
    </div>

</body>
</html>