<?php

namespace api\wxapp\controller;

/**
 * @ApiController(
 *     "name"                    =>"ShopOrder",
 *     "controller_name"         =>"ShopOrder",
 *     "table_name"              =>"shop_order",
 *     "remark"                  =>"订单管理"
 *     "api_url"                 =>"/api/wxapp/shop_order/index",
 *     "author"                  =>"",
 *     "create_time"             =>"2023-05-20 10:22:00",
 *     "version"                 =>"1.0",
 *     "use"                     => new \api\wxapp\controller\ShopOrderController();
 *     "test_environment"        =>"http://shopbuy.site/api/wxapp/shop_order/index",
 *     "official_environment"    =>"https://kf152.aulod.com/api/wxapp/shop_order/index",
 * )
 */


use think\facade\Db;
use think\facade\Log;
use think\facade\Cache;


error_reporting(0);


class ShopOrderController extends AuthController
{
    public function initialize()
    {
        //订单管理

        parent::initialize();

    }


    /**
     * 默认接口
     * /api/wxapp/shop_order/index
     * https://kf152.aulod.com/api/wxapp/shop_order/index
     */
    public function index()
    {
        $this->success("订单管理-接口请求成功");
    }


    /**
     * 订单列表
     * @OA\Post(
     *     tags={"订单管理"},
     *     path="/wxapp/shop_order/find_order_list",
     *
     *     @OA\Parameter(
     *         name="keyword",
     *         in="query",
     *         description="关键字搜索(选填)",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *     @OA\Parameter(
     *         name="status",
     *         in="query",
     *         description="1待付款,2待发货,4待收货,8已完成,10已取消",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *
     *
     *    @OA\Parameter(
     *         name="openid",
     *         in="header",
     *         description="openid",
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
     *
     *   test_environment: http://shopbuy.site/api/wxapp/shop_order/find_order_list
     *   official_environment: https://kf152.aulod.com/api/wxapp/shop_order/find_order_list
     *
     */
    public function find_order_list()
    {
        $this->checkAuth();


        $params        = $this->request->param();
        $ShopOrderInit = new \init\ShopOrderInit();//订单管理


        $where   = [];
        $where[] = ['user_id', '=', $this->user_id];
        if ($params['keyword']) $where[] = ['order_num|username|phone|province|city|county|address|remark|exp_num|exp_name', 'like', "%" . $params['keyword'] . "%"];
        if ($params['status']) $where[] = ['status', '=', $params['status']];


        $result = $ShopOrderInit->get_list_paginate($where);
        if (empty($result)) $this->error("暂无信息!");


        $this->success("请求成功!", $result);
    }


    /**
     * 订单详情
     * @OA\Post(
     *     tags={"订单管理"},
     *     path="/wxapp/shop_order/find_order",
     *
     *
     *
     *    @OA\Parameter(
     *         name="id",
     *         in="query",
     *         description="id 二选一",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *    @OA\Parameter(
     *         name="order_num",
     *         in="query",
     *         description="order_num 二选一",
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
     *   test_environment: http://shopbuy.site/api/wxapp/shop_order/find_order
     *   official_environment: https://kf152.aulod.com/api/wxapp/shop_order/find_order
     *
     */
    public function find_order()
    {
        $id            = $this->request->param('id');
        $order_num     = $this->request->param('order_num');
        $ShopOrderInit = new \init\ShopOrderInit();//订单管理


        $where = [];
        if ($id) $where[] = ['id', '=', $id];
        if ($order_num) $where[] = ['order_num', '=', $order_num];


        $result = $ShopOrderInit->get_find($where);
        if (empty($result)) $this->error('暂无数据');


        $this->success("详情数据", $result);
    }


