<?php
// +----------------------------------------------------------------------
// | 发送通知
// +----------------------------------------------------------------------
// | Copyright (c) 2013-2017 http://www.thinkcmf.com All rights reserved.
// +----------------------------------------------------------------------
// | Author: Dean <zxxjjforever@163.com>
// +----------------------------------------------------------------------
namespace api\wxapp\controller;

use cmf\controller\RestBaseController;
use wxapp\aes\WXBizDataCrypt;
use OpenApi\Annotations as OA;

use think\facade\Db;

class SocketController extends AuthController
{

    /**
     * 通知所有员工
     * $order_num 订单号
     * @return void
     */
    public function send_owner($order_num)
    {
        $where[] = ['is_staff', '=', 1];
        $list    = Db::name('member')->where($where)->select();


        $ali_sms = cmf_get_plugin_class("AliSms");
        $sms     = new $ali_sms();

        foreach ($list as $k => $v) {

            $this->sendMsg('m' . $v['id']);// 通知消息


            // 发短信1.0
            //$params = ["mobile" => $v['phone'], "TemplateCode" => 'SMS_264150295', 'order_num' => $order_num];

            // 发短信2.0
            $params = ["mobile" => $v['phone'], 'SignName' => '泰州恒之盛贸易有限公司', "TemplateCode" => 'SMS_264745371', 'order_num' => $order_num];

            $sms->sendMobileVerificationCode($params);
        }

    }


    /**
     * 通知 员工 测试
     * /api/wxapp/Socket/send_owner_test
     * @return void
     */
    public function send_owner_test()
    {
        $ali_sms = cmf_get_plugin_class("AliSms");
        $sms     = new $ali_sms();

        $v['phone'] = '18582300163';
        // 发短信
        // $params = ["mobile" => $v['phone'], "TemplateCode" => 'SMS_262385583'];

        //$params = ["mobile" => $v['phone'], "TemplateCode" => 'SMS_263540141', 'product' => $this->get_code()];
        $params = ["mobile" => $v['phone'], 'SignName' => '泰州恒之盛贸易有限公司', "TemplateCode" => 'SMS_264745371', 'order_num' => cmf_get_order_sn()];

        $a = $sms->sendMobileVerificationCode($params);
        dump($a);
        exit();
    }


    /**
     * /api/wxapp/Socket/isMobile?mobile=18582300163
     * @param $mobile
     * @return bool
     */
    function isMobile($mobile)
    {
        if (!is_numeric($mobile)) {
            return false;
        }
        return preg_match('#^13[\d]{9}$|^14[5,7]{1}\d{8}$|^15[^4]{1}\d{8}$|^17[0,6,7,8]{1}\d{8}$|^18[\d]{9}$#', $mobile) ? true : false;
    }


    /**
     *   https://kf152.aulod.com/api/wxapp/Socket/sendMsg?uid=11
     * @param $uid m+user_id
     * @param $msg 内容
     * @param $type 1有订单 2派单
     * @return bool
     */
    public function sendMsg($uid, $type = 1)
    {
        if (empty($uid)) $uid = -1;

        // 建立socket连接到内部推送端口
        $client = stream_socket_client('tcp://127.0.01:23332', $errno, $errmsg, 5);


        // 推送的数据，包含uid字段，表示是给这个uid推送
        $content      = ['status' => true, 'type' => $type, 'time' => date('Y-m-d H:i:s')];
        $json_content = json_encode($content, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $data         = array('uid' => $uid, 'content' => $json_content);
        // 发送数据，注意5678端口是Text协议的端口，Text协议需要在数据末尾加上换行符

        fwrite($client, json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n");
        // 读取推送结果
        $res = fread($client, 8192);

       dump($res);
       exit();
    }


    //   /api/wxapp/Socket/sendMsgTest
    public function sendMsgTest()
    {
        if (empty($uid)) $uid = 'm67';
        $type = '2';

        $msg = $this->request->param('msg', '有新的订单');

        // 建立socket连接到内部推送端口
        $client = stream_socket_client('tcp://127.0.0.1:23332', $errno, $errmsg, 50);
        // 推送的数据，包含uid字段，表示是给这个uid推送
        $content      = ['status' => true, 'type' => $type, 'time' => date('Y-m-d H:i:s')];
        $json_content = json_encode($content, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $data         = array('uid' => $uid, 'content' => $json_content);
        // 发送数据，注意5678端口是Text协议的端口，Text协议需要在数据末尾加上换行符


        fwrite($client, json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n");
        // 读取推送结果
        $res = fread($client, 8192);

        $this->success('cccc', $res);
    }


    //   /api/wxapp/Socket/sendMsgTest2
    public function sendMsgTest2()
    {
        if (empty($uid)) $uid = 'm27';

        $msg = $this->request->param('msg', '有新的订单');

        // 建立socket连接到内部推送端口
        $client = stream_socket_client('tcp://127.0.0.1:23332', $errno, $errmsg, 50);

        // 推送的数据，包含uid字段，表示是给这个uid推送
        $content      = ['msg' => true, 'time' => date('Y-m-d H:i:s')];
        $json_content = json_encode($content, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $data         = array('uid' => $uid, 'content' => $json_content);
        // 发送数据，注意5678端口是Text协议的端口，Text协议需要在数据末尾加上换行符

        fwrite($client, json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n");
        // 读取推送结果
        $res = fread($client, 8192);

        $this->success('cccc', $res);
    }

}
