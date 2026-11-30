@php
    $paperTotalTagihan = $tasks->sum(fn ($t) => (float) ($t->faktur->total_tagihan ?? 0));
    $paperTotalTerbayar = $tasks->sum(fn ($t) => $t->nominal_terkumpul);
    $paperTotalSisa = $tasks->sum(function ($t) {
        $pBsk = isset($setoranPending) ? $setoranPending->get($t->faktur_id) : $t->setoranLapangan->where('status_approval', 'pending')->first();
        return max(0, (float) ($t->faktur->sisa_piutang ?? 0) - ($pBsk ? (float) $pBsk->nominal_titipan : 0));
    });
    $paperFirstTask = $tasks->first();
    $paperNamaPetugas = $namaPetugas ?? ($paperFirstTask->petugas->name ?? ($paperFirstTask->nama_petugas ?? '-'));
    $paperTanggal = $paperFirstTask?->tanggal_tugas ? \Carbon\Carbon::parse($paperFirstTask->tanggal_tugas)->translatedFormat('d F Y') : now()->translatedFormat('d F Y');
    $paperCatatan = $tasks->pluck('catatan')->filter()->unique()->implode(' | ');

    if (!function_exists('terbilangIndonesia')) {
        function terbilangIndonesia($nilai) {
            $nilai = abs((float) $nilai);
            $huruf = ["", "Satu", "Dua", "Tiga", "Empat", "Lima", "Enam", "Tujuh", "Delapan", "Sembilan", "Sepuluh", "Sebelas"];
            if ($nilai < 12) {
                return " " . $huruf[$nilai];
            } else if ($nilai < 20) {
                return terbilangIndonesia($nilai - 10) . " Belas";
            } else if ($nilai < 100) {
                return terbilangIndonesia(intdiv($nilai, 10)) . " Puluh" . terbilangIndonesia($nilai % 10);
            } else if ($nilai < 200) {
                return " Seratus" . terbilangIndonesia($nilai - 100);
            } else if ($nilai < 1000) {
                return terbilangIndonesia(intdiv($nilai, 100)) . " Ratus" . terbilangIndonesia($nilai % 100);
            } else if ($nilai < 2000) {
                return " Seribu" . terbilangIndonesia($nilai - 1000);
            } else if ($nilai < 1000000) {
                return terbilangIndonesia(intdiv($nilai, 1000)) . " Ribu" . terbilangIndonesia($nilai % 1000);
            } else if ($nilai < 1000000000) {
                return terbilangIndonesia(intdiv($nilai, 1000000)) . " Juta" . terbilangIndonesia($nilai % 1000000);
            } else if ($nilai < 1000000000000) {
                return terbilangIndonesia(intdiv($nilai, 1000000000)) . " Miliar" . terbilangIndonesia(fmod($nilai, 1000000000));
            } else {
                return " " . number_format($nilai, 0, ',', '.');
            }
        }
    }
    $terbilangTagihan = trim(terbilangIndonesia($paperTotalTagihan)) . ' Rupiah';
    $terbilangSisa = trim(terbilangIndonesia($paperTotalSisa)) . ' Rupiah';
@endphp

