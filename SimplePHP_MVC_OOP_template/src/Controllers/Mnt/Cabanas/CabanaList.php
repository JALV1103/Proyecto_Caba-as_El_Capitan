<?php

namespace Controllers\Mnt\Cabanas;

use Controllers\PrivateController;
use Dao\Cabanas\Cabanas;
use Views\Renderer;

class CabanaList extends PrivateController
{
    public function run(): void
    {
        $cabanas = Cabanas::getAll();
        foreach ($cabanas as &$cabana) {
            $cabana["nombre"] = htmlspecialchars($cabana["nombre"]);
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
