<?php
session_start();

// Configuration de la base de données
$servername = "localhost";
$username = "root";
$password = "root";
$dbname = "u482683110_26paris_bdd";

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Erreur de connexion à la base de données: " . $e->getMessage());
}

// Créer les tables si elles n'existent pas
try {
    // Table pour les mots de passe
    $pdo->exec("CREATE TABLE IF NOT EXISTS user_passwords (
        user_id INT PRIMARY KEY,
        password_hash VARCHAR(255) NOT NULL,
        FOREIGN KEY (user_id) REFERENCES utilisateur2(user_id) ON DELETE CASCADE
    )");
    
    // Vérifier si la table question existe
    $pdo->exec("CREATE TABLE IF NOT EXISTS question (
        q_id INT PRIMARY KEY,
        q_titre VARCHAR(255) NOT NULL,
        q_contenu TEXT NOT NULL,
        q_date_ajout DATETIME NOT NULL,
        user_id INT NOT NULL,
        FOREIGN KEY (user_id) REFERENCES utilisateur2(user_id) ON DELETE CASCADE
    )");
    
    // Vérifier si la table reponse existe
    $pdo->exec("CREATE TABLE IF NOT EXISTS reponse (
        r_id INT PRIMARY KEY,
        r_contenu TEXT NOT NULL,
        r_date_ajout DATETIME NOT NULL,
        r_fk_question_id INT NOT NULL,
        user_id INT NOT NULL,
        FOREIGN KEY (r_fk_question_id) REFERENCES question(q_id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES utilisateur2(user_id) ON DELETE CASCADE
    )");
    
} catch(PDOException $e) {
    // Log l'erreur mais continue
    error_log("Erreur création tables: " . $e->getMessage());
}

// Initialiser les mots de passe par défaut pour les utilisateurs existants
try {
    $stmt = $pdo->query("SELECT user_id FROM utilisateur2");
    $users = $stmt->fetchAll();
    
    foreach ($users as $user) {
        // Vérifier si l'utilisateur a déjà un mot de passe
        $check = $pdo->prepare("SELECT user_id FROM user_passwords WHERE user_id = ?");
        $check->execute([$user['user_id']]);
        
        if (!$check->fetch()) {
            $default_password = password_hash('123456', PASSWORD_DEFAULT);
            $insert = $pdo->prepare("INSERT INTO user_passwords (user_id, password_hash) VALUES (?, ?)");
            $insert->execute([$user['user_id'], $default_password]);
        }
    }
} catch(PDOException $e) {
    error_log("Erreur initialisation mots de passe: " . $e->getMessage());
}

// Traitement des formulaires
$erreur = '';
$success = '';

// Inscription
if (isset($_POST['inscription'])) {
    $login = trim($_POST['login_inscription'] ?? '');
    $password = $_POST['password_inscription'] ?? '';
    
    if (empty($login) || empty($password)) {
        $erreur = "Veuillez remplir tous les champs";
    } else {
        try {
            // Vérifier si le login existe déjà
            $stmt = $pdo->prepare("SELECT user_id FROM utilisateur2 WHERE login = ?");
            $stmt->execute([$login]);
            
            if ($stmt->fetch()) {
                $erreur = "Ce nom d'utilisateur existe déjà !";
            } else {
                // Obtenir le prochain ID
                $stmt = $pdo->query("SELECT COALESCE(MAX(user_id), 0) + 1 as next_id FROM utilisateur2");
                $new_user_id = $stmt->fetch()['next_id'];
                
                // Insérer l'utilisateur
                $stmt = $pdo->prepare("INSERT INTO utilisateur2 (user_id, login, date_naissance) VALUES (?, ?, CURDATE())");
                if ($stmt->execute([$new_user_id, $login])) {
                    // Insérer le mot de passe
                    $password_hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("INSERT INTO user_passwords (user_id, password_hash) VALUES (?, ?)");
                    $stmt->execute([$new_user_id, $password_hash]);
                    
                    $_SESSION['user_id'] = $new_user_id;
                    $_SESSION['login'] = $login;
                    $success = "Inscription réussie !";
                    
                    // Redirection pour éviter la soumission du formulaire
                    header("Location: " . $_SERVER['PHP_SELF']);
                    exit();
                }
            }
        } catch(PDOException $e) {
            $erreur = "Erreur lors de l'inscription: " . $e->getMessage();
        }
    }
}

// Connexion
if (isset($_POST['connexion'])) {
    $login = trim($_POST['login_connexion'] ?? '');
    $password = $_POST['password_connexion'] ?? '';
    
    if (empty($login) || empty($password)) {
        $erreur = "Veuillez remplir tous les champs";
    } else {
        try {
            $stmt = $pdo->prepare("
                SELECT u.user_id, u.login, p.password_hash 
                FROM utilisateur2 u 
                LEFT JOIN user_passwords p ON u.user_id = p.user_id 
                WHERE u.login = ?
            ");
            $stmt->execute([$login]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password_hash'] ?? '')) {
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['login'] = $user['login'];
                $success = "Connexion réussie !";
                
                header("Location: " . $_SERVER['PHP_SELF']);
                exit();
            } else {
                $erreur = "Nom d'utilisateur ou mot de passe incorrect !";
            }
        } catch(PDOException $e) {
            $erreur = "Erreur lors de la connexion: " . $e->getMessage();
        }
    }
}

// Déconnexion
if (isset($_GET['deconnexion'])) {
    session_destroy();
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// Ajout d'une question
if (isset($_POST['ajouter_question']) && isset($_SESSION['user_id'])) {
    $titre = trim($_POST['titre'] ?? '');
    $contenu = trim($_POST['contenu'] ?? '');
    
    if (!empty($titre) && !empty($contenu)) {
        try {
            $stmt = $pdo->query("SELECT COALESCE(MAX(q_id), 0) + 1 as next_id FROM question");
            $new_q_id = $stmt->fetch()['next_id'];
            
            $stmt = $pdo->prepare("INSERT INTO question (q_id, q_titre, q_contenu, q_date_ajout, user_id) VALUES (?, ?, ?, NOW(), ?)");
            $stmt->execute([$new_q_id, $titre, $contenu, $_SESSION['user_id']]);
            
            $_SESSION['success'] = "Votre question a été ajoutée avec succès !";
            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        } catch(PDOException $e) {
            $erreur = "Erreur lors de l'ajout de la question: " . $e->getMessage();
        }
    } else {
        $erreur = "Veuillez remplir tous les champs";
    }
}

// Récupérer l'ID de la question si présent
$question_id = isset($_GET['question_id']) ? intval($_GET['question_id']) : 0;

// Récupérer les messages de session
if (isset($_SESSION['success'])) {
    $success = $_SESSION['success'];
    unset($_SESSION['success']);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forum de Discussion</title>
    <style>
        /* Vos styles CSS ici (conservés) */
        body {
            font-family: Arial, sans-serif;
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f5f5f5;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #ddd;
        }
        h1, h2 { color: #333; }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            background-color: white;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th { background-color: #f2f2f2; }
        tr:hover { background-color: #f9f9f9; }
        .question-link {
            color: #0066cc;
            text-decoration: none;
            font-weight: bold;
        }
        .question-link:hover { text-decoration: underline; }
        .form-container {
            background-color: white;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .form-group { margin-bottom: 15px; }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        input[type="text"], input[type="password"], textarea {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
        }
        textarea { height: 100px; }
        button {
            background-color: #4CAF50;
            color: white;
            padding: 10px 15px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            margin-right: 10px;
        }
        button:hover { background-color: #45a049; }
        .btn-modifier {
            background-color: #FF9800;
        }
        .btn-modifier:hover { background-color: #F57C00; }
        .btn-supprimer {
            background-color: #f44336;
        }
        .btn-supprimer:hover { background-color: #d32f2f; }
        .btn-connexion {
            background-color: #2196F3;
        }
        .btn-connexion:hover { background-color: #1976D2; }
        .btn-deconnexion {
            background-color: #f44336;
        }
        .btn-deconnexion:hover { background-color: #d32f2f; }
        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #0066cc;
            text-decoration: none;
            padding: 8px 15px;
            background-color: white;
            border-radius: 4px;
        }
        .back-link:hover {
            text-decoration: underline;
            background-color: #f0f0f0;
        }
        .question-details {
            background-color: white;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .reponse-item {
            background-color: white;
            padding: 15px;
            border-radius: 5px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            margin-bottom: 15px;
            border-left: 4px solid #4CAF50;
        }
        .success-message {
            background-color: #dff0d8;
            color: #3c763d;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 15px;
            border: 1px solid #d6e9c6;
        }
        .error-message {
            background-color: #f2dede;
            color: #a94442;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 15px;
            border: 1px solid #ebccd1;
        }
        .user-info {
            background-color: #e7f3ff;
            padding: 10px 15px;
            border-radius: 5px;
        }
        .visitor-info {
            background-color: #fff3cd;
            padding: 10px 15px;
            border-radius: 5px;
        }
        .login-tabs {
            display: flex;
            margin-bottom: 20px;
            border-bottom: 2px solid #ddd;
        }
        .tab {
            padding: 10px 20px;
            cursor: pointer;
            background-color: #f2f2f2;
            border: 1px solid #ddd;
            border-bottom: none;
            margin-right: 5px;
            border-radius: 5px 5px 0 0;
        }
        .tab.active {
            background-color: white;
            border-bottom: 2px solid white;
            font-weight: bold;
        }
        .tab-content {
            display: none;
        }
        .tab-content.active {
            display: block;
        }
        .login-prompt {
            text-align: center;
            padding: 30px;
            background-color: white;
            border-radius: 5px;
            margin: 20px 0;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>💬 Forum de Discussion</h1>
        <div class="<?= isset($_SESSION['user_id']) ? 'user-info' : 'visitor-info' ?>">
            <?php if (isset($_SESSION['user_id'])): ?>
                👤 Connecté en tant que : <strong><?= htmlspecialchars($_SESSION['login']) ?></strong>
                <a href="?deconnexion=1" class="btn-deconnexion" style="margin-left: 15px; padding: 5px 10px; font-size: 12px;">🚪 Déconnexion</a>
            <?php else: ?>
                👤 Visiteur
            <?php endif; ?>
        </div>
    </div>
    
    <?php if (!empty($success)): ?>
        <div class="success-message"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    
    <?php if (!empty($erreur)): ?>
        <div class="error-message"><?= htmlspecialchars($erreur) ?></div>
    <?php endif; ?>
    
    <?php if (!isset($_SESSION['user_id'])): ?>
        <!-- Formulaire de connexion/inscription -->
        <div class="form-container">
            <div class="login-tabs">
                <div class="tab active" onclick="showTab('connexion')">Connexion</div>
                <div class="tab" onclick="showTab('inscription')">Inscription</div>
            </div>
            
            <div id="connexion" class="tab-content active">
                <h2>🔐 Connexion</h2>
                <form method="post">
                    <div class="form-group">
                        <label for="login_connexion">Nom d'utilisateur:</label>
                        <input type="text" id="login_connexion" name="login_connexion" required>
                    </div>
                    <div class="form-group">
                        <label for="password_connexion">Mot de passe:</label>
                        <input type="password" id="password_connexion" name="password_connexion" required>
                    </div>
                    <button type="submit" name="connexion" class="btn-connexion">Se connecter</button>
                </form>
            </div>
            
            <div id="inscription" class="tab-content">
                <h2>📝 Inscription</h2>
                <form method="post">
                    <div class="form-group">
                        <label for="login_inscription">Nom d'utilisateur:</label>
                        <input type="text" id="login_inscription" name="login_inscription" required>
                    </div>
                    <div class="form-group">
                        <label for="password_inscription">Mot de passe:</label>
                        <input type="password" id="password_inscription" name="password_inscription" required>
                    </div>
                    <button type="submit" name="inscription">S'inscrire</button>
                </form>
            </div>
        </div>
        
        <script>
        function showTab(tabName) {
            document.querySelectorAll('.tab-content').forEach(el => el.classList.remove('active'));
            document.querySelectorAll('.tab').forEach(el => el.classList.remove('active'));
            document.getElementById(tabName).classList.add('active');
            event.target.classList.add('active');
        }
        </script>
    <?php endif; ?>
    
    <?php if ($question_id == 0): ?>
        <!-- Liste des questions -->
        <h2>📋 Liste des questions</h2>
        
        <?php if (isset($_SESSION['user_id'])): ?>
            <!-- Formulaire pour ajouter une question -->
            <div class="form-container">
                <h2>➕ Poser une nouvelle question</h2>
                <form method="post">
                    <div class="form-group">
                        <label for="titre">📌 Titre:</label>
                        <input type="text" id="titre" name="titre" required>
                    </div>
                    <div class="form-group">
                        <label for="contenu">📝 Contenu:</label>
                        <textarea id="contenu" name="contenu" required></textarea>
                    </div>
                    <button type="submit" name="ajouter_question">Publier</button>
                </form>
            </div>
        <?php endif; ?>
        
        <?php
        try {
            $sql = "
                SELECT 
                    q.q_id,
                    q.q_titre,
                    u.login AS user_login,
                    q.q_date_ajout,
                    COUNT(DISTINCT r.r_id) AS nb_reponses,
                    MAX(r.r_date_ajout) AS derniere_reponse_date
                FROM question q
                JOIN utilisateur2 u ON q.user_id = u.user_id
                LEFT JOIN reponse r ON q.q_id = r.r_fk_question_id
                GROUP BY q.q_id, q.q_titre, u.login, q.q_date_ajout
                ORDER BY COALESCE(MAX(r.r_date_ajout), q.q_date_ajout) DESC
            ";
            
            $questions = $pdo->query($sql)->fetchAll();
            
            if (count($questions) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Titre</th>
                            <th>Auteur</th>
                            <th>Réponses</th>
                            <th>Date</th>
                            <th>Dernière réponse</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($questions as $row): ?>
                        <tr>
                            <td>
                                <a class="question-link" href="?question_id=<?= $row['q_id'] ?>">
                                    <?= htmlspecialchars($row['q_titre']) ?>
                                </a>
                            </td>
                            <td><?= htmlspecialchars($row['user_login']) ?></td>
                            <td style="text-align: center;">
                                <span style="background-color: #4CAF50; color: white; padding: 2px 8px; border-radius: 12px;">
                                    <?= $row['nb_reponses'] ?>
                                </span>
                            </td>
                            <td><?= htmlspecialchars($row['q_date_ajout']) ?></td>
                            <td><?= $row['derniere_reponse_date'] ? htmlspecialchars($row['derniere_reponse_date']) : 'Aucune réponse' ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>Aucune question pour le moment.</p>
            <?php endif;
            
        } catch(Exception $e) {
            echo "<div class='error-message'>Erreur: " . $e->getMessage() . "</div>";
        }
        ?>
        
    <?php else: ?>
        <!-- Détails d'une question -->
        <?php
        try {
            // Récupérer la question
            $stmt = $pdo->prepare("
                SELECT q.*, u.login 
                FROM question q
                JOIN utilisateur2 u ON q.user_id = u.user_id
                WHERE q.q_id = ?
            ");
            $stmt->execute([$question_id]);
            $question = $stmt->fetch();
            
            if (!$question) {
                echo "<div class='error-message'>Question non trouvée</div>";
                echo "<a href='?' class='back-link'>Retour</a>";
                exit();
            }
        } catch(Exception $e) {
            echo "<div class='error-message'>Erreur: " . $e->getMessage() . "</div>";
            exit();
        }
        ?>
        
        <a href="?" class="back-link">← Retour à la liste</a>
        
        <!-- Affichage de la question -->
        <div class="question-details">
            <h2><?= htmlspecialchars($question['q_titre']) ?></h2>
            <p><?= nl2br(htmlspecialchars($question['q_contenu'])) ?></p>
            <p><small>Par <?= htmlspecialchars($question['login']) ?> le <?= htmlspecialchars($question['q_date_ajout']) ?></small></p>
        </div>
        
        <!-- Formulaire de réponse (si connecté) -->
        <?php if (isset($_SESSION['user_id'])): ?>
            <div class="form-container">
                <h2>💬 Votre réponse</h2>
                <form method="post">
                    <div class="form-group">
                        <textarea name="contenu_reponse" required placeholder="Écrivez votre réponse..."></textarea>
                    </div>
                    <button type="submit" name="ajouter_reponse">Publier la réponse</button>
                </form>
            </div>
            
            <?php
            // Traitement de l'ajout de réponse
            if (isset($_POST['ajouter_reponse'])) {
                $contenu = trim($_POST['contenu_reponse'] ?? '');
                
                if (!empty($contenu)) {
                    try {
                        $stmt = $pdo->query("SELECT COALESCE(MAX(r_id), 0) + 1 as next_id FROM reponse");
                        $new_r_id = $stmt->fetch()['next_id'];
                        
                        $stmt = $pdo->prepare("
                            INSERT INTO reponse (r_id, r_contenu, r_date_ajout, r_fk_question_id, user_id) 
                            VALUES (?, ?, NOW(), ?, ?)
                        ");
                        $stmt->execute([$new_r_id, $contenu, $question_id, $_SESSION['user_id']]);
                        
                        $_SESSION['success'] = "Réponse ajoutée !";
                        header("Location: ?question_id=" . $question_id);
                        exit();
                    } catch(PDOException $e) {
                        echo "<div class='error-message'>Erreur: " . $e->getMessage() . "</div>";
                    }
                }
            }
            ?>
        <?php else: ?>
            <div class="login-prompt">
                <p>Connectez-vous pour répondre à cette question.</p>
            </div>
        <?php endif; ?>
        
        <!-- Liste des réponses -->
        <h2>🗨️ Réponses</h2>
        
        <?php
        try {
            $stmt = $pdo->prepare("
                SELECT r.*, u.login 
                FROM reponse r
                JOIN utilisateur2 u ON r.user_id = u.user_id
                WHERE r.r_fk_question_id = ?
                ORDER BY r.r_date_ajout ASC
            ");
            $stmt->execute([$question_id]);
            $reponses = $stmt->fetchAll();
            
            if (count($reponses) > 0) {
                foreach ($reponses as $index => $reponse) {
                    echo "<div class='reponse-item'>";
                    echo "<h3>Réponse n°" . ($index + 1) . "</h3>";
                    echo "<p>" . nl2br(htmlspecialchars($reponse['r_contenu'])) . "</p>";
                    echo "<p><small>Par " . htmlspecialchars($reponse['login']) . " le " . htmlspecialchars($reponse['r_date_ajout']) . "</small></p>";
                    echo "</div>";
                }
            } else {
                echo "<p>Aucune réponse pour cette question.</p>";
            }
        } catch(Exception $e) {
            echo "<div class='error-message'>Erreur: " . $e->getMessage() . "</div>";
        }
        ?>
        
    <?php endif; ?>
</body>
</html>