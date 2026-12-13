<?php

namespace App\Http\Controllers\Admin;

use App\Exports\DiplomeImportTemplateExport;
use App\Http\Controllers\Controller;
use App\Services\DiplomeImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DiplomeImportController extends Controller
{
    public function __construct(private readonly DiplomeImportService $imports)
    {
    }

    public function index(): View
    {
        return view('admin.diplome-import.index');
    }

    public function preview(Request $request): View
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx,xls', 'max:10240'],
        ]);

        return view('admin.diplome-import.index', [
            'preview' => $this->imports->preview($validated['file']),
        ]);
    }

    public function confirm(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'import_id' => ['required', 'string'],
        ]);

        $result = $this->imports->confirm($validated['import_id'], $request->user());

        return redirect()
            ->route('admin.diplome-import.index')
            ->with('status', $result['created'].' diplome(s) importe(s). '.$result['skipped'].' ligne(s) ignoree(s).');
    }

    public function template(): BinaryFileResponse
    {
        return Excel::download(new DiplomeImportTemplateExport(), 'modele-import-diplomes.xlsx');
    }

    public function report(string $importId): StreamedResponse
    {
        $csv = $this->imports->errorReportCsv($importId);
        abort_unless($csv !== null, 404);

        return response()->streamDownload(
            fn () => print $csv,
            'rapport-erreurs-import-diplomes.csv',
            ['Content-Type' => 'text/csv; charset=UTF-8']
        );
    }
}
