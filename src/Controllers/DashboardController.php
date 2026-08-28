<?php
namespace App\Controllers;

class DashboardController extends BaseController {

    public function index(): void {
        requireLogin();
        $user = currentUser();

        // Restrict data by role
        if (hasRole('admin', 'finance_manager')) {
            $data = $this->adminStats();
        } else {
            $data = $this->consultantStats($user['id']);
        }

        $this->view('dashboard/index', $data);
    }

    private function adminStats(): array {
        $db = db();

        // Revenue stats
        $rev = $db->query("SELECT
            COALESCE(SUM(total),0) as total_revenue,
            COALESCE(SUM(amount_paid),0) as total_paid,
            COALESCE(SUM(amount_due),0) as total_outstanding,
            COUNT(*) as total_invoices
          FROM invoices WHERE status != 'cancelled'")->fetch();

        // Status counts
        $statusRows = $db->query("SELECT status, COUNT(*) as cnt, COALESCE(SUM(total),0) as total
          FROM invoices WHERE status != 'cancelled' GROUP BY status")->fetchAll();
        $statusMap = [];
        foreach ($statusRows as $r) $statusMap[$r['status']] = $r;

        // Monthly revenue (last 12 months)
        $monthly = $db->query("SELECT DATE_FORMAT(invoice_date,'%b %Y') as month,
            DATE_FORMAT(invoice_date,'%Y-%m') as ym,
            COALESCE(SUM(total),0) as total
          FROM invoices WHERE invoice_date >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
            AND status != 'cancelled'
          GROUP BY ym, month ORDER BY ym ASC")->fetchAll();

        // Top 5 customers by revenue
        $topCustomers = $db->query("SELECT c.company_name,
            COALESCE(SUM(i.total),0) as total,
            COUNT(i.id) as invoice_count
          FROM invoices i JOIN customers c ON c.id=i.customer_id
          WHERE i.status != 'cancelled'
          GROUP BY c.id, c.company_name ORDER BY total DESC LIMIT 5")->fetchAll();

        // Bottom 5
        $bottomCustomers = $db->query("SELECT c.company_name,
            COALESCE(SUM(i.total),0) as total
          FROM invoices i JOIN customers c ON c.id=i.customer_id
          WHERE i.status != 'cancelled'
          GROUP BY c.id, c.company_name HAVING total > 0 ORDER BY total ASC LIMIT 5")->fetchAll();

        // Overdue invoices
        $overdue = $db->query("SELECT COUNT(*) as cnt, COALESCE(SUM(amount_due),0) as total
          FROM invoices WHERE due_date < CURDATE() AND status IN ('sent','partial')")->fetch();

        // Recent invoices
        $recent = $db->query("SELECT i.*, c.company_name as customer_name
          FROM invoices i JOIN customers c ON c.id=i.customer_id
          ORDER BY i.created_at DESC LIMIT 8")->fetchAll();

        // Recent payments
        $recentPay = $db->query("SELECT p.*, i.invoice_number, c.company_name as customer_name
          FROM payments p JOIN invoices i ON i.id=p.invoice_id
          JOIN customers c ON c.id=i.customer_id
          ORDER BY p.created_at DESC LIMIT 5")->fetchAll();

        // Active users
        $userCount = $db->query("SELECT COUNT(*) FROM users WHERE is_active=1")->fetchColumn();

        return compact('rev','statusMap','monthly','topCustomers','bottomCustomers',
                       'overdue','recent','recentPay','userCount');
    }

    private function consultantStats(int $userId): array {
        $db = db();

        $assignedIds = $db->prepare(
            "SELECT id FROM customers WHERE assigned_to=? OR created_by=?"
        );
        $assignedIds->execute([$userId, $userId]);
        $cids = array_column($assignedIds->fetchAll(), 'id');
        $cidList = $cids ? implode(',', array_map('intval', $cids)) : '0';

        $rev = $db->prepare("SELECT
            COALESCE(SUM(total),0) as total_revenue,
            COALESCE(SUM(amount_paid),0) as total_paid,
            COALESCE(SUM(amount_due),0) as total_outstanding,
            COUNT(*) as total_invoices
          FROM invoices
          WHERE (created_by=? OR customer_id IN ({$cidList})) AND status != 'cancelled'"
        );
        $rev->execute([$userId]);
        $rev = $rev->fetch();

        $recent = $db->prepare(
            "SELECT i.*, c.company_name as customer_name
             FROM invoices i JOIN customers c ON c.id=i.customer_id
             WHERE i.created_by=? OR i.customer_id IN ({$cidList})
             ORDER BY i.created_at DESC LIMIT 8"
        );
        $recent->execute([$userId]);
        $recent = $recent->fetchAll();

        $statusRows = $db->prepare(
            "SELECT status, COUNT(*) as cnt FROM invoices
             WHERE (created_by=? OR customer_id IN ({$cidList})) AND status != 'cancelled'
             GROUP BY status"
        );
        $statusRows->execute([$userId]);
        $statusMap = [];
        foreach ($statusRows->fetchAll() as $r) $statusMap[$r['status']] = $r;

        $monthly = [];
        $topCustomers = [];
        $bottomCustomers = [];
        $overdue = ['cnt'=>0,'total'=>0];
        $recentPay = [];
        $userCount = 0;

        return compact('rev','statusMap','monthly','topCustomers','bottomCustomers',
                       'overdue','recent','recentPay','userCount');
    }
}
