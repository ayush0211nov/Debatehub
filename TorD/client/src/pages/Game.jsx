import { useState, useEffect, useRef } from 'react';
import { useParams, useNavigate } from 'react-router-dom';
import socket from '../socket';
import SpinWheel from '../components/SpinWheel';
import QuestionModal from '../components/QuestionModal';

const MODE_LABELS = {
    sequential: '🔄 Sequential',
    random: '🎲 Random',
    playerChooses: '👆 Player Chooses',
};

export default function Game() {
    const { roomCode } = useParams();
    const navigate = useNavigate();
    const [room, setRoom] = useState(null);
    const [spinning, setSpinning] = useState(false);
    const [spinData, setSpinData] = useState(null);
    const [selectedPlayer, setSelectedPlayer] = useState(null);
    const [showTruthDare, setShowTruthDare] = useState(false);
    const [question, setQuestion] = useState(null);
    const [error, setError] = useState('');

    const playerId = sessionStorage.getItem('playerId');
    const isHost = room?.hostId === playerId;

    useEffect(() => {
        if (!playerId) {
            navigate('/');
            return;
        }

        // Fetch room state (works for initial nav and page refresh)
        socket.emit('get-room-state', { roomCode, playerId }, (res) => {
            if (res.error) {
                sessionStorage.clear();
                navigate('/');
                return;
            }
            setRoom(res.room);
        });

        const onRoomUpdated = ({ room }) => setRoom(room);
        const onPlayerJoined = ({ room }) => setRoom(room);
        const onPlayerLeft = ({ room }) => setRoom(room);

        const onSpinResult = (data) => {
            setSpinning(true);
            setSpinData(data);

            // After spin animation ends, show truth/dare choice
            setTimeout(() => {
                setSpinning(false);
                setSelectedPlayer(data);
                setShowTruthDare(true);
            }, data.duration + 500);
        };

        const onQuestionRevealed = (data) => {
            setShowTruthDare(false);
            setQuestion(data);
        };

        const onRoundReset = ({ room }) => {
            setRoom(room);
            setSelectedPlayer(null);
            setShowTruthDare(false);
            setQuestion(null);
            setSpinData(null);
        };

        const onKicked = () => {
            sessionStorage.clear();
            navigate('/');
            alert('You were kicked from the room.');
        };

        socket.on('room-updated', onRoomUpdated);
        socket.on('player-joined', onPlayerJoined);
        socket.on('player-left', onPlayerLeft);
        socket.on('spin-result', onSpinResult);
        socket.on('question-revealed', onQuestionRevealed);
        socket.on('round-reset', onRoundReset);
        socket.on('you-were-kicked', onKicked);

        return () => {
            socket.off('room-updated', onRoomUpdated);
            socket.off('player-joined', onPlayerJoined);
            socket.off('player-left', onPlayerLeft);
            socket.off('spin-result', onSpinResult);
            socket.off('question-revealed', onQuestionRevealed);
            socket.off('round-reset', onRoundReset);
            socket.off('you-were-kicked', onKicked);
        };
    }, [roomCode, navigate, playerId]);

    const handleSpin = () => {
        if (spinning) return;
        setError('');
        socket.emit('spin', { roomCode, playerId }, (res) => {
            if (res?.error) setError(res.error);
        });
    };

    const handleChoosePlayer = (targetPlayerId) => {
        if (spinning) return;
        socket.emit('choose-next-player', { roomCode, playerId, targetPlayerId }, (res) => {
            if (res?.error) setError(res.error);
        });
    };

    const handleChooseTruthDare = (type) => {
        socket.emit('choose-truth-dare', { roomCode, type });
    };

    const handleNextRound = () => {
        socket.emit('next-round', { roomCode });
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
                    <p className="subtitle mt-md">Loading game...</p>
                </div>
            </div>
        );
    }

    const isMyTurn = room.gameMode === 'playerChooses' && room.currentPlayerId === playerId;
    const canSpin = (isHost || room.gameMode !== 'playerChooses') && !spinning && !showTruthDare && !question;
    const isSelectedPlayer = selectedPlayer?.selectedPlayerId === playerId;

    return (
        <div className="page" style={{ justifyContent: 'flex-start', paddingTop: '20px' }}>
            <div className="container container-wide flex flex-col gap-lg animate-in">
                {/* Header */}
                <div className="flex justify-between items-center" style={{ flexWrap: 'wrap', gap: '12px' }}>
                    <div>
                        <h2 style={{ fontSize: '1.3rem', fontWeight: 700 }}>
                            🎯 Spin Truth Online
                        </h2>
                        <p style={{ color: 'var(--text-muted)', fontSize: '0.8rem' }}>
                            Room: {roomCode} • {MODE_LABELS[room.gameMode]} • Round {room.roundNumber || 1}
                        </p>
                    </div>
                    <button className="btn btn-outline btn-sm" onClick={handleLeave}>
                        🚪 Leave
                    </button>
                </div>

                {/* Spin Wheel */}
                <SpinWheel
                    players={room.players}
                    spinData={spinData}
                    spinning={spinning}
                    onSpin={handleSpin}
                    canSpin={canSpin}
                    gameMode={room.gameMode}
                    isMyTurn={isMyTurn}
                    onChoosePlayer={handleChoosePlayer}
                    currentPlayerId={playerId}
                />

                {/* Game Mode Info */}
                {room.gameMode === 'playerChooses' && !spinning && !showTruthDare && !question && (
                    <div className="text-center">
                        {isMyTurn ? (
                            <p style={{ color: 'var(--neon-green)', fontWeight: 600 }}>
                                👆 It's your turn! Click on a player to select them.
                            </p>
                        ) : room.currentPlayerId ? (
                            <p style={{ color: 'var(--text-secondary)' }}>
                                Waiting for <strong style={{ color: 'var(--neon-pink)' }}>
                                    {room.players.find(p => p.id === room.currentPlayerId)?.nickname || 'someone'}
                                </strong> to choose...
                            </p>
                        ) : null}
                    </div>
                )}

                {error && (
                    <p className="text-center" style={{ color: 'var(--neon-pink)', fontSize: '0.9rem' }}>{error}</p>
                )}

                {/* Truth or Dare Choice */}
                {showTruthDare && selectedPlayer && (
                    <div className="glass text-center animate-in" style={{ padding: '32px' }}>
                        <p style={{ color: 'var(--text-muted)', fontSize: '0.9rem', marginBottom: '8px' }}>
                            The wheel chose...
                        </p>
                        <p style={{ fontSize: '1.5rem', fontWeight: 700, color: 'var(--neon-pink)', marginBottom: '24px' }}>
                            🎯 {selectedPlayer.selectedPlayerName}
                        </p>

                        {isSelectedPlayer ? (
                            <div className="flex gap-md justify-center" style={{ flexWrap: 'wrap' }}>
                                <button className="btn btn-truth" onClick={() => handleChooseTruthDare('truth')}>
                                    💬 Truth
                                </button>
                                <button className="btn btn-dare" onClick={() => handleChooseTruthDare('dare')}>
                                    🔥 Dare
                                </button>
                            </div>
                        ) : (
                            <p style={{ color: 'var(--text-secondary)' }}>
                                Waiting for {selectedPlayer.selectedPlayerName} to choose...
                            </p>
                        )}
                    </div>
                )}

                {/* Question Display */}
                {question && (
                    <QuestionModal
                        question={question}
                        onNext={handleNextRound}
                        isHost={isHost}
                    />
                )}

                {/* Player List (compact) */}
                <div className="glass" style={{ padding: '16px' }}>
                    <p className="label mb-sm">Players</p>
                    <div className="flex gap-sm" style={{ flexWrap: 'wrap' }}>
                        {room.players.map((p, i) => (
                            <div
                                key={p.id}
                                style={{
                                    display: 'flex',
                                    alignItems: 'center',
                                    gap: '6px',
                                    padding: '6px 12px',
                                    borderRadius: 'var(--radius-full)',
                                    background: selectedPlayer?.selectedPlayerId === p.id
                                        ? 'rgba(255 45 117 / 0.15)'
                                        : 'rgba(255 255 255 / 0.04)',
                                    border: `1px solid ${selectedPlayer?.selectedPlayerId === p.id ? 'var(--neon-pink)' : 'transparent'}`,
                                    fontSize: '0.85rem',
                                }}
                            >
                                <div
                                    style={{
                                        width: '24px',
                                        height: '24px',
                                        borderRadius: '50%',
                                        background: ['#ff2d75', '#00d4ff', '#b44aff', '#00ff88', '#ff8c00', '#ffd700', '#ff6b6b', '#4ecdc4'][i % 8],
                                        display: 'flex',
                                        alignItems: 'center',
                                        justifyContent: 'center',
                                        fontSize: '0.7rem',
                                        fontWeight: 700,
                                    }}
                                >
                                    {p.nickname[0].toUpperCase()}
                                </div>
                                <span style={{ color: p.id === playerId ? 'var(--neon-blue)' : 'var(--text-secondary)' }}>
                                    {p.nickname}
                                </span>
                                {p.isHost && <span style={{ fontSize: '0.7rem' }}>👑</span>}
                            </div>
                        ))}
                    </div>
                </div>
            </div>
        </div>
    );
}
