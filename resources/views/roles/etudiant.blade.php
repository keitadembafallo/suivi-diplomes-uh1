<x-app-layout>
    <x-slot name="header">
        <h1>Espace étudiant</h1>
    </x-slot>

    <div class="section-body">
        @if ($diplomes->isEmpty())
            <div class="alert alert-light">Aucun diplôme disponible pour le moment.</div>
        @elseif ($diplomes->count() === 1)
            <h2 class="section-title">Historique du diplôme</h2>
            @include('diplomes.partials.history', [
                'diplome' => $diplomes->first(),
                'showReturn' => false,
            ])
        @else
            <div class="row">
                @foreach ($diplomes as $diplome)
                    @include('diplomes.partials.student-card', [
                        'diplome' => $diplome,
                        'inlineHistory' => true,
                        'active' => $loop->first,
                    ])
                @endforeach
            </div>

            @php
                $selectedDiplome = $diplomes->first();
                $selectedMeta = trim(($selectedDiplome->annee_obtention ?: 'Année non renseignée').' · '.($selectedDiplome->etablissement?->nom ?? 'Non renseigné'));
            @endphp

            <div class="student-selected-diplome" data-student-selected-summary>
                <span>Diplôme sélectionné</span>
                <strong data-student-selected-label>{{ $selectedDiplome->type_diplome }}</strong>
                <small data-student-selected-meta>{{ $selectedMeta }}</small>
            </div>

            <div class="student-diplome-histories">
                @foreach ($diplomes as $diplome)
                    <section id="student-diplome-history-{{ $diplome->id }}"
                             class="student-diplome-history {{ $loop->first ? '' : 'd-none' }}"
                             data-student-diplome-history>
                        @include('diplomes.partials.history', [
                            'diplome' => $diplome,
                            'showReturn' => false,
                        ])
                    </section>
                @endforeach
            </div>
        @endif
    </div>

    @if ($diplomes->count() > 1)
        @push('scripts')
            <script>
                $(function () {
                    $('[data-student-diplome-trigger]').on('click', function () {
                        var target = $(this).data('target');
                        var label = $(this).data('label');
                        var meta = $(this).data('meta');

                        $('[data-student-diplome-history]').addClass('d-none');
                        $(target).removeClass('d-none');

                        $('[data-student-diplome-trigger]')
                            .removeClass('btn-primary')
                            .addClass('btn-outline-primary')
                            .closest('.diplome-student-card')
                            .removeClass('is-selected')
                            .find('[data-student-selected-badge]')
                            .addClass('d-none');

                        $(this)
                            .removeClass('btn-outline-primary')
                            .addClass('btn-primary')
                            .closest('.diplome-student-card')
                            .addClass('is-selected')
                            .find('[data-student-selected-badge]')
                            .removeClass('d-none');

                        $('[data-student-selected-label]').text(label);
                        $('[data-student-selected-meta]').text(meta);
                    });
                });
            </script>
        @endpush
    @endif
</x-app-layout>
