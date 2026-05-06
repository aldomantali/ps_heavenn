<?php
header('Content-Type: application/json');
require_once '../config/db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$action = $_GET['action'] ?? 'summary';

try {
    if ($action === 'summary') {
        // Pendapatan hari ini
        $stmt = $pdo->query("SELECT SUM(total_harga) as total FROM transactions WHERE DATE(mulai_waktu) = CURRENT_DATE AND status = 'selesai'");
        $rent_today = $stmt->fetch()['total'] ?? 0;
        
        $stmt = $pdo->query("SELECT SUM(subtotal) as total FROM sales WHERE DATE(created_at) = CURRENT_DATE");
        $sale_today = $stmt->fetch()['total'] ?? 0;
        
        $income_today = $rent_today + $sale_today;

        // Unit PS Aktif
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM ps_units WHERE status = 'playing'");
        $active_units = $stmt->fetch()['count'] ?? 0;

        $stmt = $pdo->query("SELECT COUNT(*) as count FROM ps_units");
        $total_units = $stmt->fetch()['count'] ?? 0;

        // Stok Rendah
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM products WHERE stok < 5");
        $low_stock = $stmt->fetch()['count'] ?? 0;

        // Pengeluaran bulan ini
        $stmt = $pdo->query("SELECT SUM(jumlah) as total FROM expenses WHERE MONTH(tanggal) = MONTH(CURRENT_DATE) AND YEAR(tanggal) = YEAR(CURRENT_DATE)");
        $expense_month = $stmt->fetch()['total'] ?? 0;

        echo json_encode([
            'success' => true,
            'data' => [
                'income_today' => $income_today,
                'active_units' => $active_units,
                'total_units' => $total_units,
                'low_stock' => $low_stock,
                'expense_month' => $expense_month
            ]
        ]);
    } 
    elseif ($action === 'charts') {
        // Data 7 hari terakhir
        $history = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-$i days"));
            
            $stmt = $pdo->prepare("SELECT SUM(total_harga) as total FROM transactions WHERE DATE(mulai_waktu) = ? AND status = 'selesai'");
            $stmt->execute([$date]);
            $rent = $stmt->fetch()['total'] ?? 0;
            
            $stmt = $pdo->prepare("SELECT SUM(subtotal) as total FROM sales WHERE DATE(created_at) = ?");
            $stmt->execute([$date]);
            $sale = $stmt->fetch()['total'] ?? 0;
            
            $history[] = [
                'date' => date('D', strtotime($date)),
                'total' => $rent + $sale
            ];
        }

        // Popularitas unit
        $stmt = $pdo->query("SELECT p.nama, p.nomor_unit, COUNT(t.id) as count 
                            FROM ps_units p 
                            LEFT JOIN transactions t ON p.id = t.ps_unit_id 
                            GROUP BY p.id");
        $popularity = $stmt->fetchAll();

        echo json_encode([
            'success' => true,
            'data' => [
                'history' => $history,
                'popularity' => $popularity
            ]
        ]);
    }
    elseif ($action === 'full_report') {
        $periode = $_GET['periode'] ?? 'bulan-ini';
        $start = $_GET['start'] ?? '';
        $end = $_GET['end'] ?? '';

        $sql_rent = "SELECT t.*, u.nama as ps_nama, u.nomor_unit, u.tv_ip, us.nama_lengkap as kasir_nama 
                     FROM transactions t 
                     JOIN ps_units u ON t.ps_unit_id = u.id 
                     JOIN users us ON t.kasir_id = us.id 
                     WHERE 1=1";
        
        $params = [];
        if ($periode === 'hari-ini') {
            $sql_rent .= " AND DATE(t.mulai_waktu) = CURRENT_DATE";
        } elseif ($periode === 'minggu-ini') {
            $sql_rent .= " AND YEARWEEK(t.mulai_waktu, 1) = YEARWEEK(CURDATE(), 1)";
        } elseif ($periode === 'bulan-ini') {
            $sql_rent .= " AND MONTH(t.mulai_waktu) = MONTH(CURRENT_DATE) AND YEAR(t.mulai_waktu) = YEAR(CURRENT_DATE)";
        } elseif ($periode === 'custom' && $start && $end) {
            $sql_rent .= " AND DATE(t.mulai_waktu) BETWEEN ? AND ?";
            $params[] = $start;
            $params[] = $end;
        }

        $sql_rent .= " ORDER BY t.mulai_waktu DESC";
        $stmt = $pdo->prepare($sql_rent);
        $stmt->execute($params);
        $rentals = $stmt->fetchAll();

        // Ambil penjualan produk yang TIDAK terhubung ke sesi (Direct Sales)
        $sql_sales = "SELECT s.*, us.nama_lengkap as kasir_nama, p.nama as produk_nama 
                      FROM sales s
                      JOIN users us ON s.kasir_id = us.id
                      JOIN products p ON s.produk_id = p.id
                      WHERE s.transaction_id IS NULL";
        
        $params_sales = [];
        if ($periode === 'hari-ini') {
            $sql_sales .= " AND DATE(s.created_at) = CURRENT_DATE";
        } elseif ($periode === 'minggu-ini') {
            $sql_sales .= " AND YEARWEEK(s.created_at, 1) = YEARWEEK(CURDATE(), 1)";
        } elseif ($periode === 'bulan-ini') {
            $sql_sales .= " AND MONTH(s.created_at) = MONTH(CURRENT_DATE) AND YEAR(s.created_at) = YEAR(CURRENT_DATE)";
        } elseif ($periode === 'custom' && $start && $end) {
            $sql_sales .= " AND DATE(s.created_at) BETWEEN ? AND ?";
            $params_sales[] = $start;
            $params_sales[] = $end;
        }

        $sql_sales .= " ORDER BY s.created_at DESC";
        $stmt = $pdo->prepare($sql_sales);
        $stmt->execute($params_sales);
        $product_sales = $stmt->fetchAll();

        // Hitung Pengeluaran
        $sql_exp = "SELECT SUM(jumlah) as total FROM expenses WHERE 1=1";
        $params_exp = [];
        if ($periode === 'hari-ini') {
            $sql_exp .= " AND DATE(tanggal) = CURRENT_DATE";
        } elseif ($periode === 'minggu-ini') {
            $sql_exp .= " AND YEARWEEK(tanggal, 1) = YEARWEEK(CURDATE(), 1)";
        } elseif ($periode === 'bulan-ini') {
            $sql_exp .= " AND MONTH(tanggal) = MONTH(CURRENT_DATE) AND YEAR(tanggal) = YEAR(CURRENT_DATE)";
        } elseif ($periode === 'custom' && $start && $end) {
            $sql_exp .= " AND DATE(tanggal) BETWEEN ? AND ?";
            $params_exp[] = $start;
            $params_exp[] = $end;
        }
        $stmt_exp = $pdo->prepare($sql_exp);
        $stmt_exp->execute($params_exp);
        $total_expense = $stmt_exp->fetch()['total'] ?? 0;

        $total_income = array_sum(array_column($rentals, 'total_harga')) + array_sum(array_column($product_sales, 'subtotal'));
        
        echo json_encode([
            'success' => true,
            'data' => [
                'rentals' => $rentals,
                'sales' => $product_sales,
                'summary' => [
                    'income' => $total_income,
                    'expense' => $total_expense,
                    'profit' => $total_income - $total_expense,
                    'count' => count($rentals) + count($product_sales)
                ]
            ]
        ]);
    }
    elseif ($action === 'session_details') {
        $trx_id = $_GET['trx_id'] ?? null;
        if (!$trx_id) throw new Exception("Trx ID required");

        $stmt = $pdo->prepare("SELECT * FROM transactions WHERE id = ?");
        $stmt->execute([$trx_id]);
        $trx = $stmt->fetch();

        $stmt = $pdo->prepare("SELECT s.*, p.nama as nama_produk 
                             FROM sales s 
                             JOIN products p ON s.produk_id = p.id 
                             WHERE s.transaction_id = ?");
        $stmt->execute([$trx_id]);
        $products = $stmt->fetchAll();

        echo json_encode([
            'success' => true,
            'data' => [
                'nomor_hp' => $trx['nomor_hp'] ?? '',
                'products' => $products
            ]
        ]);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
