const app = require('express')();
const http = require('http').createServer(app);
const io = require('socket.io')(http);
const mysql = require('mysql2/promise');

// Configuração do banco de dados
const dbConfig = {
    host: 'localhost',
    user: 'seu_usuario',
    password: 'sua_senha',
    database: 'sistema_mercearia'
};

// Mapeamento de usuários conectados
const connectedUsers = {};

io.on('connection', (socket) => {
    console.log('Novo cliente conectado:', socket.id);
    
    // Registrar usuário
    socket.on('register', async (data) => {
        if (data.userId) {
            connectedUsers[data.userId] = socket.id;
            socket.userId = data.userId;
            
            // Atualizar status para online
            await updateUserStatus(data.userId, 'online');
            io.emit('user_status', { userId: data.userId, status: 'online' });
            
            console.log(`Usuário ${data.userId} registrado com socket ${socket.id}`);
        }
    });
    
    // Enviar mensagem
    socket.on('send_message', async (data) => {
        try {
            const connection = await mysql.createConnection(dbConfig);
            
            // Salvar mensagem no banco de dados
            const [result] = await connection.execute(
                'INSERT INTO mensagens (remetente_id, destinatario_id, mensagem, tipo, arquivo, tamanho) VALUES (?, ?, ?, ?, ?, ?)',
                [data.senderId, data.receiverId, data.message, data.type || 'texto', data.file || null, data.size || 0]
            );
            
            // Enviar mensagem para o destinatário se estiver online
            if (connectedUsers[data.receiverId]) {
                io.to(connectedUsers[data.receiverId]).emit('new_message', {
                    id: result.insertId,
                    senderId: data.senderId,
                    senderName: data.senderName,
                    message: data.message,
                    type: data.type || 'texto',
                    file: data.file || null,
                    size: data.size || 0,
                    data_envio: new Date()
                });
            }
            
            connection.end();
        } catch (error) {
            console.error('Erro ao enviar mensagem:', error);
        }
    });
    
    // Chamadas de vídeo/áudio
    socket.on('call_offer', (data) => {
        if (connectedUsers[data.calleeId]) {
            io.to(connectedUsers[data.calleeId]).emit('call_offer', {
                callerId: data.callerId,
                callerName: data.callerName,
                offer: data.offer,
                isVideo: data.isVideo
            });
        }
    });
    
    socket.on('call_answer', (data) => {
        if (connectedUsers[data.callerId]) {
            io.to(connectedUsers[data.callerId]).emit('call_answer', {
                answer: data.answer
            });
        }
    });
    
    socket.on('ice_candidate', (data) => {
        if (connectedUsers[data.targetUserId]) {
            io.to(connectedUsers[data.targetUserId]).emit('ice_candidate', {
                candidate: data.candidate
            });
        }
    });
    
    socket.on('call_rejected', (data) => {
        if (connectedUsers[data.callerId]) {
            io.to(connectedUsers[data.callerId]).emit('call_rejected');
        }
    });
    
    socket.on('end_call', (data) => {
        if (connectedUsers[data.targetUserId]) {
            io.to(connectedUsers[data.targetUserId]).emit('call_ended');
        }
    });
    
    // Desconexão
    socket.on('disconnect', async () => {
        if (socket.userId) {
            delete connectedUsers[socket.userId];
            
            // Atualizar status para offline
            await updateUserStatus(socket.userId, 'offline');
            io.emit('user_status', { userId: socket.userId, status: 'offline' });
            
            console.log(`Usuário ${socket.userId} desconectado`);
        }
    });
});

async function updateUserStatus(userId, status) {
    try {
        const connection = await mysql.createConnection(dbConfig);
        await connection.execute(
            'UPDATE usuarios SET status = ?, ultima_atividade = NOW() WHERE id = ?',
            [status, userId]
        );
        connection.end();
    } catch (error) {
        console.error('Erro ao atualizar status do usuário:', error);
    }
}

const PORT = process.env.PORT || 3000;
http.listen(PORT, () => {
    console.log(`Servidor Socket.IO rodando na porta ${PORT}`);
});