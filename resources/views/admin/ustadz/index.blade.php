<x-app-layout title="Data Ustadz">
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h1 class="min-w-0 max-w-full overflow-x-auto whitespace-nowrap font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Data Ustadz') }}
            </h1>
            <div class="grid grid-cols-2 gap-2.5 sm:flex sm:items-center">
                @include('admin._import', ['label' => 'Ustadz', 'action' => route('admin.ustadz.import'), 'template' => route('admin.ustadz.import.template'), 'columns' => 'nama, email, password'])
                <a href="{{ route('admin.ustadz.create') }}" class="inline-flex min-h-[42px] w-full items-center justify-center rounded-xl bg-emerald-700 px-3 py-2 text-center text-sm font-medium text-white shadow-xs hover:bg-emerald-800 sm:w-auto">
                    + Tambah Ustadz
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if(session('success'))
                <div role="status" aria-live="polite" class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg text-sm">{{ session('success') }}</div>
            @endif
            @if(session('import_errors') || $errors->has('file'))
                <div role="alert" class="p-4 bg-red-50 border border-red-200 text-red-700 rounded-lg text-sm">
                    <p class="font-semibold">Import dibatalkan. Perbaiki baris berikut lalu upload ulang:</p>
                    <ul class="mt-1 list-disc ps-5">
                        @foreach(session('import_errors', $errors->get('file')) as $importError)
                            <li>{{ $importError }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @if(session('error'))
                <div role="alert" class="p-4 bg-red-50 border border-red-200 text-red-700 rounded-lg text-sm">{{ session('error') }}</div>
            @endif

            <div class="bg-white p-6 shadow-sm border border-gray-200 sm:rounded-lg">
                <div class="responsive-table-wrapper" tabindex="0" role="region" aria-labelledby="ustadz-table-caption">
                    <table class="responsive-table min-w-full divide-y divide-gray-200 text-sm">
                        <caption id="ustadz-table-caption" class="sr-only">Daftar akun ustadz pengajar</caption>
                        <thead class="bg-gray-50">
                            <tr>
                                <th scope="col" class="px-6 py-3 text-left font-medium text-gray-600 uppercase text-xs">Nama Ustadz</th>
                                <th scope="col" class="px-6 py-3 text-left font-medium text-gray-600 uppercase text-xs">Email</th>
                                <th scope="col" class="px-6 py-3 text-center font-medium text-gray-600 uppercase text-xs">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @forelse($ustadzList as $item)
                                <tr>
                                    <td data-label="Nama Ustadz" class="px-6 py-4 font-medium text-gray-900">
                                        {{ $item->name }}
                                    </td>
                                    <td data-label="Email" class="px-6 py-4 whitespace-nowrap text-gray-600">{{ $item->email }}</td>
                                    <td data-label="Aksi" data-action-columns="3" class="px-6 py-4 whitespace-nowrap text-center">
                                        <a href="{{ route('admin.ustadz.show', $item->id) }}" class="inline-flex min-h-[38px] items-center justify-center gap-1.5 rounded-lg border border-blue-200/90 bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-700 shadow-2xs transition-all duration-150 hover:border-blue-600 hover:bg-blue-600 hover:text-white"> <svg class="h-3.5 w-3.5 shrink-0" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.25 12s3.5-6 9.75-6 9.75 6 9.75 6-3.5 6-9.75 6-9.75-6-9.75-6Z"/><circle cx="12" cy="12" r="2.5" stroke-width="1.8"/></svg>Detail <span class="sr-only">{{ $item->name }}</span></a>
                                        <a href="{{ route('admin.ustadz.edit', $item->id) }}" class="inline-flex min-h-[38px] items-center justify-center gap-1.5 rounded-lg border border-amber-200/90 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-800 shadow-2xs transition-all duration-150 hover:border-amber-500 hover:bg-amber-500 hover:text-white"> <svg class="h-3.5 w-3.5 shrink-0" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m16.862 4.487 2.651 2.651M4 20l4.25-.75L19.6 7.9a1.875 1.875 0 0 0-2.65-2.65L5.6 16.6 4 20Z"/></svg>Edit <span class="sr-only">{{ $item->name }}</span></a>
                                        <form action="{{ route('admin.ustadz.destroy', $item->id) }}" method="POST" class="inline" data-confirm="Hapus akun ustadz {{ $item->name }}?" data-confirm-title="Hapus Ustadz">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="inline-flex min-h-[38px] items-center justify-center gap-1.5 rounded-lg border border-rose-200/90 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 shadow-2xs transition-all duration-150 hover:border-rose-600 hover:bg-rose-600 hover:text-white"><svg class="h-3.5 w-3.5 shrink-0" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 6h18M8 6V4h8v2m-9 0 1 14h8l1-14m-7 4v6m4-6v6"/></svg>Hapus <span class="sr-only">{{ $item->name }}</span></button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-6 py-4 text-center text-gray-500">Tidak ada data ustadz.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
