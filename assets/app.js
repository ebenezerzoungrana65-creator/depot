const $ = (selector, scope = document) => scope.querySelector(selector);
const $$ = (selector, scope = document) => [...scope.querySelectorAll(selector)];

const state = {
    category: 'amour',
    gameType: 'truth',
    user: null,
    partner: null,
    pollTimer: null,
    inviteIds: [],
    pollError: false,
    roomId: null,
    roomTimer: null,
    roomPollError: false,
    recorder: null,
    voiceChunks: [],
    voiceBlob: null,
    voicePreviewUrl: null,
    recordingTimeout: null,
};

function toast(message) {
    const element = $('#toast');
    element.textContent = message;
    element.classList.add('show');
    setTimeout(() => element.classList.remove('show'), 2600);
}

async function api(action, options = {}, query = {}) {
    const params = new URLSearchParams({ action, ...query });
    const response = await fetch(`api.php?${params.toString()}`, options);
    const data = await response.json();
    if (!response.ok) throw new Error(data.error || 'Une erreur est survenue.');
    return data;
}

function postJson(action, body) {
    return api(action, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(body),
    });
}

$$('.tab').forEach(tab => tab.addEventListener('click', () => {
    $$('.tab').forEach(item => item.classList.remove('active'));
    tab.classList.add('active');
    $('#loginForm').classList.toggle('hidden', tab.dataset.tab !== 'login');
    $('#registerForm').classList.toggle('hidden', tab.dataset.tab !== 'register');
}));

$('#loginForm').addEventListener('submit', async event => {
    event.preventDefault();
    const form = new FormData(event.currentTarget);
    $('#loginError').textContent = '';
    try {
        await postJson('login', { email: form.get('email'), password: form.get('password') });
        await refreshSession();
    } catch (error) {
        $('#loginError').textContent = error.message;
    }
});

$('#registerForm').addEventListener('submit', async event => {
    event.preventDefault();
    const form = new FormData(event.currentTarget);
    $('#registerError').textContent = '';
    try {
        await postJson('register', { name: form.get('name'), email: form.get('email'), password: form.get('password') });
        await refreshSession();
    } catch (error) {
        $('#registerError').textContent = error.message;
    }
});

$('#logoutButton').addEventListener('click', async () => {
    stopVoiceCapture(true);
    await api('logout');
    location.reload();
});

async function refreshSession() {
    const data = await api('me');
    if (!data.authenticated) {
        state.user = null;
        state.partner = null;
        if (state.pollTimer) clearInterval(state.pollTimer);
        state.pollTimer = null;
        $('#authView').classList.remove('hidden');
        $('#dashboardView').classList.add('hidden');
        return;
    }

    state.user = data.user;
    state.partner = data.partner;
    $('#authView').classList.add('hidden');
    $('#dashboardView').classList.remove('hidden');
    $('#sidebarName').textContent = state.user.name;
    $('#sidebarAvatar').textContent = state.user.name.charAt(0).toUpperCase();
    $('#sidebarAvatar').style.background = state.user.avatar_color;
    $('#pageTitle').textContent = state.roomId ? 'Salon de jeu' : `Bonjour, ${state.user.name} !`;

    if (state.user.role === 'admin') {
        $('.admin-nav').classList.remove('hidden');
    }

    if (state.partner) {
        $('#linkTitle').textContent = `Vous jouez avec ${state.partner.name}`;
        $('#linkText').textContent = 'Votre lien est prêt. Choisissez une ambiance et amusez-vous.';
        $('#inviteButton').textContent = 'Voir le lien';
        $('#partnerTitle').textContent = `Vous êtes lié(e) à ${state.partner.name}`;
        $('#partnerDescription').textContent = 'Votre espace commun est actif. Vous pouvez lancer une partie quand vous le souhaitez.';
        $('#generateCodeButton').classList.add('hidden');
        $('.invite-actions').classList.add('hidden');
        $('#sendInviteForm').classList.add('hidden');
    }
    await refreshInvitations();
    if (!state.pollTimer) {
        state.pollTimer = setInterval(async () => {
            try {
                await refreshSession();
                state.pollError = false;
            } catch (error) {
                if (!state.pollError) toast(error.message);
                state.pollError = true;
            }
        }, 5000);
    }
}

