<?php
declare(strict_types=1);

function hasGermanEszettPhp(string $text): bool {
    return (bool)preg_match('/[ßẞ]/u', $text);
}

function toSwissSpellingPhp(string $text): string {
    return str_replace(['ß', 'ẞ'], ['ss', 'SS'], $text);
}

function extractWordTokensPhp(string $text): array {
    $tokens = [];
    if (preg_match_all('/\p{L}+/u', $text, $matches, PREG_OFFSET_CAPTURE)) {
        foreach ($matches[0] as $m) {
            $tokens[] = [
                'word' => $m[0],
                'start' => (int)$m[1],
                'end' => (int)$m[1] + strlen($m[0]),
            ];
        }
    }
    return $tokens;
}

function swissDictBinarySearch(string $target): bool {
    static $fp = null;
    static $fileSize = null;
    if ($fp === null) {
        $dictPath = __DIR__ . '/de-ch-words.txt';
        if (!is_file($dictPath)) {
            return false;
        }
        $fp = fopen($dictPath, 'rb');
        $fileSize = filesize($dictPath);
    }
    if (!$fp || !$fileSize) {
        return false;
    }

    $low = 0;
    $high = $fileSize - 1;

    while ($low <= $high) {
        $mid = intdiv($low + $high, 2);
        // Step backward from $mid to the start of its line
        $lineStart = $mid;
        while ($lineStart > 0) {
            fseek($fp, $lineStart - 1);
            $ch = fgetc($fp);
            if ($ch === "\n") {
                break;
            }
            $lineStart--;
        }

        fseek($fp, $lineStart);
        $line = fgets($fp);
        if ($line === false) {
            break;
        }
        $nextPos = ftell($fp);
        if ($nextPos === false) {
            break;
        }

        $word = rtrim($line, "\r\n");
        $cmp = strcmp($word, $target);
        if ($cmp === 0) {
            return true;
        }
        if ($cmp < 0) {
            $low = $nextPos;
        } else {
            $high = $lineStart - 1;
        }
    }

    return false;
}

function swissDictPrefixLookup(string $prefix, int $limit = 40): array {
    $dictPath = __DIR__ . '/de-ch-words.txt';
    if (!is_file($dictPath) || $prefix === '') {
        return [];
    }
    $fp = fopen($dictPath, 'rb');
    $fileSize = filesize($dictPath);
    if (!$fp || !$fileSize) {
        return [];
    }

    $low = 0;
    $high = $fileSize - 1;
    $firstPos = $fileSize;

    while ($low <= $high) {
        $mid = intdiv($low + $high, 2);
        $lineStart = $mid;
        while ($lineStart > 0) {
            fseek($fp, $lineStart - 1);
            if (fgetc($fp) === "\n") {
                break;
            }
            $lineStart--;
        }
        fseek($fp, $lineStart);
        $line = fgets($fp);
        if ($line === false) {
            break;
        }
        $nextPos = ftell($fp);
        $word = rtrim($line, "\r\n");
        if (strcmp($word, $prefix) >= 0) {
            $firstPos = $lineStart;
            $high = $lineStart - 1;
        } else {
            $low = (int)$nextPos;
        }
    }

    $candidates = [];
    if ($firstPos < $fileSize) {
        fseek($fp, $firstPos);
        for ($i = 0; $i < $limit; $i++) {
            $line = fgets($fp);
            if ($line === false) {
                break;
            }
            $word = rtrim($line, "\r\n");
            if (!str_starts_with($word, $prefix)) {
                break;
            }
            $candidates[] = $word;
        }
    }
    fclose($fp);
    return $candidates;
}

function getApprovedWordsMapPhp(PDO $pdo): array {
    $stmt = $pdo->query('SELECT word FROM spelling_approved_words');
    $map = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $w = mb_strtolower(trim((string)$row['word']), 'UTF-8');
        if ($w !== '') {
            $map[$w] = true;
        }
    }
    return $map;
}

