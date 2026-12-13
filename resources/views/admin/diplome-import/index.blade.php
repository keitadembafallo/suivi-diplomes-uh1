@php
    $activeImportTab = session('activeImportTab', $activeImportTab ?? (isset($studentPreview) ? 'students' : 'diplomas'));
@endphp

<x-app-layout>
    <x-slot name="header">
        <h1>Import Excel/CSV</h1>
    </x-slot>

    <div class="section-body">
        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif

        <div class="card">
            <div class="card-header">
                <div>
                    <h4>Importer des donnees</h4>
                    <span class="text-muted">Formats acceptes: Excel (.xlsx, .xls) et CSV.</span>
                </div>
            </div>
            <div class="card-body">
                <ul class="nav nav-tabs" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link {{ $activeImportTab === 'diplomas' ? 'active' : '' }}" data-toggle="tab" href="#diplomas-import" role="tab">
                            Diplomes
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ $activeImportTab === 'students' ? 'active' : '' }}" data-toggle="tab" href="#students-import" role="tab">
                            Etudiants
                        </a>
                    </li>
                </ul>

                <div class="tab-content pt-4">
                    <div class="tab-pane fade {{ $activeImportTab === 'diplomas' ? 'show active' : '' }}" id="diplomas-import" role="tabpanel">
                        <div class="d-flex flex-wrap align-items-center justify-content-between mb-3">
                            <div>
                                <h5 class="mb-1">Import de diplomes</h5>
                                <span class="text-muted">Le fichier rattache chaque diplome a un etudiant existant via le code Apogee.</span>
                            </div>
                            <a href="{{ route('admin.diplome-import.template') }}" class="btn btn-outline-primary btn-sm mt-2 mt-sm-0">
                                <i class="fas fa-download mr-1"></i> Télécharger le modele diplomes
                            </a>
                        </div>

                        <form action="{{ route('admin.diplome-import.preview') }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <div class="form-group">
                                <label for="diplome-file">Fichier des diplomes</label>
                                <input id="diplome-file" type="file" name="file" class="form-control" accept=".csv,.txt,.xlsx,.xls" required>
                            </div>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search mr-1"></i> Prévisualiser et valider
                            </button>
                        </form>
                    </div>

                    <div class="tab-pane fade {{ $activeImportTab === 'students' ? 'show active' : '' }}" id="students-import" role="tabpanel">
                        <div class="d-flex flex-wrap align-items-center justify-content-between mb-3">
                            <div>
                                <h5 class="mb-1">Import d'etudiants</h5>
                                <span class="text-muted">Chaque ligne valide cree un compte etudiant actif avec le mot de passe initial password.</span>
                            </div>
                            <a href="{{ route('admin.etudiant-import.template') }}" class="btn btn-outline-primary btn-sm mt-2 mt-sm-0">
                                <i class="fas fa-download mr-1"></i> Télécharger le modele etudiants
                            </a>
                        </div>

                        <form action="{{ route('admin.etudiant-import.preview') }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <div class="form-group">
                                <label for="etudiant-file">Fichier des etudiants</label>
                                <input id="etudiant-file" type="file" name="file" class="form-control" accept=".csv,.txt,.xlsx,.xls" required>
                            </div>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search mr-1"></i> Prévisualiser et valider
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        @isset($preview)
            <div class="row">
                <div class="col-lg-3 col-md-6 col-12">
                    <div class="card">
                        <div class="card-body text-center">
                            <span class="text-muted d-block">Lignes</span>
                            <strong class="h4 mb-0">{{ $preview['summary']['total'] }}</strong>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 col-12">
                    <div class="card">
                        <div class="card-body text-center">
                            <span class="text-muted d-block">Valides</span>
                            <strong class="h4 mb-0 text-success">{{ $preview['summary']['valid'] }}</strong>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 col-12">
                    <div class="card">
                        <div class="card-body text-center">
                            <span class="text-muted d-block">Invalides</span>
                            <strong class="h4 mb-0 text-danger">{{ $preview['summary']['invalid'] }}</strong>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 col-12">
                    <div class="card">
                        <div class="card-body text-center">
                            <span class="text-muted d-block">Doublons</span>
                            <strong class="h4 mb-0 text-warning">{{ $preview['summary']['duplicates'] }}</strong>
                        </div>
                    </div>
                </div>
            </div>

            @foreach ($preview['global_errors'] as $globalError)
                <div class="alert alert-warning">{{ $globalError }}</div>
            @endforeach

            <div class="card">
                <div class="card-header">
                    <div>
                        <h4>Prévisualisation des diplomes</h4>
                        <span class="text-muted">Les lignes invalides resteront dans le rapport et ne seront pas importees.</span>
                    </div>
                    <div class="card-header-action">
                        @if ($preview['summary']['invalid'] > 0)
                            <a href="{{ route('admin.diplome-import.report', $preview['id']) }}" class="btn btn-outline-danger btn-sm mr-2">
                                <i class="fas fa-file-csv mr-1"></i> Rapport d'erreurs
                            </a>
                        @endif
                        @if ($preview['summary']['valid'] > 0)
                            <form action="{{ route('admin.diplome-import.confirm') }}" method="POST" class="d-inline">
                                @csrf
                                <input type="hidden" name="import_id" value="{{ $preview['id'] }}">
                                <button type="submit" class="btn btn-success btn-sm">
                                    <i class="fas fa-check mr-1"></i> Importer les lignes valides
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Ligne</th>
                                    <th>Statut</th>
                                    <th>Code Apogee</th>
                                    <th>Numero diplome</th>
                                    <th>Etablissement</th>
                                    <th>Erreurs</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse (array_slice($preview['rows'], 0, 100) as $row)
                                    <tr>
                                        <td>{{ $row['row_number'] }}</td>
                                        <td>
                                            <span class="badge badge-{{ $row['status'] === 'valid' ? 'success' : 'danger' }}">
                                                {{ $row['status'] === 'valid' ? 'Valide' : 'Invalide' }}
                                            </span>
                                        </td>
                                        <td>{{ $row['normalized_data']['code_apogee'] }}</td>
                                        <td>{{ $row['normalized_data']['numero_diplome'] }}</td>
                                        <td>{{ $row['normalized_data']['etablissement_id'] }}</td>
                                        <td>
                                            @if ($row['errors'])
                                                <ul class="mb-0 pl-3">
                                                    @foreach ($row['errors'] as $error)
                                                        <li>{{ $error }}</li>
                                                    @endforeach
                                                </ul>
                                            @else
                                                <span class="text-muted">Aucune</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted">Aucune ligne exploitable.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if (count($preview['rows']) > 100)
                        <p class="text-muted mb-0">Seules les 100 premieres lignes(s) sont affichees. Le rapport contient toutes les erreurs.</p>
                    @endif
                </div>
            </div>
        @endisset

        @isset($studentPreview)
            <div class="row">
                <div class="col-lg-3 col-md-6 col-12">
                    <div class="card">
                        <div class="card-body text-center">
                            <span class="text-muted d-block">Lignes</span>
                            <strong class="h4 mb-0">{{ $studentPreview['summary']['total'] }}</strong>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 col-12">
                    <div class="card">
                        <div class="card-body text-center">
                            <span class="text-muted d-block">Valides</span>
                            <strong class="h4 mb-0 text-success">{{ $studentPreview['summary']['valid'] }}</strong>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 col-12">
                    <div class="card">
                        <div class="card-body text-center">
                            <span class="text-muted d-block">Invalides</span>
                            <strong class="h4 mb-0 text-danger">{{ $studentPreview['summary']['invalid'] }}</strong>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 col-12">
                    <div class="card">
                        <div class="card-body text-center">
                            <span class="text-muted d-block">Doublons</span>
                            <strong class="h4 mb-0 text-warning">{{ $studentPreview['summary']['duplicates'] }}</strong>
                        </div>
                    </div>
                </div>
            </div>

            @foreach ($studentPreview['global_errors'] as $globalError)
                <div class="alert alert-warning">{{ $globalError }}</div>
            @endforeach

            <div class="card">
                <div class="card-header">
                    <div>
                        <h4>Prévisualisation des etudiants</h4>
                        <span class="text-muted">Les lignes invalides resteront dans le rapport et ne seront pas importees.</span>
                    </div>
                    <div class="card-header-action">
                        @if ($studentPreview['summary']['invalid'] > 0)
                            <a href="{{ route('admin.etudiant-import.report', $studentPreview['id']) }}" class="btn btn-outline-danger btn-sm mr-2">
                                <i class="fas fa-file-csv mr-1"></i> Rapport d'erreurs
                            </a>
                        @endif
                        @if ($studentPreview['summary']['valid'] > 0)
                            <form action="{{ route('admin.etudiant-import.confirm') }}" method="POST" class="d-inline">
                                @csrf
                                <input type="hidden" name="import_id" value="{{ $studentPreview['id'] }}">
                                <button type="submit" class="btn btn-success btn-sm">
                                    <i class="fas fa-check mr-1"></i> Importer les lignes valides
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Ligne</th>
                                    <th>Statut</th>
                                    <th>Email</th>
                                    <th>Code Apogee</th>
                                    <th>CNE</th>
                                    <th>CIN</th>
                                    <th>Erreurs</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse (array_slice($studentPreview['rows'], 0, 100) as $row)
                                    <tr>
                                        <td>{{ $row['row_number'] }}</td>
                                        <td>
                                            <span class="badge badge-{{ $row['status'] === 'valid' ? 'success' : 'danger' }}">
                                                {{ $row['status'] === 'valid' ? 'Valide' : 'Invalide' }}
                                            </span>
                                        </td>
                                        <td>{{ $row['normalized_data']['email'] }}</td>
                                        <td>{{ $row['normalized_data']['code_apogee'] }}</td>
                                        <td>{{ $row['normalized_data']['cne'] }}</td>
                                        <td>{{ $row['normalized_data']['cin'] }}</td>
                                        <td>
                                            @if ($row['errors'])
                                                <ul class="mb-0 pl-3">
                                                    @foreach ($row['errors'] as $error)
                                                        <li>{{ $error }}</li>
                                                    @endforeach
                                                </ul>
                                            @else
                                                <span class="text-muted">Aucune</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center text-muted">Aucune ligne exploitable.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if (count($studentPreview['rows']) > 100)
                        <p class="text-muted mb-0">Seules les 100 premieres lignes(s) sont affichees. Le rapport contient toutes les erreurs.</p>
                    @endif
                </div>
            </div>
        @endisset
    </div>
</x-app-layout>
