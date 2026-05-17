@extends('layouts.app')

@section('title', 'Manage Coupons')
@section('page-title', 'Manage Coupons')

@section('content')
<div class="container-fluid py-4">

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4>Coupon Management</h4>
        <button class="btn btn-primary" onclick="openAddCoupon()">
            <i class="bi bi-plus-circle"></i> Add Coupon
        </button>
    </div>

    <!-- Coupon List Table -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0">Coupons List</h5>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Code</th>
                        <th>Discount</th>
                        <th>Validity</th>
                        <th>Usage</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($coupons as $coupon)
                        <tr>
                            <td>{{ $coupon->code }}</td>
                            <td>
                                @if($coupon->discount_type === 'percentage')
                                    {{ $coupon->discount_value }}%
                                @else
                                    ${{ $coupon->discount_value }}
                                @endif
                            </td>
                            <td>{{ $coupon->start_date->format('Y-m-d') }} → {{ $coupon->end_date->format('Y-m-d') }}</td>
                            <td>{{ $coupon->used }}/{{ $coupon->total_limit }}</td>
                            <td>
                                @php
                                    $statusClass = $coupon->status === 'active' ? 'bg-success' : 'bg-warning';
                                    if($coupon->end_date < now()) {
                                        $statusClass = 'bg-danger';
                                        $statusText = 'Expired';
                                    } else {
                                        $statusText = ucfirst($coupon->status);
                                    }
                                @endphp
                                <span class="badge {{ $statusClass }}">{{ $statusText }}</span>
                            </td>
                            <td>
                                <button class="btn btn-sm btn-outline-primary" onclick="editCoupon({{ $coupon->id }}, {{ json_encode($coupon) }})">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-secondary" onclick="toggleStatus({{ $coupon->id }}, '{{ $coupon->status }}')">
                                    <i class="bi bi-power"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-danger" onclick="deleteCoupon({{ $coupon->id }})">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Most Used Coupons -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Most Used Coupons</h5>
        </div>

        <div class="table-responsive">
            <table class="table table-striped mb-0">
                <thead>
                    <tr>
                        <th>Coupon Code</th>
                        <th>Used Count</th>
                        <th>Total Discount Given</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($mostUsed as $coupon)
                        <tr>
                            <td>{{ $coupon->code }}</td>
                            <td>{{ $coupon->used }}</td>
                            <td>${{ number_format($coupon->total_discount, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Pagination -->
    <div class="mt-4">
        {{ $coupons->links() }}
    </div>

</div>

<!-- Coupon Form Modal -->
<div class="modal fade" id="couponModal">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <form id="couponForm" method="POST">
                @csrf
                <input type="hidden" name="_method" id="formMethod" value="POST">

                <div class="modal-header">
                    <h5 id="couponModalTitle">Add Coupon</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Coupon Code</label>
                            <input class="form-control" name="code" id="couponCode" placeholder="SPA20" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Coupon Title</label>
                            <input class="form-control" name="title" id="couponTitle" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Discount Type</label>
                            <select class="form-select" name="discount_type" id="discountType" required>
                                <option value="percentage">Percentage (%)</option>
                                <option value="flat">Flat ($)</option>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Discount Value</label>
                            <input type="number" class="form-control" name="discount_value" id="discountValue" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Max Discount</label>
                            <input type="number" class="form-control" name="max_discount" id="maxDiscount" step="0.01" min="0">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Minimum Booking Amount</label>
                            <input type="number" class="form-control" name="min_amount" id="minAmount" step="0.01" min="0">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Total Usage Limit</label>
                            <input type="number" class="form-control" name="total_limit" id="totalLimit" required min="1">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Per User Limit</label>
                            <input type="number" class="form-control" name="per_user_limit" id="perUserLimit" min="1">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status" id="status" required>
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Start Date</label>
                            <input type="date" class="form-control" name="start_date" id="startDate" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">End Date</label>
                            <input type="date" class="form-control" name="end_date" id="endDate" required>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Coupon</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Toggle Status Form -->
<form id="toggleForm" method="POST" style="display: none;">
    @csrf
</form>

<!-- Delete Form -->
<form id="deleteForm" method="POST" style="display: none;">
    @csrf
    @method('DELETE')
</form>
@endsection

@push('scripts')
<script>
// Reopen modal if there are validation errors
@if ($errors->any())
    document.addEventListener('DOMContentLoaded', function() {
        var myModal = new bootstrap.Modal(document.getElementById('couponModal'));
        myModal.show();
    });
@endif

// Handle form submission to convert empty numeric fields to null
document.getElementById('couponForm').addEventListener('submit', function(e) {
    // Convert empty numeric fields to empty (will be handled by server)
    const numericFields = ['maxDiscount', 'minAmount', 'perUserLimit'];
    numericFields.forEach(fieldId => {
        const field = document.getElementById(fieldId);
        if (field && field.value.trim() === '') {
            field.removeAttribute('name'); // Remove from form submission
        }
    });
});

function openAddCoupon() {
    document.getElementById("couponModalTitle").innerText = "Add Coupon";
    document.getElementById("couponForm").action = "{{ route('coupons.store') }}";
    document.getElementById("formMethod").value = "POST";
    document.getElementById("couponForm").reset();
    
    var myModal = new bootstrap.Modal(document.getElementById('couponModal'));
    myModal.show();
}

function editCoupon(id, coupon) {
    document.getElementById("couponModalTitle").innerText = "Edit Coupon";
    document.getElementById("couponForm").action = "/coupons/" + id;
    document.getElementById("formMethod").value = "PUT";
    
    document.getElementById("couponCode").value = coupon.code;
    document.getElementById("couponTitle").value = coupon.title;
    document.getElementById("discountType").value = coupon.discount_type;
    document.getElementById("discountValue").value = coupon.discount_value;
    document.getElementById("maxDiscount").value = coupon.max_discount || '';
    document.getElementById("minAmount").value = coupon.min_amount || '';
    document.getElementById("totalLimit").value = coupon.total_limit;
    document.getElementById("perUserLimit").value = coupon.per_user_limit || '';
    document.getElementById("startDate").value = coupon.start_date;
    document.getElementById("endDate").value = coupon.end_date;
    document.getElementById("status").value = coupon.status;
    
    var myModal = new bootstrap.Modal(document.getElementById('couponModal'));
    myModal.show();
}

function toggleStatus(id, currentStatus) {
    if (confirm("Are you sure you want to toggle the status?")) {
        const form = document.getElementById('toggleForm');
        form.action = "/coupons/" + id + "/toggle-status";
        form.submit();
    }
}

function deleteCoupon(id) {
    if (confirm("Are you sure you want to delete this coupon?")) {
        const form = document.getElementById('deleteForm');
        form.action = "/coupons/" + id;
        form.submit();
    }
}
</script>
@endpush
