<?php

namespace app\admin\controller;


use api\wxapp\model\MemberModel;

/**
 * @adminMenuRoot(
 *     'name'   =>'Leave',
 *     'action' =>'default',
 *     'parent' =>'',
 *     'display'=> true,
 *     'order'  => 10000,
 *     'icon'   =>'cogs',
 *     'remark' =>''
 * )
 */
class LeaveController extends BaseController
{
    public function initialize()
    {
        parent::initialize();

        $this->model       = new \app\admin\model\Leave();
        $this->MemberModel = new MemberModel();
    }

    /**
     * 展示
     * @adminMenu(
     *     'name'   => 'Leave',
     *     'parent' => 'default',
     *     'display'=> true,
     *     'hasView'=> true,
     *     'order'  => 10000,
     *     'icon'   => '',
     *     'remark' => '',
     *     'param'  => ''
     * )
     */
    public function index()
    {
        $params = $this->request->param();
        $where  = [];
        if ($params['name']) {
            $where[] = ['name', 'like', "%{$params['name']}%"];
            $this->assign("name", $params['name']);
        }


        $where = array_merge($this->where, $where);
        $list  = $this->model->where($where)->order('id desc')->paginate([
            'list_rows' => 20,
            'query'     => $this->request->param()
        ])->each(function ($item, $key) {
            if ($item['user_id']) $item['user_info'] = $this->MemberModel->where('id', '=', $item['user_id'])->find();
            return $item;
        });


        $this->assign("list", $list);
        $this->assign('page', $list->render());//单独提取分页出来

        return $this->fetch();
    }




}
