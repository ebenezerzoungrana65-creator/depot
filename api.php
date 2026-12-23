<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/config.php';

$pdo = app_pdo();
$action = $_GET['action'] ?? '';

function current_user(PDO $pdo): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    $stmt = $pdo->prepare('SELECT id, name, email, role, avatar_color, invite_code, partner_id FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    return $user ?: null;
}

function partner_for(PDO $pdo, array $user): ?array
{
    if (!$user['partner_id']) {
        return null;
    }
    $stmt = $pdo->prepare('SELECT id, name, avatar_color FROM users WHERE id = ?');
    $stmt->execute([$user['partner_id']]);
    return $stmt->fetch() ?: null;
}

function game_cards(): array
{
    return [
        'truth' => [
            'amour' => ['Quelle a été ta première impression de moi ?', 'Quel souvenir romantique veux-tu vivre avec moi ?', 'Quel geste te fait te sentir aimé(e) ?', 'Quelle petite attention te touche toujours ?', 'Quel est ton plus beau souvenir de nous ?', 'Quelle chanson te fait penser à moi ?', 'Quelle qualité chez moi admires-tu le plus ?', 'Quel serait notre rendez-vous idéal ?', 'Qu’aimerais-tu apprendre à faire ensemble ?', 'Quelle habitude à deux te rend heureux(se) ?', 'Quel endroit aimerais-tu découvrir avec moi ?', 'Quel rêve aimerais-tu qu’on réalise ensemble ?'],
            'amitié' => ['Quelle est notre meilleure aventure ?', 'Quel défaut chez moi te fait rire ?', 'Qu’est-ce que tu admires chez moi ?', 'Quel souvenir de nous te fait sourire ?', 'Quelle activité devrions-nous faire plus souvent ?', 'Quel surnom me donnerais-tu ?', 'Quelle chanson représente notre amitié ?', 'Quelle est ta première impression de moi ?', 'Quelle qualité fait de moi un(e) bon(ne) ami(e) ?', 'Quel voyage devrions-nous organiser ?', 'Quelle est la chose la plus spontanée qu’on ait faite ?', 'Que voudrais-tu essayer avec notre groupe ?'],
            'fun' => ['Quel est ton talent le plus inattendu ?', 'Quelle chanson décrit ton humeur ?', 'Si tu pouvais avoir un superpouvoir, lequel ?', 'Quel personnage de film te ressemble ?', 'Quelle est ta recherche Internet la plus drôle ?', 'Quel plat pourrais-tu manger toute ta vie ?', 'Quelle mode passée regrettes-tu ?', 'Quel est ton meilleur fou rire ?', 'Quelle célébrité inviterais-tu à dîner ?', 'Quel serait ton nom de scène ?', 'Quelle est ta plus drôle petite honte ?', 'Si tu gagnais un voyage demain, où irais-tu ?'],
            'souvenirs' => ['Quel souvenir d’enfance te rend heureux(se) ?', 'Quel était ton jeu préféré quand tu étais petit(e) ?', 'Qui t’a donné le meilleur conseil ?', 'Quel moment aimerais-tu revivre une fois ?', 'Quelle fête t’a laissé un souvenir spécial ?', 'Quel était ton rêve quand tu étais enfant ?', 'Quelle odeur te rappelle un beau souvenir ?', 'Quel professeur t’a marqué(e) ?', 'Quel est le cadeau le plus mémorable que tu aies reçu ?', 'Quelle aventure t’a appris quelque chose ?', 'Quelle photo aimerais-tu retrouver ?', 'Quel souvenir te fait rire à chaque fois ?'],
        ],
        'dare' => [
            'amour' => ['Fais-moi un compliment sincère.', 'Donne-moi un surnom doux.', 'Mime notre premier rendez-vous.', 'Dis-moi trois choses que tu apprécies chez moi.', 'Choisis une chanson et dédie-la-moi.', 'Rejoue notre rencontre en version cinéma.', 'Fais-moi rire en moins de 20 secondes.', 'Propose un rendez-vous surprise à petit budget.', 'Décris notre duo en trois emojis.', 'Raconte notre meilleur souvenir comme une bande-annonce.', 'Fais une déclaration avec des mots qui commencent par A.', 'Planifie notre prochaine activité en 30 secondes.'],
            'amitié' => ['Fais une pose drôle pour une photo.', 'Imite un ami pendant 10 secondes.', 'Chante le refrain de ton choix.', 'Raconte une anecdote amusante.', 'Invente un surnom pour le groupe.', 'Fais deviner un film en mime.', 'Dis un compliment à chaque personne.', 'Lance un défi de pierre-feuille-ciseaux.', 'Présente ton ami comme une star.', 'Fais une poignée de main inventée.', 'Dessine un portrait les yeux fermés.', 'Fais rire le groupe sans parler.'],
            'fun' => ['Fais 10 secondes de danse libre.', 'Mime un animal sans parler.', 'Parle avec une voix de robot pendant un tour.', 'Fais une grimace mémorable.', 'Invente une histoire avec trois mots choisis.', 'Fais un défilé de mode avec ce que tu portes.', 'Chante une phrase comme à l’opéra.', 'Fais une imitation de présentateur météo.', 'Invente un slogan pour la pièce où tu es.', 'Tiens une pose de statue pendant 15 secondes.', 'Fais deviner un métier en mime.', 'Raconte ta journée comme un commentateur sportif.'],
            'souvenirs' => ['Mime ton jeu préféré d’enfant.', 'Raconte une bêtise d’enfance en 20 secondes.', 'Rejoue une scène de ton dessin animé préféré.', 'Montre ta meilleure danse de fête.', 'Dessine un souvenir sans lever le crayon.', 'Chante une chanson que tu connaissais petit(e).', 'Fais deviner ton premier métier rêvé.', 'Raconte une vieille photo comme une histoire.', 'Imite une expression que tu disais souvent.', 'Fais une pose de photo de classe.', 'Rejoue ton premier jour d’école en mime.', 'Invente une publicité pour ton jouet préféré.'],
        ],
    ];
}

