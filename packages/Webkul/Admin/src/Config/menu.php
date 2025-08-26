    <?php

return [
    /**
     * Dashboard.
     */
    [
        'key'        => 'dashboard',
        'name'       => 'admin::app.components.layouts.sidebar.dashboard',
        'route'      => 'admin.dashboard.index',
        'sort'       => 1,
        'icon'       => 'icon-dashboard',
    ],

    /**
     * Catalog.
     */
    [
        'key'        => 'catalog',
        'name'       => 'admin::app.components.layouts.sidebar.catalog',
        'route'      => 'admin.catalog.products.index',
        'sort'       => 3,
        'icon'       => 'icon-catalog',
    ],
    [
        'key'        => 'catalog.products',
        'name'       => 'admin::app.components.layouts.sidebar.products',
        'route'      => 'admin.catalog.products.index',
        'sort'       => 1,
        'icon'       => '',
    ],
    [
        'key'        => 'catalog.categories',
        'name'       => 'admin::app.components.layouts.sidebar.categories',
        'route'      => 'admin.catalog.categories.index',
        'sort'       => 2,
        'icon'       => '',
    ],
    [
        'key'        => 'catalog.category_fields',
        'name'       => 'admin::app.components.layouts.sidebar.category_fields',
        'route'      => 'admin.catalog.category_fields.index',
        'sort'       => 3,
        'icon'       => '',
    ],
    [
        'key'        => 'catalog.attributes',
        'name'       => 'admin::app.components.layouts.sidebar.attributes',
        'route'      => 'admin.catalog.attributes.index',
        'sort'       => 4,
        'icon'       => '',
    ],
    [
        'key'        => 'catalog.attribute_groups',
        'name'       => 'admin::app.components.layouts.sidebar.attribute-groups',
        'route'      => 'admin.catalog.attribute.groups.index',
        'sort'       => 5,
        'icon'       => '',
    ],
    [
        'key'        => 'catalog.families',
        'name'       => 'admin::app.components.layouts.sidebar.attribute-families',
        'route'      => 'admin.catalog.families.index',
        'sort'       => 6,
        'icon'       => '',
    ],
    [
        'key'        => 'catalog.suppliers',
        'name'       => 'admin::app.components.layouts.sidebar.suppliers',
        'route'      => 'admin.suppliers.index',
        'sort'       => 9,
        'icon'       => '',
    ],

    /**
     * Odoo.
     */
    [
        'key'        => 'odoo',
        'name'       => 'admin::app.components.layouts.sidebar.odoo',
        'route'      => 'admin.odoo.index',
        'sort'       => 10,
        'icon'       => asset('images/odoo-logo.svg'),
    ],
    [
        'key'        => 'odoo.sync',
        'name'       => 'admin::app.components.layouts.sidebar.odoo-sync',
        'route'      => 'admin.odoo.sync.index',
        'sort'       => 1,
        'icon'       => '',
    ],
    [
        'key'        => 'odoo.logs',
        'name'       => 'admin::app.components.layouts.sidebar.odoo-logs',
        'route'      => 'admin.odoo.logs.index',
        'sort'       => 2,
        'icon'       => '',
    ],

    /**
     * Apify.
     */
    [
        'key'        => 'apify',
        'name'       => 'Apify',
        'route'      => 'admin.apify.scrape-category.index',
        'sort'       => 10,
        'icon'       => 'icon-data-transfer',
    ],
    [
        'key'        => 'apify.scrape-category',
        'name'       => 'Cào dữ liệu theo url danh mục',
        'route'      => 'admin.apify.scrape-category.index',
        'sort'       => 1,
        'icon'       => '',
    ],
    [
        'key'        => 'apify.alibaba',
        'name'       => 'Cào dữ liệu từ alibaba',
        'route'      => 'admin.apify.alibaba.index',
        'sort'       => 2,
        'icon'       => '',
    ],
    [
        'key'        => 'apify.inax',
        'name'       => 'Cào dữ liệu từ inax',
        'route'      => 'admin.apify.inax.index',
        'sort'       => 3,
        'icon'       => '',
    ],

    /**
     * Data Transfer.
     */
    [
        'key'        => 'data_transfer',
        'name'       => 'admin::app.components.layouts.sidebar.data-transfer',
        'route'      => 'admin.settings.data_transfer.tracker.index',
        'sort'       => 8,
        'icon'       => 'icon-data-transfer',
    ],
    [
        'key'        => 'data_transfer.job_tracker',
        'name'       => 'admin::app.components.layouts.sidebar.tracker',
        'route'      => 'admin.settings.data_transfer.tracker.index',
        'sort'       => 1,
        'icon'       => '',
    ],
    [
        'key'        => 'data_transfer.imports',
        'name'       => 'admin::app.components.layouts.sidebar.imports',
        'route'      => 'admin.settings.data_transfer.imports.index',
        'sort'       => 2,
        'icon'       => '',
    ],
    [
        'key'        => 'data_transfer.export',
        'name'       => 'admin::app.components.layouts.sidebar.exports',
        'route'      => 'admin.settings.data_transfer.exports.index',
        'sort'       => 3,
        'icon'       => '',
    ],

    /**
     * Settings.
     */
    [
        'key'        => 'settings',
        'name'       => 'admin::app.components.layouts.sidebar.settings',
        'route'      => 'admin.settings.locales.index',
        'sort'       => 8,
        'icon'       => 'icon-setting',
    ],
    [
        'key'        => 'settings.locales',
        'name'       => 'admin::app.components.layouts.sidebar.locales',
        'route'      => 'admin.settings.locales.index',
        'sort'       => 1,
        'icon'       => '',
    ],
    [
        'key'        => 'settings.currencies',
        'name'       => 'admin::app.components.layouts.sidebar.currencies',
        'route'      => 'admin.settings.currencies.index',
        'sort'       => 2,
        'icon'       => '',
    ],
    [
        'key'        => 'settings.channels',
        'name'       => 'admin::app.components.layouts.sidebar.channels',
        'route'      => 'admin.settings.channels.index',
        'sort'       => 5,
        'icon'       => '',
    ],
    [
        'key'        => 'settings.users',
        'name'       => 'admin::app.components.layouts.sidebar.users',
        'route'      => 'admin.settings.users.index',
        'sort'       => 6,
        'icon'       => '',
    ],
    [
        'key'        => 'settings.roles',
        'name'       => 'admin::app.components.layouts.sidebar.roles',
        'route'      => 'admin.settings.roles.index',
        'sort'       => 7,
        'icon'       => '',
    ],
    /**
     * Configuration.
     */
    [
        'key'    => 'configuration',
        'name'   => 'admin::app.components.layouts.sidebar.configure',
        'route'  => 'admin.configuration.integrations.index',
        'sort'   => 9,
        'icon'   => 'icon-configuration',
    ],
    [
        'key'    => 'configuration.magic-ai',
        'name'   => 'admin::app.components.layouts.sidebar.magic-ai',
        'route'  => 'admin.configuration.edit',
        'params' => ['general', 'magic_ai'],
        'sort'   => 1,
        'icon'   => '',
    ],
];
