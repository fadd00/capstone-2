{{-- Tombol + dialog import Excel/CSV (popover native, tanpa JS). Param: $action, $template, $label, $columns --}}
<button type="button" popovertarget="import-dialog"
        class="inline-flex min-h-[42px] w-full items-center justify-center rounded-xl border border-emerald-700 bg-white px-3 py-2 text-center text-sm font-medium text-emerald-800 shadow-xs hover:bg-emerald-50 sm:w-auto">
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
        <a href="{{ $template }}" class="inline-flex min-h-[38px] items-center justify-center gap-1.5 rounded-lg border border-blue-200/90 bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-700 shadow-2xs transition-all duration-150 hover:border-blue-600 hover:bg-blue-600 hover:text-white">
            <svg class="h-3.5 w-3.5 shrink-0" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 3v12m0 0 4-4m-4 4-4-4M5 17v3h14v-3"/></svg>
            Unduh template Excel
        </a>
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
