<?php


global $_W;
global $_GPC;
$uniacid = $_W['uniacid'];
$params[':weid'] = $uniacid;
$op = (empty($_GPC['op']) ? 'gift' : $_GPC['op']);
$oop = (empty($_GPC['oop']) ? 'list' : $_GPC['oop']);

if ($op == 'gift') {
	$pindex = max(1, intval($_GPC['page']));
	$psize = 10;
	$list = pdo_fetchall('SELECT ug.*,u.nickname,g.name,g.image FROM ' . tablename('goouc_fullexam_user_gift') . ' AS ug LEFT JOIN ' . tablename('goouc_fullexam_user') . ' AS u ON ug.uid=u.id LEFT JOIN ' . tablename('goouc_fullexam_gift') . ' AS g ON ug.giftid=g.id  WHERE ug.weid=:weid ORDER BY ug.createtime DESC LIMIT ' . (($pindex - 1) * $psize) . ',' . $psize, [':weid' => $_W['uniacid']]);
	$total = pdo_fetchcolumn('SELECT count(ug.id) FROM ' . tablename('goouc_fullexam_user_gift') . ' AS ug LEFT JOIN ' . tablename('goouc_fullexam_user') . ' AS u ON ug.uid=u.id LEFT JOIN ' . tablename('goouc_fullexam_gift') . ' AS g ON ug.giftid=g.id WHERE ug.weid=:weid ORDER BY ug.createtime DESC ', [':weid' => $_W['uniacid']]);
	$page = pagination($total, $pindex, $psize);
}
else if ($op == 'sendgift') {
	$id = intval($_GPC['id']);

	if (empty($id)) {
		message('传递的参数无效', '', 'error');
		exit();
	}

	pdo_update('goouc_fullexam_user_gift', ['status' => 1, 'updatetime' => time()], ['id' => $id]);
	message('操作成功！', referer(), 'success');
}
else if ($op == 'deleteorder') {
	$id = intval($_GPC['id']);
	pdo_delete('goouc_fullexam_user_gift', ['id' => $id]);
	message('操作成功！', referer(), 'success');
}
else if ($op == 'cdkey') {
	if ($oop == 'list') {
		$where = ' FROM ' . tablename('goouc_fullexam_cdkey_cate') . '  WHERE `weid`=:weid AND is_delete = 1 ';
		$params = [];
		$params[':weid'] = $_W['uniacid'];

		if (!empty($_GPC['title'])) {
			$title = trim($_GPC['title']);
			$where .= ' AND title LIKE \'%' . $title . '%\'';
		}

		if (!empty($_GPC['status'])) {
			$where .= ' AND status = :status ';
			$params[':status'] = intval($_GPC['status']);
		}

		$sql = 'SELECT COUNT(id) ' . $where;
		$total = pdo_fetchcolumn($sql, $params);

		if (0 < $total) {
			$pindex = max(1, intval($_GPC['page']));
			$psize = 15;
			$sql = 'SELECT id,title,status,createtime ' . $where . ' ORDER BY `id` DESC LIMIT ' . (($pindex - 1) * $psize) . ',' . $psize;
			$list = pdo_fetchall($sql, $params);
			$pager = pagination($total, $pindex, $psize);
		}
	}
	else if ($oop == 'statuscate') {
		$id = intval($_GPC['id']);
		$status = intval($_GPC['status']);
		pdo_update('goouc_fullexam_cdkey_cate', ['status' => $status], ['id' => $id]);
		itoast('操作成功！', '', '');
	}
	else if ($oop == 'delcate') {
		$id = intval($_GPC['id']);
		pdo_update('goouc_fullexam_cdkey_cate', ['status' => 2, 'is_delete' => 2], ['id' => $id]);
		itoast('操作成功！', '', '');
	}
	else if ($oop == 'editcate') {
		$id = intval($_GPC['id']);
		$sql = 'SELECT id,title,status,qpool,kpool,msg FROM ' . tablename('goouc_fullexam_cdkey_cate') . ' WHERE `weid`=:weid AND id = :id AND is_delete = 1 ';
		$params = [];
		$params[':weid'] = $_W['uniacid'];
		$params[':id'] = $id;
		$item = pdo_fetch($sql, $params);

		if (!empty($item['qpool'])) {
			$item['qpool'] = unserialize($item['qpool']);
		}

		if (!empty($item['kpool'])) {
			$item['kpool'] = unserialize($item['kpool']);
		}

		$qpool = pdo_fetchall('SELECT id,name FROM ' . tablename($this->t_test_type) . ' WHERE `weid`=:weid AND istatus = 1 AND status = 1 ORDER BY `id` DESC ', [':weid' => $_W['uniacid']]);
		$kfather = pdo_fetchall('SELECT `id`,`name` FROM ' . tablename('goouc_fullexam_knowledge_cate') . ' WHERE weid=:weid AND istatus=1 AND pid=0 ORDER BY id ASC ', [':weid' => $_W['uniacid']]);
		$kpool = [];

		foreach ($kfather as $key => $val) {
			$slist = pdo_fetchall('SELECT `id`,`name` FROM ' . tablename('goouc_fullexam_knowledge_cate') . ' WHERE weid=:weid AND istatus=1 AND pid=:pid ORDER BY id ASC ', [':weid' => $_W['uniacid'], ':pid' => $val['id']]);

			if (!empty($slist)) {
				foreach ($slist as $k => $v) {
					$kpool[] = $v;
				}
			}
		}

		if (checksubmit('submit')) {
			if (!trim($_GPC['title'])) {
				message('抱歉，请输入名称！');
			}

			$data = ['title' => trim($_GPC['title']), 'msg' => trim($_GPC['msg']), 'status' => intval($_GPC['status'])];

			if (!empty($_GPC['qpool'])) {
				$data['qpool'] = serialize($_GPC['qpool']);
			}

			if (!empty($_GPC['kpool'])) {
				$data['kpool'] = serialize($_GPC['kpool']);
			}

			if (!empty($id)) {
				pdo_update('goouc_fullexam_cdkey_cate', $data, ['id' => $id]);
			}
			else {
				$data['weid'] = $_W['uniacid'];
				$data['createtime'] = TIMESTAMP;
				pdo_insert('goouc_fullexam_cdkey_cate', $data);
				$id = pdo_insertid();
			}

			itoast('操作成功！', $this->createWebUrl('exchange', ['op' => 'cdkey', 'opp' => 'cdkey']), 'success');
		}
	}
	else if ($oop == 'lists') {
		$id = intval($_GPC['id']);
		$where = ' FROM ' . tablename('goouc_fullexam_cdkey') . '  WHERE `weid`=:weid AND cid = :cid ';
		$params = [];
		$params[':weid'] = $_W['uniacid'];
		$params[':cid'] = $id;

		if (!empty($_GPC['code'])) {
			$code = trim($_GPC['code']);
			$where .= ' AND code LIKE \'%' . $code . '%\' ';
		}

		if (!empty($_GPC['status'])) {
			$where .= ' AND status = :status ';
			$params[':status'] = intval($_GPC['status']);
		}

		$sql = 'SELECT COUNT(id) ' . $where;
		$total = pdo_fetchcolumn($sql, $params);

		if (0 < $total) {
			$pindex = max(1, intval($_GPC['page']));
			$psize = 15;
			$sql = 'SELECT id,cid,uid,code,status,createtime ' . $where . ' ORDER BY `id` DESC LIMIT ' . (($pindex - 1) * $psize) . ',' . $psize;
			$list = pdo_fetchall($sql, $params);
			$pager = pagination($total, $pindex, $psize);
		}
	}
	else if ($oop == 'del') {
		$id = intval($_GPC['id']);
		$status = pdo_getcolumn('goouc_fullexam_cdkey', ['weid' => $_W['uniacid'], 'id' => $id], 'status');

		if ($status == 2) {
			itoast('该兑换码已使用,无法删除', '', '');
		}
		else {
			pdo_delete('goouc_fullexam_cdkey', ['id' => $id, 'status' => 1]);
			itoast('操作成功！', '', '');
		}
	}
	else if ($oop == 'add') {
		$id = intval($_GPC['id']);

		if (checksubmit('submit')) {
			$num = intval($_GPC['number']);

			if ($num <= 0) {
				message('抱歉，请输入生成激活码数量！');
			}

			for ($i = 0; $i < $num; $i++) {
				$code = getNonceStr(2) . $_W['uniacid'] . date('i') . getNonceStr(3) . date('s') . getNonceStr(3) . date('h') . getNonceStr(2);
				$insert = ['weid' => $_W['uniacid'], 'cid' => $id, 'code' => $code, 'uid' => 0, 'status' => 1, 'createtime' => TIMESTAMP];
				pdo_insert('goouc_fullexam_cdkey', $insert);
			}

			itoast('操作成功！', $this->createWebUrl('exchange', ['op' => 'cdkey', 'oop' => 'lists', 'id' => $id]), 'success');
		}
	}
	else if ($oop == 'test') {
		$account_api = WeAccount::create();
		$token = $account_api->getAccessToken();
		$data = [
			'touser'      => 'ozspo5F6FLq9m5VoCthhwHETz_Qg',
			'template_id' => 'XcOa6bJwft_cwROIv8zSh7uYIxMaOWWmJHRRF254FXA',
			'page'        => 'pages/home/home',
			'form_id'     => 'c2715d5d766748e0b753db371d7c3e6a',
			'data'        => [
				'keyword1' => ['value' => 'code', 'color' => '#ff510'],
				'keyword2' => ['value' => '激活码', 'color' => '#ff510'],
				'keyword3' => ['value' => '2019/11/9', 'color' => '#ff510']
			]
		];
		$result = sendWxappNotice($token, $data);
		var_dump($result);
		exit();
	}
}

include $this->template('exchange');

?>