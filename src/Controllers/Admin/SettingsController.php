<?php
namespace App\Controllers\Admin;
use App\Controllers\BaseController;

class SettingsController extends BaseController {
    public function index(): void {
        requireRole('admin');
        $stmt = db()->query("SELECT * FROM settings ORDER BY group_name, id");
        $settings = [];
        foreach ($stmt->fetchAll() as $s) $settings[$s['group_name']][$s['setting_key']] = $s;
        $this->view('admin/settings/index', compact('settings'));
    }

    public function update(): void {
        requireRole('admin');
        verifyCsrf();
        foreach ($_POST as $key => $value) {
            if ($key === '_token') continue;
            db()->prepare("UPDATE settings SET setting_value=? WHERE setting_key=?")->execute([$value, $key]);
        }
        auditLog('update','settings',0,'Admin updated system settings');
        flash('success','Settings saved.','success');
        redirect('/admin/settings');
    }

    public function uploadLogo(): void {
        requireRole('admin');
        verifyCsrf();
        if (empty($_FILES['logo']['tmp_name'])) {
            $this->json(['success'=>false,'message'=>'No file uploaded.'],422);
            return;
        }
        $ext   = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['png','jpg','jpeg','svg','gif'])) {
            $this->json(['success'=>false,'message'=>'Invalid file type.'],422);
            return;
        }
        $fname = 'logo_' . time() . '.' . $ext;
        $dir   = ROOT . '/public/uploads/logos/';
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        move_uploaded_file($_FILES['logo']['tmp_name'], $dir . $fname);
        $path = '/uploads/logos/' . $fname;
        db()->prepare("UPDATE settings SET setting_value=? WHERE setting_key='company_logo'")->execute([$path]);
        $this->json(['success'=>true,'path'=>$path]);
    }
}

class TemplateController extends BaseController {
    public function index(): void {
        requireRole('admin');
        $templates = db()->query("SELECT * FROM invoice_templates ORDER BY id")->fetchAll();
        $fonts = ['Inter','Arial','Georgia','Times New Roman','Courier New','Verdana','Trebuchet MS'];
        $this->view('admin/templates/index', compact('templates','fonts'));
    }

    public function update(string $id): void {
        requireRole('admin');
        verifyCsrf();
        db()->prepare("UPDATE invoice_templates SET name=?,description=?,css_overrides=? WHERE id=?")
           ->execute([$_POST['name']??'',$_POST['description']??'',$_POST['css_overrides']??'',$id]);

        // Also update global design settings if passed
        $designKeys = ['invoice_primary_color','invoice_secondary_color','invoice_font'];
        foreach ($designKeys as $k) {
            if (isset($_POST[$k])) {
                db()->prepare("UPDATE settings SET setting_value=? WHERE setting_key=?")->execute([$_POST[$k],$k]);
            }
        }
        flash('success','Template updated.','success');
        redirect('/admin/templates');
    }
}

class EmailTemplateController extends BaseController {
    public function index(): void {
        requireRole('admin');
        $stmt = db()->query("SELECT * FROM settings WHERE group_name='email' ORDER BY id");
        $emailSettings = [];
        foreach ($stmt->fetchAll() as $s) $emailSettings[$s['setting_key']] = $s;
        $this->view('admin/email/index', compact('emailSettings'));
    }

    public function update(): void {
        requireRole('admin');
        verifyCsrf();
        foreach ($_POST as $key => $value) {
            if ($key === '_token') continue;
            db()->prepare("UPDATE settings SET setting_value=? WHERE setting_key=? AND group_name='email'")->execute([$value,$key]);
        }
        flash('success','Email templates saved.','success');
        redirect('/admin/email-templates');
    }
}
