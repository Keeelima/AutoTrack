<?php
declare(strict_types=1);
namespace TrackCar\Services;

use TrackCar\Core\Config;
use TrackCar\Core\Database;
use TrackCar\Core\Logger;
use TrackCar\Repositories\PhotoRepository;
use TrackCar\Validation\Input;

/**
 * Upload seguro de fotos: valida o CONTEÚDO real (finfo + getimagesize), reprocessa com GD
 * (remove EXIF/payloads), gera nomes aleatórios e grava em storage/photos (fora do acesso público).
 */
final class PhotoService
{
    private const TYPES = [
        IMAGETYPE_JPEG => ['image/jpeg', 'jpg'],
        IMAGETYPE_PNG  => ['image/png',  'png'],
        IMAGETYPE_WEBP => ['image/webp', 'webp'],
    ];
    private const UPLOAD_ERRORS = [
        UPLOAD_ERR_INI_SIZE => 'excede o limite de tamanho do servidor',
        UPLOAD_ERR_FORM_SIZE => 'excede o limite de tamanho',
        UPLOAD_ERR_PARTIAL => 'foi enviado pela metade; tente de novo',
        UPLOAD_ERR_NO_TMP_DIR => 'o servidor não tem pasta temporária',
        UPLOAD_ERR_CANT_WRITE => 'o servidor não conseguiu gravar o arquivo',
        UPLOAD_ERR_EXTENSION => 'foi bloqueado por uma extensão do PHP',
    ];

    private PhotoRepository $photos;
    private string $dir;

    public function __construct()
    {
        $this->photos = new PhotoRepository();
        $this->dir    = TRACKCAR_ROOT . '/storage/photos';
    }

    public static function dir(): string { return TRACKCAR_ROOT . '/storage/photos'; }

    /** @return list<array{name:string,tmp_name:string,error:int,size:int}> */
    private static function normalize(mixed $f): array
    {
        if (!is_array($f) || !isset($f['name'], $f['tmp_name'], $f['error'], $f['size'])) {
            return [];
        }
        if (!is_array($f['name'])) {
            return [['name' => (string)$f['name'], 'tmp_name' => (string)$f['tmp_name'], 'error' => (int)$f['error'], 'size' => (int)$f['size']]];
        }
        $out = [];
        foreach (array_keys($f['name']) as $i) {
            if (!is_scalar($f['name'][$i] ?? null) || !is_scalar($f['tmp_name'][$i] ?? null)) { continue; }
            $out[] = ['name' => (string)$f['name'][$i], 'tmp_name' => (string)$f['tmp_name'][$i],
                      'error' => (int)($f['error'][$i] ?? UPLOAD_ERR_NO_FILE), 'size' => (int)($f['size'][$i] ?? 0)];
        }
        return $out;
    }

