<?php

namespace api\wxapp\model;

use think\facade\Db;

class OrderPayModel extends Base
{

    public $status = [];//声明 公用变量 $this->status
    public $field  = '*';


    protected $name = 'shop_order_pay'; //支付管理


    /**
     * 支付信息
     * @param $order_num
     * @param $amount
     * @param $order_type 1商城
     * @param $pay_type 是否使用新支付单号 0否 1是
     * @param $is_pay 是否已支付订单 0否 1是
     * @return void
     */
    public static function add($order_num = 0, $amount = 0.01, $order_type = 1, $pay_type = 1, $is_pay = 0)
    {
        $map   = [];
        $map[] = ['order_num', '=', $order_num];
        if ($is_pay) $map[] = ['status', '=', 2];//已支付


        $pay_num = (new self())->where($map)->order('id desc')->value('pay_num');
        if ($pay_num && $pay_type == 0) return $pay_num;


        $log = [
            'order_num'   => $order_num,
            'order_type'  => $order_type,
            'amount'      => $amount,
            'pay_num'     => '310' . cmf_order_sn(4),
            'create_time' => time(),
        ];

        (new self())->strict(false)->insert($log);

        return $log['pay_num'];
    }


}
