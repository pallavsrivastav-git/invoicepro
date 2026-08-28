<?php
namespace App\Controllers;

class ProductController extends BaseController {
    public function search(): void {
        requireLogin();
        $q    = $_GET['q'] ?? '';
        $stmt = db()->prepare(
            "SELECT id, sku, name, description, unit_price, unit, default_tax_id FROM products
             WHERE is_active=1 AND (sku LIKE ? OR name LIKE ? OR description LIKE ?)
             ORDER BY name LIMIT 20"
        );
        $stmt->execute(["%$q%","%$q%","%$q%"]);
        $this->json($stmt->fetchAll());
    }

    public function save(): void {
        requireLogin();
        verifyCsrf();
        $sku = $_POST['sku'] ?? '';
        if (!$sku) { $this->json(['success'=>false,'message'=>'SKU required'],422); return; }
        $existing = db()->prepare("SELECT id FROM products WHERE sku=? LIMIT 1");
        $existing->execute([$sku]);
        $prod = $existing->fetch();
        if ($prod) {
            db()->prepare("UPDATE products SET name=?,description=?,unit_price=?,unit=?,default_tax_id=?,updated_at=NOW() WHERE id=?")
               ->execute([$_POST['name']??$sku,$_POST['description']??'',$_POST['unit_price']??0,$_POST['unit']??'Unit',$_POST['tax_id']??null,$prod['id']]);
        } else {
            db()->prepare("INSERT INTO products (created_by,sku,name,description,unit_price,unit,default_tax_id) VALUES (?,?,?,?,?,?,?)")
               ->execute([currentUser()['id'],$sku,$_POST['name']??$sku,$_POST['description']??'',$_POST['unit_price']??0,$_POST['unit']??'Unit',$_POST['tax_id']??null]);
        }
        $this->json(['success'=>true]);
    }
}
