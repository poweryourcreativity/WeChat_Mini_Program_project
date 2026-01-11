<?php


global $_GPC;
global $_W;
$params[':weid'] = $_W['uniacid'];
$contion = '';
$op = (empty($_GPC['op']) ? 'list' : $_GPC['op']);

if ($op == 'list') {
	if (!empty($_GPC['status'])) {
		$contion .= ' and status = :status';
		$params[':status'] = $_GPC['status'];
	}

	if (!!trim($_GPC['keywords'])) {
		$contion .= ' and ( nickname LIKE "%' . trim($_GPC['keywords']) . '%" OR phone LIKE "%' . trim($_GPC['keywords']) . '%")';
	}

	$pindex = max(1, $_GPC['page']);
	$psize = 10;
	$list = pdo_fetchall('select * from ' . tablename($this->t_user) . ' where ' . $this->contion . $contion . ' order by createtime DESC LIMIT ' . (($pindex - 1) * $psize) . ',' . $psize, $params);
	$score_arr = [];

	foreach ($list as $k => $v) {
		$score_arr = pdo_fetchall('SELECT ud.examid,ud.franction,p.total_franction FROM ' . tablename('goouc_fullexam_user_doexam') . ' ud LEFT JOIN ' . tablename('goouc_fullexam_paper') . ' p ON ud.examid=p.id WHERE ud.weid=:weid AND ud.uid=:uid AND ud.istatus=1 AND p.istatus=1 ', [':weid' => $_W['uniacid'], ':uid' => $v['id']]);
		$other_exam = pdo_fetchall('SELECT franction FROM ' . tablename('goouc_fullexam_user_doother_exam') . ' WHERE weid=:weid AND uid=:uid ', [':weid' => $_W['uniacid'], ':uid' => $v['id']]);
		$list[$k]['pass_num'] = 0;

		if (!empty($score_arr)) {
			foreach ($score_arr as $kk => $vv) {
				if (($score_arr[$kk]['total_franction'] * 0.6) <= $score_arr[$kk]['franction']) {
					$list[$k]['pass_num'] += 1;
				}
			}
		}

		if (!empty($other_exam)) {
			$setting = pdo_fetch('SELECT franction,paper_time FROM ' . tablename('goouc_fullexam_setting') . ' WHERE weid=:weid ', [':weid' => $_W['uniacid']]);
			$setting['franction'] = unserialize($setting['franction']);
			$total_score = 0;
			$total_qnum = 0;

			foreach ($setting['franction'] as $kkk => $vvv) {
				$data['type_num_' . $kkk] = $vvv['num_' . $kkk];
				$data['type_score_' . $kkk] = $vvv['num_' . $kkk] * $vvv['franction_' . $kkk];
				$total_score += $data['type_score_' . $kkk];
				$total_qnum += $data['type_num_' . $kkk];
			}

			foreach ($other_exam as $kkkk => $vvvv) {
				if (($total_score * 0.6) <= $vvvv['franction']) {
					$list[$k]['pass_num'] += 1;
				}
			}
		}

		$exam_score = pdo_fetchcolumn('SELECT SUM(franction) as total FROM ' . tablename('goouc_fullexam_user_doexam') . ' WHERE weid=:weid AND istatus=1 AND uid=:uid ', [':weid' => $_W['uniacid'], ':uid' => $v['id']]);
		$other_score = pdo_fetchcolumn('SELECT sum(franction) FROM ' . tablename('goouc_fullexam_user_doother_exam') . ' WHERE weid=:weid AND uid=:uid ', [':weid' => $_W['uniacid'], ':uid' => $v['id']]);
		$total_score = $exam_score + $other_score;
		$exam_donum = pdo_fetchcolumn('SELECT COUNT(*) FROM ' . tablename('goouc_fullexam_user_doexam') . ' WHERE weid=:weid AND istatus=1 AND uid=:uid ', [':weid' => $_W['uniacid'], ':uid' => $v['id']]);
		$other_donum = pdo_fetchcolumn('SELECT COUNT(*) FROM ' . tablename('goouc_fullexam_user_doother_exam') . ' WHERE weid=:weid AND uid=:uid ', [':weid' => $_W['uniacid'], ':uid' => $v['id']]);
		$list[$k]['total_donum'] = $exam_donum + $other_donum;

		if ($list[$k]['total_donum'] != 0) {
			$list[$k]['average'] = round($total_score / $list[$k]['total_donum'], 2);
		}
		else {
			$list[$k]['average'] = 0;
		}

		$exam_max_score = pdo_fetchcolumn('SELECT franction FROM ' . tablename('goouc_fullexam_user_doexam') . ' WHERE weid=:weid AND istatus=1 AND uid=:uid ORDER BY franction DESC LIMIT 1', [':weid' => $_W['uniacid'], ':uid' => $v['id']]);
		$other_max_score = pdo_fetchcolumn('SELECT franction FROM ' . tablename('goouc_fullexam_user_doother_exam') . ' WHERE weid=:weid AND uid=:uid ORDER BY franction DESC LIMIT 1', [':weid' => $_W['uniacid'], ':uid' => $v['id']]);

		if ($other_max_score <= $exam_max_score) {
			$list[$k]['max_score'] = $exam_max_score;
		}
		else {
			$list[$k]['max_score'] = $other_max_score;
		}

		$exam_min_score = pdo_fetchcolumn('SELECT franction FROM ' . tablename('goouc_fullexam_user_doexam') . ' WHERE weid=:weid AND istatus=1 AND uid=:uid ORDER BY franction ASC LIMIT 1', [':weid' => $_W['uniacid'], ':uid' => $v['id']]);
		$other_min_score = pdo_fetchcolumn('SELECT franction FROM ' . tablename('goouc_fullexam_user_doother_exam') . ' WHERE weid=:weid AND uid=:uid ORDER BY franction ASC LIMIT 1', [':weid' => $_W['uniacid'], ':uid' => $v['id']]);

		if ($other_min_score <= $exam_min_score) {
			$list[$k]['min_score'] = $other_min_score;
		}
		else {
			$list[$k]['min_score'] = $exam_min_score;
		}

		if (empty($list[$k]['max_score'])) {
			$list[$k]['max_score'] = 0;
		}

		if (empty($list[$k]['min_score'])) {
			$list[$k]['min_score'] = 0;
		}

		$total_testnum = pdo_fetchcolumn('SELECT COUNT(*) FROM ' . tablename('goouc_fullexam_test') . ' WHERE weid=:weid AND istatus=1 AND type!=0 ', [':weid' => $_W['uniacid']]);
		$list[$k]['dotest_num'] = pdo_fetchcolumn('SELECT COUNT(*) FROM ' . tablename('goouc_fullexam_exercise') . ' WHERE weid=:weid AND uid=:uid AND istatus=1 ', [':weid' => $_W['uniacid'], ':uid' => $v['id']]);
		$id_arr = pdo_fetchall('SELECT testid,test_type FROM ' . tablename('goouc_fullexam_exercise') . ' WHERE weid=:weid AND uid=:uid AND istatus=1 ', [':weid' => $_W['uniacid'], ':uid' => $v['id']]);
		$parent_arr = [];
		$num = 0;

		foreach ($id_arr as $kk => $vv) {
			if ($vv['test_type'] == 5) {
				$info = pdo_fetch('SELECT id,pid FROM ' . tablename('goouc_fullexam_test') . ' WHERE weid=:weid AND istatus=1 AND id=:id ', [':weid' => $_W['uniacid'], ':id' => $vv['testid']]);
				$parent = pdo_fetchcolumn('SELECT id FROM ' . tablename('goouc_fullexam_test') . ' WHERE weid=:weid AND istatus=1 AND id=:pid ', [':weid' => $_W['uniacid'], ':pid' => $info['pid']]);

				if (!in_array($parent, $parent_arr)) {
					$parent_arr[] = $parent;
				}
			}
			else {
				$num += 1;
			}
		}

		$pnum = count($parent_arr);
		$list[$k]['dotest_num'] = $pnum + $num;
	}

	$total = pdo_fetchcolumn('select COUNT(*) from ' . tablename($this->t_user) . ' where ' . $this->contion . $contion, $params);
	$page = pagination($total, $pindex, $psize);
}

