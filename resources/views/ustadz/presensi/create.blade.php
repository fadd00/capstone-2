<x-app-layout title="Check-in Presensi GPS">
    <x-slot name="header">
        <h1 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Check-in Presensi Kegiatan (GPS Haversine)') }}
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
                        'todaySessions' => $todaySessions,
                    ])
                @elseif($availableKegiatanList->isEmpty())
                    @if($lockedKegiatanList->isNotEmpty())
                        <div role="alert" class="rounded-md border border-rose-300 bg-rose-50 p-4 text-sm text-rose-900">
                            Seluruh kegiatan yang tersedia telah terkunci karena tanggal penugasannya terlewati:
                            <ul class="mt-2 list-inside list-disc">
                                @foreach($lockedKegiatanList as $kegiatan)
                                    <li>{{ $kegiatan->nama_kegiatan }} — {{ $kegiatan->assignment_date->format('d M Y') }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @else
                        <p role="status" class="rounded-md border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                            Semua kegiatan yang ditugaskan sudah memiliki presensi hari ini. Check-in ulang tidak diperbolehkan.
                        </p>
                    @endif
                @else
                    @if($lockedKegiatanList->isNotEmpty())
                        <div role="status" class="mb-4 rounded-md border border-rose-200 bg-rose-50 p-3 text-sm text-rose-900">
                            Beberapa kegiatan telah terkunci karena tanggal penugasannya terlewati:
                            {{ $lockedKegiatanList->map(fn ($kegiatan) => $kegiatan->nama_kegiatan.' ('.$kegiatan->assignment_date->format('d M Y').')')->implode(', ') }}.
                        </div>
                    @endif
                    @include('ustadz.presensi._checkin-form', [
                        'selectedKegiatan' => null,
                        'checkInBackUrl' => route('ustadz.presensi-kegiatan.index'),
                        'todaySessions' => $todaySessions,
                    ])
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
