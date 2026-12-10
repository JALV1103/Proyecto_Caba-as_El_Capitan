<?php
namespace Dao\Security;

if (version_compare(phpversion(), '7.4.0', '<')) {
        define('PASSWORD_ALGORITHM', 1);  //BCRYPT
} else {
    define('PASSWORD_ALGORITHM', '2y');  //BCRYPT
}
/*
usercod     bigint(10) AI PK
useremail   varchar(80)
username    varchar(80)
userpswd    varchar(128)
userfching  datetime
userpswdest char(3)
userpswdexp datetime
userest     char(3)
useractcod  varchar(128)
userpswdchg varchar(128)
usertipo    char(3)

 */

use Exception;

class Security extends \Dao\Table
{
    static public function getUsuarios($filter = "", $page = -1, $items = 0)
    {
        $sqlstr = "";
        if ($filter == "" && $page == -1 && $items == 0) {
            $sqlstr = "SELECT * FROM usuario;";
        } else {
            //TODO: Terminar consultas FACET
            if ($page = -1 and $items = 0) {
                $sqlstr = sprintf("SELECT * FROM usuarios %s;", $filter);
            } else {
                $offset = ($page -1 * $items);
                $sqlstr = sprintf(
                    "SELECT * FROM usuarios %s limit %d, %d;",
                    $filter,
                    $offset,
                    $items
                );
            }
        }
        return self::obtenerRegistros($sqlstr, array());
    }

    static public function newUsuario($email, $password, $userName = "", $phone = "", $rolescod = "CLIENTE")
    {
        $email = strtolower(trim((string) $email));
        $cleanName = trim((string) $userName);
        $cleanPhone = trim((string) $phone);
        $rolePermitido = in_array($rolescod, array("CLIENTE", "ADMIN"), true) ? $rolescod : "CLIENTE";
        $userTipo = $rolePermitido === "ADMIN" ? UsuarioTipo::ADMINITRADAOR : UsuarioTipo::PUBLICO;

        if (!\Utilities\Validators::IsValidEmail($email)) {
            throw new Exception("Correo no es válido");
        }
        if (!\Utilities\Validators::IsValidPassword($password)) {
            throw new Exception("Contraseña debe ser almenos 8 caracteres, 1 número, 1 mayúscula, 1 símbolo especial");
        }
        if (self::getUsuarioByEmail($email)) {
            throw new Exception("Ya existe una cuenta registrada con ese correo electrónico.");
        }

        if ($cleanName === "") {
            $cleanName = explode("@", $email)[0] ?: "Cliente";
        }

        $newUser = self::_usuarioStruct();
        //Tratamiento de la Contraseña
        $hashedPassword = self::_hashPassword($password);

        unset($newUser["usercod"]);
        unset($newUser["userfching"]);
        unset($newUser["userpswdchg"]);

        $newUser["useremail"] = $email;
        $newUser["username"] = mb_substr($cleanName, 0, 80);
        $newUser["userphone"] = $cleanPhone !== "" ? mb_substr($cleanPhone, 0, 20) : null;
        $newUser["userpswd"] = $hashedPassword;
        $newUser["userpswdest"] = Estados::ACTIVO;
        $newUser["userpswdexp"] = date('Y-m-d', time() + 7776000);  //(3*30*24*60*60) (m d h mi s)
        $newUser["userest"] = Estados::ACTIVO;
        $newUser["useractcod"] = hash("sha256", $email.time());
        $newUser["usertipo"] = $userTipo;

        $sqlIns = "INSERT INTO `usuario` (`useremail`, `username`, `userphone`, `userpswd`,
            `userfching`, `userpswdest`, `userpswdexp`, `userest`, `useractcod`,
            `userpswdchg`, `usertipo`)
            VALUES
            ( :useremail, :username, :userphone, :userpswd,
            now(), :userpswdest, :userpswdexp, :userest, :useractcod,
            now(), :usertipo);";

