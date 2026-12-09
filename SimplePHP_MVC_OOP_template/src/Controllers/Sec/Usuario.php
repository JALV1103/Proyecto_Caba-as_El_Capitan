<?php

namespace Controllers\Sec;

use Controllers\PrivateController;
use Controllers\PrivateNoAuthException;
use Views\Renderer;
use Dao\Security\Estados;
use Dao\Security\Security as SecurityDao;
use Dao\Security\Usuarios as UsuariosDao;
use Utilities\Site;
use Utilities\Validators;

class Usuario extends PrivateController
{
  private $viewData = [];
  private $mode = "DSP";
  private $modeDescriptions = [
    "DSP" => "Detalle de %s %s",
    "INS" => "Nuevo Usuario",
    "UPD" => "Editar %s %s",
    "DEL" => "Eliminar %s %s"
  ];
  private $readonly = "readonly";
  private $showCommitBtn = true;
  private $showPassword = true;
  private $usuario = [
    "usercod" => 0,
    "useremail" => "",
    "username" => "",
    "usertipo" => "PBL",
    "userest" => "ACT",
    "rolescod" => ""
  ];
  private $userpswd = "";
  private $usuario_xss_token = "";

  public function run(): void
  {
    try {
      $this->getData();
      if ($this->isPostBack()) {
        if ($this->validateData()) {
          $this->handlePostAction();
        }
      }
      $this->setViewData();
      Renderer::render("security/usuario", $this->viewData);
    } catch (PrivateNoAuthException $ex) {
      throw $ex;
    } catch (\Exception $ex) {
      Site::redirectToWithMsg(
        "index.php?page=Sec_Usuarios",
        $ex->getMessage()
      );
    }
  }

  private function getData()
  {
    $this->mode = isset($_GET["mode"]) && is_string($_GET["mode"]) ? $_GET["mode"] : "NOF";
    if (isset($this->modeDescriptions[$this->mode])) {
      if ($this->mode !== "DSP" && !$this->isFeatureAutorized("FNC_USUARIOS_GESTIONAR")) {
        throw new PrivateNoAuthException();
      }
      $this->readonly = in_array($this->mode, ["DSP", "DEL"], true) ? "readonly" : "";
      $this->showCommitBtn = $this->mode !== "DSP";
      $this->showPassword = in_array($this->mode, ["INS", "UPD"], true);
      if ($this->mode !== "INS") {
        $usercod = $_GET["usercod"] ?? "";
        if (!is_string($usercod) || !ctype_digit($usercod)) {
          throw new \Exception("El código del usuario no es válido", 1);
        }
        $this->usuario = UsuariosDao::getUsuarioById(intval($usercod));
        if (!$this->usuario) {
          throw new \Exception("No se encontró el Usuario", 1);
        }
        $this->usuario["rolescod"] = UsuariosDao::getRolDeUsuario(intval($usercod));
      }
    } else {
      throw new \Exception("Formulario cargado en modalidad invalida", 1);
    }
  }


  private function postString(string $key): string
  {
    $value = $_POST[$key] ?? "";
    return is_string($value) ? $value : "";
  }

  private function validateData()
  {
    $this->usuario_xss_token = $this->postString("usuario_xss_token");
    if ($this->mode === "DEL") {
      return true;
    }
    $errors = [];
    $this->usuario["usercod"] = intval($_POST["usercod"] ?? "");
    $this->usuario["useremail"] = strtolower(trim($this->postString("useremail")));
    $this->usuario["username"] = trim($this->postString("username"));
    $this->usuario["usertipo"] = $this->postString("usertipo");
    $this->usuario["userest"] = $this->postString("userest");
    $this->usuario["rolescod"] = $this->postString("rolescod");
    $this->userpswd = $this->postString("userpswd");

    if (Validators::IsEmpty($this->usuario["useremail"])) {
      $errors["useremail_error"] = "El correo del usuario es requerido";
    } elseif (!Validators::IsValidEmail($this->usuario["useremail"])) {
      $errors["useremail_error"] = "El correo no tiene el formato adecuado";
    }

    if (Validators::IsEmpty($this->usuario["username"])) {
      $errors["username_error"] = "El nombre del usuario es requerido";
    }

    if ($this->mode === "INS" || $this->userpswd !== "") {
      if (!Validators::IsValidPassword($this->userpswd)) {
        $errors["userpswd_error"] = "La contraseña debe tener de 8 a 32 caracteres, una mayúscula, una minúscula, un número y un caracter especial";
      }
    }

    if (!in_array($this->usuario["usertipo"], ["ADM", "RES", "PBL"], true)) {
      $errors["usertipo_error"] = "El tipo de usuario es invalido";
    }

    if (!in_array($this->usuario["userest"], Estados::toArray(), true)) {
      $errors["userest_error"] = "El estado del usuario es invalido";
    }

    $rolesValidos = array_column(UsuariosDao::getRolesActivos(), "rolescod");
    if (!in_array($this->usuario["rolescod"], $rolesValidos, true)) {
      $errors["rolescod_error"] = "Debe seleccionar un rol activo";
    }

    if (count($errors) > 0) {
      foreach ($errors as $key => $value) {
        $this->usuario[$key] = $value;
      }
      return false;
    }
    return true;
  }

