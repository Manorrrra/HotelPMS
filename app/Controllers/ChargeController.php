<?php


class ChargeController {
    private PDO $db; 

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
   

   
    public function verifyGuestStatus($room_id) {
        $stmt = $this->db->prepare(
            "SELECT r.reservation_id, r.guest_id, r.state 
             FROM reservations r 
             WHERE r.room_id = ? AND r.state = 'CheckedIn'"
        );
        $stmt->execute([$room_id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

   
    public function checkCreditLimit($guest_id, $amount) {
        $stmt = $this->db->prepare(
            "SELECT credit_limit FROM reservations 
 WHERE guest_id = ? AND state = 'CheckedIn' LIMIT 1"
        );
        $stmt->execute([$guest_id]);
        $guest = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$guest) {
            return ['valid' => false, 'message' => 'Guest not found'];
        }

        if ($guest['credit_limit'] < $amount) {
            return [
                'valid' => false,
                'message' => 'Credit limit exceeded',
                'available' => $guest['credit_limit'],
                'requested' => $amount
            ];
        }

        return ['valid' => true, 'available_credit' => $guest['credit_limit']];
    }

  
    public function postCharge($reservation_id, $guest_id, $description, $amount, $item_type, $posted_by) {
        try {
           
            $stmt = $this->db->prepare(
                "SELECT folio_id FROM folios WHERE reservation_id = ?"
            );
            $stmt->execute([$reservation_id]);
            $folio = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$folio) {
                $stmt = $this->db->prepare(
                    "INSERT INTO folios (reservation_id, guest_id) VALUES (?, ?)"
                );
                $stmt->execute([$reservation_id, $guest_id]);
                $folio_id = $this->db->lastInsertId();
            } else {
                $folio_id = $folio['folio_id'];
            }

            // Add charge
            $stmt = $this->db->prepare(
               "INSERT INTO folio_items (folio_id, description, quantity, unit_rate, total, item_type, posted_by)
                 VALUES ( ? , ? , 1, ?, ?, ?, ?)"
            );
            $stmt->execute([$folio_id, $description, $amount,$amount,$item_type, $posted_by]);

            
            $stmt = $this->db->prepare(
                "UPDATE guests SET credit_limit = credit_limit - ? WHERE guest_id = ?"
            );
            $stmt->execute([$amount, $guest_id]);

            return [
                'success' => true,
                'message' => 'Charge posted successfully',
                'folio_id' => $folio_id,
                'line_id' => $this->db->lastInsertId()
            ];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    
    public function postChargeToRoom($room_id, $description, $amount, $item_type, $posted_by) {
        
        $reservation = $this->verifyGuestStatus($room_id);
        if (!$reservation) {
            return ['success' => false, 'error' => 'Guest is not checked in'];
        }

        
        $creditCheck = $this->checkCreditLimit($reservation['guest_id'], $amount);
        if (!$creditCheck['valid']) {
            return ['success' => false, 'error' => $creditCheck['message']];
        }

        
        return $this->postCharge(
            $reservation['reservation_id'],
            $reservation['guest_id'],
            $description,
            $amount,
            $item_type,
            $posted_by
        );
    }
}


