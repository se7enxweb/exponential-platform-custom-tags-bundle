<?php

/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */

namespace Exponential\Platform\CustomTags\Command;

use DOMDocument;
use Exponential\Platform\CustomTags\Library\Library;
use Exponential\Platform\CustomTags\Translation\XliffCatalogue;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Yaml\Yaml;

/**
 * The library maintainer's one command to take over what the kernel library keeps outside its manifest, from a
 * checkout of the Exponential kernel (no installation needed):
 *
 * - the translated labels of every library tag, its attributes and their options, for every language the bundle
 *   ships (and any --locales given): the kernel's catalogues share/translations-customtags/<locale>/translation.ts,
 *   share/translations/<locale>/translation.ts as their fallback, context content/customtags, finished messages
 *   only (the same lookup as ./console exp:customtag:export --labels). A label without a translation stays English.
 * - the consent providers: the kernel's provider table (kernel/classes/customtags/expcustomtagmediaproviders.php)
 *   and its allowed frame hosts (settings/content.ini [CustomTagSettings] ConsentFrameHosts[]), written to
 *   Resources/config/consent-providers.yaml.
 *
 * It writes into the bundle's own Resources. The output has no timestamp: the same kernel gives the same bytes.
 *
 *   bin/exponential-custom-tags exponential:custom-tags:sync --kernel=../exponential
 *   bin/exponential-custom-tags exponential:custom-tags:sync --kernel=../exponential --locales=fr,it
 */
final class SyncCommand extends Command
{
    const LABEL_CONTEXT = 'content/customtags';

    /** @var Library */
    private $library;
    /** @var string */
    private $prefix;
    /** @var string */
    private $bundleDir;

    /**
     * @param Library $library
     * @param string $translationPrefix
     * @param string $bundleDir the bundle's src directory
     */
    public function __construct( Library $library, $translationPrefix, $bundleDir )
    {
        $this->library = $library;
        $this->prefix = (string)$translationPrefix;
        $this->bundleDir = rtrim( (string)$bundleDir, '/' );
        parent::__construct( 'exponential:custom-tags:sync' );
    }

    protected function configure(): void
    {
        $this->setDescription( 'Take over the translated labels and the consent providers of the kernel library' )
             ->addOption( 'kernel', null, InputOption::VALUE_REQUIRED, 'a checkout of the Exponential kernel' )
             ->addOption( 'locales', null, InputOption::VALUE_REQUIRED, 'more languages to add, comma separated (de, fr, pt_BR or de=ger-DE)', '' )
             ->addOption( 'no-providers', null, InputOption::VALUE_NONE, 'only the translations' );
    }

    protected function execute( InputInterface $input, OutputInterface $output ): int
    {
        $kernel = rtrim( (string)$input->getOption( 'kernel' ), '/' );
        if ( $kernel === '' || !is_dir( $kernel . '/share' ) )
        {
            $output->writeln( 'FAIL --kernel must name a checkout of the Exponential kernel' );
            return 2;
        }
        $failed = false;
        if ( !$input->getOption( 'no-providers' ) )
        {
            $failed = !$this->providers( $kernel, $output ) || $failed;
        }
        $failed = !$this->translations( $kernel, (string)$input->getOption( 'locales' ), $output ) || $failed;
        return $failed ? 1 : 0;
    }

    /**
     * @param string $kernel
     * @param OutputInterface $output
     * @return bool
     */
    private function providers( $kernel, OutputInterface $output )
    {
        $file = $kernel . '/kernel/classes/customtags/expcustomtagmediaproviders.php';
        $ini = $kernel . '/settings/content.ini';
        if ( !is_file( $file ) || !is_file( $ini ) )
        {
            $output->writeln( "FAIL $file or $ini not found" );
            return false;
        }
        $table = self::providerTable( $file );
        if ( !$table )
        {
            $output->writeln( "FAIL no provider table in $file" );
            return false;
        }
        $providers = array();
        foreach ( $table as $id => $entry )
        {
            $patterns = array();
            foreach ( (array)$entry[1] as $pattern )
            {
                $patterns[] = array_values( array_map( 'strval', (array)$pattern ) );
            }
            $providers[(string)$id] = array( 'name' => (string)$entry[0], 'patterns' => $patterns );
        }
        ksort( $providers );
        $hosts = self::iniList( $ini, 'CustomTagSettings', 'ConsentFrameHosts' );
        $hosts = array_values( array_unique( array_map( 'strtolower', $hosts ) ) );
        sort( $hosts );
        $yaml = "# The consent providers of the library's third-party tags (consent: embed) and the hosts any consent frame may\n"
              . "# load from, taken over from the Exponential kernel library by exponential:custom-tags:sync. Do not edit: run the\n"
              . "# command again. A project adds its own hosts with exponential_platform_custom_tags.consent_frame_hosts.\n"
              . "# A pattern is matched (case-insensitive) from the start of the address, which may go on with / ? # or &. In a\n"
              . "# frame or link: {1}.. the captures, {u} the whole address URL-encoded, {u1}.. a capture URL-encoded, {host}\n"
              . "# the site's host name, {h} the host of the address, {url} the address as given.\n"
              . Yaml::dump( array( 'frame_hosts' => $hosts, 'providers' => $providers ), 5, 4 );
        $target = $this->bundleDir . '/Resources/config/consent-providers.yaml';
        if ( file_put_contents( $target, $yaml ) === false )
        {
            $output->writeln( "FAIL $target could not be written" );
            return false;
        }
        $output->writeln( 'PASS ' . count( $providers ) . ' consent providers and ' . count( $hosts ) . " frame hosts written to $target" );
        return true;
    }

    /**
     * @param string $kernel
     * @param string $extra --locales
     * @param OutputInterface $output
     * @return bool
     */
    private function translations( $kernel, $extra, OutputInterface $output )
    {
        $directory = $this->bundleDir . '/Resources/translations';
        $existing = XliffCatalogue::fromDirectory( $this->prefix, $directory );
        $wanted = array();
        foreach ( $existing->locales() as $locale )
        {
            $wanted[$locale] = '';
        }
        foreach ( array_filter( array_map( 'trim', explode( ',', $extra ) ), 'strlen' ) as $item )
        {
            $parts = explode( '=', $item, 2 );
            if ( !preg_match( '/^[a-z]{2,3}(?:_[A-Z]{2})?$/', $parts[0] ) )
            {
                $output->writeln( "FAIL locale '{$parts[0]}' is not a Symfony locale (de, pt_BR)" );
                return false;
            }
            $wanted[$parts[0]] = isset( $parts[1] ) ? $parts[1] : '';
        }
        $wanted['en'] = '';
        ksort( $wanted );
        $catalogues = self::kernelCatalogues( $kernel );
        $english = array();
        foreach ( $this->library->definitions() as $definition )
        {
            $english += ( new XliffCatalogue( $this->prefix ) )->keys( $definition );
        }
        $ok = true;
        foreach ( $wanted as $locale => $kernelLocale )
        {
            $file = $directory . '/custom_tags.' . $locale . '.xliff';
            $messages = is_file( $file ) ? XliffCatalogue::read( $file ) : array();
            $table = array();
            if ( $locale !== 'en' )
            {
                if ( $kernelLocale === '' )
                {
                    $kernelLocale = self::kernelLocale( $locale, $catalogues );
                }
                if ( $kernelLocale === '' || !isset( $catalogues[$kernelLocale] ) )
                {
                    $output->writeln( "FAIL no kernel catalogue for $locale (name it: --locales=$locale=<kernel locale>)" );
                    $ok = false;
                    continue;
                }
                $table = self::labels( $kernel, $kernelLocale );
            }
            $translated = 0;
            foreach ( $english as $key => $text )
            {
                if ( isset( $table[$text] ) )
                {
                    $messages[$key] = $table[$text];
                    $translated++;
                }
                else
                {
                    $messages[$key] = $text;
                }
            }
            if ( file_put_contents( $file, XliffCatalogue::write( $locale, $messages ) ) === false )
            {
                $output->writeln( "FAIL $file could not be written" );
                $ok = false;
                continue;
            }
            $output->writeln( $locale === 'en'
                ? 'PASS en: ' . count( $english ) . " library labels written to $file"
                : "PASS $locale (kernel $kernelLocale): $translated of " . count( $english ) . " library labels translated, written to $file" );
        }
        return $ok;
    }

    /**
     * The kernel locales with a catalogue and the language each declares (de_DE).
     *
     * @param string $kernel
     * @return string[] kernel locale => language of the catalogue
     */
    private static function kernelCatalogues( $kernel )
    {
        $out = array();
        foreach ( array( 'translations-customtags', 'translations' ) as $dir )
        {
            foreach ( glob( $kernel . '/share/' . $dir . '/*/translation.ts' ) ?: array() as $file )
            {
                $locale = basename( dirname( $file ) );
                if ( isset( $out[$locale] ) )
                {
                    continue;
                }
                $head = (string)file_get_contents( $file, false, null, 0, 400 );
                $out[$locale] = preg_match( '/<TS[^>]*\blanguage="([A-Za-z_\-]+)"/', $head, $m ) ? str_replace( '-', '_', $m[1] ) : '';
            }
        }
        ksort( $out );
        return $out;
    }

