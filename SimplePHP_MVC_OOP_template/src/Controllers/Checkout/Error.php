<?php

namespace Controllers\Checkout;

use Controllers\PrivateController;
use Utilities\Site;

class Error extends PrivateController
{
    public function run(): void
    {
        Site::addLink("public/css/checkout.css");

        $token = trim((string) ($_GET["token"] ?? ""));

        unset(
            $_SESSION["orderid"],
            $_SESSION["checkout_reference"],
            $_SESSION["checkout_items"],
            $_SESSION["checkout_totals"],
            $_SESSION["checkout_hnl_summary"],
            $_SESSION["checkout_cart_signature"]
        );

        $viewData = array(
            "hasToken" => $token !== "",
            "token" => htmlspecialchars($token, ENT_QUOTES, "UTF-8"),
            "errorMsg" => "El proceso de pago en PayPal fue cancelado o no pudo completarse."
        );

        \Views\Renderer::render("paypal/error", $viewData);
    }
}
