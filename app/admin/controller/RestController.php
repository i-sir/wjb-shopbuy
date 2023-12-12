<?php

namespace app\admin\controller;

class RestController extends BaseController
{
    public function initialize()
    {
        parent::initialize();

        $this->model = new \app\common\model\Member();
    }


    /**
     * 地址转换为坐标
     */
    public function search_address_i()
    {
        $param  = $this->request->param();
        $url    = "https://apis.map.qq.com/ws/geocoder/v1/?key=XQABZ-Z6GWP-OWEDN-V3K2Y-W43D6-D4B5P&address={$param['address']}";
        $result = file_get_contents($url);
        exit($result);
    }

    /**
     * 坐标转换地址
     */
    public function reverse_address_i()
    {
        $param  = $this->request->param();
        $url    = "https://apis.map.qq.com/ws/geocoder/v1/?location={$param['lnglat']}&key=XQABZ-Z6GWP-OWEDN-V3K2Y-W43D6-D4B5P";//&get_poi=1 附近信息
        $result = file_get_contents($url);
        exit($result);
    }


}