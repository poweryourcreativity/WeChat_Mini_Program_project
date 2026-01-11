<?php 
global $_W, $_GPC;
$op = empty($_GPC["op"]) ? "list" : $_GPC["op"];
if ($op == "list") {
    $pindex = max(1, intval($_GPC["page"]));
    $psize = 10;
    $orderlist = pdo_fetchall("SELECT ug.*,u.nickname,g.name,g.image FROM " . tablename("goouc_fullexam_user_gift") . " AS ug LEFT JOIN " . tablename("goouc_fullexam_user") . " AS u ON ug.uid=u.id LEFT JOIN " . tablename("goouc_fullexam_gift") . " AS g ON ug.giftid=g.id  WHERE ug.weid=:weid ORDER BY ug.createtime DESC LIMIT " . ($pindex - 1) * $psize . "," . $psize, [":weid" => $_W["uniacid"]]);
    $total = pdo_fetchcolumn("SELECT count(*) FROM " . tablename("goouc_fullexam_user_gift") . " AS ug LEFT JOIN " . tablename("goouc_fullexam_user") . " AS u ON ug.uid=u.id LEFT JOIN " . tablename("goouc_fullexam_gift") . " AS g ON ug.giftid=g.id WHERE ug.weid=:weid ORDER BY ug.createtime DESC ", [":weid" => $_W["uniacid"]]);
    $page = pagination($total, $pindex, $psize);
} else {
    if ($op == "sendgift") {
        $id = intval($_GPC["id"]);
        if (empty($id)) {
            message("传递的参数无效", '', "error");
            exit;
        }
        pdo_update("goouc_fullexam_user_gift", array("status" => 1, "updatetime" => time()), array("id" => $id));
        message("操作成功！", referer(), "success");
    } else {
        if ($op == "deleteorder") {
            $id = intval($_GPC["id"]);
            pdo_delete("goouc_fullexam_user_gift", array("id" => $id));
            message("操作成功！", referer(), "success");
        }
    }
}
include $this->template("orderlist");
?>