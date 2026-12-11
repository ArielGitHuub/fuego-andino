<?php
$fe = fn($k) => isset($errors[$k]) ? ' has-error' : '';
$msg = fn($k) => isset($errors[$k]) ? '<div class="field-error">' . e($errors[$k]) . '</div>' : '';
?><!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crear cuenta · Fuego Andino</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,wght@0,600;0,700;1,700;1,800;1,900&family=Inter:wght@400;500;600&family=Unbounded:wght@500;700;800&display=swap" rel="stylesheet">
    <link rel="icon" type="image/svg+xml" href="assets/img/logo.svg">
    <link rel="stylesheet" href="assets/css/app.css">
</head>
<body class="site">
<div class="login">
    <section class="art">
        <a class="logo" href="index.php?action=inicio"><img src="assets/img/logo.svg" alt="">Fuego Andino</a>
        <div>
            <h1>Únete al club.</h1>
            <p>Con tu cuenta gratuita puedes pedir en cualquier sucursal y activar el plan Pro cuando quieras.</p>
            <div class="collage">
                <img src="assets/img/platos/colada-morada.jpg" alt="Colada morada">
                <img src="assets/img/platos/empanadas-de-viento.jpg" alt="Empanadas de viento">
                <img src="assets/img/platos/seco-de-chivo.jpg" alt="Seco de chivo">
            </div>
        </div>
        <small>Ingeniería Web · UDLA</small>
    </section>

    <section class="panel">
        <div class="box">
            <h2>Crear cuenta</h2>
            <p class="sub">¿Ya tienes una? <a href="index.php?action=login">Inicia sesión</a>.</p>

            <form method="POST" action="index.php?action=registro" novalidate>
                <?= csrf_field() ?>
                <div class="field<?= $fe('nombre') ?>">
                    <label for="nombre">Nombre completo</label>
                    <input class="input" type="text" id="nombre" name="nombre" maxlength="60" value="<?= e($form['nombre']) ?>" autocomplete="name">
                    <?= $msg('nombre') ?>
                </div>
                <div class="field<?= $fe('username') ?>">
                    <label for="username">Usuario</label>
                    <input class="input" type="text" id="username" name="username" maxlength="20" value="<?= e($form['username']) ?>" autocomplete="username">
                    <?= $msg('username') ?>
                </div>
                <div class="field<?= $fe('email') ?>">
                    <label for="email">Correo</label>
                    <input class="input" type="email" id="email" name="email" value="<?= e($form['email']) ?>" autocomplete="email">
                    <?= $msg('email') ?>
                </div>
                <div class="field<?= $fe('password') ?>">
                    <label for="password">Contraseña (mínimo 8 caracteres)</label>
                    <input class="input" type="password" id="password" name="password" autocomplete="new-password">
                    <?= $msg('password') ?>
                </div>
                <div class="field<?= $fe('confirmacion') ?>">
                    <label for="confirmacion">Repite la contraseña</label>
                    <input class="input" type="password" id="confirmacion" name="confirmacion" autocomplete="new-password">
                    <?= $msg('confirmacion') ?>
                </div>
                <button type="submit" class="btn primary">Crear mi cuenta</button>
            </form>
        </div>
    </section>
</div>
</body>
</html>
