<?php

use App\Models\Chat;
use App\Services\WebSocketService;
use PhpParser\PrettyPrinter;
use PHPUnit\Framework\TestCase;
use WebSocket\Client;
use Workerman\Connection\TcpConnection;

class WebSocketServiceTest extends TestCase
{

    private $service;

    protected function setUp(): void
    {
        $this->service = new WebSocketService();
    }

    public function testMaintainConnection()
    {
        $connection = $this->createMock(TcpConnection::class);
        $connection->lastMessageTime = -1;
        $this->assertEquals(-1, $connection->lastMessageTime);

        $this->service->maintainConnection($connection);
        $this->assertEquals(time(), $connection->lastMessageTime);
    }

    public function testCheckHeartbeat()
    {
        $connection = $this->createMock(TcpConnection::class);
        $connection->expects($this->once())->method('close');
        $this->service->checkHeartbeat($connection);

    }

    public function testGetClientIp()
    {
        $connection = $this->createMock(TcpConnection::class);
        $connection->expects($this->once())->method('getRemoteIp')->willReturn('127.0.0.1');
        $ip = $this->service->getClientIp($connection);
        $this->assertEquals('127.0.0.1', $ip);
    }

    public function testIsConnectionAllowed()
    {
        $this->assertTrue($this->service->isConnectionAllowed('127.0.0.1'));
        $this->service->incrementConnectionCount('127.0.0.1');
        $this->service->incrementConnectionCount('127.0.0.1');
        $this->service->incrementConnectionCount('127.0.0.1');
        $this->assertFalse($this->service->isConnectionAllowed('127.0.0.1'));
        $this->service->decrementConnectionCount('127.0.0.1');
        $this->assertTrue($this->service->isConnectionAllowed('127.0.0.1'));
    }

    public function testIsMessageValid()
    {
        $this->assertTrue($this->service->isMessageValid('Hello, World!'));

        $str = str_repeat('a', 1001);
        $this->assertFalse($this->service->isMessageValid($str));
    }

    public function testEscapeHtml()
    {
        $this->assertEquals('Hello, World!', $this->service->escapeHtml('Hello, World!'));
        $this->assertEquals('&lt;script&gt;alert(&quot;Hello, World!&quot;);&lt;/script&gt;', $this->service->escapeHtml('<script>alert("Hello, World!");</script>'));

    }

    public function testIsSendMessageCDAllowed()
    {
        $connection = $this->createMock(TcpConnection::class);
        $connection->lastSendTime = time() - 2;
        $this->assertFalse($this->service->isSendMessageCDAllowed($connection));
        $connection->lastSendTime = time() - 4;
        $this->assertTrue($this->service->isSendMessageCDAllowed($connection));
    }

    public function testIsSendTooFastToShouldClose()
    {
        $connection = $this->createMock(TcpConnection::class);
        $connection->tooFastCount = 3;
        $this->assertFalse($this->service->isSendTooFastToShouldClose($connection));
        $connection->tooFastCount = 4;
        $this->assertTrue($this->service->isSendTooFastToShouldClose($connection));
    }

}