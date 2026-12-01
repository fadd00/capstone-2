<x-app-layout title="Check-in Presensi GPS">
    <x-slot name="header">
        <h1 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Check-in Presensi Kegiatan (GPS Haversine)') }}
        </h1>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white p-6 shadow-sm border border-gray-200 sm:rounded-lg">
                @if($kegiatanList->isNotEmpty() && $availableKegiatanList->isEmpty())
                    <p role="status" class="rounded-md border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                        Semua kegiatan yang ditugaskan sudah memiliki presensi hari ini. Check-in ulang tidak diperbolehkan.
                    </p>
                @else
                    @if($kegiatanList->isEmpty())
                        <p class="mb-4 rounded-md border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">Belum ada kegiatan yang ditugaskan kepada Anda.</p>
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
