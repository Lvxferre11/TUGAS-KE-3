<?php

class ImageHelper {
    public static function createThumbnail($sourcePath, $destPath, $maxWidth = 150, $maxHeight = 150) {
        // Periksa apakah ekstensi GD aktif
        if (!function_exists('imagecreatetruecolor')) {
            error_log("Ekstensi PHP GD tidak aktif. Thumbnail tidak dapat dibuat.");
            return false;
        }

        $info = getimagesize($sourcePath);
        if (!$info) return false;

        $width = $info[0];
        $height = $info[1];
        $type = $info[2];

        $ratio = min($maxWidth / $width, $maxHeight / $height);
        $newWidth = (int)($width * $ratio);
        $newHeight = (int)($height * $ratio);

        $thumb = imagecreatetruecolor($newWidth, $newHeight);

        // Handle transparency for PNG/GIF
        if ($type == IMAGETYPE_PNG || $type == IMAGETYPE_GIF) {
            imagealphablending($thumb, false);
            imagesavealpha($thumb, true);
            $transparent = imagecolorallocatealpha($thumb, 255, 255, 255, 127);
            imagefilledrectangle($thumb, 0, 0, $newWidth, $newHeight, $transparent);
        }

        switch ($type) {
            case IMAGETYPE_JPEG: $source = imagecreatefromjpeg($sourcePath); break;
            case IMAGETYPE_PNG: $source = imagecreatefrompng($sourcePath); break;
            case IMAGETYPE_GIF: $source = imagecreatefromgif($sourcePath); break;
            case IMAGETYPE_WEBP: $source = imagecreatefromwebp($sourcePath); break;
            default: return false;
        }

        imagecopyresampled($thumb, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        switch ($type) {
            case IMAGETYPE_JPEG: imagejpeg($thumb, $destPath, 85); break;
            case IMAGETYPE_PNG: imagepng($thumb, $destPath); break;
            case IMAGETYPE_GIF: imagegif($thumb, $destPath); break;
            case IMAGETYPE_WEBP: imagewebp($thumb, $destPath, 85); break;
        }

        imagedestroy($thumb);
        imagedestroy($source);

        return true;
    }
}