    /**
     * 下单
     * @OA\Post(
     *     tags={"订单管理"},
     *     path="/wxapp/shop_order/add_shop_order",
     *
     *
     *
     *    @OA\Parameter(
     *         name="openid",
     *         in="header",
     *         description="openid",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *
     *    @OA\Parameter(
     *         name="address_id",
     *         in="query",
     *         description="地址id",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *
     *    @OA\Parameter(
     *         name="remark",
     *         in="query",
     *         description="备注",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *
     *
     *    @OA\Parameter(
     *         name="cart_ids",
     *         in="query",
     *         description="购物车下单 (数组[1,2,3])",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *
     *
     *    @OA\Parameter(
     *         name="goods_id",
     *         in="query",
     *         description="单独下单",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *
     *    @OA\Parameter(
     *         name="sku_id",
     *         in="query",
     *         description="单独下单",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *    @OA\Parameter(
     *         name="sku_name",
     *         in="query",
     *         description="单独下单",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *
     *    @OA\Parameter(
     *         name="count",
     *         in="query",
     *         description="数量  单独下单",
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
     *   test_environment: http://shopbuy.site/api/wxapp/shop_order/add_shop_order
     *   official_environment: https://kf152.aulod.com/api/wxapp/shop_order/add_shop_order
     *
     */
    public function add_shop_order()
    {
        $this->checkAuth();

        // 启动事务
        Db::startTrans();

        $params               = $this->request->param();
        $ShopOrderInit        = new \init\ShopOrderInit();//订单管理
        $ShopAddressModel     = new \initmodel\ShopAddressModel();//地址管理
        $ShopOrderDetailModel = new \initmodel\ShopOrderDetailModel();//订单详情
        $ShopCartModel        = new \initmodel\ShopCartModel();//购物车
        $SkuModel             = new \initmodel\sku\ShopGoodsSkuModel();//sku
        $ShopGoodsModel       = new \initmodel\ShopGoodsModel();//商品

        //规格方法引入
        $StockInit = new \init\StockInit();

        //地址信息
        $address_info = $ShopAddressModel->where('id', '=', $params['address_id'])->find();
        if (empty($address_info)) $this->error('地址信息错误');
        $params['username'] = $address_info['username'];
        $params['phone']    = $address_info['phone'];
        $params['province'] = $address_info['province'];
        $params['city']     = $address_info['city'];
        $params['county']   = $address_info['county'];
        $params['address']  = $address_info['address'];


        //订单信息
        $order_num           = $this->get_order_num('shop_order');
        $params['user_id']   = $this->user_id;
        $params['openid']    = $this->openid;
        $params['order_num'] = $order_num;


        $automatic_cancellation_order = cmf_config('automatic_cancellation_order');//地方特产订单自动取消时间
        $params['auto_cancel_time']   = time() + ($automatic_cancellation_order * 60);//自动取消时间


        $goods_name    = '';
        $amount        = 0;//实际支付金额
        $goods_amount  = 0;//商品金额
        $coupon_amount = 0;//优惠金额
        $total_amount  = 0;//订单总金额,实际支付金额+优惠金额

        //详情信息
        if ($params['cart_ids']) {
            //购物车下单
            $cart = $ShopCartModel->where('id', 'in', $params['cart_ids'])->select();
            if (!count($cart)) $this->error('购物车信息错误!');


            foreach ($cart as $key => $val) {
                $sku_info = $SkuModel->where('id', '=', $val['sku_id'])->find();
                if ($sku_info['stock'] < $val['count']) $this->error('库存不足请重试!');

                //扣除库存
                $StockInit->dec_stock($sku_info['id'], $val['count'], $sku_info['goods_id']);

                $goods_info = $ShopGoodsModel->where('id', '=', $val['goods_id'])->find();

                //商品信息
                $order_detail[$key]['user_id']      = $this->user_id;
                $order_detail[$key]['goods_id']     = $val['goods_id'];
                $order_detail[$key]['goods_name']   = $goods_info['name'];
                $order_detail[$key]['sku_id']       = $val['sku_id'];
                $order_detail[$key]['sku_name']     = $val['sku_name'];
                $order_detail[$key]['count']        = $val['count'];
                $order_detail[$key]['goods_price']  = $sku_info['price'];//单价
                $order_detail[$key]['total_amount'] = round($sku_info['price'] * $val['count'], 2);//合计
                $order_detail[$key]['order_num']    = $order_num;
                $order_detail[$key]['create_time']  = time();
                $order_detail[$key]['goods_name']   = $goods_info['goods_name'];
                $order_detail[$key]['image']        = cmf_get_asset_url($goods_info['image']);


                $goods_name   .= $goods_info['goods_name'] . '/';
                $amount       += round($sku_info['price'] * $val['count'], 2);//实际支付金额
                $goods_amount += round($sku_info['price'] * $val['count'], 2);//商品金额
            }


            //订单总金额,实际支付金额+优惠金额
            $total_amount = $amount + $coupon_amount;


            //插入订单详情
            $ShopOrderDetailModel->strict(false)->insertAll($order_detail);

            //删除购物车&&软删除
            $ShopCartModel->destroy($params['cart_ids']);

        } else {
            //单独购买
            $sku_info = $SkuModel->where('id', '=', $params['sku_id'])->find();
            if ($sku_info['stock'] < $params['count']) $this->error('库存不足请重试!');

            //扣除库存
            $StockInit->dec_stock($sku_info['id'], $params['count'], $sku_info['goods_id']);


            $goods_info = $ShopGoodsModel->where('id', '=', $sku_info['goods_id'])->find();


            //商品详情信息
            $order_detail['user_id']      = $this->user_id;
            $order_detail['goods_id']     = $goods_info['id'];
            $order_detail['goods_name']   = $goods_info['name'];
            $order_detail['sku_id']       = $params['sku_id'];
            $order_detail['sku_name']     = $params['sku_name'];
            $order_detail['count']        = $params['count'];
            $order_detail['goods_price']  = $sku_info['price'];//单价
            $order_detail['total_amount'] = round($sku_info['price'] * $params['count'], 2);//合计
            $order_detail['order_num']    = $order_num;
            $order_detail['create_time']  = time();
            $order_detail['goods_name']   = $goods_info['goods_name'];
            $order_detail['image']        = cmf_get_asset_url($goods_info['image']);


            //插入订单详情
            $ShopOrderDetailModel->strict(false)->insert($order_detail);

            $goods_name   = $goods_info['goods_name'];
            $amount       += round($sku_info['price'] * $params['count'], 2);//实际支付金额
            $goods_amount += round($sku_info['price'] * $params['count'], 2);//商品金额
            $total_amount = $amount + $coupon_amount; //订单总金额,实际支付金额+优惠金额
        }

        $params['goods_name']    = $goods_name;//用于模糊查询
        $params['amount']        = $amount;//实际支付金额
        $params['goods_amount']  = $goods_amount;//商品金额
        $params['coupon_amount'] = $coupon_amount;//优惠金额
        $params['total_amount']  = $total_amount;//订单总金额,实际支付金额+优惠金额

        $result = $ShopOrderInit->edit_post($params);
        if (empty($result)) $this->error('失败请重试');


        // 提交事务
        Db::commit();

        $this->success('下单成功', ['order_num' => $order_num]);
    }


