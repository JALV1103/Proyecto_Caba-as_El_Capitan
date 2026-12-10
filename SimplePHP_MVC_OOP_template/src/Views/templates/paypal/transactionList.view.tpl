<section class="ec-section">
    <div class="ec-container">
        <span class="ec-kicker ec-kicker--green">Mis Pagos</span>
        <h2 class="ec-section-title">Historial de Transacciones</h2>
        <p class="ec-section-desc">Pagos realizados con PayPal en Cabañas El Capitán.</p>
        <div class="ec-card WWList">
            <table>
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Referencia</th>
                        <th>Cliente</th>
                        <th>Estado</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    {{foreach transactions}}
                    <tr>
                        <td>
                            {{createdDate}}<br />
                            <small>{{createdTime}}</small>
                        </td>
                        <td>
                            <strong>{{referenceId}}</strong><br />
                            <small>Orden: {{paypalOrderId}}</small><br />
                            <small>Captura: {{paypalCaptureId}}</small>
                        </td>
                        <td>
                            <strong>{{payerName}}</strong><br />
                            <small>{{payerEmail}}</small>
                        </td>
                        <td><span class="ec-cabin-tag">{{status}}</span></td>
                        <td class="right">
                            <strong>{{totalAmount}} {{currency}}</strong><br />
                            <small>Subtotal: {{subtotal}}</small><br />
                            <small>Impuestos: {{taxTotal}}</small>
                        </td>
                    </tr>
                    {{endfor transactions}}
                </tbody>
            </table>
        </div>
    </div>
</section>