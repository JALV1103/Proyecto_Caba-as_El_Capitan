<?php

namespace Controllers\Mnt\Users;

use Controllers\PrivateController;
use Dao\Security\Security as SecurityDao;
use Utilities\Site;
use Utilities\Validators;
use Views\Renderer;

class AdminUsers extends PrivateController
{
    private string $txtName = "";
    private string $txtEmail = "";
    private string $txtPhone = "";
    private string $errorName = "";
    private string $errorEmail = "";
    private string $errorPhone = "";
    private string $errorPswd = "";
    private string $errorConfirmPswd = "";
    private string $generalError = "";
    private bool $hasErrors = false;

    public function run(): void
    {
        if (!$this->isFeatureAutorized("Controllers\\Mnt\\Users\\AdminUsers")) {
            throw new \Controllers\PrivateNoAuthException();
        }

        Site::addLink("public/css/cabanas.css");

        $successMsg = (string) ($_SESSION["MNT_ADMIN_USER_SUCCESS"] ?? "");
        unset($_SESSION["MNT_ADMIN_USER_SUCCESS"]);

        if ($this->isPostBack()) {
            $sessionToken = $_SESSION["MNT_ADMIN_USER_TOKEN"] ?? "";
            $postToken = $_POST["token"] ?? "";
            if ($sessionToken === "" || !is_string($postToken) || !hash_equals($sessionToken, $postToken)) {
                $this->generalError = "La sesión del formulario expiró, intenta nuevamente.";
                $this->hasErrors = true;
            }

            $this->txtName = trim((string) ($_POST["txtName"] ?? ""));
            $this->txtEmail = strtolower(trim((string) ($_POST["txtEmail"] ?? "")));
            $this->txtPhone = trim((string) ($_POST["txtPhone"] ?? ""));
            $pswd = (string) ($_POST["txtPswd"] ?? "");
            $confirmPswd = (string) ($_POST["txtConfirmPswd"] ?? "");

            if (Validators::IsEmpty($this->txtName) || mb_strlen($this->txtName) < 3 || mb_strlen($this->txtName) > 80) {
                $this->errorName = "Ingresa el nombre completo (entre 3 y 80 caracteres).";
                $this->hasErrors = true;
            }

            if (!Validators::IsValidEmail($this->txtEmail)) {
                $this->errorEmail = "El correo no tiene el formato adecuado.";
                $this->hasErrors = true;
            } elseif (SecurityDao::getUsuarioByEmail($this->txtEmail)) {
                $this->errorEmail = "Ya existe una cuenta registrada con este correo.";
                $this->hasErrors = true;
            }

            if ($this->txtPhone !== "" && !preg_match("/^[0-9+\-\s()]{7,20}$/", $this->txtPhone)) {
                $this->errorPhone = "Ingresa un número de teléfono válido (7 a 20 dígitos).";
                $this->hasErrors = true;
            }

            if (!Validators::IsValidPassword($pswd)) {
                $this->errorPswd = "Debe tener entre 8 y 32 caracteres, 1 mayúscula, 1 minúscula, 1 número y 1 símbolo especial.";
                $this->hasErrors = true;
            }

            if ($confirmPswd !== $pswd) {
                $this->errorConfirmPswd = "Las contraseñas no coinciden.";
                $this->hasErrors = true;
            }

            if (!$this->hasErrors) {
                try {
                    if (SecurityDao::newUsuario($this->txtEmail, $pswd, $this->txtName, $this->txtPhone, "ADMIN")) {
                        $_SESSION["MNT_ADMIN_USER_SUCCESS"] = "Cuenta de administrador creada para " . $this->txtEmail . ".";
                        Site::redirectTo("index.php?page=Mnt-Users-AdminUsers");
                    }
                } catch (\Throwable $ex) {
                    $this->generalError = $ex->getMessage();
                    $this->hasErrors = true;
                }
            }
        }

        $_SESSION["MNT_ADMIN_USER_TOKEN"] = bin2hex(random_bytes(32));

        $usuarios = [];
        foreach (SecurityDao::getUsuariosConRoles() as $u) {
            $fecha = strtotime((string) ($u["userfching"] ?? ""));
            $usuarios[] = [
                "usercod" => intval($u["usercod"]),
                "username" => htmlspecialchars((string) ($u["username"] ?? ""), ENT_QUOTES, "UTF-8"),
                "useremail" => htmlspecialchars((string) ($u["useremail"] ?? ""), ENT_QUOTES, "UTF-8"),
                "userphone" => htmlspecialchars(((string) ($u["userphone"] ?? "")) ?: "Sin teléfono", ENT_QUOTES, "UTF-8"),
                "roles" => htmlspecialchars((string) ($u["roles"] ?? "Sin rol"), ENT_QUOTES, "UTF-8"),
                "estado" => ($u["userest"] ?? "") === "ACT" ? "Activo" : htmlspecialchars((string) ($u["userest"] ?? ""), ENT_QUOTES, "UTF-8"),
                "fecha" => $fecha ? date("d/m/Y H:i", $fecha) : "",
            ];
        }

        Renderer::render("mnt/users/adminUsers", [
            "token" => $_SESSION["MNT_ADMIN_USER_TOKEN"],
            "successMsg" => htmlspecialchars($successMsg, ENT_QUOTES, "UTF-8"),
            "generalError" => htmlspecialchars($this->generalError, ENT_QUOTES, "UTF-8"),
            "txtName" => htmlspecialchars($this->txtName, ENT_QUOTES, "UTF-8"),
            "txtEmail" => htmlspecialchars($this->txtEmail, ENT_QUOTES, "UTF-8"),
            "txtPhone" => htmlspecialchars($this->txtPhone, ENT_QUOTES, "UTF-8"),
            "errorName" => htmlspecialchars($this->errorName, ENT_QUOTES, "UTF-8"),
            "errorEmail" => htmlspecialchars($this->errorEmail, ENT_QUOTES, "UTF-8"),
            "errorPhone" => htmlspecialchars($this->errorPhone, ENT_QUOTES, "UTF-8"),
            "errorPswd" => htmlspecialchars($this->errorPswd, ENT_QUOTES, "UTF-8"),
            "errorConfirmPswd" => htmlspecialchars($this->errorConfirmPswd, ENT_QUOTES, "UTF-8"),
            "usuarios" => $usuarios,
            "totalUsuarios" => count($usuarios),
        ]);
    }
}
