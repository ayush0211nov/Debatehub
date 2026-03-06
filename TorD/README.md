# 🎯 Spin Truth Online

A real-time multiplayer **Truth & Dare** web game where friends can play together from different locations.

## 🚀 Features

- **Room System** — Create/join rooms with unique codes
- **Real-time Sync** — All players see the same game state (Socket.io)
- **Spinning Wheel** — Animated wheel with server-controlled results
- **3 Game Modes** — Sequential, Random, Player Chooses Next
- **Truth & Dare** — Random questions shown to all players
- **Admin Panel** — Add/edit/delete questions (password-protected)
- **Dark Neon UI** — Glassmorphism design, responsive & mobile-friendly

## 📂 Project Structure

```
TorD/
├── server/              # Node.js + Express + Socket.io backend
│   ├── index.js         # Server entry point
│   ├── rooms.js         # Room management logic
│   ├── spin.js          # Spin wheel logic
│   ├── questions.js     # Question CRUD & storage
│   ├── socketHandlers.js # Socket.io event handlers
│   ├── adminRoutes.js   # Admin REST API
│   └── data/
│       └── questions.json # Truth & Dare questions
├── client/              # React + Vite frontend
│   └── src/
│       ├── App.jsx
│       ├── socket.js
│       ├── pages/
│       │   ├── Home.jsx
│       │   ├── Lobby.jsx
│       │   ├── Game.jsx
│       │   └── Admin.jsx
│       └── components/
│           ├── SpinWheel.jsx
│           └── QuestionModal.jsx
└── README.md
```

## 🛠 How to Install

### Prerequisites
- [Node.js](https://nodejs.org/) (v18+)

### 1. Clone & Install

```bash
# Install server dependencies
cd server
npm install

# Install client dependencies
cd ../client
npm install
```

## ▶️ How to Run Locally

### Start the backend (port 3001):
```bash
cd server
npm run dev
```

### Start the frontend (port 5173):
```bash
cd client
npm run dev
```

Open http://localhost:5173 in your browser.

## 🔐 Admin Panel

- Navigate to `/admin` in the app
- Default password: `admin123`
- Set custom password via env: `ADMIN_PASSWORD=yourpassword`

## 🌐 Deployment

### Frontend → Vercel
```bash
cd client
npm run build
# Deploy the `dist/` folder to Vercel
```

### Backend → Render or Railway
- Set `PORT` environment variable
- Set `CLIENT_URL` to your Vercel URL for CORS
- Set `ADMIN_PASSWORD` for production

### Environment Variables

| Variable | Default | Description |
|----------|---------|-------------|
| `PORT` | `3001` | Server port |
| `CLIENT_URL` | `*` | Frontend URL for CORS |
| `ADMIN_PASSWORD` | `admin123` | Admin panel password |
| `VITE_SERVER_URL` | `http://localhost:3001` | Backend URL (client) |

## 🎮 How to Play

1. One player creates a room and shares the code
2. Friends join with the room code and a nickname
3. Host picks a game mode and starts the game
4. Spin the wheel to select a player
5. Selected player chooses Truth or Dare
6. Everyone sees the question — complete it and move on!
