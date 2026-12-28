<?php

namespace App\Service;

use App\Entity\Setting;
use Doctrine\DBAL\Exception\TableNotFoundException;
use Doctrine\ORM\EntityManagerInterface;

final class Settings
{
    public const BACKUP_FOLDER = 'backup_folder';
    public const BACKUP_KEEP = 'backup_keep';
    public const BACKUP_EVERY_DAYS = 'backup_every_days';
    public const BACKUP_ERROR = 'backup_error';
    public const BACKUP_FAILED_AT = 'backup_failed_at';

    private const DEFAULTS = [
        self::BACKUP_FOLDER => '',
        self::BACKUP_KEEP => '10',
        self::BACKUP_EVERY_DAYS => '1',
        self::BACKUP_ERROR => '',
        self::BACKUP_FAILED_AT => '0',
    ];

    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    public function get(string $name): string
    {
        try {
            $setting = $this->entityManager->find(Setting::class, $name);
        } catch (TableNotFoundException) {
            // The site must keep working between an update and its migration.
            $setting = null;
        }

        return $setting?->getValue() ?? self::DEFAULTS[$name];
    }

    /**
     * @param array<string, string> $values
     */
    public function set(array $values): void
    {
        foreach ($values as $name => $value) {
            $setting = $this->entityManager->find(Setting::class, $name) ?? new Setting($name);
            $setting->setValue($value);
            $this->entityManager->persist($setting);
        }
        $this->entityManager->flush();
    }
}
