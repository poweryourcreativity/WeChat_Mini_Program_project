<?php


global $_W;
global $_GPC;
$uniacid = $_W['uniacid'];
$op = (empty($_GPC['op']) ? 'list' : $_GPC['op']);
$params[':weid'] = $uniacid;
$test_type = unserialize(TEST_TYPE);

if ($op == 'list') {
	$contion = '';
	$pindex = max(1, $_GPC['page']);
	$psize = 10;
	$list = pdo_fetchall('select * from ' . tablename($this->t_paper) . ' where ' . $this->contion . $contion . ' order by `displayorder` DESC  LIMIT ' . (($pindex - 1) * $psize) . ',' . $psize, $params);

	foreach ($list as $k => $v) {
		$res = cache_load('paperid_' . $v['id']);

		if (empty($res)) {
			$list[$k]['cache'] = 2;
		}
		else {
			$list[$k]['cache'] = 1;
		}

		$list[$k]['lists'][] = pdo_fetchall('SELECT franction FROM ' . tablename('goouc_fullexam_user_doexam') . ' WHERE weid=:weid AND examid=:examid ', [':weid' => $_W['uniacid'], ':examid' => $v['id']]);

		if (!empty($list[$k]['lists'])) {
			$list[$k]['full_num'] = 0;
			$list[$k]['pass_num'] = 0;

			foreach ($list[$k]['lists'] as $key => $val) {
				foreach ($val as $kk => $vv) {
					if ($vv['franction'] == $v['total_franction']) {
						$list[$k]['full_num'] += 1;
					}

					if (($v['total_franction'] * 0.6) <= $vv['franction']) {
						$list[$k]['pass_num'] += 1;
					}
				}
			}

			if ($list[$k]['dnum'] != 0) {
				$list[$k]['full_lv'] = round($list[$k]['full_num'] / $list[$k]['dnum'], 2) * 100;
				$list[$k]['pass_lv'] = round($list[$k]['pass_num'] / $list[$k]['dnum'], 2) * 100;

				if ($list[$k]['full_lv'] != 0) {
					$list[$k]['full_lv'] = $list[$k]['full_lv'] . '%';
				}

				if ($list[$k]['pass_lv'] != 0) {
					$list[$k]['pass_lv'] = $list[$k]['pass_lv'] . '%';
				}
			}
			else {
				$list[$k]['full_lv'] = 0;
				$list[$k]['pass_lv'] = 0;
			}
		}

		$total_score = pdo_fetch('select sum(franction) as total_score from ' . tablename('goouc_fullexam_user_doexam') . ' WHERE weid=:weid AND examid=:examid  AND istatus=1 ', [':weid' => $_W['uniacid'], ':examid' => $v['id']]);
		$total_do_num = pdo_fetchcolumn('SELECT COUNT(*) FROM ' . tablename('goouc_fullexam_user_doexam') . ' WHERE weid=:weid AND examid=:examid AND istatus=1 ', [':weid' => $_W['uniacid'], ':examid' => $v['id']]);

		if ($total_do_num != 0) {
			$list[$k]['average'] = round($total_score['total_score'] / $total_do_num, 2);
		}
		else {
			$list[$k]['average'] = 0;
		}

		$list[$k]['max_height'] = pdo_fetchcolumn('SELECT franction FROM ' . tablename('goouc_fullexam_user_doexam') . ' WHERE weid=:weid AND examid=:examid AND istatus=1 ORDER BY franction DESC LIMIT 1', [':weid' => $_W['uniacid'], ':examid' => $v['id']]);
		$list[$k]['min_height'] = pdo_fetchcolumn('SELECT franction FROM ' . tablename('goouc_fullexam_user_doexam') . ' WHERE weid=:weid AND examid=:examid AND istatus=1 ORDER BY franction ASC LIMIT 1', [':weid' => $_W['uniacid'], ':examid' => $v['id']]);

		if (!$list[$k]['max_height']) {
			$list[$k]['max_height'] = 0;
		}

		if (!$list[$k]['min_height']) {
			$list[$k]['min_height'] = 0;
		}
	}

	$total = pdo_fetchcolumn('select COUNT(*) from ' . tablename($this->t_paper) . ' where ' . $this->contion . $contion, $params);
	$page = pagination($total, $pindex, $psize);
}

