<?php

namespace Utilities\Cart;

/**
 * Funciones de apoyo del carrito de reservas: formato, token CSRF,
 * mensajes flash y validación de la estancia.
 */
class CartHelper
{
    private const MAX_NOCHES = 30;
    public const ISV_TASA = 0.15;

    public static function e($valor): string
    {
        return htmlspecialchars((string) $valor, ENT_QUOTES, "UTF-8");
    }

    public static function dinero($valor): string
    {
        return "L " . number_format((float) $valor, 2, ".", ",");
    }

    public static function plural(int $n, string $singular, string $plural): string
    {
        return $n . " " . ($n === 1 ? $singular : $plural);
    }

    public static function fechaCorta($fecha): string
    {
        $t = strtotime((string) $fecha);
        return $t ? date("d/m/Y", $t) : "";
    }

    /** Imagen de la cabaña según su nombre (carpeta public/imgs/cabanas). */
    public static function imagen($nombre): string
    {
        $n = strtolower(trim((string) $nombre));
        $n = strtr($n, ["á" => "a", "é" => "e", "í" => "i", "ó" => "o", "ú" => "u", "ñ" => "n"]);
        $mapa = [
            "catalejo" => "cabana_catalejo_1.jpg",
            "estribor" => "cabana_estribor_1.jpg",
            "perla" => "cabana_familiar_la_perla_1.jpg",
            "familiar" => "cabana_familiar_la_perla_1.jpg",
            "timonel" => "cabana_timonel_1.jpg",
        ];
        foreach ($mapa as $clave => $archivo) {
            if (strpos($n, $clave) !== false) {
                return $archivo;
            }
        }
        return "area_social_1.jpg";
    }

    public static function subtotal(int $noches, int $adultos, int $ninos, float $pa, float $pn): float
    {
        return round($noches * ($adultos * $pa + $ninos * $pn), 2);
    }

    /** Desglosa un monto con ISV incluido en base gravable, impuesto y total. */
    public static function desgloseIsv(float $totalConIsv, float $tasa = self::ISV_TASA): array
    {
        $total = round($totalConIsv, 2);
        $subtotal = round($total / (1 + $tasa), 2);
        $impuesto = round($total - $subtotal, 2);
        return [
            "subtotal" => $subtotal,
            "impuesto" => $impuesto,
            "total" => $total,
        ];
    }

    // ---- Token CSRF ----------------------------------------------------

    public static function token(): string
    {
        if (empty($_SESSION["CART_TOKEN"])) {
            $_SESSION["CART_TOKEN"] = bin2hex(random_bytes(32));
        }
        return $_SESSION["CART_TOKEN"];
    }

    public static function tokenValido($enviado): bool
    {
        $token = $_SESSION["CART_TOKEN"] ?? "";
        return $token !== "" && is_string($enviado) && hash_equals($token, $enviado);
    }

    // ---- Mensajes flash ------------------------------------------------

    public static function flash(string $mensaje, string $tipo = "ok"): void
    {
        $_SESSION["CART_FLASH"] = ["mensaje" => $mensaje, "tipo" => $tipo];
    }

    public static function popFlash(): array
    {
        $f = $_SESSION["CART_FLASH"] ?? null;
        unset($_SESSION["CART_FLASH"]);
        if (!$f) {
            return ["flash" => "", "flashClase" => ""];
        }
        return [
            "flash" => self::e($f["mensaje"]),
            "flashClase" => $f["tipo"] === "error" ? "error" : "ok",
        ];
    }

    // ---- Validación ----------------------------------------------------

    /**
     * @return array [errores, datos] con fecha_entrada, fecha_salida,
     *               adultos, ninos y noches ya normalizados.
     */
    public static function validarEstancia(array $cabana, array $post): array
    {
        $errores = [];
        $entrada = trim((string) ($post["fecha_entrada"] ?? ""));
        $salida = trim((string) ($post["fecha_salida"] ?? ""));
        $adultos = trim((string) ($post["adultos"] ?? ""));
        $ninos = trim((string) ($post["ninos"] ?? "0"));
        if ($ninos === "") {
            $ninos = "0";
        }
        $noches = 0;

        $dEntrada = \DateTimeImmutable::createFromFormat("!Y-m-d", $entrada);
        $dSalida = \DateTimeImmutable::createFromFormat("!Y-m-d", $salida);
        $okEntrada = $dEntrada && $dEntrada->format("Y-m-d") === $entrada;
        $okSalida = $dSalida && $dSalida->format("Y-m-d") === $salida;

        if (!$okEntrada) {
            $errores[] = "La fecha de entrada no es válida.";
        } elseif ($dEntrada < new \DateTimeImmutable("today")) {
            $errores[] = "La fecha de entrada no puede ser anterior a hoy.";
        }
        if (!$okSalida) {
            $errores[] = "La fecha de salida no es válida.";
        }
        if ($okEntrada && $okSalida) {
            if ($dSalida <= $dEntrada) {
                $errores[] = "La salida debe ser posterior a la entrada.";
            } else {
                $noches = (int) $dEntrada->diff($dSalida)->days;
                if ($noches > self::MAX_NOCHES) {
                    $errores[] = "La estancia máxima es de " . self::MAX_NOCHES . " noches.";
                }
            }
        }

        $maxA = intval($cabana["capacidad_adultos"] ?? 0);
        $maxN = intval($cabana["capacidad_ninos"] ?? 0);
        $maxT = intval($cabana["capacidad_total"] ?? 0);
        $nA = filter_var($adultos, FILTER_VALIDATE_INT);
        $nN = filter_var($ninos, FILTER_VALIDATE_INT);

        if ($nA === false || $nA < 1) {
            $errores[] = "Debe viajar al menos 1 adulto.";
        } elseif ($nA > $maxA) {
            $errores[] = "Esta cabaña admite máximo $maxA adultos.";
        }
        if ($nN === false || $nN < 0) {
            $errores[] = "La cantidad de niños no es válida.";
        } elseif ($nN > $maxN) {
            $errores[] = "Esta cabaña admite máximo $maxN niños.";
        }
        if ($nA !== false && $nN !== false && $nA + $nN > $maxT) {
            $errores[] = "Esta cabaña admite máximo $maxT huéspedes en total.";
        }

        return [$errores, [
            "fecha_entrada" => $entrada,
            "fecha_salida" => $salida,
            "adultos" => $nA === false ? $adultos : $nA,
            "ninos" => $nN === false ? $ninos : $nN,
            "noches" => $noches,
        ]];
    }
}