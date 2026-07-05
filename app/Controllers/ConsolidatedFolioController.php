<?php

class ConsolidatedFolioController {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

   
    public function updateRoomCharges($reservation_id) {
        try {
            $stmt = $this->db->prepare(
                "SELECT r.arrival_date, r.departure_date, ro.room_type, ro.base_rate
                 FROM reservations r
                 JOIN rooms ro ON r.room_id = ro.room_id
                 WHERE r.reservation_id = ?"
            );
            $stmt->execute([$reservation_id]);
            $reservation = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$reservation) {
                return ['success' => false, 'error' => 'Reservation not found'];
            }

            $check_in  = new DateTime($reservation['arrival_date']);
            $check_out = new DateTime($reservation['departure_date']);
            $nights    = $check_out->diff($check_in)->days;

            
            if ($nights < 1) $nights = 1;

            
            $rate_per_night = floatval($reservation['base_rate']) ?: 150.00;
            $room_charge    = $nights * $rate_per_night;

            return [
                'success'        => true,
                'nights'         => $nights,
                'rate_per_night' => $rate_per_night,
                'room_charge'    => $room_charge
            ];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

  
    public function aggregateDeptCharges($folio_id) {
        try {
            $stmt = $this->db->prepare(
                "SELECT item_type, SUM(total) as total
                 FROM folio_items
                 WHERE folio_id = ?
                 GROUP BY item_type"
            );
            $stmt->execute([$folio_id]);
            $charges = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $aggregated = [];
            foreach ($charges as $charge) {
                $aggregated[$charge['item_type']] = floatval($charge['total']);
            }

            return [
                'success'               => true,
                'charges_by_department' => $aggregated,
                'total_charges'         => array_sum(array_column($charges, 'total'))
            ];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    
    public function calculateTaxesAndLevies($subtotal, $guest_id, $nights) {
        try {
            $occupants         = 2;
            $city_tax_rate     = 0.10;
            $tourism_levy_rate = 0.05;

            $city_tax      = $subtotal * $city_tax_rate;
           $tourism_levy = $subtotal * $tourism_levy_rate;
            $total_taxes   = $city_tax + $tourism_levy;

            return [
                'success'       => true,
                'city_tax'      => round($city_tax, 2),
                'tourism_levy'  => round($tourism_levy, 2),
                'total_taxes'   => round($total_taxes, 2),
                'breakdown'     => [
                    ['type' => 'City Tax (10%)',      'amount' => round($city_tax, 2)],
                    ['type' => 'Tourism Levy (5%)',   'amount' => round($tourism_levy, 2)]
                ]
            ];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    
    public function generateConsolidatedFolio($reservation_id) {
        try {
           
            $stmt = $this->db->prepare(
                "SELECT f.folio_id, f.guest_id
                 FROM folios f
                 WHERE f.reservation_id = ?
                 LIMIT 1"
            );
            $stmt->execute([$reservation_id]);
            $folio = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$folio) {
                
                $stmt = $this->db->prepare(
                    "SELECT guest_id FROM reservations WHERE reservation_id = ?"
                );
                $stmt->execute([$reservation_id]);
                $res = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$res) {
                    return ['success' => false, 'error' => 'Reservation not found'];
                }

              
                $stmt = $this->db->prepare(
                    "INSERT INTO folios (reservation_id, guest_id, status)
                     VALUES (?, ?, 'Open')"
                );
                $stmt->execute([$reservation_id, $res['guest_id']]);

                $folio = [
                    'folio_id' => $this->db->lastInsertId(),
                    'guest_id' => $res['guest_id']
                ];
            }
            // ──────────────────────────────────────────────────────────────────

            $folio_id = $folio['folio_id'];
            $guest_id = $folio['guest_id'];

           
            $stmt = $this->db->prepare(
                "SELECT * FROM folio_items WHERE folio_id = ? ORDER BY item_type, posted_at"
            );
            $stmt->execute([$folio_id]);
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

            
            $roomCharges = $this->updateRoomCharges($reservation_id);
            if ($roomCharges['success']) {
                
                $hasRoomCharge = false;
                foreach ($items as $item) {
                    if ($item['item_type'] === 'RoomRate') {
                        $hasRoomCharge = true;
                        break;
                    }
                }

                if (!$hasRoomCharge) {
                    $stmt = $this->db->prepare(
                        "INSERT INTO folio_items
                            (folio_id, description, quantity, unit_rate, total, item_type, posted_by)
                         VALUES (?, ?, 1, ?, ?, 'RoomRate', 1)"
                    );
                    $stmt->execute([
                        $folio_id,
                        "Room Charge — " . $roomCharges['nights'] . " night(s) @ " . $roomCharges['rate_per_night'],
                        $roomCharges['rate_per_night'],
                        $roomCharges['room_charge']
                    ]);

                    $items[] = [
                        'description' => "Room Charge",
                        'amount'      => $roomCharges['room_charge'],
                        'item_type'   => 'RoomRate'
                    ];
                }
            }

            
            $deptCharges = $this->aggregateDeptCharges($folio_id);

           
            $subtotal  = $deptCharges['total_charges'];
            $taxesData = $this->calculateTaxesAndLevies(
                $subtotal,
                $guest_id,
                $roomCharges['nights'] ?? 1
            );

            
            $hasTax = false;
            foreach ($items as $item) {
                if ($item['item_type'] === 'Tax') { $hasTax = true; break; }
            }

            if ($taxesData['success'] && !$hasTax) {
                $stmt = $this->db->prepare(
                    "INSERT INTO folio_items
                        (folio_id, description, quantity, unit_rate, total, item_type, posted_by)
                     VALUES (?, ?, 1, ?, ?, 'Tax', 1)"
                );
                foreach ($taxesData['breakdown'] as $tax) {
                    $stmt->execute([
                        $folio_id,
                        $tax['type'],
                        $tax['amount'],
                        $tax['amount']
                    ]);
                }
            }

            
            $stmt = $this->db->prepare(
                "SELECT first_name, last_name, email FROM guests WHERE guest_id = ?"
            );
            $stmt->execute([$guest_id]);
            $guest = $stmt->fetch(PDO::FETCH_ASSOC);

            $grand_total = $subtotal + ($taxesData['success'] ? $taxesData['total_taxes'] : 0);

            return [
                'success'        => true,
                'folio_id'       => $folio_id,
                'reservation_id' => $reservation_id,
                'guest'          => $guest,
                'items'          => [
                    'room_charges'       => $roomCharges['success'] ? $roomCharges['room_charge'] : 0,
                    'department_charges' => $deptCharges['charges_by_department'],
                    'taxes_and_levies'   => $taxesData['success'] ? $taxesData['breakdown'] : []
                ],
                'subtotal'       => round($subtotal, 2),
                'taxes_total'    => $taxesData['success'] ? $taxesData['total_taxes'] : 0,
                'grand_total'    => round($grand_total, 2),
                'generated_at'   => date('Y-m-d H:i:s')
            ];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
}


if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reservation_id'])) {
    header('Content-Type: application/json');
    $controller = new ConsolidatedFolioController();
    echo json_encode($controller->generateConsolidatedFolio(intval($_POST['reservation_id'])));
    exit;
}
