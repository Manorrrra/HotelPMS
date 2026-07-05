<?php
 
class PaymentController {
    private PDO $db;
 
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
 
    public function fetchExchangeRate($currency_code) {
        $stmt = $this->db->prepare(
            "SELECT rate AS exchange_rate, rate_date
             FROM exchange_rates
             WHERE currency = ? AND rate_date <= CURDATE()
             ORDER BY rate_date DESC LIMIT 1"
        );
        $stmt->execute([$currency_code]);
        $rate = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$rate) {
            return ['success' => false, 'error' => 'Exchange rate not found'];
        }
        return [
            'success'        => true,
            'currency_code'  => $currency_code,
            'exchange_rate'  => floatval($rate['exchange_rate']),
            'effective_date' => $rate['rate_date']
        ];
    }
 
    public function convertFolioBalance($folio_id, $currency_code) {
        $stmt = $this->db->prepare(
            "SELECT SUM(total) as total FROM folio_items WHERE folio_id = ? AND is_voided = 0"
        );
        $stmt->execute([$folio_id]);
        $result      = $stmt->fetch(PDO::FETCH_ASSOC);
        $balance_egp = floatval($result['total'] ?? 0);
 
        $rateData = $this->fetchExchangeRate($currency_code);
        if (!$rateData['success']) {
            return $rateData;
        }
 
        if ($currency_code === 'EGP') {
            $converted_amount = $balance_egp;
        } else {
            $converted_amount = $balance_egp / $rateData['exchange_rate'];
        }
 
        return [
            'success'          => true,
            'balance_usd'      => $balance_egp,
            'currency_code'    => $currency_code,
            'exchange_rate'    => $rateData['exchange_rate'],
            'converted_amount' => round($converted_amount, 2)
        ];
    }
 
    public function processMultiCurrencyPayment($folio_id, $currency_code, $processed_by) {
        try {
            // Step 1: Convert balance
            $conversion = $this->convertFolioBalance($folio_id, $currency_code);
            if (!$conversion['success']) {
                return $conversion;
            }
            $base_amount = $conversion['balance_usd'];
 
            
            $stmt = $this->db->prepare(
                "INSERT INTO payments
                    (folio_id, amount_foreign, currency, exchange_rate_snapshot,
                     rate_date, base_currency_equivalent, payment_method, processed_by)
                 VALUES (?, ?, ?, ?, CURDATE(), ?, 'Cash', ?)"
            );
            $stmt->execute([
                $folio_id,
                $conversion['converted_amount'],
                $currency_code,
                $conversion['exchange_rate'],
                $base_amount,
                $processed_by
            ]);
            $payment_id = $this->db->lastInsertId();
 
            
            $this->db->prepare(
                "UPDATE folios SET
                    total_amount = (
                        SELECT COALESCE(SUM(total), 0)
                        FROM folio_items
                        WHERE folio_id = ? AND is_voided = 0
                    ),
                    total_paid = (
                        SELECT COALESCE(SUM(base_currency_equivalent), 0)
                        FROM payments
                        WHERE folio_id = ?
                    ),
                    outstanding_balance = 0,
                    status    = 'Closed',
                    closed_at = NOW()
                 WHERE folio_id = ?"
            )->execute([$folio_id, $folio_id, $folio_id]);
 
         
            $stmt = $this->db->prepare(
                "SELECT f.guest_id, f.reservation_id,
                        r.arrival_date, r.departure_date,
                        DATEDIFF(r.departure_date, r.arrival_date) as nights,
                        CONCAT(g.first_name,' ',g.last_name) AS guest_name
                 FROM folios f
                 JOIN reservations r ON f.reservation_id = r.reservation_id
                 JOIN guests g ON f.guest_id = g.guest_id
                 WHERE f.folio_id = ?"
            );
            $stmt->execute([$folio_id]);
            $folioData = $stmt->fetch(PDO::FETCH_ASSOC);
 
            if ($folioData) {
             
                $this->db->prepare(
                    "UPDATE reservations SET state = 'CheckedOut' WHERE reservation_id = ?"
                )->execute([$folioData['reservation_id']]);
 
                
                require_once __DIR__ . '/../Models/Guest.php';
                (new Guest())->recalculateLoyalty($folioData['guest_id']);
 
                
                require_once __DIR__ . '/../Models/Notification.php';
                (new Notification())->sendPaymentAlert(
                    $folioData['reservation_id'],
                    $folioData['guest_name'],
                    $base_amount
                );
            }
 
            return [
                'success'         => true,
                'message'         => 'Payment processed successfully',
                'payment_id'      => $payment_id,
                'payment_details' => [
                    'currency'         => $currency_code,
                    'exchange_rate'    => $conversion['exchange_rate'],
                    'original_amount'  => $base_amount,
                    'converted_amount' => $conversion['converted_amount']
                ]
            ];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
 
    public function getAvailableCurrencies() {
        $stmt = $this->db->query(
            "SELECT DISTINCT currency AS currency_code FROM exchange_rates
             WHERE rate_date <= CURDATE()
             ORDER BY currency_code"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
 
if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $controller = new PaymentController();
    try {
        $action = $_POST['action'];
        if ($action === 'process_payment') {
            echo json_encode($controller->processMultiCurrencyPayment(
                intval($_POST['folio_id']   ?? 0),
                $_POST['currency_code']      ?? 'EGP',
                $_SESSION['user_id']         ?? 1
            ));
        } elseif ($action === 'convert_balance') {
            echo json_encode($controller->convertFolioBalance(
                intval($_POST['folio_id']   ?? 0),
                $_POST['currency_code']      ?? 'EGP'
            ));
        } else {
            echo json_encode(['success' => false, 'error' => 'Unknown action']);
        }
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}