<?php
// +----------------------------------------------------------------------
// | ThinkCMF [ WE CAN DO IT MORE SIMPLE ]
// +----------------------------------------------------------------------
// | Copyright (c) 2013-2017 http://www.thinkcmf.com All rights reserved.
// +----------------------------------------------------------------------
// | Author: wuwu <15093565100@163.com>
// +----------------------------------------------------------------------
namespace api\wxapp\controller;

use OpenApi\Logger;
use think\facade\Log;
use think\Image;

class FaceController extends AuthController
{
    public $secretId  = '';//云市场分配的密钥Id
    public $secretKey = '';//云市场分配的密钥Key


    public function _init()
    {
        $this->secretId  = cmf_config('secretid');//云市场分配的密钥Id
        $this->secretKey = cmf_config('secretkey');//云市场分配的密钥Key
    }


    /**
     * 人脸识别
     * @OA\Post(
     *     tags={"人脸识别"},
     *     path="/wxapp/face/get_face_auth",
     *
     *
     *
     *    @OA\Parameter(
     *         name="auth_img",
     *         in="query",
     *         description="要识别的图片",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *
     *    @OA\Parameter(
     *         name="openid",
     *         in="header",
     *         description="openid",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *
     *
     *
     *
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     *
     *
     */
    public function get_face_auth()
    {
        //$auth_img  要识别的照片


        $this->checkAuth();
        $this->_init();//初始化配置

        $auth_img = $this->request->param('auth_img');
        $date     = date('Y-m-d');
        $filename = "./upload/card/{$date}/";
        !is_dir($filename) && mkdir($filename, 0755, true);


        //身份信息
        $id_card_auth['id']   = $this->user_info['identity_card'];
        $id_card_auth['name'] = $this->user_info['username'];

        $to_auth_img = $filename . cmf_random_string(65) . '.jpg';
        $this->curl_file_get_contents(cmf_get_asset_url($auth_img), $to_auth_img);

        $Image      = Image::open($to_auth_img);
        $thumb_path = $filename . cmf_random_string(65) . '.jpg';
        $Image->thumb(400, 400)->save($thumb_path);


        $img_base64 = $this->base64EncodeImage($thumb_path);

        // 云市场分配的密钥Id
        $secretId = $this->secretId;
        // 云市场分配的密钥Key
        $secretKey = $this->secretKey;
        $source    = 'market';

        // 签名
        $datetime = gmdate('D, d M Y H:i:s T');
        $signStr  = sprintf("x-date: %s\nx-source: %s", $datetime, $source);
        $sign     = base64_encode(hash_hmac('sha1', $signStr, $secretKey, true));
        $auth     = sprintf('hmac id="%s", algorithm="hmac-sha1", headers="x-date x-source", signature="%s"', $secretId, $sign);

        // 请求方法
        $method = 'POST';
        // 请求头
        $headers = array(
            'X-Source'      => $source,
            'X-Date'        => $datetime,
            'Authorization' => $auth,
        );
        // body参数（POST方法下）
        $bodyParams = array(
            'base64Str' => $img_base64,
            'liveChk'   => '0',
            'name'      => $id_card_auth['name'],
            'number'    => $id_card_auth['id'],
        );
        // url参数拼接
        $url = 'https://service-1o4x1xk1-1253495967.ap-beijing.apigateway.myqcloud.com/release/efficient/idfaceIdentity';

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 60);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array_map(function ($v, $k) {
            return $k . ': ' . $v;
        }, array_values($headers), array_keys($headers)));
        if (in_array($method, array('POST', 'PUT', 'PATCH'), true)) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($bodyParams));
        }

        $data = curl_exec($ch);
        curl_close($ch);

        if (curl_errno($ch)) {
            Log::write(curl_error($ch), 'curl_error');
            $this->error(curl_error($ch));
        } else {
            $data = json_decode($data, true);
            Log::write($data, 'id_auth_data');
            if ($data['error_code'] == 0) {
                if ($data['result']['Similarity'] >= 40) {
                    $this->success('识别成功');

                } else {
                    $this->error('识别失败');
                }
            } else {
                $this->error('识别失败');
            }
        }
    }

    public function base64EncodeImage($image_file): string
    {
        $image_data = fread(fopen($image_file, 'r'), filesize($image_file));
        return chunk_split(base64_encode($image_data));
    }


    /**
     * 下载网路图片
     * @param $url  网路路径
     * @param $path 保存本地路径 绝对路径
     * @return mixed
     */
    public function curl_file_get_contents($url = '', $path = '')
    {
        $file = file_get_contents($url);
        // 写入保存图片，指定位位和文件名
        file_put_contents($path, $file);
    }
}
