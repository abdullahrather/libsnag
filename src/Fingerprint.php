<?php

declare(strict_types=1);

namespace Libsnag;

/**
 * A short sign for the code in a file. It ignores what an editor or a tool like PHP-Scoper changes when it
 * prints code anew: comments, spacing, namespaces and imports, attributes, and the way arrays, numbers and
 * strings are written.
 */
final class Fingerprint
{
    private const array LEFT_OUT = [T_COMMENT, T_DOC_COMMENT, T_WHITESPACE, T_OPEN_TAG, T_CLOSE_TAG, T_ARRAY];

    public static function of(string $code): string
    {
        $text = '';
        $tokens = @token_get_all($code);
        for ($i = 0, $count = count($tokens); $i < $count; $i++) {
            $token = $tokens[$i];
            if (! is_array($token)) {
                $text .= $token;
            } elseif ($token[0] === T_ATTRIBUTE) {
                $i = self::endOfAttribute($tokens, $i);
            } elseif ($token[0] === T_NAMESPACE || ($token[0] === T_USE && ! self::belongsToClosure($tokens, $i))) {
                while ($i + 1 < $count && ! in_array($tokens[$i + 1], [';', '{'], true)) {
                    $i++;
                }
            } elseif (! in_array($token[0], self::LEFT_OUT, true)) {
                $text .= self::plain($token[0], $token[1]).' ';
            }
        }
        $text = (string) preg_replace('/\bdeclare *\( *strict_types *= *1 *\) *;/i', '', $text);
        // The names of namespaces, also inside strings.
        $text = (string) preg_replace('/(?:\w*\\\\+)+(?=\w)/', '', $text);

        return substr(sha1((string) preg_replace('/[\s{}(),;[\]]+/', '', $text)), 0, 10);
    }

    /** The same number or string, however it is written. */
    private static function plain(int $type, string $text): string
    {
        return match ($type) {
            T_LNUMBER => (string) intval(str_replace('_', '', $text), 0),
            T_DNUMBER => sprintf('%.10g', (float) str_replace('_', '', $text)),
            T_CONSTANT_ENCAPSED_STRING => $text[0] === "'" ? strtr($text, ['\\\\' => '\\', "\\'" => "'"]) : "'".stripcslashes(substr($text, 1, -1))."'",
            T_ENCAPSED_AND_WHITESPACE => stripcslashes($text),
            default => $text,
        };
    }

    /** @param list<array{int, string, int}|string> $tokens */
    private static function endOfAttribute(array $tokens, int $i): int
    {
        for ($open = 1; $open > 0 && isset($tokens[$i + 1]);) {
            $i++;
            $open += match ($tokens[$i]) {
                '[' => 1,
                ']' => -1,
                default => 0,
            };
        }

        return $i;
    }

    /** @param list<array{int, string, int}|string> $tokens */
    private static function belongsToClosure(array $tokens, int $i): bool
    {
        do {
            $i++;
        } while (isset($tokens[$i]) && is_array($tokens[$i]) && in_array($tokens[$i][0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true));

        return ($tokens[$i] ?? null) === '(';
    }
}
