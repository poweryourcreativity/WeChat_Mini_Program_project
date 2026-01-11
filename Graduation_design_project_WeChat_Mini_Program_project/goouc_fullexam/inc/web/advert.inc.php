<?php


global $_W;
global $_GPC;
$op = (empty($_GPC['op']) ? 'post' : $_GPC['op']);

if ($op == 'list') {
	$pindex = max(1, intval($_GPC['page']));
	$psize = 10;
	$list = pdo_fetchall('SELECT * FROM ' . tablename('goouc_fullexam_advert') . ' WHERE weid=:weid  ORDER BY createtime DESC LIMIT ' . (($pindex - 1) * $psize) . ',' . $psize, [':weid' => $_W['uniacid']]);
	$total = pdo_fetchcolumn('SELECT count(*) FROM ' . tablename('goouc_fullexam_advert') . ' WHERE weid=:weid ORDER BY createtime DESC ', [':weid' => $_W['uniacid']]);
	$page = pagination($total, $pindex, $psize);
}
else if ($op == 'post') {
	$item = pdo_fetch('SELECT * FROM ' . tablename('goouc_fullexam_advert') . ' WHERE weid=:weid ', [':weid' => $_W['uniacid']]);

	if (checksubmit('submit')) {
		$data['weid'] = $_W['uniacid'];
		$data['homeId'] = trim($_GPC['homeId']);
		$data['secondId'] = trim($_GPC['secondId']);
		$data['createtime'] = time();

		if (empty($item)) {
			$res = pdo_insert('goouc_fullexam_advert', $data);
		}
		else {
			$res = pdo_update('goouc_fullexam_advert', $data, ['id' => $item['id']]);
		}

		if ($res) {
			message('操作成功', $this->createWebUrl('advert'), 'success');
		}
		else {
			message('操作失败', $this->createWebUrl('advert'), 'error');
		}
	}
}
else if ($op == 'del') {
	$id = intval($_GPC['id']);

	if (empty($id)) {
		itoast('传递的参数不存在或失效', '', 'error');
		exit();
	}

	$res = pdo_delete('goouc_fullexam_advert', ['id' => $id, 'weid' => $_W['uniacid']]);

	if ($res) {
		itoast('操作成功', '', 'success');
	}
	else {
		itoast('操作失败', '', 'error');
	}
}
else if ($op == 'changeStatus') {
	$id = intval($_GPC['id']);

	if (empty($id)) {
		itoast('传递的参数不存在或失效', '', 'error');
		exit();
	}

	$data['status'] = $_GPC['status'];
	$res = pdo_update('goouc_fullexam_advert', $data, ['id' => $id]);

	if ($res) {
		itoast('操作成功', '', 'success');
	}
	else {
		itoast('操作失败', '', 'error');
	}
}

include $this->template('advert');

?>