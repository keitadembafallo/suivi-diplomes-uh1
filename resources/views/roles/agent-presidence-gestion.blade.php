<x-app-layout>
    <x-slot name="header">
        <h1>Gestion par établissement</h1>
    </x-slot>

    <div class="section-body">
        <div class="card">
            <div class="card-header">
                <h4>Établissements rattachés</h4>
                <div class="card-header-action">
                    @if ($universite)
                        <span class="text-muted mr-3">{{ $universite->nom }}</span>
                        @include('exports.partials.actions', [
                            'context' => 'agent_presidence',
                            'exportActionId' => 'agent-presidence-universite',
                            'class' => 'd-inline-flex',
                        ])
                    @endif
                </div>
            </div>
            <div class="card-body">
                @include('roles.partials.etablissement-cards', [
                    'etablissements' => $etablissements,
                    'routeName' => 'role.agent-presidence.gestion.etablissement',
                ])
            </div>
        </div>
    </div>
</x-app-layout>
