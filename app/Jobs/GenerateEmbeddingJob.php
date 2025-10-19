<?php
namespace App\Jobs;

use App\Service\OpenAIService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use OpenAI\Laravel\Facades\OpenAI;
use Ramsey\Uuid\Uuid;
use App\Service\Summarizer;

class GenerateEmbeddingJob implements ShouldQueue
{
    use InteractsWithQueue, Queueable, SerializesModels;

    public string $table;
    public $id; // source id (could be uuid or integer)

    public function __construct(string $table, $id)
    {
        $this->table = $table;
        $this->id = $id;
    }

    public function handle(Summarizer $summarizer)
    {
        $row = DB::table($this->table)->where('id', $this->id)->first();

        if (!$row) return;

        // create text summary
        $content = $summarizer->summarizeRow($this->table, $row);

        $openai = new OpenAIService;

        $vector = $openai->createEmbedding($content);

        // store in shared embeddings table
        DB::table('embeddings')->updateOrInsert(
            ['source_table' => $this->table,
                'source_id' => is_object($row) ? $row->id : $this->id],
            [
                'id' => (string) Uuid::uuid4(),
                'model' => 'text-embedding-3-small',
                'content' => $content,
                'embedding' => json_encode($vector),
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );


    }
}
