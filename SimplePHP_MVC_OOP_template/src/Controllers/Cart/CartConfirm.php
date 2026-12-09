<?php

namespace Controllers\Cart;

use Controllers\PrivateController;
use Dao\Cart\CarritoCabanas;
use Utilities\Cart\CartHelper as H;
use Utilities\Security;
use Utilities\Site;
use Views\Renderer;

/**
 * Confirma el carrito: crea una reserva PENDIENTE por cada cabaña.
 * Solo acepta POST; cualquier otro acceso vuelve al carrito.
 */
class CartConfirm extends PrivateController
{
    private const LISTA = "index.php?page=Cart-CartList";

    public function run(): void
    {
        if (!$this->isPostBack()) {
            Site::redirectTo(self::LISTA);
        }
        if (!H::tokenValido($_POST["token"] ?? "")) {
            H::flash("La sesión del formulario expiró, intenta de nuevo.", "error");
            Site::redirectTo(self::LISTA);
        }

        $usuario = Security::getUser();
        $correo = (string) ($usuario["userEmail"] ?? "");
        $nombre = trim((string) ($usuario["userName"] ?? "")) ?: $correo;

        try {
            $reservas = CarritoCabanas::confirmar(intval(Security::getUserId()), $correo, $nombre);
        } catch (\DomainException $ex) {
            H::flash($ex->getMessage(), "error");
            Site::redirectTo(self::LISTA);
        }

        $total = 0.0;
        $filas = [];
        foreach ($reservas as $r) {
            $total += $r["total"];
            $huespedes = H::plural($r["adultos"], "adulto", "adultos");
            if ($r["ninos"] > 0) {
                $huespedes .= " y " . H::plural($r["ninos"], "niño", "niños");
            }
            $filas[] = [
                "id_reserva" => $r["id_reserva"],
                "nombre" => H::e($r["nombre"]),
                "entrada" => H::fechaCorta($r["fecha_entrada"]),
                "salida" => H::fechaCorta($r["fecha_salida"]),
                "noches" => H::plural($r["noches"], "noche", "noches"),
                "huespedes" => $huespedes,
                "total" => H::dinero($r["total"]),
            ];
        }
        Renderer::render("cart/cartConfirm", [
            "reservas" => $filas,
            "cantidad" => H::plural(count($filas), "reserva", "reservas"),
            "total" => H::dinero($total),
        ]);
    }
}