if ($op == 'post') {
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

	$js_arr = json_encode($test_type);
	$paperid = $_GPC['id'];
	$item = pdo_get($this->t_paper, ['weid' => $uniacid, 'id' => $paperid]);
	$item['franction'] = unserialize($item['franction']);

	if (checksubmit('token')) {
		$data['weid'] = $uniacid;
		$data['title'] = $_GPC['title'];
		$data['total_franction'] = $_GPC['total_franction'];
		$data['status'] = 2;
		$data['istatus'] = 1;
		$data['createtime'] = time();
		$arr_str = [];

		foreach ($test_type as $k => $v) {
			$arr_str[$k] = ['num_' . $k => $_GPC['num_' . $k], 'franction_' . $k => $_GPC['franction_' . $k]];
		}

		$data['franction'] = serialize($arr_str);

		if (empty($item['id'])) {
			$res = pdo_insert($this->t_paper, $data);
			$paperid = pdo_insertid();
		}
		else {
			$res = pdo_update($this->t_paper, $data, ['id' => $item['id']]);
			cache_delete('paperid_' . $paperid);
			cache_delete('examid_' . $paperid);
			$paperid = $item['id'];
		}

		if ($res) {
			message('创建成功，请添加试题', $this->createWebUrl('paper', ['op' => 'addtest', 'paperid' => $paperid]), 'success');
		}
		else {
			message('创建失敗', $this->createWebUrl('paper', ['op' => 'post']), 'error');
		}
	}
}

if ($op == 'addtest') {
	$paperid = $_GPC['paperid'];
	$paperinfo = pdo_get($this->t_paper, ['weid' => $uniacid, 'id' => $paperid]);

	if (empty($paperinfo)) {
		message('试卷不存在', $this->createWebUrl('paper', ['op' => 'list']), 'error');
	}

	$test_library = pdo_fetchall('select * from ' . tablename($this->t_test_type) . ' where ' . $this->contion, $params);

	foreach ($test_type as $k => $v) {
		$contions = ' AND type = :type ';
		$paramss[':weid'] = $uniacid;
		$paramss[':type'] = $k;
		$arr_types[$k] = [];
		$arr_types[$k]['name'] = $v;
		$arr_types[$k]['num'] = unserialize($paperinfo['franction'])[$k]['num_' . $k];
		$arr_types[$k]['hasnum'] = pdo_fetchcolumn('select COUNT(pt.id) from ' . tablename($this->t_paper_test) . ' pt   where pt.weid = :weid and pt.istatus = 1 and pt.test_type = :test_type AND paperid = :paperid ', [':weid' => $uniacid, ':test_type' => $k, ':paperid' => $paperid]);
	}

	$old_list = pdo_fetchall('select `testid` from ' . tablename($this->t_paper_test) . ' where ' . $this->contion . ' AND paperid = ' . $paperid, $params);
	$new_arr = [];

	foreach ($old_list as $k => $v) {
		$new_arr[] = $v['testid'];
	}

	$str_in = implode(',', $new_arr);
	$contion = '';
	$contion .= ' AND display = :display ';
	$params[':display'] = 1;

	if (!empty($_GPC['type'])) {
		$contion .= ' AND type = :type';
		$params[':type'] = $_GPC['type'];
	}

	if (!empty($_GPC['test_libraryid'])) {
		$contion .= ' AND libraryid = :libraryid';
		$params[':libraryid'] = $_GPC['test_libraryid'];
	}

	if (empty($_GPC['status'])) {
		if ($str_in != '') {
			$contion .= ' AND id not in (' . $str_in . ') ';
		}
		else {
			$contion .= '';
		}
	}
	else if ($_GPC['status'] == 1) {
		if ($str_in == '') {
			$contion .= ' AND id in (0) ';
		}
		else {
			$contion .= ' AND id in (' . $str_in . ') ';
		}
	}

	$pindex = max(1, $_GPC['page']);
	$psize = $this->psize;
	$list = pdo_fetchall('select * from ' . tablename($this->t_test) . ' where ' . $this->contion . $contion . ' AND `type`!=0 order by `createtime` DESC  LIMIT ' . (($pindex - 1) * $psize) . ',' . $psize, $params);

	if (!empty($list)) {
		foreach ($list as $k => $v) {
			if ($v['type'] == 5) {
				if ($v['son_status'] != 1) {
					unset($list[$k]);
				}
			}
		}
	}

	$total = pdo_fetchcolumn('select COUNT(*) from ' . tablename($this->t_test) . ' where ' . $this->contion . $contion, $params);
	$page = pagination($total, $pindex, $psize);
}

