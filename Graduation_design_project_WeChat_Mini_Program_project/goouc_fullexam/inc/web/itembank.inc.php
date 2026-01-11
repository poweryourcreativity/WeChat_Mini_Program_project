<?php


include_once IA_ROOT . '/framework/library/phpexcel/PHPExcel/IOFactory.php';
include_once IA_ROOT . '/framework/library/phpexcel/PHPExcel.php';
global $_W;
global $_GPC;
$uniacid = $_W['uniacid'];
$op = (empty($_GPC['op']) ? 'list' : $_GPC['op']);
$oop = (empty($_GPC['oop']) ? 'list' : $_GPC['oop']);
$test_type = unserialize(TEST_TYPE);
$params[':weid'] = $uniacid;

if ($op == 'list') {
	$contion = '';
	$contion .= ' AND `type`>0 ';
	$type_list = pdo_fetchall('select `id`,`name` from ' . tablename($this->t_test_type) . ' where ' . $this->contion, $params);
	$type = $_GPC['type'];

	if (!empty($type)) {
		$contion .= ' AND type = :type ';
		$params[':type'] = $type;
	}

	$libraryid = $_GPC['libraryid'];

	if (!empty($type)) {
		$contion .= ' AND libraryid = :libraryid ';
		$params[':libraryid'] = $libraryid;
	}

	if (!empty($_GPC['keyword'])) {
		$contion .= ' AND ( question LIKE "%' . trim($_GPC['keyword']) . '%" OR id LIKE "%' . trim($_GPC['keyword']) . '%" OR title LIKE "%' . trim($_GPC['keyword']) . '%" )';
	}

	$pindex = max(1, $_GPC['page']);
	$psize = $this->psize;
	$list = pdo_fetchall('select * from ' . tablename($this->t_test) . ' where ' . $this->contion . $contion . ' order by `createtime` DESC  LIMIT ' . (($pindex - 1) * $psize) . ',' . $psize, $params);

	foreach ($list as $key => $val) {
		if ($val['anum'] != 0) {
			$list[$key]['right_lv'] = round($list[$key]['rnum'] / $list[$key]['anum'], 2) * 100;

			if ($list[$key]['right_lv'] != 0) {
				$list[$key]['right_lv'] = $list[$key]['right_lv'] . '%';
			}
		}
		else {
			$list[$key]['right_lv'] = 0;
		}
	}

	$total = pdo_fetchcolumn('select COUNT(*) from ' . tablename($this->t_test) . ' where ' . $this->contion . $contion, $params);
	$page = pagination($total, $pindex, $psize);
}

