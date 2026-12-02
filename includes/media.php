<?php
if (!function_exists('product_image_url')) {
    function product_image_url(?string $image): string {
        if (!$image) {
            return 'placeholder.png';
        }

        if (filter_var($image, FILTER_VALIDATE_URL)) {
            return $image;
        }

        $trimmed = ltrim($image, '/');
        $filename = basename($trimmed);

        $baseDir = __DIR__ . '/..';
        $candidates = [
            $baseDir . '/' . $trimmed => $trimmed,
            $baseDir . '/admin/uploads/' . $filename => 'admin/uploads/' . $filename,
            $baseDir . '/uploads/' . $filename => 'uploads/' . $filename,
        ];

        foreach ($candidates as $disk => $publicPath) {
            if (is_file($disk)) {
                return $publicPath;
            }
        }

        return $trimmed;
    }
}

if (!function_exists('normalize_cart_items')) {
    /**
     * Ensures cart items have numeric qty/selected fields and web-safe image URLs.
     *
     * @param array<int, array<string, mixed>> $items
     * @return array<int, array<string, mixed>>
     */
    function normalize_cart_items(array $items): array {
        return array_map(function ($row) {
            if (isset($row['quantity'])) {
                $row['quantity'] = (int)$row['quantity'];
            }
            if (isset($row['qty'])) {
                $row['qty'] = (int)$row['qty'];
            } elseif (isset($row['quantity'])) {
                $row['qty'] = (int)$row['quantity'];
            }
            if (isset($row['selected'])) {
                $row['selected'] = (int)$row['selected'];
            }
            $row['image'] = product_image_url($row['image'] ?? null);
            return $row;
        }, $items);
    }
}

