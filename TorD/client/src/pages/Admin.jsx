import { useState, useEffect } from 'react';
import { useNavigate } from 'react-router-dom';

const API_URL = import.meta.env.VITE_SERVER_URL || 'http://localhost:3001';

export default function Admin() {
    const navigate = useNavigate();
    const [loggedIn, setLoggedIn] = useState(false);
    const [password, setPassword] = useState('');
    const [token, setToken] = useState('');
    const [questions, setQuestions] = useState({ truths: [], dares: [] });
    const [tab, setTab] = useState('truth');
    const [newQuestion, setNewQuestion] = useState('');
    const [editIndex, setEditIndex] = useState(-1);
    const [editText, setEditText] = useState('');
    const [error, setError] = useState('');
    const [loading, setLoading] = useState(false);

    const handleLogin = async () => {
        setError('');
        setLoading(true);
        try {
            const res = await fetch(`${API_URL}/admin/login`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ password }),
            });
            const data = await res.json();
            if (res.ok) {
                setToken(data.token);
                setLoggedIn(true);
                fetchQuestions(data.token);
            } else {
                setError(data.error || 'Invalid password');
            }
        } catch {
            setError('Server unreachable');
        }
        setLoading(false);
    };

    const fetchQuestions = async (t) => {
        try {
            const res = await fetch(`${API_URL}/admin/questions`, {
                headers: { 'x-admin-token': t || token },
            });
            const data = await res.json();
            setQuestions(data);
        } catch {
            setError('Failed to fetch questions');
        }
    };

    const handleAdd = async () => {
        if (!newQuestion.trim()) return;
        setError('');
        try {
            const res = await fetch(`${API_URL}/admin/questions`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'x-admin-token': token },
                body: JSON.stringify({ type: tab, text: newQuestion.trim() }),
            });
            const data = await res.json();
            if (res.ok) {
                setQuestions(data);
                setNewQuestion('');
            } else {
                setError(data.error);
            }
        } catch {
            setError('Failed to add question');
        }
    };

    const handleUpdate = async (index) => {
        if (!editText.trim()) return;
        setError('');
        try {
            const res = await fetch(`${API_URL}/admin/questions`, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json', 'x-admin-token': token },
                body: JSON.stringify({ type: tab, index, text: editText.trim() }),
            });
            const data = await res.json();
            if (res.ok) {
                setQuestions(data);
                setEditIndex(-1);
                setEditText('');
            } else {
                setError(data.error);
            }
        } catch {
            setError('Failed to update question');
        }
    };

    const handleDelete = async (index) => {
        if (!confirm('Delete this question?')) return;
        setError('');
        try {
            const res = await fetch(`${API_URL}/admin/questions`, {
                method: 'DELETE',
                headers: { 'Content-Type': 'application/json', 'x-admin-token': token },
                body: JSON.stringify({ type: tab, index }),
            });
            const data = await res.json();
            if (res.ok) setQuestions(data);
            else setError(data.error);
        } catch {
            setError('Failed to delete question');
        }
    };

    const currentList = tab === 'truth' ? questions.truths : questions.dares;

    if (!loggedIn) {
        return (
            <div className="page">
                <div className="container flex flex-col items-center gap-xl animate-in">
                    <div className="text-center">
                        <div style={{ fontSize: '3rem', marginBottom: '8px' }}>⚙️</div>
                        <h1 className="title" style={{ fontSize: '2rem' }}>Admin Panel</h1>
                        <p className="subtitle mt-sm">Manage Truth & Dare questions</p>
                    </div>

                    <div className="glass" style={{ padding: '32px', width: '100%', maxWidth: '400px' }}>
                        <div className="flex flex-col gap-md">
                            <div>
                                <p className="label">Password</p>
                                <input
                                    className="input"
                                    type="password"
                                    placeholder="Enter admin password..."
                                    value={password}
                                    onChange={(e) => setPassword(e.target.value)}
                                    onKeyDown={(e) => e.key === 'Enter' && handleLogin()}
                                    autoFocus
                                />
                            </div>

                            {error && <p style={{ color: 'var(--neon-pink)', fontSize: '0.9rem' }}>{error}</p>}

                            <button
                                className="btn btn-primary w-full"
                                onClick={handleLogin}
                                disabled={loading}
                            >
                                {loading ? '⏳ Logging in...' : '🔐 Login'}
                            </button>
                            <button className="btn btn-outline w-full btn-sm" onClick={() => navigate('/')}>
                                ← Back to Home
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        );
    }

    return (
        <div className="page" style={{ justifyContent: 'flex-start', paddingTop: '30px' }}>
            <div className="container container-wide flex flex-col gap-lg animate-in">
                {/* Header */}
                <div className="flex justify-between items-center">
                    <div>
                        <h2 style={{ fontSize: '1.4rem', fontWeight: 700 }}>⚙️ Admin Panel</h2>
                        <p style={{ color: 'var(--text-muted)', fontSize: '0.85rem' }}>
                            Manage questions • Changes apply to new games
                        </p>
                    </div>
                    <button className="btn btn-outline btn-sm" onClick={() => navigate('/')}>
                        ← Home
                    </button>
                </div>

                {/* Tabs */}
                <div className="tabs">
                    <button
                        className={`tab ${tab === 'truth' ? 'active' : ''}`}
                        onClick={() => { setTab('truth'); setEditIndex(-1); }}
                    >
                        💬 Truths ({questions.truths.length})
                    </button>
                    <button
                        className={`tab ${tab === 'dare' ? 'active' : ''}`}
                        onClick={() => { setTab('dare'); setEditIndex(-1); }}
                    >
                        🔥 Dares ({questions.dares.length})
                    </button>
                </div>

                {/* Add Question */}
                <div className="glass" style={{ padding: '20px' }}>
                    <div className="flex gap-sm" style={{ flexWrap: 'wrap' }}>
                        <input
                            className="input"
                            placeholder={`Add a new ${tab}...`}
                            value={newQuestion}
                            onChange={(e) => setNewQuestion(e.target.value)}
                            onKeyDown={(e) => e.key === 'Enter' && handleAdd()}
                            style={{ flex: 1, minWidth: '200px' }}
                        />
                        <button className="btn btn-primary" onClick={handleAdd}>
                            + Add
                        </button>
                    </div>
                </div>

                {error && <p style={{ color: 'var(--neon-pink)', fontSize: '0.9rem' }}>{error}</p>}

                {/* Questions List */}
                <div className="glass" style={{ padding: '8px 0', overflow: 'hidden' }}>
                    {currentList.length === 0 ? (
                        <p className="text-center" style={{ color: 'var(--text-muted)', padding: '32px' }}>
                            No {tab}s yet. Add one above!
                        </p>
                    ) : (
                        <table className="admin-table">
                            <thead>
                                <tr>
                                    <th style={{ width: '40px' }}>#</th>
                                    <th>Question</th>
                                    <th style={{ width: '140px' }}>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                {currentList.map((q, i) => (
                                    <tr key={i}>
                                        <td style={{ color: 'var(--text-muted)' }}>{i + 1}</td>
                                        <td>
                                            {editIndex === i ? (
                                                <input
                                                    className="input"
                                                    value={editText}
                                                    onChange={(e) => setEditText(e.target.value)}
                                                    onKeyDown={(e) => e.key === 'Enter' && handleUpdate(i)}
                                                    autoFocus
                                                    style={{ padding: '8px 12px' }}
                                                />
                                            ) : (
                                                q
                                            )}
                                        </td>
                                        <td>
                                            {editIndex === i ? (
                                                <div className="flex gap-sm">
                                                    <button className="btn btn-secondary btn-sm" onClick={() => handleUpdate(i)}>
                                                        ✓
                                                    </button>
                                                    <button className="btn btn-outline btn-sm" onClick={() => setEditIndex(-1)}>
                                                        ✕
                                                    </button>
                                                </div>
                                            ) : (
                                                <div className="flex gap-sm">
                                                    <button
                                                        className="btn btn-outline btn-sm"
                                                        onClick={() => { setEditIndex(i); setEditText(q); }}
                                                    >
                                                        ✏️
                                                    </button>
                                                    <button className="btn btn-danger btn-sm" onClick={() => handleDelete(i)}>
                                                        🗑
                                                    </button>
                                                </div>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    )}
                </div>
            </div>
        </div>
    );
}
