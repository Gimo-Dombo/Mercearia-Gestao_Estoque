// websocket/server.js
const WebSocket = require('ws');
const jwt = require('jsonwebtoken');
const mysql = require('mysql2/promise');

const JWT_SECRET = 'fashionhub_secret_key_2023';

// Configuração do banco de dados
const dbConfig = {
    host: 'localhost',
    user: 'root',
    password: '',
    database: 'fashionhub_db'
};

class WebSocketServer {
    constructor(port) {
        this.port = port;
        this.server = null;
        this.clients = new Map(); // user_id -> WebSocket
        this.rooms = new Map(); // room_id -> Set of user_ids
        this.db = null;
    }
    
    async start() {
        try {
            // Conectar ao banco de dados
            this.db = await mysql.createConnection(dbConfig);
            console.log('Conectado ao banco de dados');
            
            // Iniciar servidor WebSocket
            this.server = new WebSocket.Server({ port: this.port });
            console.log(`Servidor WebSocket iniciado na porta ${this.port}`);
            
            this.setupEventHandlers();
            
            // Iniciar limpeza de conexões inativas
            setInterval(() => this.cleanupInactiveConnections(), 30000);
            
        } catch (error) {
            console.error('Erro ao iniciar servidor:', error);
            process.exit(1);
        }
    }
    
    setupEventHandlers() {
        this.server.on('connection', (ws, req) => {
            console.log('Nova conexão WebSocket');
            
            ws.isAlive = true;
            ws.userId = null;
            ws.rooms = new Set();
            
            // Ping para manter conexão ativa
            ws.pingInterval = setInterval(() => {
                if (ws.isAlive === false) {
                    return ws.terminate();
                }
                
                ws.isAlive = false;
                ws.ping();
            }, 30000);
            
            ws.on('pong', () => {
                ws.isAlive = true;
            });
            
            ws.on('message', async (data) => {
                try {
                    const message = JSON.parse(data);
                    await this.handleMessage(ws, message);
                } catch (error) {
                    console.error('Erro ao processar mensagem:', error);
                    ws.send(JSON.stringify({
                        type: 'error',
                        error: 'Mensagem inválida'
                    }));
                }
            });
            
            ws.on('close', () => {
                console.log('Conexão fechada');
                this.handleDisconnection(ws);
            });
            
            ws.on('error', (error) => {
                console.error('Erro na conexão:', error);
                this.handleDisconnection(ws);
            });
        });
    }
    
    async handleMessage(ws, message) {
        switch (message.type) {
            case 'authenticate':
                await this.authenticate(ws, message.token);
                break;
                
            case 'join_room':
                this.joinRoom(ws, message.room_id);
                break;
                
            case 'leave_room':
                this.leaveRoom(ws, message.room_id);
                break;
                
            case 'chat_message':
                await this.handleChatMessage(ws, message);
                break;
                
            case 'order_update':
                await this.broadcastOrderUpdate(message.order_id, message.update);
                break;
                
            case 'live_stream_update':
                await this.broadcastLiveStreamUpdate(message.stream_id, message.update);
                break;
                
            case 'notification':
                await this.sendNotification(message.user_id, message.notification);
                break;
                
            default:
                ws.send(JSON.stringify({
                    type: 'error',
                    error: 'Tipo de mensagem desconhecido'
                }));
        }
    }
    
    async authenticate(ws, token) {
        try {
            const decoded = jwt.verify(token, JWT_SECRET);
            ws.userId = decoded.user_id;
            
            // Adicionar à lista de clientes conectados
            this.clients.set(ws.userId, ws);
            
            console.log(`Usuário ${ws.userId} autenticado`);
            
            ws.send(JSON.stringify({
                type: 'authenticated',
                user_id: ws.userId
            }));
            
            // Enviar notificações pendentes
            await this.sendPendingNotifications(ws.userId);
            
        } catch (error) {
            console.error('Erro na autenticação:', error);
            ws.send(JSON.stringify({
                type: 'authentication_error',
                error: 'Token inválido'
            }));
            ws.close();
        }
    }
    
