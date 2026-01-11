<?php


global $_W;
global $_GPC;
$uniacid = $_W['uniacid'];
$op = (empty($_GPC['op']) ? 'list' : $_GPC['op']);
$link_type = unserialize(LINK_TYPE);

if ($op == 'list') {
	$contion = '';
	$params[':weid'] = $uniacid;
	$pindex = max(1, $_GPC['page']);
	$psize = $this->psize;
	$list = pdo_fetchall('select * from ' . tablename($this->t_banner) . ' where ' . $this->contion . $contion . ' order by `createtime` DESC LIMIT ' . (($pindex - 1) * $psize) . ',' . $psize, $params);

	foreach ($list as $k => $v) {
		if ($v['type'] == 3) {
			$list[$k]['link'] = pdo_fetchcolumn('SELECT title FROM ' . tablename('goouc_fullexam_notice') . ' WHERE weid=:weid AND istatus=:istatus AND status=:status AND id=:id ', [':weid' => $_W['uniacid'], ':istatus' => 1, ':status' => 1, ':id' => $v['link']]);
		}
	}

	$total = pdo_fetchcolumn('select * from ' . tablename($this->t_banner) . ' where ' . $this->contion . $contion, $params);
	$page = pagination($total, $pindex, $psize);
}

if ($op == 'post') {
	$id = intval($_GPC['id']);
	$article = pdo_fetchall('SELECT id,title FROM ' . tablename('goouc_fullexam_notice') . ' WHERE weid=:weid AND `type`=3 AND istatus=:istatus AND status=:status ', [':weid' => $_W['uniacid'], ':istatus' => 1, ':status' => 1]);

	if (!empty($id)) {
		$item = pdo_get($this->t_banner, ['id' => $id]);
	}

	if (checksubmit('token')) {
		$data['weid'] = $uniacid;
		$data['title'] = trim($_GPC['title']);
		$data['image'] = trim($_GPC['image']);
		$data['type'] = intval($_GPC['type']);

		if ($data['type'] == 1) {
			$data['link'] = $_GPC['links_1'];
		}
		else if ($data['type'] == 2) {
			$data['link'] = $_GPC['links_2'];
		}
		else if ($data['type'] == 3) {
			$data['link'] = $_GPC['links_3'];
		}

		$data['status'] = intval($_GPC['status']);
		$data['createtime'] = time();
		$data['istatus'] = 1;
		if (empty($data['title']) || empty($data['image']) || empty($data['link'])) {
			itoast('请填写完整信息', '', 'error');
			exit();
		}

		if (empty($item)) {
			$res = pdo_insert($this->t_banner, $data);
		}
		else {
			$res = pdo_update($this->t_banner, $data, ['id' => $item['id']]);
		}

		if ($res) {
			message('操作成功', $this->createWebUrl('images'), 'success');
		}
		else {
			message('操作失敗', $this->createWebUrl('images'), 'error');
		}
	}
}

if ($op == 'delete') {
	$id = intval($_GPC['id']);

	if (empty($id)) {
		itoast('执行失败', '', 'error');
	}
	else {
		$data['istatus'] = 0;
		$res = pdo_update($this->t_banner, $data, ['weid' => $uniacid, 'id' => $id]);

		if ($res) {
			message('操作成功', $this->createWebUrl('images'), 'success');
		}
		else {
			message('操作失敗', $this->createWebUrl('images'), 'error');
		}
	}
}

if ($op == 'cstatus') {
	$id = intval($_GPC['id']);

	if (empty($id)) {
		$message = ['code' => 404, 'mess' => '未找到相应信息'];
		echo json_encode($message);
		exit();
	}

	$data['status'] = $_GPC['status'];
	$res = pdo_update($this->t_banner, $data, ['weid' => $uniacid, 'id' => $id]);

	if ($res) {
		$message = ['code' => 200, 'mess' => '修改成功'];
	}
	else {
		$message = ['code' => 400, 'mess' => '修改失败'];
	}

	echo json_encode($message);
	exit();
}

include $this->template('images');

?>