function room_membership(PDO $pdo, int $roomId, int $userId): bool
{
    $stmt = $pdo->prepare('SELECT 1 FROM room_players WHERE room_id = ? AND user_id = ?');
    $stmt->execute([$roomId, $userId]);
    return (bool)$stmt->fetchColumn();
}

if ($action === 'register') {
    $input = json_decode(file_get_contents('php://input'), true) ?: [];
    $name = trim((string)($input['name'] ?? ''));
    $email = strtolower(trim((string)($input['email'] ?? '')));
    $password = (string)($input['password'] ?? '');
    if (strlen($name) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
        json_response(['error' => 'Nom, e-mail valide et mot de passe de 6 caractères requis.'], 422);
    }
    $colors = ['#ec4899', '#8b5cf6', '#f97316', '#14b8a6', '#3b82f6'];
    $code = strtoupper(bin2hex(random_bytes(4)));
    try {
        $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash, avatar_color, invite_code) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $colors[array_rand($colors)], $code]);
        $_SESSION['user_id'] = (int)$pdo->lastInsertId();
        json_response(['ok' => true]);
    } catch (PDOException $e) {
        json_response(['error' => 'Cet e-mail est déjà utilisé.'], 409);
    }
}

if ($action === 'login') {
    $input = json_decode(file_get_contents('php://input'), true) ?: [];
    $email = strtolower(trim((string)($input['email'] ?? '')));
    $password = (string)($input['password'] ?? '');
    $stmt = $pdo->prepare('SELECT id, password_hash FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if (!$user || !password_verify($password, $user['password_hash'])) {
        json_response(['error' => 'E-mail ou mot de passe incorrect.'], 401);
    }
    $_SESSION['user_id'] = (int)$user['id'];
    json_response(['ok' => true]);
}

if ($action === 'logout') {
    session_destroy();
    json_response(['ok' => true]);
}

if ($action === 'me') {
    $user = current_user($pdo);
    if (!$user) {
        json_response(['authenticated' => false]);
    }
    $partner = partner_for($pdo, $user);
    json_response(['authenticated' => true, 'user' => $user, 'partner' => $partner]);
}

