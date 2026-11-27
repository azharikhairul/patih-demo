<?php

namespace App\Console\Commands;

use App\Models\Document;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class ClearInspectionDocuments extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'documents:clear {--force : Lewati konfirmasi}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Menghapus semua dokumen pemeriksaan, riwayat versi, hasil inspeksi, dan file storage terkait';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if (! $this->option('force') && ! $this->confirm('Apakah Anda yakin ingin menghapus SEMUA dokumen pemeriksaan dan file fisiknya?')) {
            $this->info('Operasi dibatalkan.');
            return self::SUCCESS;
        }

        $this->warn('Memulai pembersihan data dokumen pemeriksaan...');

        // 1. Bersihkan Database dengan TRUNCATE (Reset auto-increment ID)
        DB::statement('SET FOREIGN_KEY_CHECKS = 0;');
        DB::table('inspection_results')->truncate();
        DB::table('inspection_runs')->truncate();
        DB::table('document_versions')->truncate();
        DB::table('documents')->truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS = 1;');

        $this->info('✓ Database berhasil dikosongkan (documents, document_versions, inspection_runs, inspection_results).');

        // 2. Hapus file fisik di storage/app/private/documents dan storage/app/documents
        Storage::disk('local')->deleteDirectory('documents');

        $docDir = storage_path('app/private/documents');
        if (File::exists($docDir)) {
            File::cleanDirectory($docDir);
        }

        $legacyDocDir = storage_path('app/documents');
        if (File::exists($legacyDocDir)) {
            File::cleanDirectory($legacyDocDir);
        }

        $this->info('✓ File upload dokumen di storage berhasil dihapus.');

        // 3. Bersihkan cache preprocessing PDF
        $cacheDir = storage_path('app/pdf_cache');
        if (File::exists($cacheDir)) {
            File::cleanDirectory($cacheDir);
            $this->info('✓ Cache preprocessing PDF berhasil dibersihkan.');
        }

        $this->newLine();
        $this->info('Selesai! Seluruh dokumen pemeriksaan dan file pendukung telah bersih.');

        return self::SUCCESS;
    }
}
