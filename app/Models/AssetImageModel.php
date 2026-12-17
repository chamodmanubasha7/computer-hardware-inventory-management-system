<?php

namespace App\Models;

use CodeIgniter\Model;

class AssetImageModel extends Model
{
    /** Uploads live under public/, and only paths inside this folder are ever stored or deleted. */
    public const UPLOAD_DIR = 'uploads/hardware';
    public const MAX_IMAGES = 8;
    public const MAX_SIZE_KB = 4096;

    protected $table         = 'asset_images';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['asset_id', 'path', 'is_primary', 'sort_order', 'created_by'];
    protected $useTimestamps = true;

    /** Images for one item, primary first, then in upload order. */
    public function forAsset(int $assetId): array
    {
        return $this->where('asset_id', $assetId)
            ->orderBy('is_primary', 'DESC')
            ->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();
    }

    /**
     * Removes an image file from disk, refusing anything outside the upload folder. Units added
     * through stock management share their product's photo files, so a file is kept while any
     * unit still uses it.
     */
    public static function deleteFile(?string $path): void
    {
        if ($path === null || ! str_starts_with($path, self::UPLOAD_DIR . '/')) {
            return;
        }
        $db = db_connect();
        if ($db->table('asset_images')->where('path', $path)->countAllResults() > 0
            || $db->table('assets')->where('image', $path)->countAllResults() > 0) {
            return;
        }
        $directory = realpath(FCPATH . self::UPLOAD_DIR);
        $file = realpath(FCPATH . $path);
        if ($directory && $file && str_starts_with($file, $directory . DIRECTORY_SEPARATOR) && is_file($file)) {
            @unlink($file);
        }
    }
}
