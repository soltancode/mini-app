<?php

function json_response(string $status, string $message, array $fields = []): void
{
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'status' => $status,
        'message' => $message,
        'fields' => $fields,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}


function filter_text(?string $v, int $max = 120): string
{
    // Basic input filtering: trim + strip tags + limit length
    $v = (string) $v;
    $v = trim($v);
    $v = strip_tags($v);
    if (mb_strlen($v) > $max) {
        $v = mb_substr($v, 0, $max);
    }
    return $v;
}


function escape(?string $v): string
{
    return htmlspecialchars($v ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
