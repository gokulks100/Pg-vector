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
       Schema::create('embeddings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->text('model');
            $table->text('source_table');
            $table->string('source_id');
            $table->vector('embedding', 1536);
            $table->text('content');
            $table->timestamps();
        });

         DB::statement("
            CREATE INDEX IF NOT EXISTS embeddings_embedding_ivfflat_idx
            ON embeddings
            USING ivfflat (embedding vector_l2_ops)
            WITH (lists = 500);
        ");

    }


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("DROP INDEX IF EXISTS embeddings_embedding_ivfflat_idx;");

        Schema::dropIfExists('embeddings');

    }
};
