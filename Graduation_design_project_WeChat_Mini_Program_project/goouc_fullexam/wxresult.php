<?php
/**
 * Created by PhpStorm.
 * User: goouc
 * Date: 2019/5/24
 * Time: 14:13
 */

require '../../framework/bootstrap.inc.php';
require IA_ROOT.'/addons/goouc_fullexam/inc/common/wxpay.php';

$xml = file_get_contents("php://input");
libxml_disable_entity_loader(true);
$xmlstr = simplexml_load_string($xml,'SimpleXMLElement',LIBXML_NOCDATA);
$data = json_decode(json_encode($xmlstr),true);

if($data['return_code'] == "SUCCESS"){
    $data_sign = $data['sign'];
    unset($data['sign']);

    $weid = pdo_getcolumn('goouc_fullexam_order', array('out_trade_no'=>$data['out_trade_no']), 'weid');
    $pay_secret = pdo_getcolumn('goouc_fullexam_setting', array('weid'=>$weid), 'pay_secret');
    $sign = getSign($data,$pay_secret);
    if( ($data_sign == $sign) && ($data['result_code'] == 'SUCCESS')){

        $update = array();
        $update['order_status'] = 1;
        $update['paytime'] = TIMESTAMP;
        pdo_update('goouc_fullexam_order', $update, array('out_trade_no'=>$data['out_trade_no'],'order_status'=>0));

        $order = pdo_fetch('SELECT id,dataid,userid,type FROM '.tablename('goouc_fullexam_order').' WHERE weid=:weid AND order_status=1 AND out_trade_no=:out_trade_no ', array(':weid'=>$weid,':out_trade_no'=>$data['out_trade_no']));
        if(!empty($order)){
            if($order['type'] == 1){
                $has = pdo_getcolumn('goouc_fullexam_user_pool',['weid'=>$weid,'uid'=>$order['userid'],'poolid'=>$order['dataid'],'istatus'=>1], 'id');
                if(empty($has)){
                    $insert = array(
                        'weid'=>$weid,
                        'uid'=>$order['userid'],
                        'poolid'=>$order['dataid'],
                        'createtime'=>TIMESTAMP,
                    );
                    pdo_insert('goouc_fullexam_user_pool', $insert);
                }
            }elseif($order['type'] == 2){
                $has = pdo_getcolumn('goouc_fullexam_user_knowledge_cate',['weid'=>$weid,'uid'=>$order['userid'],'cate'=>$order['dataid'],'istatus'=>1], 'id');
                if(empty($has)){
                    $insert = array(
                        'weid'=>$weid,
                        'uid'=>$order['userid'],
                        'cate'=>$order['dataid'],
                        'createtime'=>TIMESTAMP,
                    );
                    pdo_insert('goouc_fullexam_user_knowledge_cate', $insert);
                }
            }
        }
    }

}
$return = "<xml><return_code><![CDATA[SUCCESS]]></return_code><return_msg><![CDATA[OK]]></return_msg></xml>";
echo $return;die();