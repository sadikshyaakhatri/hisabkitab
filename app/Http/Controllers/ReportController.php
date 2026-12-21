<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Reports\Services\ReportService;
use App\Support\NepaliDate\NepaliDateConverter;
use App\Support\NepaliDate\NepaliFiscalYear;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class ReportController extends Controller
{
    public function __construct(private readonly ReportService $reports)
    {
    }

    public function __invoke(Request $request): View
    {
        $fiscalYear = $this->requestedFiscalYear($request);

        return view('reports.index', [
            'report' => $this->reports->fiscalYear($request->user(), $fiscalYear),
            'fiscalYear' => $fiscalYear,
            'options' => NepaliFiscalYear::recent(),
        ]);
    }

    private function requestedFiscalYear(Request $request): NepaliFiscalYear
    {
        $startYear = $request->query('fiscal_year');

        if (! is_numeric($startYear)) {
            return NepaliFiscalYear::current();
        }

        $startYear = (int) $startYear;

        // The year has to leave room for the one it runs into.
        if ($startYear < NepaliDateConverter::minYear() || $startYear >= NepaliDateConverter::maxYear()) {
            return NepaliFiscalYear::current();
        }

        return new NepaliFiscalYear($startYear);
    }
}
