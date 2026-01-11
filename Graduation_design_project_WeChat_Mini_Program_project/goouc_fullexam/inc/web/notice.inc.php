<?php


global $_W;
global $_GPC;
$uniacid = $_W['uniacid'];
$op = (empty($_GPC['op']) ? 'list' : $_GPC['op']);
$oop = (empty($_GPC['oop']) ? 'list' : $_GPC['oop']);
$notice_type = unserialize(NOTICE_TYPE);

if ($op == 'list') {
	$contion = '';

	if (!empty($_GPC['type'])) {
		$contion .= ' AND type = :type ';
		$params[':type'] = $_GPC['type'];
	}

	$params[':weid'] = $uniacid;
	$pindex = max(1, $_GPC['page']);
	$psize = $this->psize;
	$list = pdo_fetchall('select * from ' . tablename($this->t_notice) . ' where ' . $this->contion . $contion . ' order by `id` DESC  LIMIT ' . (($pindex - 1) * $psize) . ',' . $psize, $params);
	$total = pdo_fetchcolumn('select COUNT(*) from ' . tablename($this->t_notice) . ' where ' . $this->contion . $contion, $params);
	$page = pagination($total, $pindex, $psize);
}

if ($op == 'post') {
	$category = pdo_fetchall('SELECT * FROM ' . tablename('goouc_fullexam_category') . ' WHERE weid=:weid AND status=:status AND istatus=:istatus ORDER BY id ASC', [':weid' => $uniacid, ':status' => 1, ':istatus' => 1]);
	$parent = [];
	$son = [];

	foreach ($category as $key => $val) {
		if ($val['pid'] == 0) {
			$parent[$val['id']] = $val;
		}
		else {
			$son[$val['pid']][] = $val;
		}
	}

	$id = intval($_GPC['id']);

	if (!empty($id)) {
		$item = pdo_get($this->t_notice, ['id' => $id]);
	}

	if (checksubmit('token')) {
		$data['weid'] = $uniacid;

		if (empty($id)) {
			$data['type'] = intval($_GPC['type']);
		}
		else {
			$data['type'] = $item['type'];
		}

		$data['title'] = trim($_GPC['title']);
		$data['image'] = trim($_GPC['image']);
		$data['content'] = $_GPC['content'];
		$data['status'] = intval($_GPC['status']);
		$data['readnum'] = 0;
		$data['createtime'] = time();
		$data['istatus'] = 1;

		if (empty($data['title'])) {
			itoast('标题不能为空', '', 'error');
			exit();
		}

		if ($data['type'] == 3) {
			$data['pcate'] = $_GPC['category']['parentid'];
			$data['ccate'] = $_GPC['category']['childid'];

			if (empty($id)) {
				$data['article_type'] = (empty($_GPC['article_type']) ? 1 : $_GPC['article_type']);
			}
			else {
				$data['article_type'] = $item['article_type'];
			}

			if (empty($data['image'])) {
				itoast('封面图片不能为空', '', 'error');
				exit();
			}

			if (empty($data['ccate'])) {
				itoast('请选择二级分类', '', 'error');
				exit();
			}

			if ($data['article_type'] == 2) {
				if (empty($_GPC['video_audio'])) {
					itoast('请选择视频', '', 'error');
					exit();
				}

				$data['video_audio_id'] = $_GPC['video_audio'];
			}
		}

		if (empty($item)) {
			$res = pdo_insert($this->t_notice, $data);
		}
		else {
			$res = pdo_update($this->t_notice, $data, ['id' => $item['id']]);
		}

		if ($res) {
			message('操作成功', $this->createWebUrl('notice'), 'success');
		}
		else {
			message('操作失敗', $this->createWebUrl('notice'), 'error');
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
		$res = pdo_update($this->t_notice, $data, ['weid' => $uniacid, 'id' => $id]);

		if ($res) {
			message('操作成功', $this->createWebUrl('notice'), 'success');
		}
		else {
			message('操作失敗', $this->createWebUrl('notice'), 'error');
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
	$res = pdo_update($this->t_notice, $data, ['weid' => $uniacid, 'id' => $id]);

	if ($res) {
		$message = ['code' => 200, 'mess' => '修改成功'];
	}
	else {
		$message = ['code' => 400, 'mess' => '修改失败'];
	}

	echo json_encode($message);
	exit();
}

if ($op == 'vedio_audio') {
	$config = pdo_fetch('SELECT RegionId,AccessKeyId,AccessKeySecret FROM ' . tablename('goouc_fullexam_setting') . ' WHERE weid=:weid ', [':weid' => $uniacid]);
	if (empty($config['RegionId']) || empty($config['AccessKeyId']) || empty($config['AccessKeySecret'])) {
		$res = ['code' => 2, 'msg' => '阿里云点播配置错误,操作失败'];
		echo json_encode($res);
		exit();
	}

	$aliyunVod = new AliyunUploadVod($config['RegionId'], $config['AccessKeyId'], $config['AccessKeySecret']);
	$filename = trim($_GPC['filename']);
	$suffix = substr(strrchr($filename, '.'), 1);
	$title = str_replace('.' . $suffix, '', $filename);
	$response = $aliyunVod->upload_video($title, $filename);
	echo json_encode($response);
	exit();
}

if ($op == 'changefile') {
	$config = pdo_fetch('SELECT RegionId,AccessKeyId,AccessKeySecret FROM ' . tablename('goouc_fullexam_setting') . ' WHERE weid=:weid', [':weid' => $uniacid]);
	if (empty($config['RegionId']) || empty($config['AccessKeyId']) || empty($config['AccessKeySecret'])) {
		$res = ['code' => 0, 'msg' => '阿里云点播配置错误,操作失败'];
		echo json_encode($res);
		exit();
	}

	$article_id = $_GPC['article_id'];
	$aliyunVod = new AliyunUploadVod($config['RegionId'], $config['AccessKeyId'], $config['AccessKeySecret']);
	$key = $_GPC['key'];
	$res = $aliyunVod->del_video($key);

	if ($res) {
		pdo_update('goouc_fullexam_notice', ['video_audio_id' => ''], ['weid' => $uniacid, 'id' => $article_id]);
	}

	echo json_encode($res);
	exit();
}

if ($op == 'category') {
	if ($oop == 'list') {
		$contion = ' AND pid = :pid';
		$params[':pid'] = 0;
		$params[':weid'] = $_W['uniacid'];
		$pindex = max(1, $_GPC['page']);
		$psize = 15;
		$list = pdo_fetchall('select * from ' . tablename($this->t_category) . ' where ' . $this->contion . $contion . ' order by `order` DESC LIMIT ' . (($pindex - 1) * $psize) . ',' . $psize, $params);

		foreach ($list as $k => $item) {
			$params[':pid'] = $item['id'];
			$list[$k]['son'] = pdo_fetchall('select * from ' . tablename($this->t_category) . ' where ' . $this->contion . $contion . ' order by `order` DESC ', $params);
		}

		$total = pdo_fetchcolumn('select * from ' . tablename($this->t_category) . ' where ' . $this->contion . $contion, $params);
		$page = pagination($total, $pindex, $psize);
	}
	else if ($oop == 'post') {
		$contion = ' AND pid = :pid';
		$params[':pid'] = 0;
		$params[':weid'] = $_W['uniacid'];
		$plist = pdo_fetchall('select `id`,`name` from ' . tablename($this->t_category) . ' where ' . $this->contion . $contion, $params);
		$cateid = $_GPC['cateid'];
		$item = pdo_get($this->t_category, ['weid' => $uniacid, 'id' => $cateid]);

		if (!empty($item)) {
			$item['space'] = unserialize($item['space']);
		}

		if (checksubmit('token')) {
			$data['weid'] = $uniacid;
			$data['name'] = $_GPC['name'];
			$data['pid'] = $_GPC['pid'];
			$data['order'] = $_GPC['order'];
			$data['status'] = $_GPC['status'];
			$data['createtime'] = time();

			if ($item) {
				$res = pdo_update($this->t_category, $data, ['id' => $item['id']]);
			}
			else {
				$res = pdo_insert($this->t_category, $data);
			}

			if ($res) {
				message('操作成功', $this->createWebUrl('notice', ['op' => 'category']), 'success');
			}
			else {
				message('操作失敗', $this->createWebUrl('notice', ['op' => 'category']), 'error');
			}
		}
	}
	else if ($oop == 'delete') {
		$id = $_GPC['cateid'];

		if (empty($id)) {
			itoast('执行失败', '', 'error');
		}

		$contion = ' AND pid = :pid';
		$params[':pid'] = $id;
		$params[':weid'] = $_W['uniacid'];
		$have = pdo_fetchcolumn('select COUNT(*) from ' . tablename($this->t_category) . ' where ' . $this->contion . $contion, $params);

		if (0 < $have) {
			itoast('该分类下存在子类，不能直接删除', '', 'error');
		}
		else {
			$data['istatus'] = 0;
			$res = pdo_update($this->t_category, $data, ['weid' => $uniacid, 'id' => $id]);

			if ($res) {
				message('操作成功', $this->createWebUrl('notice', ['op' => 'category']), 'success');
			}
			else {
				message('操作失敗', $this->createWebUrl('notice', ['op' => 'category']), 'error');
			}
		}
	}
	else if ($oop == 'cstatus') {
		$id = intval($_GPC['cateid']);

		if (empty($id)) {
			$message = ['code' => 404, 'mess' => '未找到相应信息'];
			echo json_encode($message);
			exit();
		}

		$data['status'] = $_GPC['status'];
		$res = pdo_update($this->t_category, $data, ['weid' => $uniacid, 'id' => $id]);

		if ($res) {
			$message = ['code' => 200, 'mess' => '修改成功'];
		}
		else {
			$message = ['code' => 400, 'mess' => '修改失败'];
		}

		echo json_encode($message);
		exit();
	}
}

include $this->template('notice');

?>