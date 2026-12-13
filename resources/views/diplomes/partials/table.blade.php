@php
    use App\Enums\DiplomeStatut;
    use App\Models\Diplome;
    use App\Models\Etablissement;

    $tableId = $tableId ?? 'diplomes-table-'.str_replace('_', '-', $context ?? 'default');
    $currentContext = $context ?? null;
    $isSupadmynContext = ($context ?? null) === 'supadmyn';
    $allStatutOptions = [
        DiplomeStatut::IMPORTE,
        DiplomeStatut::RENVOYE_CORRECTION,
        DiplomeStatut::CORRIGE,
        DiplomeStatut::VERIFIE_ETABLISSEMENT,
        DiplomeStatut::ENVOYE_DOYEN,
        DiplomeStatut::SIGNE_DOYEN,
        DiplomeStatut::ENVOYE_PRESIDENCE,
        DiplomeStatut::RECEPTIONNE_PRESIDENCE,
        DiplomeStatut::ATTENTE_SIGNATURE_PRESIDENT,
        DiplomeStatut::SIGNE_PRESIDENT,
        DiplomeStatut::ENVOYE_SCOLARITE,
        DiplomeStatut::PRET_RETRAIT,
        DiplomeStatut::REMIS_ETUDIANT,
    ];
    $actionableStatutOptionsByContext = [
        'agent_scolarite' => [
            DiplomeStatut::IMPORTE,
            DiplomeStatut::RENVOYE_CORRECTION,
            DiplomeStatut::CORRIGE,
            DiplomeStatut::VERIFIE_ETABLISSEMENT,
            DiplomeStatut::ENVOYE_SCOLARITE,
            DiplomeStatut::PRET_RETRAIT,
        ],
        'doyen' => [
            DiplomeStatut::ENVOYE_DOYEN,
            DiplomeStatut::SIGNE_DOYEN,
        ],
        'agent_presidence' => [
            DiplomeStatut::ENVOYE_PRESIDENCE,
            DiplomeStatut::RECEPTIONNE_PRESIDENCE,
            DiplomeStatut::SIGNE_PRESIDENT,
        ],
        'president' => [
            DiplomeStatut::ATTENTE_SIGNATURE_PRESIDENT,
            DiplomeStatut::SIGNE_PRESIDENT,
        ],
    ];
    $statutOptions = $actionableStatutOptionsByContext[$currentContext] ?? match ($currentContext) {
        'agent_scolarite_archives' => [DiplomeStatut::REMIS_ETUDIANT],
        default => $allStatutOptions,
    };
    $defaultActionableStatuts = collect($actionableStatutOptionsByContext[$currentContext] ?? [])->map(fn (DiplomeStatut $statut) => $statut->value)->values();
    $anneeOptions = Diplome::query()->distinct()->orderByDesc('annee_obtention')->pluck('annee_obtention');
    $typeOptions = Diplome::query()->distinct()->orderBy('type_diplome')->pluck('type_diplome');
    $mentionOptions = Diplome::query()->whereNotNull('mention')->distinct()->orderBy('mention')->pluck('mention');
    $etablissementOptions = $isSupadmynContext ? Etablissement::query()->orderBy('nom')->get(['id', 'nom']) : collect();
    $requestedStatuts = request()->query('statuts');
    $initialStatuts = request()->filled('statuts')
        ? collect(explode('|', (string) $requestedStatuts))->map(fn ($statut) => trim($statut))->filter()->values()
        : collect(request()->filled('statut') ? [request()->query('statut')] : []);
    $initialFilters = [
        'statuts' => $initialStatuts->values(),
        'annee' => request()->query('annee', ''),
        'type_diplome' => request()->query('type_diplome', ''),
        'mention' => request()->query('mention', ''),
        'specialite' => request()->query('specialite', ''),
        'numero_diplome' => request()->query('numero_diplome', ''),
        'etablissement_id' => request()->query('etablissement_id', ''),
        'transmis_president' => request()->query('transmis_president', ''),
        'late_correction' => request()->query('late_correction', ''),
    ];
    $activeFilterLabels = collect();

    if ($initialStatuts->isNotEmpty()) {
        $activeFilterLabels->push('Statut: '.$initialStatuts->implode(' / '));
    }

    if ($initialFilters['annee'] !== '') {
        $activeFilterLabels->push('Annee: '.$initialFilters['annee']);
    }

    if ($initialFilters['type_diplome'] !== '') {
        $activeFilterLabels->push('Type: '.$initialFilters['type_diplome']);
    }

    if ($initialFilters['mention'] !== '') {
        $activeFilterLabels->push('Mention: '.$initialFilters['mention']);
    }

    if ($initialFilters['specialite'] !== '') {
        $activeFilterLabels->push('Specialite: '.$initialFilters['specialite']);
    }

    if ($initialFilters['numero_diplome'] !== '') {
        $activeFilterLabels->push('Numero: '.$initialFilters['numero_diplome']);
    }

    if ($initialFilters['etablissement_id'] !== '') {
        $activeFilterLabels->push('Etablissement: '.optional($etablissementOptions->firstWhere('id', (int) $initialFilters['etablissement_id']))->nom);
    }

    if ($initialFilters['transmis_president'] !== '') {
        $activeFilterLabels->push($initialFilters['transmis_president'] === '1' ? 'Transmission president: oui' : 'Transmission president: non');
    }

    if ($initialFilters['late_correction'] !== '') {
        $activeFilterLabels->push('Correction en retard');
    }

    $exportableContexts = [
        'agent_scolarite',
        'agent_scolarite_archives',
        'doyen',
        'agent_presidence',
        'president',
        'supadmyn',
    ];
    $exportEtablissementId = $exportEtablissementId ?? ($etablissement->id ?? request()->query('etablissement_id'));
