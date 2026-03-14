@extends('layouts.app')

@section('title', 'Admin Dashboard')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Admin Dashboard</h1>
        <a href="{{ route('admin.users') }}" class="btn btn-outline-light">Manage Users</a>
    </div>

    {{-- Alerts --}}
    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger">
            {{ session('error') }}
        </div>
    @endif

    {{-- Quick stats --}}
    <div class="row mb-4">
        <div class="col-md-4 mb-3">
            <div class="card shadow-sm h-100 bg-dark text-light border-secondary">
                <div class="card-body">
                    <h6 class="text-muted mb-1">Total Users</h6>
                    <h3 class="mb-0">{{ $userCount }}</h3>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-3">
            <div class="card shadow-sm h-100 bg-dark text-light border-secondary">
                <div class="card-body">
                    <h6 class="text-muted mb-1">Admins</h6>
                    <h3 class="mb-0">{{ $adminCount }}</h3>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-3">
            <div class="card shadow-sm h-100 bg-dark text-light border-secondary">
                <div class="card-body">
                    <h6 class="text-muted mb-1">Standard Users</h6>
                    <h3 class="mb-0">{{ $normalCount }}</h3>
                </div>
            </div>
        </div>
    </div>

    {{-- Forecast file actions --}}
    <div class="card shadow-sm bg-dark text-light border-secondary mb-4">
        <div class="card-header">
            Forecast Data Management
        </div>
        <div class="card-body">
            <div class="row g-4 align-items-end">
                <div class="col-lg-5">
                    <label class="form-label">Export Forecast Data</label>
                    <div>
                        <a href="{{ route('forecast.export') }}" class="btn btn-success">
                            Export Forecast CSV
                        </a>
                    </div>
                    <small class="text-muted">Download all rows from forecast_results.</small>
                </div>

                <div class="col-lg-7">
                    <form action="{{ route('forecast.import') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <label for="forecast_csv" class="form-label">Import / Update Forecast CSV</label>
                        <div class="input-group">
                            <input
                                type="file"
                                name="forecast_csv"
                                id="forecast_csv"
                                class="form-control @error('forecast_csv') is-invalid @enderror"
                                accept=".csv"
                                required
                            >
                            <button type="submit" class="btn btn-primary">Upload CSV</button>
                        </div>
                        @error('forecast_csv')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                        <small class="text-muted">
                            Required columns: year, cov_pred, infant_pop_pred, doses_base, doses_buffer_10
                        </small>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Recent simulations --}}
    <div class="card shadow-sm bg-dark text-light border-secondary">
        <div class="card-header">Recent Simulation Runs</div>
        <div class="card-body table-responsive">
            <table class="table table-dark table-striped table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Year</th>
                        <th>Model Coverage</th>
                        <th>Coverage Used</th>
                        <th>Buffer %</th>
                        <th>Infant Pop</th>
                        <th>Base Doses</th>
                        <th>Doses w/ Buffer</th>
                        <th>Run Time</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentSimulations as $log)
                        <tr>
                            <td>{{ $log->year }}</td>
                            <td>{{ number_format($log->model_coverage, 2) }}%</td>
                            <td>{{ number_format($log->coverage_used, 2) }}%</td>
                            <td>{{ number_format($log->buffer_pct, 2) }}%</td>
                            <td>{{ number_format($log->infant_pop) }}</td>
                            <td>{{ number_format($log->doses_base) }}</td>
                            <td>{{ number_format($log->doses_with_buffer) }}</td>
                            <td>{{ $log->created_at ? $log->created_at->format('d M Y, h:i A') : '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted">No recent simulations found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection