<x-app-layout>
    <x-slot name="header">
        <h1>Gestion des diplomes</h1>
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
                <h4>{{ $etablissement->nom }}</h4>
                <div class="card-header-action">
                    <a href="{{ route('role.president.gestion') }}" class="btn btn-sm btn-light">Changer d'etablissement</a>
                </div>
            </div>
            <div class="card-body">
                @include('diplomes.partials.table', [
                    'context' => 'president',
                    'tableId' => 'diplomes-president-table',
                    'ajaxUrl' => route('diplomes.datatable', [
                        'context' => 'president',
                        'etablissement_id' => $etablissement->id,
                    ]),
                ])
            </div>
        </div>
    </div>
</x-app-layout>
