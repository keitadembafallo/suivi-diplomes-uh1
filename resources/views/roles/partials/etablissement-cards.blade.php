@php
    $fallbackImages = [
        'assets/img/banner/1.png',
        'assets/img/banner/2.png',
        'assets/img/banner/3.png',
        'assets/img/banner/4.png',
    ];

    $etablissementImages = [
        'ENCG' => 'assets/img/encg.jpg',
        'FST' => 'assets/img/FST.png',
        'FEG' => 'assets/img/feg.png',
        'FSJP' => 'assets/img/fsjp.png',
    ];
    $preservedFilters = request()->only([
        'statut',
        'statuts',
        'annee',
        'type_diplome',
        'transmis_president',
        'without_history',
        'late_correction',
    ]);
@endphp

@if ($etablissements->isEmpty())
    <div class="alert alert-light mb-0">Aucun établissement rattaché.</div>
@else
    <div class="row">
        @foreach ($etablissements as $etablissement)
            @php
                $image = $etablissementImages[$etablissement->abreviation] ?? $fallbackImages[$loop->index % count($fallbackImages)];
            @endphp
            <div class="col-xl-6 col-12">
                <article class="card etablissement-card">
                    <a href="{{ route($routeName, array_merge(['etablissement' => $etablissement], $preservedFilters)) }}" class="etablissement-card-link">
                        <div class="etablissement-card-image" style="background-image: url('{{ asset($image) }}')"></div>
                        <div class="etablissement-card-content">
                            <div class="etablissement-card-meta">
                                <span class="etablissement-card-code">{{ $etablissement->abreviation }}</span>
                            </div>

                            <div class="etablissement-card-title">
                                <h5>{{ $etablissement->nom }}</h5>
                            </div>

                            <div class="etablissement-card-action">
                                <span>Choisir</span>
                                <i class="fas fa-arrow-right"></i>
                            </div>
                        </div>
                    </a>
                    @if (isset($exportContext))
                        <div class="card-footer bg-white border-top-0 pt-0">
                            @include('exports.partials.actions', [
                                'context' => $exportContext,
                                'etablissementId' => $etablissement->id,
                                'exportActionId' => 'etablissement-'.$etablissement->id,
                            ])
                        </div>
                    @endif
                </article>
            </div>
        @endforeach
    </div>
@endif

@once
    @push('styles')
        <style>
            .etablissement-card {
                border: 1px solid #e5eaf3;
                border-radius: 8px;
                height: 210px;
                overflow: hidden;
                transition: border-color .2s ease, box-shadow .2s ease, transform .2s ease;
            }

            .etablissement-card:hover {
                border-color: #cbd5e7;
                transform: translateY(-3px);
                box-shadow: 0 14px 34px rgba(20, 32, 56, .11);
            }

            .etablissement-card-link {
                color: inherit;
                display: grid;
                grid-template-columns: 180px minmax(0, 1fr);
                height: 100%;
                text-decoration: none;
            }

            .etablissement-card-image {
                background-position: center;
                background-size: cover;
                height: 100%;
                position: relative;
            }

            .etablissement-card-image::after {
                background: linear-gradient(90deg, rgba(10, 22, 45, .08), rgba(10, 22, 45, .18));
                content: "";
                inset: 0;
                position: absolute;
            }

            .etablissement-card-content {
                background: #ffffff;
                display: flex;
                flex-direction: column;
                justify-content: space-between;
                min-width: 0;
                padding: 18px 22px;
            }

            .etablissement-card-meta {
                align-items: center;
                display: flex;
                flex-wrap: wrap;
                gap: 10px;
            }

            .etablissement-card-code {
                color: #0f5c95;
                font-size: 12px;
                font-weight: 800;
                letter-spacing: .06em;
                text-transform: uppercase;
            }

            .etablissement-card-title h5 {
                color: #17213a;
                font-size: 18px;
                font-weight: 800;
                line-height: 1.35;
                margin: 14px 0;
                min-height: 72px;
            }

            .etablissement-card-action {
                align-items: center;
                color: #6777ef;
                display: inline-flex;
                font-size: 13px;
                font-weight: 800;
                gap: 8px;
                justify-content: flex-start;
            }

            .etablissement-card-action i {
                font-size: 12px;
                transition: transform .2s ease;
            }

            .etablissement-card:hover .etablissement-card-action i {
                transform: translateX(3px);
            }

            @media (max-width: 767.98px) {
                .etablissement-card {
                    height: auto;
                }

                .etablissement-card-link {
                    grid-template-columns: 1fr;
                }

                .etablissement-card-image {
                    height: 138px;
                }

                .etablissement-card-content {
                    padding: 18px;
                }

                .etablissement-card-title h5 {
                    min-height: 0;
                }
            }
        </style>
    @endpush
@endonce
