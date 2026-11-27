<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    /**
     * Map role database ke label tampilan.
     */
    protected array $roleMap = [
        'admin' => 'Admin',
        'reviewer' => 'Petugas Pemeriksa',
        'applicant' => 'Pihak Pengaju',
    ];

    /**
     * Map label tampilan role ke database value.
     */
    protected array $reverseRoleMap = [
        'Admin' => 'admin',
        'Petugas Pemeriksa' => 'reviewer',
        'Pihak Pengaju' => 'applicant',
        'admin' => 'admin',
        'reviewer' => 'reviewer',
        'applicant' => 'applicant',
    ];

    /**
     * Tampilkan daftar seluruh pengguna sistem.
     */
    public function index(Request $request): Response
    {
        $users = User::latest()->get()->map(function (User $user) {
            $username = explode('@', $user->email)[0];
            $assigned = $user->getAssignedRoles();
            $displayRoles = array_map(fn ($r) => $this->roleMap[$r] ?? ucfirst($r), $assigned);
            $displayRole = $this->roleMap[$user->role] ?? ucfirst($user->role);
            
            return [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $username,
                'email' => $user->email,
                'role' => $displayRole,
                'raw_role' => $user->role,
                'roles' => $assigned,
                'display_roles' => $displayRoles,
                'status' => $user->status ?: 'Aktif',
                'created_at' => $user->created_at ? $user->created_at->translatedFormat('d M Y') : '-',
            ];
        });

        $stats = [
            'total_pengguna' => User::count(),
            'admin_count' => User::where('role', 'admin')->count(),
            'reviewer_count' => User::where('role', 'reviewer')->count(),
            'applicant_count' => User::where('role', 'applicant')->count(),
            'aktif_count' => User::where('status', '!=', 'Nonaktif')->count(),
            'nonaktif_count' => User::where('status', 'Nonaktif')->count(),
        ];

        return Inertia::render('admin/Pengguna', [
            'users' => $users,
            'stats' => $stats,
        ]);
    }

    /**
     * Tambah pengguna baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $inputEmail = strtolower(trim((string) $request->input('email', '')));
        $isBpsEmail = str_ends_with($inputEmail, '@bps.go.id');

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email',
            'role' => 'nullable|string|in:admin,reviewer,applicant,Admin,Petugas Pemeriksa,Pihak Pengaju',
            'roles' => 'nullable|array',
            'roles.*' => 'string|in:admin,reviewer,applicant,Admin,Petugas Pemeriksa,Pihak Pengaju',
            'password' => $isBpsEmail ? 'nullable|string|min:6' : 'required|string|min:6',
            'status' => 'nullable|string|in:Aktif,Nonaktif',
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar di sistem.',
            'password.required' => 'Password wajib diisi untuk akun non-BPS.',
            'password.min' => 'Password minimal harus 6 karakter.',
        ]);

        // Parsing multi-roles
        $inputRoles = $request->input('roles', []);
        $dbRoles = [];
        if (is_array($inputRoles) && !empty($inputRoles)) {
            foreach ($inputRoles as $r) {
                $dbVal = $this->reverseRoleMap[$r] ?? null;
                if ($dbVal && !in_array($dbVal, $dbRoles, true)) {
                    $dbRoles[] = $dbVal;
                }
            }
        }

        if (empty($dbRoles) && !empty($validated['role'])) {
            $dbRoles[] = $this->reverseRoleMap[$validated['role']] ?? 'applicant';
        }

        if (empty($dbRoles)) {
            $dbRoles = ['applicant'];
        }

        $activeRole = !empty($validated['role']) 
            ? ($this->reverseRoleMap[$validated['role']] ?? $dbRoles[0])
            : $dbRoles[0];

        if (!in_array($activeRole, $dbRoles, true)) {
            $activeRole = $dbRoles[0];
        }

        $rawPassword = !empty($validated['password']) ? $validated['password'] : Str::random(32);

        $newUser = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($rawPassword),
            'role' => $activeRole,
            'roles' => $dbRoles,
            'status' => $validated['status'] ?? 'Aktif',
        ]);

        $rolesDisplay = implode(', ', array_map(fn ($r) => $this->roleMap[$r] ?? $r, $dbRoles));

        AuditLogService::success(
            'Tambah Pengguna Baru',
            "Menambahkan pengguna baru \"{$validated['name']}\" ({$validated['email']}) dengan peran [{$rolesDisplay}]" . ($isBpsEmail ? " (Akun SSO BPS)." : ".")
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Pengguna {$validated['name']} berhasil ditambahkan dengan peran {$rolesDisplay}." . ($isBpsEmail ? " Pengguna dapat login langsung menggunakan akun SSO email BPS." : ""),
        ]);

        return back();
    }

    /**
     * Perbarui data pengguna.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users')->ignore($user->id),
            ],
            'role' => 'nullable|string|in:admin,reviewer,applicant,Admin,Petugas Pemeriksa,Pihak Pengaju',
            'roles' => 'nullable|array',
            'roles.*' => 'string|in:admin,reviewer,applicant,Admin,Petugas Pemeriksa,Pihak Pengaju',
            'password' => 'nullable|string|min:6',
            'status' => 'nullable|string|in:Aktif,Nonaktif',
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah digunakan oleh akun lain.',
            'password.min' => 'Password minimal harus 6 karakter.',
        ]);

        // Parsing multi-roles
        $inputRoles = $request->input('roles', []);
        $dbRoles = [];
        if (is_array($inputRoles) && !empty($inputRoles)) {
            foreach ($inputRoles as $r) {
                $dbVal = $this->reverseRoleMap[$r] ?? null;
                if ($dbVal && !in_array($dbVal, $dbRoles, true)) {
                    $dbRoles[] = $dbVal;
                }
            }
        }

        if (empty($dbRoles) && !empty($validated['role'])) {
            $dbRoles[] = $this->reverseRoleMap[$validated['role']] ?? $user->role;
        }

        if (empty($dbRoles)) {
            $dbRoles = $user->getAssignedRoles();
        }

        $activeRole = !empty($validated['role'])
            ? ($this->reverseRoleMap[$validated['role']] ?? $user->role)
            : $user->role;

        if (!in_array($activeRole, $dbRoles, true)) {
            $activeRole = $dbRoles[0];
        }

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->role = $activeRole;
        $user->roles = $dbRoles;
        if (!empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }
        if (isset($validated['status'])) {
            $user->status = $validated['status'];
        }
        $user->save();

        $rolesDisplay = implode(', ', array_map(fn ($r) => $this->roleMap[$r] ?? $r, $dbRoles));

        AuditLogService::info(
            'Pembaruan Data Pengguna',
            "Memperbarui profil pengguna \"{$user->name}\" ({$user->email}) dengan peran [{$rolesDisplay}]."
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Data pengguna {$user->name} berhasil diperbarui.",
        ]);

        return back();
    }

    /**
     * Ubah status aktif / nonaktif pengguna.
     */
    public function toggleStatus(User $user): RedirectResponse
    {
        if (auth()->id() === $user->id) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'Anda tidak dapat menonaktifkan akun Anda sendiri saat sedang login.',
            ]);
            return back();
        }

        $newStatus = ($user->status === 'Nonaktif') ? 'Aktif' : 'Nonaktif';
        $user->status = $newStatus;
        $user->save();

        AuditLogService::info(
            'Pengubahan Status Pengguna',
            "Mengubah status akun pengguna \"{$user->name}\" ({$user->email}) menjadi {$newStatus}."
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Status akun {$user->name} berhasil diubah menjadi {$newStatus}.",
        ]);

        return back();
    }

    /**
     * Hapus akun pengguna.
     */
    public function destroy(User $user): RedirectResponse
    {
        if (auth()->id() === $user->id) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'Anda tidak dapat menghapus akun Anda sendiri saat sedang login.',
            ]);
            return back();
        }

        $userName = $user->name;
        $userEmail = $user->email;
        $user->delete();

        AuditLogService::warning(
            'Penghapusan Pengguna',
            "Menghapus akun pengguna \"{$userName}\" ({$userEmail}) dari sistem."
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Pengguna {$userName} berhasil dihapus dari sistem.",
        ]);

        return back();
    }
}
