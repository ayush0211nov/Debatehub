import { useMemo } from 'react';

const AVATAR_COLORS = [
    '#ff2d75', '#00d4ff', '#b44aff', '#00ff88',
    '#ff8c00', '#ffd700', '#ff6b6b', '#4ecdc4',
];

export default function SpinWheel({
    players,
    spinData,
    spinning,
    onSpin,
    canSpin,
    gameMode,
    isMyTurn,
    onChoosePlayer,
    currentPlayerId,
}) {
    const RADIUS_PERCENT = 40; // % of container

    const playerPositions = useMemo(() => {
        return players.map((player, i) => {
            const angle = (i / players.length) * 2 * Math.PI - Math.PI / 2;
            const x = 50 + RADIUS_PERCENT * Math.cos(angle);
            const y = 50 + RADIUS_PERCENT * Math.sin(angle);
            return { ...player, x, y, index: i };
        });
    }, [players]);

    const arrowStyle = useMemo(() => {
        if (spinning && spinData) {
            return {
                transform: `translate(-50%, -100%) rotate(${spinData.finalAngle}deg)`,
                transition: `transform ${spinData.duration}ms cubic-bezier(0.2, 0.8, 0.3, 1)`,
            };
        }
        if (spinData && !spinning) {
            return {
                transform: `translate(-50%, -100%) rotate(${spinData.finalAngle}deg)`,
                transition: 'none',
            };
        }
        return {
            transform: 'translate(-50%, -100%) rotate(0deg)',
            transition: 'none',
        };
    }, [spinning, spinData]);

    const showSpinButton = gameMode !== 'playerChooses' && canSpin;
    const showChooseHint = gameMode === 'playerChooses' && isMyTurn && !spinning;

    return (
        <div className="spin-container">
            {/* Ring */}
            <div className="wheel-ring" />

            {/* Players arranged in circle */}
            {playerPositions.map((p, i) => {
                const isSelected = spinData?.selectedPlayerId === p.id && !spinning;
                const isClickable = gameMode === 'playerChooses' && isMyTurn && !spinning && p.id !== currentPlayerId;

                return (
                    <div
                        key={p.id}
                        className={`wheel-player ${isSelected ? 'selected' : ''}`}
                        style={{
                            left: `${p.x}%`,
                            top: `${p.y}%`,
                            cursor: isClickable ? 'pointer' : 'default',
                        }}
                        onClick={() => isClickable && onChoosePlayer(p.id)}
                    >
                        <div
                            className="wheel-player-dot"
                            style={{
                                background: AVATAR_COLORS[i % AVATAR_COLORS.length],
                                boxShadow: isSelected
                                    ? `0 0 20px ${AVATAR_COLORS[i % AVATAR_COLORS.length]}80`
                                    : 'none',
                            }}
                        >
                            {p.nickname[0].toUpperCase()}
                        </div>
                        <span className="wheel-player-name">{p.nickname}</span>
                    </div>
                );
            })}

            {/* Spinning Arrow */}
            {gameMode !== 'playerChooses' && (
                <div className="spin-arrow" style={arrowStyle} />
            )}

            {/* Center Button */}
            {showSpinButton && (
                <button
                    className="spin-center-btn"
                    onClick={onSpin}
                    disabled={!canSpin}
                >
                    SPIN
                </button>
            )}

            {spinning && (
                <div
                    className="spin-center-btn"
                    style={{ background: 'rgba(255 255 255 / 0.1)', cursor: 'default', pointerEvents: 'none' }}
                >
                    🌀
                </div>
            )}

            {!showSpinButton && !spinning && gameMode !== 'playerChooses' && (
                <div
                    className="spin-center-btn"
                    style={{ background: 'rgba(255 255 255 / 0.06)', cursor: 'default', pointerEvents: 'none', fontSize: '1.5rem' }}
                >
                    🎯
                </div>
            )}

            {gameMode === 'playerChooses' && (
                <div
                    className="spin-center-btn"
                    style={{
                        background: isMyTurn
                            ? 'linear-gradient(135deg, var(--neon-green), var(--neon-blue))'
                            : 'rgba(255 255 255 / 0.06)',
                        cursor: 'default',
                        pointerEvents: 'none',
                        fontSize: isMyTurn ? '0.7rem' : '1.5rem',
                    }}
                >
                    {isMyTurn ? 'PICK!' : '👆'}
                </div>
            )}
        </div>
    );
}
