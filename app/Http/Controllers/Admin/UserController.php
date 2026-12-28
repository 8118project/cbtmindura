<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\User;
use App\Services\SimpleExcelService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $authUser = $request->user();

        $query = User::with('classroom')->orderBy('role')->orderBy('name');

        if (! $authUser->isSuperAdmin()) {
            $query->where('role', User::ROLE_USER);
        } elseif ($request->filled('role')) {
            $query->where('role', $request->string('role'));
        }

        if ($request->filled('classroom_id')) {
            $query->where('classroom_id', $request->integer('classroom_id'));
        }

        if ($request->filled('search')) {
            $search = trim($request->string('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query->paginate(20)->withQueryString();
        $classrooms = Classroom::where('is_active', true)->orderBy('grade_level')->orderBy('name')->get();

        return view('admin.users.index', compact('users', 'classrooms'));
    }

    public function store(Request $request): RedirectResponse
    {
        $authUser = $request->user();
        $allowedRoles = $authUser->isSuperAdmin()
            ? [User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN, User::ROLE_USER]
            : [User::ROLE_USER];

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'username' => ['required', 'string', 'max:50', 'unique:users,username'],
            'email' => ['nullable', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:4'],
            'role' => ['required', Rule::in($allowedRoles)],
            'classroom_id' => ['nullable', 'exists:classrooms,id'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        User::create([
            'name' => $data['name'],
            'username' => trim($data['username']),
            'email' => $data['email'] ?: null,
            'password' => Hash::make($data['password']),
            'role' => $data['role'],
            'classroom_id' => $data['role'] === User::ROLE_USER ? ($data['classroom_id'] ?? null) : null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $authUser = $request->user();
        if (! $authUser->isSuperAdmin() && ! $user->isStudent()) {
            abort(403, 'Hanya Super Admin yang dapat mengubah akun Admin/Super Admin.');
        }

        $allowedRoles = $authUser->isSuperAdmin()
            ? [User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN, User::ROLE_USER]
            : [User::ROLE_USER];

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'username' => ['required', 'string', 'max:50', 'unique:users,username,'.$user->id],
            'email' => ['nullable', 'email', 'max:150', 'unique:users,email,'.$user->id],
            'password' => ['nullable', 'string', 'min:4'],
            'role' => ['required', Rule::in($allowedRoles)],
            'classroom_id' => ['nullable', 'exists:classrooms,id'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $payload = [
            'name' => $data['name'],
            'username' => trim($data['username']),
            'email' => $data['email'] ?: null,
            'role' => $data['role'],
            'classroom_id' => $data['role'] === User::ROLE_USER ? ($data['classroom_id'] ?? null) : null,
            'is_active' => $request->boolean('is_active'),
        ];

        if (! empty($data['password'])) {
            $payload['password'] = Hash::make($data['password']);
        }

        $user->update($payload);

        return back()->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $authUser = $request->user();
        if ($user->id === $authUser->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        if (! $authUser->isSuperAdmin() && ! $user->isStudent()) {
            abort(403, 'Hanya Super Admin yang dapat menghapus akun Admin/Super Admin.');
        }

        $user->delete();

        return back()->with('success', 'Pengguna berhasil dihapus.');
    }

    public function downloadTemplate(Request $request, SimpleExcelService $excel): Response
    {
        $rows = [
            ['nama', 'username', 'password', 'kelas', 'role', 'email'],
            ['Budi Santoso', '2026101', '123456', 'Kelas 6A', 'siswa', ''],
            ['Aisyah Putri', '2026102', '123456', 'Kelas 6A', 'siswa', ''],
            ['Rizal Pratama', '2026103', '123456', 'Kelas 6B', 'siswa', ''],
        ];

        $format = strtolower((string) $request->query('format', 'xlsx'));
        if ($format === 'csv') {
            $csv = "\xEF\xBB\xBF";
            foreach ($rows as $row) {
                $csv .= implode(',', array_map(fn ($v) => '"'.str_replace('"', '""', $v).'"', $row))."\r\n";
            }

            return response($csv, 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="template-pengguna-min2jepara.csv"',
            ]);
        }

        $binary = $excel->buildXlsx($rows);

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="template-pengguna-min2jepara.xlsx"',
        ]);
    }

    public function import(Request $request, SimpleExcelService $excel): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:5120'],
            'default_classroom_id' => ['nullable', 'exists:classrooms,id'],
            'update_existing' => ['nullable', 'boolean'],
        ], [
            'file.required' => 'Pilih file Excel (.xlsx) atau CSV terlebih dahulu.',
        ]);

        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension());
        if (! in_array($ext, ['xlsx', 'csv', 'txt'], true)) {
            return back()->with('error', 'Format file harus .xlsx atau .csv.');
        }

        try {
            $rows = $excel->readRows($file->getRealPath(), $ext);
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal membaca file: '.$e->getMessage());
        }

        if (count($rows) < 2) {
            return back()->with('error', 'File kosong atau hanya berisi baris judul.');
        }

        // Map header columns flexibly
        $header = array_map(fn ($h) => strtolower(trim((string) $h)), $rows[0]);
        $colIdx = [
            'nama' => $this->findColumn($header, ['nama', 'name', 'nama lengkap', 'nama siswa']),
            'username' => $this->findColumn($header, ['username', 'nisn', 'nis', 'nisn/username', 'nip']),
            'password' => $this->findColumn($header, ['password', 'sandi', 'pass']),
            'kelas' => $this->findColumn($header, ['kelas', 'rombel', 'classroom']),
            'role' => $this->findColumn($header, ['role', 'peran', 'level']),
            'email' => $this->findColumn($header, ['email', 'surel']),
        ];

        if ($colIdx['nama'] === null || $colIdx['username'] === null) {
            return back()->with('error', 'Kolom wajib "nama" dan "username" (atau "nisn") tidak ditemukan pada baris pertama.');
        }

        $authUser = $request->user();
        $defaultClassroomId = $request->integer('default_classroom_id') ?: null;
        $updateExisting = $request->boolean('update_existing');

        $classroomsMap = Classroom::all()->keyBy(fn ($c) => strtolower(trim($c->name)));

        $created = 0;
        $updated = 0;
        $skipped = 0;

        foreach (array_slice($rows, 1) as $row) {
            $name = trim((string) ($row[$colIdx['nama']] ?? ''));
            $username = trim((string) ($row[$colIdx['username']] ?? ''));

            if ($name === '' || $username === '') {
                $skipped++;

                continue;
            }

            $rawPassword = $colIdx['password'] !== null ? trim((string) ($row[$colIdx['password']] ?? '')) : '';
            $rawKelas = $colIdx['kelas'] !== null ? trim((string) ($row[$colIdx['kelas']] ?? '')) : '';
            $rawRole = $colIdx['role'] !== null ? strtolower(trim((string) ($row[$colIdx['role']] ?? ''))) : '';
            $rawEmail = $colIdx['email'] !== null ? trim((string) ($row[$colIdx['email']] ?? '')) : '';

            // Resolve role (only Super Admin can assign admin/super_admin)
            $role = User::ROLE_USER;
            if ($authUser->isSuperAdmin()) {
                if (in_array($rawRole, ['super_admin', 'superadmin', 'super admin'], true)) {
                    $role = User::ROLE_SUPER_ADMIN;
                } elseif (in_array($rawRole, ['admin', 'guru'], true)) {
                    $role = User::ROLE_ADMIN;
                }
            }

            // Resolve classroom (auto-create if provided and not yet in DB)
            $classroomId = null;
            if ($role === User::ROLE_USER) {
                if ($rawKelas !== '') {
                    $key = strtolower($rawKelas);
                    if (! $classroomsMap->has($key)) {
                        preg_match('/(\d)/', $rawKelas, $gm);
                        $gradeLevel = isset($gm[1]) ? max(1, min(6, (int) $gm[1])) : 1;
                        $newCls = Classroom::create([
                            'name' => $rawKelas,
                            'grade_level' => $gradeLevel,
                            'academic_year' => '2026/2027',
                            'is_active' => true,
                        ]);
                        $classroomsMap->put($key, $newCls);
                    }
                    $classroomId = $classroomsMap->get($key)->id;
                } else {
                    $classroomId = $defaultClassroomId;
                }
            }

            $email = filter_var($rawEmail, FILTER_VALIDATE_EMAIL) ? $rawEmail : null;
            $existing = User::where('username', $username)->first();

            if ($existing) {
                if (! $updateExisting || (! $authUser->isSuperAdmin() && ! $existing->isStudent())) {
                    $skipped++;

                    continue;
                }

                $payload = [
                    'name' => $name,
                    'role' => $role,
                    'classroom_id' => $classroomId,
                    'is_active' => true,
                ];
                if ($rawPassword !== '') {
                    $payload['password'] = Hash::make($rawPassword);
                }
                if ($email && ! User::where('email', $email)->where('id', '!=', $existing->id)->exists()) {
                    $payload['email'] = $email;
                }

                $existing->update($payload);
                $updated++;

                continue;
            }

            if ($email && User::where('email', $email)->exists()) {
                $email = null;
            }

            User::create([
                'name' => $name,
                'username' => $username,
                'email' => $email,
                'password' => Hash::make($rawPassword !== '' ? $rawPassword : '123456'),
                'role' => $role,
                'classroom_id' => $classroomId,
                'is_active' => true,
            ]);
            $created++;
        }

        return back()->with('success', "Import pengguna selesai! Ditambahkan: {$created}, Diperbarui: {$updated}, Dilewati: {$skipped}.");
    }

    /**
     * @param  array<int, string>  $header
     * @param  array<int, string>  $aliases
     */
    private function findColumn(array $header, array $aliases): ?int
    {
        foreach ($header as $idx => $col) {
            if (in_array($col, $aliases, true)) {
                return $idx;
            }
        }

        return null;
    }
}
