const { getRoom, leaveRoom, kickPlayer, setGameMode, startGame, createRoom, joinRoom } = require('./rooms');
const { generateSpinData } = require('./spin');
const { getRandomQuestion } = require('./questions');

function registerSocketHandlers(io) {
    io.on('connection', (socket) => {
        console.log(`[Socket] Connected: ${socket.id}`);

        // ── Create Room ──
        socket.on('create-room', ({ nickname }, callback) => {
            const { roomCode, room, playerId } = createRoom(nickname, socket.id);
            socket.join(roomCode);
            callback({ roomCode, playerId, room: sanitizeRoom(room) });
            console.log(`[Room] ${nickname} created room ${roomCode}`);
        });

        // ── Join Room ──
        socket.on('join-room', ({ roomCode, nickname }, callback) => {
            const result = joinRoom(roomCode, nickname, socket.id);
            if (result.error) return callback({ error: result.error });

            socket.join(roomCode);
            callback({ playerId: result.playerId, room: sanitizeRoom(result.room) });
            socket.to(roomCode).emit('player-joined', {
                room: sanitizeRoom(result.room),
            });
            console.log(`[Room] ${nickname} joined room ${roomCode}`);
        });

        // ── Get Room State (reconnect without re-joining) ──
        socket.on('get-room-state', ({ roomCode, playerId }, callback) => {
            const room = getRoom(roomCode);
            if (!room) return callback({ error: 'Room not found' });

            const player = room.players.find((p) => p.id === playerId);
            if (!player) return callback({ error: 'Player not in room' });

            // Update socket ID for reconnection
            player.socketId = socket.id;
            socket.join(roomCode);
            callback({ room: sanitizeRoom(room) });
        });

        // ── Leave Room ──
        socket.on('leave-room', ({ roomCode, playerId }) => {
            handleLeave(socket, io, roomCode, playerId);
        });

        // ── Set Game Mode ──
        socket.on('set-game-mode', ({ roomCode, playerId, mode }, callback) => {
            const result = setGameMode(roomCode, playerId, mode);
            if (result.error) return callback?.({ error: result.error });
            io.to(roomCode).emit('room-updated', { room: sanitizeRoom(result.room) });
            callback?.({ success: true });
        });

        // ── Start Game ──
        socket.on('start-game', ({ roomCode, playerId }, callback) => {
            const result = startGame(roomCode, playerId);
            if (result.error) return callback?.({ error: result.error });
            io.to(roomCode).emit('game-started', { room: sanitizeRoom(result.room) });
            callback?.({ success: true });
        });

        // ── Spin ──
        socket.on('spin', ({ roomCode, playerId }, callback) => {
            const room = getRoom(roomCode);
            if (!room) return callback?.({ error: 'Room not found' });
            if (!room.gameStarted) return callback?.({ error: 'Game not started' });

            const spinData = generateSpinData(room);
            if (!spinData) return callback?.({ error: 'Cannot spin in this mode' });

            io.to(roomCode).emit('spin-result', spinData);
            callback?.({ success: true });
        });

        // ── Choose Next Player (playerChooses mode) ──
        socket.on('choose-next-player', ({ roomCode, playerId, targetPlayerId }, callback) => {
            const room = getRoom(roomCode);
            if (!room) return callback?.({ error: 'Room not found' });
            if (room.gameMode !== 'playerChooses') return callback?.({ error: 'Not in player-chooses mode' });

            const target = room.players.find((p) => p.id === targetPlayerId);
            if (!target) return callback?.({ error: 'Target player not found' });

            room.selectedPlayerId = targetPlayerId;
            room.currentPlayerId = targetPlayerId;
            room.roundNumber = (room.roundNumber || 0) + 1;

            const playerCount = room.players.length;
            const selectedIndex = room.players.findIndex((p) => p.id === targetPlayerId);
            const sliceAngle = 360 / playerCount;
            const targetAngle = sliceAngle * selectedIndex;
            const extraSpins = (Math.floor(Math.random() * 4) + 3) * 360;

            io.to(roomCode).emit('spin-result', {
                selectedPlayerId: targetPlayerId,
                selectedPlayerName: target.nickname,
                selectedIndex,
                finalAngle: extraSpins + targetAngle,
                duration: 3000 + Math.random() * 2000,
                roundNumber: room.roundNumber,
            });
            callback?.({ success: true });
        });

        // ── Choose Truth or Dare ──
        socket.on('choose-truth-dare', ({ roomCode, type }, callback) => {
            const room = getRoom(roomCode);
            if (!room) return callback?.({ error: 'Room not found' });

            const question = getRandomQuestion(type);
            room.currentQuestion = question;
            room.currentType = type;

            io.to(roomCode).emit('question-revealed', {
                type,
                question,
                playerId: room.selectedPlayerId,
                playerName: room.players.find((p) => p.id === room.selectedPlayerId)?.nickname,
            });
            callback?.({ success: true });
        });

        // ── Skip / Next Round ──
        socket.on('next-round', ({ roomCode }) => {
            const room = getRoom(roomCode);
            if (!room) return;

            room.currentQuestion = null;
            room.currentType = null;
            room.selectedPlayerId = null;

            io.to(roomCode).emit('round-reset', { room: sanitizeRoom(room) });
        });

        // ── Kick Player ──
        socket.on('kick-player', ({ roomCode, hostId, targetId }, callback) => {
            const result = kickPlayer(roomCode, hostId, targetId);
            if (result.error) return callback?.({ error: result.error });

            // Notify kicked player
            io.to(result.kickedSocketId).emit('you-were-kicked');
            io.to(roomCode).emit('room-updated', { room: sanitizeRoom(result.room) });
            callback?.({ success: true });
        });

        // ── Disconnect ──
        socket.on('disconnect', () => {
            console.log(`[Socket] Disconnected: ${socket.id}`);
            // Find and clean up rooms this socket was in
            const { rooms } = require('./rooms');
            for (const [roomCode, room] of rooms.entries()) {
                const player = room.players.find((p) => p.socketId === socket.id);
                if (player) {
                    handleLeave(socket, io, roomCode, player.id);
                }
            }
        });
    });
}

function handleLeave(socket, io, roomCode, playerId) {
    const result = leaveRoom(roomCode, playerId);
    if (!result) return;

    socket.leave(roomCode);

    if (result.deleted) {
        console.log(`[Room] Room ${roomCode} deleted (empty)`);
    } else {
        io.to(roomCode).emit('player-left', { room: sanitizeRoom(result.room) });
        console.log(`[Room] Player left room ${roomCode}`);
    }
}

function sanitizeRoom(room) {
    return {
        roomCode: room.roomCode,
        hostId: room.hostId,
        players: room.players.map((p) => ({
            id: p.id,
            nickname: p.nickname,
            isHost: p.isHost,
        })),
        gameMode: room.gameMode,
        gameStarted: room.gameStarted,
        currentTurnIndex: room.currentTurnIndex,
        currentPlayerId: room.currentPlayerId,
        selectedPlayerId: room.selectedPlayerId,
        currentQuestion: room.currentQuestion,
        currentType: room.currentType,
        roundNumber: room.roundNumber,
    };
}

module.exports = { registerSocketHandlers };
