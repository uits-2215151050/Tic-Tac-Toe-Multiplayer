const API = 'api.php';
const storageKey = 'tic-tac-go';

const state = {
  playerName: '',
  sessionCode: null,
  playerToken: null,
  role: null,
  symbol: null,
  session: null,
  pollTimer: null,
  lastTimestamp: 0,
  tokens: {},
};

const els = {};

document.addEventListener('DOMContentLoaded', () => {
  bindElements();
  loadProfile();
  attachHandlers();
  refreshLobbyList();
  setInterval(refreshLobbyList, 5000);

  const params = new URLSearchParams(location.search);
  const sessionParam = params.get('session');
  if (sessionParam) {
    attemptResume(sessionParam.toUpperCase());
  }
});

function bindElements() {
  [
    'playerName',
    'saveName',
    'createGame',
    'joinCode',
    'joinGame',
    'openList',
    'lobbySection',
    'gameSection',
    'shareCode',
    'shareLink',
    'statusLine',
    'playersLine',
    'board',
    'toast',
  ].forEach((id) => (els[id] = document.getElementById(id)));
}

function loadProfile() {
  try {
    const saved = JSON.parse(localStorage.getItem(storageKey) || '{}');
    state.playerName = saved.playerName || '';
    state.tokens = saved.tokens || {};
    if (state.playerName) {
      els.playerName.value = state.playerName;
    }
  } catch (_) {
    // ignore
  }
}

function persistProfile() {
  localStorage.setItem(
    storageKey,
    JSON.stringify({
      playerName: state.playerName,
      tokens: state.tokens,
    }),
  );
}

function attachHandlers() {
  els.saveName.addEventListener('click', () => {
    const name = els.playerName.value.trim();
    if (!name) {
      return toast('Please share your name first.', true);
    }
    state.playerName = name;
    persistProfile();
    toast(`Welcome, ${name}!`);
  });

  els.createGame.addEventListener('click', async () => {
    if (!ensureName()) return;
    const res = await api('create', { name: state.playerName });
    if (res?.session && res.player) {
      adoptPlayer(res);
      updateQuery(res.session.code);
      renderGameView();
      toast('Session created. Share the code!');
    }
  });

  els.joinGame.addEventListener('click', async () => {
    if (!ensureName()) return;
    const code = els.joinCode.value.trim().toUpperCase();
    if (!code) {
      return toast('Enter a session code to join.', true);
    }
    const res = await api('join', { code, name: state.playerName });
    if (res?.session && res.player) {
      adoptPlayer(res);
      updateQuery(res.session.code);
      renderGameView();
      toast('You joined the game. Good luck!');
    }
  });
}

function ensureName() {
  if (!state.playerName) {
    toast('Save your name first.', true);
    els.playerName.focus();
    return false;
  }
  return true;
}

async function attemptResume(code) {
  const token = state.tokens[code];
  if (!token) {
    els.joinCode.value = code;
    toast('Enter your name then click Join to hop in.');
    return;
  }
  const res = await api('resume', { code, playerToken: token });
  if (res?.session && res.player) {
    adoptPlayer(res);
    renderGameView();
    toast('Welcome back!');
  } else {
    toast('Could not resume the session. Try joining again.', true);
    delete state.tokens[code];
    persistProfile();
  }
}

function adoptPlayer(payload) {
  state.session = payload.session;
  state.sessionCode = payload.session.code;
  state.playerToken = payload.player.playerToken;
  state.role = payload.player.role;
  state.symbol = payload.player.symbol;
  state.tokens[state.sessionCode] = state.playerToken;
  persistProfile();
  renderGame(payload.session);
  startPolling();
}

