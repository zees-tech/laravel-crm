<?php

/*
 * Help page links. Every URL derives from BLUERAIZ_URL unless overridden in .env.
 */
$base = rtrim(env('BLUERAIZ_URL', 'https://blueraiz.com'), '/');
$label = preg_replace('#^https?://#', '', $base);

return [
    'services' => [
        [
            'icon' => 'cloud',
            'title' => 'admin::app.help.index.services.cloud-hosting.title',
            'description' => 'admin::app.help.index.services.cloud-hosting.description',
            'url' => env('BLUERAIZ_HOSTING_URL', $base.'/hosting'),
            'url_label' => $label.'/hosting',
        ],
        [
            'icon' => 'support',
            'title' => 'admin::app.help.index.services.support.title',
            'description' => 'admin::app.help.index.services.support.description',
            'url' => env('BLUERAIZ_SUPPORT_URL', $base.'/support'),
            'url_label' => $label.'/support',
        ],
        [
            'icon' => 'extensions',
            'title' => 'admin::app.help.index.services.extensions.title',
            'description' => 'admin::app.help.index.services.extensions.description',
            'url' => env('BLUERAIZ_EXTENSIONS_URL', $base.'/extensions'),
            'url_label' => $label.'/extensions',
        ],
    ],

    'resources' => [
        [
            'icon' => 'docs',
            'title' => 'admin::app.help.index.resources.user-docs.title',
            'description' => 'admin::app.help.index.resources.user-docs.description',
            'url' => env('BLUERAIZ_DOCS_URL', $base.'/docs'),
            'url_label' => $label.'/docs',
        ],
        [
            'icon' => 'docs',
            'title' => 'admin::app.help.index.resources.dev-docs.title',
            'description' => 'admin::app.help.index.resources.dev-docs.description',
            'url' => env('BLUERAIZ_DEV_DOCS_URL', $base.'/docs/developers'),
            'url_label' => $label.'/docs/developers',
        ],
        [
            'icon' => 'api',
            'title' => 'admin::app.help.index.resources.api-docs.title',
            'description' => 'admin::app.help.index.resources.api-docs.description',
            'url' => env('BLUERAIZ_API_DOCS_URL', $base.'/docs/api'),
            'url_label' => $label.'/docs/api',
        ],
    ],

    'community' => [
        [
            'icon' => 'community',
            'title' => 'admin::app.help.index.community.forums.title',
            'description' => 'admin::app.help.index.community.forums.description',
            'url' => env('BLUERAIZ_COMMUNITY_URL', $base.'/community'),
            'link_label' => 'admin::app.help.index.community.forums.link',
        ],
        [
            'icon' => 'video',
            'title' => 'admin::app.help.index.community.tutorials.title',
            'description' => 'admin::app.help.index.community.tutorials.description',
            'url' => env('BLUERAIZ_TUTORIALS_URL', $base.'/tutorials'),
            'link_label' => 'admin::app.help.index.community.tutorials.link',
        ],
    ],

    'contact_url' => env('BLUERAIZ_CONTACT_URL', $base.'/contact'),
];