function isTokenLocallyValidPhp(string $word, bool $isFirstToken, array $approvedWords): bool {
    if (hasGermanEszettPhp($word)) {
        return false;
    }
    $lower = mb_strtolower($word, 'UTF-8');
    if (isset($approvedWords[$lower])) {
        return true;
    }
    if (swissDictBinarySearch($lower)) {
        return true;
    }
    if ($isFirstToken && mb_strlen($word, 'UTF-8') > 1) {
        $decap = mb_strtolower(mb_substr($word, 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($word, 1, null, 'UTF-8');
        if (swissDictBinarySearch(mb_strtolower($decap, 'UTF-8'))) {
            return true;
        }
    }
    return false;
}

function suggestSwissWordPhp(string $word): ?string {
    $lower = mb_strtolower($word, 'UTF-8');
    // 1. Check collapsed double letters (e.g. Pinguinn -> Pinguin)
    $collapsed = preg_replace('/(.)\1+/u', '$1', $lower) ?? $lower;
    if ($collapsed !== $lower && swissDictBinarySearch($collapsed)) {
        $isCap = mb_substr($word, 0, 1, 'UTF-8') === mb_strtoupper(mb_substr($word, 0, 1, 'UTF-8'), 'UTF-8');
        return $isCap
            ? mb_strtoupper(mb_substr($collapsed, 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($collapsed, 1, null, 'UTF-8')
            : $collapsed;
    }

    // 2. Prefix neighborhood lookup with Levenshtein distance <= 2
    $prefix = mb_substr($lower, 0, min(4, mb_strlen($lower, 'UTF-8')), 'UTF-8');
    if (mb_strlen($prefix, 'UTF-8') >= 2) {
        $candidates = swissDictPrefixLookup($prefix, 60);
        $best = null;
        $bestDist = 3;
        foreach ($candidates as $cand) {
            if (strlen($cand) > 255 || strlen($lower) > 255) continue;
            $dist = levenshtein($lower, $cand);
            if ($dist > 0 && $dist < $bestDist) {
                $bestDist = $dist;
                $best = $cand;
            }
        }
        if ($best !== null) {
            $isCap = mb_substr($word, 0, 1, 'UTF-8') === mb_strtoupper(mb_substr($word, 0, 1, 'UTF-8'), 'UTF-8');
            return $isCap
                ? mb_strtoupper(mb_substr($best, 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($best, 1, null, 'UTF-8')
                : $best;
        }
    }
    return null;
}

function evaluateTermSpellingPhp(string $rawTermName, array $approvedWords): array {
    $original = trim($rawTermName);
    $hasEszett = hasGermanEszettPhp($original);
    $swissBase = toSwissSpellingPhp($original);
    $tokens = extractWordTokensPhp($swissBase);

    $unknownCount = 0;
    $next = $swissBase;
    $changed = false;

    for ($i = count($tokens) - 1; $i >= 0; $i--) {
        $tok = $tokens[$i];
        if (isTokenLocallyValidPhp($tok['word'], $i === 0, $approvedWords)) {
            continue;
        }
        $unknownCount++;
        $cand = suggestSwissWordPhp($tok['word']);
        if ($cand !== null && mb_strtolower($cand, 'UTF-8') !== mb_strtolower($tok['word'], 'UTF-8')) {
            $next = substr($next, 0, $tok['start']) . $cand . substr($next, $tok['end']);
            $changed = true;
        }
    }

    if ($unknownCount === 0) {
        if ($hasEszett) {
            return [
                'status' => 'needs_review',
                'suggestion' => $swissBase,
                'reason' => 'Schweizer Rechtschreibung: ß durch ss ersetzen',
            ];
        }
        return [
            'status' => 'valid',
            'suggestion' => null,
            'reason' => null,
        ];
    }

    $finalSuggestion = ($changed && trim($next) !== $original)
        ? trim($next)
        : (($hasEszett && $swissBase !== $original) ? $swissBase : null);

    return [
        'status' => 'needs_review',
        'suggestion' => $finalSuggestion,
        'reason' => $hasEszett
            ? 'Schweizer Rechtschreibung: ß durch ss ersetzen'
            : 'Unbekanntes Wort im Schweizer Wörterbuch',
    ];
}
