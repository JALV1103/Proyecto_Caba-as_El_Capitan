<?php

namespace Controllers\Sec;

class Login extends \Controllers\PublicController
{
    private $txtEmail = "";
    private $txtPswd = "";
    private $errorEmail = "";
    private $errorPswd = "";
    private $generalError = "";
    private $hasError = false;
    private $token = "";

    public function run(): void
    {
        if ($this->isPostBack()) {
            $sessionToken = $_SESSION["SEC_LOGIN_TOKEN"] ?? "";
            $postToken = $_POST["token"] ?? "";
            if ($sessionToken === "" || !is_string($postToken) || !hash_equals($sessionToken, $postToken)) {
                $this->generalError = "La sesión del formulario expiró, intenta nuevamente.";
                $this->hasError = true;
            }

            $this->txtEmail = strtolower(trim((string) ($_POST["txtEmail"] ?? "")));
            $this->txtPswd = (string) ($_POST["txtPswd"] ?? "");

            if (!\Utilities\Validators::IsValidEmail($this->txtEmail)) {
                $this->errorEmail = "¡Correo no tiene el formato adecuado!";
                $this->hasError = true;
            }
            if (\Utilities\Validators::IsEmpty($this->txtPswd)) {
                $this->errorPswd = "¡Debe ingresar una contraseña!";
                $this->hasError = true;
            }

            if (!$this->hasError) {
                if ($dbUser = \Dao\Security\Security::getUsuarioByEmail($this->txtEmail)) {
                    if ($dbUser["userest"] != \Dao\Security\Estados::ACTIVO) {
                        $this->generalError = "¡Credenciales son incorrectas!";
                        $this->hasError = true;
                        error_log(sprintf("ERROR: %d %s tiene cuenta con estado %s", $dbUser["usercod"], $dbUser["useremail"], $dbUser["userest"]));
                    }
                    if (!$this->hasError && !empty($dbUser["userpswdexp"]) && strtotime((string) $dbUser["userpswdexp"]) < strtotime("today")) {
                        $this->generalError = "Tu contraseña ha expirado. Contacta al administrador.";
                        $this->hasError = true;
                    }
                    if (!$this->hasError && !\Dao\Security\Security::verifyPassword($this->txtPswd, $dbUser["userpswd"])) {
                        $this->generalError = "¡Credenciales son incorrectas!";
                        $this->hasError = true;
                        error_log(sprintf("ERROR: %d %s contraseña incorrecta", $dbUser["usercod"], $dbUser["useremail"]));
                    }
                    if (!$this->hasError) {
                        session_regenerate_id(true);
                        \Utilities\Nav::invalidateNavData();
                        \Utilities\Security::login(
                            $dbUser["usercod"],
                            $dbUser["username"],
                            $dbUser["useremail"]
                        );
                        $safeRedir = $this->sanitizeRedirect(\Utilities\Context::getContextByKey("redirto"));
                        if ($safeRedir !== "") {
                            \Utilities\Site::redirectTo($safeRedir);
                        } else {
                            \Utilities\Site::redirectTo("index.php");
                        }
                    }
                } else {
                    error_log(sprintf("ERROR: %s trato de ingresar", $this->txtEmail));
                    $this->generalError = "¡Credenciales son incorrectas!";
                }
            }
        }

        $_SESSION["SEC_LOGIN_TOKEN"] = bin2hex(random_bytes(32));
        $dataView = get_object_vars($this);
        $dataView["txtEmail"] = htmlspecialchars($this->txtEmail, ENT_QUOTES, "UTF-8");
        $dataView["txtPswd"] = "";
        $dataView["token"] = $_SESSION["SEC_LOGIN_TOKEN"];
        $rawRedir = (string) \Utilities\Context::getContextByKey("redirto");
        $dataView["redirto"] = htmlspecialchars($this->sanitizeRedirect($rawRedir), ENT_QUOTES, "UTF-8");

        \Views\Renderer::render("security/login", $dataView);
    }

    private function sanitizeRedirect(string $redir): string
    {
        $redir = trim($redir);
        if ($redir === "") {
            return "";
        }
        $decoded = urldecode($redir);
        if (preg_match("/[\r\n]/", $decoded) || preg_match("#^(https?:)?//#i", $decoded)) {
            return "";
        }
        if (strpos($decoded, "index.php") === 0 || strpos($decoded, "/") === 0) {
            return $decoded;
        }
        return "";
    }
}
