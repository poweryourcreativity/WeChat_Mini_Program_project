<?php
/**
 * Created by PhpStorm.
 * User: goouc
 * Date: 2019/5/8
 * Time: 17:50
 */

$img_type = [
    1=>'轮播图',
    2=>'其他图片图片'
];
$str_img_type = serialize($img_type);
define('IMG_TYPE',$str_img_type);

$link_type = [
    1=>'本程序',
    2=>'网址链接',
    3=>'文章详情'
];
$str_link_type = serialize($link_type);
define('LINK_TYPE',$str_link_type);

$notice_type = [
    1=>'公告',
    2=>'活动公告',
    3=>'文章'
];
$str_notice_type = serialize($notice_type);
define('NOTICE_TYPE',$str_notice_type);

$teacher_type = [
    0=>'待审核',
    1=>'已通过',
    2=>'未通过'
];
$str_teacher_type = serialize($teacher_type);
define('TEACHER_TYPE',$str_teacher_type);


$space_type = [
    1=>'文章',
];
$str_space_type = serialize($space_type);
define('SPACE_TYPE',$str_space_type);

$test_type = array(
    1=>'单选题',
    2=>'多选题',
    3=>'判断题',
    4=>'填空题',
    5=>'语音题'
);
$str_test_type = serialize($test_type);
define('TEST_TYPE',$str_test_type);


$paper_type = [
    1=>'练习',
    2=>'考试'
];
$str_paper_type = serialize($paper_type);
define('PAPER_TYPE',$str_paper_type);

$practice_type = [
    1=>'普通练习',
    2=>'VIP练习'
];
$str_practice_type = serialize($practice_type);
define('PRACRICE_TYPE',$str_practice_type);

$exam_type = [
    1=>'普通考试',
    2=>'报名考试',
    3=>'固定人群考试',
    4=>'付费考试',
    5=>'密码考试',
    6=>'VIP会员考试',
    7=>'年级班级考试'
];
$str_exam_type = serialize($exam_type);
define('EXAM_TYPE',$str_exam_type);

$time_num = [
    1=>1,
    2=>3,
    3=>12,
    4=>24
];
$time_num_type = serialize($time_num);
define('TIME_NUM',$time_num_type);

$level = [
    1 => '容易',
    2 => '一般',
    3 => '困难'
];
$level_exam_type = serialize($level);
define('LEVEL_EXAM_TYPE', $level_exam_type);

$type_class = [
    1 => '高频考点',
    2 => '精编试题',
    3 => '合格考',
    4 => '历年真题',
    5 => '模拟题',
    6 => '入学测验',
    7 => '期末考试',
    8 => '期中考试',
    9 => '月考试卷',
    10 => '其他类型',
    11 => '单元测试'
];
$type_classification = serialize($type_class);
define("TYPE_CLASSIFICATION",$type_classification);

$year = [
    1 => '2009',
    2 => '2010',
    3 => '2012'
];
$q_year = serialize($year);
define("Q_YEAR",$q_year);

$rule_type = [
    1 => '随机出题',
    2 => '优先未做',
    3 => '从难到易',
    4 => '热门'
];
$rule = serialize($rule_type);
define('RULE_TYPE',$rule);