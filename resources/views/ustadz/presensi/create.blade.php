<x-app-layout title="Presensi Ustadz">
    <x-slot name="header">
        <h1 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Presensi Ustadz') }}
        </h1>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white p-6 shadow-sm border border-gray-200 sm:rounded-lg">
                @if($kegiatanList->isEmpty())
                    <p role="status" class="rounded-md border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                        Belum ada kegiatan yang ditugaskan kepada Anda.
                    </p>
                    @include('ustadz.presensi._checkin-form', [
                        'selectedKegiatan' => null,
                        'checkInBackUrl' => route('ustadz.presensi-kegiatan.index'),
                    ])
                @elseif($availableKegiatanList->isEmpty())
                    @if($lockedKegiatanList->isNotEmpty())
                        <div role="alert" class="rounded-md border border-rose-300 bg-rose-50 p-4 text-sm text-rose-900">
                            Seluruh kegiatan yang tersedia berada di luar jadwal aktif:
                            <ul class="mt-2 list-inside list-disc">
                                @foreach($lockedKegiatanList as $kegiatan)
                                    <li>{{ $kegiatan->nama_kegiatan }} — {{ now()->lt($kegiatan->waktu_mulai) ? 'mulai '.$kegiatan->waktu_mulai->format('d M Y, H:i') : 'berakhir '.$kegiatan->waktu_selesai->format('d M Y, H:i') }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @else
                        <p role="status" class="rounded-md border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                            Semua sesi yang ditugaskan sudah memiliki presensi. Check-in ulang tidak diperbolehkan.
                        </p>
                    @endif
                @else
                    @if($lockedKegiatanList->isNotEmpty())
                        <div role="status" class="mb-4 rounded-md border border-rose-200 bg-rose-50 p-3 text-sm text-rose-900">
                            Beberapa kegiatan berada di luar jadwal aktif:
                            {{ $lockedKegiatanList->map(fn ($kegiatan) => $kegiatan->nama_kegiatan.' ('.(now()->lt($kegiatan->waktu_mulai) ? 'mulai '.$kegiatan->waktu_mulai->format('d M Y, H:i') : 'berakhir '.$kegiatan->waktu_selesai->format('d M Y, H:i')).')')->implode(', ') }}.
                        </div>
                    @endif
                    @include('ustadz.presensi._checkin-form', [
                        'selectedKegiatan' => null,
                        'checkInBackUrl' => route('ustadz.presensi-kegiatan.index'),
                    ])
                @endif
                @if($kegiatanList->contains(fn ($kegiatan) => $kegiatan->today_attendance))
                    <p class="mt-4 text-sm"><a class="text-blue-700 hover:underline" href="{{ route('ustadz.presensi-kegiatan.index') }}">Buka riwayat presensi</a></p>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
