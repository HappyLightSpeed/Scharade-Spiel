<?php
declare(strict_types=1);

function getSeededFilterEntries(): array {
    $profanity = ['spam', 'beleidigung', 'hassrede', 'arsch', 'arschloch', 'fick', 'ficken', 'fotze', 'hure', 'hurensohn', 'wichser', 'wixer', 'scheiss', 'scheisse', 'schlampe', 'missgeburt', 'spast', 'spasti', 'nazi', 'hitler', 'neger', 'nigger', 'nigga', 'schwuchtel', 'faggot', 'nutte', 'drecksau', 'dreckssau', 'vollidiot', 'idiot', 'depp', 'trottel', 'penner', 'miststueck', 'pimmel', 'schwanz', 'schweinehund', 'bastard', 'fuck', 'fucking', 'shit', 'bullshit', 'bitch', 'cunt', 'cock', 'pussy', 'asshole', 'motherfucker', 'whore', 'slut', 'dick', 'porno', 'porn', 'penis', 'vagina', 'muschi', 'titten'];
    $reserved = ['admin', 'administrator', 'mod', 'moderator', 'root', 'system', 'support', 'staff', 'team', 'official', 'offiziell', 'gast', 'guest', 'anonym', 'anonymous', 'unbekannt', 'happyscharade', 'scharade', 'ehemaligernutzer', 'happylight', 'buehnenmeister'];
    $entries = [];
    foreach ($profanity as $w) {
        $entries[] = ['word' => $w, 'category' => 'profanity'];
    }
    foreach ($reserved as $w) {
        $entries[] = ['word' => $w, 'category' => 'reserved'];
    }
    return $entries;
}

function normalizeLeetAndAccentsPhp(string $input): string {
    $lower = mb_strtolower($input, 'UTF-8');
    $lower = str_replace('ß', 'ss', $lower);
    if (class_exists('Normalizer')) {
        $nfd = Normalizer::normalize($lower, Normalizer::FORM_D);
        if (is_string($nfd)) {
            $lower = preg_replace('/\p{Mn}+/u', '', $nfd) ?? $lower;
        }
    } else {
        $lower = strtr($lower, [
            'ä' => 'a', 'ö' => 'o', 'ü' => 'u',
            'á' => 'a', 'à' => 'a', 'â' => 'a',
            'é' => 'e', 'è' => 'e', 'ê' => 'e',
            'í' => 'i', 'ì' => 'i', 'î' => 'i',
            'ó' => 'o', 'ò' => 'o', 'ô' => 'o',
            'ú' => 'u', 'ù' => 'u', 'û' => 'u',
        ]);
    }
    return strtr($lower, [
        '0' => 'o',
        '1' => 'i',
        '!' => 'i',
        '3' => 'e',
        '4' => 'a',
        '@' => 'a',
        '5' => 's',
        '$' => 's',
        '7' => 't',
        '+' => 't',
    ]);
}

function collapseRepeatsPhp(string $word): string {
    return preg_replace('/(.)\1+/u', '$1', $word) ?? $word;
}

function validateTermAgainstFilterPhp(string $rawTerm, array $restrictedWords): array {
    $trimmed = trim($rawTerm);
    $normalizedInput = normalizeLeetAndAccentsPhp($trimmed);
    if ($trimmed === '') {
        return ['allowed' => true, 'matchedRule' => null];
    }

    $wordTokens = array_values(array_filter(preg_split('/[^a-z]+/', $normalizedInput) ?: []));
    $whitespaceParts = array_values(array_filter(preg_split('/\s+/', $normalizedInput) ?: []));
    $squashedTokens = [];
    foreach ($whitespaceParts as $part) {
        $clean = preg_replace('/[^a-z]/', '', $part) ?? '';
        if ($clean !== '') {
            $squashedTokens[] = $clean;
        }
    }

    $joinedRuns = [];
    $singleBuf = '';
    foreach ($squashedTokens as $part) {
        if (strlen($part) === 1) {
            $singleBuf .= $part;
        } else {
            if (strlen($singleBuf) >= 2) {
                $joinedRuns[] = $singleBuf;
            }
            $singleBuf = '';
        }
    }
    if (strlen($singleBuf) >= 2) {
        $joinedRuns[] = $singleBuf;
    }

    $compact = preg_replace('/[^a-z]/', '', $normalizedInput) ?? '';
    $allTokenForms = array_values(array_unique(array_merge($wordTokens, $squashedTokens, $joinedRuns)));
    $dedupTokenForms = array_map('collapseRepeatsPhp', $allTokenForms);
    $dedupCompact = collapseRepeatsPhp($compact);

    foreach ($restrictedWords as $rawRule) {
        $cleanRule = trim((string)$rawRule);
        if ($cleanRule === '') continue;
        $normRule = preg_replace('/[^a-z]/', '', normalizeLeetAndAccentsPhp($cleanRule)) ?? '';
        if ($normRule === '') continue;
        $dedupRule = collapseRepeatsPhp($normRule);

        if (in_array($normRule, $allTokenForms, true) || in_array($dedupRule, $dedupTokenForms, true)) {
            return ['allowed' => false, 'matchedRule' => $cleanRule];
        }

        if (strlen($normRule) >= 5) {
            foreach ($allTokenForms as $tok) {
                if (str_starts_with($tok, $normRule) || str_starts_with(collapseRepeatsPhp($tok), $dedupRule)) {
                    return ['allowed' => false, 'matchedRule' => $cleanRule];
                }
            }
        }

        if (strlen($normRule) >= 6 && (str_contains($compact, $normRule) || str_contains($dedupCompact, $dedupRule))) {
            return ['allowed' => false, 'matchedRule' => $cleanRule];
        }
    }

    return ['allowed' => true, 'matchedRule' => null];
}

function isUsernameDisallowedPhp(string $rawUsername): bool {
    $folded = preg_replace('/[^a-z]/', '', normalizeLeetAndAccentsPhp($rawUsername)) ?? '';
    $collapsed = preg_replace('/(.)\1{2,}/', '$1$1', $folded) ?? $folded;

    $reservedExact = [
        'admin', 'administrator', 'mod', 'moderator', 'root', 'system',
        'support', 'staff', 'team', 'official', 'offiziell', 'gast', 'guest',
        'anonym', 'anonymous', 'unbekannt', 'happyscharade', 'scharade', 'ehemaligernutzer',
    ];
    if (in_array($folded, $reservedExact, true) || in_array($collapsed, $reservedExact, true)) {
        return true;
    }

    $parts = [
        'admin', 'moderator', 'ehemaligernutzer', 'happyscharade', 'arsch', 'fick', 'fotze',
        'hure', 'wichs', 'wixer', 'scheiss', 'schlampe', 'missgeburt', 'spast', 'nazi',
        'hitler', 'neger', 'nigger', 'nigga', 'schwuchtel', 'faggot', 'penis', 'vagina',
        'muschi', 'titten', 'porno', 'fuck', 'shit', 'bitch', 'cunt', 'cock', 'pussy',
        'whore', 'slut', 'asshole', 'bastard', 'nutte', 'drecksau', 'dreckssau', 'vollidiot',
    ];
    foreach ($parts as $part) {
        if (str_contains($folded, $part) || str_contains($collapsed, $part)) {
            return true;
        }
    }
    return false;
}
