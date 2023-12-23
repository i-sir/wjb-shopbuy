<?php

namespace api\wxapp\controller;

use plugins\weipay\lib\PayController;
use think\facade\Db;
use think\facade\Log;

class OrderPayController extends AuthController
{

    public function initialize()
    {
        parent::initialize();//初始化方法

    }


    /**
     * 微信小程序支付
     * @OA\Post(
     *     tags={"订单支付"},
     *     path="/wxapp/order_pay/wx_pay_mini",
     *
     *
     * 	   @OA\Parameter(
     *         name="openid",
     *         in="query",
     *         description="openid",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     * 	   @OA\Parameter(
     *         name="order_num",
     *         in="query",
     *         description="order_num",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     * 	   @OA\Parameter(
     *         name="pay_type",
     *         in="query",
     *         description="支付方式:1微信支付,2余额支付",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     *
     * http://w.top/api/wxapp/order_pay/wx_pay_mini
     *
     */
    public function wx_pay_mini()
    {
        $this->checkAuth();

        $params = $this->request->param();
        $openid = $this->openid;
        $Pay    = new PayController();


        $ShopOrderModel = new \initmodel\ShopOrderModel(); //订单管理  (ps:InitModel)
        $MemberModel    = new \initmodel\MemberModel(); //会员管理  (ps:InitModel)


        $map   = [];
        $map[] = ['order_num', '=', $params['order_num']];
        $order = $ShopOrderModel->where($map)->find();
        if (empty($order)) $this->error('参数错误!');


        $amount    = $order['amount'] ?? 0.01;
        $order_num = $order['order_num'] ?? cmf_order_sn(6);


        //1微信支付
        if ($params['pay_type'] == 1) {
            //支付记录插入一条记录
            $OrderPayModel = new \initmodel\OrderPayModel();
            $order_num     = $OrderPayModel->add($openid, $order_num, $amount, 1, 1);
            $res           = $Pay->wx_pay_mini($order_num, $amount, $openid);

            if ($res['code'] != 1) $this->error($res['msg']);
            $this->success('请求成功', $res['data']);
        }

        //2余额支付
        if ($params['pay_type'] == 2) {
            //支付记录插入一条记录
            $order_num = $OrderPayModel->add($openid, $order_num, $amount, 1, 2);


            if ($this->user_info['balance'] < $amount) $this->error('余额不足!');


            //扣除余额
            $MemberModel->dec_balance($this->user_id, $amount, '支付订单', $order['id'], $order['order_num'], 1);

            //更改订单状态
            $update = [
                'status'      => 2,
                'pay_type'    => $params['pay_type'],
                'pay_time'    => time(),
                'update_time' => time(),
            ];
            $ShopOrderModel->where($map)->select(false)->update($update);

            //更改支付记录状态
            $pay_update = [
                'trade_num'   => '41000' . cmf_order_sn(9),
                'status'      => 2,
                'pay_type'    => $params['pay_type'],
                'pay_time'    => time(),
                'update_time' => time(),
            ];
            $map2       = [];
            $map2[]     = ['pay_num', '=', $order_num];
            $OrderPayModel->where($map2)->select(false)->update($pay_update);

            $this->success('支付成功!');
        }


    }

}