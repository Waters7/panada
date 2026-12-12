{{--
  Menu petugas berkelompok. $gaya: 'samping' (sidebar desktop) atau 'daftar' (laci menu HP).
  Data dari App\Support\MenuPetugas (peran ganda digabung, angka = pekerjaan menunggu).
--}}
@php($grup = \App\Support\MenuPetugas::untuk(auth('web')->user()))
@foreach ($grup as $g)
    <div class="{{ ($gaya ?? 'samping') === 'samping' ? 'mt-4 first:mt-0' : 'mt-3' }}">
        <p class="px-3 pb-1 text-[12px] font-bold uppercase tracking-wider text-muted ciut:sr-only">{{ $g['judul'] }}</p>
        <ul class="space-y-0.5">
            @foreach ($g['item'] as $m)
                @php($aktif = (request()->routeIs($m['rute'].'*') && ! ($m['rute'] === 'admin.sumpah' && request()->routeIs('admin.sumpah.pengaturan'))) || ($m['rute'] === 'admin.verifikasi' && request()->routeIs('admin.lulusan')))
                <li>
                    <a href="{{ route($m['rute']) }}" title="{{ $m['label'] }}" @if ($aktif) aria-current="page" @endif
                       class="group relative flex items-center gap-3 min-h-[44px] px-3 rounded-xl font-head font-semibold text-[15px] ciut:justify-center ciut:px-0
                              {{ $aktif ? 'bg-teal text-white' : 'text-body hover:bg-cream hover:text-ink' }}">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0" aria-hidden="true"><path d="{{ \App\Support\MenuPetugas::IKON[$m['ikon']] }}"/></svg>
                        <span class="flex-1 truncate ciut:sr-only">{{ $m['label'] }}</span>
                        @if ($m['lencana'] > 0)
                            <span class="min-w-[24px] h-6 px-1.5 rounded-full text-[12px] font-bold flex items-center justify-center ciut:absolute ciut:top-0.5 ciut:right-1 ciut:min-w-[18px] ciut:h-[18px] ciut:text-[10px] {{ $aktif ? 'bg-white text-teal-ink' : 'bg-lime text-navy' }}"
                                  aria-label="{{ $m['lencana'] }} menunggu">{{ $m['lencana'] > 99 ? '99+' : $m['lencana'] }}</span>
                        @endif
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
@endforeach
