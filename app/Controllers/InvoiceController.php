<?php

require_once $_SERVER['DOCUMENT_ROOT'] . '/HotelPMS/libs/fpdf/fpdf.php';

class InvoiceController {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function generatePDF($reservation_id) {
        
        $stmt = $this->db->prepare(
            "SELECT f.folio_id, f.guest_id, g.first_name, g.last_name, g.email,
                    ro.room_number, r.arrival_date, r.departure_date
             FROM folios f
             JOIN guests g ON f.guest_id = g.guest_id
             JOIN reservations r ON f.reservation_id = r.reservation_id
             JOIN rooms ro ON r.room_id = ro.room_id
             WHERE f.reservation_id = ?"
        );
        $stmt->execute([$reservation_id]);
        $folioData = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$folioData) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'No folio found']);
            return;
        }

       
        $stmt = $this->db->prepare(
            "SELECT line_id, description, quantity, unit_rate, total, item_type, posted_at
             FROM folio_items
             WHERE folio_id = ? AND is_voided = 0
             ORDER BY posted_at"
        );
        $stmt->execute([$folioData['folio_id']]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Build PDF
        $pdf = new FPDF();
        $pdf->AddPage();

        
        $pdf->SetFont('Arial', 'B', 18);
        $pdf->Cell(0, 10, 'HOTEL PMS', 0, 1, 'C');
        $pdf->SetFont('Arial', '', 10);
        $pdf->Cell(0, 6, 'Property Management System', 0, 1, 'C');
        $pdf->Ln(4);
        $pdf->SetDrawColor(201, 168, 76);
        $pdf->Line(10, $pdf->GetY(), 200, $pdf->GetY());
        $pdf->Ln(6);

        
        $pdf->SetFont('Arial', 'B', 11);
        $pdf->Cell(0, 7, 'INVOICE', 0, 1);
        $pdf->SetFont('Arial', '', 10);
        $pdf->Cell(95, 6, 'Guest: ' . $folioData['first_name'] . ' ' . $folioData['last_name'], 0, 0);
        $pdf->Cell(95, 6, 'Reservation #: ' . $reservation_id, 0, 1);
        $pdf->Cell(95, 6, 'Email: ' . $folioData['email'], 0, 0);
        $pdf->Cell(95, 6, 'Room: ' . $folioData['room_number'], 0, 1);
        $pdf->Cell(95, 6, 'Check-in: ' . $folioData['arrival_date'], 0, 0);
        $pdf->Cell(95, 6, 'Check-out: ' . $folioData['departure_date'], 0, 1);
        $pdf->Cell(0, 6, 'Date Issued: ' . date('Y-m-d'), 0, 1);
        $pdf->Ln(4);
        $pdf->Line(10, $pdf->GetY(), 200, $pdf->GetY());
        $pdf->Ln(6);

       
        $pdf->SetFillColor(20, 20, 20);
        $pdf->SetTextColor(201, 168, 76);
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->Cell(60, 8, 'Description', 1, 0, 'L', true);
        $pdf->Cell(35, 8, 'Type', 1, 0, 'C', true);
        $pdf->Cell(20, 8, 'Qty', 1, 0, 'C', true);
        $pdf->Cell(30, 8, 'Unit Rate', 1, 0, 'R', true);
        $pdf->Cell(30, 8, 'Total', 1, 1, 'R', true);

        $pdf->SetTextColor(0, 0, 0);
        $pdf->SetFont('Arial', '', 10);
        $grand_total = 0;

        foreach ($items as $item) {
            $pdf->Cell(60, 7, $item['description'], 1, 0, 'L');
            $pdf->Cell(35, 7, $item['item_type'], 1, 0, 'C');
            $pdf->Cell(20, 7, $item['quantity'], 1, 0, 'C');
            $pdf->Cell(30, 7, '$' . number_format($item['unit_rate'], 2), 1, 0, 'R');
            $pdf->Cell(30, 7, '$' . number_format($item['total'], 2), 1, 1, 'R');
            $grand_total += floatval($item['total']);
        }

      
        $pdf->Ln(2);
        $pdf->SetFont('Arial', 'B', 11);
        $pdf->Cell(145, 8, 'GRAND TOTAL', 1, 0, 'R');
        $pdf->Cell(30, 8, '$' . number_format($grand_total, 2), 1, 1, 'R');

       
        $pdf->Ln(10);
        $pdf->SetFont('Arial', 'I', 9);
        $pdf->SetTextColor(100, 100, 100);
        $pdf->Cell(0, 6, 'Thank you for staying with us. This is an official receipt.', 0, 1, 'C');
        $pdf->Cell(0, 6, 'Hotel PMS — Confidential Guest Document', 0, 1, 'C');

        $pdf->Output('I', 'invoice_' . $reservation_id . '.pdf');
    }
}