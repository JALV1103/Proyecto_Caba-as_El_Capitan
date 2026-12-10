<?php

namespace Controllers\Cart;

use Controllers\PrivateController;
use Dao\Cart\CarritoCabanas;
use Utilities\Cart\CartHelper as H;
use Utilities\Security;
use Utilities\Site;
use Views\Renderer;

/**
 * Carrito del usuario: lista las reservas agregadas y permite vaciarlo
 * o confirmarlo. Editar y quitar líneas se hace en CartForm.
 */
class CartList extends PrivateController
{
    private const LISTA = "index.php?page=Cart-CartList";

    public function run(): void
    {
        Site::addLink("public/css/cart.css");
        $usercod = intval(Security::getUserId());

        if ($this->isPostBack()) {
            if (!H::tokenValido($_POST["token"] ?? "")) {
                H::flash("La sesión del formulario expiró, intenta de nuevo.", "error");
                Site::redirectTo(self::LISTA);
            }
            if (($_POST["accion"] ?? "") === "vaciar") {
                CarritoCabanas::vaciar($usercod);
                H::flash("Se vació tu carrito.");
            }
            Site::redirectTo(self::LISTA);
        }

        $items = [];
        $total = 0.0;
        foreach (CarritoCabanas::getItemsByUser($usercod) as $i) {
            $total += (float) $i["subtotal"];
            $adultos = intval($i["adultos"]);
            $ninos = intval($i["ninos"]);
            $huespedes = H::plural($adultos, "adulto", "adultos");
            if ($ninos > 0) {
                $huespedes .= " y " . H::plural($ninos, "niño", "niños");
            }
            $items[] = [
                "id_item" => intval($i["id_item"]),
                "nombre" => H::e($i["nombre"]),
                "imagen" => !empty($i["imagen_cabana"]) ? H::e($i["imagen_cabana"]) : H::imagen($i["nombre"]),
                "entrada" => H::fechaCorta($i["fecha_entrada"]),
                "salida" => H::fechaCorta($i["fecha_salida"]),
                "noches" => H::plural(intval($i["noches"]), "noche", "noches"),
                "huespedes" => $huespedes,
                "subtotal" => H::dinero($i["subtotal"]),
                "noDisponible" => $i["estado_cabana"] !== "DISPONIBLE",
            ];
        }

        $desglose = H::desgloseIsv($total);
        $datos = [
            "items" => $items,
            "hayItems" => count($items) > 0,
            "vacio" => count($items) === 0,
            "cantidad" => H::plural(count($items), "reserva", "reservas"),
            "subtotal" => H::dinero($desglose["subtotal"]),
            "impuesto" => H::dinero($desglose["impuesto"]),
            "total" => H::dinero($desglose["total"]),
            "token" => H::token(),
        ];
        Renderer::render("cart/cartList", array_merge($datos, H::popFlash()));
    }
}
