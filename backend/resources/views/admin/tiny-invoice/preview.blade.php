
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Tiny Invoice Builder | {{ $siteName }}</title>

    <style>

        * {
            box-sizing: border-box;
        }

        :root {
            --paper-width: 57mm;
            --receipt-font-size: 11px;
        }

        body {
            margin: 0;
            background: #eef2f7;
            color: #172033;
            font-family: Arial, sans-serif;
        }

        [hidden] {
            display: none !important;
        }

        /* PAGE HEADER */

        .preview-header {
            background: #fff;
            padding: 18px 24px;
            border-bottom: 1px solid #e2e8f0;
        }

        .preview-header h2 {
            margin: 0 0 5px;
            font-size: 23px;
        }

        .preview-header p {
            margin: 0;
            color: #64748b;
            font-size: 13px;
        }

        .preview-toolbar {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 15px;
        }

        .toolbar-field {
            display: flex;
            align-items: center;
            gap: 7px;
            font-size: 13px;
        }

        button,
        select,
        .toolbar-button {
            padding: 9px 14px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            background: #fff;
            color: #172033;
            font-size: 13px;
        }

        button,
        .toolbar-button {
            cursor: pointer;
            text-decoration: none;
            font-weight: 600;
        }

        button:hover {
            filter: brightness(.95);
        }

        button:disabled {
            opacity: .5;
            cursor: not-allowed;
        }

        .btn-primary {
            background: #2563eb;
            color: #fff;
            border-color: #2563eb;
        }

        .btn-success {
            background: #15803d;
            color: #fff;
            border-color: #15803d;
        }

        .btn-warning {
            background: #fff7ed;
            color: #c2410c;
            border-color: #fed7aa;
        }

        /* INVOICE BUILDER */

        .builder-panel {
            max-width: 1400px;
            margin: 20px auto;
            padding: 20px;
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
        }

        .builder-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 15px;
        }

        .builder-heading h3 {
            margin: 0 0 5px;
            font-size: 18px;
        }

        .builder-heading p {
            margin: 0;
            color: #64748b;
            font-size: 12px;
        }

        .builder-buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .field-grid {
            display: grid;
            grid-template-columns:
                repeat(auto-fit, minmax(180px, 1fr));
            gap: 10px;
        }

        .field-option {
            display: flex;
            align-items: center;
            gap: 9px;
            padding: 11px 12px;
            border: 1px solid #e2e8f0;
            border-radius: 7px;
            background: #f8fafc;
            font-size: 13px;
            cursor: pointer;
            user-select: none;
        }

        .field-option:hover {
            background: #eff6ff;
            border-color: #93c5fd;
        }

        .field-option:has(input:checked) {
            background: #eff6ff;
            border-color: #93c5fd;
            color: #1d4ed8;
        }

        .field-option input {
            width: 16px;
            height: 16px;
            margin: 0;
            accent-color: #2563eb;
            cursor: pointer;
        }

        .builder-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
            padding-top: 15px;
            margin-top: 15px;
            border-top: 1px solid #e2e8f0;
            font-size: 12px;
            color: #64748b;
        }

        .selected-count {
            color: #2563eb;
            font-weight: 700;
        }

        /* PREVIEW NOTICE */

        .preview-notice {
            max-width: 1400px;
            margin: 15px auto;
            padding: 12px 16px;
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            border-radius: 8px;
            font-size: 13px;
            line-height: 1.5;
            color: #1e40af;
        }

        .empty-notice {
            text-align: center;
            color: #64748b;
            padding: 30px;
        }

        /* INVOICE CARDS */

        .receipt-container {
            display: flex;
            justify-content: center;
            align-items: flex-start;
            flex-wrap: wrap;
            gap: 20px;
            padding: 20px;
        }

        .receipt-card {
            background: #fff;
            padding: 15px;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,.05);
        }

        .receipt-card-heading {
            text-align: center;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 12px;
            color: #64748b;
        }

        /* THERMAL INVOICE */

        .thermal-receipt {
            width: var(--paper-width);
            padding: 1.5mm 2mm;
            margin: 0 auto;
            background: #fff;
            color: #000;
            font-family: Arial, "Noto Sans Bengali", sans-serif;
            font-size: var(--receipt-font-size);
            line-height: 1.25;
            overflow-wrap: anywhere;
        }

        .receipt-section {
            margin: 0;
            padding: 0;
        }

        .receipt-section.with-divider {
            border-top: 1px dashed #000;
            padding-top: 4px;
            margin-top: 4px;
        }

        .receipt-header,
        .receipt-cod-box,
        .receipt-courier,
        .receipt-footer {
            text-align: center;
        }

        .company-name {
            font-size: 2.18em;
            font-weight: 900;
            line-height: 1.1;
            text-transform: uppercase;
        }

        .company-website {
            font-size: .91em;
        }

        .receipt-title {
            font-weight: 700;
        }

        .receipt-order-id {
            font-size: 1.9em;
            font-weight: 900;
            margin: 1px 0;
        }

        .receipt-date {
            font-size: .91em;
        }

        .receipt-section-title {
            font-weight: 800;
            margin-bottom: 3px;
        }

        .receipt-customer > div {
            margin-bottom: 2px;
        }

        .receipt-product {
            padding: 2px 0;
        }

        .receipt-product-name {
            font-weight: 700;
        }

        .receipt-variation {
            font-size: .91em;
        }

        .receipt-row {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 5px;
            margin: 1px 0;
        }

        .receipt-row > :first-child {
            min-width: 0;
        }

        .receipt-row > :last-child {
            flex-shrink: 0;
            text-align: right;
        }

        .receipt-total {
            font-size: 1.1em;
            font-weight: 800;
        }

        .receipt-cod-amount {
            font-size: 2.3em;
            font-weight: 900;
            line-height: 1.1;
        }

        .receipt-courier-name {
            font-size: 1.45em;
            font-weight: 900;
            margin: 2px 0;
            text-transform: uppercase;
        }

        .receipt-consignment-label {
            font-size: .95em;
            font-weight: 700;
        }

        .receipt-consignment-id {
            font-size: 2em;
            font-weight: 900;
            margin: 2px 0;
        }

        .receipt-tracking {
            font-size: .91em;
        }

        .receipt-footer {
            font-size: .91em;
            font-weight: 600;
        }

        .receipt-actions {
            margin-top: 15px;
            padding-top: 12px;
            border-top: 1px solid #e5e7eb;
        }

        .receipt-actions button {
            width: 100%;
        }

        @media screen and (max-width: 1450px) {

            .builder-panel,
            .preview-notice {
                margin-left: 15px;
                margin-right: 15px;
            }

        }

        @page {
    size: A4 portrait;
    margin: 8mm;
}