if ($op == 'post') {
	$level_exam_type = unserialize(LEVEL_EXAM_TYPE);
	$cate = pdo_fetchall('SELECT * FROM ' . tablename('goouc_fullexam_knowledge_cate') . ' WHERE weid=:weid AND pid=0 AND istatus=1 AND status=1', [':weid' => $uniacid]);
	$knowledge_cate = [];

	if (!empty($cate)) {
		foreach ($cate as &$row) {
			$son = pdo_fetchall('SELECT id,name FROM ' . tablename('goouc_fullexam_knowledge_cate') . ' WHERE weid=:weid AND pid = :pid AND istatus=1 AND status = 1 ', [':weid' => $uniacid, ':pid' => $row['id']]);

			if (!empty($son)) {
				foreach ($son as &$val) {
					$knowledge_cate[] = $val;
				}
			}
		}
	}

	$id = $_GPC['id'];

	if (!empty($id)) {
		$item = pdo_get($this->t_test, ['weid' => $uniacid, 'id' => $id]);
		$item['option'] = unserialize($item['option']);

		if ($item['type'] == 2) {
			$item['rightkey'] = explode(',', $item['rightkey']);
		}

		$item['knowledge'] = unserialize($item['knowledge']);

		if (!is_array($item['knowledge'])) {
			$item['knowledge'] = explode(',', $item['knowledge']);
		}
	}

	$type_list = pdo_fetchall('select `id`,`name` from ' . tablename($this->t_test_type) . ' where ' . $this->contion, $params);

	if (checksubmit('token')) {
		$data['weid'] = $uniacid;
		$data['type'] = $_GPC['type'];
		$data['title'] = $_GPC['title'];
		$data['libraryid'] = $_GPC['libraryid'];
		$data['question'] = $_GPC['question'];
		$data['qimage'] = (empty($_GPC['qimage']) ? '' : serialize($_GPC['qimage']));
		$data['qaudio'] = $_GPC['qaudio'];
		$data['qvideo'] = $_GPC['video_audio'];
		$data['a_type'] = $_GPC['a_type'];
		if (($data['type'] == 1) || ($data['type'] == 2)) {
			foreach ($_GPC['askoptions' . $data['a_type']] as $k => $v) {
				if (empty($v)) {
					unset($_GPC['askoptions' . $data['a_type']][$k]);
				}
			}

			$data['option'] = serialize($_GPC['askoptions' . $data['a_type']]);
		}
		else {
			$data['option'] = '';
		}

		if ($data['type'] == 2) {
			$question = implode(',', $_GPC['answer_' . $data['type']]);
		}
		else {
			$question = $_GPC['answer_' . $data['type']];
		}

		if ($data['type'] == 5) {
			if (empty($data['title'])) {
				itoast('标题必填,后面要用到', '', 'error');
				exit();
			}

			if (empty($data['qaudio'])) {
				itoast('音频必填,一道音频对应多道题目', '', 'error');
				exit();
			}

			$data['son_status'] = 2;
		}

		$data['rightkey'] = trim($question);
		$data['analysis'] = $_GPC['analysis'];
		$data['aimage'] = (empty($_GPC['aimage']) ? '' : serialize($_GPC['aimage']));
		$data['createtime'] = time();
		$data['analysis_audio'] = (empty($_GPC['analysis_audio']) ? '' : $_GPC['analysis_audio']);
		$data['level'] = intval($_GPC['level']);
		$data['knowledge'] = (empty($_GPC['knowledge']) ? '' : serialize($_GPC['knowledge']));

		if (empty($data['type'])) {
			itoast('请选择试题类型', '', 'error');
			exit();
		}

		if (empty($data['libraryid'])) {
			itoast('请选择题库', '', 'error');
			exit();
		}

		if (empty($data['title'])) {
			itoast('请填写标题', '', 'error');
			exit();
		}

		if ($data['type'] != 5) {
			if (empty($data['question'])) {
				itoast('请填写问题', '', 'error');
				exit();
			}

			if (empty($data['rightkey'])) {
				itoast('请选择正确答案', '', 'error');
				exit();
			}
			if (($data['type'] == 1) || ($data['type'] == 2)) {
				if (empty($data['option'])) {
					itoast('请设置选项', '', 'error');
					exit();
				}
			}
		}

		if (empty($id)) {
			$res = pdo_insert($this->t_test, $data);
		}
		else {
			$res = pdo_update($this->t_test, $data, ['weid' => $uniacid, 'id' => $id]);
		}

		if ($res) {
			message('操作成功', $this->createWebUrl('itembank'), 'success');
		}
		else {
			message('操作失敗', '', 'error');
		}
	}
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

	$testid = $_GPC['testid'];
	$aliyunVod = new AliyunUploadVod($config['RegionId'], $config['AccessKeyId'], $config['AccessKeySecret']);
	$key = $_GPC['key'];
	$res = $aliyunVod->del_video($key);

	if ($res) {
		pdo_update('goouc_fullexam_test', ['qvideo' => ''], ['weid' => $uniacid, 'id' => $testid]);
	}

	echo json_encode($res);
	exit();
}
else if ($op == 'pool') {
	if ($oop == 'list') {
		$where = ' FROM ' . tablename($this->t_test_type) . '  WHERE `weid`=:weid AND istatus = 1 ';
		$params = [];
		$params[':weid'] = $_W['uniacid'];
		$sql = 'SELECT COUNT(id) ' . $where;
		$total = pdo_fetchcolumn($sql, $params);

		if (0 < $total) {
			$pindex = max(1, intval($_GPC['page']));
			$psize = 15;
			$sql = 'SELECT id,name,status,price,is_student ' . $where . ' ORDER BY `id` DESC LIMIT ' . (($pindex - 1) * $psize) . ',' . $psize;
			$list = pdo_fetchall($sql, $params);
			$pager = pagination($total, $pindex, $psize);
		}
	}
	else if ($oop == 'edit') {
		$id = intval($_GPC['id']);
		$sql = 'SELECT id,name,status,is_student,price FROM ' . tablename($this->t_test_type) . ' WHERE `weid`=:weid AND id = :id AND istatus = 1 ';
		$params = [];
		$params[':weid'] = $_W['uniacid'];
		$params[':id'] = $id;
		$item = pdo_fetch($sql, $params);

		if (checksubmit('submit')) {
			if (!trim($_GPC['name'])) {
				message('抱歉，请输入名称！');
			}

			$data = ['name' => trim($_GPC['name']), 'price' => trim($_GPC['price']), 'status' => intval($_GPC['status']), 'is_student' => intval($_GPC['is_student'])];

			if (!empty($id)) {
				pdo_update($this->t_test_type, $data, ['id' => $id]);
			}
			else {
				$data['weid'] = $_W['uniacid'];
				$data['createtime'] = TIMESTAMP;
				pdo_insert($this->t_test_type, $data);
				$id = pdo_insertid();
			}

			itoast('操作成功！', $this->createWebUrl('itembank', ['op' => 'pool', 'oop' => 'list']), 'success');
		}
	}
	else if ($oop == 'status') {
		$id = intval($_GPC['id']);
		$status = intval($_GPC['status']);
		pdo_update($this->t_test_type, ['status' => $status], ['id' => $id]);
		itoast('操作成功！', referer(), 'success');
	}
	else if ($oop == 'delete') {
		$id = intval($_GPC['id']);
		$have = pdo_getcolumn($this->t_test_type, ['pid' => $id, 'istatus' => 1], 'count(*)');

		if (!empty($have)) {
			itoast('该分类下存在子类，不能直接删除', '', 'error');
		}

		pdo_update($this->t_test_type, ['istatus' => 0, 'status' => 2], ['weid' => $uniacid, 'id' => $id]);
		pdo_update($this->t_test, ['type' => 0], ['weid' => $uniacid, 'type' => $id]);
		message('题库已删除，原题库下试题划分至未分类题库', referer(), 'success');
	}
}

if ($op == 'deletetype') {
	$id = $_GPC['id'];

	if (empty($id)) {
		itoast('信息错误，请刷新重试', '', 'error');
	}
	else {
		$res = pdo_update($this->t_test_type, ['istatus' => 0], ['id' => $id, 'weid' => $uniacid]);
	}

	if ($res) {
		pdo_update($this->t_test, ['type' => 0], ['weid' => $uniacid, 'type' => $id]);
		message('题库已删除，原题库下试题划分至未分类题库', $this->createWebUrl('itembank', ['op' => 'type']), 'success');
	}
}

