<?php

namespace app\admin\model;

use think\exception\HttpResponseException;
use think\Response;

class Base extends \think\Model
{

    /**
     * 架构函数
     * @access public
     * @param array $data 数据
     */
    // public function __construct( )
    // {
    //     parent::__construct();// 执行初始化操作
    //
    // }


    /**
     * 处理上传数组图片
     * @param $images
     * @return void
     */
    public function setImages($images = [])
    {
        $result = implode(',', $images);
        return $result;
    }


    /**
     * 获取图片 数组 短路径
     * @param $images 图片
     * @param $field 返回字段
     * @return array
     */
    public function getImages($images = '', $field = 'images')
    {
        $images = explode(",", $images);
        return $images;
    }


    /**
     * 获取图片 数组 全路径
     * @param $images 图片
     * @param $field 返回字段
     * @return array
     */
    public function getImagesUrl($images = '', $field = 'images')
    {
        $images = explode(",", $images);

        if (is_array($images)) {
            for ($i = 0; $i < count($images); $i++) {
                $url[$i] = cmf_get_asset_url($images[$i]);
            }
            return $url;
        }

        return null;
    }

    /**
     * 处理上传内容数组打散字符串
     * @param $params
     * @return void
     */
    public function setParams($params = [], $separator = ',')
    {
        $result = implode($separator, $params);
        return $result;
    }


    /**
     * 处理上传内容数组打散字符串
     * @param $params
     * @return void
     */
    public function getParams($params = '', $separator = ',')
    {
        $result = explode($separator, $params);
        return $result;
    }


    /**
     * 地址转换为坐标
     */
    public function search_address($param)
    {
        $url    = "https://apis.map.qq.com/ws/geocoder/v1/?key=GGVBZ-DUV6J-N33FQ-FX3AE-HTJ56-N6FDP&address=" . $param;
        $result = file_get_contents($url);
        return json_decode($result, true);
    }


    /**
     * 坐标转换地址
     */
    public function reverse_address($params)
    {
        $url    = "https://apis.map.qq.com/ws/geocoder/v1/?location=" . $params . "&key=GGVBZ-DUV6J-N33FQ-FX3AE-HTJ56-N6FDP&get_poi=1";
        $result = file_get_contents($url);
        return json_decode($result, true);
    }


    /**
     *求两个已知经纬度之间的距离,单位为米
     * @param lng1,lng2 经度
     * @param lat1,lat2 纬度
     * @return float 距离，单位米
     * @edit www.jbxue.com
     **/
    function getdistance($lng1, $lat1, $lng2, $lat2)
    {
        // 将角度转为狐度
        $radLat1 = deg2rad($lat1);// deg2rad()函数将角度转换为弧度
        $radLat2 = deg2rad($lat2);
        $radLng1 = deg2rad($lng1);
        $radLng2 = deg2rad($lng2);
        $a       = $radLat1 - $radLat2;
        $b       = $radLng1 - $radLng2;
        $s       = 2 * asin(sqrt(pow(sin($a / 2), 2) + cos($radLat1) * cos($radLat2) * pow(sin($b / 2), 2))) * 6378.137 * 1000;
        return $s;
    }

    /**
     * 根据ip转地区信息
     * @return mixed|null
     */
    public function get_ip_to_city()
    {
        if (getenv('HTTP_CLIENT_IP')) {
            $onlineip = getenv('HTTP_CLIENT_IP');
        } elseif (getenv('HTTP_X_FORWARDED_FOR')) {
            $onlineip = getenv('HTTP_X_FORWARDED_FOR');
        } elseif (getenv('REMOTE_ADDR')) {
            $onlineip = getenv('REMOTE_ADDR');
        } else {
            $onlineip = '';
        }
        $url  = file_get_contents("http://ip.taobao.com/outGetIpInfo?ip=$onlineip&accessKey=alibaba-inc");
        $res1 = json_decode($url, true);
        $data = $res1;
        if ($data['data']) {
            return $data['data'];
        } else {
            return null;
        }
    }


    /**
     * 获取时间区间值
     * @param $begin 开始时间 2022-11-1 15:53:55
     * @param $end 结束时间 create_time
     * @param $beginField 开始时间字段名
     * @param $endField 结束时间字段名
     * @return array   [$beginField, 'between', [$beginTime, $endTime]];
     */
    public function getBetweenTime($begin = '', $end = '', $beginField = 'create_time', $endField = 'create_time')
    {
        $where[] = [$beginField, 'between', [0, 999999999999]];

        if (!empty($begin)) {
            unset($where);
            $beginTime = strtotime($begin);
            $where[]   = [$beginField, 'between', [$beginTime, 999999999999]];
        }

        if (!empty($end)) {
            unset($where);
            $endTime = strtotime($end . '23:59:59');
            $where[] = [$beginField, 'between', [0, $endTime]];
        }

        if (!empty($begin) && !empty($end)) {
            unset($where);
            $beginTime = strtotime($begin);
            $endTime   = strtotime($end . '23:59:59');
            $where     = [$beginField, 'between', [$beginTime, $endTime]];
        }
        return $where;
    }


    /**
     * 获取当前的response 输出类型
     * @access protected
     * @return string
     */
    protected function getResponseType()
    {
        return 'json';
    }

    /**
     * 操作成功跳转的快捷方法
     * @access protected
     * @param mixed $msg    提示信息
     * @param mixed $data   返回的数据
     * @param array $header 发送的Header信息
     * @return void
     */
    protected function success($msg = '', $data = '', array $header = [])
    {
        $code   = 1;
        $result = [
            'code' => $code,
            'msg'  => $msg,
            'data' => $data,
        ];

        $type                                   = $this->getResponseType();
        $header['Access-Control-Allow-Origin']  = '*';
        $header['Access-Control-Allow-Headers'] = 'X-Requested-With,Content-Type,XX-Device-Type,XX-Token,Authorization,XX-Api-Version,XX-Wxapp-AppId';
        $header['Access-Control-Allow-Methods'] = 'GET,POST,PATCH,PUT,DELETE,OPTIONS';
        $response                               = Response::create($result, $type)->header($header);
        throw new HttpResponseException($response);
    }

    /**
     * 操作错误跳转的快捷方法
     * @access protected
     * @param mixed $msg    提示信息,若要指定错误码,可以传数组,格式为['code'=>您的错误码,'msg'=>'您的错误消息']
     * @param mixed $data   返回的数据
     * @param array $header 发送的Header信息
     * @return void
     */
    protected function error($msg = '', $data = '', array $header = [])
    {
        $code = 0;
        if (is_array($msg)) {
            $code = $msg['code'];
            $msg  = $msg['msg'];
        }
        $result = [
            'code' => $code,
            'msg'  => $msg,
            'data' => $data,
        ];

        $type                                   = $this->getResponseType();
        $header['Access-Control-Allow-Origin']  = '*';
        $header['Access-Control-Allow-Headers'] = 'X-Requested-With,Content-Type,XX-Device-Type,XX-Token,Authorization,XX-Api-Version,XX-Wxapp-AppId';
        $header['Access-Control-Allow-Methods'] = 'GET,POST,PATCH,PUT,DELETE,OPTIONS';
        $response                               = Response::create($result, $type)->header($header);
        throw new HttpResponseException($response);
    }



}