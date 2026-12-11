<?php

namespace App\Services\Manufacturing;

use App\Models\Batch;
use App\Models\ManufacturingMasterOption;
use App\Models\Product;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class BatchCodeGenerator
{
    public const DEFAULT_PATTERN = '{SKU}-{YYYYMMDD}-{SEQ:3}';

    public static function next(Product $product, Carbon $productionDate, ?string $line = null): string
    {
        return self::fromPattern(
            ManufacturingMasterOption::batchPattern(),
            $product,
            $productionDate,
            $line
        );
    }

    public static function fromPattern(string $pattern, Product $product, Carbon $productionDate, ?string $line = null): string
    {
        $pattern = self::normalize($pattern);
        $pad = 3;

        if (preg_match('/\{SEQ(?::(\d))?\}/', $pattern, $sequence)) {
            $pad = max(1, min(6, (int) ($sequence[1] ?? 3)));
        }

        $parts = preg_split('/\{SEQ(?::\d)?\}/', $pattern, 2);
        $prefix = self::tokens($parts[0] ?? '', $product, $productionDate, $line);
        $suffix = self::tokens($parts[1] ?? '', $product, $productionDate, $line);

        $next = self::nextSequence($product, $prefix, $suffix) + 1;
        $code = $prefix.str_pad((string) $next, $pad, '0', STR_PAD_LEFT).$suffix;

        return mb_substr($code, 0, 100);
    }

    public static function example(?string $pattern = null): string
    {
        $pattern = self::normalize($pattern ?: self::DEFAULT_PATTERN);
        $date = now();
        $sample = strtr($pattern, [
            '{SKU}' => 'SAF1LCTN',
            '{YYYYMMDD}' => $date->format('Ymd'),
            '{YYYY}' => $date->format('Y'),
            '{YY}' => $date->format('y'),
            '{MM}' => $date->format('m'),
            '{DD}' => $date->format('d'),
            '{LINE}' => 'LINE1',
        ]);

        return (string) preg_replace('/\{SEQ(?::(\d))?\}/', '001', $sample);
    }

    public static function normalize(?string $pattern): string
    {
        $pattern = strtoupper(trim((string) $pattern));

        return $pattern !== '' ? $pattern : self::DEFAULT_PATTERN;
    }

    public static function assertValid(string $pattern): string
    {
        $pattern = self::normalize($pattern);

        if (! preg_match('/^(\{[A-Z0-9:]+\}|[A-Z0-9._-])+$/', $pattern)
            || ! preg_match('/\{SEQ(?::[1-6])?\}/', $pattern)
            || preg_match('/\{(?!SKU\}|YYYYMMDD\}|YYYY\}|YY\}|MM\}|DD\}|LINE\}|SEQ(?::[1-6])?\})/', $pattern)) {
            throw ValidationException::withMessages([
                'pattern' => 'Use letters, numbers, and tokens such as {SKU}, {YYYYMMDD}, {LINE}, and {SEQ:3}. A sequence token is required.',
            ]);
        }

        return $pattern;
    }

    private static function tokens(string $chunk, Product $product, Carbon $date, ?string $line): string
    {
        $sku = preg_replace('/[^A-Z0-9]/', '', strtoupper(trim($product->sku ?: ('P'.$product->id)))) ?: ('P'.$product->id);
        $lineCode = preg_replace('/[^A-Z0-9]/', '', strtoupper(trim((string) $line))) ?: 'LINE';

        return strtr($chunk, [
            '{SKU}' => $sku,
            '{YYYYMMDD}' => $date->format('Ymd'),
            '{YYYY}' => $date->format('Y'),
            '{YY}' => $date->format('y'),
            '{MM}' => $date->format('m'),
            '{DD}' => $date->format('d'),
            '{LINE}' => $lineCode,
        ]);
    }

    private static function nextSequence(Product $product, string $prefix, string $suffix): int
    {
        $escaped = addcslashes($prefix, '%_\\');
        $codes = Batch::query()
            ->where('product_id', $product->id)
            ->where('batch_code', 'like', $escaped.'%')
            ->pluck('batch_code');

        $max = 0;
        $expression = '/^'.preg_quote($prefix, '/').'(\d+)'.preg_quote($suffix, '/').'$/';

        foreach ($codes as $code) {
            if (preg_match($expression, (string) $code, $matches)) {
                $max = max($max, (int) $matches[1]);
            }
        }

        return $max;
    }
}
