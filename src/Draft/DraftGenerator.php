<?php

/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */

namespace Exponential\Platform\CustomTags\Draft;

use Exponential\Platform\CustomTags\Library\Definition;
use Exponential\Platform\CustomTags\Library\Library;
use Exponential\Platform\CustomTags\Manifest\Manifest;
use Exponential\Platform\CustomTags\Translation\XliffCatalogue;
use Symfony\Component\Yaml\Yaml;

/**
 * Proposes Platform library entries for kernel tags the library does not have yet: library yaml per family,
 * a Twig template per tag and the XLIFF labels (English, and every language the manifest carries).
 *
 * It writes drafts into a review directory and never touches the library itself: the Platform library owns its
 * definitions (decision 23). A person moves the reviewed files into src/Resources.
 */
final class DraftGenerator
{
    /** Keys of a manifest tag that belong in the Platform library definition */
    const LIBRARY_KEYS = array( 'label', 'description', 'family', 'since', 'icon', 'inline', 'in_default_set', 'aliases',
                                'attribute_aliases', 'contains', 'allowed_children', 'interactive', 'consent', 'schema_type' );

    const ATTRIBUTE_KEYS = array( 'type', 'required', 'default', 'min', 'max', 'options', 'pattern', 'schemes', 'label' );

    /** @var Manifest */
    private $manifest;
    /** @var Library */
    private $library;
    /** @var string[] tag id => reason */
    private $exceptions;
    /** @var string */
    private $prefix;

    /**
     * @param Manifest $manifest
     * @param Library $library
     * @param string[] $exceptions
     * @param string $translationPrefix
     */
    public function __construct( Manifest $manifest, Library $library, array $exceptions, $translationPrefix )
    {
        $this->manifest = $manifest;
        $this->library = $library;
        $this->exceptions = $exceptions;
        $this->prefix = (string)$translationPrefix;
    }

    /**
     * The kernel tags that need a draft: not in the library, not an exception, not trusted.
     *
     * @return array[] tag id => manifest entry
     */
    public function pending()
    {
        $out = array();
        $definitions = $this->library->definitions();
        foreach ( $this->manifest->tags() as $id => $tag )
        {
            if ( isset( $definitions[$id] ) || isset( $this->exceptions[$id] ) || !empty( $tag['trusted'] ) )
            {
                continue;
            }
            $out[$id] = $tag;
        }
        return $out;
    }

    /**
     * The draft files, relative path => contents. Nothing is written.
     *
     * @return string[]
     */
    public function files()
    {
        $files = array();
        $byFamily = array();
        $messages = array( 'en' => array() );
        $labels = $this->manifest->labels();
        foreach ( $this->pending() as $id => $tag )
        {
            $entry = self::libraryEntry( $tag );
            $definition = new Definition( $id, $entry );
            $byFamily[$definition->family()][$id] = $entry;
            $files['views/themes/standard/custom_tags/' . $id . '.html.twig'] = self::template( $definition );
            $catalogue = new XliffCatalogue( $this->prefix );
            $english = $catalogue->keys( $definition );
            $messages['en'] += $english;
            foreach ( $labels as $locale => $tags )
            {
                if ( !isset( $tags[$id] ) )
                {
                    continue;
                }
                $messages[$locale] = ( isset( $messages[$locale] ) ? $messages[$locale] : array() ) + self::translated( $english, $tags[$id], $definition, $this->prefix );
            }
        }
        foreach ( $byFamily as $family => $tags )
        {
            ksort( $tags );
            $files['config/library/' . $family . '.yaml'] = "# Draft from the kernel manifest " . $this->manifest->kernelVersion() . ": review, then merge into src/Resources/config/library/$family.yaml\n"
                                                          . Yaml::dump( array( 'tags' => $tags ), 6, 4 );
        }
        if ( $byFamily )
        {
            foreach ( $messages as $locale => $map )
            {
                $files['translations/custom_tags.' . $locale . '.xliff'] = XliffCatalogue::write( $locale, $map );
            }
        }
        ksort( $files );
        return $files;
    }

