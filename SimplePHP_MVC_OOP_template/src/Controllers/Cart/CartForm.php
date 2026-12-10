<?php

namespace Controllers\Cart;

use Controllers\PrivateController;
use Dao\Cabanas\Cabanas;
use Dao\Cart\CarritoCabanas;
use Utilities\Cart\CartHelper as H;
use Utilities\Security;
use Utilities\Site;
use Views\Renderer;

/**
 * Formulario de una línea del carrito. Modos:
 *  INS = agregar una cabaña (id_cabana), DSP = ver, UPD = editar, DEL = quitar (id_item).
 */
class CartForm extends PrivateController
{
    private const LISTA = "index.php?page=Cart-CartList";
    private const CATALOGO = "index.php?page=Cart-Catalog";
    private const MODOS = [
        "INS" => "Agregar al carrito",
        "DSP" => "Detalle de la reserva",
        "UPD" => "Editar reserva",
        "DEL" => "Quitar del carrito",
    ];

    private $mode = "";
    private $usercod = 0;
    private $idItem = 0;
    private $cabana = [];
    private $precios = ["adulto" => 0.0, "nino" => 0.0];
    private $datos = ["fecha_entrada" => "", "fecha_salida" => "", "adultos" => 2, "ninos" => 0, "noches" => 0];
    private $subtotal = 0.0;
    private $errores = [];

    public function run(): void
    {
        Site::addLink("public/css/cart.css");
        $this->usercod = intval(Security::getUserId());
        $this->cargar();
        if ($this->isPostBack() && $this->mode !== "DSP") {
            $this->procesar();
        }
        $this->mostrar();
    }

    private function salir(string $url, string $mensaje, string $tipo = "ok"): void
    {
        H::flash($mensaje, $tipo);
        Site::redirectTo($url);
    }

    private function cargar(): void
    {
        $this->mode = $_GET["mode"] ?? "";
        if (!isset(self::MODOS[$this->mode])) {
            $this->salir(self::LISTA, "Acción no válida.", "error");
        }

        if ($this->mode === "INS") {
            $cabana = Cabanas::getById(intval($_GET["id_cabana"] ?? 0));
            if (!$cabana || $cabana["estado"] !== "DISPONIBLE") {
                $this->salir(self::CATALOGO, "Esa cabaña no está disponible.", "error");
            }
            $this->cabana = $cabana;
            $this->precios = ["adulto" => (float) $cabana["precio_adulto"], "nino" => (float) $cabana["precio_nino"]];
            return;
        }

        $this->idItem = intval($_GET["id_item"] ?? 0);
        $item = CarritoCabanas::getItem($this->idItem, $this->usercod);
        if (!$item) {
            $this->salir(self::LISTA, "Esa reserva no está en tu carrito.", "error");
        }
        $this->cabana = [
            "id_cabana" => $item["id_cabana"],
            "numero_cabana" => $item["numero_cabana"],
            "nombre" => $item["nombre"],
            "descripcion" => $item["descripcion"],
            "capacidad_adultos" => $item["capacidad_adultos"],
            "capacidad_ninos" => $item["capacidad_ninos"],
            "capacidad_total" => $item["capacidad_total"],
        ];
        $this->datos = [
            "fecha_entrada" => $item["fecha_entrada"],
            "fecha_salida" => $item["fecha_salida"],
            "adultos" => intval($item["adultos"]),
            "ninos" => intval($item["ninos"]),
            "noches" => intval($item["noches"]),
        ];
        $this->subtotal = (float) $item["subtotal"];
        if ($this->mode === "UPD") {
            $this->precios = ["adulto" => (float) $item["precio_adulto_actual"], "nino" => (float) $item["precio_nino_actual"]];
        } else {
            $this->precios = ["adulto" => (float) $item["precio_adulto"], "nino" => (float) $item["precio_nino"]];
        }
    }

