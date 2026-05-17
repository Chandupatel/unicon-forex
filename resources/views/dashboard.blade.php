@extends('layouts.app')

@section('title', 'Dashboard')
@section('page-title', 'Dashboards')

@section('content')
<!-- ===== DASHBOARD CARDS ROW ===== -->
<div class="row g-4">

    <!-- Total Customers -->
    <div class="col-xl-4 col-md-6">
        <div class="card border-top-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted fw-semibold mb-1">Total Customers</p>
                        <h3 class="mb-0">12,450</h3>
                    </div>
                    <div class="avatar-sm">
                        <div class="avatar-title bg-primary-subtle text-primary fs-24 rounded">
                            <i class="bi bi-people"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Total Registered Customers -->
    <div class="col-xl-4 col-md-6">
        <div class="card border-top-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted fw-semibold mb-1">Registered Customers</p>
                        <h3 class="mb-0">9,830</h3>
                    </div>
                    <div class="avatar-sm">
                        <div class="avatar-title bg-success-subtle text-success fs-24 rounded">
                            <i class="bi bi-person-check"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Total Membership Customers -->
    <div class="col-xl-4 col-md-6">
        <div class="card border-top-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted fw-semibold mb-1">Membership Customers</p>
                        <h3 class="mb-0">3,210</h3>
                    </div>
                    <div class="avatar-sm">
                        <div class="avatar-title bg-warning-subtle text-warning fs-24 rounded">
                            <i class="bi bi-award"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Today's Bookings -->
    <div class="col-xl-4 col-md-6 mt-2">
        <div class="card border-top-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted fw-semibold mb-1">Today's Bookings</p>
                        <h3 class="mb-0">48</h3>
                    </div>
                    <div class="avatar-sm">
                        <div class="avatar-title bg-info-subtle text-info fs-24 rounded">
                            <i class="bi bi-calendar-check"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Total Appointments -->
    <div class="col-xl-4 col-md-6 mt-2">
        <div class="card border-top-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted fw-semibold mb-1">Total Appointments</p>
                        <h3 class="mb-0">18,920</h3>
                    </div>
                    <div class="avatar-sm">
                        <div class="avatar-title bg-danger-subtle text-danger fs-24 rounded">
                            <i class="bi bi-clipboard-check"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- New Customers (Today / Week) -->
    <div class="col-xl-4 col-md-6 mt-2">
        <div class="card border-top-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted fw-semibold mb-1">New Customers</p>
                        <h4 class="mb-0">Today: 22</h4>
                    </div>
                    <div class="avatar-sm">
                        <div class="avatar-title bg-secondary-subtle text-secondary fs-24 rounded">
                            <i class="bi bi-person-plus"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>
<!-- ===== END DASHBOARD CARDS ===== -->

<!-- ===== TABLE ===== -->
<div class="card mb-4 mt-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Today's Bookings</h5>
        <div class="d-flex gap-2">
            <input type="text" id="searchBooking" class="form-control form-control-sm"
                placeholder="Search..." onkeyup="tableSearch('searchBooking','bookingTable')">
            <a href="#" class="btn btn-sm btn-primary w-100">View All</a>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table align-middle mb-0" id="bookingTable">
            <thead class="table-light">
                <tr>
                    <th>Customer</th>
                    <th>Service</th>
                    <th>Time</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Rahul Sharma</td>
                    <td>Consultation</td>
                    <td>10:30 AM</td>
                    <td><span class="badge bg-success">Confirmed</span></td>
                </tr>
                <tr>
                    <td>Anita Verma</td>
                    <td>Checkup</td>
                    <td>01:00 PM</td>
                    <td><span class="badge bg-warning">Pending</span></td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
<!-- ===== END TABLE ===== -->

<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">New Joined Customers</h5>
        <div class="d-flex gap-2">
            <input type="text" id="searchCustomer" class="form-control form-control-sm"
                placeholder="Search..." onkeyup="tableSearch('searchCustomer','customerTable')">
            <select class="form-select form-select-sm">
                <option>Today</option>
                <option>This Week</option>
            </select>
            <a href="#" class="btn btn-sm btn-primary w-100">View All</a>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table mb-0" id="customerTable">
            <thead class="table-light">
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Joined Date</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Pooja Mehta</td>
                    <td>pooja@email.com</td>
                    <td>Today</td>
                </tr>
                <tr>
                    <td>Arjun Patel</td>
                    <td>arjun@email.com</td>
                    <td>Today</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Recent Membership Customers</h5>
        <div class="d-flex gap-2">
            <input type="text" id="searchMember" class="form-control form-control-sm"
                placeholder="Search..." onkeyup="tableSearch('searchMember','memberTable')">
            <select class="form-select form-select-sm">
                <option>Plan</option>
                <option>Gold</option>
                <option>Silver</option>
            </select>
            <a href="#" class="btn btn-sm btn-primary w-100">View All</a>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table mb-0" id="memberTable">
            <thead class="table-light">
                <tr>
                    <th>Customer</th>
                    <th>Plan</th>
                    <th>Start Date</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Kunal Singh</td>
                    <td>Gold</td>
                    <td>Today</td>
                </tr>
                <tr>
                    <td>Neha Jain</td>
                    <td>Silver</td>
                    <td>Yesterday</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Upcoming Bookings</h5>
        <div class="d-flex gap-2">
            <input type="text" id="searchUpcoming" class="form-control form-control-sm"
                placeholder="Search..." onkeyup="tableSearch('searchUpcoming','upcomingTable')">
            <select class="form-select form-select-sm">
                <option>Date</option>
                <option>Tomorrow</option>
                <option>This Week</option>
            </select>
            <a href="#" class="btn btn-sm btn-primary w-100">View All</a>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table mb-0" id="upcomingTable">
            <thead class="table-light">
                <tr>
                    <th>Customer</th>
                    <th>Service</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Sachin Rao</td>
                    <td>Follow-up</td>
                    <td>Tomorrow</td>
                </tr>
                <tr>
                    <td>Ritika Shah</td>
                    <td>Consultation</td>
                    <td>Next Week</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
function tableSearch(inputId, tableId) {
    let input = document.getElementById(inputId);
    let filter = input.value.toLowerCase();
    let rows = document.querySelectorAll(`#${tableId} tbody tr`);

    rows.forEach(row => {
        row.style.display = row.innerText.toLowerCase().includes(filter) ? "" : "none";
    });
}
</script>
@endpush
