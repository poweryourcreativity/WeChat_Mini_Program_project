<?php


global $_W;
global $_GPC;
$params[':weid'] = $_W['uniacid'];
$op = (empty($_GPC['op']) ? 'list' : $_GPC['op']);

if ($op == 'list') {
	$contion = '';
	$status = $_GPC['status'];

	if (!empty($status)) {
		$contion .= ' and o.order_status = :order_status ';

		if ($status == 1) {
			$status = 1;
		}
		else if ($status == 2) {
			$status = 0;
		}

		$params[':order_status'] = $status;
	}

	$pindex = max($_GPC['page'], 1);
	$psize = $this->psize;
	$list = pdo_fetchall('select o.*,u.nickname,u.headimg from ' . tablename($this->t_order) . ' o JOIN ' . tablename($this->t_user) . ' u ON o.userid = u.id where o.weid = :weid and o.istatus = 1' . $contion . ' order by o.createtime DESC LIMIT ' . (($pindex - 1) * $psize) . ',' . $psize, $params);
	$total = pdo_fetchcolumn('select COUNT(*) from ' . tablename($this->t_order) . ' o JOIN ' . tablename($this->t_user) . ' u ON o.userid = u.id where o.weid = :weid and o.istatus = 1' . $contion, $params);
	$page = pagination($total, $pindex, $psize);
}

include $this->template('order');

?>