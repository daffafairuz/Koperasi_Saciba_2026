<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportLog extends Model
{
    use HasFactory, HasUuids;

    public const string JENIS_ANGGOTA_SW = 'ANGGOTA_SW';

    public const string JENIS_PIUTANG = 'PIUTANG';

    public const string JENIS_KAS_USAHA = 'KAS_USAHA';

    public const string JENIS_PEMBAYARAN = 'PEMBAYARAN';

    public const string JENIS_WORKBOOK = 'WORKBOOK_LENGKAP';

    public const string STATUS_SELESAI = 'SELESAI';

    public const string STATUS_SEBAGIAN = 'SEBAGIAN';

    public const string STATUS_GAGAL = 'GAGAL';

    protected $table = 'import_logs';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'jenis_import',
        'nama_file_asli',
        'format_file',
        'ukuran_bytes',
        'mode_import',
        'total_baris',
        'baris_dibuat',
        'baris_diperbarui',
        'baris_dilewati',
        'baris_error',
        'status',
        'ringkasan_json',
        'diimpor_oleh',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ukuran_bytes' => 'integer',
            'total_baris' => 'integer',
            'baris_dibuat' => 'integer',
            'baris_diperbarui' => 'integer',
            'baris_dilewati' => 'integer',
            'baris_error' => 'integer',
            'ringkasan_json' => 'array',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function diimporOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diimpor_oleh');
    }

    public function labelJenis(): string
    {
        return match ($this->jenis_import) {
            self::JENIS_ANGGOTA_SW => 'Data Anggota & Saldo SW',
            self::JENIS_PIUTANG => 'Piutang / Pinjaman Migrasi',
            self::JENIS_KAS_USAHA => 'Transaksi Kas Usaha',
            self::JENIS_PEMBAYARAN => 'Setoran Pembayaran Massal',
            self::JENIS_WORKBOOK => 'Workbook Migrasi Multi-Sheet',
            default => $this->jenis_import,
        };
    }
}
