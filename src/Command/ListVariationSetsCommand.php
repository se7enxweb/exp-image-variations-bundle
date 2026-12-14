<?php
// SPDX-License-Identifier: GPL-2.0-or-later
// This file is part of se7enxweb/exp-image-variations-bundle, licensed under the GNU GPL v2 or any later version.

namespace Se7enxweb\ExpImageVariationsBundle\Command;

use Liip\ImagineBundle\Imagine\Filter\FilterConfiguration;
use Se7enxweb\ExpImageVariationsBundle\DependencyInjection\ExpImageVariationsExtension;
use Se7enxweb\ExpImageVariationsBundle\VariationSet\FormatSupport;
use Se7enxweb\ExpImageVariationsBundle\VariationSet\VariationSetRegistry;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * exp:image-variations:sets: every set, its variations with their filters
 * in the current siteaccess, and which extra formats the driver can write.
 */
class ListVariationSetsCommand extends Command
{
    public const NAME = 'exp:image-variations:sets';

    /** @var VariationSetRegistry */
    private $sets;

    /** @var FormatSupport */
    private $formatSupport;

    /** @var FilterConfiguration */
    private $filterConfiguration;

    public function __construct(VariationSetRegistry $sets, FormatSupport $formatSupport, FilterConfiguration $filterConfiguration)
    {
        $this->sets = $sets;
        $this->formatSupport = $formatSupport;
        $this->filterConfiguration = $filterConfiguration;
        parent::__construct(self::NAME);
    }

    protected function configure(): void
    {
        $this->setDescription('Lists the image variation sets, their variations and filters, and the extra formats the image driver supports');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln(sprintf('Image driver: <info>%s</info>', $this->formatSupport->getDriver()));
        foreach (['avif', 'webp'] as $format) {
            $output->writeln(sprintf('  %s: %s', $format, $this->formatSupport->isSupported($format) ? '<info>supported</info>' : '<comment>not supported, skipped</comment>'));
        }

        if ($this->sets->all() === []) {
            $output->writeln('<comment>No sets configured under exp_image_variations.sets.</comment>');

            return 0;
        }

        $problems = 0;
        foreach ($this->sets->all() as $set) {
            $output->writeln('');
            $output->writeln(sprintf(
                'Set <info>%s</info>  default: %s  formats: %s',
                $set->getName(),
                $set->getDefault(),
                $set->getFormats() === [] ? '(none)' : implode(', ', $set->getFormats())
            ));
            $output->writeln(sprintf('  sizes: %s', $set->getSizes()));

            $table = new Table($output);
            $table->setHeaders(['Variation', 'Reference', 'Filters', 'Format twins']);
            foreach ($set->getVariations() as $name) {
                $config = $this->filterConfiguration->get($name);
                $filters = isset($config['filters']) && is_array($config['filters']) ? $config['filters'] : [];
                if ($filters === []) {
                    ++$problems;
                }
                $twins = [];
                foreach ($this->formatSupport->filter($set->getFormats()) as $format) {
                    $twin = ExpImageVariationsExtension::derivedName($name, $format);
                    $twinConfig = $this->filterConfiguration->get($twin);
                    $twins[] = $twin . (isset($twinConfig['format']) ? '' : ' (missing)');
                }
                $table->addRow([
                    $name,
                    isset($config['reference']) ? (string) $config['reference'] : 'original',
                    $filters === [] ? '<error>not defined in image_variations</error>' : self::describe($filters),
                    implode("\n", $twins),
                ]);
            }
            $table->render();
        }

        return $problems === 0 ? 0 : 1;
    }

    /**
     * @param array<string, mixed> $filters
     */
    private static function describe(array $filters): string
    {
        $parts = [];
        foreach ($filters as $name => $options) {
            $parts[] = $name . ' ' . json_encode($options, JSON_UNESCAPED_SLASHES);
        }

        return implode("\n", $parts);
    }
}
