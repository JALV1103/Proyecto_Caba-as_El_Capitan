<?php

namespace Controllers\Sec;

use Controllers\PrivateController;
use Utilities\Context;
use Utilities\Paging;
use Dao\Security\Roles as DaoRoles;
use Views\Renderer;

class Roles extends PrivateController
{
  private $partialName = "";
  private $status = "";
  private $orderBy = "";
  private $orderDescending = false;
  private $pageNumber = 1;
  private $itemsPerPage = 10;
  private $viewData = [];
  private $roles = [];
  private $rolesCount = 0;
  private $pages = 0;

  public function run(): void
  {
    $this->getParamsFromContext();
    $this->getParams();
    $tmpRoles = DaoRoles::getRoles(
      $this->partialName,
      $this->status,
      $this->orderBy,
      $this->orderDescending,
      $this->pageNumber - 1,
      $this->itemsPerPage
    );
    $this->roles = $tmpRoles["roles"];
    $this->rolesCount = $tmpRoles["total"];
    $this->pages = $this->rolesCount > 0 ? ceil($this->rolesCount / $this->itemsPerPage) : 1;
    if ($this->pageNumber > $this->pages) {
      $this->pageNumber = $this->pages;
    }
    $this->setParamsToContext();
    $this->setParamsToDataView();
    Renderer::render("security/roles", $this->viewData);
  }

  private function getParams(): void
  {
    $this->partialName = isset($_GET["partialName"]) && is_string($_GET["partialName"]) ? $_GET["partialName"] : $this->partialName;
    $this->status = isset($_GET["status"]) && in_array($_GET["status"], ['ACT', 'INA', 'EMP'], true) ? $_GET["status"] : $this->status;
    if ($this->status === "EMP") {
      $this->status = "";
    }
    $this->orderBy = isset($_GET["orderBy"]) && in_array($_GET["orderBy"], ["rolescod", "rolesdsc", "clear"], true) ? $_GET["orderBy"] : $this->orderBy;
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
    $this->partialName = strval(Context::getContextByKey("roles_partialName"));
    $this->status = strval(Context::getContextByKey("roles_status"));
    $this->orderBy = strval(Context::getContextByKey("roles_orderBy"));
    $this->orderDescending = boolval(Context::getContextByKey("roles_orderDescending"));
    $this->pageNumber = intval(Context::getContextByKey("roles_page"));
    $this->itemsPerPage = intval(Context::getContextByKey("roles_itemsPerPage"));
    if ($this->pageNumber < 1) $this->pageNumber = 1;
    if ($this->itemsPerPage < 1) $this->itemsPerPage = 10;
  }

  private function setParamsToContext(): void
  {
    Context::setContext("roles_partialName", $this->partialName, true);
    Context::setContext("roles_status", $this->status, true);
    Context::setContext("roles_orderBy", $this->orderBy, true);
    Context::setContext("roles_orderDescending", $this->orderDescending, true);
    Context::setContext("roles_page", $this->pageNumber, true);
    Context::setContext("roles_itemsPerPage", $this->itemsPerPage, true);
  }

  private function setParamsToDataView(): void
  {
    $this->viewData["partialName"] = htmlspecialchars($this->partialName);
    $this->viewData["status"] = $this->status;
    $this->viewData["orderBy"] = $this->orderBy;
    $this->viewData["orderDescending"] = $this->orderDescending;
    $this->viewData["pageNum"] = $this->pageNumber;
    $this->viewData["itemsPerPage"] = $this->itemsPerPage;
    $this->viewData["rolesCount"] = $this->rolesCount;
    $this->viewData["pages"] = $this->pages;
    // Se agrega rolescodUrl (código codificado) para armar los enlaces de Detalles / Editar / Eliminar.
    $this->viewData["roles"] = array_map(
      function ($row) {
        $row["rolescodUrl"] = rawurlencode($row["rolescod"]);
        return array_map(
          function ($value) {
            return is_string($value) ? htmlspecialchars($value) : $value;
          },
          $row
        );
      },
      $this->roles
    );
    foreach (["rolescod", "rolesdsc"] as $column) {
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
      $this->rolesCount,
      $this->itemsPerPage,
      $this->pageNumber,
      "index.php?page=Sec_Roles",
      "Sec_Roles"
    );
    $this->viewData["pagination"] = $pagination;
  }
}
