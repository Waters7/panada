@php
    $u = auth('web')->user();
    $menu = [];
    if ($u?->hasAnyRole(['super_admin', 'admin_direktorat', 'admin_jurusan', 'pimpinan'])) {
        $menu[] = ['admin.dasbor', 'Dasbor'];
    }
    if ($u?->hasAnyRole(['super_admin', 'admin_direktorat', 'admin_jurusan'])) {
        $menu[] = ['admin.verifikasi', 'Verifikasi Draft'];
    }
    if ($u?->hasAnyRole(['super_admin', 'admin_direktorat', 'admin_jurusan', 'pimpinan'])) {
        $menu[] = ['admin.status', $u->akademik() ? 'Status Ijazah' : 'Status Cetak'];
    }
    if ($u?->hasAnyRole(['super_admin', 'admin_direktorat'])) {
        $menu[] = ['admin.tanda-terima', 'Tanda Terima'];
        $menu[] = ['admin.perbaikan', 'Perbaikan Ijazah'];
        $menu[] = ['admin.sumpah', 'Sumpah Profesi'];
    }
    if ($u?->hasAnyRole(['super_admin', 'admin_direktorat', 'admin_tracer'])) {
        $menu[] = ['admin.tracer', 'Tracer Study'];
    }
    if ($u?->hasAnyRole(['super_admin', 'admin_direktorat', 'admin_jurusan'])) {
        $menu[] = ['admin.impor', 'Impor Yudisium'];
    }
    if ($u?->hasAnyRole(['super_admin', 'admin_direktorat', 'admin_jurusan', 'pimpinan'])) {
        $menu[] = ['admin.master', 'Data Master'];
    }
    if ($u?->hasAnyRole(['super_admin'])) {
        $menu[] = ['admin.pengguna', 'Pengguna'];
    }
@endphp
@if (($gaya ?? 'pil') === 'pil')
    <nav class="subnav flex gap-2 overflow-x-auto pb-1" aria-label="Menu petugas">
        @foreach ($menu as [$rute, $label])
            <a href="{{ route($rute) }}" @if (request()->routeIs($rute.'*')) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>
@else
    @foreach ($menu as [$rute, $label])
        <a href="{{ route($rute) }}" class="block py-3 border-b border-line">{{ $label }}</a>
    @endforeach
@endif
