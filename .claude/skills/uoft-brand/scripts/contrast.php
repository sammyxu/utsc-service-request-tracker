<?php

declare(strict_types=1);

/*
 * Contrast checker for the U of T design tokens (uoft-brand skill).
 *
 * Reads the custom properties in a CSS file, resolves var() references, and
 * checks every "@contrast" annotation in the file against the WCAG 2.x
 * contrast ratio. Exits 1 when a check fails, an annotation is malformed, a
 * token cannot be resolved or a token is declared twice; exits 2 on misuse.
 *
 * Usage, from the project root:
 *   php .claude/skills/uoft-brand/scripts/contrast.php                    check public/css/tokens.css
 *   php .claude/skills/uoft-brand/scripts/contrast.php path/to/file.css   check another file
 *   php .claude/skills/uoft-brand/scripts/contrast.php '#1E3765' '#FFFFFF'
 *   php .claude/skills/uoft-brand/scripts/contrast.php --color-text --color-page
 *                                                                         one pair: hex colours or tokens
 *   php .claude/skills/uoft-brand/scripts/contrast.php --tokens           list every resolved colour token
 *   Add --json to any form for machine-readable output.
 *
 * Annotation grammar, one per line, inside a CSS comment:
 *   @contrast <fg> on <bg>[, <bg>...] >= <minimum>   a pairing the design relies on
 *   @contrast <fg> on <bg>[, <bg>...] < <limit>      a pairing that fails, kept as a warning
 * <fg> and <bg> are custom properties (--color-text) or hex colours (#FFFFFF);
 * the number may end in ":1". Any "@contrast" keyword (any case) followed by
 * a space or colon starts an annotation, and one that breaks this grammar (a
 * named colour, var(), another operator, a wrapped list) is a failure, never
 * a skipped check; prose that mentions the keyword quotes it ("@contrast").
 * Annotations live in tokens.css only: in the default run, one found in any
 * other stylesheet beside it is also a failure.
 *
 * Ratios are compared unrounded, as WCAG requires (4.499:1 fails 4.5:1), and
 * shown truncated, never rounded up, so a displayed "4.50" never hides a failure.
 */

const DEFAULT_FILE = 'public/css/tokens.css';
const FLAGS = ['--json', '--tokens', '--help'];
const OPERAND = '(?:--[\w-]+|#[0-9A-Fa-f]{3,8})';

/**
 * @return array{0: float, 1: float, 2: float, 3: float}|null red, green and blue (0 to 255) and alpha (0 to 1)
 */
function parseColour(string $value): ?array
{
    $v = strtolower(trim($value));

    if (preg_match('/^#([0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/', $v, $m) === 1) {
        $hex = $m[1];
        if (strlen($hex) <= 4) {
            $hex = implode('', array_map(static fn (string $c): string => $c.$c, str_split($hex)));
        }

        return [
            (float) hexdec(substr($hex, 0, 2)),
            (float) hexdec(substr($hex, 2, 2)),
            (float) hexdec(substr($hex, 4, 2)),
            strlen($hex) === 8 ? hexdec(substr($hex, 6, 2)) / 255 : 1.0,
        ];
    }

    if (preg_match('/^rgba?\(\s*([\d.]+)[\s,]+([\d.]+)[\s,]+([\d.]+)(?:\s*[,\/]\s*([\d.]+)(%?))?\s*\)$/', $v, $m) === 1) {
        $alpha = 1.0;
        if (isset($m[4]) && $m[4] !== '') {
            $alpha = (float) $m[4] / (($m[5] ?? '') === '%' ? 100 : 1);
        }

        return [(float) $m[1], (float) $m[2], (float) $m[3], $alpha];
    }

    return match ($v) {
        'white' => [255.0, 255.0, 255.0, 1.0],
        'black' => [0.0, 0.0, 0.0, 1.0],
        default => null,
    };
}

function channel(float $value): float
{
    $c = $value / 255;

    return $c <= 0.04045 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
}

