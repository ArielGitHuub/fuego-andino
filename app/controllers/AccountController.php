<?php
/** Registro de clientes y gestión de la propia cuenta (datos, contraseña, plan Pro simulado). */
class AccountController {
    // Cuentas de demostración: su contraseña no se cambia para no romper el acceso rápido
    private const DEMO = ['admin', 'cliente_pro', 'cliente_free'];

    private $userModel;
    private $pedidoModel;

    public function __construct($db) {
        $this->userModel = new User($db);
        $this->pedidoModel = new Pedido($db);
    }

    private function largo(string $texto): int {
        return preg_match_all('/./su', $texto); // caracteres UTF-8 sin requerir mbstring
    }

    private function validarPerfil(string $nombre, string $email, int $id = 0): array {
        $errors = [];
        if ($this->largo($nombre) < 3 || $this->largo($nombre) > 60) {
            $errors['nombre'] = 'El nombre debe tener entre 3 y 60 caracteres.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Escribe un correo válido.';
        } elseif ($this->userModel->emailExiste($email, $id)) {
            $errors['email'] = 'Ese correo ya está registrado.';
        }
        return $errors;
    }

    private function validarClave(string $clave, string $confirmacion): array {
        $errors = [];
        if (strlen($clave) < 8 || strlen($clave) > 72) {
            $errors['password'] = 'La contraseña debe tener entre 8 y 72 caracteres.';
        } elseif ($clave !== $confirmacion) {
            $errors['confirmacion'] = 'Las contraseñas no coinciden.';
        }
        return $errors;
    }

    public function registro() {
        $errors = [];
        $form = ['nombre' => '', 'username' => '', 'email' => ''];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            foreach ($form as $campo => $_) {
                $form[$campo] = trim($_POST[$campo] ?? '');
            }
            $clave = $_POST['password'] ?? '';
            $errors = $this->validarPerfil($form['nombre'], $form['email'])
                + $this->validarClave($clave, $_POST['confirmacion'] ?? '');

            if (!preg_match('/^[A-Za-z0-9_.]{3,20}$/', $form['username'])) {
                $errors['username'] = 'De 3 a 20 caracteres: letras, números, punto o guion bajo.';
            } elseif ($this->userModel->usernameExiste($form['username'])) {
                $errors['username'] = 'Ese usuario ya existe.';
            }

            if (!$errors) {
                $user = $this->userModel->register($form['username'], $form['nombre'], $form['email'], $clave);
                session_regenerate_id(true);
                $_SESSION = [
                    'user_id' => $user['id'], 'username' => $user['username'], 'nombre' => $user['nombre'],
                    'rol' => $user['rol'], 'plan' => $user['plan'],
                ];
                flash('ok', '¡Bienvenido! Tu cuenta gratuita está lista.');
                redirect('cuenta');
            }
        }
        require 'app/views/registro.php';
    }

    public function cuenta() {
        $id = (int)($_SESSION['user_id'] ?? 0);
        $usuario = $id ? $this->userModel->getById($id) : false;
        if (!$usuario) {
            redirect('login');
        }
        $esDemo = in_array($usuario['username'], self::DEMO, true);
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            switch ($_POST['operacion'] ?? '') {
                case 'perfil':
                    $nombre = trim($_POST['nombre'] ?? '');
                    $email = trim($_POST['email'] ?? '');
                    $errors = $this->validarPerfil($nombre, $email, $id);
                    if (!$errors) {
                        $this->userModel->actualizarPerfil($id, $nombre, $email);
                        $_SESSION['nombre'] = $nombre;
                        flash('ok', 'Datos actualizados.');
                        redirect('cuenta');
                    }
                    $usuario = ['nombre' => $nombre, 'email' => $email] + $usuario;
                    break;

                case 'clave':
                    if ($esDemo) {
                        redirect('cuenta');
                    }
                    $errors = $this->validarClave($_POST['password'] ?? '', $_POST['confirmacion'] ?? '');
                    if (!$this->userModel->claveEsValida($id, $_POST['actual'] ?? '')) {
                        $errors['actual'] = 'La contraseña actual no es correcta.';
                    }
                    if (!$errors) {
                        $this->userModel->cambiarClave($id, $_POST['password']);
                        session_regenerate_id(true);
                        flash('ok', 'Contraseña cambiada.');
                        redirect('cuenta');
                    }
                    break;

                case 'plan':
                    if ($usuario['rol'] === 'usuario') {
                        $plan = ($_POST['plan'] ?? '') === 'pro' ? 'pro' : 'free';
                        $this->userModel->cambiarPlan($id, $plan);
                        $_SESSION['plan'] = $plan;
                        flash('ok', $plan === 'pro' ? 'Plan Pro activado (pago simulado).' : 'Volviste al plan Free.');
                    }
                    redirect('cuenta');
            }
        }

        $pedidos = $this->pedidoModel->getPorUsuario($id);
        $flashMessage = flash('ok');
        require 'app/views/cuenta.php';
    }
}
