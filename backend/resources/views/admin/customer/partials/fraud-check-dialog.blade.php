<div class="modal fade" id="fraudCheckModal" tabindex="-1" aria-labelledby="fraudCheckModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white">
                <div>
                    <h5 class="modal-title" id="fraudCheckModalLabel">Fraud Checker</h5>
                    <small id="fraudCheckPhone"></small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="fraudCheckResult">
                <div class="text-center py-5">
                    <div class="spinner-border text-primary" role="status"></div>
                    <p class="mt-3 mb-0">Customer history checking...</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-primary" id="fraudCheckRefresh">
                    <i class="bx bx-refresh"></i> Refresh data
                </button>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

@push('script')
<script>
    (function () {
        const modalElement = document.getElementById('fraudCheckModal');
        const resultElement = document.getElementById('fraudCheckResult');
        const phoneElement = document.getElementById('fraudCheckPhone');
        const refreshButton = document.getElementById('fraudCheckRefresh');
        if (!modalElement || !window.bootstrap) return;
        const modal = new bootstrap.Modal(modalElement);
        let activeUrl = null;
        let latestRequest = 0;

        document.querySelectorAll('.fraud-check-btn').forEach(function (button) {
            button.addEventListener('click', function () {
                activeUrl = button.dataset.url;
                phoneElement.textContent = button.dataset.phone || 'Phone unavailable';
                modal.show();
                runCheck(false);
            });
        });

        refreshButton.addEventListener('click', function () {
            if (activeUrl) runCheck(true);
        });

        async function runCheck(refresh) {
            const requestId = ++latestRequest;
            showLoading();
            refreshButton.disabled = true;

            try {
                const response = await fetch(activeUrl, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': @json(csrf_token()),
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({ refresh: refresh })
                });
                const data = await response.json().catch(function () { return {}; });
                if (requestId !== latestRequest) return;

                if (!response.ok || !data.success) {
                    throw new Error(data.error || 'Fraud check failed. Please try again.');
                }

                renderResult(data);
            } catch (error) {
                if (requestId !== latestRequest) return;
                resultElement.innerHTML = '';
                const alert = document.createElement('div');
                alert.className = 'alert alert-danger mb-0';
                alert.textContent = error.message;
                resultElement.appendChild(alert);
            } finally {
                if (requestId === latestRequest) refreshButton.disabled = false;
            }
        }

        function showLoading() {
            resultElement.innerHTML = '<div class="text-center py-5"><div class="spinner-border text-primary" role="status"></div><p class="mt-3 mb-0">Customer history checking...</p></div>';
        }

        function renderResult(data) {
            resultElement.innerHTML = '';

            const rate = Number(data.delivery_rate || 0);
            const rateClass = rate >= 80 ? 'success' : (rate >= 50 ? 'warning' : 'danger');
            const summary = document.createElement('div');
            summary.className = 'row g-3 mb-4';
            summary.innerHTML = summaryCard('Total Parcels', Number(data.total_parcels || 0), 'primary')
                + summaryCard('Delivered', Number(data.total_delivered || 0), 'success')
                + summaryCard('Cancelled', Number(data.total_cancelled || 0), 'danger')
                + summaryCard('Delivery Rate', rate.toFixed(1) + '%', rateClass);
            resultElement.appendChild(summary);

            const tableWrap = document.createElement('div');
            tableWrap.className = 'table-responsive';
            const table = document.createElement('table');
            table.className = 'table table-bordered table-striped align-middle mb-3';
            table.innerHTML = '<thead class="table-dark"><tr><th>Courier</th><th>Total</th><th>Delivered</th><th>Cancelled</th><th>Rate</th></tr></thead>';
            const body = document.createElement('tbody');

            (Array.isArray(data.apis) ? data.apis : []).forEach(function (courier) {
                const total = Number(courier.total_parcels || 0);
                const delivered = Number(courier.total_delivered_parcels || 0);
                const courierRate = total ? ((delivered / total) * 100).toFixed(1) : '0.0';
                const row = document.createElement('tr');
                [courier.courier_name || 'Unknown', total, delivered, Number(courier.total_cancelled_parcels || 0), courierRate + '%'].forEach(function (value) {
                    const cell = document.createElement('td');
                    cell.textContent = value;
                    row.appendChild(cell);
                });
                body.appendChild(row);
            });

            if (!body.children.length) {
                const row = document.createElement('tr');
                const cell = document.createElement('td');
                cell.colSpan = 5;
                cell.className = 'text-center text-muted';
                cell.textContent = 'No courier breakdown was returned.';
                row.appendChild(cell);
                body.appendChild(row);
            }

            table.appendChild(body);
            tableWrap.appendChild(table);
            resultElement.appendChild(tableWrap);

            const meta = document.createElement('div');
            meta.className = 'd-flex flex-wrap justify-content-between gap-2 small text-muted';
            const usage = data.usage || {};
            meta.textContent = 'Last checked: ' + (data.search_time || 'N/A')
                + ' | Daily usage: ' + (usage.today_used ?? 'N/A') + '/' + (usage.daily_limit ?? 'N/A');
            resultElement.appendChild(meta);
        }

        function summaryCard(label, value, color) {
            return '<div class="col-6 col-md-3"><div class="border rounded p-3 text-center h-100">'
                + '<div class="small text-muted mb-1">' + label + '</div>'
                + '<div class="h4 mb-0 text-' + color + '">' + (value ?? 0) + '</div></div></div>';
        }
    })();
</script>
@endpush
