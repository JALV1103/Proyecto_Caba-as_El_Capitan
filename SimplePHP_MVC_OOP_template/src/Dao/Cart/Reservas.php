<?php

namespace Dao\Cart;

use Dao\Table;

/**
 * Consulta de las reservas ya confirmadas de un cliente.
 */
class Reservas extends Table
{
    public static function getByCorreo(string $correo): array
    {
        return self::obtenerRegistros(
            "SELECT r.id_reserva, r.fecha_entrada, r.fecha_salida, r.adultos, r.ninos,
                    r.total, r.estado, r.fecha_reserva, c.nombre,
                    DATEDIFF(r.fecha_salida, r.fecha_entrada) AS noches
             FROM reservas r
             INNER JOIN clientes cl ON cl.id_cliente = r.id_cliente
             INNER JOIN cabanas c ON c.id_cabana = r.id_cabana
             WHERE cl.correo = :correo
             ORDER BY r.fecha_reserva DESC, r.id_reserva DESC;",
            ["correo" => $correo]
        );
    }
}
