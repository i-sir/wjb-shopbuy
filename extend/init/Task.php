<?php

namespace init;

use think\facade\Db;
use think\facade\Log;
use think\facade\Cache;

/**
 * 定时任务
 */
class Task
{

    public function index()
    {
        $this->operation_vip();

        echo '执行成功' . date('Y-m-d H:i:s');
    }


    /**
     * 更新vip状态
     */
    public function operation_vip()
    {
        //操作vip   vip_time vip到期时间
        Db::name('member')->where('vip_time', '<', time())->update(['is_vip' => 0]);
    }

}