<?php

namespace Controllers\Checkout;

use Controllers\PublicController;
use Utilities\Site;

class Error extends PublicController
{
    public function run(): void
    {
        Site::addLink("public/css/checkout.css");

        $token = $_GET["token"] ?? "";

        unset(
            $_SESSION["orderid"],
            $_SESSION["checkout_reference"],
            $_SESSION["checkout_items"],
            $_SESSION["checkout_totals"],
            $_SESSION["checkout_hnl_summary"]
        );

        $viewData = array(
            "hasToken" => $token !== "",
            "token" => $token,
            "errorMsg" => "El proceso de pago en PayPal fue cancelado o no pudo completarse."
        );

        \Views\Renderer::render("paypal/error", $viewData);
    }
}
