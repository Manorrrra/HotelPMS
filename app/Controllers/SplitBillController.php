<?php
 
class SplitBillController {
    private PDO $db;
 
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
 
   
    public function selectSplitMethod($split_method) {
        if (!in_array($split_method, ['equal', 'by_item', 'custom'])) {
            return ['success' => false, 'error' => 'Invalid split method'];
        }
 
        $split_method_db = match($split_method) {
            'equal'   => 'Equal',
            'by_item' => 'LineItem',
            'custom'  => 'Percentage'
        };
 
        return ['success' => true, 'split_method' => $split_method_db];
    }
 
    
    public function recalculateSubBalances($folio_id, $split_method, $split_data = []) {
        $stmt = $this->db->prepare(
            "SELECT line_id, total as amount FROM folio_items
             WHERE folio_id = ? AND is_voided = 0"
        );
        $stmt->execute([$folio_id]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
 
        if (empty($items)) {
            return ['success' => false, 'error' => 'No items to split'];
        }
 
        $total       = array_sum(array_column($items, 'amount'));
        $sub_folio_a = [];
        $sub_folio_b = [];
 
        if ($split_method === 'equal') {
            $per_folio            = $total / 2;
            $sub_folio_a['total'] = round($per_folio, 2);
            $sub_folio_b['total'] = round($total - $per_folio, 2);
 
        } elseif ($split_method === 'by_item') {
            foreach ($items as $item) {
                $assigned_to = $split_data[$item['line_id']] ?? 'A';
                if ($assigned_to === 'A') {
                    $sub_folio_a['items'][] = $item;
                } else {
                    $sub_folio_b['items'][] = $item;
                }
            }
            $sub_folio_a['total'] = array_sum(array_column($sub_folio_a['items'] ?? [], 'amount'));
            $sub_folio_b['total'] = array_sum(array_column($sub_folio_b['items'] ?? [], 'amount'));
 
        } elseif ($split_method === 'custom') {
            $percentage_a         = floatval($split_data['percentage_a'] ?? 50);
            $sub_folio_a['total'] = round(($total * $percentage_a) / 100, 2);
            $sub_folio_b['total'] = round($total - $sub_folio_a['total'], 2);
        }
 
        return [
            'success'       => true,
            'total_balance' => $total,
            'sub_folio_a'   => $sub_folio_a,
            'sub_folio_b'   => $sub_folio_b
        ];
    }
 
   
    public function generateSeparateInvoices($original_folio_id, $split_method_db, $guest_a_id, $guest_b_id, $balances, $performed_by) {
        try {
            
            $stmt = $this->db->prepare(
                "SELECT reservation_id FROM folios WHERE folio_id = ?"
            );
            $stmt->execute([$original_folio_id]);
            $original_folio = $stmt->fetch(PDO::FETCH_ASSOC);
 
            if (!$original_folio) {
                return ['success' => false, 'error' => 'Original folio not found'];
            }
            $reservation_id = $original_folio['reservation_id'];
 
            
            $stmt = $this->db->prepare(
                "INSERT INTO folios (reservation_id, guest_id, parent_folio_id, status)
                 VALUES (?, ?, ?, 'Open')"
            );
            $stmt->execute([$reservation_id, $guest_a_id, $original_folio_id]);
            $folio_a_id = $this->db->lastInsertId();
 
            
            $stmt = $this->db->prepare(
                "INSERT INTO folios (reservation_id, guest_id, parent_folio_id, status)
                 VALUES (?, ?, ?, 'Open')"
            );
            $stmt->execute([$reservation_id, $guest_b_id, $original_folio_id]);
            $folio_b_id = $this->db->lastInsertId();
 
            
            $this->db->prepare(
                "UPDATE folios SET status = 'Split' WHERE folio_id = ?"
            )->execute([$original_folio_id]);
 
            // Insert items helper
            $insertItem = $this->db->prepare(
                "INSERT INTO folio_items (folio_id, description, quantity, unit_rate, total, item_type, posted_by)
                 VALUES (?, ?, 1, ?, ?, 'Manual', ?)"
            );
 
            
            if (isset($balances['sub_folio_a']['items'])) {
                foreach ($balances['sub_folio_a']['items'] as $item) {
                    $insertItem->execute([
                        $folio_a_id,
                        'Shared Charge',
                        $item['amount'],
                        $item['amount'],
                        $performed_by
                    ]);
                }
            } else {
                $insertItem->execute([
                    $folio_a_id,
                    'Room Share (Split)',
                    $balances['sub_folio_a']['total'],
                    $balances['sub_folio_a']['total'],
                    $performed_by
                ]);
            }
 
           
            if (isset($balances['sub_folio_b']['items'])) {
                foreach ($balances['sub_folio_b']['items'] as $item) {
                    $insertItem->execute([
                        $folio_b_id,
                        'Shared Charge',
                        $item['amount'],
                        $item['amount'],
                        $performed_by
                    ]);
                }
            } else {
                $insertItem->execute([
                    $folio_b_id,
                    'Room Share (Split)',
                    $balances['sub_folio_b']['total'],
                    $balances['sub_folio_b']['total'],
                    $performed_by
                ]);
            }
 
            foreach ([$folio_a_id, $folio_b_id] as $fid) {
                $this->db->prepare(
                    "UPDATE folios SET
                        total_amount = (
                            SELECT COALESCE(SUM(total),0) FROM folio_items
                            WHERE folio_id = ? AND is_voided = 0
                        ),
                        outstanding_balance = (
                            SELECT COALESCE(SUM(total),0) FROM folio_items
                            WHERE folio_id = ? AND is_voided = 0
                        )
                     WHERE folio_id = ?"
                )->execute([$fid, $fid, $fid]);
            }
 
            
            $this->db->prepare(
                "INSERT INTO split_bill_log
                    (original_folio_id, sub_folio_a_id, sub_folio_b_id, performed_by, split_method)
                 VALUES (?, ?, ?, ?, ?)"
            )->execute([
                $original_folio_id,
                $folio_a_id,
                $folio_b_id,
                $performed_by,
                $split_method_db   
            ]);
 
            return [
                'success'         => true,
                'message'         => 'Folio split successfully',
                'folio_a_id'      => $folio_a_id,
                'folio_b_id'      => $folio_b_id,
                'folio_a_balance' => $balances['sub_folio_a']['total'],
                'folio_b_balance' => $balances['sub_folio_b']['total']
            ];
 
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
 
 
    public function splitGuestFolio($original_folio_id, $guest_a_id, $guest_b_id, $split_method, $split_data = [], $performed_by) {
 
        
        $folio = $this->db->prepare(
            "SELECT status FROM folios WHERE folio_id = ?"
        );
        $folio->execute([$original_folio_id]);
        $folioData = $folio->fetch(PDO::FETCH_ASSOC);
 
        if (!$folioData) {
            return ['success' => false, 'error' => 'Folio not found'];
        }
        if ($folioData['status'] !== 'Open') {
            return ['success' => false, 'error' => 'Cannot split a ' . $folioData['status'] . ' folio — only Open folios can be split'];
        }
 
        
        $guestCheck = $this->db->prepare(
            "SELECT COUNT(*) FROM guests WHERE guest_id IN (?, ?) AND is_anonymised = 0"
        );
        $guestCheck->execute([$guest_a_id, $guest_b_id]);
        if ((int)$guestCheck->fetchColumn() < 2) {
            return ['success' => false, 'error' => 'One or both guest IDs not found'];
        }
 
      
        if ($guest_a_id === $guest_b_id) {
            return ['success' => false, 'error' => 'Guest A and Guest B must be different'];
        }
 
        
        $methodCheck = $this->selectSplitMethod($split_method);
        if (!$methodCheck['success']) {
            return $methodCheck;
        }
 
       
        $balances = $this->recalculateSubBalances($original_folio_id, $split_method, $split_data);
        if (!$balances['success']) {
            return $balances;
        }
 
        
        return $this->generateSeparateInvoices(
            $original_folio_id,
            $methodCheck['split_method'],  
            $guest_a_id,
            $guest_b_id,
            $balances,
            $performed_by
        );
    }
}
 

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
 
    $controller = new SplitBillController();
    $action     = $_POST['action'] ?? '';
 
    try {
        if ($action === 'preview_split') {
            $folio_id     = intval($_POST['folio_id'] ?? 0);
            $split_method = $_POST['split_method'] ?? 'equal';
            $split_data   = [];
 
            if ($split_method === 'by_item') {
                $split_data = json_decode($_POST['split_data'] ?? '{}', true) ?: [];
            } elseif ($split_method === 'custom') {
                $split_data = ['percentage_a' => floatval($_POST['percentage_a'] ?? 50)];
            }
 
            echo json_encode($controller->recalculateSubBalances($folio_id, $split_method, $split_data));
 
        } elseif ($action === 'execute_split') {
            $original_folio_id = intval($_POST['original_folio_id'] ?? 0);
            $guest_a_id        = intval($_POST['guest_a_id'] ?? 0);
            $guest_b_id        = intval($_POST['guest_b_id'] ?? 0);
            $split_method      = $_POST['split_method'] ?? 'equal';
            $performed_by      = $_SESSION['user_id'] ?? 1;
            $split_data        = [];
 
            if ($split_method === 'by_item') {
                $split_data = json_decode($_POST['split_data'] ?? '{}', true) ?: [];
            } elseif ($split_method === 'custom') {
                $split_data = ['percentage_a' => floatval($_POST['percentage_a'] ?? 50)];
            }
 
            echo json_encode($controller->splitGuestFolio(
                $original_folio_id,
                $guest_a_id,
                $guest_b_id,
                $split_method,
                $split_data,
                $performed_by
            ));
 
        } else {
            echo json_encode(['success' => false, 'error' => 'Unknown action']);
        }
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}
 