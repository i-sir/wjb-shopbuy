<?php
/**
 * Created by PhpStorm.
 * User: zhang
 * Date: 2021/12/17
 * Time: 11:08
 */

namespace api\wxapp\controller;

use plugins\weipay\lib\PayController;
use think\facade\Db;
use think\facade\Log;

class NotifyController extends AuthController
{


    public function initialize()
    {
        parent::initialize();//初始化方法


    }


    /**
     * /api/wxapp/notify/wxPayNotify
     * 微信支付回调
     */
    public function wxPayNotify()
    {
        $Pay = new PayController();

        $pay_data = $Pay->wx_pay_notify();
        if ($pay_data != 1) Log::write($pay_data['msg'], 'wx_pay_notify');

        $data = $pay_data['data'];

        if ($data['event_type'] === 'TRANSACTION.SUCCESS') {

            Log::write('wxPayNotify:订单回调');
            Log::write($data);

            $result         = $data['resource']['ciphertext'];
            $order_num      = $result['out_trade_no'];
            $pay_amount     = $result['amount']['total'];
            $transaction_id = $result['transaction_id'];


            $order_pay = Db::name('order_pay')->where('pay_num', $order_num)->find();


            /**
             * 查询订单条件
             */
            $map   = [];
            $map[] = ['order_num', '=', $order_pay['order_num']];


            /**
             * 更新订单 默认字段
             */
            $update['update_time'] = time();
            $update['pay_time']    = time();
            $update['status']      = 2;


            Log::write('wxPayNotify:order_pay');
            Log::write($order_pay);

            /**
             * 处理订单状态
             */
            if ($order_pay['order_type'] == 1) {
                $ShopOrderModel = new \initmodel\ShopOrderModel(); //订单管理  (ps:InitModel)
                $order          = $ShopOrderModel->where($map)->find();
                $result         = $ShopOrderModel->where($map)->update($update);//更新订单状态
            }


            /**
             * 处理充值
             */
            if ($order_pay['order_type'] == 2) {
                $MemberRechargeOrderModel = new \initmodel\MemberRechargeOrderModel(); //充值记录  (ps:InitModel)
                $MemberModel              = new \initmodel\MemberModel(); //会员管理  (ps:InitModel)

                $order  = $MemberRechargeOrderModel->where($map)->find();
                $result = $MemberRechargeOrderModel->where($map)->update($update);//更新订单状态


                //给用户充值
                $MemberModel->inc_balance($order['user_id'], $order['balance'], '充值', $order['id'], $order['order_num'], 20);
                $data['is_send'] = 2;//通知
            }


            $data['time']            = time();
            $pay_update['time']      = time();
            $pay_update['is_send']   = $data['is_send'] ?? 1;
            $pay_update['pay_time']  = time();
            $pay_update['trade_num'] = $transaction_id ?? cmf_order_sn(15);
            $pay_update['status']    = 2;
            $pay_update['notify']    = serialize($data);


            Db::name('order_pay')
                ->where('pay_num', '=', $order_num)
                ->strict(false)
                ->update($pay_update);


            Log::write('wxPayNotify:order');
            Log::write($order);


            ob_clean();
            if ($result) return $Pay->wx_pay_success();

        } else {
            Log::write('event_type:' . $data['event_type']);
        }
    }


    /**
     * https://kf152.aulod.com/api/wxapp/notify/wxPayNotify_test?order_num=31024031317342709987987
     * 微信支付回调 测试
     */
    public function wxPayNotify_test()
    {
        $params    = $this->request->param();
        $order_num = $params['order_num'];


        $order_pay = Db::name('order_pay')->where('pay_num', $order_num)->find();


        /**
         * 查询订单条件
         */
        $map   = [];
        $map[] = ['order_num', '=', $order_pay['order_num']];


        /**
         * 更新订单 默认字段
         */
        $update['update_time'] = time();
        $update['pay_time']    = time();
        $update['status']      = 2;


        Log::write('wxPayNotify:order_pay');
        Log::write($order_pay);

        /**
         * 处理订单状态
         */
        if ($order_pay['order_type'] == 1) {
            $ShopOrderModel = new \initmodel\ShopOrderModel(); //订单管理  (ps:InitModel)
            $order          = $ShopOrderModel->where($map)->find();
            $result         = $ShopOrderModel->where($map)->update($update);//更新订单状态
        }


        /**
         * 处理充值
         */
        if ($order_pay['order_type'] == 2) {
            $MemberRechargeOrderModel = new \initmodel\MemberRechargeOrderModel(); //充值记录  (ps:InitModel)
            $MemberModel              = new \initmodel\MemberModel(); //会员管理  (ps:InitModel)

            $order  = $MemberRechargeOrderModel->where($map)->find();
            $result = $MemberRechargeOrderModel->where($map)->update($update);//更新订单状态


            //给用户充值
            $MemberModel->inc_balance($order['user_id'], $order['balance'], '充值', $order['id'], $order['order_num'], 20);
            $data['is_send'] = 2;//通知
        }


        $data['time']            = time();
        $pay_update['is_send']   = $data['is_send'] ?? 1;
        $pay_update['time']      = time();
        $pay_update['pay_time']  = time();
        $pay_update['trade_num'] = $transaction_id ?? cmf_order_sn(15);
        $pay_update['status']    = 2;
        $pay_update['notify']    = serialize($data);


        Db::name('order_pay')
            ->where('pay_num', '=', $order_num)
            ->strict(false)
            ->update($pay_update);


        Log::write('wxPayNotify:order');
        Log::write($order);


        $this->success('成功', $order);
    }

}