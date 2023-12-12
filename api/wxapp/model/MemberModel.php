<?php

namespace api\wxapp\model;

use think\facade\Db;
use think\Model;

class MemberModel extends Model
{
    protected $name = 'member';


    /**
     * 获取用户信息
     * @param $user_id
     * @return void
     */
    public function get_user_info($user_id)
    {
        $item = Db::name('member')->where('id', '=', $user_id)->find();
        if (empty($item)) return false;

        if ($item['avatar']) $item['avatar'] = cmf_get_asset_url($item['avatar']);

        return $item;
    }


    /**
     * 用户列表
     * @param $where
     * @return void
     */
    public function get_list($where)
    {
        $item = Db::name('member')
            ->where($where)
            ->select()
            ->each(function ($item, $key) {
                //注:同步MemberModel
                if ($item['avatar']) $item['avatar'] = cmf_get_asset_url($item['avatar']);

                return $item;
            });

        return $item;
    }


    /**
     * 新增余额
     * @param $user_id    用户id
     * @param $balance    金额
     * @param $content    备注内容
     * @param $order_id   订单id
     * @param $order_num  订单单号
     * @param $order_type 订单类型   100后台操作
     * @return void
     * @throws \think\db\exception\DbException
     */
    public static function inc_balance($user_id, $balance, $content, $order_id = 0, $order_num = 0, $order_type = 0)
    {
        $member_info = Db::name('member')->where('id', '=', $user_id)->find();
        if ($balance <= 0) return;

        $log = array(
            'user_id'     => $user_id,
            'type'        => 1,
            'price'       => $balance,
            'before'      => $member_info['balance'],
            'after'       => $member_info['balance'] + $balance,
            'content'     => $content,
            'order_id'    => $order_id,
            'order_type'  => $order_type,
            'create_time' => time(),
            'order_num'   => $order_num,
        );
        //写入明细
        Db::name('member_balance')->strict(false)->insert($log);
        //更新当前金额
        Db::name('member')->where('id', $user_id)->inc('balance', $balance)->update();
    }


    /**
     * 减少余额
     * @param $user_id    用户id
     * @param $balance    金额
     * @param $content    备注内容
     * @param $order_id   订单id
     * @param $order_num  订单单号
     * @param $order_type 订单类型 20抵扣订单金额   100后台操作
     * @return void
     * @throws \think\db\exception\DbException
     */
    public static function dec_balance($user_id, $balance, $content, $order_id = 0, $order_num = 0, $order_type = 0)
    {
        $member_info = Db::name('member')->where('id', '=', $user_id)->find();
        if ($balance <= 0) return;

        $log = array(
            'user_id'     => $user_id,
            'type'        => 2,
            'price'       => $balance,
            'before'      => $member_info['balance'],
            'after'       => $member_info['balance'] - $balance,
            'content'     => $content,
            'order_id'    => $order_id,
            'order_type'  => $order_type,
            'create_time' => time(),
            'order_num'   => $order_num,
        );
        //写入明细
        Db::name('member_balance')->strict(false)->insert($log);
        //更新当前金额
        Db::name('member')->where('id', $user_id)->dec('balance', $balance)->update();
    }


    /**
     * 新增积分
     * @param $user_id    用户id
     * @param $balance    积分
     * @param $content    备注内容
     * @param $order_id   订单id
     * @param $order_num  订单单号
     * @param $order_type 订单类型  100后台操作  30转赠积分
     * @return void
     */
    public static function inc_jifen($user_id, $balance, $content, $order_id = 0, $order_num = 0, $order_type = 0)
    {
        $member_info = Db::name('member')->where('id', '=', $user_id)->find();
        if ($balance <= 0) return;

        $log = array(
            'user_id'     => $user_id,
            'type'        => 1,
            'price'       => $balance,
            'before'      => $member_info['jifen'],
            'after'       => $member_info['jifen'] + $balance,
            'content'     => $content,
            'order_type'  => $order_type,
            'order_id'    => $order_id,
            'create_time' => time(),
            'order_num'   => $order_num,
        );
        //写入明细
        Db::name('member_jifen')->strict(false)->insert($log);
        //更新当前积分
        Db::name('member')->where('id', $user_id)->inc('jifen', $balance)->update();
    }


    /**
     * 减少积分
     * @param $user_id        用户id
     * @param $balance        积分
     * @param $content        备注内容
     * @param $order_id       订单id
     * @param $order_num      订单单号
     * @param $order_type     订单类型 100后台操作  10兑换商品  30转赠积分
     * @param $service_charge 手续费 0
     * @return void
     */
    public static function dec_jifen($user_id, $balance, $content, $order_id = 0, $order_num = 0, $order_type = 0, $service_charge = 0)
    {
        $member_info = Db::name('member')->where('id', '=', $user_id)->find();
        if ($balance <= 0) return;

        $log = array(
            'user_id'        => $user_id,
            'type'           => 2,
            'price'          => $balance,
            'before'         => $member_info['jifen'],
            'after'          => $member_info['jifen'] - $balance,
            'content'        => $content,
            'order_type'     => $order_type,
            'order_id'       => $order_id,
            'create_time'    => time(),
            'order_num'      => $order_num,
            'service_charge' => $service_charge,
        );
        //写入明细
        Db::name('member_jifen')->strict(false)->insert($log);
        //更新当前积分
        Db::name('member')->where('id', $user_id)->dec('jifen', $balance)->update();
    }

}