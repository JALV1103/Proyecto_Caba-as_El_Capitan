<?php

namespace Controllers\Mnt\Cabanas;

use Controllers\PrivateController;
use Dao\Cabanas\Cabanas;
use Utilities\Cart\CartHelper;
use Utilities\Site;
use Views\Renderer;

class CabanaList extends PrivateController
{
    public function run(): void
    {
        Site::addLink("public/css/cabanas.css");
        $cabanas = Cabanas::getAll();
        foreach ($cabanas as &$cabana) {
            $cabana["nombre"] = htmlspecialchars((string) $cabana["nombre"], ENT_QUOTES, "UTF-8");
            $cabana["numero_cabana"] = htmlspecialchars((string) $cabana["numero_cabana"], ENT_QUOTES, "UTF-8");
            $cabana["estado"] = htmlspecialchars((string) $cabana["estado"], ENT_QUOTES, "UTF-8");
            $cabana["imagen"] = !empty($cabana["imagen"])
                ? htmlspecialchars((string) $cabana["imagen"], ENT_QUOTES, "UTF-8")
                : CartHelper::imagen($cabana["nombre"]);
        }
        unset($cabana);

        Renderer::render("mnt/cabanas/cabanaList", [
            "cabanas" => $cabanas,
            "create" => $this->isFeatureAutorized("Controllers\\Mnt\\Cabanas\\INS"),
            "read" => $this->isFeatureAutorized("Controllers\\Mnt\\Cabanas\\DSP"),
            "update" => $this->isFeatureAutorized("Controllers\\Mnt\\Cabanas\\UPD"),
            "delete" => $this->isFeatureAutorized("Controllers\\Mnt\\Cabanas\\DEL"),
        ]);
    }
}
