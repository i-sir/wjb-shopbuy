<?php

namespace initmodel;

/**
 * @AdminModel(
 *     "name"             =>"Member",
 *     "table_name"       =>"member",
 *     "model_name"       =>"MemberModel",
 *     "remark"           =>"测试生成crud",
 *     "author"           =>"",
 *     "create_time"      =>"2023-06-14 15:16:47",
 *     "version"          =>"1.0",
 *     "use"              => new \initmodel\MemberModel();
 * )
 */

use think\facade\Db;
use think\Model;

class MemberModel extends Model
{
    protected $name = 'member';//用户信息


    /**
     * 获取用户信息
     * @param $user_id 用户id
     * @return mixed
     */
    public function get_user_info($user_id)
    {
        $item = (new self())->where('id', '=', $user_id)->find();
        if ($item) $item['avatar'] = cmf_get_asset_url($item['avatar']);

        return $item;
    }


}