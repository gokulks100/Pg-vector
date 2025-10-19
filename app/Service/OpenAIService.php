<?php

namespace App\Service;

use Illuminate\Support\Facades\Http;

class OpenAIService
{
    protected string $apiKey;
    protected string $baseUrl;

    public function __construct()
    {
        $this->apiKey = config('services.openai.key', env('OPENAI_API_KEY'));
        $this->baseUrl = env('OPENAI_API_URL', 'https://api.openai.com/v1');
    }

    /**
     * Create an embedding from text
     */
    public function createEmbedding(string $text, string $model = 'text-embedding-3-small'): array
    {
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $this->apiKey,
            'Content-Type'  => 'application/json',
        ])->post("{$this->baseUrl}/embeddings", [
            'model' => $model,
            'input' => $text,
        ]);

        if ($response->failed()) {
            throw new \Exception("OpenAI Embedding API error: " . $response->body());
        }

        return $response->json('data.0.embedding');
    }


    public function createEmbeddingsBatch(array $texts, string $model = 'text-embedding-3-small'): array
    {

        \Log::debug("sd");
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $this->apiKey,
            'Content-Type'  => 'application/json',
        ])->post("{$this->baseUrl}/embeddings", [
            'model' => $model,
            'input' => $texts,
        ]);

        if ($response->failed()) {
            throw new \Exception("OpenAI Embedding API error: " . $response->body());
        }

        $data = $response->json('data');

        // Extract all embeddings from response
        return array_map(fn($item) => $item['embedding'], $data);
    }

    /**
     * Ask a question using ChatGPT model
     */
    public function askQuestion(string $context, string $question, string $model = 'gpt-4o-mini'): string
    {
        // $prompt = "You are a data assistant. Use only the context below to answer.\n\nContext:\n{$context}\n\nQuestion: {$question}";
        $prompt = <<<PROMPT
            You are an intelligent and brilliant business data analyst who writes clear, insightful summaries of database results.

            🎯 **Your Goal:**
            Explain the findings from the data in a well-formatted, professional way — as if presenting to an executive team.

            🧠 **Guidelines:**
            1. Write in clear, concise English — professional but approachable.
            2. Highlight important metrics in **bold** (e.g., **$124,300**, **42%**, **7 days**).
            3. Use **lists**, **headings**, and **sections** for readability.
            4. Focus on insights — totals, averages, trends, comparisons, anomalies.
            5. Never show SQL or code — only the interpreted meaning.
            6. If data is empty or unclear, explain it gracefully.
            7. Be confident, not speculative — use what’s in the data.

            ---

            # 🧾 Question:
            {$question}

            # 🧩 Context / Data Summary:
            {$context}

            ---

            Now write a clear, visually structured answer with bullet points, short sentences, and helpful highlights.
        PROMPT;


        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $this->apiKey,
            'Content-Type'  => 'application/json',
        ])->post("{$this->baseUrl}/chat/completions", [
            'model' => $model,
            'messages' => [
                ['role' => 'system', 'content' => 'You are a highly accurate and context-grounded data assistant that answers strictly from provided text.'],
                ['role' => 'user', 'content' => $prompt],
            ],
            'max_tokens' => 300,
        ]);

        if ($response->failed()) {
            throw new \Exception("OpenAI Chat API error: " . $response->body());
        }

        return $response->json('choices.0.message.content');
    }


    public function askQuestionFeature(string $context, string $question, string $model = 'gpt-4o-mini'): string
    {
        // Optimized context-grounded prompt for accurate data retrieval
        $prompt = <<<PROMPT
            You are a precise data analysis assistant.
            Use ONLY the information provided in the "Context" section to answer the question below.
            Do NOT use outside knowledge or make assumptions.
            If the answer is not clearly available in the context, reply exactly with:
            "I don't have enough information to answer that."

            Context:
            {$context}

            Question:
            {$question}

            Provide the most accurate and concise answer based strictly on the context.
            PROMPT;

        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $this->apiKey,
            'Content-Type'  => 'application/json',
        ])->post("{$this->baseUrl}/chat/completions", [
            'model' => $model,
            'messages' => [
                [
                    'role' => 'system',
                    'content' => 'You are a highly accurate and context-grounded data assistant that answers strictly from provided text.',
                ],
                [
                    'role' => 'user',
                    'content' => $prompt,
                ],
            ],
            'max_tokens' => 300,
            'temperature' => 0.1, // lower = more deterministic and factual
        ]);

        if ($response->failed()) {
            throw new \Exception("OpenAI Chat API error: " . $response->body());
        }

        return trim($response->json('choices.0.message.content'));
    }
}
