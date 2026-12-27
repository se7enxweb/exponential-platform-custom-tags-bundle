<?php

/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */

namespace Exponential\Platform\CustomTags\Twig;

use Exponential\Platform\CustomTags\Consent\ConsentFacade;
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
 * exp_custom_tag_consent(name, params): the consent facade of a third-party tag (its consent kind), or null when the
 *     content cannot be shown. Nothing is loaded from the provider before the reader chose to.
 * exp_custom_tag_attribute_label(name, attribute): the label of an attribute in the current language.
 * exp_custom_tag_choice_label(name, attribute, value): the label of a select or color value in the current language.
 * exp_custom_tag_url(value): an address safe for href (http, https, mailto, tel; a location link when a router can
 *     generate it), or '' for anything else.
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
    /** @var ConsentFacade|null */
    private $consent;
    /** @var string */
    private $consentFile;
    /** @var string[] */
    private $consentHosts;
    /** @var object|null a request stack (getCurrentRequest()) */
    private $requestStack;
    /** @var object|null a router (generate( route, parameters )) */
    private $router;

    /**
     * @param Library $library
     * @param bool $enabled
     * @param object|null $translator
     * @param string $translationPrefix
     * @param string $consentFile consent-providers.yaml ('' for the bundle's own)
     * @param string[] $consentHosts the project's consent_frame_hosts
     * @param object|null $requestStack
     * @param object|null $router
     */
    public function __construct( Library $library, $enabled = true, $translator = null, $translationPrefix = '', $consentFile = '', array $consentHosts = array(), $requestStack = null, $router = null )
    {
        $this->consentFile = $consentFile !== '' ? (string)$consentFile : dirname( __DIR__ ) . '/Resources/config/consent-providers.yaml';
        $this->consentHosts = $consentHosts;
        $this->requestStack = is_object( $requestStack ) && method_exists( $requestStack, 'getCurrentRequest' ) ? $requestStack : null;
        $this->router = is_object( $router ) && method_exists( $router, 'generate' ) ? $router : null;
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
            new TwigFunction( 'exp_custom_tag_consent', array( $this, 'consent' ) ),
            new TwigFunction( 'exp_custom_tag_attribute_label', array( $this, 'attributeLabel' ) ),
            new TwigFunction( 'exp_custom_tag_choice_label', array( $this, 'choiceLabel' ) ),
            new TwigFunction( 'exp_custom_tag_url', array( $this, 'url' ) ),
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

    /**
     * @param string $name a tag id or alias
     * @param array|null $params the values (exp_custom_tag_params())
     * @return array|null array( kind, provider, provider_name, frame, link )
     */
    public function consent( $name, $params )
    {
        $definition = $this->library->resolve( (string)$name );
        if ( !$definition || (string)$definition->get( 'consent', '' ) === '' )
        {
            return null;
        }
        if ( $this->consent === null )
        {
            $this->consent = ConsentFacade::fromFile( $this->consentFile, $this->consentHosts );
        }
        $host = 'localhost';
        $request = $this->requestStack ? $this->requestStack->getCurrentRequest() : null;
        if ( is_object( $request ) && method_exists( $request, 'getHost' ) )
        {
            $host = (string)$request->getHost();
        }
        return $this->consent->facade( (string)$definition->get( 'consent' ), is_array( $params ) ? $params : array(), $host );
    }

    /**
     * @param string $name
     * @param string $attribute
     * @return string
     */
    public function attributeLabel( $name, $attribute )
    {
        $definition = $this->library->resolve( (string)$name );
        $spec = $definition ? $definition->attribute( (string)$attribute ) : null;
        if ( !$spec )
        {
            return (string)$attribute;
        }
        return $this->translated( $definition->id() . '.attributes.' . $spec->name() . '.label', $spec->label() );
    }

    /**
     * @param string $name
     * @param string $attribute
     * @param string $value
     * @return string
     */
    public function choiceLabel( $name, $attribute, $value )
    {
        $definition = $this->library->resolve( (string)$name );
        $spec = $definition ? $definition->attribute( (string)$attribute ) : null;
        if ( !$spec )
        {
            return (string)$value;
        }
        return $this->translated( $definition->id() . '.attributes.' . $spec->name() . '.choices.' . $value . '.label', $spec->optionLabel( $value ) );
    }

    /**
     * @param mixed $value an address or a location link (ezlocation://N, eznode://N)
     * @return string
     */
    public function url( $value )
    {
        $value = is_scalar( $value ) ? trim( (string)$value ) : '';
        if ( $value === '' || preg_match( '/[\x00-\x20\x7f"<>\\\\]/', $value ) )
        {
            return '';
        }
        if ( preg_match( '#^(?:ezlocation|eznode)://(\d+)$#', $value, $match ) || ctype_digit( $value ) )
        {
            $locationId = isset( $match[1] ) ? (int)$match[1] : (int)$value;
            foreach ( array( 'ibexa.url.alias', 'ez_urlalias' ) as $route )
            {
                if ( !$this->router )
                {
                    break;
                }
                try
                {
                    return (string)$this->router->generate( $route, array( 'locationId' => $locationId ) );
                }
                catch ( \Throwable $e )
                {
                    continue;
                }
            }
            return '';
        }
        if ( preg_match( '#^(https?)://[A-Za-z0-9.\-\[\]:]+(?:[/?\#]|$)#i', $value ) || preg_match( '#^(?:mailto|tel):[^/]#i', $value ) )
        {
            return $value;
        }
        if ( preg_match( '#^/(?!/)#', $value ) )
        {
            return $value;
        }
        return '';
    }

    /**
     * @param string $key the key below the translation prefix
     * @param string $english
     * @return string
     */
    private function translated( $key, $english )
    {
        if ( $this->translator && $this->prefix !== '' )
        {
            $key = $this->prefix . '.' . $key;
            $text = (string)$this->translator->trans( $key, array(), 'custom_tags' );
            if ( $text !== '' && $text !== $key )
            {
                return $text;
            }
        }
        return (string)$english;
    }

    /** Forget what was written (long-running workers: one page per request). */
    public function reset(): void
    {
        $this->written = array();
        $this->counter = 0;
    }
}