if ($op == 'doaddtest') {
	if ($_W['isajax']) {
		$status = $_GPC['status'];
		$arr_testid = $_GPC['arrayid'];

		if ($status == 1) {
			$data['weid'] = $uniacid;
			$data['createtime'] = time();
			$data['paperid'] = $_GPC['paperid'];
			$paperinfo = pdo_fetch('SELECT * FROM ' . tablename('goouc_fullexam_paper') . ' WHERE id=:id AND weid=:weid ', [':id' => $data['paperid'], ':weid' => $uniacid]);

			foreach ($test_type as $k => $v) {
				$arr_types[$k] = [];
				$arr_types[$k]['name'] = $v;
				$arr_types[$k]['num'] = unserialize($paperinfo['franction'])[$k]['num_' . $k];
				$arr_types[$k]['hasnum'] = pdo_fetchcolumn('select COUNT(pt.id) from ' . tablename($this->t_paper_test) . ' pt where pt.weid = :weid and pt.istatus = 1 and pt.test_type = :test_type AND paperid = :paperid ', [':weid' => $uniacid, ':test_type' => $k, ':paperid' => $data['paperid']]);
			}

			foreach ($arr_testid as $k => $v) {
				$data['test_type'] = pdo_getcolumn($this->t_test, ['id' => $v], 'type');
				$type = pdo_fetchcolumn('SELECT type FROM ' . tablename('goouc_fullexam_test') . ' WHERE weid=:weid AND id=:id', [':weid' => $uniacid, ':id' => $v]);
				$data['testid'] = $v;
				pdo_insert($this->t_paper_test, $data);
			}

			$message = ['code' => 200, 'mess' => '试题添加成功'];
			echo json_encode($message);
			exit();
		}
		else if ($status == 2) {
			foreach ($arr_testid as $k => $v) {
				pdo_delete($this->t_paper_test, ['weid' => $uniacid, 'paperid' => $_GPC['paperid'], 'testid' => $v]);
			}

			$message = ['code' => 200, 'mess' => '试题移出成功'];
			echo json_encode($message);
			exit();
		}
	}
}

if ($op == 'move') {
	if ($_W['isajax']) {
		$paperid = $_GPC['paperid'];
		$paperinfo = pdo_get($this->t_paper, ['weid' => $uniacid, 'id' => $paperid], ['title']);

		if (empty($paperinfo)) {
			message('试卷不存在', $this->createWebUrl('paper', ['op' => 'list']), 'error');
		}

		$status = $_GPC['status'];
		$testid = $_GPC['testid'];

		if ($status == 1) {
			try {
				$has = pdo_get($this->t_paper_test, ['weid' => $uniacid, 'paperid' => $paperid, 'testid' => $testid]);

				if ($has) {
					$data['istatus'] = 1;
					pdo_update($this->t_paper_test, $data, ['id' => $has['id']]);
				}
				else {
					$data['weid'] = $uniacid;
					$data['createtime'] = time();
					$data['paperid'] = $paperid;
					$data['testid'] = $testid;
					$data['test_type'] = pdo_getcolumn($this->t_test, ['id' => $testid], 'type');
					pdo_insert($this->t_paper_test, $data);
				}

				$message = ['code' => 200, 'mess' => '试题添加成功'];
			}
			catch (Exception $e) {
				$message = ['code' => 400, 'mess' => $e->getMessage()];
			}
		}
		else if ($status == 2) {
			try {
				pdo_delete($this->t_paper_test, ['weid' => $uniacid, 'paperid' => $paperid, 'testid' => $testid]);
				$message = ['code' => 200, 'mess' => '试题移出成功'];
			}
			catch (Exception $e) {
				$message = ['code' => 400, 'mess' => $e->getMessage()];
			}
		}

		echo json_encode($message);
		exit();
	}
}

