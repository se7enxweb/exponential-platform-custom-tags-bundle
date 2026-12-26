<?php

/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */

namespace Exponential\Platform\CustomTags\Twig;

use Exponential\Platform\CustomTags\Consent\VideoFacade;
use Exponential\Platform\CustomTags\Library\Library;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * exp_custom_tag_assets(id): the stylesheet and the scripts a library tag needs, each written once per page.
 * exp_custom_tag_label(id): the label of a tag in the current language (English when there is no translation).
 * exp_custom_tag_params(name, params): the values by canonical attribute name (attribute aliases resolved, defaults
 *     filled in), so one template serves a tag and every alias it is stored under.
 * exp_custom_tag_video(url, start): the consent facade of a video address, or null.
 * exp_custom_tag_id(name): a page-unique element id for a tag (aria-labelledby and the like).
 */
final class CustomTagsExtension extends AbstractExtension
{
    const PUBLIC_PATH = '/bundles/exponentialplatformcustomtags/';

    /** @var Library */
    private $library;
    /** @var bool */
    private $enabled;
    /** @var bool[] */
    private $written = array();
    /** @var int */
    private $counter = 0;
    /** @var object|null a translator (trans( id, parameters, domain )) */
    private $translator;
    /** @var string */
    private $prefix;

    /**
     * @param Library $library
     * @param bool $enabled
     * @param object|null $translator
     * @param string $translationPrefix
     */
    public function __construct( Library $library, $enabled = true, $translator = null, $translationPrefix = '' )
    {
        $this->library = $library;
        $this->enabled = (bool)$enabled;
        $this->translator = is_object( $translator ) && method_exists( $translator, 'trans' ) ? $translator : null;
        $this->prefix = (string)$translationPrefix;
    }

    /** @return TwigFunction[] */
    public function getFunctions(): array
    {
        return array(
            new TwigFunction( 'exp_custom_tag_assets', array( $this, 'assets' ), array( 'is_safe' => array( 'html' ) ) ),
            new TwigFunction( 'exp_custom_tag_label', array( $this, 'label' ) ),
            new TwigFunction( 'exp_custom_tag_params', array( $this, 'params' ) ),
            new TwigFunction( 'exp_custom_tag_video', array( VideoFacade::class, 'video' ) ),
            new TwigFunction( 'exp_custom_tag_id', array( $this, 'elementId' ) ),
        );
    }

    /**
     * @param string $name a tag id or alias
     * @return string HTML
     */
    public function assets( $name )
    {
        if ( !$this->enabled )
        {
            return '';
        }
        $html = '';
        $files = array( 'css/customtags.css' );
        $definition = $this->library->resolve( (string)$name );
        if ( $definition )
        {
            foreach ( $definition->get( 'javascript', array() ) as $script )
            {
                $files[] = 'js/' . $script;
            }
        }
        foreach ( $files as $file )
        {
            if ( isset( $this->written[$file] ) )
            {
                continue;
            }
            $this->written[$file] = true;
            $url = htmlspecialchars( self::PUBLIC_PATH . $file, ENT_QUOTES, 'UTF-8' );
            $html .= substr( $file, -4 ) === '.css'
                ? '<link rel="stylesheet" href="' . $url . '">'
                : '<script src="' . $url . '" defer></script>';
        }
        return $html;
    }

    /**
     * @param string $name
     * @return string
     */
    public function label( $name )
    {
        $definition = $this->library->resolve( (string)$name );
        if ( !$definition )
        {
            return (string)$name;
        }
        if ( $this->translator && $this->prefix !== '' )
        {
            $key = $this->prefix . '.' . $definition->id() . '.label';
            $text = (string)$this->translator->trans( $key, array(), 'custom_tags' );
            if ( $text !== '' && $text !== $key )
            {
                return $text;
            }
        }
        return $definition->label();
    }

    /**
     * @param string $name the stored tag name
     * @param array|null $params the stored values
     * @return array canonical attribute name => value (defaults for missing values, unknown names kept)
     */
    public function params( $name, $params )
    {
        $params = is_array( $params ) ? $params : array();
        $definition = $this->library->resolve( (string)$name );
        if ( !$definition )
        {
            return $params;
        }
        $out = array();
        foreach ( $params as $key => $value )
        {
            $attribute = $definition->attribute( (string)$key );
            $canonical = $attribute ? $attribute->name() : (string)$key;
            if ( !isset( $out[$canonical] ) || $canonical === (string)$key )
            {
                $out[$canonical] = $value;
            }
        }
        foreach ( $definition->attributes() as $attributeName => $attribute )
        {
            if ( ( !isset( $out[$attributeName] ) || $out[$attributeName] === '' ) && $attribute->defaultValue() !== null )
            {
                $out[$attributeName] = $attribute->defaultValue();
            }
        }
        return $out;
    }

    /**
     * @param string $name
     * @return string
     */
    public function elementId( $name )
    {
        $this->counter++;
        return 'exp-tag-' . preg_replace( '/[^A-Za-z0-9_\-]/', '', (string)$name ) . '-' . $this->counter;
    }

    /** Forget what was written (long-running workers: one page per request). */
    public function reset(): void
    {
        $this->written = array();
        $this->counter = 0;
    }
}
