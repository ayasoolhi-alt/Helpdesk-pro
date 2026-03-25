<?php

namespace App\Twig;

use App\Entity\User;
use Symfony\Bundle\SecurityBundle\Security;
use Twig\Extension\AbstractExtension;
use Twig\Extension\GlobalsInterface;

class ThemeExtension extends AbstractExtension implements GlobalsInterface
{
    private $security;

    public function __construct(Security $security)
    {
        $this->security = $security;
    }

    public function getGlobals(): array
    {
        $user = $this->security->getUser();
        $isDarkMode = false;

        if ($user instanceof User) {
            $theme = $user->getTheme();
            if ($theme === 'dark') {
                $isDarkMode = true;
            } elseif ($theme === 'light') {
                $isDarkMode = false;
            } elseif ($theme === 'auto') {
                $hour = (int) date('H'); // Server-side time
                $isDarkMode = ($hour >= 18 || $hour < 6);
            }
        }

        return [
            'is_dark_mode' => $isDarkMode,
        ];
    }
}
