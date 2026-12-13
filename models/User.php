<?php
// Royal Biryani Palace (BiryaniTrack) - User Data Model

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/Customer.php';

class User {

    public static function findById($id) {
        $db = getDB();
        $stmt = $db->prepare("SELECT id, name, email, role, phone, address, created_at FROM users WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    public static function findByEmail($email) {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
        $stmt->execute([':email' => $email]);
        return $stmt->fetch();
    }

    public static function findByEmailOrPhone($identifier) {
        $db = getDB();
        $idClean = trim($identifier);
        $stmt = $db->prepare("SELECT * FROM users WHERE email = :email OR phone = :phone LIMIT 1");
        $stmt->execute([':email' => $idClean, ':phone' => $idClean]);
        return $stmt->fetch();
    }

    public static function getAllUsers($roleFilter = null) {
        $db = getDB();
        if ($roleFilter) {
            $stmt = $db->prepare("SELECT id, name, email, role, phone, address, created_at FROM users WHERE role = :role ORDER BY id DESC");
            $stmt->execute([':role' => $roleFilter]);
        } else {
            $stmt = $db->query("SELECT id, name, email, role, phone, address, created_at FROM users ORDER BY id DESC");
        }
        return $stmt->fetchAll();
    }

    public static function create($name, $email, $password, $role = 'customer', $phone = '', $address = '') {
        $db = getDB();
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $db->prepare("
            INSERT INTO users (name, email, password, role, phone, address) 
            VALUES (:name, :email, :password, :role, :phone, :address)
        ");
        $success = $stmt->execute([
            ':name'     => $name,
            ':email'    => $email,
            ':password' => $hashed,
            ':role'     => $role,
            ':phone'    => $phone,
            ':address'  => $address
        ]);

        if ($success) {
            $userId = $db->lastInsertId();
            if ($role === 'customer') {
                Customer::createOrUpdate($userId, $phone, $address);
            }
            return $userId;
        }
        return false;
    }

    public static function updateProfile($id, $name, $email, $phone, $address) {
        $db = getDB();
        $stmt = $db->prepare("
            UPDATE users 
            SET name = :name, email = :email, phone = :phone, address = :address 
            WHERE id = :id
        ");
        $updated = $stmt->execute([
            ':id'      => $id,
            ':name'    => $name,
            ':email'   => $email,
            ':phone'   => $phone,
            ':address' => $address
        ]);

        if ($updated) {
            Customer::createOrUpdate($id, $phone, $address);
        }
        return $updated;
    }

    public static function update($id, $name, $email, $role, $phone = '', $address = '') {
        $db = getDB();
        $stmt = $db->prepare("
            UPDATE users 
            SET name = :name, email = :email, role = :role, phone = :phone, address = :address 
            WHERE id = :id
        ");
        return $stmt->execute([
            ':id'      => $id,
            ':name'    => $name,
            ':email'   => $email,
            ':role'    => $role,
            ':phone'   => $phone,
            ':address' => $address
        ]);
    }

    public static function updatePassword($id, $newPassword) {
        $db = getDB();
        $hashed = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $db->prepare("UPDATE users SET password = :password WHERE id = :id");
        return $stmt->execute([':id' => $id, ':password' => $hashed]);
    }

    public static function delete($id) {
        $db = getDB();
        $stmt = $db->prepare("DELETE FROM users WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }
}
