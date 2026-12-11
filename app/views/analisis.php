<?php
$pageTitle = 'Análisis';
$active = 'analisis';
$clases = [
    'estrella' => ['Estrella', 'Se vende mucho y deja buen margen. Mantener la receta y destacarlo.'],
    'caballo' => ['Caballo de batalla', 'Se vende mucho pero deja poco. Revisar el costo o subir un poco el precio.'],
    'enigma' => ['Enigma', 'Deja buen margen pero se pide poco. Promocionarlo.'],
    'perro' => ['Perro', 'Se pide poco y deja poco. Rediseñarlo o retirarlo.'],
];
require 'app/views/partials/admin_top.php';
?>

<div class="page-head">
    <div>
        <h1>Análisis</h1>
        <p>Qué platos conviene empujar y cuánto se espera vender.</p>
    </div>
    <form method="GET" action="index.php" class="filters">
        <input type="hidden" name="action" value="analisis">
        <div class="field">
            <label for="fSucursal">Sucursal</label>
            <select class="select" id="fSucursal" name="sucursal_id" onchange="this.form.submit()">
                <option value="0">Todas (consolidado)</option>
                <?php foreach ($sucursales as $s): ?>
                    <option value="<?= $s['id'] ?>" <?= $sucursalId === (int)$s['id'] ? 'selected' : '' ?>><?= e($s['nombre']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </form>
</div>

<section class="card">
    <div class="card-head">
        <div>
            <h2>Proyección de ventas para 7 días</h2>
            <p>Regresión lineal (mínimos cuadrados) sobre los últimos 14 días completos.</p>
        </div>
    </div>
    <div class="card-body">
        <?php if ($proyeccion['media'] <= 0): ?>
            <p>No hay ventas en los últimos 14 días para proyectar.</p>
        <?php else: ?>
            <div class="kpis">
                <div class="kpi"><div class="label">Venta esperada (7 días)</div><div class="value"><?= dinero($proyeccion['total_proyectado']) ?></div></div>
                <div class="kpi"><div class="label">Tendencia diaria</div><div class="value"><?= ($proyeccion['pendiente'] >= 0 ? '+' : '−') . dinero(abs($proyeccion['pendiente'])) ?></div><div class="note">pendiente de la recta</div></div>
                <div class="kpi"><div class="label">Promedio diario actual</div><div class="value"><?= dinero($proyeccion['media']) ?></div></div>
                <div class="kpi"><div class="label">Confiabilidad (R²)</div><div class="value"><?= number_format($proyeccion['r2'], 2) ?></div><div class="note"><?= $proyeccion['r2'] < 0.3 ? 'baja: tomar como orientación' : ($proyeccion['r2'] < 0.7 ? 'media' : 'alta') ?></div></div>
            </div>
            <div class="chart-box"><canvas id="cProyeccion"></canvas></div>
        <?php endif; ?>
    </div>
</section>

<section class="card">
    <div class="card-head">
        <div>
            <h2>Ingeniería de menú</h2>
            <p>Últimos 30 días. Un plato es popular si supera el <?= number_format($menu['umbral'] * 100, 1) ?>% de las unidades, y rentable si su margen supera el promedio ponderado de <?= dinero($menu['margen_promedio']) ?>.</p>
        </div>
    </div>
    <?php if (!$menu['platos']): ?>
        <div class="card-body"><p>No hay ventas en los últimos 30 días.</p></div>
    <?php else: ?>
        <div class="card-body quadrants">
            <?php foreach ($clases as $clave => [$titulo, $consejo]):
                $grupo = array_filter($menu['platos'], fn($p) => $p['clase'] === $clave); ?>
                <div class="quadrant <?= $clave ?>">
                    <h3><?= $titulo ?> <span><?= count($grupo) ?></span></h3>
                    <p><?= $consejo ?></p>
                    <b><?= e(implode(', ', array_column($grupo, 'nombre')) ?: '—') ?></b>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="table-wrap">
            <table class="data">
                <thead><tr><th>Plato</th><th class="num">Unidades</th><th class="num">Popularidad</th><th class="num">Margen unitario</th><th class="num">Contribución</th><th class="num">% del margen total</th><th>Clase</th></tr></thead>
                <tbody>
                    <?php foreach ($menu['platos'] as $p): ?>
                        <tr>
                            <td><b><?= e($p['nombre']) ?></b></td>
                            <td class="num"><?= (int)$p['unidades'] ?></td>
                            <td class="num"><?= number_format($p['popularidad'] * 100, 1) ?>%</td>
                            <td class="num"><?= dinero($p['margen']) ?></td>
                            <td class="num"><?= dinero($p['contribucion']) ?></td>
                            <td class="num"><?= number_format($p['contribucion'] / $menu['contribucion'] * 100, 1) ?>%</td>
                            <td><?= $clases[$p['clase']][0] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php if ($menu['platos']): ?>
<section class="card">
    <div class="card-head">
        <div>
            <h2>Diversidad de ventas (índice de Shannon)</h2>
            <p>H = − Σ p · ln(p), donde p es la proporción de unidades de cada plato. Equilibrio = H / ln(n).</p>
        </div>
    </div>
    <div class="card-body">
        <div class="kpis">
            <div class="kpi"><div class="label">Índice H</div><div class="value"><?= number_format($diversidad['h'], 2) ?></div><div class="note">máximo posible: <?= number_format($diversidad['maximo'], 2) ?></div></div>
            <div class="kpi"><div class="label">Equilibrio</div><div class="value"><?= number_format($diversidad['equilibrio'] * 100, 0) ?>%</div><div class="note"><?= $diversidad['equilibrio'] >= 0.8 ? 'ventas bien repartidas' : ($diversidad['equilibrio'] >= 0.5 ? 'algunos platos concentran las ventas' : 'dependes de muy pocos platos') ?></div></div>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ($proyeccion['media'] > 0): ?>
<script src="assets/js/chart.umd.min.js"></script>
<script>
    const historico = <?= json_encode($proyeccion['historico']) ?>, proyectado = <?= json_encode($proyeccion['proyectado']) ?>;
    const etiquetas = [...Object.keys(historico), ...Object.keys(proyectado)];
    const corta = f => f.slice(8, 10) + '/' + f.slice(5, 7);
    new Chart(document.getElementById('cProyeccion'), {
        type: 'line',
        data: { labels: etiquetas.map(corta), datasets: [
            { label: 'Ventas reales', data: etiquetas.map(f => historico[f] ?? null), borderColor: '#1f5a3f', backgroundColor: '#1f5a3f' },
            { label: 'Proyección', data: etiquetas.map(f => proyectado[f] ?? null), borderColor: '#e8a92e', backgroundColor: '#e8a92e', borderDash: [6, 4] } ] },
        options: { maintainAspectRatio: false, scales: { y: { beginAtZero: true, ticks: { callback: v => '$' + v } } }, plugins: { legend: { position: 'bottom' } } }
    });
</script>
<?php endif; ?>

<?php require 'app/views/partials/admin_bottom.php'; ?>