$$('.nav-item').forEach(button => button.addEventListener('click', () => {
    $$('.nav-item').forEach(item => item.classList.remove('active'));
    button.classList.add('active');
    const view = button.dataset.view;
    $$('.dashboard-page').forEach(page => page.classList.add('hidden'));
    $(`#${view}Page`)?.classList.remove('hidden');
    $('#pageTitle').textContent = { home: 'Bonjour !', games: 'Action ou vérité', partner: 'Votre lien', admin: 'Administration' }[view];
}));

function openGame(category) {
    state.category = category;
    $$('.category').forEach(item => item.classList.toggle('active', item.dataset.category === category));
    $$('.mood-option').forEach(item => item.classList.toggle('active', item.dataset.quickCategory === category));
    $$('.nav-item').forEach(item => item.classList.toggle('active', item.dataset.view === 'games'));
    $$('.dashboard-page').forEach(page => page.classList.add('hidden'));
    $('#gamesPage').classList.remove('hidden');
    $('#pageTitle').textContent = 'Action ou vérité';
}

$$('.game-card').forEach(card => card.addEventListener('click', () => {
    openGame(card.dataset.category);
}));

$$('.category').forEach(button => button.addEventListener('click', () => {
    state.category = button.dataset.category;
    $$('.category').forEach(item => item.classList.toggle('active', item === button));
    $$('.mood-option').forEach(item => item.classList.toggle('active', item.dataset.quickCategory === state.category));
}));

$$('.mood-option').forEach(button => button.addEventListener('click', () => {
    state.category = button.dataset.quickCategory;
    $$('.mood-option').forEach(item => item.classList.toggle('active', item === button));
    $$('.category').forEach(item => item.classList.toggle('active', item.dataset.category === state.category));
}));

async function drawCard(type) {
    const card = $('#playCard');
    state.gameType = type;
    card.classList.add('drawing');
    try {
        const data = await api('draw', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ category: state.category, type }),
        });
        $('#cardType').textContent = type === 'truth' ? 'Vérité' : 'Action';
        $('#cardText').textContent = data.content;
    } catch (error) {
        toast(error.message);
    } finally {
        setTimeout(() => card.classList.remove('drawing'), 280);
    }
}

$$('[data-type]').forEach(button => button.addEventListener('click', () => drawCard(button.dataset.type)));

$$('[data-quick-type]').forEach(button => button.addEventListener('click', () => {
    openGame(state.category);
    drawCard(button.dataset.quickType);
}));

$('#createRoomButton').addEventListener('click', async () => {
    try {
        const room = await postJson('create-room', { category: state.category, type: state.gameType });
        toast('Salon créé ! Partagez son code avec le groupe.');
        await openRoom(room.room_id);
    } catch (error) {
        toast(error.message);
    }
});

$('#joinRoomForm').addEventListener('submit', async event => {
    event.preventDefault();
    const formElement = event.currentTarget;
    const form = new FormData(formElement);
    try {
        const room = await postJson('join-room', { code: form.get('code') });
        formElement.reset();
        await openRoom(room.room_id);
        toast('Vous avez rejoint le salon !');
    } catch (error) {
        toast(error.message);
    }
});

$('#leaveRoomView').addEventListener('click', () => {
    stopVoiceCapture(true);
    if (state.roomTimer) clearInterval(state.roomTimer);
    state.roomTimer = null;
    state.roomId = null;
    $('#roomView').classList.add('hidden');
    $('#gamePicker').classList.remove('hidden');
    $('#pageTitle').textContent = 'Action ou vérité';
});

function stopVoiceCapture(discard = false) {
    if (state.recordingTimeout) clearTimeout(state.recordingTimeout);
    state.recordingTimeout = null;
    state.discardVoice = discard;
    if (state.recorder?.state === 'recording') {
        state.recorder.stop();
    } else {
        state.recorder?.stream.getTracks().forEach(track => track.stop());
        if (discard) resetVoiceDraft();
    }
}

function resetVoiceDraft() {
    state.voiceBlob = null;
    state.voiceChunks = [];
    if (state.voicePreviewUrl) URL.revokeObjectURL(state.voicePreviewUrl);
    state.voicePreviewUrl = null;
    $('#voicePreview').removeAttribute('src');
    $('#voicePreview').classList.add('hidden');
    $('#sendVoice').classList.add('hidden');
    $('#startRecording').classList.remove('hidden');
    $('#stopRecording').classList.add('hidden');
}

