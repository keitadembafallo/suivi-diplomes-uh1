<x-app-layout>
    <x-slot name="header">
        <div class="detail-page-header">
            <div class="detail-page-title">
                <h1>Historique du diplome</h1>
            </div>
            <a href="{{ $diplomeListUrl }}" class="btn btn-outline-secondary detail-back-button">
                <i class="fas fa-arrow-left mr-1"></i> Retour
            </a>
        </div>
    </x-slot>

    <div class="section-body">
        @include('diplomes.partials.history', [
            'diplome' => $diplome,
            'diplomeListUrl' => $diplomeListUrl,
            'showReturn' => false,
        ])
    </div>
</x-app-layout>
