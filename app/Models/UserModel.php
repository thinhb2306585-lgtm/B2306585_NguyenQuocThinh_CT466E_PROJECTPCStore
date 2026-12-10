<?php

namespace App\Models;

use App\Config\Database;
use Exception;
use PDO;

class UserModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function authenticate(string $email, string $password): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM users WHERE LOWER(email) = LOWER(:email) AND is_active = TRUE LIMIT 1'
        );
        $stmt->execute([':email' => trim($email)]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            return null;
        }

        unset($user['password_hash']);
        return $user;
    }

    public function register(string $fullName, string $email, string $phone, string $password): ?array
    {
        $fullName = trim($fullName);
        $email = strtolower(trim($email));
        $phone = trim($phone);

        if ($fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
            throw new Exception('Vui lòng nhập đầy đủ họ tên, email hợp lệ và mật khẩu tối thiểu 6 ký tự.');
        }

        $check = $this->db->prepare('SELECT id FROM users WHERE LOWER(email) = LOWER(:email)');
        $check->execute([':email' => $email]);
        if ($check->fetch()) {
            return null;
        }

        $hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $this->db->prepare(
            'INSERT INTO users (full_name, email, password_hash, phone, role)
             VALUES (:name, :email, :hash, :phone, :role)
             RETURNING id, full_name, email, phone, role'
        );
        $stmt->execute([
            ':name'  => $fullName,
            ':email' => $email,
            ':hash'  => $hash,
            ':phone' => $phone,
            ':role'  => 'customer',
        ]);

        return $stmt->fetch() ?: null;
    }

    public function findOrCreateGoogleUser(string $email, string $fullName): array
    {
        $email = strtolower(trim($email));
        $fullName = trim($fullName);
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Email từ Google không hợp lệ.');
        }
        if ($fullName === '') {
            $fullName = explode('@', $email)[0];
        }

        $stmt = $this->db->prepare(
            'SELECT id, full_name, email, phone, role, is_active FROM users WHERE LOWER(email) = LOWER(:email) LIMIT 1'
        );
        $stmt->execute([':email' => $email]);
        $existing = $stmt->fetch();

        if ($existing) {
            if (empty($existing['is_active'])) {
                throw new Exception('Tài khoản của bạn đã bị khóa. Vui lòng liên hệ quản trị viên.');
            }
            unset($existing['is_active']);
            return $existing;
        }

        $randomPasswordHash = password_hash(bin2hex(random_bytes(24)), PASSWORD_BCRYPT);
        $ins = $this->db->prepare(
            'INSERT INTO users (full_name, email, password_hash, phone, role)
             VALUES (:name, :email, :hash, :phone, :role)
             RETURNING id, full_name, email, phone, role'
        );
        $ins->execute([
            ':name'  => mb_substr($fullName, 0, 120),
            ':email' => $email,
            ':hash'  => $randomPasswordHash,
            ':phone' => '',
            ':role'  => 'customer',
        ]);

        $created = $ins->fetch();
        if (!$created) {
            throw new Exception('Không thể tạo tài khoản từ Google lúc này.');
        }
        return $created;
    }

    public function getAddressesByUser(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM user_addresses WHERE user_id = :uid ORDER BY is_default DESC, id DESC'
        );
        $stmt->execute([':uid' => $userId]);
        return $stmt->fetchAll();
    }

    public function getDefaultAddress(int $userId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM user_addresses WHERE user_id = :uid ORDER BY is_default DESC, id DESC LIMIT 1'
        );
        $stmt->execute([':uid' => $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function formatFullAddress(?array $addr): string
    {
        if (!$addr) {
            return '';
        }
        $parts = array_filter([
            trim((string) ($addr['street_address'] ?? '')),
            trim((string) ($addr['ward'] ?? '')),
            trim((string) ($addr['district'] ?? '')),
            trim((string) ($addr['province'] ?? '')),
        ]);
        return implode(', ', $parts);
    }

    public function saveAddress(int $userId, array $data): void
    {
        $recipient = trim((string) ($data['recipient_name'] ?? ''));
        $phone     = trim((string) ($data['phone'] ?? ''));
        $province  = trim((string) ($data['province'] ?? ''));
        $district  = trim((string) ($data['district'] ?? ''));
        $ward      = trim((string) ($data['ward'] ?? ''));
        $street    = trim((string) ($data['street_address'] ?? ''));
        $isDefault = !empty($data['is_default']);

        if ($recipient === '' || $phone === '' || $province === '' || $district === '' || $ward === '' || $street === '') {
            throw new Exception('Vui lòng điền đầy đủ thông tin địa chỉ giao hàng.');
        }

        $this->db->beginTransaction();
        try {
            if ($isDefault) {
                $reset = $this->db->prepare('UPDATE user_addresses SET is_default = FALSE WHERE user_id = :uid');
                $reset->execute([':uid' => $userId]);
            }

            $stmt = $this->db->prepare(
                'INSERT INTO user_addresses (user_id, recipient_name, phone, province, district, ward, street_address, is_default)
                 VALUES (:uid, :recipient, :phone, :province, :district, :ward, :street, :is_default)'
            );
            $stmt->execute([
                ':uid'        => $userId,
                ':recipient'  => $recipient,
                ':phone'      => $phone,
                ':province'   => $province,
                ':district'   => $district,
                ':ward'       => $ward,
                ':street'     => $street,
                ':is_default' => $isDefault ? 'true' : 'false',
            ]);
            $this->db->commit();
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function deleteAddress(int $userId, int $addressId): void
    {
        $stmt = $this->db->prepare('DELETE FROM user_addresses WHERE id = :id AND user_id = :uid');
        $stmt->execute([':id' => $addressId, ':uid' => $userId]);
    }

    public function findActiveById(int $userId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, full_name, email, phone, role FROM users WHERE id = :id AND is_active = TRUE LIMIT 1'
        );
        $stmt->execute([':id' => $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function changePassword(int $userId, string $currentPassword, string $newPassword, string $confirmPassword): void
    {
        if (strlen($newPassword) < 6) {
            throw new Exception('Mật khẩu mới phải có tối thiểu 6 ký tự.');
        }
        if ($newPassword !== $confirmPassword) {
            throw new Exception('Mật khẩu xác nhận không khớp.');
        }

        $stmt = $this->db->prepare('SELECT password_hash FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $userId]);
        $hash = $stmt->fetchColumn();

        if (!$hash || !password_verify($currentPassword, (string) $hash)) {
            throw new Exception('Mật khẩu hiện tại không chính xác.');
        }

        $newHash = password_hash($newPassword, PASSWORD_BCRYPT);
        $upd = $this->db->prepare('UPDATE users SET password_hash = :hash, updated_at = CURRENT_TIMESTAMP WHERE id = :id');
        $upd->execute([':hash' => $newHash, ':id' => $userId]);
    }

    public function getAllUsers(): array
    {
        $stmt = $this->db->query(
            'SELECT id, full_name, email, phone, role, is_active, created_at FROM users ORDER BY id ASC'
        );
        return $stmt->fetchAll();
    }

    public function toggleUserActive(int $targetId, int $currentAdminId): void
    {
        if ($targetId === $currentAdminId) {
            throw new Exception('Không thể tự khóa tài khoản Quản trị viên đang đăng nhập.');
        }
        $stmt = $this->db->prepare('UPDATE users SET is_active = NOT is_active WHERE id = :id');
        $stmt->execute([':id' => $targetId]);
    }

    public function updateUserRole(int $targetId, string $role, int $currentAdminId): void
    {
        if (!in_array($role, ['customer', 'staff', 'admin'], true)) {
            throw new Exception('Vai trò người dùng không hợp lệ.');
        }
        if ($targetId === $currentAdminId && $role !== 'admin') {
            throw new Exception('Không thể tự hạ quyền tài khoản Quản trị viên đang đăng nhập.');
        }
        $stmt = $this->db->prepare('UPDATE users SET role = :role WHERE id = :id');
        $stmt->execute([':role' => $role, ':id' => $targetId]);
    }
}
