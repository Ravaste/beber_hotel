<?php
// On récupère le niveau de sécurité choisi sur l'index
$security_lvl = $_SESSION['security_level'] ?? 0;

if (isset($_POST['login'])) {
    $pseudo = $_POST['login_pseudo'];
    $password = $_POST['login_password'];

    if ($pseudo === '' || $password === '') {
        $error = "Veuillez remplir les champs.";
    } else {

        if ($security_lvl == 0) {
            // --- NIVEAU 0 : VULNÉRABLE ---
            // On injecte directement la variable dans la chaîne SQL
            $sql_query = "SELECT id, nom, prenom, password FROM users WHERE pseudo = '$pseudo'";

            try {
                $result = $conn->query($sql_query);
                if ($result && $result->num_rows > 0) {
                    $user = $result->fetch_assoc();
                    if (password_verify($password, $user['password'])) {
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['user_name'] = $user['prenom'] . ' ' . $user['nom'];
                        $_SESSION['flash_success'] = "Connexion réussie (Mode Vulnérable).";
                        header("Location: index.php"); exit;
                    } else {
                        $error = "Mot de passe incorrect.<br>Requête utilisée : <code>$sql_query</code>";
                    }
                } else {
                    $error = "Utilisateur non trouvé.<br>Requête utilisée : <code>$sql_query</code>";
                }
            } catch (Exception $e) {
                $error = "Erreur SQL : " . $e->getMessage();
            }

        } else {
            // --- NIVEAU 1 : SÉCURISÉ ---
            // On utilise les requêtes préparées (bind_param)
            $stmt = $conn->prepare("SELECT id, nom, prenom, password FROM users WHERE pseudo = ?");
            $stmt->bind_param("s", $pseudo);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($user = $result->fetch_assoc()) {
                if (password_verify($password, $user['password'])) {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['prenom'] . ' ' . $user['nom'];
                    header("Location: index.php"); exit;
                }
            }
            // En mode sécurisé, on ne donne pas d'indices sur la requête SQL
            $error = "Identifiants incorrects.";
        }
    }
}
?>