if ($op == 'delete') {
	$id = intval($_GPC['id']);

	if (empty($id)) {
		itoast('执行失败', '', 'error');
	}
	else {
		$data['istatus'] = 0;
		$res = pdo_delete($this->t_test, ['weid' => $uniacid, 'id' => $id]);
		$have = pdo_fetchall('SELECT paperid,testid FROM ' . tablename('goouc_fullexam_paper_test') . ' WHERE weid=:weid AND testid=:testid AND istatus=1 ', [':weid' => $uniacid, ':testid' => $id]);

		if ($have) {
			foreach ($have as $k => $v) {
				$update = ['status' => 2];
				pdo_update('goouc_fullexam_paper', $update, ['id' => $v['paperid']]);
				pdo_delete('goouc_fullexam_paper_test', ['weid' => $uniacid, 'testid' => $v['testid'], 'paperid' => $v['paperid']]);
			}
		}

		pdo_delete('goouc_fullexam_exercise', ['weid' => $_W['uniacid'], 'testid' => $id]);
		pdo_delete('goouc_fullexam_user_wrong_praction', ['weid' => $_W['uniacid'], 'testid' => $id]);

		if ($res) {
			message('操作成功', $this->createWebUrl('itembank'), 'success');
		}
		else {
			message('操作失敗', $this->createWebUrl('itembank'), 'error');
		}
	}
}

if ($op == 'cstatus') {
	$arrayid = $_GPC['arrayid'];

	if ($_GPC['status'] == 3) {
		$data['istatus'] = 0;
	}

	foreach ($arrayid as $v) {
		pdo_update($this->t_test, $data, ['weid' => $uniacid, 'id' => $v]);
	}

	$message = ['code' => 200, 'mess' => '操作成功'];
	echo json_encode($message);
	exit();
}

if ($op == 'import') {
	$libiary = pdo_fetchall('select `id`,`name` from ' . tablename($this->t_test_type) . ' where ' . $this->contion, $params);
	$cate = pdo_fetchall('SELECT * FROM ' . tablename('goouc_fullexam_knowledge_cate') . ' WHERE weid=:weid AND pid=0 AND istatus=1 AND status=1', [':weid' => $uniacid]);
	$knowledge_cate = [];

	if (!empty($cate)) {
		foreach ($cate as &$row) {
			$son = pdo_fetchall('SELECT id,name FROM ' . tablename('goouc_fullexam_knowledge_cate') . ' WHERE weid=:weid AND pid = :pid AND istatus=1 AND status = 1 ', [':weid' => $uniacid, ':pid' => $row['id']]);

			if (!empty($son)) {
				foreach ($son as &$val) {
					$knowledge_cate[] = $val;
				}
			}
		}
	}
}

if ($op == 'dowexample') {
	$path = '../addons/goouc_fullexam/resource/';
	$file = 'example.xls';
	header('Content-Type:text/html;charset=utf-8');
	header('Content-Type: application/xls');
	header('Content-Transfer-Encoding: Binary');
	header('Content-Length: ' . filesize($path . $file));
	header('Content-Disposition: attachment; filename="' . $path . '.' . $file . '"');
	readfile($path . $file);
}

if ($op == 'uploadxls') {
	if ($_W['isajax']) {
		$file = $_FILES['xls'];
		$libraryid = $_GPC['libraryid'];
		$knowledge = (empty($_GPC['knowledge']) ? '' : serialize($_GPC['knowledge']));
		if ($file['name'] && ($file['error'] == 0)) {
			$type = @end(explode('.', $file['name']));
			$type = strtolower($type);
		}

		if (!in_array($type, ['xls', 'xlsx'])) {
			$message = ['code' => 400, 'mess' => '文件类型错误！'];
			echo json_encode($message);
			exit();
		}

		date_default_timezone_set('PRC');

		if ($type == 'xls') {
			$inputFileType = 'Excel5';
		}
		else {
			$inputFileType = 'Excel2007';
		}

		try {
			$objReader = PHPExcel_IOFactory::createReader($inputFileType);
			$objPHPExcel = $objReader->load($file['tmp_name']);
			$objWorksheet = $objPHPExcel->getActiveSheet();
			$highestRow = $objWorksheet->getHighestRow();
		}
		catch (Exception $e) {
			$message = ['code' => 405, 'mess' => $e->getMessage()];
			echo json_encode($message);
			exit();
		}

		for ($row = 3; $row <= $highestRow; $row++) {
			$data['type'] = $objWorksheet->getCellByColumnAndRow(0, $row)->getValue();
			$data['title'] = $objWorksheet->getCellByColumnAndRow(1, $row)->getValue();
			$data['question'] = htmlspecialchars($objWorksheet->getCellByColumnAndRow(2, $row)->getValue());

			if (is_object($data['question'])) {
				$data['question'] = $data['question']->__toString();
			}
			if (($data['type'] == 1) || ($data['type'] == 2)) {
				$arr = [];

				if (!!$objWorksheet->getCellByColumnAndRow(3, $row)->getValue()) {
					$arr['A'] = $objWorksheet->getCellByColumnAndRow(3, $row)->getValue();

					if (is_object($arr['A'])) {
						$arr['A'] = $arr['A']->__toString();
					}
				}

				if (!!$objWorksheet->getCellByColumnAndRow(4, $row)->getValue()) {
					$arr['B'] = $objWorksheet->getCellByColumnAndRow(4, $row)->getValue();

					if (is_object($arr['B'])) {
						$arr['B'] = $arr['B']->__toString();
					}
				}

				if (!!$objWorksheet->getCellByColumnAndRow(5, $row)->getValue()) {
					$arr['C'] = $objWorksheet->getCellByColumnAndRow(5, $row)->getValue();

					if (is_object($arr['C'])) {
						$arr['C'] = $arr['C']->__toString();
					}
				}

				if (!!$objWorksheet->getCellByColumnAndRow(6, $row)->getValue()) {
					$arr['D'] = $objWorksheet->getCellByColumnAndRow(6, $row)->getValue();

					if (is_object($arr['D'])) {
						$arr['D'] = $arr['D']->__toString();
					}
				}

				if (!!$objWorksheet->getCellByColumnAndRow(7, $row)->getValue()) {
					$arr['E'] = $objWorksheet->getCellByColumnAndRow(7, $row)->getValue();

					if (is_object($arr['E'])) {
						$arr['E'] = $arr['E']->__toString();
					}
				}

				if (!!$objWorksheet->getCellByColumnAndRow(8, $row)->getValue()) {
					$arr['F'] = $objWorksheet->getCellByColumnAndRow(8, $row)->getValue();

					if (is_object($arr['F'])) {
						$arr['F'] = $arr['F']->__toString();
					}
				}

				$data['option'] = serialize($arr);
			}
			else {
				$data['option'] = '';
			}

			$data['rightkey'] = $objWorksheet->getCellByColumnAndRow(9, $row)->getValue();
			$data['analysis'] = $objWorksheet->getCellByColumnAndRow(10, $row)->getValue();

			if (is_object($data['analysis'])) {
				$data['analysis'] = $data['analysis']->__toString();
			}

			$data['weid'] = $uniacid;
			$data['istatus'] = 1;
			$data['createtime'] = time();
			$data['libraryid'] = $libraryid;
			$data['knowledge'] = $knowledge;
			if (!empty($data['type']) && !empty($data['question']) && !empty($data['rightkey'])) {
				pdo_insert($this->t_test, $data);
			}
		}

		$message = ['code' => 200, 'mess' => '导入成功'];
		echo json_encode($message);
		exit();
	}
}

