<?php
session_start();
include 'db.php';
$security_lvl = $_SESSION['security_level'] ?? 0;

// Force l'affichage des erreurs pour le débuggage
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Restriction d'accès
if (!isset($_SESSION['user_id']) || $_SESSION['user_name'] !== 'Fondateur Fondateur') {
    header('Location: index.php');
    exit;
}

$user_active = $_SESSION['user_name'];

// --- ACTIONS POST ---

// 1. Chat (Le chat fonctionne, mais on n'écrit plus dans les LOGS)
if (isset($_POST['send_msg']) && !empty(trim($_POST['chat_msg']))) {
    $stmt = $conn->prepare("INSERT INTO chat_messages (expediteur, message) VALUES (?, ?)");
    $stmt->bind_param("ss", $user_active, $_POST['chat_msg']);
    $stmt->execute();
    $stmt->close();
}

// 2. Réservation d'urgence + LOGS DÉTAILLÉS
if (isset($_POST['reserve'])) {
    try {
        $ch = rand(900, 999);
        $user_id = $_SESSION['user_id'];
        
        // Insertion de la réservation
        $stmt = $conn->prepare("INSERT INTO reservations (user_id, nom, prenom, tel, type_chambre, date_debut, date_fin, chambre) VALUES (?,?,?,?,?,?,?,?)");
        $stmt->bind_param("issssssi", 
            $user_id, $_POST['nom'], $_POST['prenom'], $_POST['tel'], 
            $_POST['type_chambre'], $_POST['date_debut'], $_POST['date_fin'], $ch
        );
        $stmt->execute();
        $stmt->close();

        // On crée une phrase descriptive pour le journal
        $action_desc = "🏨 RÉSERVATION : " . $_POST['type_chambre'] . " pour " . $_POST['prenom'] . " " . $_POST['nom'] . " (Chambre N°$ch)";
        
        $log_stmt = $conn->prepare("INSERT INTO logs (utilisateur, action) VALUES (?, ?)");
        $log_stmt->bind_param("ss", $user_active, $action_desc);
        $log_stmt->execute();
        $log_stmt->close();

    } catch (Exception $e) {
        echo "<div class='alert alert-danger'>Erreur SQL : " . $e->getMessage() . "</div>";
    }
}

// --- RÉCUPÉRATION DES DONNÉES ---
$logs = $conn->query("SELECT * FROM logs ORDER BY date_log DESC LIMIT 10")->fetch_all(MYSQLI_ASSOC);
$messages = $conn->query("SELECT * FROM chat_messages ORDER BY date_envoi ASC LIMIT 20")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Admin - Console de Commandement</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
    <style>
        body { background: #0a0a0a; color: #fff; padding: 20px; }
        .grid-admin { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .card-panel { background: #161b22; border: 1px solid #30363d; border-radius: 12px; padding: 20px; }
        .chat-area { height: 300px; overflow-y: auto; background: #000; border: 1px solid #333; padding: 15px; border-radius: 8px; }
        .status-badge { position: fixed; bottom: 20px; right: 20px; padding: 8px 15px; border-radius: 50px; font-weight: bold; background: <?= $security_lvl == 1 ? '#238636' : '#da3633' ?>; }
    </style>
</head>
<body>

<div class="status-badge">SÉCURITÉ : <?= $security_lvl == 1 ? 'ACTIVÉE' : 'VULNÉRABLE' ?></div>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1>Interface d'Administration</h1>
    <a href="index.php" class="btn btn-outline-light btn-sm">Quitter</a>
</div>

<div class="grid-admin">
    <div class="card-panel">
        <h3 class="h5 mb-3 text-info">📜 Logs Activités</h3>
        <table class="table table-dark table-sm">
            <?php foreach ($logs as $l): ?>
            <tr>
                <td><small><?= date('H:i', strtotime($l['date_log'])) ?></small></td>
                <td><span class="text-accent"><?= htmlspecialchars($l['utilisateur']) ?></span></td>
                <td><?= htmlspecialchars($l['action']) ?></td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>

    <div class="card-panel">
        <h3 class="h5 mb-3 text-warning">💬 Chat Interne</h3>
        <div class="chat-area">
            <?php foreach ($messages as $m): ?>
                <div class="mb-2 border-bottom border-dark pb-1">
                    <strong class="text-info"><?= htmlspecialchars($m['expediteur']) ?> :</strong>
                    <span><?= ($security_lvl == 1) ? htmlspecialchars($m['message']) : $m['message'] ?></span>
                </div>
            <?php endforeach; ?>
        </div>
        <form method="POST" class="d-flex gap-2 mt-2">
            <input type="text" name="chat_msg" class="form-control bg-dark text-white border-secondary" placeholder="Message..." required>
            <button type="submit" name="send_msg" class="btn btn-primary">Envoyer</button>
        </form>
    </div>

    <div class="card-panel" style="grid-column: span 2;">
        <h3 class="h5 mb-3 text-danger">🚨 Réservation Prioritaire</h3>
        <form method="POST" class="row g-3">
            <div class="col-md-4"><input type="text" name="nom" class="form-control" placeholder="Nom" required></div>
            <div class="col-md-4"><input type="text" name="prenom" class="form-control" placeholder="Prénom" required></div>
            <div class="col-md-4"><input type="text" name="tel" class="form-control" placeholder="Tél" required></div>
            <div class="col-md-4">
                <select name="type_chambre" class="form-select">
                    <option>Suite Royale</option>
                    <option>Suite Présidentielle</option>
                </select>
            </div>
            <div class="col-md-3"><input type="date" name="date_debut" class="form-control" required></div>
            <div class="col-md-3"><input type="date" name="date_fin" class="form-control" required></div>
            <div class="col-md-2"><button type="submit" name="reserve" class="btn btn-danger w-100">VALIDER</button></div>
        </form>
    </div>
</div>

</body>
</html>