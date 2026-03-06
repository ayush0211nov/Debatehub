import { useState, useEffect, useCallback } from 'react';
import { useParams, useNavigate } from 'react-router-dom';
import socket from '../socket';

const AVATAR_COLORS = [
    '#ff2d75', '#00d4ff', '#b44aff', '#00ff88',
    '#ff8c00', '#ffd700', '#ff6b6b', '#4ecdc4',
];

const MODE_LABELS = {
    sequential: '🔄 Sequential',
    random: '🎲 Random',
    playerChooses: '👆 Player Chooses',
};

export default function Lobby() {
    const { roomCode } = useParams();
    const navigate = useNavigate();
    const [room, setRoom] = useState(null);
    const [copied, setCopied] = useState(false);
    const [error, setError] = useState('');

    const playerId = sessionStorage.getItem('playerId');
    const isHost = room?.hostId === playerId;

    useEffect(() => {
        if (!playerId) {
            navigate('/');
            return;
        }

        const onRoomUpdated = ({ room }) => setRoom(room);
        const onPlayerJoined = ({ room }) => setRoom(room);
        const onPlayerLeft = ({ room }) => setRoom(room);
        const onGameStarted = ({ room }) => {
            setRoom(room);
            navigate(`/game/${roomCode}`);
        };
        const onKicked = () => {
            sessionStorage.clear();
            navigate('/');
            alert('You were kicked from the room.');
        };

        socket.on('room-updated', onRoomUpdated);
        socket.on('player-joined', onPlayerJoined);
        socket.on('player-left', onPlayerLeft);
        socket.on('game-started', onGameStarted);
        socket.on('you-were-kicked', onKicked);

        // Fetch current room state (works for both initial nav and page refresh)
        socket.emit('get-room-state', { roomCode, playerId }, (res) => {
            if (res.error) {
                // If not in room, try to rejoin
                socket.emit('join-room', { roomCode, nickname: sessionStorage.getItem('nickname') }, (joinRes) => {
                    if (joinRes.error) {
                        sessionStorage.clear();
                        navigate('/');
                        return;
                    }
                    setRoom(joinRes.room);
                    if (joinRes.playerId) sessionStorage.setItem('playerId', joinRes.playerId);
                });
                return;
            }
            setRoom(res.room);
        });

        return () => {
            socket.off('room-updated', onRoomUpdated);
            socket.off('player-joined', onPlayerJoined);
            socket.off('player-left', onPlayerLeft);
            socket.off('game-started', onGameStarted);
            socket.off('you-were-kicked', onKicked);
        };
    }, [roomCode, navigate, playerId]);

    const handleCopy = () => {
        navigator.clipboard.writeText(roomCode);
        setCopied(true);
        setTimeout(() => setCopied(false), 2000);
    };

    const handleSetMode = (mode) => {
        socket.emit('set-game-mode', { roomCode, playerId, mode }, (res) => {
            if (res?.error) setError(res.error);
        });
    };

    const handleStart = () => {
        socket.emit('start-game', { roomCode, playerId }, (res) => {
            if (res?.error) setError(res.error);
        });
    };

    const handleKick = (targetId) => {
        socket.emit('kick-player', { roomCode, hostId: playerId, targetId }, (res) => {
            if (res?.error) setError(res.error);
        });
    };

    const handleLeave = () => {
        socket.emit('leave-room', { roomCode, playerId });
        sessionStorage.clear();
        navigate('/');
    };

    if (!room) {
        return (
            <div className="page">
                <div className="container text-center">
                    <div style={{ fontSize: '2rem' }} className="animate-float">⏳</div>
                    <p className="subtitle mt-md">Connecting to room...</p>
                </div>
            </div>
        );
    }

    // If game already started, redirect to game
    if (room.gameStarted) {
        navigate(`/game/${roomCode}`);
        return null;
    }

    return (
        <div className="page">
            <div className="container flex flex-col gap-lg animate-in">
                {/* Header */}
                <div className="text-center">
                    <p className="subtitle mb-sm">Room Code</p>
                    <div className="room-code-display" onClick={handleCopy} title="Click to copy">
                        {roomCode}
                    </div>
                    {copied && (
                        <p style={{ color: 'var(--neon-green)', fontSize: '0.85rem', marginTop: '6px' }}>
                            ✅ Copied!
                        </p>
                    )}
                </div>

                {/* Players */}
                <div className="glass" style={{ padding: '24px' }}>
                    <p className="label mb-md">
                        Players ({room.players.length}/12)
                    </p>
                    <div className="flex flex-col gap-sm">
                        {room.players.map((player, i) => (
                            <div key={player.id} className={`player-card ${player.isHost ? 'is-host' : ''}`}>
                                <div
                                    className="player-avatar"
                                    style={{ background: AVATAR_COLORS[i % AVATAR_COLORS.length] }}
                                >
                                    {player.nickname[0].toUpperCase()}
                                </div>
                                <div style={{ flex: 1 }}>
                                    <span className="player-name">{player.nickname}</span>
                                </div>
                                {player.isHost && (
                                    <span className="player-badge badge-host">👑 Host</span>
                                )}
                                {player.id === playerId && (
                                    <span className="player-badge badge-you">You</span>
                                )}
                                {isHost && player.id !== playerId && (
                                    <button
                                        className="btn btn-danger btn-sm"
                                        onClick={() => handleKick(player.id)}
                                        style={{ padding: '4px 12px', fontSize: '0.75rem' }}
                                    >
                                        Kick
                                    </button>
                                )}
                            </div>
                        ))}
                    </div>
                </div>

                {/* Game Mode (host only) */}
                {isHost && (
                    <div className="glass" style={{ padding: '24px' }}>
                        <p className="label mb-md">Game Mode</p>
                        <div className="mode-selector">
                            {Object.entries(MODE_LABELS).map(([key, label]) => (
                                <button
                                    key={key}
                                    className={`mode-btn ${room.gameMode === key ? 'active' : ''}`}
                                    onClick={() => handleSetMode(key)}
                                >
                                    {label}
                                </button>
                            ))}
                        </div>
                    </div>
                )}

                {!isHost && (
                    <div className="glass text-center" style={{ padding: '16px' }}>
                        <p style={{ color: 'var(--text-secondary)', fontSize: '0.9rem' }}>
                            Mode: <strong style={{ color: 'var(--neon-purple)' }}>{MODE_LABELS[room.gameMode]}</strong>
                        </p>
                    </div>
                )}

                {error && (
                    <p className="text-center" style={{ color: 'var(--neon-pink)', fontSize: '0.9rem' }}>{error}</p>
                )}

                {/* Actions */}
                <div className="flex flex-col gap-sm">
                    {isHost && (
                        <button
                            className="btn btn-primary w-full"
                            onClick={handleStart}
                            disabled={room.players.length < 2}
                        >
                            {room.players.length < 2 ? '⏳ Waiting for players...' : '🚀 Start Game'}
                        </button>
                    )}

                    {!isHost && (
                        <div className="text-center" style={{ padding: '12px' }}>
                            <p style={{ color: 'var(--text-muted)', fontSize: '0.9rem' }}>
                                ⏳ Waiting for host to start the game...
                            </p>
                        </div>
                    )}

                    <button className="btn btn-outline w-full btn-sm" onClick={handleLeave}>
                        🚪 Leave Room
                    </button>
                </div>
            </div>
        </div>
    );
}
