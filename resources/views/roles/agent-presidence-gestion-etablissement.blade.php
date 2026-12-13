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
                <h4>{{ $etablissement->nom }}</h4>
                <div class="card-header-action">
                    <a href="{{ route('role.agent-presidence.gestion') }}" class="btn btn-sm btn-light">Changer d'établissement</a>
                </div>
            </div>
            <div class="card-body">
                @include('diplomes.partials.table', [
                    'context' => 'agent_presidence',
                    'tableId' => 'diplomes-agent-presidence-table',
                    'ajaxUrl' => route('diplomes.datatable', [
                        'context' => 'agent_presidence',
                        'etablissement_id' => $etablissement->id,
                    ]),
                ])
            </div>
        </div>
    </div>
</x-app-layout>
