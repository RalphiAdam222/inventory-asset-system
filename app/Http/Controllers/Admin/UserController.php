<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        $users = User::withCount(['assignedAssets', 'loans'])
            ->orderBy('name')
            ->paginate(15);

        return view('admin.users.index', compact('users'));
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'role' => ['required', 'in:'.User::ROLE_USER.','.User::ROLE_STAFF.','.User::ROLE_ADMIN],
        ]);

        if ($user->id === $request->user()->id && $data['role'] !== User::ROLE_ADMIN) {
            return back()->withErrors(['role' => 'Anda tidak bisa menurunkan peran akun Anda sendiri.']);
        }

        $user->update(['role' => $data['role']]);

        return back()->with('status', "Peran {$user->name} diubah menjadi {$data['role']}.");
    }
}
