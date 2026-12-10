<?php

namespace Dao\Security;

use Dao\Table;
use Exception;

/**
 * DAO del mantenimiento (Work With) de la tabla usuario.
 */
class Usuarios extends Table
{
  public static function getUsuarios(
    string $partialName = "",
    string $status = "",
    string $orderBy = "",
    bool $orderDescending = false,
    int $page = 0,
    int $itemsPerPage = 10
  ) {
    $sqlstr = "SELECT u.usercod, u.useremail, u.username, u.usertipo, u.userest,
      CASE u.usertipo WHEN 'PBL' THEN 'Público' WHEN 'ADM' THEN 'Administrador' WHEN 'RES' THEN 'Encargado' WHEN 'AUD' THEN 'Auditor' ELSE 'Sin Asignar' END AS usertipoDsc,
      CASE u.userest WHEN 'ACT' THEN 'Activo' WHEN 'INA' THEN 'Inactivo' WHEN 'BLQ' THEN 'Bloqueado' WHEN 'SUS' THEN 'Suspendido' ELSE 'Sin Asignar' END AS userestDsc,
      COALESCE((SELECT GROUP_CONCAT(ru.rolescod ORDER BY ru.rolescod SEPARATOR ', ') FROM roles_usuarios ru WHERE ru.usercod = u.usercod AND ru.roleuserest = 'ACT'), 'Sin rol') AS userroles
      FROM usuario u";
    $sqlstrCount = "SELECT COUNT(*) AS count FROM usuario u";
    $conditions = [];
    $params = [];
    if ($partialName != "") {
      $conditions[] = "(u.username LIKE :partialName OR u.useremail LIKE :partialEmail)";
      $params["partialName"] = "%" . $partialName . "%";
      $params["partialEmail"] = "%" . $partialName . "%";
    }
    if (!in_array($status, ["ACT", "INA", "BLQ", "SUS", ""], true)) {
      throw new Exception("Error Processing Request Status has invalid value");
    }
    if ($status != "") {
      $conditions[] = "u.userest = :status";
      $params["status"] = $status;
    }
    if (count($conditions) > 0) {
      $sqlstr .= " WHERE " . implode(" AND ", $conditions);
      $sqlstrCount .= " WHERE " . implode(" AND ", $conditions);
    }
    if (!in_array($orderBy, ["usercod", "useremail", "username", ""], true)) {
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
    return ["usuarios" => $registros, "total" => $numeroDeRegistros, "page" => $page, "itemsPerPage" => $itemsPerPage];
  }

  public static function getUsuarioById(int $usercod)
  {
    $sqlstr = "SELECT u.usercod, u.useremail, u.username, u.usertipo, u.userest FROM usuario u WHERE u.usercod = :usercod";
    $params = ["usercod" => $usercod];
    return self::obtenerUnRegistro($sqlstr, $params);
  }

  public static function insertUsuario(
    string $useremail,
    string $username,
    string $userpswd,
    string $usertipo,
    string $userest
  ) {
    $sqlstr = "INSERT INTO usuario (useremail, username, userpswd, userfching, userpswdest, userpswdexp, userest, useractcod, userpswdchg, usertipo)
      VALUES (:useremail, :username, :userpswd, NOW(), :userpswdest, :userpswdexp, :userest, :useractcod, NOW(), :usertipo)";
    $params = [
      "useremail" => $useremail,
      "username" => $username,
      "userpswd" => self::hashPassword($userpswd),
      "userpswdest" => Estados::ACTIVO,
      "userpswdexp" => date("Y-m-d", time() + 7776000),
      "userest" => $userest,
      "useractcod" => hash("sha256", $useremail . time()),
      "usertipo" => $usertipo
    ];
    return self::executeNonQuery($sqlstr, $params);
  }

  /**
   * Actualiza el usuario. Si $userpswd viene vacío no se modifica la contraseña.
   */
  public static function updateUsuario(
    int $usercod,
    string $useremail,
    string $username,
    string $usertipo,
    string $userest,
    string $userpswd = ""
  ) {
    $sets = "useremail = :useremail, username = :username, usertipo = :usertipo, userest = :userest";
    $params = [
      "usercod" => $usercod,
      "useremail" => $useremail,
      "username" => $username,
      "usertipo" => $usertipo,
      "userest" => $userest
    ];
    if ($userpswd !== "") {
      $sets .= ", userpswd = :userpswd, userpswdchg = NOW(), userpswdest = :userpswdest, userpswdexp = :userpswdexp";
      $params["userpswd"] = self::hashPassword($userpswd);
      $params["userpswdest"] = Estados::ACTIVO;
      $params["userpswdexp"] = date("Y-m-d", time() + 7776000);
    }
    $sqlstr = "UPDATE usuario SET " . $sets . " WHERE usercod = :usercod";
    return self::executeNonQuery($sqlstr, $params);
  }

  public static function deleteUsuario(int $usercod)
  {
    self::executeNonQuery("DELETE FROM roles_usuarios WHERE usercod = :usercod", ["usercod" => $usercod]);
    $sqlstr = "DELETE FROM usuario WHERE usercod = :usercod";
    $params = ["usercod" => $usercod];
    return self::executeNonQuery($sqlstr, $params);
  }

  public static function getRolesActivos()
  {
    $sqlstr = "SELECT rolescod, rolesdsc FROM roles WHERE rolesest = 'ACT' ORDER BY rolesdsc";
    return self::obtenerRegistros($sqlstr, []);
  }

  public static function getRolDeUsuario(int $usercod): string
  {
    $sqlstr = "SELECT rolescod FROM roles_usuarios WHERE usercod = :usercod AND roleuserest = 'ACT' ORDER BY roleuserfch DESC LIMIT 1";
    $row = self::obtenerUnRegistro($sqlstr, ["usercod" => $usercod]);
    return $row ? strval($row["rolescod"]) : "";
  }

  /**
   * Deja al usuario con un solo rol activo: los demás quedan en INA y el indicado en ACT.
   */
  public static function setRolDeUsuario(int $usercod, string $rolescod)
  {
    self::executeNonQuery(
      "UPDATE roles_usuarios SET roleuserest = 'INA' WHERE usercod = :usercod AND rolescod <> :rolescod",
      ["usercod" => $usercod, "rolescod" => $rolescod]
    );
    return self::executeNonQuery(
      "INSERT INTO roles_usuarios (usercod, rolescod, roleuserest, roleuserfch, roleuserexp)
       VALUES (:usercod, :rolescod, 'ACT', NOW(), NULL)
       ON DUPLICATE KEY UPDATE roleuserest = 'ACT'",
      ["usercod" => $usercod, "rolescod" => $rolescod]
    );
  }

  // Misma forma de proteger la contraseña que usa Dao\Security\Security (HMAC + bcrypt).
  private static function hashPassword(string $password): string
  {
    $salted = hash_hmac("sha256", $password, \Utilities\Context::getContextByKey("PWD_HASH"));
    return password_hash($salted, PASSWORD_BCRYPT);
  }
}
