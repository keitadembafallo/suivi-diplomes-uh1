<x-app-layout>
    <x-slot name="header">
        <h1>Tous les diplômes</h1>
    </x-slot>

    <div class="section-body">
        <div class="card">
            <div class="card-header">
                <div>
                    <h4>Liste globale des diplômes</h4>
                    <span class="text-muted">Tous les établissements, toutes les universités et tous les statuts</span>
                </div>
            </div>
            <div class="card-body">
                @include('diplomes.partials.table', [
                    'context' => 'supadmyn',
                    'tableId' => 'diplomes-supadmyn-table',
                    'ajaxUrl' => route('diplomes.datatable', 'supadmyn'),
                ])
            </div>
        </div>
    </div>
</x-app-layout>
