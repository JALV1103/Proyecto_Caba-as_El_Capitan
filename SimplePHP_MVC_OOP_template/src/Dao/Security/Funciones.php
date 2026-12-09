<?php

namespace Dao\Security;

use Dao\Table;
use Exception;

/**
 * DAO del mantenimiento (Work With) de la tabla funciones.
 * fntyp: CTR = Controlador, MNU = Menú, FNC = Función.
 */
class Funciones extends Table
{
  public static function getFunciones(
    string $partialName = "",
    string $status = "",
    string $orderBy = "",
    bool $orderDescending = false,
    int $page = 0,
    int $itemsPerPage = 10
  ) {
    $sqlstr = "SELECT f.fncod, f.fndsc, f.fnest, f.fntyp,
      CASE f.fnest WHEN 'ACT' THEN 'Activo' WHEN 'INA' THEN 'Inactivo' ELSE 'Sin Asignar' END AS fnestDsc,
      CASE f.fntyp WHEN 'CTR' THEN 'Controlador' WHEN 'MNU' THEN 'Menú' WHEN 'FNC' THEN 'Función' ELSE 'Sin Asignar' END AS fntypDsc
      FROM funciones f";
    $sqlstrCount = "SELECT COUNT(*) AS count FROM funciones f";
    $conditions = [];
    $params = [];
    if ($partialName != "") {
      $conditions[] = "(f.fndsc LIKE :partialName OR f.fncod LIKE :partialCod)";
      $params["partialName"] = "%" . $partialName . "%";
      $params["partialCod"] = "%" . $partialName . "%";
    }
    if (!in_array($status, ["ACT", "INA", ""], true)) {
      throw new Exception("Error Processing Request Status has invalid value");
    }
    if ($status != "") {
      $conditions[] = "f.fnest = :status";
      $params["status"] = $status;
    }
    if (count($conditions) > 0) {
      $sqlstr .= " WHERE " . implode(" AND ", $conditions);
      $sqlstrCount .= " WHERE " . implode(" AND ", $conditions);
    }
    if (!in_array($orderBy, ["fncod", "fndsc", "fntyp", ""], true)) {
      throw new Exception("Error Processing Request OrderBy has invalid value");
    }
    if ($orderBy != "") {
      $sqlstr .= " ORDER BY " . $orderBy;
      if ($orderDescending) {
        $sqlstr .= " DESC";
      }
    }
    $itemsPerPage = max(1, $itemsPerPage);
    $numeroDeRegistros = intval(self::obtenerUnRegistro($sqlstrCount, $params)["count"]);
    $pagesCount = max(1, intval(ceil($numeroDeRegistros / $itemsPerPage)));
    $page = max(0, min($page, $pagesCount - 1));
    $sqlstr .= " LIMIT " . ($page * $itemsPerPage) . ", " . $itemsPerPage;

    $registros = self::obtenerRegistros($sqlstr, $params);
    return ["funciones" => $registros, "total" => $numeroDeRegistros, "page" => $page, "itemsPerPage" => $itemsPerPage];
  }

  public static function getFuncionById(string $fncod)
  {
    $sqlstr = "SELECT f.fncod, f.fndsc, f.fnest, f.fntyp FROM funciones f WHERE f.fncod = :fncod";
    $params = ["fncod" => $fncod];
    return self::obtenerUnRegistro($sqlstr, $params);
  }

  public static function insertFuncion(string $fncod, string $fndsc, string $fnest, string $fntyp)
  {
    $sqlstr = "INSERT INTO funciones (fncod, fndsc, fnest, fntyp) VALUES (:fncod, :fndsc, :fnest, :fntyp)";
    $params = [
      "fncod" => $fncod,
      "fndsc" => $fndsc,
      "fnest" => $fnest,
      "fntyp" => $fntyp
    ];
    return self::executeNonQuery($sqlstr, $params);
  }

  public static function updateFuncion(string $fncod, string $fndsc, string $fnest, string $fntyp)
  {
    $sqlstr = "UPDATE funciones SET fndsc = :fndsc, fnest = :fnest, fntyp = :fntyp WHERE fncod = :fncod";
    $params = [
      "fncod" => $fncod,
      "fndsc" => $fndsc,
      "fnest" => $fnest,
      "fntyp" => $fntyp
    ];
    return self::executeNonQuery($sqlstr, $params);
  }

  public static function deleteFuncion(string $fncod)
  {
    $sqlstr = "DELETE FROM funciones WHERE fncod = :fncod";
    $params = ["fncod" => $fncod];
    return self::executeNonQuery($sqlstr, $params);
  }
}
