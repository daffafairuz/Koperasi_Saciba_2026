<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TransaksiKasUsaha;
use App\Services\Export\LaporanExportService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    public function __construct(
        private readonly LaporanExportService $exportService,
    ) {}

    /**
     * Halaman Pusat Laporan & Export Excel/CSV (Bento Grid 6 kartu laporan).
     */
    public function index(): View
    {
        $kategoriTersedia = array_merge(
            ['SALDO_AWAL' => 'Saldo Awal'],
            KasUsahaController::KATEGORI_STANDAR,
        );

        foreach (TransaksiKasUsaha::query()->distinct()->pluck('kategori') as $kategoriDb) {
            if (! isset($kategoriTersedia[$kategoriDb])) {
                $kategoriTersedia[$kategoriDb] = str_replace('_', ' ', ucwords(strtolower($kategoriDb), '_'));
            }
        }

        return view('admin.laporan.index', [
            'katalog' => $this->exportService->katalog(),
            'kategoriTersedia' => $kategoriTersedia,
            'bulanIni' => now('Asia/Jakarta')->format('Ym'),
            'awalBulan' => now('Asia/Jakarta')->startOfMonth()->toDateString(),
            'hariIni' => now('Asia/Jakarta')->toDateString(),
        ]);
    }

    /**
     * Memproses download laporan dalam format .xlsx atau .csv sesuai filter.
     */
    public function export(Request $request, string $jenis): StreamedResponse
    {
        $format = strtolower((string) $request->query('format', 'xlsx'));
        $filters = $request->only([
            'status',
            'jenis_pinjaman',
            'metode_bayar',
            'jenis_arus',
            'kategori',
            'periode_dari',
            'periode_sampai',
            'tanggal_dari',
            'tanggal_sampai',
        ]);

        return $this->exportService->export($jenis, $format, $filters);
    }
}