async function refreshLobbyList() {
  const res = await api('list');
  const list = res?.sessions || [];
  els.openList.innerHTML = '';
  if (!list.length) {
    els.openList.innerHTML =
      '<li class="list-item muted">No open sessions yet. Start one!</li>';
    return;
  }
  list.forEach((session) => {
    const li = document.createElement('li');
    li.className = 'list-item';
    li.innerHTML = `
      <div>
        <div><strong>${session.hostName}</strong> is waiting</div>
        <div class="small muted">Code: ${session.code}</div>
      </div>
      <button class="button secondary" data-code="${session.code}">Join</button>
    `;
    li.querySelector('button').addEventListener('click', () => {
      els.joinCode.value = session.code;
      els.joinGame.click();
    });
    els.openList.appendChild(li);
  });
}

function renderGameView() {
  els.lobbySection.classList.add('hidden');
  els.gameSection.classList.remove('hidden');
  renderGame(state.session);
}

function renderGame(session) {
  if (!session) return;
  els.shareCode.textContent = session.code;
  els.shareLink.value = `${location.origin}${location.pathname}?session=${session.code}`;

  const host = session.hostName || 'Host';
  const guest = session.guestName || 'Waiting...';
  els.playersLine.innerHTML = `
    <div class="chip">You: ${state.playerName} (${state.symbol || '?'})</div>
    <div class="chip">Host: ${host} (${session.symbols.host})</div>
    <div class="chip">Guest: ${guest} (${session.symbols.guest})</div>
    <div class="chip">Status: ${session.status}</div>
  `;

  const board = session.board || Array(9).fill('');
  els.board.innerHTML = '';
  board.forEach((cell, idx) => {
    const btn = document.createElement('button');
    btn.className = 'cell';
    btn.textContent = cell;
    const isTurn = session.nextPlayer === state.role && session.status === 'in_progress';
    const openCell = !cell;
    if (!isTurn || !openCell) {
      btn.classList.add('disabled');
    }
    btn.addEventListener('click', () => handleMove(idx, btn));
    els.board.appendChild(btn);
  });

  let statusText = '';
  if (session.status === 'waiting') {
    statusText = 'Waiting for an opponent to join...';
  } else if (session.status === 'in_progress') {
    statusText =
      session.nextPlayer === state.role
        ? 'Your move!'
        : session.nextPlayer === 'none'
        ? 'Please wait...'
        : "Opponent's move";
  } else if (session.status === 'finished') {
    if (session.winner === 'draw') {
      statusText = 'It is a draw. Rematch?';
    } else if (session.winner === state.role) {
      statusText = 'You won! 🎉';
    } else {
      statusText = 'Opponent won this round.';
    }
  }
  els.statusLine.textContent = statusText;
}

async function handleMove(cell, btn) {
  if (btn.classList.contains('disabled')) return;
  const res = await api('move', {
    code: state.sessionCode,
    playerToken: state.playerToken,
    cell,
  });
  if (res?.session) {
    state.session = res.session;
    renderGame(res.session);
  }
}

function startPolling() {
  if (state.pollTimer) clearInterval(state.pollTimer);
  state.pollTimer = setInterval(pollSession, 1200);
}

async function pollSession() {
  if (!state.sessionCode || !state.playerToken) return;
  const params = new URLSearchParams({
    action: 'poll',
    code: state.sessionCode,
    playerToken: state.playerToken,
    since: state.lastTimestamp.toString(),
  });
  const res = await fetch(`${API}?${params.toString()}`)
    .then((r) => r.json())
    .catch(() => null);
  if (!res) return;
  if (res.stale) return;
  if (res.timestamp) state.lastTimestamp = res.timestamp;
  if (res.session) {
    state.session = res.session;
    renderGame(res.session);
  }
}

async function api(action, body = {}) {
  const res = await fetch(`${API}?action=${action}`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(body),
  }).catch(() => null);
  if (!res) {
    toast('Network hiccup. Try again.', true);
    return null;
  }
  return res.json();
}

function updateQuery(code) {
  const url = new URL(location.href);
  url.searchParams.set('session', code);
  history.replaceState({}, '', url.toString());
}

function toast(message, isError = false) {
  if (!els.toast) return;
  els.toast.textContent = message;
  els.toast.classList.toggle('bad', isError);
  els.toast.classList.add('visible');
  setTimeout(() => els.toast.classList.remove('visible'), 2200);
}