$('#copyRoomCode').addEventListener('click', async () => {
    try {
        await navigator.clipboard.writeText($('#roomCode').textContent);
        toast('Code du salon copié.');
    } catch (error) {
        toast('Copiez le code affiché pour le partager.');
    }
});

$('#textResponseForm').addEventListener('submit', async event => {
    event.preventDefault();
    const formElement = event.currentTarget;
    const form = new FormData(formElement);
    const submit = $('button[type="submit"]', formElement);
    submit.disabled = true;
    try {
        await postJson('send-response', { room_id: state.roomId, message: form.get('message') });
        formElement.reset();
        await refreshRoom();
    } catch (error) {
        toast(error.message);
    } finally {
        submit.disabled = false;
    }
});

$('#roomInviteForm').addEventListener('submit', async event => {
    event.preventDefault();
    const formElement = event.currentTarget;
    const form = new FormData(formElement);
    const submit = $('button[type="submit"]', formElement);
    submit.disabled = true;
    try {
        const result = await postJson('invite-player', { room_id: state.roomId, email: form.get('email') });
        toast(`Invitation envoyée à ${result.target}.`);
        formElement.reset();
    } catch (error) {
        toast(error.message);
    } finally {
        submit.disabled = false;
    }
});

$('#startRecording').addEventListener('click', async () => {
    if (!navigator.mediaDevices?.getUserMedia || !window.MediaRecorder) {
        toast('L’enregistrement vocal n’est pas disponible sur ce navigateur.');
        return;
    }
    let stream;
    try {
        stream = await navigator.mediaDevices.getUserMedia({ audio: true });
        state.voiceChunks = [];
        state.voiceBlob = null;
        state.recorder = new MediaRecorder(stream);
        state.recorder.addEventListener('dataavailable', event => {
            if (event.data.size) state.voiceChunks.push(event.data);
        });
        state.recorder.addEventListener('stop', () => {
            stream.getTracks().forEach(track => track.stop());
            if (state.discardVoice) {
                state.discardVoice = false;
                resetVoiceDraft();
                return;
            }
            const type = state.recorder.mimeType || 'audio/webm';
            state.voiceBlob = new Blob(state.voiceChunks, { type });
            if (state.voicePreviewUrl) URL.revokeObjectURL(state.voicePreviewUrl);
            state.voicePreviewUrl = URL.createObjectURL(state.voiceBlob);
            $('#voicePreview').src = state.voicePreviewUrl;
            $('#voicePreview').classList.remove('hidden');
            $('#sendVoice').classList.remove('hidden');
            $('#startRecording').classList.remove('hidden');
            $('#stopRecording').classList.add('hidden');
            $('#recordingStatus').textContent = 'Écoutez votre vocal avant de l’envoyer.';
        }, { once: true });
        state.recorder.start();
        $('#startRecording').classList.add('hidden');
        $('#sendVoice').classList.add('hidden');
        $('#voicePreview').classList.add('hidden');
        $('#stopRecording').classList.remove('hidden');
        $('#recordingStatus').textContent = 'Enregistrement en cours…';
        state.recordingTimeout = setTimeout(() => {
            if (state.recorder?.state === 'recording') state.recorder.stop();
            toast('Enregistrement arrêté après 30 secondes.');
        }, 30000);
    } catch (error) {
        stream?.getTracks().forEach(track => track.stop());
        toast('Autorisez l’accès au microphone pour enregistrer un vocal.');
    }
});

$('#stopRecording').addEventListener('click', () => {
    if (state.recordingTimeout) clearTimeout(state.recordingTimeout);
    if (state.recorder?.state === 'recording') state.recorder.stop();
});

$('#sendVoice').addEventListener('click', async () => {
    if (!state.voiceBlob || !state.roomId) return;
    if (state.voiceBlob.size > 2 * 1024 * 1024) {
        toast('Ce vocal dépasse la limite de 2 Mo. Enregistrez un message plus court.');
        return;
    }
    const form = new FormData();
    form.append('room_id', String(state.roomId));
    form.append('voice', state.voiceBlob, 'reponse.webm');
    const button = $('#sendVoice');
    button.disabled = true;
    try {
        await api('send-audio', { method: 'POST', body: form });
        resetVoiceDraft();
        $('#recordingStatus').textContent = 'Vocal envoyé au groupe.';
        await refreshRoom();
    } catch (error) {
        toast(error.message);
    } finally {
        button.disabled = false;
    }
});

