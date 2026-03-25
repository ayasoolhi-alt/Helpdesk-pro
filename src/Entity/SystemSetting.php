<?php

namespace App\Entity;

use App\Repository\SystemSettingRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: SystemSettingRepository::class)]
#[ORM\Table(name: 'system_settings')]
class SystemSetting
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $companyName = 'HelpDesk';

    #[ORM\Column(length: 255)]
    private ?string $supportEmail = 'support@example.com';

    #[ORM\Column(type: 'boolean')]
    private bool $maintenanceMode = false;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCompanyName(): ?string
    {
        return $this->companyName;
    }

    public function setCompanyName(string $companyName): self
    {
        $this->companyName = $companyName;

        return $this;
    }

    public function getSupportEmail(): ?string
    {
        return $this->supportEmail;
    }

    public function setSupportEmail(string $supportEmail): self
    {
        $this->supportEmail = $supportEmail;

        return $this;
    }

    public function isMaintenanceMode(): bool
    {
        return $this->maintenanceMode;
    }

    public function setMaintenanceMode(bool $maintenanceMode): self
    {
        $this->maintenanceMode = $maintenanceMode;

        return $this;
    }
}
