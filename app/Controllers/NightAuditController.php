<?php
 
class NightAuditController {
 
    public function runNightAudit() {
        $db = Database::getInstance()->getConnection();
 
        try {
            $today = date('Y-m-d');
 
           
            $stmt = $db->query(
                "SELECT r.reservation_id, r.guest_id, r.room_id,
                        f.folio_id, ro.base_rate, ro.room_number
                 FROM reservations r
                 JOIN folios f  ON r.reservation_id = f.reservation_id
                 JOIN rooms ro  ON r.room_id = ro.room_id
                 WHERE r.state = 'CheckedIn'"
            );
            $reservations = $stmt->fetchAll(PDO::FETCH_ASSOC);
 
            $chargedCount = 0;
            $totalRevenue = 0;
 
            foreach ($reservations as $res) {
 
               
                $check = $db->prepare(
                    "SELECT COUNT(*) FROM folio_items
                     WHERE folio_id  = ?
                       AND item_type = 'RoomRate'
                       AND DATE(posted_at) = ?"
                );
                $check->execute([$res['folio_id'], $today]);
                if ($check->fetchColumn() > 0) continue;
 
                
                $rate = floatval($res['base_rate']);
 
              
                $insert = $db->prepare(
                    "INSERT INTO folio_items
                        (folio_id, description, quantity, unit_rate, total, item_type, posted_by)
                     VALUES (?, ?, 1, ?, ?, 'RoomRate', 1)"
                );
                $insert->execute([
                    $res['folio_id'],
                    'Room Charge - ' . $today . ' (Room ' . $res['room_number'] . ')',
                    $rate,
                    $rate
                ]);
 
                $chargedCount++;
                $totalRevenue += $rate;
            }
 
            return [
                'success'      => true,
                'message'      => "Night Audit Completed. $chargedCount reservations charged.",
                'chargedCount' => $chargedCount,
                'totalRevenue' => $totalRevenue
            ];
 
        } catch (Exception $e) {
            return [
                'success' => false,
                'error'   => $e->getMessage()
            ];
        }
    }
}
 
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    try {
        $audit = new NightAuditController();
        echo json_encode($audit->runNightAudit());
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}