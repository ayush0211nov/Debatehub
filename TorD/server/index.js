const express = require('express');
const http = require('http');
const { Server } = require('socket.io');
const cors = require('cors');
const adminRoutes = require('./adminRoutes');
const { registerSocketHandlers } = require('./socketHandlers');

const app = express();
const server = http.createServer(app);

const io = new Server(server, {
    cors: {
        origin: process.env.CLIENT_URL || '*',
        methods: ['GET', 'POST', 'PUT', 'DELETE'],
    },
});

// Middleware
app.use(cors());
app.use(express.json());

// Routes
app.use('/admin', adminRoutes);

app.get('/', (req, res) => {
    res.json({ message: 'Spin Truth Online API is running 🎯' });
});

// Socket.io
registerSocketHandlers(io);

// Start
const PORT = process.env.PORT || 3001;
server.listen(PORT, () => {
    console.log(`🚀 Server running on http://localhost:${PORT}`);
});
