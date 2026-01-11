<?php


global $_W;
global $_GPC;
$op = (empty($_GPC['op']) ? 'list' : $_GPC['op']);

if ($op == 'list') {
	$pindex = max(1, intval($_GPC['page']));
	$psize = 10;
	$list = pdo_fetchall('SELECT * FROM ' . tablename('goouc_fullexam_feedback') . ' WHERE weid=:weid  ORDER BY createtime DESC LIMIT ' . (($pindex - 1) * $psize) . ',' . $psize, [':weid' => $_W['uniacid']]);

	if (!empty($list)) {
		foreach ($list as $k => $v) {
			$list[$k]['nickname'] = pdo_fetchcolumn('SELECT nickname FROM ' . tablename('goouc_fullexam_user') . ' where id=:uid AND weid=:weid ', [':uid' => $v['uid'], ':weid' => $_W['uniacid']]);

			if (empty($v['testid'])) {
				$list[$k]['testid'] = '';
				$list[$k]['question'] = '';
			}
			else {
				$list[$k]['question'] = pdo_fetchcolumn('SELECT question FROM ' . tablename('goouc_fullexam_test') . ' WHERE weid=:weid AND id=:id ', [':weid' => $_W['uniacid'], ':id' => $list[$k]['testid']]);
			}
		}
	}

	$total = pdo_fetchcolumn('SELECT count(*) FROM ' . tablename('goouc_fullexam_feedback') . ' WHERE weid=:weid ORDER BY createtime DESC ', [':weid' => $_W['uniacid']]);
	$page = pagination($total, $pindex, $psize);
}
else if ($op == 'del') {
	$id = intval($_GPC['id']);

	if (empty($id)) {
		itoast('传递的参数不存在或失效', '', 'error');
		exit();
	}

	$res = pdo_delete('goouc_fullexam_feedback', ['id' => $id, 'weid' => $_W['uniacid']]);

	if ($res) {
		itoast('操作成功', '', 'success');
	}
	else {
		itoast('操作失败', '', 'error');
	}
}

include $this->template('feedback');

?>