export default function QuestionModal({ question, onNext, isHost }) {
    if (!question) return null;

    const typeClass = question.type === 'truth' ? 'truth' : 'dare';
    const typeEmoji = question.type === 'truth' ? '💬' : '🔥';

    return (
        <div className="glass animate-in" style={{ padding: '32px' }}>
            <div className="text-center">
                <p className={`modal-type ${typeClass}`}>
                    {typeEmoji} {question.type.toUpperCase()}
                </p>
                <p className="modal-player">
                    For <strong style={{ color: 'var(--neon-pink)' }}>{question.playerName}</strong>
                </p>
                <p className="modal-question">"{question.question}"</p>

                <div className="flex gap-md justify-center" style={{ flexWrap: 'wrap' }}>
                    <button className="btn btn-primary" onClick={onNext}>
                        ➡️ Next Round
                    </button>
                </div>
            </div>
        </div>
    );
}
