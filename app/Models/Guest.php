<?php

require_once __DIR__ . '/../../config/Database.php';

class Guest
{
    private PDO $db;

   
    const TIER_THRESHOLDS = [
        'Platinum' => 10000,
        'Gold'     => 5000,
        'Silver'   => 2000,
        'Bronze'   => 0,
    ];

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    public function create(array $data): int
    {
        
        $existing = $this->getByEmail(trim($data['email']));
        if ($existing) {
            return (int)$existing['guest_id'];   
        }

        $stmt = $this->db->prepare(
            "INSERT INTO guests
                (first_name, last_name, email, phone, nationality,
                 date_of_birth, id_type, id_number, photo_path)
             VALUES
                (:first_name, :last_name, :email, :phone, :nationality,
                 :date_of_birth, :id_type, :id_number, :photo_path)"
        );
        $stmt->execute([
            ':first_name'    => trim($data['first_name']),
            ':last_name'     => trim($data['last_name']),
            ':email'         => trim($data['email']),
            ':phone'         => $data['phone']         ?? null,
            ':nationality'   => $data['nationality']   ?? null,
            ':date_of_birth' => $data['date_of_birth'] ?: null,
            ':id_type'       => $data['id_type']       ?? null,
            ':id_number'     => $data['id_number']     ?? null,
            ':photo_path'    => $data['photo_path']    ?? null,
        ]);
        return (int)$this->db->lastInsertId();
    }

 
    public function getByEmail(string $email): array|false
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM guests WHERE email = :email AND is_anonymised = 0 LIMIT 1"
        );
        $stmt->execute([':email' => $email]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

   
    public function getAll(array $filters = [], int $page = 1, int $perPage = 20): array
    {
        $sql    = "SELECT guest_id, first_name, last_name, email, phone,
                          loyalty_tier, vip_flag, ltv, total_nights, visit_count,
                          photo_path, created_at, is_anonymised
                   FROM   guests
                   WHERE  1=1";
        $params = [];

        if (!empty($filters['q'])) {
            $sql .= " AND (first_name LIKE :q  OR last_name LIKE :q2
                       OR  email      LIKE :q3 OR phone     LIKE :q4
                       OR  id_number  LIKE :q5)";
            $like          = $filters['q'] . '%';   
            $params[':q']  = $like;
            $params[':q2'] = $like;
            $params[':q3'] = '%' . $filters['q'] . '%';  
            $params[':q4'] = $like;
            $params[':q5'] = $like;
        }

        $allowed = ['ltv', 'created_at', 'last_name', 'total_nights'];
        $sort    = in_array($filters['sort'] ?? '', $allowed) ? $filters['sort'] : 'created_at';
        $order   = strtoupper($filters['order'] ?? 'DESC') === 'ASC' ? 'ASC' : 'DESC';
        $sql    .= " ORDER BY {$sort} {$order}";

        $offset  = ($page - 1) * $perPage;
        $sql    .= " LIMIT :lim OFFSET :off";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $k => $v) $stmt->bindValue($k, $v);
        $stmt->bindValue(':lim', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':off', $offset,  PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

   
    public function countAll(array $filters = []): int
    {
        $sql    = "SELECT COUNT(*) FROM guests WHERE 1=1";
        $params = [];

        if (!empty($filters['q'])) {
            $sql .= " AND (first_name LIKE :q  OR last_name LIKE :q2
                       OR  email      LIKE :q3 OR phone     LIKE :q4
                       OR  id_number  LIKE :q5)";
            $like          = $filters['q'] . '%';
            $params[':q']  = $like;
            $params[':q2'] = $like;
            $params[':q3'] = '%' . $filters['q'] . '%';
            $params[':q4'] = $like;
            $params[':q5'] = $like;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    
    public function getById(int $id): array|false
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM guests WHERE guest_id = :id"
        );
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

   
    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE guests SET
                first_name    = :first_name,
                last_name     = :last_name,
                email         = :email,
                phone         = :phone,
                nationality   = :nationality,
                date_of_birth = :date_of_birth,
                id_type       = :id_type,
                id_number     = :id_number
             WHERE guest_id = :id"
        );
        return $stmt->execute([
            ':first_name'    => trim($data['first_name']),
            ':last_name'     => trim($data['last_name']),
            ':email'         => trim($data['email']),
            ':phone'         => $data['phone']         ?? null,
            ':nationality'   => $data['nationality']   ?? null,
            ':date_of_birth' => $data['date_of_birth'] ?: null,
            ':id_type'       => $data['id_type']       ?? null,
            ':id_number'     => $data['id_number']     ?? null,
            ':id'            => $id,
        ]);
    }

    
    public function delete(int $guestId): bool
    {
       
        $this->db->prepare("DELETE FROM guest_preferences WHERE guest_id = :gid")
            ->execute([':gid' => $guestId]);
        $this->db->prepare("DELETE FROM special_dates WHERE guest_id = :gid")
            ->execute([':gid' => $guestId]);
        return $this->db->prepare("DELETE FROM guests WHERE guest_id = :gid")
            ->execute([':gid' => $guestId]);
    }

    
    public function deleteAll(): bool
    {
        $this->db->exec("DELETE FROM guest_preferences");
        $this->db->exec("DELETE FROM special_dates");
        $this->db->exec("DELETE FROM guests");
        return true;
    }

   
    public function savePhoto(int $guestId, array $file): string|false
    {
        $uploadDir   = __DIR__ . '/../../uploads/guests/';
        $allowedMime = ['image/jpeg', 'image/png', 'image/webp'];

        if ($file['error'] !== UPLOAD_ERR_OK)       return false;
        if (!in_array($file['type'], $allowedMime)) return false;
        if ($file['size'] > 2 * 1024 * 1024)        return false;

        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

        $ext      = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $filename = 'guest_' . $guestId . '_' . time() . '.' . $ext;

        if (!move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) return false;

        $path = 'uploads/guests/' . $filename;
        $this->db->prepare("UPDATE guests SET photo_path = :path WHERE guest_id = :gid")
            ->execute([':path' => $path, ':gid' => $guestId]);
        return $path;
    }

   
    public function getStayHistory(int $guestId): array
    {
        $stmt = $this->db->prepare(
            "SELECT r.reservation_id,
                    r.state,
                    r.arrival_date,
                    r.departure_date,
                    rm.room_number,
                    rm.room_type,
                    COALESCE(f.folio_id, 0)        AS folio_id,
                    COALESCE(f.total_amount, 0)    AS total_amount,
                    COALESCE(f.total_paid, 0)      AS total_paid,
                    COALESCE(f.outstanding_balance, 0) AS outstanding_balance,
                    COALESCE(f.status, 'N/A')      AS folio_status,
                    DATEDIFF(r.departure_date, r.arrival_date) AS nights
             FROM   reservations r
             JOIN   rooms  rm ON rm.room_id       = r.room_id
             LEFT JOIN folios f ON f.reservation_id = r.reservation_id
             WHERE  r.guest_id = :gid
             ORDER  BY r.arrival_date DESC"
        );
        $stmt->execute([':gid' => $guestId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

 
    public function getFolioItems(int $folioId): array
    {
        $stmt = $this->db->prepare(
            "SELECT fi.line_id,
                    fi.description,
                    fi.quantity,
                    fi.unit_rate,
                    fi.total,
                    fi.item_type,
                    fi.is_voided,
                    fi.posted_at,
                    u.full_name AS posted_by_name
             FROM   folio_items fi
             LEFT JOIN users u ON u.user_id = fi.posted_by
             WHERE  fi.folio_id = :fid
             ORDER  BY fi.posted_at ASC"
        );
        $stmt->execute([':fid' => $folioId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    public function recalculateLoyalty(int $guestId): void
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(r.reservation_id)                                       AS visits,
                    COALESCE(SUM(DATEDIFF(r.departure_date, r.arrival_date)), 0)  AS nights,
                    COALESCE(SUM(f.total_amount), 0)                              AS total_spent
             FROM   reservations r
             LEFT JOIN folios f ON f.reservation_id = r.reservation_id
             WHERE  r.guest_id = :gid
               AND r.state IN ('CheckedIn','CheckedOut','FolioClosed')"
        );
        $stmt->execute([':gid' => $guestId]);
        $agg = $stmt->fetch(PDO::FETCH_ASSOC);

        $visits = (int)   ($agg['visits']      ?? 0);
        $nights = (int)   ($agg['nights']       ?? 0);
        $ltv    = (float) ($agg['total_spent']  ?? 0);
        $adr    = $nights > 0 ? round($ltv / $nights, 2) : 0.00;

       
        $tier = 'Bronze';
        foreach (self::TIER_THRESHOLDS as $t => $min) {
            if ($ltv >= $min) {
                $tier = $t;
                break;
            }
        }

      
        $ts = $this->db->prepare(
            "SELECT setting_value FROM hotel_settings
             WHERE  setting_key = 'vip_ltv_threshold' LIMIT 1"
        );
        $ts->execute();
        $threshold = (float)($ts->fetchColumn() ?: 3000);
        $vip = ($ltv >= $threshold) ? 1 : 0;

        $this->db->prepare(
            "UPDATE guests SET
                ltv = :ltv, total_nights = :nights, visit_count = :visits,
                avg_daily_rate = :adr, loyalty_tier = :tier, vip_flag = :vip
             WHERE guest_id = :gid"
        )->execute([
            ':ltv'    => $ltv,
            ':nights' => $nights,
            ':visits' => $visits,
            ':adr'    => $adr,
            ':tier'   => $tier,
            ':vip'    => $vip,
            ':gid'    => $guestId,
        ]);
    }

  
    public function blacklist(int $guestId, string $reason, int $actorId): bool
    {
        return $this->db->prepare(
            "INSERT INTO guest_preferences
                (guest_id, category, value, severity, recorded_by)
             VALUES (:gid, 'Blacklist', :reason, 'Requirement', :actor)"
        )->execute([':gid' => $guestId, ':reason' => $reason, ':actor' => $actorId]);
    }

    public function removeBlacklist(int $guestId): bool
    {
        return $this->db->prepare(
            "DELETE FROM guest_preferences WHERE guest_id = :gid AND category = 'Blacklist'"
        )->execute([':gid' => $guestId]);
    }

    public function isBlacklisted(int $guestId): bool
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM guest_preferences
             WHERE  guest_id = :gid AND category = 'Blacklist'"
        );
        $stmt->execute([':gid' => $guestId]);
        return (int)$stmt->fetchColumn() > 0;
    }

  
    public function getPreferences(int $guestId): array
    {
        $stmt = $this->db->prepare(
            "SELECT preference_id, category, value, severity, recorded_at
             FROM   guest_preferences
             WHERE  guest_id = :gid AND category != 'Blacklist'
             ORDER  BY severity DESC, recorded_at DESC"
        );
        $stmt->execute([':gid' => $guestId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function addPreference(
        int $guestId,
        string $category,
        string $value,
        string $severity,
        int $actorId
    ): int {
        $stmt = $this->db->prepare(
            "INSERT INTO guest_preferences
                (guest_id, category, value, severity, recorded_by)
             VALUES (:gid, :cat, :val, :sev, :actor)"
        );
        $stmt->execute([
            ':gid'   => $guestId,
            ':cat'   => $category,
            ':val'   => $value,
            ':sev'   => $severity,
            ':actor' => $actorId,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function deletePreference(int $prefId): bool
    {
        return $this->db->prepare(
            "DELETE FROM guest_preferences WHERE preference_id = :pid"
        )->execute([':pid' => $prefId]);
    }

  
    public function getSpecialDates(int $guestId): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM special_dates WHERE guest_id = :gid ORDER BY month, day"
        );
        $stmt->execute([':gid' => $guestId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function addSpecialDate(
        int $guestId,
        string $type,
        int $month,
        int $day,
        string $label,
        int $actorId
    ): int {
        $stmt = $this->db->prepare(
            "INSERT INTO special_dates
                (guest_id, date_type, month, day, label, recorded_by)
             VALUES (:gid, :type, :month, :day, :label, :actor)"
        );
        $stmt->execute([
            ':gid'   => $guestId,
            ':type'  => $type,
            ':month' => $month,
            ':day'   => $day,
            ':label' => $label,
            ':actor' => $actorId,
        ]);
        return (int)$this->db->lastInsertId();
    }

   
    public function sendVIPNotification(
        int $guestId,
        int $reservationId,
        string $guestName
    ): void {
        $stmt = $this->db->prepare(
            "SELECT user_id FROM users
             WHERE  role IN ('FrontDesk','Manager') AND is_active = 1"
        );
        $stmt->execute();
        $recipients = $stmt->fetchAll(PDO::FETCH_COLUMN);

        $ins = $this->db->prepare(
            "INSERT INTO notifications
                (recipient_id, title, message, type, related_type, related_id)
             VALUES (:uid, :title, :msg, 'VIPArrival', 'reservation', :rid)"
        );
        foreach ($recipients as $uid) {
            $ins->execute([
                ':uid'   => $uid,
                ':title' => 'VIP Guest Arriving',
                ':msg'   => "VIP guest {$guestName} has reservation #{$reservationId}. Ensure personalised setup.",
                ':rid'   => $reservationId,
            ]);
        }
    }

  
    public function anonymise(int $guestId): bool
    {
        return $this->db->prepare(
            "UPDATE guests SET
                first_name    = 'ANONYMISED',
                last_name     = :hash,
                email         = :email_hash,
                phone         = NULL,
                nationality   = NULL,
                date_of_birth = NULL,
                id_type       = NULL,
                id_number     = NULL,
                photo_path    = NULL,
                is_anonymised = 1,
                anonymised_at = NOW()
             WHERE guest_id = :gid AND is_anonymised = 0"
        )->execute([
            ':hash'       => 'G-' . hash('crc32',   $guestId . 'pms'),
            ':email_hash' => 'anon_' . hash('sha256', $guestId . 'pms') . '@deleted.invalid',
            ':gid'        => $guestId,
        ]);
    }
}
