<?php
/**
 * Created by PhpStorm.
 * User: zhang
 * Date: 2021/11/29
 * Time: 16:38
 */

namespace api\wxapp\controller;

use cmf\controller\AdminBaseController;
use PhpOffice\PhpSpreadsheet\Exception;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use think\facade\Db;

class ExcelController extends AdminBaseController
{

    public function member_export()
    {
        $params = $this->request->param();
        $par    = $params['excel'];

        $params = $par['ids'];

        $member = Db::name('member')->where('id', 'in', $params)->select();

        if (!$member) $this->error('请先选择用户');

        $headerRow = [
            ['rowName' => 'ID', 'rowVal' => 'id', 'width' => 10],
            ['rowName' => '昵称', 'rowVal' => 'nickname', 'width' => 30],
            ['rowName' => '名字', 'rowVal' => 'username', 'width' => 30],
            ['rowName' => '头像', 'rowVal' => 'avatar', 'width' => 30],
            ['rowName' => '电话', 'rowVal' => 'phone', 'width' => 30],
            ['rowName' => '密码', 'rowVal' => 'pass', 'width' => 30],
            ['rowName' => '开户行', 'rowVal' => 'block_opening', 'width' => 30],
            ['rowName' => '银行卡号', 'rowVal' => 'block_number', 'width' => 30],
        ];

        $headArr   = ['银行卡号', '开户行', '密码', '电话', '头像', '名字', '昵称', 'ID'];
        $key_value = ['block_number', 'block_opening', 'pass', 'phone', 'avatar', 'username', 'nickname', 'id'];

        $this->excelExports('导出', $headArr, $member, $key_value);
    }


    /**
     * 订单导入
     * 上传文件
     */
    public function memberExcelImport()
    {

        $heads = ['phone', 'pass', 'username', 'identity', 'identity_id', 'unit', 'train', 'course'];//导入头部对应数据库字段  A-Z 按顺序

        if ($this->request->isPost()) {
            $my_file = $_FILES['my_file'];
            //获取表格的大小，限制上传表格的大小5M
            if ($my_file['size'] > 5 * 1024 * 1024) {
                $this->error('文件大小不能超过5M');
            }

            //限制上传表格类型
            $fileExtendName = substr(strrchr($my_file["name"], '.'), 1);

            if ($fileExtendName != 'xls' && $fileExtendName != 'xlsx') {
                $this->error('必须为excel表格');
            }

            if (is_uploaded_file($my_file['tmp_name'])) {
                // 有Xls和Xlsx格式两种
                if ($fileExtendName == 'xlsx') {
                    $objReader = IOFactory::createReader('Xlsx');
                } else {
                    $objReader = IOFactory::createReader('Xls');
                }

                $filename    = $my_file['tmp_name'];
                $objPHPExcel = $objReader->load($filename);    //$filename可以是上传的表格，或者是指定的表格
                $sheet       = $objPHPExcel->getSheet(0);   //excel中的第一张sheet
                $highestRow  = $sheet->getHighestRow();        // 取得总行数


                //$highestColumn = $sheet->getHighestColumn(); // 取得总列数

                $insert = [];//插入数据
                $letter = [];//字段名字
                foreach ($heads as $k => $v) {
                    $letter[$v] = $this->get_letter($k);
                }

                //循环读取excel表格，整合成数组。如果是不指定key的二维，就用$data[i][j]表示。
                for ($j = 2; $j <= $highestRow; $j++) {
                    foreach ($letter as $k => $v) {

                        $value = preg_replace("/\s+/", "", $objPHPExcel->getActiveSheet()->getCell($v . $j)->getValue());
                        //处理数据
                        if ($k == 'train') {
                            $train     = $this->getParams($value, '/');
                            $train_ids = '';
                            foreach ($train as $t) {
                                $train_ids .= Db::name('train')->where('title', '=', $t)->value('id') . ',';
                            }
                            $train_ids = rtrim($train_ids, ',');
                        }

                        if ($k == 'course') {
                            $course     = $this->getParams($value, '/');
                            $course_ids = '';
                            foreach ($course as $c) {
                                $course_ids .= Db::name('course')->where('title', '=', $c)->value('id') . ',';
                            }

                            $course_ids = rtrim($course_ids, ',');
                        }

                        if ($k == 'pass') $value = cmf_password($value);


                        $insert[$j - 2]['openid']      = md5(md5(cmf_random_symbol() . round(1111, 9999))) . '####@@@@';
                        $insert[$j - 2]['create_time'] = time();
                        $insert[$j - 2]['train_ids']   = $train_ids;
                        $insert[$j - 2]['course_ids']  = $course_ids;
                        $insert[$j - 2]['avatar']      = cmf_get_asset_url(cmf_config('app_logo'));
                        $insert[$j - 2]['nickname']    = 'wx' . rand(100000, 999999);
                        $insert[$j - 2][$k]            = $value;//赋值
                    }
                }


                Db::name('member')->strict(false)->insertAll($insert);
            }

            $this->success("导入成功,请手动刷新");
        }
    }


