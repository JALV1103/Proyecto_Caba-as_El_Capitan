<?php

namespace Controllers\Mnt\Cabanas;

use Controllers\PrivateController;
use Dao\Cart\Reservas;
use Utilities\Cart\CartHelper as H;
use Utilities\Site;
use Views\Renderer;

class ReservasList extends PrivateController
{
    private const ESTADOS = [
        "CONFIRMADA" => "Confirmada",
        "FINALIZADA" => "Finalizada",
        "CANCELADA" => "Cancelada",
    ];

    public function run(): void
    {
        Site::addLink("public/css/cabanas.css");

        if ($this->isPostBack()) {
            $token = $_SESSION["ADMIN_RESERVAS_TOKEN"] ?? "";
            if ($token === "" || !hash_equals($token, $_POST["token"] ?? "")) {
                Site::redirectToWithMsg("index.php?page=Mnt-Cabanas-ReservasList", "La sesión expiró, intenta de nuevo.");
            }
            $idReserva = intval($_POST["id_reserva"] ?? 0);
            $nuevoEstado = trim((string) ($_POST["estado"] ?? ""));
            if ($idReserva > 0 && isset(self::ESTADOS[$nuevoEstado])) {
                Reservas::updateEstado($idReserva, $nuevoEstado);
            }
            Site::redirectTo("index.php?page=Mnt-Cabanas-ReservasList");
        }

        $filters = [
            "q" => trim((string) ($_GET["q"] ?? "")),
            "estado" => trim((string) ($_GET["estado"] ?? "")),
            "desde" => trim((string) ($_GET["desde"] ?? "")),
            "hasta" => trim((string) ($_GET["hasta"] ?? "")),
        ];

        $_SESSION["ADMIN_RESERVAS_TOKEN"] = bin2hex(random_bytes(32));
        $filas = [];
        $totalActivas = 0.0;

        foreach (Reservas::getAllReservas($filters) as $r) {
            if ($r["estado"] !== "CANCELADA") {
                $totalActivas += (float) $r["total"];
            }
            $huespedes = H::plural(intval($r["adultos"]), "adulto", "adultos");
            if (intval($r["ninos"]) > 0) {
                $huespedes .= ", " . H::plural(intval($r["ninos"]), "niño", "niños");
            }
            $registrada = strtotime((string) $r["fecha_reserva"]);
            $rawEstado = (string) ($r["estado"] ?? "");
            $filas[] = [
                "id_reserva" => intval($r["id_reserva"]),
                "clienteNombre" => H::e((string) ($r["cliente_nombre"] ?? "")),
                "clienteCorreo" => H::e((string) ($r["cliente_correo"] ?? "")),
                "clienteTelefono" => H::e(((string) ($r["cliente_telefono"] ?? "")) ?: "Sin teléfono"),
                "cabanaNombre" => H::e($r["cabana_nombre"]),
                "numeroCabana" => H::e($r["numero_cabana"] ?: ""),
                "entrada" => H::fechaCorta($r["fecha_entrada"]),
                "salida" => H::fechaCorta($r["fecha_salida"]),
                "noches" => H::plural(intval($r["noches"]), "noche", "noches"),
                "huespedes" => $huespedes,
                "total" => H::dinero($r["total"]),
                "estado" => self::ESTADOS[$rawEstado] ?? H::e($rawEstado),
                "selRowConfirmada" => $rawEstado === "CONFIRMADA" ? "selected" : "",
                "selRowFinalizada" => $rawEstado === "FINALIZADA" ? "selected" : "",
                "selRowCancelada" => $rawEstado === "CANCELADA" ? "selected" : "",
                "registrada" => $registrada ? date("d/m/Y H:i", $registrada) : "",
                "token" => $_SESSION["ADMIN_RESERVAS_TOKEN"],
            ];
        }

        Renderer::render("mnt/cabanas/reservasList", [
            "reservas" => $filas,
            "hasReservas" => count($filas) > 0,
            "noReservas" => count($filas) === 0,
            "totalCount" => count($filas),
            "totalActivas" => H::dinero($totalActivas),
            "q" => H::e($filters["q"]),
            "desde" => H::e($filters["desde"]),
            "hasta" => H::e($filters["hasta"]),
            "selConfirmada" => $filters["estado"] === "CONFIRMADA" ? "selected" : "",
            "selFinalizada" => $filters["estado"] === "FINALIZADA" ? "selected" : "",
            "selCancelada" => $filters["estado"] === "CANCELADA" ? "selected" : "",
        ]);
    }
}