    private function procesar(): void
    {
        if (!H::tokenValido($_POST["token"] ?? "")) {
            $this->salir(self::LISTA, "La sesión del formulario expiró, intenta de nuevo.", "error");
        }

        if ($this->mode === "DEL") {
            CarritoCabanas::deleteItem($this->idItem, $this->usercod);
            $this->salir(self::LISTA, "Quitaste " . $this->cabana["nombre"] . " del carrito.");
        }

        [$errores, $datos] = H::validarEstancia($this->cabana, $_POST);
        $this->datos = $datos;
        $this->errores = $errores;
        $idCabana = intval($this->cabana["id_cabana"]);

        if (count($errores) === 0) {
            if (CarritoCabanas::hayConflictoReserva($idCabana, $datos["fecha_entrada"], $datos["fecha_salida"])) {
                $this->errores[] = "La cabaña no está disponible en esas fechas. Prueba con otras.";
            } elseif (CarritoCabanas::hayConflictoCarrito($this->usercod, $idCabana, $datos["fecha_entrada"], $datos["fecha_salida"], $this->idItem)) {
                $this->errores[] = "Ya tienes esta cabaña en tu carrito con fechas que se cruzan.";
            }
        }
        if (count($this->errores) > 0) {
            return;
        }

        $fila = [
            "id_cabana" => $idCabana,
            "fecha_entrada" => $datos["fecha_entrada"],
            "fecha_salida" => $datos["fecha_salida"],
            "adultos" => $datos["adultos"],
            "ninos" => $datos["ninos"],
            "precio_adulto" => $this->precios["adulto"],
            "precio_nino" => $this->precios["nino"],
            "noches" => $datos["noches"],
            "subtotal" => H::subtotal($datos["noches"], $datos["adultos"], $datos["ninos"], $this->precios["adulto"], $this->precios["nino"]),
        ];
        if ($this->mode === "INS") {
            CarritoCabanas::insertItem(CarritoCabanas::getCarritoActivoId($this->usercod, true), $fila);
            $this->salir(self::LISTA, $this->cabana["nombre"] . " se agregó a tu carrito.");
        }
        CarritoCabanas::updateItem($this->idItem, $this->usercod, $fila);
        $this->salir(self::LISTA, "Actualizamos tu reserva de " . $this->cabana["nombre"] . ".");
    }

    private function mostrar(): void
    {
        $soloLectura = in_array($this->mode, ["DSP", "DEL"]);
        $d = $this->datos;
        $noches = intval($d["noches"]);
        $subtotal = $this->subtotal;
        if ($this->mode !== "DSP" && $this->mode !== "DEL" && $noches > 0 && is_int($d["adultos"]) && is_int($d["ninos"])) {
            $subtotal = H::subtotal($noches, $d["adultos"], $d["ninos"], $this->precios["adulto"], $this->precios["nino"]);
        }
        $c = $this->cabana;

        $vista = [
            "titulo" => self::MODOS[$this->mode],
            "action" => "index.php?page=Cart-CartForm&mode=" . $this->mode
                . ($this->mode === "INS" ? "&id_cabana=" . intval($c["id_cabana"]) : "&id_item=" . $this->idItem),
            "token" => H::token(),
            "nombre" => H::e($c["nombre"]),
            "numero" => H::e($c["numero_cabana"]),
            "descripcion" => H::e($c["descripcion"]),
            "imagen" => !empty($c["imagen_cabana"]) ? H::e($c["imagen_cabana"]) : (!empty($c["imagen"]) ? H::e($c["imagen"]) : H::imagen($c["nombre"])),
            "capacidad" => H::plural(intval($c["capacidad_total"]), "huésped", "huéspedes"),
            "maxAdultos" => intval($c["capacidad_adultos"]),
            "maxNinos" => intval($c["capacidad_ninos"]),
            "precioAdulto" => H::dinero($this->precios["adulto"]),
            "precioNino" => H::dinero($this->precios["nino"]),
            "precioAdultoNum" => $this->precios["adulto"],
            "precioNinoNum" => $this->precios["nino"],
            "fecha_entrada" => H::e($d["fecha_entrada"]),
            "fecha_salida" => H::e($d["fecha_salida"]),
            "adultos" => H::e($d["adultos"]),
            "ninos" => H::e($d["ninos"]),
            "minEntrada" => date("Y-m-d"),
            "nochesTexto" => $noches > 0 ? H::plural($noches, "noche", "noches") : "—",
            "totalTexto" => $noches > 0 ? H::dinero($subtotal) : "—",
            "readonly" => $soloLectura ? "readonly" : "",
            "showGuardar" => $this->mode !== "DSP",
            "boton" => $this->mode === "DEL" ? "Quitar del carrito" : ($this->mode === "INS" ? "Agregar al carrito" : "Guardar cambios"),
            "botonClase" => $this->mode === "DEL" ? "carrito-btn-peligro" : "ec-btn-primary",
            "volver" => $this->mode === "INS" ? self::CATALOGO : self::LISTA,
            "volverTexto" => $this->mode === "INS" ? "Volver al catálogo" : "Volver al carrito",
            "errores" => array_map(function ($e) {
                return ["error" => H::e($e)];
            }, $this->errores),
            "hayErrores" => count($this->errores) > 0,
        ];
        Renderer::render("cart/cartForm", $vista);
    }
}
