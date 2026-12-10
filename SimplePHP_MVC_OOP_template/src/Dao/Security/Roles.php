<?php

namespace Dao\Security;

use Dao\Table;
use Exception;

/**
 * DAO del mantenimiento (Work With) de la tabla roles.
 */
class Roles extends Table
{
  public static function getRoles(
    string $partialName = "",
    string $status = "",
    string $orderBy = "",
    bool $orderDescending = false,
    int $page = 0,
    int $itemsPerPage = 10
  ) {
    $sqlstr = "SELECT r.rolescod, r.rolesdsc, r.rolesest,
      CASE r.rolesest WHEN 'ACT' THEN 'Activo' WHEN 'INA' THEN 'Inactivo' ELSE 'Sin Asignar' END AS rolesestDsc
      FROM roles r";
    $sqlstrCount = "SELECT COUNT(*) AS count FROM roles r";
    $conditions = [];
    $params = [];
    if ($partialName != "") {
      $conditions[] = "(r.rolesdsc LIKE :partialName OR r.rolescod LIKE :partialCod)";
      $params["partialName"] = "%" . $partialName . "%";
      $params["partialCod"] = "%" . $partialName . "%";
    }
    if (!in_array($status, ["ACT", "INA", ""], true)) {
      throw new Exception("Error Processing Request Status has invalid value");
    }
    if ($status != "") {
      $conditions[] = "r.rolesest = :status";
      $params["status"] = $status;
    }
    if (count($conditions) > 0) {
      $sqlstr .= " WHERE " . implode(" AND ", $conditions);
      $sqlstrCount .= " WHERE " . implode(" AND ", $conditions);
    }
    if (!in_array($orderBy, ["rolescod", "rolesdsc", ""], true)) {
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
    return ["roles" => $registros, "total" => $numeroDeRegistros, "page" => $page, "itemsPerPage" => $itemsPerPage];
  }

  public static function getRolById(string $rolescod)
  {
    $sqlstr = "SELECT r.rolescod, r.rolesdsc, r.rolesest FROM roles r WHERE r.rolescod = :rolescod";
    $params = ["rolescod" => $rolescod];
    return self::obtenerUnRegistro($sqlstr, $params);
  }

  public static function insertRol(string $rolescod, string $rolesdsc, string $rolesest)
  {
    $sqlstr = "INSERT INTO roles (rolescod, rolesdsc, rolesest) VALUES (:rolescod, :rolesdsc, :rolesest)";
    $params = [
      "rolescod" => $rolescod,
      "rolesdsc" => $rolesdsc,
      "rolesest" => $rolesest
    ];
    return self::executeNonQuery($sqlstr, $params);
  }

  public static function updateRol(string $rolescod, string $rolesdsc, string $rolesest)
  {
    $sqlstr = "UPDATE roles SET rolesdsc = :rolesdsc, rolesest = :rolesest WHERE rolescod = :rolescod";
    $params = [
      "rolescod" => $rolescod,
      "rolesdsc" => $rolesdsc,
      "rolesest" => $rolesest
    ];
    return self::executeNonQuery($sqlstr, $params);
  }

  public static function deleteRol(string $rolescod)
  {
    $params = ["rolescod" => $rolescod];
    $sqlstr = "DELETE FROM roles WHERE rolescod = :rolescod";
    return self::executeNonQuery($sqlstr, $params);
  }
}
