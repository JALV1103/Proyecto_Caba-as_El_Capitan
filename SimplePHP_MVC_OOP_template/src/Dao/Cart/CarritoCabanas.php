<?php

namespace Dao\Cart;

use Dao\Table;

/**
 * Acceso a datos del carrito de reservas (tablas carritos y carrito_items).
 * Todas las consultas de líneas filtran por usuario: nadie puede tocar el
 * carrito de otra persona.
 */
class CarritoCabanas extends Table
{
    private const SELECT_ITEM = "SELECT i.*, c.numero_cabana, c.nombre, c.descripcion,
            c.capacidad_adultos, c.capacidad_ninos, c.capacidad_total,
            c.precio_adulto AS precio_adulto_actual, c.precio_nino AS precio_nino_actual,
            c.estado AS estado_cabana
        FROM carrito_items i
        INNER JOIN carritos k ON k.id_carrito = i.id_carrito
        INNER JOIN cabanas c ON c.id_cabana = i.id_cabana";

    public static function getCarritoActivoId(int $usercod, bool $crear = false): int
    {
        $fila = self::obtenerUnRegistro(
            "SELECT id_carrito FROM carritos WHERE usercod = :usercod AND estado = 'ACTIVO' ORDER BY id_carrito DESC LIMIT 1;",
            ["usercod" => $usercod]
        );
        if ($fila) {
            return intval($fila["id_carrito"]);
        }
        if (!$crear) {
            return 0;
        }
        self::executeNonQuery("INSERT INTO carritos (usercod) VALUES (:usercod);", ["usercod" => $usercod]);
        return intval(self::getConn()->lastInsertId());
    }

    public static function getItemsByUser(int $usercod): array
    {
        return self::obtenerRegistros(
            self::SELECT_ITEM . " WHERE k.usercod = :usercod AND k.estado = 'ACTIVO' ORDER BY i.fecha_entrada, i.id_item;",
            ["usercod" => $usercod]
        );
    }

    public static function getItem(int $idItem, int $usercod)
    {
        return self::obtenerUnRegistro(
            self::SELECT_ITEM . " WHERE i.id_item = :id_item AND k.usercod = :usercod AND k.estado = 'ACTIVO';",
            ["id_item" => $idItem, "usercod" => $usercod]
        );
    }

    public static function contarItems(int $usercod): int
    {
        $fila = self::obtenerUnRegistro(
            "SELECT COUNT(*) AS n FROM carrito_items i INNER JOIN carritos k ON k.id_carrito = i.id_carrito
             WHERE k.usercod = :usercod AND k.estado = 'ACTIVO';",
            ["usercod" => $usercod]
        );
        return intval($fila["n"] ?? 0);
    }

    public static function insertItem(int $idCarrito, array $d)
    {
        return self::executeNonQuery(
            "INSERT INTO carrito_items (id_carrito, id_cabana, fecha_entrada, fecha_salida, adultos, ninos, precio_adulto, precio_nino, noches, subtotal)
             VALUES (:id_carrito, :id_cabana, :fecha_entrada, :fecha_salida, :adultos, :ninos, :precio_adulto, :precio_nino, :noches, :subtotal);",
            [
                "id_carrito" => $idCarrito,
                "id_cabana" => $d["id_cabana"],
                "fecha_entrada" => $d["fecha_entrada"],
                "fecha_salida" => $d["fecha_salida"],
                "adultos" => $d["adultos"],
                "ninos" => $d["ninos"],
                "precio_adulto" => $d["precio_adulto"],
                "precio_nino" => $d["precio_nino"],
                "noches" => $d["noches"],
                "subtotal" => $d["subtotal"],
            ]
        );
    }