if ($op == 'q_audio') {
	$type_list = pdo_fetchall('select `id`,`name` from ' . tablename($this->t_test_type) . ' where ' . $this->contion, $params);
	$pindex = max(1, $_GPC['page']);
	$psize = 10;
	$list = pdo_fetchall('SELECT * FROM ' . tablename('goouc_fullexam_test') . ' WHERE weid=:weid AND `type`=:type AND istatus=1 ORDER BY createtime DESC LIMIT ' . (($pindex - 1) * $psize) . ',' . $psize, [':weid' => $_W['uniacid'], ':type' => 5]);
	$total = pdo_fetchcolumn('select COUNT(*) from ' . tablename('goouc_fullexam_test') . ' WHERE weid=:weid AND `type`=:type AND istatus=1 ORDER BY createtime DESC ', [':weid' => $_W['uniacid'], ':type' => 5]);
	$page = pagination($total, $pindex, $psize);
}

if ($op == 'q_audio_post') {
	$level_exam_type = unserialize(LEVEL_EXAM_TYPE);
	$knowledge_cate = [];

	if (!empty($cate)) {
		foreach ($cate as &$row) {
			$son = pdo_fetchall('SELECT id,name FROM ' . tablename('goouc_fullexam_knowledge_cate') . ' WHERE weid=:weid AND pid = :pid AND istatus=1 AND status = 1 ', [':weid' => $uniacid, ':pid' => $row['id']]);

			if (!empty($son)) {
				foreach ($son as &$val) {
					$knowledge_cate[] = $val;
				}
			}
		}
	}

	$id = intval($_GPC['id']);

	if (!empty($id)) {
		$item = pdo_fetch('SELECT * FROM ' . tablename('goouc_fullexam_test') . ' WHERE weid=:weid AND id=:id ', [':weid' => $_W['uniacid'], ':id' => $id]);
		$item['knowledge'] = unserialize($item['knowledge']);
	}

	$type_list = pdo_fetchall('select `id`,`name` from ' . tablename($this->t_test_type) . ' where ' . $this->contion, $params);

	if (checksubmit('submit')) {
		$data['title'] = trim($_GPC['title']);
		$data['question'] = $_GPC['question'];
		$data['libraryid'] = $_GPC['libraryid'];
		$data['level'] = $_GPC['level'];
		$data['qaudio'] = $_GPC['qaudio'];
		$data['knowledge'] = (empty($_GPC['knowledge']) ? '' : serialize($_GPC['knowledge']));
		$data['analysis'] = htmlspecialchars_decode($_GPC['analysis']);
		$data['aimage'] = (empty($_GPC['aimage']) ? '' : serialize($_GPC['aimage']));
		$data['analysis_audio'] = (empty($_GPC['analysis_audio']) ? '' : $_GPC['analysis_audio']);
		$data['createtime'] = time();

		if (empty($data['title'])) {
			itoast('标题必填', '', 'error');
			exit();
		}

		if (empty($data['question'])) {
			itoast('题目必填', '', 'error');
			exit();
		}

		if (empty($data['qaudio'])) {
			itoast('音频必填,一道音频对应多道题目', '', 'error');
			exit();
		}

		if (empty($data['libraryid'])) {
			itoast('未选择题库', '', 'error');
			exit();
		}

		if (empty($id)) {
			$res = pdo_insert('goouc_fullexam_test', $data);
		}
		else {
			$res = pdo_update('goouc_fullexam_test', $data, ['id' => $id]);
		}

		if ($res) {
			message('操作成功', $this->createWebUrl('itembank', ['op' => 'q_audio']), 'success');
		}
		else {
			message('操作失败', '', 'error');
		}
	}
}

