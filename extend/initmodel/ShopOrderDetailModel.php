<?php

namespace initmodel;

/**
    * @AdminModel(
    *     "name"             =>"ShopOrderDetail",
    *     "table_name"       =>"shop_order_detail",
    *     "model_name"       =>"ShopOrderDetailModel",
    *     "remark"           =>"订单详情",
    *     "author"           =>"",
    *     "create_time"      =>"2023-12-21 10:56:56",
    *     "version"          =>"1.0",
    *     "use"              => new \initmodel\ShopOrderDetailModel();
    * )
    */


use think\facade\Db;
use think\Model;
use think\model\concern\SoftDelete;


class ShopOrderDetailModel extends Model{

	protected $name = 'shop_order_detail';//订单详情

	//软删除
	protected $hidden            = ['delete_time'];
	protected $deleteTime        = 'delete_time';
    protected $defaultSoftDelete = 0;
    use SoftDelete;
}
