<?php
$pageTitle = 'Mi cuenta';
$pagina = 'cuenta';
$fe = fn($k) => isset($errors[$k]) ? ' has-error' : '';
$msg = fn($k) => isset($errors[$k]) ? '<div class="field-error">' . e($errors[$k]) . '</div>' : '';
$esPro = $usuario['plan'] === 'pro';
require 'app/views/partials/site_top.php';
?>

<div class="wrap">
    <h1 class="page-title">Mi cuenta</h1>

    <?php if ($flashMessage): ?><div class="alert ok"><?= e($flashMessage) ?></div><?php endif; ?>
    <?php if ($errors): ?><div class="alert ok">Revisa los campos marcados.</div><?php endif; ?>

    <div class="account">
        <section class="perk">
            <h3>Mis datos</h3>
            <form method="POST" action="index.php?action=cuenta" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="operacion" value="perfil">
                <div class="field"><label>Usuario</label><input class="input" value="<?= e($usuario['username']) ?>" disabled></div>
                <div class="field<?= $fe('nombre') ?>">
                    <label for="nombre">Nombre</label>
                    <input class="input" id="nombre" name="nombre" value="<?= e($usuario['nombre']) ?>">
                    <?= $msg('nombre') ?>
                </div>
                <div class="field<?= $fe('email') ?>">
                    <label for="email">Correo</label>
                    <input class="input" type="email" id="email" name="email" value="<?= e($usuario['email']) ?>">
                    <?= $msg('email') ?>
                </div>
                <button class="btn primary" type="submit">Guardar</button>
            </form>
        </section>

        <section class="perk">
            <h3>Contraseña</h3>
            <?php if ($esDemo): ?>
                <p>Las cuentas de demostración tienen una contraseña fija.</p>
            <?php else: ?>
                <form method="POST" action="index.php?action=cuenta" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="operacion" value="clave">
                    <?php foreach (['actual' => 'Contraseña actual', 'password' => 'Nueva contraseña', 'confirmacion' => 'Repite la nueva'] as $campo => $etiqueta): ?>
                        <div class="field<?= $fe($campo) ?>">
                            <label for="<?= $campo ?>"><?= $etiqueta ?></label>
                            <input class="input" type="password" id="<?= $campo ?>" name="<?= $campo ?>">
                            <?= $msg($campo) ?>
                        </div>
                    <?php endforeach; ?>
                    <button class="btn" type="submit">Cambiar contraseña</button>
                </form>
            <?php endif; ?>
        </section>

        <section class="perk">
            <h3>Mi plan: <?= $esPro ? 'Pro' : 'Free' ?></h3>
            <p><?= $esPro ? 'Tienes descuento en los platos y envío gratis.' : 'Activa Pro para tener descuento en los platos y envío gratis.' ?></p>
            <?php if ($usuario['rol'] === 'usuario'): ?>
                <form method="POST" action="index.php?action=cuenta"
                      onsubmit="return confirm('<?= $esPro ? '¿Volver al plan Free?' : 'Pago de demostración: no se cobra dinero real. ¿Activar el plan Pro?' ?>');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="operacion" value="plan">
                    <input type="hidden" name="plan" value="<?= $esPro ? 'free' : 'pro' ?>">
                    <button class="btn <?= $esPro ? '' : 'primary' ?>" type="submit"><?= $esPro ? 'Volver a Free' : 'Activar Pro (pago simulado)' ?></button>
                </form>
            <?php endif; ?>
        </section>
    </div>

    <section class="locales">
        <h2>Mis últimos pedidos</h2>
        <?php if (!$pedidos): ?>
            <div class="empty">Todavía no tienes pedidos. <a href="index.php?action=menu">Ver el menú</a></div>
        <?php else: ?>
            <ul class="orders">
                <?php foreach ($pedidos as $p): ?>
                    <li>
                        <div><b>Pedido N.º <?= (int)$p['id'] ?></b><span><?= e($p['detalle']) ?></span><span><?= e($p['sucursal']) ?> · <?= e($p['fecha']) ?> · <?= e($p['estado']) ?></span></div>
                        <strong><?= dinero($p['total']) ?></strong>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>

<?php require 'app/views/partials/site_bottom.php'; ?>
