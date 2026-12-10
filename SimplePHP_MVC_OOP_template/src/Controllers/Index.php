<?php

namespace Controllers;

use Dao\Cabanas\Cabanas;
use Utilities\Cart\CartHelper;

class Index extends PublicController
{
    public function run(): void
    {
        $cabanas = [];
        try {
            foreach (Cabanas::getAll() as $c) {
                if (($c["estado"] ?? "") !== "DISPONIBLE") {
                    continue;
                }
                $nombre = (string) ($c["nombre"] ?? "");
                $imagen = !empty($c["imagen"]) ? (string) $c["imagen"] : CartHelper::imagen($nombre);
                $descripcion = trim((string) ($c["descripcion"] ?? ""));
                $cabanas[] = [
                    "id_cabana" => intval($c["id_cabana"]),
                    "numero" => htmlspecialchars((string) ($c["numero_cabana"] ?? ""), ENT_QUOTES, "UTF-8"),
                    "nombre" => htmlspecialchars($nombre, ENT_QUOTES, "UTF-8"),
                    "descripcion" => htmlspecialchars(mb_strimwidth($descripcion, 0, 140, "…", "UTF-8"), ENT_QUOTES, "UTF-8"),
                    "imagen" => htmlspecialchars($imagen, ENT_QUOTES, "UTF-8"),
                    "capacidad" => CartHelper::plural(intval($c["capacidad_total"] ?? 0), "huésped", "huéspedes"),
                    "precioAdulto" => CartHelper::dinero($c["precio_adulto"] ?? 0)
                ];
            }
        } catch (\Throwable $ex) {
            \Utilities\Site::logError($ex, 500);
        }

        $viewData = array(
            "cabanas" => $cabanas,
            "hasCabanas" => count($cabanas) > 0,
            "noCabanas" => count($cabanas) === 0
        );
        \Views\Renderer::render("index", $viewData);
    }
}
