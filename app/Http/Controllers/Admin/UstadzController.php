<?php

namespace App\Http\Controllers\Admin;

use App\Exports\ArrayExport;
use App\Http\Controllers\Controller;
use App\Imports\SpreadsheetRows;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class UstadzController extends Controller
{
    public function index(): View
    {
        Role::firstOrCreate(['name' => 'ustadz', 'guard_name' => 'web']);
        $ustadzList = User::role('ustadz')->latest('id')->get();
        $ustadz = $ustadzList;

        return view('admin.ustadz.index', compact('ustadzList', 'ustadz'));
    }

    public function create(): View
    {
        return view('admin.ustadz.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'confirmed', 'min:6'],
        ]);

        Role::firstOrCreate(['name' => 'ustadz', 'guard_name' => 'web']);
        $ustadz = User::create($validated);
        $ustadz->assignRole('ustadz');

        return redirect()->route('admin.ustadz.index')->with('success', 'Akun ustadz berhasil dibuat.');
    }

    public function show(int $id): View
    {
        Role::firstOrCreate(['name' => 'ustadz', 'guard_name' => 'web']);
        $ustadz = User::role('ustadz')->with('santriBinaan')->findOrFail($id);

        return view('admin.ustadz.show', compact('ustadz'));
    }

    public function edit(int $id): View
    {
        Role::firstOrCreate(['name' => 'ustadz', 'guard_name' => 'web']);
        $ustadz = User::role('ustadz')->findOrFail($id);

        return view('admin.ustadz.edit', compact('ustadz'));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        Role::firstOrCreate(['name' => 'ustadz', 'guard_name' => 'web']);
        $ustadz = User::role('ustadz')->findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($ustadz->id)],
            'password' => ['nullable', 'string', 'confirmed', 'min:6'],
        ]);

        if (empty($validated['password'])) {
            unset($validated['password']);
        }

        $ustadz->update($validated);

        return redirect()->route('admin.ustadz.index')->with('success', 'Data ustadz berhasil diperbarui.');
    }

    public function destroy(int $id): RedirectResponse
    {
        Role::firstOrCreate(['name' => 'ustadz', 'guard_name' => 'web']);
        $ustadz = User::role('ustadz')->findOrFail($id);

        if ($reason = $ustadz->deletionBlockedReason()) {
            return redirect()->route('admin.ustadz.index')->with('error', $reason);
        }

        $ustadz->santriBinaan()->detach();
        $ustadz->delete();

        return redirect()->route('admin.ustadz.index')->with('success', 'Akun ustadz berhasil dihapus.');
    }

    public function importTemplate(): BinaryFileResponse
    {
        return Excel::download(new ArrayExport([
            ['nama', 'email', 'password'],
            ['Ustadz Abdullah', 'abdullah@pptq.test', 'rahasia123'],
        ]), 'template-import-ustadz.xlsx');
    }

    /** Semua baris divalidasi dulu; jika ada satu saja yang salah, tidak ada yang disimpan. */
    public function import(Request $request): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:2048']]);

        $valid = [];
        $errors = [];

        try {
            $rows = SpreadsheetRows::read($request->file('file'));
        } catch (\PhpOffice\PhpSpreadsheet\Exception) {
            return back()->with('import_errors', ['Berkas tidak dapat dibaca. Pastikan berkas berformat Excel (.xlsx, .xls) atau CSV (.csv) dan tidak rusak.']);
        }

        foreach ($rows as $line => $row) {
            $validator = Validator::make([
                'name' => $row['nama'] ?? null,
                'email' => strtolower((string) ($row['email'] ?? '')),
                'password' => isset($row['password']) ? (string) $row['password'] : null,
            ], [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255', 'unique:users,email'],
                'password' => ['required', 'string', 'min:6'],
            ], [
                'name.required' => 'Nama wajib diisi.',
                'email.required' => 'Email wajib diisi.',
                'email.email' => 'Format email tidak valid.',
                'email.unique' => 'Email sudah terdaftar.',
                'password.required' => 'Kata sandi wajib diisi.',
                'password.min' => 'Kata sandi minimal 6 karakter.',
            ]);

            if ($validator->fails()) {
                $errors[] = "Baris {$line}: ".implode(' ', $validator->errors()->all());

                continue;
            }

            $data = $validator->validated();
            if (isset($valid[$data['email']])) {
                $errors[] = "Baris {$line}: Email {$data['email']} tertulis lebih dari sekali di dalam berkas.";
            }
            $valid[$data['email']] = $data;
        }

        if ($errors || ! $valid) {
            return back()->with('import_errors', $errors ?: ['Berkas yang diunggah tidak berisi data ustadz.']);
        }

        Role::firstOrCreate(['name' => 'ustadz', 'guard_name' => 'web']);
        DB::transaction(fn () => array_map(fn ($data) => User::create($data)->assignRole('ustadz'), $valid));

        return redirect()->route('admin.ustadz.index')->with('success', count($valid).' ustadz berhasil diimport.');
    }
}
