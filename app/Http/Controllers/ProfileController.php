<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\ActivityLog;
use App\Models\PembayaranIklan;
use App\Models\SistemConfig;
use App\Models\TransaksiKoran;
use App\Models\TransaksiOnline;
use App\Models\TransaksiPriangan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        $user = $request->user();
        $now = now();
        $role = strtolower(trim((string) $user->role));

        $stats = [
            'role'       => $role,
            'role_label' => $user->role_label,
            'ppn_persen' => SistemConfig::getPpnPersen(),
            'jam_cutoff' => SistemConfig::getJamCutoff(),
        ];

        if ($role === 'accounting') {
            $stats['stat_1_label'] = 'Jurnal Bulan Ini';
            $stats['stat_1_value'] = \App\Models\JurnalUmum::whereMonth('tanggal', $now->month)->whereYear('tanggal', $now->year)->count();

            $stats['stat_2_label'] = 'Beban Terverifikasi';
            $stats['stat_2_value'] = \App\Models\KasKeluar::whereMonth('tgl_transaksi', $now->month)->whereYear('tgl_transaksi', $now->year)->count();

            $stats['stat_3_label'] = 'Total Akun COA';
            $stats['stat_3_value'] = \App\Models\AkunPerkiraan::count();
        } elseif ($role === 'sirkulasi') {
            $stats['stat_1_label'] = 'Total Agen Aktif';
            $stats['stat_1_value'] = \App\Models\Agen::where('status', 'aktif')->count();

            $stats['stat_2_label'] = 'Faktur Sirkulasi';
            $stats['stat_2_value'] = \App\Models\Faktur::where('tipe_faktur', 'sirkulasi')->whereMonth('tanggal_faktur', $now->month)->whereYear('tanggal_faktur', $now->year)->count();

            $stats['stat_3_label'] = 'Cut-Off Sirkulasi';
            $stats['stat_3_value'] = SistemConfig::getJamCutoffSirkulasi() . ' WIB';
        } elseif ($role === 'kasir') {
            $stats['stat_1_label'] = 'Kwitansi Tercatat';
            $stats['stat_1_value'] = PembayaranIklan::where('kasir_user_id', $user->id)->whereMonth('tanggal_bayar', $now->month)->whereYear('tanggal_bayar', $now->year)->count();

            $stats['stat_2_label'] = 'Kas Masuk (BKM)';
            $stats['stat_2_value'] = \App\Models\KasMasuk::whereMonth('tgl_transaksi', $now->month)->whereYear('tgl_transaksi', $now->year)->count();

            $stats['stat_3_label'] = 'Kas Keluar (BKK)';
            $stats['stat_3_value'] = \App\Models\KasKeluar::whereMonth('tgl_transaksi', $now->month)->whereYear('tgl_transaksi', $now->year)->count();
        } elseif ($role === 'inkaso' || $role === 'petugas_inkaso') {
            $stats['stat_1_label'] = 'Penugasan Saya';
            $stats['stat_1_value'] = \App\Models\PenugasanInkaso::where('petugas_id', $user->id)->count();

            $stats['stat_2_label'] = 'Faktur Selesai';
            $stats['stat_2_value'] = \App\Models\PenugasanInkaso::where('petugas_id', $user->id)->where('status', 'selesai')->count();

            $stats['stat_3_label'] = 'Setoran BSK';
            $stats['stat_3_value'] = \App\Models\BukuSetoranKasir::where('petugas_id', $user->id)->count();
        } else {
            // Default: Divisi Iklan & Administrator
            $orderKoranUser = TransaksiKoran::where('input_oleh_user_id', $user->id)
                ->whereMonth('tanggal_transaksikoran', $now->month)
                ->whereYear('tanggal_transaksikoran', $now->year)
                ->count();

            $totalOrderDivisi = TransaksiKoran::whereMonth('tanggal_transaksikoran', $now->month)->whereYear('tanggal_transaksikoran', $now->year)->count()
                + TransaksiOnline::whereMonth('tanggal_transaksionline', $now->month)->whereYear('tanggal_transaksionline', $now->year)->count()
                + TransaksiPriangan::whereMonth('tanggal_transaksipriangan', $now->month)->whereYear('tanggal_transaksipriangan', $now->year)->count();

            $stats['stat_1_label'] = 'Order Diinput';
            $stats['stat_1_value'] = $orderKoranUser;

            $stats['stat_2_label'] = 'Total Order Divisi';
            $stats['stat_2_value'] = $totalOrderDivisi;

            $stats['stat_3_label'] = 'Batas Cut-Off';
            $stats['stat_3_value'] = SistemConfig::getJamCutoff() . ' WIB';
        }

        $recentLogs = ActivityLog::where('user_id', $user->id)
            ->latest()
            ->take(5)
            ->get();

        return view('profile.edit', [
            'user'       => $user,
            'stats'      => $stats,
            'recentLogs' => $recentLogs,
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
