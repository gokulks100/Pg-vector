<?php

namespace App\Console\Commands;

use App\Jobs\GenerateAllEmbeddingsJob;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Jobs\GenerateEmbeddingJob;

class GenerateAllEmbeddings extends Command
{
    protected $signature = 'embeddings:generate {--table=*}';
    protected $description = 'Generate embeddings for rows (can pass --table=transactions --table=orders)';

    public function handle()
    {
        $tables = $this->option('table');

        if (!$tables) {
            $tables = DB::select("
                SELECT tablename
                FROM pg_tables
                WHERE schemaname = 'public'
            ");
            // extract table names from objects
            $tables = array_map(fn($t) => $t->tablename, $tables);
        }

        $remove = ["cache_locks","cache", "migrations","password_reset_tokens","sessions","jobs","job_batches","failed_jobs","embeddings"];
        $tables = array_values(array_diff($tables, $remove));


        dispatch(new GenerateAllEmbeddingsJob($tables, 1000));
        // foreach ($tables as $table) {
        //     $pk = DB::getSchemaBuilder()->getColumnListing($table);

        //     // Use common id fields
        //     $idColumn = in_array('id', $pk) ? 'id' : (in_array('order_id', $pk) ? 'order_id' : $pk[0]);

        //     $this->info("Queueing rows from {$table} using primary key {$idColumn}");

        //     $tables = DB::table($table)->limit(1000)->get();



        //     foreach ($tables as $row) {
        //         $id = $row->{$idColumn};
        //         dispatch(new GenerateEmbeddingJob($table, $id));
        //     }
        // }

        $this->info("Queued jobs. Run your queue worker to process them.");
    }
}
