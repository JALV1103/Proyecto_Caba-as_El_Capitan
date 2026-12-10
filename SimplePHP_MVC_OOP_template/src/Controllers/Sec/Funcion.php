<?php

namespace Controllers\Sec;

use Controllers\PrivateController;
use Controllers\PrivateNoAuthException;
use Views\Renderer;
use Dao\Security\Funciones as FuncionesDao;
use Utilities\Site;
use Utilities\Validators;

class Funcion extends PrivateController
{
  private $viewData = [];
  private $mode = "DSP";
  private $modeDescriptions = [
    "DSP" => "Detalle de %s",
    "INS" => "Nueva Función",
    "UPD" => "Editar %s",
    "DEL" => "Eliminar %s"
  ];
  private $readonly = "readonly";
  private $pkReadonly = "readonly";
  private $showCommitBtn = true;
  private $funcion = [
    "fncod" => "",
    "fndsc" => "",
    "fnest" => "ACT",
    "fntyp" => "CTR"
  ];
  private $funcion_xss_token = "";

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
      Renderer::render("security/funcion", $this->viewData);
    } catch (PrivateNoAuthException $ex) {
      throw $ex;
    } catch (\Exception $ex) {
      Site::redirectToWithMsg(
        "index.php?page=Sec_Funciones",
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
        $fncod = $_GET["fncod"] ?? "";
        if (!is_string($fncod) || Validators::IsEmpty($fncod)) {
          throw new \Exception("El código de la función no es válido", 1);
        }
        $this->funcion = FuncionesDao::getFuncionById($fncod);
        if (!$this->funcion) {
          throw new \Exception("No se encontró la Función", 1);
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
    $this->funcion_xss_token = $this->postString("funcion_xss_token");
    if ($this->mode === "DEL") {
      return true;
    }
    $errors = [];
    $this->funcion["fncod"] = trim($this->postString("fncod"));
    $this->funcion["fndsc"] = trim($this->postString("fndsc"));
    $this->funcion["fnest"] = $this->postString("fnest");
    $this->funcion["fntyp"] = $this->postString("fntyp");

    if (Validators::IsEmpty($this->funcion["fncod"])) {
      $errors["fncod_error"] = "El código de la función es requerido";
    }

    if (Validators::IsEmpty($this->funcion["fndsc"])) {
      $errors["fndsc_error"] = "La descripción de la función es requerida";
    }

    if (!in_array($this->funcion["fnest"], ["ACT", "INA"], true)) {
      $errors["fnest_error"] = "El estado de la función es invalido";
    }

    if (!in_array($this->funcion["fntyp"], ["CTR", "MNU", "FNC"], true)) {
      $errors["fntyp_error"] = "El tipo de la función es invalido";
    }

    if (count($errors) > 0) {
      foreach ($errors as $key => $value) {
        $this->funcion[$key] = $value;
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
    $result = FuncionesDao::insertFuncion(
      $this->funcion["fncod"],
      $this->funcion["fndsc"],
      $this->funcion["fnest"],
      $this->funcion["fntyp"]
    );
    if ($result > 0) {
      Site::redirectToWithMsg(
        "index.php?page=Sec_Funciones",
        "Función creada exitosamente"
      );
    }
  }

  private function handleUpdate()
  {
    $result = FuncionesDao::updateFuncion(
      $this->funcion["fncod"],
      $this->funcion["fndsc"],
      $this->funcion["fnest"],
      $this->funcion["fntyp"]
    );
    if ($result > 0) {
      Site::redirectToWithMsg(
        "index.php?page=Sec_Funciones",
        "Función actualizada exitosamente"
      );
    }
  }

  private function handleDelete()
  {
    $result = FuncionesDao::deleteFuncion($this->funcion["fncod"]);
    if ($result > 0) {
      Site::redirectToWithMsg(
        "index.php?page=Sec_Funciones",
        "Función eliminada exitosamente"
      );
    }
  }

  private function setViewData(): void
  {
    $this->viewData["mode"] = $this->mode;
    $this->viewData["funcion_xss_token"] = $this->funcion_xss_token;
    $this->viewData["FormTitle"] = sprintf(
      $this->modeDescriptions[$this->mode],
      htmlspecialchars($this->funcion["fncod"])
    );
    $this->viewData["showCommitBtn"] = $this->showCommitBtn;
    $this->viewData["readonly"] = $this->readonly;
    $this->viewData["pkReadonly"] = $this->pkReadonly;

    $this->funcion["fncodUrl"] = rawurlencode($this->funcion["fncod"]);
    $this->funcion["fnest_" . strtolower(strval($this->funcion["fnest"]))] = "selected";
    $this->funcion["fntyp_" . strtolower(strval($this->funcion["fntyp"]))] = "selected";

    $this->viewData["funcion"] = array_map(
      function ($value) {
        return is_string($value) ? htmlspecialchars($value) : $value;
      },
      $this->funcion
    );
  }
}