    /**
     * @param array $tag manifest entry
     * @return array library yaml entry
     */
    public static function libraryEntry( array $tag )
    {
        $entry = array();
        foreach ( self::LIBRARY_KEYS as $key )
        {
            if ( !array_key_exists( $key, $tag ) )
            {
                continue;
            }
            $value = $tag[$key];
            if ( $value === '' || $value === array() || $value === null || $value === false )
            {
                continue;
            }
            $entry[$key] = $value;
        }
        if ( !empty( $tag['javascript'] ) )
        {
            $entry['javascript'] = array_values( array_unique( array_map( 'basename', (array)$tag['javascript'] ) ) );
        }
        if ( isset( $entry['contains'] ) && $entry['contains'] === 'any' )
        {
            unset( $entry['contains'] );
        }
        $attributes = array();
        foreach ( isset( $tag['attributes'] ) ? (array)$tag['attributes'] : array() as $name => $spec )
        {
            $attribute = array();
            foreach ( self::ATTRIBUTE_KEYS as $key )
            {
                if ( !array_key_exists( $key, $spec ) )
                {
                    continue;
                }
                $value = $spec[$key];
                if ( $value === '' || $value === array() || $value === null || ( $value === false && $key !== 'required' ) )
                {
                    continue;
                }
                if ( $key === 'required' && !$value )
                {
                    continue;
                }
                $attribute[$key] = $value;
            }
            $attributes[$name] = $attribute;
        }
        if ( $attributes )
        {
            $entry['attributes'] = $attributes;
        }
        return $entry;
    }

    /**
     * A starting Twig template with the shared root markup; values escaped, the inner content raw.
     *
     * @param Definition $definition
     * @return string
     */
    public static function template( Definition $definition )
    {
        $id = $definition->id();
        $element = $definition->isInline() ? 'span' : 'div';
        $twig = "{# Draft template for the library tag $id: review before it ships. #}\n"
              . "{# params: the attribute values, escaped by Twig; content: the rendered inner content. #}\n"
              . '<' . $element . ' class="exp-tag exp-tag-' . $id . '" data-exp-tag="' . $id . "\">\n";
        foreach ( $definition->attributes() as $name => $attribute )
        {
            $twig .= "    {% if params." . $name . " is defined and params." . $name . " is not empty %}<span class=\"exp-tag-" . $id . "__" . $name . "\">{{ params." . $name . " }}</span>{% endif %}\n";
        }
        if ( $definition->contains() !== 'none' )
        {
            $twig .= "    {{ content|raw }}\n";
        }
        return $twig . '</' . $element . ">\n";
    }

    /**
     * @param string[] $english key => English text
     * @param array $labels the manifest's labels of one tag in one language
     * @param Definition $definition
     * @param string $prefix
     * @return string[]
     */
    private static function translated( array $english, array $labels, Definition $definition, $prefix )
    {
        $out = $english;
        foreach ( array_merge( array( $definition->id() ), $definition->aliases() ) as $name )
        {
            $base = $prefix . '.' . $name;
            if ( isset( $labels['label'] ) && $labels['label'] !== '' )
            {
                $out[$base . '.label'] = $labels['label'];
            }
            if ( isset( $labels['description'] ) && $labels['description'] !== '' )
            {
                $out[$base . '.description'] = $labels['description'];
            }
            foreach ( isset( $labels['attributes'] ) ? (array)$labels['attributes'] : array() as $attribute => $text )
            {
                if ( isset( $out[$base . '.attributes.' . $attribute . '.label'] ) && $text !== '' )
                {
                    $out[$base . '.attributes.' . $attribute . '.label'] = $text;
                }
            }
            foreach ( isset( $labels['choices'] ) ? (array)$labels['choices'] : array() as $attribute => $choices )
            {
                foreach ( (array)$choices as $value => $text )
                {
                    $key = $base . '.attributes.' . $attribute . '.choices.' . $value . '.label';
                    if ( isset( $out[$key] ) && $text !== '' )
                    {
                        $out[$key] = $text;
                    }
                }
            }
        }
        return $out;
    }
}
