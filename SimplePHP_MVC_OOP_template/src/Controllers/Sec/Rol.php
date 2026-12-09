<?php

namespace Controllers\Sec;

use Controllers\PrivateController;
use Controllers\PrivateNoAuthException;
use Views\Renderer;
use Dao\Security\Roles as RolesDao;
use Utilities\Site;
use Utilities\Validators;

class Rol extends PrivateController
{
  private $viewData = [];
  private $mode = "DSP";
  private $modeDescriptions = [
    "DSP" => "Detalle de %s %s",
    "INS" => "Nuevo Rol",
    "UPD" => "Editar %s %s",
    "DEL" => "Eliminar %s %s"
  ];
  private $readonly = "readonly";
  private $pkReadonly = "readonly";
  private $showCommitBtn = true;
  private $rol = [
    "rolescod" => "",
    "rolesdsc" => "",
    "rolesest" => "ACT"
  ];
  private $rol_xss_token = "";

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
      Renderer::render("security/rol", $this->viewData);
    } catch (PrivateNoAuthException $ex) {
      throw $ex;
    } catch (\Exception $ex) {
      Site::redirectToWithMsg(
        "index.php?page=Sec_Roles",
        $ex->getMessage()
      );
    }
  }

  private function getData()
  {
    $this->mode = isset($_GET["mode"]) && is_string($_GET["mode"]) ? $_GET["mode"] : "NOF";
    if (isset($this->modeDescriptions[$this->mode])) {
      if ($this->mode !== "DSP" && !$this->isFeatureAutorized("FNC_ROLES_GESTIONAR")) {
        throw new PrivateNoAuthException();
      }
      $this->readonly = in_array($this->mode, ["DSP", "DEL"], true) ? "readonly" : "";
      $this->pkReadonly = $this->mode === "INS" ? "" : "readonly";
      $this->showCommitBtn = $this->mode !== "DSP";
      if ($this->mode !== "INS") {
        $rolescod = $_GET["rolescod"] ?? "";
        if (!is_string($rolescod) || Validators::IsEmpty($rolescod)) {
          throw new \Exception("El código del rol no es válido", 1);
        }
        $this->rol = RolesDao::getRolById($rolescod);
        if (!$this->rol) {
          throw new \Exception("No se encontró el Rol", 1);
        }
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
    $this->rol_xss_token = $this->postString("rol_xss_token");
    if ($this->mode === "DEL") {
      return true;
    }
    $errors = [];
    $this->rol["rolescod"] = trim($this->postString("rolescod"));
    $this->rol["rolesdsc"] = trim($this->postString("rolesdsc"));
    $this->rol["rolesest"] = $this->postString("rolesest");

    if (Validators::IsEmpty($this->rol["rolescod"])) {
      $errors["rolescod_error"] = "El código del rol es requerido";
    }

    if (Validators::IsEmpty($this->rol["rolesdsc"])) {
      $errors["rolesdsc_error"] = "La descripción del rol es requerida";
    }

    if (!in_array($this->rol["rolesest"], ["ACT", "INA"], true)) {
      $errors["rolesest_error"] = "El estado del rol es invalido";
    }

    if (count($errors) > 0) {
      foreach ($errors as $key => $value) {
        $this->rol[$key] = $value;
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
    $result = RolesDao::insertRol(
      $this->rol["rolescod"],
      $this->rol["rolesdsc"],
      $this->rol["rolesest"]
    );
    if ($result > 0) {
      Site::redirectToWithMsg(
        "index.php?page=Sec_Roles",
        "Rol creado exitosamente"
      );
    }
  }

  private function handleUpdate()
  {
    $result = RolesDao::updateRol(
      $this->rol["rolescod"],
      $this->rol["rolesdsc"],
      $this->rol["rolesest"]
    );
    if ($result > 0) {
      Site::redirectToWithMsg(
        "index.php?page=Sec_Roles",
        "Rol actualizado exitosamente"
      );
    }
  }

  private function handleDelete()
  {
    $result = RolesDao::deleteRol($this->rol["rolescod"]);
    if ($result > 0) {
      Site::redirectToWithMsg(
        "index.php?page=Sec_Roles",
        "Rol eliminado exitosamente"
      );
    }
  }

  private function setViewData(): void
  {
    $this->viewData["mode"] = $this->mode;
    $this->viewData["rol_xss_token"] = $this->rol_xss_token;
    $this->viewData["FormTitle"] = sprintf(
      $this->modeDescriptions[$this->mode],
      htmlspecialchars($this->rol["rolescod"]),
      htmlspecialchars(strval($this->rol["rolesdsc"]))
    );
    $this->viewData["showCommitBtn"] = $this->showCommitBtn;
    $this->viewData["readonly"] = $this->readonly;
    $this->viewData["pkReadonly"] = $this->pkReadonly;

    $this->rol["rolescodUrl"] = rawurlencode($this->rol["rolescod"]);
    $this->rol["rolesest_" . strtolower(strval($this->rol["rolesest"]))] = "selected";

    $this->viewData["rol"] = array_map(
      function ($value) {
        return is_string($value) ? htmlspecialchars($value) : $value;
      },
      $this->rol
    );
  }
}
