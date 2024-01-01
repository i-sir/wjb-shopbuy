<?php
/**
 * This file is part of workerman.
 *
 * Licensed under The MIT License
 * For full copyright and license information, please see the MIT-LICENSE.txt
 * Redistributions of files must retain the above copyright notice.
 *
 * @author    walkor<walkor@workerman.net>
 * @copyright walkor<walkor@workerman.net>
 * @link      http://www.workerman.net/
 * @license   http://www.opensource.org/licenses/mit-license.php MIT License
 */

/**
 * 用于检测业务代码死循环或者长时间阻塞等问题
 * 如果发现业务卡死，可以将下面declare打开（去掉//注释），并执行php start.php reload
 * 然后观察一段时间workerman.log看是否有process_timeout异常
 */

//declare(ticks=1);

use \GatewayWorker\Lib\Gateway;


/**
 * 主逻辑
 * 主要是处理 onConnect onMessage onClose 三个方法
 * onConnect 和 onClose 如果不需要可以不用实现并删除
 */


error_reporting(0);


class Events
{
    /**
     * 新建一个类的静态成员，用来保存数据库实例
     */
    public static $db = null;

    /**
     * 进程启动后初始化数据库连接
     */
    public static function onWorkerStart($worker)
    {
        self::$db = new \Workerman\MySQL\Connection('host', 'port', 'user', 'password', 'db_name');
    }

    /**
     * 当客户端连接时触发
     * 如果业务不需此回调可以删除onConnect
     *
     * @param int $client_id 连接id
     */
    public static function onConnect($client_id)
    {
        // 向当前client_id发送数据
        $send_message = [
            'operation_type' => 'login',
            'me_client_id'   => $client_id,
            'user_id'        => 0,
            'content_type'   => "text",
            'content'        => "$client_id login success",
            'signature'      => cmf_random_string(100),
            'date'           => date('Y-m-d H:i:s'),
            'time'           => time(),
            'create_time'    => time(),
        ];
        //存入数据库,这里没有引入index.php 所以相关内容无法执行
        //(new self)->add_chat('https://kf152.aulod.com/api/wxapp/send/add_chat', $send_message);

        //转换为json格式
        $send_message = json_encode($send_message, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);


        //给自己发送注册成功
        Gateway::sendToClient($client_id, $send_message);


        // 向所有人发送
        //Gateway::sendToAll("$client_id login\r\n");
    }

    /**
     * 当客户端发来消息时触发
     * @param int   $client_id 连接id
     * @param mixed $message   具体消息
     */
    public static function onMessage($client_id, $message)
    {
        //写个日志文件
        $contents = json_encode($message, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        //写入日志
        $filename = '../api/websocket/log/';
        !is_dir($filename) && mkdir($filename, 0755, true);
        $file_hwnd = fopen($filename . date('Y-m-d') . ".log", "a+");
        fwrite($file_hwnd, "$client_id----$contents" . "\r\n");
        fclose($file_hwnd);


        //数据格式转为数组
        $message = json_decode($message, true);


        // 向指定人发送
        $send_message = [
            'operation_type' => 'send_message',
            'send_client_id' => $message['send_client_id'],//用户client_id
            'send_uid'       => $message['send_uid'],//或者用户uid
            'to_client_id'   => $message['to_client_id'],
            'to_uid'         => $message['to_uid'],
            'openid'         => $message['openid'],
            'content_type'   => "text",
            'content'        => $message['content'],
            'signature'      => cmf_random_string(100),
            'date'           => date('Y-m-d H:i:s'),
            'time'           => time(),
            'create_time'    => time(),
        ];
        //存入数据库,这里没有引入index.php 所以相关内容无法执行
        (new self)->add_chat('https://kf152.aulod.com/api/wxapp/send/add_chat', $send_message);


        //转换为json格式
        $send_message = json_encode($send_message, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);


        //给指定人发信息
        //        if (!empty($message['to_client_id'])) Gateway::sendToClient($send_message['to_client_id'], $send_message);
        //        if (!empty($message['to_uid']))  Gateway::sendToUid($send_message['to_uid'], $send_message);


        Gateway::sendToUid('w001', $send_message);
        Gateway::sendToUid('w002', $send_message);


        //在给自己信息同步一下
        //        if (isset($message['send_client_id']) && !empty($message['send_client_id'])) Gateway::sendToClient($send_message['send_client_id'], $send_message);
        //        if (isset($message['send_uid']) && !empty($message['send_uid'])) Gateway::sendToUid($send_message['send_uid'], $send_message);


        //向所有人发送
        //Gateway::sendToAll("$send_message content\r\n");
    }

    /**
     * 当用户断开连接时触发
     * @param int $client_id 连接id
     */
    public static function onClose($client_id)
    {
        // 向所有人发送
        //GateWay::sendToAll("$client_id logout\r\n");
    }


    /**
     * 发送请求,将数据存入数据库中
     * @param $url
     * @param $data
     */
    public function add_chat($url, $data)
    {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        $response = curl_exec($ch);
        //        if ($response === false) {
        //            echo 'Curl error: ' . curl_error($ch);
        //        } else {
        //            echo 'Response: ' . $response;
        //        }

        curl_close($ch);
    }

}
