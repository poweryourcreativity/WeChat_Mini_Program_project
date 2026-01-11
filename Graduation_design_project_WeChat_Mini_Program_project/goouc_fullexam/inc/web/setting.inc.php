<?php


include_once IA_ROOT . '/framework/library/phpexcel/PHPExcel/IOFactory.php';
include_once IA_ROOT . '/framework/library/phpexcel/PHPExcel.php';
global $_W;
global $_GPC;
$uniacid = $_W['uniacid'];
$params[':weid'] = $uniacid;
$op = (empty($_GPC['op']) ? 'set' : $_GPC['op']);
$oop = (empty($_GPC['oop']) ? 'list' : $_GPC['oop']);
$title_arr = [1 => '专项刷题', 2 => '题型刷题', 3 => '乱序刷题', 4 => '我的收藏', 5 => '我的错题', 6 => '未作习题', 7 => '刷知识点', 8 => '考前必背'];
$has_num = pdo_getcolumn('goouc_fullexam_index_btn', ['weid' => $uniacid], 'count(id)');

if ($has_num < 8) {
	for ($i = 1; $i <= 8; $i++) {
		$has = pdo_getcolumn('goouc_fullexam_index_btn', ['doid' => $i, 'weid' => $uniacid], 'id');

		if (empty($has)) {
			$insert = ['weid' => $uniacid, 'doid' => $i, 'title' => $title_arr[$i]];
			pdo_insert('goouc_fullexam_index_btn', $insert);
		}
	}
}

