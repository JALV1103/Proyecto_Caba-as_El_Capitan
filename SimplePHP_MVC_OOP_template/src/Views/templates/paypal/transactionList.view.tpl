<section class="ec-section">
    <div class="ec-container">
        <span class="ec-kicker ec-kicker--green">Mis Pagos</span>
        <h2 class="ec-section-title">Historial de Transacciones</h2>
        <p class="ec-section-desc">Pagos realizados con PayPal en Cabañas El Capitán.</p>

        <form method="get" action="index.php" class="ec-card" style="margin-bottom:1.25rem; display:grid; grid-template-columns:repeat(auto-fit, minmax(170px, 1fr)); gap:0.85rem; align-items:end;">
            <input type="hidden" name="page" value="Checkout_TransactionList" />
            <div>
                <label for="q" style="display:block; margin-bottom:0.3rem; font-weight:600; font-size:0.88rem;">Buscar</label>
                <input id="q" name="q" type="text" value="{{q}}" placeholder="Buscar" style="width:100%; padding:0.55rem 0.75rem;" />
            </div>
            <div>
                <label for="desde" style="display:block; margin-bottom:0.3rem; font-weight:600; font-size:0.88rem;">Fecha desde</label>
                <input id="desde" name="desde" type="date" value="{{desde}}" style="width:100%; padding:0.55rem 0.75rem;" />
            </div>
            <div>
                <label for="hasta" style="display:block; margin-bottom:0.3rem; font-weight:600; font-size:0.88rem;">Fecha hasta</label>
                <input id="hasta" name="hasta" type="date" value="{{hasta}}" style="width:100%; padding:0.55rem 0.75rem;" />
            </div>
            <div style="display:flex; gap:0.5rem;">
                <button class="ec-btn ec-btn-primary" type="submit">Filtrar</button>
                <a class="ec-btn" href="index.php?page=Checkout_TransactionList" style="border:1px solid #d8cdb7; background:#fffaf4; color:#362117;">Limpiar</a>
            </div>
        </form>

        {{if noTransactions}}
        <div class="ec-card">
            <p>No se encontraron pagos registrados con esos filtros.</p>
            <a class="ec-btn ec-btn-primary" href="index.php?page=Cart-Catalog">Explorar Cabañas</a>
        </div>
        {{endif noTransactions}}
        {{if hasTransactions}}
        <div class="ec-card WWList">
            <table>
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Referencia</th>
                        <th>Cliente</th>
                        <th>Estado</th>
                        <th>Total</th>
                        <th>Detalle</th>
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
                        <td>
                            <a href="index.php?page=Checkout-TransactionDetail&id={{transactionId}}" class="link">Ver detalle</a>
                        </td>
                    </tr>
                    {{endfor transactions}}
                </tbody>
            </table>
        </div>
        {{endif hasTransactions}}
    </div>
</section>
