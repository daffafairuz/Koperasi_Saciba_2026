<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ImportLog;
use App\Models\User;
use App\Services\Export\ExcelStyleHelper;
use App\Services\Import\ExcelImportService;
use App\Services\Import\TemplateGeneratorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ImportController extends Controller
{
    public function __construct(
        private readonly ExcelImportService $importService,
        private readonly TemplateGeneratorService $templateService,
        private readonly ExcelStyleHelper $styleHelper,
    ) {}

    /**
     * Halaman utama Import Data Excel/CSV beserta daftar template & riwayat audit import_logs.
     */
    public function index(): View
    {
        $logs = ImportLog::query()
            ->with('diimporOleh:id,nama_lengkap,nomor_anggota')
            ->orderByDesc('created_at')
            ->paginate(10);

        return view('admin.import.index', [
            'templates' => $this->templateService->definitions(),
            'logs' => $logs,
            'periodeDefault' => now('Asia/Jakarta')->subMonth()->format('Ym'),
            'tanggalCutOffDefault' => now('Asia/Jakarta')->toDateString(),
        ]);
    }

    /**
     * Mengunduh template baku .xlsx atau .csv untuk jenis import tertentu.
     */
    public function downloadTemplate(string $jenis, string $format): StreamedResponse
    {
        $jenisUpper = strtoupper($jenis);

        return $this->templateService->download($jenisUpper, $format);
    }

    /**
     * Tahap 1 (Dry-Run): Upload file, validasi & tampilkan pratinjau tanpa menulis ke database.
     */
    public function preview(Request $request): View|RedirectResponse
    {
        $validated = $request->validate([
            'jenis_import' => [
                'required',
                'string',
                Rule::in([
                    ImportLog::JENIS_ANGGOTA_SW,
                    ImportLog::JENIS_PIUTANG,
                    ImportLog::JENIS_KAS_USAHA,
                    ImportLog::JENIS_PEMBAYARAN,
                    ImportLog::JENIS_WORKBOOK,
                ]),
            ],
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:10240'],
            'mode_import' => ['nullable', 'string', Rule::in(['MIGRASI', 'TAMBAH_BARU'])],
            'periode_tutup_buku' => ['nullable', 'string', 'regex:/^\d{4}(0[1-9]|1[0-2])$/'],
            'tanggal_cut_off' => ['nullable', 'date'],
            'password_awal' => ['nullable', 'string', 'min:6', 'max:100'],
        ], [
            'jenis_import.required' => 'Jenis import wajib dipilih.',
            'jenis_import.in' => 'Jenis import tidak valid.',
            'file.required' => 'File Excel atau CSV wajib diunggah.',
            'file.mimes' => 'Format file harus .xlsx, .xls, atau .csv.',
            'file.max' => 'Ukuran file maksimal 10 MB.',
            'periode_tutup_buku.regex' => 'Format periode tutup buku harus YYYYMM (contoh: 202512).',
            'password_awal.min' => 'Kata sandi awal minimal 6 karakter.',
        ]);

        $file = $request->file('file');
        $extension = strtolower($file->getClientOriginalExtension());
        if ($validated['jenis_import'] === ImportLog::JENIS_WORKBOOK && ! in_array($extension, ['xlsx', 'xls'], true)) {
            return back()
                ->withErrors(['file' => 'Mode Workbook Multi-Sheet hanya mendukung format .xlsx atau .xls.'])
                ->withInput();
        }

        // Pastikan ekstensi CSV yang terbaca sebagai txt tetap diproses sebagai CSV
        $effectiveExt = $extension === 'txt' ? 'csv' : $extension;
        $storedName = 'import_'.Str::uuid().'.'.$effectiveExt;
        $storagePath = $file->storeAs('imports', $storedName, 'local');

        /** @var User $admin */
        $admin = $request->user();

        try {
            $preview = $this->importService->preview(
                storagePath: $storagePath,
                originalName: $file->getClientOriginalName(),
                extension: $effectiveExt,
                sizeBytes: (int) $file->getSize(),
                jenisImport: $validated['jenis_import'],
                options: [
                    'mode_import' => $validated['mode_import'] ?? 'MIGRASI',
                    'periode_tutup_buku' => $validated['periode_tutup_buku'] ?? '',
                    'tanggal_cut_off' => $validated['tanggal_cut_off'] ?? now('Asia/Jakarta')->toDateString(),
                    'password_awal' => $validated['password_awal'] ?? '',
                ],
                admin: $admin,
            );
        } catch (ValidationException $e) {
            Storage::disk('local')->delete($storagePath);
            throw $e;
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($storagePath);

            return back()
                ->withErrors(['file' => 'Gagal membaca file: '.$e->getMessage()])
                ->withInput();
        }

        return view('admin.import.preview', [
            'preview' => $preview,
        ]);
    }

    /**
     * Tahap 2 (Commit Atomik): Menyimpan hasil preview valid ke database (Strict Mode).
     */
    public function commit(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'uuid'],
        ]);

        /** @var User $admin */
        $admin = $request->user();

        $importLog = $this->importService->commit($validated['token'], $admin);

        return redirect()
            ->route('admin.import.logs.show', $importLog)
            ->with('success', "Import {$importLog->labelJenis()} selesai diproses ({$importLog->baris_dibuat} dibuat, {$importLog->baris_diperbarui} diperbarui, {$importLog->baris_dilewati} dilewati).");
    }

    /**
     * Mengunduh daftar error validasi hasil Dry-Run Preview sebagai CSV.
     */
    public function downloadErrors(Request $request, string $token): StreamedResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        $preview = $this->importService->getPreview($token, $admin);
        abort_if($preview === null, 404, 'Sesi preview tidak ditemukan atau sudah kedaluwarsa.');

        $errors = $preview['errors'] ?? [];
        $filename = 'error_import_'.now('Asia/Jakarta')->format('Ymd_His').'.csv';

        return response()->streamDownload(function () use ($errors): void {
            $out = fopen('php://output', 'wb');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Baris', 'Modul', 'Pesan Error']);
            foreach ($errors as $err) {
                fputcsv($out, [
                    $err['row'] ?? '-',
                    $this->styleHelper->sanitizeFormula((string) ($err['field'] ?? '-')),
                    $this->styleHelper->sanitizeFormula((string) ($err['message'] ?? '')),
                ]);
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Menampilkan detail audit log untuk satu transaksi import.
     */
    public function showLog(ImportLog $importLog): View
    {
        $importLog->load('diimporOleh:id,nama_lengkap,nomor_anggota');

        return view('admin.import.log', [
            'log' => $importLog,
        ]);
    }
}