    public static function updateItem(int $idItem, int $usercod, array $d)
    {
        return self::executeNonQuery(
            "UPDATE carrito_items i INNER JOIN carritos k ON k.id_carrito = i.id_carrito
             SET i.fecha_entrada = :fecha_entrada, i.fecha_salida = :fecha_salida, i.adultos = :adultos, i.ninos = :ninos,
                 i.precio_adulto = :precio_adulto, i.precio_nino = :precio_nino, i.noches = :noches, i.subtotal = :subtotal
             WHERE i.id_item = :id_item AND k.usercod = :usercod AND k.estado = 'ACTIVO';",
            [
                "fecha_entrada" => $d["fecha_entrada"],
                "fecha_salida" => $d["fecha_salida"],
                "adultos" => $d["adultos"],
                "ninos" => $d["ninos"],
                "precio_adulto" => $d["precio_adulto"],
                "precio_nino" => $d["precio_nino"],
                "noches" => $d["noches"],
                "subtotal" => $d["subtotal"],
                "id_item" => $idItem,
                "usercod" => $usercod,
            ]
        );
    }

    public static function deleteItem(int $idItem, int $usercod)
    {
        return self::executeNonQuery(
            "DELETE i FROM carrito_items i INNER JOIN carritos k ON k.id_carrito = i.id_carrito
             WHERE i.id_item = :id_item AND k.usercod = :usercod AND k.estado = 'ACTIVO';",
            ["id_item" => $idItem, "usercod" => $usercod]
        );
    }

    public static function vaciar(int $usercod)
    {
        return self::executeNonQuery(
            "DELETE i FROM carrito_items i INNER JOIN carritos k ON k.id_carrito = i.id_carrito
             WHERE k.usercod = :usercod AND k.estado = 'ACTIVO';",
            ["usercod" => $usercod]
        );
    }

    // ---- Disponibilidad -------------------------------------------------

    /** ¿La cabaña ya está reservada (pendiente o confirmada) en ese rango? */
    public static function hayConflictoReserva(int $idCabana, string $entrada, string $salida, &$conn = null): bool
    {
        $fila = self::obtenerUnRegistro(
            "SELECT COUNT(*) AS n FROM reservas
             WHERE id_cabana = :id_cabana AND estado IN ('PENDIENTE', 'CONFIRMADA')
             AND fecha_entrada < :salida AND fecha_salida > :entrada;",
            ["id_cabana" => $idCabana, "salida" => $salida, "entrada" => $entrada],
            $conn
        );
        return intval($fila["n"]) > 0;
    }

    /** ¿El mismo usuario ya tiene esa cabaña en su carrito con fechas que se cruzan? */
    public static function hayConflictoCarrito(int $usercod, int $idCabana, string $entrada, string $salida, int $excluirItem = 0): bool
    {
        $fila = self::obtenerUnRegistro(
            "SELECT COUNT(*) AS n FROM carrito_items i INNER JOIN carritos k ON k.id_carrito = i.id_carrito
             WHERE k.usercod = :usercod AND k.estado = 'ACTIVO' AND i.id_cabana = :id_cabana
             AND i.id_item <> :excluir AND i.fecha_entrada < :salida AND i.fecha_salida > :entrada;",
            [
                "usercod" => $usercod,
                "id_cabana" => $idCabana,
                "excluir" => $excluirItem,
                "salida" => $salida,
                "entrada" => $entrada,
            ]
        );
        return intval($fila["n"]) > 0;
    }

    // ---- Confirmación ---------------------------------------------------

