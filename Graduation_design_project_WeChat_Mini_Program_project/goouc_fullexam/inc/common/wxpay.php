<?php

function getNonceStr($length){
	$str = NULL;
	$strPol = "QWERTYUIOPASDFGHJKLZXCVBNM1234567890qwertyuiopasdfghjklzxcvbnm";
	$max = strlen($strPol) - 1;
	for($i = 0;$i < $length;$i++){
		$str .= $strPol[rand(0,$max)];
	}
	return $str;
}

function getSign($Obj,$key){

     foreach ($Obj as $k => $v){
        $Parameters[$k] = $v;
     }

     ksort($Parameters);
     $String = formatBizQueryParaMap($Parameters, false);

     $String = $String."&key=".$key;

     $String = md5($String);

     $result = strtoupper($String);

     return $result;
}

function formatBizQueryParaMap($paraMap, $urlencode){

    $buff = "";
    ksort($paraMap);
    foreach ($paraMap as $k => $v)
    {
        if($urlencode){
            $v = urlencode($v);
        }
        $buff .= $k . "=" . $v . "&";
    }
    $reqPar = '';
    if (strlen($buff) > 0){
        $reqPar = substr($buff, 0, strlen($buff)-1);
    }
    return $reqPar;
}

function arrayToXml($arr){ 
    $xml = "<xml>"; 
    foreach ($arr as $key=>$val){ 
        if(is_numeric($val)){ 
            $xml.="<".$key.">".$val."</".$key.">"; 
        }else{ 
            $xml.="<".$key."><![CDATA[".$val."]]></".$key.">"; 
        } 
    } 
    $xml.="</xml>"; 
    return $xml; 
}

function api_notice_increment($url, $data){
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, FALSE);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    $output = curl_exec($ch);
    curl_close($ch);
    return $output;
}

?>