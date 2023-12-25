<?php

namespace api\wxapp\controller;

/**
 * @ApiController(
 *     "name"                    =>"Help",
 *     "controller_name"         =>"Help",
 *     "table_name"              =>"help",
 *     "remark"                  =>"帮助中心"
 *     "api_url"                 =>"/api/wxapp/help/index",
 *     "author"                  =>"",
 *     "create_time"             =>"2023-12-25 18:32:16",
 *     "version"                 =>"1.0",
 *     "use"                     => new \api\wxapp\controller\HelpController();
 *     "test_environment"        =>"http://shopbuy.site/api/wxapp/help/index",
 *     "official_environment"    =>"https://kf152.aulod.com/api/wxapp/help/index",
 * )
 */


use think\facade\Db;
use think\facade\Log;
use think\facade\Cache;


error_reporting(0);


class HelpController extends AuthController
{


    public function initialize()
    {
        //帮助中心

        parent::initialize();
    }


    /**
     * 默认接口
     * /api/wxapp/help/index
     * https://kf152.aulod.com/api/wxapp/help/index
     */
    public function index()
    {
        $this->success('帮助中心-接口请求成功');
    }


    /**
     * 帮助中心 列表
     * @OA\Post(
     *     tags={"帮助中心"},
     *     path="/wxapp/help/find_help_list",
     *
     *
     *
     *     @OA\Parameter(
     *         name="keyword",
     *         in="query",
     *         description="(选填)关键字搜索",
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
     *   test_environment: http://shopbuy.site/api/wxapp/help/find_help_list
     *   official_environment: https://kf152.aulod.com/api/wxapp/help/find_help_list
     *
     */
    public function find_help_list()
    {
        $HelpInit  = new \init\HelpInit();//帮助中心   (ps:InitController)
        $HelpModel = new \initmodel\HelpModel(); //帮助中心   (ps:InitModel)

        $params            = $this->request->param();
        $params["user_id"] = $this->user_id;

        $where   = [];
        $where[] = ['id', '>', 0];
        if ($params["keyword"]) $where[] = ["title|details", "like", "%{$params['keyword']}%"];
        if ($params["status"]) $where[] = ["status", "=", $params["status"]];


        $result = $HelpInit->get_list($where, "id desc", $params);
        if (empty($result)) $this->error("暂无信息!");

        $this->success("请求成功!", $result);
    }


    /**
     * 帮助中心 详情
     * @OA\Post(
     *     tags={"帮助中心"},
     *     path="/wxapp/help/find_help",
     *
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
     *   test_environment: http://shopbuy.site/api/wxapp/help/find_help
     *   official_environment: https://kf152.aulod.com/api/wxapp/help/find_help
     *
     */
    public function find_help()
    {
        $HelpInit  = new \init\HelpInit();//帮助中心    (ps:InitController)
        $HelpModel = new \initmodel\HelpModel(); //帮助中心   (ps:InitModel)

        $params            = $this->request->param();
        $params["user_id"] = $this->user_id;

        $where   = [];
        $where[] = ["id", "=", $params["id"]];

        $result = $HelpInit->get_find($where, $params);
        if (empty($result)) $this->error("暂无数据");

        $this->success("详情数据", $result);
    }


}