    /**
     * 完成订单
     * @OA\Post(
     *     tags={"订单管理"},
     *     path="/wxapp/shop_order/accomplish_order",
     *
     *
     *     @OA\Parameter(
     *         name="id",
     *         in="query",
     *         description="id 二选一",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *     @OA\Parameter(
     *         name="order_num",
     *         in="query",
     *         description="order_num 二选一",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *
     *    @OA\Parameter(
     *         name="openid",
     *         in="header",
     *         description="openid",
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
     *
     *   test_environment: http://shopbuy.site/api/wxapp/shop_order/accomplish_order
     *   official_environment: https://kf152.aulod.com/api/wxapp/shop_order/accomplish_order
     *
     */
    public function accomplish_order()
    {
        $this->checkAuth();

        $params         = $this->request->param();
        $ShopOrderModel = new \api\wxapp\model\ShopOrderModel();//订单管理


        $where = [];
        if ($params['id']) $where[] = ['id', '=', $params['id']];
        if ($params['order_num']) $where[] = ['order_num', '=', $params['order_num']];


        $order = $ShopOrderModel->get_find($where);
        if (empty($order)) $this->error('暂无数据');
        if ($order['status'] != 4) $this->error('非法操作');


        $update['status']          = 8;
        $update['update_time']     = time();
        $update['accomplish_time'] = time();


        $result = $ShopOrderModel->where($where)->strict(false)->update($update);
        if (empty($result)) $this->error('失败请重试');

        //处理佣金 积分等
        $Commission = new \init\Commission();
        $Commission->order_commission_inc($order['order_num']);


        $this->success('已完成');
    }