<!-- Lembar Surat Resmi (Tampilan Layar Bersih, Saat Cetak Murni 1 Halaman A4 Tanpa Garis Kotak Kartu) -->
<div class="surat-paper-sheet bg-white p-5 sm:p-9 text-slate-900 border border-slate-200 rounded-xl shadow-xs print:p-0 print:border-none print:shadow-none print:rounded-none print:m-0">
    
    <!-- Kop Surat Resmi HU Kabar Priangan (Format Standar Surat Resmi Nasional) -->
    <div class="pb-2 print:pb-1.5">
        <div class="flex items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <img src="{{ asset('kabarpriangan.png') }}"
                     alt="Kabar Priangan"
                     class="h-12 sm:h-14 w-auto object-contain shrink-0 print:h-12"
                     onerror="this.src='{{ asset('images/kabarpriangan.png') }}'">
                <div>
                    <h1 class="text-sm sm:text-base print:text-[13pt] font-black text-slate-900 uppercase tracking-tight leading-tight">
                        HARIAN UMUM KABAR PRIANGAN
                    </h1>
                    <h2 class="text-xs sm:text-sm print:text-[10pt] font-bold text-slate-800 uppercase tracking-wide leading-tight">
                        DIVISI KEUANGAN &bull; BAGIAN FAKTUR &amp; PENAGIHAN PIUTANG (INKASO)
                    </h2>
                    <p class="text-[10.5px] sm:text-xs print:text-[8.5pt] text-slate-600 leading-tight mt-0.5">
                        Sekretariat: Jl. Dr. Sukardjo No. 51 Kota Tasikmalaya 46112 | Telp: (0265) 331234
                    </p>
                    <p class="text-[10px] sm:text-xs print:text-[8pt] text-slate-500 leading-tight">
                        E-mail: surat@kabarpriangan.co.id &bull; Website: www.kabarpriangan.co.id
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Garis Ganda Standar Kop Surat Resmi (Tebal di atas, Tipis di bawah) -->
    <div class="border-b-[2.5px] border-slate-900 mb-[1.5px]"></div>
    <div class="border-b-[0.75px] border-slate-900 mb-3.5 print:mb-2.5"></div>

    <!-- Informasi Nomor, Lampiran, Perihal & Tanggal Surat (Sesuai Referensi LP3I) -->
    <div class="flex justify-between items-start text-xs sm:text-sm print:text-[9.5pt] mb-3 print:mb-2 leading-snug">
        <div class="space-y-0.5">
            <div class="flex">
                <span class="w-20 text-slate-700 font-medium">Nomor</span>
                <span class="mr-2">:</span>
                <span class="font-bold font-mono text-slate-900">{{ $noSuratLabel }}</span>
            </div>
            <div class="flex">
                <span class="w-20 text-slate-700 font-medium">Lampiran</span>
                <span class="mr-2">:</span>
                <span>-</span>
            </div>
            <div class="flex">
                <span class="w-20 text-slate-700 font-medium">Perihal</span>
                <span class="mr-2">:</span>
                <span class="font-bold text-slate-900 underline">SURAT PENUGASAN PENAGIHAN LAPANGAN (INKASO)</span>
            </div>
        </div>
        <div class="text-right">
            <span class="font-medium text-slate-900">Tasikmalaya, {{ $paperTanggal }}</span>
        </div>
    </div>

    <!-- Tujuan Surat -->
    <div class="text-xs sm:text-sm print:text-[9.5pt] mb-3 print:mb-2 leading-snug">
        <p class="text-slate-700">Kepada Yth.</p>
        <p class="font-bold text-slate-900">Petugas Penagihan Lapangan ({{ $paperNamaPetugas }})</p>
        <p class="text-slate-600">di Tempat</p>
    </div>

    <!-- Paragraf Pengantar & Identitas Penugasan (Format Indentasi Rapi) -->
    <div class="text-xs sm:text-sm print:text-[9.5pt] leading-normal text-slate-800 space-y-2 mb-3 print:mb-2">
        <p>
            Dengan hormat,<br>
            Sehubungan dengan pelaksanaan penagihan piutang pelanggan dan agen Harian Umum Kabar Priangan yang telah memasuki masa jatuh tempo, Bagian Faktur &amp; Keuangan memberikan penugasan resmi penagihan lapangan kepada:
        </p>
        <div class="pl-4 space-y-0.5 text-xs sm:text-sm print:text-[9pt]">
            <div class="flex">
                <span class="w-32 text-slate-600">Nama Petugas</span>
                <span class="mr-2">:</span>
                <span class="font-bold text-slate-900 uppercase">{{ $paperNamaPetugas }}</span>
            </div>
            <div class="flex">
                <span class="w-32 text-slate-600">Jabatan</span>
                <span class="mr-2">:</span>
                <span>Petugas Penagihan Lapangan (Inkaso)</span>
            </div>
            <div class="flex">
                <span class="w-32 text-slate-600">Tanggal Tugas</span>
                <span class="mr-2">:</span>
                <span class="font-mono">{{ $paperTanggal }}</span>
            </div>
            <div class="flex">
                <span class="w-32 text-slate-600">Jumlah Faktur</span>
                <span class="mr-2">:</span>
                <span>{{ $tasks->count() }} Dokumen Faktur</span>
            </div>
            <div class="flex">
                <span class="w-32 text-slate-600">Total Piutang</span>
                <span class="mr-2">:</span>
                <span class="font-bold font-mono text-slate-900">Rp {{ number_format($paperTotalTagihan, 0, ',', '.') }}</span>
            </div>
            <div class="flex">
                <span class="w-32 text-slate-600">Terbilang</span>
                <span class="mr-2">:</span>
                <span class="italic text-slate-700">{{ $terbilangTagihan }}</span>
            </div>
            @if(!empty($paperCatatan))
                <div class="flex">
                    <span class="w-32 text-slate-600">Catatan Khusus</span>
                    <span class="mr-2">:</span>
                    <span class="italic text-slate-700">{{ $paperCatatan }}</span>
                </div>
            @endif
        </div>
        <p class="pt-0.5">
            Adapun rincian faktur piutang yang wajib ditagihkan adalah sebagai berikut:
        </p>
    </div>

    <!-- Tabel Rincian Faktur Resmi (Format Dokumen Cetak Standar Nasional, Border Hitam Rapi, Tanpa Badge Kapsul) -->
    <div class="mb-3 print:mb-2">
        <table class="w-full text-xs print:text-[9pt] border-collapse border border-slate-900">
            <thead>
                <tr class="bg-slate-100 print:bg-slate-100 text-slate-900 font-bold border-b border-slate-900">
                    <th class="border border-slate-900 py-1.5 px-2 text-center w-8 print:py-1">No.</th>
                    <th class="border border-slate-900 py-1.5 px-2 text-left print:py-1">No. Faktur</th>
                    <th class="border border-slate-900 py-1.5 px-2.5 text-left print:py-1">Pelanggan / Agen</th>
                    <th class="border border-slate-900 py-1.5 px-2 text-right print:py-1">Tagihan</th>
                    <th class="border border-slate-900 py-1.5 px-2 text-right print:py-1">Terbayar</th>
                    <th class="border border-slate-900 py-1.5 px-2 text-right print:py-1">Sisa Piutang</th>
                    <th class="border border-slate-900 py-1.5 px-2 text-center print:py-1">Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($tasks as $idx => $tugas)
                    @php
                        $pendingBsk = isset($setoranPending) ? $setoranPending->get($tugas->faktur_id) : null;
                        $latestBsk = $pendingBsk ?: $tugas->setoranLapangan->sortByDesc('id')->first();
                        $fTotal = (float) ($tugas->faktur->total_tagihan ?? 0);
                        $fTerbayar = $tugas->nominal_terkumpul;
                        $fSisa = max(0, (float) ($tugas->faktur->sisa_piutang ?? 0) - ($pendingBsk ? (float) $pendingBsk->nominal_titipan : 0));
                        $isMenunggu = $tugas->status_konfirmasi === 'menunggu' && $tugas->status_tugas !== 'selesai';
                        $isBatal = $tugas->status_tugas === 'batal' || $tugas->status_konfirmasi === 'ditolak';
                        $isLunas = (float) ($tugas->faktur->sisa_piutang ?? 0) <= 0 || $fSisa <= 0;
                        
                        $statusText = $isLunas ? 'Lunas' : ($pendingBsk ? 'Pending Kasir' : ($isBatal ? 'Ditolak' : ($isMenunggu ? 'Menunggu' : ($fTerbayar > 0 ? 'Cicilan' : 'Belum Bayar'))));
                    @endphp
                    <tr class="border-b border-slate-900">
                        <td class="border border-slate-900 py-1 px-2 text-center font-mono">{{ $idx + 1 }}</td>
                        <td class="border border-slate-900 py-1 px-2 whitespace-nowrap">
                            <div class="font-mono font-bold">{{ $tugas->faktur->no_faktur ?? '-' }}</div>
                            @if($tugas->faktur?->tanggal_faktur)
                                <div class="text-[10px] print:text-[7.5pt] text-slate-500">{{ $tugas->faktur->tanggal_faktur->format('d/m/Y') }}</div>
                            @endif
                        </td>
                        <td class="border border-slate-900 py-1 px-2.5">
                            <div class="font-bold text-slate-900">{{ $tugas->faktur->customer->nama_customer ?? '-' }}</div>
                            <div class="text-[10px] print:text-[7.5pt] text-slate-600">
                                {{ $tugas->faktur->customer->alamat ?? ($tugas->faktur->customer->kota ?? 'Tasikmalaya') }}
                                @if(!empty($tugas->faktur->customer->no_telepon))
                                    &bull; {{ $tugas->faktur->customer->no_telepon }}
                                @endif
                            </div>
                        </td>
                        <td class="border border-slate-900 py-1 px-2 text-right font-mono tabular-nums whitespace-nowrap">
                            Rp {{ number_format($fTotal, 0, ',', '.') }}
                        </td>
                        <td class="border border-slate-900 py-1 px-2 text-right font-mono tabular-nums whitespace-nowrap">
                            Rp {{ number_format($pendingBsk ? $pendingBsk->nominal_titipan : $fTerbayar, 0, ',', '.') }}
                        </td>
                        <td class="border border-slate-900 py-1 px-2 text-right font-mono tabular-nums font-bold whitespace-nowrap">
                            Rp {{ number_format($fSisa, 0, ',', '.') }}
                        </td>
                        <td class="border border-slate-900 py-1 px-2 text-center whitespace-nowrap text-[11px] print:text-[8pt] font-medium">
                            {{ $statusText }}
                        </td>
                    </tr>
                @endforeach
                <tr class="bg-slate-100 print:bg-slate-100 font-bold border-t-2 border-slate-900">
                    <td colspan="3" class="border border-slate-900 py-1.5 px-2 text-right uppercase text-[11px] print:text-[8.5pt]">
                        Total Keseluruhan ({{ $tasks->count() }} Faktur):
                    </td>
                    <td class="border border-slate-900 py-1.5 px-2 text-right font-mono tabular-nums whitespace-nowrap">
                        Rp {{ number_format($paperTotalTagihan, 0, ',', '.') }}
                    </td>
                    <td class="border border-slate-900 py-1.5 px-2 text-right font-mono tabular-nums whitespace-nowrap">
                        Rp {{ number_format($paperTotalTerbayar, 0, ',', '.') }}
                    </td>
                    <td class="border border-slate-900 py-1.5 px-2 text-right font-mono tabular-nums font-bold whitespace-nowrap">
                        Rp {{ number_format($paperTotalSisa, 0, ',', '.') }}
                    </td>
                    <td class="border border-slate-900 py-1.5 px-2"></td>
                </tr>
                @if($paperTotalSisa > 0)
                <tr class="bg-slate-50 print:bg-slate-50 text-[10.5px] print:text-[8pt]">
                    <td colspan="7" class="border border-slate-900 py-1 px-2.5">
                        <span class="font-bold">Terbilang Sisa Piutang:</span>
                        <span class="italic text-slate-800">{{ $terbilangSisa }}</span>
                    </td>
                </tr>
                @endif
            </tbody>
        </table>
    </div>

    <!-- Paragraf Penutup Resmi -->
    <div class="text-xs sm:text-sm print:text-[9.5pt] leading-normal text-slate-800 space-y-1 mb-3 print:mb-2">
        <p>
            Rincian penagihan secara mendetail terlampir pada dokumen penagihan ini. Hasil penagihan wajib disetorkan ke Bagian Kasir / Keuangan melalui bukti setoran (BSK) sesuai ketentuan perusahaan.
        </p>
        <p>
            Demikian surat penugasan penagihan ini kami sampaikan untuk dilaksanakan dengan sebaik-baiknya dan penuh tanggung jawab. Atas perhatian dan kerja samanya, kami ucapkan terima kasih.
        </p>
    </div>

    <!-- Tanda Tangan Resmi Pengesahan Berdampingan (Format Panitia LP3I) -->
    <div class="grid grid-cols-2 gap-8 text-center text-xs sm:text-sm print:text-[9.5pt] pt-2 print:pt-1">
        <div>
            <p class="text-slate-700 font-medium mb-12 print:mb-9">Petugas Penagih (Inkaso),</p>
            <p class="font-bold text-slate-900 uppercase underline underline-offset-2">{{ $paperNamaPetugas }}</p>
            <p class="text-slate-500 text-[10.5px] print:text-[7.5pt]">Petugas Lapangan</p>
        </div>
        <div>
            <p class="text-slate-700 font-medium">Tasikmalaya, {{ $paperTanggal }}</p>
            <p class="text-slate-700 font-medium mb-12 print:mb-9">Bagian Faktur &amp; Keuangan,</p>
            <p class="font-bold text-slate-900 underline underline-offset-2">Kepala Divisi Keuangan</p>
            <p class="text-slate-500 text-[10.5px] print:text-[7.5pt]">Harian Umum Kabar Priangan</p>
        </div>
    </div>

</div>