async function refreshInvitations() {
    if (!state.user) return;
    const data = await api('incoming-invites');
    const invitations = data.invitations || [];
    const ids = invitations.map(invitation => Number(invitation.id));
    const hasNewInvite = ids.some(id => !state.inviteIds.includes(id));
    state.inviteIds = ids;

    $('#invitationCount').textContent = String(invitations.length);
    $('#homeInvitationCount').textContent = String(invitations.length);
    $('#invitationBell').classList.toggle('has-invitations', invitations.length > 0);
    renderInvitations($('#homeInvitations'), invitations);
    renderInvitations($('#partnerInvitations'), invitations);

    if (hasNewInvite) {
        toast(`${invitations[0].sender_name} vous a envoyé une invitation.`);
    }
}

function renderInvitations(container, invitations) {
    container.replaceChildren();
    if (invitations.length === 0) {
        const empty = document.createElement('p');
        empty.className = 'empty-inbox';
        empty.textContent = 'Aucune invitation pour le moment.';
        container.append(empty);
        return;
    }

    invitations.forEach(invitation => {
        const item = document.createElement('article');
        item.className = 'invitation-item';
        const details = document.createElement('div');
        const name = document.createElement('strong');
        name.textContent = invitation.sender_name;
        const message = document.createElement('small');
        message.textContent = invitation.room_id
            ? `vous invite à jouer · ${invitation.category} · ${invitation.game_type === 'truth' ? 'vérité' : 'action'}`
            : 'souhaite créer un lien avec vous';
        details.append(name, message);

        const actions = document.createElement('div');
        actions.className = 'invitation-actions';
        [['accept', 'Accepter'], ['decline', 'Refuser']].forEach(([decision, label]) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.textContent = label;
            button.className = decision === 'accept' ? 'accept-invitation' : 'decline-invitation';
            button.addEventListener('click', () => respondToInvite(invitation.id, decision));
            actions.append(button);
        });
        item.append(details, actions);
        container.append(item);
    });
}

async function respondToInvite(id, decision) {
    try {
        const result = await postJson('respond-invite', { id, decision });
        toast(result.accepted
            ? (result.room_id ? 'Invitation acceptée ! Le salon est ouvert.' : 'Invitation acceptée ! Vous êtes maintenant liés.')
            : 'Invitation ignorée.');
        if (result.room_id) {
            state.inviteIds = [];
            await openRoom(result.room_id);
            await refreshSession();
        } else if (result.accepted) {
            $$('.nav-item').forEach(item => item.classList.toggle('active', item.dataset.view === 'home'));
            $$('.dashboard-page').forEach(page => page.classList.add('hidden'));
            $('#homePage').classList.remove('hidden');
            state.inviteIds = [];
            await refreshSession();
        } else {
            state.inviteIds = [];
            await refreshSession();
        }
    } catch (error) {
        toast(error.message);
    }
}

function renderRoom(data) {
    const { room, players, responses } = data;
    $('#roomCode').textContent = room.code;
    $('#roomTitle').textContent = `${categoryLabel(room.category)} · ${room.game_type === 'truth' ? 'Vérité' : 'Action'}`;
    $('#sharedChallengeType').textContent = `${room.game_type === 'truth' ? 'VÉRITÉ' : 'ACTION'} · ${categoryLabel(room.category).toUpperCase()}`;
    $('#sharedChallengeText').textContent = room.content;
    $('#playerCount').textContent = String(players.length);
    $('#responseCount').textContent = `${responses.length} réponse${responses.length === 1 ? '' : 's'}`;

    const playerList = $('#playerList');
    playerList.replaceChildren();
    players.forEach(player => {
        const item = document.createElement('div');
        item.className = 'room-player';
        const avatar = document.createElement('span');
        avatar.className = 'avatar';
        avatar.style.background = player.avatar_color;
        avatar.textContent = player.name.charAt(0).toUpperCase();
        const name = document.createElement('strong');
        name.textContent = player.name;
        if (Number(player.id) === Number(state.user.id)) {
            const you = document.createElement('small');
            you.textContent = 'Vous';
            item.append(avatar, name, you);
        } else {
            item.append(avatar, name);
        }
        playerList.append(item);
    });

    const feed = $('#responseFeed');
    const wasNearBottom = feed.scrollHeight - feed.scrollTop - feed.clientHeight < 60;
    feed.replaceChildren();
    if (responses.length === 0) {
        const empty = document.createElement('p');
        empty.className = 'empty-inbox';
        empty.textContent = 'Les réponses apparaîtront ici pour tout le monde.';
        feed.append(empty);
        return;
    }

    responses.forEach(response => {
        const item = document.createElement('article');
        item.className = `response-message${Number(response.user_id) === Number(state.user.id) ? ' own-response' : ''}`;
        const heading = document.createElement('div');
        heading.className = 'response-message-heading';
        const name = document.createElement('strong');
        name.textContent = response.name;
        const time = document.createElement('time');
        time.textContent = new Date(response.created_at.replace(' ', 'T')).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
        heading.append(name, time);
        item.append(heading);
        if (response.response_text) {
            const text = document.createElement('p');
            text.textContent = response.response_text;
            item.append(text);
        }
        if (Number(response.has_voice) === 1) {
            const audio = document.createElement('audio');
            audio.controls = true;
            audio.preload = 'none';
            audio.src = `voice.php?id=${encodeURIComponent(response.id)}`;
            item.append(audio);
        }
        feed.append(item);
    });
    if (wasNearBottom) feed.scrollTop = feed.scrollHeight;
}

