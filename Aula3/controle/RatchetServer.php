<?php
require __DIR__ . '/vendor/autoload.php';
require_once '../db.php';
require_once __DIR__.'/UserActivityMonitor.php';

use Ratchet\MessageComponentInterface;
use Ratchet\ConnectionInterface;
use Ratchet\Server\IoServer;
use Ratchet\Http\HttpServer;
use Ratchet\WebSocket\WsServer;

class NotificationServer implements MessageComponentInterface {
    protected $clients;
    protected $monitor;

    public function __construct() {
        $this->clients = new \SplObjectStorage;
        $this->monitor = new UserActivityMonitor($GLOBALS['mysqli']);
    }

    public function onOpen(ConnectionInterface $conn) {
        $this->clients->attach($conn);
    }

    public function onMessage(ConnectionInterface $from, $msg) {
        // Lógica para lidar com mensagens recebidas
    }

    public function onClose(ConnectionInterface $conn) {
        $this->clients->detach($conn);
    }

    public function onError(ConnectionInterface $conn, \Exception $e) {
        $conn->close();
    }

    public function checkActivities() {
        $suspicious = $this->monitor->checkSuspiciousActivities();
        foreach ($suspicious as $activity) {
            $message = json_encode([
                'type' => 'alert',
                'data' => $activity
            ]);
            
            foreach ($this->clients as $client) {
                $client->send($message);
            }
        }
    }
}

$server = IoServer::factory(
    new HttpServer(
        new WsServer(
            new NotificationServer()
        )
    ),
    8080
);

// Verificar atividades a cada 5 segundos
$server->loop->addPeriodicTimer(5, function() use ($server) {
    $app = $server->app; // Acesse sua aplicação aqui
    if ($app instanceof NotificationServer) {
        $app->checkActivities();
    }
});

$server->run();