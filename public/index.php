<?php
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TicTacGo — Multiplayer Tic-Tac-Toe</title>
    <link rel="stylesheet" href="assets/app.css">
</head>
<body>
    <div class="app">
        <header class="hero">
            <div class="logo">
                <div class="logo-badge">XO</div>
                <div>TicTacGo</div>
            </div>
            <div class="pill">Realtime remote battles · Ready in seconds</div>
        </header>

        <div class="grid two-col" style="margin-top: 18px;">
            <section class="card">
                <h2>Step 1 · Tell us your name</h2>
                <p class="muted">No logins. Just jump in, share a code, and play.</p>
                <div class="actions">
                    <input id="playerName" class="input" type="text" placeholder="Your gamer tag" />
                    <button id="saveName" class="button">Save</button>
                </div>
                <div id="toast" class="toast muted small"></div>
            </section>

            <section id="lobbySection" class="card">
                <h2>Step 2 · Create or join</h2>
                <div class="actions">
                    <button id="createGame" class="button">Create a room</button>
                    <input id="joinCode" class="input" type="text" placeholder="Enter session code" />
                    <button id="joinGame" class="button secondary">Join</button>
                </div>
                <h3 style="margin-top: 16px;">Open tables</h3>
                <ul id="openList" class="list"></ul>
            </section>
        </div>

        <section id="gameSection" class="card hidden" style="margin-top: 22px;">
            <div class="flex-between">
                <div>
                    <h2>Game Room</h2>
                    <div class="muted small">Share this code with your friend</div>
                    <div class="chips" style="margin-top: 8px;">
                        <div class="chip">Code: <span id="shareCode" class="highlight"></span></div>
                        <input id="shareLink" class="input small" readonly />
                    </div>
                </div>
                <div class="status-pill" id="statusLine">Setting up...</div>
            </div>

            <div class="banner" style="margin-top: 14px;">
                <div id="playersLine" class="chips"></div>
                <div class="muted small">Turn-based, realtime sync, zero installs</div>
            </div>

            <div class="board" id="board" aria-label="Tic Tac Toe board"></div>
        </section>
    </div>
    <script src="assets/app.js"></script>
</body>
</html>

