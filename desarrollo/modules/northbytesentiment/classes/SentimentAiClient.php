<?php

declare(strict_types=1);

final class SentimentAiClient
{
    public static function analyzeSentiment(string $text, array $settings): string
    {
        $sentiments = $settings['sentiments'];

        $prompt = strtr($settings['sentiment_prompt'], [
            '{llista_sentiments}' => implode(', ', $sentiments),
            '{text_usuari}' => $text,
        ]);

        $sentiment = mb_strtolower(
            trim(self::generate($prompt, $settings)),
            'UTF-8'
        );

        // Quitar signos sobrantes de la respuesta.
        $sentiment = trim($sentiment, " \t\n\r\0\x0B\"'`.,:;!?");

        $allowed = array_map(
            static fn(string $label): string =>
                mb_strtolower(trim($label), 'UTF-8'),
            $sentiments
        );

        // Corregir variaciones conocidas del modelo.
        $aliases = [
            'alegra' => 'alegria',
            'alegría' => 'alegria',
        ];

        if (isset($aliases[$sentiment])) {
            $sentiment = $aliases[$sentiment];
        }

        // Solo aceptar sentimientos configurados.
        if (!in_array($sentiment, $allowed, true)) {
            throw new RuntimeException(
                'Ollama etiqueta no permesa: ' . json_encode($sentiment, JSON_UNESCAPED_UNICODE)
            );
        }

        return $sentiment;
    }

    public static function generateReply(string $text, string $sentiment, array $settings): string
    {
        $prompt = strtr($settings['reply_prompt'], [
            '{sentiment}' => $sentiment,
            '{text_usuari}' => $text,
        ]);

        $reply = self::generate($prompt, $settings);

        // Eliminar emojis aunque el modelo ignore el prompt.
        $reply = preg_replace(
            '/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}\x{FE0F}]/u',
            '',
            $reply
        ) ?? $reply;

        // Eliminar espacios duplicados.
        $reply = preg_replace('/[ \t]{2,}/u', ' ', $reply) ?? $reply;

        return rtrim(mb_substr($reply, 0, 200, 'UTF-8'));
    }

    private static function generate(string $prompt, array $settings): string
    {
        $payload = json_encode([
            'model' => $settings['model'],
            'prompt' => $prompt,
            'stream' => false,
        ], JSON_THROW_ON_ERROR);

        $curl = curl_init($settings['api_url']);
        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 120,
        ]);

        $body = curl_exec($curl);
        if ($body === false) {
            throw new RuntimeException('Error de connexió amb Ollama: ' . curl_error($curl));
        }

        $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        if ($status < 200 || $status >= 300) {
            throw new RuntimeException("Ollama ha retornat HTTP $status.");
        }

        $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        $response = $data['response'] ?? null;
        if (!is_string($response) || trim($response) === '') {
            throw new RuntimeException('Ollama ha retornat una resposta buida o invàlida.');
        }

        return trim($response);
    }
}