    /**
     * 获取订单金额
     * @OA\Post(
     *     tags={"订单管理"},
     *     path="/wxapp/shop_order/get_order_amount",
     *
     *
     *    @OA\Parameter(
     *         name="openid",
     *         in="header",
     *         description="openid",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *    @OA\Parameter(
     *         name="cart_ids",
     *         in="query",
     *         description="购物车下单 (数组[1,2,3])",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *
     *
     *    @OA\Parameter(
     *         name="sku_id",
     *         in="query",
     *         description="单独下单",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *    @OA\Parameter(
     *         name="count",
     *         in="query",
     *         description="数量  单独下单",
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
     *   test_environment: http://shopbuy.site/api/wxapp/shop_order/get_order_amount
     *   official_environment: https://kf152.aulod.com/api/wxapp/shop_order/get_order_amount
     *
     */
    public function get_order_amount()
    {
        $this->checkAuth();


        $params        = $this->request->param();
        $ShopCartModel = new \api\wxapp\model\ShopCartModel();//购物车
        $SkuModel      = new \app\admin\model\ShopGoodsSkuModel();//sku

        //折扣  1会员 2合伙人
        $discount = 0;
        $hint     = '';

        if ($this->user_info['is_vip'] == 0) $hint = '下单即可成为平台会员';
        if ($this->user_info['is_vip'] == 1) {
            $discount = cmf_config('member_discount') / 10;//购买商品折扣(%)
            $hint     = '下单即可获得，与支付金额同等积分';
        }
        if ($this->user_info['is_vip'] == 2) {
            $discount           = cmf_config('partner_discount') / 10;//成为合伙人折扣
            $integral_multiples = cmf_config('integral_multiples');//成为合伙人得n倍的积分
            $hint               = "下单即可获得，支付金额的 $integral_multiples 倍积分";
        }

        $params['discount'] = '(' . ($discount * 10) . '折优惠)';


        $amount          = 0;//总金额
        $discount_amount = 0;//折扣金额
        $goods_amount    = 0;//商品总金额

        //详情信息
        if ($params['cart_ids'] && count($params['cart_ids'])) {
            //购物车下单
            $cart = $ShopCartModel->where('id', 'in', $params['cart_ids'])->select();

            foreach ($cart as $key => $val) {
                $sku_info     = $SkuModel->where('id', '=', $val['sku_id'])->find();
                $amount       += round($sku_info['price'] * $val['count'], 2);//单价
                $goods_amount += round(($sku_info['price'] * $val['count']), 2);
            }

            if ($discount) $discount_amount = round($goods_amount * $discount, 2);
            if (empty($discount)) $discount_amount = round($goods_amount, 2);
        } else {
            //单独购买
            $sku_info = $SkuModel->where('id', '=', $params['sku_id'])->find();

            $amount += $sku_info['price'];//单价
            if ($discount) $discount_amount += round(($sku_info['price'] * $params['count']) * $discount, 2);
            if (empty($discount)) $discount_amount += round(($sku_info['price'] * $params['count']), 2);
        }


        $result = [
            'total_amount'    => round($amount, 2),
            'discount_amount' => round($amount - $discount_amount, 2),
            'amount'          => round($discount_amount, 2),
            'discount'        => $params['discount'],//文字版
            'hint'            => $hint,
        ];


        $this->success('请求成功', $result);
    }


    /**
     * 取消订单
     * @OA\Post(
     *     tags={"订单管理"},
     *     path="/wxapp/shop_order/cancel_order",
     *
     *
     *     @OA\Parameter(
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
     *    @OA\Parameter(
     *         name="id",
     *         in="query",
     *         description="id",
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
     *   test_environment: http://shopbuy.site/api/wxapp/shop_order/cancel_order
     *   official_environment: https://kf152.aulod.com/api/wxapp/shop_order/cancel_order
     *
     */
    public function cancel_order()
    {
        $params = $this->request->param();

        $ShopOrderModel = new \api\wxapp\model\ShopOrderModel();//订单管理


        $where = [];
        if ($params['id']) $where[] = ['id', '=', $params['id']];
        if ($params['order_num']) $where[] = ['order_num', '=', $params['order_num']];

        $order = $ShopOrderModel->get_find($where);
        if (empty($order)) $this->error('暂无数据');


        $update['status']      = 10;
        $update['update_time'] = time();
        $update['cancel_time'] = time();


        $result = $ShopOrderModel->where($where)->strict(false)->update($update);
        if (empty($result)) $this->error('失败请重试');

        $this->success("取消成功");
    }

}
