<?php

/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */

namespace Exponential\Platform\CustomTags\Command;

use Exponential\Platform\CustomTags\Draft\DraftGenerator;
use Exponential\Platform\CustomTags\Library\Library;
use Exponential\Platform\CustomTags\Manifest\Manifest;
use Exponential\Platform\CustomTags\Parity\Exceptions;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * exponential:custom-tags:draft --manifest=<kernel manifest.json> [--output=<dir>]
 *
 * Writes draft library entries for kernel tags the Platform library does not have yet. Drafts only: review them,
 * then move them into the library.
 */
final class DraftCommand extends Command
{
    /** @var Library */
    private $library;
    /** @var string */
    private $prefix;
    /** @var string */
    private $bundleDir;

    /**
     * @param Library $library
     * @param string $prefix
     * @param string $bundleDir
     */
    public function __construct( Library $library, $prefix, $bundleDir )
    {
        $this->library = $library;
        $this->prefix = (string)$prefix;
        $this->bundleDir = (string)$bundleDir;
        parent::__construct( 'exponential:custom-tags:draft' );
    }

    protected function configure(): void
    {
        $this->setDescription( 'Write draft Platform library entries for kernel custom tags the library does not have yet' )
             ->addOption( 'manifest', null, InputOption::VALUE_REQUIRED, 'the manifest written by ./console exp:customtag:export in Exponential' )
             ->addOption( 'output', null, InputOption::VALUE_REQUIRED, 'the review directory', 'var/custom-tags-drafts' )
             ->addOption( 'exceptions', null, InputOption::VALUE_REQUIRED, 'the parity exceptions file', '' );
    }

    protected function execute( InputInterface $input, OutputInterface $output ): int
    {
        $manifestFile = (string)$input->getOption( 'manifest' );
        if ( $manifestFile === '' )
        {
            $output->writeln( 'FAIL --manifest is required' );
            return 2;
        }
        $exceptionsFile = (string)$input->getOption( 'exceptions' );
        if ( $exceptionsFile === '' )
        {
            $exceptionsFile = $this->bundleDir . '/Resources/config/parity-exceptions.yaml';
        }
        try
        {
            $generator = new DraftGenerator( Manifest::fromFile( $manifestFile ), $this->library, Exceptions::fromFile( $exceptionsFile ), $this->prefix );
            $files = $generator->files();
        }
        catch ( \InvalidArgumentException $e )
        {
            $output->writeln( 'FAIL ' . $e->getMessage() );
            return 1;
        }
        $directory = rtrim( (string)$input->getOption( 'output' ), '/' );
        foreach ( $files as $path => $contents )
        {
            $target = $directory . '/' . $path;
            if ( !is_dir( dirname( $target ) ) && !mkdir( dirname( $target ), 0775, true ) && !is_dir( dirname( $target ) ) )
            {
                $output->writeln( 'FAIL ' . dirname( $target ) . ' could not be created' );
                return 1;
            }
            if ( file_put_contents( $target, $contents ) === false )
            {
                $output->writeln( "FAIL $target could not be written" );
                return 1;
            }
            $output->writeln( "draft $target" );
        }
        $output->writeln( 'PASS ' . count( $generator->pending() ) . ' tag(s) drafted, ' . count( $files ) . " file(s) in $directory" );
        return 0;
    }
}