if ($op == 'q_audio_delete') {
	$id = intval($_GPC['id']);
	$son = pdo_fetchall('SELECT * FROM ' . tablename('goouc_fullexam_test') . ' WHERE weid=:weid AND pid=:pid ', [':weid' => $_W['uniacid'], ':pid' => $id]);

	if (empty($son)) {
		$res = pdo_delete('goouc_fullexam_test', ['id' => $id]);

		if ($res) {
			message('操作成功', $this->createWebUrl('itembank', ['op' => 'q_audio']), 'success');
		}
		else {
			message('操作失败', $this->createWebUrl('itembank', ['op' => 'q_audio']), 'error');
		}
	}
	else {
		$res = pdo_delete('goouc_fullexam_test', ['pid' => $id]);

		if ($res) {
			$r = pdo_delete('goouc_fullexam_test', ['id' => $id]);

			if ($r) {
				message('操作成功', $this->createWebUrl('itembank', ['op' => 'q_audio']), 'success');
			}
			else {
				message('操作失败', $this->createWebUrl('itembank', ['op' => 'q_audio']), 'error');
			}
		}
		else {
			message('操作失败', $this->createWebUrl('itembank', ['op' => 'q_audio']), 'error');
		}
	}
}

if ($op == 'q_audio_select') {
	$pindex = max(1, $_GPC['page']);
	$psize = 10;
	$id = intval($_GPC['id']);
	$son = pdo_fetchall('SELECT * FROM ' . tablename('goouc_fullexam_test') . ' WHERE weid=:weid AND pid=:pid ORDER BY id ASC LIMIT ' . (($pindex - 1) * $psize) . ',' . $psize, [':weid' => $_W['uniacid'], ':pid' => $id]);
	$total = pdo_fetchcolumn('SELECT COUNT(*) FROM ' . tablename('goouc_fullexam_test') . ' WHERE weid=:weid AND pid=:pid ', [':weid' => $_W['uniacid'], ':pid' => $id]);
	$page = pagination($total, $pindex, $psize);
}

if ($op == 'q_audio_son_post') {
	$pid = $_GPC['pid'];
	$parent = pdo_fetch('SELECT * FROM ' . tablename('goouc_fullexam_test') . ' WHERE weid=:weid AND id=:id LIMIT 1', [':weid' => $_W['uniacid'], ':id' => $pid]);
	$id = $_GPC['id'];

	if (!empty($id)) {
		$item = pdo_fetch('SELECT * FROM ' . tablename('goouc_fullexam_test') . ' WHERE weid=:weid AND id=:id ', [':weid' => $_W['uniacid'], ':id' => $id]);
		$item['option'] = unserialize($item['option']);

		if ($item['a_type'] == 1) {
			foreach ($item['option'] as &$val) {
				$val = $_W['attachurl'] . $val;
			}

			unset($val);
		}
	}

	if (checksubmit('submit')) {
		$data['weid'] = $_W['uniacid'];
		$data['pid'] = $pid;
		$data['libraryid'] = $parent['libraryid'];
		$data['question'] = $_GPC['question'];
		$data['qimage'] = (empty($_GPC['qimage']) ? '' : serialize($_GPC['qimage']));
		$data['a_type'] = $_GPC['a_type'];

		foreach ($_GPC['askoptions' . $data['a_type']] as $k => $v) {
			if (empty($v)) {
				unset($_GPC['askoptions' . $data['a_type']][$k]);
			}
		}

		$data['option'] = serialize($_GPC['askoptions' . $data['a_type']]);
		$question = $_GPC['answer_1'];
		$data['rightkey'] = trim($question);
		$data['createtime'] = time();

		if (empty($data['question'])) {
			itoast('请填写问题', '', 'error');
			exit();
		}

		if (empty($data['rightkey'])) {
			itoast('请选择正确答案', '', 'error');
			exit();
		}

		if (empty($data['option'])) {
			itoast('请设置选项', '', 'error');
			exit();
		}

		if (empty($id)) {
			$res = pdo_insert('goouc_fullexam_test', $data);
		}
		else {
			$res = pdo_update('goouc_fullexam_test', $data, ['id' => $id]);
		}

		if ($res) {
			$param['son_status'] = 1;
			pdo_update('goouc_fullexam_test', $param, ['id' => $parent['id']]);
			message('操作成功', $this->createWebUrl('itembank', ['op' => 'q_audio']), 'success');
		}
		else {
			message('操作失败', '', 'error');
		}
	}
}

if ($op == 'q_audio_son_delete') {
	$id = intval($_GPC['id']);
	$res = pdo_delete('goouc_fullexam_test', ['id' => $id]);

	if ($res) {
		message('操作成功', $this->createWebUrl('itembank', ['op' => 'q_audio']), 'success');
	}
	else {
		message('操作失败', '', 'error');
	}
}

if ($op == 'see_son') {
	$qid = $_GPC['id'];
	$display = pdo_fetchcolumn('SELECT display FROM ' . tablename('goouc_fullexam_test') . ' WHERE weid=:weid AND istatus=1 AND id=:id ', [':weid' => $_W['uniacid'], ':id' => $qid]);
	$son = pdo_fetchall('SELECT id,question as title FROM ' . tablename('goouc_fullexam_test') . ' WHERE weid=:weid AND istatus=1 AND pid=:pid ORDER BY createtime ASC ', [':weid' => $_W['uniacid'], ':pid' => $qid]);

	if (!empty($son)) {
		foreach ($son as $k => $v) {
			$son[$k]['display'] = $display;
			$son[$k]['donum'] = pdo_fetchcolumn('SELECT COUNT(*) FROM ' . tablename('goouc_fullexam_user_exam_answer') . ' WHERE weid=:weid AND testid=:testid  ', [':weid' => $_W['uniacid'], 'testid' => $v['id']]);
			$son[$k]['rnum'] = pdo_fetchcolumn('SELECT COUNT(*) FROM ' . tablename('goouc_fullexam_user_exam_answer') . ' WHERE weid=:weid AND testid=:testid  AND isright=1 ', [':weid' => $_W['uniacid'], ':testid' => $v['id']]);

			if ($son[$k]['donum'] != 0) {
				$son[$k]['right_lv'] = round($son[$k]['rnum'] / $son[$k]['donum'], 2) * 100;

				if ($son[$k]['right_lv'] != 0) {
					$son[$k]['right_lv'] = $son[$k]['right_lv'] . '%';
				}
			}
			else {
				$son[$k]['right_lv'] = 0;
			}
		}
	}
}