    async sendPendingNotifications(userId) {
        try {
            const [notifications] = await this.db.execute(
                `SELECT * FROM notifications 
                 WHERE user_id = ? AND is_read = 0 
                 ORDER BY created_at DESC 
                 LIMIT 10`,
                [userId]
            );
            
            const ws = this.clients.get(userId);
            if (ws && ws.readyState === WebSocket.OPEN) {
                notifications.forEach(notification => {
                    ws.send(JSON.stringify({
                        type: 'notification',
                        notification: {
                            id: notification.id,
                            title: notification.title,
                            message: notification.message,
                            icon: notification.icon,
                            action_url: notification.action_url,
                            is_read: notification.is_read,
                            created_at: notification.created_at
                        }
                    }));
                });
            }
        } catch (error) {
            console.error('Erro ao enviar notificações pendentes:', error);
        }
    }
    
    joinRoom(ws, roomId) {
        if (!ws.userId) {
            ws.send(JSON.stringify({
                type: 'error',
                error: 'Não autenticado'
            }));
            return;
        }
        
        if (!this.rooms.has(roomId)) {
            this.rooms.set(roomId, new Set());
        }
        
        this.rooms.get(roomId).add(ws.userId);
        ws.rooms.add(roomId);
        
        console.log(`Usuário ${ws.userId} entrou na sala ${roomId}`);
    }
    
    leaveRoom(ws, roomId) {
        if (this.rooms.has(roomId)) {
            this.rooms.get(roomId).delete(ws.userId);
        }
        
        ws.rooms.delete(roomId);
        
        console.log(`Usuário ${ws.userId} saiu da sala ${roomId}`);
    }
    
    async handleChatMessage(ws, message) {
        const { room_id, content, message_type = 'text' } = message;
        
        if (!ws.userId || !ws.rooms.has(room_id)) {
            ws.send(JSON.stringify({
                type: 'error',
                error: 'Não autorizado ou não está na sala'
            }));
            return;
        }
        
        try {
            // Salvar mensagem no banco de dados
            const [result] = await this.db.execute(
                `INSERT INTO chat_messages 
                 (stream_id, user_id, user_name, message, message_type, created_at) 
                 VALUES (?, ?, ?, ?, ?, NOW())`,
                [room_id, ws.userId, message.user_name || 'Usuário', content, message_type]
            );
            
            // Buscar informações do usuário
            const [users] = await this.db.execute(
                `SELECT name, avatar_url FROM users WHERE id = ?`,
                [ws.userId]
            );
            
            const user = users[0];
            const chatMessage = {
                id: result.insertId,
                stream_id: room_id,
                user_id: ws.userId,
                user_name: user?.name || message.user_name,
                user_avatar: user?.avatar_url,
                message: content,
                message_type: message_type,
                created_at: new Date().toISOString()
            };
            
            // Transmitir para todos na sala
            this.broadcastToRoom(room_id, {
                type: 'chat_message',
                message: chatMessage
            });
            
        } catch (error) {
            console.error('Erro ao salvar mensagem:', error);
            ws.send(JSON.stringify({
                type: 'error',
                error: 'Erro ao enviar mensagem'
            }));
        }
    }
    
    async broadcastOrderUpdate(orderId, update) {
        try {
            // Buscar informações do pedido
            const [orders] = await this.db.execute(
                `SELECT customer_id FROM orders WHERE id = ?`,
                [orderId]
            );
            
            if (orders.length === 0) return;
            
            const order = orders[0];
            const customerWs = this.clients.get(order.customer_id);
            
            if (customerWs && customerWs.readyState === WebSocket.OPEN) {
                customerWs.send(JSON.stringify({
                    type: 'order_update',
                    order_id: orderId,
                    update: update
                }));
            }
            
            // Notificar vendedores envolvidos
            const [orderItems] = await this.db.execute(
                `SELECT DISTINCT seller_id FROM order_items WHERE order_id = ?`,
                [orderId]
            );
            
            orderItems.forEach(item => {
                const sellerWs = this.clients.get(item.seller_id);
                if (sellerWs && sellerWs.readyState === WebSocket.OPEN) {
                    sellerWs.send(JSON.stringify({
                        type: 'order_update',
                        order_id: orderId,
                        update: update
                    }));
                }
            });
            
        } catch (error) {
            console.error('Erro ao transmitir atualização do pedido:', error);
        }
    }
    
