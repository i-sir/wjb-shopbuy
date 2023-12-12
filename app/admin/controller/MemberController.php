<?php

namespace app\admin\controller;

use api\wxapp\model\MemberModel;
use think\facade\Db;

/**
 * @adminMenuRoot(
 *     'name'   =>'Member',
 *     'action' =>'default',
 *     'parent' =>'',
 *     'display'=> true,
 *     'order'  => 10000,
 *     'icon'   =>'cogs',
 *     'remark' =>'会员管理',
 * )
 */
class MemberController extends BaseController
{


    public function initialize()
    {

        //会员管理

        parent::initialize();


        $params      = $this->request->param();
        foreach ($params as $k => $v) {
            $this->assign($k, $v);
        }




    }


    /**
     * 展示
     * @adminMenu(
     *     'name'   => 'Member',
     *     'parent' => 'default',
     *     'display'=> true,
     *     'hasView'=> true,
     *     'order'  => 10000,
     *     'icon'   => '',
     *     'remark' => '会员管理',
     *     'param'  => ''
     * )
     */
    public function index()
    {
        $params      = $this->request->param();
        $MemberModel = new \app\admin\model\MemberModel();//会员管理

        $this->assign("excel", $params);//导出使用


        $where = [];

        if ($params['name']) {
            $where[] = ['nickname|phone', 'like', "%" . $params['name'] . "%"];
            $this->assign("name", $params['name']);
        }


        if ($params['test']) {
            $where[] = ['test', '=', $params['test']];
            $this->assign("test", $params['test']);
        }


        $result = $MemberModel->get_list_paginate($params, $where);


        $this->assign("list", $result);
        $this->assign('page', $result->render());//单独提取分页出来


        return $this->fetch();
    }


    //编辑详情
    public function edit()
    {
        $id          = $this->request->param('id');
        $MemberModel = new \app\admin\model\MemberModel();//会员管理


        $where   = [];
        $where[] = ['id', '=', $id];
        $result  = $MemberModel->get_find($where);


        if (empty($result)) $this->error("暂无数据");

        $toArray = $result->toArray();
        foreach ($toArray as $k => $v) {
            $this->assign($k, $v);
        }

        return $this->fetch();
    }


    //提交编辑
    public function edit_post()
    {
        $params      = $this->request->param();
        $MemberModel = new \app\admin\model\MemberModel();//会员管理


        $result = $MemberModel->edit_post($params);
        if (empty($result)) $this->error('失败请重试');


        $this->success("保存成功", 'index');
    }


    //添加
    public function add()
    {
        return $this->fetch();
    }


    //添加提交
    public function add_post()
    {
        $params      = $this->request->param();
        $MemberModel = new \app\admin\model\MemberModel();//会员管理


        $result = $MemberModel->edit_post($params);
        if (empty($result)) $this->error('失败请重试');


        $this->success("保存成功", 'index');
    }


    //查看详情
    public function find()
    {
        $id          = $this->request->param('id');
        $MemberModel = new \app\admin\model\MemberModel();//会员管理


        $where   = [];
        $where[] = ['id', '=', $id];
        $result  = $MemberModel->get_find($where);


        if (empty($result)) $this->error("暂无数据");


        $toArray = $result->toArray();
        foreach ($toArray as $k => $v) {
            $this->assign($k, $v);
        }


        return $this->fetch();
    }


    //删除
    public function delete()
    {
        $id          = $this->request->param('id/a');
        $MemberModel = new \app\admin\model\MemberModel();//会员管理


        if (empty($id)) $id = $this->request->param('ids/a');


        $result = $MemberModel->delete_post($id);
        if (empty($result)) $this->error('失败请重试');


        $this->success("删除成功");
    }


    //修改推荐
    public function recommend_post()
    {

        $is_recommend = $this->request->param('is_recommend');
        $MemberModel  = new \app\admin\model\MemberModel();//会员管理


        $id = $this->request->param('id/a');
        if (empty($id)) $id = $this->request->param('ids/a');


        $result = $MemberModel->recommend_post($id, $is_recommend);
        if (empty($result)) $this->error('失败请重试');


        $this->success("保存成功");
    }


    //修改状态
    public function status_post()
    {
        $status      = $this->request->param('status');
        $MemberModel = new \app\admin\model\MemberModel();//会员管理


        $id = $this->request->param('id/a');


        if (empty($id)) $id = $this->request->param('ids/a');
        if (empty($id) || $status == '') $this->error('参数错误');


        $result = $MemberModel->status_post($id, $status);
        if (empty($result)) $this->error('失败请重试');


        $this->success("保存成功");
    }


    //更新排序
    public function list_order_post()
    {
        $params      = $this->request->param('list_order/a');
        $MemberModel = new \app\admin\model\MemberModel();//会员管理


        $result = $MemberModel->list_order_post($params);
        if (empty($result)) $this->error('失败请重试');


        $this->success("保存成功");
    }


    /******************************************   导出  ********************************************************/
    public function export_url()
    {
        $params = $this->request->param('ids/a');
        $ids    = '';
        foreach ($params as $v) {
            $ids .= 'ids[]=' . $v . '&';
        }

        $url = cmf_get_domain() . '/api/wxapp/excel/member_export?' . $ids;

        $this->success('加载完毕,请下载', $url);
    }