function categoryLabel(category) {
    return { amour: 'Amour', 'amitié': 'Amitié', fun: 'Amusement', souvenirs: 'Souvenirs' }[category] || category;
}

async function refreshRoom() {
    if (!state.roomId) return;
    const data = await api('get-room', {}, { room_id: state.roomId });
    renderRoom(data);
    state.roomPollError = false;
}

async function openRoom(roomId) {
    state.roomId = Number(roomId);
    $('#gamePicker').classList.add('hidden');
    $('#roomView').classList.remove('hidden');
    $$('.nav-item').forEach(item => item.classList.toggle('active', item.dataset.view === 'games'));
    $$('.dashboard-page').forEach(page => page.classList.add('hidden'));
    $('#gamesPage').classList.remove('hidden');
    $('#pageTitle').textContent = 'Salon de jeu';
    await refreshRoom();
    if (state.roomTimer) clearInterval(state.roomTimer);
    state.roomTimer = setInterval(() => {
        refreshRoom().catch(error => {
            if (!state.roomPollError) toast(error.message);
            state.roomPollError = true;
        });
    }, 2500);
}

$('#invitationBell').addEventListener('click', () => {
    $$('.nav-item').forEach(item => item.classList.toggle('active', item.dataset.view === 'partner'));
    $$('.dashboard-page').forEach(page => page.classList.add('hidden'));
    $('#partnerPage').classList.remove('hidden');
    $('#pageTitle').textContent = 'Votre lien';
});

async function createInvite() {
    try {
        const data = await api('create-invite');
        $('#codeResult').classList.remove('hidden');
        $('#codeResult').innerHTML = `<span>Votre code d'invitation</span><strong>${data.code}</strong>`;
        toast('Code d’invitation créé');
    } catch (error) {
        toast(error.message);
    }
}

$('#generateCodeButton').addEventListener('click', createInvite);
$('#inviteButton').addEventListener('click', () => {
    $$('.nav-item').forEach(item => item.classList.toggle('active', item.dataset.view === 'partner'));
    $$('.dashboard-page').forEach(page => page.classList.add('hidden'));
    $('#partnerPage').classList.remove('hidden');
});

$('#acceptInviteForm').addEventListener('submit', async event => {
    event.preventDefault();
    const form = new FormData(event.currentTarget);
    try {
        await postJson('accept-invite', { code: form.get('code') });
        toast('Invitation acceptée !');
        await refreshSession();
    } catch (error) {
        toast(error.message);
    }
});

$('#sendInviteForm').addEventListener('submit', async event => {
    event.preventDefault();
    const formElement = event.currentTarget;
    const form = new FormData(formElement);
    const submit = $('button[type="submit"]', formElement);
    submit.disabled = true;
    try {
        const data = await postJson('create-invite', { email: form.get('email') });
        $('#codeResult').classList.remove('hidden');
        $('#codeResult').textContent = `Invitation envoyée à ${data.target}. Elle apparaîtra dans son espace.`;
        formElement.reset();
        toast(`Invitation envoyée à ${data.target}.`);
    } catch (error) {
        toast(error.message);
    } finally {
        submit.disabled = false;
    }
});

refreshSession().catch(error => toast(error.message));
