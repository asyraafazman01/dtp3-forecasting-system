<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\ForecastResult;
use App\Models\SimulationLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    // Main admin dashboard
    public function dashboard()
{
    $userCount = \App\Models\User::count();
    $adminCount = \App\Models\User::where('role', 'admin')->count();
    $normalCount = \App\Models\User::where('role', 'user')->count();

    $recentSimulations = \App\Models\SimulationLog::orderBy('created_at', 'desc')
        ->limit(5)
        ->get();

    return view('admin.dashboard', compact(
        'userCount',
        'adminCount',
        'normalCount',
        'recentSimulations'
    ));
}

    // Simple user management page
    public function users()
    {
        $users = User::orderBy('created_at', 'desc')->get();

        return view('admin.users', [
            'users' => $users,
        ]);
    }
    public function importForecast(Request $request)
{
    $request->validate([
        'csv_file' => 'required|file|mimes:csv,txt',
        'mode'     => 'required|in:append,replace',
    ]);

    $path = $request->file('csv_file')->getRealPath();
    $handle = fopen($path, 'r');

    if ($handle === false) {
        return back()->with('error', 'Could not read the uploaded file.');
    }

    DB::beginTransaction();

    try {
        // If replace mode, wipe the table first
        if ($request->input('mode') === 'replace') {
            ForecastResult::truncate();
        }

        // Read header
        $header = fgetcsv($handle);
        if (!$header) {
            throw new \Exception('CSV file is empty or invalid.');
        }

        // Normalise header
        $header = array_map(function ($h) {
            return strtolower(trim($h));
        }, $header);

        // Expected columns
        $expected = [
            'year',
            'cov_pred',
            'infant_pop_pred',
            'doses_base',
            'doses_buffer_10',
        ];

        // Quick header check
        foreach ($expected as $col) {
            if (!in_array($col, $header, true)) {
                throw new \Exception("Missing expected column: {$col}");
            }
        }

        // Map header names to their index
        $index = array_flip($header);

        // Read each row
        while (($row = fgetcsv($handle)) !== false) {
            // Skip completely empty lines
            if (count(array_filter($row, fn($v) => $v !== null && $v !== '')) === 0) {
                continue;
            }

            ForecastResult::create([
                'year'             => (int) $row[$index['year']],
                'cov_pred'         => (float) $row[$index['cov_pred']],
                'infant_pop_pred'  => (int) $row[$index['infant_pop_pred']],
                'doses_base'       => (int) $row[$index['doses_base']],
                'doses_buffer_10'  => (int) $row[$index['doses_buffer_10']],
            ]);
        }

        fclose($handle);
        DB::commit();

        return back()->with('status', 'Forecast CSV imported successfully.');

    } catch (\Throwable $e) {
        if (is_resource($handle)) {
            fclose($handle);
        }
        DB::rollBack();

        return back()->with('error', 'Import failed: ' . $e->getMessage());
    }
}
}