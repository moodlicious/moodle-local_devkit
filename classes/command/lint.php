<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace local_devkit\command;

use local_devkit\local\api\linter;
use local_devkit\local\autoload;
use local_devkit\local\lint\formatters\base;
use local_devkit\local\lint\formatters\github;
use local_devkit\local\lint\formatters\json;
use local_devkit\local\lint\formatters\jsonl;
use local_devkit\local\lint\formatters\text;
use local_devkit\local\lint\schemas\file;
use local_devkit\local\lint\schemas\issue;
use local_devkit\local\utils;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\ProgressIndicator;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\ConsoleOutputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

use function array_key_exists;
use function count;

/**
 * Command to lint a directory or file.
 *
 * @package   local_devkit
 * @copyright 2026 Felix Yeung
 * @license   https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[AsCommand(
    name: 'local:devkit:lint',
)]
class lint extends Command {
    /**
     * Pattern to detect explicitly-delimited regex (e.g. /pattern/flags).
     * @var string
     */
    private const string REGEX_PATTERN = '/^\/.+\/[a-z]*$/i';

    #[\Override]
    protected function configure(): void {
        $linters = linter::get_linters_classnames();
        $linternames = array_map(
            fn(string /** @var class-string<base> $linter */ $linter) => $linter::get_name(),
            $linters,
        );
        $this
            ->addArgument(
                'paths',
                InputArgument::IS_ARRAY,
                'Paths to lint (must be absolute or relative to the Moodle root)',
            )
            ->addOption(
                'format',
                null,
                InputOption::VALUE_REQUIRED,
                'Format to output as (text/json)',
                'text',
            )
            ->addOption(
                'decorate',
                null,
                InputOption::VALUE_NEGATABLE,
                'Add file:// links to output',
                true,
            )
            ->addOption(
                'progress',
                null,
                InputOption::VALUE_NEGATABLE,
                'Enable/disable the progress bar',
                true,
            )
            ->addOption(
                'relative',
                null,
                InputOption::VALUE_NONE,
                'Output relative paths',
            )
            ->addOption(
                'displaycomponent',
                null,
                InputOption::VALUE_NONE,
                'Output component names',
            )
            ->addOption(
                'rules',
                null,
                InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY,
                'Filter by rule name (case-insensitive substring, or /pattern/flags for regex)',
                [],
            )
            ->addOption(
                'linters',
                null,
                InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY,
                'Linters to run',
                $linternames,
                $linternames,
            );
    }

    #[\Override]
    protected function execute(
        InputInterface $input,
        OutputInterface $output,
    ): int {
        $io = new SymfonyStyle($input, $output);

        autoload::load();

        // Argument.
        $paths = $input->getArgument('paths');

        // Options.
        $format = $input->getOption('format');
        $decorate = $input->getOption('decorate');
        $progress = $input->getOption('progress');
        $relative = $input->getOption('relative');
        $displaycomponent = $input->getOption('displaycomponent');
        $rules = $input->getOption('rules');
        $linters = $input->getOption('linters');

        chdir(utils::get_moodle_root_dir());
        /** @var array<string, class-string<base>> $formatterclasses */
        $formatterclasses = [
            'json' => json::class,
            'jsonl' => jsonl::class,
            'text' => text::class,
            'github' => github::class,
        ];
        if (!array_key_exists($format, $formatterclasses)) {
            $io->writeln('Available format options are:');
            $io->listing(array_keys($formatterclasses));
            $io->error("Unknown format specified");
            return Command::FAILURE;
        }

        $formatterclass = $formatterclasses[$format];
        $formatter = new $formatterclass($io);

        $formatter->relative = $relative;
        $formatter->displaycomponent = $displaycomponent;

        if ($formatter instanceof text) {
            $formatter->decorate = $decorate;
        }

        $realpaths = [];
        foreach ($paths as $path) {
            $realpath = realpath($path);
            if ($realpath === false) {
                $io->error("Invalid path: $path");
                return Command::FAILURE;
            }
            $realpaths[] = $realpath;
        }

        if ($realpaths === []) {
            $io->error('No paths provided');
            return Command::FAILURE;
        }

        if (count($realpaths) === 1 && $formatter instanceof github) {
            $formatter->set_plugin_root($realpaths[0]);
        }

        $progressindicator = $progress === true && $output instanceof ConsoleOutputInterface
            ? new ProgressIndicator($output->getErrorOutput())
            : null;

        $linters = linter::get_linters_classnames($linters);

        $results = linter::run($realpaths, $linters, progress: $progressindicator);

        if ($rules !== []) {
            $error = $this->validate_rules($rules);
            if ($error !== null) {
                $io->error($error);
                return Command::FAILURE;
            }
            $results = $this->filter_results_by_rules($results, $rules);
        }

        return $formatter->output($linters, $results);
    }

    /**
     * Validates rule filter patterns.
     * @param string[] $rules
     * @return string|null Error message, or null if all patterns are valid.
     */
    private function validate_rules(array $rules): ?string {
        foreach ($rules as $rule) {
            if (preg_match(self::REGEX_PATTERN, $rule) === 1) {
                if (@preg_match($rule, '') === false) {
                    return "Invalid regex pattern \"{$rule}\": " . preg_last_error_msg();
                }
            } else {
                $pattern = '#' . $rule . '#i';
                if (@preg_match($pattern, '') === false) {
                    return "Invalid regex pattern \"{$rule}\": " . preg_last_error_msg();
                }
            }
        }
        return null;
    }

    /**
     * Filters results by rule names using case-insensitive substring or regex patterns.
     * @param file[] $results
     * @param string[] $rules
     * @return file[]
     */
    private function filter_results_by_rules(array $results, array $rules): array {
        $patterns = array_map(function (string $rule): string {
            if (preg_match(self::REGEX_PATTERN, $rule) === 1) {
                return $rule;
            }
            return '#' . $rule . '#i';
        }, $rules);

        return array_map(function (file $file) use ($patterns): file {
            $filtered = array_filter(
                $file->issues,
                fn(issue $issue): bool => $issue->rule !== null && $this->matches_any_pattern($issue->rule, $patterns),
            );
            $file->issues = array_values($filtered);
            return $file;
        }, $results);
    }

    /**
     * Checks if a value matches any of the given regex patterns.
     * @param string[] $patterns
     */
    private function matches_any_pattern(string $value, array $patterns): bool {
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $value) === 1) {
                return true;
            }
        }
        return false;
    }
}
