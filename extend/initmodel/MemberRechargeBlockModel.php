<?php

namespace initmodel;

/**
    * @AdminModel(
    *     "name"             =>"MemberRechargeBlock",
    *     "table_name"       =>"member_recharge_block",
    *     "model_name"       =>"MemberRechargeBlockModel",
    *     "remark"           =>"充值卡管理",
    *     "author"           =>"",
    *     "create_time"      =>"2023-12-24 17:41:12",
    *     "version"          =>"1.0",
    *     "use"              => new \initmodel\MemberRechargeBlockModel();
    * )
    */


use think\facade\Db;
use think\Model;
use think\model\concern\SoftDelete;


class MemberRechargeBlockModel extends Model{

	protected $name = 'member_recharge_block';//充值卡管理

	//软删除
	protected $hidden            = ['delete_time'];
	protected $deleteTime        = 'delete_time';
    protected $defaultSoftDelete = 0;
    use SoftDelete;
}