        $inserted = self::executeNonQuery($sqlIns, $newUser);
        if ($inserted) {
            $newUserCod = intval(self::getConn()->lastInsertId());
            if ($newUserCod > 0) {
                $sqlAssignRole = "INSERT IGNORE INTO roles_usuarios (usercod, rolescod, roleuserest, roleuserfch, roleuserexp)
                    SELECT :usercod, rolescod, 'ACT', NOW(), '2099-12-31'
                    FROM roles WHERE rolescod = :rolescod;";
                self::executeNonQuery($sqlAssignRole, array(
                    "usercod" => $newUserCod,
                    "rolescod" => $rolePermitido,
                ));
            }
        }
        return $inserted;

    }

    static public function getUsuariosConRoles(): array
    {
        $sql = "SELECT u.usercod, u.username, u.useremail, u.userphone, u.usertipo, u.userest, u.userfching,
                    COALESCE(GROUP_CONCAT(DISTINCT ru.rolescod ORDER BY ru.rolescod SEPARATOR ', '), 'Sin rol') AS roles
                FROM usuario u
                LEFT JOIN roles_usuarios ru ON ru.usercod = u.usercod AND ru.roleuserest = 'ACT'
                GROUP BY u.usercod, u.username, u.useremail, u.userphone, u.usertipo, u.userest, u.userfching
                ORDER BY u.usercod DESC;";
        return self::obtenerRegistros($sql, array());
    }

    static public function getUsuarioByEmail($email)
    {
        $sqlstr = "SELECT * from `usuario` where `useremail` = :useremail ;";
        $params = array("useremail"=>$email);

        return self::obtenerUnRegistro($sqlstr, $params);
    }

    static public function getUsuarioById(int $usercod)
    {
        return self::obtenerUnRegistro(
            "SELECT * FROM `usuario` WHERE `usercod` = :usercod;",
            array("usercod" => $usercod)
        );
    }

    static public function isUsuarioActivo(int $usercod): bool
    {
        if ($usercod <= 0) {
            return false;
        }
        $row = self::obtenerUnRegistro(
            "SELECT `userest` FROM `usuario` WHERE `usercod` = :usercod LIMIT 1;",
            array("usercod" => $usercod)
        );
        return is_array($row) && ($row["userest"] ?? "") === Estados::ACTIVO;
    }

    static public function contarAdminsActivos(int $excluirUsercod = 0): int
    {
        $row = self::obtenerUnRegistro(
            "SELECT COUNT(DISTINCT u.usercod) AS total
             FROM `usuario` u
             INNER JOIN `roles_usuarios` ru ON ru.usercod = u.usercod
             WHERE u.userest = :activo
               AND ru.rolescod = 'ADMIN'
               AND ru.roleuserest = :activo
               AND (ru.roleuserexp IS NULL OR ru.roleuserexp >= CURDATE())
               AND u.usercod <> :excluir;",
            array(
                "activo" => Estados::ACTIVO,
                "excluir" => $excluirUsercod,
            )
        );
        return intval($row["total"] ?? 0);
    }

    static public function updateUsuarioEstado(int $usercod, string $nuevoEstado): bool
    {
        if (!in_array($nuevoEstado, array(Estados::ACTIVO, Estados::INACTIVO), true)) {
            return false;
        }
        return self::executeNonQuery(
            "UPDATE `usuario` SET `userest` = :userest WHERE `usercod` = :usercod;",
            array(
                "userest" => $nuevoEstado,
                "usercod" => $usercod,
            )
        );
    }

    static private function _saltPassword($password)
    {
        return hash_hmac(
            "sha256",
            $password,
            \Utilities\Context::getContextByKey("PWD_HASH")
        );
    }

    static private function _hashPassword($password)
    {
        return password_hash(self::_saltPassword($password), PASSWORD_ALGORITHM);
    }

    static public function verifyPassword($raw_password, $hash_password)
    {
        return password_verify(
            self::_saltPassword($raw_password),
            $hash_password
        );
    }


    static private function _usuarioStruct()
    {
        return array(
            "usercod"      => "",
            "useremail"    => "",
            "username"     => "",
            "userphone"    => null,
            "userpswd"     => "",
            "userfching"   => "",
            "userpswdest"  => "",
            "userpswdexp"  => "",
            "userest"      => "",
            "useractcod"   => "",
            "userpswdchg"  => "",
            "usertipo"     => "",
        );
    }

    static public function getFeature($fncod)
    {
        $sqlstr = "SELECT * from funciones where fncod=:fncod;";
        $featuresList = self::obtenerRegistros($sqlstr, array("fncod"=>$fncod));
        return count($featuresList) > 0;
    }

    static public function addNewFeature($fncod, $fndsc, $fnest, $fntyp )
    {
        $sqlins = "INSERT INTO `funciones` (`fncod`, `fndsc`, `fnest`, `fntyp`)
            VALUES (:fncod , :fndsc , :fnest , :fntyp );";

        return self::executeNonQuery(
            $sqlins,
            array(
                "fncod" => $fncod,
                "fndsc" => $fndsc,
                "fnest" => $fnest,
                "fntyp" => $fntyp
            )
        );
    }

    static public function getFeatureByUsuario($userCod, $fncod)
    {
        $sqlstr = "SELECT 1
            FROM funciones_roles a
            INNER JOIN roles_usuarios b ON a.rolescod = b.rolescod
            INNER JOIN roles r ON r.rolescod = a.rolescod
            INNER JOIN funciones f ON f.fncod = a.fncod
            WHERE a.fnrolest = 'ACT'
              AND b.roleuserest = 'ACT'
              AND r.rolesest = 'ACT'
              AND f.fnest = 'ACT'
              AND (a.fnexp IS NULL OR a.fnexp >= CURDATE())
              AND (b.roleuserexp IS NULL OR b.roleuserexp >= CURDATE())
              AND b.usercod = :usercod
              AND a.fncod = :fncod
            LIMIT 1;";
        $resultados = self::obtenerRegistros(
            $sqlstr,
            array(
                "usercod" => $userCod,
                "fncod" => $fncod
            )
        );
        return count($resultados) > 0;
    }

    static public function getRol($rolescod)
    {
        $sqlstr = "SELECT * from roles where rolescod=:rolescod;";
        $featuresList = self::obtenerRegistros($sqlstr, array("rolescod" => $rolescod));
        return count($featuresList) > 0;
    }

    static public function addNewRol($rolescod, $rolesdsc, $rolesest)
    {
        $sqlins = "INSERT INTO `roles` (`rolescod`, `rolesdsc`, `rolesest`)
        VALUES (:rolescod, :rolesdsc, :rolesest);";

        return self::executeNonQuery(
            $sqlins,
            array(
                "rolescod" => $rolescod,
                "rolesdsc" => $rolesdsc,
                "rolesest" => $rolesest
            )
        );
    }

    static public function isUsuarioInRol($userCod, $rolescod)
    {
        $sqlstr = "select * from roles a inner join
        roles_usuarios b on a.rolescod = b.rolescod where a.rolesest = 'ACT'
        and b.usercod=:usercod and a.rolescod=:rolescod limit 1;";
        $resultados = self::obtenerRegistros(
            $sqlstr,
            array(
                "usercod" => $userCod,
                "rolescod" => $rolescod
            )
        );
        return count($resultados) > 0;
    }

    static public function getRolesByUsuario($userCod)
    {
        $sqlstr = "select * from roles a inner join
        roles_usuarios b on a.rolescod = b.rolescod where a.rolesest = 'ACT'
        and b.usercod=:usercod;";
        $resultados = self::obtenerRegistros(
            $sqlstr,
            array(
                "usercod" => $userCod
            )
        );
        return $resultados;
    }

    static public function removeRolFromUser($userCod, $rolescod)
    {
        $sqldel = "UPDATE roles_usuarios set roleuserest='INA' 
        where rolescod=:rolescod and usercod=:usercod;";
        return self::executeNonQuery(
            $sqldel,
            array("rolescod"=>$rolescod, "usercod"=>$userCod)
        );
    }

    static public function removeFeatureFromRol($fncod, $rolescod)
    {
        $sqldel = "UPDATE funciones_roles set fnrolest='INA'
        where fncod=:fncod and rolescod=:rolescod;";
        return self::executeNonQuery(
            $sqldel,
            array("fncod" => $fncod, "rolescod" => $rolescod)
        );
    }
    static public function getUnAssignedFeatures($rolescod)
    {
        
    }
    static public function getUnAssignedRoles($userCod)
    {

    }
    private function __construct()
    {
    }
    private function __clone()
    {
    }
}


?>
