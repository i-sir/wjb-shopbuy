<?php

namespace init;

use api\wxapp\controller\WeChatController;
use plugins\weipay\lib\PayController;
use think\facade\Db;
use think\facade\Log;
use think\facade\Cache;

/**
 * 定时任务
 */
class TaskInit
{


    /**
     * 取消订单
     */
    public function operation_cancel_order()
    {
        $ShopOrderModel       = new \initmodel\ShopOrderModel();//订单管理
        $ShopOrderDetailModel = new \initmodel\ShopOrderDetailModel();//订单详情
        $StockInit            = new \init\StockInit();
        $MemberModel          = new \initmodel\MemberModel(); //会员管理  (ps:InitModel)

        $map        = [];
        $map[]      = ['auto_cancel_time', '<', time()];
        $map[]      = ['status', '=', 1];
        $order_list = $ShopOrderModel->where($map)->select();
        foreach ($order_list as $key => $value) {
            //取消订单后增加库存
            $order_detail = $ShopOrderDetailModel->where('order_num', '=', $value['order_num'])->select();
            foreach ($order_detail as $k => $v) {
                $StockInit->inc_stock($v['sku_id'], $v['count'], $v['goods_id']);
            }
            //更改订单状态
            $update['status']      = 10;
            $update['update_time'] = time();
            $update['cancel_time'] = time();
            $ShopOrderModel->where('order_num', '=', $value['order_num'])->strict(false)->update($update);

            //如果余额+微信支付,微信未支付,返回余额
            if ($value['pay_type'] == 3) {
                $MemberModel->inc_balance($value['user_id'], $value['balance'], '未支付订单', $value['id'], $value['order_num'], 30);

                //微信支付,退钱
                $Pay           = new PayController();
                $OrderPayModel = new \initmodel\OrderPayModel();
                $order_num     = $OrderPayModel->add($value['openid'], $value['order_num'], 0, 0, 0, 0, 1);
                $res           = $Pay->wx_pay_refund($order_num, $value['amount']);
                $res           = json_decode($res['data'], true);
                Log::write('wx_pay_refund');
                Log::write($res);
            }


        }

        echo("取消订单,执行成功\n" . cmf_random_string(40, 3) . "\n" . date('Y-m-d H:i:s') . "\n");

    }


    /**
     * 更新兑换卡状态
     */
    public function operation_block()
    {
        $MemberRechargeBlockModel = new \initmodel\MemberRechargeBlockModel(); //充值卡管理   (ps:InitModel)

        $map   = [];
        $map[] = ['status', '=', 10];
        $map[] = ['end_time', '<', time()];
        $MemberRechargeBlockModel->where($map)->update([
            'status'      => 40,
            'update_time' => time(),
        ]);


        $map2   = [];
        $map2[] = ['use_time', '>', 0];
        $map2[] = ['status', '<>', 30];
        $MemberRechargeBlockModel->where($map2)->update([
            'status'      => 20,
            'update_time' => time(),
        ]);

        echo("更新兑换卡状态,执行成功\n" . cmf_random_string(40, 3) . "\n" . date('Y-m-d H:i:s') . "\n");
    }


    /**
     * 通知发货
     */
    public function operation_send_order()
    {
        $OrderPayModel = new \initmodel\OrderPayModel();//支付表

        $map   = [];
        $map[] = ['order_type', '=', 2];//充值
        $map[] = ['is_send', '=', 2];
        $map[] = ['status', '=', 2];
        $map[] = ['pay_type', '=', 1];
        $list  = $OrderPayModel->where($map)->select();

        $WeChatController = new WeChatController();
        foreach ($list as $k => $v) {
            $WeChatController->uploadShippingInfo($v['pay_num'], $v['openid'], '请前往小程序查看', 3);

            $OrderPayModel->where('id', '=', $v['id'])->update(['is_send' => 3, 'update_time' => time()]);
        }


        echo("通知发货,执行成功\n" . cmf_random_string(40, 3) . "\n" . date('Y-m-d H:i:s') . "\n");
    }


}