if ($op == 'down_question') {
	global $_W;
	$list = pdo_fetchall('SELECT `id`,`type`,`title`,`question`,`qimage`,`qaudio`,`a_type`,`option`,`rightkey`,`analysis`,`qvideo` FROM ' . tablename('goouc_fullexam_test') . ' WHERE weid=:weid AND istatus=:istatus AND (`type` between :starttype AND :endtype) ORDER BY id ASC ', [':weid' => $_W['uniacid'], ':istatus' => 1, ':starttype' => 1, ':endtype' => 4]);

	foreach ($list as $key => $val) {
		if (!empty($val['qaudio'])) {
			$list[$key]['qaudio'] = $_W['attachurl'] . $val['qaudio'];
		}

		if (!empty($val['qimage'])) {
			$list[$key]['qimage'] = unserialize($val['qimage']);

			foreach ($list[$key]['qimage'] as $kk => $vv) {
				$list[$key]['qimage'][$kk] = $_W['attachurl'] . $vv;
			}
		}

		if (!empty($val['qvideo'])) {
			$config = pdo_fetch('SELECT `AccessKeyId`,`AccessKeySecret`,`RegionId` FROM ' . tablename('goouc_fullexam_setting') . ' WHERE weid=:weid ', [':weid' => $_W['uniacid']]);
			$aliyunVod = new AliyunUploadVod($config['RegionId'], $config['AccessKeyId'], $config['AccessKeySecret']);
			$video = $aliyunVod->getPlayInfo($val['qvideo']);
			$list[$key]['qvideo'] = $video->PlayInfoList->PlayInfo[1]->PlayURL;
		}

		$list[$key]['option'] = unserialize($val['option']);

		if (!empty($list[$key]['option'])) {
			foreach ($list[$key]['option'] as $kk => $vv) {
				if ($val['a_type'] != 0) {
					$vv = $_W['attachurl'] . $vv;
				}

				$list[$key]['option'][] = ['o' => $kk, 'p' => $vv];
				unset($list[$key]['option'][$kk]);
			}
		}

		if ($val['type'] == 4) {
			$val['rightkey'] = ltrim($val['rightkey'], '【');
			$val['rightkey'] = rtrim($val['rightkey'], '】');
			$list[$key]['rightarray'] = explode('】【', $val['rightkey']);
		}

		if ($val['type'] == 1) {
			$list[$key]['type'] = '单选题';
		}
		else if ($val['type'] == 2) {
			$list[$key]['type'] = '多选题';
		}
		else if ($val['type'] == 3) {
			$list[$key]['type'] = '判断题';
		}
		else if ($val['type'] == 4) {
			$list[$key]['type'] = '填空题';
		}
	}

	$name = '试题列表' . date('Ymd');
	$objPHPExcel = new PHPExcel();
	$objPHPExcel->getProperties()->setCreator('eminem')->setLastModifiedBy('eminem')->setTitle('数据EXCEL导出')->setSubject('数据EXCEL导出')->setDescription('导出数据')->setKeywords('excel')->setCategory('result file');
	$objPHPExcel->setActiveSheetIndex(0);
	$objPHPExcel->getActiveSheet()->getColumnDimension('B')->setWidth(20);
	$objPHPExcel->getActiveSheet()->getColumnDimension('N')->setWidth(20);
	$objPHPExcel->getActiveSheet()->setCellValue('A1', 'ID');
	$objPHPExcel->getActiveSheet()->setCellValue('B1', '题型');
	$objPHPExcel->getActiveSheet()->setCellValue('C1', '标题');
	$objPHPExcel->getActiveSheet()->setCellValue('D1', '题目');
	$objPHPExcel->getActiveSheet()->setCellValue('E1', '问题图片');
	$objPHPExcel->getActiveSheet()->setCellValue('F1', '问题音频');
	$objPHPExcel->getActiveSheet()->setCellValue('G1', '问题视频');
	$objPHPExcel->getActiveSheet()->setCellValue('H1', '正确答案');
	$objPHPExcel->getActiveSheet()->setCellValue('I1', '选项A');
	$objPHPExcel->getActiveSheet()->setCellValue('J1', '选项B');
	$objPHPExcel->getActiveSheet()->setCellValue('K1', '选项C');
	$objPHPExcel->getActiveSheet()->setCellValue('L1', '选项D');
	$objPHPExcel->getActiveSheet()->setCellValue('M1', '选项E');
	$objPHPExcel->getActiveSheet()->setCellValue('N1', '选项F');
	$key = 1;

	foreach ($list as $k => $v) {
		$key++;
		$objPHPExcel->getActiveSheet()->setCellValue('A' . $key, $v['id']);
		$objPHPExcel->getActiveSheet()->setCellValue('B' . $key, $v['type']);
		$objPHPExcel->getActiveSheet()->setCellValue('C' . $key, $v['title']);
		$objPHPExcel->getActiveSheet()->setCellValue('D' . $key, $v['question']);

		if (!empty($list[$k]['qimage'])) {
			$v['qimage'] = '';

			foreach ($list[$k]['qimage'] as $kk => $vv) {
				$v['qimage'] .= '[' . $_W['attachurl'] . $vv . ']';
				$objPHPExcel->getActiveSheet()->setCellValue('E' . $key, $v['qimage']);
			}
		}

		$objPHPExcel->getActiveSheet()->setCellValue('F' . $key, $v['qaudio']);
		$objPHPExcel->getActiveSheet()->setCellValue('G' . $key, $v['qvideo']);
		$objPHPExcel->getActiveSheet()->setCellValue('H' . $key, $v['rightkey']);
		if (($v['type'] == '单选题') || ($v['type'] == '多选题')) {
			$i = 0;

			foreach ($list[$k]['option'] as $kk => $vv) {
				$objPHPExcel->getActiveSheet()->setCellValue('I' . $key, $v['option'][$i]['p']);
				$objPHPExcel->getActiveSheet()->setCellValue('J' . $key, $v['option'][$i + 1]['p']);
				$objPHPExcel->getActiveSheet()->setCellValue('K' . $key, $v['option'][$i + 2]['p']);
				$objPHPExcel->getActiveSheet()->setCellValue('L' . $key, $v['option'][$i + 3]['p']);
				$objPHPExcel->getActiveSheet()->setCellValue('M' . $key, $v['option'][$i + 4]['p']);
				$objPHPExcel->getActiveSheet()->setCellValue('N' . $key, $v['option'][$i + 5]['p']);
			}
		}
	}

	$objPHPExcel->setActiveSheetIndex(0);
	header('Content-Type: application/vnd.ms-excel');
	header('Content-Disposition: attachment;filename="' . $name . '.xls"');
	header('Cache-Control: max-age=0');
	header('Content-Type: text/html; charset=utf-8');
	$objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel5');
	$objWriter->save('php://output');
	exit();
}

