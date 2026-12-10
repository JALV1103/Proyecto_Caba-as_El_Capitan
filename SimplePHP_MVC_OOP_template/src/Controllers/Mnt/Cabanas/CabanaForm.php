<?php

namespace Controllers\Mnt\Cabanas;

use Controllers\PrivateController;
use Controllers\PrivateNoAuthException;
use Dao\Cabanas\Cabanas;
use Utilities\Site;
use Views\Renderer;

class CabanaForm extends PrivateController
{
    private const LISTA = "index.php?page=Mnt-Cabanas-CabanaList";
    private const IMAGEN_DEFAULT = "area_social_1.jpg";
    private const UPLOAD_DIR = "public/imgs/cabanas/";
    private const MAX_IMAGE_BYTES = 5242880;
    private const MODOS = [
        "INS" => "Nueva cabaña",
        "DSP" => "Detalle de la cabaña",
        "UPD" => "Editar cabaña",
        "DEL" => "Eliminar cabaña",
    ];

    private $mode = "";
    private $id = 0;
    private $errores = [];
    private $cabana = [
        "numero_cabana" => "",
        "nombre" => "",
        "descripcion" => "",
        "imagen" => "area_social_1.jpg",
        "capacidad_adultos" => 2,
        "capacidad_ninos" => 0,
        "capacidad_total" => 2,
        "precio_adulto" => "0.00",
        "precio_nino" => "0.00",
        "estado" => "DISPONIBLE",
    ];

    public function run(): void
    {
        Site::addLink("public/css/cabanas.css");
        $this->cargar();
        if ($this->isPostBack() && $this->mode !== "DSP") {
            $this->procesar();
        }
        $this->mostrar();
    }

    private function salir(string $mensaje): void
    {
        Site::redirectToWithMsg(self::LISTA, $mensaje);
    }

    private function cargar(): void
    {
        $this->mode = $_GET["mode"] ?? "";
        if (!isset(self::MODOS[$this->mode])) {
            $this->salir("Modo no válido");
        }
        if (!$this->isFeatureAutorized("Controllers\\Mnt\\Cabanas\\" . $this->mode)) {
            throw new PrivateNoAuthException();
        }
        if ($this->mode === "INS") {
            $this->cabana["numero_cabana"] = (string) Cabanas::getNextNumeroCabana();
            return;
        }
        $this->id = intval($_GET["id_cabana"] ?? 0);
        $fila = Cabanas::getById($this->id);
        if (!$fila) {
            $this->salir("La cabaña no existe");
        }
        $this->cabana = array_intersect_key($fila, $this->cabana);
        if (empty($this->cabana["imagen"])) {
            $this->cabana["imagen"] = self::IMAGEN_DEFAULT;
        }
    }

    private function procesar(): void
    {
        $token = $_SESSION["CABANA_TOKEN"] ?? "";
        if ($token === "" || !hash_equals($token, $_POST["token"] ?? "")) {
            $this->salir("La sesión del formulario expiró, intente de nuevo");
        }

        if ($this->mode === "DEL") {
            $imagenAnterior = $this->cabana["imagen"] ?? "";
            try {
                Cabanas::delete($this->id);
                $this->eliminarImagenSubidaSiAplica($imagenAnterior);
            } catch (\PDOException $ex) {
                if ($ex->getCode() != "23000") {
                    throw $ex;
                }
                $this->salir("No se puede eliminar: la cabaña tiene reservas. Puede ponerla en MANTENIMIENTO.");
            }
            $this->salir("Cabaña eliminada");
        }

        $imagenAnterior = $this->cabana["imagen"] ?? "";
        foreach (array_keys($this->cabana) as $campo) {
            $this->cabana[$campo] = trim((string) ($_POST[$campo] ?? $this->cabana[$campo]));
        }
        if ($this->mode === "INS" && $this->cabana["numero_cabana"] === "") {
            $this->cabana["numero_cabana"] = (string) Cabanas::getNextNumeroCabana();
        }

        $imagenSeleccionada = basename(trim((string) ($_POST["imagen_existente"] ?? "")));
        if ($imagenSeleccionada !== "" && is_file(self::UPLOAD_DIR . $imagenSeleccionada)) {
            $this->cabana["imagen"] = $imagenSeleccionada;
        } elseif ($this->cabana["imagen"] === "") {
            $this->cabana["imagen"] = self::IMAGEN_DEFAULT;
        }

        $this->validar();
        $imagenSubida = $this->procesarImagenSubida();
        if ($imagenSubida !== null) {
            $this->cabana["imagen"] = $imagenSubida;
        }

        if (count($this->errores) > 0) {
            return;
        }

        $datos = $this->cabana;
        try {
            if ($this->mode === "INS") {
                Cabanas::insert($datos);
            } else {
                Cabanas::update($this->id, $datos);
                if ($imagenSubida !== null && $imagenAnterior !== $imagenSubida) {
                    $this->eliminarImagenSubidaSiAplica($imagenAnterior);
                }
            }
        } catch (\PDOException $ex) {
            if ($ex->getCode() != "23000") {
                throw $ex;
            }
            $this->errores[] = "Ya existe una cabaña con ese número.";
            return;
        }
        $this->salir($this->mode === "INS" ? "Cabaña creada" : "Cabaña actualizada");
    }

