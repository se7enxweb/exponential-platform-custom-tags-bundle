<?php

/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */

namespace Exponential\Platform\CustomTags;

/**
 * What differs between the Platform generations this branch of the bundle serves.
 *
 * Each branch of the bundle carries one copy of this class with its own values; everything else in src/Library,
 * src/Validation, src/Manifest, src/Parity, src/Draft and src/Translation is the same file on every branch.
 *
 * Branch 2.x: Exponential Platform v2 (DXP 2.5, Platform Legacy 2.5, Nexus 1.0), Symfony 3.4, ezplatform-richtext 1.1.
 */
final class Generation
{
    /** The bundle branch */
    const BRANCH = '2.x';

    /** The rich text semantic configuration root */
    const RICHTEXT_CONFIG_ROOT = 'ezrichtext';

    /** The siteaccess-aware configuration root */
    const SITEACCESS_CONFIG_ROOT = 'ezpublish';

    /** The rich text key under system.<scope>.fieldtypes */
    const SITEACCESS_FIELDTYPE_KEY = 'ezrichtext';

    /** The design namespace the templates are registered under */
    const DESIGN_NAMESPACE = '@ezdesign';

    /** The Online Editor */
    const EDITOR = 'alloyeditor-admin-ui';

    /** Whether enabled_attribute_types exists (custom attribute types may be registered) */
    const OPEN_ATTRIBUTE_TYPES = false;

    /** The translation key prefix the rich text UI mappers use */
    const TRANSLATION_PREFIX = 'ezrichtext.custom_tags';

    /** The translation domain of custom tag labels */
    const TRANSLATION_DOMAIN = 'custom_tags';

    /** The container tag of rich text input validators */
    const VALIDATOR_TAG = 'ezrichtext.validator.input.ezxhtml5';

    /** The scope the editor configuration is written for */
    const EDITOR_SCOPE = 'admin_group';
}
