<?php

namespace Controllers\Sec;

use Controllers\PrivateController;
use Utilities\Context;
use Utilities\Paging;
use Dao\Security\Funciones as DaoFunciones;
use Views\Renderer;

class Funciones extends PrivateController
{
  private $partialName = "";
  private $status = "";
  private $orderBy = "";
  private $orderDescending = false;
  private $pageNumber = 1;
  private $itemsPerPage = 10;
  private $viewData = [];
  private $funciones = [];
  private $funcionesCount = 0;
  private $pages = 0;

  public function run(): void
  {
    $this->getParamsFromContext();
    $this->getParams();
    $tmpFunciones = DaoFunciones::getFunciones(
      $this->partialName,
      $this->status,
      $this->orderBy,
      $this->orderDescending,
      $this->pageNumber - 1,
      $this->itemsPerPage
    );
    $this->funciones = $tmpFunciones["funciones"];
    $this->funcionesCount = $tmpFunciones["total"];
    $this->pages = $this->funcionesCount > 0 ? ceil($this->funcionesCount / $this->itemsPerPage) : 1;
    if ($this->pageNumber > $this->pages) {
      $this->pageNumber = $this->pages;
    }
    $this->setParamsToContext();
    $this->setParamsToDataView();
    Renderer::render("security/funciones", $this->viewData);
  }

  private function getParams(): void
  {
    $this->partialName = isset($_GET["partialName"]) && is_string($_GET["partialName"]) ? $_GET["partialName"] : $this->partialName;
    $this->status = isset($_GET["status"]) && in_array($_GET["status"], ['ACT', 'INA', 'EMP'], true) ? $_GET["status"] : $this->status;
    if ($this->status === "EMP") {
      $this->status = "";
    }
    $this->orderBy = isset($_GET["orderBy"]) && in_array($_GET["orderBy"], ["fncod", "fndsc", "fntyp", "clear"], true) ? $_GET["orderBy"] : $this->orderBy;
    if ($this->orderBy === "clear") {
      $this->orderBy = "";
    }
    $this->orderDescending = isset($_GET["orderDescending"]) ? boolval($_GET["orderDescending"]) : $this->orderDescending;
    $this->pageNumber = isset($_GET["pageNum"]) ? intval($_GET["pageNum"]) : $this->pageNumber;
    $this->itemsPerPage = isset($_GET["itemsPerPage"]) ? intval($_GET["itemsPerPage"]) : $this->itemsPerPage;
    if ($this->pageNumber < 1) $this->pageNumber = 1;
    if ($this->itemsPerPage < 1) $this->itemsPerPage = 10;
  }

  private function getParamsFromContext(): void
  {
    $this->partialName = strval(Context::getContextByKey("funciones_partialName"));
    $this->status = strval(Context::getContextByKey("funciones_status"));
    $this->orderBy = strval(Context::getContextByKey("funciones_orderBy"));
    $this->orderDescending = boolval(Context::getContextByKey("funciones_orderDescending"));
    $this->pageNumber = intval(Context::getContextByKey("funciones_page"));
    $this->itemsPerPage = intval(Context::getContextByKey("funciones_itemsPerPage"));
    if ($this->pageNumber < 1) $this->pageNumber = 1;
    if ($this->itemsPerPage < 1) $this->itemsPerPage = 10;
  }

  private function setParamsToContext(): void
  {
    Context::setContext("funciones_partialName", $this->partialName, true);
    Context::setContext("funciones_status", $this->status, true);
    Context::setContext("funciones_orderBy", $this->orderBy, true);
    Context::setContext("funciones_orderDescending", $this->orderDescending, true);
    Context::setContext("funciones_page", $this->pageNumber, true);
    Context::setContext("funciones_itemsPerPage", $this->itemsPerPage, true);
  }

  private function setParamsToDataView(): void
  {
    $this->viewData["partialName"] = htmlspecialchars($this->partialName);
    $this->viewData["status"] = $this->status;
    $this->viewData["orderBy"] = $this->orderBy;
    $this->viewData["orderDescending"] = $this->orderDescending;
    $this->viewData["pageNum"] = $this->pageNumber;
    $this->viewData["itemsPerPage"] = $this->itemsPerPage;
    $this->viewData["funcionesCount"] = $this->funcionesCount;
    $this->viewData["pages"] = $this->pages;
    // fncodUrl: el código puede traer "\" (ej. Controllers\Sec\Usuarios), por eso se codifica para el enlace.
    $this->viewData["funciones"] = array_map(
      function ($row) {
        $row["fncodUrl"] = rawurlencode($row["fncod"]);
        return array_map(
          function ($value) {
            return is_string($value) ? htmlspecialchars($value) : $value;
          },
          $row
        );
      },
      $this->funciones
    );
    foreach (["fncod", "fndsc", "fntyp"] as $column) {
      $key = ucfirst($column);
      $isColumn = $this->orderBy === $column;
      $this->viewData["OrderBy" . $key] = $isColumn;
      $this->viewData["Order" . $key] = $isColumn && !$this->orderDescending;
      $this->viewData["Order" . $key . "Desc"] = $isColumn && $this->orderDescending;
    }
    $statusKey = "status_" . ($this->status === "" ? "EMP" : $this->status);
    $this->viewData[$statusKey] = "selected";
    $this->viewData["canIns"] = $this->isFeatureAutorized("FNC_ROLES_GESTIONAR");
    $this->viewData["canUpd"] = $this->isFeatureAutorized("FNC_ROLES_GESTIONAR");
    $this->viewData["canDel"] = $this->isFeatureAutorized("FNC_ROLES_GESTIONAR");
    $pagination = Paging::getPagination(
      $this->funcionesCount,
      $this->itemsPerPage,
      $this->pageNumber,
      "index.php?page=Sec_Funciones",
      "Sec_Funciones"
    );
    $this->viewData["pagination"] = $pagination;
  }
}
