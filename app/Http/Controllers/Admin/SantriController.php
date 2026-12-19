<?php

namespace App\Http\Controllers\Admin;

use App\Exports\ArrayExport;
use App\Http\Controllers\Controller;
use App\Imports\SpreadsheetRows;
use App\Models\Santri;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Exception;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SantriController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate(['search' => ['nullable', 'string', 'max:100']]);
        $query = Santri::with(['waliMurid', 'ustadzPembina']);

        if ($request->filled('search')) {
            $search = $request->query('search');
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('nis', 'like', "%{$search}%");
            });
        }

        $santriList = $query->latest('id')->get();
        $santri = $santriList;

        return view('admin.santri.index', compact('santriList', 'santri'));
    }

    public function create(): View
    {
        Role::firstOrCreate(['name' => 'wali_murid', 'guard_name' => 'web']);
        $waliMuridList = User::role('wali_murid')->orderBy('name')->get();

        return view('admin.santri.create', compact('waliMuridList'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->save(new Santri, $this->validateSantri($request->all()));

        return redirect()->route('admin.santri.index')->with('success', 'Santri berhasil ditambahkan.');
    }

    public function show(int $id): View
    {
        $santri = Santri::with(['waliMurid', 'ustadzPembina'])->findOrFail($id);

        return view('admin.santri.show', compact('santri'));
    }

    public function edit(int $id): View
    {
        $santri = Santri::findOrFail($id);
        Role::firstOrCreate(['name' => 'wali_murid', 'guard_name' => 'web']);
        $waliMuridList = User::role('wali_murid')->orderBy('name')->get();

        return view('admin.santri.edit', compact('santri', 'waliMuridList'));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $santri = Santri::findOrFail($id);

        $this->save($santri, $this->validateSantri($request->all(), $santri));

        return redirect()->route('admin.santri.index')->with('success', 'Data santri berhasil diperbarui.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $santri = Santri::findOrFail($id);

        if ($reason = $santri->deletionBlockedReason()) {
            return redirect()->route('admin.santri.index')->with('error', $reason);
        }

        $santri->ustadzPembina()->detach();
        $santri->delete();

        return redirect()->route('admin.santri.index')->with('success', 'Santri berhasil dihapus.');
    }

    public function importTemplate(): BinaryFileResponse
    {
        return Excel::download(new ArrayExport([
            ['nama', 'nis', 'jenis_kelamin', 'tingkatan', 'kelas', 'tanggal_lahir', 'email_wali'],
            ['Ahmad Fauzi', '2026101', 'putra', 'tsanawiyah', '7', '2013-05-14', 'wali1@pptq.test'],
            ['Fatimah Azzahra', '2026102', 'putri', 'aliyah', '10', '2010-01-20', ''],
            ['Zaid bin Tsabit', '2026103', 'putra', 'takhassus', '', '', ''],
        ]), 'template-import-santri.xlsx');
    }

    /** Semua baris divalidasi dulu; jika ada satu saja yang salah, tidak ada yang disimpan. */
    public function import(Request $request): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:2048']]);

        $waliIds = User::whereHas('roles', fn ($q) => $q->where('name', 'wali_murid'))->pluck('id', 'email')
            ->mapWithKeys(fn ($id, $email) => [strtolower($email) => $id]);
        $valid = [];
        $errors = [];

        try {
            $rows = SpreadsheetRows::read($request->file('file'));
        } catch (Exception) {
            return back()->with('import_errors', ['Berkas tidak dapat dibaca. Pastikan berkas berformat Excel (.xlsx, .xls) atau CSV (.csv) dan tidak rusak.']);
        }

        foreach ($rows as $line => $row) {
            $email = strtolower((string) ($row['email_wali'] ?? ''));
            $input = [
                'nama' => $row['nama'] ?? null,
                'nis' => isset($row['nis']) ? (string) $row['nis'] : null,
                'jenis_kelamin' => strtolower((string) ($row['jenis_kelamin'] ?? '')),
                'tingkatan' => strtolower((string) ($row['tingkatan'] ?? '')),
                'kelas' => isset($row['kelas']) ? (string) $row['kelas'] : null,
                'tanggal_lahir' => SpreadsheetRows::date($row['tanggal_lahir'] ?? null),
                'wali_murid_id' => $email === '' ? null : ($waliIds[$email] ?? 0),
            ];

            try {
                $data = $this->validateSantri($input);
            } catch (ValidationException $e) {
                $errors[] = "Baris {$line}: ".implode(' ', $e->validator->errors()->all());

                continue;
            }

            if (isset($valid[$data['nis']])) {
                $errors[] = "Baris {$line}: NIS {$data['nis']} muncul lebih dari sekali di file.";
            }
            $valid[$data['nis']] = $data;
        }

        if ($errors || ! $valid) {
            return back()->with('import_errors', $errors ?: ['Berkas yang diunggah tidak berisi data santri.']);
        }

        DB::transaction(fn () => array_map(fn ($data) => $this->save(new Santri, $data), $valid));

        return redirect()->route('admin.santri.index')->with('success', count($valid).' santri berhasil diimport.');
    }

    private function save(Santri $santri, array $validated): void
    {
        $santri->fill($validated);
        if (! empty($validated['tanggal_lahir'])) {
            $tanggalLahir = Carbon::parse($validated['tanggal_lahir'])->toDateString();
            $santri->setRawAttributes(array_merge($santri->getAttributes(), ['tanggal_lahir' => $tanggalLahir]));
        }
        $santri->save();
    }

    /** Kelas wajib & dibatasi sesuai tingkatan; takhassus dan mahasiswa tanpa kelas. */
    private function validateSantri(array $data, ?Santri $santri = null): array
    {
        $kelas = Santri::KELAS[$data['tingkatan'] ?? ''] ?? null;

        return Validator::make($data, [
            'nama' => ['required', 'string', 'max:255', 'not_regex:/[0-9]/'],
            'nis' => ['required', 'string', 'max:50', 'regex:/^[0-9]+$/', Rule::unique('santri', 'nis')->ignore($santri?->id)],
            'jenis_kelamin' => ['required', Rule::in(array_keys(Santri::JENIS_KELAMIN))],
            'tingkatan' => ['required', Rule::in(array_keys(Santri::TINGKATAN))],
            'kelas' => $kelas ? ['required', Rule::in($kelas)] : ['exclude'],
            'wali_murid_id' => ['nullable', Rule::in(User::whereHas('roles', fn ($q) => $q->where('name', 'wali_murid'))->pluck('id'))],
            'tanggal_lahir' => ['nullable', 'date', 'before_or_equal:today'],
        ], [
            'nama.required' => 'Nama wajib diisi.',
            'nama.not_regex' => 'Nama santri tidak boleh mengandung angka.',
            'nis.required' => 'NIS wajib diisi.',
            'nis.regex' => 'NIS wajib berupa angka.',
            'nis.unique' => 'NIS sudah terdaftar.',
            'jenis_kelamin.required' => 'Putra/putri wajib dipilih.',
            'jenis_kelamin.in' => 'Jenis kelamin harus putra atau putri.',
            'tingkatan.required' => 'Tingkatan wajib dipilih.',
            'tingkatan.in' => 'Tingkatan harus tsanawiyah, aliyah, takhassus, atau mahasiswa.',
            'kelas.required' => 'Kelas wajib diisi.',
            'kelas.in' => 'Kelas tidak sesuai tingkatan ('.implode(', ', $kelas ?? []).').',
            'wali_murid_id.in' => 'Wali santri tidak ditemukan.',
            'tanggal_lahir.date' => 'Tanggal lahir tidak valid.',
            'tanggal_lahir.before_or_equal' => 'Tanggal lahir tidak boleh melebihi tanggal hari ini.',
        ])->validate() + ['kelas' => null];
    }
}
