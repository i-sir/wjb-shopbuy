<?php
return [
    'socket'               => 'http://127.0.0.1:23222',
    'name'                 => 'thinkphp',
    'count'                => 4,
    'worker_class'         => 'api\wxapp\controller\Test',
    'pingNotResponseLimit' => 1,//0服务端主动发送心跳(不推荐，默认) 1客户端定时发
    'pingData'             => '{"type":"ping"}',
];