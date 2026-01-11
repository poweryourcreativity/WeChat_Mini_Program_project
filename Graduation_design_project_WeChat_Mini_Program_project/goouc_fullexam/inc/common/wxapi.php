<?php
/*
*  微信接口汇总 可直接调用的
*  实例化时传入 $appid   $appsecret
*  4001 获取用户授权token失败
*/
class wxapi{
    protected $access_token = '';
    protected $appid = '';
    protected $appsecret = '';
	function __construct($appid,$appsecret)
    {
        //换取access_token
        $this->appid = $appid;
        $this->appsecret = $appsecret;
//        $this->access_token = $this->getAccess_Token($appid,$appsecret);
    }
    /*
     * 调用接口时候的基础值
     * $appid  string
     * $appsecret steing
     * return access_token  expires_in
     * */
    public function getAccess_Token(){
        $url = 'https://api.weixin.qq.com/cgi-bin/token?grant_type=client_credential&appid='.$this->appid.'&secret='.$this->appsecret;
        //get方式请求
        $result = json_decode($this->getUrl($url),true);
        //自行储存access_token的值  判断是否在有效期
        return $result['access_token'];
    }
    /*
     * 获取微信服务器IP
     * params  string->$access_token
     * return  array->ip
     * */
    public function getwxip($access_token){
        $url = 'https://api.weixin.qq.com/cgi-bin/getcallbackip?access_token='.$access_token;
        $result = json_decode($this->getUrl($url),true);
        return $result;
    }

    /*
     * 网络检测
     * params  string->$access_token
     * return  array->dns   ping
     * */
    public function checklink($access_token,$action = 'all'){
        $url = 'https://api.weixin.qq.com/cgi-bin/callback/check?access_token='.$access_token;
        $data = json_encode(array('action'=>$action,'check_operator'=>'DEFAULT'));
        $result = json_decode($this->postUrl($url,$data),true);
        return $result;
    }

    /*
     *自定义菜单创建接口
     * params  string->$access_token  array->$arr  创建格式 类型  写法请查阅手册https://mp.weixin.qq.com/wiki?t=resource/res_main&id=mp1421141013
     * return  errcode 0 成功  其他  失败
     * */
    public function createmenu($access_token,$arr){
        $url = ' https://api.weixin.qq.com/cgi-bin/menu/create?access_token='.$access_token;
        $data = json_encode($arr);
        $result = json_decode($this->postUrl($url,$data),true);
        return $result;
    }

    /*
     * 获取自定义菜单
     * params  string->$access_token
     * return  array->请看接口文档
     * */
    public function getmenu($access_token){
        $url = 'https://api.weixin.qq.com/cgi-bin/menu/get?access_token='.$access_token;
        $result = json_decode($this->getUrl($url),true);
        return $result;
    }

    /*************************1.公众号获取用户信息部分***********************************/
    /*
     * 获取  用户code
     * $redirect_uri string  回调地址
     * $scope string获取类型  snsapi_base 用户简单信息   snsapi_userinfo  用户详细信息
     * $state string重定向是否要携带的参数
     * 直接将code返回到重定向的url里面
     * */
    public function getCode($redirect_uri,$scope,$state = ''){
        $url = 'https://open.weixin.qq.com/connect/oauth2/authorize?appid='.$this->appid.'&redirect_uri='.urlencode($redirect_uri).'&response_type=code&scope='.$scope.'#wechat_redirect';
        if(!empty($state)){
            $url .= '&state='.$state;
        }
        $this->getUrl($url);
    }

    /*
     *获取用户access_token
     * $code  string用户授权的code值  有效期5分钟
     * 返回值 access_token  expires_in  refresh_token（刷新用户token的凭证） openid  scope(用户授权作用域)
     * */
    public function getUsertoken($code){
        $url = 'https://api.weixin.qq.com/sns/oauth2/access_token?appid='.$this->appid.'&secret='.$this->appsecret.'code='.$code.'&grant_type=authorization_code';
        $result =json_decode( $this->getUrl($url),true);
        if(empty($result) || !is_array($result) || empty($result['access_token'])){
            $result = array('code'=>4001,'message'=>'获取用户授权失败');
        }
        return $result;
    }

