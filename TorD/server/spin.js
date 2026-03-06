/**
 * Server-side spin logic.
 * Determines the selected player and generates animation parameters.
 */

function getNextPlayer(room) {
    const { players, gameMode, currentTurnIndex } = room;

    if (gameMode === 'sequential') {
        const nextIndex = currentTurnIndex % players.length;
        room.currentTurnIndex = nextIndex + 1;
        return { selectedPlayer: players[nextIndex], selectedIndex: nextIndex };
    }

    if (gameMode === 'random') {
        const randomIndex = Math.floor(Math.random() * players.length);
        room.currentTurnIndex = randomIndex + 1;
        return { selectedPlayer: players[randomIndex], selectedIndex: randomIndex };
    }

    // playerChooses — handled client side, this is fallback
    return null;
}

function generateSpinData(room) {
    const result = getNextPlayer(room);
    if (!result) return null;

    const { selectedPlayer, selectedIndex } = result;
    const playerCount = room.players.length;

    // Calculate target angle for the arrow
    const sliceAngle = 360 / playerCount;
    const targetAngle = sliceAngle * selectedIndex;

    // Add random extra rotations (3-6 full spins)
    const extraSpins = (Math.floor(Math.random() * 4) + 3) * 360;
    const finalAngle = extraSpins + targetAngle;

    // Spin duration 3-5 seconds
    const duration = 3000 + Math.random() * 2000;

    room.selectedPlayerId = selectedPlayer.id;
    room.currentPlayerId = selectedPlayer.id;
    room.roundNumber = (room.roundNumber || 0) + 1;

    return {
        selectedPlayerId: selectedPlayer.id,
        selectedPlayerName: selectedPlayer.nickname,
        selectedIndex,
        finalAngle,
        duration,
        roundNumber: room.roundNumber,
    };
}

module.exports = { getNextPlayer, generateSpinData };