if ($action === 'create-invite') {
    $input = json_decode(file_get_contents('php://input'), true) ?: [];
    $user = current_user($pdo);
    if (!$user) {
        json_response(['error' => 'Connexion requise'], 401);
    }
    if ($user['partner_id']) {
        json_response(['error' => 'Vous êtes déjà lié à un partenaire.'], 409);
    }
    $email = strtolower(trim((string)($input['email'] ?? '')));
    $targetId = null;
    if ($email !== '') {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            json_response(['error' => 'Saisissez une adresse e-mail valide.'], 422);
        }
        $targetStmt = $pdo->prepare('SELECT id, name, partner_id FROM users WHERE email = ?');
        $targetStmt->execute([$email]);
        $target = $targetStmt->fetch();
        if (!$target) {
            json_response(['error' => 'Aucun compte ne correspond à cette adresse.'], 404);
        }
        if ((int)$target['id'] === (int)$user['id']) {
            json_response(['error' => 'Vous ne pouvez pas vous inviter vous-même.'], 422);
        }
        if ($target['partner_id']) {
            json_response(['error' => 'Cette personne est déjà liée à un partenaire.'], 409);
        }
        $pending = $pdo->prepare('SELECT id FROM invitations WHERE sender_id = ? AND target_id = ? AND status = ?');
        $pending->execute([$user['id'], $target['id'], 'pending']);
        if ($pending->fetch()) {
            json_response(['error' => 'Une invitation est déjà en attente pour cette personne.'], 409);
        }
        $targetId = (int)$target['id'];
    }
    $code = strtoupper(substr(bin2hex(random_bytes(5)), 0, 10));
    $stmt = $pdo->prepare('INSERT INTO invitations (code, sender_id, target_id) VALUES (?, ?, ?)');
    $stmt->execute([$code, $user['id'], $targetId]);
    json_response(['code' => $code, 'target' => $target['name'] ?? null]);
}

if ($action === 'incoming-invites') {
    $user = current_user($pdo);
    if (!$user) {
        json_response(['error' => 'Connexion requise'], 401);
    }
    $stmt = $pdo->prepare(
        'SELECT i.id, i.code, i.room_id, i.created_at, u.name AS sender_name, u.avatar_color,
                r.category, r.game_type
         FROM invitations i JOIN users u ON u.id = i.sender_id
         LEFT JOIN game_rooms r ON r.id = i.room_id
         WHERE i.target_id = ? AND i.status = ? ORDER BY i.created_at DESC'
    );
    $stmt->execute([$user['id'], 'pending']);
    json_response(['invitations' => $stmt->fetchAll()]);
}