@media print {

    html,
    body {
        width: 100%;
        margin: 0 !important;
        padding: 0 !important;
        background: #ffffff !important;
        color: #000000 !important;
    }

    .preview-header,
    .builder-panel,
    .preview-notice,
    .receipt-card-heading,
    .receipt-actions,
    .empty-notice {
        display: none !important;
    }

    [hidden] {
        display: none !important;
    }

    .receipt-container {
        display: block;
        width: 100%;
        margin: 0;
        padding: 0;
    }

    .receipt-card {
        width: 100%;
        margin: 0;
        padding: 0;
        border: none;
        border-radius: 0;
        box-shadow: none;
        break-after: page;
        page-break-after: always;
    }

    .receipt-card:last-child {
        break-after: auto;
        page-break-after: auto;
    }

    .thermal-receipt {
        width: 100% !important;
        max-width: none !important;
        min-height: 280mm;
        margin: 0 !important;
        padding: 5mm !important;
        font-size: 24px !important;
        line-height: 1.4;
        background: #ffffff !important;

        display: flex;
        flex-direction: column;
        justify-content: space-between;

        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }

    .receipt-section {
        break-inside: avoid;
        page-break-inside: avoid;
    }

    .receipt-section.with-divider {
        border-top: 2px dashed #000000;
        padding-top: 12px;
        margin-top: 12px;
    }

    .company-name {
        font-size: 64px !important;
        font-weight: 900;
    }

    .company-website {
        font-size: 22px !important;
    }

    .receipt-order-id {
        font-size: 48px !important;
    }

    .receipt-date {
        font-size: 22px !important;
    }

    .receipt-section-title {
        font-size: 24px !important;
        font-weight: 800;
        margin-bottom: 10px;
    }

    .receipt-customer > div {
        margin-bottom: 8px;
    }

    .receipt-product {
        padding: 8px 0;
    }

    .receipt-row {
        margin: 5px 0;
    }

    .receipt-cod-amount {
        font-size: 72px !important;
        font-weight: 900;
    }

    .receipt-courier-name {
        font-size: 40px !important;
    }

    .receipt-consignment-label {
        font-size: 24px !important;
        font-weight: 800;
    }

    .receipt-consignment-id {
        font-size: 64px !important;
        font-weight: 900;
    }

    .receipt-tracking,
    .receipt-footer {
        font-size: 22px !important;
    }

}


    </style>