    /******************************************   余额操作 & 积分操作  ********************************************************/
    /**
     * 余额日志表
     * CREATE TABLE `cmf_member_balance` (
     * `id` bigint(20) NOT NULL AUTO_INCREMENT,
     * `user_id` int(11) NOT NULL,
     * `type` tinyint(6) NOT NULL COMMENT '类型：1=收入，2=支出',
     * `price` decimal(10,2) DEFAULT NULL COMMENT '变动金额',
     * `content` varchar(100) NOT NULL COMMENT '变动说明',
     * `createtime` int(11) NOT NULL DEFAULT '0' COMMENT '创建日期',
     * `order_type` int(11) NOT NULL DEFAULT '0' COMMENT '订单类型 ',
     * `order_id` int(11) DEFAULT '0' COMMENT '订单ID',
     * `order_num` varchar(100) DEFAULT NULL,
     * PRIMARY KEY (`id`),
     * KEY `uid` (`user_id`)
     * ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COMMENT='会员账户余额变动记录';
     */

    /**
     * 积分日志表
     * CREATE TABLE `cmf_member_jifen` (
     * `id` int(11) NOT NULL AUTO_INCREMENT,
     * `user_id` int(11) NOT NULL,
     * `type` tinyint(6) NOT NULL COMMENT '类型：1=收入，2=支出',
     * `price` decimal(10,0) DEFAULT NULL COMMENT '变动金额',
     * `content` varchar(100) NOT NULL COMMENT '变动说明',
     * `createtime` int(11) NOT NULL DEFAULT '0' COMMENT '创建日期',
     * `order_type` int(11) NOT NULL DEFAULT '0' COMMENT '订单类型 ',
     * `order_id` int(11) DEFAULT '0' COMMENT '订单ID',
     * `order_num` varchar(100) DEFAULT NULL,
     * PRIMARY KEY (`id`)
     * ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COMMENT='会员—积分';
     */


    //操作 积分 或余额
    public function operate()
    {
        $params = $this->request->param();
        foreach ($params as $k => $v) {
            $this->assign($k, $v);
        }
        return $this->fetch();
    }


    //提交
    public function operate_post()
    {
        $params      = $this->request->param();
        $MemberModel = new \app\admin\model\MemberModel();//会员管理
        $member      = $MemberModel->where('id', '=', $params['id'])->find();


        if ($params['operate_type'] == 1) {
            //余额

            if ($params['type'] == 1) {
                //增加
                MemberModel::inc_balance($params['id'], $params['price'], $params['content'], 0, cmf_order_sn(6), 100);
            }

            if ($params['type'] == 2) {
                //扣除
                if ($member['balance'] < $params['price']) $this->error('请输入正确金额');
                MemberModel::dec_balance($params['id'], $params['price'], $params['content'], 0, cmf_order_sn(6), 100);
            }
        }


        if ($params['operate_type'] == 2) {
            //积分


            if ($params['type'] == 1) {
                //增加
                MemberModel::inc_jifen($params['id'], $params['price'], $params['content'], 0, cmf_order_sn(6), 100);
            }

            if ($params['type'] == 2) {
                //扣除
                if ($member['jifen'] < $params['price']) $this->error('请输入正确金额');
                MemberModel::dec_jifen($params['id'], $params['price'], $params['content'], 0, cmf_order_sn(6), 100);
            }
        }

        $this->success('操作成功');
    }


    //编辑详情
    public function log()
    {
        $params = $this->request->param();
        foreach ($params as $k => $v) {
            $this->assign($k, $v);
        }

        //数据库
        if ($params['type'] == 1) $name = 'member_balance';
        if ($params['type'] == 2) $name = 'member_jifen';
        if (empty($params['type'])) $name = 'member_balance';

        if ($name == 'member_balance') {
            $this->assign('type', 1);
            $this->assign('type1', 'class="active"');
        }
        if ($name == 'member_jifen') {
            $this->assign('type', 2);
            $this->assign('type2', 'class="active"');
        }


        //筛选条件
        $map   = [];
        $map[] = ['user_id', '=', $params['user_id']];
        $map[] = $this->getBetweenTime($params['beginTime'], $params['endTime']);
        if ($params['name']) $map[] = ['content', 'like', '%' . $params['name'] . '%'];

        $type   = [1 => '收入', 2 => '支出'];
        $result = Db::name($name)
            ->where($map)
            ->order('id desc')
            ->paginate(['list_rows' => 15, 'query' => $params])
            ->each(function ($item, $key) use ($type) {

                $item['type_name'] = $type[$item['type']];

                return $item;
            });


        $this->assign("list", $result);
        $this->assign('page', $result->render());//单独提取分页出来

        return $this->fetch();
    }


    public function children()
    {
        $params      = $this->request->param();
        $MemberModel = new \app\admin\model\MemberModel();//会员管理

        $where = [];
        if ($params['pid']) {
            $where[] = ['pid', '=', $params['pid']];
            $this->assign("pid", $params['pid']);
        }


        $result = $MemberModel->get_list_paginate($params, $where);


        $this->assign("list", $result);
        $this->assign('page', $result->render());//单独提取分页出来


        return $this->fetch();
    }

}
