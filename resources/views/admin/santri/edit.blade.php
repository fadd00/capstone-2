<x-app-layout title="Edit Data Santri">
    <x-slot name="header">
        <h1 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Edit Data Santri: ') . $santri->nama }}
        </h1>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white p-6 shadow-sm border border-gray-200 sm:rounded-lg">
                <form method="POST" action="{{ route('admin.santri.update', $santri->id) }}" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <x-input-label for="nama" value="Nama Lengkap" />
                        <x-text-input id="nama" name="nama" type="text" autocomplete="name" pattern="[^0-9]+" title="Nama tidak boleh mengandung angka" class="mt-1 block w-full" :value="old('nama', $santri->nama)" required autofocus />
                        <x-input-error class="mt-2" :messages="$errors->get('nama')" />
                    </div>

                    <div>
                        <x-input-label for="nis" value="Nomor Induk Santri (NIS)" />
                        <x-text-input id="nis" name="nis" type="text" inputmode="numeric" pattern="[0-9]+" title="NIS wajib berupa angka" autocorrect="off" spellcheck="false" class="mt-1 block w-full" :value="old('nis', $santri->nis)" required />
                        <x-input-error class="mt-2" :messages="$errors->get('nis')" />
                    </div>

                    <fieldset>
                        <legend class="block font-medium text-sm text-gray-700">Putra / Putri</legend>
                        <div class="mt-2 flex gap-3">
                            @foreach(\App\Models\Santri::JENIS_KELAMIN as $value => $label)
                                <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                                    <input type="radio" name="jenis_kelamin" value="{{ $value }}" @checked(old('jenis_kelamin', $santri->jenis_kelamin) === $value) required>
                                    {{ $label }}
                                </label>
                            @endforeach
                        </div>
                        <x-input-error class="mt-2" :messages="$errors->get('jenis_kelamin')" />
                    </fieldset>

                    @include('admin._tingkatan-kelas', ['tingkatan' => old('tingkatan', $santri->tingkatan), 'kelas' => old('kelas', $santri->kelas)])

                    <div>
                        <x-input-label for="wali_murid_id" value="Wali Murid" />
                        <select id="wali_murid_id" name="wali_murid_id" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:border-emerald-600 focus:ring-emerald-600 text-sm">
                            <option value="">-- Tanpa Wali / Belum Ditentukan --</option>
                            @foreach($waliMuridList as $wali)
                                <option value="{{ $wali->id }}" {{ old('wali_murid_id', $santri->wali_murid_id) == $wali->id ? 'selected' : '' }}>
                                    {{ $wali->name }} ({{ $wali->email }})
                                </option>
                            @endforeach
                        </select>
                        <x-input-error class="mt-2" :messages="$errors->get('wali_murid_id')" />
                    </div>

                    <div>
                        <x-input-label for="tanggal_lahir" value="Tanggal Lahir" />
                        <x-text-input id="tanggal_lahir" name="tanggal_lahir" type="date" autocomplete="bday" max="{{ now()->toDateString() }}" data-date-of-birth class="mt-1 block w-full" :value="old('tanggal_lahir', optional($santri->tanggal_lahir)->format('Y-m-d'))" />
                        <x-input-error class="mt-2" :messages="$errors->get('tanggal_lahir')" />
                    </div>

                    <div class="flex items-center gap-4 pt-4">
                        <x-primary-button>Perbarui Data</x-primary-button>
                        <a href="{{ route('admin.santri.index') }}" class="text-sm text-gray-600 hover:text-gray-900">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
