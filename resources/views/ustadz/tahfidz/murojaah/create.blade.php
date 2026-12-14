<x-app-layout title="Input Murojaah Harian Mandiri">
    <x-slot name="header">
        <h1 class="font-semibold text-xl text-gray-800 leading-tight">Input Murojaah Harian Mandiri</h1>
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

                <form method="POST" action="{{ route('ustadz.murojaah.store') }}" class="space-y-4">
                    @csrf

                    @include('ustadz.tahfidz._santri-selector')

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="tanggal" class="block text-sm font-medium text-gray-700">Tanggal <span aria-hidden="true" class="text-red-600">*</span></label>
                            <input type="date" name="tanggal" id="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 text-sm">
                        </div>
                        <div>
                            <label for="jumlah_juz" class="block text-sm font-medium text-gray-700">Jumlah Juz <span aria-hidden="true" class="text-red-600">*</span></label>
                            <input type="number" inputmode="numeric" name="jumlah_juz" id="jumlah_juz" min="1" max="30" value="{{ old('jumlah_juz') }}" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 text-sm">
                        </div>
                    </div>

                    <div class="flex justify-end space-x-3 pt-4 border-t">
                        <a href="{{ route('ustadz.murojaah.index') }}" class="px-4 py-2 border border-gray-300 text-gray-700 rounded-md text-sm hover:bg-gray-50">Batal</a>
                        <button type="submit" class="px-4 py-2 bg-emerald-700 text-white rounded-md text-sm font-semibold hover:bg-emerald-800">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
