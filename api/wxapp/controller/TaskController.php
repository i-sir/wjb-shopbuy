<?php

namespace api\wxapp\controller;

/**
 * @ApiMenuRoot(
 *     'name'   =>'Task',
 *     'action' =>'default',
 *     'parent' =>'',
 *     'display'=> true,
 *     'order'  => 10000,
 *     'icon'   =>'cogs',
 *     'remark' =>'定时任务'
 * )
 */

use init\Task;
use think\facade\Db;
use think\facade\Log;
use think\facade\Cache;


error_reporting(0);


class TaskController
{

    /**
     * 执行定时任务
     * http://w.top/api/wxapp/task/index
     * @return void
     */
    public function index()
    {
        $task = new Task();
        $task->operation_vip();//处理vip


        echo '执行成功' . date('Y-m-d H:i:s');
    }


}