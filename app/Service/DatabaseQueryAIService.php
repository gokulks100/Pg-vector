<?php

namespace App\Service;

use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Service\OpenAIService;

class DatabaseQueryAIService
{
    protected OpenAIService $openAI;
    protected int $topK = 10; // Default number of chunks

    public function __construct(OpenAIService $openAI)
    {
        $this->openAI = $openAI;
    }

    /**
     * Main entry point for AI data queries
     */
    public function ask(string $question): string
    {
        // 1️⃣ Detect date range (e.g., "last 7 days", "yesterday", "today")
        [$startDate, $endDate] = $this->detectDateRange($question);

        // 2️⃣ Create embedding for the question
        $questionEmbedding = $this->openAI->createEmbedding($question);

        // 3️⃣ Get relevant context chunks from embeddings table
        $contextRows = $this->getRelevantContext($questionEmbedding, $startDate, $endDate);

        if (empty($contextRows)) {
            return "I don't have enough information to answer that.";
        }

        // 4️⃣ Build context
        $contextText = $this->buildContextText($contextRows);

        // 5️⃣ Ask GPT
        return $this->askGPTWithContext($contextText, $question);
    }

    /**
     * Detects date range from a natural language question
     */
    protected function detectDateRange(string $question): array
    {
        $now = Carbon::now();

        if (preg_match('/last\s+(\d+)\s+day/i', $question, $match)) {
            $days = (int)$match[1];
            return [$now->copy()->subDays($days)->startOfDay(), $now->endOfDay()];
        }

        if (str_contains(strtolower($question), 'yesterday')) {
            return [$now->copy()->subDay()->startOfDay(), $now->copy()->subDay()->endOfDay()];
        }

        if (str_contains(strtolower($question), 'today')) {
            return [$now->copy()->startOfDay(), $now->endOfDay()];
        }

        if (str_contains(strtolower($question), 'last week')) {
            return [$now->copy()->subWeek()->startOfWeek(), $now->copy()->subWeek()->endOfWeek()];
        }

        // Default: last 30 days if no time reference found
        return [$now->copy()->subDays(30)->startOfDay(), $now->endOfDay()];
    }

    /**
     * Perform pgvector similarity search + date filtering
     */
    protected function getRelevantContext(array $questionEmbedding, Carbon $startDate, Carbon $endDate): array
    {
        $vectorString = 'ARRAY[' . implode(',', $questionEmbedding) . ']';

        // If your embeddings table includes a `date` or `created_at` column, use it for filtering
        return DB::select("
            SELECT data
            FROM embeddings
            WHERE created_at BETWEEN ? AND ?
            ORDER BY embedding <=> {$vectorString} ASC
            LIMIT {$this->topK}
        ", [$startDate, $endDate]);
    }

    /**
     * Combine multiple embedding rows into a single context text
     */
    protected function buildContextText(array $rows): string
    {
        $chunks = array_map(fn($row) => is_array($row) ? $row['data'] : $row->data, $rows);
        return implode("\n\n", $chunks);
    }

    /**
     * Send question and context to GPT for final answer
     */
    protected function askGPTWithContext(string $context, string $question): string
    {
        $prompt = <<<PROMPT
You are a precise financial data assistant.
Use ONLY the "Context" section to answer the question.
Do NOT assume or invent numbers.
If the information is insufficient, say: "I don't have enough information to answer that."

Context:
{$context}

Question:
{$question}

Instructions:
- Use the context to sum up totals and averages where needed.
- Give numeric answers in USD where applicable.
- Be concise and strictly factual.
PROMPT;

        return $this->openAI->askQuestion($context, $question);
    }
}