/**
 * @param  array{0: float, 1: float, 2: float, 3: float}  $rgb
 */
function luminance(array $rgb): float
{
    return 0.2126 * channel($rgb[0]) + 0.7152 * channel($rgb[1]) + 0.0722 * channel($rgb[2]);
}

/**
 * @param  array{0: float, 1: float, 2: float, 3: float}  $a
 * @param  array{0: float, 1: float, 2: float, 3: float}  $b
 */
function ratio(array $a, array $b): float
{
    $la = luminance($a);
    $lb = luminance($b);

    return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
}

/**
 * @param  array{0: float, 1: float, 2: float, 3: float}  $rgb
 */
function hex(array $rgb): string
{
    return sprintf('#%02X%02X%02X', (int) round($rgb[0]), (int) round($rgb[1]), (int) round($rgb[2]));
}

/**
 * The largest number with $places decimals that does not exceed $value.
 * floor($value * 100) alone can land one step short through floating-point
 * error (4.56 * 100 is 455.999...), so the result is corrected both ways.
 */
function truncate(float $value, int $places): float
{
    $scale = 10 ** $places;
    $steps = (int) floor($value * $scale);
    if (($steps + 1) / $scale <= $value) {
        $steps++;
    }
    if ($steps / $scale > $value) {
        $steps--;
    }

    return $steps / $scale;
}

function shown(float $ratio): string
{
    return number_format(truncate($ratio, 2), 2, '.', '').':1';
}

/**
 * Custom properties from the CSS, comments removed. As in the cascade, the
 * last declaration wins; every repeat is also reported, because the checker
 * reads one :root block and a repeat means two values for one name.
 *
 * @return array{tokens: array<string, string>, duplicates: list<string>}
 */
function readTokens(string $css): array
{
    $code = (string) preg_replace('~/\*.*?\*/~s', '', $css);
    preg_match_all('/(--[\w-]+)\s*:\s*([^;{}]+);/', $code, $matches, PREG_SET_ORDER);

    $tokens = [];
    $duplicates = [];
    foreach ($matches as $match) {
        if (isset($tokens[$match[1]])) {
            $duplicates[] = $match[1];
        }
        $tokens[$match[1]] = trim($match[2]);
    }

    return ['tokens' => $tokens, 'duplicates' => array_values(array_unique($duplicates))];
}

/**
 * Follows custom properties and var() references down to a literal value.
 *
 * @param  array<string, string>  $tokens
 * @param  list<string>  $seen
 */
function resolve(string $reference, array $tokens, array $seen = []): ?string
{
    $ref = trim($reference);

    if (str_starts_with($ref, '--')) {
        if (! isset($tokens[$ref]) || in_array($ref, $seen, true)) {
            return null;
        }

        return resolve($tokens[$ref], $tokens, [...$seen, $ref]);
    }

    if (preg_match('/^var\(\s*(--[\w-]+)\s*(?:,\s*(.+))?\)$/', $ref, $m) === 1) {
        $resolved = resolve($m[1], $tokens, $seen);
        if ($resolved === null && isset($m[2]) && $m[2] !== '') {
            return resolve($m[2], $tokens, $seen);
        }

        return $resolved;
    }

    return $ref;
}

/**
 * @param  array<string, string>  $tokens
 * @return array{0: float, 1: float, 2: float, 3: float}|string the colour, or why it cannot be used
 */
function colourOf(string $reference, array $tokens, bool $allowTranslucent = false): array|string
{
    $literal = resolve($reference, $tokens);
    if ($literal === null) {
        return "cannot resolve {$reference}";
    }
    $colour = parseColour($literal);
    if ($colour === null) {
        return "{$reference} is not a colour ({$literal})";
    }
    if ($colour[3] < 1.0 && ! $allowTranslucent) {
        return "{$reference} is translucent ({$literal}); composite it over its background first";
    }

    return $colour;
}

/**
 * True when the line starts an annotation: the keyword in any case, followed
 * by a space, a colon or the end of the line. A quoted mention ("@contrast")
 * is prose, not an annotation.
 */