if ($op == 'set') {
	$item = pdo_fetch('select * from ' . tablename($this->t_setting) . ' where ' . $this->contion, $params);

	if ($item) {
		$item['franction'] = unserialize($item['franction']);
	}

	$test_type = unserialize(TEST_TYPE);
	$rule_type = unserialize(RULE_TYPE);

	foreach ($test_type as $k => $v) {
		$contion = ' AND type = :type AND display = :display ';
		$params[':type'] = $k;
		$params[':display'] = 1;
		$test_type[$k] = [];
		$test_type[$k]['name'] = $v;

		if ($k == 5) {
			$contion .= ' AND son_status = 1 ';
			$test_type[$k]['num'] = pdo_fetchcolumn('SELECT COUNT(*) FROM ' . tablename($this->t_test) . ' WHERE ' . $this->contion . $contion, $params);
		}

		$test_type[$k]['num'] = pdo_fetchcolumn('select COUNT(*) from ' . tablename($this->t_test) . ' where ' . $this->contion . $contion, $params);
	}

	if (checksubmit('token')) {
		$data['weid'] = $uniacid;
		$data['wechat_number'] = trim($_GPC['wechat_number']);

		if (empty($data['wechat_number'])) {
			itoast('商家微信号为必填选项', '', 'error');
			exit();
		}

		$arr_str = [];

		foreach ($test_type as $k => $v) {
			$arr_str[$k] = ['num_' . $k => $_GPC['num_' . $k], 'franction_' . $k => $_GPC['franction_' . $k]];
		}

		$data['franction'] = serialize($arr_str);
		if (empty($_GPC['paper_time']) || empty($_GPC['pass']) || empty($_GPC['good']) || empty($_GPC['excellent'])) {
			itoast('试卷设置相关为必填项', '', 'error');
			exit();
		}

		$data['paper_time'] = intval($_GPC['paper_time']);
		$data['pass'] = intval($_GPC['pass']);
		$data['good'] = intval($_GPC['good']);
		$data['excellent'] = intval($_GPC['excellent']);
		$data['mchid'] = trim($_GPC['mchid']);
		$data['pay_secret'] = trim($_GPC['pay_secret']);
		$data['pay_open'] = intval($_GPC['pay_open']);
		$data['RegionId'] = $_GPC['RegionId'];
		$data['AccessKeyId'] = $_GPC['AccessKeyId'];
		$data['AccessKeySecret'] = $_GPC['AccessKeySecret'];
		$data['SignName'] = $_GPC['SignName'];
		$data['TemplateCode'] = $_GPC['TemplateCode'];
		$data['sms_accessKeyId'] = $_GPC['sms_accessKeyId'];
		$data['sms_accessKeySecret'] = $_GPC['sms_accessKeySecret'];
		$data['share_title'] = $_GPC['share_title'];
		$data['is_display'] = intval($_GPC['is_display']);
		$data['display_num'] = (!intval($_GPC['display_num']) ? 5 : intval($_GPC['display_num']));
		$data['use_integral_num'] = intval($_GPC['use_integral_num']);
		$data['share_integral'] = intval($_GPC['share_integral']);
		$data['shareupper'] = intval($_GPC['shareupper']);
		$data['reward_integral'] = intval($_GPC['reward_integral']);
		$data['standard'] = (empty($_GPC['standard']) ? 5 : intval($_GPC['standard']));
		$data['banner_height'] = (empty($_GPC['banner_height']) ? '232' : intval($_GPC['banner_height']));
		$data['countdown'] = trim($_GPC['countdown']);
		$data['countdowntime'] = trim($_GPC['countdowntime']);
		$data['student_open'] = intval($_GPC['student_open']);
		$data['freepoolnum'] = intval($_GPC['freepoolnum']);
		$data['freeknowledgenum'] = intval($_GPC['freeknowledgenum']);

		if ($item) {
			$res = pdo_update($this->t_setting, $data, ['id' => $item['id']]);
		}
		else {
			$res = pdo_insert($this->t_setting, $data);
		}

		if ($res) {
			message('操作成功', $this->createWebUrl('setting'), 'success');
		}
		else {
			message('操作失敗', $this->createWebUrl('setting'), 'error');
		}
	}
}
else if ($op == 'btn') {
	if ($oop == 'list') {
		$list = pdo_fetchall('SELECT * FROM ' . tablename('goouc_fullexam_index_btn') . ' WHERE weid=:weid ORDER BY sort ASC ', [':weid' => $_W['uniacid']]);

		if (!empty($list)) {
			foreach ($list as &$row) {
				if (!empty($row['icon'])) {
					$row['icon'] = $_W['attachurl'] . $row['icon'];
				}
			}

			unset($row);
		}

		$title_arr = [1 => '专项刷题', 2 => '题型刷题', 3 => '乱序刷题', 4 => '我的收藏', 5 => '我的错题', 6 => '未作习题', 7 => '刷知识点', 8 => '考前必背'];
	}
	else if ($oop == 'post') {
		$id = intval($_GPC['id']);

		if (empty($id)) {
			message('操作失败,id不存在', $this->createWebUrl('setting', ['op' => 'btn']), 'error');
		}

		$item = pdo_fetch('SELECT * FROM ' . tablename('goouc_fullexam_index_btn') . ' WHERE weid=:weid AND id=:id ', [':weid' => $_W['uniacid'], ':id' => $id]);

		if (checksubmit('submit')) {
			$data = ['title' => trim($_GPC['title']), 'status' => intval($_GPC['status']), 'sort' => intval($_GPC['sort']), 'icon' => trim($_GPC['icon'])];
			$res = pdo_update('goouc_fullexam_index_btn', $data, ['id' => $id, 'weid' => $_W['uniacid']]);

			if ($res) {
				message('操作成功', $this->createWebUrl('setting', ['op' => 'btn']), 'success');
			}
			else {
				message('操作失败', $this->createWebUrl('setting', ['op' => 'btn']), 'error');
			}
		}
	}
	else if ($oop == 'status') {
		$id = intval($_GPC['id']);
		$status = intval($_GPC['status']);
		pdo_update('goouc_fullexam_index_btn', ['status' => $status], ['id' => $id, 'weid' => $_W['uniacid']]);
		itoast('操作成功！', '', '');
	}
}
else if ($op == 'gift') {
	if ($oop == 'list') {
		$pindex = max(1, $_GPC['page']);
		$psize = $this->psize;
		$list = pdo_fetchall('SELECT * FROM ' . tablename('goouc_fullexam_gift') . ' WHERE weid=:weid ORDER BY `id` DESC LIMIT ' . (($pindex - 1) * $psize) . ',' . $psize, [':weid' => $_W['uniacid']]);

		foreach ($list as &$val) {
			if (!empty($val['image'])) {
				$val['image'] = $_W['attachurl'] . $val['image'];
			}
		}

		$total = pdo_fetchcolumn('SELECT * FROM ' . tablename('goouc_fullexam_gift') . ' WHERE weid=:weid ORDER BY `id` DESC ', [':weid' => $weid]);
		$page = pagination($total, $pindex, $psize);
	}
	else if ($oop == 'post') {
		$id = intval($_GPC['id']);

		if (!empty($id)) {
			$item = pdo_fetch('SELECT * FROM ' . tablename('goouc_fullexam_gift') . ' WHERE weid=:weid AND id=:id ', [':weid' => $_W['weid'], ':id' => $id]);
		}

		if (checksubmit('submit')) {
			$data['weid'] = $_W['weid'];
			$data['name'] = trim($_GPC['name']);
			$data['price'] = $_GPC['price'];
			$data['coins'] = $_GPC['coins'];
			$data['image'] = $_GPC['image'];
			if (empty($data['name']) || empty($data['image'])) {
				message('请填写完整信息', '', 'error');
				exit();
			}

			if ($item) {
				$res = pdo_update('goouc_fullexam_gift', $data, ['id' => $item['id']]);
			}
			else {
				$res = pdo_insert('goouc_fullexam_gift', $data);
			}

			if ($res) {
				message('操作成功', $this->createWebUrl('setting', ['op' => 'gift']), 'success');
			}
			else {
				message('操作失败', $this->createWebUrl('setting', ['op' => 'gift']), 'error');
			}
		}
	}
	else if ($oop == 'delgift') {
		$id = intval($_GPC['id']);

		if (empty($id)) {
			message('传递的参数无效', '', 'error');
			exit();
		}

		$res = pdo_delete('goouc_fullexam_gift', ['id' => $id, 'weid' => $_W['uniacid']]);

		if ($res) {
			message('操作成功', $this->createWebUrl('setting', ['op' => 'gift']), 'success');
		}
		else {
			message('操作失败', $this->createWebUrl('setting', ['op' => 'gift']), 'error');
		}
	}
	else if ($oop == 'orderlist') {
		$gid = intval($_GPC['id']);

		if (empty($gid)) {
			message('传递的参数无效', '', 'error');
			exit();
		}

		$pindex = max(1, intval($_GPC['page']));
		$psize = $this->psize;
		$list = pdo_fetchall('SELECT o.*,u.nickname,f.name,f.image FROM ' . tablename('goouc_fullexam_user_gift') . ' AS o LEFT JOIN ' . tablename('goouc_fullexam_user') . ' AS u ON o.uid=u.id LEFT JOIN ' . tablename('goouc_fullexam_gift') . ' AS f ON o.giftid=f.id WHERE o.weid=:weid AND o.giftid=:giftid ORDER BY o.id DESC LIMIT ' . (($pindex - 1) * $psize) . ',' . $psize, [':weid' => $_W['uniacid'], ':giftid' => $gid]);
		$total = pdo_fetchcolumn('SELECT * FROM ' . tablename('goouc_fullexam_user_gift') . ' AS o LEFT JOIN ' . tablename('goouc_fullexam_user') . ' AS u ON o.uid=u.id LEFT JOIN ' . tablename('goouc_fullexam_gift') . ' AS f ON o.giftid=f.id WHERE o.weid=:weid AND o.giftid=:giftid ORDER BY o.id', [':weid' => $_W['uniacid'], ':giftid' => $gid]);
		$page = pagination($total, $pindex, $psize);
	}
	else if ($oop == 'sendgift') {
		$id = intval($_GPC['id']);

		if (empty($id)) {
			message('传递的参数无效', '', 'error');
			exit();
		}

		pdo_update('goouc_fullexam_user_gift', ['status' => 1], ['id' => $id]);
		message('操作成功！', referer(), 'success');
	}
	else if ($oop == 'deleteorder') {
		$id = intval($_GPC['id']);
		pdo_delete('goouc_fullexam_user_gift', ['id' => $id]);
		message('操作成功！', referer(), 'success');
	}
}
else if ($op == 'about') {
	$item = pdo_fetch('SELECT `id`,`about` FROM ' . tablename('goouc_fullexam_setting') . ' WHERE weid=:weid ', [':weid' => $_W['uniacid']]);

	if (checksubmit('submit')) {
		$data['about'] = htmlspecialchars_decode($_GPC['about']);
		$res = pdo_update('goouc_fullexam_setting', $data, ['id' => $item['id']]);

		if ($res) {
			message('操作成功', $this->createWebUrl('setting', ['op' => 'about']));
		}
		else {
			message('操作失败', $this->createWebUrl('setting', ['op' => 'about']));
		}
	}
}
else if ($op == 'message') {
	if ($oop == 'post') {
		$type = intval($_GPC['type']);

		if (empty($type)) {
			message('请先选择模板', $this->createWebUrl('setting', ['op' => 'message']), 'error');
		}

		$item = pdo_fetch('SELECT * FROM ' . tablename('goouc_fullexam_wxtpl') . ' WHERE weid=:weid AND type=:type ', [':weid' => $_W['uniacid'], ':type' => $type]);

		if (checksubmit('submit')) {
			$insert = ['tplid' => trim($_GPC['tplid']), 'keyword1' => trim($_GPC['keyword1']), 'keyword2' => trim($_GPC['keyword2']), 'keyword3' => trim($_GPC['keyword3'])];

			if ($item) {
				$res = pdo_update('goouc_fullexam_wxtpl', $insert, ['type' => $type, 'weid' => $_W['uniacid']]);
			}
			else {
				$insert['type'] = $type;
				$insert['weid'] = $_W['uniacid'];
				$insert['createtime'] = TIMESTAMP;
				$res = pdo_insert('goouc_fullexam_wxtpl', $insert);
			}

			message('操作成功', $this->createWebUrl('setting', ['op' => 'message']), 'success');
		}
	}
	else if ($oop == 'send') {
		$type = intval($_GPC['type']);

		if (empty($type)) {
			message('请先选择模板', $this->createWebUrl('setting', ['op' => 'message']), 'error');
		}

		$item = pdo_fetch('SELECT * FROM ' . tablename('goouc_fullexam_wxtpl') . ' WHERE weid=:weid AND type=:type ', [':weid' => $_W['uniacid'], ':type' => $type]);

		if (empty($item['tplid'])) {
			message('请先设置模板', $this->createWebUrl('setting', ['op' => 'message']), 'error');
		}

		$account_api = WeAccount::create();
		$token = $account_api->getAccessToken();
		$userlist = pdo_fetchall('SELECT id,openid FROM ' . tablename('goouc_fullexam_user') . ' WHERE weid=:weid AND status=1 AND istatus=1 ', [':weid' => $_W['uniacid']]);

		if (!empty($userlist)) {
			foreach ($userlist as $key => $val) {
				if (empty($val['openid'])) {
					continue;
				}

				$has = pdo_getcolumn('goouc_fullexam_exercise', ['weid' => $_W['uniacid'], 'uid' => $uid, 'createtime >=' => strtotime(date('Y-m-s'))], 'count(id)');

				if (!empty($has)) {
					continue;
				}

				$form_id = pdo_fetch('SELECT id,formid FROM ' . tablename('goouc_fullexam_user_formid') . ' WHERE weid=:weid AND uid=:uid AND istatus=1 ORDER BY id DESC ', [':weid' => $_W['uniacid'], ':uid' => $val['id']]);
				$data = [
					'touser'      => $val['openid'],
					'template_id' => $item['tplid'],
					'page'        => 'pages/home/home',
					'form_id'     => $form_id['formid'],
					'data'        => [
						'keyword1' => ['value' => $item['keyword1']],
						'keyword2' => ['value' => $item['keyword2']],
						'keyword3' => ['value' => $item['keyword3']]
					]
				];
				$r = sendWxappNotice($token, $data);
				pdo_update('goouc_fullexam_user_formid', ['istatus' => 0], ['id' => $form_id['id']]);
			}
		}

		message('操作成功', $this->createWebUrl('setting', ['op' => 'message']), 'success');
	}
}

include $this->template('setting');

?>