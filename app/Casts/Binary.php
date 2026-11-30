<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use RuntimeException;

/**
 * @implements CastsAttributes<string|null, string|null>
 */
class Binary implements CastsAttributes
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        if (is_resource($value)) {
            rewind($value);
            $contents = stream_get_contents($value);
            rewind($value);

            return $contents === false ? null : $contents;
        }

        return (string) $value;
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return resource|string|null
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        if ($value === null) {
            return null;
        }

        if ($model->getConnection()->getDriverName() !== 'pgsql') {
            return (string) $value;
        }

        $stream = fopen('php://temp', 'r+');

        if ($stream === false) {
            throw new RuntimeException('Tidak dapat menyiapkan data gambar.');
        }

        fwrite($stream, (string) $value);
        rewind($stream);

        return $stream;
    }
}