function startsAnnotation(string $line): bool
{
    return preg_match('/@contrast(?=[\s:]|$)/i', $line) === 1;
}

/**
 * Every annotation, one row per background. A line that starts an annotation
 * but breaks the grammar becomes a failing row, so a typo can never silently
 * drop a check.
 *
 * @return list<array{fg: string, bg: string, operator: string, threshold: float, written: string, line: int, error: ?string}>
 */
function readChecks(string $css): array
{
    $grammar = '/@contrast\s+('.OPERAND.')\s+on\s+('.OPERAND.'(?:\s*,\s*'.OPERAND.')*)\s*(>=|<)\s*(\d+(?:\.\d+)?)(?::1)?\s*(?:\*\/)?\s*$/';
    $checks = [];
    foreach (preg_split('/\R/', $css) ?: [] as $index => $line) {
        if (! startsAnnotation($line)) {
            continue;
        }
        if (preg_match($grammar, $line, $m) !== 1) {
            $checks[] = ['fg' => '', 'bg' => '', 'operator' => '', 'threshold' => 0.0, 'written' => '', 'line' => $index + 1, 'error' => 'malformed annotation: '.trim($line, " \t*/")];

            continue;
        }
        foreach (array_map('trim', explode(',', $m[2])) as $background) {
            $checks[] = ['fg' => $m[1], 'bg' => $background, 'operator' => $m[3], 'threshold' => (float) $m[4], 'written' => $m[4], 'line' => $index + 1, 'error' => null];
        }
    }

    return $checks;
}

function usage(): void
{
    $lines = array_slice(preg_split('/\R/', (string) file_get_contents(__FILE__)) ?: [], 5, 29);
    fwrite(STDOUT, implode(PHP_EOL, array_map(static fn (string $l): string => preg_replace('/^ \*\/? ?/', '', $l) ?? $l, $lines)).PHP_EOL);
}

/** @var list<string> $args */
$args = array_slice($argv, 1);
$json = in_array('--json', $args, true);
$positional = array_values(array_filter($args, static fn (string $a): bool => ! in_array($a, FLAGS, true)));

if (in_array('--help', $args, true)) {
    usage();
    exit(0);
}
if (count($positional) > 2) {
    fwrite(STDERR, 'Too many arguments: give a file, or a pair of colours or tokens.'.PHP_EOL.PHP_EOL);
    usage();
    exit(2);
}

$root = dirname(__DIR__, 4);
$file = count($positional) === 1 ? $positional[0] : DEFAULT_FILE;
$path = is_file($file) ? $file : $root.'/'.$file;
$needsFile = count($positional) !== 2 || str_starts_with($positional[0], '--') || str_starts_with($positional[1], '--');

$css = '';
if ($needsFile) {
    if (! is_file($path)) {
        fwrite(STDERR, "File not found: {$file}".PHP_EOL);
        exit(2);
    }
    $css = (string) file_get_contents($path);
}
['tokens' => $tokens, 'duplicates' => $duplicates] = readTokens($css);

// One ad-hoc pair.
if (count($positional) === 2) {
    $fg = colourOf($positional[0], $tokens);
    $bg = colourOf($positional[1], $tokens);
    foreach ([$fg, $bg] as $colour) {
        if (is_string($colour)) {
            fwrite(STDERR, $colour.PHP_EOL);
            exit(1);
        }
    }
    $r = ratio($fg, $bg);
    if ($json) {
        echo json_encode(['fg' => hex($fg), 'bg' => hex($bg), 'ratio' => truncate($r, 4)], JSON_PRETTY_PRINT).PHP_EOL;
    } else {
        printf('%s on %s: %s%s', hex($fg), hex($bg), shown($r), PHP_EOL);
    }
    exit(0);
}

