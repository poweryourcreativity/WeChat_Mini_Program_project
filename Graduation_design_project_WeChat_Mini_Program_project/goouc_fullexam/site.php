<?php
/**
 * Created by PhpStorm.
 * User: goouc
 * Date: 2019/5/8
 * Time: 17:49
 */
include IA_ROOT.'/addons/goouc_fullexam/inc/common/wxconfig.php';
include IA_ROOT.'/addons/goouc_fullexam/inc/common/wxapi.php';
include IA_ROOT.'/addons/goouc_fullexam/inc/common/AliyunVod.php';
include IA_ROOT.'/addons/goouc_fullexam/inc/common/common.php';

class goouc_fullexamModuleSite extends WeModuleSite{
    //每条语句要添加的条件 istatus = 1  未删除
    //每条语句要添加的条件 istatus = 1  未删除
    public $contion = " weid = :weid AND istatus = 1 ";
    public $t_setting = 'goouc_fullexam_setting';
    public $t_banner = 'goouc_fullexam_banner';
    public $t_notice = 'goouc_fullexam_notice';
    public $t_teacher = 'goouc_fullexam_teacher';
    public $t_category = 'goouc_fullexam_category';
    public $t_test = 'goouc_fullexam_test';
    public $t_test_type = 'goouc_fullexam_test_type';
    public $t_paper_test = 'goouc_fullexam_paper_test';
    public $t_paper = 'goouc_fullexam_paper';
    public $t_exam = 'goouc_fullexam_exam';
    public $t_class = 'goouc_fullexam_class';
    public $t_group = 'goouc_fullexam_group';
    public $t_member = 'goouc_fullexam_user_member';
    public $t_user_temp = 'goouc_fullexam_user_temp';
    public $psize = 10;
    //用户表相关
    public $t_user = 'goouc_fullexam_user';
    public $t_user_read = 'goouc_fullexam_user_read';
    public $t_user_collect_praction = 'goouc_fullexam_user_collect_praction';
    public $t_user_wrong_praction = 'goouc_fullexam_user_wrong_praction';
    public $t_phonecode = 'goouc_fullexam_phonecode';
    public $t_signin = 'goouc_fullexam_signin';
    public $t_user_ask_question = 'goouc_fullexam_user_askquestion';
    public $t_user_exam_signup = 'goouc_fullexam_user_exam_signup';
    public $t_order = 'goouc_fullexam_order';
    public $t_user_exam_answer = 'goouc_fullexam_user_exam_answer';
    public $t_user_doexam = 'goouc_fullexam_user_doexam';







    public function mb_rtrim($string, $trim, $encoding = 'utf-8') { $mask = []; $trimLength = mb_strlen($trim, $encoding); for ($i = 0; $i < $trimLength; $i++) { $item = mb_substr($trim, $i, 1, $encoding); $mask[] = $item; } $len = mb_strlen($string, $encoding); if ($len > 0) { $i = $len - 1; do { $item = mb_substr($string, $i, 1, $encoding); if (in_array($item, $mask)) { $len--; } else { break; } } while ($i-- != 0); } return mb_substr($string, 0, $len, $encoding); }

    //清空文件夹函数和清空文件夹后删除空文件夹函数的处理
    public function deldir($path){
      //如果是目录则继续
      if(is_dir($path)){
          //扫描一个文件夹内的所有文件夹和文件并返回数组
          $p = scandir($path);
          foreach($p as $val){
              //排除目录中的.和..
              if($val !="." && $val !=".."){
                  //如果是目录则递归子目录，继续操作
                  if(is_dir($path.$val)){
                      //子目录中操作删除文件夹和文件
                      deldir($path.$val.'/');
                      //目录清空后删除空文件夹
                      @rmdir($path.$val.'/');
                  }else{
                      //如果是文件直接删除
                      unlink($path.$val);
                  }
              }
          }
      }
    }

    public function toNum($num)
    {
        $char = array("零","一","二","三","四","五","六","七","八","九");
        $dw = array("","十","百","千","万","亿","兆");
        $retval = "";
        $proZero = false;
        for($i = 0;$i < strlen($num);$i++)
        {
            if($i > 0)    $temp = (int)(($num % pow (10,$i+1)) / pow (10,$i));
            else $temp = (int)($num % pow (10,1));

            if($proZero == true && $temp == 0) continue;

            if($temp == 0) $proZero = true;
            else $proZero = false;

            if($proZero)
            {
                if($retval == "") continue;
                $retval = $char[$temp].$retval;
            }
            else $retval = $char[$temp].$dw[$i].$retval;
        }
        if($retval == "一十") $retval = "十";
        return $retval;
    }

    public function Makeformat($itembank){
        global $_W;
        foreach($itembank as $k=>$v){
            if(!empty($v['qaudio'])){//问题音频
                $itembank[$k]['qaudio'] = $_W['attachurl'].$v['qaudio'];
            }
            if(!empty($v['qvideo'])){//问题视频
                $itembank[$k]['qvideo'] = $_W['attachurl'].$v['qvideo'];
            }
            if(!empty($v['qimage'])){//问题图片
                $itembank[$k]['qimage'] = unserialize($v['qimage']);
                foreach($itembank[$k]['qimage'] as $kk=>$vv){
                    $itembank[$k]['qimage'][$kk] = $_W['attachurl'].$vv;
                }
            }
            if(!empty($v['aimage'])){//图片解析
                $itembank[$k]['aimage'] = unserialize($v['aimage']);
                foreach($itembank[$k]['aimage'] as $kk=>$vv){
                    $itembank[$k]['aimage'][$kk] = $_W['attachurl'].$vv;
                }
            }
            if(!empty($v['analysis_audio'])) {//音频解析
                $itembank[$k]['analysis_audio'] = $_W['attachurl'].$v['analysis_audio'];
            }
            $itembank[$k]['option'] = unserialize($v['option']);
            if(!empty($itembank[$k]['option'])){
                foreach($itembank[$k]['option'] as $kk=>$vv){
                    //选项为图片
                    if($v['a_type'] != 0){
                        $vv = $_W['attachurl'].$vv;
                    }
                    //音频
                    $itembank[$k]['option'][] = ['o'=>$kk,'p'=>$vv];
                    unset($itembank[$k]['option'][$kk]);
                }
            }
            if($v['type'] == 4){
                $v['rightkey'] = ltrim($v['rightkey'],'【');
                $v['rightkey'] = rtrim($v['rightkey'],'】');
                $itembank[$k]['rightarray'] = explode('】【',$v['rightkey']);
            }
        }
        return $itembank;
    }



}