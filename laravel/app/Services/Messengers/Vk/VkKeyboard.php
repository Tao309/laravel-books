<?php

namespace App\Services\Messengers\Vk;

class VkKeyboard
{
    public function main(): array
    {
        return [
            'one_time' => false,
            'inline' => false,
            'buttons' => [
                [
                    $this->button('Профиль', 'secondary'),
                    $this->button('Товары', 'primary'),
                ],
                [
                    $this->button('Статистика', 'secondary'),
                    $this->button('Настройки', 'secondary'),
                ],
            ],
        ];
    }

    public function back(): array
    {
        return [
            'one_time' => false,
            'buttons' => [
                [
                    $this->button('Назад', 'secondary'),
                ],
            ],
        ];
    }

    public function settings(): array
    {
        return [
            'one_time' => false,
            'buttons' => [
                [
                    $this->button('Сменить API-токен', 'primary'),
                ],
                [
                    $this->button('Отвязать аккаунт', 'negative'),
                ],
                [
                    $this->button('Назад'),
                ],
            ],
        ];
    }

    public function confirmLogout(): array
    {
        return [
            'one_time' => false,
            'buttons' => [
                [
                    $this->button('Да, отвязать', 'negative'),
                    $this->button('Отмена'),
                ],
            ],
        ];
    }

    public function auth(): array
    {
        return [
            'one_time' => false,
            'inline' => false,
            'buttons' => [
                [
                    $this->button('Назад'),
                ],
            ],
        ];
    }

    private function button(
        string $label,
        string $color = 'secondary',
    ): array {
        return [
            'action' => [
                'type' => 'text',
                'label' => $label,
            ],
            'color' => $color,
        ];
    }
}
