<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Make sure the pgvector extension is installed
        DB::statement('CREATE EXTENSION IF NOT EXISTS vector;');

        // Create IVF index on embedding column
        DB::statement("
            CREATE INDEX IF NOT EXISTS embeddings_embedding_ivfflat_idx
            ON embeddings
            USING ivfflat (embedding vector_l2_ops)
            WITH (lists = 100);
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
                DB::statement("DROP INDEX IF EXISTS embeddings_embedding_ivfflat_idx;");

    }
};
