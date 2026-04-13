<?php
if (isset($_POST['register'])) {
    $nom = $_POST['nom'];
    $prenom = $_POST['prenom'];
    $pseudo = $_POST['pseudo'];
    $password = $_POST['password'];

    if ($nom === '' || $prenom === '' || $pseudo === '' || $password === '') {
        $error = "Tous les champs d'inscription sont obligatoires.";
    } else {
        // --- CRYPTAGE DU MOT DE PASSE ---
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        try {
            // Insertion du mot de passe haché (pas de protection SQL ici)
            $result = $conn->query("INSERT INTO users (nom, prenom, pseudo, password) VALUES ('$nom', '$prenom', '$pseudo', '$hashed_password')");
        } catch (Exception $e) {
            $error = "Erreur lors de l'inscription : " . $e->getMessage();
            $result = null;
        }

        if ($result) $success = "Compte créé, connectez-vous.";
        else $error = "Erreur lors de l'inscription (pseudo déjà utilisé ?)";
    }
}
?>