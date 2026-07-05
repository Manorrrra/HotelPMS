<?php

require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../Models/Guest.php';
require_once __DIR__ . '/../Models/AuditLog.php';

class GuestController
{
    private Guest $guestModel;

    public function __construct()
    {
        $this->guestModel = new Guest();
    }

  
    public function handleRequest(): void
    {
        require_once __DIR__ . '/../../middleware/auth.php';
        requireAuth(['Manager', 'FrontDesk', 'SalesManager']);

        $action = $_GET['action'] ?? 'index';

        match ($action) {
            'index'        => $this->index(),
            'create'       => $this->showCreateForm(),
            'store'        => $this->store(),
            'edit'         => $this->showEditForm((int)($_GET['id'] ?? 0)),
            'update'       => $this->update((int)($_POST['guest_id'] ?? 0)),
            'profile'      => $this->profile((int)($_GET['id'] ?? 0)),
            'blacklist'    => $this->blacklist(),
            'unblacklist'  => $this->unblacklist(),
            'add_pref'     => $this->addPreference(),
            'del_pref'     => $this->deletePreference(),
            'upload_photo' => $this->uploadPhoto(),
            'anonymise'    => $this->anonymise(),
            'recalc'       => $this->recalcLoyalty(),
            'add_date'     => $this->addSpecialDate(),
            'delete_one'   => $this->deleteOne(),      
            'delete_all'   => $this->deleteAll(),       
            'folio_items'  => $this->folioItems(),      
            default        => $this->index(),
        };
    }


