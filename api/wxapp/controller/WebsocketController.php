<?php

namespace api\wxapp\controller;

use GatewayClient\Gateway;

class WebsocketController extends AuthController
{
    public function initialize()
    {
        parent::initialize();//初始化方法
    }


    /**
     *  client_id与uid绑定
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @OA\Post(
     *     tags={"会员中心模块"},
     *     path="/wxapp/websocket/bind_uid",
     *
     *
     *
     *     @OA\Parameter(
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
     *       @OA\Parameter(
     *         name="client_id",
     *         in="query",
     *         description="client_id",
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
     */
    public function bind_uid()
    {
        $this->checkAuth();

        $params = $this->request->param();
        $uid    = "M{$this->user_id}";
        Gateway::bindUid($params['client_id'], $uid);

        $this->success('绑定成功');
    }


}