<?php
// ── TaxController ────────────────────────────────────────────────────────────
namespace App\Controllers;

class TaxController extends BaseController {
    public function index(): void {
        requireLogin();
        $taxes = db()->query("SELECT * FROM taxes ORDER BY rate")->fetchAll();
        $this->view('taxes/index', compact('taxes'));
    }
    public function store(): void {
        requireRole('admin');
        verifyCsrf();
        db()->prepare("INSERT INTO taxes (name,rate,description,is_default) VALUES (?,?,?,?)")
           ->execute([$_POST['name'],$_POST['rate'],$_POST['description']??'',!empty($_POST['is_default'])?1:0]);
        if (!empty($_POST['is_default'])) db()->query("UPDATE taxes SET is_default=0 WHERE id != LAST_INSERT_ID()");
        flash('success','Tax added.','success');
        redirect('/taxes');
    }
    public function update(string $id): void {
        requireRole('admin');
        verifyCsrf();
        db()->prepare("UPDATE taxes SET name=?,rate=?,description=?,is_active=?,is_default=? WHERE id=?")
           ->execute([$_POST['name'],$_POST['rate'],$_POST['description']??'',!empty($_POST['is_active'])?1:0,!empty($_POST['is_default'])?1:0,$id]);
        if (!empty($_POST['is_default'])) db()->prepare("UPDATE taxes SET is_default=0 WHERE id!=?")->execute([$id]);
        flash('success','Tax updated.','success');
        redirect('/taxes');
    }
    public function delete(string $id): void {
        requireRole('admin');
        verifyCsrf();
        db()->prepare("UPDATE taxes SET is_active=0 WHERE id=?")->execute([$id]);
        flash('success','Tax deactivated.','success');
        redirect('/taxes');
    }
}
