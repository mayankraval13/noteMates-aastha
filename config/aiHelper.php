<?php
function openAiChat($system, $user, $temperature = 0.3) {
    $apiKey = getenv('OPENAI_API_KEY');
    if (!$apiKey) {
        return ["error" => "Missing OPENAI_API_KEY environment variable."];
    }

    $payload = [
        "model" => "gpt-4o-mini",
        "messages" => [
            ["role" => "system", "content" => $system],
            ["role" => "user", "content" => $user]
        ],
        "temperature" => $temperature
    ];

    $ch = curl_init('https://api.openai.com/v1/chat/completions');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $apiKey
    ]);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));

    $response = curl_exec($ch);
    if ($response === false) {
        return ["error" => "OpenAI request failed: " . curl_error($ch)];
    }
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $data = json_decode($response, true);
    if ($httpCode >= 400) {
        $msg = $data['error']['message'] ?? 'Unknown error from OpenAI';
        return ["error" => "OpenAI error: " . $msg];
    }

    return ["content" => $data['choices'][0]['message']['content'] ?? ''];
}

function generateQuestionsFromText($text) {
    $excerpt = substr(trim($text), 0, 14000);
    if ($excerpt === '') {
        return ["error" => "No readable text found in the PDF."];
    }

    $system = "You create accurate study questions strictly grounded in the provided lecture notes. "
        . "Each question must be answerable from the text. Return ONLY valid JSON.";
    $user = "From the notes below, create exactly 3 question-answer pairs for student practice.\n"
        . "Rules:\n"
        . "- Questions must test understanding of key facts, definitions, and concepts from the text.\n"
        . "- Answers must be concise (1-3 sentences) and factually correct based ONLY on the text.\n"
        . "- Do not invent information not present in the notes.\n"
        . "Return JSON array: [{\"question\":\"...\",\"answer\":\"...\"}]\n\n"
        . "NOTES:\n" . $excerpt;

    $result = openAiChat($system, $user, 0.2);
    if (isset($result['error'])) {
        return $result;
    }

    $content = $result['content'];
    $parsed = json_decode($content, true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($parsed)) {
        $normalized = normalizeQuestions($parsed);
        if (!empty($normalized)) {
            foreach ($normalized as &$q) {
                $q['source_context'] = $excerpt;
            }
            unset($q);
            return $normalized;
        }
    }

    if (preg_match('/\[[\s\S]*\]/', $content, $m)) {
        $parsed = json_decode($m[0], true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($parsed)) {
            $normalized = normalizeQuestions($parsed);
            foreach ($normalized as &$q) {
                $q['source_context'] = $excerpt;
            }
            unset($q);
            return $normalized;
        }
    }

    return ["error" => "Failed to parse questions from AI response."];
}

function gradeAnswerWithAI($question, $correctAnswer, $studentAnswer, $sourceContext = '') {
    $system = "You grade student answers for accuracy. Respond with ONLY valid JSON: {\"correct\": true|false, \"feedback\": \"brief explanation\"}";
    $user = "Question: {$question}\n"
        . "Reference answer: {$correctAnswer}\n"
        . "Student answer: {$studentAnswer}\n";
    if ($sourceContext) {
        $user .= "Source notes excerpt:\n" . substr($sourceContext, 0, 4000) . "\n";
    }
    $user .= "\nMark correct if the student answer captures the same meaning, even with different wording. "
        . "Mark incorrect only if factually wrong or missing the key point.";

    $result = openAiChat($system, $user, 0.1);
    if (isset($result['error'])) {
        return null;
    }

    $content = $result['content'];
    $parsed = json_decode($content, true);
    if (json_last_error() !== JSON_ERROR_NONE && preg_match('/\{[\s\S]*\}/', $content, $m)) {
        $parsed = json_decode($m[0], true);
    }
    if (!is_array($parsed) || !isset($parsed['correct'])) {
        return null;
    }
    return [
        'correct' => (bool)$parsed['correct'],
        'feedback' => trim($parsed['feedback'] ?? '')
    ];
}

function normalizeQuestions($arr) {
    $out = [];
    foreach ($arr as $item) {
        if (is_array($item)) {
            $q = $item['question'] ?? $item['q'] ?? $item['prompt'] ?? null;
            $a = $item['answer'] ?? $item['a'] ?? $item['solution'] ?? null;
        } else {
            $q = null; $a = null;
        }
        if ($q && $a) {
            $out[] = ["question" => trim($q), "answer" => trim($a)];
        }
    }
    return $out;
}

function gradeAnswerLocally($answerText, $correct) {
    $aLower = strtolower(trim($answerText));
    $cLower = strtolower(trim($correct));
    if ($aLower === '' || $cLower === '') {
        return false;
    }
    if (strpos($aLower, $cLower) !== false || strpos($cLower, $aLower) !== false) {
        return true;
    }
    $len = max(strlen($aLower), strlen($cLower));
    $dist = levenshtein(substr($aLower, 0, 255), substr($cLower, 0, 255));
    return $len > 0 && ($dist / $len) < 0.35;
}