if ($action === 'respond-invite') {
    $input = json_decode(file_get_contents('php://input'), true) ?: [];
    $inviteId = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT);
    $decision = (string)($input['decision'] ?? '');
    $user = current_user($pdo);
    if (!$user) {
        json_response(['error' => 'Connexion requise'], 401);
    }
    if (!$inviteId || !in_array($decision, ['accept', 'decline'], true)) {
        json_response(['error' => 'Cette réponse à l’invitation est invalide.'], 422);
    }

    $pdo->beginTransaction();
    $stmt = $pdo->prepare('SELECT id, sender_id, room_id FROM invitations WHERE id = ? AND target_id = ? AND status = ? FOR UPDATE');
    $stmt->execute([$inviteId, $user['id'], 'pending']);
    $invite = $stmt->fetch();
    if (!$invite) {
        $pdo->rollBack();
        json_response(['error' => 'Cette invitation n’est plus disponible.'], 404);
    }
    if ($decision === 'decline') {
        $update = $pdo->prepare('UPDATE invitations SET status = ? WHERE id = ?');
        $update->execute(['declined', $inviteId]);
        $pdo->commit();
        json_response(['ok' => true, 'accepted' => false]);
    }
    if ($invite['room_id'] !== null) {
        $join = $pdo->prepare('INSERT IGNORE INTO room_players (room_id, user_id) VALUES (?, ?)');
        $join->execute([$invite['room_id'], $user['id']]);
        $complete = $pdo->prepare('UPDATE invitations SET status = ?, receiver_id = ? WHERE id = ?');
        $complete->execute(['accepted', $user['id'], $inviteId]);
        $pdo->commit();
        json_response(['ok' => true, 'accepted' => true, 'room_id' => (int)$invite['room_id']]);
    }
    if ($user['partner_id']) {
        $pdo->rollBack();
        json_response(['error' => 'Vous êtes déjà lié(e) à un partenaire.'], 409);
    }
    $senderId = (int)$invite['sender_id'];
    $locked = $pdo->prepare('SELECT id, partner_id FROM users WHERE id IN (?, ?) ORDER BY id FOR UPDATE');
    $locked->execute([$senderId, $user['id']]);
    $accounts = $locked->fetchAll();
    if (count($accounts) !== 2 || $accounts[0]['partner_id'] !== null || $accounts[1]['partner_id'] !== null) {
        $pdo->rollBack();
        json_response(['error' => 'Un des comptes est déjà lié à un partenaire.'], 409);
    }
    $link = $pdo->prepare('UPDATE users SET partner_id = ? WHERE id = ? AND partner_id IS NULL');
    $link->execute([$user['id'], $senderId]);
    $link->execute([$senderId, $user['id']]);
    if ($link->rowCount() !== 1) {
        $pdo->rollBack();
        json_response(['error' => 'Impossible de confirmer ce lien.'], 409);
    }
    $complete = $pdo->prepare('UPDATE invitations SET status = ?, receiver_id = ? WHERE id = ?');
    $complete->execute(['accepted', $user['id'], $inviteId]);
    $pdo->commit();
    json_response(['ok' => true, 'accepted' => true]);
}

if ($action === 'accept-invite') {
    $input = json_decode(file_get_contents('php://input'), true) ?: [];
    $code = strtoupper(trim((string)($input['code'] ?? '')));
    $user = current_user($pdo);
    if (!$user) {
        json_response(['error' => 'Connexion requise'], 401);
    }
    if ($user['partner_id']) {
        json_response(['error' => 'Vous êtes déjà lié à un partenaire.'], 409);
    }
    $stmt = $pdo->prepare('SELECT * FROM invitations WHERE code = ? AND status = ? AND room_id IS NULL AND (target_id IS NULL OR target_id = ?)');
    $stmt->execute([$code, 'pending', $user['id']]);
    $invite = $stmt->fetch();
    if (!$invite) {
        json_response(['error' => 'Code invalide ou déjà utilisé.'], 404);
    }
    if ((int)$invite['sender_id'] === (int)$user['id']) {
        json_response(['error' => 'Vous ne pouvez pas utiliser votre propre code.'], 422);
    }

    $pdo->beginTransaction();
    $senderId = (int)$invite['sender_id'];
    $receiverId = (int)$user['id'];
    $lockUsers = $pdo->prepare('SELECT id, partner_id FROM users WHERE id IN (?, ?) ORDER BY id FOR UPDATE');
    $lockUsers->execute([$senderId, $receiverId]);
    $accounts = $lockUsers->fetchAll();
    if (count($accounts) !== 2 || $accounts[0]['partner_id'] !== null || $accounts[1]['partner_id'] !== null) {
        $pdo->rollBack();
        json_response(['error' => 'Un des comptes est déjà lié à un partenaire.'], 409);
    }
    $link = $pdo->prepare('UPDATE users SET partner_id = ? WHERE id = ?');
    $link->execute([$receiverId, $senderId]);
    $link->execute([$senderId, $receiverId]);
    $complete = $pdo->prepare('UPDATE invitations SET status = ?, receiver_id = ? WHERE id = ?');
    $complete->execute(['accepted', $receiverId, $invite['id']]);
    $pdo->commit();
    json_response(['ok' => true]);
}

