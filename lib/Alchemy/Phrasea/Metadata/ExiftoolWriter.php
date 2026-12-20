<?php
/*
 * This file is part of Phraseanet
 *
 * (c) 2005-2026 Alchemy
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */
namespace Alchemy\Phrasea\Metadata;

use PHPExiftool\Driver\Metadata\MetadataBag;
use PHPExiftool\Exiftool;
use PHPExiftool\Writer;

/**
 * phpexiftool 4.2.0 passes "-overwrite_original_in_place " (trailing space) to exiftool,
 * which ignores it and keeps a "<file>_original" backup next to every file written in place.
 * Remove the backup created by the write until phpexiftool is fixed.
 */
class ExiftoolWriter extends Writer
{
    public static function create(Exiftool $exiftool)
    {
        return new static($exiftool);
    }

    public function write(string $file, MetadataBag $metadatas, string|null $destination = null, array $resolutionXY = array()): ?int
    {
        if ($destination) {
            return parent::write($file, $metadatas, $destination, $resolutionXY);
        }

        $backup = $file . '_original';
        // never remove a backup that was not created by this write
        $backupExisted = file_exists($backup);

        try {
            return parent::write($file, $metadatas, $destination, $resolutionXY);
        } finally {
            if (!$backupExisted && file_exists($backup)) {
                @unlink($backup);
            }
        }
    }
}
