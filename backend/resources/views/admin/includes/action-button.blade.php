<div class="order-bulk-toolbar" role="group" aria-label="Bulk order actions">
    <div class="order-bulk-group" role="group" aria-label="Selection">
        <span class="order-bulk-label" aria-hidden="true">Selection</span>
        <div class="order-bulk-buttons">
            <button type="button" onclick="selects()" class="order-bulk-button">
                <i class="bx bx-check-square" aria-hidden="true"></i> Select All
            </button>
            <button type="button" onclick="deSelect()" class="order-bulk-button">
                <i class="bx bx-square" aria-hidden="true"></i> Unselect All
            </button>
        </div>
    </div>

    <div class="order-bulk-group" role="group" aria-label="Quick status actions">
        <span class="order-bulk-label" aria-hidden="true">Quick status</span>
        <div class="order-bulk-buttons">
            <button type="submit" name="action" value="pending" class="order-bulk-button order-bulk-button--pending">
                <i class="bx bx-time-five" aria-hidden="true"></i> Pending
            </button>
            <button type="submit" name="action" value="hold" class="order-bulk-button order-bulk-button--hold">
                <i class="bx bx-pause-circle" aria-hidden="true"></i> Hold
            </button>
            <button type="submit" name="action" value="cancel" class="order-bulk-button order-bulk-button--cancel">
                <i class="bx bx-x-circle" aria-hidden="true"></i> Cancel
            </button>
        </div>
    </div>

    <div class="order-bulk-group order-bulk-group--status" role="group" aria-label="Set custom status">
        <span class="order-bulk-label" aria-hidden="true">Set status</span>
        <div class="order-bulk-status">
            <select name="bulk_status" class="form-select order-glass-select" aria-label="Status for selected orders">
                <option value="">Choose status</option>
                @foreach (\App\Support\OrderStatus::editableOptions() as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit" name="action" value="set_status" class="order-bulk-button order-bulk-button--apply">Apply</button>
        </div>
    </div>

    <div class="order-bulk-group order-bulk-group--delete">
        <button type="submit" name="action" value="delete" class="order-bulk-button order-bulk-button--delete">
            <i class="bx bx-trash" aria-hidden="true"></i> Delete
        </button>
    </div>
</div>
