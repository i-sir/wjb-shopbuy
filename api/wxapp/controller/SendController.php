<?php

namespace api\wxapp\controller;


//引入文件中,更改一下端口号
use GatewayClient\Gateway;
use think\facade\Db;


class SendController extends AuthController
{
    /**
     * 发送信息测试 所有人
     * https://kf152.aulod.com/api/wxapp/send/send_to_all
     */
    public function send_to_all()
    {
        $params = $this->request->param();

        $send_message = [
            'operation_type' => 'send_message',
            'openid'         => $this->openid,
            'content_type'   => "text",
            'content'        => $params['content'],
            'signature'      => cmf_random_string(100),
            'date'           => date('Y-m-d H:i:s'),
            'time'           => time(),
        ];

        $send_message = json_encode($send_message, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        $restult = Gateway::sendToAll($send_message);
        if (!$restult) $this->error('发送失败');

        $this->success('发送成功', $restult);
    }

    /**
     * 发送信息测试 单人
     * https://kf152.aulod.com/api/wxapp/send/send_to_client?client_id=7f0000010b5700000003&message=0001test
     */
    public function send_to_client()
    {
        $params = $this->request->param();

        $send_message = [
            'operation_type' => 'send_message',
            'send_client_id' => $params['send_client_id'],
            'to_client_id'   => $params['to_client_id'],
            'openid'         => $this->openid,
            'content_type'   => "text",
            'content'        => $params['content'],
            'signature'      => cmf_random_string(100),
            'date'           => date('Y-m-d H:i:s'),
            'time'           => time(),
        ];

        $send_message = json_encode($send_message, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $restult      = Gateway::sendToClient($params['to_client_id'], $send_message);
        if (!$restult) $this->error('发送失败');

        $this->success('发送成功', $restult);
    }


    /**
     * 获取所有在线人数
     * @return array
     * https://kf152.aulod.com/api/wxapp/send/get_all_uid_list
     */
    public function get_all_uid_list()
    {
        $restult = Gateway::getAllUidList();
        dump($restult);
        exit();
    }

    /**
     * client_id与uid绑定
     * 传入自己的client_id和openid,自动绑定为w+用户id  例如w1,w2,w100005
     * @return array
     * https://kf152.aulod.com/api/wxapp/send/bind_uid
     */
    public function bind_uid()
    {
        $client_id = '7f0000010b5700000001';
        $uid       = 'w002';
        Gateway::bindUid($client_id, $uid);
        dump(cmf_random_string(100, 3));
        exit();
    }

    /**
     * 向所有 uid 发送
     * @return array
     * https://kf152.aulod.com/api/wxapp/send/send_to_uid?content=sdhifsdhfidsh
     */
    public function send_to_uid()
    {
        $params = $this->request->param();

        $send_message = [
            'operation_type' => 'send_message',
            'openid'         => $this->openid,
            'content_type'   => "text",
            'content'        => $params['content'],
            'signature'      => cmf_random_string(100),
            'date'           => date('Y-m-d H:i:s'),
            'time'           => time(),
        ];

        $send_message = json_encode($send_message, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $uid          = 'w001';
        Gateway::sendToUid($uid, $send_message);
        dump(cmf_random_string(100, 3));
        exit();
    }


    /**
     * 添加聊天记录,存入数据库
     * https://kf152.aulod.com/api/wxapp/send/add_chat
     */
    public function add_chat()
    {
        $params  = $this->request->param();
        $restult = Db::name('chat')->strict(false)->insert($params);
        return $restult;
    }
}