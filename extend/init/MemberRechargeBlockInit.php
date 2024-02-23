<?php

namespace init;


/**
 * @Init(
 *     "name"            =>"MemberRechargeBlock",
 *     "table_name"      =>"member_recharge_block",
 *     "model_name"      =>"MemberRechargeBlockModel",
 *     "remark"          =>"充值卡管理",
 *     "author"          =>"",
 *     "create_time"     =>"2023-12-24 17:41:12",
 *     "version"         =>"1.0",
 *     "use"             => new \init\MemberRechargeBlockInit();
 * )
 */

use think\facade\Db;


class MemberRechargeBlockInit extends Base
{
    public $status      = [10 => '未使用', 15 => '已绑定', 20 => '已使用', 30 => '已作废', 40 => '已过期'];//状态
    public $status_list = [10 => '未使用',  20 => '已使用', 40 => '已过期'];//状态
    public $findField   = '*';
    public $listField   = '*';


    /**
     * 获取列表
     * @param $where    条件
     * @param $order    排序
     * @param $params   扩充参数
     * @param $is_admin 访问类型
     * @return false|mixed
     */
    public function get_list($where = [], $order = 'id desc', $params = [], $is_admin = false)
    {
        $MemberRechargeBlockModel = new \initmodel\MemberRechargeBlockModel(); //充值卡管理  (ps:InitModel)
        $MemberInit               = new \init\MemberInit();//会员管理 (ps:InitController)


        $result = $MemberRechargeBlockModel
            ->where($where)
            ->order($order)
            ->field($this->listField)
            ->limit($params["limit"] ?? 10000)
            ->select()
            ->each(function ($item, $key) use ($params, $is_admin, $MemberInit) {

                //处理数据
                $item['status_text'] = $this->status[$item['status']];//状态


                $user_info         = $MemberInit->get_find(['id' => $item['user_id']]);
                $item['user_info'] = $user_info;


                if ($params["is_export"]) {
                    //导出数据处理
                    $item["create_time"] = date("Y-m-d H:i:s", $item["create_time"]);
                }

                return $item;
            });

        if (!$is_admin && empty(count($result))) return false;

        return $result;
    }


    /**
     * 分页查询
     * @param $where    条件
     * @param $order    排序
     * @param $params   扩充参数
     * @param $is_admin 访问类型
     * @return mixed
     */
    public function get_list_paginate($where = [], $order = "id desc", $params = [], $is_admin = false)
    {
        $MemberRechargeBlockModel = new \initmodel\MemberRechargeBlockModel(); //充值卡管理  (ps:InitModel)
        $MemberInit               = new \init\MemberInit();//会员管理 (ps:InitController)


        $result = $MemberRechargeBlockModel
            ->where($where)
            ->order($order)
            ->field($this->listField)
            ->paginate(["list_rows" => $params["page_size"] ?? 15, "query" => $params])
            ->each(function ($item, $key) use ($params, $is_admin, $MemberInit) {


                //处理数据
                $item['status_text'] = $this->status[$item['status']];//状态


                $user_info         = $MemberInit->get_find(['id' => $item['user_id']]);
                $item['user_info'] = $user_info;


                return $item;
            });


        if (!$is_admin && $result->isEmpty()) return false;


        return $result;
    }


    /**
     * 获取详情
     * @param $where    条件
     * @param $params   扩充参数
     * @param $is_admin 是否为后台
     * @return false|mixed
     */
    public function get_find($where = [], $params = [], $is_admin = false)
    {
        $MemberRechargeBlockModel = new \initmodel\MemberRechargeBlockModel(); //充值卡管理  (ps:InitModel)
        $MemberInit               = new \init\MemberInit();//会员管理 (ps:InitController)


        $item = $MemberRechargeBlockModel->where($where)->field($this->findField)->find();

        if (empty($item)) return false;


        //公共处理数据

        $user_info         = $MemberInit->get_find(['id' => $item['user_id']]);
        $item['user_info'] = $user_info;


        //处理数据
        $item['status_text'] = $this->status[$item['status']];//状态


        if (!$is_admin) {
            //api处理文件


        } else {
            //admin处理文件

        }

        return $item;
    }


    /**
     * 前端  编辑&添加
     * @param $params 参数
     * @return void
     */
    public function api_edit_post($params = [])
    {
        $result = false;

        //处理共同数据


        $result = $this->edit_post($params);//api提交

        return $result;
    }


    /**
     * 后台  编辑&添加
     * @param $model  类
     * @param $params 参数
     * @return void
     */
    public function admin_edit_post($params = [])
    {
        $result = false;

        //处理共同数据


        $result = $this->edit_post($params);//admin提交

        return $result;
    }


