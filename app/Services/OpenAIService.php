<?php

namespace App\Services;

use App\Models\ApiKey;
use App\Models\SystemSetting;
use Illuminate\Support\Facades\Http;

class OpenAIService
{
    private ?ApiKey $credentials;
    private string $model;

    public function __construct()
    {
        $this->credentials = \Illuminate\Support\Facades\Cache::rememberForever('api_key_openai', function () {
            return ApiKey::where('service', 'openai')->first();
        });
        $this->model = SystemSetting::get('ai_model', 'gpt-4o-mini');
    }

    public function generateCaption(string $title, string $artist, string $platform, array $context = []): ?string
    {
        if (!$this->credentials || !$this->credentials->api_key) return null;

        $genre = $context['genre'] ?? 'music';
        $year = $context['release_year'] ?? 'recent';

        $prompt = "You are a social media expert for $platform. Write a short, engaging caption for the song '$title' by $artist. " .
                  "Context: $genre, released $year. " .
                  "It must be ready to post, including a couple of relevant emojis. Do not use quotes around the caption. " .
                  "If it's for TikTok, make it hooky. If it's for Instagram, make it aesthetic. Keep it under 200 characters.";

        return $this->callOpenAI($prompt);
    }

    public function estimateBpmAndKey(string $title, string $artist, string $genre): array
    {
        if (!$this->credentials || !$this->credentials->api_key) {
            return ['bpm' => '120', 'key' => 'C Maj']; // Safe fallback
        }

        $prompt = "Estimate the BPM (Beats Per Minute) and Musical Key for the song '$title' by $artist (Genre: $genre). " .
                  "Respond strictly in this JSON format: {\"bpm\": 120, \"key\": \"C Major\"}. Do not add any other text.";

        $response = $this->callOpenAI($prompt);
        
        try {
            $data = json_decode($response, true);
            if (isset($data['bpm']) && isset($data['key'])) {
                return [
                    'bpm' => (string) $data['bpm'],
                    'key' => $data['key'],
                ];
            }
        } catch (\Exception $e) {
            // Fallback
        }

        return ['bpm' => '120', 'key' => 'C Maj'];
    }

    private function callOpenAI(string $prompt): ?string
    {
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $this->credentials->api_key,
            'Content-Type' => 'application/json',
        ])->timeout(30)->post('https://api.openai.com/v1/chat/completions', [
            'model' => $this->model,
            'max_tokens' => 150,
            'messages' => [
                ['role' => 'user', 'content' => $prompt]
            ],
        ]);

        if ($response->successful()) {
            return $response->json('choices.0.message.content');
        }

        \Illuminate\Support\Facades\Log::error('OpenAI Error', ['status' => $response->status(), 'body' => $response->body()]);

        return null;
    }
}
