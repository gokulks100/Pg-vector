<?php

use App\Service\DatabaseQueryAIService;
use App\Service\OpenAIService;
use Illuminate\Container\Attributes\Database;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

Route::post('/ask', function (Request $request, OpenAIService $openai) {

    $question = $request->input('question');
    if (! $question) {
        return response()->json(['error' => 'No question provided'], 400);
    }

    // ------------------------------
    // Step 1: Check cache to avoid repeated OpenAI calls
    // ------------------------------
    $cacheKey = 'ask:'.md5($question);
    if ($cached = Cache::get($cacheKey)) {
        return response()->json($cached);
    }

    // ------------------------------
    // Step 2: Create embedding for the question
    // ------------------------------
    $queryVec = $openai->createEmbedding($question);

    // ------------------------------
    // Step 3: Find top 8 similar embeddings (with parameter binding)
    // ------------------------------

    // Convert PHP array to Postgres vector literal
    $vectorLiteral = '[' . implode(',', $queryVec) . ']';

    // Use in query
    $results = DB::select("
        SELECT id, source_table, source_id, content, embedding <-> '{$vectorLiteral}'::vector AS distance
        FROM embeddings
        ORDER BY distance
        LIMIT 5
    ");

    if (empty($results)) {
        $response = [
            'question' => $question,
            'answer' => 'No relevant data found in embeddings.',
            'matched' => [],
        ];
        // Cache::put($cacheKey, $response, 3600); // cache 1 hour

        return response()->json($response);
    }

    // ------------------------------
    // Step 4: Build context text from matched embeddings
    // ------------------------------
    // $contexts = [];
    // foreach ($results as $r) {
    //     $contexts[] = strtoupper($r->source_table) . ': ' . $r->content;
    // }
    // $contextText = implode("\n", $contexts);
    $contextText = collect($results)->map(fn($r) => strtoupper($r->source_table) . ': ' . $r->content)->implode("\n");

    // ------------------------------
    // Step 5: Ask OpenAI Chat API using the context
    // ------------------------------
    $answer = $openai->askQuestion($contextText, $question);

    $response = [
        'question' => $question,
        'answer' => $answer,
        'contextText' => $contextText,
    ];

    // Cache the answer for 1 hour
    // Cache::put($cacheKey, $response, 3600);

    return response()->json($response);
});


Route::get('nextgen-ask',function(DatabaseQueryAIService $aiService){
    $question = request('question'); // e.g. from API JSON input
    $answer = $aiService->ask($question);

    return response()->json([
        'question' => $question,
        'answer' => $answer,
    ]);
});
