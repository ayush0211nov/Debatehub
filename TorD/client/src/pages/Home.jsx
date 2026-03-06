import { useState } from 'react';
import { useNavigate } from 'react-router-dom';
import socket from '../socket';

const AVATAR_COLORS = [
    '#ff2d75', '#00d4ff', '#b44aff', '#00ff88',
    '#ff8c00', '#ffd700', '#ff6b6b', '#4ecdc4',
];

export default function Home() {
    const [nickname, setNickname] = useState('');
    const [roomCode, setRoomCode] = useState('');
    const [mode, setMode] = useState('menu'); // menu | create | join
    const [error, setError] = useState('');
    const [loading, setLoading] = useState(false);
    const navigate = useNavigate();

    const handleCreate = () => {
        if (!nickname.trim()) return setError('Enter a nickname');
        if (nickname.trim().length > 16) return setError('Nickname max 16 characters');
        setLoading(true);
        setError('');

        socket.emit('create-room', { nickname: nickname.trim() }, (res) => {
            setLoading(false);
            if (res.error) return setError(res.error);
            sessionStorage.setItem('playerId', res.playerId);
            sessionStorage.setItem('roomCode', res.roomCode);
            sessionStorage.setItem('nickname', nickname.trim());
            navigate(`/room/${res.roomCode}`);
        });
    };

    const handleJoin = () => {
        if (!nickname.trim()) return setError('Enter a nickname');
        if (!roomCode.trim()) return setError('Enter a room code');
        if (nickname.trim().length > 16) return setError('Nickname max 16 characters');
        setLoading(true);
        setError('');

        socket.emit('join-room', { roomCode: roomCode.trim().toUpperCase(), nickname: nickname.trim() }, (res) => {
            setLoading(false);
            if (res.error) return setError(res.error);
            sessionStorage.setItem('playerId', res.playerId);
            sessionStorage.setItem('roomCode', roomCode.trim().toUpperCase());
            sessionStorage.setItem('nickname', nickname.trim());
            navigate(`/room/${roomCode.trim().toUpperCase()}`);
        });
    };

    return (
        <div className="page">
            <div className="container flex flex-col items-center gap-xl">
                {/* Logo */}
                <div className="animate-in" style={{ animationDelay: '0.1s' }}>
                    <div style={{ fontSize: '4rem', marginBottom: '8px', textAlign: 'center' }}>🎯</div>
                    <h1 className="title">Spin Truth<br />Online</h1>
                    <p className="subtitle mt-sm">Real-time Truth & Dare with friends</p>
                </div>

                {/* Main Card */}
                <div className="glass animate-in" style={{ padding: '32px', width: '100%', maxWidth: '420px', animationDelay: '0.2s' }}>
                    {mode === 'menu' && (
                        <div className="flex flex-col gap-md">
                            <button className="btn btn-primary w-full" onClick={() => setMode('create')}>
                                🎉 Create Room
                            </button>
                            <button className="btn btn-secondary w-full" onClick={() => setMode('join')}>
                                🚪 Join Room
                            </button>
                            <button
                                className="btn btn-outline w-full"
                                onClick={() => navigate('/admin')}
                            >
                                ⚙️ Admin Panel
                            </button>
                        </div>
                    )}

                    {mode === 'create' && (
                        <div className="flex flex-col gap-md">
                            <div>
                                <p className="label">Your Nickname</p>
                                <input
                                    className="input"
                                    placeholder="Enter your name..."
                                    value={nickname}
                                    onChange={(e) => setNickname(e.target.value)}
                                    maxLength={16}
                                    onKeyDown={(e) => e.key === 'Enter' && handleCreate()}
                                    autoFocus
                                />
                            </div>

                            {error && <p style={{ color: 'var(--neon-pink)', fontSize: '0.9rem' }}>{error}</p>}

                            <button
                                className="btn btn-primary w-full"
                                onClick={handleCreate}
                                disabled={loading}
                            >
                                {loading ? '⏳ Creating...' : '🎉 Create Room'}
                            </button>
                            <button className="btn btn-outline w-full btn-sm" onClick={() => { setMode('menu'); setError(''); }}>
                                ← Back
                            </button>
                        </div>
                    )}

                    {mode === 'join' && (
                        <div className="flex flex-col gap-md">
                            <div>
                                <p className="label">Your Nickname</p>
                                <input
                                    className="input"
                                    placeholder="Enter your name..."
                                    value={nickname}
                                    onChange={(e) => setNickname(e.target.value)}
                                    maxLength={16}
                                    autoFocus
                                />
                            </div>
                            <div>
                                <p className="label">Room Code</p>
                                <input
                                    className="input"
                                    placeholder="e.g. ABC123"
                                    value={roomCode}
                                    onChange={(e) => setRoomCode(e.target.value.toUpperCase())}
                                    maxLength={6}
                                    style={{ letterSpacing: '0.2em', textTransform: 'uppercase' }}
                                    onKeyDown={(e) => e.key === 'Enter' && handleJoin()}
                                />
                            </div>

                            {error && <p style={{ color: 'var(--neon-pink)', fontSize: '0.9rem' }}>{error}</p>}

                            <button
                                className="btn btn-secondary w-full"
                                onClick={handleJoin}
                                disabled={loading}
                            >
                                {loading ? '⏳ Joining...' : '🚪 Join Room'}
                            </button>
                            <button className="btn btn-outline w-full btn-sm" onClick={() => { setMode('menu'); setError(''); }}>
                                ← Back
                            </button>
                        </div>
                    )}
                </div>

                {/* Floating emojis decoration */}
                <div style={{ position: 'fixed', bottom: '20px', right: '20px', fontSize: '2rem', opacity: 0.3 }}
                    className="animate-float">
                    🎲
                </div>
                <div style={{ position: 'fixed', top: '20%', left: '5%', fontSize: '1.5rem', opacity: 0.2, animationDelay: '1s' }}
                    className="animate-float">
                    ✨
                </div>
            </div>
        </div>
    );
}
