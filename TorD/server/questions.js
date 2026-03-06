const fs = require('fs');
const path = require('path');

const DATA_FILE = path.join(__dirname, 'data', 'questions.json');

function loadQuestions() {
    try {
        const data = fs.readFileSync(DATA_FILE, 'utf-8');
        return JSON.parse(data);
    } catch {
        return { truths: [], dares: [] };
    }
}

function saveQuestions(questions) {
    fs.writeFileSync(DATA_FILE, JSON.stringify(questions, null, 2), 'utf-8');
}

function getRandomQuestion(type) {
    const questions = loadQuestions();
    const list = type === 'truth' ? questions.truths : questions.dares;
    if (list.length === 0) return 'No questions available.';
    return list[Math.floor(Math.random() * list.length)];
}

function addQuestion(type, text) {
    const questions = loadQuestions();
    const key = type === 'truth' ? 'truths' : 'dares';
    questions[key].push(text);
    saveQuestions(questions);
    return questions;
}

function updateQuestion(type, index, text) {
    const questions = loadQuestions();
    const key = type === 'truth' ? 'truths' : 'dares';
    if (index < 0 || index >= questions[key].length) return null;
    questions[key][index] = text;
    saveQuestions(questions);
    return questions;
}

function deleteQuestion(type, index) {
    const questions = loadQuestions();
    const key = type === 'truth' ? 'truths' : 'dares';
    if (index < 0 || index >= questions[key].length) return null;
    questions[key].splice(index, 1);
    saveQuestions(questions);
    return questions;
}

module.exports = {
    loadQuestions,
    saveQuestions,
    getRandomQuestion,
    addQuestion,
    updateQuestion,
    deleteQuestion,
};
