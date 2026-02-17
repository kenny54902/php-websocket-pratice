<?php
namespace App\Services;

use Workerman\Connection\TcpConnection;

class WebSocketService
{
    private int $ipLimit = 3;

    private array $ipCounts = [
        // ip => connection count
    ];

    private int $sendTimeCD = 3;


    public function __construct()
    {
    }

    public function maintainConnection(TcpConnection $connection)
    {
        $connection->lastMessageTime = time();
    }

    public function checkHeartbeat(TcpConnection $connection)
    {
        if (!isset($connection->lastMessageTime)) {
            $connection->close();
        }

        $now = time();
        if (isset($connection->lastMessageTime) && $now - $connection->lastMessageTime > 60) {
            $connection->close();
        }
    }

    public function getClientIp(TcpConnection $connection): string
    {
        $mostReliableIp = $connection->getRemoteIp();
        if (isset($_SERVER['HTTP_X_REAL_IP'])) {
            $mostReliableIp = $_SERVER['HTTP_X_REAL_IP'];
        } elseif (isset($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $mostReliableIp = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
        }
        return $mostReliableIp;
    }

    public function isConnectionAllowed(string $ip): bool
    {
        return !isset($this->ipCounts[$ip]) || $this->ipCounts[$ip] < $this->ipLimit;
    }

    public function incrementConnectionCount(string $ip)
    {
        $this->ipCounts[$ip] = isset($this->ipCounts[$ip]) ? $this->ipCounts[$ip] + 1 : 1;
    }
    public function decrementConnectionCount(string $ip)
    {
        $this->ipCounts[$ip] = isset($this->ipCounts[$ip]) ? $this->ipCounts[$ip] - 1 : 0;
    }


    public function isMessageValid(string $message)
    {
        return $this->checkMessageMaxLength($message);
    }

    public function maintainSendTime(TcpConnection $connection)
    {
        $connection->lastSendTime = time();
    }

    public function isSendMessageCDAllowed(TcpConnection $connection): bool
    {
        if (isset($connection->lastSendTime) && time() - $connection->lastSendTime < $this->sendTimeCD) {
            $connection->tooFastCount = isset($connection->tooFastCount) ? $connection->tooFastCount + 1 : 1;
            return false;
        }
        return true;
    }

    public function isSendTooFastToShouldClose(TcpConnection $connection): bool
    {
        if (isset($connection->tooFastCount) && $connection->tooFastCount > 3) {
            return true;
        }
        return false;
    }

    private function checkMessageMaxLength(string $message): bool
    {
        return strlen($message) <= 100;
    }


    public function escapeHtml(string $message): string
    {
        return htmlspecialchars($message);
    }



}