    private function procesarImagenSubida(): ?string
    {
        if (!isset($_FILES["imagen_archivo"]) || $_FILES["imagen_archivo"]["error"] === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        $archivo = $_FILES["imagen_archivo"];
        if ($archivo["error"] !== UPLOAD_ERR_OK) {
            $this->errores[] = "Error al subir la imagen (código " . intval($archivo["error"]) . ").";
            return null;
        }

        if ($archivo["size"] > self::MAX_IMAGE_BYTES) {
            $this->errores[] = "La imagen no puede superar los 5 MB.";
            return null;
        }

        $ext = strtolower(pathinfo((string) $archivo["name"], PATHINFO_EXTENSION));
        $permitidas = ["jpg", "jpeg", "png", "webp"];
        if (!in_array($ext, $permitidas, true)) {
            $this->errores[] = "Formato de imagen no válido. Usa JPG, PNG o WEBP.";
            return null;
        }

        $infoImagen = @getimagesize($archivo["tmp_name"]);
        if ($infoImagen === false) {
            $this->errores[] = "El archivo seleccionado no es una imagen válida.";
            return null;
        }

        if (!is_dir(self::UPLOAD_DIR)) {
            mkdir(self::UPLOAD_DIR, 0775, true);
        }

        $nombreDestino = "cabana_" . date("YmdHis") . "_" . bin2hex(random_bytes(4)) . "." . $ext;
        $rutaDestino = self::UPLOAD_DIR . $nombreDestino;
        if (!move_uploaded_file($archivo["tmp_name"], $rutaDestino)) {
            $this->errores[] = "No se pudo guardar la imagen en la carpeta del servidor.";
            return null;
        }

        return $nombreDestino;
    }

    private function eliminarImagenSubidaSiAplica(string $archivo): void
    {
        if (strpos($archivo, "cabana_20") !== 0) {
            return;
        }
        $ruta = self::UPLOAD_DIR . basename($archivo);
        if (is_file($ruta)) {
            @unlink($ruta);
        }
    }

    private function getImagenesDisponibles(string $actual): array
    {
        $lista = [];
        if (!is_dir(self::UPLOAD_DIR)) {
            return $lista;
        }
        $archivos = scandir(self::UPLOAD_DIR);
        foreach ($archivos as $archivo) {
            if ($archivo === "." || $archivo === "..") {
                continue;
            }
            $ext = strtolower(pathinfo($archivo, PATHINFO_EXTENSION));
            if (!in_array($ext, ["jpg", "jpeg", "png", "webp"], true)) {
                continue;
            }
            $lista[] = [
                "archivo" => htmlspecialchars($archivo, ENT_QUOTES, "UTF-8"),
                "selected" => ($archivo === $actual) ? "selected" : ""
            ];
        }
        return $lista;
    }

    private function validar(): void
    {
        $c = $this->cabana;
        if ($c["nombre"] === "" || mb_strlen($c["nombre"]) > 100) {
            $this->errores[] = "El nombre es obligatorio (máximo 100 caracteres).";
        }
        $minimos = ["numero_cabana" => 1, "capacidad_adultos" => 1, "capacidad_ninos" => 0, "capacidad_total" => 1];
        foreach ($minimos as $campo => $minimo) {
            if (filter_var($c[$campo], FILTER_VALIDATE_INT, ["options" => ["min_range" => $minimo, "max_range" => 1000]]) === false) {
                $this->errores[] = str_replace("_", " ", ucfirst($campo)) . ": debe ser un entero desde $minimo.";
            }
        }
        if (intval($c["capacidad_total"]) > intval($c["capacidad_adultos"]) + intval($c["capacidad_ninos"])) {
            $this->errores[] = "La capacidad total no puede superar la suma de adultos y niños.";
        }
        foreach (["precio_adulto", "precio_nino"] as $campo) {
            if (!is_numeric($c[$campo]) || $c[$campo] < 0 || $c[$campo] > 99999999) {
                $this->errores[] = str_replace("_", " ", ucfirst($campo)) . ": debe ser un número válido.";
            }
        }
        if (!in_array($c["estado"], ["DISPONIBLE", "MANTENIMIENTO"])) {
            $this->errores[] = "Estado no válido.";
        }
    }

    private function mostrar(): void
    {
        $_SESSION["CABANA_TOKEN"] = bin2hex(random_bytes(32));
        $soloLectura = in_array($this->mode, ["DSP", "DEL"]);
        $datos = array_map(function ($v) {
            return htmlspecialchars((string) $v, ENT_QUOTES, "UTF-8");
        }, $this->cabana);

        $datos["titulo"] = self::MODOS[$this->mode];
        $datos["token"] = $_SESSION["CABANA_TOKEN"];
        $datos["action"] = "index.php?page=Mnt-Cabanas-CabanaForm&mode=" . $this->mode . "&id_cabana=" . $this->id;
        $datos["readonly"] = $soloLectura ? "readonly" : "";
        $datos["disabled"] = $soloLectura ? "disabled" : "";
        $datos["canUpload"] = !$soloLectura;
        $datos["imagenesDisponibles"] = $this->getImagenesDisponibles((string) $this->cabana["imagen"]);
        $datos["selDisponible"] = $this->cabana["estado"] === "DISPONIBLE" ? "selected" : "";
        $datos["selMantenimiento"] = $this->cabana["estado"] === "MANTENIMIENTO" ? "selected" : "";
        $datos["showGuardar"] = $this->mode !== "DSP";
        $datos["boton"] = $this->mode === "DEL" ? "Eliminar" : "Guardar";
        $datos["errores"] = array_map(function ($e) {
            return ["error" => htmlspecialchars((string) $e, ENT_QUOTES, "UTF-8")];
        }, $this->errores);

        Renderer::render("mnt/cabanas/cabanaForm", $datos);
    }
}