    private function index(): void
    {
        $filters = [
            'q'     => $_GET['q']     ?? '',
            'sort'  => $_GET['sort']  ?? 'created_at',
            'order' => $_GET['order'] ?? 'DESC',
        ];
        $page    = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 20;

        $guests = $this->guestModel->getAll($filters, $page, $perPage);
        $total  = $this->guestModel->countAll($filters);
        $pages  = (int)ceil($total / $perPage);

        require __DIR__ . '/../Views/guest/index.php';
        exit;
    }

  
    private function showCreateForm(): void
    {
        $guest  = null;
        $errors = [];
        require __DIR__ . '/../Views/guest/form.php';
        exit;
    }

    
    private function store(): void
    {
        $errors = $this->validateForm($_POST);

        if (!empty($errors)) {
            $guest = $_POST;                       
            require __DIR__ . '/../Views/guest/form.php';
            exit;
        }

        $guestId = $this->guestModel->create($_POST);

       
        if (!empty($_FILES['photo']['name'])) {
            $this->guestModel->savePhoto($guestId, $_FILES['photo']);
        }

        AuditLog::log(
            actorId: $_SESSION['user_id'],
            action: 'CREATE_GUEST',
            entityType: 'guest',
            entityId: $guestId,
            newValue: [
                'name'  => $_POST['first_name'] . ' ' . $_POST['last_name'],
                'email' => $_POST['email'],
            ]
        );

        header('Location: ?module=guests&action=profile&id=' . $guestId . '&msg=created');
        exit;
    }

   
    private function showEditForm(int $id): void
    {
        $guest = $this->guestModel->getById($id);
        if (!$guest) {
            header('Location: ?module=guests&action=index&err=notfound');
            exit;
        }
        $errors = [];
        header('Location: ?module=guests&action=profile&id=' . $id);
        exit;
    }

  
    private function update(int $id): void
    {
        $guest = $this->guestModel->getById($id);
        if (!$guest) {
            header('Location: ?module=guests&action=index&err=notfound');
            exit;
        }

        $errors = $this->validateForm($_POST, editing: true);
        if (!empty($errors)) {
            $guest = array_merge($guest, $_POST, ['guest_id' => $id]);
            require __DIR__ . '/../Views/guest/form.php';
            exit;
        }

        $old = $guest;
        $this->guestModel->update($id, $_POST);

        if (!empty($_FILES['photo']['name'])) {
            $this->guestModel->savePhoto($id, $_FILES['photo']);
        }

        AuditLog::log(
            actorId: $_SESSION['user_id'],
            action: 'UPDATE_GUEST',
            entityType: 'guest',
            entityId: $id,
            oldValue: ['name' => $old['first_name'] . ' ' . $old['last_name']],
            newValue: ['name' => $_POST['first_name'] . ' ' . $_POST['last_name']]
        );

        header('Location: ?module=guests&action=profile&id=' . $id . '&msg=updated');
        exit;
    }

 
    private function profile(int $id): void
    {
        $guest = $this->guestModel->getById($id);
        if (!$guest) {
            header('Location: ?module=guests&action=index&err=notfound');
            exit;
        }

        $history       = $this->guestModel->getStayHistory($id);
        $preferences   = $this->guestModel->getPreferences($id);
        $specialDates  = $this->guestModel->getSpecialDates($id);
        $isBlacklisted = $this->guestModel->isBlacklisted($id);

       
        $folioItemsMap = [];
        foreach ($history as $stay) {
            if (!empty($stay['folio_id']) && $stay['folio_id'] > 0) {
                $folioItemsMap[$stay['reservation_id']] =
                    $this->guestModel->getFolioItems((int)$stay['folio_id']);
            }
        }

        
        $tierThresholds = Guest::TIER_THRESHOLDS;

        require __DIR__ . '/../Views/guest/profile.php';
        exit;
    }
    private function blacklist(): void
    {
        requireAuth(['Manager', 'FrontDesk']);

        $guestId = (int)($_POST['guest_id'] ?? 0);
        $reason  = trim($_POST['reason']   ?? '');

        if (!$guestId || empty($reason)) {
            header('Location: ?module=guests&action=profile&id=' . $guestId . '&err=missing_reason');
            exit;
        }

        $this->guestModel->blacklist($guestId, $reason, $_SESSION['user_id']);

        AuditLog::log(
            actorId: $_SESSION['user_id'],
            action: 'BLACKLIST_GUEST',
            entityType: 'guest',
            entityId: $guestId,
            newValue: ['reason' => $reason]
        );

        header('Location: ?module=guests&action=profile&id=' . $guestId . '&msg=blacklisted');
        exit;
    }
    private function unblacklist(): void
    {
        requireAuth(['Manager']);

        $guestId = (int)($_POST['guest_id'] ?? 0);
        $this->guestModel->removeBlacklist($guestId);

        AuditLog::log(
            actorId: $_SESSION['user_id'],
            action: 'UNBLACKLIST_GUEST',
            entityType: 'guest',
            entityId: $guestId
        );

        header('Location: ?module=guests&action=profile&id=' . $guestId . '&msg=unblacklisted');
        exit;
    }

    
    private function addPreference(): void
    {
        $guestId  = (int)($_POST['guest_id']  ?? 0);
        $category = trim($_POST['category']   ?? '');
        $value    = trim($_POST['value']      ?? '');
        $severity = $_POST['severity']         ?? 'Preference';

        if ($guestId && $category && $value) {
            $this->guestModel->addPreference(
                $guestId,
                $category,
                $value,
                $severity,
                $_SESSION['user_id']
            );
        }

        header('Location: ?module=guests&action=profile&id=' . $guestId . '&msg=pref_added');
        exit;
    }