if ($action === 'draw') {
    $input = json_decode(file_get_contents('php://input'), true) ?: [];
    $category = (string)($input['category'] ?? 'amour');
    $type = (string)($input['type'] ?? 'truth');
    $user = current_user($pdo);
    if (!$user) {
        json_response(['error' => 'Connexion requise'], 401);
    }

    $cards = game_cards();
    if (!isset($cards[$type], $cards[$type][$category])) {
        json_response(['error' => 'Choisissez une ambiance et un type de carte valides.'], 422);
    }
    $choices = $cards[$type][$category];
    $content = $choices[array_rand($choices)];
    $partner = partner_for($pdo, $user);
    $roomName = $partner['name'] ?? $user['name'];
    $stmt = $pdo->prepare('INSERT INTO game_sessions (room_name, category, game_type, player_ids, content) VALUES (?, ?, ?, ?, ?)');
    $playerIds = (string)$user['id'];
    if ($user['partner_id']) {
        $playerIds .= ',' . (string)$user['partner_id'];
    }
    $stmt->execute([$roomName, $category, $type, $playerIds, $content]);
    json_response(['content' => $content]);
}

if ($action === 'create-room') {
    $input = json_decode(file_get_contents('php://input'), true) ?: [];
    $user = current_user($pdo);
    if (!$user) {
        json_response(['error' => 'Connexion requise'], 401);
    }
    $category = (string)($input['category'] ?? '');
    $type = (string)($input['type'] ?? '');
    $cards = game_cards();
    if (!isset($cards[$type][$category])) {
        json_response(['error' => 'Choisissez une ambiance et un type de carte valides.'], 422);
    }
    $code = strtoupper(substr(bin2hex(random_bytes(5)), 0, 10));
    $content = $cards[$type][$category][array_rand($cards[$type][$category])];
    $pdo->beginTransaction();
    $create = $pdo->prepare('INSERT INTO game_rooms (code, owner_id, category, game_type, content) VALUES (?, ?, ?, ?, ?)');
    $create->execute([$code, $user['id'], $category, $type, $content]);
    $roomId = (int)$pdo->lastInsertId();
    $join = $pdo->prepare('INSERT INTO room_players (room_id, user_id) VALUES (?, ?)');
    $join->execute([$roomId, $user['id']]);
    $pdo->commit();
    json_response(['room_id' => $roomId, 'code' => $code]);
}

