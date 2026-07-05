<?php
require_once __DIR__ . '/../../config/Database.php';

class Folio {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    
    public function createFolio($reservation_id, $guest_id) {
        $stmt = $this->db->prepare(
            "INSERT INTO folios (reservation_id, guest_id) VALUES (?, ?)"
        );
        $stmt->execute([$reservation_id, $guest_id]);
        return $this->db->lastInsertId();
    }

    
 public function addCharge($folio_id, $description, $amount, $posted_by, $item_type = 'room') {
    $stmt = $this->db->prepare(
        "INSERT INTO folio_items (folio_id, description, quantity, unit_rate, total, item_type, posted_by)
        VALUES (?, ?, 1, ?, ?, ?, ?)"
    );
    $stmt->execute([$folio_id, $description, $amount, $item_type, $posted_by]);
}
    
    public function getItems($folio_id) {
        $stmt = $this->db->prepare(
            "SELECT * FROM folio_items WHERE folio_id = ?"
        );
        $stmt->execute([$folio_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

   
    public function getFolioByReservation($reservation_id) {
        $stmt = $this->db->prepare(
            "SELECT * FROM folios WHERE reservation_id = ?"
        );
        $stmt->execute([$reservation_id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}