    /**
     * The kernel locale of a Symfony locale: the catalogue whose language is exactly it (pt_BR), else de_DE for de,
     * else the first whose language starts with it.
     *
     * @param string $locale
     * @param string[] $catalogues
     * @return string
     */
    private static function kernelLocale( $locale, array $catalogues )
    {
        $candidates = array( $locale );
        if ( strpos( $locale, '_' ) === false )
        {
            $candidates[] = $locale . '_' . strtoupper( $locale );
        }
        foreach ( $candidates as $candidate )
        {
            foreach ( $catalogues as $kernelLocale => $language )
            {
                if ( $language === $candidate )
                {
                    return $kernelLocale;
                }
            }
        }
        foreach ( $catalogues as $kernelLocale => $language )
        {
            if ( strpos( $language, $locale . '_' ) === 0 )
            {
                return $kernelLocale;
            }
        }
        return '';
    }

    /**
     * The finished translations of the label context: the custom tag catalogue first, the general one as fallback
     * (the general one is read first and the custom tag catalogue replaces what it has).
     *
     * @param string $kernel
     * @param string $kernelLocale
     * @return string[] English source => translation
     */
    private static function labels( $kernel, $kernelLocale )
    {
        $table = array();
        foreach ( array( 'translations', 'translations-customtags' ) as $dir )
        {
            $file = $kernel . '/share/' . $dir . '/' . $kernelLocale . '/translation.ts';
            if ( is_file( $file ) )
            {
                $table = array_replace( $table, self::parseTs( $file ) );
            }
        }
        return $table;
    }

    /**
     * @param string $file a Qt Linguist catalogue
     * @return string[] source => translation (no DTD, no entities, no network; a later message wins, as in the
     *                  kernel's exp:customtag:export --labels)
     */
    private static function parseTs( $file )
    {
        $document = new DOMDocument();
        $previous = libxml_use_internal_errors( true );
        $ok = $document->loadXML( (string)preg_replace( '/<!DOCTYPE[^>]*>/i', '', (string)file_get_contents( $file ) ), LIBXML_NONET );
        libxml_clear_errors();
        libxml_use_internal_errors( $previous );
        $table = array();
        if ( !$ok )
        {
            return $table;
        }
        foreach ( $document->getElementsByTagName( 'context' ) as $context )
        {
            $name = $context->getElementsByTagName( 'name' )->item( 0 );
            if ( !$name || trim( $name->textContent ) !== self::LABEL_CONTEXT )
            {
                continue;
            }
            foreach ( $context->getElementsByTagName( 'message' ) as $message )
            {
                $source = $message->getElementsByTagName( 'source' )->item( 0 );
                $translation = $message->getElementsByTagName( 'translation' )->item( 0 );
                if ( !$source || !$translation || $translation->textContent === ''
                     || in_array( $translation->getAttribute( 'type' ), array( 'unfinished', 'obsolete', 'vanished' ), true ) )
                {
                    continue;
                }
                $table[$source->textContent] = $translation->textContent;
            }
        }
        return $table;
    }

    /**
     * The provider table of the kernel class, read without running the kernel (the file declares only the class).
     *
     * @param string $file
     * @return array
     */
    private static function providerTable( $file )
    {
        if ( !class_exists( 'expCustomTagMediaProviders', false ) )
        {
            require_once $file;
        }
        return class_exists( 'expCustomTagMediaProviders', false ) && defined( 'expCustomTagMediaProviders::PROVIDERS' )
            ? (array)constant( 'expCustomTagMediaProviders::PROVIDERS' ) : array();
    }

    /**
     * The values of an array setting of a plain INI file (Name[]=value lines in one [Section]).
     *
     * @param string $file
     * @param string $section
     * @param string $name
     * @return string[]
     */
    private static function iniList( $file, $section, $name )
    {
        $out = array();
        $current = '';
        foreach ( (array)file( $file, FILE_IGNORE_NEW_LINES ) as $line )
        {
            $line = trim( (string)$line );
            if ( preg_match( '/^\[([^\]]+)\]$/', $line, $m ) )
            {
                $current = $m[1];
                continue;
            }
            if ( $current !== $section || strpos( $line, $name . '[]' ) !== 0 )
            {
                continue;
            }
            $value = trim( (string)substr( $line, strlen( $name . '[]' ) ) );
            if ( $value === '' )
            {
                $out = array();
                continue;
            }
            if ( $value[0] === '=' && trim( substr( $value, 1 ) ) !== '' )
            {
                $out[] = trim( substr( $value, 1 ) );
            }
        }
        return $out;
    }
}