if ($op == 'knowledge_cate') {
	$oop = (empty($_GPC['oop']) ? 'list' : $_GPC['oop']);

	if ($oop == 'list') {
		$id = intval($_GPC['id']);
		$pid = intval($_GPC['pid']);
		$pname = pdo_getcolumn('goouc_fullexam_knowledge_cate', ['id' => $pid], 'name');
		$son = 0;
		$fpid = 0;
		$fid = pdo_getcolumn('goouc_fullexam_knowledge_cate', ['id' => $id], 'pid');

		if (!empty($fid)) {
			$fid = pdo_getcolumn('goouc_fullexam_knowledge_cate', ['id' => $fid], 'pid');

			if ($fid === '0') {
				$son = 1;
			}
		}
		else if ($fid === '0') {
			$fpid = 1;
		}

		$where = ' FROM ' . tablename('goouc_fullexam_knowledge_cate') . '  WHERE `weid`=:weid AND pid = :pid AND istatus = 1 ';
		$params = [];
		$params[':weid'] = $_W['uniacid'];
		$params[':pid'] = $id;
		$sql = 'SELECT COUNT(id) ' . $where;
		$total = pdo_fetchcolumn($sql, $params);

		if (0 < $total) {
			$pindex = max(1, intval($_GPC['page']));
			$psize = 15;
			$sql = 'SELECT id,name,status,pid,price,type ' . $where . ' ORDER BY `id` DESC LIMIT ' . (($pindex - 1) * $psize) . ',' . $psize;
			$list = pdo_fetchall($sql, $params);
			$pager = pagination($total, $pindex, $psize);
		}
	}
	else if ($oop == 'edit') {
		$id = intval($_GPC['id']);
		$pid = intval($_GPC['pid']);
		$sql = 'SELECT id,name,status,pid,price,type FROM ' . tablename('goouc_fullexam_knowledge_cate') . ' WHERE `weid`=:weid AND id = :id AND istatus = 1 ';
		$params = [];
		$params[':weid'] = $_W['uniacid'];
		$params[':id'] = $id;
		$item = pdo_fetch($sql, $params);
		$fid = 0;

		if (!empty($item['pid'])) {
			$fpid = pdo_getcolumn('goouc_fullexam_knowledge_cate', ['id' => $item['pid']], 'pid');

			if ($fpid === '0') {
				$fid = 1;
			}
		}
		else {
			$fpid = pdo_getcolumn('goouc_fullexam_knowledge_cate', ['id' => $pid], 'pid');

			if ($fpid === '0') {
				$fid = 1;
			}
		}

		$pname = pdo_getcolumn('goouc_fullexam_knowledge_cate', ['id' => $pid], 'name');

		if (checksubmit('submit')) {
			if (!trim($_GPC['name'])) {
				message('抱歉，请输入名称！');
			}

			$data = ['name' => trim($_GPC['name']), 'price' => trim($_GPC['price']), 'status' => intval($_GPC['status']), 'type' => intval($_GPC['type'])];

			if (!empty($id)) {
				pdo_update('goouc_fullexam_knowledge_cate', $data, ['id' => $id]);
			}
			else {
				$data['weid'] = $_W['uniacid'];
				$data['pid'] = $pid;
				$data['create_time'] = TIMESTAMP;
				pdo_insert('goouc_fullexam_knowledge_cate', $data);
				$id = pdo_insertid();
			}

			itoast('操作成功！', $this->createWebUrl('itembank', ['op' => 'knowledge_cate', 'oop' => 'list', 'id' => $pid]), 'success');
		}
	}
	else if ($oop == 'status') {
		$id = intval($_GPC['id']);
		$status = intval($_GPC['status']);
		pdo_update('goouc_fullexam_knowledge_cate', ['status' => $status], ['id' => $id]);
		itoast('操作成功！', referer(), 'success');
	}
	else if ($oop == 'delete') {
		$id = intval($_GPC['id']);
		$have = pdo_getcolumn('goouc_fullexam_knowledge_cate', ['pid' => $id, 'istatus' => 1], 'count(*)');

		if (!empty($have)) {
			itoast('该分类下存在子类，不能直接删除', '', 'error');
		}

		pdo_update('goouc_fullexam_knowledge_cate', ['istatus' => 0, 'status' => 2], ['weid' => $uniacid, 'id' => $id]);
		message('操作成功！', referer(), 'success');
	}
	else if ($oop == 'knowledge_list') {
		$cate = intval($_GPC['cate']);
		$where = ' FROM ' . tablename('goouc_fullexam_knowledge') . '  WHERE `weid`=:weid AND three = :three AND istatus = 1 ';
		$params = [];
		$params[':weid'] = $_W['uniacid'];
		$params[':three'] = $cate;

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
			$sql = 'SELECT id,title,status ' . $where . ' ORDER BY `id` DESC LIMIT ' . (($pindex - 1) * $psize) . ',' . $psize;
			$list = pdo_fetchall($sql, $params);
			$pager = pagination($total, $pindex, $psize);
		}
	}
	else if ($oop == 'kedit') {
		$id = intval($_GPC['id']);
		$cate = intval($_GPC['cate']);
		$one = 0;
		$two = 0;
		$three = $cate;
		$two = pdo_getcolumn('goouc_fullexam_knowledge_cate', ['id' => $three], 'pid');

		if (!empty($two)) {
			$one = pdo_getcolumn('goouc_fullexam_knowledge_cate', ['id' => $two], 'pid');
		}
		if (empty($one) || empty($two) || empty($three)) {
			message('选择分类有误');
		}

		$sql = 'SELECT id,title,status,content FROM ' . tablename('goouc_fullexam_knowledge') . ' WHERE `weid`=:weid AND id = :id AND istatus = 1 ';
		$params = [];
		$params[':weid'] = $_W['uniacid'];
		$params[':id'] = $id;
		$item = pdo_fetch($sql, $params);

		if (checksubmit('submit')) {
			if (!trim($_GPC['title'])) {
				message('抱歉，请输入标题！');
			}

			$data = ['title' => trim($_GPC['title']), 'content' => $_GPC['content'], 'status' => intval($_GPC['status'])];

			if (!empty($id)) {
				pdo_update('goouc_fullexam_knowledge', $data, ['id' => $id]);
			}
			else {
				$data['weid'] = $_W['uniacid'];
				$data['one'] = $one;
				$data['two'] = $two;
				$data['three'] = $three;
				$data['createtime'] = TIMESTAMP;
				pdo_insert('goouc_fullexam_knowledge', $data);
				$id = pdo_insertid();
			}

			itoast('操作成功！', $this->createWebUrl('itembank', ['op' => 'knowledge_cate', 'oop' => 'knowledge_list', 'cate' => $cate]), 'success');
		}
	}
	else if ($oop == 'kstatus') {
		$id = intval($_GPC['id']);
		$status = intval($_GPC['status']);
		pdo_update('goouc_fullexam_knowledge', ['status' => $status], ['id' => $id]);
		itoast('操作成功！', referer(), 'success');
	}
	else if ($oop == 'kdelete') {
		$id = intval($_GPC['id']);
		pdo_update('goouc_fullexam_knowledge', ['istatus' => 0, 'status' => 2], ['weid' => $uniacid, 'id' => $id]);
		message('操作成功！', referer(), 'success');
	}
}

