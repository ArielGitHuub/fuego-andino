<?php
/** Análisis de rentabilidad y proyección de ventas (solo rol admin). */
class AnaliticaController {
    private $analitica;
    private $sucursalModel;

    public function __construct($db) {
        if (!es_admin()) {
            redirect('login', ['error' => 'unauthorized']);
        }
        $this->analitica = new Analitica($db);
        $this->sucursalModel = new Sucursal($db);
    }

    public function index() {
        $sucursalId = (int)($_GET['sucursal_id'] ?? 0); // 0 = todas
        $menu = $this->analitica->ingenieriaMenu($sucursalId);
        $diversidad = $this->analitica->diversidad($menu['platos']);
        $proyeccion =$this->analitica->proyeccion($sucursalId);
        $sucursales = $this->sucursalModel->getAll();
        require 'app/views/analisis.php';
    }
}