</head>

<body>

    <header class="preview-header">

        <h2>Tiny Invoice Builder</h2>

        <p>
            {{ $invoices->count() }} invoice(s) |
            X5h-290F Thermal Printer
        </p>

        <div class="preview-toolbar">

            <a href="{{ route('admin.tiny-invoice.index') }}"
               class="toolbar-button">

                Back to Orders

            </a>

            <div class="toolbar-field">

                <label for="paperWidth">Paper Size:</label>

                <select id="paperWidth">

                    <option value="57">57 mm</option>
                    <option value="58">58 mm</option>
                    <option value="80">80 mm</option>

                </select>

            </div>

            <div class="toolbar-field">

                <label for="printWidth">Image Width:</label>

                <select id="printWidth">

                    <option value="384">384 px</option>
                    <option value="432">432 px</option>
                    <option value="576">576 px</option>

                </select>

            </div>

            <div class="toolbar-field">

                <label for="fontSize">Font Size:</label>

                <select id="fontSize">

                    <option value="10">Small</option>
                    <option value="11" selected>Normal</option>
                    <option value="13">Large</option>

                </select>

            </div>

            <button type="button"
                    id="browserPrint"
                    onclick="window.print()">

                Browser Print / PDF

            </button>

        </div>

    </header>

    {{-- CUSTOMIZATION PANEL --}}

    <section class="builder-panel">

        <div class="builder-heading">

            <div>

                <h3>Customize Invoice Information</h3>

                <p>
                    Select the information you want to print.
                    Preview updates automatically.
                </p>

            </div>

            <div class="builder-buttons">

                <button type="button"
                        id="selectAll"
                        class="btn-primary">

                    Select All

                </button>

                <button type="button"
                        id="unselectAll">

                    Unselect All

                </button>

                <button type="button"
                        id="compactInvoice"
                        class="btn-success">

                    Compact Invoice

                </button>

                <button type="button"
                        id="resetSettings"
                        class="btn-warning">

                    Reset Settings

                </button>

            </div>

        </div>

        @php

            $fields = [
                'company' => 'Company Name',
                'website' => 'Website',
                'order' => 'Order ID',
                'date' => 'Order Date',
                'name' => 'Customer Name',
                'phone' => 'Phone Number',
                'address' => 'Customer Address',
                'products' => 'Product Details',
                'subtotal' => 'Subtotal',
                'delivery' => 'Delivery Charge',
                'discount' => 'Discount',
                'advance' => 'Advance Payment',
                'total' => 'Order Total',
                'cod' => 'COD Amount',
                'courier' => 'Courier Name',
                'parcel' => 'Steadfast Parcel ID',
                'tracking' => 'Tracking Code',
                'footer' => 'Footer Message',
            ];

        @endphp

        <div class="field-grid">

            @foreach ($fields as $key => $label)

                <label class="field-option">

                    <input type="checkbox"
                           class="invoice-field"
                           value="{{ $key }}"
                           checked>

                    <span>{{ $label }}</span>

                </label>

            @endforeach

        </div>

        <div class="builder-footer">

            <span id="selectedCount"
                  class="selected-count">

                18 of 18 fields selected

            </span>

            <span id="saveStatus">

                Preferences are saved automatically.

            </span>

        </div>

    </section>

    <div class="preview-notice">

        <strong>Printing:</strong>

        Select your required information,
        download the PNG and open it using
        Tiny Print Photo Printing.

        COD is estimated from the order.
        Verify the amount before dispatch.

    </div>

    <div id="emptyNotice"
         class="empty-notice"
         hidden>

        Please select at least one invoice field.

    </div>

    {{-- INVOICE PREVIEWS --}}

    <main class="receipt-container">

        @foreach ($invoices as $invoice)

            <div class="receipt-card">

                <div class="receipt-card-heading">

                    Invoice {{ $loop->iteration }}
                    of {{ $invoices->count() }}

                </div>

                @include('admin.tiny-invoice.receipt', [
                    'invoice' => $invoice
                ])

                <div class="receipt-actions">

                    <button type="button"
                            class="btn-success download-png"
                            data-order="{{ $invoice['order_id'] }}">

                        Download PNG

                    </button>

                </div>

            </div>

        @endforeach

    </main>

    <script src="{{ asset('assets/tiny-invoice/html2canvas.min.js') }}">
    </script>

    <script>

        const STORAGE_KEY = 'masemart_tiny_invoice_v1';

        const paperWidth =
            document.getElementById('paperWidth');

        const printWidth =
            document.getElementById('printWidth');

        const fontSize =
            document.getElementById('fontSize');

        const checkboxes = Array.from(
            document.querySelectorAll('.invoice-field')
        );

        const downloadButtons = Array.from(
            document.querySelectorAll('.download-png')
        );

        const allFields = checkboxes.map(
            checkbox => checkbox.value
        );

        const compactFields = [
            'company',
            'name',
            'phone',
            'address',
            'cod',
            'parcel'
        ];

        let isGenerating = false;

        /* GET SELECTED FIELDS */

        function getSelectedFields() {

            return checkboxes
                .filter(checkbox => checkbox.checked)
                .map(checkbox => checkbox.value);

        }

        /* SAVE SETTINGS */

        function savePreferences() {

            const settings = {

                fields: getSelectedFields(),

                paperWidth: paperWidth.value,

                printWidth: printWidth.value,

                fontSize: fontSize.value

            };

            const status =
                document.getElementById('saveStatus');

            try {

                localStorage.setItem(
                    STORAGE_KEY,
                    JSON.stringify(settings)
                );

                status.textContent =
                    'Preferences saved automatically.';

            } catch (error) {

                status.textContent =
                    'Browser storage unavailable.';

            }

        }

        /* APPLY DESIGN SETTINGS */

        function applyDesignSettings() {

            document.documentElement.style.setProperty(
                '--paper-width',
                paperWidth.value + 'mm'
            );

            document.documentElement.style.setProperty(
                '--receipt-font-size',
                fontSize.value + 'px'
            );

        }

        /* UPDATE LIVE PREVIEW */

        function updatePreview(shouldSave = true) {

            const selected = getSelectedFields();

            document.querySelectorAll(
                '.thermal-receipt'
            ).forEach(function (receipt) {

                let visibleSectionCount = 0;

                receipt.querySelectorAll(
                    '.receipt-section'
                ).forEach(function (section) {

                    const fields = Array.from(
                        section.querySelectorAll('[data-field]')
                    );

                    fields.forEach(function (field) {

                        field.hidden = !selected.includes(
                            field.dataset.field
                        );

                    });

                    const hasVisibleField = fields.some(
                        field => !field.hidden
                    );

                    section.hidden = !hasVisibleField;

                    section.classList.remove(
                        'with-divider'
                    );

                    if (hasVisibleField) {

                        if (visibleSectionCount > 0) {

                            section.classList.add(
                                'with-divider'
                            );

                        }

                        visibleSectionCount++;

                    }

                });

            });

            document.getElementById(
                'selectedCount'
            ).textContent =
                selected.length + ' of ' +
                allFields.length + ' fields selected';

            document.getElementById(
                'emptyNotice'
            ).hidden = selected.length > 0;

            document.querySelector(
                '.receipt-container'
            ).hidden = selected.length === 0;

            downloadButtons.forEach(function (button) {

                button.disabled =
                    selected.length === 0 || isGenerating;

            });

            document.getElementById(
                'browserPrint'
            ).disabled =
                selected.length === 0 || isGenerating;

            if (shouldSave) {

                savePreferences();

            }

        }

        /* SET SELECTED FIELDS */

        function setFields(fields) {

            checkboxes.forEach(function (checkbox) {

                checkbox.checked =
                    fields.includes(checkbox.value);

            });

            updatePreview();

        }

        /* LOAD PREVIOUS SETTINGS */

        function loadPreferences() {

            try {

                const raw = localStorage.getItem(
                    STORAGE_KEY
                );

                if (raw) {

                    const settings = JSON.parse(raw);

                    if (Array.isArray(settings.fields)) {

                        checkboxes.forEach(function (checkbox) {

                            checkbox.checked =
                                settings.fields.includes(
                                    checkbox.value
                                );

                        });

                    }

                    if (['57', '58', '80'].includes(
                        settings.paperWidth
                    )) {

                        paperWidth.value =
                            settings.paperWidth;

                    }

                    if (['384', '432', '576'].includes(
                        settings.printWidth
                    )) {

                        printWidth.value =
                            settings.printWidth;

                    }

                    if (['10', '11', '13'].includes(
                        settings.fontSize
                    )) {

                        fontSize.value =
                            settings.fontSize;

                    }

                }

            } catch (error) {

                console.warn(
                    'Unable to load preferences.',
                    error
                );

            }

            applyDesignSettings();

            updatePreview(false);

        }

        /* FIELD SELECTION EVENTS */

        checkboxes.forEach(function (checkbox) {

            checkbox.addEventListener(
                'change',
                function () {

                    updatePreview();

                }
            );

        });

        document.getElementById(
            'selectAll'
        ).addEventListener('click', function () {

            setFields(allFields);

        });

        document.getElementById(
            'unselectAll'
        ).addEventListener('click', function () {

            setFields([]);

        });

        document.getElementById(
            'compactInvoice'
        ).addEventListener('click', function () {

            setFields(compactFields);

        });

        document.getElementById(
            'resetSettings'
        ).addEventListener('click', function () {

            paperWidth.value = '57';

            printWidth.value = '384';

            fontSize.value = '11';

            applyDesignSettings();

            setFields(allFields);

        });

        /* DESIGN SETTINGS EVENTS */

        paperWidth.addEventListener(
            'change',
            function () {

                printWidth.value =
                    this.value === '80' ? '576' : '384';

                applyDesignSettings();

                savePreferences();

            }
        );

        printWidth.addEventListener(
            'change',
            savePreferences
        );

        fontSize.addEventListener(
            'change',
            function () {

                applyDesignSettings();

                savePreferences();

            }
        );

        /* LOCK SETTINGS DURING EXPORT */

        function lockControls(locked) {

            isGenerating = locked;

            document.querySelectorAll(
                '.builder-panel input, ' +
                '.builder-panel button, ' +
                '.preview-toolbar select'
            ).forEach(function (element) {

                element.disabled = locked;

            });

            updatePreview(false);

        }

        /* PNG DOWNLOAD */

        async function downloadInvoice(button) {

            if (
                isGenerating ||
                getSelectedFields().length === 0
            ) {

                return;

            }

            const originalText = button.textContent;

            lockControls(true);

            button.textContent = 'Generating PNG...';

            let objectUrl = null;

            try {

                if (typeof html2canvas !== 'function') {

                    throw new Error(
                        'PNG library not loaded.'
                    );

                }

                const receipt = button
                    .closest('.receipt-card')
                    .querySelector('.thermal-receipt');

                const targetWidth = Number(
                    printWidth.value
                );

                if (document.fonts && document.fonts.ready) {

                    await document.fonts.ready;

                }

                const receiptWidth =
                    receipt.getBoundingClientRect().width;

                if (receiptWidth <= 0) {

                    throw new Error(
                        'Invalid invoice width.'
                    );

                }

                const capturedCanvas = await html2canvas(
                    receipt,
                    {
                        scale:
                            (targetWidth / receiptWidth) * 2,

                        backgroundColor: '#ffffff',

                        logging: false,

                        useCORS: false
                    }
                );

                const outputCanvas =
                    document.createElement('canvas');

                outputCanvas.width = targetWidth;

                outputCanvas.height = Math.max(
                    1,
                    Math.round(
                        capturedCanvas.height *
                        targetWidth /
                        capturedCanvas.width
                    )
                );

                const ctx =
                    outputCanvas.getContext('2d');

                ctx.fillStyle = '#ffffff';

                ctx.fillRect(
                    0,
                    0,
                    outputCanvas.width,
                    outputCanvas.height
                );

                ctx.imageSmoothingEnabled = true;

                ctx.imageSmoothingQuality = 'high';

                ctx.drawImage(
                    capturedCanvas,
                    0,
                    0,
                    outputCanvas.width,
                    outputCanvas.height
                );

                const blob = await new Promise(
                    function (resolve) {

                        outputCanvas.toBlob(
                            resolve,
                            'image/png'
                        );

                    }
                );

                if (!blob) {

                    throw new Error(
                        'PNG generation failed.'
                    );

                }

                const safeOrderId = String(
                    button.dataset.order
                ).replace(/[^a-zA-Z0-9_-]/g, '_');

                objectUrl = URL.createObjectURL(blob);

                const link =
                    document.createElement('a');

                link.href = objectUrl;

                link.download =
                    'Tiny-Invoice-' +
                    safeOrderId +
                    '.png';

                document.body.appendChild(link);

                link.click();

                link.remove();

            } catch (error) {

                console.error(error);

                alert(
                    'Invoice download failed: ' +
                    error.message
                );

            } finally {

                if (objectUrl) {

                    const url = objectUrl;

                    setTimeout(function () {

                        URL.revokeObjectURL(url);

                    }, 1000);

                }

                button.textContent = originalText;

                lockControls(false);

            }

        }

        downloadButtons.forEach(function (button) {

            button.addEventListener(
                'click',
                function () {

                    downloadInvoice(button);

                }
            );

        });

        /* INITIALIZE */

        loadPreferences();

    </script>

</body>

</html>
