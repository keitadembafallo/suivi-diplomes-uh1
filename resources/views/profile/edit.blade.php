<x-app-layout>
    <x-slot name="header">
        <h1>Profil</h1>
    </x-slot>

    <div class="section-body profile-section-body">
        <div class="row">
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-body">
                        @include('profile.partials.update-password-form')
                    </div>
                </div>
            </div>
        </div>  
    </div>
</x-app-layout>
