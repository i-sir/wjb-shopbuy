<?php

namespace api\wxapp\controller;

use think\facade\Cache;


error_reporting(0);

/**
 * 快递一百查询快递信息
 * /wxapp/kd_hundred/do_query
 */
class KdHundredController extends AuthController
{


    /**
     * 快递 查询
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @OA\Post(
     *     tags={"快递100模块"},
     *    @OA\Parameter(
     *         name="com",
     *         in="query",
     *         description="快递公司编码",
     *         required=true,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *    @OA\Parameter(
     *         name="num",
     *         in="query",
     *         description="快递单号",
     *         required=true,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *    @OA\Parameter(
     *         name="phone",
     *         in="query",
     *         description="手机号",
     *         required=true,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     path="/wxapp/kd_hundred/do_query",
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function do_query()
    {
        $com   = $this->request->param('com');
        $num   = $this->request->param('num');
        $phone = $this->request->param('phone');

        if (empty($com) || empty($num) || empty($phone)) $this->error('请完善信息');


        $KdHundredInit = new \init\KdHundredInit();//快递100
        $result        = $KdHundredInit->do_query($com, $num, $phone);
        if (empty($result)) $this->error('失败请重试!');

        $this->success('查询成功', $result);
    }


}