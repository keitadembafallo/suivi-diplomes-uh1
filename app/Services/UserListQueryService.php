<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class UserListQueryService
{
    public function filteredFor(Request $request): Builder
    {
        return $this->applySearch(
            $this->applyFilters($this->baseQuery(), $request),
            $request
        );
    }

    public function datatableQuery(Request $request): Builder
    {
        return $this->applyFilters($this->baseQuery(), $request);
    }

    public function applyFilters(Builder $query, Request $request): Builder
    {
        return $query
            ->when($request->filled('role'), fn (Builder $query) => $query->where('users.role', $request->string('role')->toString()))
            ->when($request->filled('statut_compte'), function (Builder $query) use ($request): void {
                $query->where('users.statut_compte', $request->boolean('statut_compte'));
            })
            ->when($request->filled('filiere'), fn (Builder $query) => $query->where('user_etudiants.filiere', $request->string('filiere')->toString()))
            ->when($request->boolean('assignment_missing'), function (Builder $query): void {
                $query->where(function (Builder $query): void {
                    $query->where(fn (Builder $query) => $query->where('users.role', 'doyen')->whereDoesntHave('etablissementDirige'))
                        ->orWhere(fn (Builder $query) => $query->where('users.role', 'agent_scolarite')->whereDoesntHave('etablissementScolarite'))
                        ->orWhere(fn (Builder $query) => $query->where('users.role', 'president')->whereDoesntHave('universitePresidee'))
                        ->orWhere(fn (Builder $query) => $query->where('users.role', 'agent_presidence')->whereDoesntHave('universiteAgentPresidence'));
                });
            });
    }

    private function baseQuery(): Builder
    {
        return User::query()
            ->leftJoin('etudiants as user_etudiants', 'user_etudiants.user_id', '=', 'users.id')
            ->select('users.*');
    }

    private function applySearch(Builder $query, Request $request): Builder
    {
        $keyword = $request->string('search')->trim()->toString();

        if ($keyword === '') {
            return $query;
        }

        return $query->where(function (Builder $query) use ($keyword): void {
            $query->where('users.firstname', 'like', "%{$keyword}%")
                ->orWhere('users.name', 'like', "%{$keyword}%")
                ->orWhere('users.email', 'like', "%{$keyword}%")
                ->orWhere('users.role', 'like', "%{$keyword}%");
        });
    }
}
