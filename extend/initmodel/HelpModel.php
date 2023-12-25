<?php

namespace initmodel;

/**
    * @AdminModel(
    *     "name"             =>"Help",
    *     "table_name"       =>"help",
    *     "model_name"       =>"HelpModel",
    *     "remark"           =>"帮助中心",
    *     "author"           =>"",
    *     "create_time"      =>"2023-12-25 18:32:16",
    *     "version"          =>"1.0",
    *     "use"              => new \initmodel\HelpModel();
    * )
    */


use think\facade\Db;
use think\Model;
use think\model\concern\SoftDelete;


class HelpModel extends Model{

	protected $name = 'help';//帮助中心

	//软删除
	protected $hidden            = ['delete_time'];
	protected $deleteTime        = 'delete_time';
    protected $defaultSoftDelete = 0;
    use SoftDelete;
}
