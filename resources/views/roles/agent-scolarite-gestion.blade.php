<x-app-layout>
    <x-slot name="header">
        <h1>Gestion des diplômes</h1>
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
                <h4>Diplômes actifs</h4>
                @if ($etablissement)
                    <div class="card-header-action text-muted">{{ $etablissement->nom }}</div>
                @endif
            </div>
            <div class="card-body">
                @include('diplomes.partials.table', [
                    'context' => 'agent_scolarite',
                    'tableId' => 'diplomes-agent-scolarite-table',
                    'ajaxUrl' => route('diplomes.datatable', 'agent_scolarite'),
                ])
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h4>Diplômes remis à l'étudiant</h4>
                <div class="card-header-action">
                    <button type="button"
                            class="btn btn-sm btn-secondary text-dark collapsed"
                            data-toggle-recovered-diplomes
                            aria-expanded="false"
                            aria-controls="diplomes-remis-etudiant">
                        Afficher
                    </button>
                </div>
            </div>
            <div id="diplomes-remis-etudiant" class="d-none">
                <div class="card-body">
                    @include('diplomes.partials.table', [
                        'context' => 'agent_scolarite_archives',
                        'tableId' => 'diplomes-agent-scolarite-archives-table',
                        'ajaxUrl' => route('diplomes.datatable', 'agent_scolarite_archives'),
                    ])
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            $(function () {
                var $archives = $('#diplomes-remis-etudiant');
                var $toggle = $('[data-toggle-recovered-diplomes]');

                $toggle.on('click', function () {
                    var shouldShow = $archives.hasClass('d-none');

                    $archives.toggleClass('d-none', !shouldShow);
                    $toggle
                        .toggleClass('collapsed', !shouldShow)
                        .attr('aria-expanded', shouldShow ? 'true' : 'false')
                        .text(shouldShow ? 'Masquer' : 'Afficher');

                    if (shouldShow && $.fn.dataTable) {
                        setTimeout(function () {
                            $.fn.dataTable
                                .tables({ visible: true, api: true })
                                .columns.adjust();
                        }, 50);
                    }
                });
            });
        </script>
    @endpush
</x-app-layout>
