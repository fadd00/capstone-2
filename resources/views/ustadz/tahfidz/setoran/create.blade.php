<x-app-layout title="Input Setoran Hafalan Baru">
    <x-slot name="header">
        <h1 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Input Setoran Hafalan Baru (Ziyadah)') }}
        </h1>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm border border-gray-200 sm:rounded-lg p-6">
                @if ($errors->any())
                    <div role="alert" class="mb-6 p-4 bg-red-50 border border-red-200 text-red-700 rounded-lg text-sm">
                        <ul class="list-disc pl-5 space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('ustadz.setoran-hafalan.store') }}" class="space-y-4">
                    @csrf

                    <div>
                        <label for="santri_id" class="block text-sm font-medium text-gray-700">Santri Binaan <span aria-hidden="true" class="text-red-600">*</span></label>
                        <select name="santri_id" id="santri_id" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 text-sm">
                            <option value="">-- Pilih Santri Binaan --</option>
                            @foreach($santriBinaan as $santri)
                                <option value="{{ $santri->id }}" {{ old('santri_id') == $santri->id ? 'selected' : '' }}>
                                    {{ $santri->nama }} (NIS: {{ $santri->nis }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="tanggal" class="block text-sm font-medium text-gray-700">Tanggal Setoran <span aria-hidden="true" class="text-red-600">*</span></label>
                        <input type="date" name="tanggal" id="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 text-sm">
                    </div>

                    @include('ustadz.tahfidz._surat-ayat')

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="nilai" class="block text-sm font-medium text-gray-700">Nilai (0.00 - 100.00)</label>
                            <input type="number" inputmode="decimal" step="0.01" min="0" max="100" name="nilai" id="nilai" value="{{ old('nilai') }}" placeholder="Contoh: 92.50" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 text-sm">
                        </div>

                        <div class="flex items-center pt-6">
                            <label for="status_selesai" class="relative block cursor-pointer">
                                <input id="status_selesai" type="checkbox" name="status_selesai" value="1" {{ old('status_selesai') ? 'checked' : '' }} class="peer sr-only">
                                <span class="flex min-h-11 items-center rounded-lg border border-slate-200 bg-slate-50/70 px-4 py-2 pe-12 text-sm font-medium text-slate-600 transition-all duration-150 hover:border-blue-300 hover:bg-blue-50/30 peer-checked:border-blue-600 peer-checked:bg-gradient-to-r peer-checked:from-blue-50 peer-checked:to-indigo-50/80 peer-checked:text-blue-950 peer-checked:ring-1 peer-checked:ring-blue-600/20 peer-checked:font-semibold peer-focus-visible:ring-2 peer-focus-visible:ring-blue-500">Tuntas / Selesai Target</span>
                                <span aria-hidden="true" class="absolute right-4 top-1/2 h-5 w-5 -translate-y-1/2 rounded-full border border-slate-300 bg-white transition-all duration-150 peer-checked:hidden"></span>
                                <svg class="absolute right-4 top-1/2 hidden h-5 w-5 -translate-y-1/2 rounded-full bg-blue-600 p-1 text-white shadow-sm peer-checked:block" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M16.704 5.29a1 1 0 0 1 .006 1.414l-7.07 7.13a1 1 0 0 1-1.42.006l-3.93-3.87a1 1 0 1 1 1.404-1.426l3.22 3.17 6.376-6.43a1 1 0 0 1 1.414.006Z" clip-rule="evenodd" />
                                </svg>
                            </label>
                        </div>
                    </div>

                    <div>
                        <label for="catatan" class="block text-sm font-medium text-gray-700">Catatan Evaluasi / Makhraj / Tajwid</label>
                        <textarea name="catatan" id="catatan" rows="3" placeholder="Catatan evaluasi ustadz..." class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 text-sm">{{ old('catatan') }}</textarea>
                    </div>

                    <div class="flex justify-end space-x-3 pt-4 border-t">
                        <a href="{{ route('ustadz.setoran-hafalan.index') }}" class="px-4 py-2 border border-gray-300 text-gray-700 rounded-md text-sm hover:bg-gray-50">Batal</a>
                        <button type="submit" class="px-4 py-2 bg-emerald-700 text-white rounded-md text-sm font-semibold hover:bg-emerald-800">Simpan Setoran</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
