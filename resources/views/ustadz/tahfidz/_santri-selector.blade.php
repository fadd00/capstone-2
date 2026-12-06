<div>
    <label for="santri_id" class="block text-sm font-medium text-gray-700">Santri Binaan <span aria-hidden="true" class="text-red-600">*</span></label>
    <select name="santri_id" id="select-santri-binaan" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 text-sm">
        <option value="">-- Pilih Santri Binaan --</option>
        @foreach($santris as $santri)
            <option value="{{ $santri->id }}" {{ old('santri_id') == $santri->id ? 'selected' : '' }}>
                {{ $santri->nama }} — {{ strtoupper(trim($santri->tingkatan)) }} (NIS: {{ $santri->nis }})
            </option>
        @endforeach
    </select>
</div>

