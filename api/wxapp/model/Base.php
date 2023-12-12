<?php

namespace api\wxapp\model;

use think\exception\HttpResponseException;
use think\Response;

class Base extends \think\Model
{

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
     * 生成随机码
     * @param $length
     * @return false|string
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function get_code($length = 15)
    {
        $this->model         = new self();

        $permitted_chars = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $code            = substr(str_shuffle($permitted_chars), 0, $length);
        $is_code         = $this->model->where('code', '=', $code)->find();//查询本表是否存在

        if ($is_code) $this->get_code();

        return $code;
    }

}