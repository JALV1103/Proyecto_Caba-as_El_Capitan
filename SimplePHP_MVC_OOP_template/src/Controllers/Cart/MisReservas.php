<?php

namespace Controllers\Cart;

use Controllers\PrivateController;
use Dao\Cart\Reservas;
use Utilities\Cart\CartHelper as H;
use Utilities\Security;
use Views\Renderer;

/**
 * Historial de reservas confirmadas del usuario que inició sesión.
 */
class MisReservas extends PrivateController
{
    private const ESTADOS = [
        "PENDIENTE" => "Pendiente",
        "CONFIRMADA" => "Confirmada",
        "CANCELADA" => "Cancelada",
        "FINALIZADA" => "Finalizada",
    ];

    public function run(): void
    {
        $usuario = Security::getUser();
        $correo = (string) ($usuario["userEmail"] ?? "");

        $filas = [];
        $total = 0.0;
        foreach (Reservas::getByCorreo($correo) as $r) {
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
        ]);
    }
}