if ($op == 'surepaper') {
	if ($_W['isajax']) {
		$paperid = $_GPC['paperid'];
		$paperinfo = pdo_get($this->t_paper, ['weid' => $uniacid, 'id' => $paperid]);

		if (empty($paperinfo)) {
			message('试卷不存在', $this->createWebUrl('paper', ['op' => 'list']), 'error');
		}

		$str = '';
		$num = 0;

		foreach (unserialize($paperinfo['franction']) as $k => $v) {
			$has_test_num = pdo_fetchcolumn('select COUNT(*) from ' . tablename($this->t_paper_test) . ' pt join ' . tablename($this->t_test) . ' t on pt.testid = t.id where pt.weid = :weid AND pt.istatus = 1 AND t.type = :type AND pt.paperid = :paperid', [':weid' => $uniacid, ':type' => $k, ':paperid' => $paperid]);

			if (intval($v['num_' . $k]) == $has_test_num) {
				$str .= '';
			}
			else if (intval($v['num_' . $k]) < $has_test_num) {
				$num++;
				$str .= '<span style="color:red">' . $test_type[$k] . '</span>试题超出试卷设置！<br>';
			}
			else if ($has_test_num < intval($v['num_' . $k])) {
				$num++;
				$str .= '<span style="color:red">' . $test_type[$k] . '</span>试题未达到试卷设置！<br>';
			}
		}

		if ($num == 0) {
			$data['status'] = 1;
			$res = pdo_update($this->t_paper, $data, ['id' => $paperid]);

			if ($res) {
				$message = ['code' => 200, 'mess' => '试卷已确认'];
			}
			else {
				$message = ['code' => 400, 'mess' => '系统错误，请稍后重试'];
			}
		}
		else {
			$message = ['code' => 400, 'mess' => $str];
		}

		echo json_encode($message);
		exit();
	}
}

if ($op == 'delete') {
	$id = intval($_GPC['id']);

	if (empty($id)) {
		itoast('执行失败', '', 'error');
	}
	else {
		$data['istatus'] = 0;
		$res = pdo_update($this->t_paper, $data, ['weid' => $uniacid, 'id' => $id]);

		if ($res) {
			pdo_update($this->t_paper_test, $data, ['paperid' => $id, 'weid' => $uniacid]);
			message('操作成功', $this->createWebUrl('paper'), 'success');
		}
		else {
			message('操作失敗', $this->createWebUrl('paper'), 'error');
		}
	}
}

if ($op == 'cach') {
	if ($_W['isajax']) {
		$paperid = $_GPC['paperid'];
		$itembank = pdo_fetchall('select t.id as tid,t.question,t.option,t.analysis,t.rightkey,t.a_type,t.qimage,t.aimage,t.type,qaudio from ' . tablename($this->t_paper_test) . ' pt JOIN ' . tablename($this->t_test) . ' t ON pt.testid = t.id where pt.weid = :weid and pt.istatus = 1 and t.istatus = 1 and pt.paperid = :paperid order by t.type ASC,tid ASC ', [':weid' => $_W['uniacid'], ':paperid' => $paperid]);

		foreach ($itembank as $k => $v) {
			if (!empty($v['qaudio'])) {
				$itembank[$k]['qaudio'] = $_W['attachurl'] . $v['qaudio'];
			}

			if (!empty($v['qimage'])) {
				$itembank[$k]['qimage'] = unserialize($v['qimage']);

				foreach ($itembank[$k]['qimage'] as $kk => $vv) {
					$itembank[$k]['qimage'][$kk] = $_W['attachurl'] . $vv;
				}
			}

			if (!empty($v['aimage'])) {
				$itembank[$k]['aimage'] = unserialize($v['aimage']);

				foreach ($itembank[$k]['aimage'] as $kk => $vv) {
					$itembank[$k]['aimage'][$kk] = $_W['attachurl'] . $vv;
				}
			}

			$itembank[$k]['option'] = unserialize($v['option']);

			if (!empty($itembank[$k]['option'])) {
				foreach ($itembank[$k]['option'] as $kk => $vv) {
					if ($v['a_type'] != 0) {
						$vv = $_W['attachurl'] . $vv;
					}

					$itembank[$k]['option'][] = ['o' => $kk, 'p' => $vv];
					unset($itembank[$k]['option'][$kk]);
				}
			}

			if ($v['type'] == 4) {
				$v['rightkey'] = ltrim($v['rightkey'], '【');
				$v['rightkey'] = rtrim($v['rightkey'], '】');
				$itembank[$k]['rightarray'] = explode('】【', $v['rightkey']);
			}
		}

		$res = cache_load('paperid_' . $paperid);

		if ($res) {
			cache_delete('paperid_' . $paperid);
			cache_delete('examid_' . $paperid);
		}

		cache_write('paperid_' . $paperid, $itembank);
		cache_write('examid_' . $paperid, $itembank);
		$message = ['code' => 200, 'mess' => '更新缓存成功'];
		echo json_encode($message);
		exit();
	}
}

