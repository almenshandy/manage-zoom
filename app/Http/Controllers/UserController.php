<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::orderBy('name', 'asc');

        // Default status adalah 'active' jika tidak ada filter status yang dikirim
        $status = $request->input('status', 'active');

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        } // jika 'all', jangan batasi query

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('departemen', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        $users = $query->paginate(15)->withQueryString();

        return view('users.index', compact('users', 'status'));
    }

    public function create()
    {
        return view('users.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:100', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', 'in:1,2'],
            'jabatan' => ['nullable', 'string', 'max:100'],
            'departemen' => ['nullable', 'string', 'max:100'],
            'no_hp' => ['nullable', 'string', 'max:20'],
        ]);

        $validated['password'] = Hash::make($validated['password']);
        User::create($validated);

        return redirect()->route('users.index')->with('success', 'Pengguna baru berhasil ditambahkan.');
    }

    public function edit(User $user)
    {
        return view('users.edit', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:100', Rule::unique('users')->ignore($user->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:6'],
            'role' => ['required', 'in:1,2'],
            'is_active' => ['required', 'in:0,1'],
            'jabatan' => ['nullable', 'string', 'max:100'],
            'departemen' => ['nullable', 'string', 'max:100'],
            'no_hp' => ['nullable', 'string', 'max:20'],
        ]);

        if (! empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $user->update($validated);

        return redirect()->route('users.index')->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function updateRole(Request $request, User $user)
    {
        $request->validate([
            'role' => ['required', 'in:1,2'],
        ]);

        if ($user->id === auth()->id() && (int) $request->role !== 1) {
            return back()->with('error', 'Anda tidak dapat menurunkan hak akses akun Anda sendiri.');
        }

        $user->update(['role' => $request->role]);

        return back()->with('success', "Role {$user->name} berhasil diperbarui.");
    }

    public function toggleStatus(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $user->update(['is_active' => ! $user->is_active]);

        $statusStr = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Akun pengguna {$user->name} berhasil {$statusStr}.");
    }

    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $user->delete();

        return redirect()->route('users.index')->with('success', 'Pengguna berhasil dihapus.');
    }

    public function destroyInactiveEmployees(): RedirectResponse
    {
        $inactiveEmployees = User::query()
            ->where('is_active', false)
            ->where('role', '!=', 1);

        $deleted = (clone $inactiveEmployees)->whereDoesntHave('bookings')->delete();
        $protected = $inactiveEmployees->whereHas('bookings')->count();

        return redirect()->route('users.index', ['status' => 'inactive'])->with(
            'success',
            "{$deleted} karyawan tidak aktif berhasil dihapus. {$protected} karyawan memiliki riwayat booking dan dipertahankan."
        );
    }

    /**
     * Preview sinkronisasi karyawan dari database eksternal LSP
     */
    public function syncPreview(Request $request)
    {
        $validated = $request->validate([
            'after_id' => ['sometimes', 'integer', 'min:0'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:40'],
        ]);
        $afterId = $validated['after_id'] ?? 0;
        $limit = $validated['limit'] ?? 10;

        try {
            $karyawanList = DB::connection('lsp')
                ->table('karyawan')
                ->select('id', 'nama_lengkap', 'username', 'jabatan', 'departemen', 'email', 'no_hp', 'active', 'password_text')
                ->where('active', 1)
                ->where('id', '>', $afterId)
                ->orderBy('id', 'asc')
                ->limit($limit + 1)
                ->get();
        } catch (\Throwable $e) {
            if ($request->wantsJson()) {
                return response()->json(['error' => 'Gagal terhubung ke database LSP: '.$e->getMessage()], 500);
            }

            return redirect()->route('users.index')->with('error', 'Gagal terhubung ke database LSP: '.$e->getMessage());
        }

        $hasMore = $karyawanList->count() > $limit;
        $karyawanList = $karyawanList->take($limit);
        $previewData = [];

        foreach ($karyawanList as $k) {
            $username = trim($k->username ?? '');
            if (! $username) {
                continue;
            }

            $email = $this->syncEmail($k, $username);
            $profile = $this->syncProfile($k, $username);
            $existing = $this->findSyncUser($username, $email);
            $needsUpdate = $existing && $this->syncChanges($existing, $profile, $k->password_text) !== [];

            $previewData[] = [
                'id' => $k->id,
                'name' => $profile['name'],
                'username' => $username,
                'email' => $email,
                'jabatan' => $profile['jabatan'],
                'departemen' => $profile['departemen'],
                'no_hp' => $profile['no_hp'],
                'active' => $profile['is_active'],
                'is_existing' => $existing !== null,
                'needs_update' => $needsUpdate,
            ];
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'data' => $previewData,
                'next_after_id' => $hasMore ? $karyawanList->last()->id : null,
                'summary' => [
                    'total' => count($previewData),
                    'new' => collect($previewData)->where('is_existing', false)->count(),
                    'existing' => collect($previewData)->where('is_existing', true)->count(),
                    'needs_update' => collect($previewData)->where('needs_update', true)->count(),
                ],
            ]);
        }

        return redirect()->route('users.index');
    }

    /**
     * Eksekusi penarikan karyawan dari database eksternal LSP
     */
    public function syncExecute(Request $request)
    {
        $selectedIds = $request->validate(['selected_ids' => ['required', 'array'], 'selected_ids.*' => ['required', 'integer'], 'mode' => ['sometimes', 'in:skip,update']])['selected_ids'];
        $mode = $request->input('mode', 'skip'); // 'skip' or 'update'

        if (empty($selectedIds)) {
            return redirect()->route('users.index')->with('error', 'Pilih minimal satu data pengguna untuk ditarik.');
        }

        try {
            $karyawanList = DB::connection('lsp')
                ->table('karyawan')
                ->where('active', 1)
                ->whereIn('id', $selectedIds)
                ->get();
        } catch (\Throwable $e) {
            if ($request->expectsJson()) {
                report($e);

                return response()->json(['message' => 'Gagal membaca database LSP.'], 503);
            }

            return redirect()->route('users.index')->with('error', 'Gagal membaca database LSP: '.$e->getMessage());
        }

        $insertedCount = 0;
        $updatedCount = 0;

        foreach ($karyawanList as $k) {
            $username = trim($k->username ?? '');
            if (! $username) {
                continue;
            }

            $email = $this->syncEmail($k, $username);
            $userData = $this->syncProfile($k, $username);
            $existing = $this->findSyncUser($username, $email);

            if ($existing) {
                if ($mode === 'update') {
                    $changes = $this->syncChanges($existing, $userData, $k->password_text);
                    if ($changes !== []) {
                        if (array_key_exists('password', $changes)) {
                            $changes['password'] = Hash::make($changes['password']);
                        }

                        $existing->update($changes);
                        $updatedCount++;
                    }
                }
            } else {
                $userData['role'] = 2;
                $userData['username'] = $username;
                $userData['email'] = $email;
                $userData['password'] = Hash::make((string) $k->password_text !== '' ? $k->password_text : 'password123');
                User::create($userData);
                $insertedCount++;
            }
        }

        if ($request->expectsJson()) {
            return response()->json(['inserted' => $insertedCount, 'updated' => $updatedCount]);
        }

        return redirect()->route('users.index')->with(
            'success',
            "Sinkronisasi Karyawan selesai! Berhasil menambahkan {$insertedCount} pengguna baru dan memperbarui {$updatedCount} data lama."
        );
    }

    private function syncEmail(object $employee, string $username): string
    {
        return trim($employee->email ?? '') ?: strtolower($username).'@qhrm.institusi.ac.id';
    }

    /**
     * @return array{name: string, jabatan: string, departemen: string, no_hp: string, is_active: bool}
     */
    private function syncProfile(object $employee, string $username): array
    {
        return [
            'name' => trim($employee->nama_lengkap ?? $username),
            'jabatan' => trim($employee->jabatan ?? ''),
            'departemen' => trim($employee->departemen ?? ''),
            'no_hp' => trim($employee->no_hp ?? ''),
            'is_active' => (string) ($employee->active ?? '1') === '1',
        ];
    }

    private function findSyncUser(string $username, string $email): ?User
    {
        return User::where('username', $username)->orWhere('email', $email)->first();
    }

    /**
     * @param  array{name: string, jabatan: string, departemen: string, no_hp: string, is_active: bool}  $profile
     * @return array<string, string|bool>
     */
    private function syncChanges(User $user, array $profile, ?string $password): array
    {
        $changes = [];

        foreach ($profile as $field => $value) {
            $current = $field === 'is_active' ? $user->$field : trim((string) $user->$field);
            if ($current !== $value) {
                $changes[$field] = $value;
            }
        }

        if ($password !== null && $password !== '' && ! $this->syncPasswordMatches($user, $password)) {
            $changes['password'] = $password;
        }

        return $changes;
    }

    private function syncPasswordMatches(User $user, string $password): bool
    {
        $passwordHash = (string) $user->password;
        $key = 'lsp-sync-password:'.hash_hmac(
            'sha256',
            serialize([$user->id, $passwordHash, $password]),
            (string) config('app.key'),
        );

        return Cache::remember($key, now()->addDays(7), fn (): bool => password_verify($password, $passwordHash));
    }
}
