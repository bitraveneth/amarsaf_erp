@php
    $currencyCode = config('app.currency', 'BDT');
    $productOptions = $products->map(function ($p) use ($availability) {
        return [
            'id' => $p->id,
            'sku' => $p->sku,
            'name' => $p->name,
            'stock' => $availability[$p->id] ?? 0,
        ];
    })->values();
    $productVatRates = $products->mapWithKeys(fn ($product) => [
        $product->id => (float) ($product->taxClass->rate ?? 0),
    ]);
    $orderTypeFlags = ($orderTypes ?? collect())->mapWithKeys(fn ($type) => [
        $type->code => [
            'billable' => (bool) $type->billable,
            'counts_as_return' => (bool) $type->counts_as_return,
        ],
    ]);
    $clientDirectory = $clients->map(fn ($client) => [
        'id' => $client->id,
        'contact' => $client->contact_name ?: $client->name,
        'phone' => $client->phone,
        'address' => $client->addressLine(),
    ])->values();
@endphp

<div class="so-create__grid">
    <section class="so-create__card so-create__card--agent">
        <header class="so-create__card-head">
            <div>
                <h2 class="so-create__card-title">Customer &amp; delivery</h2>
                <p class="so-create__card-desc">Sell to an agent at trade price, or to a direct client at MRP.</p>
            </div>
        </header>

        <div class="so-create__fields">
            @php
                $buyerType = old('buyer_type', $buyer ?? 'agent');
                $selectedClient = old('client_id', $selectedClientId ?? null);
            @endphp
            <div class="so-create__field">
                <span class="so-create__label">Sell to <span class="so-create__req">*</span></span>
                <div class="mt-2 flex gap-2">
                    <label class="so-create__input flex items-center gap-2">
                        <input type="radio" name="buyer_type" value="agent" @checked($buyerType !== 'client')>
                        Agent
                    </label>
                    <label class="so-create__input flex items-center gap-2">
                        <input type="radio" name="buyer_type" value="client" @checked($buyerType === 'client')>
                        Client
                    </label>
                </div>
            </div>

            <div class="so-create__field so-create__field--wide" data-buyer-panel="agent">
                <label for="agent_id" class="so-create__label">Agent <span class="so-create__req">*</span></label>
                <select id="agent_id" name="agent_id" class="so-create__input">
                    <option value="">Select agent…</option>
                    @foreach($agents as $agent)
                        <option value="{{ $agent->id }}"{{ (string) old('agent_id') === (string) $agent->id ? ' selected' : '' }}>
                            {{ $agent->name }} · {{ $agent->zone ?? '—' }} · {{ $agent->area ?? '' }}
                        </option>
                    @endforeach
                </select>
                @error('agent_id')<p class="so-create__error">{{ $message }}</p>@enderror
            </div>

            <div class="so-create__field so-create__field--wide" data-buyer-panel="client">
                <label for="client_id" class="so-create__label">Client <span class="so-create__req">*</span></label>
                <select id="client_id" name="client_id" class="so-create__input">
                    <option value="">Select client…</option>
                    @foreach($clients as $client)
                        <option value="{{ $client->id }}"{{ (string) $selectedClient === (string) $client->id ? ' selected' : '' }}>
                            {{ $client->name }}{{ $client->district ? ' · '.$client->district : '' }}
                        </option>
                    @endforeach
                </select>
                <a href="{{ route('admin.clients.create', ['next' => 'order']) }}" class="mt-2 inline-block text-sm text-brand-600">Client not in the list? Add the client first</a>
                @error('client_id')<p class="so-create__error">{{ $message }}</p>@enderror
            </div>

            <div class="so-create__field" data-buyer-panel="agent">
                <label for="agent_reference" class="so-create__label">Agent PO / reference</label>
                <input type="text" id="agent_reference" name="agent_reference"
                       value="{{ old('agent_reference') }}" placeholder="e.g. PO-2025-001"
                       class="so-create__input">
                @error('agent_reference')<p class="so-create__error">{{ $message }}</p>@enderror
            </div>

            <div class="so-create__field">
                <label for="order_type" class="so-create__label">Order type</label>
                <select id="order_type" name="order_type" class="so-create__input">
                    @foreach($orderTypes as $type)
                        <option value="{{ $type->code }}"{{ old('order_type', 'regular') == $type->code ? ' selected' : '' }}>
                            {{ $type->name }}
                        </option>
                    @endforeach
                </select>
                <p class="so-create__hint">Sample = non-billable. Return = pickup only, no stock reserve.</p>
            </div>

            <div class="so-create__field">
                <label for="delivery_date" class="so-create__label">Delivery date</label>
                <input type="text" id="delivery_date" name="delivery_date"
                       value="{{ old('delivery_date', now()->addDays(7)->format('Y-m-d')) }}"
                       class="so-create__input" autocomplete="off" placeholder="Select date">
                @error('delivery_date')<p class="so-create__error">{{ $message }}</p>@enderror
            </div>

            <div class="so-create__field">
                <label for="payment_mode" class="so-create__label">Payment mode</label>
                <select id="payment_mode" name="payment_mode" class="so-create__input">
                    <option value="">Select payment mode…</option>
                    @foreach($paymentMethods as $method)
                        <option value="{{ $method->code }}"{{ old('payment_mode') === $method->code ? ' selected' : '' }}>{{ $method->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="so-create__field">
                <label for="delivery_contact_name" class="so-create__label">Delivery contact</label>
                <input type="text" id="delivery_contact_name" name="delivery_contact_name"
                       value="{{ old('delivery_contact_name') }}" placeholder="Contact name"
                       class="so-create__input">
            </div>

            <div class="so-create__field">
                <label for="delivery_contact_phone" class="so-create__label">Contact phone</label>
                <input type="text" id="delivery_contact_phone" name="delivery_contact_phone"
                       value="{{ old('delivery_contact_phone') }}" placeholder="+880 1XXX-XXXXXX"
                       class="so-create__input">
            </div>

            <div class="so-create__field so-create__field--wide">
                <label for="delivery_address" class="so-create__label">Delivery address</label>
                <textarea id="delivery_address" name="delivery_address" rows="2"
                          placeholder="Street, district, division, postal code"
                          class="so-create__input so-create__input--area">{{ old('delivery_address') }}</textarea>
            </div>

            <div class="so-create__field so-create__field--wide">
                <label for="notes" class="so-create__label">Notes</label>
                <textarea id="notes" name="notes" rows="2"
                          placeholder="Special instructions or delivery notes…"
                          class="so-create__input so-create__input--area">{{ old('notes') }}</textarea>
            </div>
        </div>

        <div class="so-create__agent-preview">
            <span class="erp-po-index-supplier__avatar" id="so-agent-initial">?</span>
            <div>
                <p class="so-create__preview-name" id="so-agent-name">Select agent</p>
                <p class="so-create__preview-meta" id="so-line-count">0 lines on order</p>
            </div>
        </div>
    </section>

    <section class="so-create__card so-create__card--lines">
        <header class="so-create__card-head so-create__card-head--border">
            <div>
                <h2 class="so-create__card-title">Line items</h2>
                <p class="so-create__card-desc">Client lines start at MRP. Agent lines start at the shop price. You can type a lower price. It cannot go above MRP.</p>
            </div>
            <span class="so-create__badge" id="so-line-badge">1 line</span>
        </header>

        <div class="so-create__table-scroll">
            <table class="so-create__table">
                <colgroup>
                    <col class="col-num">
                    <col class="col-product">
                    <col class="col-qty">
                    <col class="col-price">
                    <col class="col-total">
                    <col class="col-act">
                </colgroup>
                <thead>
                    <tr>
                        <th class="col-num">#</th>
                        <th class="col-product">Product</th>
                        <th class="col-qty">Qty</th>
                        <th class="col-price">Unit price</th>
                        <th class="col-total">Line total</th>
                        <th class="col-act"></th>
                    </tr>
                </thead>
                <tbody id="order-items">
                    <tr class="so-create__line-row">
                        <td class="col-num"><span class="so-create__row-num">1</span></td>
                        <td class="col-product">
                            <select name="items[0][product_id]" data-product-select required
                                    class="so-create__input so-create__input--cell so-create__input--product">
                                <option value="">Select SKU…</option>
                                @foreach($products as $product)
                                    @php $available = $availability[$product->id] ?? 0; @endphp
                                    <option value="{{ $product->id }}" data-stock="{{ $available }}">
                                        {{ $product->sku }} — {{ $product->name }} ({{ number_format($available, 0) }} avail.)
                                    </option>
                                @endforeach
                            </select>
                        </td>
                        <td class="col-qty">
                            <input type="number" name="items[0][quantity]" value="1" min="1" required
                                   data-qty-input
                                   class="so-create__input so-create__input--cell so-create__input--num">
                        </td>
                        <td class="col-price">
                            <div class="so-create__price-cell">
                                <input type="number" name="items[0][unit_price]" step="0.01" min="0"
                                       data-unit-price required placeholder="0.00"
                                       class="so-create__input so-create__input--cell so-create__input--num so-create__input--price">
                                <span class="so-create__currency-hint">{{ $currencyCode }}</span>
                            </div>
                        </td>
                        <td class="col-total">
                            <div class="so-create__line-total">
                                <span class="so-create__line-total-label">{{ $currencyCode }}</span>
                                <span class="so-create__line-total-value" data-line-total>0.00</span>
                            </div>
                        </td>
                        <td class="col-act"></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <button type="button" id="add-item" class="so-create__add-row">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Add line item
        </button>

        @error('items')<p class="so-create__error px-5 py-2">{{ $message }}</p>@enderror
        @error('items.*')<p class="so-create__error px-5 py-2">{{ $message }}</p>@enderror

        <footer class="so-create__summary">
            <dl class="so-create__totals">
                <div class="so-create__totals-row">
                    <dt>Subtotal</dt>
                    <dd>
                        <span class="so-create__money">
                            <span class="so-create__money-code">{{ $currencyCode }}</span>
                            <span id="so-subtotal">0.00</span>
                        </span>
                    </dd>
                </div>
                <div class="so-create__totals-row">
                    <dt><label for="discount_amount">Discount</label></dt>
                    <dd>
                        <label class="so-create__money so-create__money--input">
                            <span class="so-create__money-sign" aria-hidden="true">−</span>
                            <span class="so-create__money-code">{{ $currencyCode }}</span>
                            <input type="number" id="discount_amount" name="discount_amount" min="0" step="0.01" inputmode="decimal"
                                   value="{{ old('discount_amount', '0.00') }}" aria-label="Discount">
                        </label>
                    </dd>
                </div>
                <div class="so-create__totals-row">
                    <dt>VAT</dt>
                    <dd>
                        <span class="so-create__money">
                            <span class="so-create__money-sign" aria-hidden="true">+</span>
                            <span class="so-create__money-code">{{ $currencyCode }}</span>
                            <span id="so-vat">0.00</span>
                        </span>
                    </dd>
                </div>
                <div class="so-create__totals-row">
                    <dt><label for="shipping_amount">Shipping &amp; handling</label></dt>
                    <dd>
                        <label class="so-create__money so-create__money--input">
                            <span class="so-create__money-sign" aria-hidden="true">+</span>
                            <span class="so-create__money-code">{{ $currencyCode }}</span>
                            <input type="number" id="shipping_amount" name="shipping_amount" min="0" step="0.01" inputmode="decimal"
                                   value="{{ old('shipping_amount', '0.00') }}" aria-label="Shipping and handling">
                        </label>
                    </dd>
                </div>
                <div class="so-create__totals-row so-create__totals-row--total">
                    <dt>Total</dt>
                    <dd>
                        <span class="so-create__money">
                            <span class="so-create__money-code">{{ $currencyCode }}</span>
                            <span id="so-order-total">0.00</span>
                        </span>
                    </dd>
                </div>
            </dl>
            @error('discount_amount')<p class="so-create__error mt-2 text-right">{{ $message }}</p>@enderror
            @error('shipping_amount')<p class="so-create__error mt-2 text-right">{{ $message }}</p>@enderror
        </footer>
    </section>
</div>

@once
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                window.agentPricing = @json($priceLists);
                window.productBasePrices = @json($products->pluck('base_price', 'id'));
                window.productMrps = @json($products->pluck('mrp', 'id'));
                window.productVatRates = @json($productVatRates);
                window.orderTypeFlags = @json($orderTypeFlags);

                const itemsWrapper = document.getElementById('order-items');
                const addBtn = document.getElementById('add-item');
                const agentSelect = document.getElementById('agent_id');
                const agentNameEl = document.getElementById('so-agent-name');
                const agentInitialEl = document.getElementById('so-agent-initial');
                const lineBadge = document.getElementById('so-line-badge');
                const lineCountEl = document.getElementById('so-line-count');
                const orderTotalEl = document.getElementById('so-order-total');
                let index = 1;

                const productOptions = @json($productOptions);

                function formatMoney(value) {
                    return Number(value || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                }

                function rowLineTotal(row) {
                    const qty = parseFloat(row.querySelector('[data-qty-input]')?.value) || 0;
                    const price = parseFloat(row.querySelector('[data-unit-price]')?.value);
                    if (Number.isNaN(price)) return 0;
                    return qty * price;
                }

                function selectedOrderType() {
                    const code = document.getElementById('order_type')?.value;
                    return (window.orderTypeFlags && window.orderTypeFlags[code]) || { billable: true, counts_as_return: false };
                }

                function pricesAreZero() {
                    const type = selectedOrderType();
                    return !type.billable || type.counts_as_return;
                }

                function updateTotals() {
                    const rows = [...itemsWrapper.querySelectorAll('.so-create__line-row')];
                    const zeroPrice = pricesAreZero();
                    let subtotal = 0;
                    const lines = rows.map((row) => {
                        const gross = zeroPrice ? 0 : rowLineTotal(row);
                        subtotal += gross;
                        const select = row.querySelector('[data-product-select]');
                        const rate = zeroPrice ? 0 : (Number(lookupPrice(window.productVatRates, select?.value)) || 0);
                        const totalEl = row.querySelector('[data-line-total]');
                        if (totalEl) totalEl.textContent = formatMoney(gross);
                        return { gross, rate };
                    });
                    let discount = parseFloat(document.getElementById('discount_amount')?.value) || 0;
                    let shipping = parseFloat(document.getElementById('shipping_amount')?.value) || 0;
                    if (discount < 0) discount = 0;
                    if (discount > subtotal) discount = subtotal;
                    if (shipping < 0) shipping = 0;
                    let allocated = 0;
                    let vat = 0;
                    lines.forEach((line, index) => {
                        const net = index === lines.length - 1
                            ? (subtotal - discount) - allocated
                            : line.gross - (subtotal > 0 ? discount * (line.gross / subtotal) : 0);
                        if (index !== lines.length - 1) allocated += net;
                        vat += net * (line.rate / 100);
                    });
                    const grand = subtotal - discount + vat + shipping;
                    const subtotalEl = document.getElementById('so-subtotal');
                    const vatEl = document.getElementById('so-vat');
                    if (subtotalEl) subtotalEl.textContent = formatMoney(subtotal);
                    if (vatEl) vatEl.textContent = formatMoney(vat);
                    if (orderTotalEl) orderTotalEl.textContent = formatMoney(grand);

                    const count = rows.length;
                    const label = `${count} line${count === 1 ? '' : 's'}`;
                    if (lineBadge) lineBadge.textContent = label;
                    if (lineCountEl) lineCountEl.textContent = `${count} on order`;
                }

                function renumberRows() {
                    itemsWrapper.querySelectorAll('.so-create__line-row').forEach((row, i) => {
                        const num = row.querySelector('.so-create__row-num');
                        if (num) num.textContent = String(i + 1);
                    });
                }

                function buyerType() {
                    return document.querySelector('input[name="buyer_type"]:checked')?.value || 'agent';
                }

                const clientDirectory = @json($clientDirectory);
                const keepPostedDelivery = @json(old('delivery_contact_name') !== null || old('delivery_contact_phone') !== null || old('delivery_address') !== null);

                function syncBuyerPanels() {
                    const type = buyerType();
                    document.querySelectorAll('[data-buyer-panel]').forEach((panel) => {
                        panel.hidden = panel.getAttribute('data-buyer-panel') !== type;
                    });
                    const reference = document.getElementById('agent_reference');
                    if (reference) {
                        reference.disabled = type !== 'agent';
                    }
                }

                function fillClientDelivery() {
                    if (buyerType() !== 'client') return;
                    const select = document.getElementById('client_id');
                    const client = clientDirectory.find((row) => String(row.id) === String(select?.value || ''));
                    if (! client) return;
                    const contact = document.getElementById('delivery_contact_name');
                    const phone = document.getElementById('delivery_contact_phone');
                    const address = document.getElementById('delivery_address');
                    if (contact) contact.value = client.contact || '';
                    if (phone) phone.value = client.phone || '';
                    if (address) address.value = client.address || '';
                }

                function lookupPrice(map, id) {
                    if (! map || id === '' || id === null) return null;
                    if (Object.prototype.hasOwnProperty.call(map, id)) return map[id];
                    if (Object.prototype.hasOwnProperty.call(map, String(id))) return map[String(id)];
                    return null;
                }

                function refreshPrices() {
                    const type = buyerType();
                    const agentId = agentSelect?.value || null;
                    const agentPrices = (window.agentPricing && agentId && window.agentPricing[agentId]) || {};

                    itemsWrapper.querySelectorAll('[data-product-select]').forEach((select) => {
                        const row = select.closest('.so-create__line-row');
                        const priceInput = row?.querySelector('[data-unit-price]');
                        if (! priceInput || ! select.value) return;

                        let price = null;
                        if (pricesAreZero()) {
                            price = 0;
                        } else if (type === 'client') {
                            price = lookupPrice(window.productMrps, select.value);
                        } else {
                            price = lookupPrice(agentPrices, select.value);
                            if (price === null) price = lookupPrice(window.productBasePrices, select.value);
                        }

                        if (price !== null && price !== undefined && price !== '') {
                            priceInput.value = price;
                        }
                    });
                    updateTotals();
                }

                function updateAgentPreview() {
                    if (! agentNameEl || ! agentInitialEl) return;
                    const type = buyerType();
                    const select = type === 'client' ? document.getElementById('client_id') : agentSelect;
                    const opt = select?.options[select.selectedIndex];
                    const name = select?.value ? opt.text.split('·')[0].trim() : (type === 'client' ? 'Select client' : 'Select agent');
                    agentNameEl.textContent = name;
                    agentInitialEl.textContent = select?.value ? name.charAt(0).toUpperCase() : '?';
                }

                function bindRow(row) {
                    row.querySelector('[data-product-select]')?.addEventListener('change', refreshPrices);
                    row.querySelector('[data-qty-input]')?.addEventListener('input', updateTotals);
                    row.querySelector('[data-unit-price]')?.addEventListener('input', updateTotals);

                    const removeBtn = row.querySelector('[data-remove-row]');
                    removeBtn?.addEventListener('click', () => {
                        if (itemsWrapper.querySelectorAll('.so-create__line-row').length <= 1) return;
                        row.remove();
                        renumberRows();
                        updateTotals();
                    });
                }

                function buildProductSelect(name) {
                    let html = `<select name="${name}" data-product-select required class="so-create__input so-create__input--cell so-create__input--product"><option value="">Select SKU…</option>`;
                    productOptions.forEach((p) => {
                        html += `<option value="${p.id}" data-stock="${p.stock}">${p.sku} — ${p.name} (${Number(p.stock).toLocaleString()} avail.)</option>`;
                    });
                    html += '</select>';
                    return html;
                }

                addBtn?.addEventListener('click', () => {
                    const row = document.createElement('tr');
                    row.className = 'so-create__line-row';
                    row.innerHTML = `
                        <td class="col-num"><span class="so-create__row-num">${index + 1}</span></td>
                        <td class="col-product">${buildProductSelect(`items[${index}][product_id]`)}</td>
                        <td class="col-qty">
                            <input type="number" name="items[${index}][quantity]" value="1" min="1" required data-qty-input
                                   class="so-create__input so-create__input--cell so-create__input--num">
                        </td>
                        <td class="col-price">
                            <div class="so-create__price-cell">
                                <input type="number" name="items[${index}][unit_price]" step="0.01" min="0" data-unit-price required placeholder="0.00"
                                       class="so-create__input so-create__input--cell so-create__input--num so-create__input--price">
                                <span class="so-create__currency-hint">{{ $currencyCode }}</span>
                            </div>
                        </td>
                        <td class="col-total">
                            <div class="so-create__line-total">
                                <span class="so-create__line-total-label">{{ $currencyCode }}</span>
                                <span class="so-create__line-total-value" data-line-total>0.00</span>
                            </div>
                        </td>
                        <td class="col-act">
                            <button type="button" data-remove-row class="so-create__remove" title="Remove line">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </td>
                    `;
                    itemsWrapper.appendChild(row);
                    bindRow(row);
                    index += 1;
                    renumberRows();
                    refreshPrices();
                });

                agentSelect?.addEventListener('change', () => {
                    updateAgentPreview();
                    refreshPrices();
                });
                document.getElementById('client_id')?.addEventListener('change', () => {
                    fillClientDelivery();
                    updateAgentPreview();
                    refreshPrices();
                });
                document.getElementById('order_type')?.addEventListener('change', refreshPrices);
                document.getElementById('discount_amount')?.addEventListener('input', updateTotals);
                document.getElementById('shipping_amount')?.addEventListener('input', updateTotals);
                document.querySelectorAll('input[name="buyer_type"]').forEach((input) => {
                    input.addEventListener('change', () => {
                        syncBuyerPanels();
                        fillClientDelivery();
                        updateAgentPreview();
                        refreshPrices();
                    });
                });
                syncBuyerPanels();
                if (! keepPostedDelivery) {
                    fillClientDelivery();
                }

                const deliveryDate = document.getElementById('delivery_date');
                if (deliveryDate && window.flatpickr) {
                    window.flatpickr(deliveryDate, {
                        dateFormat: 'Y-m-d',
                        altInput: true,
                        altFormat: 'd M Y',
                        allowInput: false,
                        disableMobile: true,
                        defaultDate: deliveryDate.value || null,
                        onReady(_dates, _str, instance) {
                            if (instance.altInput) {
                                instance.altInput.className = deliveryDate.className;
                            }
                        },
                    });
                }

                itemsWrapper.querySelectorAll('.so-create__line-row').forEach(bindRow);
                updateAgentPreview();
                refreshPrices();
            });
        </script>
    @endpush
@endonce