    async broadcastLiveStreamUpdate(streamId, update) {
        try {
            // Buscar seguidores do vendedor
            const [streams] = await this.db.execute(
                `SELECT seller_id FROM live_streams WHERE id = ?`,
                [streamId]
            );
            
            if (streams.length === 0) return;
            
            const stream = streams[0];
            
            // Buscar seguidores do vendedor (simplificado - na prática teria tabela de followers)
            const [followers] = await this.db.execute(
                `SELECT user_id FROM user_followers WHERE seller_id = ?`,
                [stream.seller_id]
            );
            
            // Adicionar vendedor também
            followers.push({ user_id: stream.seller_id });
            
            // Transmitir para seguidores
            followers.forEach(follower => {
                const followerWs = this.clients.get(follower.user_id);
                if (followerWs && followerWs.readyState === WebSocket.OPEN) {
                    followerWs.send(JSON.stringify({
                        type: 'live_stream_update',
                        stream_id: streamId,
                        update: update
                    }));
                }
            });
            
        } catch (error) {
            console.error('Erro ao transmitir atualização da live:', error);
        }
    }
    
    async sendNotification(userId, notification) {
        const userWs = this.clients.get(userId);
        
        if (userWs && userWs.readyState === WebSocket.OPEN) {
            userWs.send(JSON.stringify({
                type: 'notification',
                notification: notification
            }));
        } else {
            // Salvar notificação no banco para enviar depois
            try {
                await this.db.execute(
                    `INSERT INTO notifications 
                     (user_id, notification_type, title, message, icon, action_url, is_read, created_at) 
                     VALUES (?, ?, ?, ?, ?, ?, 0, NOW())`,
                    [
                        userId,
                        notification.type || 'system',
                        notification.title,
                        notification.message,
                        notification.icon,
                        notification.action_url
                    ]
                );
            } catch (error) {
                console.error('Erro ao salvar notificação:', error);
            }
        }
    }
    
    broadcastToRoom(roomId, message) {
        const room = this.rooms.get(roomId);
        if (!room) return;
        
        room.forEach(userId => {
            const userWs = this.clients.get(userId);
            if (userWs && userWs.readyState === WebSocket.OPEN) {
                userWs.send(JSON.stringify(message));
            }
        });
    }
    
    handleDisconnection(ws) {
        if (ws.pingInterval) {
            clearInterval(ws.pingInterval);
        }
        
        if (ws.userId) {
            this.clients.delete(ws.userId);
            
            // Remover de todas as salas
            ws.rooms.forEach(roomId => {
                const room = this.rooms.get(roomId);
                if (room) {
                    room.delete(ws.userId);
                    
                    // Remover sala se estiver vazia
                    if (room.size === 0) {
                        this.rooms.delete(roomId);
                    }
                }
            });
        }
    }
    
    cleanupInactiveConnections() {
        this.clients.forEach((ws, userId) => {
            if (ws.readyState !== WebSocket.OPEN && ws.readyState !== WebSocket.CONNECTING) {
                this.handleDisconnection(ws);
            }
        });
    }
    
    getStats() {
        return {
            total_clients: this.clients.size,
            total_rooms: this.rooms.size,
            rooms: Array.from(this.rooms.entries()).map(([roomId, users]) => ({
                room_id: roomId,
                user_count: users.size
            }))
        };
    }
}

// Iniciar servidor
const server = new WebSocketServer(8080);
server.start();

// Expor para requisições HTTP (para integração com PHP)
const http = require('http');

const httpServer = http.createServer(async (req, res) => {
    res.setHeader('Access-Control-Allow-Origin', '*');
    res.setHeader('Access-Control-Allow-Methods', 'GET, POST, OPTIONS');
    res.setHeader('Access-Control-Allow-Headers', 'Content-Type, Authorization');
    
    if (req.method === 'OPTIONS') {
        res.writeHead(200);
        res.end();
        return;
    }
    
    if (req.url === '/stats' && req.method === 'GET') {
        res.writeHead(200, { 'Content-Type': 'application/json' });
        res.end(JSON.stringify(server.getStats()));
        return;
    }
    
    if (req.url === '/send-notification' && req.method === 'POST') {
        let body = '';
        
        req.on('data', chunk => {
            body += chunk.toString();
        });
        
        req.on('end', async () => {
            try {
                const data = JSON.parse(body);
                await server.sendNotification(data.user_id, data.notification);
                
                res.writeHead(200, { 'Content-Type': 'application/json' });
                res.end(JSON.stringify({ success: true }));
            } catch (error) {
                console.error('Erro ao enviar notificação:', error);
                res.writeHead(500, { 'Content-Type': 'application/json' });
                res.end(JSON.stringify({ success: false, error: error.message }));
            }
        });
        
        return;
    }
    
    res.writeHead(404);
    res.end('Not Found');
});

httpServer.listen(8081, () => {
    console.log('Servidor HTTP rodando na porta 8081');
});

module.exports = server;