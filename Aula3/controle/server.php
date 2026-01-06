<?php
require_once __DIR__ . '/UserActivityMonitor.php';
require_once '../db.php';

class WebSocketServer {
    private $socket;
    private $clients = [];
    private $monitor;

    public function __construct($host, $port) {
        $this->socket = socket_create(AF_INET, SOCK_STREAM, SOL_TCP);
        socket_set_option($this->socket, SOL_SOCKET, SO_REUSEADDR, 1);
        socket_bind($this->socket, $host, $port);
        socket_listen($this->socket);
        
        global $mysqli;
        $this->monitor = new UserActivityMonitor($mysqli);
    }

    public function run() {
        while (true) {
            $read = array_merge([$this->socket], $this->clients);
            $write = $except = null;
            
            if (socket_select($read, $write, $except, 0) > 0) {
                if (in_array($this->socket, $read)) {
                    $this->handleNewConnection();
                }
                
                $this->checkActivitiesAndNotify();
                $this->readClientData($read);
            }
            
            sleep(1); // Reduz CPU usage
        }
    }

    private function handleNewConnection() {
        $newClient = socket_accept($this->socket);
        $header = socket_read($newClient, 1024);
        $this->performHandshake($header, $newClient);
        $this->clients[] = $newClient;
    }

    private function checkActivitiesAndNotify() {
        static $lastCheck = 0;
        
        if (time() - $lastCheck > 5) { // Verifica a cada 5 segundos
            $suspicious = $this->monitor->checkSuspiciousActivities();
            
            foreach ($suspicious as $activity) {
                $message = [
                    'type' => 'alert',
                    'data' => [
                        'user' => $activity['usuario_nome'],
                        'action' => $activity['acao'],
                        'reason' => $activity['suspicion'],
                        'time' => $activity['data_hora']
                    ]
                ];
                $this->sendToAll(json_encode($message));
            }
            
            $lastCheck = time();
        }
    }

    private function sendToAll($message) {
        foreach ($this->clients as $client) {
            $this->sendMessage($client, $message);
        }
    }

    // Métodos auxiliares (handshake, sendMessage, etc.)...
}

// Iniciar servidor
$server = new WebSocketServer('0.0.0.0', 8080);
$server->run();
?>