if ($action === 'next-room-challenge') {
    $input = json_decode(file_get_contents('php://input'), true) ?: [];
    $user = current_user($pdo);
    if (!$user) {
        json_response(['error' => 'Connexion requise'], 401);
    }
    $roomId = filter_var($input['room_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$roomId || !room_membership($pdo, (int)$roomId, (int)$user['id'])) {
        json_response(['error' => 'Vous ne participez pas à ce salon.'], 403);
    }
    $roomQuery = $pdo->prepare('SELECT category, game_type FROM game_rooms WHERE id = ?');
    $roomQuery->execute([$roomId]);
    $room = $roomQuery->fetch();
    if (!$room) {
        json_response(['error' => 'Ce salon n’existe plus.'], 404);
    }
    $choices = game_cards()[$room['game_type']][$room['category']] ?? [];
    if (!$choices) {
        json_response(['error' => 'Le jeu actuel ne contient aucune carte.'], 409);
    }
    $content = $choices[array_rand($choices)];
    $update = $pdo->prepare('UPDATE game_rooms SET content = ?, round_number = round_number + 1 WHERE id = ?');
    $update->execute([$content, $roomId]);
    json_response(['ok' => true]);
}

if ($action === 'change-room-game') {
    $input = json_decode(file_get_contents('php://input'), true) ?: [];
    $user = current_user($pdo);
    if (!$user) {
        json_response(['error' => 'Connexion requise'], 401);
    }
    $roomId = filter_var($input['room_id'] ?? null, FILTER_VALIDATE_INT);
    $category = (string)($input['category'] ?? '');
    $type = (string)($input['type'] ?? '');
    $cards = game_cards();
    if (!$roomId || !isset($cards[$type][$category])) {
        json_response(['error' => 'Choisissez une ambiance et un type de carte valides.'], 422);
    }
    if (!room_membership($pdo, (int)$roomId, (int)$user['id'])) {
        json_response(['error' => 'Vous ne participez pas à ce salon.'], 403);
    }
    $choices = $cards[$type][$category];
    $content = $choices[array_rand($choices)];
    $update = $pdo->prepare('UPDATE game_rooms SET category = ?, game_type = ?, content = ?, round_number = round_number + 1 WHERE id = ?');
    $update->execute([$category, $type, $content, $roomId]);
    json_response(['ok' => true]);
}

if ($action === 'invite-player') {
    $input = json_decode(file_get_contents('php://input'), true) ?: [];
    $user = current_user($pdo);
    if (!$user) {
        json_response(['error' => 'Connexion requise'], 401);
    }
    $roomId = filter_var($input['room_id'] ?? null, FILTER_VALIDATE_INT);
    $email = strtolower(trim((string)($input['email'] ?? '')));
    if (!$roomId || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        json_response(['error' => 'Choisissez un salon et une adresse e-mail valide.'], 422);
    }
    if (!room_membership($pdo, (int)$roomId, (int)$user['id'])) {
        json_response(['error' => 'Vous ne participez pas à ce salon.'], 403);
    }
    $targetQuery = $pdo->prepare('SELECT id, name FROM users WHERE email = ?');
    $targetQuery->execute([$email]);
    $target = $targetQuery->fetch();
    if (!$target) {
        json_response(['error' => 'Aucun compte ne correspond à cette adresse.'], 404);
    }
    if ((int)$target['id'] === (int)$user['id']) {
        json_response(['error' => 'Vous êtes déjà dans ce salon.'], 422);
    }
    if (room_membership($pdo, (int)$roomId, (int)$target['id'])) {
        json_response(['error' => 'Cette personne participe déjà au salon.'], 409);
    }
    $pending = $pdo->prepare('SELECT id FROM invitations WHERE room_id = ? AND target_id = ? AND status = ?');
    $pending->execute([$roomId, $target['id'], 'pending']);
    if ($pending->fetch()) {
        json_response(['error' => 'Une invitation est déjà en attente pour cette personne.'], 409);
    }
    $roomQuery = $pdo->prepare('SELECT code FROM game_rooms WHERE id = ?');
    $roomQuery->execute([$roomId]);
    $room = $roomQuery->fetch();
    if (!$room) {
        json_response(['error' => 'Ce salon n’existe plus.'], 404);
    }
    $insert = $pdo->prepare('INSERT INTO invitations (code, sender_id, target_id, room_id) VALUES (?, ?, ?, ?)');
    $insert->execute([$room['code'], $user['id'], $target['id'], $roomId]);
    json_response(['ok' => true, 'target' => $target['name']]);
}

if ($action === 'join-room') {
    $input = json_decode(file_get_contents('php://input'), true) ?: [];
    $code = strtoupper(trim((string)($input['code'] ?? '')));
    $user = current_user($pdo);
    if (!$user) {
        json_response(['error' => 'Connexion requise'], 401);
    }
    $stmt = $pdo->prepare('SELECT id FROM game_rooms WHERE code = ?');
    $stmt->execute([$code]);
    $roomId = $stmt->fetchColumn();
    if (!$roomId) {
        json_response(['error' => 'Code de salon invalide.'], 404);
    }
    $join = $pdo->prepare('INSERT IGNORE INTO room_players (room_id, user_id) VALUES (?, ?)');
    $join->execute([$roomId, $user['id']]);
    json_response(['room_id' => (int)$roomId]);
}

if ($action === 'get-room') {
    $user = current_user($pdo);
    if (!$user) {
        json_response(['error' => 'Connexion requise'], 401);
    }
    $roomId = filter_var($_GET['room_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$roomId || !room_membership($pdo, (int)$roomId, (int)$user['id'])) {
        json_response(['error' => 'Ce salon n’est pas accessible depuis votre compte.'], 403);
    }
    $roomQuery = $pdo->prepare('SELECT id, code, category, game_type, content, round_number, created_at FROM game_rooms WHERE id = ?');
    $roomQuery->execute([$roomId]);
    $room = $roomQuery->fetch();
    if (!$room) {
        json_response(['error' => 'Ce salon n’existe plus.'], 404);
    }
    $playersQuery = $pdo->prepare(
        'SELECT u.id, u.name, u.avatar_color
         FROM room_players rp JOIN users u ON u.id = rp.user_id
         WHERE rp.room_id = ? ORDER BY rp.joined_at'
    );
    $playersQuery->execute([$roomId]);
    $responsesQuery = $pdo->prepare(
        'SELECT gr.id, gr.user_id, gr.round_number, gr.response_text, gr.mime_type,
                (gr.voice_data IS NOT NULL) AS has_voice, gr.created_at, gr.updated_at, u.name, u.avatar_color
         FROM game_responses gr JOIN users u ON u.id = gr.user_id
         WHERE gr.room_id = ? ORDER BY gr.created_at, gr.id'
    );
    $responsesQuery->execute([$roomId]);
    json_response(['room' => $room, 'players' => $playersQuery->fetchAll(), 'responses' => $responsesQuery->fetchAll()]);
}

if ($action === 'send-response') {
    $input = json_decode(file_get_contents('php://input'), true) ?: [];
    $user = current_user($pdo);
    if (!$user) {
        json_response(['error' => 'Connexion requise'], 401);
    }
    $roomId = filter_var($input['room_id'] ?? null, FILTER_VALIDATE_INT);
    $message = trim((string)($input['message'] ?? ''));
    if (!$roomId || $message === '' || strlen($message) > 4000) {
        json_response(['error' => 'Écrivez une réponse de 1 à 4000 caractères.'], 422);
    }
    if (!room_membership($pdo, (int)$roomId, (int)$user['id'])) {
        json_response(['error' => 'Vous ne participez pas à ce salon.'], 403);
    }
    $stmt = $pdo->prepare(
        'INSERT INTO game_responses (room_id, user_id, round_number, response_text)
         SELECT id, ?, round_number, ? FROM game_rooms WHERE id = ?'
    );
    $stmt->execute([$user['id'], $message, $roomId]);
    json_response(['ok' => true]);
}

if ($action === 'update-response') {
    $input = json_decode(file_get_contents('php://input'), true) ?: [];
    $user = current_user($pdo);
    if (!$user) {
        json_response(['error' => 'Connexion requise'], 401);
    }
    $roomId = filter_var($input['room_id'] ?? null, FILTER_VALIDATE_INT);
    $responseId = filter_var($input['response_id'] ?? null, FILTER_VALIDATE_INT);
    $message = trim((string)($input['message'] ?? ''));
    if (!$roomId || !$responseId || $message === '' || strlen($message) > 4000) {
        json_response(['error' => 'Écrivez une réponse de 1 à 4000 caractères.'], 422);
    }
    if (!room_membership($pdo, (int)$roomId, (int)$user['id'])) {
        json_response(['error' => 'Vous ne participez pas à ce salon.'], 403);
    }
    $owned = $pdo->prepare('SELECT id FROM game_responses WHERE id = ? AND room_id = ? AND user_id = ? AND voice_data IS NULL');
    $owned->execute([$responseId, $roomId, $user['id']]);
    if (!$owned->fetchColumn()) {
        json_response(['error' => 'Cette réponse texte est introuvable ou ne vous appartient pas.'], 404);
    }
    $update = $pdo->prepare('UPDATE game_responses SET response_text = ? WHERE id = ? AND room_id = ? AND user_id = ?');
    $update->execute([$message, $responseId, $roomId, $user['id']]);
    json_response(['ok' => true]);
}

if ($action === 'delete-response') {
    $input = json_decode(file_get_contents('php://input'), true) ?: [];
    $user = current_user($pdo);
    if (!$user) {
        json_response(['error' => 'Connexion requise'], 401);
    }
    $roomId = filter_var($input['room_id'] ?? null, FILTER_VALIDATE_INT);
    $responseId = filter_var($input['response_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$roomId || !$responseId) {
        json_response(['error' => 'Réponse invalide.'], 422);
    }
    if (!room_membership($pdo, (int)$roomId, (int)$user['id'])) {
        json_response(['error' => 'Vous ne participez pas à ce salon.'], 403);
    }
    $delete = $pdo->prepare('DELETE FROM game_responses WHERE id = ? AND room_id = ? AND user_id = ?');
    $delete->execute([$responseId, $roomId, $user['id']]);
    if ($delete->rowCount() !== 1) {
        json_response(['error' => 'Cette réponse est introuvable ou ne vous appartient pas.'], 404);
    }
    json_response(['ok' => true]);
}

if ($action === 'send-audio' || $action === 'replace-audio') {
    $user = current_user($pdo);
    if (!$user) {
        json_response(['error' => 'Connexion requise'], 401);
    }
    $roomId = filter_var($_POST['room_id'] ?? null, FILTER_VALIDATE_INT);
    $responseId = filter_var($_POST['response_id'] ?? null, FILTER_VALIDATE_INT);
    $file = $_FILES['voice'] ?? null;
    if (!$roomId || !$file || $file['error'] !== UPLOAD_ERR_OK || $file['size'] < 1 || $file['size'] > 2 * 1024 * 1024) {
        json_response(['error' => 'Le vocal doit durer moins de 30 secondes et faire moins de 2 Mo.'], 422);
    }
    if ($action === 'replace-audio' && !$responseId) {
        json_response(['error' => 'Choisissez le vocal à remplacer.'], 422);
    }
    if (!room_membership($pdo, (int)$roomId, (int)$user['id'])) {
        json_response(['error' => 'Vous ne participez pas à ce salon.'], 403);
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $detected = $finfo->file($file['tmp_name']);
    $allowed = [
        'audio/webm' => 'audio/webm',
        'video/webm' => 'audio/webm',
        'audio/ogg' => 'audio/ogg',
        'application/ogg' => 'audio/ogg',
        'audio/mp4' => 'audio/mp4',
        'video/mp4' => 'audio/mp4',
        'audio/mpeg' => 'audio/mpeg',
        'audio/wav' => 'audio/wav',
        'audio/x-wav' => 'audio/wav',
    ];
    if (!isset($allowed[$detected])) {
        json_response(['error' => 'Le fichier envoyé n’est pas un format audio accepté.'], 415);
    }
    $audio = file_get_contents($file['tmp_name']);
    if ($audio === false) {
        json_response(['error' => 'Impossible de lire le vocal envoyé.'], 500);
    }
    if ($action === 'replace-audio') {
        $owned = $pdo->prepare('SELECT id FROM game_responses WHERE id = ? AND room_id = ? AND user_id = ? AND voice_data IS NOT NULL');
        $owned->execute([$responseId, $roomId, $user['id']]);
        if (!$owned->fetchColumn()) {
            json_response(['error' => 'Ce vocal est introuvable ou ne vous appartient pas.'], 404);
        }
        $stmt = $pdo->prepare('UPDATE game_responses SET voice_data = ?, mime_type = ? WHERE id = ? AND room_id = ? AND user_id = ?');
        $stmt->bindValue(1, $audio, PDO::PARAM_LOB);
        $stmt->bindValue(2, $allowed[$detected], PDO::PARAM_STR);
        $stmt->bindValue(3, $responseId, PDO::PARAM_INT);
        $stmt->bindValue(4, $roomId, PDO::PARAM_INT);
        $stmt->bindValue(5, (int)$user['id'], PDO::PARAM_INT);
        $stmt->execute();
    } else {
        $stmt = $pdo->prepare(
            'INSERT INTO game_responses (room_id, user_id, round_number, voice_data, mime_type)
             SELECT id, ?, round_number, ?, ? FROM game_rooms WHERE id = ?'
        );
        $stmt->bindValue(1, (int)$user['id'], PDO::PARAM_INT);
        $stmt->bindValue(2, $audio, PDO::PARAM_LOB);
        $stmt->bindValue(3, $allowed[$detected], PDO::PARAM_STR);
        $stmt->bindValue(4, $roomId, PDO::PARAM_INT);
        $stmt->execute();
    }
    json_response(['ok' => true]);
}

json_response(['error' => 'Action inconnue'], 404);
