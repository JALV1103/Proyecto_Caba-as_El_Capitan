<?php

namespace Dao\Cart;

use Dao\Table;

class Reservas extends Table
{
    public static function getByUsuario(int $usercod, array $filters = []): array
    {
        return self::searchReservas($filters, $usercod);
    }

    public static function getAllReservas(array $filters = []): array
    {
        return self::searchReservas($filters, null);
    }

    public static function searchReservas(array $filters = [], ?int $onlyUsercod = null): array
    {
        $sql = "SELECT r.id_reserva, r.usercod, r.fecha_entrada, r.fecha_salida, r.adultos, r.ninos,
                    r.total, r.estado, r.fecha_reserva,
                    c.nombre AS nombre, c.nombre AS cabana_nombre, c.numero_cabana,
                    u.username AS cliente_nombre, u.useremail AS cliente_correo, u.userphone AS cliente_telefono,
                    DATEDIFF(r.fecha_salida, r.fecha_entrada) AS noches
                FROM reservas r
                INNER JOIN usuario u ON u.usercod = r.usercod
                INNER JOIN cabanas c ON c.id_cabana = r.id_cabana
                WHERE 1 = 1";

        $params = [];

        if ($onlyUsercod !== null && $onlyUsercod > 0) {
            $sql .= " AND r.usercod = :onlyUsercod";
            $params["onlyUsercod"] = $onlyUsercod;
        }

        $q = trim((string) ($filters["q"] ?? ""));
        if ($q !== "") {
            $like = "%" . $q . "%";
            $sql .= " AND (
                CAST(r.id_reserva AS CHAR) LIKE :qId
                OR c.nombre LIKE :qCabana
                OR u.username LIKE :qCliente
                OR u.useremail LIKE :qCorreo
            )";
            $params["qId"] = $like;
            $params["qCabana"] = $like;
            $params["qCliente"] = $like;
            $params["qCorreo"] = $like;
        }

        $estado = trim((string) ($filters["estado"] ?? ""));
        $estadosValidos = ["PENDIENTE", "CONFIRMADA", "CANCELADA", "FINALIZADA"];
        if ($estado !== "" && in_array($estado, $estadosValidos, true)) {
            $sql .= " AND r.estado = :estado";
            $params["estado"] = $estado;
        }

        $desde = trim((string) ($filters["desde"] ?? ""));
        if ($desde !== "" && preg_match("/^\d{4}-\d{2}-\d{2}$/", $desde)) {
            $sql .= " AND r.fecha_entrada >= :desde";
            $params["desde"] = $desde;
        }

        $hasta = trim((string) ($filters["hasta"] ?? ""));
        if ($hasta !== "" && preg_match("/^\d{4}-\d{2}-\d{2}$/", $hasta)) {
            $sql .= " AND r.fecha_salida <= :hasta";
            $params["hasta"] = $hasta;
        }

        $sql .= " ORDER BY r.fecha_reserva DESC, r.id_reserva DESC;";

        return self::obtenerRegistros($sql, $params);
    }

    public static function updateEstado(int $idReserva, string $estado): bool
    {
        $permitidos = ["PENDIENTE", "CONFIRMADA", "CANCELADA", "FINALIZADA"];
        if (!in_array($estado, $permitidos, true)) {
            return false;
        }
        return self::executeNonQuery(
            "UPDATE reservas SET estado = :estado WHERE id_reserva = :id_reserva;",
            ["estado" => $estado, "id_reserva" => $idReserva]
        );
    }
}
