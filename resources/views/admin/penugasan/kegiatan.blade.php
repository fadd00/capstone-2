<x-app-layout title="Penugasan Kegiatan Ustadz">
    <x-slot name="header">
        <h1 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Penugasan Kegiatan Ustadz') }}
        </h1>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if(session('success'))
                <div role="status" aria-live="polite" class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg text-sm">
                    <p class="font-semibold">{{ session('success') }}</p>
                    @if(session('assignment_ustadz_name'))
                        <p class="mt-1">Ustadz: {{ session('assignment_ustadz_name') }}</p>
                        <p>Kegiatan:</p>
                        @if(session('assignment_kegiatan_names'))
                            <ul class="list-disc ps-5">
                                @foreach(session('assignment_kegiatan_names') as $kegiatanName)
                                    <li>{{ $kegiatanName }}</li>
                                @endforeach
                            </ul>
                        @else
                            <p>Tidak ada kegiatan yang ditugaskan.</p>
                        @endif
                    @endif
                </div>
            @endif
            @if($errors->any())
                <div role="alert" aria-live="assertive" class="p-4 bg-red-50 border border-red-200 text-red-800 rounded-lg text-sm">
                    <p class="font-semibold">Penugasan belum disimpan. Periksa kembali input berikut:</p>
                    <ul class="list-disc ps-5 mt-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="bg-white p-6 shadow-sm border border-gray-200 sm:rounded-lg">
                <div class="responsive-table-wrapper" tabindex="0" role="region" aria-labelledby="penugasan-kegiatan-caption">
                    <table class="responsive-table min-w-full divide-y divide-gray-200 text-sm">
                        <caption id="penugasan-kegiatan-caption" class="sr-only">Penugasan kegiatan pondok per ustadz</caption>
                        <thead class="bg-gray-50">
                            <tr>
                                <th scope="col" class="px-6 py-3 text-left font-medium text-gray-600 uppercase text-xs">Ustadz Pengampu</th>
                                <th scope="col" class="px-6 py-3 text-left font-medium text-gray-600 uppercase text-xs">Kegiatan Ditugaskan</th>
                                <th scope="col" class="px-6 py-3 text-center font-medium text-gray-600 uppercase text-xs">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @forelse($ustadzList as $ustadz)
                                <tr class="{{ (int) $updatedUstadzId === $ustadz->id ? 'bg-blue-50 ring-2 ring-inset ring-blue-200' : '' }}">
                                    <td data-label="Ustadz Pengampu" class="px-6 py-4 whitespace-nowrap font-medium text-gray-900 align-top">
                                        {{ $ustadz->name }}
                                        <p class="text-xs text-gray-500">{{ $ustadz->email }}</p>
                                    </td>
                                    <td data-label="Kegiatan Ditugaskan" class="px-6 py-4 text-gray-600 align-top">
                                        <form id="form-kegiatan-{{ $ustadz->id }}" method="POST" action="{{ route('admin.penugasan-kegiatan.update', $ustadz->id) }}">
                                            @csrf
                                            @method('PUT')
                                            <fieldset>
                                                <legend class="sr-only">Kegiatan untuk {{ $ustadz->name }}</legend>
                                                <div class="grid grid-cols-1 md:grid-cols-2 gap-2 text-start">
                                                    @foreach($kegiatanList as $kegiatan)
                                                        <label for="keg-{{ $ustadz->id }}-{{ $kegiatan->id }}" class="relative block cursor-pointer text-sm focus-within:ring-2 focus-within:ring-blue-500">
                                                            <input id="keg-{{ $ustadz->id }}-{{ $kegiatan->id }}"
                                                                   type="checkbox"
                                                                   name="kegiatan_ids[]"
                                                                   value="{{ $kegiatan->id }}"
                                                                   {{ $ustadz->kegiatanPondok->contains($kegiatan->id) ? 'checked' : '' }}
                                                                   class="peer sr-only">
                                                            <span class="flex min-h-11 items-center rounded-lg border border-gray-200 bg-white px-3 py-2 text-gray-700 transition hover:border-blue-400 hover:bg-blue-50 peer-checked:border-blue-700 peer-checked:bg-blue-50 peer-checked:font-semibold peer-checked:text-blue-900">
                                                                {{ $kegiatan->nama_kegiatan }} ({{ strtoupper($kegiatan->tingkatan) }})
                                                            </span>
                                                            <svg class="absolute right-3 top-1/2 hidden h-5 w-5 -translate-y-1/2 text-blue-700 peer-checked:block" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                                <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.78-9.97a.75.75 0 0 0-1.06-1.06l-3.47 3.47-1.47-1.47a.75.75 0 0 0-1.06 1.06l2 2a.75.75 0 0 0 1.06 0l4-4Z" clip-rule="evenodd" />
                                                            </svg>
                                                        </label>
                                                    @endforeach
                                                </div>
                                            </fieldset>
                                        </form>
                                    </td>
                                    <td data-label="Aksi" class="px-6 py-4 whitespace-nowrap text-center justify-center align-top">
                                        <button type="submit" form="form-kegiatan-{{ $ustadz->id }}" class="px-4 py-2 bg-emerald-700 text-white rounded-md hover:bg-emerald-800 text-xs font-medium">
                                            Simpan Penugasan <span class="sr-only">{{ $ustadz->name }}</span>
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-6 py-4 text-center text-gray-500">Belum ada data ustadz.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
