<?php

namespace Controllers\Cart;

use Controllers\PrivateController;
use Dao\Cart\Reservas;
use Utilities\Cart\CartHelper as H;
use Utilities\Security;
use Utilities\Site;
use Views\Renderer;

class MisReservas extends PrivateController
{
    private const ESTADOS = [
        "CONFIRMADA" => "Confirmada",
        "FINALIZADA" => "Finalizada",
        "CANCELADA" => "Cancelada",
    ];

    public function run(): void
    {
        Site::addLink("public/css/cart.css");
        $usercod = intval(Security::getUserId());

        $filters = [
            "q" => trim((string) ($_GET["q"] ?? "")),
            "estado" => trim((string) ($_GET["estado"] ?? "")),
            "desde" => trim((string) ($_GET["desde"] ?? "")),
            "hasta" => trim((string) ($_GET["hasta"] ?? "")),
        ];

        $filas = [];
        $total = 0.0;
        foreach (Reservas::getByUsuario($usercod, $filters) as $r) {
            if ($r["estado"] !== "CANCELADA") {
                $total += (float) $r["total"];
            }
            $adultos = intval($r["adultos"]);
            $ninos = intval($r["ninos"]);
            $huespedes = H::plural($adultos, "adulto", "adultos");
            if ($ninos > 0) {
                $huespedes .= " y " . H::plural($ninos, "niño", "niños");
            }
            $registrada = strtotime((string) $r["fecha_reserva"]);
            $filas[] = [
                "id_reserva" => intval($r["id_reserva"]),
                "nombre" => H::e($r["nombre"]),
                "entrada" => H::fechaCorta($r["fecha_entrada"]),
                "salida" => H::fechaCorta($r["fecha_salida"]),
                "noches" => H::plural(intval($r["noches"]), "noche", "noches"),
                "huespedes" => $huespedes,
                "total" => H::dinero($r["total"]),
                "estado" => self::ESTADOS[$r["estado"]] ?? H::e($r["estado"]),
                "registrada" => $registrada ? date("d/m/Y H:i", $registrada) : "",
            ];
        }

        Renderer::render("cart/misReservas", [
            "reservas" => $filas,
            "hayReservas" => count($filas) > 0,
            "vacio" => count($filas) === 0,
            "cantidad" => H::plural(count($filas), "reserva", "reservas"),
            "totalGeneral" => H::dinero($total),
            "q" => H::e($filters["q"]),
            "desde" => H::e($filters["desde"]),
            "hasta" => H::e($filters["hasta"]),
            "selConfirmada" => $filters["estado"] === "CONFIRMADA" ? "selected" : "",
            "selFinalizada" => $filters["estado"] === "FINALIZADA" ? "selected" : "",
            "selCancelada" => $filters["estado"] === "CANCELADA" ? "selected" : "",
        ]);
    }
}