if ($op == 'delcache') {
	$paperid = $_GPC['paperid'];
	$res = cache_delete('examid_' . $paperid);
	$res = cache_delete('paperid_' . $paperid);

	if ($res) {
		message('清除成功', $this->createWebUrl('paper', ['op' => 'list']), 'success');
	}
	else {
		message('清除失败', $this->createWebUrl('paper', ['op' => 'list']), 'error');
	}
}

if ($op == 'see_question') {
	$paperid = $_GPC['id'];

	if (empty($paperid)) {
		itoast('参数错误', '', 'error');
		exit();
	}

	$pindex = max(1, $_GPC['page']);
	$psize = 15;
	$q_list = pdo_fetchall('SELECT p.testid,p.test_type,t.title,t.knowledge,t.display,t.rightkey,t.option FROM ' . tablename('goouc_fullexam_paper_test') . ' p LEFT JOIN ' . tablename('goouc_fullexam_test') . ' t ON p.testid=t.id WHERE p.weid=:weid AND p.istatus=1 AND p.paperid=:paperid ORDER BY p.createtime ASC LIMIT ' . (($pindex - 1) * $psize) . ',' . $psize, [':weid' => $_W['uniacid'], ':paperid' => $paperid]);

	foreach ($q_list as $key => $val) {
		$preg = '/:"[\\s\\S]*?";/i';
		preg_match_all($preg, $val['knowledge'], $res);
		$q_list[$key]['knowledge'] = ltrim($res[0][0], ':"');
		$q_list[$key]['knowledge'] = rtrim($q_list[$key]['knowledge'], '";');
		$q_list[$key]['knowledge'] = explode(',', $q_list[$key]['knowledge']);

		if (!empty($q_list[$key]['knowledge'])) {
			foreach ($q_list[$key]['knowledge'] as $kk => $vv) {
				$q_list[$key]['knowledge_name'] = pdo_fetchcolumn('SELECT `name` FROM ' . tablename('goouc_fullexam_knowledge_cate') . ' WHERE weid=:weid AND istatus=1 AND id=:id ', [':weid' => $_W['uniacid'], ':id' => $vv]);
			}
		}

		$q_list[$key]['option'] = unserialize($val['option']);

		if ($val['test_type'] == 1) {
			$q_list[$key]['rightkey'] = $q_list[$key]['option'][$val['rightkey']];
		}
		else if ($val['test_type'] == 2) {
		}
		else if ($val['test_type'] == 3) {
			if ($q_list[$key]['rightkey'] == 'A') {
				$q_list[$key]['rightkey'] = '正确';
			}
			else {
				$q_list[$key]['rightkey'] = '错误';
			}
		}
		else if ($val['test_type'] == 4) {
		}

		if ($val['test_type'] != 5) {
			$q_list[$key]['donum'] = pdo_fetchcolumn('SELECT COUNT(*) FROM ' . tablename('goouc_fullexam_user_exam_answer') . ' WHERE weid=:weid AND examid=:examid AND testid=:testid AND `type`=1 ', [':weid' => $_W['uniacid'], ':examid' => $paperid, 'testid' => $val['testid']]);
			$q_list[$key]['rnum'] = pdo_fetchcolumn('SELECT COUNT(*) FROM ' . tablename('goouc_fullexam_user_exam_answer') . ' WHERE weid=:weid AND examid=:examid AND testid=:testid AND `type`=1 AND isright=1 ', [':weid' => $_W['uniacid'], ':examid' => $paperid, ':testid' => $val['testid']]);

			if ($q_list[$key]['donum'] != 0) {
				$q_list[$key]['right_lv'] = round($q_list[$key]['rnum'] / $q_list[$key]['donum'], 2) * 100;

				if ($q_list[$key]['right_lv'] != 0) {
					$q_list[$key]['right_lv'] = $q_list[$key]['right_lv'] . '%';
				}
			}
			else {
				$q_list[$key]['right_lv'] = 0;
			}

			$total = pdo_fetchcolumn('SELECT COUNT(*) FROM ' . tablename('goouc_fullexam_paper_test') . ' WHERE weid=:weid AND paperid=:paperid AND istatus=1 ', [':weid' => $_W['uniacid'], ':paperid' => $paperid]);
		}
	}

	$page = pagination($total, $pindex, $psize);
}