    /**
     * 提交 编辑&添加
     * @param $params
     * @return void
     */
    public function edit_post($params)
    {
        $MemberRechargeBlockModel = new \initmodel\MemberRechargeBlockModel(); //充值卡管理  (ps:InitModel)
        $item                     = $this->get_find(["id" => $params["id"]]);


        if (!empty($params["id"])) {
            //编辑
            $params["update_time"] = time();
            $result                = $MemberRechargeBlockModel->strict(false)->update($params);
            if ($result) $result = $params["id"];
        } else {

            $end_time = strtotime($params["end_time"]);

            $insertAll = [];
            for ($i = 0; $i <= $params['number']; $i++) {
                $insertAll[$i]['code']        = $this->get_code();
                $insertAll[$i]['order_num']   = cmf_order_sn(6);
                $insertAll[$i]['balance']     = $params['balance'];
                $insertAll[$i]['end_time']    = $end_time;
                $insertAll[$i]['create_time'] = time();
            }

            //添加
            $result = $MemberRechargeBlockModel->strict(false)->insertAll($insertAll);
        }

        return $result;
    }

    /**
     * 获取唯一性code
     * @param int $length
     * @return false|string
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function get_code($length = 15)
    {
        $MemberRechargeBlockModel = new \initmodel\MemberRechargeBlockModel(); //充值卡管理  (ps:InitModel)
        $permitted_chars          = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $code                     = substr(str_shuffle($permitted_chars), 0, $length);
        $is_code                  = $MemberRechargeBlockModel->where('code', '=', $code)->find();//查询本表是否存在
        if ($is_code) $this->get_code();
        return $code;
    }

    /**
     * 提交(副本,无任何操作) 编辑&添加
     * @param $params
     * @return void
     */
    public function edit_post_two($params)
    {
        $MemberRechargeBlockModel = new \initmodel\MemberRechargeBlockModel(); //充值卡管理  (ps:InitModel)
        $item                     = $this->get_find(["id" => $params["id"]]);


        if (!empty($params["id"])) {
            //编辑
            $params["update_time"] = time();
            $result                = $MemberRechargeBlockModel->strict(false)->update($params);
            if ($result) $result = $params["id"];
        } else {
            //添加
            $params["create_time"] = time();
            $result                = $MemberRechargeBlockModel->strict(false)->insert($params, true);
        }

        return $result;
    }


    /**
     * 删除数据 软删除
     * @param $id     传id  int或array都可以
     * @param $type   1软删除 2真实删除
     * @param $params 扩充参数
     * @return void
     */
    public function delete_post($id, $type = 1, $params = [])
    {
        $MemberRechargeBlockModel = new \initmodel\MemberRechargeBlockModel(); //充值卡管理  (ps:InitModel)


        if ($type == 1) $result = $MemberRechargeBlockModel->destroy($id);//软删除 数据表字段必须有delete_time
        if ($type == 2) $result = $MemberRechargeBlockModel->destroy($id, true);//真实删除

        return $result;
    }


    /**
     * 删除数据 版本1.0不用了
     * @param $where     where 条件
     * @param $type      1真实删除 2软删除
     * @param $params    扩充参数
     * @return void
     */
    public function delete_post_v1($where, $type = 1, $params = [])
    {
        $MemberRechargeBlockModel = new \initmodel\MemberRechargeBlockModel(); //充值卡管理  (ps:InitModel)

        if ($type == 1) $result = $MemberRechargeBlockModel->where($where)->delete();//真实删除

        if ($type == 2) $result = $MemberRechargeBlockModel->where($where)->strict(false)->update(["delete_time" => time()]);//软删除


        return $result;
    }


    /**
     * 后台批量操作
     * @param $id
     * @param $params 修改值
     * @return void
     */
    public function batch_post($id, $params = [])
    {
        $MemberRechargeBlockModel = new \initmodel\MemberRechargeBlockModel(); //充值卡管理  (ps:InitModel)

        $where   = [];
        $where[] = ["id", "in", $id];//$id 为数组


        $params["update_time"] = time();
        $result                = $MemberRechargeBlockModel->where($where)->strict(false)->update($params);//修改状态

        return $result;
    }


    /**
     * 后台  排序
     * @param $list_order 排序
     * @param $params     扩充参数
     * @return void
     */
    public function list_order_post($list_order, $params = [])
    {
        $MemberRechargeBlockModel = new \initmodel\MemberRechargeBlockModel(); //充值卡管理   (ps:InitModel)

        foreach ($list_order as $k => $v) {
            $where   = [];
            $where[] = ["id", "=", $k];
            $result  = $MemberRechargeBlockModel->where($where)->strict(false)->update(["list_order" => $v, "update_time" => time()]);//排序
        }

        return $result;
    }


}
