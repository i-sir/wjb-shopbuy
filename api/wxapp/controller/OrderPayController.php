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
     *         name="order_type",
     *         in="query",
     *         description="1订单  2充值余额",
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
     *         description="支付方式:1微信支付,2余额支付,3组合支付",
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
     * https://kf152.aulod.com/api/wxapp/order_pay/wx_pay_mini
     *
     */
    public function wx_pay_mini()
    {
        $this->checkAuth();

        $params = $this->request->param();
        $openid = $this->openid;
        $Pay    = new PayController();


        $ShopOrderModel           = new \initmodel\ShopOrderModel(); //订单管理  (ps:InitModel)
        $MemberModel              = new \initmodel\MemberModel(); //会员管理  (ps:InitModel)
        $OrderPayModel            = new \initmodel\OrderPayModel();
        $MemberRechargeOrderModel = new \initmodel\MemberRechargeOrderModel(); //充值记录  (ps:InitModel)


        $map   = [];
        $map[] = ['order_num', '=', $params['order_num']];


        if ($params['order_type'] == 1) $order = $ShopOrderModel->where($map)->find();
        if ($params['order_type'] == 2) $order = $MemberRechargeOrderModel->where($map)->find();


        if (empty($order)) $this->error('参数错误!');


        $amount    = $order['amount'] ?? 0.01;
        $order_num = $order['order_num'] ?? cmf_order_sn(6);


        //1微信支付
        if ($params['pay_type'] == 1) {
            //支付记录插入一条记录
            $pay_num = $OrderPayModel->add($openid, $order_num, $amount, $params['order_type'], 1);
            $res     = $Pay->wx_pay_mini($pay_num, $amount, $openid);

            if ($res['code'] != 1) $this->error($res['msg']);
            $this->success('请求成功', $res['data']);
        }

        //2余额支付
        if ($params['pay_type'] == 2) {

            //支付记录插入一条记录
            $pay_num = $OrderPayModel->add($openid, $order_num, $amount, $params['order_type'], 2);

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
            $map1   = [];
            $map1[] = ['order_num', '=', $order['order_num']];
            $ShopOrderModel->where($map1)->strict(false)->update($update);


            //更改支付记录状态
            $pay_update = [
                'trade_num'   => '32000' . cmf_order_sn(9),
                'status'      => 2,
                'pay_type'    => $params['pay_type'],
                'pay_time'    => time(),
                'update_time' => time(),
            ];
            $map2       = [];
            $map2[]     = ['pay_num', '=', $pay_num];
            $OrderPayModel->where($map2)->strict(false)->update($pay_update);


            $this->success('支付成功!', ['order_num' => $order['order_num']]);
        }

        //3余额+微信支付
        if ($params['pay_type'] == 3) {
            //先扣除,余额(下单时候已扣除) ,在微信支付,如果没有支付,返回余额

            $amount  = $order['amount'];//微信支付金额
            //支付记录插入一条记录
            $pay_num = $OrderPayModel->add($openid, $order_num, $amount, $params['order_type'], 2);


            $res = $Pay->wx_pay_mini($pay_num, $amount, $openid);
            if ($res['code'] != 1) $this->error($res['msg']);
            $this->success('请求成功', $res['data']);
        }

    }




    /**
     * 微信订单退款
     * @OA\Post(
     *     tags={"订单支付"},
     *     path="/wxapp/order_pay/wx_pay_refund",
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
     *
     * 	   @OA\Parameter(
     *         name="amount",
     *         in="query",
     *         description="amount",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     *
     *   test_environment: http://w.site/api/wxapp/order_pay/wx_pay_refund
     *   official_environment: https://lscs001.jscxkf.net/api/wxapp/order_pay/wx_pay_refund
     *   api: /wxapp/order_pay/wx_pay_refund
     *
     */
    public function wx_pay_refund()
    {
        $Pay       = new PayController();
        $order_num = $this->request->param('order_num');
        $amount    = $this->request->param('amount');
        $res       = $Pay->wx_pay_refund($order_num, $amount);
        if ($res['code'] != 1) $this->error($res['msg']);
        $this->success('请求成功', $res['data']);
    }


    /**
     * 微信订单退款 测试
     *
     * @return void
     *
     *   test_environment: http://w.site/api/wxapp/order_pay/wx_pay_refund_test
     *   official_environment: https://lscs001.jscxkf.net/api/wxapp/order_pay/wx_pay_refund_test
     *   api: /wxapp/order_pay/wx_pay_refund_test
     *
     *   order_num 订单号
     *   amount 退款金额
     */
    public function wx_pay_refund_test()
    {
        $params = $this->request->param();
        //给用户退款
        $Pay           = new PayController();
        $OrderPayModel = new \initmodel\OrderPayModel();
        $order_num     = $OrderPayModel->add($params['order_num'], 0, 2, 0, 1);
        $res           = $Pay->wx_pay_refund($order_num, $params['amount']);
        $res           = json_decode($res['data'], true);
        if (!isset($res['amount'])) $this->error($res['message']);

        $this->success('请求成功', $res);
    }

}