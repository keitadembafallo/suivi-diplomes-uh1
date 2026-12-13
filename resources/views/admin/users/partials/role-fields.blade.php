@php
    $currentRole = old('role', $user->role ?? 'etudiant');
@endphp

<div class="role-fields" data-role-panel="etudiant">
    <h6 class="mb-3">Informations etudiant</h6>
    <div class="row">
        <div class="form-group col-md-6">
            <x-input-label for="CNE" :value="__('CNE')" />
            <x-text-input id="CNE" class="form-control" type="text" name="CNE" :value="old('CNE', $user->etudiant->CNE ?? null)" data-required="true" />
            <x-input-error :messages="$errors->get('CNE')" class="mt-2" />
        </div>

        <div class="form-group col-md-6">
            <x-input-label for="CIN" :value="__('CIN')" />
            <x-text-input id="CIN" class="form-control" type="text" name="CIN" :value="old('CIN', $user->etudiant->CIN ?? null)" data-required="true" />
            <x-input-error :messages="$errors->get('CIN')" class="mt-2" />
        </div>

        <div class="form-group col-md-6">
            <x-input-label for="sexe" :value="__('Sexe')" />
            <select id="sexe" name="sexe" class="form-control" data-required="true">
                @foreach (['Masculin', 'Feminin'] as $sexe)
                    <option value="{{ $sexe }}" @selected(old('sexe', $user->etudiant->sexe ?? null) === $sexe)>
                        {{ $sexe }}
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('sexe')" class="mt-2" />
        </div>

        <div class="form-group col-md-6">
            <x-input-label for="situation_familiale" :value="__('Situation familiale')" />
            <x-text-input id="situation_familiale" class="form-control" type="text" name="situation_familiale" :value="old('situation_familiale', $user->etudiant->situation_familiale ?? null)" />
            <x-input-error :messages="$errors->get('situation_familiale')" class="mt-2" />
        </div>

        <div class="form-group col-md-6">
            <x-input-label for="code_apogee" :value="__('Code Apogee')" />
            <x-text-input id="code_apogee" class="form-control" type="text" name="code_apogee" :value="old('code_apogee', $user->etudiant->code_apogee ?? null)" data-required="true" />
            <x-input-error :messages="$errors->get('code_apogee')" class="mt-2" />
        </div>

        <div class="form-group col-md-6">
            <x-input-label for="date_naissance" :value="__('Date de naissance')" />
            <x-text-input id="date_naissance" class="form-control" type="date" name="date_naissance" :value="old('date_naissance', $user->etudiant->date_naissance ?? null)" data-required="true" />
            <x-input-error :messages="$errors->get('date_naissance')" class="mt-2" />
        </div>

        <div class="form-group col-md-6">
            <x-input-label for="pays_naissance" :value="__('Pays de naissance')" />
            <x-text-input id="pays_naissance" class="form-control" type="text" name="pays_naissance" :value="old('pays_naissance', $user->etudiant->pays_naissance ?? null)" data-required="true" />
            <x-input-error :messages="$errors->get('pays_naissance')" class="mt-2" />
        </div>

        <div class="form-group col-md-6">
            <x-input-label for="nationalite" :value="__('Nationalite')" />
            <x-text-input id="nationalite" class="form-control" type="text" name="nationalite" :value="old('nationalite', $user->etudiant->nationalite ?? null)" data-required="true" />
            <x-input-error :messages="$errors->get('nationalite')" class="mt-2" />
        </div>

        <div class="form-group col-md-6">
            <x-input-label for="filiere" :value="__('Filiere')" />
            <x-text-input id="filiere" class="form-control" type="text" name="filiere" :value="old('filiere', $user->etudiant->filiere ?? null)" data-required="true" />
            <x-input-error :messages="$errors->get('filiere')" class="mt-2" />
        </div>

        <div class="form-group col-md-6">
            <x-input-label for="date_inscription" :value="__('Date inscription')" />
            <x-text-input id="date_inscription" class="form-control" type="date" name="date_inscription" :value="old('date_inscription', $user->etudiant->date_inscription ?? null)" data-required="true" />
            <x-input-error :messages="$errors->get('date_inscription')" class="mt-2" />
        </div>

        <div class="form-group col-md-6">
            <x-input-label for="niveau_etude_actuel" :value="__('Niveau actuel')" />
            <x-text-input id="niveau_etude_actuel" class="form-control" type="text" name="niveau_etude_actuel" :value="old('niveau_etude_actuel', $user->etudiant->niveau_etude_actuel ?? null)" data-required="true" />
            <x-input-error :messages="$errors->get('niveau_etude_actuel')" class="mt-2" />
        </div>

        <div class="form-group col-md-6">
            <x-input-label for="photo" :value="__('Photo')" />
            <x-text-input id="photo" class="form-control" type="text" name="photo" :value="old('photo', $user->etudiant->photo ?? null)" />
            <x-input-error :messages="$errors->get('photo')" class="mt-2" />
        </div>

        <div class="form-group col-md-12">
            <x-input-label for="adresse" :value="__('Adresse')" />
            <textarea id="adresse" name="adresse" rows="3" class="form-control" data-required="true">{{ old('adresse', $user->etudiant->adresse ?? null) }}</textarea>
            <x-input-error :messages="$errors->get('adresse')" class="mt-2" />
        </div>
    </div>
</div>

<div class="role-fields" data-role-panel="doyen agent_scolarite">
    <h6 class="mb-3">Affectation a un etablissement</h6>
    <div class="form-group">
        <x-input-label for="etablissement_id" :value="__('Etablissement')" />
        <select id="etablissement_id" name="etablissement_id" class="form-control" data-required="true">
            <option value="">Choisir un etablissement</option>
            @foreach ($etablissements as $etablissement)
                <option value="{{ $etablissement->id }}" @selected((int) old('etablissement_id', $assignedEtablissement->id ?? 0) === $etablissement->id)>
                    {{ $etablissement->nom }} ({{ $etablissement->abreviation }})
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('etablissement_id')" class="mt-2" />
    </div>
</div>

<div class="role-fields" data-role-panel="president agent_presidence">
    <h6 class="mb-3">Affectation a une universite</h6>
    <div class="form-group">
        <x-input-label for="universite_id" :value="__('Universite')" />
        <select id="universite_id" name="universite_id" class="form-control" data-required="true">
            <option value="">Choisir une universite</option>
            @foreach ($universites as $universite)
                <option value="{{ $universite->id }}" @selected((int) old('universite_id', $assignedUniversite->id ?? 0) === $universite->id)>
                    {{ $universite->nom }} ({{ $universite->abreviation }})
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('universite_id')" class="mt-2" />
    </div>
</div>

@push('scripts')
    <script>
        $(function () {
            function refreshRoleFields() {
                var role = $('#role').val();

                $('.role-fields').each(function () {
                    var $panel = $(this);
                    var roles = ($panel.data('role-panel') || '').split(' ');
                    var visible = roles.indexOf(role) !== -1;

                    $panel.toggle(visible);
                    $panel.find('[data-required="true"]').prop('required', visible);
                });
            }

            $('#role').on('change', refreshRoleFields);
            refreshRoleFields();
        });
    </script>
@endpush