    /*
     * 刷新用户code换取的token
     *当用户token过期后 不需要用户重新授权  既可以重新获取token
     * $refresh_token  刷新凭证  有效期 30天
     * */
    public function refreshtoken($refresh_token){
        $url = 'https://api.weixin.qq.com/sns/oauth2/refresh_token?appid='.$this->appid.'&grant_type=refresh_token&refresh_token='.$refresh_token;
        $result = json_decode($this->getUrl($url),true);
        return $result;
    }

    /*
     * 获取用户信息 1、用户基本信息 2、用户详细信息
     *$access_token  string
     * $openid string
     * */
    public function getUserinfo($access_token,$openid,$refresh_token = ''){
        if($this->checktoken($access_token,$openid)){
            $url = "https://api.weixin.qq.com/sns/userinfo?access_token=".$access_token."&openid=".$openid."&lang=zh_CN";
            $result = json_decode($this->getUrl($url),true);
        }else{
            if(!empty($refresh_token)){
                $token = $this->refreshtoken($refresh_token)['access_token'];
                $this->getUserinfo($token,$openid);
            }else{
                return $message = array('code'=>4002,'message'=>'获取用户详细信息失败，请重新获取code');
            }
        }
        return $result;
    }

    /*
     * 验证access_token  是否还有效
     *$access_token string
     * $openid string
     * return  true  false
     * */
    public function checktoken($access_token,$openid){
        $url = "https://api.weixin.qq.com/sns/auth?access_token=".$access_token."&openid=".$openid;
        $result = json_decode($this->getUrl($url),true);
        if($result['errcode'] == 0){
            return true;
        }else{
            return false;
        }
    }
/******************************小程序接口***********************************/
    /*
     * 小程序获取用户信息
     * string $code
     * */
    public function code2Session($code){
        $url = "https://api.weixin.qq.com/sns/jscode2session?appid=".$this->appid."&secret=".$this->appsecret."&js_code=".$code."&grant_type=authorization_code";
        $result =json_decode( $this->getUrl($url),true);
        if(empty($result) || !is_array($result) || $result['errcode'] !=0 ){
            $result = array('code'=>4001,'message'=>$result['errmsg']);
        }
        return $result;
    }


    /*
     * 获取小程序码
     *params  str $access_token   调用凭证
     *params  int $uid   参数
     *params  str $path  文件保存路径
     *params str $filename  文件名称
     * */
    public function getUnlimited($access_token,$uid,$path,$filename){
        $url = "https://api.weixin.qq.com/wxa/getwxacodeunlimit?access_token=".$access_token;
        $data['scene'] = 'uid='.$uid;
        $data = json_encode($data);
        $result = $this->postUrl($url,$data);
        $result = file_put_contents($path.$filename, $result);
        return $result;
    }


    /*
     *发送小程序模板消息
     * params  string->$access_token  array->$arr  创建格式 类型  写法请查阅手册https://mp.weixin.qq.com/wiki?t=resource/res_main&id=mp1421141013
     * return  errcode 0 成功  其他  失败
     * */
    public function sendWxappNotice($access_token,$arr){
        $url = ' https://api.weixin.qq.com/cgi-bin/message/wxopen/template/send?access_token='.$access_token;
        $data = json_encode($arr);
        $result = json_decode($this->postUrl($url,$data),true);
        return $result;
    }
    /**************************2.api基本接口调用***********************************/


    /*
     * get  请求
     * $url  请求路径
     * */
    public function getUrl($url){
        $curl = curl_init();
        curl_setopt($curl, CURLOPT_URL, $url);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
        $data = curl_exec($curl);
        curl_close($curl);
        return $data;
    }
    /*
     * post请求
     * $url  请求地址
     * $data  请求参数
     * */
    public function postUrl($url,$data=''){
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);   //没有这个会自动输出，不用print_r();也会在后面多个1
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
        $output = curl_exec($ch);
        return $output;
    }


}

