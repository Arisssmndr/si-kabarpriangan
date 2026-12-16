{{-- Modal Global Riwayat Cicilan / Pembayaran Faktur (1x, 2x, 3x+) untuk Modul Accounting --}}
<div id="modalRiwayatFakturAcc" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
    <div class="bg-white rounded-2xl max-w-2xl w-full shadow-2xl border border-slate-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Riwayat Pembayaran Faktur <span id="mrfNoFaktur" class="font-mono text-kp-blue-700"></span></h3>
                <p id="mrfSubtitle" class="text-xs text-slate-500 mt-0.5"></p>
            </div>
            <button type="button" onclick="tutupModalRiwayatFaktur()" class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-200/60 font-bold text-lg cursor-pointer">&times;</button>
        </div>

        <div class="p-5 space-y-4 max-h-[75vh] overflow-y-auto text-xs">
            <div class="grid grid-cols-3 gap-2.5">
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                    <span class="text-[11px] text-slate-500 block">Total Frekuensi Bayar</span>
                    <strong id="mrfCount" class="text-sm font-bold font-mono tabular-nums text-slate-900">0x</strong>
                </div>
                <div class="p-3 rounded-xl bg-kp-blue-50 border border-kp-blue-200">
                    <span class="text-[11px] text-kp-blue-700 block">Sudah Ditarik Akuntansi</span>
                    <strong id="mrfPulledTotal" class="text-sm font-bold font-mono tabular-nums text-kp-blue-800">Rp 0</strong>
                </div>
                <div class="p-3 rounded-xl bg-amber-50 border border-amber-200">
                    <span class="text-[11px] text-amber-800 block">Menunggu Tarik Akuntansi</span>
                    <strong id="mrfUnpulledTotal" class="text-sm font-bold font-mono tabular-nums text-amber-900">Rp 0</strong>
                </div>
            </div>

            <div class="border border-slate-200 rounded-xl overflow-hidden">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-slate-50 border-b border-slate-200 text-[11px] uppercase text-slate-600 font-semibold">
                        <tr>
                            <th class="py-2.5 px-3">Termin</th>
                            <th class="py-2.5 px-3">Tanggal</th>
                            <th class="py-2.5 px-3">No. BKM / Kwitansi</th>
                            <th class="py-2.5 px-3">Ref BSK</th>
                            <th class="py-2.5 px-3">Metode</th>
                            <th class="py-2.5 px-3 text-right">Nominal</th>
                            <th class="py-2.5 px-3">Status</th>
                        </tr>
                    </thead>
                    <tbody id="mrfTableBody" class="divide-y divide-slate-100 text-slate-700"></tbody>
                </table>
            </div>

            <div id="mrfPendingBskWrap" class="hidden border border-amber-200 rounded-xl bg-amber-50/50 p-3.5 space-y-2">
                <div class="text-[11px] font-bold text-amber-900 uppercase tracking-wider">Setoran Inkaso Belum Di-approve Kasir</div>
                <div id="mrfPendingBskList" class="space-y-1.5 text-[11px] text-amber-900"></div>
            </div>
        </div>

        <div class="px-5 py-3 border-t border-slate-200 bg-slate-50 flex justify-end">
            <button type="button" onclick="tutupModalRiwayatFaktur()" class="h-9 px-4 rounded-lg bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-xs font-semibold cursor-pointer">
                Tutup
            </button>
        </div>
    </div>
</div>

<script>
    window.__fakturInstallmentMap = @json($installmentMap ?? []);

    function formatRpAccModal(val) {
        return 'Rp ' + new Intl.NumberFormat('id-ID').format(Number(val) || 0);
    }

    function escapeHtmlAcc(str) {
        return String(str ?? '').replace(/[&<>"']/g, (m) => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        })[m]);
    }

    function bukaModalRiwayatFaktur(noFaktur, namaPartner) {
        const data = (window.__fakturInstallmentMap || {})[noFaktur] || null;
        const modal = document.getElementById('modalRiwayatFakturAcc');
        if (!modal || !data) return;

        document.getElementById('mrfNoFaktur').textContent = noFaktur;
        document.getElementById('mrfSubtitle').textContent = namaPartner ? ('Pembayar / Agen: ' + namaPartner) : 'Rincian semua pembayaran masuk atas faktur ini';
        document.getElementById('mrfCount').textContent = (data.total_count || 0) + 'x Pembayaran';
        document.getElementById('mrfPulledTotal').textContent = formatRpAccModal(data.pulled_nominal || 0);
        document.getElementById('mrfUnpulledTotal').textContent = formatRpAccModal(data.unpulled_nominal || 0);

        const tbody = document.getElementById('mrfTableBody');
        const items = Array.isArray(data.items) ? data.items : [];
        if (items.length === 0) {
            tbody.innerHTML = '<tr><td colspan="7" class="py-6 text-center text-slate-400">Belum ada pembayaran kasir maupun resmi yang tercatat pada faktur ini.</td></tr>';
        } else {
            tbody.innerHTML = items.map((item) => {
                const badgeClass = item.pulled
                    ? 'bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200'
                    : 'bg-amber-50 text-amber-800 border border-amber-200';
                return `
                    <tr>
                        <td class="py-2.5 px-3 font-bold text-slate-900 whitespace-nowrap">Bayar ke-${item.pembayaran_ke}</td>
                        <td class="py-2.5 px-3 font-mono tabular-nums text-slate-600 whitespace-nowrap">${escapeHtmlAcc(item.tanggal)}</td>
                        <td class="py-2.5 px-3 font-mono font-bold text-kp-blue-700 whitespace-nowrap">${escapeHtmlAcc(item.no_bkm)}</td>
                        <td class="py-2.5 px-3 font-mono text-slate-600 whitespace-nowrap">${escapeHtmlAcc(item.no_bsk)}</td>
                        <td class="py-2.5 px-3 font-mono uppercase text-slate-700 whitespace-nowrap">${escapeHtmlAcc(item.metode)}</td>
                        <td class="py-2.5 px-3 font-mono tabular-nums font-bold text-slate-900 text-right whitespace-nowrap">${escapeHtmlAcc(item.nominal_rp)}</td>
                        <td class="py-2.5 px-3 whitespace-nowrap">
                            <span class="px-2 py-0.5 rounded text-[10px] font-semibold ${badgeClass}">${escapeHtmlAcc(item.status_label)}</span>
                        </td>
                    </tr>
                `;
            }).join('');
        }

        const pendingWrap = document.getElementById('mrfPendingBskWrap');
        const pendingList = document.getElementById('mrfPendingBskList');
        const pendingItems = Array.isArray(data.pending_bsk_items) ? data.pending_bsk_items : [];
        if (pendingItems.length > 0) {
            pendingWrap.classList.remove('hidden');
            pendingList.innerHTML = pendingItems.map((b) =>
                `<div class="flex items-center justify-between bg-white px-3 py-1.5 rounded-lg border border-amber-200">
                    <span><strong class="font-mono">${escapeHtmlAcc(b.no_bsk)}</strong> &bull; ${escapeHtmlAcc(b.kolektor)} (${escapeHtmlAcc(b.tanggal)})</span>
                    <strong class="font-mono">${escapeHtmlAcc(b.nominal_rp)}</strong>
                </div>`
            ).join('');
        } else {
            pendingWrap.classList.add('hidden');
            pendingList.innerHTML = '';
        }

        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function tutupModalRiwayatFaktur() {
        const modal = document.getElementById('modalRiwayatFakturAcc');
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
</script>
