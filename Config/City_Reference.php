<?php

function valimexCityReferenceLetters(string $name): string
{
    return preg_replace('/[^A-Z]/', '', strtoupper(transliterator_transliterate('Any-Latin; Latin-ASCII', $name)));
}

function valimexValidCityReference(string $name, string $reference): bool
{
    if (!preg_match('/^[A-Z]{3}$/D', $reference)) return false;
    $letters = count_chars(valimexCityReferenceLetters($name), 1);
    foreach (count_chars($reference, 1) as $letter => $count) {
        if (($letters[$letter] ?? 0) < $count) return false;
    }
    return true;
}

function valimexCityReferenceCandidates(string $name): array
{
    $letters = valimexCityReferenceLetters($name);
    $consonants = preg_replace('/[AEIOU]/', '', $letters);
    $words = preg_split('/[^a-zA-Z]+/', transliterator_transliterate('Any-Latin; Latin-ASCII', $name), -1, PREG_SPLIT_NO_EMPTY);
    $initials = strtoupper(implode('', array_map(static fn ($word) => $word[0], $words)));
    $candidates = [];
    $add = static function (string $reference) use (&$candidates, $name): void {
        if (!isset($candidates[$reference]) && valimexValidCityReference($name, $reference)) {
            $candidates[$reference] = true;
        }
    };
    $add(substr($initials, 0, 3));
    $add(substr($consonants, 0, 3));
    $add(substr($consonants, 0, 2) . substr($consonants, -1));
    if ($letters !== '') $add($letters[0] . substr($consonants, -2));
    $add(substr($letters, 0, 2) . substr($letters, -1));
    $ordered = count_chars($letters, 1);
    $alphabet = str_split(implode('', array_unique(str_split($consonants . $letters))));
    foreach ($alphabet as $a) {
        foreach ($alphabet as $b) {
            foreach ($alphabet as $c) {
                $reference = $a . $b . $c;
                $possible = true;
                foreach (count_chars($reference, 1) as $letter => $count) {
                    if ($ordered[$letter] < $count) {
                        $possible = false;
                        break;
                    }
                }
                if ($possible) $candidates[$reference] = true;
            }
        }
    }
    return array_keys($candidates);
}
