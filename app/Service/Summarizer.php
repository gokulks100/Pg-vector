<?php
namespace App\Service;

class Summarizer
{
    /**
     * Convert a row into a single text string for embedding
     */
    public function summarizeRow(string $table, $row): string
    {
        $data = is_array($row) ? $row : (array) $row;

        // Remove unwanted fields
        unset($data['embedding']);

        $summaryParts = [];
        foreach ($data as $key => $value) {
            $summaryParts[] = "{$key}: {$value}";
        }

        return ucfirst($table) . " | " . implode(", ", $summaryParts);
    }
}
