<?php
class User {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    // Verifica la contraseña. Las cuentas de ejemplo usan MD5 (Tarea 3); las nuevas, password_hash()
    private function claveCorrecta(string $clave, string $guardada): bool {
        return str_starts_with($guardada, '$')
            ? password_verify($clave, $guardada)
            : hash_equals($guardada, md5($clave));
    }

    public function login($username, $password) {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        return $user && $this->claveCorrecta($password, $user['password']) ? $user : false;
    }

    public function getById($id) {
        $stmt = $this->db->prepare("SELECT id, username, nombre, email, rol, plan, creado_en FROM users WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function usernameExiste($username) {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM users WHERE LOWER(username) = LOWER(?)");
        $stmt->execute([$username]);
        return $stmt->fetchColumn() > 0;
    }

    public function emailExiste($email, $exceptId = 0) {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM users WHERE LOWER(email) = LOWER(?) AND id != ?");
        $stmt->execute([$email, $exceptId]);
        return $stmt->fetchColumn() > 0;
    }

    // Toda cuenta nueva es un cliente con plan Free; el rol nunca viene del formulario
    public function register($username, $nombre, $email, $password) {
        $stmt = $this->db->prepare("INSERT INTO users (username, nombre, email, password, rol, plan, creado_en)
            VALUES (?, ?, ?, ?, 'usuario', 'free', datetime('now', 'localtime'))");
        $stmt->execute([$username, $nombre, $email, password_hash($password, PASSWORD_DEFAULT)]);
        return $this->getById($this->db->lastInsertId());
    }

    public function actualizarPerfil($id, $nombre, $email) {
        return $this->db->prepare("UPDATE users SET nombre = ?, email = ? WHERE id = ?")->execute([$nombre, $email, $id]);
    }

    public function claveEsValida($id, $password) {
        $stmt = $this->db->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $guardada = $stmt->fetchColumn();
        return $guardada && $this->claveCorrecta($password, $guardada);
    }

    public function cambiarClave($id, $password) {
        return $this->db->prepare("UPDATE users SET password = ? WHERE id = ?")
            ->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
    }

    public function cambiarPlan($id, $plan) {
        $plan = $plan === 'pro' ? 'pro' : 'free';
        return $this->db->prepare("UPDATE users SET plan = ? WHERE id = ? AND rol = 'usuario'")->execute([$plan, $id]);
    }
}
