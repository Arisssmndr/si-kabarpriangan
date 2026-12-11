@if(!empty($heldOpenDates))
    <div class="p-4 rounded-xl bg-kp-blue-50 border border-kp-blue-200 text-slate-800 text-xs flex items-start gap-3 shadow-2xs">
        <span class="w-2.5 h-2.5 rounded-full bg-kp-blue-600 mt-1 shrink-0 animate-pulse"></span>
        <div>
            <div class="font-bold text-slate-900">Data Sedang Dibuka oleh Accounting (Ditahan Sementara)</div>
            <p class="mt-0.5 text-slate-700">
                Transaksi / pembayaran tanggal
                <strong class="font-mono text-kp-blue-700">{{ collect($heldOpenDates)->map(fn($d) => \Carbon\Carbon::parse($d)->format('d/m/Y'))->implode(', ') }}</strong>
                sedang dibuka oleh Accounting untuk revisi Kasir/Iklan/Sirkulasi sehingga faktur &amp; piutang terkait ditahan sementara (Rp 0 pada antrean). Data akan otomatis muncul kembali setelah ditutup ulang dan ditarik oleh Accounting.
            </p>
        </div>
    </div>
@endif
