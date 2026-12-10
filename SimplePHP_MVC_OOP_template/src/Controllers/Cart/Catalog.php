<?php

namespace Controllers\Cart;

use Controllers\PrivateController;
use Dao\Cabanas\Cabanas;
use Dao\Cart\CarritoCabanas;
use Utilities\Cart\CartHelper as H;
use Utilities\Security;
use Utilities\Site;
use Views\Renderer;

/**
 * Catálogo de cabañas disponibles. Desde aquí se agrega al carrito.
 */
class Catalog extends PrivateController
{
    public function run(): void
    {
        Site::addLink("public/css/cart.css");
        $cabanas = [];
        foreach (Cabanas::getAll() as $c) {
            if ($c["estado"] !== "DISPONIBLE") {
                continue;
            }
            $descripcion = trim((string) $c["descripcion"]);
            $cabanas[] = [
                "id_cabana" => intval($c["id_cabana"]),
                "numero" => H::e($c["numero_cabana"]),
                "nombre" => H::e($c["nombre"]),
                "descripcion" => H::e(mb_strimwidth($descripcion, 0, 150, "…", "UTF-8")),
                "imagen" => !empty($c["imagen"]) ? H::e($c["imagen"]) : H::imagen($c["nombre"]),
                "capacidad" => H::plural(intval($c["capacidad_total"]), "huésped", "huéspedes"),
                "detalleCapacidad" => H::plural(intval($c["capacidad_adultos"]), "adulto", "adultos")
                    . " y " . H::plural(intval($c["capacidad_ninos"]), "niño", "niños"),
                "precioAdulto" => H::dinero($c["precio_adulto"]),
                "precioNino" => H::dinero($c["precio_nino"]),
            ];
        }
        $enCarrito = CarritoCabanas::contarItems(intval(Security::getUserId()));

        $datos = [
            "cabanas" => $cabanas,
            "hayCabanas" => count($cabanas) > 0,
            "sinCabanas" => count($cabanas) === 0,
            "enCarrito" => $enCarrito,
            "enCarritoTexto" => H::plural($enCarrito, "reserva", "reservas"),
        ];
        Renderer::render("cart/catalog", array_merge($datos, H::popFlash()));
    }
}
