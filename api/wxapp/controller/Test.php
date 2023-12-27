<?php

namespace api\wxapp\controller;

use think\facade\Log;
use think\worker\Server;

class Test extends Server
{
    protected $socket = 'http://0.0.0.0:24222';

    public function onMessage($connection, $data)
    {
        //Log::write('写入测试[' . cmf_random_string(30, 3) . ']' . date('Y-m-d H:i:s'));

        $send = [
            'openid'     => cmf_random_string(),
            'content' => $data,
            'date'    => date('Y-m-d H:i:s'),
            'time'    => time(),
            'sing'    => cmf_random_string(60)
        ];


        Log::write($send);
        Log::write($data);
        $connection->send(json_encode($send));
    }





}