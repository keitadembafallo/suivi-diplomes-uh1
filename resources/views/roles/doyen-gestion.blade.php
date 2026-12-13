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
                <h4>Diplômes à signer</h4>
                @if ($etablissement)
                    <div class="card-header-action text-muted">{{ $etablissement->nom }}</div>
                @endif
            </div>
            <div class="card-body">
                @include('diplomes.partials.table', [
                    'context' => 'doyen',
                    'tableId' => 'diplomes-doyen-table',
                    'ajaxUrl' => route('diplomes.datatable', 'doyen'),
                ])
            </div>
        </div>
    </div>
</x-app-layout>
