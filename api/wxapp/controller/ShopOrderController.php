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


use plugins\weipay\lib\PayController;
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
     *    @OA\Parameter(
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
        $MemberModel          = new \initmodel\MemberModel(); //会员管理  (ps:InitModel)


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

        //订单自动取消时间
        $automatic_cancellation_order = cmf_config('automatic_cancellation_of_orders');
        $params['auto_cancel_time']   = time() + ($automatic_cancellation_order * 60);


        $goods_name    = '';
        $amount        = 0;//实际支付金额
        $goods_amount  = 0;//商品金额
        $coupon_amount = 0;//优惠金额
        $total_amount  = 0;//订单总金额,实际支付金额+优惠金额

        //下单,生成订单
        if ($params['cart_ids']) {
            /**
             * 购物车下单
             */
            $cart = $ShopCartModel->where('id', 'in', $params['cart_ids'])->select();
            if (!count($cart)) $this->error('购物车信息错误!');


            foreach ($cart as $key => $val) {
                //商品信息
                $goods_info = $ShopGoodsModel->where('id', '=', $val['goods_id'])->find();

                //获取商品价格
                if ($val['sku_id']) {
                    $sku_info = $SkuModel->where('id', '=', $val['sku_id'])->find();
                    if ($sku_info['stock'] < $val['count']) $this->error('库存不足请重试!');
                } elseif (empty($val['sku_id'])) {
                    //无规格
                    $sku_info['id']    = 0;
                    $sku_info['price'] = $goods_info['price'];
                    $sku_info['image'] = $goods_info['image'];
                    if ($goods_info['stock'] < $val['count']) $this->error('库存不足请重试!');
                }

                //扣除库存 , 规格id可以为空,数量和商品id必须存在
                $StockInit->dec_stock($sku_info['id'], $val['count'], $val['goods_id']);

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
                $order_detail[$key]['image']        = cmf_get_asset_url($sku_info['image']);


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
            /**
             * 单独购买
             */


            //商品信息
            $goods_info = $ShopGoodsModel->where('id', '=', $params['goods_id'])->find();

            //获取商品价格
            if ($params['sku_id']) {
                $sku_info = $SkuModel->where('id', '=', $params['sku_id'])->find();
                if ($sku_info['stock'] < $params['count']) $this->error('库存不足请重试!');
            } elseif (empty($params['sku_id'])) {
                $sku_info['id']    = 0;
                $sku_info['price'] = $goods_info['price'];
                $sku_info['image'] = $goods_info['image'];
                if ($goods_info['stock'] < $params['count']) $this->error('库存不足请重试!');
            }


            //扣除库存
            $StockInit->dec_stock($sku_info['id'], $params['count'], $params['goods_id']);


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
            $order_detail['image']        = cmf_get_asset_url($sku_info['image']);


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


        //支付方式:1微信支付,2余额支付,3组合支付
        if ($params['pay_type'] == 3) {
            $params['balance'] = $this->user_info['balance'];
            $params['amount']  = round($params['amount'] - $params['balance'], 2);

            //下单扣除余额,如果微信未支付,余额退回
            $MemberModel->dec_balance($this->user_id, $params['balance'], '支付订单', 0, $order_num, 1);
            if ($params['amount'] <= 0) $this->error('非法操作!');
        }

        //余额支付
        if ($params['pay_type'] == 2) {
            $params['balance'] = $amount;
            if ($amount > $this->user_info['balance']) $this->error('余额不足!');

            //下单扣除余额,如取消订单,余额返回
            $MemberModel->dec_balance($this->user_id, $params['balance'], '支付订单', 0, $order_num, 1);
            $params['amount'] = 0;
        }


        $result = $ShopOrderInit->edit_post($params);
        if (empty($result)) $this->error('失败请重试');


        // 提交事务
        Db::commit();

        $this->success('下单成功', ['order_num' => $order_num]);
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

        $ShopOrderModel       = new \initmodel\ShopOrderModel();//订单管理
        $ShopOrderDetailModel = new \initmodel\ShopOrderDetailModel();//订单详情
        $StockInit            = new \init\StockInit();
        $MemberModel          = new \initmodel\MemberModel(); //会员管理  (ps:InitModel)


        $where = [];
        if ($params['id']) $where[] = ['id', '=', $params['id']];
        if ($params['order_num']) $where[] = ['order_num', '=', $params['order_num']];

        $order = $ShopOrderModel->where($where)->find();
        if (empty($order)) $this->error('暂无数据');


        //处理订单
        $update['status']      = 10;
        $update['update_time'] = time();
        $update['cancel_time'] = time();
        $result                = $ShopOrderModel->where($where)->strict(false)->update($update);


        //添加库存
        $order_detail = $ShopOrderDetailModel->where('order_num', '=', $params['order_num'])->select();
        foreach ($order_detail as $k => $v) {
            $StockInit->inc_stock($v['sku_id'], $v['count'], $v['goods_id']);
        }


        //如果余额+微信支付,微信未支付,将余额返回
        if ($order['pay_type'] == 3) {
            $MemberModel->inc_balance($order['user_id'], $order['balance'], '取消订单', $order['id'], $order['order_num'], 40);

            //微信支付,退钱
            $Pay           = new PayController();
            $OrderPayModel = new \initmodel\OrderPayModel();
            $order_num     = $OrderPayModel->add($order['openid'], $order['order_num'], 0, 0, 0, 0, 1);
            $res           = $Pay->wx_pay_refund($order_num, $order['amount']);
            $res           = json_decode($res['data'], true);
            Log::write('wx_pay_refund');
            Log::write($res);
        }
        //余额支付
        if ($order['pay_type'] == 2) {
            $MemberModel->inc_balance($order['user_id'], $order['balance'], '取消订单', $order['id'], $order['order_num'], 40);
        }

        //微信支付,退钱
        if ($order['pay_type'] == 1) {
            $Pay           = new PayController();
            $OrderPayModel = new \initmodel\OrderPayModel();
            $order_num     = $OrderPayModel->add($order['openid'], $order['order_num'], 0, 0, 0,0,1);
            $res           = $Pay->wx_pay_refund($order_num, $order['amount']);
            $res           = json_decode($res['data'], true);
            Log::write('wx_pay_refund');
            Log::write($res);
        }

        if (empty($result)) $this->error('失败请重试');

        $this->success("取消成功");
    }


    /**
     * 确定收货
     * @OA\Post(
     *     tags={"订单管理"},
     *     path="/wxapp/shop_order/take_order",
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
     *   test_environment: http://shopbuy.site/api/wxapp/shop_order/take_order
     *   official_environment: https://kf152.aulod.com/api/wxapp/shop_order/take_order
     *
     */
    public function take_order()
    {
        $this->checkAuth();

        $params         = $this->request->param();
        $ShopOrderModel = new \initmodel\ShopOrderModel();//订单管理


        $where = [];
        if ($params['id']) $where[] = ['id', '=', $params['id']];
        if ($params['order_num']) $where[] = ['order_num', '=', $params['order_num']];

        //用户确定收货
        $order = $ShopOrderModel->where($where)->find();
        if (empty($order)) $this->error('暂无数据');
        if ($order['status'] != 4) $this->error('非法操作');

        //处理订单
        $update['status']             = 8;
        $update['accomplish_time']    = time();
        $update['take_delivery_time'] = time();
        $update['update_time']        = time();
        $result                       = $ShopOrderModel->where($where)->strict(false)->update($update);


        if (empty($result)) $this->error('失败请重试');

        $this->success("收货成功");
    }


    /**
     * 完成订单 (不用)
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
        $ShopOrderModel = new \initmodel\ShopOrderModel();//订单管理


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


        $this->success('已完成');
    }


}
