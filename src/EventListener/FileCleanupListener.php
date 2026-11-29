<?php

namespace App\EventListener;

use App\Entity\File;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsEntityListener;
use Doctrine\ORM\Events;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AsEntityListener(event: Events::preRemove, method: 'preRemove', entity: File::class)]
#[AsEntityListener(event: Events::postRemove, method: 'postRemove', entity: File::class)]
final class FileCleanupListener
{
    /** @var array<int, string> */
    private array $pending = [];

    public function __construct(
        #[Autowire('%app.upload_dir%')] private readonly string $uploadDir,
    ) {
    }

    /**
     * Mémorise le chemin du fichier avant suppression.
     *
     * @param File $file fichier supprimé
     * @return void
     */
    public function preRemove(File $file): void
    {
        $path = (string) $file->getFilePath();
        if (str_starts_with($path, File::URI_PREFIX)) {
            $this->pending[spl_object_id($file)] = $this->uploadDir.'/'.basename($path);
        }
    }

    /**
     * Efface le fichier physique.
     *
     * @param File $file fichier supprimé
     * @return void
     */
    public function postRemove(File $file): void
    {
        $fullPath = $this->pending[spl_object_id($file)] ?? null;
        unset($this->pending[spl_object_id($file)]);

        if (null !== $fullPath && is_file($fullPath)) {
            @unlink($fullPath);
        }
    }
}