if ($op == 'getinfo') {
	$uid = intval($_GPC['uid']);
	$nickname = pdo_fetchcolumn('SELECT nickname FROM ' . tablename('goouc_fullexam_user') . ' WHERE weid=:weid AND id=:id ', [':weid' => $_W['uniacid'], ':id' => $uid]);
	$oop = (empty($_GPC['oop']) ? 'quanzhen' : $_GPC['oop']);

	if ($oop == 'quanzhen') {
		$pindex = max(1, $_GET['page']);
		$psize = 10;
		$uid = intval($_GPC['uid']);
		$exam_list = pdo_fetchall('SELECT ud.*,p.title,p.total_franction FROM ' . tablename('goouc_fullexam_user_doexam') . ' ud JOIN ' . tablename('goouc_fullexam_paper') . ' p ON ud.examid=p.id  WHERE ud.weid=:weid AND ud.uid=:uid AND ud.istatus=1 ORDER BY createtime DESC LIMIT ' . (($pindex - 1) * $psize) . ',' . $psize, [':weid' => $_W['uniacid'], ':uid' => $uid]);
		$exam_total = pdo_fetchcolumn('SELECT COUNT(*) FROM ' . tablename('goouc_fullexam_user_doexam') . ' ud LEFT JOIN ' . tablename('goouc_fullexam_paper') . ' p ON ud.examid=p.id  WHERE ud.weid=:weid AND ud.uid=:uid AND ud.istatus=1 ORDER BY ud.createtime DESC ', [':weid' => $_W['uniacid'], ':uid' => $uid]);
		$total = $exam_total;
		$page = pagination($total, $pindex, $psize);
		$setting = pdo_fetch('SELECT franction,paper_time,pass FROM ' . tablename('goouc_fullexam_setting') . ' WHERE weid=:weid ', [':weid' => $_W['uniacid']]);

		foreach ($exam_list as $k => $v) {
			if ($setting['pass'] <= $exam_list[$k]['franction']) {
				$exam_list[$k]['pass'] = 1;
			}
			else {
				$exam_list[$k]['pass'] = 0;
			}
		}
	}
	else if ($oop == 'other') {
		$uid = intval($_GPC['uid']);
		$pindex = max(1, $_GET['page']);
		$psize = 10;
		$other_list = pdo_fetchall('SELECT franction,usetime,createtime,`type` FROM ' . tablename('goouc_fullexam_user_doother_exam') . ' WHERE weid=:weid AND uid=:uid ORDER BY createtime DESC ', [':weid' => $_W['uniacid'], ':uid' => $uid]);
		$other_total = pdo_fetchcolumn('SELECT COUNT(*) FROM ' . tablename('goouc_fullexam_user_doother_exam') . ' WHERE weid=:weid AND uid=:uid ORDER BY createtime DESC ', [':weid' => $_W['uniacid'], ':uid' => $uid]);
		$total = $other_total;
		$page = pagination($total, $pindex, $psize);
		$setting = pdo_fetch('SELECT franction,paper_time,pass FROM ' . tablename('goouc_fullexam_setting') . ' WHERE weid=:weid ', [':weid' => $_W['uniacid']]);
		$setting['franction'] = unserialize($setting['franction']);
		$total_score = 0;
		$total_qnum = 0;

		if (!empty($setting['franction'])) {
			foreach ($setting['franction'] as $kkk => $vvv) {
				$data['type_num_' . $kkk] = $vvv['num_' . $kkk];
				$data['type_score_' . $kkk] = $vvv['num_' . $kkk] * $vvv['franction_' . $kkk];
				$total_score += $data['type_score_' . $kkk];
				$total_qnum += $data['type_num_' . $kkk];
			}
		}

		if (!empty($other_list)) {
			foreach ($other_list as $kk => $vv) {
				if ($setting['pass'] <= $other_list[$kk]['franction']) {
					$other_list[$kk]['pass'] = 1;
				}
				else {
					$other_listp[$kk]['pass'] = 0;
				}
			}
		}
	}
}

if ($op == 'delete') {
	if ($_W['isajax']) {
		$uid = $_GPC['id'];
		$data['status'] = $_GPC['status'];
		$res = pdo_update($this->t_user, $data, ['id' => $uid]);

		if ($res) {
			$message = ['code' => 200, 'mess' => '操作成功'];
		}
		else {
			$message = ['code' => 400, 'mess' => '操作失败'];
		}

		echo json_encode($message);
		exit();
	}
}

if ($op == 'alldelete') {
	$arrayid = $_GPC['arrayid'];

	if ($_GPC['status'] == 2) {
		$data['status'] = 2;
	}

	if ($_GPC['status'] == 1) {
		$data['status'] = 1;
	}

	foreach ($arrayid as $v) {
		pdo_update($this->t_user, $data, ['weid' => $_W['uniacid'], 'id' => $v]);
	}

	$message = ['code' => 200, 'mess' => '操作成功'];
	echo json_encode($message);
	exit();
}

include $this->template('user');

?>