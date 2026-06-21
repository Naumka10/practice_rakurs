<?php
function service_category_map(): array
{
    return [
        'website' => 'Создание сайтов',
        'seo' => 'SEO-продвижение',
        'marketing' => 'Реклама',
        'content' => 'Контент',
        'support' => 'Сопровождение',
        'analytics' => 'Аналитика',
    ];
}

function service_category_label(string $categoryKey): string
{
    if ($categoryKey === 'ads') {
        return 'Реклама';
    }

    $categories = service_category_map();
    return $categories[$categoryKey] ?? $categoryKey;
}