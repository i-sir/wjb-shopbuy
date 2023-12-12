<?php

namespace app\admin\model;

use think\facade\Db;
use think\model\concern\SoftDelete;


class MemberModel extends Base
{
    protected $name = 'member';//会员管理

    protected $deleteTime        = 'delete_time';
    protected $defaultSoftDelete = 0;
    use SoftDelete;


    /**
     * 查询列表
     * @param $parasm 参数
     * @param $where  条件
     * @param $order  排序
     * @return \think\Paginator
     * @throws \think\db\exception\DbException
     */
    public function get_list($parasm = [], $where = [], $order = 'id desc')
    {
        $this->model = new self();


        $result = $this->model
            ->where($where)
            ->order($order)
            ->select()
            ->each(function ($item, $key) {

                //处理数据
                $item['recommend'] = $this->recommend[$item['is_recommend']];


                return $item;
            });


        return $result;
    }


    /**
     * 查询列表(分页)
     * @param $parasm 参数
     * @param $where  条件
     * @param $order  排序
     * @return \think\Paginator
     * @throws \think\db\exception\DbException
     */
    public function get_list_paginate($parasm = [], $where = [], $order = 'id desc')
    {
        $this->model = new self();


        $result = $this->model
            ->where($where)
            ->order($order)
            ->paginate(['list_rows' => 15, 'query' => $parasm])
            ->each(function ($item, $key) {


                //处理数据
                $item['recommend'] = $this->recommend[$item['is_recommend']];


                return $item;
            });


        return $result;
    }


    /**
     * 查询详情
     * @param $where id值 或者 where数组条件
     * @return void
     */
    public function get_find($where = [])
    {
        $this->model = new self();


        $result = $this->model->where($where)->find();


        if (empty($result)) return false;


        //处理数据


        return $result;
    }

    /**
     * 编辑&添加
     * @param $params 参数
     * @return void
     */
    public function edit_post($params = [])
    {
        $this->model = new self();


        $result = false;
        //处理共同数据


        if (!empty($params['id'])) {
            //编辑
            $params['update_time'] = time();
            $params['updatetime']  = time();


            $result = $this->model->strict(false)->update($params);
        } else {
            //添加
            $params['create_time'] = time();
            $params['createtime']  = time();


            $result = $this->model->strict(false)->insert($params);
        }


        return $result;
    }


    /**
     * 删除数据
     * @param $id   删除id 数组
     * @param $type 1真实删除 2软删除
     * @return void
     */
    public function delete_post($id, $type = 1)
    {
        $this->model = new self();

        if ($type == 1) $result = $this->model->destroy($id);//软删除
        if ($type == 2) $result = $this->model->destroy($id, true);//真实删除

        return $result;
    }


    /**
     * 更改推荐状态
     * @param $id
     * @param $recommend 修改值
     * @return void
     */
    public function recommend_post($id = [], $is_recommend = 0)
    {
        $this->model = new self();


        $where   = [];
        $where[] = ['id', 'in', $id];//$id 为数组


        $result = $this->model->where($where)->strict(false)->update(['is_recommend' => $is_recommend, 'update_time' => time()]);//设为推荐


        return $result;
    }


    /**
     * 更改状态
     * @param $id
     * @param $status 状态值
     * @return void
     */
    public function status_post($id = [], $status = 0)
    {
        $this->model = new self();


        $where   = [];
        $where[] = ['id', 'in', $id];//$id 为数组


        $result = $this->model->where($where)->strict(false)->update(['status' => $status, 'update_time' => time()]);//设为推荐


        return $result;
    }


    /**
     * 更改推荐状态
     * @param $list_order
     * @return void
     */
    public function list_order_post($list_order)
    {
        $this->model = new self();


        foreach ($list_order as $k => $v) {
            $where   = [];
            $where[] = ['id', '=', $k];

            $this->model->where($where)->strict(false)->update(['list_order' => $v, 'update_time' => time()]);//排序
        }


        return true;
    }


}
