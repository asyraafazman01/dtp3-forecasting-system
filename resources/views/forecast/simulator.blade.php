@extends('layouts.app')

@section('title', 'Risk Simulator')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">DTP3 Risk Simulator</h1>
        <a href="{{ route('dashboard') }}" class="btn btn-outline-light">&larr; Back to Dashboard</a>
    </div>

    <div class="card shadow-sm bg-dark text-light border-secondary mb-4">
        <div class="card-header">
            Run Simulation
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('simulator.run') }}">
                @csrf

                <div class="row g-3">
                    <div class="col-md-3">
                        <label for="year" class="form-label">Year</label>
                        <select name="year" id="year" class="form-select bg-dark text-light border-secondary">
                            @foreach($years as $year)
                                <option value="{{ $year }}"
                                    @if(isset($selectedYear) && (int)$selectedYear === (int)$year) selected @endif>
                                    {{ $year }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label for="buffer_pct" class="form-label">Buffer percentage (%)</label>
                        <input
                            type="number"
                            step="0.1"
                            name="buffer_pct"
                            id="buffer_pct"
                            class="form-control bg-dark text-light border-secondary"
                            value="{{ old('buffer_pct', $bufferPct ?? 10) }}"
                        >
                    </div>

                    <div class="col-md-3">
                        <label for="coverage" class="form-label">Scenario coverage override (%)</label>
                        <input
                            type="number"
                            step="0.1"
                            name="coverage"
                            id="coverage"
                            class="form-control bg-dark text-light border-secondary"
                            placeholder="Use model value if empty"
                            value="{{ old('coverage', $overrideCoverage ?? '') }}"
                        >
                    </div>

                    <div class="col-md-3">
                        <label for="planned_stock" class="form-label">Planned stock (optional)</label>
                        <input
                            type="number"
                            name="planned_stock"
                            id="planned_stock"
                            class="form-control bg-dark text-light border-secondary"
                            placeholder="e.g. 500000"
                            value="{{ old('planned_stock', $plannedStock ?? '') }}"
                        >
                    </div>

                    <div class="col-md-3">
                        <label for="dtp1_coverage" class="form-label">Assumed DTP1 Coverage (%)</label>
                        <input
                            type="number"
                            step="0.1"
                            min="0"
                            max="100"
                            name="dtp1_coverage"
                            id="dtp1_coverage"
                            class="form-control bg-dark text-light border-secondary"
                            value="{{ old('dtp1_coverage', $dtp1Coverage ?? 98) }}"
                        >
                    </div>

                    <div class="col-md-3">
                        <label for="vial_size" class="form-label">Vial size (doses per vial)</label>
                        <input
                            type="number"
                            min="1"
                            name="vial_size"
                            id="vial_size"
                            class="form-control bg-dark text-light border-secondary"
                            value="{{ old('vial_size', $vialSize ?? 10) }}"
                        >
                    </div>

                    <div class="col-md-3">
                        <label for="wastage_rate" class="form-label">Wastage rate (%)</label>
                        <input
                            type="number"
                            step="0.1"
                            min="0"
                            max="99"
                            name="wastage_rate"
                            id="wastage_rate"
                            class="form-control bg-dark text-light border-secondary"
                            value="{{ old('wastage_rate', $wastageRate ?? 10) }}"
                        >
                    </div>

                    <div class="col-md-3">
                        <label for="storage_capacity" class="form-label">Storage capacity (doses)</label>
                        <input
                            type="number"
                            min="1"
                            name="storage_capacity"
                            id="storage_capacity"
                            class="form-control bg-dark text-light border-secondary"
                            value="{{ old('storage_capacity', $storageCapacity ?? 600000) }}"
                        >
                    </div>
                </div>

                <div class="mt-3">
                    <button type="submit" class="btn btn-primary">Run Simulation</button>
                </div>
            </form>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            <strong>Please fix the following:</strong>
            <ul class="mb-0 mt-2">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (!empty($result))
        @php
            $coldChainBarWidth = min($result['cold_chain_load_pct'], 100);
        @endphp

        <div class="card shadow-sm border-3 border-warning mb-4">
            <div class="card-header bg-warning text-dark fw-bold">
                Final Planning Output
            </div>
            <div class="card-body bg-dark text-light">
                <div class="row g-3">
                    <div class="col-md-4">
                        <div class="p-3 rounded border border-secondary h-100">
                            <div class="fw-semibold text-white mb-1">Final Required Doses</div>
                            <div class="text-white-50 small mb-2">Adjusted stock needed after buffer and wastage</div>
                            <div class="fs-2 fw-bold">{{ number_format($result['adjusted_required_doses']) }}</div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="p-3 rounded border border-secondary h-100">
                            <div class="fw-semibold text-white mb-1">Estimated Vials Needed</div>
                            <div class="text-white-50 small mb-2">Total number of vials based on selected vial size</div>
                            <div class="fs-2 fw-bold">{{ number_format($result['vials_needed']) }}</div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="p-3 rounded border border-secondary h-100">
                            <div class="fw-semibold text-white mb-1">Cold-Chain Load</div>
                            <div class="text-white-50 small mb-2">Projected storage use against configured capacity</div>
                            <div class="fs-2 fw-bold">{{ number_format($result['cold_chain_load_pct'], 2) }}%</div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="p-3 rounded border border-secondary h-100">
                            <div class="fw-semibold text-white mb-1">Status</div>
                            <div class="text-white-50 small mb-2">Overall storage capacity condition</div>
                            <div class="fs-5 fw-bold text-{{ $result['cold_chain_status'] === 'danger' ? 'danger' : ($result['cold_chain_status'] === 'warning' ? 'warning' : 'success') }}">
                                {{ $result['cold_chain_title'] }}
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="p-3 rounded border border-secondary h-100">
                            <div class="fw-semibold text-white mb-1">Minimum Storage Capacity Needed</div>
                            <div class="text-white-50 small mb-2">Minimum capacity to avoid exceeding 100% load</div>
                            <div class="fs-3 fw-bold">{{ number_format($result['minimum_storage_capacity_needed']) }}</div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="p-3 rounded border border-secondary h-100">
                            <div class="fw-semibold text-white mb-1">Recommended Safe Capacity</div>
                            <div class="text-white-50 small mb-2">Suggested capacity for around 80% storage utilization</div>
                            <div class="fs-3 fw-bold">{{ number_format($result['recommended_safe_capacity']) }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm bg-dark text-light border-secondary mb-4">
            <div class="card-header">
                Result for year {{ $result['year'] }}
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-lg-6">
                        <p>Model coverage: <strong>{{ number_format($result['model_coverage'], 2) }}%</strong></p>
                        <p>Coverage used in simulation: <strong>{{ number_format($result['coverage_used'], 2) }}%</strong></p>
                        <p>Infant population (0–4): <strong>{{ number_format($result['infant_pop']) }}</strong></p>
                    </div>
                    <div class="col-lg-6">
                        <p>Base doses (no extra buffer): <strong>{{ number_format($result['doses_base']) }}</strong></p>
                        <p>Buffer applied: <strong>{{ number_format($result['buffer_pct'], 1) }}%</strong></p>
                        <p>Doses needed with buffer: <strong>{{ number_format($result['doses_with_buffer']) }}</strong></p>
                    </div>
                </div>

                <hr class="border-secondary">

                <p>Assumed DTP1 coverage: <strong>{{ number_format($result['dtp1_coverage'], 2) }}%</strong></p>
                <p>Estimated dropout between DTP1 and DTP3: <strong>{{ number_format($result['dropout_pct'], 2) }}%</strong></p>

                @if(!is_null($result['planned_stock']))
                    <hr class="border-secondary">
                    <p>Planned stock entered: <strong>{{ number_format($result['planned_stock']) }}</strong></p>
                @endif

                <hr class="border-secondary">

                <h5 class="mb-3">Wastage & Vial Planning</h5>
                <p>Vial size: <strong>{{ number_format($result['vial_size']) }}</strong> doses per vial</p>
                <p>Wastage rate: <strong>{{ number_format($result['wastage_rate'], 1) }}%</strong></p>
                <p>Adjusted required doses after wastage: <strong>{{ number_format($result['adjusted_required_doses']) }}</strong></p>
                <p>Estimated vials needed: <strong>{{ number_format($result['vials_needed']) }}</strong></p>
                <p>Total doses represented by those vials: <strong>{{ number_format($result['total_doses_from_vials']) }}</strong></p>
                <p>Estimated wasted doses: <strong>{{ number_format($result['estimated_wasted_doses']) }}</strong></p>

                <hr class="border-secondary">

                <h5 class="mb-3">Cold-Chain Stress Indicator</h5>
                <p>Configured storage capacity: <strong>{{ number_format($result['storage_capacity']) }}</strong> doses</p>
                <p>Projected storage load: <strong>{{ number_format($result['cold_chain_load_pct'], 2) }}%</strong></p>
                <p>Minimum storage capacity needed: <strong>{{ number_format($result['minimum_storage_capacity_needed']) }}</strong> doses</p>
                <p>Recommended safe capacity: <strong>{{ number_format($result['recommended_safe_capacity']) }}</strong> doses</p>

                <div class="progress mb-3 sim-progress">
                    <div
                        class="progress-bar bg-{{ $result['cold_chain_status'] }}"
                        role="progressbar"
                        data-width="{{ $coldChainBarWidth }}"
                        aria-valuenow="{{ $result['cold_chain_load_pct'] }}"
                        aria-valuemin="0"
                        aria-valuemax="100"
                    >
                        {{ number_format($result['cold_chain_load_pct'], 2) }}%
                    </div>
                </div>

                <div class="alert alert-{{ $result['cold_chain_status'] }} mb-0">
                    <strong>{{ $result['cold_chain_title'] }}:</strong>
                    {{ $result['cold_chain_message'] }}
                </div>
            </div>
        </div>

        <div class="alert alert-{{ $result['risk_level'] }} mb-4">
            <strong>{{ $result['risk_title'] }}:</strong>
            {{ $result['risk_message'] }}
        </div>

        @if(!is_null($result['stock_status']))
            <div class="alert alert-{{ $result['stock_status'] }} mb-4">
                <strong>Stock adequacy:</strong>
                {{ $result['stock_message'] }}
                @if(!is_null($result['stock_gap']))
                    <br>
                    @if($result['stock_status'] === 'danger')
                        Shortfall: <strong>{{ number_format($result['stock_gap']) }}</strong> doses.
                    @else
                        Surplus: <strong>{{ number_format($result['stock_gap']) }}</strong> doses.
                    @endif
                @endif
            </div>
        @endif
    @endif

    @if(isset($logs) && $logs->count())
        <div class="card shadow-sm bg-dark text-light border-secondary">
            <div class="card-header">
                Recent Simulation Runs
            </div>
            <div class="card-body table-responsive">
                <table class="table table-dark table-striped table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Time</th>
                            <th>Year</th>
                            <th>Model cov (%)</th>
                            <th>Used cov (%)</th>
                            <th>Buffer (%)</th>
                            <th>Infant pop</th>
                            <th>Doses base</th>
                            <th>Doses w/ buffer</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($logs as $log)
                            <tr>
                                <td>{{ $log->created_at ? $log->created_at->format('Y-m-d H:i') : '-' }}</td>
                                <td>{{ $log->year }}</td>
                                <td>{{ number_format($log->model_coverage, 2) }}</td>
                                <td>{{ number_format($log->coverage_used, 2) }}</td>
                                <td>{{ number_format($log->buffer_pct, 1) }}</td>
                                <td>{{ number_format($log->infant_pop) }}</td>
                                <td>{{ number_format($log->doses_base) }}</td>
                                <td>{{ number_format($log->doses_with_buffer) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.progress-bar[data-width]').forEach(function (bar) {
        const width = parseFloat(bar.dataset.width || '0');
        bar.style.width = Math.min(width, 100) + '%';
    });
});
</script>
@endpush

@push('styles')
<style>
.sim-progress {
    height: 22px;
}
</style>
@endpush