  private function handlePostAction()
  {
    switch ($this->mode) {
      case "INS":
        $this->handleInsert();
        break;
      case "UPD":
        $this->handleUpdate();
        break;
      case "DEL":
        $this->handleDelete();
        break;
      default:
        throw new \Exception("Modo invalido", 1);
        break;
    }
  }

  private function handleInsert()
  {
    $result = UsuariosDao::insertUsuario(
      $this->usuario["useremail"],
      $this->usuario["username"],
      $this->userpswd,
      $this->usuario["usertipo"],
      $this->usuario["userest"]
    );
    if ($result > 0) {
      $nuevo = SecurityDao::getUsuarioByEmail($this->usuario["useremail"]);
      UsuariosDao::setRolDeUsuario(intval($nuevo["usercod"]), $this->usuario["rolescod"]);
      Site::redirectToWithMsg(
        "index.php?page=Sec_Usuarios",
        "Usuario creado exitosamente"
      );
    }
  }

  private function handleUpdate()
  {
    $result = UsuariosDao::updateUsuario(
      intval($this->usuario["usercod"]),
      $this->usuario["useremail"],
      $this->usuario["username"],
      $this->usuario["usertipo"],
      $this->usuario["userest"],
      $this->userpswd
    );
    if ($result > 0) {
      UsuariosDao::setRolDeUsuario(intval($this->usuario["usercod"]), $this->usuario["rolescod"]);
      Site::redirectToWithMsg(
        "index.php?page=Sec_Usuarios",
        "Usuario actualizado exitosamente"
      );
    }
  }

  private function handleDelete()
  {
    $result = UsuariosDao::deleteUsuario(intval($this->usuario["usercod"]));
    if ($result > 0) {
      Site::redirectToWithMsg(
        "index.php?page=Sec_Usuarios",
        "Usuario eliminado exitosamente"
      );
    }
  }

  private function setViewData(): void
  {
    $this->viewData["mode"] = $this->mode;
    $this->viewData["usuario_xss_token"] = $this->usuario_xss_token;
    $this->viewData["FormTitle"] = sprintf(
      $this->modeDescriptions[$this->mode],
      $this->usuario["usercod"],
      htmlspecialchars(strval($this->usuario["username"]))
    );
    $this->viewData["showCommitBtn"] = $this->showCommitBtn;
    $this->viewData["showPassword"] = $this->showPassword;
    $this->viewData["readonly"] = $this->readonly;
    $this->viewData["pswdHint"] = $this->mode === "UPD" ? "Dejar vacío para conservar la contraseña actual" : "Contraseña";

    $this->usuario["usertipo_" . strtolower(strval($this->usuario["usertipo"]))] = "selected";
    $this->usuario["userest_" . strtolower(strval($this->usuario["userest"]))] = "selected";

    $rolesOptions = [];
    foreach (UsuariosDao::getRolesActivos() as $rol) {
      $rolesOptions[] = [
        "rolescod" => htmlspecialchars($rol["rolescod"]),
        "rolesdsc" => htmlspecialchars(strval($rol["rolesdsc"])),
        "selected" => $rol["rolescod"] === $this->usuario["rolescod"] ? "selected" : ""
      ];
    }
    $this->viewData["rolesOptions"] = $rolesOptions;

    $this->viewData["usuario"] = array_map(
      function ($value) {
        return is_string($value) ? htmlspecialchars($value) : $value;
      },
      $this->usuario
    );
    if ($this->mode === "INS") {
      $this->viewData["usuario"]["usercod"] = "";
    }
  }
}
