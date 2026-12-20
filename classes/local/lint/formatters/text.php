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

namespace local_devkit\local\lint\formatters;

use function count;

/**
 * Text formatter.
 *
 * @package   local_devkit
 * @copyright 2026 Felix Yeung
 * @license   https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class text extends base {
    /** @var bool */
    public bool $decorate = true;

    #[\Override]
    public function output(array $linters, array $results): int {
        $decorateoutput = $this->decorate && $this->io->isDecorated();

        $filecount = count($results);
        $issuecount = 0;

        $root = $this->get_alternative_root();

        foreach ($results as $fileresult) {
            $issues = $fileresult->issues;
            $issuecount += count($issues);

            $component = $this->displaycomponent ? $fileresult->get_component() : null;
            $componentprefix = $component !== null ? "[{$component}] " : '';

            foreach ($issues as $issue) {
                $severity = $issue->severity->value;
                $message = $issue->message;
                $rule = "$issue->source/$issue->rule";
                $filelink = $fileresult->format_path($issue->line, $issue->column, $decorateoutput, $this->relative, $root);
                $suggestions = implode('//', $issue->suggestions);
                $suggestions = $suggestions !== '' ? " Suggestions: $suggestions" : '';
                $out = "{$componentprefix}{$filelink}: $severity: $message ($rule)$suggestions";
                $this->io->writeln($out);
            }
        }

        $this->io->writeln('');
        $this->io->writeln("Linted $filecount files with $issuecount issues.");
        return self::exit_code($results);
    }

    /**
     * Get the configured alternative moodle root directory.
     */
    private function get_alternative_root(): ?string {
        $root = get_config('local_devkit', 'alternative_root_dir');
        if ($root === false || $root === '') {
            return null;
        }

        return (string) $root;
    }
}
