<x-app-layout>
    @php
        $roleOptions = [
            'etudiant' => 'Etudiant',
            'agent_scolarite' => 'Agent scolarite',
            'doyen' => 'Doyen',
            'agent_presidence' => 'Agent presidence',
            'president' => 'President',
            'supadmyn' => 'Supadmyn',
        ];
        $filiereOptions = \App\Models\Etudiant::query()->distinct()->orderBy('filiere')->pluck('filiere');
        $initialFilters = [
            'role' => request()->query('role', ''),
            'statut_compte' => request()->query('statut_compte', ''),
            'filiere' => request()->query('filiere', ''),
            'assignment_missing' => request()->query('assignment_missing', ''),
            'search' => request()->query('search', ''),
        ];
    @endphp

    <x-slot name="header">
        <h1>Gestion des utilisateurs</h1>
    </x-slot>

    @include('partials.datatables-assets')

    <div class="section-body">
        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif

        <div class="card">
            <div class="card-header">
                <h4>Comptes utilisateurs</h4>
                <div class="card-header-action">
                    <a href="{{ route('exports.excel', ['resource' => 'users', 'context' => 'supadmyn']) }}" class="btn btn-outline-success mr-2" data-users-export-link>
                        <i class="fas fa-file-excel mr-1"></i> Exporter utilisateurs
                    </a>
                    <a href="{{ route('admin.users.create') }}" class="btn btn-primary" data-users-return-link>Creer un utilisateur</a>
                </div>
            </div>
            <div class="card-body border-bottom">
                <div class="datatable-filter-toolbar">
                    <div class="row">
                        <div class="col-lg-3 col-md-6 col-12 mb-2">
                            <label for="users-filter-role" class="small text-muted font-weight-bold mb-1">Role</label>
                            <select id="users-filter-role" class="form-control form-control-sm" data-user-filter>
                                <option value="">Tous les roles</option>
                                @foreach ($roleOptions as $role => $label)
                                    <option value="{{ $role }}" @selected($initialFilters['role'] === $role)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-lg-3 col-md-6 col-12 mb-2">
                            <label for="users-filter-statut" class="small text-muted font-weight-bold mb-1">Statut du compte</label>
                            <select id="users-filter-statut" class="form-control form-control-sm" data-user-filter>
                                <option value="">Tous les statuts</option>
                                <option value="1" @selected($initialFilters['statut_compte'] === '1')>Actif</option>
                                <option value="0" @selected($initialFilters['statut_compte'] === '0')>Inactif</option>
                            </select>
                        </div>
                        <div class="col-lg-3 col-md-6 col-12 mb-2">
                            <label for="users-filter-filiere" class="small text-muted font-weight-bold mb-1">Filiere</label>
                            <select id="users-filter-filiere" class="form-control form-control-sm" data-user-filter>
                                <option value="">Toutes les filieres</option>
                                @foreach ($filiereOptions as $filiere)
                                    <option value="{{ $filiere }}" @selected($initialFilters['filiere'] === $filiere)>{{ $filiere }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-lg-3 col-md-6 col-12 mb-2">
                            <label for="users-filter-affectation" class="small text-muted font-weight-bold mb-1">Affectation</label>
                            <select id="users-filter-affectation" class="form-control form-control-sm" data-user-filter>
                                <option value="">Toutes les affectations</option>
                                <option value="1" @selected($initialFilters['assignment_missing'] === '1')>Affectation manquante</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table id="users-table" class="table table-striped mb-0 w-100">
                        <thead>
                            <tr>
                                <th>Nom</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Statut</th>
                                <th>Date creation</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            $(function () {
                var usersTable = $('#users-table').DataTable({
                    processing: true,
                    serverSide: true,
                    ajax: {
                        url: '{{ route('admin.users.datatable') }}',
                        data: function (data) {
                            data.role = $('#users-filter-role').val();
                            data.statut_compte = $('#users-filter-statut').val();
                            data.filiere = $('#users-filter-filiere').val();
                            data.assignment_missing = $('#users-filter-affectation').val();
                        }
                    },
                    order: [[2, 'asc'], [0, 'asc']],
                    search: {
                        search: @json($initialFilters['search'])
                    },
                    language: window.vdduDataTableLanguage,
                    columns: [
                        { data: 'full_name', name: 'full_name' },
                        { data: 'email', name: 'email' },
                        { data: 'role', name: 'role' },
                        { data: 'statut_compte', name: 'statut_compte' },
                        { data: 'created_at', name: 'created_at', visible: false, searchable: false },
                        { data: 'actions', name: 'actions', orderable: false, searchable: false, className: 'text-right' }
                    ]
                });

                $('[data-user-filter]').on('change', function () {
                    updateUsersUrl();
                    updateUsersExportLink();
                    usersTable.draw();
                });

                function activeUserExportFilters() {
                    var filters = {
                        role: $('#users-filter-role').val(),
                        statut_compte: $('#users-filter-statut').val(),
                        filiere: $('#users-filter-filiere').val(),
                        assignment_missing: $('#users-filter-affectation').val(),
                        search: usersTable.search()
                    };

                    Object.keys(filters).forEach(function (filterName) {
                        if (filters[filterName] === null || filters[filterName] === '') {
                            delete filters[filterName];
                        }
                    });

                    return filters;
                }

                function filteredUsersUrl() {
                    var url = new URL(window.location.href);
                    var filters = activeUserExportFilters();

                    ['role', 'statut_compte', 'filiere', 'assignment_missing', 'search'].forEach(function (filterName) {
                        url.searchParams.delete(filterName);
                    });

                    Object.keys(filters).forEach(function (filterName) {
                        url.searchParams.set(filterName, filters[filterName]);
                    });

                    return url.pathname + url.search;
                }

                function updateUsersUrl() {
                    window.history.replaceState({}, '', filteredUsersUrl());
                }

                function updateUsersExportLink() {
                    var url = new URL('{{ route('exports.excel', ['resource' => 'users', 'context' => 'supadmyn']) }}', window.location.origin);
                    var filters = activeUserExportFilters();

                    Object.keys(filters).forEach(function (filterName) {
                        url.searchParams.set(filterName, filters[filterName]);
                    });

                    $('[data-users-export-link]').attr('href', url.pathname + url.search);
                }

                function updateUserActionReturns() {
                    var returnUrl = filteredUsersUrl();

                    $('[data-users-return-link]').each(function () {
                        var url = new URL($(this).attr('href'), window.location.origin);

                        url.searchParams.set('return_url', returnUrl);
                        $(this).attr('href', url.pathname + url.search);
                    });

                    $('#users-table').find('[name="return_url"]').val(returnUrl);
                }

                window.vdduUsersReturnUrlForForm = function () {
                    return filteredUsersUrl();
                };

                usersTable.on('search.dt draw.dt', function () {
                    updateUsersUrl();
                    updateUsersExportLink();
                    updateUserActionReturns();
                });

                $('#users-table').on('submit', 'form', function () {
                    $(this).find('[name="return_url"]').val(filteredUsersUrl());
                });

                updateUsersUrl();
                updateUsersExportLink();
                updateUserActionReturns();
            });
        </script>
    @endpush
</x-app-layout>
