<x-layouts.app title="Monitoring">
    <div data-aos="fade-down" style="margin-top:.5rem;">
        <h1 class="text-2xl font-bold text-slate-900">Monitoring</h1>
        <p class="text-sm text-slate-500" style="margin-top:.4rem;">Pantau aktivitas dan kondisi sistem secara langsung.</p>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white" data-aos="fade-up" data-aos-delay="100"
         style="margin-top:2rem; padding:4.5rem 1.5rem; display:flex; flex-direction:column; align-items:center; text-align:center;">
        <span class="bg-blue-50 text-blue-600" style="display:grid; place-items:center; width:4rem; height:4rem; border-radius:9999px;">
            <svg width="28" height="28" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M5 21V10M12 21V4M19 21v-7"/></svg>
        </span>
        <span class="bg-amber-50 text-amber-700" style="margin-top:1.25rem; padding:.25rem .8rem; border-radius:9999px; font-size:.75rem; font-weight:600; border:1px solid #fde68a;">Segera hadir</span>
        <h2 class="text-xl font-bold text-slate-900" style="margin-top:.9rem;">Coming Soon</h2>
        <p class="text-sm text-slate-500" style="margin-top:.5rem; max-width:28rem;">Halaman Monitoring sedang disiapkan. Sementara itu, ringkasan tiket dan temuan tersedia di Dashboard.</p>
        <a href="{{ route('dashboard') }}" class="btn-cta" style="margin-top:1.75rem; padding:.6rem 1.3rem;">Kembali ke Dashboard</a>
    </div>
</x-layouts.app>
