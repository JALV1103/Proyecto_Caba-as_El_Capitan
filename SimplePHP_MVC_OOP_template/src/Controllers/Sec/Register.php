<?php

namespace Controllers\Sec;

use Controllers\PublicController;
use Utilities\Validators;

class Register extends PublicController
{
    private $txtName = "";
    private $txtEmail = "";
    private $txtPhone = "";
    private $txtPswd = "";
    private $txtConfirmPswd = "";
    private $errorName = "";
    private $errorEmail = "";
    private $errorPhone = "";
    private $errorPswd = "";
    private $errorConfirmPswd = "";
    private $generalError = "";
    private $hasErrors = false;
    private $token = "";

    public function run(): void
    {
        if ($this->isPostBack()) {
            $sessionToken = $_SESSION["SEC_REGISTER_TOKEN"] ?? "";
            $postToken = $_POST["token"] ?? "";
            if ($sessionToken === "" || !is_string($postToken) || !hash_equals($sessionToken, $postToken)) {
                $this->generalError = "La sesión del formulario expiró, intenta nuevamente.";
                $this->hasErrors = true;
            }

            $this->txtName = trim((string) ($_POST["txtName"] ?? ""));
            $this->txtEmail = strtolower(trim((string) ($_POST["txtEmail"] ?? "")));
            $this->txtPhone = trim((string) ($_POST["txtPhone"] ?? ""));
            $this->txtPswd = (string) ($_POST["txtPswd"] ?? "");
            $this->txtConfirmPswd = (string) ($_POST["txtConfirmPswd"] ?? "");

            if (Validators::IsEmpty($this->txtName) || mb_strlen($this->txtName) < 3 || mb_strlen($this->txtName) > 80) {
                $this->errorName = "Ingresa tu nombre completo (entre 3 y 80 caracteres).";
                $this->hasErrors = true;
            }

            if (!Validators::IsValidEmail($this->txtEmail)) {
                $this->errorEmail = "El correo no tiene el formato adecuado.";
                $this->hasErrors = true;
            } elseif (\Dao\Security\Security::getUsuarioByEmail($this->txtEmail)) {
                $this->errorEmail = "Ya existe una cuenta registrada con este correo.";
                $this->hasErrors = true;
            }

            if ($this->txtPhone !== "" && !preg_match("/^[0-9+\-\s()]{7,20}$/", $this->txtPhone)) {
                $this->errorPhone = "Ingresa un número de teléfono válido (7 a 20 dígitos).";
                $this->hasErrors = true;
            }

            if (!Validators::IsValidPassword($this->txtPswd)) {
                $this->errorPswd = "Debe tener entre 8 y 32 caracteres, 1 mayúscula, 1 minúscula, 1 número y 1 símbolo especial.";
                $this->hasErrors = true;
            }

            if ($this->txtConfirmPswd !== $this->txtPswd) {
                $this->errorConfirmPswd = "Las contraseñas no coinciden.";
                $this->hasErrors = true;
            }

            if (!$this->hasErrors) {
                try {
                    if (\Dao\Security\Security::newUsuario(
                        $this->txtEmail,
                        $this->txtPswd,
                        $this->txtName,
                        $this->txtPhone
                    )) {
                        \Utilities\Site::redirectToWithMsg(
                            "index.php?page=sec_login",
                            "¡Usuario Registrado Satisfactoriamente!"
                        );
                    }
                } catch (\Throwable $ex) {
                    $this->generalError = $ex->getMessage();
                    $this->hasErrors = true;
                }
            }
        }

        $_SESSION["SEC_REGISTER_TOKEN"] = bin2hex(random_bytes(32));
        $viewData = get_object_vars($this);
        $viewData["token"] = $_SESSION["SEC_REGISTER_TOKEN"];
        $viewData["txtName"] = htmlspecialchars($this->txtName, ENT_QUOTES, "UTF-8");
        $viewData["txtEmail"] = htmlspecialchars($this->txtEmail, ENT_QUOTES, "UTF-8");
        $viewData["txtPhone"] = htmlspecialchars($this->txtPhone, ENT_QUOTES, "UTF-8");
        $viewData["txtPswd"] = "";
        $viewData["txtConfirmPswd"] = "";

        \Views\Renderer::render("security/sigin", $viewData);
    }
}
