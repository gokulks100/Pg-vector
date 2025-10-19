<?php
namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use App\Service\Summarizer;
use App\Service\OpenAIService;
use Ramsey\Uuid\Uuid;

class GenerateAllEmbeddingsJob implements ShouldQueue
{
    use InteractsWithQueue, Queueable, SerializesModels;

    public array $tables;

    public function __construct(array $tables)
    {
        $this->tables = $tables;
    }

    public function handle(Summarizer $summarizer, OpenAIService $openai)
    {
        $allRows = collect();

        // Step 1: Collect all rows from all tables
        foreach ($this->tables as $table) {
            $existingIds = DB::table('embeddings')
                ->where('source_table', $table)
                ->pluck('source_id')
                ->toArray();

            $rows = DB::table($table)
                ->whereNotIn('id', $existingIds)
                ->get();

            // Only include rows if they exist
            if ($rows->isNotEmpty()) {
                $rows = $rows->map(fn($row) => (object)[
                    'source_table' => $table,
                    'source_id' => $row->id,
                    'row_data' => $row
                ]);
                $allRows = $allRows->merge($rows);
            }
        }

        if ($allRows->isEmpty()) return;

        // Step 2: Prepare all texts for embedding
        $texts = $allRows->map(fn($item) => $summarizer->summarizeRow($item->source_table, $item->row_data))->toArray();

        // Step 3: Single OpenAI embeddings call
        $vectors = $openai->createEmbeddingsBatch($texts);

        // Step 4: Save all embeddings to DB
        foreach ($allRows as $index => $item) {
            DB::table('embeddings')->updateOrInsert(
                [
                    'source_table' => $item->source_table,
                    'source_id' => $item->source_id
                ],
                [
                    'id' => (string) Uuid::uuid4(),
                    'model' => 'text-embedding-3-small',
                    'content' => $texts[$index],
                    'embedding' => json_encode($vectors[$index]),
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }
    }
}
