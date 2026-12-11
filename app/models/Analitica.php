<?php
/** Cálculos de apoyo a decisiones sobre las ventas del core: ingeniería de menú y proyección de ventas. */
class Analitica {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    // Filtro opcional por sucursal para las consultas sobre pedidos (alias p)
    private function filtroSucursal($sucursalId): string {
        return $sucursalId ? ' AND p.sucursal_id = ' . (int)$sucursalId : '';
    }

    /**
     * Ingeniería de menú (método de Kasavana y Smith) sobre los últimos $dias días.
     *   popularidad_i   = unidades_i / unidades totales
     *   umbral          = 70% × (1 / número de platos activos)
     *   margen_i        = precio_i − costo_i
     *   margen promedio = Σ(margen_i × unidades_i) / Σ unidades_i      (ponderado por ventas)
     * Cada plato cae en un cuadrante según supere o no ambos umbrales.
     */
    public function ingenieriaMenu($sucursalId = 0, int $dias = 30): array {
        $platos = $this->db->query("SELECT pl.id, pl.nombre, pl.precio, pl.costo, COALESCE(SUM(v.cantidad), 0) AS unidades
            FROM platos pl
            LEFT JOIN (
                SELECT d.plato_id, d.cantidad FROM detalle_pedidos d
                JOIN pedidos p ON p.id = d.pedido_id
                WHERE p.estado != 'Cancelado' AND p.fecha >= datetime('now', 'localtime', '-" . $dias . " days')"
                . $this->filtroSucursal($sucursalId) . "
            ) v ON v.plato_id = pl.id
            WHERE pl.activo = 1
            GROUP BY pl.id")->fetchAll(PDO::FETCH_ASSOC);

        $totalUnidades = array_sum(array_column($platos, 'unidades'));
        if (!$platos || !$totalUnidades) {
            return ['platos' => [], 'total_unidades' => 0, 'umbral' => 0, 'margen_promedio' => 0, 'contribucion' => 0];
        }

        $umbral = 0.7 / count($platos);
        $contribucion = 0.0;
        foreach ($platos as &$p) {
            $p['margen'] = $p['precio'] - $p['costo'];
            $p['contribucion'] = $p['margen'] * $p['unidades'];
            $contribucion += $p['contribucion'];
        }
        unset($p);
        $margenPromedio = $contribucion / $totalUnidades;

        foreach ($platos as &$p) {
            $p['popularidad'] = $p['unidades'] / $totalUnidades;
            $popular = $p['popularidad'] >= $umbral;
            $rentable = $p['margen'] >= $margenPromedio;
            $p['clase'] = $popular
                ? ($rentable ? 'estrella' : 'caballo')
                : ($rentable ? 'enigma' : 'perro');
        }
        unset($p);
        usort($platos, fn($a, $b) => $b['contribucion'] <=> $a['contribucion']);

        return [
            'platos' => $platos,
            'total_unidades' => $totalUnidades,
            'umbral' => $umbral,
            'margen_promedio' => $margenPromedio,
            'contribucion' => $contribucion,
        ];
    }

    /**
     * Índice de diversidad de Shannon: ¿las ventas se reparten entre muchos platos o dependen de pocos?
     *   H = − Σ p_i · ln(p_i)     p_i = popularidad del plato (unidades_i / unidades totales)
     *   E = H / ln(n)             equilibrio entre 0 y 1 (n = número de platos activos)
     * Recibe los platos que devuelve ingenieriaMenu().
     */
    public function diversidad(array $platos): array {
        $h = 0.0;
        foreach ($platos as $p) {
            if ($p['popularidad'] > 0) { // ln(0) no existe: un plato sin ventas aporta 0
                $h -= $p['popularidad'] * log($p['popularidad']);
            }
        }
        $n = count($platos);
        return ['h' => $h, 'maximo' => $n > 1 ? log($n) : 0, 'equilibrio' => $n > 1 ? $h / log($n) : 0];
    }

    /**
     * Proyección de ventas por mínimos cuadrados sobre los últimos $historia días completos (sin contar hoy).
     *   b  = (n·Σxy − Σx·Σy) / (n·Σx² − (Σx)²)      pendiente: cuánto sube o baja la venta cada día
     *   a  = ȳ − b·x̄                               intercepto
     *   R² = 1 − Σ(y − ŷ)² / Σ(y − ȳ)²              qué tan bien explica la recta los datos (0 a 1)
     */
    public function proyeccion($sucursalId = 0, int $historia = 14, int $futuro = 7): array {
        $stmt = $this->db->query("SELECT date(p.fecha) AS dia, SUM(p.total) AS ventas FROM pedidos p
            WHERE p.estado != 'Cancelado' AND date(p.fecha) >= date('now', 'localtime', '-" . $historia . " days')
              AND date(p.fecha) < date('now', 'localtime')" . $this->filtroSucursal($sucursalId) . "
            GROUP BY dia");
        $porDia = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

        // Los días sin pedidos también cuentan (venta 0)
        $fechas = $y = [];
        for ($i = $historia; $i >= 1; $i--) {
            $fecha = date('Y-m-d', strtotime("-$i days"));
            $fechas[] = $fecha;
            $y[] = (float)($porDia[$fecha] ?? 0);
        }

        $n = count($y);
        $x = range(0, $n - 1);
        $sx = array_sum($x);
        $sy = array_sum($y);
        $sxy = array_sum(array_map(fn($a, $b) => $a * $b, $x, $y));
        $sx2 = array_sum(array_map(fn($a) => $a * $a, $x));
        $b = ($n * $sxy - $sx * $sy) / ($n * $sx2 - $sx * $sx);
        $a = $sy / $n - $b * $sx / $n;

        $media = $sy / $n;
        $residual = $total = 0.0;
        foreach ($y as $i => $valor) {
            $residual += ($valor - ($a + $b * $i)) ** 2;
            $total += ($valor - $media) ** 2;
        }

        $proyectado = [];
        for ($i = 0; $i < $futuro; $i++) {
            $proyectado[date('Y-m-d', strtotime("+$i days"))] = round(max(0, $a + $b * ($n + $i)), 2);
        }

        return [
            'historico' => array_combine($fechas, $y),
            'proyectado' => $proyectado,
            'pendiente' => $b,
            'intercepto' => $a,
            'r2' => $total > 0 ? max(0, 1 - $residual / $total) : 0,
            'total_proyectado' => array_sum($proyectado),
            'media' => $media,
        ];
    }
}
