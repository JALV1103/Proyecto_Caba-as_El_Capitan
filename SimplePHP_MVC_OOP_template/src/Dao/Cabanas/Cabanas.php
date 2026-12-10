<?php

namespace Dao\Cabanas;

use Dao\Table;

class Cabanas extends Table
{
    private const CAMPOS = "numero_cabana, nombre, descripcion, imagen, capacidad_adultos, capacidad_ninos, capacidad_total, precio_adulto, precio_nino, estado";

    public static function getAll(): array
    {
        return self::obtenerRegistros("SELECT * FROM cabanas ORDER BY numero_cabana;", []);
    }

    public static function getById(int $id)
    {
        return self::obtenerUnRegistro(
            "SELECT * FROM cabanas WHERE id_cabana = :id_cabana;",
            ["id_cabana" => $id]
        );
    }

    public static function getNextNumeroCabana(): int
    {
        $fila = self::obtenerUnRegistro(
            "SELECT COALESCE(MAX(numero_cabana), 0) + 1 AS siguiente FROM cabanas;",
            []
        );
        return max(1, intval($fila["siguiente"] ?? 1));
    }

    public static function insert(array $datos)
    {
        return self::executeNonQuery(
            "INSERT INTO cabanas (" . self::CAMPOS . ") VALUES (:numero_cabana, :nombre, :descripcion, :imagen, :capacidad_adultos, :capacidad_ninos, :capacidad_total, :precio_adulto, :precio_nino, :estado);",
            $datos
        );
    }

    public static function update(int $id, array $datos)
    {
        $datos["id_cabana"] = $id;
        return self::executeNonQuery(
            "UPDATE cabanas SET numero_cabana = :numero_cabana, nombre = :nombre, descripcion = :descripcion, imagen = :imagen, capacidad_adultos = :capacidad_adultos, capacidad_ninos = :capacidad_ninos, capacidad_total = :capacidad_total, precio_adulto = :precio_adulto, precio_nino = :precio_nino, estado = :estado WHERE id_cabana = :id_cabana;",
            $datos
        );
    }

    public static function delete(int $id)
    {
        return self::executeNonQuery(
            "DELETE FROM cabanas WHERE id_cabana = :id_cabana;",
            ["id_cabana" => $id]
        );
    }
}
