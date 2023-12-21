<?php

namespace initmodel;

/**
    * @AdminModel(
    *     "name"             =>"ShopGoods",
    *     "table_name"       =>"shop_goods",
    *     "model_name"       =>"ShopGoodsModel",
    *     "remark"           =>"商品管理",
    *     "author"           =>"",
    *     "create_time"      =>"2023-12-20 11:57:16",
    *     "version"          =>"1.0",
    *     "use"              => new \initmodel\ShopGoodsModel();
    * )
    */


use think\facade\Db;
use think\Model;
use think\model\concern\SoftDelete;


class ShopGoodsModel extends Model{

	protected $name = 'shop_goods';//商品管理

	//软删除
	protected $hidden            = ['delete_time'];
	protected $deleteTime        = 'delete_time';
    protected $defaultSoftDelete = 0;
    use SoftDelete;
}
