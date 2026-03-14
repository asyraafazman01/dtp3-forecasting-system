<?php

namespace App\Http\Controllers;

use App\Models\ForecastResult;
use App\Models\SimulationLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ForecastController extends Controller
{
    public function index(Request $request)
    {
        $forecasts = ForecastResult::orderBy('year')->get();
        $latest = $forecasts->last();

        $chartYears = $forecasts->pluck('year')->toArray();
        $chartCoverage = $forecasts->pluck('cov_pred')->map(fn($v) => round($v, 2))->toArray();
        $chartDoses10 = $forecasts->pluck('doses_buffer_10')->toArray();

        $chartTarget95 = array_fill(0, count($chartYears), 95);

        $chartCoverageGap = $forecasts->map(function ($row) {
            return round(max(0, 95 - $row->cov_pred), 2);
        })->toArray();

        $chartMissedInfants = $forecasts->map(function ($row) {
            return (int) round($row->infant_pop_pred * (1 - ($row->cov_pred / 100)));
        })->toArray();

        $chartTargetMissedInfants = $forecasts->map(function ($row) {
            $gap = max(0, 95 - $row->cov_pred) / 100;
            return (int) round($row->infant_pop_pred * $gap);
        })->toArray();

        $latestCovered = $latest ? (int) round($latest->infant_pop_pred * ($latest->cov_pred / 100)) : 0;
        $latestMissed = $latest ? (int) round($latest->infant_pop_pred - $latestCovered) : 0;

        $lowCoverageAlerts = $forecasts
            ->filter(fn($row) => $row->cov_pred < 90)
            ->map(function ($row) {
                return [
                    'year' => $row->year,
                    'coverage' => round($row->cov_pred, 2),
                ];
            })
            ->values();

        $declineAlerts = collect();

        for ($i = 1; $i < $forecasts->count(); $i++) {
            $prev = $forecasts[$i - 1];
            $curr = $forecasts[$i];

            $drop = $prev->cov_pred - $curr->cov_pred;

            if ($drop > 2) {
                $declineAlerts->push([
                    'year' => $curr->year,
                    'previous_year' => $prev->year,
                    'previous_coverage' => round($prev->cov_pred, 2),
                    'current_coverage' => round($curr->cov_pred, 2),
                    'drop' => round($drop, 2),
                ]);
            }
        }

        $assumedDtp1 = (float) $request->query('dtp1_cov', 98);
        $assumedDtp1 = max(0, min(100, $assumedDtp1));

        $latestDtp3 = $latest ? (float) $latest->cov_pred : 0;
        $latestDropoutPct = round(max(0, $assumedDtp1 - $latestDtp3), 2);

        return view('forecast.index', compact(
            'forecasts',
            'latest',
            'chartYears',
            'chartCoverage',
            'chartDoses10',
            'chartTarget95',
            'chartCoverageGap',
            'chartMissedInfants',
            'chartTargetMissedInfants',
            'latestCovered',
            'latestMissed',
            'lowCoverageAlerts',
            'declineAlerts',
            'assumedDtp1',
            'latestDropoutPct'
        ));
    }

    public function simulator()
    {
        $years = ForecastResult::orderBy('year')->pluck('year');
        $logs = SimulationLog::orderBy('created_at', 'desc')->take(10)->get();

        return view('forecast.simulator', [
            'years' => $years,
            'result' => null,
            'logs' => $logs,
            'selectedYear' => $years->last(),
            'bufferPct' => 10,
            'overrideCoverage' => null,
            'plannedStock' => null,
            'dtp1Coverage' => 98,
            'vialSize' => 10,
            'wastageRate' => 10,
            'storageCapacity' => 600000,
        ]);
    }

public function runSimulator(Request $request)
{
    $validated = $request->validate([
        'year' => 'required|integer',
        'buffer_pct' => 'required|numeric|min:0|max:100',
        'coverage' => 'nullable|numeric|min:0|max:100',
        'planned_stock' => 'nullable|integer|min:0',
        'dtp1_coverage' => 'nullable|numeric|min:0|max:100',
        'vial_size' => 'nullable|integer|min:1|max:100',
        'wastage_rate' => 'nullable|numeric|min:0|max:99',
        'storage_capacity' => 'nullable|integer|min:1',
    ]);

    $year = $validated['year'];
    $bufferPct = $validated['buffer_pct'];
    $overrideCoverage = $validated['coverage'] ?? null;
    $plannedStock = $validated['planned_stock'] ?? null;
    $dtp1Coverage = $validated['dtp1_coverage'] ?? 98;
    $vialSize = $validated['vial_size'] ?? 10;
    $wastageRate = $validated['wastage_rate'] ?? 10;
    $storageCapacity = $validated['storage_capacity'] ?? 600000;

    $row = ForecastResult::where('year', $year)->firstOrFail();

    $coverageUsed = $overrideCoverage !== null ? $overrideCoverage : $row->cov_pred;
    $dosesBase = (int) round(($coverageUsed / 100) * $row->infant_pop_pred);
    $dosesWithBuffer = (int) round($dosesBase * (1 + ($bufferPct / 100)));

    $riskLevel = 'success';
    $riskTitle = 'Target met';
    $riskMessage = 'Planned doses support strong coverage performance.';

    if ($coverageUsed < 90) {
        $riskLevel = 'danger';
        $riskTitle = 'High risk';
        $riskMessage = 'Coverage is below 90%. Potential immunity gap risk.';
    } elseif ($coverageUsed < 95) {
        $riskLevel = 'warning';
        $riskTitle = 'Below target';
        $riskMessage = 'Coverage is below the 95% target. Consider increasing buffer or follow-up action.';
    }

    $stockStatus = null;
    $stockMessage = null;
    $stockGap = null;

    if ($plannedStock !== null) {
        if ($plannedStock < $dosesWithBuffer) {
            $stockStatus = 'danger';
            $stockGap = $dosesWithBuffer - $plannedStock;
            $stockMessage = 'Planned stock is lower than required doses with buffer.';
        } else {
            $stockStatus = 'success';
            $stockGap = $plannedStock - $dosesWithBuffer;
            $stockMessage = 'Planned stock is sufficient for the simulated requirement.';
        }
    }

    $dtp1Coverage = max(0, min(100, (float) $dtp1Coverage));
    $dropoutPct = round(max(0, $dtp1Coverage - $coverageUsed), 2);

    $vialSize = max(1, (int) $vialSize);
    $wastageRate = max(0, min(99, (float) $wastageRate));

    $adjustedRequiredDoses = (int) ceil($dosesWithBuffer / (1 - ($wastageRate / 100)));
    $vialsNeeded = (int) ceil($adjustedRequiredDoses / $vialSize);
    $totalDosesFromVials = (int) ($vialsNeeded * $vialSize);
    $estimatedWastedDoses = (int) max(0, $totalDosesFromVials - $dosesWithBuffer);

    $storageCapacity = max(1, (int) $storageCapacity);
    $coldChainLoadPct = round(($adjustedRequiredDoses / $storageCapacity) * 100, 2);

    $coldChainStatus = 'success';
    $coldChainTitle = 'Cold-chain load is comfortable';
    $coldChainMessage = 'Projected stock is within configured storage capacity.';

    if ($coldChainLoadPct > 100) {
        $coldChainStatus = 'danger';
        $coldChainTitle = 'Cold-chain capacity exceeded';
        $coldChainMessage = 'Projected adjusted stock requirement exceeds configured storage capacity.';
    } elseif ($coldChainLoadPct >= 80) {
        $coldChainStatus = 'warning';
        $coldChainTitle = 'Cold-chain nearing capacity';
        $coldChainMessage = 'Projected adjusted stock requirement is approaching configured storage capacity.';
    }

    $minimumStorageCapacityNeeded = $adjustedRequiredDoses;
    $recommendedSafeCapacity = (int) ceil($adjustedRequiredDoses / 0.8);

    $result = [
        'year' => $year,
        'model_coverage' => $row->cov_pred,
        'coverage_used' => $coverageUsed,
        'infant_pop' => $row->infant_pop_pred,
        'buffer_pct' => $bufferPct,
        'doses_base' => $dosesBase,
        'doses_with_buffer' => $dosesWithBuffer,
        'planned_stock' => $plannedStock,
        'risk_level' => $riskLevel,
        'risk_title' => $riskTitle,
        'risk_message' => $riskMessage,
        'stock_status' => $stockStatus,
        'stock_message' => $stockMessage,
        'stock_gap' => $stockGap,
        'dtp1_coverage' => $dtp1Coverage,
        'dropout_pct' => $dropoutPct,
        'vial_size' => $vialSize,
        'wastage_rate' => $wastageRate,
        'adjusted_required_doses' => $adjustedRequiredDoses,
        'vials_needed' => $vialsNeeded,
        'total_doses_from_vials' => $totalDosesFromVials,
        'estimated_wasted_doses' => $estimatedWastedDoses,
        'storage_capacity' => $storageCapacity,
        'cold_chain_load_pct' => $coldChainLoadPct,
        'cold_chain_status' => $coldChainStatus,
        'cold_chain_title' => $coldChainTitle,
        'cold_chain_message' => $coldChainMessage,
        'minimum_storage_capacity_needed' => $minimumStorageCapacityNeeded,
        'recommended_safe_capacity' => $recommendedSafeCapacity,
    ];

    SimulationLog::create([
        'year' => $year,
        'model_coverage' => $row->cov_pred,
        'coverage_used' => $coverageUsed,
        'buffer_pct' => $bufferPct,
        'infant_pop' => $row->infant_pop_pred,
        'doses_base' => $dosesBase,
        'doses_with_buffer' => $dosesWithBuffer,
    ]);

    $years = ForecastResult::orderBy('year')->pluck('year');
    $logs = SimulationLog::orderBy('created_at', 'desc')->take(10)->get();

    return view('forecast.simulator', [
        'years' => $years,
        'result' => $result,
        'logs' => $logs,
        'selectedYear' => $year,
        'bufferPct' => $bufferPct,
        'overrideCoverage' => $overrideCoverage,
        'plannedStock' => $plannedStock,
        'dtp1Coverage' => $dtp1Coverage,
        'vialSize' => $vialSize,
        'wastageRate' => $wastageRate,
        'storageCapacity' => $storageCapacity,
    ]);
}

    public function exportCsv()
    {
        $rows = ForecastResult::orderBy('year')->get();

        $fileName = 'forecast_results.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ];

        $callback = function () use ($rows) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, [
                'year',
                'cov_pred',
                'infant_pop_pred',
                'doses_base',
                'doses_buffer_10'
            ]);

            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row->year,
                    $row->cov_pred,
                    $row->infant_pop_pred,
                    $row->doses_base,
                    $row->doses_buffer_10,
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function importCsv(Request $request)
    {
        $request->validate([
            'forecast_csv' => 'required|file|mimes:csv,txt|max:2048',
        ]);

        $file = $request->file('forecast_csv');

        if (!$file->isValid()) {
            return back()->with('error', 'Uploaded file is not valid.');
        }

        $handle = fopen($file->getRealPath(), 'r');

        if ($handle === false) {
            return back()->with('error', 'Unable to open the uploaded CSV file.');
        }

        $header = fgetcsv($handle);

        if (!$header) {
            fclose($handle);
            return back()->with('error', 'CSV file is empty.');
        }

        $header = array_map(fn($value) => trim(strtolower($value)), $header);

        $requiredColumns = [
            'year',
            'cov_pred',
            'infant_pop_pred',
            'doses_base',
            'doses_buffer_10'
        ];

        foreach ($requiredColumns as $column) {
            if (!in_array($column, $header)) {
                fclose($handle);
                return back()->with('error', "Missing required column: {$column}");
            }
        }

        $headerIndexes = array_flip($header);
        $rowCount = 0;

        DB::beginTransaction();

        try {
            while (($data = fgetcsv($handle)) !== false) {
                if (count(array_filter($data, fn($value) => $value !== null && $value !== '')) === 0) {
                    continue;
                }

                $year = isset($data[$headerIndexes['year']]) ? (int) trim($data[$headerIndexes['year']]) : null;
                $covPred = isset($data[$headerIndexes['cov_pred']]) ? (float) trim($data[$headerIndexes['cov_pred']]) : null;
                $infantPopPred = isset($data[$headerIndexes['infant_pop_pred']]) ? (int) trim($data[$headerIndexes['infant_pop_pred']]) : null;
                $dosesBase = isset($data[$headerIndexes['doses_base']]) ? (int) trim($data[$headerIndexes['doses_base']]) : null;
                $dosesBuffer10 = isset($data[$headerIndexes['doses_buffer_10']]) ? (int) trim($data[$headerIndexes['doses_buffer_10']]) : null;

                if (!$year || $year < 2000 || $year > 2100) {
                    throw new \Exception('Invalid year found in CSV.');
                }

                if ($covPred < 0 || $covPred > 100) {
                    throw new \Exception('Coverage must be between 0 and 100.');
                }

                ForecastResult::updateOrCreate(
                    ['year' => $year],
                    [
                        'cov_pred' => $covPred,
                        'infant_pop_pred' => $infantPopPred,
                        'doses_base' => $dosesBase,
                        'doses_buffer_10' => $dosesBuffer10,
                    ]
                );

                $rowCount++;
            }

            fclose($handle);
            DB::commit();

            return back()->with('success', "{$rowCount} forecast row(s) imported successfully.");
        } catch (\Exception $e) {
            fclose($handle);
            DB::rollBack();

            return back()->with('error', 'Import failed: ' . $e->getMessage());
        }
    }
}