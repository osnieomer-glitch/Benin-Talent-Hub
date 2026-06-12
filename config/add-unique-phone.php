<?php
/**
 * Script de migration pour ajouter la contrainte UNIQUE au champ phone
 * Accédez à : http://localhost/benin_freelance/config/add-unique-phone.php
 */

require_once __DIR__ . '/database.php';

$database = new Database();
$conn = $database->getConnection();

try {
    // Vérifier si la contrainte existe déjà
    $result = $conn->query("SHOW KEYS FROM users WHERE Column_name='phone' AND Key_name='unique_phone'");
    $existingKey = $result->fetch();
    
    if ($existingKey) {
        echo "<div style='padding: 20px; background: #d4edda; border: 1px solid #c3e6cb; border-radius: 5px; color: #155724;'>";
        echo "✓ La contrainte UNIQUE sur le champ 'phone' existe déjà.<br>";
        echo "Aucune action nécessaire.";
        echo "</div>";
    } else {
        // Ajouter la contrainte UNIQUE
        $conn->exec("ALTER TABLE users ADD UNIQUE KEY unique_phone (phone)");
        
        echo "<div style='padding: 20px; background: #d4edda; border: 1px solid #c3e6cb; border-radius: 5px; color: #155724;'>";
        echo "✓ Contrainte UNIQUE ajoutée avec succès au champ 'phone'!<br>";
        echo "Chaque numéro de téléphone ne peut maintenant être utilisé qu'une seule fois.";
        echo "</div>";
    }
    
    // Afficher la structure actuelle
    echo "<hr style='margin: 20px 0;'>";
    echo "<h3>Structure actuelle du champ 'phone' :</h3>";
    echo "<pre>";
    $result = $conn->query("SHOW KEYS FROM users WHERE Column_name='phone'");
    while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
        print_r($row);
    }
    echo "</pre>";
    
} catch (PDOException $e) {
    echo "<div style='padding: 20px; background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 5px; color: #721c24;'>";
    echo "✗ Erreur : " . htmlspecialchars($e->getMessage());
    echo "</div>";
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Migration - Numéro de téléphone unique</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 40px;
            background: #f8f9fa;
        }
        h1 {
            color: #333;
        }
        pre {
            background: #f4f4f4;
            padding: 15px;
            border-radius: 5px;
            overflow-x: auto;
        }
    </style>
</head>
<body>
    <h1>Migration Base de Données</h1>
    <p><strong>Objectif :</strong> Ajouter une contrainte UNIQUE au champ 'phone' pour empêcher les doublons</p>
</body>
</html>