    /**
     * Convierte el carrito activo en reservas PENDIENTE, todo o nada.
     * Revalida disponibilidad y precios actuales dentro de la transacción.
     *
     * @return array Reservas creadas (id_reserva, nombre, fechas, total)
     * @throws \DomainException Con un mensaje para mostrar al usuario
     */
    public static function confirmar(int $usercod, string $correo, string $nombreCliente): array
    {
        $conn = \Dao\Dao::getConn();
        $conn->beginTransaction();
        try {
            $carrito = self::obtenerUnRegistro(
                "SELECT id_carrito FROM carritos WHERE usercod = :usercod AND estado = 'ACTIVO' ORDER BY id_carrito DESC LIMIT 1 FOR UPDATE;",
                ["usercod" => $usercod],
                $conn
            );
            $items = $carrito ? self::obtenerRegistros(
                "SELECT id_item, id_cabana, fecha_entrada, fecha_salida, adultos, ninos FROM carrito_items
                 WHERE id_carrito = :id_carrito ORDER BY fecha_entrada, id_item;",
                ["id_carrito" => intval($carrito["id_carrito"])],
                $conn
            ) : [];
            if (count($items) === 0) {
                throw new \DomainException("Tu carrito está vacío.");
            }

            $cliente = self::obtenerUnRegistro(
                "SELECT id_cliente FROM clientes WHERE correo = :correo;",
                ["correo" => $correo],
                $conn
            );
            if ($cliente) {
                $idCliente = intval($cliente["id_cliente"]);
            } else {
                self::executeNonQuery(
                    "INSERT INTO clientes (nombre, correo) VALUES (:nombre, :correo);",
                    ["nombre" => $nombreCliente, "correo" => $correo],
                    $conn
                );
                $idCliente = intval($conn->lastInsertId());
            }

            $hoy = new \DateTimeImmutable("today");
            $creadas = [];
            foreach ($items as $item) {
                // Bloquea la cabaña para que dos confirmaciones simultáneas no se pisen.
                $cabana = self::obtenerUnRegistro(
                    "SELECT * FROM cabanas WHERE id_cabana = :id_cabana FOR UPDATE;",
                    ["id_cabana" => intval($item["id_cabana"])],
                    $conn
                );
                if (!$cabana || $cabana["estado"] !== "DISPONIBLE") {
                    $nom = $cabana ? $cabana["nombre"] : "Una cabaña";
                    throw new \DomainException($nom . " ya no está disponible. Quítala del carrito para continuar.");
                }
                $entrada = new \DateTimeImmutable($item["fecha_entrada"]);
                $salida = new \DateTimeImmutable($item["fecha_salida"]);
                if ($entrada < $hoy) {
                    throw new \DomainException("La fecha de entrada de " . $cabana["nombre"] . " ya pasó. Edítala para continuar.");
                }
                if (self::hayConflictoReserva(intval($item["id_cabana"]), $item["fecha_entrada"], $item["fecha_salida"], $conn)) {
                    throw new \DomainException($cabana["nombre"] . " ya fue reservada en esas fechas. Cambia las fechas para continuar.");
                }

                $noches = (int) $entrada->diff($salida)->days;
                $adultos = intval($item["adultos"]);
                $ninos = intval($item["ninos"]);
                $pa = (float) $cabana["precio_adulto"];
                $pn = (float) $cabana["precio_nino"];
                $total = \Utilities\Cart\CartHelper::subtotal($noches, $adultos, $ninos, $pa, $pn);

                self::executeNonQuery(
                    "INSERT INTO reservas (id_cliente, id_cabana, adultos, ninos, fecha_entrada, fecha_salida,
                        precio_adulto_reserva, precio_nino_reserva, total, estado)
                     VALUES (:id_cliente, :id_cabana, :adultos, :ninos, :fecha_entrada, :fecha_salida,
                        :precio_adulto, :precio_nino, :total, 'PENDIENTE');",
                    [
                        "id_cliente" => $idCliente,
                        "id_cabana" => intval($item["id_cabana"]),
                        "adultos" => $adultos,
                        "ninos" => $ninos,
                        "fecha_entrada" => $item["fecha_entrada"],
                        "fecha_salida" => $item["fecha_salida"],
                        "precio_adulto" => $pa,
                        "precio_nino" => $pn,
                        "total" => $total,
                    ],
                    $conn
                );
                $creadas[] = [
                    "id_reserva" => intval($conn->lastInsertId()),
                    "nombre" => $cabana["nombre"],
                    "fecha_entrada" => $item["fecha_entrada"],
                    "fecha_salida" => $item["fecha_salida"],
                    "noches" => $noches,
                    "adultos" => $adultos,
                    "ninos" => $ninos,
                    "total" => $total,
                ];
            }

            self::executeNonQuery(
                "UPDATE carritos SET estado = 'CONFIRMADO' WHERE id_carrito = :id_carrito;",
                ["id_carrito" => intval($carrito["id_carrito"])],
                $conn
            );
            $conn->commit();
            return $creadas;
        } catch (\Throwable $ex) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            throw $ex;
        }
    }
}
