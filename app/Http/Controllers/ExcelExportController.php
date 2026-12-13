<?php

namespace App\Http\Controllers;

use App\Exports\DiplomesExport;
use App\Exports\EtudiantsExport;
use App\Exports\UsersExport;
use App\Services\DiplomeScopeService;
use App\Services\UserListQueryService;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExcelExportController extends Controller
{
    private const EXPORTABLE_CONTEXTS = [
        'agent_scolarite',
        'agent_scolarite_archives',
        'doyen',
        'agent_presidence',
        'president',
        'supadmyn',
    ];

    public function __construct(
        private readonly DiplomeScopeService $diplomeScope,
        private readonly UserListQueryService $userList,
    ) {
    }

    public function __invoke(Request $request, string $resource): BinaryFileResponse
    {
        abort_unless(in_array($resource, ['etudiants', 'diplomes', 'users'], true), 404);

        $context = $request->string('context')->toString();
        abort_unless(in_array($context, self::EXPORTABLE_CONTEXTS, true), 403);

        $fileName = $this->fileName($resource, $context);

        if ($resource === 'diplomes') {
            return Excel::download(
                new DiplomesExport($this->diplomeScope->filteredDiplomesFor($request, $context)),
                $fileName
            );
        }

        if ($resource === 'users') {
            abort_unless($context === 'supadmyn' && $request->user()?->role === 'supadmyn', 403);

            return Excel::download(new UsersExport($this->userList->filteredFor($request)), $fileName);
        }

        [$query, $structures] = $this->diplomeScope->etudiantsFor($request, $context);

        return Excel::download(new EtudiantsExport($query, $structures), $fileName);
    }

    private function fileName(string $resource, string $context): string
    {
        return sprintf(
            '%s-%s-%s.xlsx',
            $resource,
            str_replace('_', '-', $context),
            now()->format('Y-m-d')
        );
    }
}
