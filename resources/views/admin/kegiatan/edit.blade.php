<x-app-layout title="Edit Kegiatan Pondok">
    <x-slot name="header">
        <h1 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Edit Kegiatan Pondok: ') . $kegiatan->nama_kegiatan }}
        </h1>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white p-6 shadow-sm border border-gray-200 sm:rounded-lg">
                <form method="POST" action="{{ route('admin.kegiatan.update', $kegiatan->id) }}" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <x-input-label for="nama_kegiatan" value="Nama Kegiatan" />
                        <x-text-input id="nama_kegiatan" name="nama_kegiatan" type="text" class="mt-1 block w-full" :value="old('nama_kegiatan', $kegiatan->nama_kegiatan)" required autofocus />
                        <x-input-error class="mt-2" :messages="$errors->get('nama_kegiatan')" />
                    </div>

                    @include('admin._tingkatan-kelas', ['tingkatan' => old('tingkatan', $kegiatan->tingkatan), 'kelas' => old('kelas', $kegiatan->kelas), 'semua' => true])

                    <div>
                        <x-input-label for="deskripsi" value="Deskripsi Kegiatan (Opsional)" />
                        <textarea id="deskripsi" name="deskripsi" rows="3" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:border-emerald-600 focus:ring-emerald-600 text-sm">{{ old('deskripsi', $kegiatan->deskripsi) }}</textarea>
                        <x-input-error class="mt-2" :messages="$errors->get('deskripsi')" />
                    </div>

                    <div class="flex items-center gap-4 pt-4">
                        <x-primary-button>Perbarui Kegiatan</x-primary-button>
                        <a href="{{ route('admin.kegiatan.index') }}" class="text-sm text-gray-600 hover:text-gray-900">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
