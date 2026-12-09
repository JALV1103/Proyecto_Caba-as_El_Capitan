<link rel="stylesheet" href="{{BASE_DIR}}/public/css/cabanas.css" />
<section class="WWTable cabanas">
    <section class="depth-1">
        <h2>Trabajar con Cabañas</h2>
    </section>
    <table>
        <thead>
            <tr>
                <th>N.º cabaña</th>
                <th>Cabaña</th>
                <th>Adultos</th>
                <th>Niños</th>
                <th>Total</th>
                <th>Precio adulto</th>
                <th>Precio niño</th>
                <th>Estado</th>
                <th>{{if create}}<a href="index.php?page=Mnt-Cabanas-CabanaForm&mode=INS">Nuevo</a>{{endif create}}</th>
            </tr>
        </thead>
        <tbody>
            {{foreach cabanas}}
            <tr>
                <td>{{numero_cabana}}</td>
                <td>{{nombre}}</td>
                <td>{{capacidad_adultos}}</td>
                <td>{{capacidad_ninos}}</td>
                <td>{{capacidad_total}}</td>
                <td>{{precio_adulto}}</td>
                <td>{{precio_nino}}</td>
                <td>{{estado}}</td>
                <td>
                    {{if ~read}}<a href="index.php?page=Mnt-Cabanas-CabanaForm&mode=DSP&id_cabana={{id_cabana}}">Ver</a><br/>{{endif ~read}}
                    {{if ~update}}<a href="index.php?page=Mnt-Cabanas-CabanaForm&mode=UPD&id_cabana={{id_cabana}}">Editar</a><br/>{{endif ~update}}
                    {{if ~delete}}<a href="index.php?page=Mnt-Cabanas-CabanaForm&mode=DEL&id_cabana={{id_cabana}}">Eliminar</a>{{endif ~delete}}
                </td>
            </tr>
            {{endfor cabanas}}
        </tbody>
    </table>
</section>
