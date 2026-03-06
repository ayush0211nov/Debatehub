const { v4: uuidv4 } = require('uuid');

// In-memory room storage
const rooms = new Map();

function generateRoomCode() {
  const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
  let code = '';
  for (let i = 0; i < 6; i++) {
    code += chars.charAt(Math.floor(Math.random() * chars.length));
  }
  return code;
}

function createRoom(hostNickname, hostSocketId) {
  let roomCode = generateRoomCode();
  while (rooms.has(roomCode)) {
    roomCode = generateRoomCode();
  }

  const hostId = uuidv4();
  const room = {
    roomCode,
    hostId,
    players: [
      {
        id: hostId,
        socketId: hostSocketId,
        nickname: hostNickname,
        isHost: true,
      },
    ],
    gameMode: 'sequential', // sequential | random | playerChooses
    gameStarted: false,
    currentTurnIndex: 0,
    currentPlayerId: null,
    selectedPlayerId: null,
    currentQuestion: null,
    currentType: null,
    roundNumber: 0,
  };

  rooms.set(roomCode, room);
  return { roomCode, room, playerId: hostId };
}

function joinRoom(roomCode, nickname, socketId) {
  const room = rooms.get(roomCode);
  if (!room) return { error: 'Room not found' };
  if (room.gameStarted) return { error: 'Game already in progress' };
  if (room.players.length >= 12) return { error: 'Room is full (max 12)' };
  if (room.players.some((p) => p.nickname.toLowerCase() === nickname.toLowerCase())) {
    return { error: 'Nickname already taken in this room' };
  }

  const playerId = uuidv4();
  room.players.push({
    id: playerId,
    socketId,
    nickname,
    isHost: false,
  });

  return { room, playerId };
}

function leaveRoom(roomCode, playerId) {
  const room = rooms.get(roomCode);
  if (!room) return null;

  room.players = room.players.filter((p) => p.id !== playerId);

  if (room.players.length === 0) {
    rooms.delete(roomCode);
    return { deleted: true };
  }

  // Reassign host if host left
  if (room.hostId === playerId) {
    room.hostId = room.players[0].id;
    room.players[0].isHost = true;
  }

  // Fix turn index
  if (room.currentTurnIndex >= room.players.length) {
    room.currentTurnIndex = 0;
  }

  return { room };
}

function kickPlayer(roomCode, hostId, targetId) {
  const room = rooms.get(roomCode);
  if (!room) return { error: 'Room not found' };
  if (room.hostId !== hostId) return { error: 'Only host can kick players' };
  if (hostId === targetId) return { error: 'Cannot kick yourself' };

  const target = room.players.find((p) => p.id === targetId);
  if (!target) return { error: 'Player not found' };

  room.players = room.players.filter((p) => p.id !== targetId);

  if (room.currentTurnIndex >= room.players.length) {
    room.currentTurnIndex = 0;
  }

  return { room, kickedSocketId: target.socketId };
}

function getRoom(roomCode) {
  return rooms.get(roomCode) || null;
}

function setGameMode(roomCode, hostId, mode) {
  const room = rooms.get(roomCode);
  if (!room) return { error: 'Room not found' };
  if (room.hostId !== hostId) return { error: 'Only host can change mode' };
  if (!['sequential', 'random', 'playerChooses'].includes(mode)) {
    return { error: 'Invalid game mode' };
  }
  room.gameMode = mode;
  return { room };
}

function startGame(roomCode, hostId) {
  const room = rooms.get(roomCode);
  if (!room) return { error: 'Room not found' };
  if (room.hostId !== hostId) return { error: 'Only host can start the game' };
  if (room.players.length < 2) return { error: 'Need at least 2 players' };

  room.gameStarted = true;
  room.currentTurnIndex = 0;
  room.currentPlayerId = room.players[0].id;
  room.roundNumber = 1;
  return { room };
}

function updatePlayerSocket(roomCode, playerId, newSocketId) {
  const room = rooms.get(roomCode);
  if (!room) return null;
  const player = room.players.find((p) => p.id === playerId);
  if (player) player.socketId = newSocketId;
  return room;
}

module.exports = {
  rooms,
  createRoom,
  joinRoom,
  leaveRoom,
  kickPlayer,
  getRoom,
  setGameMode,
  startGame,
  updatePlayerSocket,
};