@endphp

@if (isset($ajaxUrl))
    @include('partials.datatables-assets')

    @if ($activeFilterLabels->isNotEmpty())
        <div class="alert alert-light border d-flex flex-wrap align-items-center justify-content-between mb-3">
            <span>
                <strong>Filtre actif</strong>
                <span class="text-muted ml-2">{{ $activeFilterLabels->implode(' - ') }}</span>
            </span>
            <a href="{{ url()->current() }}" class="btn btn-sm btn-outline-secondary mt-2 mt-sm-0">Reinitialiser</a>
        </div>
    @endif

    @if ($isSupadmynContext)
        <div class="card border mb-3">
            <div class="card-header">
                <h4>Recherche avancee</h4>
                <div class="card-header-action">
                    <button class="btn btn-sm btn-outline-secondary" type="button" data-toggle="collapse" data-target="#{{ $tableId }}-advanced-filters">
                        Plus de filtres
                    </button>
                </div>
            </div>
            <div class="card-body border-bottom">
                <div class="datatable-filter-toolbar">
                    <div class="row">
                        <div class="col-lg-3 col-md-6 col-12 mb-2">
                            <label for="{{ $tableId }}-filter-statut" class="small text-muted font-weight-bold mb-1">Statut</label>
                            <select id="{{ $tableId }}-filter-statut" class="form-control form-control-sm" data-diplome-filter="statut">
                                <option value="">Tous les statuts</option>
                                @foreach ($statutOptions as $statut)
                                    <option value="{{ $statut->value }}" @selected($initialStatuts->count() === 1 && $initialStatuts->first() === $statut->value)>{{ $statut->value }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-lg-3 col-md-6 col-12 mb-2">
                            <label for="{{ $tableId }}-filter-etablissement" class="small text-muted font-weight-bold mb-1">Etablissement</label>
                            <select id="{{ $tableId }}-filter-etablissement" class="form-control form-control-sm" data-diplome-filter="etablissement_id">
                                <option value="">Tous</option>
                                @foreach ($etablissementOptions as $option)
                                    <option value="{{ $option->id }}" @selected((string) $initialFilters['etablissement_id'] === (string) $option->id)>{{ $option->nom }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-lg-3 col-md-6 col-12 mb-2">
                            <label for="{{ $tableId }}-filter-annee" class="small text-muted font-weight-bold mb-1">Annee</label>
                            <select id="{{ $tableId }}-filter-annee" class="form-control form-control-sm" data-diplome-filter="annee">
                                <option value="">Toutes</option>
                                @foreach ($anneeOptions as $annee)
                                    <option value="{{ $annee }}" @selected((string) $initialFilters['annee'] === (string) $annee)>{{ $annee }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-lg-3 col-md-6 col-12 mb-2">
                            <label for="{{ $tableId }}-filter-type" class="small text-muted font-weight-bold mb-1">Type de diplome</label>
                            <select id="{{ $tableId }}-filter-type" class="form-control form-control-sm" data-diplome-filter="type_diplome">
                                <option value="">Tous les types</option>
                                @foreach ($typeOptions as $type)
                                    <option value="{{ $type }}" @selected((string) $initialFilters['type_diplome'] === (string) $type)>{{ $type }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div id="{{ $tableId }}-advanced-filters" class="collapse {{ collect($initialFilters)->except(['statuts', 'annee', 'etablissement_id', 'type_diplome'])->filter(fn ($value) => $value !== '' && $value !== [] && $value !== null)->isNotEmpty() ? 'show' : '' }}">
                        <hr>
                        <div class="row">
                            <div class="col-lg-3 col-md-6 col-12 mb-2">
                                <label for="{{ $tableId }}-filter-mention" class="small text-muted font-weight-bold mb-1">Mention</label>
                                <select id="{{ $tableId }}-filter-mention" class="form-control form-control-sm" data-diplome-filter="mention">
                                    <option value="">Toutes les mentions</option>
                                    @foreach ($mentionOptions as $mention)
                                        <option value="{{ $mention }}" @selected((string) $initialFilters['mention'] === (string) $mention)>{{ $mention }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-lg-3 col-md-6 col-12 mb-2">
                                <label for="{{ $tableId }}-filter-specialite" class="small text-muted font-weight-bold mb-1">Specialite</label>
                                <input id="{{ $tableId }}-filter-specialite" type="text" class="form-control form-control-sm" value="{{ $initialFilters['specialite'] }}" data-diplome-filter="specialite">
                            </div>
                            <div class="col-lg-3 col-md-6 col-12 mb-2">
                                <label for="{{ $tableId }}-filter-numero" class="small text-muted font-weight-bold mb-1">Numero diplome</label>
                                <input id="{{ $tableId }}-filter-numero" type="text" class="form-control form-control-sm" value="{{ $initialFilters['numero_diplome'] }}" data-diplome-filter="numero_diplome">
                            </div>
                            <div class="col-lg-3 col-md-6 col-12 mb-2">
                                <label for="{{ $tableId }}-filter-transmis" class="small text-muted font-weight-bold mb-1">Transmission president</label>
                                <select id="{{ $tableId }}-filter-transmis" class="form-control form-control-sm" data-diplome-filter="transmis_president">
                                    <option value="">Tous</option>
                                    <option value="1" @selected($initialFilters['transmis_president'] === '1')>Oui</option>
                                    <option value="0" @selected($initialFilters['transmis_president'] === '0')>Non</option>
                                </select>
                            </div>
                            <div class="col-lg-3 col-md-6 col-12 mb-2">
                                <label for="{{ $tableId }}-filter-late" class="small text-muted font-weight-bold mb-1">Correction</label>
                                <select id="{{ $tableId }}-filter-late" class="form-control form-control-sm" data-diplome-filter="late_correction">
                                    <option value="">Toutes</option>
                                    <option value="1" @selected($initialFilters['late_correction'] === '1')>En retard</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-body py-2">
                <div class="d-flex flex-wrap align-items-center justify-content-between">
                    <div>
                        <button type="button" class="btn btn-primary btn-sm mr-2 mb-2" data-diplome-search="{{ $tableId }}">Rechercher</button>
                        <a href="{{ url()->current() }}" class="btn btn-outline-secondary btn-sm mb-2" data-diplome-reset="{{ $tableId }}">Reinitialiser</a>
                    </div>
                    @if (in_array($context ?? null, $exportableContexts, true))
                        @include('exports.partials.actions', [
                            'context' => $context,
                            'etablissementId' => null,
                            'exportActionId' => $tableId,
                            'class' => 'mb-0',
                        ])
                    @endif
                </div>
            </div>
        </div>
    @else
        @if (in_array($context ?? null, $exportableContexts, true))
            @include('exports.partials.actions', [
                'context' => $context,
                'etablissementId' => $exportEtablissementId,
                'exportActionId' => $tableId,
                'class' => 'mb-2',
            ])
        @endif

        <div class="datatable-filter-toolbar mb-3">
            <div class="row">
                <div class="col-lg-4 col-md-6 col-12 mb-2">
                    <label for="{{ $tableId }}-filter-statut" class="small text-muted font-weight-bold mb-1">Statut</label>
                    <select id="{{ $tableId }}-filter-statut" class="form-control form-control-sm" data-diplome-filter="statut">
                        <option value="">Tous les statuts</option>
                        @foreach ($statutOptions as $statut)
                            <option value="{{ $statut->value }}" @selected($initialStatuts->count() === 1 && $initialStatuts->first() === $statut->value)>{{ $statut->value }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-4 col-md-6 col-12 mb-2">
                    <label for="{{ $tableId }}-filter-annee" class="small text-muted font-weight-bold mb-1">Annee</label>
                    <select id="{{ $tableId }}-filter-annee" class="form-control form-control-sm" data-diplome-filter="annee">
                        <option value="">Toutes les annees</option>
                        @foreach ($anneeOptions as $annee)
                            <option value="{{ $annee }}" @selected((string) $initialFilters['annee'] === (string) $annee)>{{ $annee }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-4 col-md-6 col-12 mb-2">
                    <label for="{{ $tableId }}-filter-type" class="small text-muted font-weight-bold mb-1">Type de diplome</label>
                    <select id="{{ $tableId }}-filter-type" class="form-control form-control-sm" data-diplome-filter="type_diplome">
                        <option value="">Tous les types</option>
                        @foreach ($typeOptions as $type)
                            <option value="{{ $type }}" @selected((string) $initialFilters['type_diplome'] === (string) $type)>{{ $type }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
    @endif

    <div class="table-responsive">
        <table id="{{ $tableId }}" class="table table-striped table-hover js-diplomes-datatable w-100">
            <thead>
                <tr>
                    <th>Etudiant</th>
                    <th>Diplome</th>
                    <th>Statut</th>
                    <th>Annee</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
        </table>
    </div>

    @push('scripts')
        <script>
            $(function () {
                var initialFilters = @json($initialFilters);
                var presetStatuts = initialFilters.statuts || [];
                var defaultActionableStatuts = @json($defaultActionableStatuts->all());
                var statutFilterTouched = false;
                var isSupadmynContext = @json($isSupadmynContext);
                var advancedFilterNames = [
                    'statut',
                    'annee',
                    'type_diplome',
                    'mention',
                    'specialite',
                    'numero_diplome',
                    'etablissement_id',
                    'transmis_president',
                    'late_correction'
                ];
                var filterIds = {
                    statut: 'statut',
                    annee: 'annee',
                    type_diplome: 'type',
                    mention: 'mention',
                    specialite: 'specialite',
                    numero_diplome: 'numero',
                    etablissement_id: 'etablissement',
                    transmis_president: 'transmis',
                    late_correction: 'late'
                };

                function filterSelector(filterName) {
                    return '#{{ $tableId }}-filter-' + (filterIds[filterName] || filterName);
                }

                function filterValue(filterName) {
                    var $field = $(filterSelector(filterName)).first();

                    return $field.length ? $field.val() : '';
                }

                function activeFilters() {
                    var filters = {};

                    advancedFilterNames.forEach(function (filterName) {
                        var value = filterValue(filterName);

                        if (value !== null && value !== '') {
                            filters[filterName] = value;
                        }
                    });

                    if (!filters.statut) {
                        if (!statutFilterTouched && presetStatuts.length > 0) {
                            if (presetStatuts.length === 1) {
                                filters.statut = presetStatuts[0];
                            } else {
                                filters.statuts = presetStatuts.join('|');
                            }
                        } else if (defaultActionableStatuts.length > 0) {
                            filters.statuts = defaultActionableStatuts.join('|');
                        }
                    }

                    return filters;
                }

                function filteredListUrl(filters) {
                    var url = new URL(window.location.href);

                    advancedFilterNames.concat(['statuts']).forEach(function (filterName) {
                        url.searchParams.delete(filterName);
                    });

                    Object.keys(filters).forEach(function (filterName) {
                        url.searchParams.set(filterName, filters[filterName]);
                    });

                    return url.pathname + url.search;
                }

                function updateUrl(filters) {
                    window.history.replaceState({}, '', filteredListUrl(filters));
                }

                function updateExportLinks(filters) {
                    $('[data-export-actions="{{ $tableId }}"] [data-export-link]').each(function () {
                        var url = new URL($(this).attr('href'), window.location.origin);

                        advancedFilterNames.concat(['statuts']).forEach(function (filterName) {
                            url.searchParams.delete(filterName);
                        });

                        Object.keys(filters).forEach(function (filterName) {
                            url.searchParams.set(filterName, filters[filterName]);
                        });

                        $(this).attr('href', url.pathname + url.search);
                    });
                }

                window.vdduDiplomeReturnUrls = window.vdduDiplomeReturnUrls || {};
                window.vdduDiplomeReturnUrls['{{ $tableId }}'] = function () {
                    return filteredListUrl(activeFilters());
                };

                window.vdduReturnUrlForForm = function ($form) {
                    var tableId = $form.closest('table').attr('id');

                    if (tableId && window.vdduDiplomeReturnUrls && window.vdduDiplomeReturnUrls[tableId]) {
                        return window.vdduDiplomeReturnUrls[tableId]();
                    }

                    if (typeof window.vdduUsersReturnUrlForForm === 'function') {
                        return window.vdduUsersReturnUrlForForm($form);
                    }

                    return window.location.pathname + window.location.search;
                };

                var diplomeTable = $('#{{ $tableId }}').DataTable({
                    processing: true,
                    serverSide: true,
                    ajax: {
                        url: '{{ $ajaxUrl }}',
                        data: function (data) {
                            var filters = activeFilters();

                            Object.keys(filters).forEach(function (filterName) {
                                data[filterName] = filters[filterName];
                            });

                            if (!isSupadmynContext) {
                                data.annee = $('#{{ $tableId }}-filter-annee').val();
                                data.type_diplome = $('#{{ $tableId }}-filter-type').val();
                                data.transmis_president = initialFilters.transmis_president;
                                data.late_correction = initialFilters.late_correction;
                            }
                        }
                    },
                    order: [[2, 'asc']],
                    language: window.vdduDataTableLanguage,
                    columns: [
                        { data: 'etudiant_display', name: 'etudiant_display' },
                        { data: 'diplome_display', name: 'diplome_display' },
                        { data: 'statut_actuel', name: 'statut_actuel' },
                        { data: 'annee_obtention', name: 'annee_obtention', searchable: false },
                        { data: 'actions', name: 'actions', orderable: false, searchable: false, className: 'text-right' }
                    ]
                });

                $('[data-diplome-filter]').on('change', function () {
                    if ($(this).data('diplome-filter') === 'statut') {
                        statutFilterTouched = true;
                    }

                    if (!isSupadmynContext) {
                        var filters = activeFilters();

                        updateUrl(filters);
                        updateExportLinks(filters);
                        diplomeTable.draw();
                    }
                });

                $('[data-diplome-search="{{ $tableId }}"]').on('click', function () {
                    var filters = activeFilters();

                    updateUrl(filters);
                    updateExportLinks(filters);
                    diplomeTable.draw();
                });

                $('[data-diplome-reset="{{ $tableId }}"]').on('click', function (event) {
                    event.preventDefault();

                    advancedFilterNames.forEach(function (filterName) {
                        $(filterSelector(filterName)).val('');
                    });

                    statutFilterTouched = true;
                    updateUrl({});
                    updateExportLinks({});
                    diplomeTable.draw();
                });

                if (isSupadmynContext) {
                    updateExportLinks(activeFilters());
                }
            });
        </script>
    @endpush
@elseif ($diplomes->isEmpty())
    <div class="alert alert-light mb-0">Aucun diplome a afficher.</div>
@else
    <div class="table-responsive">
        <table class="table table-striped table-hover">
            <thead>
                <tr>
                    <th>Etudiant</th>
                    <th>Diplome</th>
                    <th>Statut</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($diplomes as $diplome)
                    <tr>
                        <td>
                            {{ $diplome->identite_etudiant }}
                        </td>
                        <td>
                            <div>{{ $diplome->type_diplome }}</div>
                        </td>
                        <td>
                            @include('diplomes.partials.datatable-status-cell', ['diplome' => $diplome])
                        </td>
                        <td class="text-right">
                            @if (in_array($context ?? null, ['agent_scolarite', 'agent_scolarite_archives', 'supadmyn'], true))
                                <a href="{{ route('diplomes.etudiant.show', $diplome) }}" class="btn btn-sm btn-outline-secondary mb-1">
                                    Afficher
                                </a>
                                <a href="{{ route('diplomes.show', $diplome) }}" class="btn btn-sm btn-outline-primary mb-1">
                                    Historique
                                </a>
                            @else
                                <a href="{{ route('diplomes.show', $diplome) }}" class="btn btn-sm btn-outline-secondary mb-1">
                                    Afficher
                                </a>
                            @endif

                            @if (($context ?? null) === 'agent_scolarite')
                                @if ($diplome->statut_actuel === DiplomeStatut::RENVOYE_CORRECTION)
                                    <x-diplome-action :diplome="$diplome" action="corriger" label="Dossier corrige recu" variant="btn-info" />
                                @endif

                                @if (in_array($diplome->statut_actuel, [DiplomeStatut::IMPORTE, DiplomeStatut::CORRIGE], true))
                                    <x-diplome-reject-action :diplome="$diplome" />
                                    <x-diplome-action :diplome="$diplome" action="verifier_etablissement" label="Verifie" variant="btn-success" />
                                @endif

                                @if ($diplome->statut_actuel === DiplomeStatut::VERIFIE_ETABLISSEMENT)
                                    <x-diplome-action :diplome="$diplome" action="transmettre_doyen" label="Transmettre au doyen" variant="btn-primary" />
                                @endif

                                @if ($diplome->statut_actuel === DiplomeStatut::ENVOYE_SCOLARITE)
                                    <x-diplome-action :diplome="$diplome" action="rendre_disponible" label="Rendre disponible" variant="btn-success" confirm="Confirmer la mise a disposition du diplome ?" />
                                @endif

                                @if ($diplome->statut_actuel === DiplomeStatut::PRET_RETRAIT)
                                    <x-diplome-action :diplome="$diplome" action="remettre_etudiant" label="Remettre à l'étudiant" variant="btn-dark" confirm="Confirmer la remise du diplôme à l'étudiant ?" />
                                @endif
                            @endif

                            @if (($context ?? null) === 'doyen')
                                @if ($diplome->statut_actuel === DiplomeStatut::ENVOYE_DOYEN)
                                    <x-diplome-reject-action :diplome="$diplome" />
                                    <x-diplome-action :diplome="$diplome" action="signer_doyen" label="Signe" variant="btn-success" />
                                @endif

                                @if ($diplome->statut_actuel === DiplomeStatut::SIGNE_DOYEN)
                                    <x-diplome-action :diplome="$diplome" action="transmettre_presidence" label="Transmettre a la presidence" variant="btn-primary" />
                                @endif
                            @endif

                            @if (($context ?? null) === 'agent_presidence')
                                @if ($diplome->statut_actuel === DiplomeStatut::ENVOYE_PRESIDENCE)
                                    <x-diplome-action :diplome="$diplome" action="recevoir_presidence" label="Diplome recu" variant="btn-info" />
                                @endif

                                @if ($diplome->statut_actuel === DiplomeStatut::RECEPTIONNE_PRESIDENCE)
                                    <x-diplome-reject-action :diplome="$diplome" />
                                    <x-diplome-action :diplome="$diplome" action="verifier_presidence" label="Verifie" variant="btn-success" />
                                @endif

                                @if ($diplome->statut_actuel === DiplomeStatut::SIGNE_PRESIDENT && $diplome->transmis_par_president_at)
                                    <x-diplome-action :diplome="$diplome" action="envoyer_scolarite" label="Envoyer a l'etablissement" variant="btn-primary" confirm="Confirmer l'envoi definitif a l'etablissement ?" />
                                @endif
                            @endif

                            @if (($context ?? null) === 'president')
                                @if ($diplome->statut_actuel === DiplomeStatut::ATTENTE_SIGNATURE_PRESIDENT)
                                    <x-diplome-action :diplome="$diplome" action="signer_president" label="Signe" variant="btn-success" />
                                @endif

                                @if ($diplome->statut_actuel === DiplomeStatut::SIGNE_PRESIDENT && ! $diplome->transmis_par_president_at)
                                    <x-diplome-action :diplome="$diplome" action="transmettre_agent_presidence" label="Transmettre" variant="btn-primary" />
                                @endif
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
