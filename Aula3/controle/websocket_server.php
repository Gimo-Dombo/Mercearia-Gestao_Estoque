<?php
require_once __DIR__.'/../db.php';
require_once __DIR__.'/UserActivityMonitor.php';

class WebSocketServer {
    private $socket;
    private $clients = [];
    private $monitor;

    public function __construct($host, $port) {
        $this->socket = socket_create(AF_INET, SOCK_STREAM, SOL_TCP);
        socket_set_option($this->socket, SOL_SOCKET, SO_REUSEADDR, 1);
        socket_bind($this->socket, $host, $port);
        socket_listen($this->socket);
        
        $this->monitor = new UserActivityMonitor($GLOBALS['mysqli']);
        echo "Servidor WebSocket iniciado em ws://$host:$port\n";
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
            }
            
            sleep(1);
        }
    }

    // ... outros métodos da classe WebSocketServer ...
}

// Iniciar servidor
$server = new WebSocketServer('0.0.0.0', 8080);
$server->run();