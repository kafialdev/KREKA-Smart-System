<?php
namespace App\Kreka;

final class ProductPhoto {
    public static function upload(string $method, string $body): array {
        if ($method !== 'POST') return [405, ['error'=>'Gunakan POST']];
        if (!defined('KREKA_LARAVEL')) return [503, ['error'=>'Gunakan server Laravel']];
        if (strlen($body) > 5400000) return [413, ['error'=>'Foto maksimal 4 MB']];
        $a = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        $v = $a['image'] ?? null;
        if (!is_string($v) || !str_contains($v, ',')) return [422, ['error'=>'Data foto tidak valid']];
        [$header, $encoded] = explode(',', $v, 2);
        $types = ['data:image/jpeg;base64'=>'jpg','data:image/png;base64'=>'png','data:image/webp;base64'=>'webp'];
        if (!isset($types[$header])) return [422, ['error'=>'Gunakan JPG, PNG atau WebP']];
        $raw = base64_decode($encoded, true);
        if ($raw === false || strlen($raw) > 4000000 || strlen($raw) === 0) return [422, ['error'=>'Foto tidak valid atau melebihi 4 MB']];
        $info = @getimagesizefromstring($raw);
        $mime = ['jpg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp'];
        $ext = $types[$header];
        if (!$info || ($info['mime'] ?? '') !== $mime[$ext] || $info[0] < 1 || $info[1] < 1 || $info[0] > 4096 || $info[1] > 4096) return [422, ['error'=>'Format foto tidak valid atau dimensi melebihi 4096 px']];
        $dir = storage_path('app/kreka-product-images');
        if (!is_dir($dir) && !@mkdir($dir, 0770, true) && !is_dir($dir)) throw new \RuntimeException('Folder foto tidak dapat dibuat');
        $name = 'product-'.hash('sha256',$raw).'.'.$ext;
        $path = $dir.DIRECTORY_SEPARATOR.$name;
        if (!is_file($path)) {
            $tmp = tempnam($dir, 'upload-');
            if ($tmp === false) throw new \RuntimeException('Folder foto tidak dapat ditulis');
            try {
                if (file_put_contents($tmp, $raw, LOCK_EX) !== strlen($raw)) throw new \RuntimeException('Foto gagal disimpan');
                if (!@rename($tmp, $path) && !is_file($path)) throw new \RuntimeException('Foto gagal dipindahkan');
            } finally { if (is_file($tmp)) @unlink($tmp); }
        }
        return [200, ['img'=>'assets/'.$name]];
    }
}
