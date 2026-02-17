<?php
namespace App\Libs;

class Response
{
    private $status;
    private $action;
    private $data;
    private $message;

    public static function success($action = 'default', $data = []): Response
    {
        $response = new Response();
        $response->status = true;
        $response->action = $action;
        $response->data = $data;
        return $response;
    }


    public static function error($action = 'default', $message = ''): Response
    {
        $response = new Response();
        $response->status = false;
        $response->action = $action;
        $response->message = $message;
        return $response;
    }

    public function toJson(): string
    {
        return json_encode([
            'status' => $this->status,
            'action' => $this->action,
            'data' => $this->data,
            'message' => $this->message
        ]);
    }
}