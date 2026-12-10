<?php

namespace Controllers\Mnt\Users;

use Controllers\PrivateController;
use Dao\Security\Estados;
use Dao\Security\Security as SecurityDao;
use Utilities\Security as SessionSecurity;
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
        $currentUsercod = intval(SessionSecurity::getUserId());

        $successMsg = (string) ($_SESSION["MNT_ADMIN_USER_SUCCESS"] ?? "");
        unset($_SESSION["MNT_ADMIN_USER_SUCCESS"]);

        if ($this->isPostBack()) {
            $sessionToken = $_SESSION["MNT_ADMIN_USER_TOKEN"] ?? "";
            $postToken = $_POST["token"] ?? "";
            if ($sessionToken === "" || !is_string($postToken) || !hash_equals($sessionToken, $postToken)) {
                $this->generalError = "La sesión del formulario expiró, intenta nuevamente.";
                $this->hasErrors = true;
            } elseif (($_POST["action"] ?? "") === "toggle_estado") {
                $this->handleToggleEstado($currentUsercod);
            } else {
                $this->handleCreateAdmin();
            }
        }

        $_SESSION["MNT_ADMIN_USER_TOKEN"] = bin2hex(random_bytes(32));

        $usuarios = [];
        foreach (SecurityDao::getUsuariosConRoles() as $u) {
            $usercod = intval($u["usercod"]);
            $estaActivo = ($u["userest"] ?? "") === Estados::ACTIVO;
            $fecha = strtotime((string) ($u["userfching"] ?? ""));
            $usuarios[] = [
                "usercod" => $usercod,
                "username" => htmlspecialchars((string) ($u["username"] ?? ""), ENT_QUOTES, "UTF-8"),
                "useremail" => htmlspecialchars((string) ($u["useremail"] ?? ""), ENT_QUOTES, "UTF-8"),
                "userphone" => htmlspecialchars(((string) ($u["userphone"] ?? "")) ?: "Sin teléfono", ENT_QUOTES, "UTF-8"),
                "roles" => htmlspecialchars((string) ($u["roles"] ?? "Sin rol"), ENT_QUOTES, "UTF-8"),
                "estado" => $estaActivo ? "Activo" : "Inactivo",
                "estadoColor" => $estaActivo ? "#1f5f39" : "#9b2c2c",
                "esMismoUsuario" => $usercod === $currentUsercod,
                "puedeCambiar" => $usercod !== $currentUsercod,
                "nuevoEstado" => $estaActivo ? Estados::INACTIVO : Estados::ACTIVO,
                "accionLabel" => $estaActivo ? "Desactivar" : "Activar",
                "accionStyle" => $estaActivo
                    ? "padding:0.35rem 0.75rem; font-size:0.82rem; background:#9b2c2c;"
                    : "padding:0.35rem 0.75rem; font-size:0.82rem; background:#2b6e44;",
                "fecha" => $fecha ? date("d/m/Y H:i", $fecha) : "",
                "token" => $_SESSION["MNT_ADMIN_USER_TOKEN"],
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

    private function handleToggleEstado(int $currentUsercod): void
    {
        $targetUsercod = intval($_POST["usercod"] ?? 0);
        $nuevoEstado = trim((string) ($_POST["estado"] ?? ""));

        if ($targetUsercod <= 0 || !in_array($nuevoEstado, [Estados::ACTIVO, Estados::INACTIVO], true)) {
            $this->generalError = "Solicitud de cambio de estado no válida.";
            return;
        }
        if ($targetUsercod === $currentUsercod) {
            $this->generalError = "No puedes desactivar tu propia cuenta mientras tienes la sesión iniciada.";
            return;
        }
        $objetivo = SecurityDao::getUsuarioById($targetUsercod);
        if (!$objetivo) {
            $this->generalError = "El usuario indicado no existe.";
            return;
        }
        if ($nuevoEstado === Estados::INACTIVO && SecurityDao::contarAdminsActivos($targetUsercod) === 0) {
            $this->generalError = "Debe quedar al menos un administrador activo en el sistema.";
            return;
        }
        if (SecurityDao::updateUsuarioEstado($targetUsercod, $nuevoEstado)) {
            $etiqueta = $nuevoEstado === Estados::ACTIVO ? "activada" : "desactivada";
            $_SESSION["MNT_ADMIN_USER_SUCCESS"] = "Cuenta " . $objetivo["useremail"] . " " . $etiqueta . ".";
            Site::redirectTo("index.php?page=Mnt-Users-AdminUsers");
        }
        $this->generalError = "No se pudo actualizar el estado de la cuenta.";
    }

    private function handleCreateAdmin(): void
    {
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
}