    public function get_letter($key)
    {
        $letter = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M', 'N', 'O', 'P', 'Q', 'R', 'S', 'T', 'U', 'V', 'W', 'X', 'Y', 'Z'];
        return $letter[$key];
    }

    /**
     * excel表格导出
     * @param $fileName 文件名称
     * @param $headArr 表头名称
     * @param $data 要导出的数据
     * @param $key_value 字段名
     * @param $width 宽度
     * @return void
     * @throws \PhpOffice\PhpSpreadsheet\Writer\Exception
     */
    public function excelExports($fileName = '', $headArr = [], $data = [], $key_value = [], $width = [])
    {
        //        $headArr   = ['银行卡号', '开户行', '密码', '电话', '头像', '名字', '昵称', 'ID'];
        //        $key_value = ['block_number', 'block_opening', 'pass', 'phone', 'avatar', 'username', 'nickname', 'id'];

        $Y           = date('Y');
        $D           = date('d');
        $M           = date('m');
        $fileName    .= "_" . $Y . '年' . $M . '月' . $D . '日' . '_' . cmf_random_string();
        $spreadsheet = new Spreadsheet();
        $objPHPExcel = $spreadsheet->getActiveSheet();
        $key         = ord("A"); // 设置表头
        $key2        = ord("@");

        foreach ($headArr as $keys => $v) {
            if ($key > ord("Z")) {
                $key2  += 1;
                $key   = ord("A");
                $colum = chr($key2) . chr($key);
            } else {
                if ($key2 >= ord("A")) {
                    $colum = chr($key2) . chr($key);
                } else {
                    $colum = chr($key);
                }
            }
            if (isset($width[$keys]) && $width[$keys]) {
                $spreadsheet->getActiveSheet()->getColumnDimension($colum)->setWidth($width[$keys]);
            }
            $objPHPExcel->setCellValue($colum . '1', $v);
            $key += 1;
        }

        $column = 2;
        $count  = count($key_value);
        foreach ($data as $key => $rows) { // 行写入
            $span  = ord("A");
            $span2 = ord("@");
            foreach ($key_value as $keyName => $value) { // 列写入
                if ($span > ord("Z")) {
                    $span2 += 1;
                    $span  = ord("A");
                    $j     = chr($span2) . chr($span);
                } else {
                    if ($span2 >= ord("A")) {
                        $j = chr($span2) . chr($span);
                    } else {
                        $j = chr($span);
                    }
                }

                if (isset($value) && $value == 'image') {
                    $objDrawing     = new Drawing();//图片生成
                    $local_pic_path = $this->download(cmf_get_asset_url($rows['image']), '../public/uploads/excelImg/');
                    $path           = WEB_ROOT . 'uploads/excelImg/' . $local_pic_path;
                    $objDrawing->setPath($path);//这里拼接 . 是因为要在根目录下获取
                    // 设置宽度高度
                    $objDrawing->setHeight(50);//照片高度
                    $objDrawing->setWidth(50); //照片宽度
                    /*设置图片要插入的单元格*/
                    $objDrawing->setCoordinates($j . $column);
                    // 图片偏移距离
                    $objDrawing->setOffsetX(0);
                    $objDrawing->setOffsetY(0);
                    $objDrawing->setWorksheet($spreadsheet->getActiveSheet());
                } else {
                    //写入数据
                    $objPHPExcel->setCellValue($j . $column, $rows[$value]);
                }

                $span++;
            }
            $column++;
        }


        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment;filename="' . $fileName . '.xlsx"');
        header('Cache-Control: max-age=0');
        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        //删除清空：
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);
        exit;
    }


    //下载远程图片 到指定目录
    private function download($file_url, $path)
    {
        $basepath = $path;
        $dir_path = $basepath;
        if (!is_dir($dir_path)) {
            mkdir($dir_path, 0777, true);
        }
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $file_url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 30);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // 信任任何证书
        $file = curl_exec($ch);
        curl_close($ch);
        $filename = pathinfo($file_url, PATHINFO_BASENAME);
        $resource = fopen($basepath . '/' . $filename, 'a');
        fwrite($resource, $file);
        fclose($resource);
        return $filename;
    }

}