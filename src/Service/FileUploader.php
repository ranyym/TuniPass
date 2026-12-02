<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\String\Slugger\SluggerInterface;

class FileUploader
{
    public function __construct(
        private readonly string $uploadsDirectory,
        private readonly SluggerInterface $slugger,
    ) {
    }

    public function upload(UploadedFile $file): string
    {
        if (!is_dir($this->uploadsDirectory)) {
            mkdir($this->uploadsDirectory, 0775, true);
        }

        $originalFilename = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $safeFilename = $this->slugger->slug($originalFilename)->lower();
        $extension = $file->guessExtension() ?: 'bin';
        $fileName = sprintf('%s-%s.%s', $safeFilename ?: 'affiche', bin2hex(random_bytes(6)), $extension);

        try {
            $file->move($this->uploadsDirectory, $fileName);
        } catch (FileException $e) {
            throw new \RuntimeException('Impossible d\'enregistrer le fichier uploadé.', 0, $e);
        }

        return $fileName;
    }

    public function remove(?string $filename): void
    {
        if (!$filename) {
            return;
        }

        $safeBase = basename($filename);
        $path = $this->uploadsDirectory . DIRECTORY_SEPARATOR . $safeBase;
        if (is_file($path)) {
            @unlink($path);
        }
    }
}
