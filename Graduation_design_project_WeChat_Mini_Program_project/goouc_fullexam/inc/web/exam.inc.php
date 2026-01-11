<?php


global $_W;
global $_GPC;
$uniacid = $_W['uniacid'];
$op = (empty($_GPC['op']) ? 'list' : $_GPC['op']);
$params[':weid'] = $uniacid;
$paper_type = unserialize(PAPER_TYPE);
$practice_type = unserialize(PRACRICE_TYPE);
$exam_type = unserialize(EXAM_TYPE);

if ($op == 'list') {
	$contion = '';

	if (!empty($_GPC['type'])) {
		$contion .= ' AND type = :type';
		$params['type'] = $_GPC['type'];
	}

	if (!empty($_GPC['type_son'])) {
		$contion .= ' AND type_son = :type_son';
		$params['type_son'] = $_GPC['type_son'];
	}

	$pindex = max(1, $_GPC['page']);
	$psize = $this->psize;
	$list = pdo_fetchall('select * from ' . tablename($this->t_exam) . ' where ' . $this->contion . $contion . ' order by `createtime` DESC  LIMIT ' . (($pindex - 1) * $psize) . ',' . $psize, $params);
	$total = pdo_fetchcolumn('select COUNT(*) from ' . tablename($this->t_exam) . ' where ' . $this->contion . $contion, $params);
	$page = pagination($total, $pindex, $psize);
}

if ($op == 'post') {
	$contion = ' AND status = 1';
	$paper_list = pdo_fetchall('select * from ' . tablename($this->t_paper) . ' where ' . $this->contion . $contion, $params);
	$group_list = pdo_fetchall('select * from ' . tablename($this->t_group) . ' where ' . $this->contion, $params);
	$class_list = pdo_fetchall('select * from ' . tablename($this->t_class) . ' where ' . $this->contion, $params);
	$examid = $_GPC['id'];
	$item = pdo_get($this->t_exam, ['weid' => $uniacid, 'id' => $examid]);
	$item['pass_franction'] = unserialize($item['pass_franction']);

	if (checksubmit('token')) {
		$data['weid'] = $uniacid;
		$data['type'] = $_GPC['type'];
		$data['title'] = $_GPC['title'];
		$ptype = $_GPC['practice_type'];
		$etype = $_GPC['exam_type'];

		if ($data['type'] == 1) {
			$data['type_son'] = (empty($ptype) ? 1 : $ptype);
		}
		else if ($data['type'] == 2) {
			if ($etype == 2) {
				$data['deadline'] = strtotime($_GPC['deadline']);
			}

			if ($etype == 3) {
				$data['groupid'] = $_GPC['groupid'];
			}

			if ($etype == 4) {
				$data['price'] = $_GPC['price'];
			}

			if ($etype == 5) {
				$data['password'] = $_GPC['password'];
			}

			if ($etype == 7) {
				$data['classid'] = $_GPC['classid'];
			}

			$data['type_son'] = (empty($etype) ? 1 : $etype);
			$data['pass_franction'] = serialize($_GPC['pass_franction']);
			$data['ischeck'] = intval($_GPC['ischeck']);
			$data['start_time'] = strtotime($_GPC['time_slot']['start']);
			$data['end_time'] = strtotime($_GPC['time_slot']['end']);
			$data['allownum'] = (intval($_GPC['allownum']) <= 0 ? 0 : $_GPC['allownum']);
			$data['ruletime'] = $_GPC['ruletime'];
			$data['description'] = $_GPC['description'];
		}

		$data['paperid'] = $_GPC['paperid'];
		$data['istatus'] = 1;
		$data['createtime'] = time();

		if (empty($examid)) {
			$res = pdo_insert($this->t_exam, $data);
		}
		else {
			$res = pdo_update($this->t_exam, $data, ['id' => $examid]);
		}

		if ($res) {
			message('操作成功', $this->createWebUrl('exam'), 'success');
		}
		else {
			message('操作失敗', $this->createWebUrl('exam'), 'error');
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
		$res = pdo_update($this->t_exam, $data, ['weid' => $uniacid, 'id' => $id]);

		if ($res) {
			message('操作成功', $this->createWebUrl('exam'), 'success');
		}
		else {
			message('操作失敗', $this->createWebUrl('exam'), 'error');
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

	$data['isremember'] = $_GPC['isremember'];
	$res = pdo_update($this->t_exam, $data, ['weid' => $uniacid, 'id' => $id]);

	if ($res) {
		$message = ['code' => 200, 'mess' => '修改成功'];
	}
	else {
		$message = ['code' => 400, 'mess' => '修改失败'];
	}

	echo json_encode($message);
	exit();
}

include $this->template('exam');

?>