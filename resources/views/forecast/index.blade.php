@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="container py-4">
    <h1 class="h3 mb-4">DTP3 Forecastify Dashboard</h1>

    {{-- Summary cards --}}
    <div class="row mb-4">
        <div class="col-md mb-3">
            <div class="card shadow-sm h-100 bg-dark text-light border-secondary">
                <div class="card-body">
                    <h6 class="text-white-50">Latest Model Year</h6>
                    <h3 class="mb-0">{{ $latest->year ?? '-' }}</h3>
                </div>
            </div>
        </div>

        <div class="col-md mb-3">
            <div class="card shadow-sm h-100 bg-dark text-light border-secondary">
                <div class="card-body">
                    <h6 class="text-white-50">Forecast Coverage</h6>
                    <h3 class="mb-0">{{ isset($latest) ? number_format($latest->cov_pred, 2) . '%' : '-' }}</h3>
                </div>
            </div>
        </div>

        <div class="col-md mb-3">
            <div class="card shadow-sm h-100 bg-dark text-light border-secondary">
                <div class="card-body">
                    <h6 class="text-white-50">Doses w/ 10% Buffer</h6>
                    <h3 class="mb-0">{{ isset($latest) ? number_format($latest->doses_buffer_10) : '-' }}</h3>
                </div>
            </div>
        </div>

        <div class="col-md mb-3">
            <div class="card shadow-sm h-100 bg-dark text-light border-secondary">
                <div class="card-body">
                    <h6 class="text-white-50">Estimated Missed Infants</h6>
                    <h3 class="mb-0">{{ number_format($latestMissed ?? 0) }}</h3>
                </div>
            </div>
        </div>

        <div class="col-md mb-3">
            <div class="card shadow-sm h-100 bg-dark text-light border-warning">
                <div class="card-body">
                    <h6 class="text-white-50">Dropout Risk</h6>
                    <div class="small mb-1">Assumed DTP1: {{ number_format($assumedDtp1 ?? 98, 2) }}%</div>
                    <h3 class="mb-0">{{ number_format($latestDropoutPct ?? 0, 2) }}%</h3>
                </div>
            </div>
        </div>
    </div>

    {{-- Dropout / completion risk input --}}
    <div class="card shadow-sm bg-dark text-light border-secondary mb-4">
        <div class="card-header">Dropout & Completion Risk</div>
        <div class="card-body">
            <form method="GET" action="{{ route('dashboard') }}" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label for="dtp1_cov" class="form-label">Assumed DTP1 Coverage (%)</label>
                    <input
                        type="number"
                        step="0.1"
                        min="0"
                        max="100"
                        name="dtp1_cov"
                        id="dtp1_cov"
                        class="form-control bg-dark text-light border-secondary"
                        value="{{ $assumedDtp1 ?? 98 }}"
                    >
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-warning">Update Dropout Estimate</button>
                </div>
            </form>

            <div class="mt-3">
                <p class="mb-1">
                    Latest DTP3 coverage:
                    <strong>{{ isset($latest) ? number_format($latest->cov_pred, 2) : '0.00' }}%</strong>
                </p>
                <p class="mb-0">
                    Estimated dropout between first and third dose:
                    <strong>{{ number_format($latestDropoutPct ?? 0, 2) }}%</strong>
                </p>
            </div>
        </div>
    </div>

    {{-- Early warning alerts --}}
    @if(($lowCoverageAlerts ?? collect())->count() || ($declineAlerts ?? collect())->count())
        <div class="card shadow-sm bg-dark text-light border-warning mb-4">
            <div class="card-header text-warning">
                Early Warning Alerts
            </div>
            <div class="card-body">
                <div class="row">
                    {{-- Low coverage years --}}
                    <div class="col-lg-6 mb-3">
                        <h6 class="text-danger">Years with Coverage Below 90%</h6>

                        @if(($lowCoverageAlerts ?? collect())->count())
                            <ul class="mb-0">
                                @foreach($lowCoverageAlerts as $alert)
                                    <li>
                                        <strong>{{ $alert['year'] }}</strong>
                                        — forecast coverage:
                                        <strong>{{ number_format($alert['coverage'], 2) }}%</strong>
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <p class="text-muted mb-0">No years fall below 90% coverage.</p>
                        @endif
                    </div>

                    {{-- Decline alerts --}}
                    <div class="col-lg-6 mb-3">
                        <h6 class="text-warning">Years with Decline Greater Than 2%</h6>

                        @if(($declineAlerts ?? collect())->count())
                            <ul class="mb-0">
                                @foreach($declineAlerts as $alert)
                                    <li>
                                        <strong>{{ $alert['year'] }}</strong>
                                        — dropped by
                                        <strong>{{ number_format($alert['drop'], 2) }}%</strong>
                                        from {{ $alert['previous_year'] }}
                                        ({{ number_format($alert['previous_coverage'], 2) }}%
                                        → {{ number_format($alert['current_coverage'], 2) }}%)
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <p class="text-muted mb-0">No yearly decline greater than 2% detected.</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Charts Row 1 --}}
    <div class="row mb-4">
        <div class="col-lg-6 mb-3">
            <div class="card shadow-sm bg-dark text-light border-secondary h-100">
                <div class="card-header">Coverage Forecast (%)</div>
                <div class="card-body">
                    <div style="position: relative; height: 320px;">
                        <canvas id="coverageChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6 mb-3">
            <div class="card shadow-sm bg-dark text-light border-secondary h-100">
                <div class="card-header">Doses Needed (10% Buffer)</div>
                <div class="card-body">
                    <div style="position: relative; height: 320px;">
                        <canvas id="dosesChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Charts Row 2 --}}
    <div class="row mb-4">
        <div class="col-lg-6 mb-3">
            <div class="card shadow-sm bg-dark text-light border-secondary h-100">
                <div class="card-header">Coverage vs 95% Target</div>
                <div class="card-body">
                    <div style="position: relative; height: 320px;">
                        <canvas id="coverageTargetChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6 mb-3">
            <div class="card shadow-sm bg-dark text-light border-secondary h-100">
                <div class="card-header">Coverage Gap to 95% Target</div>
                <div class="card-body">
                    <div style="position: relative; height: 320px;">
                        <canvas id="gapChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Charts Row 3 --}}
    <div class="row mb-4">
        <div class="col-lg-8 mb-3">
            <div class="card shadow-sm bg-dark text-light border-secondary h-100">
                <div class="card-header">Estimated Under-Immunised Infants</div>
                <div class="card-body">
                    <div style="position: relative; height: 320px;">
                        <canvas id="missedInfantsChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4 mb-3">
            <div class="card shadow-sm bg-dark text-light border-secondary h-100">
                <div class="card-header">Latest Year Covered vs Missed</div>
                <div class="card-body">
                    <div style="position: relative; height: 280px;">
                        <canvas id="latestDonutChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Data table --}}
    <div class="card shadow-sm bg-dark text-light border-secondary">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Forecast Results Table</span>
            <a href="{{ route('forecast.export') }}" class="btn btn-sm btn-outline-light">Export CSV</a>
        </div>
        <div class="card-body table-responsive">
            <table class="table table-dark table-striped table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Year</th>
                        <th>Coverage (%)</th>
                        <th>Infant Pop</th>
                        <th>Base Doses</th>
                        <th>Doses w/ 10% Buffer</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($forecasts as $row)
                        <tr>
                            <td>{{ $row->year }}</td>
                            <td>{{ number_format($row->cov_pred, 2) }}</td>
                            <td>{{ number_format($row->infant_pop_pred) }}</td>
                            <td>{{ number_format($row->doses_base) }}</td>
                            <td>{{ number_format($row->doses_buffer_10) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted">No forecast data found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const years = @json($chartYears);
    const coverage = @json($chartCoverage);
    const doses10 = @json($chartDoses10);
    const target95 = @json($chartTarget95);
    const coverageGap = @json($chartCoverageGap);
    const missedInfants = @json($chartMissedInfants);
    const latestCovered = @json($latestCovered);
    const latestMissed = @json($latestMissed);

    const commonOptions = {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                labels: { color: '#e5e7eb' }
            }
        },
        scales: {
            x: {
                ticks: { color: '#e5e7eb' },
                grid: { color: 'rgba(255,255,255,0.08)' }
            },
            y: {
                ticks: { color: '#e5e7eb' },
                grid: { color: 'rgba(255,255,255,0.08)' }
            }
        }
    };

    new Chart(document.getElementById('coverageChart'), {
        type: 'line',
        data: {
            labels: years,
            datasets: [{
                label: 'Coverage (%)',
                data: coverage,
                borderColor: '#4dabf7',
                backgroundColor: 'rgba(77, 171, 247, 0.15)',
                tension: 0.3,
                fill: true
            }]
        },
        options: commonOptions
    });

    new Chart(document.getElementById('dosesChart'), {
        type: 'line',
        data: {
            labels: years,
            datasets: [{
                label: 'Doses (10% Buffer)',
                data: doses10,
                borderColor: '#51cf66',
                backgroundColor: 'rgba(81, 207, 102, 0.15)',
                tension: 0.3,
                fill: true
            }]
        },
        options: commonOptions
    });

    new Chart(document.getElementById('coverageTargetChart'), {
        type: 'line',
        data: {
            labels: years,
            datasets: [
                {
                    label: 'Forecast Coverage (%)',
                    data: coverage,
                    borderColor: '#74c0fc',
                    backgroundColor: 'rgba(116, 192, 252, 0.15)',
                    tension: 0.3,
                    fill: false
                },
                {
                    label: 'Target 95%',
                    data: target95,
                    borderColor: '#ff6b6b',
                    borderDash: [6, 6],
                    pointRadius: 0,
                    tension: 0,
                    fill: false
                }
            ]
        },
        options: commonOptions
    });

    new Chart(document.getElementById('gapChart'), {
        type: 'bar',
        data: {
            labels: years,
            datasets: [{
                label: 'Coverage Gap (%)',
                data: coverageGap,
                backgroundColor: '#ffd43b'
            }]
        },
        options: commonOptions
    });

    new Chart(document.getElementById('missedInfantsChart'), {
        type: 'bar',
        data: {
            labels: years,
            datasets: [{
                label: 'Estimated Missed Infants',
                data: missedInfants,
                backgroundColor: '#ff922b'
            }]
        },
        options: commonOptions
    });

    new Chart(document.getElementById('latestDonutChart'), {
        type: 'doughnut',
        data: {
            labels: ['Covered', 'Missed'],
            datasets: [{
                data: [latestCovered, latestMissed],
                backgroundColor: ['#40c057', '#fa5252']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    labels: { color: '#e5e7eb' }
                }
            }
        }
    });
});
</script>
@endpush