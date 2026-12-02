{{-- Dipakai form santri & kegiatan. Pilihan kelas difilter sesuai tingkatan oleh initKelasSelect() di app.js. --}}
@php($semua = $semua ?? false)
<div>
    <x-input-label for="tingkatan" :value="$semua ? 'Target Tingkatan' : 'Tingkatan'" />
    <select id="tingkatan" name="tingkatan" data-tingkatan-select class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:border-emerald-600 focus:ring-emerald-600 text-sm" required>
        @if($semua)
            <option value="semua" @selected($tingkatan === 'semua')>Semua Tingkatan</option>
        @else
            <option value="">-- Pilih Tingkatan --</option>
        @endif
        @foreach(\App\Models\Santri::TINGKATAN as $value => $label)
            <option value="{{ $value }}" @selected($tingkatan === $value)>{{ $label }}</option>
        @endforeach
    </select>
    <x-input-error class="mt-2" :messages="$errors->get('tingkatan')" />
</div>

<div data-kelas-field>
    <x-input-label for="kelas" :value="$semua ? 'Target Kelas (Opsional)' : 'Kelas'" />
    <select id="kelas" name="kelas" data-kelas-select class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:border-emerald-600 focus:ring-emerald-600 text-sm" @required(! $semua)>
        <option value="">{{ $semua ? 'Semua Kelas' : '-- Pilih Kelas --' }}</option>
        @foreach(\App\Models\Santri::KELAS as $tingkat => $daftarKelas)
            @foreach($daftarKelas as $k)
                <option value="{{ $k }}" data-tingkatan="{{ $tingkat }}" @selected((string) $kelas === $k)>Kelas {{ $k }}</option>
            @endforeach
        @endforeach
    </select>
    <p data-kelas-none class="mt-1 hidden text-xs text-gray-500">Tingkatan ini tidak memiliki kelas.</p>
    <x-input-error class="mt-2" :messages="$errors->get('kelas')" />
</div>
