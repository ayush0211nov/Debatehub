const express = require('express');
const { loadQuestions, addQuestion, updateQuestion, deleteQuestion } = require('./questions');

const router = express.Router();
const ADMIN_PASSWORD = process.env.ADMIN_PASSWORD || 'admin123';

// Middleware — simple token check
function authMiddleware(req, res, next) {
    const token = req.headers['x-admin-token'];
    if (token !== ADMIN_PASSWORD) {
        return res.status(401).json({ error: 'Unauthorized' });
    }
    next();
}

// Login
router.post('/login', (req, res) => {
    const { password } = req.body;
    if (password === ADMIN_PASSWORD) {
        return res.json({ token: ADMIN_PASSWORD });
    }
    res.status(401).json({ error: 'Invalid password' });
});

// Get all questions
router.get('/questions', authMiddleware, (req, res) => {
    const questions = loadQuestions();
    res.json(questions);
});

// Add question
router.post('/questions', authMiddleware, (req, res) => {
    const { type, text } = req.body;
    if (!type || !text) return res.status(400).json({ error: 'Type and text required' });
    if (!['truth', 'dare'].includes(type)) return res.status(400).json({ error: 'Type must be truth or dare' });
    const questions = addQuestion(type, text.trim());
    res.json(questions);
});

// Update question
router.put('/questions', authMiddleware, (req, res) => {
    const { type, index, text } = req.body;
    if (type === undefined || index === undefined || !text) {
        return res.status(400).json({ error: 'Type, index, and text required' });
    }
    const questions = updateQuestion(type, index, text.trim());
    if (!questions) return res.status(404).json({ error: 'Question not found' });
    res.json(questions);
});

// Delete question
router.delete('/questions', authMiddleware, (req, res) => {
    const { type, index } = req.body;
    if (type === undefined || index === undefined) {
        return res.status(400).json({ error: 'Type and index required' });
    }
    const questions = deleteQuestion(type, index);
    if (!questions) return res.status(404).json({ error: 'Question not found' });
    res.json(questions);
});

module.exports = router;
