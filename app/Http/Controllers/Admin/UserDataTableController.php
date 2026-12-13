<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\UserListQueryService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class UserDataTableController extends Controller
{
    public function __construct(private readonly UserListQueryService $users)
    {
    }

    public function __invoke(Request $request): JsonResponse
    {
        abort_unless($request->user()?->role === 'supadmyn', 403);

        $users = $this->users->datatableQuery($request);

        return DataTables::eloquent($users)
            ->addColumn('full_name', fn (User $user) => view('admin.users.partials.name-cell', [
                'user' => $user,
            ])->render())
            ->editColumn('role', fn (User $user) => str_replace('_', ' ', $user->role))
            ->editColumn('statut_compte', fn (User $user) => view('admin.users.partials.status-cell', [
                'user' => $user,
            ])->render())
            ->addColumn('actions', fn (User $user) => view('admin.users.partials.datatable-actions', [
                'managedUser' => $user,
            ])->render())
            ->filterColumn('full_name', function (Builder $query, string $keyword): void {
                $query->where(function (Builder $query) use ($keyword): void {
                    $query->where('firstname', 'like', "%{$keyword}%")
                        ->orWhere('name', 'like', "%{$keyword}%");
                });
            })
            ->orderColumn('full_name', function (Builder $query, string $order): void {
                $query->orderBy('firstname', $order)->orderBy('name', $order);
            })
            ->rawColumns(['full_name', 'statut_compte', 'actions'])
            ->toJson();
    }
}
