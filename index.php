<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/config.php';

$authenticated = false;
try {
    if (!empty($_SESSION['user_id'])) {
        $pdo = app_pdo();
        $stmt = $pdo->prepare('SELECT id, name, email, role, avatar_color, invite_code, partner_id FROM users WHERE id = ?');
        $stmt->execute([$_SESSION['user_id']]);
        $authenticated = (bool)$stmt->fetch();
    }
} catch (Throwable $e) {
    $authenticated = false;
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#170f24">
    <title>PlayTogether - Jeu, vérité & action</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <div class="ambient ambient-one"></div>
    <div class="ambient ambient-two"></div>

    <main id="app">
        <section class="auth-layout" id="authView">
            <div class="auth-story">
                <a class="brand" href="#"><span class="brand-mark">P</span><span>PlayTogether</span></a>
                <div class="story-copy">
                    <span class="eyebrow">L'univers des vrais moments</span>
                    <h1>Plus près.<br><em>Plus drôle.</em></h1>
                    <p>Des défis doux, des questions surprenantes et des jeux qui font naître les meilleurs souvenirs.</p>
                </div>
                <div class="story-cards" aria-hidden="true">
                    <div class="mini-card mini-card-one"><span>Action</span><strong>Osez tout</strong></div>
                    <div class="mini-card mini-card-two"><span>À deux</span><strong>Un vrai moment</strong></div>
                </div>
            </div>

            <div class="auth-panel">
                <div class="auth-box">
                    <div class="tabs" role="tablist">
                        <button class="tab active" data-tab="login" type="button">Connexion</button>
                        <button class="tab" data-tab="register" type="button">Créer un compte</button>
                    </div>

                    <form id="loginForm" class="auth-form">
                        <div class="form-heading"><span>Heureux de vous revoir</span><h2>Connectez-vous</h2></div>
                        <label>E-mail
                            <input type="email" name="email" autocomplete="email" placeholder="vous@exemple.com" required>
                        </label>
                        <label>Mot de passe
                            <input type="password" name="password" autocomplete="current-password" placeholder="Votre mot de passe" required>
                        </label>
                        <p class="form-error" id="loginError"></p>
                        <button class="primary-button" type="submit">Commencer à jouer <span>→</span></button>
                    </form>

                    <form id="registerForm" class="auth-form hidden">
                        <div class="form-heading"><span>Bienvenue</span><h2>Créez votre espace</h2></div>
                        <label>Nom ou pseudo
                            <input type="text" name="name" autocomplete="nickname" placeholder="Votre nom" required>
                        </label>
                        <label>E-mail
                            <input type="email" name="email" autocomplete="email" placeholder="vous@exemple.com" required>
                        </label>
                        <label>Mot de passe
                            <input type="password" name="password" autocomplete="new-password" minlength="6" placeholder="6 caractères minimum" required>
                        </label>
                        <p class="form-error" id="registerError"></p>
                        <button class="primary-button" type="submit">Créer mon compte <span>→</span></button>
                    </form>
                </div>
            </div>
        </section>

        <section class="app-layout hidden" id="dashboardView">
            <aside class="sidebar">
                <a class="brand brand-small" href="#"><span class="brand-mark">P</span><span>PlayTogether</span></a>
                <nav>
                    <button class="nav-item active" data-view="home" type="button"><span>⌂</span>Accueil</button>
                    <button class="nav-item" data-view="games" type="button"><span>✦</span>Jeux</button>
                    <button class="nav-item" data-view="partner" type="button"><span>♡</span>Mon lien</button>
                    <button class="nav-item admin-nav hidden" data-view="admin" type="button"><span>⚙</span>Administration</button>
                </nav>
                <button class="profile-chip" id="profileChip" type="button">
                    <span class="avatar" id="sidebarAvatar">A</span>
                    <span><strong id="sidebarName">Joueur</strong><small>En ligne</small></span>
                </button>
            </aside>

            <div class="main-content">
                <header class="topbar">
                    <div><span class="eyebrow" id="greetingEyebrow">Votre soirée commence</span><h2 id="pageTitle">Bonjour !</h2></div>
                    <div class="topbar-actions">
                        <button class="invitation-bell" id="invitationBell" type="button" aria-label="Invitations reçues">♡ <span id="invitationCount">0</span></button>
                        <button class="icon-button" id="logoutButton" title="Déconnexion" type="button">↗</button>
                    </div>
                </header>

                <section class="dashboard-page" id="homePage">
                    <div class="home-columns">
                        <div class="home-primary">
                            <div class="hero-banner">
                                <div>
                                    <span class="eyebrow">Mode du jour</span>
                                    <h3>Une soirée pleine de surprises</h3>
                                    <p>Choisissez votre ambiance, puis piochez une carte.</p>
                                </div>
                                <div class="hero-orb">♡</div>
                            </div>

                            <div class="section-heading"><div><span>VOTRE ESPACE</span><h3>Que voulez-vous jouer ?</h3></div></div>
                            <div class="game-grid">
                                <button class="game-card truth-card" data-category="amour" type="button">
                                    <span class="game-icon">♡</span><span class="game-tag">À deux</span><h3>Le cœur à cœur</h3><p>Questions tendres et sincères</p><b>Jouer <span>→</span></b>
                                </button>
                                <button class="game-card friends-card" data-category="amitié" type="button">
                                    <span class="game-icon">☺</span><span class="game-tag">Entre amis</span><h3>Les complices</h3><p>Souvenirs et défis drôles</p><b>Jouer <span>→</span></b>
                                </button>
                                <button class="game-card fun-card" data-category="fun" type="button">
                                    <span class="game-icon">✦</span><span class="game-tag">Pour s'amuser</span><h3>Le wild</h3><p>Folie, rire et improvisation</p><b>Jouer <span>→</span></b>
                                </button>
                                <button class="game-card memory-card" data-category="souvenirs" type="button">
                                    <span class="game-icon">◷</span><span class="game-tag">À partager</span><h3>Nos souvenirs</h3><p>Histoires et moments marquants</p><b>Jouer <span>→</span></b>
                                </button>
                            </div>

                            <div class="link-card" id="linkCard">
                                <div class="link-illustration">♡</div>
                                <div><span class="eyebrow">INVITATION</span><h3 id="linkTitle">Invitez votre partenaire</h3><p id="linkText">Partagez un code pour ouvrir votre espace commun.</p></div>
                                <button class="secondary-button" id="inviteButton" type="button">Voir les invitations</button>
                            </div>
                        </div>

                        <aside class="play-rail">
                            <div class="rail-panel mood-panel">
                                <span class="eyebrow">CHOISISSEZ VOTRE AMBIANCE</span>
                                <h3>On joue à quoi ?</h3>
                                <div class="mood-list">
                                    <button class="mood-option active" data-quick-category="amour" type="button"><span>♡</span><span><strong>Amour</strong><small>Complicité à deux</small></span><b>›</b></button>
                                    <button class="mood-option" data-quick-category="amitié" type="button"><span>☺</span><span><strong>Amitié</strong><small>Entre proches</small></span><b>›</b></button>
                                    <button class="mood-option" data-quick-category="fun" type="button"><span>✦</span><span><strong>Amusement</strong><small>Défis et éclats de rire</small></span><b>›</b></button>
                                    <button class="mood-option" data-quick-category="souvenirs" type="button"><span>◷</span><span><strong>Souvenirs</strong><small>Histoires à partager</small></span><b>›</b></button>
                                </div>
                            </div>
                            <div class="rail-panel quick-panel">
                                <span class="eyebrow">PIOCHE RAPIDE</span>
                                <h3>À vous de choisir</h3>
                                <button class="quick-play truth-quick" data-quick-type="truth" type="button"><span>?</span><span><strong>Une vérité</strong><small>Une question à découvrir</small></span><b>→</b></button>
                                <button class="quick-play dare-quick" data-quick-type="dare" type="button"><span>✧</span><span><strong>Une action</strong><small>Un défi à relever</small></span><b>→</b></button>
                            </div>
                            <div class="rail-panel inbox-panel">
                                <div class="inbox-heading"><div><span class="eyebrow">À VOUS DE JOUER</span><h3>Invitations</h3></div><span class="inbox-count" id="homeInvitationCount">0</span></div>
                                <div class="invitation-list" id="homeInvitations"><p class="empty-inbox">Aucune invitation pour le moment.</p></div>
                            </div>
                        </aside>
                    </div>
                </section>

                <section class="dashboard-page hidden" id="gamesPage">
                    <div class="game-maker" id="gamePicker">
                        <div class="category-picker" id="categoryPicker">
                            <button class="category active" data-category="amour" type="button">Amour</button>
                            <button class="category" data-category="amitié" type="button">Amitié</button>
                            <button class="category" data-category="fun" type="button">Fun</button>
                            <button class="category" data-category="souvenirs" type="button">Souvenirs</button>
                        </div>
                        <div class="card-stage">
                            <div class="play-card" id="playCard">
                                <span id="cardType">Action ou vérité</span>
                                <h2 id="cardText">Choisissez une carte pour commencer</h2>
                                <div class="card-actions">
                                    <button class="truth-button" data-type="truth" type="button">Vérité</button>
                                    <button class="dare-button" data-type="dare" type="button">Action</button>
                                </div>
                            </div>
                        </div>
                        <div class="group-game-actions">
                            <button class="primary-button" id="createRoomButton" type="button">Créer un salon à plusieurs</button>
                            <form id="joinRoomForm" class="join-room-form">
                                <input name="code" maxlength="12" placeholder="Code du salon" aria-label="Code du salon" required>
                                <button type="submit">Rejoindre</button>
                            </form>
                        </div>
                        <p class="group-game-note">Partagez le code du salon : plusieurs personnes pourront rejoindre le même défi.</p>
                    </div>

                    <section class="room-view hidden" id="roomView">
                        <header class="room-header">
                            <div>
                                <button class="room-back" id="leaveRoomView" type="button">← Retour aux jeux</button>
                                <span class="eyebrow">SALON DE GROUPE</span>
                                <h3 id="roomTitle">Votre partie</h3>
                            </div>
                            <button class="room-code" id="copyRoomCode" type="button"><small>CODE À PARTAGER</small><strong id="roomCode">--------</strong><span>Copier</span></button>
                        </header>
                        <div class="room-layout">
                            <div class="room-main">
                                <article class="shared-challenge">
                                    <span id="sharedChallengeType">ACTION OU VÉRITÉ</span>
                                    <h2 id="sharedChallengeText">Chargement du défi…</h2>
                                    <p id="sharedChallengeMeta">Tout le monde répond à ce défi dans le salon.</p>
                                </article>
                                <div class="room-game-controls">
                                    <button class="primary-button" id="nextRoomChallenge" type="button">Continuer avec une autre carte</button>
                                    <button class="secondary-button" id="toggleRoomGameForm" type="button">Changer de jeu</button>
                                </div>
                                <form class="room-game-form hidden" id="roomGameForm">
                                    <label>Ambiance
                                        <select name="category" id="roomGameCategory">
                                            <option value="amour">Amour</option>
                                            <option value="amitié">Amitié</option>
                                            <option value="fun">Amusement</option>
                                            <option value="souvenirs">Souvenirs</option>
                                        </select>
                                    </label>
                                    <label>Type de carte
                                        <select name="type" id="roomGameType">
                                            <option value="truth">Vérité</option>
                                            <option value="dare">Action</option>
                                        </select>
                                    </label>
                                    <button type="submit">Appliquer au salon</button>
                                    <button class="room-game-cancel" id="cancelRoomGameForm" type="button">Annuler</button>
                                </form>
                                <section class="response-panel">
                                    <div class="response-heading"><div><span class="eyebrow">LE TOUR DE CHACUN</span><h3>Vos réponses</h3></div><span id="responseCount">0 réponse</span></div>
                                    <div class="response-feed" id="responseFeed"><p class="empty-inbox">Les réponses apparaîtront ici pour tout le monde.</p></div>
                                    <form class="text-response-form" id="textResponseForm">
                                        <textarea name="message" maxlength="4000" placeholder="Écrivez votre réponse au défi…" aria-label="Votre réponse" required></textarea>
                                        <button type="submit">Envoyer</button>
                                    </form>
                                    <div class="voice-response">
                                        <div><strong>Ou répondez en vocal</strong><small id="recordingStatus">Le vocal est envoyé dès que vous arrêtez l’enregistrement (30 secondes maximum).</small></div>
                                        <div class="voice-controls">
                                            <button class="record-button" id="startRecording" type="button">● Enregistrer</button>
                                            <button class="stop-record-button hidden" id="stopRecording" type="button">■ Terminer et envoyer</button>
                                            <button class="cancel-record-button hidden" id="cancelRecording" type="button">Annuler</button>
                                        </div>
                                    </div>
                                </section>
                            </div>
                            <aside class="room-sidebar">
                                <section class="room-side-card">
                                    <div class="response-heading"><div><span class="eyebrow">EN LIGNE</span><h3>Joueurs</h3></div><span class="inbox-count" id="playerCount">1</span></div>
                                    <div class="player-list" id="playerList"></div>
                                </section>
                                <section class="room-side-card">
                                    <span class="eyebrow">INVITER LE GROUPE</span>
                                    <h3>Ajoutez des amis</h3>
                                    <form id="roomInviteForm" class="room-invite-form">
                                        <input name="email" type="email" placeholder="E-mail d'un membre" aria-label="E-mail d'un membre" required>
                                        <button type="submit">Envoyer l'invitation</button>
                                    </form>
                                    <small>Ou partagez le code du salon : chacun peut le rejoindre.</small>
                                </section>
                            </aside>
                        </div>
                    </div>
                </section>

                <section class="dashboard-page hidden" id="partnerPage">
                    <div class="partner-panel">
                        <span class="eyebrow">VOTRE LIEN</span>
                        <h3 id="partnerTitle">Votre partenaire n'est pas encore connecté</h3>
                        <p id="partnerDescription">Créez un code ou saisissez celui d'une personne pour commencer à jouer ensemble.</p>
                        <div class="invite-actions">
                            <button class="primary-button" id="generateCodeButton" type="button">Générer mon code</button>
                            <form id="acceptInviteForm" class="accept-form">
                                <input name="code" maxlength="12" placeholder="Entrer un code" aria-label="Code d'invitation" required>
                                <button type="submit">Relier</button>
                            </form>
                        </div>
                        <form id="sendInviteForm" class="send-invite-form">
                            <label for="inviteEmail">Inviter un membre par e-mail</label>
                            <div><input id="inviteEmail" name="email" type="email" placeholder="ami@exemple.com" required><button type="submit">Envoyer l'invitation</button></div>
                            <small>La personne recevra votre invitation dans son espace, même si elle est hors ligne.</small>
                        </form>
                        <div class="partner-invitations"><h4>Invitations reçues</h4><div class="invitation-list" id="partnerInvitations"><p class="empty-inbox">Chargement…</p></div></div>
                        <div class="code-result hidden" id="codeResult"></div>
                    </div>
                </section>

                <section class="dashboard-page hidden" id="adminPage">
                    <div class="admin-panel">
                        <span class="eyebrow">ZONE ADMINISTRATEUR</span>
                        <h3>Tableau de bord</h3>
                        <p>Les outils avancés sont réservés au compte administrateur.</p>
                        <a class="primary-button" href="admin.php">Ouvrir l'administration</a>
                    </div>
                </section>
            </div>
        </section>
    </main>

    <div class="toast" id="toast"></div>
    <script src="assets/app.js"></script>
</body>
</html>
