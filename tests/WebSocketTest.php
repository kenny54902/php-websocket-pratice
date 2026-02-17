<?php

use App\Models\Chat;
use PhpParser\PrettyPrinter;
use PHPUnit\Framework\TestCase;
use WebSocket\Client;

class WebSocketTest extends TestCase
{


    public function testConnection()
    {
        $client = new Client("ws://127.0.0.1:6161");
        $client->text('{"action":"ping"}');
        $response = $client->receive();
        $response = json_decode($response, true);
        $this->assertEquals('pong', $response['action']);
        $client->close();
    }
    public function testTooManyConnection()
    {
        for ($i = 0; $i < 4; $i++) {
            $client = new Client("ws://127.0.0.1:6161");
            $client->text('{"action":"ping"}');
            $response = $client->receive();
            $response = json_decode($response, true);
            $this->assertEquals('pong', $response['action']);
            if ($i == 4) {
                $this->assertStringContainsString('IP: 拒絕連線。', $response['data']['message']);
            }
        }
    }

    public function testSendMessage()
    {
        $client = new Client("ws://127.0.0.1:6161");
        $client->text('{"action":"send_message", "data":{"name":"test", "message":"Hello, World!"}}');
        $response = $client->receive();
        $response = json_decode($response, true);
        $this->assertEquals('Message sent', $response['action']);
        $client->close();
    }

    public function testBroadcastMessage()
    {

        $client2 = new Client("ws://127.0.0.1:6161");
        $client2->text('{"action":"ping"}');
        $response = $client2->receive();
        $response = json_decode($response, true);
        $this->assertEquals('pong', $response['action']);

        $client = new Client("ws://127.0.0.1:6161");
        $client->text('{"action":"send_message", "data":{"name":"test", "message":"Hello, World!"}}');
        $response = $client->receive();
        $response = json_decode($response, true);
        $this->assertEquals('Message sent', $response['action']);

        $response = $client2->receive();
        $response = json_decode($response, true);
        $this->assertStringContainsString('Hello, World!', $response['data']['message']);
        $client->close();
        $client2->close();
    }

}