    private function deletePreference(): void
    {
        $prefId  = (int)($_GET['pref_id']  ?? 0);
        $guestId = (int)($_GET['guest_id'] ?? 0);

        $this->guestModel->deletePreference($prefId);

        header('Location: ?module=guests&action=profile&id=' . $guestId . '&msg=pref_deleted');
        exit;
    }

   
    private function uploadPhoto(): void
    {
        $guestId = (int)($_POST['guest_id'] ?? 0);

        if (empty($_FILES['photo']['name'])) {
            header('Location: ?module=guests&action=profile&id=' . $guestId . '&err=no_photo');
            exit;
        }

        $path = $this->guestModel->savePhoto($guestId, $_FILES['photo']);

        if ($path === false) {
            header('Location: ?module=guests&action=profile&id=' . $guestId . '&err=upload_failed');
            exit;
        }

        AuditLog::log(
            actorId: $_SESSION['user_id'],
            action: 'UPLOAD_GUEST_PHOTO',
            entityType: 'guest',
            entityId: $guestId,
            newValue: ['path' => $path]
        );

        header('Location: ?module=guests&action=profile&id=' . $guestId . '&msg=photo_uploaded');
        exit;
    }

   
    private function anonymise(): void
    {
        requireAuth(['Manager']);

        $guestId = (int)($_POST['guest_id'] ?? 0);
        $confirm = $_POST['confirm']         ?? '';

        if ($confirm !== 'ANONYMISE') {
            header('Location: ?module=guests&action=profile&id=' . $guestId . '&err=confirm_mismatch');
            exit;
        }

        $this->guestModel->anonymise($guestId);

        AuditLog::log(
            actorId: $_SESSION['user_id'],
            action: 'GDPR_ANONYMISE',
            entityType: 'guest',
            entityId: $guestId,
            newValue: ['note' => 'Anonymised per GDPR request. Financial records retained.']
        );

        
        header('Location: ?module=guests&action=profile&id=' . $guestId . '&msg=anonymised');
        exit;
    }
    private function recalcLoyalty(): void
    {
        $guestId = (int)($_POST['guest_id'] ?? 0);
        $this->guestModel->recalculateLoyalty($guestId);

        header('Location: ?module=guests&action=profile&id=' . $guestId . '&msg=recalculated');
        exit;
    }

   
    private function addSpecialDate(): void
    {
        $guestId = (int)($_POST['guest_id'] ?? 0);
        $type    = $_POST['date_type']       ?? 'Birthday';
        $month   = (int)($_POST['month']    ?? 0);
        $day     = (int)($_POST['day']      ?? 0);
        $label   = trim($_POST['label']     ?? '');

        if ($guestId && $month >= 1 && $month <= 12 && $day >= 1 && $day <= 31) {
            $this->guestModel->addSpecialDate(
                $guestId,
                $type,
                $month,
                $day,
                $label,
                $_SESSION['user_id']
            );
        }

        header('Location: ?module=guests&action=profile&id=' . $guestId . '&msg=date_added');
        exit;
    }

    private function deleteOne(): void
    {
        requireAuth(['Manager']);

        $guestId = (int)($_POST['guest_id'] ?? 0);

        if (!$guestId) {
            header('Location: ?module=guests&action=index&err=missing_id');
            exit;
        }

        $this->guestModel->delete($guestId);

        AuditLog::log(
            actorId: $_SESSION['user_id'],
            action: 'DELETE_GUEST',
            entityType: 'guest',
            entityId: $guestId
        );

        header('Location: ?module=guests&action=index&msg=deleted');
        exit;
    }
    private function deleteAll(): void
    {
        requireAuth(['Manager']);

        $confirm = $_POST['confirm'] ?? '';

        if ($confirm !== 'DELETE_ALL') {
            header('Location: ?module=guests&action=index&err=confirm_mismatch');
            exit;
        }

        $this->guestModel->deleteAll();

        AuditLog::log(
            actorId: $_SESSION['user_id'],
            action: 'DELETE_ALL_GUESTS',
            entityType: 'guest',
            entityId: 0,
            newValue: ['note' => 'All guests deleted by manager']
        );

        header('Location: ?module=guests&action=index&msg=all_deleted');
        exit;
    }

    private function folioItems(): void
    {
        $folioId = (int)($_GET['folio_id'] ?? 0);
        header('Content-Type: application/json');
        echo json_encode($this->guestModel->getFolioItems($folioId));
        exit;
    }

   
    private function validateForm(array $data, bool $editing = false): array
    {
        $errors = [];

        if (empty(trim($data['first_name'] ?? ''))) $errors[] = 'First name is required.';
        if (empty(trim($data['last_name']  ?? ''))) $errors[] = 'Last name is required.';

        if (empty($data['email'])) {
            $errors[] = 'Email is required.';
        } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Invalid email address.';
        }

        if (!empty($data['date_of_birth'])) {
            $dob = DateTime::createFromFormat('Y-m-d', $data['date_of_birth']);
            if (!$dob || $dob > new DateTime()) {
                $errors[] = 'Invalid date of birth.';
            }
        }

        return $errors;
    }
}
