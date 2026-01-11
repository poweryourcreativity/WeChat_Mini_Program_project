<?php


require_once dirname(__FILE__).'/../../resource/library/aliyunVod/aliyun-php-sdk-core/Config.php';
use vod\Request\V20170321 as vod;

class AliyunUploadVod{
	public $regionId;
	public $accessKeyId;
	public $accessKeySecret;

	function __construct($regionId='cn-shanghai', $accessKeyId, $accessKeySecret) {
		$this->regionId = $regionId;
		$this->accessKeyId = $accessKeyId;
		$this->accessKeySecret = $accessKeySecret;
	}

	public function init_vod_client(){
		$profile = DefaultProfile::getProfile($this->regionId, $this->accessKeyId, $this->accessKeySecret);
		$client = new DefaultAcsClient($profile);
		return $client;
	}


	public function upload_video($title, $filename){
		$client = $this->init_vod_client();
		$request = new vod\CreateUploadVideoRequest();
		$request->setTitle($title);
		$request->setFileName($filename);
		$response = $client->getAcsResponse($request);
		return $response;
	}
	public function getPlayInfo( $videoId) {
		$client = $this->init_vod_client();
	    $request = new vod\GetPlayInfoRequest();
	    $request->setVideoId($videoId);
	    $request->setAuthTimeout(3600*24);
	    $request->setAcceptFormat('JSON');
	    return $client->getAcsResponse($request);
	}

	public function del_video($videoIds) {
		$client = $this->init_vod_client();
		$request = new vod\DeleteVideoRequest();
		$request->setVideoIds($videoIds);   
		$request->setAcceptFormat('JSON');
		return $client->getAcsResponse($request);
	}
	public function getPlayAuth($videoId) {
		$client = $this->init_vod_client();
	    $request = new vod\GetVideoPlayAuthRequest();
	    $request->setVideoId($videoId);
	    $request->setAuthInfoTimeout(3600);
	    $request->setAcceptFormat('JSON');
	    $response = $client->getAcsResponse($request);
	    return $response;
	}
	



	

}


