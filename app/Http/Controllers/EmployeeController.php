<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class EmployeeController extends Controller
{
    public function index(Request $request)
    {
        $employees = User::where('role', '!=', 'owner')
            ->when($request->filled('q'), function ($query) use ($request) {
                $kata = $request->q;
                $query->where(function ($w) use ($kata) {
                    $w->where('name', 'like', "%{$kata}%")
                      ->orWhere('username', 'like', "%{$kata}%");
                });
            })
            ->orderBy('role', 'desc')
            ->orderBy('name')
            ->get();

        $supervisors = User::where('role', 'supervisor')->pluck('name', 'id');

        return view('employees.index', compact('employees', 'supervisors'));
    }

    public function create()
    {
        return view('employees.create', ['supervisors' => $this->daftarSupervisor()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);

        $user = new User();
        $this->isi($user, $data, $request);
        $user->save();

        return redirect()->route('employees.index')
            ->with('success', 'Karyawan berhasil ditambahkan.');
    }

    public function edit(User $user)
    {
        abort_if($user->role === 'owner', 404);

        return view('employees.edit', [
            'user' => $user,
            'supervisors' => $this->daftarSupervisor(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_if($user->role === 'owner', 404);

        $data = $this->validasi($request, $user->id);
        $this->isi($user, $data, $request);
        $user->save();

        return redirect()->route('employees.index')
            ->with('success', 'Data karyawan berhasil diperbarui.');
    }

    public function toggle(User $user): RedirectResponse
    {
        abort_if($user->role === 'owner', 404);

        $user->is_active = ! $user->is_active;
        $user->save();

        return back()->with('success', $user->is_active
            ? 'Akun ' . $user->name . ' diaktifkan.'
            : 'Akun ' . $user->name . ' dinonaktifkan.');
    }

    private function daftarSupervisor()
    {
        return User::where('role', 'supervisor')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    private function validasi(Request $request, ?int $id = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'alpha_dash', 'max:50', Rule::unique('users', 'username')->ignore($id)],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($id)],
            'role' => ['required', Rule::in(['supervisor', 'farmer'])],
            'supervisor_id' => ['nullable', 'required_if:role,farmer', Rule::exists('users', 'id')->where('role', 'supervisor')],
            'password' => [$id ? 'nullable' : 'required', 'string', 'min:8'],
        ], [
            'required' => ':attribute wajib diisi.',
            'required_if' => ':attribute wajib dipilih untuk peran Farmer.',
            'unique' => ':attribute sudah dipakai.',
            'min' => ':attribute minimal :min karakter.',
            'max' => ':attribute maksimal :max karakter.',
            'email' => 'Format :attribute tidak valid.',
            'alpha_dash' => ':attribute hanya boleh huruf, angka, strip, dan garis bawah.',
            'in' => ':attribute tidak valid.',
            'exists' => ':attribute tidak valid.',
        ], [
            'name' => 'Nama',
            'username' => 'Username',
            'email' => 'Email',
            'role' => 'Peran',
            'supervisor_id' => 'Supervisor',
            'password' => 'Password',
        ]);
    }

    private function isi(User $user, array $data, Request $request): void
    {
        $user->name = $data['name'];
        $user->username = $data['username'];
        $user->email = $data['email'];
        $user->role = $data['role'];
        $user->supervisor_id = $data['role'] === 'farmer' ? $data['supervisor_id'] : null;
        $user->is_active = $request->boolean('is_active');

        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }
    }
}