    /**
     * @param array<string,mixed> $vehicle linha do veículo (id, brand, model, year)
     * @param array<string,mixed> $files   $_FILES
     * @param mixed               $alts    $_POST['alt'] (lista, mesma ordem dos arquivos)
     * @return array{added:int,errors:list<string>}
     */
    public function addUploads(array $vehicle, array $files, mixed $alts): array
    {
        $items = array_values(array_filter(self::normalize($files['photos'] ?? null), static fn($i) => $i['error'] !== UPLOAD_ERR_NO_FILE));
        if (!$items) {
            return ['added' => 0, 'errors' => []];
        }
        $alts   = is_array($alts) ? array_values($alts) : [];
        $max    = (int)Config::get('uploads.max_photos', 5);
        $errors = [];
        $added  = 0;
        $written = [];
        $pdo = Database::pdo();

        try {
            if (!is_dir($this->dir) || !is_writable($this->dir)) {
                throw new \RuntimeException('storage/photos indisponível');
            }
            $pdo->beginTransaction();
            if (!$this->photos->lockVehicle((int)$vehicle['id'])) {
                throw new \RuntimeException('veículo inexistente');
            }
            $existing = $this->photos->forVehicle((int)$vehicle['id']);
            $used     = array_map('intval', array_column($existing, 'position'));
            $hasCover = (bool)array_filter($existing, static fn($p) => (int)$p['is_cover'] === 1);

            foreach ($items as $idx => $it) {
                $label = 'Arquivo "' . mb_substr(Input::text(basename(str_replace('\\', '/', $it['name']))), 0, 50) . '"';
                if (count($used) >= $max) {
                    $errors[] = "$label não foi enviado: o limite é de $max fotos por veículo.";
                    continue;
                }
                try {
                    $saved = $this->processOne($it);
                } catch (\DomainException $e) {
                    $errors[] = "$label " . $e->getMessage();
                    continue;
                }
                array_push($written, ...array_filter([$saved['file'], $saved['thumb']]));

                $pos = 1;
                while (in_array($pos, $used, true)) { $pos++; }
                $alt = mb_substr(Input::text($alts[$idx] ?? ''), 0, 160);
                if ($alt === '') {
                    $alt = mb_substr("Foto $pos de {$vehicle['brand']} {$vehicle['model']} {$vehicle['year']}", 0, 160);
                }
                $this->photos->insert((int)$vehicle['id'], $saved['file'], $saved['thumb'], $saved['mime'], $alt, $pos, !$hasCover);
                $hasCover = true;
                $used[]   = $pos;
                $added++;
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            foreach ($written as $f) { @unlink($this->dir . '/' . $f); }
            Logger::error('Falha no upload de fotos', ['vehicle' => $vehicle['id'] ?? null, 'err' => $e->getMessage()]);
            return ['added' => 0, 'errors' => ['Não foi possível salvar as fotos agora. Tente novamente em instantes.']];
        }
        return ['added' => $added, 'errors' => $errors];
    }

    /** @return array{file:string,thumb:?string,mime:string} */
    private function processOne(array $it): array
    {
        if ($it['error'] !== UPLOAD_ERR_OK) {
            throw new \DomainException(self::UPLOAD_ERRORS[$it['error']] ?? 'não pôde ser recebido');
        }
        $tmp = $it['tmp_name'];
        if (!is_uploaded_file($tmp)) {
            throw new \DomainException('não é um envio válido');
        }
        $maxBytes = (int)Config::get('uploads.max_bytes', 5 * 1024 * 1024);
        $size = (int)filesize($tmp);
        if ($size <= 0) { throw new \DomainException('está vazio'); }
        if ($size > $maxBytes) { throw new \DomainException('é maior que ' . round($maxBytes / 1048576, 1) . ' MB'); }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($tmp) ?: '';
        $info = @getimagesize($tmp);
        if ($info === false || !isset(self::TYPES[$info[2]]) || self::TYPES[$info[2]][0] !== $mime) {
            throw new \DomainException('não é uma imagem JPEG, PNG ou WebP válida');
        }
        [$w, $h, $type] = [(int)$info[0], (int)$info[1], (int)$info[2]];
        if ($w < 1 || $h < 1 || $w > 12000 || $h > 12000 || $w * $h > 24_000_000) {
            throw new \DomainException('tem dimensões grandes demais (máx. 24 megapixels)');
        }
        [$mimeOut, $ext] = self::TYPES[$type];
        $base = bin2hex(random_bytes(16));
        $file = "$base.$ext";
        $dest = $this->dir . '/' . $file;

        if (!$this->canProcess($type)) {            // sem GD/WebP: guarda o original já validado
            if (!move_uploaded_file($tmp, $dest)) { throw new \RuntimeException('move_uploaded_file falhou'); }
            @chmod($dest, 0640);
            return ['file' => $file, 'thumb' => null, 'mime' => $mimeOut];
        }

        $img = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($tmp),
            IMAGETYPE_PNG  => @imagecreatefrompng($tmp),
            default        => @imagecreatefromwebp($tmp),
        };
        if ($img === false) { throw new \DomainException('está corrompido'); }

        if ($type === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $exif = @exif_read_data($tmp);
            $deg  = [3 => 180, 6 => -90, 8 => 90][(int)($exif['Orientation'] ?? 1)] ?? 0;
            if ($deg !== 0 && ($rot = imagerotate($img, $deg, 0)) !== false) { $img = $rot; }
        }
        $maxDim = (int)Config::get('uploads.max_dimension', 2000);
        $thumbDim = (int)Config::get('uploads.thumb', 360);
        $main  = self::fit($img, $maxDim);
        $thumb = self::fit($main, $thumbDim);
        $thumbName = "{$base}_t.$ext";
        $ok = self::save($main, $type, $dest) && self::save($thumb, $type, $this->dir . '/' . $thumbName);
        if (!$ok) {
            @unlink($dest); @unlink($this->dir . '/' . $thumbName);
            throw new \RuntimeException('falha ao gravar imagem');
        }
        @chmod($dest, 0640); @chmod($this->dir . '/' . $thumbName, 0640);
        return ['file' => $file, 'thumb' => $thumbName, 'mime' => $mimeOut];
    }

    private function canProcess(int $type): bool
    {
        if (!extension_loaded('gd')) { return false; }
        return match ($type) {
            IMAGETYPE_JPEG => function_exists('imagecreatefromjpeg') && function_exists('imagejpeg'),
            IMAGETYPE_PNG  => function_exists('imagecreatefrompng') && function_exists('imagepng'),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') && function_exists('imagewebp'),
            default => false,
        };
    }

    private static function fit(\GdImage $src, int $max): \GdImage
    {
        $w = imagesx($src); $h = imagesy($src);
        if (max($w, $h) <= $max) { return $src; }
        $r  = $max / max($w, $h);
        $nw = max(1, (int)round($w * $r)); $nh = max(1, (int)round($h * $r));
        $dst = imagecreatetruecolor($nw, $nh);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
        return $dst;
    }

    private static function save(\GdImage $img, int $type, string $path): bool
    {
        return match ($type) {
            IMAGETYPE_JPEG => (function () use ($img, $path) {
                // JPEG não tem alfa: achata sobre fundo branco se necessário
                $flat = imagecreatetruecolor(imagesx($img), imagesy($img));
                imagefill($flat, 0, 0, imagecolorallocate($flat, 255, 255, 255));
                imagecopy($flat, $img, 0, 0, 0, 0, imagesx($img), imagesy($img));
                return imagejpeg($flat, $path, 85);
            })(),
            IMAGETYPE_PNG  => (function () use ($img, $path) { imagesavealpha($img, true); return imagepng($img, $path, 6); })(),
            default        => (function () use ($img, $path) { imagesavealpha($img, true); return imagewebp($img, $path, 85); })(),
        };
    }

    public function setCover(array $photo): void
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $this->photos->lockVehicle((int)$photo['vehicle_id']);
            $this->photos->setCover((int)$photo['vehicle_id'], (int)$photo['id']);
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            throw $e;
        }
    }

    public function remove(array $photo): void
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $this->photos->lockVehicle((int)$photo['vehicle_id']);
            $this->photos->delete((int)$photo['id']);
            if ((int)$photo['is_cover'] === 1) {
                $rest = $this->photos->forVehicle((int)$photo['vehicle_id']);
                if ($rest) { $this->photos->setCover((int)$photo['vehicle_id'], (int)$rest[0]['id']); }
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            throw $e;
        }
        foreach ([$photo['file_path'], $photo['thumb_path']] as $f) {
            if (is_string($f) && $f !== '') { @unlink($this->dir . '/' . basename($f)); }
        }
    }
}