if ($op == 'up_display') {
	$question_id = intval($_GPC['question_id']);
	$display = intval($_GPC['display']);

	if ($display == 1) {
		$display = 2;
	}
	else {
		$display = 1;
	}

	$res = pdo_update('goouc_fullexam_test', ['display' => $display], ['weid' => $_W['uniacid'], 'id' => $question_id]);

	if ($res) {
		if ($display == 2) {
			$paper_have = pdo_fetchall('SELECT id,paperid FROM ' . tablename('goouc_fullexam_paper_test') . ' WHERE weid=:weid AND istatus=1 AND testid=:testid ', [':weid' => $_W['uniacid'], ':testid' => $question_id]);

			if ($paper_have) {
				foreach ($paper_have as $k => $v) {
					pdo_update('goouc_fullexam_paper', ['status' => 2], ['weid' => $_W['uniacid'], 'id' => $v['paperid']]);
				}
			}
		}
		else if ($display == 1) {
			$paper_have = pdo_fetchall('SELECT id,paperid FROM ' . tablename('goouc_fullexam_paper_test') . ' WHERE weid=:weid AND istatus=1 AND testid=:testid ', [':weid' => $_W['uniacid'], ':testid' => $question_id]);

			if ($paper_have) {
				foreach ($paper_have as $k => $v) {
					pdo_update('goouc_fullexam_paper', ['status' => 1], ['weid' => $_W['uniacid'], 'id' => $v['paperid']]);
				}
			}
		}

		itoast('操作成功', '', 'success');
	}
	else {
		itoast('操作失败', '', 'error');
	}
}

if ($op == 'up_status') {
	$arrayid = $_GPC['arrayid'];
	$status = intval($_GPC['status']);

	foreach ($arrayid as $v) {
		pdo_update($this->t_test, ['display' => $status], ['weid' => $uniacid, 'id' => $v]);
	}

	$message = ['code' => 200, 'mess' => '操作成功'];
	echo json_encode($message);
	exit();
}

include $this->template('itembank');

?>