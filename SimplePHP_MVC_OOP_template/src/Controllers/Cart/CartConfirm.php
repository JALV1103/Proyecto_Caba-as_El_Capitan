<?php

namespace Controllers\Cart;

use Controllers\PrivateController;
use Utilities\Site;

class CartConfirm extends PrivateController
{
    public function run(): void
    {
        Site::redirectTo("index.php?page=Checkout_Checkout");
    }
}
