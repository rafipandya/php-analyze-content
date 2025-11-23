<?php
namespace Php\AnalyzeContent;

class Analyzer {

    public static function wordCount(string $text): int {
        $text = trim(strip_tags($text));
        if ($text === '') return 0;

        $words = preg_split('/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY);
        return is_array($words) ? count($words) : 0;
    }

    public static function avgSentenceLength(string $text): float {
        $text = trim(strip_tags($text));
        if ($text === '') return 0.0;

        $sentences = preg_split('/(?<=[.!?])\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY);
        $sentences = array_filter(array_map('trim', $sentences));

        $numSentences = count($sentences);
        if ($numSentences === 0) return 0.0;

        $totalWords = 0;
        foreach ($sentences as $s) {
            $totalWords += self::wordCount($s);
        }

        return $totalWords / $numSentences;
    }

    public static function keywordCount(string $text, array $keywords): int {
        $text = strip_tags($text);
        $total = 0;

        foreach ($keywords as $kw) {
            if ($kw === '') continue;

            $k = preg_quote($kw, '/');

            $pattern = "/(?<!\\pL){$k}(?!\\pL)/iu";

            if (preg_match_all($pattern, $text, $matches)) {
                $total += count($matches[0]);
            }
        }
        return $total;
    }
}