// Every colour token, resolved; translucent ones show their opacity.
if (in_array('--tokens', $args, true)) {
    $rows = [];
    foreach (array_keys($tokens) as $name) {
        $colour = colourOf($name, $tokens, true);
        if (is_array($colour)) {
            $rows[$name] = hex($colour).($colour[3] < 1.0 ? sprintf(' at %d%%', (int) round($colour[3] * 100)) : '');
        }
    }
    if ($json) {
        echo json_encode($rows, JSON_PRETTY_PRINT).PHP_EOL;
    } else {
        foreach ($rows as $name => $value) {
            printf('%-34s %s%s', $name, $value, PHP_EOL);
        }
    }
    exit(0);
}

// Every annotation in the file.
$checks = readChecks($css);
if ($checks === []) {
    fwrite(STDERR, "No @contrast annotations found in {$file}".PHP_EOL);
    exit(1);
}

// In the default run, an annotation in any other stylesheet would never be
// checked, so it fails here instead.
if ($positional === []) {
    foreach (glob(dirname($path).'/*.css') ?: [] as $sibling) {
        if (realpath($sibling) === realpath($path)) {
            continue;
        }
        foreach (preg_split('/\R/', (string) file_get_contents($sibling)) ?: [] as $index => $line) {
            if (startsAnnotation($line)) {
                $checks[] = ['fg' => '', 'bg' => '', 'operator' => '', 'threshold' => 0.0, 'written' => '', 'line' => $index + 1, 'error' => 'annotation outside tokens.css, in '.basename($sibling).'; annotations live in tokens.css only'];
            }
        }
    }
}

$results = [];
$failed = 0;
foreach ($checks as $check) {
    $error = $check['error'];
    $fg = null;
    $bg = null;
    if ($error === null) {
        $fg = colourOf($check['fg'], $tokens);
        $bg = colourOf($check['bg'], $tokens);
        $error = is_string($fg) ? $fg : (is_string($bg) ? $bg : null);
    }
    $r = $error === null && is_array($fg) && is_array($bg) ? ratio($fg, $bg) : 0.0;
    $holds = $check['operator'] === '<' ? $r < $check['threshold'] : $r >= $check['threshold'];
    $pass = $error === null && $holds;
    $failed += $pass ? 0 : 1;
    $results[] = [
        'fg' => $check['fg'],
        'bg' => $check['bg'],
        'fg_hex' => is_array($fg) ? hex($fg) : null,
        'bg_hex' => is_array($bg) ? hex($bg) : null,
        'ratio' => truncate($r, 4),
        'operator' => $check['operator'],
        'threshold' => $check['written'],
        'pass' => $pass,
        'line' => $check['line'],
        'error' => $error,
        'shown' => shown($r),
    ];
}
$failed += count($duplicates);

if ($json) {
    $rows = array_map(static function (array $row): array {
        unset($row['shown']);

        return $row;
    }, $results);
    echo json_encode(['file' => $file, 'duplicates' => $duplicates, 'checks' => $rows, 'failed' => $failed], JSON_PRETTY_PRINT).PHP_EOL;
    exit($failed === 0 ? 0 : 1);
}

printf('Checking %d contrast pairs in %s%s%s', count($results), $file, PHP_EOL, PHP_EOL);
foreach ($results as $row) {
    if ($row['error'] !== null) {
        printf('FAIL  %s (line %d)%s', $row['error'], $row['line'], PHP_EOL);

        continue;
    }
    printf(
        '%s  %9s  %2s %-4s %-56s %s on %s (line %d)%s',
        $row['pass'] ? 'PASS' : 'FAIL',
        $row['shown'],
        $row['operator'],
        $row['threshold'],
        $row['fg'].' on '.$row['bg'],
        $row['fg_hex'],
        $row['bg_hex'],
        $row['line'],
        PHP_EOL,
    );
}
foreach ($duplicates as $name) {
    printf('FAIL  %s is declared more than once; declare each token once (this checker reads a single :root block)%s', $name, PHP_EOL);
}
printf('%s%d passed | %d failed%s', PHP_EOL, count($results) + count($duplicates) - $failed, $failed, PHP_EOL);

exit($failed === 0 ? 0 : 1);
