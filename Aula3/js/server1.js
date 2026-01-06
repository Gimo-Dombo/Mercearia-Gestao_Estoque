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
    
    // Desconexão
    socket.on('disconnect', () => {
        if (socket.userId) {
            delete connectedUsers[socket.userId];
            console.log(`Usuário ${socket.userId} desconectado`);
        }
    });
});

const PORT = process.env.PORT || 3000;
http.listen(PORT, () => {
    console.log(`Servidor Socket.IO rodando na porta ${PORT}`);
});