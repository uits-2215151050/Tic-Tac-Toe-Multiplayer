# TicTacGo - Multiplayer Tic-Tac-Toe

TicTacGo is a real-time, turn-based multiplayer Tic-Tac-Toe game built with PHP and vanilla JavaScript. It allows players to create game rooms, share session codes, and play against each other without any installations or logins required.

## Features

- **No Registration Required**: Jump in with just a name and start playing instantly.
- **Real-Time Gameplay**: Polling-based updates ensure smooth, synchronous gameplay.
- **Session-Based Rooms**: Create private rooms with unique codes for secure, invite-only games.
- **Cross-Platform**: Works on any device with a modern web browser.
- **Turn-Based Mechanics**: Classic Tic-Tac-Toe rules with enforced turn order.
- **Game State Persistence**: All games are stored in a lightweight SQLite database.
- **Responsive Design**: Clean, mobile-friendly interface.

## Installation

### Prerequisites

- PHP 8.0 or higher
- A web server (Apache, Nginx, or built-in PHP server)
- SQLite3 extension enabled in PHP

### Setup

1. Clone or download the project files to your web server's document root.

2. Ensure the `storage/` directory is writable by the web server:
   ```bash
   chmod 775 storage/
   ```

3. The application will automatically create the SQLite database and run migrations on first access.

4. Point your web server to the `public/` directory as the document root, or use PHP's built-in server:
   ```bash
   cd public/
   php -S localhost:8000
   ```

5. Open your browser and navigate to `http://localhost:8000` (adjust port as needed).

## Usage

### Starting a Game

1. Enter your gamer tag in the "Tell us your name" field.
2. Click "Create a room" to generate a new game session.
3. Share the displayed session code with your opponent.

### Joining a Game

1. Enter your gamer tag.
2. Either:
   - Paste the session code in the "Enter session code" field and click "Join".
   - Select from the list of open tables.

### Playing

- Players take turns placing X's and O's on the 3x3 grid.
- The game detects wins, losses, and draws automatically.
- Real-time updates show opponent moves instantly.

## Architecture

### Backend (PHP)

- **`lib/bootstrap.php`**: Application bootstrap, database connection, and migrations.
- **`lib/game.php`**: Core game logic, session management, and move validation.
- **`public/api.php`**: RESTful API endpoints for client-server communication.

### Frontend (JavaScript)

- **`public/index.php`**: Main HTML page with embedded CSS and JS.
- **`public/assets/app.css`**: Styling for the user interface.
- **`public/assets/app.js`**: Client-side logic for game interaction and API calls.

### Database

- SQLite database stored in `storage/app.sqlite`.
- Single table `sessions` manages game state, players, and moves.

## API Endpoints

The API is accessible via `public/api.php?action=<action>`.

### Create Session
- **Method**: POST
- **Action**: `create`
- **Payload**: `{"name": "PlayerName"}`
- **Response**: Session data and player token

### List Open Sessions
- **Method**: GET
- **Action**: `list`
- **Response**: Array of open game sessions

### Join Session
- **Method**: POST
- **Action**: `join`
- **Payload**: `{"code": "ABC123", "name": "PlayerName"}`
- **Response**: Session data and player token

### Resume Session
- **Method**: POST
- **Action**: `resume`
- **Payload**: `{"code": "ABC123", "playerToken": "token"}`
- **Response**: Current session state

### Poll for Updates
- **Method**: GET
- **Action**: `poll`
- **Parameters**: `code=ABC123&playerToken=token&since=timestamp`
- **Response**: Updated session data or stale indicator

### Make Move
- **Method**: POST
- **Action**: `move`
- **Payload**: `{"code": "ABC123", "playerToken": "token", "cell": 4}`
- **Response**: Updated session data

## Technologies Used

- **Backend**: PHP 8.0+, SQLite
- **Frontend**: HTML5, CSS3, Vanilla JavaScript (ES6+)
- **Database**: SQLite 3
- **Architecture**: RESTful API with polling for real-time updates

## Security Considerations

- Player tokens are randomly generated and stored securely.
- Session codes are short, human-readable identifiers.
- No sensitive data is stored; games are ephemeral.
- CORS headers allow cross-origin requests for flexibility.

## Contributing

1. Fork the repository.
2. Create a feature branch.
3. Make your changes.
4. Test thoroughly.
5. Submit a pull request.

## License

This project is open source and available under the MIT License.

## Troubleshooting

- **Database Issues**: Ensure the `storage/` directory is writable.
- **PHP Errors**: Check PHP version and SQLite extension.
- **Connection Problems**: Verify web server configuration and CORS settings.

For more help, check the code comments or open an issue in the repository.
