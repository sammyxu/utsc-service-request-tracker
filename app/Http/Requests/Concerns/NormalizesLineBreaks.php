<?php

declare(strict_types=1);

namespace App\Http\Requests\Concerns;

/**
 * Turns Windows line breaks (CRLF) into LF before validation, so a browser's
 * line breaks count once, not twice, against a length limit, and text is stored
 * the same way from every client (DP-02). Values that are not strings are left
 * for the rules to refuse. Surrounding whitespace is already trimmed by the
 * global TrimStrings middleware.
 */
trait NormalizesLineBreaks
{
    protected function normalizeLineBreaks(string ...$fields): void
    {
        $normalized = [];

        foreach ($fields as $field) {
            $value = $this->input($field);

            if (is_string($value) && str_contains($value, "\r\n")) {
                $normalized[$field] = str_replace("\r\n", "\n", $value);
            }
        }

        if ($normalized !== []) {
            $this->merge($normalized);
        }
    }
}
