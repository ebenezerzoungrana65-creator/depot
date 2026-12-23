<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/config.php';

if (empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$pdo = app_pdo();
$stmt = $pdo->prepare('SELECT role FROM users WHERE id = ?');
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();
if (!$user || $user['role'] !== 'admin') {
    http_response_code(403);
    echo '<h1>Accès refusé</h1>';
    exit;
}

$counts = [
    'users' => (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
    'links' => (int)$pdo->query('SELECT COUNT(*) FROM invitations WHERE status = "accepted"')->fetchColumn(),
    'games' => (int)$pdo->query('SELECT COUNT(*) FROM game_sessions')->fetchColumn()
        + (int)$pdo->query('SELECT COUNT(*) FROM game_rooms')->fetchColumn(),
];
$users = $pdo->query('SELECT id, name, email, role, partner_id, created_at FROM users ORDER BY created_at DESC')->fetchAll();
$gameStats = $pdo->query('SELECT category, COUNT(*) AS total FROM game_sessions GROUP BY category')->fetchAll();
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Administration - PlayTogether</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="admin-body">
    <main class="admin-shell">
        <header class="admin-header">
            <a class="brand brand-small" href="index.php"><span class="brand-mark">P</span><span>PlayTogether</span></a>
            <a class="secondary-button" href="index.php">Retour à l'app</a>
        </header>
        <section class="admin-content">
            <div class="form-heading"><span>Vue générale</span><h2>Administration</h2></div>
            <div class="stats-grid">
                <article><span>Utilisateurs</span><strong><?= $counts['users'] ?></strong></article>
                <article><span>Liens créés</span><strong><?= $counts['links'] ?></strong></article>
                <article><span>Tirages et salons</span><strong><?= $counts['games'] ?></strong></article>
            </div>
            <div class="admin-table-wrap">
                <table>
                    <thead><tr><th>Nom</th><th>E-mail</th><th>Rôle</th><th>Partenaire</th><th>Inscription</th></tr></thead>
                    <tbody>
                    <?php foreach ($users as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['name']) ?></td>
                            <td><?= htmlspecialchars($row['email']) ?></td>
                            <td><span class="role-badge"><?= htmlspecialchars($row['role']) ?></span></td>
                            <td><?= $row['partner_id'] ?: '—' ?></td>
                            <td><?= htmlspecialchars(substr((string)$row['created_at'], 0, 10)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</body>
</html>
