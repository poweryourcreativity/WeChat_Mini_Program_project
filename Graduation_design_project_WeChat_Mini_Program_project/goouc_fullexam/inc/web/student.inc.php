<?php


include_once IA_ROOT . '/framework/library/phpexcel/PHPExcel/IOFactory.php';
include_once IA_ROOT . '/framework/library/phpexcel/PHPExcel.php';
global $_GPC;
global $_W;
$params[':weid'] = $_W['uniacid'];
$contion = '';
$op = (empty($_GPC['op']) ? 'list' : $_GPC['op']);

if ($op == 'list') {
	if (!empty($_GPC['keywords'])) {
		$contion .= ' AND (name LIKE \'%' . $_GPC['keywords'] . '%\' OR phone LIKE \'%' . $_GPC['keywords'] . '%\' OR student_name LIKE \'%' . $_GPC['keywords'] . '%\')';
	}

	$total = pdo_fetchcolumn('SELECT COUNT(xuesheng_id) FROM ' . tablename('goouc_fullexam_xuesheng') . ' WHERE weid=:weid ' . $contion, $params);

	if (0 < $total) {
		$pindex = max(1, intval($_GPC['page']));
		$psize = 15;
		$list = pdo_fetchall('SELECT xuesheng_id,name,student_name,sex,phone FROM ' . tablename('goouc_fullexam_xuesheng') . ' WHERE weid=:weid ' . $contion . ' ORDER BY xuesheng_id DESC LIMIT ' . (($pindex - 1) * $psize) . ',' . $psize, $params);
		$pager = pagination($total, $pindex, $psize);
	}
}
else if ($op == 'dowexample') {
	$path = '../addons/goouc_fullexam/resource/';
	$file = 'stuInfo.xls';
	header('Content-Type:text/html;charset=utf-8');
	header('Content-Type: application/xls');
	header('Content-Transfer-Encoding: Binary');
	header('Content-Length: ' . filesize($path . $file));
	header('Content-Disposition: attachment; filename="' . $path . '.' . $file . '"');
	readfile($path . $file);
}
else if ($op == 'uploadInfo') {
	if ($_W['isajax']) {
		$file = $_FILES['xls'];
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

		for ($row = 2; $row <= $highestRow; $row++) {
			$data['student_name'] = $objWorksheet->getCellByColumnAndRow(0, $row)->getValue();
			$data['name'] = $objWorksheet->getCellByColumnAndRow(1, $row)->getValue();
			$data['sex'] = $objWorksheet->getCellByColumnAndRow(2, $row)->getValue();

			if ($data['sex'] == '男') {
				$data['sex'] = 1;
			}
			else if ($data['sex'] == '女') {
				$data['sex'] = 2;
			}

			$data['phone'] = $objWorksheet->getCellByColumnAndRow(3, $row)->getValue();
			$data['weid'] = $_W['uniacid'];
			$data['addtime'] = TIMESTAMP;
			if (empty($data['student_name']) || empty($data['name']) || empty($data['sex']) || empty($data['phone'])) {
				continue;
			}

			$student_name = pdo_getcolumn('goouc_fullexam_xuesheng', ['weid' => $_W['uniacid'], 'student_name' => $data['student_name']], 'id');
			$phone = pdo_getcolumn('goouc_fullexam_xuesheng', ['weid' => $_W['uniacid'], 'phone' => $data['phone']], 'id');
			if (!empty($student_name) || !empty($phone)) {
				continue;
			}

			pdo_insert('goouc_fullexam_xuesheng', $data);
		}

		$message = ['code' => 200, 'mess' => '导入成功'];
		echo json_encode($message);
		exit();
	}
}
else if ($op == 'post') {
	$id = intval($_GPC['id']);
	$item = pdo_fetch('SELECT xuesheng_id,name,sex,phone,student_name FROM ' . tablename('goouc_fullexam_xuesheng') . ' WHERE weid=:weid AND xuesheng_id=:id ', [':weid' => $_W['uniacid'], ':id' => $id]);

	if (checksubmit('submit')) {
		$data = ['name' => trim($_GPC['name']), 'student_name' => trim($_GPC['student_name']), 'phone' => trim($_GPC['phone']), 'sex' => intval($_GPC['sex'])];
		if (empty($data['name']) || empty($data['phone']) || empty($data['sex']) || empty($data['student_name'])) {
			message('请完善学生信息', $this->createWebUrl('student', ['op' => 'post', 'id' => $id]), 'error');
			exit();
		}

		$student_name = pdo_fetchcolumn('SELECT student_name FROM ' . tablename('goouc_fullexam_xuesheng') . ' WHERE weid=:weid AND student_name=:student_name AND xuesheng_id!=:xuesheng_id ', [':weid' => $_W['uniacid'], ':student_name' => $data['student_name'], ':xuesheng_id' => $id]);
		$phone = pdo_fetchcolumn('SELECT phone FROM ' . tablename('goouc_fullexam_xuesheng') . ' WHERE weid=:weid AND phone=:phone AND xuesheng_id!=:xuesheng_id ', [':weid' => $_W['uniacid'], ':phone' => $data['phone'], ':xuesheng_id' => $id]);
		if ($student_name || $phone) {
			message('学生号/手机号已被使用', $this->createWebUrl('student', ['op' => 'post', 'id' => $id]), 'error');
			exit();
		}

		if (empty($id)) {
			$data['weid'] = $_W['uniacid'];
			$data['addtime'] = TIMESTAMP;
			$res = pdo_insert('goouc_fullexam_xuesheng', $data);
		}
		else {
			$res = pdo_update('goouc_fullexam_xuesheng', $data, ['weid' => $_W['uniacid'], 'xuesheng_id' => $id]);
		}

		if (!empty($id)) {
			$update = ['phone' => $data['phone'], 'name' => $data['name']];
			pdo_update('goouc_fullexam_user', $update, ['weid' => $_W['uniacid'], 'phone' => $item['phone'], 'name' => $item['name']]);
		}

		message('操作成功', $this->createWebUrl('student', ['op' => 'list']), 'success');
	}
}
else if ($op == 'delete') {
	$id = intval($_GPC['id']);
	$res = pdo_delete('goouc_fullexam_xuesheng', ['weid' => $_W['uniacid'], 'xuesheng_id' => $id]);

	if ($res) {
		itoast('操作成功', '', 'success');
	}
	else {
		itoast('操作失败', '', 'error');
	}
}

include $this->template('student');

?>