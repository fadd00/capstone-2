<x-app-layout title="Presensi Tahfidz">
    <x-slot name="header">
        <h1 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Presensi Tahfidz') }}
        </h1>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white p-6 shadow-sm border border-gray-200 sm:rounded-lg">
                @if($kegiatanList->every(fn ($kegiatan) => $kegiatan->today_attendance))
                    <p role="status" class="rounded-md border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                        {{ $kegiatanList->isEmpty() ? 'Belum ada sesi tahfidz.' : 'Semua sesi tahfidz hari ini sudah Anda presensi.' }}
                    </p>
                @else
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
