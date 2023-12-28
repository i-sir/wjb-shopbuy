<?php

namespace init;

/**
 * @Init(
 *     "name"            =>"KdHundred",
 *     "table_name"      =>"",
 *     "model_name"      =>"",
 *     "remark"          =>"快递100查询快递",
 *     "author"          =>"",
 *     "create_time"     =>"2023-12-16 11:34:00",
 *     "version"         =>"1.0",
 *     "use"             => new \init\KdHundredInit();
 * )
 */

use think\facade\Cache;

class KdHundredInit
{
    public $key      = '';//用户key
    public $customer = '';//用户标识

    public function _init()
    {
        $this->key      = cmf_config('key');//用户key
        $this->customer = cmf_config('customer');//用户标识
    }


    /**
     * 查询
     * @param $com   快递公司编码
     * @param $num   快递单号
     * @param $phone 手机号
     * @return mixed
     */
    public function do_query($com = 0, $num = 0, $phone = 0)
    {
        $this->_init();//初始化配置

        //检测缓存中是否存在
        $result = Cache::get("kd_hundred_num{$num}");
        if ($result) return $result;


        //参数设置
        $key      = $this->key;         //客户授权key
        $customer = $this->customer;      //查询公司编号
        $param    = array(
            'com'      => $com,             //快递公司编码
            'num'      => $num,             //快递单号
            'phone'    => $phone,           //手机号
            'from'     => '',               //出发地城市
            'to'       => '',               //目的地城市
            'resultv2' => '1'               //开启行政区域解析
        );
        //请求参数
        $post_data             = array();
        $post_data["customer"] = $customer;
        $post_data["param"]    = json_encode($param);
        $sign                  = md5($post_data["param"] . $key . $post_data["customer"]);
        $post_data["sign"]     = strtoupper($sign);
        $url                   = 'http://poll.kuaidi100.com/poll/query.do';    //实时查询请求地址
        $params                = "";
        foreach ($post_data as $k => $v) {
            $params .= "$k=" . urlencode($v) . "&";              //默认UTF-8编码格式
        }
        $post_data = substr($params, 0, -1);
        $ch        = curl_init();
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_HEADER, 0);
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $post_data);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        $result = curl_exec($ch);
        $result = str_replace("\"", '"', $result);
        $result = json_decode($result, true);

        if ($result['message'] == 'ok') {
            //存入缓存中,半个小时过期
            //数据倒序 array_reverse($result['data'])
            Cache::set("kd_hundred_num{$num}", $result['data'], 1800);

            return $result['data'];
        } else {
            //返回错误信息写入日志
            $content  = [
                'num'    => $num,
                'com'    => $com,
                'phone'  => $phone,
                'result' => $result,
                'date'   => date("Y-m-d H:i:s"),
                'time'   => time(),
            ];
            $contents = json_encode($content, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            //写入日志
            $filename = CMF_ROOT . 'data/kd100/';
            !is_dir($filename) && mkdir($filename, 0755, true);
            $file_hwnd = fopen($filename . date('Y-m-d') . ".log", "a+");
            fwrite($file_hwnd, $contents . "\r\n");
            fclose($file_hwnd);

            return false;
        }

    }

}