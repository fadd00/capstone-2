{{-- Tombol + dialog import Excel/CSV (popover native, tanpa JS). Param: $action, $template, $label, $columns --}}
<button type="button" popovertarget="import-dialog"
        class="px-4 py-2 bg-white text-emerald-800 border border-emerald-700 rounded-md hover:bg-emerald-50 text-sm font-medium">
    Import Excel
</button>

<dialog id="import-dialog" popover class="app-dialog w-full sm:!max-w-lg" aria-labelledby="import-dialog-title">
    <form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="p-6 space-y-4 text-sm">
        @csrf
        <div class="flex items-start justify-between gap-4">
            <h2 id="import-dialog-title" class="text-base font-semibold text-gray-900">Import Data {{ $label }}</h2>
            <button type="button" popovertarget="import-dialog" popovertargetaction="hide" aria-label="Tutup dialog"
                    class="p-1 rounded-lg text-slate-500 hover:text-slate-800 hover:bg-slate-100">
                <svg class="h-4 w-4" aria-hidden="true" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
        <p class="text-gray-600">
            Kolom: <span class="font-mono text-xs">{{ $columns }}</span>.
            Semua baris diperiksa dulu; jika ada yang salah, tidak ada data yang disimpan.
        </p>
        <a href="{{ $template }}" class="inline-block font-medium text-blue-700 hover:text-blue-900 underline">Unduh template Excel</a>
        <div>
            <label for="import-file" class="block font-medium text-gray-700">File Excel atau CSV</label>
            <input id="import-file" type="file" name="file" accept=".xlsx,.xls,.csv" required class="mt-1 block w-full text-sm">
        </div>
        <div class="flex justify-end gap-3 pt-2">
            <button type="button" popovertarget="import-dialog" popovertargetaction="hide"
                    class="px-4 py-2 text-sm font-medium text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-slate-50">Batal</button>
            <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-emerald-700 rounded-xl hover:bg-emerald-800">Import</button>
        </div>
    </form>
</dialog>