if ($op == 'see_son') {
	$paperid = $_GPC['paperid'];
	$qid = $_GPC['qid'];
	$son = pdo_fetchall('SELECT id,question as title FROM ' . tablename('goouc_fullexam_test') . ' WHERE weid=:weid AND istatus=1 AND pid=:pid ORDER BY createtime ASC ', [':weid' => $_W['uniacid'], ':pid' => $qid]);

	if (!empty($son)) {
		foreach ($son as $k => $v) {
			$son[$k]['donum'] = pdo_fetchcolumn('SELECT COUNT(*) FROM ' . tablename('goouc_fullexam_user_exam_answer') . ' WHERE weid=:weid AND examid=:examid AND testid=:testid AND `type`=1 ', [':weid' => $_W['uniacid'], ':examid' => $paperid, 'testid' => $v['id']]);
			$son[$k]['rnum'] = pdo_fetchcolumn('SELECT COUNT(*) FROM ' . tablename('goouc_fullexam_user_exam_answer') . ' WHERE weid=:weid AND examid=:examid AND testid=:testid AND `type`=1 AND isright=1 ', [':weid' => $_W['uniacid'], ':examid' => $paperid, ':testid' => $v['id']]);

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

if ($op == 'info') {
	$paperid = intval($_GPC['paperid']);

	if (empty($paperid)) {
		itoast('参数错误', '', 'error');
		exit();
	}

	$paper = pdo_fetch('SELECT id,title,franction FROM ' . tablename('goouc_fullexam_paper') . ' WHERE weid=:weid AND istatus=:istatus AND status=:status ', [':weid' => $_W['uniacid'], ':istatus' => 1, ':status' => 1]);

	if (empty($paper)) {
		itoast('试卷错误', '', 'error');
		exit();
	}

	$question_list = pdo_fetchall('SELECT pt.testid,pt.test_type,t.knowledge FROM ' . tablename('goouc_fullexam_paper_test') . ' pt JOIN ' . tablename('goouc_fullexam_test') . ' t ON pt.testid=t.id WHERE pt.weid=:weid AND pt.paperid=:paperid AND pt.istatus=1 ORDER BY pt.id ASC ', [':weid' => $_W['uniacid'], ':paperid' => $paperid]);

	foreach ($question_list as $key => $val) {
		$question_list[$key]['knowledge'] = unserialize($val['knowledge']);

		foreach ($question_list[$key]['knowledge'] as $k => $v) {
			$question_list['knowledge_name'][] = pdo_fetchcolumn('SELECT `name` FROM ' . tablename('goouc_fullexam_knowledge_cate') . ' WHERE weid=:weid AND pid!=0 AND istatus=1 AND id=:id  LIMIT 1 ', [':weid' => $_W['uniacid'], ':id' => $v]);
		}

		$question_list[$key]['donum'] = pdo_fetchcolumn('SELECT COUNT(*) FROM ' . tablename('goouc_fullexam_user_exam_answer') . ' WHERE weid=:weid AND examid=:examid AND testid=:testid ', [':weid' => $_W['uniacid'], ':examid' => $paperid, ':testid' => $val['testid']]);
		$question_list[$key]['rnum'] = pdo_fetchcolumn('SELECT COUNT(*) FROM ' . tablename('goouc_fullexam_user_exam_answer') . ' WHERE weid=:weid AND examid=:examid AND testid=:testid AND isright=1 ', [':weid' => $_W['uniacid'], ':examid' => $paperid, ':testid' => $val['testid']]);
	}

	$knowledge_name = [];

	foreach ($question_list['knowledge_name'] as $k => $v) {
		if (!in_array($v, $knowledge_name)) {
			$knowledge_name[$k] = $v;
		}
	}
}

if ($op == 'changeorder') {
	$num = intval($_GPC['num']);
	$paperid = intval($_GPC['paperid']);
	$res = pdo_update('goouc_fullexam_paper', ['displayorder' => $num], ['id' => $paperid, 'weid' => $_W['uniacid']]);

	if ($res) {
		itoast('顺序修改成功', referer(), 'success');
	}
	else {
		itoast('顺序修改失败', referer(), 'error');
	}
}

include $this->template('paper');

?>