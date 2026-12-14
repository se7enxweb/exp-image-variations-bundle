<?php
// SPDX-License-Identifier: GPL-2.0-or-later
// This file is part of se7enxweb/exp-image-variations-bundle, licensed under the GNU GPL v2 or any later version.

namespace Se7enxweb\ExpImageVariationsBundle\Command;

use Ibexa\Contracts\Core\Repository\Repository;
use Ibexa\Contracts\Core\Repository\Values\Content\Content;
use Se7enxweb\ExpImageVariationsBundle\Render\ResponsiveImageRenderer;
use Se7enxweb\ExpImageVariationsBundle\VariationSet\VariationSetRegistry;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * exp:image-variations:warm <contentId>...: generates every variation of
 * every set (or the chosen ones) for the image fields of the given content,
 * so the first visitor does not pay for it. Prints the real size of each file.
 */
class WarmVariationsCommand extends Command
{
    public const NAME = 'exp:image-variations:warm';

    /** @var Repository */
    private $repository;

    /** @var ResponsiveImageRenderer */
    private $renderer;

    /** @var VariationSetRegistry */
    private $sets;

    public function __construct(Repository $repository, ResponsiveImageRenderer $renderer, VariationSetRegistry $sets)
    {
        $this->repository = $repository;
        $this->renderer = $renderer;
        $this->sets = $sets;
        parent::__construct(self::NAME);
    }

    protected function configure(): void
    {
        $this
            ->setDescription('Generates the variations of image variation sets for the image fields of one or more content items')
            ->addArgument('content-id', InputArgument::REQUIRED | InputArgument::IS_ARRAY, 'Content id(s)')
            ->addOption('set', 's', InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY, 'Only these sets (default: all)')
            ->addOption('field', 'f', InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY, 'Only these field identifiers (default: every image and image asset field)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $setNames = $input->getOption('set') ?: array_keys($this->sets->all());
        $fieldFilter = $input->getOption('field');
        $failures = 0;
        $generated = 0;

        $table = new Table($output);
        $table->setHeaders(['Content', 'Field', 'Set', 'Variation', 'Size', 'MIME', 'URI']);

        foreach ($input->getArgument('content-id') as $contentId) {
            $content = $this->repository->sudo(static function (Repository $repository) use ($contentId): Content {
                return $repository->getContentService()->loadContent((int) $contentId);
            });

            foreach ($this->imageFields($content, $fieldFilter) as $identifier) {
                foreach ($setNames as $setName) {
                    $set = $this->sets->get($setName);
                    $renderer = $this->renderer;
                    $data = $this->repository->sudo(static function () use ($renderer, $content, $identifier, $set) {
                        return $renderer->collect($content, $identifier, $set);
                    });
                    if ($data === null) {
                        $table->addRow([$contentId, $identifier, $setName, '-', '-', '-', 'empty field or no variation generated']);
                        ++$failures;
                        continue;
                    }
                    foreach ($data['sources'] as $candidates) {
                        foreach ($candidates as $candidate) {
                            ++$generated;
                            $table->addRow([
                                $contentId,
                                $identifier,
                                $setName,
                                $candidate['name'],
                                $candidate['width'] . 'x' . $candidate['height'],
                                $candidate['mime'],
                                $candidate['uri'],
                            ]);
                        }
                    }
                }
            }
        }

        $table->render();
        $output->writeln(sprintf('%d variation(s) ready, %d field/set pair(s) without result.', $generated, $failures));

        return $failures === 0 ? 0 : 1;
    }

    /**
     * @param string[] $only
     *
     * @return string[]
     */
    private function imageFields(Content $content, array $only): array
    {
        $result = [];
        foreach ($content->getFields() as $field) {
            if ($only !== [] && !in_array($field->fieldDefIdentifier, $only, true)) {
                continue;
            }
            $class = is_object($field->value) ? get_class($field->value) : '';
            if ($class === 'Ibexa\\Core\\FieldType\\Image\\Value' || $class === 'Ibexa\\Core\\FieldType\\ImageAsset\\Value') {
                $result[$field->fieldDefIdentifier] = $field->fieldDefIdentifier;
            }
        }

        return array_values($result);
    }
}
