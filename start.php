<?php
require __DIR__ . '/vendor/autoload.php';

use App\Interface\CacheInterface;
use App\Lib\Utils;
use App\Libs\Response;
use App\Services\ChatService;
use App\Services\FileCache;
use App\Services\RedisCache;
use App\Services\WebSocketService;
use DI\ContainerBuilder;
use Workerman\Connection\TcpConnection;
use Workerman\Timer;
use Workerman\Worker;
use function DI\autowire;


date_default_timezone_set('Asia/Taipei');

$worker = new Worker('websocket://127.0.0.1:6161');
$worker->onWorkerStart = function ($worker) {
    $builder = new ContainerBuilder();
    $builder->addDefinitions(
        [
            WebSocketService::class => autowire(WebSocketService::class)
        ]
    );
    $worker->container = $builder->build();
    $webSocketService = $worker->container->get(WebSocketService::class);

    Timer::add(60, function () use ($worker, $webSocketService) {
        foreach ($worker->connections as $connection) {
            $webSocketService->checkHeartbeat($connection);
        }
    });

    echo "Worker #{$worker->id} 容器與服務已就緒\n";
};


$worker->count = 1;

$worker->onConnect = function ($connection) use ($worker) {
    $webSocketService = $worker->container->get(WebSocketService::class);
    $remote_ip = $webSocketService->getClientIp($connection);

    if (!$webSocketService->isConnectionAllowed($remote_ip)) {
        echo "IP: $remote_ip 連線過多，拒絕連線。\n";
        $webSocketService->incrementConnectionCount($remote_ip);
        $connection->close();
        return;
    }

    $webSocketService->incrementConnectionCount($remote_ip);
    $webSocketService->maintainConnection($connection);
};

$worker->onMessage = function (TcpConnection $connection, $data) use ($worker) {
    $webSocketService = $worker->container->get(WebSocketService::class);

    $message = json_decode($data, true);
    $action = $message['action'] ?? '';
    $data = $message['data'] ?? '';
    $message = $data['message'] ?? "";

    switch ($action) {
        case 'ping':
            $response = Response::success('pong');
            $connection->send($response->toJson());
            $connection->lastMessageTime = time();
            break;
        case 'send_message':
            $name = $data['name'] ?? "";
            $message = $data['message'] ?? "";
            if (!$webSocketService->isMessageValid($message)) {
                $response = Response::error('', 'Message is too long');
                $connection->send($response->toJson());
                break;
            }

            if (!$webSocketService->isSendMessageCDAllowed($connection)) {
                if ($webSocketService->isSendTooFastToShouldClose($connection)) {
                    $response = Response::error('', 'Send Message Too Fast, Force Close Connection');
                    $connection->send($response->toJson());
                    $connection->close();
                    break;
                }
                $response = Response::error('', 'Send Message Too Fast');
                $connection->send($response->toJson());
                break;
            }


            $response = Response::success('Message sent');
            $connection->send($response->toJson());
            $webSocketService->maintainSendTime($connection);

            foreach ($worker->connections as $conn) {
                $response = Response::success('default', [
                    'message' => sprintf(
                        "%s %s: %s",
                        date('H:i:s'),
                        $name,
                        $webSocketService->escapeHtml($message)
                    )
                ]);
                $conn->send($response->toJson());
            }
            $webSocketService->maintainConnection($connection);
            break;
    }
};

$worker->onClose = function (TcpConnection $connection) use ($worker) {
    $webSocketService = $worker->container->get(WebSocketService::class);
    $remote_ip = $webSocketService->getClientIp($connection);
    $webSocketService->decrementConnectionCount($remote_ip);
};


echo "Server starting on port 6161\n";

Worker::runAll();